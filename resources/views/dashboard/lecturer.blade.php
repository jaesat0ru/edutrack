<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/lecturer-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('lecturer.dashboard') }}" aria-label="EduTrack lecturer dashboard">
            <img src="{{ asset('images/logo(3).png') }}" alt="" class="brand__mark">
            <img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="brand__wordmark">
        </a>
        <div class="user-summary">
            <div class="user-summary__text">
                <strong>{{ auth()->user()->name }}</strong>
                <span>{{ auth()->user()->course ?? 'Lecturer' }}</span>
            </div>
            <div class="avatar-menu">
                <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <div class="avatar-dropdown">
                    <a href="{{ route('settings') }}" class="avatar-dropdown__item">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="12" cy="8" r="4" stroke="#fff" stroke-width="1.6"/>
                            <path d="M4 20c1.5-4 5-6 8-6s6.5 2 8 6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        Profile
                    </a>
                    <div class="avatar-dropdown__divider"></div>
                    <form method="POST" action="{{ route('logout') }}" class="avatar-dropdown__form">
                        @csrf
                        <button type="submit" class="avatar-dropdown__item avatar-dropdown__item--button">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M14 15l4-3-4-3M18 12H9" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Log Out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="workspace">
        <aside class="sidebar">
            <nav class="side-nav" aria-label="Lecturer navigation">
                <a class="side-nav__link side-nav__link--active" href="{{ route('lecturer.dashboard') }}" aria-current="page">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="3" width="16" height="18" rx="2" stroke="#fff" stroke-width="1.6"/>
                        <path d="M8 8h8M8 12h8M8 16h5" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Dashboard
                </a>
                <a class="side-nav__link" href="{{ route('lecturer.plagiarism.checker') }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 3h7l4 4v14H7V3Z" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M14 3v4h4" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="M9.5 13h5M9.5 16.5h3" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Plagiarism Check
                </a>
                <a class="side-nav__link" href="{{ route('settings') }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="3" stroke="#fff" stroke-width="1.6"/>
                        <path d="M12 2.5v2.2M12 19.3v2.2M4.2 12H2M22 12h-2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M18.7 5.3l-1.6 1.6M6.9 17.1l-1.6 1.6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                    Settings
                </a>
            </nav>

            <div class="sidebar-tools">
                <label class="search-box" for="subject-search">
                    <span aria-hidden="true">⌕</span>
                    <input id="subject-search" type="search" placeholder="Search">
                </label>
                <label class="filter-label" for="subject-filter">Filter by Subject</label>
                <select id="subject-filter" class="subject-filter">
                    <option value="">All subjects</option>
                    @foreach ($subjects ?? [] as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="group-list" aria-label="Your workgroups">
                @forelse ($workgroups as $workgroup)
                    <a class="group-item"
                       href="{{ route('lecturer.workgroups.monitor', $workgroup) }}"
                       data-subject-id="{{ $workgroup->subject_id }}"
                       data-search="{{ mb_strtolower($workgroup->name.' '.$workgroup->classLabel().' '.$workgroup->subject?->code.' '.$workgroup->subject?->name) }}">
                        <span class="group-item__dot" aria-hidden="true"></span>
                        <span class="group-item__copy">
                            <strong>{{ $workgroup->subject?->code ?? 'Subject unavailable' }} · {{ $workgroup->name }}</strong>
                            <small>{{ $workgroup->classLabel() }}</small>
                        </span>
                    </a>
                @empty
                    <p class="sidebar-empty">No groups are assigned to you yet.</p>
                @endforelse
                @if ($workgroups->isNotEmpty())
                    <p class="sidebar-empty" id="no-matching-workgroups" hidden>No workgroups match these filters.</p>
                @endif
            </div>

            <button class="create-workgroup-button" type="button" id="open-create-workgroup">+ Create Workgroup</button>
            <button class="add-task-button" type="button" id="open-add-task" {{ $workgroups->isEmpty() ? 'disabled' : '' }}>+ Add Task</button>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">Log out</button>
            </form>
        </aside>

        <main class="main-content">

            @if (session('status'))
                <p class="task-assignment-status" role="status">{{ session('status') }}</p>
            @endif

            <div class="page-heading">
                <h1>Subjects and Classes</h1>
            </div>

            @if ($subjectCards->isEmpty())
                <div class="empty-state">
                    <p class="empty-state__text">No subjects yet. Create a workgroup, or ask the admin to assign workgroups to you.</p>
                </div>
            @else
                <div class="subject-grid">
                    @foreach ($subjectCards as $card)
                        <section class="subject-card">
                            <h2 class="subject-card__title">
                                <a class="subject-card__link" href="{{ route('lecturer.subjects.show', $card['subject']) }}">{{ $card['subject']->code }}</a>
                            </h2>
                            <p class="subject-card__name">{{ $card['subject']->name }}</p>
                            <ul class="class-list">
                                @foreach ($card['classes'] as $className)
                                    <li>
                                        <a class="class-link" href="{{ route('lecturer.classes.show', [$card['subject'], $className]) }}">{{ $className }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif

        </main>
    </div>

    {{-- Create Workgroup modal --}}
    <div class="modal-overlay" id="create-workgroup-overlay" hidden>
        <form method="POST" action="{{ route('lecturer.workgroups.store') }}" id="create-workgroup-form" class="add-task-modal" role="dialog" aria-modal="true" aria-labelledby="create-workgroup-title">
            <button type="button" class="modal-close" id="close-create-workgroup" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 6l12 12M18 6L6 18" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>

            @csrf
            <h2 id="create-workgroup-title" class="add-task-modal__title">Create Workgroup</h2>

            @if ($errors->hasAny(['name', 'subject_id', 'subject_name', 'course_class_id', 'workgroup_member_ids', 'workgroup_member_ids.*']))
                <div class="task-assignment-errors" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <label class="add-task-modal__label" for="workgroup-name">Workgroup name</label>
            <input type="text" class="add-task-modal__input" id="workgroup-name" name="name" maxlength="255" value="{{ old('name') }}" required>

            <label class="add-task-modal__label" for="workgroup-subject">Subject</label>
            <input type="text" class="add-task-modal__input" id="workgroup-subject" name="subject_name" list="available-subjects" placeholder="Choose or type a subject" value="{{ old('subject_name') }}" required>
            <input type="hidden" id="workgroup-subject-id" name="subject_id" value="{{ old('subject_id') }}">

            <label class="add-task-modal__label" for="workgroup-class">Class</label>
            <select class="add-task-modal__select" id="workgroup-class" name="course_class_id" required>
                <option value="">Choose a class</option>
                @foreach ($courseClasses as $courseClass)
                    <option value="{{ $courseClass->id }}" @selected((string) old('course_class_id') === (string) $courseClass->id)>{{ $courseClass->subject?->code }} · {{ $courseClass->name }}</option>
                @endforeach
            </select>
            @if ($courseClasses->isEmpty())
                <small class="lc-hint">No classes yet. The admin adds classes in Manage Classes.</small>
            @endif
            <datalist id="available-subjects">
                @foreach ($availableSubjects as $subject)
                    <option value="{{ $subject->name }} ({{ $subject->code }})" data-subject-id="{{ $subject->id }}"></option>
                @endforeach
            </datalist>

            <h3 class="add-task-modal__title">Students</h3>
            <small class="lc-hint" id="workgroup-roster-hint">Choose a class first. Only students on that class roster can join the workgroup.</small>
            <div id="workgroup-member-rows">
                <div class="member-role-row workgroup-member-row">
                    <button type="button" class="remove-member-row" aria-label="Remove student" disabled>−</button>
                    <input type="text" class="add-task-modal__input workgroup-student-search" list="available-workgroup-students" placeholder="Type a student name" autocomplete="off" required>
                    <input type="hidden" name="workgroup_member_ids[]" class="workgroup-member-id">
                </div>
            </div>
            <datalist id="available-workgroup-students">
                @foreach ($students as $student)
                    <option value="{{ $student->name }} ({{ $student->email }})" data-student-id="{{ $student->id }}"></option>
                @endforeach
            </datalist>

            <button type="button" class="add-task-modal__add-row" id="add-workgroup-member">+ Add another student</button>
            <button type="submit" class="add-task-modal__done">Create Workgroup</button>
        </form>
    </div>

    {{-- Add Task modal --}}
    <div class="modal-overlay" id="add-task-overlay" hidden>
        <form method="POST" action="{{ route('lecturer.tasks.store') }}" id="add-task-form" class="add-task-modal" role="dialog" aria-modal="true" aria-labelledby="add-task-title">
            <button type="button" class="modal-close" id="close-add-task" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 6l12 12M18 6L6 18" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>

            @csrf
            <h2 id="add-task-title" class="add-task-modal__title">Assign a task</h2>

            @if ($errors->hasAny(['workgroup_id', 'task_name', 'deadline', 'member_ids', 'member_ids.*', 'team_leader_id']))
                <div class="task-assignment-errors" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <label class="add-task-modal__label" for="task-workgroup">Workgroup</label>
            <select class="add-task-modal__select" id="task-workgroup" name="workgroup_id" required>
                <option value="">Select a workgroup</option>
                @foreach ($workgroups as $workgroup)
                    <option value="{{ $workgroup->id }}" @selected((string) old('workgroup_id') === (string) $workgroup->id)>
                        {{ $workgroup->subject?->name ?? 'Subject unavailable' }} · {{ $workgroup->name }}
                    </option>
                @endforeach
            </select>

            <label class="add-task-modal__label" for="task-name">Task name</label>
            <input type="text" class="add-task-modal__input" id="task-name" name="task_name" maxlength="255" value="{{ old('task_name') }}" required>

            <label class="add-task-modal__label" for="task-due-date">Deadline (optional)</label>
            <input type="datetime-local" class="add-task-modal__input" id="task-due-date" name="deadline" value="{{ old('deadline') }}">

            <h3 class="add-task-modal__title">Assign students</h3>
            <div id="member-role-rows">
                <div class="member-role-row">
                    <button type="button" class="remove-member-row" aria-label="Remove student" disabled>−</button>
                    <input type="text" class="add-task-modal__input student-search" list="available-students" placeholder="Type a student name" autocomplete="off" required>
                    <input type="hidden" name="member_ids[]" class="member-id">
                    <label class="task-leader-choice">
                        <input type="radio" name="team_leader_id" class="team-leader-choice" value="" required disabled>
                        Team leader
                    </label>
                </div>
            </div>
            <datalist id="available-students"></datalist>

            <button type="button" class="add-task-modal__add-row" id="add-member-row">+ Add another student</button>
            <button type="submit" class="add-task-modal__done" {{ $workgroups->isEmpty() ? 'disabled' : '' }}>Assign task</button>
        </form>
    </div>

    <script
        data-workgroup-members='@json($workgroupMembers)'
        data-class-rosters='@json($classRosters)'
        data-old-workgroup-member-ids='@json(old('workgroup_member_ids', []))'
        data-old-member-ids='@json(old('member_ids', []))'
        data-old-leader-id='@json((string) old('team_leader_id', ''))'
        data-has-task-errors="{{ $errors->any() ? 'true' : 'false' }}"
        data-has-workgroup-errors="{{ $errors->hasAny(['name', 'subject_id', 'subject_name', 'course_class_id', 'member_ids', 'member_ids.*']) ? 'true' : 'false' }}"
    >
        const scriptConfig = document.currentScript.dataset;
        const overlay = document.getElementById('add-task-overlay');
        const assignmentRows = document.getElementById('member-role-rows');
        const workgroupSelect = document.getElementById('task-workgroup');
        const studentList = document.getElementById('available-students');
        const workgroupMembers = JSON.parse(scriptConfig.workgroupMembers);

        const createWorkgroupOverlay = document.getElementById('create-workgroup-overlay');
        const workgroupMemberRows = document.getElementById('workgroup-member-rows');
        const workgroupStudentList = document.getElementById('available-workgroup-students');
        const workgroupSubjectInput = document.getElementById('workgroup-subject');
        const workgroupSubjectId = document.getElementById('workgroup-subject-id');
        const workgroupSearch = document.getElementById('subject-search');
        const subjectFilter = document.getElementById('subject-filter');
        const workgroupCards = [...document.querySelectorAll('.group-item')];
        const noMatchingWorkgroups = document.getElementById('no-matching-workgroups');

        function filterWorkgroups() {
            const searchTerm = workgroupSearch.value.trim().toLocaleLowerCase();
            const subjectId = subjectFilter.value;
            let visibleCount = 0;

            workgroupCards.forEach(card => {
                const matchesSubject = subjectId === '' || card.dataset.subjectId === subjectId;
                const matchesSearch = card.dataset.search.includes(searchTerm);
                const isVisible = matchesSubject && matchesSearch;
                card.hidden = !isVisible;
                if (isVisible) visibleCount++;
            });

            if (noMatchingWorkgroups) noMatchingWorkgroups.hidden = visibleCount > 0;
        }

        workgroupSearch.addEventListener('input', filterWorkgroups);
        subjectFilter.addEventListener('change', filterWorkgroups);

        function updateRemoveButtons(container) {
            const rows = [...container.querySelectorAll('.member-role-row')];
            rows.forEach(row => {
                row.querySelector('.remove-member-row').disabled = rows.length === 1;
            });
        }

        function removeStudentRow(event) {
            const button = event.target.closest('.remove-member-row');
            if (!button || button.disabled) return;

            const row = button.closest('.member-role-row');
            const container = row.parentElement;
            const wasLeader = row.querySelector('.team-leader-choice')?.checked ?? false;
            row.remove();
            updateRemoveButtons(container);

            if (wasLeader) {
                const nextLeader = [...container.querySelectorAll('.team-leader-choice')]
                    .find(choice => !choice.disabled);
                if (nextLeader) nextLeader.checked = true;
            }
        }

        workgroupMemberRows.addEventListener('click', removeStudentRow);
        assignmentRows.addEventListener('click', removeStudentRow);

        document.getElementById('open-create-workgroup').addEventListener('click', () => createWorkgroupOverlay.hidden = false);
        document.getElementById('close-create-workgroup').addEventListener('click', () => createWorkgroupOverlay.hidden = true);
        createWorkgroupOverlay.addEventListener('click', event => {
            if (event.target === createWorkgroupOverlay) createWorkgroupOverlay.hidden = true;
        });

        workgroupSubjectInput.addEventListener('input', () => {
            const option = [...document.querySelectorAll('#available-subjects option')]
                .find(candidate => candidate.value === workgroupSubjectInput.value);
            workgroupSubjectId.value = option?.dataset.subjectId ?? '';
        });

        workgroupMemberRows.addEventListener('input', event => {
            if (!event.target.matches('.workgroup-student-search')) return;
            const option = [...workgroupStudentList.options]
                .find(candidate => candidate.value === event.target.value);
            event.target.closest('.workgroup-member-row')
                .querySelector('.workgroup-member-id').value = option?.dataset.studentId ?? '';
        });

        document.getElementById('add-workgroup-member').addEventListener('click', () => {
            const row = workgroupMemberRows.querySelector('.workgroup-member-row').cloneNode(true);
            row.querySelector('.workgroup-student-search').value = '';
            row.querySelector('.workgroup-member-id').value = '';
            workgroupMemberRows.appendChild(row);
            updateRemoveButtons(workgroupMemberRows);
        });

        const oldWorkgroupMemberIds = JSON.parse(scriptConfig.oldWorkgroupMemberIds);
        oldWorkgroupMemberIds.slice(1).forEach(() => document.getElementById('add-workgroup-member').click());
        [...workgroupMemberRows.querySelectorAll('.workgroup-member-row')].forEach((row, index) => {
            const studentId = String(oldWorkgroupMemberIds[index] ?? '');
            const option = [...workgroupStudentList.options]
                .find(candidate => candidate.dataset.studentId === studentId);
            if (!option) return;
            row.querySelector('.workgroup-student-search').value = option.value;
            row.querySelector('.workgroup-member-id').value = studentId;
        });

        // The student list follows the chosen class roster.
        const classRosters = JSON.parse(scriptConfig.classRosters);
        const allWorkgroupStudents = [...workgroupStudentList.options].map(option => ({
            value: option.value,
            id: option.dataset.studentId,
        }));
        const workgroupClassSelect = document.getElementById('workgroup-class');
        const rosterHint = document.getElementById('workgroup-roster-hint');

        function applyClassRoster(clearOutsiders) {
            const roster = classRosters[workgroupClassSelect.value] ?? [];
            workgroupStudentList.replaceChildren(...allWorkgroupStudents
                .filter(student => roster.includes(student.id))
                .map(student => {
                    const option = document.createElement('option');
                    option.value = student.value;
                    option.dataset.studentId = student.id;
                    return option;
                }));
            rosterHint.textContent = workgroupClassSelect.value === ''
                ? 'Choose a class first. Only students on that class roster can join the workgroup.'
                : (roster.length === 0
                    ? 'This class has no students yet. Ask the admin to add students in Manage Classes.'
                    : `${roster.length} student(s) on this class roster.`);

            if (!clearOutsiders) return;
            workgroupMemberRows.querySelectorAll('.workgroup-member-row').forEach(row => {
                const hidden = row.querySelector('.workgroup-member-id');
                if (hidden.value !== '' && !roster.includes(hidden.value)) {
                    hidden.value = '';
                    row.querySelector('.workgroup-student-search').value = '';
                }
            });
        }

        workgroupClassSelect.addEventListener('change', () => applyClassRoster(true));
        applyClassRoster(false);

        document.getElementById('open-add-task').addEventListener('click', () => overlay.hidden = false);
        document.getElementById('close-add-task').addEventListener('click', () => overlay.hidden = true);
        overlay.addEventListener('click', (e) => { if (e.target === overlay) overlay.hidden = true; });

        function membersForSelectedWorkgroup() {
            return workgroupMembers[workgroupSelect.value] ?? [];
        }

        function updateStudentList() {
            studentList.replaceChildren();
            membersForSelectedWorkgroup().forEach(member => {
                const option = document.createElement('option');
                option.value = `${member.name} (${member.email})`;
                option.dataset.studentId = member.id;
                studentList.append(option);
            });
        }

        function setSelectedStudent(row) {
            const search = row.querySelector('.student-search');
            const option = [...studentList.options].find(candidate => candidate.value === search.value);
            const memberId = option?.dataset.studentId ?? '';
            row.querySelector('.member-id').value = memberId;
            const leaderChoice = row.querySelector('.team-leader-choice');
            leaderChoice.value = memberId;
            leaderChoice.disabled = memberId === '';
            if (memberId === '') leaderChoice.checked = false;
        }

        assignmentRows.addEventListener('input', event => {
            if (event.target.matches('.student-search')) setSelectedStudent(event.target.closest('.member-role-row'));
        });

        workgroupSelect.addEventListener('change', () => {
            const rows = [...assignmentRows.querySelectorAll('.member-role-row')];
            rows.slice(1).forEach(row => row.remove());
            const firstRow = rows[0];
            firstRow.querySelector('.student-search').value = '';
            firstRow.querySelector('.member-id').value = '';
            firstRow.querySelector('.team-leader-choice').value = '';
            firstRow.querySelector('.team-leader-choice').checked = false;
            firstRow.querySelector('.team-leader-choice').disabled = true;
            updateStudentList();
        });

        document.getElementById('add-member-row').addEventListener('click', () => {
            const row = assignmentRows.querySelector('.member-role-row').cloneNode(true);
            row.querySelector('.student-search').value = '';
            row.querySelector('.member-id').value = '';
            row.querySelector('.team-leader-choice').value = '';
            row.querySelector('.team-leader-choice').checked = false;
            row.querySelector('.team-leader-choice').disabled = true;
            assignmentRows.appendChild(row);
            updateRemoveButtons(assignmentRows);
        });

        updateRemoveButtons(workgroupMemberRows);
        updateRemoveButtons(assignmentRows);

        updateStudentList();
        const oldMemberIds = JSON.parse(scriptConfig.oldMemberIds);
        const oldLeaderId = scriptConfig.oldLeaderId;
        oldMemberIds.slice(1).forEach(() => document.getElementById('add-member-row').click());
        [...assignmentRows.querySelectorAll('.member-role-row')].forEach((row, index) => {
            const memberId = String(oldMemberIds[index] ?? '');
            const member = membersForSelectedWorkgroup().find(candidate => candidate.id === memberId);
            if (!member) return;
            row.querySelector('.student-search').value = `${member.name} (${member.email})`;
            setSelectedStudent(row);
            const leaderChoice = row.querySelector('.team-leader-choice');
            leaderChoice.checked = memberId === oldLeaderId;
        });
        if (scriptConfig.hasTaskErrors === 'true') overlay.hidden = false;
        const workgroupValidationErrors = scriptConfig.hasWorkgroupErrors === 'true';
        if (workgroupValidationErrors) createWorkgroupOverlay.hidden = false;

        // ---------- Member row hover status card ----------
        // Apply class="member-row" + data-status, data-assigned, data-completed,
        // data-deadline, data-level attributes to each <tr> once real member
        // data is looped in, and this will show a status popover on hover.
        let hoverCard = null;

        function showMemberHoverCard(row) {
            hoverCard = document.createElement('div');
            hoverCard.className = 'member-hover-card';
            const status = row.dataset.status || 'Active';
            const statusClass = status === 'Active' ? 'status-pill--active' : 'status-pill--inactive';
            const levelColor = { High: '#2e7d32', Medium: '#e48500', Low: '#c62828' }[row.dataset.level] || '#2e7d32';

            hoverCard.innerHTML = `
                <div class="member-hover-card__header">
                    <strong>${row.dataset.name ?? ''}</strong>
                    <span class="status-pill ${statusClass}">${status}</span>
                </div>
                <p>Task Assigned: <strong>${row.dataset.assigned ?? '0'}</strong></p>
                <p>Task Completed: <strong>${row.dataset.completed ?? '0'}</strong></p>
                <p>Current Deadline: <strong>${row.dataset.deadline ?? '-'}</strong></p>
                <p>Contribution Level: <strong style="color:${levelColor}">${row.dataset.level ?? '-'}</strong></p>
            `;
            document.body.appendChild(hoverCard);

            const rect = row.getBoundingClientRect();
            hoverCard.style.top = `${window.scrollY + rect.bottom + 8}px`;
            hoverCard.style.left = `${window.scrollX + rect.left}px`;
        }

        function hideMemberHoverCard() {
            if (hoverCard) {
                hoverCard.remove();
                hoverCard = null;
            }
        }

        document.addEventListener('mouseover', (e) => {
            const row = e.target.closest('.member-row');
            if (row) showMemberHoverCard(row);
        });
        document.addEventListener('mouseout', (e) => {
            const row = e.target.closest('.member-row');
            if (row) hideMemberHoverCard();
        });
    </script>
</body>
</html>