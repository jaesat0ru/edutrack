<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Admin View') - EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Solway:wght@700&family=Roboto:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <header class="admin-topbar">
        <div class="admin-topbar__brand">
            <img src="{{ asset('images/logo(3).png') }}" alt="EduTrack logo" class="admin-topbar__logo-img">
            <img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="admin-topbar__brand-img">
            <span class="admin-topbar__title">— Admin View</span>
        </div>

        <div class="admin-topbar__user">
            <div class="admin-topbar__user-text">
                <span class="admin-topbar__username">Admin</span>
            </div>
            <svg viewBox="0 0 100 100" class="admin-topbar__avatar">
                <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
            </svg>
        </div>
    </header>

    <div class="admin-layout">

        <aside class="admin-sidebar">
            <nav class="admin-nav">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav__item {{ request()->routeIs('admin.dashboard') ? 'admin-nav__item--active' : '' }}">
                    <img src="{{ asset('icons/clipboard-text.png') }}" alt="" class="admin-nav__icon">
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('admin.subjects') }}" class="admin-nav__item {{ request()->routeIs('admin.subjects') ? 'admin-nav__item--active' : '' }}">
                    <img src="{{ asset('icons/book.png') }}" alt="" class="admin-nav__icon">
                    <span>Manage Subjects</span>
                </a>
                <a href="{{ route('admin.workgroups') }}" class="admin-nav__item {{ request()->routeIs('admin.workgroups') ? 'admin-nav__item--active' : '' }}">
                    <img src="{{ asset('icons/people.png') }}" alt="" class="admin-nav__icon">
                    <span>Manage Workgroups</span>
                </a>
                <a href="{{ route('admin.system-data') }}" class="admin-nav__item {{ request()->routeIs('admin.system-data') ? 'admin-nav__item--active' : '' }}">
                    <img src="{{ asset('icons/setting-2.png') }}" alt="" class="admin-nav__icon">
                    <span>Manage System Data</span>
                </a>

                <div class="admin-sidebar__divider"></div>
            </nav>

            <div class="admin-sidebar__bottom">
                <form method="POST" action="{{ route('logout') }}" class="admin-nav__logout-form">
                    @csrf
                    <button type="submit" class="admin-nav__item admin-nav__logout">
                        <svg class="admin-nav__logout-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Log Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <main class="admin-content">
            @yield('content')
        </main>

    </div>

</body>
</html>