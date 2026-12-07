@extends('layouts.admin')

@section('title', 'Pages')

@section('content')
    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Title</th><th>URL</th><th>Status</th><th>Updated</th><th></th></tr></thead>
            <tbody>
                @foreach ($pages as $page)
                    <tr>
                        <td data-label="Title"><strong>{{ $page->title }}</strong></td>
                        <td data-label="URL"><a href="{{ route('page', $page->slug) }}" target="_blank" rel="noopener" class="link">/{{ $page->slug }}</a></td>
                        <td data-label="Status"><span class="pill {{ $page->is_published ? 'pill--ok' : '' }}">{{ $page->is_published ? 'Published' : 'Hidden' }}</span></td>
                        <td data-label="Updated">{{ $page->updated_at?->diffForHumans() }}</td>
                        <td class="table__actions"><a href="{{ route('admin.pages.edit', $page) }}" class="btn btn--outline btn--sm"><x-icon name="edit" :size="16" /> Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
