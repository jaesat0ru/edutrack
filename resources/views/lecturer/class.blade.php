@extends('layouts.lecturer-settings')

@section('title', $subject->code.' - '.$className.' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
@endsection

@section('content')
    <nav class="lc-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('lecturer.dashboard') }}">Subjects and Classes</a> ›
        <a href="{{ route('lecturer.subjects.show', $subject) }}">{{ $subject->code }}</a> ›
        <span>{{ $className }}</span>
    </nav>

    <div class="page-heading">
        <h1>{{ $subject->code }} - {{ $className }}</h1>
    </div>

    @include('lecturer._flash')

    @if ($workgroups->isEmpty())
        <div class="empty-state">
            <p class="empty-state__text">No groups in this class yet.</p>
        </div>
    @else
        <ul class="lc-group-rows">
            @foreach ($workgroups as $workgroup)
                <li>
                    <a class="lc-group-row" href="{{ route('lecturer.workgroups.monitor', $workgroup) }}">
                        <strong>{{ $workgroup->name }}</strong>
                        <small>
                            Leader: {{ $workgroup->teamLeader?->name ?? 'Not chosen yet' }}
                            · {{ $workgroup->members_count }} {{ $workgroup->members_count === 1 ? 'member' : 'members' }}
                            @if ($workgroup->isFinalized()) · Final file submitted @endif
                        </small>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canCreate)
        {{-- Step 3: create a group inside this class. Subject and class are already known. --}}
        <details class="lc-panel" id="create-workgroup" @if ($errors->any()) open @endif>
            <summary class="lc-button">+ Create Workgroup</summary>

            <form method="POST" action="{{ route('lecturer.workgroups.store') }}" class="lc-form">
                @csrf
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <input type="hidden" name="subject_name" value="{{ $subject->name }}">
                <input type="hidden" name="course_class_id" value="{{ $courseClass?->id }}">
                <input type="hidden" name="back_to_class" value="{{ $className }}">

                <p class="lc-form__context">New group in <strong>{{ $subject->code }} - {{ $className }}</strong></p>

                <label class="lc-form__label" for="workgroup-name">Group name</label>
                <input class="lc-form__input" id="workgroup-name" name="name" maxlength="255" value="{{ old('name') }}" placeholder="e.g. Group 5" required>

                <fieldset class="lc-form__choices">
                    <legend class="lc-form__label">Students (tick at least one)</legend>
                    @forelse ($students as $student)
                        <label class="lc-choice">
                            <input type="checkbox" name="workgroup_member_ids[]" value="{{ $student->id }}"
                                   @checked(in_array((string) $student->id, array_map('strval', old('workgroup_member_ids', [])), true))>
                            <span>{{ $student->name }} <small>{{ $student->email }}</small></span>
                            @isset ($takenBy[$student->id])
                                <small class="lc-choice__note">already in {{ $takenBy[$student->id] }}</small>
                            @endisset
                        </label>
                    @empty
                        <p class="lc-empty">No student accounts yet.</p>
                    @endforelse
                </fieldset>

                <button type="submit" class="lc-button">Create Workgroup</button>
            </form>
        </details>
    @endif
@endsection
