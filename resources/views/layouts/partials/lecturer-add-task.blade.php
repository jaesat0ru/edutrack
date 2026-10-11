@php
    // Everything that already exists, so the dropdowns can list it and block duplicates
    $catalog = collect($subjects ?? [])->map(fn ($s) => [
        'id'      => $s->id,
        'label'   => $s->code,
        'classes' => collect($s->classes ?? [])->map(fn ($c) => [
            'id'     => $c->id,
            'label'  => $c->name,
            'groups' => collect($c->groups ?? [])->pluck('name')->values(),
        ])->values(),
    ])->values();
@endphp

<script type="application/json" id="task-catalog">@json($catalog)</script>

<div class="modal-overlay" id="add-task-overlay" hidden>
    <div class="add-task-modal" role="dialog" aria-modal="true" aria-labelledby="add-task-title">
        <button type="button" class="modal-close" id="close-add-task" aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M6 6l12 12M18 6L6 18" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </button>

        {{-- Leave action empty for now: the backend dev sets it to the real "create" route --}}
        <form id="add-task-form" method="POST" action="" novalidate>
            @csrf

            <label id="add-task-title" class="add-task-modal__title" for="task-subject">Subject</label>
            <select id="task-subject" name="subject_id" class="add-task-modal__select">
                <option value="">Select subject</option>
                @foreach ($subjects as $s)
                    <option value="{{ $s->id }}">{{ $s->code }}</option>
                @endforeach
                <option value="__new">+ Add new subject…</option>
            </select>
            <input type="text" id="task-new-subject" name="new_subject" class="add-task-modal__input add-task-modal__input--extra" placeholder="Enter subject code or name" hidden>

            <label class="add-task-modal__title" for="task-class">Class</label>
            <select id="task-class" name="class_id" class="add-task-modal__select" disabled>
                <option value="">Select class</option>
            </select>
            <input type="text" id="task-new-class" name="new_class" class="add-task-modal__input add-task-modal__input--extra" placeholder="Enter new class name" hidden>

            <label class="add-task-modal__title" for="task-group">Group</label>
            <input type="text" id="task-group" name="group_name" class="add-task-modal__input" placeholder="Enter group name">

            <label class="add-task-modal__title" for="task-deadline">Deadline</label>
            <input type="datetime-local" id="task-deadline" name="deadline" class="add-task-modal__input">

            <h2 class="add-task-modal__title">Team Members &amp; Assigned Role</h2>
            <div id="member-role-rows">
                <div class="member-role-row">
                    <select name="member_ids[]" class="add-task-modal__select">
                        <option value="">Select members</option>
                        @foreach ($students ?? [] as $student)
                            <option value="{{ $student->id }}">{{ $student->name }}</option>
                        @endforeach
                    </select>
                    <select name="member_roles[]" class="add-task-modal__select">
                        <option value="">Assign role</option>
                        <option value="team_member">Member</option>
                        <option value="team_leader">Leader</option>
                    </select>
                </div>
            </div>
            <button type="button" class="add-task-modal__add-row" id="add-member-row">+ Add Members and Roles</button>

            <p class="add-task-modal__error" id="task-error" role="alert" hidden></p>

            <button type="submit" class="add-task-modal__done">Done</button>
        </form>
    </div>
</div>

<script>
    (() => {
        const $ = (id) => document.getElementById(id);
        const NEW = '__new';
        const catalog = JSON.parse($('task-catalog').textContent);
        const overlay = $('add-task-overlay'), form = $('add-task-form'), error = $('task-error');
        const subjectSel = $('task-subject'), newSubject = $('task-new-subject');
        const classSel = $('task-class'), newClass = $('task-new-class'), groupInput = $('task-group');

        // "cbs 2332 " and "CBS  2332" count as the same name
        const norm = (v) => v.trim().replace(/\s+/g, ' ').toLowerCase();
        const findSubject = () => catalog.find(s => String(s.id) === subjectSel.value);
        const findClass = () => (findSubject()?.classes || []).find(c => String(c.id) === classSel.value);

        function refreshClassList() {
            const isNewSubject = subjectSel.value === NEW;
            newSubject.hidden = !isNewSubject;

            classSel.innerHTML = '<option value="">Select class</option>';
            (findSubject()?.classes || []).forEach(c => classSel.add(new Option(c.label, c.id)));
            classSel.add(new Option('+ Add new class…', NEW));
            classSel.disabled = !subjectSel.value;

            // A brand-new subject has no classes yet, so go straight to typing one
            classSel.hidden = isNewSubject;
            if (isNewSubject) classSel.value = NEW;
            refreshNewClass();
        }
        function refreshNewClass() { newClass.hidden = classSel.value !== NEW; }

        function openModal() {
            form.reset();
            [...document.querySelectorAll('#member-role-rows .member-role-row')].slice(1).forEach(r => r.remove());
            error.hidden = true;
            refreshClassList();
            overlay.hidden = false;
        }
        const closeModal = () => { overlay.hidden = true; };

        $('open-add-task').addEventListener('click', openModal);
        $('close-add-task').addEventListener('click', closeModal);
        overlay.addEventListener('click', (e) => { if (e.target === overlay) closeModal(); });
        subjectSel.addEventListener('change', refreshClassList);
        classSel.addEventListener('change', refreshNewClass);

        $('add-member-row').addEventListener('click', () => {
            const rows = $('member-role-rows');
            const row = rows.firstElementChild.cloneNode(true);
            row.querySelectorAll('select').forEach(s => s.selectedIndex = 0);
            rows.appendChild(row);
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const problems = [];

            if (!subjectSel.value) {
                problems.push('Choose a subject.');
            } else if (subjectSel.value === NEW) {
                const name = norm(newSubject.value);
                if (!name) problems.push('Enter the new subject code or name.');
                else if (catalog.some(s => norm(s.label) === name)) problems.push('That subject already exists. Pick it from the list instead.');
                if (!norm(newClass.value)) problems.push('Enter a class name.');
            } else if (!classSel.value) {
                problems.push('Choose a class.');
            } else if (classSel.value === NEW) {
                const name = norm(newClass.value);
                if (!name) problems.push('Enter the new class name.');
                else if ((findSubject().classes).some(c => norm(c.label) === name)) problems.push('That class already exists in this subject. Pick it from the list instead.');
            }

            const group = norm(groupInput.value);
            if (!group) problems.push('Enter a group name.');
            else if (findClass() && findClass().groups.some(g => norm(g) === group)) problems.push('That group already exists in this class.');

            if (problems.length) {
                error.textContent = problems.join(' ');
                error.hidden = false;
                return;
            }

            // TODO (backend): set the form's action to the real route and this will post normally.
            if (form.getAttribute('action')) { form.submit(); return; }
            console.log('Add Task submitted (not yet saved to backend):', [...new FormData(form).entries()]);
            closeModal();
        });
    })();
</script>