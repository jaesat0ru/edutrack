@extends('layouts.admin')

@section('title', 'Manage Workgroups')

@section('content')
    <h1>Manage Workgroups</h1>
    <section class="admin-panel">
        <div class="admin-panel__header"><h2>Workgroup Directory</h2><button type="button" class="admin-btn">Create Workgroup</button></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Subject</th><th>Group Name</th><th>Leader</th><th>Lecturer</th><th>Members</th></tr></thead>
                <tbody>
                    @forelse (\App\Models\Workgroup::with(['subject', 'teamLeader', 'lecturer', 'members'])->orderBy('name')->get() as $workgroup)
                        <tr><td>{{ $workgroup->subject->name ?? '—' }}</td><td>{{ $workgroup->name }}</td><td>{{ $workgroup->teamLeader->name ?? '—' }}</td><td>{{ $workgroup->lecturer->name ?? '—' }}</td><td>{{ $workgroup->members->count() }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="admin-empty">No workgroups found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
