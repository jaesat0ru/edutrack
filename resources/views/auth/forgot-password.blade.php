<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login-mobile.css') }}">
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
                <h1 class="login-card__title">Forgot password?</h1>
                <p class="login-card__subtitle">Enter your email and we will send you a reset link.</p>

                @if (session('status'))
                    <p class="form-success form-success--center" role="status">{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Enter email" value="{{ old('email') }}" required autofocus>
                        @error('email')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn-login">Send link</button>

                    <div class="login-card__footer">
                        <a href="{{ route('login') }}" class="link-primary">Back to log in</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
