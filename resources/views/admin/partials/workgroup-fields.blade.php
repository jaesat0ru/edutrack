{{-- Deactivated people are left out, unless they are already chosen here (then tagged, so nobody is removed by accident). --}}
<label class="admin-modal__label">Group name<input class="admin-modal__input" name="name" value="{{ $form['name'] }}" maxlength="255" placeholder="e.g. Alpha Team" required></label>
<label class="admin-modal__label">Class
    <select class="admin-modal__input" name="course_class_id" required data-class-select>
        <option value="">Choose a class</option>
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" data-subject="{{ $class->subject?->code }}" data-has-lecturer="{{ $class->lecturer_id ? '1' : '0' }}" @selected((string) $form['course_class_id'] === (string) $class->id)>{{ $class->subject?->code }} · {{ $class->name }}</option>
        @endforeach
    </select>
    <small>The subject is taken from the class.</small>
</label>
<label class="admin-modal__label">Lecturer
    <select class="admin-modal__input" name="lecturer_id" data-lecturer-select>
        <option value="">Same as the class lecturer</option>
        @foreach ($lecturers as $lecturer)
            @php $chosen = (string) $form['lecturer_id'] === (string) $lecturer->id; @endphp
            @continue(! $lecturer->is_active && ! $chosen)
            <option value="{{ $lecturer->id }}" @selected($chosen)>{{ $lecturer->name }}{{ $lecturer->is_active ? '' : ' (inactive)' }}</option>
        @endforeach
    </select>
    <small class="admin-warn" data-no-lecturer-hint hidden>This class has no lecturer, so no lecturer would see this group. Choose one here, or give the class a lecturer in Manage Classes.</small>
</label>
<label class="admin-modal__label">Team leader <small>(optional)</small>
    <select class="admin-modal__input" name="team_leader_id" data-leader-select>
        <option value="">No leader yet</option>
        @foreach ($leaders as $leader)
            @php $chosen = (string) $form['team_leader_id'] === (string) $leader->id; @endphp
            @continue(! $leader->is_active && ! $chosen)
            <option value="{{ $leader->id }}" @selected($chosen)>{{ $leader->name }}{{ $leader->is_active ? '' : ' (inactive)' }}</option>
        @endforeach
    </select>
    <small>The lecturer picks the leader when assigning a task. Set it here only to fix a mistake.</small>
</label>

<fieldset class="admin-picker admin-modal__wide" data-picker>
    <legend class="admin-modal__label">Members <small>(only students of the chosen class are shown; the leader is added automatically)</small></legend>
    <p class="admin-picker__empty" data-class-hint>Choose a class first to see its students.</p>
    <p class="admin-picker__warning" data-class-empty hidden>This class has no students yet. Add them in <a href="{{ route('admin.classes') }}">Manage Classes</a> first, then come back.</p>
    <div class="admin-picker__bar" data-class-only>
        <input type="search" class="admin-modal__input" placeholder="Search name or email" aria-label="Search students" data-picker-search>
        <span class="admin-picker__count" data-picker-count>{{ count($form['member_ids']) }} selected</span>
    </div>
    <div class="admin-picker__list" data-class-only>
        @foreach ($students as $student)
            @php
                $isMember = in_array($student->id, $form['member_ids'], true);
                $locked = in_array($student->id, $form['locked_ids'], true) && $isMember;
            @endphp
            @continue(! $student->is_active && ! $isMember)
            <label class="admin-picker__item" data-picker-item data-member-id="{{ $student->id }}" data-search="{{ mb_strtolower($student->name.' '.$student->email) }}">
                @if ($locked)
                    <input type="hidden" name="member_ids[]" value="{{ $student->id }}">
                    <input type="checkbox" checked disabled>
                @else
                    <input type="checkbox" name="member_ids[]" value="{{ $student->id }}" @checked($isMember)>
                @endif
                @include('admin.partials.avatar', ['user' => $student, 'size' => 'sm'])
                <span class="admin-picker__text">{{ $student->name }}<small>{{ $student->email }}</small></span>
                @if (! $student->is_active)<span class="admin-picker__tag admin-picker__tag--warn" title="This account is deactivated and cannot log in">Inactive</span>@endif
                @if ($locked)<span class="admin-picker__tag" title="Reassign this student's tasks before removing them">Has tasks</span>@endif
                <span class="admin-picker__tag" data-leader-tag hidden>Leader</span>
                <span class="admin-picker__tag admin-picker__tag--warn" data-outside-tag hidden title="Add this student to the class in Manage Classes, or untick them">Not in class</span>
            </label>
        @endforeach
        <p class="admin-picker__empty" data-picker-none hidden>No student of this class matches your search.</p>
    </div>
</fieldset>
