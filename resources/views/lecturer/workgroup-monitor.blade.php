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

    <div class="page-heading">
        <h1>{{ $subject?->code ?? 'No subject' }} - {{ $className }}: {{ $workgroup->name }}</h1>
    </div>
    <p class="lc-subtitle">
        Leader: {{ $workgroup->teamLeader?->name ?? 'Not chosen yet' }}
        · Status: {{ $stats['status_label'] }}
        @if ($workgroup->isFinalized()) · Final file submitted {{ $workgroup->finalized_at->format('d M Y') }} @endif
    </p>

    @include('lecturer._flash')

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

    {{-- Step 4: assign a task to this group and choose its team leader. --}}
    <details class="lc-panel" id="add-task" @if ($errors->any()) open @endif>
        <summary class="lc-button">+ Add Task</summary>

        @if ($workgroup->members->isEmpty())
            <p class="lc-empty">This group has no students yet. The admin can add them in Manage Workgroups.</p>
        @else
            @php
                $oldMembers = array_map('strval', old('member_ids', []));
                $leaderId = (string) old('team_leader_id', $workgroup->team_leader_id);
            @endphp
            <form method="POST" action="{{ route('lecturer.tasks.store') }}" class="lc-form" id="add-task-form">
                @csrf
                <input type="hidden" name="workgroup_id" value="{{ $workgroup->id }}">
                <input type="hidden" name="back_to" value="monitor">

                <p class="lc-form__context">New task for <strong>{{ $workgroup->name }}</strong>. Each ticked student gets their own copy of the task.</p>

                <label class="lc-form__label" for="task-name">Task name</label>
                <input class="lc-form__input" id="task-name" name="task_name" maxlength="255" value="{{ old('task_name') }}" placeholder="e.g. Write the testing chapter" required>

                <label class="lc-form__label" for="task-deadline">Deadline (optional)</label>
                <input class="lc-form__input" id="task-deadline" type="datetime-local" name="deadline" value="{{ old('deadline') }}">

                <fieldset class="lc-form__choices">
                    <legend class="lc-form__label">Students and team leader</legend>
                    <p class="lc-hint">Tick the students for this task, then choose one of them as team leader.</p>
                    @foreach ($workgroup->members as $member)
                        <div class="lc-choice lc-choice--row">
                            <label>
                                <input type="checkbox" name="member_ids[]" value="{{ $member->id }}" data-member
                                       @checked($oldMembers === [] || in_array((string) $member->id, $oldMembers, true))>
                                <span>{{ $member->name }}</span>
                            </label>
                            <label class="lc-choice__leader">
                                <input type="radio" name="team_leader_id" value="{{ $member->id }}" @checked($leaderId === (string) $member->id) required>
                                Team leader
                            </label>
                        </div>
                    @endforeach
                </fieldset>

                <button type="submit" class="lc-button">Assign task</button>
            </form>
            <script>
                // Choosing someone as team leader also ticks them as a student of the task.
                document.querySelectorAll('#add-task-form input[name="team_leader_id"]').forEach(radio => {
                    radio.addEventListener('change', () => {
                        radio.closest('.lc-choice').querySelector('[data-member]').checked = true;
                    });
                });
            </script>
        @endif
    </details>

    <p class="lc-actions">
        <a class="lc-button" href="{{ route('workgroups.tasks.index', $workgroup) }}">Open group tasks</a>
        <a class="lc-button lc-button--ghost" href="{{ route('lecturer.plagiarism.checker') }}">Plagiarism checker</a>
    </p>
@endsection
