@extends('layouts.admin')

@section('title', 'Manage Subjects')

@section('content')
    <h1>Manage Subjects</h1>
    <section class="admin-panel">
        <div class="admin-panel__header"><h2>Subject Directory</h2><button type="button" class="admin-btn">Add Subject</button></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Subject Code</th><th>Subject Name</th><th>Description</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse (\App\Models\Subject::orderBy('code')->get() as $subject)
                        <tr><td>{{ $subject->code }}</td><td>{{ $subject->name }}</td><td>{{ $subject->description ?: '—' }}</td><td><button type="button" class="admin-action-btn edit">Edit</button></td></tr>
                    @empty
                        <tr><td colspan="4" class="admin-empty">No subjects found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
