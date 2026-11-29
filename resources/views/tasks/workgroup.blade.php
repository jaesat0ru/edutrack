{{-- Lecturers get their own layout and sidebar; students keep the student one. --}}
@extends(auth()->user()->role === 'lecturer' ? 'layouts.lecturer-settings' : 'layouts.app')

@section('title', $workgroup->name . ' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student-picker.css') }}">
    <link rel="stylesheet" href="{{ asset('css/member-photos.css') }}">
    @if (auth()->user()->role === 'lecturer')
        <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
    @endif
@endsection

@section('content')
    @php
        $total = $tasks->count();
        $allApproved = $total > 0 && $approvedCount === $total;
        $percent = $total > 0 ? (int) round($approvedCount / $total * 100) : 0;
        $finalized = $workgroup->isFinalized();
        $statusLabels = ['pending' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Done'];
    @endphp

    <div class="eu-page-header">
        <div>
            <p class="eu-eyebrow">{{ $workgroup->subject?->code ? $workgroup->subject->code.' · ' : '' }}{{ $workgroup->subject?->name ?? 'Workgroup' }}</p>
            <h1 class="page-title">{{ $workgroup->name }}</h1>
            <p class="eu-subtitle">
                Team leader: {{ $workgroup->teamLeader?->name ?? 'not set yet' }}
                · Lecturer: {{ $workgroup->lecturer?->name ?? 'not set' }}
                · {{ $workgroup->members->count() }} members
            </p>
        </div>

        <div class="eu-actions">
            @if ($ledWorkgroups->count() > 1)
                @foreach ($ledWorkgroups->where('id', '!=', $workgroup->id) as $other)
                    <a class="eu-btn eu-btn--ghost eu-btn--small" href="{{ route('workgroups.tasks.index', $other) }}">{{ $other->name }}</a>
                @endforeach
            @endif
            @if (auth()->user()->role === 'lecturer')
                <a class="eu-btn eu-btn--ghost" href="{{ route('lecturer.workgroups.monitor', $workgroup) }}">Back to monitoring</a>
            @else
                <a class="eu-btn eu-btn--ghost" href="{{ route('contribution.index') }}">Contribution</a>
            @endif
            @if ($canLead && ! $finalized)
                <a class="eu-btn" href="{{ route('workgroups.tasks.create', $workgroup) }}">+ New task</a>
            @endif
        </div>
    </div>

    @include('partials.eu-alerts')

    <div class="eu-stack">
        @if ($canLead)
            {{-- Proof waiting for the leader, so nothing sits unreviewed. --}}
            @php $waiting = $tasks->filter(fn ($task) => $task->latestSubmission?->status === 'submitted')->values(); @endphp
            <section class="card eu-review-box">
                <h2 class="eu-card-title">Waiting for your review <small>{{ $waiting->count() }}</small></h2>
                @if ($waiting->isEmpty())
                    <p class="eu-empty">Nothing waiting. You're all caught up.</p>
                @else
                    <ul class="eu-review-list">
                        @foreach ($waiting as $task)
                            <li class="eu-review-list__item">
                                <div>
                                    <strong>{{ $task->latestSubmission->user?->name ?? $task->assignee?->name ?? 'A member' }}</strong>
                                    · {{ $task->title }}
                                    <small>submitted {{ $task->latestSubmission->created_at->diffForHumans() }}</small>
                                </div>
                                <a class="eu-btn eu-btn--small" href="{{ route('tasks.show', $task) }}">Review</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <section class="card">
            <h2 class="eu-card-title">Parts approved <small>{{ $approvedCount }} of {{ $total }}</small></h2>
            <div class="eu-progress-row eu-progress--green" aria-label="Approved parts">
                <div class="eu-progress"><div class="eu-progress__bar" style="width: {{ $percent }}%"></div></div>
                <span>{{ $percent }}%</span>
            </div>
            @if ($total === 0)
                <p class="eu-note">No tasks yet. {{ $canLead ? 'Create one task for each member, including yourself.' : 'Your team leader will add tasks.' }}</p>
            @endif
        </section>

        <section class="card">
            <h2 class="eu-card-title">Board</h2>
            @if ($tasks->isEmpty())
                <p class="eu-empty">No tasks in this workgroup yet.</p>
            @else
                @include('tasks._board', ['tasks' => $tasks, 'showWho' => true])
            @endif
        </section>

        <section class="card">
            <h2 class="eu-card-title">Members and their work</h2>

            @if ($tasks->isEmpty())
                <p class="eu-empty">Nothing to review yet.</p>
            @else
                <div class="eu-table-wrap">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Task</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th>Latest proof</th>
                                <th>Review</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tasks as $task)
                                @php
                                    $latest = $task->latestSubmission;
                                    $late = $task->due_date !== null && $task->due_date->isPast() && $task->status !== 'completed';
                                @endphp
                                <tr>
                                    <td class="eu-person">
                                        <span class="member-photo-name">
                                            @if ($task->assignee)
                                                @include('admin.partials.avatar', ['user' => $task->assignee, 'size' => 'sm'])
                                            @endif
                                            <span>
                                                {{ $task->assignee?->name ?? 'Unassigned' }}
                                                @if ($task->assigned_to && $workgroup->team_leader_id === $task->assigned_to)
                                                    <small>Team leader</small>
                                                @endif
                                            </span>
                                        </span>
                                    </td>
                                    <td>
                                        @if (auth()->user()->role === 'lecturer')
                                            {{ $task->title }}
                                        @else
                                            <a class="eu-link" href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
                                        @endif
                                    </td>
                                    <td class="{{ $late ? 'eu-due--late' : '' }}">{{ $task->due_date ? $task->due_date->format('d M, h:i A') : '-' }}</td>
                                    <td><span class="eu-badge eu-badge--{{ $task->status }}">{{ $statusLabels[$task->status] ?? $task->status }}</span></td>
                                    <td>
                                        @if ($latest)
                                            <span class="eu-badge eu-badge--{{ $latest->status }}">
                                                {{ match ($latest->status) { 'submitted' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Redo needed', default => $latest->status } }}
                                            </span>
                                            <div class="eu-item__when">{{ $latest->created_at->format('d M, h:i A') }}</div>
                                            {{-- The proof itself (file, link, note) is only for the uploader, the leader and the lecturer;
                                                 teammates see the status only, the same rule as opening the file. --}}
                                            @can('viewSubmissions', $task)
                                                @if ($latest->file_path)
                                                    <div><a class="eu-link" href="{{ route('submissions.download', $latest) }}">{{ $latest->original_name ?? 'Download file' }}</a></div>
                                                @endif
                                                @if ($latest->link)
                                                    <div><a class="eu-link" href="{{ $latest->link }}" target="_blank" rel="noopener noreferrer">Open link</a></div>
                                                @endif
                                                @if ($latest->note)
                                                    <div class="eu-item__when">"{{ \Illuminate\Support\Str::limit($latest->note, 80) }}"</div>
                                                @endif
                                            @endcan
                                        @elseif ($task->requires_proof)
                                            <span class="eu-badge eu-badge--waiting">Nothing submitted</span>
                                        @else
                                            <span class="eu-hint">Not required</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($canLead && ! $finalized && $latest && $latest->status === 'submitted')
                                            <form method="POST" action="{{ route('submissions.review', $latest) }}" class="eu-inline-form">
                                                @csrf
                                                <input type="text" name="review_note" maxlength="1000" placeholder="Note (optional)" aria-label="Review note for {{ $task->assignee?->name }}">
                                                <div class="eu-inline-form__row">
                                                    <button type="submit" name="decision" value="approve" class="eu-btn eu-btn--success eu-btn--small">Approve</button>
                                                    <button type="submit" name="decision" value="reject" class="eu-btn eu-btn--danger eu-btn--small">Redo</button>
                                                </div>
                                            </form>
                                        @else
                                            <span class="eu-hint">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card eu-final {{ $finalized ? 'eu-final--done' : '' }}" id="final">
            <h2 class="eu-card-title">Final submission</h2>

            @if ($finalized && $workgroup->finalReport)
                <div class="eu-alert eu-alert--success">
                    Submitted on {{ $workgroup->finalized_at->format('d M Y, h:i A') }}
                    @if ($workgroup->finalReport->generator)
                        by {{ $workgroup->finalReport->generator->name }}
                    @endif
                    . Tasks are locked.
                </div>
                <p>
                    <a class="eu-btn eu-btn--ghost" href="{{ route('final.download', $workgroup) }}">Download {{ $workgroup->finalReport->title }}</a>
                </p>
            @else
                <ol class="eu-steps">
                    <li class="{{ $total > 0 ? 'is-done' : '' }}">1. Tasks created ({{ $total }})</li>
                    <li class="{{ $allApproved ? 'is-done' : '' }}">2. Every part approved ({{ $approvedCount }} of {{ $total }})</li>
                    <li>3. Combine the parts into one PDF</li>
                    <li>4. Upload it before the deadline</li>
                </ol>

                @if ($canLead)
                    <form method="POST" action="{{ route('final.store', $workgroup) }}" enctype="multipart/form-data" class="eu-form eu-form--two">
                        @csrf
                        <div class="eu-field">
                            <label for="final-title">Title (optional)</label>
                            <input id="final-title" type="text" name="title" maxlength="255" value="{{ old('title') }}">
                        </div>
                        <div class="eu-field">
                            <label for="final-file">Merged PDF</label>
                            <input id="final-file" type="file" name="file" accept=".pdf,application/pdf" {{ $allApproved ? '' : 'disabled' }}>
                            <span class="eu-hint">PDF only, up to 10 MB. Your lecturer will check it for similarity with other groups.</span>
                        </div>
                        <div class="eu-field eu-field--wide">
                            <button type="submit" class="eu-btn" {{ $allApproved ? '' : 'disabled' }}>Submit final file</button>
                            @unless ($allApproved)
                                <span class="eu-hint">Available when every member's part is approved ({{ $approvedCount }} of {{ $total }} now).</span>
                            @endunless
                        </div>
                    </form>
                @else
                    <p class="eu-hint">The team leader uploads the final file when every part is approved.</p>
                @endif
            @endif
        </section>
    </div>
@endsection
