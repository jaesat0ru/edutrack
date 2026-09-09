@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <h1>System Overview</h1>
    <div class="admin-cards">
        <div class="admin-card"><span class="admin-card__label">Total Users</span><strong class="admin-card__value">{{ \App\Models\User::count() }}</strong></div>
        <div class="admin-card"><span class="admin-card__label">Total Workgroups</span><strong class="admin-card__value">{{ \App\Models\Workgroup::count() }}</strong></div>
        <div class="admin-card"><span class="admin-card__label">Total Subjects</span><strong class="admin-card__value">{{ \App\Models\Subject::count() }}</strong></div>
        <div class="admin-card"><span class="admin-card__label">Reports Generated</span><strong class="admin-card__value">{{ \App\Models\Report::count() }}</strong></div>
    </div>

    <section class="admin-panel">
        <h2>User Management</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Email</th><th>Full Name</th><th>Role</th><th>Institution</th><th>Course</th></tr></thead>
                <tbody>
                    @foreach (\App\Models\User::query()->orderBy('name')->get() as $user)
                        <tr><td>{{ $user->email }}</td><td>{{ $user->name }}</td><td><span class="badge badge-{{ $user->role }}">{{ str_replace('_', ' ', ucfirst($user->role)) }}</span></td><td>{{ $user->institution }}</td><td>{{ $user->course }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
