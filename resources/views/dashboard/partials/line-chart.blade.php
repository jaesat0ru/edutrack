{{--
    Progress line chart (0–100%). Expects:
      $points  Collection of ['date' => '11 Oct', 'value' => 40]
      $label   what the chart is about, for screen readers
      $height  optional, default 220
--}}
@php
    $width = 640; $height = $height ?? 220; $left = 36; $right = 16; $top = 16; $bottom = 32;
    $count = $points->count();
    $plotW = $width - $left - $right;
    $plotH = $height - $top - $bottom;
    $coords = [];
    foreach ($points->values() as $i => $point) {
        $x = $left + ($count === 1 ? $plotW / 2 : $plotW * $i / ($count - 1));
        $y = $top + $plotH * (1 - $point['value'] / 100);
        $coords[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $point['date'], 'value' => $point['value']];
    }
    $line = collect($coords)->map(fn ($c) => $c['x'].','.$c['y'])->implode(' ');
    // Keep date labels readable when there are many points.
    $labelStep = max(1, (int) ceil($count / 8));
@endphp
<svg class="eu-line-chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $label }}">
    @foreach ([0, 25, 50, 75, 100] as $tick)
        @php $ty = $top + $plotH * (1 - $tick / 100); @endphp
        <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $ty }}" y2="{{ $ty }}" stroke="#e5e5e5" stroke-width="1"></line>
        <text x="{{ $left - 6 }}" y="{{ $ty + 4 }}" text-anchor="end">{{ $tick }}%</text>
    @endforeach
    @if ($count > 1)
        <polyline points="{{ $line }}" fill="none" stroke="#5938d9" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"></polyline>
    @endif
    @foreach ($coords as $index => $c)
        <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="4.5" fill="#5938d9"><title>{{ $c['label'] }}: {{ $c['value'] }}%</title></circle>
        @if ($index % $labelStep === 0 || $index === $count - 1)
            <text x="{{ $c['x'] }}" y="{{ $height - 10 }}" text-anchor="middle">{{ $c['label'] }}</text>
        @endif
    @endforeach
</svg>
