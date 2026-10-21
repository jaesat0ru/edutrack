@extends('layouts.admin')

@section('title', 'Manage Workgroups')

@section('content')
    <div class="admin-page-heading">
        <div><p class="admin-eyebrow">TEACHING GROUPS</p><h1>Manage Workgroups</h1></div>
        <button type="button" class="admin-btn" data-modal-open="create-workgroup">+ Create workgroup</button>
    </div>

    @if (session('status'))<div class="admin-feedback admin-feedback--success">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="admin-feedback admin-feedback--error">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="admin-feedback admin-feedback--error">{{ $errors->first() }}</div>@endif

    <div class="admin-toolbar" data-table-filters="workgroups-table">
        <label class="admin-toolbar__search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
            <input type="search" placeholder="Search group or student" aria-label="Search workgroups" data-filter="search">
        </label>
        <select aria-label="Filter by subject" data-filter="subject">
            <option value="">Subject</option>
            @foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->code }}</option>@endforeach
        </select>
        <select aria-label="Filter by class" data-filter="class">
            <option value="">Class</option>
            @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->subject?->code }} · {{ $class->name }}</option>@endforeach
        </select>
        <select aria-label="Filter by semester" data-filter="semester">
            <option value="">Semester</option>
            @foreach ($workgroups->pluck('subject.semester')->filter()->unique()->sort(SORT_NATURAL) as $semester)
                <option value="{{ mb_strtolower($semester) }}">{{ $semester }}</option>
            @endforeach
        </select>
    </div>

    <section class="admin-panel admin-panel--flush">
        <div class="admin-panel__header"><div><h2>Workgroup directory</h2><p class="admin-panel__hint">{{ $workgroups->count() }} workgroups</p></div></div>
        <div class="admin-table-wrap">
            <table class="admin-table admin-table--grid">
                <thead><tr><th>Group</th><th>Class</th><th>Subject</th><th>Semester</th><th>Leader</th><th>Members</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody id="workgroups-table">
                    @forelse ($workgroups as $workgroup)
                        <tr data-filter-row
                            data-search="{{ mb_strtolower($workgroup->name.' '.$workgroup->members->pluck('name')->implode(' ')) }}"
                            data-subject="{{ $workgroup->subject_id }}"
                            data-class="{{ $workgroup->course_class_id }}"
                            data-semester="{{ mb_strtolower((string) $workgroup->subject?->semester) }}">
                            <td>
                                <strong>{{ $workgroup->name }}</strong>
                                @if ($workgroup->lecturer)
                                    <small class="admin-cell-subtitle">{{ $workgroup->lecturer->name }}</small>
                                @else
                                    {{-- No lecturer means no lecturer ever sees this group. --}}
                                    <span class="admin-pill admin-pill--warn" title="No lecturer will see this group. Edit it to choose one.">No lecturer</span>
                                @endif
                            </td>
                            <td>{{ $workgroup->courseClass?->name ?? '—' }}</td>
                            <td><strong>{{ $workgroup->subject?->code }}</strong><small class="admin-cell-subtitle">{{ $workgroup->subject?->name }}</small></td>
                            <td>{{ $workgroup->subject?->semester ?? '—' }}</td>
                            <td>
                                @if ($workgroup->teamLeader)
                                    <span class="admin-person">@include('admin.partials.avatar', ['user' => $workgroup->teamLeader, 'size' => 'sm']){{ $workgroup->teamLeader->name }}</span>
                                @else
                                    <span class="admin-cell-subtitle">Unassigned</span>
                                @endif
                            </td>
                            <td><div class="admin-member-roster">
                                @php $memberCount = $workgroup->members->count(); @endphp
                                @forelse ($workgroup->members as $member)
                                    @if ($loop->index === 3)
                                        {{-- Long groups: 3 names, then "+N more" opens the rest (CSS only). --}}
                                        <input type="checkbox" class="admin-more__toggle" id="members-{{ $workgroup->id }}">
                                        <div class="admin-more__rest">
                                    @endif
                                    <div class="admin-member-roster__item">
                                        <span class="admin-person">@include('admin.partials.avatar', ['user' => $member, 'size' => 'xs']){{ $member->name }}</span>
                                        @if ((int) $member->id === (int) $workgroup->team_leader_id)
                                            <small>Leader</small>
                                        @elseif ($workgroup->tasks->contains('assigned_to', $member->id))
                                            <small title="Reassign this student's tasks before removing them">Tasks assigned</small>
                                        @else
                                            <form method="POST" action="{{ route('admin.workgroups.members.remove', $workgroup) }}" onsubmit="return confirm('Remove {{ addslashes($member->name) }} from this workgroup?')">
                                                @csrf @method('DELETE')
                                                <input type="hidden" name="user_id" value="{{ $member->id }}">
                                                <button type="submit" class="admin-member-remove" aria-label="Remove {{ $member->name }}">Remove</button>
                                            </form>
                                        @endif
                                    </div>
                                    @if ($loop->last && $memberCount > 3)
                                        </div>
                                        <label for="members-{{ $workgroup->id }}" class="admin-chip admin-chip--more admin-more__label">
                                            <span class="admin-more__count">+{{ $memberCount - 3 }} more</span><span class="admin-more__less">Show less</span>
                                        </label>
                                    @endif
                                @empty
                                    <span class="admin-cell-subtitle">No members</span>
                                @endforelse
                            </div></td>
                            <td>{{ $workgroup->created_at?->format('M d, Y') }}</td>
                            <td>@include('admin.partials.row-actions', [
                                'editModal' => 'edit-workgroup-'.$workgroup->id,
                                'deleteUrl' => route('admin.workgroups.destroy', $workgroup),
                                'label' => $workgroup->name,
                                'confirm' => 'Delete this workgroup? Workgroups with tasks or reports cannot be deleted.',
                            ])</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="admin-empty">No workgroups yet. Click "+ Create workgroup" to create the first one.</td></tr>
                    @endforelse
                    <tr data-filter-empty hidden><td colspan="8" class="admin-empty">No workgroups match your search.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Students on each class roster, so the form only offers the chosen class's students. --}}
    <script type="application/json" id="class-rosters">@json($classRosters)</script>

    <x-admin.modal id="create-workgroup" title="Create workgroup" wide>
        @if ($classes->isEmpty())
            <p class="admin-modal__note">Add a class first in Manage Classes. A workgroup is made from the students of one class.</p>
        @else
            @php
                $fromOld = old('_modal') === 'create-workgroup';
                $form = [
                    'name' => $fromOld ? old('name') : '',
                    'course_class_id' => $fromOld ? old('course_class_id') : '',
                    'lecturer_id' => $fromOld ? old('lecturer_id') : '',
                    'team_leader_id' => $fromOld ? old('team_leader_id') : '',
                    'member_ids' => $fromOld ? collect(old('member_ids', []))->map(fn ($id) => (int) $id)->all() : [],
                    'locked_ids' => [],
                ];
            @endphp
            <form method="POST" action="{{ route('admin.workgroups.store') }}" class="admin-modal__form" data-workgroup-form>
                @csrf
                <input type="hidden" name="_modal" value="create-workgroup">
                @include('admin.partials.workgroup-fields')
                <div class="admin-modal__actions"><button class="admin-modal__done" type="submit">Save workgroup</button></div>
            </form>
        @endif
    </x-admin.modal>

    @foreach ($workgroups as $workgroup)
        @php
            $modalId = 'edit-workgroup-'.$workgroup->id;
            $fromOld = old('_modal') === $modalId;
            $form = [
                'name' => $fromOld ? old('name') : $workgroup->name,
                'course_class_id' => $fromOld ? old('course_class_id') : $workgroup->course_class_id,
                'lecturer_id' => $fromOld ? old('lecturer_id') : $workgroup->lecturer_id,
                'team_leader_id' => $fromOld ? old('team_leader_id') : $workgroup->team_leader_id,
                'member_ids' => $fromOld
                    ? collect(old('member_ids', []))->map(fn ($id) => (int) $id)->all()
                    : $workgroup->members->pluck('id')->map(fn ($id) => (int) $id)->all(),
                // Students with tasks in this group must stay until their tasks are reassigned.
                'locked_ids' => $workgroup->tasks->pluck('assigned_to')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all(),
            ];
        @endphp
        <x-admin.modal :id="$modalId" title="Edit {{ $workgroup->name }}" wide>
            <form method="POST" action="{{ route('admin.workgroups.update', $workgroup) }}" class="admin-modal__form" data-workgroup-form>
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="{{ $modalId }}">
                @include('admin.partials.workgroup-fields')
                <p class="admin-modal__note admin-modal__wide">Created {{ $workgroup->created_at?->format('M d, Y H:i') }}</p>
                <div class="admin-modal__actions"><button class="admin-modal__done" type="submit">Save changes</button></div>
            </form>
        </x-admin.modal>
    @endforeach
@endsection
