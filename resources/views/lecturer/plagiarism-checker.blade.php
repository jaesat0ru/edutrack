@extends('layouts.lecturer')

@section('title', 'Plagiarism Checker')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/plagiarism-checker.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/plagiarism-checker.js') }}" defer></script>
@endpush

@section('content')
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
            <div class="gauge" id="gauge" data-score="{{ min(100, max(0, $latestScore)) }}" role="img" aria-label="Latest similarity score {{ number_format($latestScore, 0) }} percent">
                <svg class="gauge__svg" viewBox="0 0 240 145" aria-hidden="true">
                    <path class="gauge__track" d="M 20 122 A 100 100 0 0 1 220 122"></path>
                    <path class="gauge__low" d="M 20 122 A 100 100 0 0 1 120 22"></path>
                    <path class="gauge__high" d="M 120 22 A 100 100 0 0 1 220 122"></path>
                    <g class="gauge__needle" id="gauge-needle">
                        <line x1="120" y1="122" x2="120" y2="30"></line>
                        <path d="M120 19 L114 33 L126 33 Z"></path>
                    </g>
                    <circle cx="120" cy="122" r="5" class="gauge__hub"></circle>
                    <text class="gauge__value" id="gauge-value" x="38" y="115" text-anchor="middle">{{ number_format($latestScore, 0) }}%</text>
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
        </article>
    </section>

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
                    $description = $check->status === 'completed'
                        ? number_format((float) $check->similarity_score, 0).'% similarity detected'.($match ? ' with '.$match : '')
                        : (data_get($check->details, 'error') ?? 'Check '.$check->status.'.');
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
                    <span class="result-score {{ $check->status === 'completed' ? '' : 'result-score--failed' }}">{{ $check->status === 'completed' ? number_format((float) $check->similarity_score, 0).'%' : ucfirst($check->status) }}</span>
                </article>
            @empty
                <p class="empty-results" id="empty-results">No plagiarism checks yet. Upload a PDF to begin.</p>
            @endforelse
        </div>
    </section>
    <footer class="page-footer">Submissions are stored privately and checked against reports in the same subject.</footer>
@endsection