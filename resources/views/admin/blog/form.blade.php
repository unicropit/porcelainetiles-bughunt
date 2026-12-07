@extends('layouts.admin')

@section('title', $post->exists ? 'Edit post' : 'New post')

@section('content')
    @php
        $status = $post->exists ? $post->status() : 'draft';
        $faqs = old('faqs', $post->faqList());
        $faqs = array_pad(array_values((array) $faqs), max(count((array) $faqs) + 2, 4), ['q' => '', 'a' => '']);
        $sidebar = old('sidebar_blocks', $post->sidebar());
        $forms = old('form_positions', $post->formsAt());
        $related = array_map('intval', old('related_product_ids', (array) $post->related_product_ids));
    @endphp
    <div class="toolbar">
        <p class="back"><a href="{{ route('admin.blog.index') }}">← All posts</a></p>
        @if ($post->exists)
            <div class="toolbar__actions">
                <span class="pill pill--blog-{{ $status }}">{{ ucfirst($status) }}</span>
                @if ($status === 'published')
                    <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="btn btn--outline btn--sm">View on website <x-icon name="external" :size="14" /></a>
                @else
                    <a href="{{ \App\Http\Controllers\Admin\BlogPostController::previewUrl($post) }}" target="_blank" rel="noopener" class="btn btn--outline btn--sm">Preview <x-icon name="external" :size="14" /></a>
                @endif
            </div>
        @endif
    </div>

    <form method="post" action="{{ $post->exists ? route('admin.blog.update', $post) : route('admin.blog.store') }}" enctype="multipart/form-data" class="product-form">
        @csrf
        @if ($post->exists) @method('put') @endif

        <div class="product-form__main">
            <section class="card form">
                <div class="field">
                    <label for="title">Title <small>(shown as the page heading)</small></label>
                    <input id="title" name="title" value="{{ old('title', $post->title) }}" required maxlength="255">
                </div>
                <div class="field">
                    <label for="excerpt">Summary <small>(blog list and share text; answer the title's question in 1–2 sentences)</small></label>
                    <textarea id="excerpt" name="excerpt" rows="3" maxlength="600">{{ old('excerpt', $post->excerpt) }}</textarea>
                </div>
                <div class="field">
                    <label for="key_takeaways">Key takeaways <small>(one per line; shown in a box at the top)</small></label>
                    <textarea id="key_takeaways" name="key_takeaways" rows="4" maxlength="3000">{{ old('key_takeaways', implode("\n", (array) $post->key_takeaways)) }}</textarea>
                </div>
                <div class="field">
                    <label for="body">Article (HTML)</label>
                    <textarea id="body" name="body" rows="24" class="mono">{{ old('body', $post->body) }}</textarea>
                    <p class="field__hint">Start with a direct answer. Use &lt;h2&gt; for sections (they build the table of contents), &lt;h3&gt; for sub-sections, &lt;table&gt; for comparisons. Aim for 1,200–2,000 words. End with a short conclusion — the inquiry box is added automatically.</p>
                </div>
            </section>

            <section class="card form">
                <h3 class="card__title">FAQs <small class="muted">(shown under the article, with FAQ schema for Google)</small></h3>
                @foreach ($faqs as $i => $faq)
                    <div class="faq-row">
                        <input name="faqs[{{ $i }}][q]" value="{{ $faq['q'] ?? '' }}" placeholder="Question" maxlength="300" aria-label="Question {{ $i + 1 }}">
                        <textarea name="faqs[{{ $i }}][a]" rows="2" placeholder="Answer (1–3 sentences)" maxlength="2000" aria-label="Answer {{ $i + 1 }}">{{ $faq['a'] ?? '' }}</textarea>
                    </div>
                @endforeach
                <p class="field__hint">Save to get more empty rows.</p>
            </section>

            <section class="card form">
                <h3 class="card__title">Around the article</h3>
                <div class="field">
                    <label for="related_product_ids">Product cards <small>(pick up to 8; empty = products of the collection linked to the blog category, else products the text mentions)</small></label>
                    <select id="related_product_ids" name="related_product_ids[]" multiple size="6">
                        @foreach ($products as $p)<option value="{{ $p->id }}" @selected(in_array($p->id, $related, true))>{{ $p->name }}</option>@endforeach
                    </select>
                </div>
                <div class="grid-2">
                    <fieldset class="fieldset">
                        <legend>Sidebar blocks</legend>
                        @foreach (\App\Models\BlogPost::SIDEBAR_BLOCKS as $key => $label)
                            <label class="check"><input type="checkbox" name="sidebar_blocks[]" value="{{ $key }}" @checked(in_array($key, (array) $sidebar, true))> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <fieldset class="fieldset">
                        <legend>Inline inquiry forms</legend>
                        @foreach (\App\Models\BlogPost::FORM_POSITIONS as $key => $label)
                            <label class="check"><input type="checkbox" name="form_positions[]" value="{{ $key }}" @checked(in_array($key, (array) $forms, true))> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                </div>
                <div class="field">
                    <label for="whatsapp_message">WhatsApp message for this post <small>(empty = Settings → Contact → blog message; {page_title} {company_name})</small></label>
                    <input id="whatsapp_message" name="whatsapp_message" value="{{ old('whatsapp_message', $post->whatsapp_message) }}" maxlength="200">
                </div>
            </section>

            @if ($post->exists && $post->revisions->isNotEmpty())
                <section class="card card--flush">
                    <div class="card__head card__head--pad"><h3>Earlier versions</h3><span class="muted">last {{ \App\Models\BlogRevision::KEEP }} kept</span></div>
                    <table class="table">
                        <tbody>
                            @foreach ($post->revisions as $rev)
                                <tr>
                                    <td data-label="Saved">{{ $rev->created_at->format('d M Y, h:i A') }}</td>
                                    <td data-label="By">{{ $rev->user?->name ?? '—' }}</td>
                                    <td data-label="Title">{{ \Illuminate\Support\Str::limit($rev->title, 60) }} <small class="muted">({{ str_word_count(strip_tags((string) $rev->body)) }} words)</small></td>
                                    <td><button class="btn btn--ghost btn--sm" type="submit" form="restore-{{ $rev->id }}">Restore</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
        </div>

        <aside class="product-form__side">
            <section class="card form">
                <h3 class="card__title">Publishing</h3>
                <div class="field">
                    <label for="published_at">Publish date and time <small>(a future time schedules the post)</small></label>
                    <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                </div>
                <div class="field">
                    <label for="blog_category_id">Category</label>
                    <select id="blog_category_id" name="blog_category_id">
                        <option value="">—</option>
                        @foreach ($categoryOptions as $id => $name)<option value="{{ $id }}" @selected(old('blog_category_id', $post->blog_category_id) == $id)>{{ $name }}</option>@endforeach
                    </select>
                    <input name="new_category" value="{{ old('new_category') }}" placeholder="or type a new category" aria-label="New category" style="margin-top:6px">
                </div>
                <div class="field">
                    <label for="blog_author_id">Author <small>(<a href="{{ route('admin.blog-authors.index') }}" class="link">manage authors</a>)</small></label>
                    <select id="blog_author_id" name="blog_author_id">
                        <option value="">— no author profile —</option>
                        @foreach ($authors as $a)<option value="{{ $a->id }}" @selected((int) old('blog_author_id', $post->blog_author_id) === $a->id)>{{ $a->name }}</option>@endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="tags">Tags <small>(comma separated; each gets an archive page)</small></label>
                    <input id="tags" name="tags" value="{{ old('tags', implode(', ', $post->tags ?? [])) }}">
                </div>
                <div class="form__actions form__actions--stack">
                    <button class="btn btn--primary btn--block" type="submit" name="publish" value="publish">{{ $status === 'draft' ? 'Publish' : 'Save' }}{{ $status === 'draft' ? ' (or schedule)' : '' }}</button>
                    <button class="btn btn--outline btn--block" type="submit" name="publish" value="draft">{{ $status === 'draft' ? 'Save draft' : 'Switch to draft' }}</button>
                </div>
            </section>

            <section class="card form">
                <h3 class="card__title">Featured image <small class="muted">(1200 × 630)</small></h3>
                @if ($post->image)<img src="{{ $post->imageUrl() }}" alt="" class="upload__preview" style="max-width:100%">@endif
                <input type="file" name="image" accept="image/png,image/jpeg,image/webp" aria-label="Post image">
                @if ($post->image)<label class="check"><input type="checkbox" name="remove_image" value="1"> Remove image</label>@endif
                <div class="field">
                    <label for="image_alt">Image description (alt text)</label>
                    <input id="image_alt" name="image_alt" value="{{ old('image_alt', $post->image_alt) }}">
                </div>
            </section>

            <section class="card form">
                <h3 class="card__title">SEO</h3>
                <div class="field">
                    <label for="slug">Address</label>
                    <input id="slug" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="auto from title">
                    <p class="field__hint">{{ url('/blog') }}/<strong>{{ $post->slug ?: 'your-post' }}</strong>. Changing it adds a 301 redirect automatically.</p>
                </div>
                @include('admin.partials.seo-panel', ['model' => $post, 'titleMax' => 120, 'previewUrl' => $post->exists ? $post->url() : url('/blog'), 'defaultTitle' => $post->title])
            </section>
        </aside>
    </form>

    @if ($post->exists)
        @foreach ($post->revisions as $rev)
            <form method="post" action="{{ route('admin.blog.restore', [$post, $rev]) }}" id="restore-{{ $rev->id }}" data-confirm="Restore this version? The current text is kept as a revision." hidden>@csrf</form>
        @endforeach
        <form method="post" action="{{ route('admin.blog.destroy', $post) }}" data-confirm="Delete this post permanently?" class="danger-zone">
            @csrf @method('delete')
            <button class="btn btn--danger btn--sm" type="submit"><x-icon name="trash" :size="14" /> Delete post</button>
        </form>
    @endif
@endsection
