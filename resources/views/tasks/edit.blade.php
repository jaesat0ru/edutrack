@extends('layouts.app')

@section('title', 'Edit ' . $task->title . ' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
    @php
        $statusLabels = ['pending' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Done'];
        $isAssignee = (int) $task->assigned_to === (int) auth()->id();
    @endphp

    <div class="eu-page-header">
        <div>
            <p class="eu-eyebrow">{{ $task->workgroup->name }}</p>
            <h1 class="page-title">Edit task</h1>
        </div>
        <div class="eu-actions">
            <a class="eu-btn eu-btn--ghost" href="{{ route('tasks.show', $task) }}">Back to task</a>
        </div>
    </div>

    @include('partials.eu-alerts')

    <section class="card">
        <form method="POST" action="{{ route('tasks.update', $task) }}" class="eu-form eu-form--two">
            @csrf
            @method('PUT')

            <input type="hidden" name="completion_percentage" value="{{ (int) $task->completion_percentage }}">

            <div class="eu-field eu-field--wide">
                <label for="title">Task title</label>
                <input id="title" type="text" name="title" value="{{ old('title', $task->title) }}" maxlength="255" required @readonly(!$isLeader)>
            </div>

            <div class="eu-field eu-field--wide">
                <label for="description">Description</label>
                <textarea id="description" name="description" @readonly(!$isLeader)>{{ old('description', $task->description) }}</textarea>
            </div>

            <div class="eu-field">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    @foreach (['pending', 'in_progress', 'completed'] as $status)
                        @if ($isLeader || $status !== 'completed' || $task->status === 'completed')
                            <option value="{{ $status }}" @selected(old('status', $task->status) === $status)>
                                {{ $statusLabels[$status] }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>

            @if ($isLeader)
                <div class="eu-field">
                    <label for="assigned_to">Assigned to</label>
                    <select id="assigned_to" name="assigned_to" required>
                        @foreach ($people as $person)
                            <option value="{{ $person->id }}" @selected((string) old('assigned_to', $task->assigned_to) === (string) $person->id)>
                                {{ $person->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="eu-field">
                    <label for="due_date">Deadline</label>
                    <input id="due_date" type="datetime-local" name="due_date"
                           value="{{ old('due_date', optional($task->due_date)->format('Y-m-d\TH:i')) }}">
                </div>
            @endif

            @if ($isLeader || $isAssignee)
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

        @if ($isLeader)
            <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="eu-form" style="margin-top:24px"
                  onsubmit="return confirm('Delete this task? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <div><button type="submit" class="eu-btn eu-btn--danger">Delete task</button></div>
            </form>
        @endif
    </section>
@endsection