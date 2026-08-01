<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'EduTrack')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @yield('page-css')
</head>
<body>

    <header class="topbar">
        <div class="topbar__logo">
            <img src="{{ asset('images/logo(3).png') }}" alt="EduTrack logo" class="topbar__logo-img">
            <img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="topbar__brand-img">
        </div>

        <div class="topbar__user">
            <div class="topbar__user-text">
                {{-- We don't have real accounts yet, so these are just stand-in placeholders --}}
                <span class="topbar__username">{{ auth()->user()->name ?? 'John Doe' }}</span>
                <span class="topbar__program">{{ auth()->user()->course ?? "There's nothing to show yet!" }}</span>
            </div>
            <img src="{{ asset('images/avatar-placeholder.png') }}" alt="Profile picture" class="topbar__avatar">
        </div>
    </header>

    <div class="layout">

        <aside class="sidebar">
            <nav class="sidebar__nav">
                <a href="{{ url('/dashboard') }}" class="sidebar__link {{ request()->is('dashboard') ? 'sidebar__link--active' : '' }}">
                    <img src="https://www.figma.com/api/mcp/asset/b11e1e24-cf1d-45e9-8144-bb9fd91d3604" alt="" class="sidebar__link-icon">
                    <span>Dashboard</span>
                </a>
                <a href="{{ url('/contribution') }}" class="sidebar__link {{ request()->is('contribution') ? 'sidebar__link--active' : '' }}">
                    <img src="https://www.figma.com/api/mcp/asset/11511d75-8660-4228-aa65-12679614e1be" alt="" class="sidebar__link-icon">
                    <span>Contribution</span>
                </a>
                <a href="{{ url('/cgpa-planner') }}" class="sidebar__link {{ request()->is('cgpa-planner') ? 'sidebar__link--active' : '' }}">
                    <img src="https://www.figma.com/api/mcp/asset/83999506-ccc9-48b0-ac64-13959cb54469" alt="" class="sidebar__link-icon">
                    <span>CGPA Planner</span>
                </a>
                <a href="{{ url('/history') }}" class="sidebar__link {{ request()->is('history') ? 'sidebar__link--active' : '' }}">
                    <img src="https://www.figma.com/api/mcp/asset/4d911ba2-35d0-4461-acba-af0b0e485364" alt="" class="sidebar__link-icon">
                    <span>History</span>
                </a>
                <a href="{{ url('/settings') }}" class="sidebar__link {{ request()->is('settings') ? 'sidebar__link--active' : '' }}">
                    <img src="https://www.figma.com/api/mcp/asset/9e543c7b-b35d-41f1-8ef9-6f9988031d31" alt="" class="sidebar__link-icon">
                    <span>Settings</span>
                </a>

                <div class="sidebar__divider"></div>
            </nav>

            <div class="sidebar__bottom">
                <form method="POST" action="{{ url('/logout') }}" class="sidebar__logout-form">
                    @csrf
                    <button type="submit" class="sidebar__link sidebar__link--logout">
                        <svg class="sidebar__logout-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Log Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <main class="main">
            @yield('content')
        </main>
    </div>

</body>
</html>