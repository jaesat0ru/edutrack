@extends('layouts.lecturer-settings')

@section('title', $workgroup->name.' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-analytics.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student-picker.css') }}">
    <link rel="stylesheet" href="{{ asset('css/member-photos.css') }}">
@endsection

@section('content')
    @php
        $subject = $workgroup->subject;
        $className = $workgroup->classLabel();
        $riskText = $stats['plagiarism_risk'] === 'None' ? 'Not checked' : $stats['plagiarism_risk'].' ('.number_format($stats['plagiarism_score'], 0).'%)';
    @endphp

    <nav class="lc-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('lecturer.dashboard') }}">Subjects and Classes</a> ›
        @if ($subject)
            <a href="{{ route('lecturer.subjects.show', $subject) }}">{{ $subject->code }}</a> ›
            <a href="{{ route('lecturer.classes.show', [$subject, $className]) }}">{{ $className }}</a> ›
        @endif
        <span>{{ $workgroup->name }}</span>
    </nav>

    <div class="lc-heading-row la-monitor-head">
        {{-- The leader line sits inside the title block, so the buttons can wrap without covering it. --}}
        <div class="page-heading">
            <h1>{{ $subject?->code ?? 'No subject' }} - {{ $className }}: {{ $workgroup->name }}</h1>
            <p class="la-monitor-head__sub">
                Leader: {{ $workgroup->teamLeader?->name ?? 'Not chosen yet' }}
                · Participation: {{ $stats['status_label'] }}
                @if ($workgroup->isFinalized()) · Final file submitted {{ $workgroup->finalized_at->format('d M Y') }} @endif
            </p>
        </div>
        <div class="la-heading-actions">
            <form method="POST" action="{{ route('reports.store') }}">
                @csrf
                <input type="hidden" name="workgroup_id" value="{{ $workgroup->id }}">
                <button type="submit" class="lc-button la-button">Generate progress report</button>
            </form>
            {{-- Back to the class's group list, to open another group. --}}
            <a class="lc-button lc-button--ghost"
               href="{{ $subject ? route('lecturer.classes.show', [$subject, $className]) : route('lecturer.dashboard') }}">← Back to {{ $subject ? $className.' groups' : 'dashboard' }}</a>
        </div>
    </div>

    @if (session('status'))<div class="la-alert la-alert--success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="la-alert la-alert--error" role="alert">{{ $errors->first() }}</div>@endif

    <div class="dashboard-top-row">
        <div>
            <h2 class="section-title">Group Monitoring</h2>
            <div class="stat-cards">
                <div class="stat-card">
                    <span class="stat-card__icon stat-card__icon--purple" aria-hidden="true">📈</span>
                    <div class="lc-stat-copy">
                        <p class="stat-card__label">Overall Progress</p>
                        <p class="stat-card__value">{{ $stats['overall_progress'] }}%</p>
                        <div class="stat-card__bar"><div class="stat-card__bar-fill" style="width: {{ min(100, max(0, $stats['overall_progress'])) }}%"></div></div>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon stat-card__icon--orange" aria-hidden="true">👥</span>
                    <div class="lc-stat-copy">
                        <p class="stat-card__label">Contribution</p>
                        {{-- Colour follows the meaning: green = balanced, orange = imbalanced. --}}
                        <p class="stat-card__value la-tone--{{ ['Balanced' => 'good', 'Imbalanced' => 'warn'][$stats['contribution_status']] ?? 'none' }}">{{ $stats['contribution_status'] }}</p>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon stat-card__icon--teal" aria-hidden="true">🔍</span>
                    <div class="lc-stat-copy">
                        <p class="stat-card__label">Plagiarism Risk</p>
                        {{-- High = red, Medium = orange, Low = green, not checked = grey. --}}
                        <p class="stat-card__value la-tone--{{ ['High' => 'bad', 'Medium' => 'warn', 'Low' => 'good'][$stats['plagiarism_risk']] ?? 'none' }}">{{ $riskText }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-card alerts-card">
            <h2 class="dashboard-card__title">Alerts</h2>
            @if (empty($stats['alerts']))
                <p class="lc-empty">No alerts. This group is on track.</p>
            @else
                <ul class="alert-list">
                    @foreach ($stats['alerts'] as $alert)
                        <li class="alert-item">
                            <span class="alert-item__icon alert-item__icon--danger" aria-hidden="true">!</span>
                            <span>{{ $alert['message'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="dashboard-card">
        <h2 class="dashboard-card__title">Member Contribution</h2>
        @if ($stats['members']->isEmpty())
            <p class="lc-empty">This group has no members yet.</p>
        @else
            <div class="lc-table-wrap">
                <table class="member-table">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Contribution</th>
                            <th title="Active = worked on a task recently or has approved work">Participation</th>
                            <th>Task Deadline Status</th>
                            <th>Academic Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $shownContribution = \App\Services\ContributionService::wholePercentages(collect($stats['members'])->pluck('contribution')->all()); @endphp
                        @foreach ($stats['members'] as $member)
                            <tr>
                                <td>
                                    <span class="member-photo-name">
                                        @include('admin.partials.avatar', ['user' => $member, 'size' => 'sm'])
                                        <span>
                                            {{ $member['name'] }}
                                            @if ((int) $member['id'] === (int) $workgroup->team_leader_id) <small class="lc-leader-tag">Leader</small> @endif
                                        </span>
                                    </span>
                                </td>
                                <td>
                                    <span class="contribution-bar"><span class="contribution-bar__fill" style="display:block; width: {{ min(100, max(0, $member['contribution'])) }}%"></span></span>
                                    <span class="contribution-bar__pct">{{ $shownContribution[$loop->index] ?? 0 }}%</span>
                                </td>
                                <td>
                                    <span class="status-pill {{ $member['status'] === 'Active' ? 'status-pill--active' : 'status-pill--inactive' }}">{{ $member['status'] }}</span>
                                </td>
                                <td>
                                    <span class="status-pill {{ $member['deadline_status'] === 'Overdue' ? 'status-pill--inactive' : 'status-pill--active' }}">{{ $member['deadline_status'] }}</span>
                                </td>
                                <td>
                                    @php
                                        $risk = $member['academic_risk'];
                                        $why = array_merge($risk['reasons'], $risk['warnings']);
                                    @endphp
                                    <span class="status-pill la-pill--{{ $risk['level'] }}">{{ $risk['status'] }}</span>
                                    @if ($why !== [])
                                        <small class="la-pill-why">{{ ucfirst(implode('; ', $why)) }}</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="dashboard-card la-reports-card">
        <h2 class="dashboard-card__title">Progress Reports</h2>
        @if ($reports->isEmpty())
            <p class="lc-empty">No reports yet. Click "Generate progress report" to create the first one.</p>
        @else
            <ul class="la-report-list">
                @foreach ($reports as $report)
                    <li class="la-report-list__item">
                        <div>
                            <strong>{{ $report->title }}</strong>
                            <small>Generated {{ $report->created_at->format('d M Y, h:i A') }}</small>
                        </div>
                        <a class="lc-button lc-button--ghost la-button--small" href="{{ route('reports.show', $report) }}">Open</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <p class="lc-actions">
        <a class="lc-button" href="{{ route('workgroups.tasks.index', $workgroup) }}">Open group tasks</a>
        <a class="lc-button lc-button--ghost" href="{{ route('lecturer.plagiarism.checker') }}">Plagiarism checker</a>
    </p>
@endsection
