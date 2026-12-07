@extends('layouts.admin')

@section('title', 'Edit blog category')

@section('content')
    <p class="back"><a href="{{ route('admin.blog-categories.index') }}">← Blog categories</a></p>
    <form method="post" action="{{ route('admin.blog-categories.update', $category) }}" class="card form">
        @csrf @method('put')
        <div class="grid-2">
            <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="120"></div>
            <div class="field"><label for="slug">Address</label><input id="slug" name="slug" value="{{ old('slug', $category->slug) }}"><p class="field__hint">Changing it adds a 301 redirect.</p></div>
        </div>
        <div class="field">
            <label for="category_id">Show products from this tile collection with its posts</label>
            <select id="category_id" name="category_id"><option value="">— products named in each post —</option>@foreach ($collections as $id => $name)<option value="{{ $id }}" @selected((int) old('category_id', $category->category_id) === $id)>{{ $name }}</option>@endforeach</select>
        </div>
        <div class="field"><label for="intro">Intro on the category page</label><textarea id="intro" name="intro" rows="3" maxlength="600">{{ old('intro', $category->intro) }}</textarea></div>
        <div class="grid-2">
            <div class="field"><label for="meta_title">SEO title</label><input id="meta_title" name="meta_title" value="{{ old('meta_title', $category->meta_title) }}" maxlength="190"></div>
            <div class="field"><label for="meta_description">SEO description</label><input id="meta_description" name="meta_description" value="{{ old('meta_description', $category->meta_description) }}" maxlength="300"></div>
        </div>
        <div class="form__actions"><button class="btn btn--primary" type="submit">Save</button></div>
    </form>
@endsection
