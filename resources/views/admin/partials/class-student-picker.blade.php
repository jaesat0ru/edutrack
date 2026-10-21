<fieldset class="admin-picker admin-modal__wide" data-picker>
    <legend class="admin-modal__label">Students <small>(a student can be in only one class per subject)</small></legend>
    @if ($students->isEmpty())
        <p class="admin-picker__empty">No student accounts yet. Students appear here after they register.</p>
    @else
        <div class="admin-picker__bar">
            <input type="search" class="admin-modal__input" placeholder="Search name or email" aria-label="Search students" data-picker-search>
            <span class="admin-picker__count" data-picker-count>{{ count($selected) }} selected</span>
        </div>
        <div class="admin-picker__list">
            @foreach ($students as $student)
                @php $inClass = in_array($student->id, $selected, true); @endphp
                {{-- Deactivated students are hidden unless already in this class (then tagged). --}}
                @continue(! $student->is_active && ! $inClass)
                <label class="admin-picker__item" data-picker-item data-search="{{ mb_strtolower($student->name.' '.$student->email) }}">
                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" @checked($inClass)>
                    @include('admin.partials.avatar', ['user' => $student, 'size' => 'sm'])
                    <span class="admin-picker__text">{{ $student->name }}<small>{{ $student->email }}</small></span>
                    @if (! $student->is_active)<span class="admin-picker__tag admin-picker__tag--warn" title="This account is deactivated and cannot log in">Inactive</span>@endif
                </label>
            @endforeach
            <p class="admin-picker__empty" data-picker-none hidden>No student matches your search.</p>
        </div>
    @endif
</fieldset>
