@extends('layouts.admin')

@section('title', 'SEO checker')

@section('content')
    @php
        $typeLabels = ['product' => 'Product', 'category' => 'Collection', 'page' => 'Page', 'post' => 'Blog post'];
    @endphp
    <form method="get" class="filter-bar">
        <select name="type" aria-label="Type" onchange="this.form.submit()">
            <option value="">Everything</option>
            @foreach ($typeLabels as $key => $label)<option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}s</option>@endforeach
        </select>
        <select name="level" aria-label="Level" onchange="this.form.submit()">
            <option value="">All notes</option>
            <option value="error" @selected(request('level') === 'error')>Errors only</option>
            <option value="warn" @selected(request('level') === 'warn')>Warnings and errors</option>
        </select>
        <span class="muted">{{ $totals['error'] }} errors · {{ $totals['warn'] }} warnings across {{ $items->count() }} pages</span>
    </form>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Page</th><th>Title in Google</th><th>Notes</th><th></th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td data-label="Page"><span class="pill">{{ $typeLabels[$item['type']] }}</span> <strong>{{ $item['label'] }}</strong></td>
                        <td data-label="Title"><small>{{ $item['title'] }}</small></td>
                        <td data-label="Notes">
                            <ul class="seo-notes">
                                @forelse ($item['issues'] as $issue)
                                    <li class="seo-notes__{{ $issue['level'] }}">{{ $issue['text'] }}</li>
                                @empty
                                    <li class="seo-notes__ok">All good</li>
                                @endforelse
                            </ul>
                        </td>
                        <td><a href="{{ $item['edit'] }}" class="btn btn--outline btn--sm">Edit</a> <a href="{{ $item['view'] }}" target="_blank" rel="noopener" class="link">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted empty">Nothing to check.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <section class="card card--flush">
        <div class="card__head card__head--pad">
            <h3>Broken links</h3>
            <form method="post" action="{{ route('admin.seo.links') }}">@csrf<button class="btn btn--outline btn--sm" type="submit">Check links now</button></form>
        </div>
        <p class="muted" style="padding: 0 18px">Links inside product, collection, page and blog texts. Checked weekly by the daily job{{ $brokenChecked ? ' · last check '.\Illuminate\Support\Carbon::parse($brokenChecked)->diffForHumans() : '' }}.</p>
        <table class="table">
            <thead><tr><th>Found in</th><th>Link</th><th>Result</th></tr></thead>
            <tbody>
                @forelse ($broken as $link)
                    <tr>
                        <td data-label="Found in"><span class="pill">{{ $typeLabels[$link->source_type] ?? $link->source_type }}</span> {{ $link->source_label }}</td>
                        <td data-label="Link"><code>{{ $link->url }}</code></td>
                        <td data-label="Result"><span class="pill pill--off">{{ $link->status ?: 'No answer' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted empty">No broken links found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
