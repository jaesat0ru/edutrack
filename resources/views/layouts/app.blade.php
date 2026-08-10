<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'EduTrack')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @yield('page-css')
</head>
<body>

    {{--
        Navbar is "sticky" (stays pinned to the top as you scroll) so it lines
        up with the fixed sidebar below. Without this, the sidebar would stay
        frozen in place while the navbar scrolled away, leaving a weird gap.
    --}}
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
            {{-- Clicking the avatar also opens Settings, same as the sidebar link --}}
            <a href="{{ url('/settings') }}" class="topbar__avatar-link" aria-label="Go to Settings">
                <svg viewBox="0 0 100 100" class="topbar__avatar">
                    <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                    <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                    <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
                </svg>
            </a>
        </div>
    </header>

    <div class="layout">

        {{--
            Sidebar is fixed (frozen in place). Only .main scrolls.
            NOTE: icons below are reused placeholders from the Figma "std dashboard"
            frame — Contribution / CGPA Planner / History don't have matching
            exported icons yet. Swap these <img> srcs once those are exported.
        --}}
        <aside class="sidebar">
            <nav class="sidebar__nav">
                <a href="{{ url('/dashboard') }}" class="sidebar__link {{ request()->is('dashboard') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/clipboard-text.png') }}" alt="" class="sidebar__link-icon">
                    <span>Dashboard</span>
                </a>
                <a href="{{ url('/contribution') }}" class="sidebar__link {{ request()->is('contribution') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/people.png') }}" alt="" class="sidebar__link-icon">
                    <span>Contribution</span>
                </a>
                <a href="{{ url('/cgpa-planner') }}" class="sidebar__link {{ request()->is('cgpa-planner') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/book.png') }}" alt="" class="sidebar__link-icon">
                    <span>CGPA Planner</span>
                </a>
                <a href="{{ url('/history') }}" class="sidebar__link {{ request()->is('history') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/gift.png') }}" alt="" class="sidebar__link-icon">
                    <span>History</span>
                </a>
                <a href="{{ url('/settings') }}" class="sidebar__link {{ request()->is('settings') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/setting-2.png') }}" alt="" class="sidebar__link-icon">
                    <span>Settings</span>
                </a>

                <div class="sidebar__divider"></div>
            </nav>

            {{-- Log Out gets pushed to the very bottom of the sidebar via CSS (margin-top: auto) --}}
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