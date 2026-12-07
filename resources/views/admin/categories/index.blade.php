@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="toolbar">
        <p class="muted">Categories appear in the Products menu, on the home page and as filters. Lower "order" numbers show first.</p>
        <a href="{{ route('admin.categories.create') }}" class="btn btn--primary"><x-icon name="plus" :size="16" /> Add category</a>
    </div>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th>Category</th><th>Products</th><th>Order</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td data-label="Category">
                            <span class="cell-with-icon">
                                <span class="mini-icon"><x-icon :name="$category->icon ?? 'grid'" :size="16" /></span>
                                <span><strong>{{ $category->name }}</strong><small class="muted">/category/{{ $category->slug }}</small></span>
                            </span>
                        </td>
                        <td data-label="Products"><a class="link" href="{{ route('admin.products.index', ['category' => $category->id]) }}">{{ $category->products_count }}</a></td>
                        <td data-label="Order">{{ $category->sort }}</td>
                        <td data-label="Status"><span class="pill {{ $category->is_active ? 'pill--ok' : 'pill--off' }}">{{ $category->is_active ? 'Visible' : 'Hidden' }}</span></td>
                        <td class="table__actions">
                            <a href="{{ $category->url() }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm" aria-label="View {{ $category->name }}"><x-icon name="external" :size="16" /></a>
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn--outline btn--sm"><x-icon name="edit" :size="16" /> Edit</a>
                            @if ($category->products_count === 0)
                                <form method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete {{ $category->name }}?">
                                    @csrf @method('delete')
                                    <button class="btn btn--danger btn--sm" type="submit" aria-label="Delete {{ $category->name }}"><x-icon name="trash" :size="16" /></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
