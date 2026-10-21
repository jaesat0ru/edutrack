{{-- Admin dashboard overview: sign-ins, deadline calendar and monthly activity.
     Data: AdminOverviewService (existing data only). Charts are plain SVG, no library. --}}
@php
    $overview = app(\App\Services\AdminOverviewService::class);
    $signIns = $overview->signInsByDay();
    $online = $overview->onlineNow();
    $monthly = $overview->monthlyActivity();
    $calendar = $overview->deadlineCalendar(request('month'));

    // A round top for the y axis so the ticks are whole numbers.
    $niceMax = function (int $max): int {
        foreach ([4, 8, 12, 20, 40, 60, 100, 200, 400, 1000] as $step) {
            if ($max <= $step) return $step;
        }
        return (int) (ceil($max / 1000) * 1000);
    };

    // Sign-ins line chart.
    $lw = 640; $lh = 230; $ll = 34; $lr = 14; $lt = 14; $lb = 30;
    $lMax = $niceMax(max(1, ...array_map('intval', array_filter($signIns['this_week'], fn ($v) => $v !== null)), ...$signIns['last_week']));
    $lx = fn (int $i): float => round($ll + ($lw - $ll - $lr) * $i / 6, 1);
    $ly = fn (int $v): float => round($lt + ($lh - $lt - $lb) * (1 - $v / $lMax), 1);
    $lastPoints = collect($signIns['last_week'])->map(fn ($v, $i) => $lx($i).','.$ly($v))->implode(' ');
    $thisCoords = collect($signIns['this_week'])->filter(fn ($v) => $v !== null)->map(fn ($v, $i) => ['x' => $lx($i), 'y' => $ly($v), 'v' => $v, 'day' => $signIns['labels'][$i]]);
    $thisPoints = $thisCoords->map(fn ($c) => $c['x'].','.$c['y'])->implode(' ');
    $thisArea = $thisCoords->isEmpty() ? '' : $thisCoords->first()['x'].','.($lh - $lb).' '.$thisPoints.' '.$thisCoords->last()['x'].','.($lh - $lb);

    // Monthly activity bars.
    // Full-width panel, so a wider drawing keeps the text and bars the same size as the line chart.
    $bw = 1280; $bh = 230; $bl = 34; $br = 10; $bt = 14; $bb = 30;
    $bMax = $niceMax(max(1, ...array_map(fn ($m) => max($m['tasks'], $m['approved'], $m['reports']), $monthly)));
    $slot = ($bw - $bl - $br) / max(1, count($monthly));
    $barW = min(26, $slot / 4.5);
    $series = ['tasks' => ['Tasks created', '#5938d9'], 'approved' => ['Work approved', '#2fae74'], 'reports' => ['Progress reports', '#f2a33a']];
    $monthlyEmpty = collect($monthly)->every(fn ($m) => $m['tasks'] + $m['approved'] + $m['reports'] === 0);

    // Calendar: the day shown first is today (this month) or the first day with a deadline.
    $isThisMonth = $calendar['month']->isSameMonth(now());
    $selectedDay = $isThisMonth ? now()->day : (array_key_first($calendar['deadlines']) ?? null);
@endphp
{{-- The admin layout has no stack for page assets, so this widget brings its own. --}}
<link rel="stylesheet" href="{{ asset('css/admin-overview.css') }}">
<script src="{{ asset('js/admin-overview.js') }}" defer></script>

