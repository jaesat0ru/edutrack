<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'institution' => ['required', 'string', 'max:255'],
            'course' => ['required', 'string', 'max:255'],
            'account_type' => ['nullable', 'in:student,lecturer'],
            'student_role' => ['nullable', 'required_if:account_type,student', 'in:team_member,team_leader'],
            'role' => ['nullable', 'in:team_member,team_leader,lecturer'],
        ]);

        $role = $validated['role'] ?? null;

        if (($validated['account_type'] ?? null) === 'lecturer') {
            $role = 'lecturer';
        } elseif (($validated['account_type'] ?? null) === 'student') {
            $role = $validated['student_role'];
        }

        if ($role === null) {
            return back()->withErrors(['account_type' => 'Please select whether you are a student or lecturer.'])->withInput();
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'institution' => $validated['institution'],
            'course' => $validated['course'],
            'role' => $role,
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route($role === 'lecturer' ? 'lecturer.dashboard' : 'student-dashboard');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'account_type' => ['nullable', 'in:student,lecturer,admin'],
        ]);

        $accountType = $credentials['account_type'] ?? null;
        unset($credentials['account_type']);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = $request->user();

            if ($accountType === 'lecturer' && $user->role !== 'lecturer') {
                Log::channel('security')->notice('login_rejected_role', [
                    'user_id' => $user->id,
                    'requested_account_type' => $accountType,
                ]);
                Auth::logout();

                return back()->withErrors(['account_type' => 'This account is registered as a student.'])->onlyInput('email');
            }

            if ($accountType === 'student' && ! in_array($user->role, ['team_member', 'team_leader'], true)) {
                Log::channel('security')->notice('login_rejected_role', [
                    'user_id' => $user->id,
                    'requested_account_type' => $accountType,
                ]);
                Auth::logout();

                return back()->withErrors(['account_type' => 'This account is registered as a lecturer.'])->onlyInput('email');
            }

            if ($accountType === 'admin' && $user->role !== 'admin') {
                Log::channel('security')->notice('login_rejected_role', [
                    'user_id' => $user->id,
                    'requested_account_type' => $accountType,
                ]);
                Auth::logout();

                return back()->withErrors(['account_type' => 'This account is not registered as an administrator.'])->onlyInput('email');
            }

            Log::channel('security')->info('login_succeeded', ['user_id' => $user->id]);
            $request->session()->regenerate();

            $destination = match ($user->role) {
                'admin' => route('admin.dashboard'),
                'lecturer' => route('lecturer.dashboard'),
                default => route('student-dashboard'),
            };

            return redirect()->intended($destination);
        }

        Log::channel('security')->notice('login_failed', [
            'email_fingerprint' => hash_hmac('sha256', mb_strtolower($credentials['email']), (string) config('app.key')),
        ]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Log::channel('security')->info('logout', ['user_id' => $request->user()?->id]);
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
