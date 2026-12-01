<!DOCTYPE html>
<html lang="en" data-motion="hover">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin View') - EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student-picker.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-ui.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">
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
<body @if (old('_modal')) data-open-modal="{{ old('_modal') }}" @endif>
    @include('partials.mobile-nav')
    <header class="admin-topbar">
        <a href="{{ route('admin.dashboard') }}" class="admin-topbar__brand">
            <img src="{{ asset('images/logo(3).png') }}" alt="" class="admin-topbar__logo-img">
            <img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="admin-topbar__brand-img">
            <span class="admin-topbar__title">&mdash; Admin View</span>
        </a>
        <div class="admin-topbar__account">
            <div class="admin-topbar__user">
                <span class="admin-topbar__username">{{ auth()->user()->name }}</span>
                <span class="admin-topbar__role">Administrator</span>
            </div>
            @include('admin.partials.avatar', ['user' => auth()->user(), 'size' => 'lg'])
        </div>
    </header>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <nav class="admin-nav" aria-label="Admin navigation">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav__item {{ request()->routeIs('admin.dashboard') ? 'admin-nav__item--active' : '' }}">
                    <svg class="admin-nav__icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('admin.subjects') }}" class="admin-nav__item {{ request()->routeIs('admin.subjects') ? 'admin-nav__item--active' : '' }}">
                    <svg class="admin-nav__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5C4 4.7 4.7 4 5.5 4H11v16H5.5A1.5 1.5 0 0 1 4 18.5v-13ZM20 5.5c0-.8-.7-1.5-1.5-1.5H13v16h5.5c.8 0 1.5-.7 1.5-1.5v-13Z"/></svg>
                    Manage Subjects
                </a>
                <a href="{{ route('admin.classes') }}" class="admin-nav__item {{ request()->routeIs('admin.classes') ? 'admin-nav__item--active' : '' }}">
                    <svg class="admin-nav__icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
                    Manage Classes
                </a>
                <a href="{{ route('admin.workgroups') }}" class="admin-nav__item {{ request()->routeIs('admin.workgroups') ? 'admin-nav__item--active' : '' }}">
                    <svg class="admin-nav__icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="3"/><circle cx="5" cy="10" r="2.2"/><circle cx="19" cy="10" r="2.2"/><path d="M6.5 20a5.5 5.5 0 0 1 11 0M1.5 18.5a3.8 3.8 0 0 1 5-3.5M22.5 18.5a3.8 3.8 0 0 0-5-3.5"/></svg>
                    Manage Workgroups
                </a>
                <a href="{{ route('admin.system-data') }}" class="admin-nav__item {{ request()->routeIs('admin.system-data') ? 'admin-nav__item--active' : '' }}">
                    <svg class="admin-nav__icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2.5v2.2M12 19.3v2.2M4.2 12H2M22 12h-2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M18.7 5.3l-1.6 1.6M6.9 17.1l-1.6 1.6"/></svg>
                    Manage System Data
                </a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="admin-sidebar__logout-form">
                @csrf
                <button type="submit" class="admin-nav__item admin-nav__logout">
                    <svg class="admin-nav__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M10 16l-4-4 4-4M6 12h10"/></svg>
                    Log Out
                </button>
            </form>
        </aside>
        <main class="admin-content">
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/admin-ui.js') }}" defer></script>
    <script src="{{ asset('js/edutrack-motion.js') }}" defer></script>
</body>
</html>
