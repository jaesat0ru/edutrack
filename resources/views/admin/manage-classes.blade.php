@extends('layouts.admin')

@section('title', 'Manage Classes')

@section('content')
    <div class="admin-page-heading">
        <div><p class="admin-eyebrow">ACADEMIC CATALOG</p><h1>Manage Classes</h1></div>
        <button type="button" class="admin-btn" data-modal-open="create-class">+ Add class</button>
    </div>

    @if (session('status'))<div class="admin-feedback admin-feedback--success">{{ session('status') }}</div>@endif
    @if (session('warning'))<div class="admin-feedback admin-feedback--error">{{ session('warning') }}</div>@endif
    @if (session('error'))<div class="admin-feedback admin-feedback--error">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="admin-feedback admin-feedback--error">{{ $errors->first() }}</div>@endif

    <div class="admin-toolbar" data-table-filters="classes-table">
        <label class="admin-toolbar__search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
            <input type="search" placeholder="Search class or lecturer" aria-label="Search classes" data-filter="search">
        </label>
        <select aria-label="Filter by subject" data-filter="subject">
            <option value="">Subject</option>
            @foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->code }}</option>@endforeach
        </select>
        <select aria-label="Filter by semester" data-filter="semester">
            <option value="">Semester</option>
            @foreach ($subjects->pluck('semester')->filter()->unique()->sort(SORT_NATURAL) as $semester)
                <option value="{{ mb_strtolower($semester) }}">{{ $semester }}</option>
            @endforeach
        </select>
    </div>

    <section class="admin-panel admin-panel--flush">
        <div class="admin-panel__header"><div><h2>Class directory</h2><p class="admin-panel__hint">{{ $classes->count() }} classes · A lecturer sees a class as soon as it is assigned to them.</p></div></div>
        <div class="admin-table-wrap">
            <table class="admin-table admin-table--grid">
                <thead><tr><th>Class</th><th>Subject</th><th>Semester</th><th>Lecturer</th><th>Students</th><th>Workgroups</th><th>Actions</th></tr></thead>
                <tbody id="classes-table">
                    @forelse ($classes as $class)
                        <tr data-filter-row
                            data-search="{{ mb_strtolower($class->name.' '.$class->subject?->code.' '.$class->lecturer?->name) }}"
                            data-subject="{{ $class->subject_id }}"
                            data-semester="{{ mb_strtolower((string) $class->subject?->semester) }}">
                            <td><strong>{{ $class->name }}</strong></td>
                            <td><strong>{{ $class->subject?->code }}</strong><small class="admin-cell-subtitle">{{ $class->subject?->name }}</small></td>
                            <td>{{ $class->subject?->semester ?? '—' }}</td>
                            <td>
                                @if ($class->lecturer)
                                    <span class="admin-person">@include('admin.partials.avatar', ['user' => $class->lecturer, 'size' => 'sm']){{ $class->lecturer->name }}</span>
                                @else
                                    <span class="admin-cell-subtitle">Unassigned</span>
                                @endif
                            </td>
                            <td>
                                <span class="admin-person">
                                    @if ($class->students->isNotEmpty())
                                        <span class="admin-stack">
                                            @foreach ($class->students->take(3) as $student)
                                                @include('admin.partials.avatar', ['user' => $student, 'size' => 'sm'])
                                            @endforeach
                                        </span>
                                    @endif
                                    {{ $class->students_count }} {{ \Illuminate\Support\Str::plural('student', $class->students_count) }}
                                </span>
                            </td>
                            <td>{{ $class->workgroups_count }}</td>
                            <td>@include('admin.partials.row-actions', [
                                'editModal' => 'edit-class-'.$class->id,
                                'deleteUrl' => route('admin.classes.destroy', $class),
                                'label' => $class->name,
                                'confirm' => 'Delete this class? Classes with workgroups cannot be deleted.',
                            ])</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No classes yet. Click "+ Add class" to create the first one.</td></tr>
                    @endforelse
                    <tr data-filter-empty hidden><td colspan="7" class="admin-empty">No classes match your search.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <x-admin.modal id="create-class" title="Add class" wide>
        @if ($subjects->isEmpty())
            <p class="admin-modal__note">Add a subject first in Manage Subjects.</p>
        @else
            @php $fromOld = old('_modal') === 'create-class'; @endphp
            <form method="POST" action="{{ route('admin.classes.store') }}" class="admin-modal__form">
                @csrf
                <input type="hidden" name="_modal" value="create-class">
                <label class="admin-modal__label">Subject
                    <select class="admin-modal__input" name="subject_id" required>
                        <option value="">Choose a subject</option>
                        @foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected($fromOld && old('subject_id') == $subject->id)>{{ $subject->code }} · {{ $subject->name }}</option>@endforeach
                    </select>
                </label>
                <label class="admin-modal__label">Class name<input class="admin-modal__input" name="name" value="{{ $fromOld ? old('name') : '' }}" maxlength="50" placeholder="e.g. SWE 6" required></label>
                <label class="admin-modal__label admin-modal__wide">Lecturer
                    <select class="admin-modal__input" name="lecturer_id">
                        <option value="">Unassigned</option>
                        @foreach ($lecturers->where('is_active', true) as $lecturer)<option value="{{ $lecturer->id }}" @selected($fromOld && old('lecturer_id') == $lecturer->id)>{{ $lecturer->name }}</option>@endforeach
                    </select>
                </label>
                @include('admin.partials.class-student-picker', ['selected' => $fromOld ? collect(old('student_ids', []))->map(fn ($id) => (int) $id)->all() : []])
                <div class="admin-modal__actions"><button class="admin-modal__done" type="submit">Save class</button></div>
            </form>
        @endif
    </x-admin.modal>

    @foreach ($classes as $class)
        @php
            $modalId = 'edit-class-'.$class->id;
            $fromOld = old('_modal') === $modalId;
            $selected = $fromOld
                ? collect(old('student_ids', []))->map(fn ($id) => (int) $id)->all()
                : $class->students->pluck('id')->map(fn ($id) => (int) $id)->all();
        @endphp
        <x-admin.modal :id="$modalId" title="Edit {{ $class->subject?->code }} · {{ $class->name }}" wide>
            <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="admin-modal__form">
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="{{ $modalId }}">
                <label class="admin-modal__label">Subject
                    <select class="admin-modal__input" name="subject_id" required>
                        @foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(($fromOld ? old('subject_id') : $class->subject_id) == $subject->id)>{{ $subject->code }} · {{ $subject->name }}</option>@endforeach
                    </select>
                </label>
                <label class="admin-modal__label">Class name<input class="admin-modal__input" name="name" value="{{ $fromOld ? old('name') : $class->name }}" maxlength="50" required></label>
                <label class="admin-modal__label admin-modal__wide">Lecturer
                    <select class="admin-modal__input" name="lecturer_id">
                        <option value="">Unassigned</option>
                        @foreach ($lecturers as $lecturer)
                            @php $chosen = ($fromOld ? old('lecturer_id') : $class->lecturer_id) == $lecturer->id; @endphp
                            @continue(! $lecturer->is_active && ! $chosen)
                            <option value="{{ $lecturer->id }}" @selected($chosen)>{{ $lecturer->name }}{{ $lecturer->is_active ? '' : ' (inactive)' }}</option>
                        @endforeach
                    </select>
                </label>
                @include('admin.partials.class-student-picker', ['selected' => $selected])
                <div class="admin-modal__actions"><button class="admin-modal__done" type="submit">Save changes</button></div>
            </form>
        </x-admin.modal>
    @endforeach
@endsection
