@extends('layouts.admin')

@section('title', 'Products')

@section('content')
    <form method="get" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, SKU, composition…" aria-label="Search products">
        <select name="category" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categoryOptions as $id => $name)<option value="{{ $id }}" @selected(request('category') == $id)>{{ $name }}</option>@endforeach
        </select>
        <select name="status" aria-label="Status">
            <option value="">Any status</option>
            <option value="active" @selected(request('status') === 'active')>Visible</option>
            <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
            <option value="featured" @selected(request('status') === 'featured')>Featured</option>
            <option value="no-image" @selected(request('status') === 'no-image')>Missing photo</option>
            <option value="incomplete" @selected(request('status') === 'incomplete')>Incomplete ({{ $incompleteCount }})</option>
            <option value="pinned" @selected(request('status') === 'pinned')>Pinned</option>
        </select>
        <button class="btn btn--outline" type="submit">Filter</button>
        @if (request()->hasAny(['q', 'category', 'status']))<a href="{{ route('admin.products.index') }}" class="btn btn--ghost">Clear</a>@endif
        <a href="{{ route('admin.products.create', array_filter(['category' => request('category')])) }}" class="btn btn--primary filter-bar__add"><x-icon name="plus" :size="16" /> Add product</a>
    </form>

    <p class="muted result-line">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>

    <div class="card card--flush">
        <table class="table">
            <thead><tr><th style="width:56px"></th><th>Product</th><th>Category</th><th>Pack sizes</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="table__thumb">
                            @if ($product->imageUrl())<img src="{{ $product->imageUrl() }}" alt="" loading="lazy">@else<span class="thumb-ph"><x-icon name="bag" :size="18" /></span>@endif
                        </td>
                        <td data-label="Product">
                            <a href="{{ route('admin.products.edit', $product) }}"><strong>{{ $product->name }}</strong></a>
                            @if ($product->is_featured) <span class="pill pill--sales">Featured</span>@endif
                            @if ($product->pin_position) <span class="pill">Pinned #{{ $product->pin_position }}</span>@endif
                            @if (request('status') === 'incomplete' && $product->missing())<small class="block is-over">Missing: {{ implode(', ', $product->missing()) }}</small>@endif
                            <small class="muted block">{{ $product->formLabel() ?? '—' }}@if ($product->images_count) · {{ $product->images_count + ($product->image ? 1 : 0) }} photos @endif</small>
                        </td>
                        <td data-label="Category">{{ $product->category?->name }}</td>
                        <td data-label="Pack sizes">{{ $product->variants_count ?: '—' }}</td>
                        <td data-label="Status"><span class="pill {{ $product->is_active ? 'pill--ok' : 'pill--off' }}">{{ $product->is_active ? 'Visible' : 'Hidden' }}</span></td>
                        <td class="table__actions">
                            @if ($product->is_active)<a href="{{ $product->url() }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm" aria-label="View {{ $product->name }}"><x-icon name="external" :size="16" /></a>@endif
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn--outline btn--sm"><x-icon name="edit" :size="16" /> Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No products match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}
@endsection
