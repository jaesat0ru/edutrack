@extends('layouts.admin')

@section('title', 'Manage Subjects')

@section('content')
    <div class="admin-page-heading">
        <div><p class="admin-eyebrow">ACADEMIC CATALOG</p><h1>Manage Subjects</h1></div>
        <button type="button" class="admin-btn" data-modal-open="create-subject">+ Add subject</button>
    </div>

    @if (session('status'))<div class="admin-feedback admin-feedback--success">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="admin-feedback admin-feedback--error">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="admin-feedback admin-feedback--error">{{ $errors->first() }}</div>@endif

    <div class="admin-toolbar" data-table-filters="subjects-table">
        <label class="admin-toolbar__search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
            <input type="search" placeholder="Search code or name" aria-label="Search subjects" data-filter="search">
        </label>
        <select aria-label="Filter by semester" data-filter="semester">
            <option value="">Semester</option>
            @foreach ($subjects->pluck('semester')->filter()->unique()->sort(SORT_NATURAL) as $semester)
                <option value="{{ mb_strtolower($semester) }}">{{ $semester }}</option>
            @endforeach
        </select>
    </div>

    <section class="admin-panel admin-panel--flush">
        <div class="admin-panel__header"><div><h2>Subject directory</h2><p class="admin-panel__hint">{{ $subjects->count() }} subjects</p></div></div>
        <div class="admin-table-wrap">
            <table class="admin-table admin-table--grid">
                <thead><tr><th>Subject</th><th class="admin-cell--left">Lecturer</th><th>Credits</th><th>Semester</th><th>Workgroups</th><th>Actions</th></tr></thead>
                <tbody id="subjects-table">
                    @forelse ($subjects as $subject)
                        <tr data-filter-row
                            data-search="{{ mb_strtolower($subject->code.' '.$subject->name) }}"
                            data-semester="{{ mb_strtolower((string) $subject->semester) }}">
                            <td><strong>{{ $subject->code }}</strong><small class="admin-cell-subtitle">{{ $subject->name }}</small></td>
                            {{-- Left-aligned so the avatars line up whatever the length of the name. --}}
                            <td class="admin-cell--left">
                                @if ($subject->lecturer)
                                    <span class="admin-person">@include('admin.partials.avatar', ['user' => $subject->lecturer, 'size' => 'sm']){{ $subject->lecturer->name }}</span>
                                @else
                                    <span class="admin-cell-subtitle">Unassigned</span>
                                @endif
                            </td>
                            <td>{{ $subject->credits }}</td>
                            <td>{{ $subject->semester ?? '—' }}</td>
                            <td>{{ $subject->workgroups_count }}</td>
                            <td>@include('admin.partials.row-actions', [
                                'editModal' => 'edit-subject-'.$subject->id,
                                'deleteUrl' => route('admin.subjects.destroy', $subject),
                                'label' => $subject->code,
                                'confirm' => 'Delete this subject? Subjects with workgroups cannot be deleted.',
                            ])</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="admin-empty">No subjects yet. Click "+ Add subject" to create the first one.</td></tr>
                    @endforelse
                    <tr data-filter-empty hidden><td colspan="6" class="admin-empty">No subjects match your search.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    @php
        // After a failed save, refill the form that was open; otherwise use the saved values.
        $subjectForm = function ($subject, string $modal) {
            $use = old('_modal') === $modal;
            return fn (string $field, $default = null) => $use ? old($field, $default) : ($subject?->{$field} ?? $default);
        };
    @endphp

    <x-admin.modal id="create-subject" title="Add subject" wide>
        @php $value = $subjectForm(null, 'create-subject'); @endphp
        <form method="POST" action="{{ route('admin.subjects.store') }}" class="admin-modal__form">
            @csrf
            <input type="hidden" name="_modal" value="create-subject">
            @include('admin.partials.subject-fields')
            <div class="admin-modal__actions"><button class="admin-modal__done" type="submit">Save subject</button></div>
        </form>
    </x-admin.modal>

    @foreach ($subjects as $subject)
        <x-admin.modal id="edit-subject-{{ $subject->id }}" title="Edit {{ $subject->code }}" wide>
            @php $value = $subjectForm($subject, 'edit-subject-'.$subject->id); @endphp
            <form method="POST" action="{{ route('admin.subjects.update', $subject) }}" class="admin-modal__form">
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="edit-subject-{{ $subject->id }}">
                @include('admin.partials.subject-fields')
                <div class="admin-modal__actions"><button class="admin-modal__done" type="submit">Save changes</button></div>
            </form>
        </x-admin.modal>
    @endforeach
@endsection
