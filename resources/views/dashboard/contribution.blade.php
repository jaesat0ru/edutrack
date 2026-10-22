@extends('layouts.app')

@section('title', 'Project Contribution - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/contribution.css') }}">

    {{-- Heatmap styles live here so you only need to paste ONE view file --}}
    <style>
        .heatmap-layout {
            display: flex;
            gap: 24px;
            align-items: flex-start;
        }

        .heatmap-scroll {
            flex: 1;
            overflow-x: auto;
        }

        .heatmap {
            border-collapse: separate;
            border-spacing: 10px 8px;
        }

        .heatmap th {
            font-size: 12px;
            font-weight: 400;
            color: #555;
            text-align: center;
            min-width: 64px;
            max-width: 100px;
            vertical-align: bottom;
        }

        .heatmap__member {
            text-align: right !important;
            padding-right: 8px;
            min-width: 70px;
        }

        .heatmap td {
            text-align: center;
        }

        .heat-cell {
            display: inline-block;
            width: 26px;
            height: 26px;
            border-radius: 6px;
            border: 1px solid #8b7fc7;
            vertical-align: middle;
        }

        .heat-cell--low { background: #ece9fb; }
        .heat-cell--active { background: #a28df0; }
        .heat-cell--high { background: #41209c; }

        .heatmap-legend {
            flex: 0 0 auto;
            border: 1px solid #e5e5e5;
            border-radius: 12px;
            padding: 12px 18px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            font-size: 12px;
            color: #555;
        }

        .heatmap-legend p {
            margin: 0 0 8px;
        }

        .heatmap-legend ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .heatmap-legend li {
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
@endsection

@section('content')

    @php
        $heatmap = $heatmap ?? null;
        $heatmapSubjects = $heatmapSubjects ?? [];
        $selectedSubject = $selectedSubject ?? null;
    @endphp

    <div class="contribution-header">
        <h1 class="page-title">Project Contribution</h1>

        <form method="GET" class="subject-select-form">
            <select name="subject" class="subject-select" onchange="this.form.submit()">
                @forelse ($heatmapSubjects as $code)
                    <option value="{{ $code }}" @selected($selectedSubject === $code)>{{ $code }}</option>
                @empty
                    <option value="" selected>Subject</option>
                @endforelse
            </select>
        </form>
    </div>

    <section class="card contribution-card">

        <div class="contribution-section">
            <h2 class="card__title">Task Completion Heatmap</h2>
            <p class="card__subtitle">The measurement of actual hours of work</p>
            <p class="card__subtitle">Contribution is calculated from actual hours recorded on assigned tasks.</p>

            @if ($heatmap)
                <div class="heatmap-layout">
                    <div class="heatmap-scroll">
                        <table class="heatmap">
                            <thead>
                                <tr>
                                    <th></th>
                                    @foreach ($heatmap['tasks'] as $taskTitle)
                                        <th>{{ $taskTitle }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($heatmap['rows'] as $row)
                                    <tr>
                                        <th class="heatmap__member">{{ $row['name'] }}</th>
                                        @foreach ($row['cells'] as $cell)
                                            <td>
                                                <span class="heat-cell heat-cell--{{ $cell['level'] }}" title="{{ number_format($cell['hours'], 1) }} hours"></span>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="heatmap-legend">
                        <p>Contribution level:</p>
                        <ul>
                            <li><span class="heat-cell heat-cell--low"></span>Low</li>
                            <li><span class="heat-cell heat-cell--active"></span>Active</li>
                            <li><span class="heat-cell heat-cell--high"></span>High</li>
                        </ul>
                    </div>
                </div>
            @else
                <p class="not-ready">There's nothing here yet.</p>
            @endif
        </div>

        <hr class="contribution-divider">

        <div class="contribution-section">
            <h2 class="card__title">My Tasks</h2>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Progress</th>
                        <th>Contribution Level</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tasks as $task)
                        <tr>
                            <td>{{ $task->title }}</td>
                            <td>{{ $task->completion_percentage }}%</td>
                            <td>{{ $task->contribution_score }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="not-ready">No tasks are currently assigned to you.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <hr class="contribution-divider">

        <div class="contribution-section">
            <h2 class="card__title">Group Members Participation</h2>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Group Members</th>
                        <th>Participation %</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($participation as $userId => $score)
                        <tr>
                            <td>{{ $userId === auth()->id() ? 'You' : 'Member' }}</td>
                            <td>{{ $score }}%</td>
                            <td>{{ $score > 0 ? 'Active' : 'Not started' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="not-ready">No participation data is available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </section>

@endsection