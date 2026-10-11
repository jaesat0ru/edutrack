@extends('layouts.app')

@section('title', 'Student Dashboard - EduTrack')

@section('content')

    @php
        // Safety net: if the controller doesn't send these, the page still loads.
        $projectContribution = $projectContribution ?? collect();
        $subjectContribution = $subjectContribution ?? collect();
        $subjectColors = $subjectColors ?? [];

        $hasPie = $projectContribution->sum('total') > 0;
        $hasBar = $subjectContribution->sum('percent') > 0;
    @endphp

    <h1 class="page-title">Trends</h1>

    <section class="trends-row">
        <div class="card card--chart">
            <h2 class="card__title">Subject Contribution Percentage</h2>

            @if ($hasBar)
                <div style="position: relative; height: 300px;">
                    <canvas id="subjectBar"></canvas>
                </div>
            @else
                <p class="not-ready">There's nothing to show yet!</p>
            @endif
        </div>

        <div class="card card--pie">
            <h2 class="card__title">Current Project Contribution</h2>

            @if ($hasPie)
                <div style="position: relative; height: 300px;">
                    <canvas id="projectPie"></canvas>
                </div>
            @else
                <p class="not-ready">There's nothing to show yet!</p>
            @endif
        </div>
    </section>

    <section class="card card--wide">
        <h2 class="card__title">Performance Progress</h2>
        <p class="not-ready">There's nothing to show yet!</p>
    </section>

    <h1 class="page-title page-title--tasks">Task &amp; Deadlines</h1>

    <section class="card card--tasks">
        @php
            // Only unfinished tasks, soonest deadline first.
            // $tasks is already sent by StudentDashboardController (the student's assigned tasks).
            $ongoingTasks = ($tasks ?? collect())
                ->where('status', '!=', 'completed')
                ->sortBy(fn ($task) => $task->due_date ? \Carbon\Carbon::parse($task->due_date)->timestamp : PHP_INT_MAX);
        @endphp

        {{--
            Students cannot create tasks — only lecturers assign them.
            Do not add an "Add Task" button here.
        --}}
        @if ($ongoingTasks->isNotEmpty())
            <div class="task-grid">
                @foreach ($ongoingTasks as $task)
                    <div class="task-row" title="{{ $task->title }}">
                        <span class="task-chip">{{ $task->workgroup?->subject?->code ?? $task->workgroup?->name ?? 'Task' }}</span>
                        <div class="task-row__right">
                            <span class="task-percent">{{ (int) $task->completion_percentage }}%</span>
                            <div class="task-progress">
                                <div class="task-progress__bar" style="width: {{ (int) $task->completion_percentage }}%"></div>
                            </div>
                            <span class="task-due">
                                @if ($task->due_date)
                                    Due: {{ \Carbon\Carbon::parse($task->due_date)->format('d/m/Y, g:ia') }}
                                @else
                                    No deadline
                                @endif
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="not-ready">There's nothing to show yet!</p>
        @endif
    </section>

    @if ($hasPie || $hasBar)
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            @if ($hasBar)
                new Chart(document.getElementById('subjectBar'), {
                    type: 'bar',
                    data: {
                        labels: @json($subjectContribution->pluck('code')->values()),
                        datasets: [{
                            data: @json($subjectContribution->pluck('percent')->values()),
                            backgroundColor: @json($subjectContribution->pluck('code')->map(fn ($code) => $subjectColors[$code] ?? '#907ce3')->values()),
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) { return ctx.parsed.y + '%'; }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                title: { display: true, text: 'Contribution Percentage (%)' },
                                ticks: { callback: function (value) { return value + '%'; } }
                            },
                            x: {
                                title: { display: true, text: 'Subject' }
                            }
                        }
                    }
                });
            @endif

            @if ($hasPie)
                new Chart(document.getElementById('projectPie'), {
                    type: 'doughnut',
                    data: {
                        labels: @json($projectContribution->pluck('code')->values()),
                        datasets: [{
                            data: @json($projectContribution->pluck('total')->values()),
                            backgroundColor: @json($projectContribution->pluck('code')->map(fn ($code) => $subjectColors[$code] ?? '#907ce3')->values()),
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '45%',
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) {
                                        var total = ctx.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                                        return ctx.label + ': ' + (ctx.parsed / total * 100).toFixed(1) + '%';
                                    }
                                }
                            }
                        }
                    }
                });
            @endif
        </script>
    @endif

@endsection