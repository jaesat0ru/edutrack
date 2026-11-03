<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EduTrack')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @yield('page-css')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}">
</head>
<body>
    @include('partials.mobile-nav')

    <header class="topbar">
        <div class="topbar__logo">
            <img src="{{ asset('images/logo(3).png') }}" alt="EduTrack logo" class="topbar__logo-img">
            <img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="topbar__brand-img">
        </div>
        <div class="topbar__user">
            <div class="topbar__user-text">
                <span class="topbar__username">{{ auth()->user()->name ?? 'User' }}</span>
                <span class="topbar__program">{{ auth()->user()->course ?? '' }}</span>
            </div>
            <a href="{{ url('/settings') }}" class="topbar__avatar-link" aria-label="Go to Settings">
                @if (auth()->user()?->profile_photo_path)
                    {{-- The photo uploaded in Settings; the grey icon is only for users without one. --}}
                    <img src="{{ \App\Support\UploadUrl::publicFile(auth()->user()->profile_photo_path) }}" alt="" class="topbar__avatar">
                @else
                <svg viewBox="0 0 100 100" class="topbar__avatar">
                    <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                    <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                    <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
                </svg>
                @endif
            </a>
        </div>
    </header>

    <div class="layout">

        <aside class="sidebar">
            <nav class="sidebar__nav">
                <a href="{{ route('student-dashboard') }}" class="sidebar__link {{ request()->routeIs('student-dashboard') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/clipboard-text.png') }}" alt="" class="sidebar__link-icon">
                    <span>Dashboard</span>
                </a>
                @php
                    // One "Manage" link per group the student leads (a student can lead in several subjects).
                    $navLedGroups = auth()->user()?->ledWorkgroups()->with('subject:id,code')->orderBy('name')->get(['id', 'name', 'subject_id']) ?? collect();
                    $routeGroup = request()->route('workgroup');
                    $currentGroupId = (int) ($routeGroup instanceof \App\Models\Workgroup ? $routeGroup->id : $routeGroup);
                @endphp
                <a href="{{ route('tasks.index') }}" class="sidebar__link {{ request()->routeIs('tasks.*') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/check-list.svg') }}" alt="" class="sidebar__link-icon">
                    <span>My Tasks</span>
                </a>
                @foreach ($navLedGroups as $navLedGroup)
                    <a href="{{ route('workgroups.tasks.index', $navLedGroup) }}" class="sidebar__link {{ request()->routeIs('workgroups.tasks.*') && $currentGroupId === (int) $navLedGroup->id ? 'sidebar__link--active' : '' }}">
                        <img src="{{ asset('icons/people.png') }}" alt="" class="sidebar__link-icon">
                        <span>{{ $navLedGroups->count() > 1 ? 'Manage '.($navLedGroup->subject?->code ?? $navLedGroup->name) : 'Manage Group' }}</span>
                    </a>
                @endforeach
                <a href="{{ route('contribution.index') }}" class="sidebar__link {{ request()->routeIs('contribution.index') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/chart.svg') }}" alt="" class="sidebar__link-icon">
                    <span>Contribution</span>
                </a>
                <a href="{{ route('cgpa-planner') }}" class="sidebar__link {{ request()->routeIs('cgpa-planner') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/book.png') }}" alt="" class="sidebar__link-icon">
                    <span>CGPA Planner</span>
                </a>
                <a href="{{ route('history') }}" class="sidebar__link {{ request()->routeIs('history') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/gift.png') }}" alt="" class="sidebar__link-icon">
                    <span>History</span>
                </a>
                <a href="{{ url('/settings') }}" class="sidebar__link {{ request()->is('settings') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/setting-2.png') }}" alt="" class="sidebar__link-icon">
                    <span>Settings</span>
                </a>

                <div class="sidebar__divider"></div>
            </nav>

            <div class="sidebar__bottom">
                <form method="POST" action="{{ route('logout') }}" class="sidebar__logout-form">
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