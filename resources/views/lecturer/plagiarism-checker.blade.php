<!DOCTYPE html>
<html lang="en" data-motion="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Plagiarism Checker | EduTrack</title>
    {{-- Same base styles as the lecturer dashboard, so the page looks like the rest of the lecturer side. --}}
    <link rel="stylesheet" href="{{ asset('css/lecturer-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('css/plagiarism-page.css') }}">
    <link rel="stylesheet" href="{{ asset('css/plagiarism-scan.css') }}">
    <script src="{{ asset('js/final-submissions.js') }}" defer></script>
    <script src="{{ asset('js/plagiarism-checker.js') }}" defer></script>
    <script src="{{ asset('js/plagiarism-compare.js') }}" defer></script>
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
                    <a href="{{ route('settings') }}" class="avatar-dropdown__item">Profile</a>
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
                <a class="side-nav__link" href="{{ route('lecturer.dashboard') }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <rect x="4" y="3" width="16" height="18" rx="2" stroke="#fff" stroke-width="1.6"/>
                        <path d="M8 8h8M8 12h8M8 16h5" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Dashboard
                </a>
                <a class="side-nav__link side-nav__link--active" href="{{ route('lecturer.plagiarism.checker') }}" aria-current="page">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M7 3h7l4 4v14H7V3Z" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M14 3v4h4" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M9.5 13h5M9.5 16.5h3" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Plagiarism Check
                </a>
                <a class="side-nav__link" href="{{ route('settings') }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <circle cx="12" cy="12" r="3" stroke="#fff" stroke-width="1.6"/>
                        <path d="M12 2.5v2.2M12 19.3v2.2M4.2 12H2M22 12h-2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M18.7 5.3l-1.6 1.6M6.9 17.1l-1.6-1.6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Settings
                </a>
            </nav>

            <div class="sidebar-tools">
                <label class="search-box" for="group-search">
                    <span aria-hidden="true">⌕</span>
                    <input id="group-search" type="search" placeholder="Search">
                </label>
                <label class="filter-label" for="subject-filter">Filter by Subject</label>
                <select id="subject-filter" class="subject-filter">
                    <option value="">All subjects</option>
                    @foreach ($workgroups->pluck('subject.code')->filter()->unique() as $subjectCode)
                        <option value="{{ $subjectCode }}">{{ $subjectCode }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Choosing a group here sets which group an uploaded PDF belongs to. --}}
            <div class="group-list" id="group-list" aria-label="Your workgroups">
                @forelse ($workgroups as $workgroup)
                    <button class="group-item pc-group-item {{ $loop->first ? 'group-item--selected' : '' }}" type="button"
                        data-workgroup-id="{{ $workgroup->id }}"
                        data-class-id="{{ $workgroup->course_class_id }}"
                        data-subject-code="{{ $workgroup->subject?->code }}"
                        data-search-text="{{ strtolower(($workgroup->subject?->code ?? '').' '.$workgroup->name) }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <span class="group-item__dot" aria-hidden="true"></span>
                        <span class="group-item__copy">
                            <strong>{{ $workgroup->subject?->code ?? 'Subject' }} · {{ $workgroup->name }}</strong>
                            <small>{{ $workgroup->subject?->name ?? 'Subject not assigned' }}</small>
                        </span>
                    </button>
                @empty
                    <p class="sidebar-empty">No workgroups are assigned to you yet.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">Log out</button>
            </form>
        </aside>

        <main class="main-content">
            <div class="page-heading pc-heading">
                <h1>Plagiarism Checker</h1>
                <p class="pc-lead">Each group's PDF is compared with the other groups in the same class.</p>
            </div>

            @include('partials.eu-alerts')

            {{-- 1. Compare groups in a class. Opens on ?class= (from the class page) when it is one of this lecturer's classes. --}}
            @php
                $openClassId = $classes->pluck('id')->contains((int) request('class')) ? (int) request('class') : $classes->first()['id'] ?? null;
            @endphp
            <section class="pc-card" aria-labelledby="compare-heading" id="compare"
                     data-compare-url="{{ route('lecturer.plagiarism.compare') }}"
                     data-class-url="{{ route('lecturer.plagiarism.class', ['courseClass' => '__ID__']) }}">
                <div class="pc-card__head">
                    <div>
                        <h2 id="compare-heading">Compare groups in a class</h2>
                        <p class="pc-hint">Uses the final PDF the team leader submitted, or the latest PDF you uploaded for the group.</p>
                    </div>
                    @if ($classes->isNotEmpty())
                        <label class="pc-field">
                            <span>Class</span>
                            <select id="pc-class" class="pc-select">
                                @foreach ($classes as $class)
                                    <option value="{{ $class['id'] }}" @selected($class['id'] === $openClassId)>{{ $class['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                </div>

                @if ($classes->isEmpty())
                    <p class="pc-empty">None of your groups is in a class yet. Groups are compared with the other groups of their class.</p>
                @else
                    @foreach ($classes as $class)
                        <div class="pc-class" data-class-id="{{ $class['id'] }}" @if ($class['id'] !== $openClassId) hidden @endif>
                            <table class="pc-table">
                                <thead><tr><th>Group</th><th>PDF used</th><th>From</th></tr></thead>
                                <tbody>
                                    @foreach ($class['groups'] as $group)
                                        <tr>
                                            <td><strong>{{ $group['name'] }}</strong></td>
                                            <td>{{ $group['file'] ?? '—' }}</td>
                                            <td>
                                                @if ($group['file'] === null)
                                                    <span class="pc-pill pc-pill--none">No PDF yet</span>
                                                @elseif ($group['final'])
                                                    <span class="pc-pill pc-pill--final">Final file · {{ $group['date'] }}</span>
                                                @else
                                                    <span class="pc-pill">Uploaded · {{ $group['date'] }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            @php
                                // Start on two groups that have a PDF, so "Compare" works straight away.
                                $ready = collect($class['groups'])->whereNotNull('file')->pluck('id')->values();
                                $all = collect($class['groups'])->pluck('id')->values();
                                $leftId = $ready->get(0) ?? $all->get(0);
                                $rightId = $ready->get(1) ?? $all->first(fn ($id) => $id !== $leftId);
                            @endphp
                            <div class="pc-controls">
                                <label class="pc-field">
                                    <span>Group A</span>
                                    <select class="pc-select" data-pick="left">
                                        @foreach ($class['groups'] as $group)
                                            <option value="{{ $group['id'] }}" @selected($group['id'] === $leftId)>{{ $group['name'] }}{{ $group['file'] === null ? ' (no PDF)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <span class="pc-vs" aria-hidden="true">vs</span>
                                <label class="pc-field">
                                    <span>Group B</span>
                                    <select class="pc-select" data-pick="right">
                                        @foreach ($class['groups'] as $group)
                                            <option value="{{ $group['id'] }}" @selected($group['id'] === $rightId)>{{ $group['name'] }}{{ $group['file'] === null ? ' (no PDF)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button type="button" class="pc-btn" data-compare-pair @disabled(count($class['groups']) < 2)>Compare</button>
                                <button type="button" class="pc-btn pc-btn--ghost" data-compare-class @disabled(count($class['groups']) < 2)>Check whole class</button>
                            </div>
                        </div>
                    @endforeach

                    <p class="form-message" id="pc-message" role="status" aria-live="polite"></p>
                    <div id="pc-results" aria-live="polite"></div>
                @endif
            </section>

            {{-- 2. Latest score + check a new PDF --}}
            <section class="pc-row" aria-label="Similarity check">
                <article class="pc-card score-panel">
                    <h2>Latest similarity score</h2>
                    <div class="gauge" id="gauge" data-score="{{ $latestScore === null ? '' : min(100, max(0, $latestScore)) }}" role="img" aria-label="{{ $latestScore === null ? 'No similarity score available' : 'Latest similarity score '.number_format($latestScore, 0).' percent' }}">
                        <svg class="gauge__svg" viewBox="0 0 240 145" aria-hidden="true">
                            <path class="gauge__track" d="M 20 122 A 100 100 0 0 1 220 122"></path>
                            <path class="gauge__low" d="M 20 122 A 100 100 0 0 1 120 22"></path>
                            <path class="gauge__high" d="M 120 22 A 100 100 0 0 1 220 122"></path>
                            <g class="gauge__needle" id="gauge-needle">
                                <line x1="120" y1="122" x2="120" y2="30"></line>
                                <path d="M120 19 L114 33 L126 33 Z"></path>
                            </g>
                            <circle cx="120" cy="122" r="5" class="gauge__hub"></circle>
                            <text class="gauge__value" id="gauge-value" x="38" y="115" text-anchor="middle">{{ $latestScore === null ? 'N/A' : number_format($latestScore, 0).'%' }}</text>
                            <text x="20" y="141" class="gauge__endpoint">0%</text>
                            <text x="204" y="141" class="gauge__endpoint">100%</text>
                        </svg>
                    </div>
                    <div class="gauge-legend"><span><i class="legend-dot legend-dot--low"></i>Low (under 30%)</span><span><i class="legend-dot legend-dot--high"></i>High (60% and over)</span></div>
                </article>

                <article class="pc-card upload-panel">
                    <h2>Check a new PDF</h2>
                    <p class="pc-hint">For: <strong id="selected-group-name">{{ $workgroups->first() ? ($workgroups->first()->subject?->code ? $workgroups->first()->subject->code.' · ' : '').$workgroups->first()->name : 'choose a group' }}</strong> (choose another group in the sidebar)</p>
                    <form id="plagiarism-form" action="{{ route('plagiarism.check') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="workgroup_id" id="selected-workgroup" value="{{ $workgroups->first()?->id }}">
                        <input type="file" name="file" id="pdf-file" accept=".pdf,application/pdf" hidden required>
                        <div class="dropzone" id="dropzone" tabindex="0" role="button" aria-controls="pdf-file" aria-label="Choose or drop a PDF file">
                            <svg class="document-icon" viewBox="0 0 48 48" aria-hidden="true">
                                <path d="M28 5H13a3 3 0 0 0-3 3v32a3 3 0 0 0 3 3h22a3 3 0 0 0 3-3V17z" fill="none" stroke="currentColor" stroke-width="2"/>
                                <path d="M28 5v12h10M17 25h17M17 32h17M17 18h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                            <button class="choose-file" type="button" id="choose-file">Choose PDF</button>
                            <p class="dropzone__hint">or drop it here</p>
                            <p class="file-name" id="file-name" aria-live="polite">PDF only · Up to 5 MB</p>
                        </div>
                        <button class="generate-button" id="generate-button" type="submit" {{ $workgroups->isEmpty() ? 'disabled' : '' }}>
                            <span class="button-spinner" aria-hidden="true"></span>
                            <span class="button-label">Check PDF</span>
                        </button>
                        <p class="form-message" id="form-message" role="status" aria-live="polite"></p>
                    </form>
                    <div class="scan-overlay" id="scan-overlay" role="status" aria-live="polite" hidden>
                        <div class="scan-doc" aria-hidden="true">
                            <span class="scan-doc__line"></span>
                            <span class="scan-doc__line"></span>
                            <span class="scan-doc__line scan-doc__line--short"></span>
                            <span class="scan-doc__line"></span>
                            <span class="scan-doc__line scan-doc__line--short"></span>
                            <span class="scan-doc__beam"></span>
                        </div>
                        <p class="scan-overlay__title">Scanning document, please wait…</p>
                        <ol class="scan-steps">
                            <li data-scan-step>Reading PDF text</li>
                            <li data-scan-step>Comparing with other groups in the class</li>
                            <li data-scan-step>Calculating similarity</li>
                        </ol>
                    </div>
                </article>
            </section>

            {{-- 3. Final files from team leaders --}}
            @if (isset($finalReports))
                <section class="pc-card" aria-labelledby="final-heading" id="final-submissions">
                    <h2 id="final-heading">Final submissions</h2>
                    <p class="pc-hint">PDFs the team leaders submitted. Each one is checked automatically when it arrives.</p>

                    @if ($finalReports->isEmpty())
                        <p class="pc-empty">No group has submitted a final file yet.</p>
                    @else
                        <ul class="eu-final-list">
                            @foreach ($finalReports as $finalReport)
                                @php $finalCheck = $finalReport->plagiarismCheck; @endphp
                                <li>
                                    <div>
                                        <strong>{{ $finalReport->workgroup?->subject?->code ? $finalReport->workgroup->subject->code.' · ' : '' }}{{ $finalReport->workgroup?->name }}</strong>
                                        <small>
                                            {{ $finalReport->title }} · submitted {{ $finalReport->created_at?->format('d M Y, h:i A') }}
                                            @if ($finalCheck && $finalCheck->status === 'completed')
                                                · {{ data_get($finalCheck->details, 'outcome') === 'original' ? 'Original (nothing to compare yet)' : number_format((float) $finalCheck->similarity_score, 0).'% similarity' }}
                                            @elseif ($finalCheck)
                                                · check {{ $finalCheck->status }}
                                            @else
                                                · not checked yet
                                            @endif
                                        </small>
                                    </div>
                                    <div class="eu-actions">
                                        <a class="eu-btn eu-btn--ghost eu-btn--small" href="{{ route('final.download', $finalReport->workgroup_id) }}">Download</a>
                                        <button type="button" class="eu-btn eu-btn--small" data-final-check="{{ $finalReport->id }}">
                                            {{ $finalCheck ? 'Check again' : 'Check similarity' }}
                                        </button>
                                        @if ($finalReport->workgroup)
                                            @can('reopen', $finalReport->workgroup)
                                                <form method="POST" action="{{ route('lecturer.workgroups.reopen', $finalReport->workgroup) }}"
                                                      onsubmit="return confirm('Reopen this workgroup? The team leader will be able to upload a new final PDF.');">
                                                    @csrf
                                                    <button type="submit" class="eu-btn eu-btn--danger eu-btn--small">Reopen</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <p class="form-message" id="final-message" role="status" aria-live="polite"></p>
                    @endif
                </section>
            @endif

            {{-- 4. Recent results --}}
            <section class="pc-card results-panel" aria-labelledby="results-heading">
                <div class="pc-card__head">
                    <h2 id="results-heading">Recent results</h2>
                    <span class="result-count">{{ $checks->count() }} shown</span>
                </div>
                <div class="results-list" id="results-list">
                    @forelse ($checks as $check)
                        @php
                            $match = data_get($check->details, 'matches.0.workgroup');
                            $isOriginal = data_get($check->details, 'outcome') === 'original';
                            $description = $isOriginal
                                ? (data_get($check->details, 'message') ?? 'No comparable submissions were available. The submission was marked as original.')
                                : ($check->status === 'completed'
                                    ? number_format((float) $check->similarity_score, 0).'% similarity detected'.($match ? ' with '.$match : '')
                                    : (data_get($check->details, 'error') ?? 'Check '.$check->status.'.'));
                        @endphp
                        <article class="result-row">
                            <time class="result-date" datetime="{{ $check->created_at?->toIso8601String() }}">
                                <span>{{ $check->created_at?->format('M d, Y') }}</span>
                                <small>{{ $check->created_at?->format('h:ia') }}</small>
                            </time>
                            <div class="result-copy">
                                <strong>{{ $description }}</strong>
                                <span>{{ $check->report?->title }} · {{ $check->report?->workgroup?->name }}</span>
                            </div>
                            <span class="result-score {{ $check->status === 'completed' ? '' : 'result-score--failed' }}">{{ $isOriginal ? 'Original' : ($check->status === 'completed' ? number_format((float) $check->similarity_score, 0).'%' : ucfirst($check->status)) }}</span>
                        </article>
                    @empty
                        <p class="pc-empty" id="empty-results">No plagiarism checks yet. Choose a group in the sidebar and upload a PDF to begin.</p>
                    @endforelse
                </div>
            </section>
            <footer class="page-footer">PDFs are stored privately. Other groups can never open them.</footer>
        </main>
    </div>
    <script src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
    <script src="{{ asset('js/vendor/ScrollTrigger.min.js') }}" defer></script>
    <script src="{{ asset('js/edutrack-motion.js') }}" defer></script>
</body>
</html>
