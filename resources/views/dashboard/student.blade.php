@extends('layouts.app')

@section('title', 'Student Dashboard - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
    @php
        $palette = ['#5938d9', '#907ce3', '#65d34d', '#3c72be', '#e8952e', '#d9481f', '#1f9e86'];
        $shareTotal = (float) $projectShares->sum('value');
    @endphp

    <h1 class="page-title">Trends</h1>

    <section class="trends-row">
        <div class="card card--chart">
            <h2 class="card__title">Subject Contribution Percentage</h2>

            @if ($subjectContribution->isEmpty())
                <p class="not-ready">There's nothing to show yet!</p>
            @else
                <div class="eu-bars">
                    @foreach ($subjectContribution as $item)
                        <div>
                            <div class="eu-bar__head">
                                <strong>{{ $item['label'] }}</strong>
                                <span>{{ number_format($item['value'], 1) }}%</span>
                            </div>
                            <div class="eu-bar" role="img" aria-label="{{ $item['label'] }} {{ number_format($item['value'], 1) }} percent">
                                <div class="eu-bar__fill {{ $item['value'] <= 0 ? 'eu-bar__fill--zero' : '' }}" style="width: {{ min(100, max(0, $item['value'])) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="eu-note">Your share of the work in each subject's group project.</p>
            @endif
        </div>

        <div class="card card--pie">
            <h2 class="card__title">Current Project Contribution</h2>

            @if ($shareTotal <= 0)
                <p class="not-ready">There's nothing to show yet!</p>
            @else
                @php
                    $cursor = 0;
                    $stops = [];
                    foreach ($projectShares->values() as $index => $share) {
                        $color = $palette[$index % count($palette)];
                        $end = $cursor + ($share['value'] / $shareTotal * 100);
                        $stops[] = $color.' '.round($cursor, 2).'% '.round($end, 2).'%';
                        $cursor = $end;
                    }
                @endphp
                <div class="eu-donut-wrap">
                    <div class="eu-donut" style="background: conic-gradient({{ implode(', ', $stops) }})" role="img"
                         aria-label="Contribution split in {{ $projectGroup }}"></div>
                    <ul class="eu-legend">
                        @foreach ($projectShares->values() as $index => $share)
                            <li><i style="background: {{ $palette[$index % count($palette)] }}"></i>{{ $share['name'] }} {{ number_format($share['value'] / $shareTotal * 100, 0) }}%</li>
                        @endforeach
                    </ul>
                </div>
                <p class="eu-note" style="text-align:center">{{ $projectGroup }}</p>
            @endif
        </div>
    </section>

    <section class="card card--wide">
        <h2 class="card__title">Performance Progress</h2>

        @if ($trendPoints->isEmpty())
            <p class="not-ready">There's nothing to show yet!</p>
        @else
            @php
                $width = 640; $height = 220; $left = 36; $right = 16; $top = 16; $bottom = 32;
                $count = $trendPoints->count();
                $plotW = $width - $left - $right;
                $plotH = $height - $top - $bottom;
                $coords = [];
                foreach ($trendPoints->values() as $i => $point) {
                    $x = $left + ($count === 1 ? $plotW / 2 : $plotW * $i / ($count - 1));
                    $y = $top + $plotH * (1 - $point['value'] / 100);
                    $coords[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $point['date'], 'value' => $point['value']];
                }
                $line = collect($coords)->map(fn ($c) => $c['x'].','.$c['y'])->implode(' ');
            @endphp
            <svg class="eu-line-chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Completion progress of {{ $trendGroup }} over time">
                @foreach ([0, 25, 50, 75, 100] as $tick)
                    @php $ty = $top + $plotH * (1 - $tick / 100); @endphp
                    <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $ty }}" y2="{{ $ty }}" stroke="#e5e5e5" stroke-width="1"></line>
                    <text x="{{ $left - 6 }}" y="{{ $ty + 4 }}" text-anchor="end">{{ $tick }}%</text>
                @endforeach
                @if ($count > 1)
                    <polyline points="{{ $line }}" fill="none" stroke="#5938d9" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"></polyline>
                @endif
                @foreach ($coords as $c)
                    <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="4.5" fill="#5938d9"></circle>
                    <text x="{{ $c['x'] }}" y="{{ $height - 10 }}" text-anchor="middle">{{ $c['label'] }}</text>
                @endforeach
            </svg>
            <p class="eu-note">Completion of {{ $trendGroup }} over time.</p>
        @endif
    </section>

    <h1 class="page-title page-title--tasks">Task &amp; Deadlines</h1>

    <section class="card card--tasks">
        @if ($upcomingTasks->isEmpty())
            <p class="not-ready">There's nothing to show yet!</p>
        @else
            <div class="task-grid">
                @foreach ($upcomingTasks as $task)
                    <div class="task-row">
                        <a href="{{ route('tasks.show', $task) }}" class="task-chip" title="{{ $task->title }}" style="text-decoration:none">
                            {{ \Illuminate\Support\Str::limit($task->workgroup?->subject?->code ?? $task->title, 9) }}
                        </a>
                        <div class="task-row__right">
                            <span class="task-percent">{{ (int) $task->completion_percentage }}%</span>
                            <div class="task-progress"><div class="task-progress__bar" style="width: {{ (int) $task->completion_percentage }}%"></div></div>
                            <span class="task-due">
                                {{ $task->title }}
                                @if ($task->due_date)
                                    · Due {{ $task->due_date->format('d M, h:i A') }}
                                @endif
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="eu-note"><a class="eu-link" href="{{ route('tasks.index') }}">Open my board</a></p>
        @endif
    </section>

@endsection
