{{-- Products ranked by engagement. Expects $interests. --}}
@if ($interests->isEmpty())
    <p class="muted">No product activity yet.</p>
@else
    <ul class="interest interest--rich">
        @foreach ($interests as $row)
            <li>
                <div>
                    <a href="{{ $row['product']->url() }}" target="_blank" rel="noopener" class="link">{{ $row['product']->name }}</a>
                    @if ($row['enquired'])<span class="pill pill--ok">Enquired</span>@endif
                </div>
                <small class="muted">
                    {{ $row['views'] }} {{ \Illuminate\Support\Str::plural('view', $row['views']) }}
                    @if ($row['seconds']) · {{ \App\Support\Journey::duration($row['seconds']) }}@endif
                    @if ($row['cart']) · {{ $row['cart'] }}× cart @endif
                    @if ($row['clicks']) · {{ $row['clicks'] }}× contact click @endif
                    · last {{ $row['last']->diffForHumans() }}
                </small>
                <span class="interest__bar" style="--w: {{ min(100, $row['score'] * 6) }}%"></span>
            </li>
        @endforeach
    </ul>
@endif
