@extends('layouts.app')

@section('title', 'Academic History Log - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/history.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')

    <h1 class="page-title">Academic History Log</h1>

    <section class="card">
        @php
            $typeLabels = [
                'deadline' => ['Deadline', 'in_progress'],
                'task' => ['Task', 'in_progress'],
                'contribution' => ['Contribution', 'approved'],
                'plagiarism' => ['Plagiarism', 'rejected'],
                'report' => ['Report', 'submitted'],
                'cgpa' => ['CGPA', 'waiting'],
                'academic_risk' => ['Academic risk', 'rejected'],
            ];
        @endphp

        @if (empty($events) || $events->isEmpty())
            <p class="not-ready">No recent activities.</p>
        @else
            <ul class="eu-timeline">
                @foreach ($events as $event)
                    @php [$label, $badge] = $typeLabels[$event->type] ?? [ucfirst($event->type), 'pending']; @endphp
                    <li>
                        <div class="eu-timeline__type"><span class="eu-badge eu-badge--{{ $badge }}">{{ $label }}</span></div>
                        <div>
                            <div class="eu-timeline__title">{{ $event->title }}</div>
                            @if ($event->message)
                                <div class="eu-timeline__msg">{{ $event->message }}</div>
                            @endif
                            <div class="eu-timeline__time">
                                {{ $event->created_at->format('d M Y, h:i A') }}
                                @if ($event->workgroup)
                                    · {{ $event->workgroup->name }}
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

@endsection
