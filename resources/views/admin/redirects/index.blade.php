@extends('layouts.admin')

@section('title', 'Redirects')

@section('content')
    <div class="grid-2 redirects-top">
        <section class="card form">
            <h3 class="card__title">Add redirects</h3>
            <p class="muted">Send old website addresses to the new pages, so Google rankings and old links keep working (permanent 301).
                One per line: <strong>old address</strong>, a space, then the <strong>new address</strong>.</p>
            <form method="post" action="{{ route('admin.redirects.store') }}">
                @csrf
                <div class="field">
                    <label for="lines">Redirects</label>
                    <textarea id="lines" name="lines" rows="6" class="mono" placeholder="/product-details.php?id=12  /product/statuario-bianco-tiles&#10;https://old-domain.com/about-us  /about&#10;/shop/vitrified-tiles  /category/glazed-vitrified-tiles" required>{{ old('lines') }}</textarea>
                    <p class="field__hint">Full URLs or paths both work; the domain, capital letters and a trailing slash are ignored. Old product addresses in the form /product/old-name already redirect automatically.</p>
                </div>
                <button class="btn btn--primary" type="submit"><x-icon name="plus" :size="16" /> Save redirects</button>
            </form>
        </section>

        <section class="card">
            <div class="card__head"><h3>Not found recently</h3><span class="pill">last 60 days</span></div>
            @if ($missing->isEmpty())
                <p class="muted">No missing pages yet. Addresses that show "page not found" appear here, so you can redirect them.</p>
            @else
                <p class="muted">Click <strong>Redirect</strong> to put an address in the box, then type where it should go.</p>
                <ul class="missing-list">
                    @foreach ($missing as $row)
                        <li>
                            <code title="{{ $row->path }}">{{ \Illuminate\Support\Str::limit($row->path, 60) }}</code>
                            <span class="muted">{{ $row->hits }}× · {{ $row->last_hit_at?->diffForHumans() }}</span>
                            <button type="button" class="btn btn--outline btn--sm" data-fill-redirect="{{ $row->path }}">Redirect</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="toolbar" style="margin-top:20px">
        <form method="get" class="filter-bar">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search redirects" aria-label="Search redirects">
            <button class="btn btn--outline btn--sm" type="submit"><x-icon name="search" :size="14" /> Search</button>
        </form>
        <p class="muted">{{ $total }} {{ \Illuminate\Support\Str::plural('redirect', $total) }}</p>
    </div>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Old address</th><th>Goes to</th><th>Used</th><th>Last used</th><th></th></tr></thead>
            <tbody>
                @forelse ($redirects as $redirect)
                    <tr>
                        <td data-label="Old address"><code class="break">{{ $redirect->from_path }}</code></td>
                        <td data-label="Goes to"><a href="{{ $redirect->target() }}" target="_blank" rel="noopener" class="link break">{{ $redirect->to_url }}</a></td>
                        <td data-label="Used">{{ number_format($redirect->hits) }}</td>
                        <td data-label="Last used">{{ $redirect->last_hit_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="table__actions">
                            <form method="post" action="{{ route('admin.redirects.destroy', $redirect) }}" data-confirm="Remove this redirect?">
                                @csrf @method('delete')
                                <button class="btn btn--danger btn--sm" type="submit" aria-label="Remove redirect"><x-icon name="trash" :size="16" /></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No redirects yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $redirects->links() }}

    <script>
        document.querySelectorAll('[data-fill-redirect]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var box = document.getElementById('lines');
                box.value = (box.value.trim() ? box.value.trim() + '\n' : '') + btn.dataset.fillRedirect + '  /';
                box.focus();
                box.setSelectionRange(box.value.length, box.value.length);
                box.scrollIntoView({ block: 'center' });
            });
        });
    </script>
@endsection
