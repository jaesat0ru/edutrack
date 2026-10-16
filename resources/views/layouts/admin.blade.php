<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin View') - EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header class="admin-topbar">
        <a href="{{ route('admin.dashboard') }}" class="admin-topbar__brand">
            <img src="{{ asset('images/logo(3).png') }}" alt="" class="admin-topbar__logo-img">
            <img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="admin-topbar__brand-img">
            <span class="admin-topbar__title">Admin View</span>
        </a>
        <div class="admin-topbar__user">
            <span class="admin-topbar__username">{{ auth()->user()->name }}</span>
            <span class="admin-topbar__role">Administrator</span>
        </div>
    </header>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <nav class="admin-nav" aria-label="Admin navigation">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav__item {{ request()->routeIs('admin.dashboard') ? 'admin-nav__item--active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.subjects') }}" class="admin-nav__item {{ request()->routeIs('admin.subjects') ? 'admin-nav__item--active' : '' }}">Manage Subjects</a>
                <a href="{{ route('admin.classes') }}" class="admin-nav__item {{ request()->routeIs('admin.classes') ? 'admin-nav__item--active' : '' }}">Manage Classes</a>
                <a href="{{ route('admin.workgroups') }}" class="admin-nav__item {{ request()->routeIs('admin.workgroups') ? 'admin-nav__item--active' : '' }}">Manage Workgroups</a>
                <a href="{{ route('admin.system-data') }}" class="admin-nav__item {{ request()->routeIs('admin.system-data') ? 'admin-nav__item--active' : '' }}">Manage System Data</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="admin-sidebar__logout-form">
                @csrf
                <button type="submit" class="admin-nav__item admin-nav__logout">Log Out</button>
            </form>
        </aside>
        <main class="admin-content">
            @yield('content')
        </main>
    </div>
</body>
</html>
