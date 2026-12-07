{{--
    Daily column chart for one series (SVG). Hover/focus a day for its value;
    the same numbers are in the table view below the chart.
--}}
@props(['points', 'key', 'title', 'unit' => ''])
@php
    $values = array_column($points, $key);
    $max = max(1, ...$values);
    // A clean axis top: 1, 2, 5 × 10^n
    $mag = 10 ** floor(log10($max));
    $top = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $mag)->first(fn ($v) => $v >= $max);
    $n = count($points);
    // Drawn at roughly the size it's shown, so 11px axis text stays 11px.
    $w = 440; $h = 170; $padL = 30; $padB = 22; $padT = 8;
    $plotW = $w - $padL; $plotH = $h - $padB - $padT;
    $slot = $plotW / max(1, $n);
    $barW = min(24, max(2, $slot - 2));
    $labelEvery = max(1, (int) ceil($n / 6));
    $total = array_sum($values);
@endphp
<figure class="colchart" data-colchart>
    <figcaption class="colchart__head">
        <span>{{ $title }}</span>
        <strong>{{ number_format($total) }}{{ $unit }}</strong>
    </figcaption>
    <svg viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="{{ $title }}: {{ number_format($total) }} in total">
        @foreach ([0, 0.5, 1] as $g)
            @php
                $y = $padT + $plotH - $g * $plotH;
            @endphp
            <line x1="{{ $padL }}" x2="{{ $w }}" y1="{{ $y }}" y2="{{ $y }}" class="colchart__grid" />
            <text x="{{ $padL - 6 }}" y="{{ $y + 4 }}" text-anchor="end" class="colchart__axis">{{ $g * $top == floor($g * $top) ? number_format($g * $top) : number_format($g * $top, 1) }}</text>
        @endforeach
        @foreach ($points as $i => $p)
            @php
                $v = $p[$key];
                $bh = $v / $top * $plotH;
                $x = $padL + $i * $slot + ($slot - $barW) / 2;
                $y = $padT + $plotH - $bh;
                $r = min(4, $barW / 2, $bh);
            @endphp
            <g class="colchart__day" tabindex="0" data-tip="{{ number_format($v) }}{{ $unit }}" data-tip-label="{{ $p['label'] }}">
                <rect x="{{ $padL + $i * $slot }}" y="{{ $padT }}" width="{{ $slot }}" height="{{ $plotH }}" class="colchart__hit" />
                @if ($v > 0)
                    {{-- 4px rounded data end, square at the baseline --}}
                    <path class="colchart__bar" d="M{{ $x }},{{ $padT + $plotH }} V{{ $y + $r }} Q{{ $x }},{{ $y }} {{ $x + $r }},{{ $y }} H{{ $x + $barW - $r }} Q{{ $x + $barW }},{{ $y }} {{ $x + $barW }},{{ $y + $r }} V{{ $padT + $plotH }} Z" />
                @endif
                @if ($i % $labelEvery === 0)
                    <text x="{{ $padL + $i * $slot + $slot / 2 }}" y="{{ $h - 6 }}" text-anchor="middle" class="colchart__axis">{{ $p['label'] }}</text>
                @endif
            </g>
        @endforeach
        <line x1="{{ $padL }}" x2="{{ $w }}" y1="{{ $padT + $plotH }}" y2="{{ $padT + $plotH }}" class="colchart__base" />
    </svg>
</figure>
