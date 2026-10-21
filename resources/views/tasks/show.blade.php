@extends('layouts.app')

@section('title', $task->title . ' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
    @php
        $workgroup = $task->workgroup;
        $locked = $workgroup->isFinalized();
        $late = $task->due_date !== null && $task->due_date->isPast() && $task->status !== 'completed';
        $statusLabels = ['pending' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Done'];
    @endphp

    <div class="eu-page-header">
        <div>
            <p class="eu-eyebrow">{{ $workgroup->subject?->code ? $workgroup->subject->code.' · ' : '' }}{{ $workgroup->name }}</p>
            <h1 class="page-title">{{ $task->title }}</h1>
        </div>

        <div class="eu-actions">
            <a class="eu-btn eu-btn--ghost"
               href="{{ $isLeader ? route('workgroups.tasks.index', $workgroup) : route('tasks.index') }}">Back</a>
            @if ($isLeader && $canUpdate)
                <a class="eu-btn eu-btn--ghost" href="{{ route('tasks.edit', $task) }}">Reassign / edit</a>
            @endif
        </div>
    </div>

    @include('partials.eu-alerts')

    @if ($locked)
        <div class="eu-alert eu-alert--info" role="status">
            The final file for this workgroup was submitted, so this task is now locked.
        </div>
    @endif

    <div class="eu-grid">
        <div class="eu-stack">
            <section class="card">
                <h2 class="eu-card-title">Task details</h2>

                <div class="eu-meta">
                    <span>Assigned to <strong>{{ $task->assignee?->name ?? 'Nobody yet' }}</strong></span>
                    <span>Team leader <strong>{{ $workgroup->teamLeader?->name ?? 'Not set' }}</strong></span>
                    <span class="{{ $late ? 'eu-due--late' : '' }}">
                        Deadline <strong>{{ $task->due_date ? $task->due_date->format('d M Y, h:i A') : 'None' }}</strong>
                    </span>
                    <span>Status <span class="eu-badge eu-badge--{{ $task->status }}">{{ $statusLabels[$task->status] ?? $task->status }}</span></span>
                </div>

                <div class="eu-progress-row" aria-label="Progress">
                    <div class="eu-progress"><div class="eu-progress__bar" style="width: {{ (int) $task->completion_percentage }}%"></div></div>
                    <span>{{ (int) $task->completion_percentage }}%</span>
                </div>

                @if ($task->description)
                    <p class="eu-item__note" style="margin-top:14px">{{ $task->description }}</p>
                @endif
            </section>

            @if ($canUpdate && $isLeader)
                <section class="card">
                    <h2 class="eu-card-title">Edit task</h2>

                    <form method="POST" action="{{ route('tasks.update', $task) }}" class="eu-form eu-form--two">
                        @csrf
                        @method('PUT')

                        <div class="eu-field eu-field--wide">
                            <label for="title">Title</label>
                            <input id="title" type="text" name="title" value="{{ old('title', $task->title) }}" required>
                        </div>

                        <div class="eu-field eu-field--wide">
                            <label for="description">Instructions for the member</label>
                            <textarea id="description" name="description">{{ old('description', $task->description) }}</textarea>
                        </div>

                        <div class="eu-field">
                            <label for="status">Status</label>
                            <select id="status" name="status" required>
                                @foreach (['pending', 'in_progress', 'completed'] as $status)
                                    <option value="{{ $status }}" @selected(old('status', $task->status) === $status)>
                                        {{ $statusLabels[$status] }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($task->requires_proof)
                                <span class="eu-hint">Done is set when you approve the member's proof. Progress follows the status.</span>
                            @endif
                        </div>

                        <div class="eu-field">
                            <label for="due_date">Deadline</label>
                            <input id="due_date" type="datetime-local" name="due_date"
                                   value="{{ old('due_date', optional($task->due_date)->format('Y-m-d\\TH:i')) }}">
                        </div>

                        @if ((int) $task->assigned_to === (int) auth()->id())
                            <div class="eu-field">
                                <label for="actual_hours">Hours worked</label>
                                <input id="actual_hours" type="number" name="actual_hours" min="0" step="0.01"
                                       value="{{ old('actual_hours', $task->actual_hours) }}">
                                <span class="eu-hint">For your own record. Not used for scores.</span>
                            </div>
                        @endif

                        <div class="eu-field eu-field--wide">
                            <button type="submit" class="eu-btn">Save changes</button>
                        </div>
                    </form>
                </section>
            @elseif ($canUpdate)
                {{-- A member moves their task like on the board; Done comes from the leader's approval. --}}
                <section class="card">
                    <h2 class="eu-card-title">Update progress</h2>

                    @if ($task->status === 'completed')
                        <p class="eu-hint">This task is Done. Your team leader approved your work.</p>
                    @else
                        <div class="eu-inline-form__row">
                            @if ($task->status === 'pending')
                                <form method="POST" action="{{ route('tasks.status', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="in_progress">
                                    <button type="submit" class="eu-btn">Start working</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('tasks.status', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="pending">
                                    <button type="submit" class="eu-btn eu-btn--ghost">Move back to To do</button>
                                </form>
                            @endif
                        </div>
                        <p class="eu-hint" style="margin-top:10px">
                            @if ($task->requires_proof)
                                When your work is ready, upload it under <strong>Proof of work</strong>. The task becomes Done when your team leader approves it.
                            @else
                                Move the card on your board to Done when you finish.
                            @endif
                        </p>
                    @endif

                    <form method="POST" action="{{ route('tasks.update', $task) }}" class="eu-form" style="margin-top:20px">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="title" value="{{ $task->title }}">
                        <input type="hidden" name="status" value="{{ $task->status }}">

                        <div class="eu-field">
                            <label for="actual_hours">Hours worked</label>
                            <input id="actual_hours" type="number" name="actual_hours" min="0" step="0.01"
                                   value="{{ old('actual_hours', $task->actual_hours) }}">
                            <span class="eu-hint">For your own record. Not used for scores.</span>
                        </div>

                        <div><button type="submit" class="eu-btn eu-btn--ghost">Save hours</button></div>
                    </form>
                </section>
            @endif

            <section class="card" id="comments">
                <h2 class="eu-card-title">Comments <small>{{ $task->comments->count() }}</small></h2>

                @if ($task->comments->isEmpty())
                    <p class="eu-empty">No comments yet.</p>
                @else
                    <ul class="eu-list">
                        @foreach ($task->comments as $comment)
                            <li class="eu-item">
                                <div class="eu-item__head">
                                    <span class="eu-item__who">{{ $comment->user?->name ?? 'Former member' }}</span>
                                    <span class="eu-item__when">{{ $comment->created_at->format('d M, h:i A') }}</span>
                                </div>
                                <p class="eu-item__note">{{ $comment->body }}</p>
                                @can('deleteComment', [$task, $comment])
                                    <form method="POST" action="{{ route('tasks.comments.destroy', $comment) }}" class="eu-inline-form"
                                          onsubmit="return confirm('Delete this comment?');">
                                        @csrf
                                        @method('DELETE')
                                        <div class="eu-inline-form__row">
                                            <button type="submit" class="eu-btn eu-btn--ghost eu-btn--small">Delete comment</button>
                                        </div>
                                    </form>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($canComment)
                    <form method="POST" action="{{ route('tasks.comments.store', $task) }}" class="eu-form" style="margin-top:16px">
                        @csrf
                        <div class="eu-field">
                            <label for="body">Add a comment</label>
                            <textarea id="body" name="body" maxlength="1000" required>{{ old('body') }}</textarea>
                        </div>
                        <div><button type="submit" class="eu-btn eu-btn--ghost">Post comment</button></div>
                    </form>
                @endif
            </section>
        </div>

        <div class="eu-stack">
            <section class="card">
                <h2 class="eu-card-title">Proof of work <small>{{ $task->submissions->count() }}</small></h2>

                @if ($canSubmit)
                    <form method="POST" action="{{ route('submissions.store', $task) }}" enctype="multipart/form-data" class="eu-form">
                        @csrf
                        <div class="eu-field">
                            <label for="file">File</label>
                            <input id="file" type="file" name="file" accept=".pdf,.docx,.png,.jpg,.jpeg">
                            <span class="eu-hint">PDF, DOCX, PNG or JPG. Up to 10 MB.</span>
                        </div>
                        <div class="eu-field">
                            <label for="link">or a link (Google Docs, GitHub, Figma...)</label>
                            <input id="link" type="url" name="link" placeholder="https://" value="{{ old('link') }}">
                        </div>
                        <div class="eu-field">
                            <label for="note">Note for your team leader</label>
                            <textarea id="note" name="note" maxlength="1000">{{ old('note') }}</textarea>
                        </div>
                        <div><button type="submit" class="eu-btn">Submit my work</button></div>
                    </form>
                @elseif ($task->hasApprovedSubmission())
                    <div class="eu-alert eu-alert--success">Your work was approved. Nice job!</div>
                @elseif ($locked)
                    <p class="eu-hint">Submissions are closed because the final file was submitted.</p>
                @elseif ($isLeader)
                    <p class="eu-hint">Only the person assigned to this task can upload proof. You review it here.</p>
                @endif

                @if ($task->submissions->isEmpty())
                    <p class="eu-empty">Nothing submitted yet.</p>
                @else
                    <ul class="eu-list" style="margin-top:18px">
                        @foreach ($task->submissions as $submission)
                            <li class="eu-item">
                                <div class="eu-item__head">
                                    <span class="eu-item__who">{{ $submission->user?->name ?? 'Former member' }}</span>
                                    <span class="eu-badge eu-badge--{{ $submission->status }}">
                                        {{ match ($submission->status) { 'submitted' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Redo needed', default => $submission->status } }}
                                    </span>
                                </div>
                                <div class="eu-item__when">{{ $submission->created_at->format('d M Y, h:i A') }}</div>

                                @if ($submission->file_path)
                                    <p><a class="eu-link" href="{{ route('submissions.download', $submission) }}">{{ $submission->original_name ?? 'Download file' }}</a></p>
                                @endif
                                @if ($submission->link)
                                    <p><a class="eu-link" href="{{ $submission->link }}" target="_blank" rel="noopener noreferrer">{{ $submission->link }}</a></p>
                                @endif
                                @if ($submission->note)
                                    <p class="eu-item__note">{{ $submission->note }}</p>
                                @endif
                                @if ($submission->review_note)
                                    <div class="eu-item__review">Leader: {{ $submission->review_note }}</div>
                                @endif

                                @can('deleteSubmission', [$task, $submission])
                                    <form method="POST" action="{{ route('submissions.destroy', $submission) }}" class="eu-inline-form"
                                          onsubmit="return confirm('Delete this upload? Use this if you uploaded the wrong file.');">
                                        @csrf
                                        @method('DELETE')
                                        <div class="eu-inline-form__row">
                                            <button type="submit" class="eu-btn eu-btn--danger eu-btn--small">Delete upload</button>
                                        </div>
                                    </form>
                                @endcan

                                @if ($canReview && $submission->status === 'submitted')
                                    <form method="POST" action="{{ route('submissions.review', $submission) }}" class="eu-inline-form">
                                        @csrf
                                        <input type="text" name="review_note" maxlength="1000" placeholder="Note (optional)" aria-label="Review note">
                                        <div class="eu-inline-form__row">
                                            <button type="submit" name="decision" value="approve" class="eu-btn eu-btn--success eu-btn--small">Approve</button>
                                            <button type="submit" name="decision" value="reject" class="eu-btn eu-btn--danger eu-btn--small">Request redo</button>
                                        </div>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
