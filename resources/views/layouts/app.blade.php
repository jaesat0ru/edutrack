<!DOCTYPE html>
<html lang="en" data-motion="full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EduTrack')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @yield('page-css')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/group-nav.css') }}">
    <link rel="stylesheet" href="{{ asset('css/group-nav-layer.css') }}">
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
                    // One "Manage Group" item, whatever the number of groups the student leads.
                    // With several groups it opens a small popup list to pick from.
                    $navLedGroups = auth()->user()?->ledWorkgroups()->with('subject:id,code')->orderBy('name')->get(['id', 'name', 'subject_id']) ?? collect();
                    $routeGroup = request()->route('workgroup');
                    $currentGroupId = (int) ($routeGroup instanceof \App\Models\Workgroup ? $routeGroup->id : $routeGroup);
                    $onLedGroupPage = request()->routeIs('workgroups.tasks.*') && $navLedGroups->contains(fn ($group) => (int) $group->id === $currentGroupId);
                @endphp
                <a href="{{ route('tasks.index') }}" class="sidebar__link {{ request()->routeIs('tasks.*') ? 'sidebar__link--active' : '' }}">
                    <img src="{{ asset('icons/check-list.svg') }}" alt="" class="sidebar__link-icon">
                    <span>My Tasks</span>
                </a>
                @if ($navLedGroups->count() === 1)
                    <a href="{{ route('workgroups.tasks.index', $navLedGroups->first()) }}" class="sidebar__link {{ $onLedGroupPage ? 'sidebar__link--active' : '' }}">
                        <img src="{{ asset('icons/people.png') }}" alt="" class="sidebar__link-icon">
                        <span>Manage Group</span>
                    </a>
                @elseif ($navLedGroups->count() > 1)
                    <details class="nav-groups" data-nav-groups>
                        <summary class="sidebar__link {{ $onLedGroupPage ? 'sidebar__link--active' : '' }}">
                            <img src="{{ asset('icons/people.png') }}" alt="" class="sidebar__link-icon">
                            <span>Manage Group</span>
                            <svg class="nav-groups__caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                        </summary>
                        <div class="nav-groups__menu">
                            <p class="nav-groups__title">Choose a group</p>
                            @foreach ($navLedGroups as $navLedGroup)
                                <a href="{{ route('workgroups.tasks.index', $navLedGroup) }}" class="nav-groups__item {{ $onLedGroupPage && $currentGroupId === (int) $navLedGroup->id ? 'nav-groups__item--active' : '' }}">
                                    <strong>{{ $navLedGroup->subject?->code ?? $navLedGroup->name }}</strong>
                                    <small>{{ $navLedGroup->name }}</small>
                                </a>
                            @endforeach
                        </div>
                    </details>
                    <script>
                        (function () {
                            const box = document.currentScript.previousElementSibling;
                            const summary = box.querySelector('summary');
                            const menu = box.querySelector('.nav-groups__menu');

                            // Show the list beside the sidebar, level with the item.
                            box.addEventListener('toggle', () => {
                                if (!box.open) {
                                    return;
                                }
                                const item = summary.getBoundingClientRect();
                                const sidebar = box.closest('.sidebar').getBoundingClientRect();
                                menu.style.top = Math.max(8, item.top - 8) + 'px';
                                menu.style.left = (sidebar.right + 8) + 'px';
                            });
                            document.addEventListener('click', event => {
                                if (box.open && !box.contains(event.target)) {
                                    box.open = false;
                                }
                            });
                            document.addEventListener('keydown', event => {
                                if (event.key === 'Escape' && box.open) {
                                    box.open = false;
                                    summary.focus();
                                }
                            });
                        })();
                    </script>
                @endif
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

    <script src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
    <script src="{{ asset('js/vendor/ScrollTrigger.min.js') }}" defer></script>
    <script src="{{ asset('js/vendor/lenis.min.js') }}" defer></script>
    <script src="{{ asset('js/edutrack-motion.js') }}" defer></script>
</body>
</html>