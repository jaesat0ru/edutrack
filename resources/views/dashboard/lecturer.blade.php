@extends('layouts.lecturer')

@section('title', 'Dashboard')

@section('content')
@php
    /*
     * Data this page reads (all optional, empty states show without it):
     *   $subjects : Subject {id, code, name, status?, classes: Class {id, name, groups: Group {id, name, status?, progress,
     *               contribution_status, plagiarism_risk}}}
     *   $members  : list of {name, contribution (0-100), status, deadline_status, tasks_assigned, tasks_completed,
     *               current_deadline, contribution_level}   (members of the selected group)
     *   $alerts   : list of {level: warning|danger, message}  (alerts for the selected group)
     */
    $subjects = collect($subjects ?? []);
    $subject  = $subjects->firstWhere('id', (int) request('subject'));
    $class    = $subject ? collect($subject->classes ?? [])->firstWhere('id', (int) request('class')) : null;
    $group    = $class ? collect($class->groups ?? [])->firstWhere('id', (int) request('group')) : null;
    $members  = collect($members ?? []);
    $alerts   = collect($alerts ?? []);
@endphp

@if ($subjects->isEmpty())

    <div class="empty-state">
        <p class="empty-state__text">Choose subject!</p>
    </div>

@elseif (! $subject)

    <div class="page-heading"><h1>Subjects and Classes</h1></div>
    <div class="subject-grid">
        @foreach ($subjects as $s)
            <article class="subject-card">
                <a class="subject-card__link" href="{{ route('lecturer.dashboard', ['subject' => $s->id]) }}">
                    <h2 class="subject-card__title">{{ $s->code }}</h2>
                </a>
                <ul class="class-list">
                    @forelse ($s->classes ?? [] as $c)
                        <li><a class="class-link" href="{{ route('lecturer.dashboard', ['subject' => $s->id, 'class' => $c->id]) }}">{{ $c->name }}</a></li>
                    @empty
                        <li class="empty-note">No classes yet</li>
                    @endforelse
                </ul>
            </article>
        @endforeach
    </div>

@elseif (! $class)

    <a class="back-link" href="{{ route('lecturer.dashboard') }}">← All subjects</a>
    <div class="page-heading"><h1>{{ $subject->code }}</h1></div>
    <div class="tile-grid">
        @forelse ($subject->classes ?? [] as $c)
            <a class="tile" href="{{ route('lecturer.dashboard', ['subject' => $subject->id, 'class' => $c->id]) }}">{{ $c->name }}</a>
        @empty
            <p class="empty-note">No classes in this subject yet.</p>
        @endforelse
    </div>

@elseif (! $group)

    <a class="back-link" href="{{ route('lecturer.dashboard', ['subject' => $subject->id]) }}">← {{ $subject->code }}</a>
    <div class="page-heading"><h1>{{ $subject->code }} - {{ $class->name }}</h1></div>
    <div class="dashboard-card row-list">
        @forelse ($class->groups ?? [] as $g)
            <a class="row-link" href="{{ route('lecturer.dashboard', ['subject' => $subject->id, 'class' => $class->id, 'group' => $g->id]) }}">{{ $g->name }}</a>
        @empty
            <p class="empty-note" style="padding:22px 24px">No groups in this class yet.</p>
        @endforelse
    </div>

@else

    @php
        $progress    = max(0, min(100, (int) ($group->progress ?? 0)));
        $contribution = $group->contribution_status ?? '-';
        $risk        = $group->plagiarism_risk ?? '-';
        $riskClass   = ['Low' => 'teal', 'Medium' => 'orange', 'High' => 'red'][$risk] ?? 'teal';
    @endphp

    <a class="back-link" href="{{ route('lecturer.dashboard', ['subject' => $subject->id, 'class' => $class->id]) }}">← {{ $subject->code }} - {{ $class->name }}</a>
    <div class="page-heading">
        <h1>{{ $subject->code }}{{ $subject->name ? ' - '.$subject->name : '' }}: {{ $class->name }} ({{ $group->name }})</h1>
    </div>

    <div class="dashboard-top-row">
        <div>
            <h2 class="section-title">Group Monitoring</h2>
            <div class="stat-cards">
                <div class="stat-card">
                    <span class="stat-card__icon stat-card__icon--purple" aria-hidden="true">📈</span>
                    <div>
                        <p class="stat-card__label">Overall Progress</p>
                        <p class="stat-card__value">{{ $progress }}%</p>
                        <div class="stat-card__bar"><div class="stat-card__bar-fill" style="width: {{ $progress }}%"></div></div>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon stat-card__icon--orange" aria-hidden="true">◔</span>
                    <div>
                        <p class="stat-card__label">Contribution Status</p>
                        <p class="stat-card__value {{ $contribution === 'Imbalanced' ? 'stat-card__value--orange' : 'stat-card__value--teal' }}">{{ $contribution }}</p>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-card__icon stat-card__icon--teal" aria-hidden="true">⚠</span>
                    <div>
                        <p class="stat-card__label">Plagiarism Risk</p>
                        <p class="stat-card__value stat-card__value--{{ $riskClass }}">{{ $risk }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <h2 class="section-title">Alerts</h2>
            <div class="dashboard-card alerts-card">
                <ul class="alert-list">
                    @forelse ($alerts as $alert)
                        <li class="alert-item">
                            <span class="alert-item__icon {{ data_get($alert, 'level') === 'danger' ? 'alert-item__icon--danger' : '' }}" aria-hidden="true">⚠</span>
                            <p>{{ data_get($alert, 'message') }}</p>
                        </li>
                    @empty
                        <li class="empty-note">No alerts for this group.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="dashboard-card">
        <h2 class="dashboard-card__title">Member Contribution</h2>
        <table class="member-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Contribution</th>
                    <th>Status</th>
                    <th>Task Deadline Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($members as $m)
                    @php
                        $pct = max(0, min(100, (int) data_get($m, 'contribution', 0)));
                        $status = data_get($m, 'status', 'Active');
                        $deadline = data_get($m, 'deadline_status', 'On Time');
                        $name = data_get($m, 'name', '?');
                    @endphp
                    <tr class="member-row"
                        data-name="{{ $name }}"
                        data-status="{{ $status }}"
                        data-assigned="{{ data_get($m, 'tasks_assigned', 0) }}"
                        data-completed="{{ data_get($m, 'tasks_completed', 0) }}"
                        data-deadline="{{ data_get($m, 'current_deadline', '-') }}"
                        data-level="{{ data_get($m, 'contribution_level', '-') }}">
                        <td><div class="member-table__name"><span class="member-avatar">{{ strtoupper(substr($name, 0, 1)) }}</span>{{ $name }}</div></td>
                        <td>
                            <span class="contribution-bar"><span class="contribution-bar__fill" style="width: {{ $pct }}%"></span></span>
                            <span class="contribution-bar__pct">{{ $pct }}%</span>
                        </td>
                        <td><span class="status-pill {{ $status === 'Active' ? 'status-pill--active' : 'status-pill--inactive' }}">{{ $status }}</span></td>
                        <td><span class="status-pill {{ $deadline === 'Overdue' ? 'status-pill--inactive' : 'status-pill--active' }}">{{ $deadline }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-note">No members in this group yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

@endif
@endsection

@push('scripts')
<script>
    // Member row hover status card (unchanged from your original)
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
        if (hoverCard) { hoverCard.remove(); hoverCard = null; }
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
@endpush