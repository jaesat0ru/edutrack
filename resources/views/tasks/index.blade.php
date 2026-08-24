@extends('layouts.app')

@section('title', 'My Tasks - EduTrack')

@section('content')
    <h1>My Tasks</h1>

    @if ($tasks->isEmpty())
        <p>No tasks are currently assigned to you.</p>
    @else
        <ul>
            @foreach ($tasks as $task)
                <li>
                    <a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
                    <span>{{ $task->status }}</span>
                </li>
            @endforeach
        </ul>
    @endif
@endsection