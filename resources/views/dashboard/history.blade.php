@extends('layouts.app')

@section('title', 'Academic History Log - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/history.css') }}">
@endsection

@section('content')

    <h1 class="page-title">Academic History Log</h1>

    <section class="card">

        {{--
            TEMP: no real activity data exists yet. This is where every
            future event should get logged, e.g.:
              - Plagiarism check completed
              - CGPA update (goal changed, or progress status changed)
              - Deadline reminder (task due tomorrow)
              - Lecturer notified once a student's work is checked

            Once that logging system exists, loop over $activities here.
            Example of what a real entry would look like:

            @forelse ($activities ?? [] as $activity)
                <div class="history-entry">
                    <div class="history-entry__time">
                        <span class="history-entry__date">{{ $activity['date'] }}</span>
                        <span class="history-entry__clock">{{ $activity['time'] }}</span>
                    </div>
                    <div class="history-entry__details">
                        <p class="history-entry__title">{{ $activity['title'] }}</p>
                        <p class="history-entry__desc">{{ $activity['description'] }}</p>
                    </div>
                </div>
            @empty
        --}}

        <p class="not-ready">No recent activities.</p>

        {{-- @endforelse --}}

    </section>

@endsection