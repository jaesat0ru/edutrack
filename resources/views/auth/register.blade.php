<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up - EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Solway:wght@700&family=Roboto:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <div class="login-page">
<<<<<<< HEAD

        {{-- LEFT SIDE: same photo + logo as the login page --}}
=======
 
>>>>>>> 433fc9e92312d863b56482dce06ddc485ec61dd6
        <div class="login-visual">
            <div class="login-visual__overlay"></div>

            <div class="login-visual__brand">
                <img src="{{ asset('images/logo.png') }}" alt="EduTrack logo" class="login-visual__logo">
            </div>
        </div>
<<<<<<< HEAD

        {{-- RIGHT SIDE: purple background with the sign up card --}}
=======
 
>>>>>>> 433fc9e92312d863b56482dce06ddc485ec61dd6
        <div class="login-content">
            <div class="login-card register-card">

                <h1 class="login-card__title">Sign Up</h1>

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Enter email"
                               value="{{ old('email') }}" required autofocus>
                        @error('email')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

<<<<<<< HEAD
=======
                    <fieldset class="role-select account-type-select">
                        <legend>Who are you?</legend>
                        <label class="role-option">
                            <input type="radio" name="account_type" value="student" {{ old('account_type', 'student') === 'student' ? 'checked' : '' }} required>
                            <span>Student</span>
                        </label>
                        <label class="role-option">
                            <input type="radio" name="account_type" value="lecturer" {{ old('account_type') === 'lecturer' ? 'checked' : '' }}>
                            <span>Lecturer</span>
                        </label>
                        @error('account_type')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </fieldset>

                    <fieldset class="role-select student-role-select" id="studentRoleSelect" {{ old('account_type', 'student') === 'lecturer' ? 'hidden' : '' }}>
                        <legend>Student role</legend>
                        <label class="role-option">
                            <input type="radio" name="student_role" value="team_member" {{ old('student_role', 'team_member') === 'team_member' ? 'checked' : '' }}>
                            <span>Team Member</span>
                        </label>
                        <label class="role-option">
                            <input type="radio" name="student_role" value="team_leader" {{ old('student_role') === 'team_leader' ? 'checked' : '' }}>
                            <span>Team Leader</span>
                        </label>
                    </fieldset>
 
>>>>>>> 433fc9e92312d863b56482dce06ddc485ec61dd6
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

                    <div class="form-group">
                        <label for="password_confirmation">Confirm password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Confirm password" required>
                        @error('password_confirmation')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" placeholder="Enter name"
                               value="{{ old('name') }}" required>
                        @error('name')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="institution">Institution</label>
                        <input type="text" id="institution" name="institution" placeholder="Enter institution"
                               value="{{ old('institution') }}" required>
                        @error('institution')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="course">Course</label>
                        <input type="text" id="course" name="course" placeholder="Enter course"
                               value="{{ old('course') }}" required>
                        @error('course')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="role-select">
                        <span class="role-select__label">Who are you?</span>

                        <label class="role-option">
                            <input type="radio" name="role" value="student" checked>
                            <span class="role-option__dot"></span>
                            Student
                        </label>

                        <label class="role-option">
                            <input type="radio" name="role" value="teacher">
                            <span class="role-option__dot"></span>
                            Teacher
                        </label>
                    </div>

                    <button type="submit" class="btn-login">Sign Up</button>

                    <div class="login-card__footer register-card__footer">
                        <a href="{{ route('login') }}" class="link-muted">Already have an account? Log in.</a>
                    </div>
                </form>

            </div>
        </div>

    </div>

    <script>
        const passwordToggle = document.querySelector('.password-toggle');
        passwordToggle.addEventListener('click', function () {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        });

        const studentRoleSelect = document.getElementById('studentRoleSelect');
        document.querySelectorAll('input[name="account_type"]').forEach(function (input) {
            input.addEventListener('change', function () {
                studentRoleSelect.hidden = this.value !== 'student';
                studentRoleSelect.querySelectorAll('input').forEach(function (roleInput) {
                    roleInput.disabled = this.value !== 'student';
                }, this);
            });
        });
    </script>

</body>
</html>