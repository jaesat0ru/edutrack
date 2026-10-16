@extends('layouts.app')

@section('title', 'Edit ' . $task->title . ' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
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

            {{-- Progress values stay as they are; only the leader's fields change here. --}}
            <input type="hidden" name="status" value="{{ $task->status }}">
            <input type="hidden" name="completion_percentage" value="{{ (int) $task->completion_percentage }}">

            <div class="eu-field eu-field--wide">
                <label for="title">Task title</label>
                <input id="title" type="text" name="title" value="{{ old('title', $task->title) }}" maxlength="255" required>
            </div>

            <div class="eu-field eu-field--wide">
                <label for="description">Description</label>
                <textarea id="description" name="description">{{ old('description', $task->description) }}</textarea>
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
                           value="{{ old('due_date', optional($task->due_date)->format('Y-m-d\\TH:i')) }}">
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
