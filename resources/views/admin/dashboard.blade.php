@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

    <h1>System Overview</h1>

    <div class="admin-cards">
        <div class="admin-card">
            <div class="admin-card__label">Total Users</div>
            {{-- TODO: replace with real count, e.g. {{ $totalUsers }} --}}
            <div class="admin-card__value">0</div>
        </div>
        <div class="admin-card">
            <div class="admin-card__label">Total Workgroups</div>
            <div class="admin-card__value">0</div>
        </div>
        <div class="admin-card">
            <div class="admin-card__label">Total Subjects</div>
            <div class="admin-card__value">0</div>
        </div>
        <div class="admin-card">
            <div class="admin-card__label">Report Generated</div>
            <div class="admin-card__value">0</div>
        </div>
    </div>

    <div class="admin-filters">
        <input type="search" placeholder="Search user">
        <select>
            <option>Role</option>
            <option>Student</option>
            <option>Lecturer</option>
            <option>Admin</option>
        </select>
        <select>
            <option>Status</option>
            <option>Active</option>
            <option>Inactive</option>
        </select>
    </div>

    <div class="admin-panel">
        <h2>User Management</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Email</th>
                    <th>Full Name</th>
                    <th>Status</th>
                    <th>Role</th>
                    <th>Subject(s)</th>
                    <th>Workgroup(s)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                {{-- TODO: loop real users, e.g. @foreach($users as $user) ... @endforeach --}}
            </tbody>
        </table>
    </div>

@endsection