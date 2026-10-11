@php
    $subjects = collect($subjects ?? []);
    $subject  = $subjects->firstWhere('id', (int) request('subject'));
    $class    = $subject ? collect($subject->classes ?? [])->firstWhere('id', (int) request('class')) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Lecturer') | EduTrack</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/lecturer-dashboard.css') }}">
    @stack('styles')
</head>
<body>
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
                <a href="{{ url('/lecturer/settings') }}" class="user-avatar-link" aria-label="Go to Settings">
                    <svg viewBox="0 0 100 100" class="user-avatar-svg">
                        <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                        <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                        <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
                    </svg>
                </a>
                <div class="avatar-dropdown">
                    <a href="{{ url('/lecturer/settings') }}" class="avatar-dropdown__item">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="12" cy="8" r="4" stroke="#fff" stroke-width="1.6"/>
                            <path d="M4 20c1.5-4 5-6 8-6s6.5 2 8 6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        Profile
                    </a>
                    <div class="avatar-dropdown__divider"></div>
                    <form method="POST" action="{{ route('logout') }}" class="avatar-dropdown__form">
                        @csrf
                        <button type="submit" class="avatar-dropdown__item avatar-dropdown__item--button">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M14 15l4-3-4-3M18 12H9" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Log Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="workspace">
        <aside class="sidebar">
            <nav class="side-nav" aria-label="Lecturer navigation">
                <a class="side-nav__link {{ request()->routeIs('lecturer.dashboard') ? 'side-nav__link--active' : '' }}" href="{{ route('lecturer.dashboard') }}">
                    <img src="{{ asset('icons/clipboard-text.png') }}" alt="" class="nav-icon">
                    Dashboard
                </a>
                <a class="side-nav__link {{ request()->routeIs('lecturer.plagiarism.*') ? 'side-nav__link--active' : '' }}" href="{{ route('lecturer.plagiarism.checker') }}">
                    <img src="{{ asset('icons/book.png') }}" alt="" class="nav-icon">
                    Plagiarism Check
                </a>
                <a class="side-nav__link {{ request()->is('lecturer/settings') ? 'side-nav__link--active' : '' }}" href="{{ url('/lecturer/settings') }}">
                    <img src="{{ asset('icons/setting-2.png') }}" alt="" class="nav-icon">
                    Settings
                </a>
            </nav>

            <div class="sidebar-tools">
                <label class="search-box" for="subject-search">
                    <span aria-hidden="true">⌕</span>
                    <input id="subject-search" type="search" placeholder="Search">
                </label>
                <label class="filter-label" for="subject-filter">Filter by Subject</label>
                <select id="subject-filter" class="subject-filter">
                    <option value="">All subjects</option>
                    @foreach ($subjects as $s)
                        <option value="{{ $s->id }}">{{ $s->code }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Inside a class this lists its groups; everywhere else it lists subjects --}}
            <div class="group-list" aria-label="{{ $class ? 'Groups' : 'Subjects' }}">
                @if ($class)
                    @foreach (collect($class->groups ?? []) as $g)
                        @php $gStatus = $g->status ?? 'Active'; @endphp
                        <a class="group-item {{ request('group') == $g->id ? 'group-item--selected' : '' }}"
                           href="{{ route('lecturer.dashboard', ['subject' => $subject->id, 'class' => $class->id, 'group' => $g->id]) }}"
                           data-subject="{{ $subject->id }}"
                           data-search="{{ strtolower($subject->code.' '.$class->name.' '.$g->name) }}">
                            <span class="group-item__dot {{ $gStatus === 'Active' ? '' : 'group-item__dot--warn' }}" aria-hidden="true"></span>
                            <span class="group-item__copy">
                                <strong>{{ $subject->code }} - {{ $g->name }}</strong>
                                <small>{{ $gStatus }}</small>
                            </span>
                        </a>
                    @endforeach
                @else
                    @foreach ($subjects as $s)
                        <a class="group-item {{ request('subject') == $s->id ? 'group-item--selected' : '' }}"
                           href="{{ route('lecturer.dashboard', ['subject' => $s->id]) }}"
                           data-subject="{{ $s->id }}"
                           data-search="{{ strtolower($s->code.' '.($s->name ?? '')) }}">
                            <span class="group-item__dot" aria-hidden="true"></span>
                            <span class="group-item__copy">
                                <strong>{{ $s->code }}</strong>
                                <small>{{ $s->status ?? 'Active' }}</small>
                            </span>
                        </a>
                    @endforeach
                @endif

                @if ($subjects->isEmpty())
                    <p class="sidebar-empty">No subjects added yet. Use "+ Add Task" below to get started.</p>
                @endif
            </div>

            <button class="add-task-button" type="button" id="open-add-task">+ Add Task</button>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M14 15l4-3-4-3M18 12H9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Log out
                </button>
            </form>
        </aside>

        <main class="main-content">
            @yield('content')
        </main>
    </div>

    @include('layouts.partials.lecturer-add-task')

    <script>
        // Sidebar search + subject filter
        (() => {
            const search = document.getElementById('subject-search');
            const filter = document.getElementById('subject-filter');
            const items = [...document.querySelectorAll('.group-list .group-item')];
            const apply = () => {
                const q = search.value.trim().toLowerCase();
                items.forEach(item => {
                    item.hidden = !(item.dataset.search.includes(q) && (!filter.value || item.dataset.subject === filter.value));
                });
            };
            search.addEventListener('input', apply);
            filter.addEventListener('change', apply);
        })();
    </script>
    @stack('scripts')
</body>
</html>