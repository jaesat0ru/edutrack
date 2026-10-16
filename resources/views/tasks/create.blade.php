@extends('layouts.app')

@section('title', 'New Task - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
    <div class="eu-page-header">
        <div>
            <p class="eu-eyebrow">{{ $workgroup->name }}</p>
            <h1 class="page-title">New task</h1>
            <p class="eu-subtitle">Give each member one part of the assignment. You can also keep one for yourself.</p>
        </div>
        <div class="eu-actions">
            <a class="eu-btn eu-btn--ghost" href="{{ route('workgroups.tasks.index', $workgroup) }}">Back to group</a>
        </div>
    </div>

    @include('partials.eu-alerts')

    <section class="card">
        <form method="POST" action="{{ route('workgroups.tasks.store', $workgroup) }}" class="eu-form eu-form--two">
            @csrf
            <input type="hidden" name="status" value="pending">

            <div class="eu-field eu-field--wide">
                <label for="title">Task title</label>
                <input id="title" type="text" name="title" value="{{ old('title') }}" maxlength="255" required>
                @error('title')<span class="eu-error">{{ $message }}</span>@enderror
            </div>

            <div class="eu-field eu-field--wide">
                <label for="description">What should this person do?</label>
                <textarea id="description" name="description">{{ old('description') }}</textarea>
                @error('description')<span class="eu-error">{{ $message }}</span>@enderror
            </div>

            <div class="eu-field">
                <label for="assigned_to">Assign to</label>
                <select id="assigned_to" name="assigned_to" required>
                    <option value="">Select a member</option>
                    @foreach ($people as $person)
                        <option value="{{ $person->id }}" @selected((string) old('assigned_to') === (string) $person->id)>
                            {{ $person->name }}{{ $person->id === auth()->id() ? ' (you)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('assigned_to')<span class="eu-error">{{ $message }}</span>@enderror
            </div>

            <div class="eu-field">
                <label for="due_date">Deadline</label>
                <input id="due_date" type="datetime-local" name="due_date" value="{{ old('due_date') }}">
                @error('due_date')<span class="eu-error">{{ $message }}</span>@enderror
            </div>

            <div class="eu-field eu-field--wide">
                <button type="submit" class="eu-btn">Create task</button>
            </div>
        </form>
    </section>
@endsection
