@extends('layouts.admin')

@section('title', $author->exists ? 'Edit author' : 'Add author')

@section('content')
    <p class="back"><a href="{{ route('admin.blog-authors.index') }}">← All authors</a></p>
    <form method="post" action="{{ $author->exists ? route('admin.blog-authors.update', $author) : route('admin.blog-authors.store') }}" enctype="multipart/form-data" class="card form">
        @csrf
        @if ($author->exists) @method('put') @endif
        <div class="grid-2">
            <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $author->name) }}" required maxlength="120"></div>
            <div class="field"><label for="slug">Address <small>(/blog/author/…)</small></label><input id="slug" name="slug" value="{{ old('slug', $author->slug) }}" placeholder="auto from name"></div>
        </div>
        <div class="field"><label for="role">Role <small>(e.g. Technical Manager, Tile Installation)</small></label><input id="role" name="role" value="{{ old('role', $author->role) }}" maxlength="150"></div>
        <div class="field"><label for="bio">Short bio</label><textarea id="bio" name="bio" rows="4" maxlength="2000">{{ old('bio', $author->bio) }}</textarea></div>
        <div class="field"><label for="credentials">Experience &amp; credentials <small>(real ones only)</small></label><input id="credentials" name="credentials" value="{{ old('credentials', $author->credentials) }}" maxlength="300"></div>
        <div class="field">
            <label for="photo">Photo <small>(square, at least 200 × 200 px)</small></label>
            <div class="upload">
                @if ($author->photo)<img src="{{ $author->photoUrl() }}" alt="" class="upload__preview">@else<span class="upload__empty">No photo</span>@endif
                <div>
                    <input id="photo" type="file" name="photo" accept="image/png,image/jpeg,image/webp">
                    @if ($author->photo)<label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove</label>@endif
                </div>
            </div>
        </div>
        <div class="form__actions"><button class="btn btn--primary" type="submit">Save author</button></div>
    </form>
    @if ($author->exists)
        <form method="post" action="{{ route('admin.blog-authors.destroy', $author) }}" data-confirm="Delete this author? Their posts stay, without an author box." class="danger-zone">
            @csrf @method('delete')
            <button class="btn btn--danger btn--sm" type="submit">Delete author</button>
        </form>
    @endif
@endsection
