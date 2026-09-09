@extends('layouts.app')

@section('title', $task->title . ' - EduTrack')

@section('content')
    <h1>{{ $task->title }}</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('tasks.update', $task) }}">
        @csrf
        @method('PUT')

        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title', $task->title) }}" required>

        <label for="description">Description</label>
        <textarea id="description" name="description">{{ old('description', $task->description) }}</textarea>

        <label for="status">Status</label>
        <select id="status" name="status" required>
            @foreach (['pending', 'in_progress', 'completed'] as $status)
                <option value="{{ $status }}" @selected(old('status', $task->status) === $status)>
                    {{ str_replace('_', ' ', ucfirst($status)) }}
                </option>
            @endforeach
        </select>

        <label for="due_date">Due date</label>
        <input id="due_date" type="datetime-local" name="due_date"
               value="{{ old('due_date', optional($task->due_date)->format('Y-m-d\\TH:i')) }}">

         <label for="actual_hours">Actual hours</label>
         <input id="actual_hours" type="number" name="actual_hours" min="0" step="0.01"
             value="{{ old('actual_hours', $task->actual_hours) }}">

         <label for="completion_percentage">Completion percentage</label>
         <input id="completion_percentage" type="number" name="completion_percentage" min="0" max="100"
             value="{{ old('completion_percentage', $task->completion_percentage) }}" required>

        <button type="submit">Save changes</button>
    </form>
@endsection