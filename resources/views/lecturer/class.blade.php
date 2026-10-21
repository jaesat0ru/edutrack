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

    @php $classId = $workgroups->first()?->course_class_id; @endphp
    <div class="lc-heading-row">
        <div class="page-heading">
            <h1>{{ $subject->code }} - {{ $className }}</h1>
        </div>
        {{-- Opens the plagiarism checker already on this class. --}}
        @if ($classId !== null && $workgroups->count() > 1)
            <a class="lc-button lc-button--ghost" href="{{ route('lecturer.plagiarism.checker', ['class' => $classId]) }}#compare">Check plagiarism</a>
        @endif
    </div>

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
@endsection
