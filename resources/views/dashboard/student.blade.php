@extends('layouts.app')

@section('title', 'Student Dashboard - EduTrack')

@section('content')

    <h1 class="page-title">Trends</h1>

    <section class="trends-row">
        <div class="card card--chart">
            <h2 class="card__title">Subject Contribution Percentage</h2>
            <p class="not-ready">There's nothing to show yet!</p>
        </div>

        <div class="card card--pie">
            <h2 class="card__title">Current Project Contribution</h2>
            <p class="not-ready">There's nothing to show yet!</p>
        </div>
    </section>

    <section class="card card--wide">
        <h2 class="card__title">Performance Progress</h2>
        <p class="not-ready">There's nothing to show yet!</p>
    </section>

    <h1 class="page-title page-title--tasks">Task &amp; Deadlines</h1>

    <section class="card card--tasks">
        <p class="not-ready">There's nothing to show yet!</p>
    </section>

@endsection