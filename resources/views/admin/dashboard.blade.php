@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        // Read each collection once; the per-user lookups below are then answered from memory.
        \App\Models\Workgroup::query()->get();
        \App\Models\CourseClass::query()->get();
        \App\Models\Subject::query()->get();
        $users = \App\Models\User::query()
            ->with([
                'workgroups:id,name,subject_id', 'workgroups.subject:id,code',
                'courseClasses:id,subject_id', 'courseClasses.subject:id,code',
                'subjects:id,code,lecturer_id', 'lecturedWorkgroups:id,name,lecturer_id',
            ])
            ->orderBy('name')
            ->get();
        $roleLabels = ['admin' => 'Admin', 'lecturer' => 'Lecturer', 'team_leader' => 'Student', 'team_member' => 'Student'];
        $notices = ['user-updated' => 'User updated.', 'user-deleted' => 'User deleted.', 'user-created' => 'User created. They can log in with the email and password you set.'];
    @endphp

    <div class="admin-page-heading">
        <h1 class="admin-title">System Overview</h1>
        <button type="button" class="admin-btn" data-modal-open="create-user">+ Add user</button>
    </div>

    @if (isset($notices[request('notice')]))<div class="admin-feedback">{{ $notices[request('notice')] }}</div>@endif
    <div class="admin-feedback admin-feedback--error" data-js-feedback hidden></div>

    <div class="admin-cards">
        <div class="admin-card admin-stat">
            <span class="admin-stat__people">
                @foreach ($users->take(3) as $user)
                    @include('admin.partials.avatar', ['user' => $user, 'size' => 'md'])
                @endforeach
                @if ($users->count() > 3)
                    <span class="admin-avatar admin-avatar--md admin-avatar--more" aria-hidden="true">+{{ $users->count() - 3 }}</span>
                @endif
            </span>
            <div><span class="admin-card__label">Total Users</span><strong class="admin-card__value">{{ $users->count() }}</strong></div>
        </div>
        <div class="admin-card admin-stat">
            <svg class="admin-stat__icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="3"/><circle cx="5" cy="10" r="2.2"/><circle cx="19" cy="10" r="2.2"/><path d="M6.5 20a5.5 5.5 0 0 1 11 0M1.5 18.5a3.8 3.8 0 0 1 5-3.5M22.5 18.5a3.8 3.8 0 0 0-5-3.5"/></svg>
            <div><span class="admin-card__label">Total Workgroups</span><strong class="admin-card__value">{{ \App\Models\Workgroup::count() }}</strong></div>
        </div>
        <div class="admin-card admin-stat">
            <svg class="admin-stat__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8l4 4v10a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M4 7v12a2 2 0 0 0 2 2h10"/></svg>
            <div><span class="admin-card__label">Total Subjects</span><strong class="admin-card__value">{{ \App\Models\Subject::count() }}</strong></div>
        </div>
        <div class="admin-card admin-stat">
            <svg class="admin-stat__icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
            <div><span class="admin-card__label">Reports Generated</span><strong class="admin-card__value">{{ \App\Models\Report::count() }}</strong></div>
        </div>
    </div>

    @include('admin.partials.overview')

    <div class="admin-toolbar" data-user-filters>
        <label class="admin-toolbar__search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/></svg>
            <input type="search" placeholder="Search user" aria-label="Search user by name or email" data-filter="search">
        </label>
        <select aria-label="Filter by role" data-filter="role">
            <option value="">Role</option>
            <option value="student">Student</option>
            <option value="lecturer">Lecturer</option>
            <option value="admin">Admin</option>
        </select>
        <select aria-label="Filter by status" data-filter="status">
            <option value="">Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
    </div>

    <section class="admin-panel admin-panel--flush">
        <h2>User Management</h2>
        <div class="admin-table-wrap">
            <table class="admin-table admin-table--grid">
                <thead><tr><th>Email</th><th>Full Name</th><th>Status</th><th>Role</th><th>Subject(s)</th><th>Workgroup(s)</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $isLecturer = $user->role === 'lecturer';
                            $subjectCodes = $isLecturer
                                ? $user->subjects->pluck('code')
                                : $user->courseClasses->pluck('subject.code')->merge($user->workgroups->pluck('subject.code'));
                            $subjectCodes = $subjectCodes->filter()->unique()->sort()->values();
                            $groupNames = ($isLecturer ? $user->lecturedWorkgroups : $user->workgroups)->pluck('name')->unique()->sort()->values();
                            $isActive = $user->is_active !== false;
                            $roleKey = in_array($user->role, ['team_member', 'team_leader'], true) ? 'student' : $user->role;
                        @endphp
                        <tr data-user-row
                            data-search="{{ mb_strtolower($user->name.' '.$user->email) }}"
                            data-role="{{ $roleKey }}"
                            data-status="{{ $isActive ? 'active' : 'inactive' }}">
                            <td>{{ $user->email }}</td>
                            <td class="admin-cell--left"><span class="admin-person">@include('admin.partials.avatar', ['user' => $user, 'size' => 'sm']){{ $user->name }}</span></td>
                            <td><span class="admin-pill admin-pill--{{ $isActive ? 'active' : 'inactive' }}">{{ $isActive ? 'Active' : 'Inactive' }}</span></td>
                            <td><span class="admin-pill admin-pill--{{ $roleKey }}">{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</span></td>
                            @foreach (['subjects' => $subjectCodes, 'groups' => $groupNames] as $listKey => $items)
                                <td>
                                    @if ($items->isEmpty())
                                        —
                                    @else
                                        {{-- Show 2 chips; the rest open with "+N" (pure CSS, no JavaScript). --}}
                                        <div class="admin-chips" title="{{ $items->implode(', ') }}">
                                            @foreach ($items->take(2) as $item)<span class="admin-chip">{{ $item }}</span>@endforeach
                                            @if ($items->count() > 2)
                                                <input type="checkbox" class="admin-chips__toggle" id="chips-{{ $user->id }}-{{ $listKey }}" aria-label="Show all {{ $items->count() }} for {{ $user->name }}">
                                                @foreach ($items->slice(2) as $item)<span class="admin-chip admin-chip--extra">{{ $item }}</span>@endforeach
                                                <label for="chips-{{ $user->id }}-{{ $listKey }}" class="admin-chip admin-chip--more">
                                                    <span class="admin-chips__count">+{{ $items->count() - 2 }}</span><span class="admin-chips__less">Show less</span>
                                                </label>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                <div class="admin-icon-actions">
                                    <button type="button" class="admin-icon-btn admin-icon-btn--edit" aria-label="Edit {{ $user->name }}"
                                            data-user-edit
                                            data-url="{{ route('admin.users.update', $user) }}"
                                            data-user="{{ json_encode(['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'institution' => $user->institution, 'course' => $user->course, 'is_active' => $isActive]) }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19h3.5L18 9.5 14.5 6 5 15.5V19ZM13 7.5l3.5 3.5"/></svg>
                                    </button>
                                    @unless (auth()->user()->is($user))
                                        <button type="button" class="admin-icon-btn admin-icon-btn--delete" aria-label="Delete {{ $user->name }}"
                                                data-user-delete data-url="{{ route('admin.users.destroy', $user) }}" data-name="{{ $user->name }}">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 8l8 8M16 8l-8 8"/></svg>
                                        </button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="admin-empty">No users found.</td></tr>
                    @endforelse
                    <tr data-user-empty hidden><td colspan="7" class="admin-empty">No users match your search.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Admin creates accounts (e.g. lecturers) with the existing admin.users.store route. --}}
    <x-admin.modal id="create-user" title="Add user" wide>
        <form class="admin-modal__form" data-user-create data-url="{{ route('admin.users.store') }}">
            <div class="admin-modal__errors" data-form-errors hidden></div>
            <label class="admin-modal__label">Full name<input class="admin-modal__input" name="name" maxlength="255" required></label>
            <label class="admin-modal__label">Email<input class="admin-modal__input" name="email" type="email" maxlength="255" placeholder="name@gmi.edu.my" required></label>
            <label class="admin-modal__label">Role
                <select class="admin-modal__input" name="role" required>
                    <option value="team_member">Student</option>
                    <option value="lecturer">Lecturer</option>
                    <option value="admin">Admin</option>
                </select>
            </label>
            <label class="admin-modal__label">Password <small>(at least 8 characters with a letter and a number; share it with the user)</small><input class="admin-modal__input" name="password" type="password" minlength="8" autocomplete="new-password" required></label>
            <label class="admin-modal__label">Institution<input class="admin-modal__input" name="institution" maxlength="255" value="German-Malaysian Institute"></label>
            <label class="admin-modal__label">Course<input class="admin-modal__input" name="course" maxlength="255"></label>
            <div class="admin-modal__actions"><button type="submit" class="admin-modal__done">Create user</button></div>
        </form>
    </x-admin.modal>

    <x-admin.modal id="edit-user" title="Edit user" wide>
        <form class="admin-modal__form" data-user-form>
            <div class="admin-modal__errors" data-form-errors hidden></div>
            <label class="admin-modal__label">Full name<input class="admin-modal__input" name="name" maxlength="255" required></label>
            <label class="admin-modal__label">Email<input class="admin-modal__input" name="email" type="email" maxlength="255" required></label>
            <label class="admin-modal__label">Role
                <select class="admin-modal__input" name="role" required>
                    <option value="team_member">Student</option>
                    <option value="team_leader">Student (leader account)</option>
                    <option value="lecturer">Lecturer</option>
                    <option value="admin">Admin</option>
                </select>
            </label>
            <label class="admin-modal__label">Status
                <select class="admin-modal__input" name="is_active">
                    <option value="1">Active</option>
                    <option value="0">Inactive (cannot log in)</option>
                </select>
            </label>
            <label class="admin-modal__label">Institution<input class="admin-modal__input" name="institution" maxlength="255"></label>
            <label class="admin-modal__label">Course<input class="admin-modal__input" name="course" maxlength="255"></label>
            <label class="admin-modal__label admin-modal__wide">New password <small>(leave empty to keep it; otherwise at least 8 characters with a letter and a number)</small><input class="admin-modal__input" name="password" type="password" minlength="8" autocomplete="new-password"></label>
            <div class="admin-modal__actions"><button type="submit" class="admin-modal__done">Save</button></div>
        </form>
    </x-admin.modal>
@endsection
