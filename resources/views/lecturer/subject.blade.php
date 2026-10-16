@extends('layouts.lecturer-settings')

@section('title', $subject->code.' - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
@endsection

@section('content')
    <nav class="lc-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('lecturer.dashboard') }}">Subjects and Classes</a> › <span>{{ $subject->code }}</span>
    </nav>

    <div class="page-heading">
        <h1>{{ $subject->code }}</h1>
    </div>
    <p class="lc-subtitle">{{ $subject->name }}</p>

    @if ($classes->isEmpty())
        <div class="empty-state">
            <p class="empty-state__text">No classes in this subject yet.</p>
        </div>
    @else
        <div class="lc-class-tiles">
            @foreach ($classes as $className)
                <a class="lc-class-tile" href="{{ route('lecturer.classes.show', [$subject, $className]) }}">{{ $className }}</a>
            @endforeach
        </div>
    @endif
@endsection
