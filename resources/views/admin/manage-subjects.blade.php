@extends('layouts.admin')

@section('title', 'Manage Subjects')

@section('content')

    <h1>Manage Subject</h1>

    <div class="admin-filters">
        <input type="search" placeholder="Search subjects">
    </div>

    <div class="admin-btn-row">
        <button class="admin-btn">Add Subject</button>
    </div>

    <div class="admin-panel">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Lecturer</th>
                    <th>Credits</th>
                    <th>Semester</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                {{-- TODO: loop real subjects, e.g. @foreach($subjects as $subject) ... @endforeach --}}
            </tbody>
        </table>
    </div>

@endsection