@extends('layouts.admin')

@section('title', 'Blog authors')

@section('content')
    <div class="toolbar">
        <p class="muted">Author boxes and author pages show readers (and Google) who wrote each article. Use real people and real qualifications — never invented ones.</p>
        <a href="{{ route('admin.blog-authors.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> Add author</a>
    </div>
    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Name</th><th>Role</th><th>Posts</th><th></th></tr></thead>
            <tbody>
                @forelse ($authors as $a)
                    <tr>
                        <td data-label="Name"><a href="{{ route('admin.blog-authors.edit', $a) }}" class="link"><strong>{{ $a->name }}</strong></a></td>
                        <td data-label="Role">{{ $a->role ?: '—' }}</td>
                        <td data-label="Posts">{{ $a->posts_count }}</td>
                        <td><a href="{{ $a->url() }}" target="_blank" rel="noopener" class="link">Author page</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted empty">No authors yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
