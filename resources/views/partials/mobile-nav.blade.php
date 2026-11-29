{{-- Phone navigation. Students get a bottom bar, lecturers and admins keep the slide-in menu.
     mobile.css hides all of this on larger screens. --}}
@if (in_array(auth()->user()?->role, ['team_member', 'team_leader'], true))
    @php
        $mobileTabs = [
            ['route' => 'student-dashboard', 'active' => 'student-dashboard', 'icon' => 'clipboard-text.png', 'label' => 'Home'],
            ['route' => 'tasks.index', 'active' => 'tasks.*', 'icon' => 'check-list.svg', 'label' => 'Tasks'],
            ['route' => 'contribution.index', 'active' => 'contribution.index', 'icon' => 'chart.svg', 'label' => 'Contribution'],
        ];
        $mobileLedGroups = auth()->user()->ledWorkgroups()->with('subject:id,code')->orderBy('name')->get(['id', 'name', 'subject_id']);
    @endphp

    <nav class="mobile-tabbar" aria-label="Main navigation">
        @foreach ($mobileTabs as $tab)
            <a href="{{ route($tab['route']) }}" class="mobile-tabbar__item {{ request()->routeIs($tab['active']) ? 'mobile-tabbar__item--active' : '' }}" @if (request()->routeIs($tab['active'])) aria-current="page" @endif>
                <img src="{{ asset('icons/'.$tab['icon']) }}" alt="">
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
        <button type="button" class="mobile-tabbar__item" id="mobileMoreToggle" aria-expanded="false" aria-controls="mobileMore">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
            <span>More</span>
        </button>
    </nav>

    <div class="mobile-more" id="mobileMore">
        @if ($mobileLedGroups->count() === 1)
            <a href="{{ route('workgroups.tasks.index', $mobileLedGroups->first()) }}" class="mobile-more__link mobile-more__link--group">
                <span class="mobile-more__icon"><img src="{{ asset('icons/people.png') }}" alt=""></span>
                Manage Group
            </a>
        @elseif ($mobileLedGroups->count() > 1)
            {{-- One item; tapping it lists the groups underneath. --}}
            <details class="mobile-groups">
                <summary class="mobile-more__link mobile-more__link--group">
                    <span class="mobile-more__icon"><img src="{{ asset('icons/people.png') }}" alt=""></span>
                    Manage Group
                    <svg class="nav-groups__caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </summary>
                <div class="mobile-groups__list">
                    @foreach ($mobileLedGroups as $group)
                        <a href="{{ route('workgroups.tasks.index', $group) }}" class="nav-groups__item">
                            <strong>{{ $group->subject?->code ?? $group->name }}</strong>
                            <small>{{ $group->name }}</small>
                        </a>
                    @endforeach
                </div>
            </details>
        @endif
        <a href="{{ route('cgpa-planner') }}" class="mobile-more__link">
            <span class="mobile-more__icon"><img src="{{ asset('icons/book.png') }}" alt=""></span>
            CGPA Planner
        </a>
        <a href="{{ route('history') }}" class="mobile-more__link">
            <span class="mobile-more__icon"><img src="{{ asset('icons/gift.png') }}" alt=""></span>
            History
        </a>
        <a href="{{ route('settings') }}" class="mobile-more__link">
            <span class="mobile-more__icon"><img src="{{ asset('icons/setting-2.png') }}" alt=""></span>
            Settings
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="mobile-more__link mobile-more__link--logout">Log Out</button>
        </form>
    </div>
    <div class="mobile-nav-backdrop"></div>

    <script>
        (function () {
            const toggle = document.getElementById('mobileMoreToggle');
            const backdrop = document.querySelector('.mobile-nav-backdrop');

            function setOpen(open) {
                document.body.classList.toggle('mobile-more-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('mobile-more-open')));
            backdrop.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });
        })();
    </script>
@else
    <button type="button" class="mobile-nav-toggle" aria-label="Open menu" aria-expanded="false">
        <span></span><span></span><span></span>
    </button>
    <div class="mobile-nav-backdrop"></div>

    <script>
        (function () {
            const toggle = document.querySelector('.mobile-nav-toggle');
            const backdrop = document.querySelector('.mobile-nav-backdrop');

            function setOpen(open) {
                document.body.classList.toggle('mobile-nav-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            }

            toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('mobile-nav-open')));
            backdrop.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });
        })();
    </script>
@endif
