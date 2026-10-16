@extends('layouts.app')

@section('title', 'My Tasks - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
    <div class="eu-page-header">
        <div>
            <p class="eu-eyebrow">Board</p>
            <h1 class="page-title">My Tasks</h1>
            <p class="eu-subtitle">Open a task to upload your work. Your team leader approves it before it counts.</p>
        </div>

        @if ($ledWorkgroups->isNotEmpty())
            <div class="eu-actions">
                @foreach ($ledWorkgroups as $group)
                    <a class="eu-btn eu-btn--ghost" href="{{ route('workgroups.tasks.index', $group) }}">Manage {{ $group->name }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @include('partials.eu-alerts')

    @if ($tasks->isEmpty())
        <section class="card">
            <p class="eu-empty">No tasks are currently assigned to you.</p>
        </section>
    @else
        <section class="card">
            @include('tasks._board', ['tasks' => $tasks, 'showWho' => false])
            <p class="eu-note">Tip: drag a card to move it. A card becomes Done only after your team leader approves your proof.</p>
        </section>
    @endif
@endsection
