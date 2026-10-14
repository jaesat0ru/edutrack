<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EduTrack</title>
    <link rel="stylesheet" href="{{ asset('css/lecturer-dashboard.css') }}">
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
                    {{-- TODO: loop real subjects once that data exists, e.g. @foreach($subjects as $subject) --}}
                    @foreach ($subjects ?? [] as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->code }}</option>
                    @endforeach
                </select>
            </div>

            <div class="group-list" aria-label="Your subjects">
                {{--
                    TODO: loop real subjects here once a lecturer has added any,
                    e.g. @foreach ($subjects as $subject)
                        <button class="group-item" type="button" data-subject-id="{{ $subject->id }}">
                            <span class="group-item__dot" aria-hidden="true"></span>
                            <span class="group-item__copy">
                                <strong>{{ $subject->code }}</strong>
                                <small>{{ $subject->status ?? 'Active' }}</small>
                            </span>
                        </button>
                    @endforeach
                --}}
                @if (empty($subjects))
                    <p class="sidebar-empty">No subjects added yet. Use "+ Add Task" below to get started.</p>
                @endif
            </div>

            <button class="add-task-button" type="button" id="open-add-task">+ Add Task</button>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">Log out</button>
            </form>
        </aside>

        <main class="main-content">

            {{--
                Default state: nothing selected yet. Once a subject/group is
                clicked in the sidebar, this whole block should be replaced
                (via JS, same fetch pattern as Plagiarism Checker) with the
                real monitoring view for that group — see the commented
                template below for what that view should look like.
            --}}
            <div class="empty-state">
                <p class="empty-state__text">Choose subject!</p>
            </div>

            {{--
                TEMPLATE for once a subject/group IS selected — keep this
                structure, just drive it from real $workgroup / $alerts /
                $members data instead of this commented-out example.
                Blade syntax below is safe to leave as-is since comments
                are stripped before compilation (nothing here executes):

                <div class="page-heading">
                    <h1>@{{ $workgroup->subject->code }} - @{{ $workgroup->subject->name }}: @{{ $workgroup->name }}</h1>
                </div>

                <div class="dashboard-top-row">
                    <div class="dashboard-top-row__main">
                        <h2 class="section-title">Group Monitoring</h2>
                        <div class="stat-cards">
                            Overall Progress / Contribution Status / Plagiarism Risk cards,
                            populated from $workgroup stats
                        </div>
                    </div>

                    <div class="dashboard-card alerts-card">
                        <h2 class="dashboard-card__title">Alerts</h2>
                        <ul class="alert-list">
                            @foreach ($alerts as $alert)
                                <li class="alert-item">...</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="dashboard-card">
                    <h2 class="dashboard-card__title">Member Contribution</h2>
                    <table class="member-table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Group</th>
                                <th>Contribution</th>
                                <th>Status</th>
                                <th>Task Deadline Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $member)
                                <tr class="member-row"
                                    data-name="@{{ $member->name }}"
                                    data-status="@{{ $member->status }}"
                                    data-assigned="@{{ $member->tasks_assigned }}"
                                    data-completed="@{{ $member->tasks_completed }}"
                                    data-deadline="@{{ $member->current_deadline }}"
                                    data-level="@{{ $member->contribution_level }}">
                                    <td>@{{ $member->name }}</td>
                                    <td><span class="group-pill">@{{ $member->group_name }}</span></td>
                                    <td>...contribution bar...</td>
                                    <td>...status pill...</td>
                                    <td>...deadline pill...</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            --}}

        </main>
    </div>

    {{-- Add Task modal --}}
    <div class="modal-overlay" id="add-task-overlay" hidden>
        <div class="add-task-modal" role="dialog" aria-modal="true" aria-labelledby="add-task-title">
            <button type="button" class="modal-close" id="close-add-task" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 6l12 12M18 6L6 18" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>

            <h2 id="add-task-title" class="add-task-modal__title">Subject</h2>
            <input type="text" class="add-task-modal__input" placeholder="Enter subject code or name">

            <h2 class="add-task-modal__title">Deadline</h2>
            <input type="datetime-local" class="add-task-modal__input">

            <h2 class="add-task-modal__title">Team Members &amp; Assigned Role</h2>

            <div id="member-role-rows">
                {{-- Each row: pick a member, then whether they're Member or Leader --}}
                <div class="member-role-row">
                    <select class="add-task-modal__select">
                        <option value="">Select members</option>
                        {{-- TODO: loop real students, e.g. @foreach($students as $student) --}}
                        @foreach ($students ?? [] as $student)
                            <option value="{{ $student->id }}">{{ $student->name }}</option>
                        @endforeach
                    </select>
                    <select class="add-task-modal__select">
                        <option value="">Assign role</option>
                        <option value="team_member">Member</option>
                        <option value="team_leader">Leader</option>
                    </select>
                </div>
            </div>

            <button type="button" class="add-task-modal__add-row" id="add-member-row">+ Add Members and Roles</button>

            <button type="button" class="add-task-modal__done" id="submit-add-task">Done</button>
        </div>
    </div>

    <script>
        // ---------- Add Task modal ----------
        const overlay = document.getElementById('add-task-overlay');
        document.getElementById('open-add-task').addEventListener('click', () => overlay.hidden = false);
        document.getElementById('close-add-task').addEventListener('click', () => overlay.hidden = true);
        overlay.addEventListener('click', (e) => { if (e.target === overlay) overlay.hidden = true; });

        document.getElementById('add-member-row').addEventListener('click', () => {
            const rows = document.getElementById('member-role-rows');
            const newRow = rows.firstElementChild.cloneNode(true);
            newRow.querySelectorAll('select').forEach(select => select.selectedIndex = 0);
            rows.appendChild(newRow);
        });

        // TODO: this currently just closes the modal and logs what was entered.
        // Once a real endpoint exists (e.g. POST /lecturer/tasks), replace the
        // console.log below with an actual fetch() call that submits:
        //   - subject (text input)
        //   - deadline (datetime-local input)
        //   - each member-role row's selected student + role
        document.getElementById('submit-add-task').addEventListener('click', () => {
            const subject = document.querySelector('.add-task-modal__input').value;
            const deadline = document.querySelector('input[type="datetime-local"]').value;
            const assignments = [...document.querySelectorAll('.member-role-row')].map(row => {
                const [memberSelect, roleSelect] = row.querySelectorAll('select');
                return { member: memberSelect.value, role: roleSelect.value };
            });

            console.log('Add Task submitted (not yet saved to backend):', { subject, deadline, assignments });

            overlay.hidden = true;
        });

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