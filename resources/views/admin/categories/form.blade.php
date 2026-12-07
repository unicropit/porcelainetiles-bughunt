@extends('layouts.admin')

@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
    <p class="back"><a href="{{ route('admin.categories.index') }}">← All categories</a></p>

    <form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="card form">
        @csrf
        @if ($category->exists) @method('put') @endif

        <div class="grid-2">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $category->name) }}" required>
            </div>
            <div class="field">
                <label for="slug">URL slug <small>(leave blank to generate)</small></label>
                <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}">
            </div>
        </div>

        <div class="field">
            <label for="blurb">Short description <small>(one line, shown on cards)</small></label>
            <input id="blurb" name="blurb" value="{{ old('blurb', $category->blurb) }}" maxlength="255">
        </div>

        <div class="field">
            <label>Icon</label>
            <div class="icon-picker">
                @foreach (config('unicrop.category_icons') as $icon)
                    <label class="icon-picker__item" title="{{ $icon }}">
                        <input type="radio" name="icon" value="{{ $icon }}" @checked(old('icon', $category->icon) === $icon)>
                        <span><x-icon :name="$icon" :size="20" /></span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="field">
            <label for="description">Long description (HTML, shown below the product list)</label>
            <textarea id="description" name="description" rows="6" class="mono">{{ old('description', $category->description) }}</textarea>
        </div>

        <div class="field">
            <label for="image">Banner image</label>
            <div class="upload">
                @if ($category->image)<img src="{{ \App\Models\Product::assetUrl($category->image) }}" alt="" class="upload__preview">@else<span class="upload__empty">No image</span>@endif
                <div>
                    <input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp">
                    @if ($category->image)<label class="check"><input type="checkbox" name="remove_image" value="1"> Remove image</label>@endif
                </div>
            </div>
        </div>

        <div class="field">
            <label for="intro">Intro under the heading <small>(1–2 sentences that answer "what is this collection"; good for Google and AI answers)</small></label>
            <textarea id="intro" name="intro" rows="2" maxlength="1000">{{ old('intro', $category->intro) }}</textarea>
        </div>

        <fieldset class="fieldset">
            <legend>SEO</legend>
            @include('admin.partials.seo-panel', ['model' => $category, 'previewUrl' => $category->exists ? $category->url() : url('/products'), 'defaultTitle' => $category->exists ? \App\Support\Seo::template('category', 'title', ['name' => $category->name]) : ''])
        </fieldset>

        <div class="grid-2">
            <div class="field">
                <label for="sort">Order</label>
                <input id="sort" type="number" name="sort" value="{{ old('sort', $category->sort) }}" min="0">
            </div>
            <div class="field field--end">
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Visible on the website</label>
            </div>
        </div>

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">{{ $category->exists ? 'Save category' : 'Create category' }}</button>
        </div>
    </form>
@endsection
