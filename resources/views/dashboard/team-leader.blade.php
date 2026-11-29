@extends('layouts.app')

@section('title', 'Team Performance - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/team-leader-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student-picker.css') }}">
    <link rel="stylesheet" href="{{ asset('css/member-photos.css') }}">
@endsection

@section('content')
    <section class="team-dashboard" aria-labelledby="team-dashboard-title">
        <header class="team-dashboard__header">
            <p class="team-dashboard__eyebrow">TEAM OVERVIEW</p>
            <h1 class="team-dashboard__title" id="team-dashboard-title">Group Performance</h1>
            <p class="team-dashboard__intro">Monitor progress, contribution balance, and plagiarism risk across your groups.</p>
        </header>

        @php $hasGroupTabs = count($workgroups) > 1; @endphp
        @if ($hasGroupTabs)
            {{-- Several groups: show one at a time and let the leader switch. --}}
            <div class="eu-group-tabs" role="tablist" aria-label="Choose a group" data-group-tabs>
                @foreach ($workgroups as $workgroup)
                    <button type="button" role="tab" class="eu-group-tabs__tab"
                        id="group-tab-{{ $workgroup['workgroup_id'] }}"
                        aria-controls="group-panel-{{ $workgroup['workgroup_id'] }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        tabindex="{{ $loop->first ? '0' : '-1' }}">
                        <strong>{{ $workgroup['subject'] }}</strong>
                        <small>{{ $workgroup['name'] }}</small>
                    </button>
                @endforeach
            </div>
        @endif

        @forelse ($workgroups as $workgroup)
            <article class="team-group" aria-labelledby="workgroup-{{ $workgroup['workgroup_id'] }}"
                @if ($hasGroupTabs)
                    id="group-panel-{{ $workgroup['workgroup_id'] }}" role="tabpanel" data-group-panel
                    @unless ($loop->first) hidden @endunless
                @endif>
                <header class="team-group__header">
                    <div>
                        <p class="team-group__subject">{{ $workgroup['subject'] }}</p>
                        <h2 id="workgroup-{{ $workgroup['workgroup_id'] }}">{{ $workgroup['name'] }}</h2>
                    </div>
                    <span class="team-group__status">{{ $workgroup['status_label'] }}</span>
                </header>

                <div class="team-group__actions">
                    <a class="eu-btn eu-btn--ghost eu-btn--small" href="{{ route('workgroups.tasks.index', $workgroup['workgroup_id']) }}">Open group page</a>
                    <a class="eu-btn eu-btn--ghost eu-btn--small" href="{{ route('tasks.index') }}">My tasks</a>
                </div>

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

                <section class="eu-leader-trend" aria-label="Approved progress over time">
                    <h3>Approved progress over time</h3>
                    @php $groupTrend = $ledTrends[$workgroup['workgroup_id']] ?? collect(); @endphp
                    @if ($groupTrend->isEmpty())
                        <p class="team-dashboard__empty team-dashboard__empty--compact">No progress recorded yet. It appears when you approve your members' work.</p>
                    @else
                        @include('dashboard.partials.line-chart', ['points' => $groupTrend, 'label' => 'Approved progress of '.$workgroup['name'].' over time', 'height' => 180])
                    @endif
                </section>

                <section class="team-members" aria-label="Member contributions">
                    <h3>Member contributions</h3>
                    @php $shownContribution = \App\Services\ContributionService::wholePercentages(collect($workgroup['members'])->pluck('contribution')->all()); @endphp
                    @forelse ($workgroup['members'] as $member)
                        <div class="team-member">
                            <span class="member-photo-name">
                                @include('admin.partials.avatar', ['user' => $member, 'size' => 'sm'])
                                <span>{{ $member['name'] }}</span>
                            </span>
                            <span>{{ $shownContribution[$loop->index] ?? 0 }}%</span>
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

        @if ($hasGroupTabs)
            <script>
                (function () {
                    const tabs = Array.from(document.querySelectorAll('[data-group-tabs] [role="tab"]'));

                    function select(tab) {
                        tabs.forEach(other => {
                            const on = other === tab;
                            other.setAttribute('aria-selected', on ? 'true' : 'false');
                            other.tabIndex = on ? 0 : -1;
                            document.getElementById(other.getAttribute('aria-controls')).hidden = !on;
                        });
                    }

                    tabs.forEach((tab, index) => {
                        tab.addEventListener('click', () => select(tab));
                        tab.addEventListener('keydown', event => {
                            const step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
                            if (step) {
                                const next = tabs[(index + step + tabs.length) % tabs.length];
                                select(next);
                                next.focus();
                            }
                        });
                    });
                })();
            </script>
        @endif
    </section>

    {{-- A leader is also a student with their own tasks, status and trends. --}}
    <section class="eu-own-work" aria-labelledby="own-work-title">
        <p class="team-dashboard__eyebrow">YOUR OWN WORK</p>
        <h2 class="page-title" id="own-work-title">My Own Work</h2>
        @include('dashboard.partials.my-overview')
    </section>
@endsection
