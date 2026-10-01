<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Log In - EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Solway:wght@700&family=Roboto:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <div class="login-page">
<<<<<<< HEAD

        {{-- LEFT SIDE: photo + dark overlay + logo + brand name --}}
=======
 
>>>>>>> 433fc9e92312d863b56482dce06ddc485ec61dd6
        <div class="login-visual">
            <div class="login-visual__overlay"></div>

            <div class="login-visual__brand">
                <img src="{{ asset('images/logo.png') }}" alt="EduTrack logo" class="login-visual__logo">
            </div>
        </div>
<<<<<<< HEAD

        {{-- RIGHT SIDE: purple background with the floating card --}}
=======
 
>>>>>>> 433fc9e92312d863b56482dce06ddc485ec61dd6
        <div class="login-content">
            <div class="login-card">

                <h1 class="login-card__title">Welcome to EduTrack!</h1>
                <p class="login-card__subtitle">Log in or Sign up to continue.</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Enter email"
                               value="{{ old('email') }}" required autofocus>
                        @error('email')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Enter password" required>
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

                    <label class="remember-option">
                        <input type="checkbox" name="remember" value="1">
                        Remember me
                    </label>
<<<<<<< HEAD

                    {{-- Role selector --}}
                    <div class="role-select">
                        <span class="role-select__label">Who are you?</span>

                        <label class="role-option">
                            <input type="radio" name="role" value="team_member" checked>
                            <span class="role-option__dot"></span>
                            Student
                        </label>

                        <label class="role-option">
                            <input type="radio" name="role" value="lecturer">
                            <span class="role-option__dot"></span>
                            Teacher
                        </label>
                    </div>
=======
>>>>>>> 433fc9e92312d863b56482dce06ddc485ec61dd6

                    <button type="submit" class="btn-login">Log In</button>

                    <div class="login-card__footer">
                        <a href="{{ route('register') }}" class="link-muted">No account yet? Sign up.</a>
                        <a href="{{ route('password.request') }}" class="link-primary">Forgot password?</a>
                    </div>
                </form>

            </div>
        </div>

    </div>

    <script>
        document.querySelector('.password-toggle').addEventListener('click', function () {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    </script>

</body>
</html>