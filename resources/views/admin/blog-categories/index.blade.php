@extends('layouts.admin')

@section('title', 'Blog categories')

@section('content')
    <p class="back"><a href="{{ route('admin.blog.index') }}">← Blog</a></p>
    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Category</th><th>Posts</th><th>Products shown with its posts</th><th></th></tr></thead>
            <tbody>
                @foreach ($categories as $c)
                    <tr>
                        <td data-label="Category"><a href="{{ route('admin.blog-categories.edit', $c) }}" class="link"><strong>{{ $c->name }}</strong></a><br><span class="muted">/blog/category/{{ $c->slug }}</span></td>
                        <td data-label="Posts">{{ $c->posts_count }}</td>
                        <td data-label="Products">{{ $c->productCategory?->name ?? '— (products named in each post)' }}</td>
                        <td><a href="{{ route('admin.blog-categories.edit', $c) }}" class="btn btn--outline btn--sm">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
