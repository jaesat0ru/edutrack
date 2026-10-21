@php
    // A fixed list keeps semesters consistent ("Sem 5", not "Semester 5" / "sem5") so filters work.
    // An older custom value stays selectable so editing never loses it.
    $semesters = collect(range(1, 8))->map(fn ($n) => 'Sem '.$n);
    $currentSemester = (string) $value('semester');
    if ($currentSemester !== '' && ! $semesters->contains($currentSemester)) {
        $semesters->push($currentSemester);
    }
@endphp
<label class="admin-modal__label">Subject code<input class="admin-modal__input" name="code" value="{{ $value('code') }}" maxlength="255" placeholder="e.g. WAD201" required></label>
<label class="admin-modal__label">Subject name<input class="admin-modal__input" name="name" value="{{ $value('name') }}" maxlength="255" placeholder="e.g. Web Application Development" required></label>
<label class="admin-modal__label">Lecturer
    <select class="admin-modal__input" name="lecturer_id">
        <option value="">Unassigned</option>
        @foreach ($lecturers as $lecturer)
            @php $chosen = (string) $value('lecturer_id') === (string) $lecturer->id; @endphp
            @continue(! $lecturer->is_active && ! $chosen)
            <option value="{{ $lecturer->id }}" @selected($chosen)>{{ $lecturer->name }}{{ $lecturer->is_active ? '' : ' (inactive)' }}</option>
        @endforeach
    </select>
</label>
<label class="admin-modal__label">Credits<input class="admin-modal__input" name="credits" type="number" min="1" max="30" value="{{ $value('credits', 3) }}" required></label>
<label class="admin-modal__label">Semester
    <select class="admin-modal__input" name="semester" required>
        <option value="">Choose a semester</option>
        @foreach ($semesters as $semester)
            <option value="{{ $semester }}" @selected($currentSemester === $semester)>{{ $semester }}</option>
        @endforeach
    </select>
</label>
<label class="admin-modal__label admin-modal__wide">Description <small>(optional)</small><textarea class="admin-modal__input" name="description" rows="2" maxlength="2000">{{ $value('description') }}</textarea></label>
