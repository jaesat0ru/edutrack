@extends('layouts.app')

@section('title', 'Team Performance - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/team-leader-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
    <section class="team-dashboard" aria-labelledby="team-dashboard-title">
        <header class="team-dashboard__header">
            <p class="team-dashboard__eyebrow">TEAM OVERVIEW</p>
            <h1 class="team-dashboard__title" id="team-dashboard-title">Group Performance</h1>
            <p class="team-dashboard__intro">Monitor progress, contribution balance, and plagiarism risk across your groups.</p>
        </header>

        @forelse ($workgroups as $workgroup)
            <article class="team-group" aria-labelledby="workgroup-{{ $workgroup['workgroup_id'] }}">
                <header class="team-group__header">
                    <div>
                        <p class="team-group__subject">{{ $workgroup['subject'] }}</p>
                        <h2 id="workgroup-{{ $workgroup['workgroup_id'] }}">{{ $workgroup['name'] }}</h2>
                    </div>
                    <span class="team-group__status">{{ $workgroup['status_label'] }}</span>
                </header>

                <p>
                    <a class="eu-btn eu-btn--ghost eu-btn--small" href="{{ route('workgroups.tasks.index', $workgroup['workgroup_id']) }}">Open group page</a>
                    <a class="eu-btn eu-btn--ghost eu-btn--small" href="{{ route('tasks.index') }}">My tasks</a>
                </p>

                <div class="team-group__metrics">
                    <section class="team-metric">
                        <h3>Overall progress</h3>
                        <p class="team-metric__value">{{ $workgroup['overall_progress'] }}<span>%</span></p>
                        <progress class="team-progress" aria-label="Overall group progress"
                            max="100" value="{{ $workgroup['overall_progress'] }}">{{ $workgroup['overall_progress'] }}%</progress>
                    </section>

                    <section class="team-metric">
                        <h3>Contribution balance</h3>
                        <p class="team-metric__value team-metric__value--text">{{ $workgroup['contribution_status'] }}</p>
                        <p class="team-metric__hint">
                            @if ($workgroup['contribution_status'] === 'Unknown')
                                No contribution scores available yet.
                            @elseif ($workgroup['contribution_status'] === 'Imbalanced')
                                Contribution scores differ substantially across members.
                            @else
                                Member contribution scores are balanced.
                            @endif
                        </p>
                    </section>

                    <section class="team-metric">
                        <h3>Plagiarism risk</h3>
                        <p class="team-metric__value team-risk team-risk--{{ strtolower($workgroup['plagiarism_risk']) }}">
                            {{ $workgroup['plagiarism_risk'] }}
                        </p>
                        <p class="team-metric__hint">
                            @if ($workgroup['plagiarism_risk'] === 'None')
                                No similarity checks have been recorded.
                            @else
                                Highest similarity: {{ number_format($workgroup['plagiarism_score'], 2) }}%
                            @endif
                        </p>
                    </section>
                </div>

                <section class="team-members" aria-label="Member contributions">
                    <h3>Member contributions</h3>
                    @forelse ($workgroup['members'] as $member)
                        <div class="team-member">
                            <span>{{ $member['name'] }}</span>
                            <span>{{ number_format($member['contribution'], 2) }}</span>
                        </div>
                    @empty
                        <p class="team-dashboard__empty team-dashboard__empty--compact">No data available</p>
                    @endforelse
                </section>

                @if (collect($workgroup['alerts'])->contains(fn ($alert) => $alert['type'] === 'plagiarism'))
                    <p class="team-group__alert" role="status">
                        Plagiarism risk flag: {{ number_format($workgroup['plagiarism_score'], 2) }}% similarity detected.
                    </p>
                @endif
            </article>
        @empty
            <div class="team-dashboard__empty" role="status">No data available</div>
        @endforelse
    </section>
@endsection
