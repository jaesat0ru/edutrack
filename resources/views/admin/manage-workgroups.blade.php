@extends('layouts.admin')

@section('title', 'Manage Workgroups')

@section('content')
    <div class="admin-page-heading">
        <div><p class="admin-eyebrow">TEACHING GROUPS</p><h1>Manage Workgroups</h1></div>
    </div>

    @if (session('status'))<div class="admin-feedback admin-feedback--success">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="admin-feedback admin-feedback--error">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="admin-feedback admin-feedback--error">{{ $errors->first() }}</div>@endif

    <section class="admin-panel">
        <div class="admin-panel__header"><div><h2>Workgroup directory</h2><p class="admin-panel__hint">{{ $workgroups->count() }} workgroups</p></div></div>
        <details class="admin-form-disclosure" id="create-workgroup">
            <summary class="admin-btn">Create workgroup</summary>
            <form method="POST" action="{{ route('admin.workgroups.store') }}" class="admin-form-grid">
                @csrf
                <label>Group name<input name="name" value="{{ old('name') }}" maxlength="255" required></label>
                <label>Class<select name="course_class_id" required><option value="">Choose a class</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected(old('course_class_id') == $class->id)>{{ $class->subject?->code }} · {{ $class->name }}</option>@endforeach</select><small>Must be a class of the chosen subject. Members must be on the class roster (set in Manage Classes).</small></label>
                <label>Subject<select name="subject_id" required><option value="">Choose a subject</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->code }} · {{ $subject->name }}</option>@endforeach</select></label>
                <label>Lecturer<select name="lecturer_id"><option value="">Unassigned</option>@foreach ($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected(old('lecturer_id') == $lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select></label>
                <label>Leader<select name="team_leader_id" required><option value="">Choose a leader</option>@foreach ($leaders as $leader)<option value="{{ $leader->id }}" @selected(old('team_leader_id') == $leader->id)>{{ $leader->name }}</option>@endforeach</select></label>
                <label class="admin-form-grid__wide">Members<textarea name="member_names" rows="4" placeholder="Enter one existing team member name per line">{{ old('member_names') }}</textarea><small>Enter existing team member names, one per line. The leader is included automatically.</small></label>
                <div class="admin-form-actions"><button class="admin-btn" type="submit">Save workgroup</button></div>
            </form>
        </details>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Group</th><th>Class</th><th>Subject</th><th>Leader</th><th>Members</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($workgroups as $workgroup)
                        <tr>
                            <td><strong>{{ $workgroup->name }}</strong><small class="admin-cell-subtitle">{{ $workgroup->lecturer?->name ?? 'No lecturer assigned' }}</small></td>
                            <td>{{ $workgroup->courseClass?->name ?? '—' }}</td>
                            <td>{{ $workgroup->subject?->code }} · {{ $workgroup->subject?->name }}</td>
                            <td>{{ $workgroup->teamLeader?->name ?? 'Unassigned' }}</td>
                            <td><div class="admin-member-roster">
                                @forelse ($workgroup->members as $member)
                                    <div class="admin-member-roster__item">
                                        <span>{{ $member->name }}</span>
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
                                @empty
                                    <span class="admin-cell-subtitle">No members</span>
                                @endforelse
                            </div></td>
                            <td>{{ $workgroup->created_at?->format('M d, Y') }}</td>
                            <td><div class="admin-row-actions">
                                <details class="admin-edit-disclosure"><summary class="admin-action-btn">Edit</summary>
                                    <form method="POST" action="{{ route('admin.workgroups.update', $workgroup) }}" class="admin-form-grid admin-form-grid--edit">
                                        @csrf @method('PUT')
                                        <label>Group name<input name="name" value="{{ $workgroup->name }}" maxlength="255" required></label>
                                        <label>Class<select name="course_class_id" required><option value="">Choose a class</option>@foreach ($classes as $class)<option value="{{ $class->id }}" @selected($workgroup->course_class_id == $class->id)>{{ $class->subject?->code }} · {{ $class->name }}</option>@endforeach</select></label>
                                        <label>Subject<select name="subject_id" required>@foreach ($subjects as $subject)<option value="{{ $subject->id }}" @selected($workgroup->subject_id == $subject->id)>{{ $subject->code }} · {{ $subject->name }}</option>@endforeach</select></label>
                                        <label>Lecturer<select name="lecturer_id"><option value="">Unassigned</option>@foreach ($lecturers as $lecturer)<option value="{{ $lecturer->id }}" @selected($workgroup->lecturer_id == $lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select></label>
                                        <label>Leader<select name="team_leader_id" required><option value="">Choose a leader</option>@foreach ($leaders as $leader)<option value="{{ $leader->id }}" @selected($workgroup->team_leader_id == $leader->id)>{{ $leader->name }}</option>@endforeach</select></label>
                                        <label class="admin-form-grid__wide">Members<textarea name="member_names" rows="4" placeholder="Enter one existing team member name per line">{{ $workgroup->members->pluck('name')->implode("\n") }}</textarea><small>Enter existing team member names, one per line. The leader is included automatically. Students with assigned tasks cannot be removed.</small></label>
                                        <p class="admin-readonly-date">Created {{ $workgroup->created_at?->format('M d, Y H:i') }}</p>
                                        <div class="admin-form-actions"><button class="admin-btn" type="submit">Save changes</button></div>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('admin.workgroups.destroy', $workgroup) }}" onsubmit="return confirm('Delete this workgroup? Workgroups with tasks or reports cannot be deleted.')">
                                    @csrf @method('DELETE')<button type="submit" class="admin-action-btn admin-action-btn--danger">Delete</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No workgroups found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
