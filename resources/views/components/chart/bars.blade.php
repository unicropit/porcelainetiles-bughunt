{{--
    Horizontal bar list (one series, magnitude). Each row: label, value, optional note.
    Direct-labelled, so values never depend on hover; the tooltip repeats them.
--}}
@props(['rows', 'unit' => '', 'empty' => 'No data for this period.'])
@php($max = max(1, collect($rows)->max('value')))
@if (collect($rows)->isEmpty())
    <p class="muted">{{ $empty }}</p>
@else
    <ul class="hbars" role="list">
        @foreach ($rows as $row)
            <li class="hbars__row" tabindex="0" data-tip="{{ number_format($row['value']) }}{{ $unit }}" data-tip-label="{{ $row['label'] }}{{ isset($row['note']) ? ' · '.$row['note'] : '' }}">
                <span class="hbars__label" title="{{ $row['label'] }}">
                    @isset($row['url'])<a href="{{ $row['url'] }}" class="link">{{ $row['label'] }}</a>@else{{ $row['label'] }}@endisset
                </span>
                <span class="hbars__track"><span class="hbars__bar" style="width: {{ max(1.5, $row['value'] / $max * 100) }}%"></span></span>
                <span class="hbars__value">{{ number_format($row['value']) }}{{ $unit }}@isset($row['note'])<small>{{ $row['note'] }}</small>@endisset</span>
            </li>
        @endforeach
    </ul>
@endif
