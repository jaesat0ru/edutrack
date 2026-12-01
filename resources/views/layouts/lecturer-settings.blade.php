<!DOCTYPE html>
<html lang="en" data-motion="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Settings - EduTrack')</title>
    <link rel="stylesheet" href="{{ asset('css/lecturer-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-sidebar.css') }}">
    @yield('page-css')
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-motion.css') }}">
    <script>
        // Page motion is on unless the system asks for reduced motion; always show the page after 2.5s.
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('et-motion');
            setTimeout(function () { document.documentElement.classList.add('et-motion-ready'); }, 2500);
        }
    </script>
</head>
<body>
    @include('partials.mobile-nav')
    <header class="topbar">
        <a class="brand" href="{{ route('lecturer.dashboard') }}" aria-label="EduTrack lecturer dashboard">
            <img src="{{ asset('images/logo(3).png') }}" alt="" class="brand__mark">
            <img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="brand__wordmark">
        </a>
        <div class="user-summary">
            <div class="user-summary__text">
                <strong>{{ auth()->user()->name }}</strong>
                <span>{{ auth()->user()->course ?? 'Lecturer' }}</span>
            </div>
            <div class="avatar-menu">
                @include('partials.topbar-photo')
                <div class="avatar-dropdown">
                    <a href="{{ route('settings') }}" class="avatar-dropdown__item" aria-current="page">Profile</a>
                    <div class="avatar-dropdown__divider"></div>
                    <form method="POST" action="{{ route('logout') }}" class="avatar-dropdown__form">
                        @csrf
                        <button type="submit" class="avatar-dropdown__item avatar-dropdown__item--button">Log Out</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="workspace">
        <aside class="sidebar sidebar--settings">
            <nav class="side-nav" aria-label="Lecturer navigation">
                @php $onDashboard = request()->routeIs('lecturer.dashboard', 'lecturer.subjects.show', 'lecturer.classes.show', 'lecturer.workgroups.monitor', 'workgroups.tasks.index'); @endphp
                <a class="side-nav__link {{ $onDashboard ? 'side-nav__link--active' : '' }}" href="{{ route('lecturer.dashboard') }}" @if ($onDashboard) aria-current="page" @endif>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <rect x="4" y="3" width="16" height="18" rx="2" stroke="#fff" stroke-width="1.6"/>
                        <path d="M8 8h8M8 12h8M8 16h5" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Dashboard
                </a>
                <a class="side-nav__link" href="{{ route('lecturer.plagiarism.checker') }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M7 3h7l4 4v14H7V3Z" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M14 3v4h4" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M9.5 13h5M9.5 16.5h3" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Plagiarism Check
                </a>
                <a class="side-nav__link {{ request()->routeIs('settings') ? 'side-nav__link--active' : '' }}" href="{{ route('settings') }}" @if (request()->routeIs('settings')) aria-current="page" @endif>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <circle cx="12" cy="12" r="3" stroke="#fff" stroke-width="1.6"/>
                        <path d="M12 2.5v2.2M12 19.3v2.2M4.2 12H2M22 12h-2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M18.7 5.3l-1.6 1.6M6.9 17.1l-1.6-1.6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Settings
                </a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">Log out</button>
            </form>
        </aside>

        <main class="main-content">
            @yield('content')
        </main>
    </div>
    <script src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
    <script src="{{ asset('js/vendor/ScrollTrigger.min.js') }}" defer></script>
    <script src="{{ asset('js/edutrack-motion.js') }}" defer></script>
</body>
</html>
