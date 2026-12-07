<table class="table">
    <thead><tr><th></th><th>Headline</th><th>Button</th><th>Order</th><th>Status</th><th></th></tr></thead>
    <tbody>
        @forelse ($banners as $b)
            <tr>
                <td data-label="Image">@if ($b->image_desktop)<img src="{{ asset($b->image_desktop) }}" alt="" class="thumb">@else<span class="thumb thumb--empty"></span>@endif</td>
                <td data-label="Headline"><a href="{{ route('admin.banners.edit', $b) }}" class="link"><strong>{{ $b->headline }}</strong></a>@if ($b->offer)<br><small class="muted">{{ $b->offer }}</small>@endif</td>
                <td data-label="Button">{{ $b->cta_label ?: '—' }}</td>
                <td data-label="Order">{{ $b->sort }}</td>
                <td data-label="Status"><span class="pill {{ $b->is_active ? 'pill--ok' : '' }}">{{ $b->is_active ? 'Shown' : 'Hidden' }}</span></td>
                <td><form method="post" action="{{ route('admin.banners.duplicate', $b) }}">@csrf<button class="btn btn--ghost btn--sm" type="submit">Duplicate</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted empty">No banners yet.</td></tr>
        @endforelse
    </tbody>
</table>
