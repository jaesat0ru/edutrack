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

    {{-- Step 4: assign tasks to this group. The team leader is set once, separately. --}}
    @php $openForm = $errors->any() ? old('form_name') : null; @endphp
    <p class="lc-actions">
        @if ($workgroup->isFinalized())
            <span class="lc-alert lc-alert--info">
                This group already submitted its final file, so new tasks are blocked.
                To add one, first <a href="{{ route('lecturer.plagiarism.checker') }}#final-submissions">reopen the group in the Plagiarism Checker</a>.
            </span>
        @else
            <button type="button" class="add-task-button lc-open-button" data-open-modal="add-task-overlay">+ Add Task</button>
        @endif
        @if ($workgroup->members->isNotEmpty())
            <button type="button" class="create-workgroup-button lc-open-button" data-open-modal="change-leader-overlay">Change team leader</button>
        @endif
    </p>

    @unless ($workgroup->isFinalized())
        <div class="modal-overlay" id="add-task-overlay" @unless ($openForm === 'add-task') hidden @endunless>
            <form method="POST" action="{{ route('lecturer.tasks.store') }}" class="add-task-modal" role="dialog" aria-modal="true" aria-labelledby="add-task-title">
                <button type="button" class="modal-close" data-close-modal aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 6l12 12M18 6L6 18" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>

                @csrf
                <input type="hidden" name="form_name" value="add-task">
                <input type="hidden" name="workgroup_id" value="{{ $workgroup->id }}">
                <input type="hidden" name="back_to" value="monitor">

                <h2 id="add-task-title" class="add-task-modal__title">Assign a task</h2>
                <p class="lc-modal-context">{{ $subject?->code }} · {{ $workgroup->name }} · Team leader: {{ $workgroup->teamLeader?->name ?? 'not chosen yet' }}</p>

                @if ($openForm === 'add-task')
                    <div class="task-assignment-errors" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($workgroup->members->isEmpty())
                    <p class="lc-modal-context">This group has no students yet. The admin can add them in Manage Workgroups.</p>
                @else
                    @php $oldMembers = array_map('strval', old('member_ids', [])); @endphp

                    <label class="add-task-modal__label" for="task-name">Task name</label>
                    <input type="text" class="add-task-modal__input" id="task-name" name="task_name" maxlength="255" value="{{ old('task_name') }}" required>

                    <label class="add-task-modal__label" for="task-due-date">Deadline (optional)</label>
                    <input type="datetime-local" class="add-task-modal__input" id="task-due-date" name="deadline" value="{{ old('deadline') }}">

                    <h3 class="add-task-modal__title">Assign students</h3>
                    <p class="lc-modal-context">Each ticked student gets their own copy of this task.</p>
                    @foreach ($workgroup->members as $member)
                        <div class="lc-modal-choice">
                            <label class="lc-modal-choice__name">
                                <input type="checkbox" name="member_ids[]" value="{{ $member->id }}"
                                       @checked($oldMembers === [] || in_array((string) $member->id, $oldMembers, true))>
                                <span>{{ $member->name }}</span>
                                @if ((int) $member->id === (int) $workgroup->team_leader_id)
                                    <small class="lc-modal-choice__note">team leader</small>
                                @endif
                            </label>
                        </div>
                    @endforeach

                    <button type="submit" class="add-task-modal__done">Assign task</button>
                @endif
            </form>
        </div>
    @endunless

    @if ($workgroup->members->isNotEmpty())
        <div class="modal-overlay" id="change-leader-overlay" @unless ($openForm === 'change-leader') hidden @endunless>
            <form method="POST" action="{{ route('lecturer.workgroups.leader', $workgroup) }}" class="add-task-modal" role="dialog" aria-modal="true" aria-labelledby="change-leader-title">
                <button type="button" class="modal-close" data-close-modal aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 6l12 12M18 6L6 18" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>

                @csrf
                @method('PUT')
                <input type="hidden" name="form_name" value="change-leader">

                <h2 id="change-leader-title" class="add-task-modal__title">Change team leader</h2>
                <p class="lc-modal-context">{{ $workgroup->name }}. The leader reviews the members' work and submits the final file.</p>

                @if ($openForm === 'change-leader')
                    <div class="task-assignment-errors" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @foreach ($workgroup->members as $member)
                    <label class="lc-modal-choice">
                        <input type="radio" name="team_leader_id" value="{{ $member->id }}" @checked((string) old('team_leader_id', $workgroup->team_leader_id) === (string) $member->id) required>
                        <span>{{ $member->name }}</span>
                    </label>
                @endforeach

                <button type="submit" class="add-task-modal__done">Save leader</button>
            </form>
        </div>
    @endif

    @include('lecturer._modal-script')

    <p class="lc-actions">
        <a class="lc-button" href="{{ route('workgroups.tasks.index', $workgroup) }}">Open group tasks</a>
        <a class="lc-button lc-button--ghost" href="{{ route('lecturer.plagiarism.checker') }}">Plagiarism checker</a>
    </p>
@endsection
