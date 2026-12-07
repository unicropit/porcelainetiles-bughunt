@extends('layouts.admin')

@section('title', 'Blog')

@section('content')
    <div class="toolbar">
        <form method="get" class="filter-bar">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search posts" aria-label="Search posts">
            <select name="status" aria-label="Status" onchange="this.form.submit()">
                <option value="">All posts</option>
                <option value="draft" @selected(request('status') === 'draft')>Drafts</option>
                <option value="scheduled" @selected(request('status') === 'scheduled')>Scheduled</option>
            </select>
            <button class="btn btn--outline btn--sm" type="submit"><x-icon name="search" :size="14" /> Search</button>
        </form>
        <a href="{{ route('admin.blog-authors.index') }}" class="btn btn--ghost">Authors</a>
        <a href="{{ route('admin.blog-categories.index') }}" class="btn btn--ghost">Categories</a>
        <a href="{{ route('admin.blog.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> New post</a>
    </div>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Date</th><th>Words</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($posts as $post)
                    <tr>
                        <td data-label="Title"><a href="{{ route('admin.blog.edit', $post) }}" class="link"><strong>{{ $post->title }}</strong></a><br><span class="muted break">/blog/{{ $post->slug }}</span></td>
                        <td data-label="Category">{{ $post->category?->name ?? '—' }}</td>
                        <td data-label="Author">{{ $post->blogAuthor?->name ?? ($post->author ?: '—') }}</td>
                        <td data-label="Date">{{ $post->published_at?->format('j M Y, H:i') }}</td>
                        <td data-label="Words">{{ number_format(str_word_count(strip_tags((string) $post->body))) }}</td>
                        <td data-label="Status"><span class="pill pill--blog-{{ $post->status() }}">{{ ucfirst($post->status()) }}</span></td>
                        <td class="table__actions">
                            @if ($post->status() === 'published')<a href="{{ $post->url() }}" target="_blank" rel="noopener" class="btn btn--outline btn--sm" aria-label="View {{ $post->title }}"><x-icon name="external" :size="14" /></a>@endif
                            <a href="{{ route('admin.blog.edit', $post) }}" class="btn btn--outline btn--sm"><x-icon name="edit" :size="16" /> Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">No posts yet. Import them from System &amp; updates → Old website content, or add a new one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $posts->links() }}
@endsection
