<!DOCTYPE html>
<html lang="en" data-motion="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/lecturer-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-classes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student-picker.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-popups.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lecturer-attention.css') }}">
    <link rel="stylesheet" href="{{ asset('css/mobile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-motion.css') }}">
    <script>
        // Page motion is on unless the system asks for reduced motion; always show the page after 2.5s.
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('et-motion');
            setTimeout(function () { document.documentElement.classList.add('et-motion-ready'); }, 2500);
        }
    </script>
</head>
<body>
    @include('partials.mobile-nav')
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
                @include('partials.topbar-photo')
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
                    {{-- Dot colour = the most serious academic status in the group (green / orange / red). --}}
                    @php $groupStatus = $groupStatuses[$workgroup->id] ?? ['level' => 'on_track', 'label' => 'On Track', 'why' => '']; @endphp
                    <a class="group-item"
                       href="{{ route('lecturer.workgroups.monitor', $workgroup) }}"
                       data-subject-id="{{ $workgroup->subject_id }}"
                       data-search="{{ mb_strtolower($workgroup->name.' '.$workgroup->classLabel().' '.$workgroup->subject?->code.' '.$workgroup->subject?->name) }}"
                       @if ($groupStatus['why'] !== '') title="{{ $groupStatus['why'] }}" @endif>
                        <span class="group-item__dot lat-dot--{{ $groupStatus['level'] }}" aria-hidden="true"></span>
                        <span class="group-item__copy">
                            <strong>{{ $workgroup->subject?->code ?? 'Subject unavailable' }} · {{ $workgroup->name }}</strong>
                            <small>{{ $workgroup->classLabel() }} · <span class="lat-text--{{ $groupStatus['level'] }}">{{ $groupStatus['label'] }}</span></small>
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

            @if ($errors->hasAny(['name', 'subject_id', 'course_class_id', 'workgroup_member_ids', 'workgroup_member_ids.*']))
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

            <label class="add-task-modal__label" for="workgroup-class">Class</label>
            <select class="add-task-modal__select" id="workgroup-class" name="course_class_id" required>
                <option value="">Choose a class</option>
                @foreach ($courseClasses as $courseClass)
                    <option value="{{ $courseClass->id }}" data-subject="{{ $courseClass->subject?->code }}" @selected((string) old('course_class_id') === (string) $courseClass->id)>{{ $courseClass->subject?->code }} · {{ $courseClass->name }}</option>
                @endforeach
            </select>
            @if ($courseClasses->isEmpty())
                <small class="lc-hint">No classes yet. The admin adds classes in Manage Classes.</small>
            @else
                <small class="lc-hint" id="workgroup-subject-hint">The subject is taken from the class.</small>
            @endif

            <h3 class="add-task-modal__title">Students</h3>
            <small class="lc-hint lc-popup-empty" id="workgroup-roster-hint">Choose a class first. Only students on that class roster can join the workgroup.</small>
            @php $oldWorkgroupMembers = collect(old('workgroup_member_ids', []))->map(fn ($id) => (int) $id)->all(); @endphp
            <div class="admin-picker admin-picker--lecturer" id="workgroup-picker" data-picker hidden>
                <div class="admin-picker__bar">
                    <input type="search" class="add-task-modal__input" placeholder="Search name or email" aria-label="Search students" data-picker-search>
                    <span class="admin-picker__count" data-picker-count>0 selected</span>
                </div>
                <div class="admin-picker__list">
                    @foreach ($students as $student)
                        <label class="admin-picker__item" data-picker-item data-student-id="{{ $student->id }}" data-search="{{ mb_strtolower($student->name.' '.$student->email) }}">
                            <input type="checkbox" name="workgroup_member_ids[]" value="{{ $student->id }}" @checked(in_array($student->id, $oldWorkgroupMembers, true))>
                            @include('admin.partials.avatar', ['user' => $student, 'size' => 'sm'])
                            <span class="admin-picker__text">{{ $student->name }}<small>{{ $student->email }}</small></span>
                        </label>
                    @endforeach
                    <p class="admin-picker__empty" data-picker-none hidden>No student matches your search.</p>
                </div>
            </div>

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
            <small class="lc-hint lc-popup-empty" id="task-member-hint">Choose a workgroup first to see its students.</small>
            @php
                $oldTaskMembers = collect(old('member_ids', []))->map(fn ($id) => (int) $id)->all();
                $oldTaskLeader = (int) old('team_leader_id');
            @endphp
            <div class="admin-picker admin-picker--lecturer" id="task-picker" data-picker hidden>
                <div class="admin-picker__bar">
                    <input type="search" class="add-task-modal__input" placeholder="Search name or email" aria-label="Search students" data-picker-search>
                    <button type="button" class="admin-picker__select-all" id="task-select-all">Select all</button>
                    <span class="admin-picker__count" data-picker-count>0 selected</span>
                </div>
                <div class="admin-picker__list">
                    @foreach ($workgroups as $workgroup)
                        @foreach ($workgroup->members->sortBy('name') as $member)
                            @php $wasPicked = (string) old('workgroup_id') === (string) $workgroup->id && in_array($member->id, $oldTaskMembers, true); @endphp
                            <div class="admin-picker__item" data-picker-item data-workgroup-id="{{ $workgroup->id }}" data-search="{{ mb_strtolower($member->name.' '.$member->email) }}">
                                <label class="admin-picker__check">
                                    <input type="checkbox" name="member_ids[]" value="{{ $member->id }}" @checked($wasPicked)>
                                    @include('admin.partials.avatar', ['user' => $member, 'size' => 'sm'])
                                    <span class="admin-picker__text">{{ $member->name }}<small>{{ $member->email }}</small></span>
                                </label>
                                <label class="admin-picker__leader">
                                    <input type="radio" name="team_leader_id" value="{{ $member->id }}" required @checked($wasPicked && $oldTaskLeader === (int) $member->id)>
                                    Team leader
                                </label>
                            </div>
                        @endforeach
                    @endforeach
                    <p class="admin-picker__empty" data-picker-none hidden>No student matches your search.</p>
                </div>
            </div>

            <button type="submit" class="add-task-modal__done" {{ $workgroups->isEmpty() ? 'disabled' : '' }}>Assign task</button>
        </form>
    </div>

    <script
        data-class-rosters='@json($classRosters)'
        data-has-task-errors="{{ $errors->hasAny(['workgroup_id', 'task_name', 'deadline', 'member_ids', 'member_ids.*', 'team_leader_id']) ? 'true' : 'false' }}"
        data-has-workgroup-errors="{{ $errors->hasAny(['name', 'subject_id', 'course_class_id', 'workgroup_member_ids', 'workgroup_member_ids.*']) ? 'true' : 'false' }}"
    >
        const scriptConfig = document.currentScript.dataset;
        const overlay = document.getElementById('add-task-overlay');
        const workgroupSelect = document.getElementById('task-workgroup');
        const createWorkgroupOverlay = document.getElementById('create-workgroup-overlay');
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

        document.getElementById('open-create-workgroup').addEventListener('click', () => createWorkgroupOverlay.hidden = false);
        document.getElementById('close-create-workgroup').addEventListener('click', () => createWorkgroupOverlay.hidden = true);
        createWorkgroupOverlay.addEventListener('click', event => {
            if (event.target === createWorkgroupOverlay) createWorkgroupOverlay.hidden = true;
        });

        // ---------- Student checklists (search + selected count) ----------
        // Items outside the chosen class / workgroup are marked data-out="1" and stay hidden.
        function refreshPicker(picker) {
            const term = picker.querySelector('[data-picker-search]').value.trim().toLowerCase();
            let shown = 0;
            let selected = 0;
            picker.querySelectorAll('[data-picker-item]').forEach(item => {
                const allowed = item.dataset.out !== '1';
                item.hidden = !(allowed && item.dataset.search.includes(term));
                if (!item.hidden) shown++;
                if (allowed && item.querySelector('input[type=checkbox]').checked) selected++;
            });
            picker.querySelector('[data-picker-none]').hidden = shown > 0;
            picker.querySelector('[data-picker-count]').textContent = `${selected} selected`;
        }

        // ---------- Create Workgroup: only the chosen class's students ----------
        const classRosters = JSON.parse(scriptConfig.classRosters);
        const workgroupClassSelect = document.getElementById('workgroup-class');
        const workgroupPicker = document.getElementById('workgroup-picker');
        const rosterHint = document.getElementById('workgroup-roster-hint');
        const subjectHint = document.getElementById('workgroup-subject-hint');

        function applyClassRoster() {
            const classId = workgroupClassSelect.value;
            const roster = classRosters[classId] ?? [];
            const option = workgroupClassSelect.selectedOptions[0];
            if (subjectHint) {
                subjectHint.textContent = classId === ''
                    ? 'The subject is taken from the class.'
                    : `Subject: ${option.dataset.subject}`;
            }
            rosterHint.textContent = classId === ''
                ? 'Choose a class first. Only students on that class roster can join the workgroup.'
                : (roster.length === 0
                    ? 'This class has no students yet. Ask the admin to add students in Manage Classes.'
                    : `${roster.length} student(s) in this class. Tick who joins the workgroup.`);
            workgroupPicker.hidden = classId === '' || roster.length === 0;
            // With no list to show, the hint becomes a dashed empty-state box.
            rosterHint.classList.toggle('lc-popup-empty', workgroupPicker.hidden);

            workgroupPicker.querySelectorAll('[data-picker-item]').forEach(item => {
                const inClass = roster.includes(item.dataset.studentId);
                const box = item.querySelector('input[type=checkbox]');
                item.dataset.out = inClass ? '0' : '1';
                box.disabled = !inClass;
                if (!inClass) box.checked = false;
            });
            refreshPicker(workgroupPicker);
        }

        workgroupClassSelect.addEventListener('change', applyClassRoster);
        workgroupPicker.addEventListener('input', () => refreshPicker(workgroupPicker));
        workgroupPicker.addEventListener('change', () => refreshPicker(workgroupPicker));
        applyClassRoster();

        // ---------- Assign Task: the chosen workgroup's members + one team leader ----------
        const taskPicker = document.getElementById('task-picker');
        const taskHint = document.getElementById('task-member-hint');

        function syncLeaderChoice(item) {
            const box = item.querySelector('input[type=checkbox]');
            const radio = item.querySelector('input[type=radio]');
            // Only a ticked student can be the team leader of this task.
            radio.disabled = box.disabled || !box.checked;
            if (radio.disabled) radio.checked = false;
        }

        function applyTaskWorkgroup() {
            const groupId = workgroupSelect.value;
            let members = 0;
            taskPicker.querySelectorAll('[data-picker-item]').forEach(item => {
                const inGroup = item.dataset.workgroupId === groupId;
                const box = item.querySelector('input[type=checkbox]');
                item.dataset.out = inGroup ? '0' : '1';
                box.disabled = !inGroup;
                if (!inGroup) box.checked = false;
                if (inGroup) members++;
                syncLeaderChoice(item);
            });
            taskHint.textContent = groupId === ''
                ? 'Choose a workgroup first to see its students.'
                : (members === 0
                    ? 'This workgroup has no students yet.'
                    : 'Tick who does this task, then choose one team leader.');
            taskPicker.hidden = groupId === '' || members === 0;
            taskHint.classList.toggle('lc-popup-empty', taskPicker.hidden);
            refreshPicker(taskPicker);
        }

        workgroupSelect.addEventListener('change', applyTaskWorkgroup);
        taskPicker.addEventListener('input', () => refreshPicker(taskPicker));
        taskPicker.addEventListener('change', event => {
            if (event.target.matches('input[type=checkbox]')) syncLeaderChoice(event.target.closest('[data-picker-item]'));
            refreshPicker(taskPicker);
        });
        document.getElementById('task-select-all').addEventListener('click', () => {
            taskPicker.querySelectorAll('[data-picker-item]:not([hidden])').forEach(item => {
                item.querySelector('input[type=checkbox]').checked = true;
                syncLeaderChoice(item);
            });
            refreshPicker(taskPicker);
        });
        applyTaskWorkgroup();

        document.getElementById('open-add-task').addEventListener('click', () => overlay.hidden = false);
        document.getElementById('close-add-task').addEventListener('click', () => overlay.hidden = true);
        overlay.addEventListener('click', (e) => { if (e.target === overlay) overlay.hidden = true; });

        if (scriptConfig.hasTaskErrors === 'true') overlay.hidden = false;
        if (scriptConfig.hasWorkgroupErrors === 'true') createWorkgroupOverlay.hidden = false;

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
    <script src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
    <script src="{{ asset('js/vendor/ScrollTrigger.min.js') }}" defer></script>
    <script src="{{ asset('js/edutrack-motion.js') }}" defer></script>
</body>
</html>