<div class="ao" id="overview">
    <section class="admin-panel ao-panel">
        <div class="ao-head">
            <div>
                <h2>Sign-ins this week</h2>
                <p class="admin-panel__hint">People who logged in each day, compared with last week.</p>
            </div>
            <div class="ao-legend">
                <span title="Different people who signed in this week"><i class="ao-key" style="--key: #5938d9"></i>This week <strong>{{ $signIns['this_total'] }}</strong> {{ Str::plural('person', $signIns['this_total']) }}</span>
                <span title="Different people who signed in last week"><i class="ao-key" style="--key: #f27a54"></i>Last week <strong>{{ $signIns['last_total'] }}</strong> {{ Str::plural('person', $signIns['last_total']) }}</span>
                @if ($online !== null)
                    <span class="ao-online" title="Signed in and active in the last 15 minutes"><i></i>{{ $online }} online now</span>
                @endif
            </div>
        </div>
        <svg class="ao-chart" viewBox="0 0 {{ $lw }} {{ $lh }}" role="img" aria-label="Sign-ins per day: this week {{ $signIns['this_total'] }}, last week {{ $signIns['last_total'] }}">
            @foreach (range(0, 4) as $t)
                @php $value = (int) ($lMax * $t / 4); $y = $ly($value); @endphp
                <line x1="{{ $ll }}" x2="{{ $lw - $lr }}" y1="{{ $y }}" y2="{{ $y }}" class="ao-grid"></line>
                <text x="{{ $ll - 6 }}" y="{{ $y + 4 }}" text-anchor="end">{{ $value }}</text>
            @endforeach
            @foreach ($signIns['labels'] as $i => $day)
                <text x="{{ $lx($i) }}" y="{{ $lh - 8 }}" text-anchor="middle">{{ $day }}</text>
            @endforeach
            <polyline points="{{ $lastPoints }}" fill="none" stroke="#f27a54" stroke-width="2.5" stroke-dasharray="6 5" stroke-linejoin="round"></polyline>
            @if ($thisArea !== '')
                <polygon points="{{ $thisArea }}" fill="#5938d9" opacity="0.08"></polygon>
                <polyline points="{{ $thisPoints }}" fill="none" stroke="#5938d9" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"></polyline>
                @foreach ($thisCoords as $c)
                    <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="4.5" fill="#5938d9"><title>{{ $c['day'] }}: {{ $c['v'] }} {{ $c['v'] === 1 ? 'person' : 'people' }}</title></circle>
                @endforeach
            @endif
        </svg>
        @if ($signIns['this_total'] + $signIns['last_total'] === 0)
            <p class="ao-empty">No sign-ins recorded in the last two weeks.</p>
        @endif
    </section>

    <section class="admin-panel ao-panel ao-calendar" data-ao-calendar data-deadlines='@json($calendar['deadlines'])' data-month-label="{{ $calendar['month']->format('M') }}">
        <div class="ao-cal-head">
            <a class="ao-cal-nav" href="{{ request()->fullUrlWithQuery(['month' => $calendar['previous']]) }}#overview" aria-label="Previous month">‹</a>
            <h2>{{ $calendar['month']->format('F Y') }}</h2>
            <a class="ao-cal-nav" href="{{ request()->fullUrlWithQuery(['month' => $calendar['next']]) }}#overview" aria-label="Next month">›</a>
        </div>
        <p class="admin-panel__hint ao-cal-hint">Task deadlines. Click a day to see what is due.</p>
        <table class="ao-cal">
            <thead><tr>@foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $d)<th scope="col">{{ $d }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($calendar['weeks'] as $week)
                    <tr>
                        @foreach ($week as $day)
                            <td>
                                @if ($day !== null)
                                    @php $count = count($calendar['deadlines'][$day] ?? []); @endphp
                                    <button type="button" class="ao-day {{ $isThisMonth && $day === now()->day ? 'ao-day--today' : '' }} {{ $count ? 'ao-day--due' : '' }} {{ $day === $selectedDay ? 'ao-day--selected' : '' }}"
                                            data-day="{{ $day }}" aria-label="{{ $day }} {{ $calendar['month']->format('F') }}{{ $count ? ', '.$count.' '.Str::plural('deadline', $count) : '' }}">{{ $day }}</button>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{-- Fixed height: a busy day scrolls inside this box instead of stretching the page. --}}
        <div class="ao-due" data-ao-due>
            @php $due = $selectedDay ? ($calendar['deadlines'][$selectedDay] ?? []) : []; @endphp
            <p class="ao-due__title">
                {{ $selectedDay ? 'Due '.$selectedDay.' '.$calendar['month']->format('M') : 'Deadlines' }}
                @if (count($due) > 0)<span class="ao-due__count">{{ count($due) }} {{ Str::plural('task', count($due)) }}</span>@endif
            </p>
            <div class="ao-due__list">
                @forelse ($due as $item)
                    <p class="ao-due__item {{ $item['done'] ? 'ao-due__item--done' : '' }}"><strong>{{ $item['title'] }}</strong><small>{{ $item['group'] }}{{ $item['done'] ? ' · Done' : '' }}</small></p>
                @empty
                    <p class="ao-due__none">{{ empty($calendar['deadlines']) ? 'No task deadlines this month.' : 'Nothing is due on this day.' }}</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="admin-panel ao-panel ao-wide">
        <div class="ao-head">
            <div>
                <h2>Monthly activity</h2>
                <p class="admin-panel__hint">What happened in EduTrack over the last six months.</p>
            </div>
            <div class="ao-legend">
                @foreach ($series as [$label, $colour])
                    <span><i class="ao-key" style="--key: {{ $colour }}"></i>{{ $label }}</span>
                @endforeach
            </div>
        </div>
        <svg class="ao-chart ao-chart--bars" viewBox="0 0 {{ $bw }} {{ $bh }}" role="img" aria-label="Tasks created, work approved and progress reports per month">
            @foreach (range(0, 4) as $t)
                @php $value = (int) ($bMax * $t / 4); $y = round($bt + ($bh - $bt - $bb) * (1 - $value / $bMax), 1); @endphp
                <line x1="{{ $bl }}" x2="{{ $bw - $br }}" y1="{{ $y }}" y2="{{ $y }}" class="ao-grid"></line>
                <text x="{{ $bl - 6 }}" y="{{ $y + 4 }}" text-anchor="end">{{ $value }}</text>
            @endforeach
            @foreach ($monthly as $i => $month)
                @php $centre = $bl + $slot * ($i + 0.5); @endphp
                @foreach (array_keys($series) as $s => $key)
                    @php
                        $height = ($bh - $bt - $bb) * $month[$key] / $bMax;
                        $x = $centre + ($s - 1) * ($barW + 3) - $barW / 2;
                    @endphp
                    <rect x="{{ round($x, 1) }}" y="{{ round($bh - $bb - $height, 1) }}" width="{{ round($barW, 1) }}" height="{{ round(max($height, 0), 1) }}" rx="3" fill="{{ $series[$key][1] }}"><title>{{ $month['label'] }}: {{ $month[$key] }} {{ strtolower($series[$key][0]) }}</title></rect>
                @endforeach
                <text x="{{ round($centre, 1) }}" y="{{ $bh - 8 }}" text-anchor="middle">{{ $month['label'] }}</text>
            @endforeach
        </svg>
        @if ($monthlyEmpty)
            <p class="ao-empty">No activity in the last six months yet.</p>
        @endif
    </section>
</div>
