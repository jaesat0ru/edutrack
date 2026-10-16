@extends('layouts.lecturer-settings')

@section('title', $workgroup->name.' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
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

    <div class="lc-heading-row">
        <div class="page-heading">
            <h1>{{ $subject?->code ?? 'No subject' }} - {{ $className }}: {{ $workgroup->name }}</h1>
        </div>
        {{-- Back to the class's group list, to open another group. --}}
        <a class="lc-button lc-button--ghost"
           href="{{ $subject ? route('lecturer.classes.show', [$subject, $className]) : route('lecturer.dashboard') }}">← Back to {{ $subject ? $className.' groups' : 'dashboard' }}</a>
    </div>
    <p class="lc-subtitle">
        Leader: {{ $workgroup->teamLeader?->name ?? 'Not chosen yet' }}
        · Status: {{ $stats['status_label'] }}
        @if ($workgroup->isFinalized()) · Final file submitted {{ $workgroup->finalized_at->format('d M Y') }} @endif
    </p>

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
                        <p class="stat-card__value stat-card__value--orange">{{ $stats['contribution_status'] }}</p>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon stat-card__icon--teal" aria-hidden="true">🔍</span>
                    <div class="lc-stat-copy">
                        <p class="stat-card__label">Plagiarism Risk</p>
                        <p class="stat-card__value stat-card__value--teal">{{ $riskText }}</p>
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
                            <th>Status</th>
                            <th>Task Deadline Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stats['members'] as $member)
                            <tr>
                                <td>
                                    {{ $member['name'] }}
                                    @if ((int) $member['id'] === (int) $workgroup->team_leader_id) <small class="lc-leader-tag">Leader</small> @endif
                                </td>
                                <td>
                                    <span class="contribution-bar"><span class="contribution-bar__fill" style="display:block; width: {{ min(100, max(0, $member['contribution'])) }}%"></span></span>
                                    <span class="contribution-bar__pct">{{ number_format($member['contribution'], 0) }}%</span>
                                </td>
                                <td>
                                    <span class="status-pill {{ $member['status'] === 'Active' ? 'status-pill--active' : 'status-pill--inactive' }}">{{ $member['status'] }}</span>
                                </td>
                                <td>
                                    <span class="status-pill {{ $member['deadline_status'] === 'Overdue' ? 'status-pill--inactive' : 'status-pill--active' }}">{{ $member['deadline_status'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <p class="lc-actions">
        <a class="lc-button" href="{{ route('workgroups.tasks.index', $workgroup) }}">Open group tasks</a>
        <a class="lc-button lc-button--ghost" href="{{ route('lecturer.plagiarism.checker') }}">Plagiarism checker</a>
    </p>
@endsection
