@extends('layouts.admin')

@section('title', 'Manage Subjects')

@section('content')
    <div class="admin-page-heading">
        <div><p class="admin-eyebrow">ACADEMIC CATALOG</p><h1>Manage Subjects</h1></div>
    </div>

    @if (session('status'))<div class="admin-feedback admin-feedback--success">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="admin-feedback admin-feedback--error">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="admin-feedback admin-feedback--error">{{ $errors->first() }}</div>@endif

    <section class="admin-panel">
        <div class="admin-panel__header"><div><h2>Subject directory</h2><p class="admin-panel__hint">{{ $subjects->count() }} subjects</p></div></div>
        <details class="admin-form-disclosure" id="create-subject">
            <summary class="admin-btn">Add subject</summary>
            <form method="POST" action="{{ route('admin.subjects.store') }}" class="admin-form-grid">
                @csrf
                <label>Subject code<input name="code" value="{{ old('code') }}" maxlength="255" required></label>
                <label>Subject name<input name="name" value="{{ old('name') }}" maxlength="255" required></label>
                <label>Lecturer<select name="lecturer_id"><option value="">Unassigned</option>@foreach ($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected(old('lecturer_id') == $lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select></label>
                <label>Credits<input name="credits" type="number" min="1" max="30" value="{{ old('credits', 3) }}" required></label>
                <label>Semester<input name="semester" value="{{ old('semester') }}" maxlength="50" placeholder="e.g. 2026 Semester 1" required></label>
                <label class="admin-form-grid__wide">Description<textarea name="description" rows="2" maxlength="2000">{{ old('description') }}</textarea></label>
                <div class="admin-form-actions"><button class="admin-btn" type="submit">Save subject</button></div>
            </form>
        </details>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Code</th><th>Subject</th><th>Lecturer</th><th>Credits</th><th>Semester</th><th>Workgroups</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($subjects as $subject)
                        <tr>
                            <td><strong>{{ $subject->code }}</strong></td>
                            <td>{{ $subject->name }}</td>
                            <td>{{ $subject->lecturer?->name ?? 'Unassigned' }}</td>
                            <td>{{ $subject->credits }}</td>
                            <td>{{ $subject->semester ?? '—' }}</td>
                            <td>{{ $subject->workgroups_count }}</td>
                            <td><div class="admin-row-actions">
                                <details class="admin-edit-disclosure"><summary class="admin-action-btn">Edit</summary>
                                    <form method="POST" action="{{ route('admin.subjects.update', $subject) }}" class="admin-form-grid admin-form-grid--edit">
                                        @csrf @method('PUT')
                                        <label>Subject code<input name="code" value="{{ $subject->code }}" maxlength="255" required></label>
                                        <label>Subject name<input name="name" value="{{ $subject->name }}" maxlength="255" required></label>
                                        <label>Lecturer<select name="lecturer_id"><option value="">Unassigned</option>@foreach ($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected($subject->lecturer_id == $lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select></label>
                                        <label>Credits<input name="credits" type="number" min="1" max="30" value="{{ $subject->credits }}" required></label>
                                        <label>Semester<input name="semester" value="{{ $subject->semester }}" maxlength="50" required></label>
                                        <label class="admin-form-grid__wide">Description<textarea name="description" rows="2" maxlength="2000">{{ $subject->description }}</textarea></label>
                                        <div class="admin-form-actions"><button class="admin-btn" type="submit">Save changes</button></div>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}" onsubmit="return confirm('Delete this subject? Subjects with workgroups cannot be deleted.')">
                                    @csrf @method('DELETE')<button type="submit" class="admin-action-btn admin-action-btn--danger">Delete</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No subjects found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
