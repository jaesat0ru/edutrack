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
            'account_type' => ['required', 'in:student,lecturer'],
        ]);

        $role = $validated['account_type'] === 'lecturer' ? 'lecturer' : 'team_member';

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

            if ($accountType !== null && ! $this->roleMatchesAccountType($user->role, $accountType)) {
                Log::channel('security')->notice('login_rejected_role', [
                    'user_id' => $user->id,
                    'requested_account_type' => $accountType,
                ]);
                Auth::logout();

                return back()->withErrors(['account_type' => $this->roleMismatchMessage($user->role)])->onlyInput('email');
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

    private function roleMatchesAccountType(string $role, string $accountType): bool
    {
        return match ($accountType) {
            'student' => in_array($role, ['team_member', 'team_leader'], true),
            'lecturer' => $role === 'lecturer',
            'admin' => $role === 'admin',
            default => true,
        };
    }

    private function roleMismatchMessage(string $role): string
    {
        return match ($role) {
            'lecturer' => 'This account is registered as a lecturer. Choose Lecturer to log in.',
            'admin' => 'This account is registered as an administrator. Choose Admin to log in.',
            default => 'This account is registered as a student. Choose Student to log in.',
        };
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
