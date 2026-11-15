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
            'password' => ['required', 'confirmed', Password::defaults()],
            'institution' => ['required', 'string', 'max:255'],
            'course' => ['required', 'string', 'max:255'],
        ]);

        // Sign-up is for students only. Lecturer and admin accounts are created by the
        // admin (+ Add user), so any submitted role or account type is ignored.
        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $password,
            'institution' => $validated['institution'],
            'course' => $validated['course'],
            'role' => 'team_member',
            'is_active' => true,
        ]);

        // Not logged in automatically: the student confirms the new account by logging in.
        // The email is filled in on the login page so only the password has to be typed.
        return redirect()->route('login')
            ->with('status', 'Account created! Please log in with your email and password.')
            ->withInput(['email' => $validated['email']]);
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Only email + password. The role is read from the account itself, so nobody picks
        // "Lecturer" or "Admin" on the login page (an old account_type field is ignored).
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = $request->user();

            if ($user->is_active === false) {
                Log::channel('security')->notice('login_rejected_inactive', ['user_id' => $user->id]);
                Auth::logout();

                return back()->withErrors(['email' => 'This account has been deactivated. Please contact the administrator.'])->onlyInput('email');
            }

            Log::channel('security')->info('login_succeeded', ['user_id' => $user->id]);
            $request->session()->regenerate();

            // Each account goes to its own dashboard. Team leaders are students: who leads
            // which group is decided per workgroup, so they use the student dashboard.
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
            // Same message whatever went wrong, so it never tells a stranger which emails exist.
            'email' => 'The email or password is incorrect.',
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
