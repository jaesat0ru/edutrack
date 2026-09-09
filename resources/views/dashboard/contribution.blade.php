@extends('layouts.app')

@section('title', 'Project Contribution - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/contribution.css') }}">
@endsection

@section('content')

    <div class="contribution-header">
        <h1 class="page-title">Project Contribution</h1>

        <form method="GET" class="subject-select-form">
            <select name="subject" class="subject-select">
                <option value="" selected>Subject</option>
            </select>
        </form>
    </div>

    <section class="card contribution-card">

        {{-- Task Completion Heatmap --}}
        <div class="contribution-section">
            <h2 class="card__title">Task Completion Heatmap</h2>
            <p class="card__subtitle">The measurement of actual hours of work</p>
            <p class="card__subtitle">Contribution is calculated from actual hours recorded on assigned tasks.</p>
        </div>

        <hr class="contribution-divider">

        {{-- My Tasks --}}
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

<<<<<<< Updated upstream
                    <tr>
                        <td colspan="3" class="not-ready">There's nothing here yet.</td>
                    </tr>
                    {{-- @endforelse --}}
=======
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
>>>>>>> Stashed changes
                </tbody>
            </table>
        </div>

        <hr class="contribution-divider">

        {{-- Group Members Participation --}}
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
<<<<<<< Updated upstream
                    <tr>
                        <td colspan="3" class="not-ready">There's nothing here yet.</td>
                    </tr>
=======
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
>>>>>>> Stashed changes
                </tbody>
            </table>
        </div>

    </section>

@endsection