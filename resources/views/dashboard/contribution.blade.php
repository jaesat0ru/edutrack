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
            <p class="not-ready">There's nothing here yet.</p>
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

                    <tr>
                        <td colspan="3" class="not-ready">There's nothing here yet.</td>
                    </tr>
                    {{-- @endforelse --}}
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
                    <tr>
                        <td colspan="3" class="not-ready">There's nothing here yet.</td>
                    </tr>
                </tbody>
            </table>
        </div>

    </section>

@endsection