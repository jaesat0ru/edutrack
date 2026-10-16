<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Plagiarism Checker | EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/plagiarism-checker.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('css/plagiarism-scan.css') }}">
    <script src="{{ asset('js/final-submissions.js') }}" defer></script>
    <script src="{{ asset('js/plagiarism-checker.js') }}" defer></script>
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
            <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
        </div>
    </header>

    <div class="workspace">
        <aside class="sidebar">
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
                    <input id="group-search" type="search" placeholder="Search groups">
                </label>
                <label class="filter-label" for="subject-filter">Filter by subject</label>
                <select id="subject-filter" class="subject-filter">
                    <option value="">All subjects</option>
                    @foreach ($workgroups->pluck('subject.code')->filter()->unique() as $subjectCode)
                        <option value="{{ $subjectCode }}">{{ $subjectCode }}</option>
                    @endforeach
                </select>
            </div>

            <div class="group-list" id="group-list" aria-label="Your workgroups">
                @forelse ($workgroups as $workgroup)
                    <button class="group-item {{ $loop->first ? 'group-item--selected' : '' }}" type="button"
                        data-workgroup-id="{{ $workgroup->id }}"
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
            <div class="page-heading">
                <div>
                    <p class="eyebrow">ACADEMIC INTEGRITY</p>
                    <h1>Plagiarism Checker</h1>
                </div>
                <span class="heading-rule" aria-hidden="true"></span>
            </div>

            <section class="work-area" aria-label="Similarity check">
                <article class="panel score-panel">
                    <h2>Similarity score</h2>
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
                    <div class="gauge-legend"><span><i class="legend-dot legend-dot--high"></i>High</span><span><i class="legend-dot legend-dot--low"></i>Low</span></div>
                </article>

                <article class="panel upload-panel">
                    <form id="plagiarism-form" action="{{ route('plagiarism.check') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="workgroup_id" id="selected-workgroup" value="{{ $workgroups->first()?->id }}">
                        <input type="file" name="file" id="pdf-file" accept=".pdf,application/pdf" hidden required>
                        <div class="dropzone" id="dropzone" tabindex="0" role="button" aria-controls="pdf-file" aria-label="Choose or drop a PDF file">
                            <svg class="document-icon" viewBox="0 0 48 48" aria-hidden="true">
                                <path d="M28 5H13a3 3 0 0 0-3 3v32a3 3 0 0 0 3 3h22a3 3 0 0 0 3-3V17z" fill="none" stroke="currentColor" stroke-width="2"/>
                                <path d="M28 5v12h10M17 25h17M17 32h17M17 18h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                <path d="M33 3v9m-4.5-4.5h9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                            <button class="choose-file" type="button" id="choose-file">Upload PDF</button>
                            <p class="dropzone__hint">Drop a PDF here or choose a file</p>
                            <p class="file-name" id="file-name" aria-live="polite">PDF only · Up to 5 MB</p>
                        </div>
                        <button class="generate-button" id="generate-button" type="submit" {{ $workgroups->isEmpty() ? 'disabled' : '' }}>
                            <span class="button-spinner" aria-hidden="true"></span>
                            <span class="button-label">Generate report</span>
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
                            <li data-scan-step>Comparing with other groups in the subject</li>
                            <li data-scan-step>Calculating similarity</li>
                        </ol>
                    </div>
                </article>
            </section>

            @if (isset($finalReports))
                <section class="panel" aria-labelledby="final-heading" id="final-submissions">
                    <p class="eyebrow">FROM TEAM LEADERS</p>
                    <h2 id="final-heading">Final submissions</h2>

                    @include('partials.eu-alerts')

                    @if ($finalReports->isEmpty())
                        <p class="empty-results">No group has submitted a final file yet.</p>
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

            <section class="panel results-panel" aria-labelledby="results-heading">
                <div class="results-heading">
                    <div>
                        <p class="eyebrow">LATEST ACTIVITY</p>
                        <h2 id="results-heading">Recent results</h2>
                    </div>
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
                        <p class="empty-results" id="empty-results">No plagiarism checks yet. Select a workgroup and upload a PDF to begin.</p>
                    @endforelse
                </div>
            </section>
            <footer class="page-footer">Submissions are stored privately and checked against reports in the same subject.</footer>
        </main>
    </div>
</body>
</html>
