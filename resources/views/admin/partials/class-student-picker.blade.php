<fieldset class="admin-form-grid__wide" style="border:1px solid #d9d9e3;border-radius:8px;padding:8px 12px;margin:0">
    <legend>Students <small>(a student can be in only one class per subject)</small></legend>
    @if ($students->isEmpty())
        <p class="admin-empty">No student accounts yet. Add students in Manage Users first.</p>
    @else
        <div style="max-height:160px;overflow:auto;display:grid;gap:4px">
            @foreach ($students as $student)
                <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" @checked(in_array($student->id, $selected, true))>
                    {{ $student->name }} <small>{{ $student->email }}</small>
                </label>
            @endforeach
        </div>
    @endif
</fieldset>
