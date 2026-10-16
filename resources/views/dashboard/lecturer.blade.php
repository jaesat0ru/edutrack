<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/lecturer-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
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
                <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <div class="avatar-dropdown">
                    <a href="{{ route('settings') }}" class="avatar-dropdown__item">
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
                <a class="side-nav__link side-nav__link--active" href="{{ route('lecturer.dashboard') }}" aria-current="page">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="3" width="16" height="18" rx="2" stroke="#fff" stroke-width="1.6"/>
                        <path d="M8 8h8M8 12h8M8 16h5" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Dashboard
                </a>
                <a class="side-nav__link" href="{{ route('lecturer.plagiarism.checker') }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 3h7l4 4v14H7V3Z" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M14 3v4h4" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M9.5 13h5M9.5 16.5h3" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Plagiarism Check
                </a>
                <a class="side-nav__link" href="{{ route('settings') }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="3" stroke="#fff" stroke-width="1.6"/>
                        <path d="M12 2.5v2.2M12 19.3v2.2M4.2 12H2M22 12h-2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M18.7 5.3l-1.6 1.6M6.9 17.1l-1.6 1.6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Settings
                </a>
            </nav>

            <div class="sidebar-tools">
                <label class="search-box" for="subject-search">
                    <span aria-hidden="true">⌕</span>
                    <input id="subject-search" type="search" placeholder="Search subjects">
                </label>
            </div>

            {{-- Step 1: only subjects here. Groups appear after a class is chosen. --}}
            <div class="group-list" aria-label="Your subjects">
                @forelse ($subjectCards as $card)
                    @php $groupCount = $groupCounts[$card['subject']->id] ?? 0; @endphp
                    <a class="group-item"
                       href="{{ route('lecturer.subjects.show', $card['subject']) }}"
                       data-search="{{ mb_strtolower($card['subject']->code.' '.$card['subject']->name) }}">
                        <span class="group-item__dot" aria-hidden="true"></span>
                        <span class="group-item__copy">
                            <strong>{{ $card['subject']->code }}</strong>
                            <small>{{ $card['classes']->count() }} {{ $card['classes']->count() === 1 ? 'class' : 'classes' }} · {{ $groupCount }} {{ $groupCount === 1 ? 'group' : 'groups' }}</small>
                        </span>
                    </a>
                @empty
                    <p class="sidebar-empty">No subjects yet.</p>
                @endforelse
                @if ($subjectCards->isNotEmpty())
                    <p class="sidebar-empty" id="no-matching-subjects" hidden>No subjects match your search.</p>
                @endif
            </div>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">Log out</button>
            </form>
        </aside>

        <main class="main-content">

            @if (session('status'))
                <p class="task-assignment-status" role="status">{{ session('status') }}</p>
            @endif

            <div class="page-heading">
                <h1>Subjects and Classes</h1>
            </div>

            @if ($subjectCards->isEmpty())
                <div class="empty-state">
                    <p class="empty-state__text">No subjects yet. Ask the admin to assign a class to you in Manage Classes.</p>
                </div>
            @else
                <div class="subject-grid">
                    @foreach ($subjectCards as $card)
                        <section class="subject-card">
                            <h2 class="subject-card__title">
                                <a class="subject-card__link" href="{{ route('lecturer.subjects.show', $card['subject']) }}">{{ $card['subject']->code }}</a>
                            </h2>
                            <p class="subject-card__name">{{ $card['subject']->name }}</p>
                            <ul class="class-list">
                                @foreach ($card['classes'] as $className)
                                    <li>
                                        <a class="class-link" href="{{ route('lecturer.classes.show', [$card['subject'], $className]) }}">{{ $className }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif

        </main>
    </div>

    <script>
        // Search the subject list in the sidebar.
        const subjectSearch = document.getElementById('subject-search');
        const subjectItems = [...document.querySelectorAll('.group-item')];
        const noMatchingSubjects = document.getElementById('no-matching-subjects');

        subjectSearch.addEventListener('input', () => {
            const term = subjectSearch.value.trim().toLocaleLowerCase();
            let visible = 0;
            subjectItems.forEach(item => {
                item.hidden = !item.dataset.search.includes(term);
                if (!item.hidden) visible++;
            });
            if (noMatchingSubjects) noMatchingSubjects.hidden = visible > 0;
        });
    </script>
</body>
</html>