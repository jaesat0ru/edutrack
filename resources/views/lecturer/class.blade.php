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
        <p class="lc-actions">
            <button type="button" class="create-workgroup-button lc-open-button" data-open-modal="create-workgroup-overlay">+ Create Workgroup</button>
        </p>

        <div class="modal-overlay" id="create-workgroup-overlay" @unless ($errors->any()) hidden @endunless>
            <form method="POST" action="{{ route('lecturer.workgroups.store') }}" class="add-task-modal" role="dialog" aria-modal="true" aria-labelledby="create-workgroup-title">
                <button type="button" class="modal-close" data-close-modal aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 6l12 12M18 6L6 18" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>

                @csrf
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <input type="hidden" name="subject_name" value="{{ $subject->name }}">
                <input type="hidden" name="course_class_id" value="{{ $courseClass?->id }}">
                <input type="hidden" name="back_to_class" value="{{ $className }}">

                <h2 id="create-workgroup-title" class="add-task-modal__title">Create Workgroup</h2>
                <p class="lc-modal-context">{{ $subject->code }} - {{ $className }}</p>

                @if ($errors->any())
                    <div class="task-assignment-errors" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <label class="add-task-modal__label" for="workgroup-name">Workgroup name</label>
                <input type="text" class="add-task-modal__input" id="workgroup-name" name="name" maxlength="255" value="{{ old('name') }}" required>

                <h3 class="add-task-modal__title">Students and team leader</h3>
                <p class="lc-modal-context">Tick the students, then choose one of them as team leader.</p>
                <div class="lc-modal-choices" id="create-workgroup-students">
                    @forelse ($students as $student)
                        <div class="lc-modal-choice">
                            <label class="lc-modal-choice__name">
                                <input type="checkbox" name="workgroup_member_ids[]" value="{{ $student->id }}" data-member
                                       @checked(in_array((string) $student->id, array_map('strval', old('workgroup_member_ids', [])), true))>
                                <span>{{ $student->name }}</span>
                                @isset ($takenBy[$student->id])
                                    <small class="lc-modal-choice__note">already in {{ $takenBy[$student->id] }}</small>
                                @endisset
                            </label>
                            <label class="task-leader-choice">
                                <input type="radio" name="team_leader_id" value="{{ $student->id }}" @checked((string) old('team_leader_id') === (string) $student->id) required>
                                Team leader
                            </label>
                        </div>
                    @empty
                        <p class="lc-modal-context">No student accounts yet.</p>
                    @endforelse
                </div>

                <button type="submit" class="add-task-modal__done">Create Workgroup</button>
            </form>
        </div>

        @include('lecturer._modal-script')
    @endif
@endsection
