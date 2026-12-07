@extends('layouts.admin')

@section('title', 'Edit page')

@section('content')
    <p class="back"><a href="{{ route('admin.pages.index') }}">← All pages</a></p>

    <form method="post" action="{{ route('admin.pages.update', $page) }}" enctype="multipart/form-data" class="card form">
        @csrf
        @method('put')

        <div class="field">
            <label for="title">Title</label>
            <input id="title" name="title" value="{{ old('title', $page->title) }}" required>
        </div>

        <div class="field">
            <label for="body">Content (HTML)</label>
            <textarea id="body" name="body" rows="18" class="mono">{{ old('body', $page->body) }}</textarea>
            <p class="field__hint">Use &lt;h2&gt; for headings, &lt;p&gt; for paragraphs, &lt;ul&gt;&lt;li&gt; for lists and &lt;a href="…"&gt; for links.</p>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="slug">Address</label>
                <input id="slug" name="slug" value="{{ old('slug', $page->slug) }}" @disabled(in_array($page->slug, \App\Http\Controllers\Admin\PageController::FIXED, true))>
                <p class="field__hint">{{ in_array($page->slug, \App\Http\Controllers\Admin\PageController::FIXED, true) ? 'This page keeps its address (linked from the footer).' : 'Changing it adds a 301 redirect from the old address automatically.' }}</p>
            </div>
            <div class="field">
                <label for="whatsapp_message">WhatsApp message on this page <small>(empty = Settings → Contact; {page_title} {company_name})</small></label>
                <input id="whatsapp_message" name="whatsapp_message" value="{{ old('whatsapp_message', $page->whatsapp_message) }}" maxlength="200">
            </div>
        </div>

        <fieldset class="fieldset">
            <legend>SEO</legend>
            @include('admin.partials.seo-panel', ['model' => $page, 'previewUrl' => $page->url(), 'defaultTitle' => $page->title])
        </fieldset>

        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> Published</label>

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">Save page</button>
            <a href="{{ route('page', $page->slug) }}" target="_blank" rel="noopener" class="btn btn--outline">View page <x-icon name="external" :size="16" /></a>
        </div>
    </form>
@endsection
