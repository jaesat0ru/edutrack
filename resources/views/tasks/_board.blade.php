{{--
    Kanban board. Expects:
      $tasks      Collection<Task> (with latestSubmission loaded)
      $showWho    bool  show the assignee (group page) instead of the group (My Tasks)
--}}
@php
    $columns = ['pending' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Done'];
    $boardUser = auth()->user();
    $showWho = $showWho ?? false;
@endphp

<div class="eu-board" data-board data-csrf="{{ csrf_token() }}">
    @foreach ($columns as $status => $label)
        @php $items = $tasks->where('status', $status); @endphp
        <section class="eu-board__col" data-status="{{ $status }}" aria-label="{{ $label }}">
            <h3 class="eu-board__title">
                <span>{{ $label }}</span>
                <span class="eu-board__count" data-count>{{ $items->count() }}</span>
            </h3>

            <div class="eu-board__list" data-list>
                @foreach ($items as $task)
                    @php
                        $latest = $task->latestSubmission;
                        $proofKey = ! $task->requires_proof ? null : ($latest?->status ?? 'waiting');
                        $proofLabel = match ($proofKey) {
                            'waiting' => 'No proof yet',
                            'submitted' => 'Waiting for review',
                            'approved' => 'Approved',
                            'rejected' => 'Redo needed',
                            default => null,
                        };
                        $late = $task->due_date !== null && $task->due_date->isPast() && $task->status !== 'completed';
                        // Only students move cards; the status route is student-only.
                        $movable = $boardUser?->role !== 'lecturer' && ($boardUser?->can('update', $task) ?? false);
                        $cardTag = $boardUser?->role === 'lecturer' ? 'div' : 'a';
                    @endphp
                    <{{ $cardTag }} @if ($cardTag === 'a') href="{{ route('tasks.show', $task) }}" @endif
                       class="eu-card-task"
                       data-task
                       data-status-url="{{ $movable ? route('tasks.status', $task) : '' }}"
                       draggable="{{ $movable ? 'true' : 'false' }}">
                        <div class="eu-card-task__title">{{ $task->title }}</div>
                        <div class="eu-card-task__sub">
                            @if ($showWho)
                                {{ $task->assignee?->name ?? 'Unassigned' }}
                            @else
                                {{ $task->workgroup?->subject?->code ? $task->workgroup->subject->code.' · ' : '' }}{{ $task->workgroup?->name }}
                            @endif
                        </div>
                        <div class="eu-progress"><div class="eu-progress__bar" style="width: {{ (int) $task->completion_percentage }}%"></div></div>
                        <div class="eu-card-task__foot">
                            <span class="{{ $late ? 'eu-due--late' : '' }}">
                                {{ $task->due_date ? 'Due '.$task->due_date->format('d M, h:i A') : 'No deadline' }}
                            </span>
                            @if ($proofLabel)
                                <span class="eu-badge eu-badge--{{ $proofKey }}">{{ $proofLabel }}</span>
                            @endif
                        </div>
                    </{{ $cardTag }}>
                @endforeach
            </div>

            <p class="eu-empty" data-empty {{ $items->isNotEmpty() ? 'hidden' : '' }}>Nothing here yet</p>
        </section>
    @endforeach
</div>

<script src="{{ asset('js/task-board.js') }}" defer></script>
