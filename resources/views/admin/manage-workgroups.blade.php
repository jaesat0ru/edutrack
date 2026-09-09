@extends('layouts.admin')

@section('title', 'Manage Workgroups')

@section('content')

    <h1>Manage Workgroups</h1>

    <div class="admin-filters">
        <input type="search" placeholder="Search workgroups">
    </div>

    <div class="admin-btn-row">
        <button class="admin-btn">Create Workgroup</button>
        <button class="admin-btn">Manage Leaders</button>
        <button class="admin-btn">Manage Members</button>
    </div>

    <div class="admin-panel">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Group Name</th>
                    <th>Leader</th>
                    <th>Members</th>
                    <th>Created Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                {{-- TODO: loop real workgroups, e.g. @foreach($workgroups as $group) ... @endforeach --}}
            </tbody>
        </table>
    </div>

@endsection