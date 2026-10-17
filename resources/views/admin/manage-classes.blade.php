@extends('layouts.admin')

@section('title', 'Manage Classes')

@section('content')
    <div class="admin-page-heading">
        <div><p class="admin-eyebrow">ACADEMIC CATALOG</p><h1>Manage Classes</h1></div>
    </div>

    @if (session('status'))<div class="admin-feedback admin-feedback--success">{{ session('status') }}</div>@endif
    @if (session('warning'))<div class="admin-feedback admin-feedback--error">{{ session('warning') }}</div>@endif
    @if (session('error'))<div class="admin-feedback admin-feedback--error">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="admin-feedback admin-feedback--error">{{ $errors->first() }}</div>@endif

    <section class="admin-panel">
        <div class="admin-panel__header"><div><h2>Class directory</h2><p class="admin-panel__hint">{{ $classes->count() }} classes · A lecturer sees a class as soon as it is assigned to them.</p></div></div>
        <details class="admin-form-disclosure" id="create-class" @if ($errors->any()) open @endif>
            <summary class="admin-btn">Add class</summary>
            @if ($subjects->isEmpty())
                <p class="admin-empty">Add a subject first in Manage Subjects.</p>
            @else
                <form method="POST" action="{{ route('admin.classes.store') }}" class="admin-form-grid">
                    @csrf
                    <label>Subject<select name="subject_id" required><option value="">Choose a subject</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->code }} · {{ $subject->name }}</option>@endforeach</select></label>
                    <label>Class name<input name="name" value="{{ old('name') }}" maxlength="50" placeholder="e.g. SWE 6" required></label>
                    <label>Lecturer<select name="lecturer_id"><option value="">Unassigned</option>@foreach ($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected(old('lecturer_id') == $lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select></label>
                    @include('admin.partials.class-student-picker', ['selected' => collect(old('student_ids', []))->map(fn ($id) => (int) $id)->all()])
                    <div class="admin-form-actions"><button class="admin-btn" type="submit">Save class</button></div>
                </form>
            @endif
        </details>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Subject</th><th>Class</th><th>Lecturer</th><th>Students</th><th>Workgroups</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($classes as $class)
                        <tr>
                            <td>{{ $class->subject?->code }} · {{ $class->subject?->name }}</td>
                            <td><strong>{{ $class->name }}</strong></td>
                            <td>{{ $class->lecturer?->name ?? 'Unassigned' }}</td>
                            <td>{{ $class->students_count }}</td>
                            <td>{{ $class->workgroups_count }}</td>
                            <td><div class="admin-row-actions">
                                <details class="admin-edit-disclosure"><summary class="admin-action-btn">Edit</summary>
                                    <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="admin-form-grid admin-form-grid--edit">
                                        @csrf @method('PUT')
                                        <label>Subject<select name="subject_id" required>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected($class->subject_id == $subject->id)>{{ $subject->code }} · {{ $subject->name }}</option>@endforeach</select></label>
                                        <label>Class name<input name="name" value="{{ $class->name }}" maxlength="50" required></label>
                                        <label>Lecturer<select name="lecturer_id"><option value="">Unassigned</option>@foreach ($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected($class->lecturer_id == $lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select></label>
                                        @include('admin.partials.class-student-picker', ['selected' => $class->students->pluck('id')->map(fn ($id) => (int) $id)->all()])
                                        <div class="admin-form-actions"><button class="admin-btn" type="submit">Save changes</button></div>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.classes.destroy', $class) }}" onsubmit="return confirm('Delete this class? Classes with workgroups cannot be deleted.')">
                                    @csrf @method('DELETE')<button type="submit" class="admin-action-btn admin-action-btn--danger">Delete</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="admin-empty">No classes yet. Click "Add class" to create the first one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
