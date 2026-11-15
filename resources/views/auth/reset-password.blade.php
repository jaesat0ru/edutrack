<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login-mobile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-hints.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Solway:wght@700&family=Roboto:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-page">
        <div class="login-visual">
            <div class="login-visual__overlay"></div>
            <div class="login-visual__brand">
                <img src="{{ asset('images/logo.png') }}" alt="EduTrack logo" class="login-visual__logo">
            </div>
        </div>

        <div class="login-content">
            <div class="login-card">
                <h1 class="login-card__title">New password</h1>
                <p class="login-card__subtitle">Choose a password with at least 8 characters, including a letter and a number.</p>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
                        @error('email')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Same eye button as the login and sign-up pages, on both fields. --}}
                    <div class="form-group">
                        <label for="password">New password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Enter new password" required>
                            <button type="button" class="password-toggle" aria-label="Show password">
                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" stroke="#33363F" stroke-width="1.5"/>
                                    <circle cx="12" cy="12" r="3" stroke="#33363F" stroke-width="1.5"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm password</label>
                        <div class="password-field">
                            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repeat password" required>
                            <button type="button" class="password-toggle" aria-label="Show password">
                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" stroke="#33363F" stroke-width="1.5"/>
                                    <circle cx="12" cy="12" r="3" stroke="#33363F" stroke-width="1.5"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-login">Reset</button>

                    <div class="login-card__footer">
                        <a href="{{ route('login') }}" class="link-primary">Back to log in</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Each eye button shows or hides the password typed next to it.
        document.querySelectorAll('.password-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = button.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });
    </script>
</body>
</html>
