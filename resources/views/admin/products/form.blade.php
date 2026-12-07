@extends('layouts.admin')

@section('title', $product->exists ? 'Edit product' : 'Add product')

@section('content')
    @php
        $variants = old('variants', $product->exists ? $product->variants->map->only(['label', 'sku', 'moq'])->all() : []);
        $variants = array_values($variants) ?: [['label' => '', 'sku' => '', 'moq' => '']];
    @endphp

    <div class="toolbar">
        <p class="back"><a href="{{ route('admin.products.index') }}">← All products</a></p>
        @if ($product->exists && $product->is_active)
            <a href="{{ $product->url() }}" target="_blank" rel="noopener" class="btn btn--outline btn--sm">View on website <x-icon name="external" :size="14" /></a>
        @endif
    </div>

    <form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="product-form">
        @csrf
        @if ($product->exists) @method('put') @endif

        <div class="product-form__main">
            <section class="card form">
                <h3 class="card__title">Basics</h3>
                <div class="field">
                    <label for="name">Product name</label>
                    <input id="name" name="name" value="{{ old('name', $product->name) }}" required>
                    <p class="field__hint">Use the design name buyers search for (e.g. Statuario Bianco, Oak Natural Plank).</p>
                </div>
                <div class="field">
                    <label for="brand_name">Brand / trade name <small>(shown as "Brand: …" and found by search)</small></label>
                    <input id="brand_name" name="brand_name" value="{{ old('brand_name', $product->brand_name) }}" placeholder="e.g. Master 40" maxlength="120">
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Choose…</option>
                            @foreach ($categoryOptions as $id => $name)<option value="{{ $id }}" @selected(old('category_id', $product->category_id) == $id)>{{ $name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="form">Finish</label>
                        <select id="form" name="form">
                            <option value="">—</option>
                            @foreach (config('unicrop.product_forms') as $key => $label)<option value="{{ $key }}" @selected(old('form', $product->form) === $key)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="short_description">Short description <small>(shown under the title and in search results)</small></label>
                    <textarea id="short_description" name="short_description" rows="3" maxlength="600">{{ old('short_description', $product->short_description) }}</textarea>
                </div>
                <div class="field">
                    <label for="description">Full description (HTML)</label>
                    <textarea id="description" name="description" rows="10" class="mono">{{ old('description', $product->description) }}</textarea>
                    <p class="field__hint">Shown in the Overview tab. Use &lt;p&gt;, &lt;h3&gt;, &lt;ul&gt;&lt;li&gt; for structure.</p>
                </div>
            </section>

            <section class="card form">
                <h3 class="card__title">Technical details</h3>
                <div class="field">
                    <label for="composition">Technical specifications</label>
                    <textarea id="composition" name="composition" rows="4">{{ old('composition', $product->composition) }}</textarea>
                </div>
                <div class="field">
                    <label for="dosage">Installation &amp; care</label>
                    <textarea id="dosage" name="dosage" rows="4">{{ old('dosage', $product->dosage) }}</textarea>
                </div>
                <div class="field">
                    <label for="crops">Applications <small>(comma separated, used for the Application filter)</small></label>
                    <input id="crops" name="crops" value="{{ old('crops', $product->crops) }}" placeholder="Living room, Bedroom, Kitchen, Hotel">
                </div>
            </section>

            <section class="card form">
                <h3 class="card__title">FAQs</h3>
                <p class="field__hint">Common buyer questions. Shown on the product page and to Google as FAQ results.</p>
                @php($faqs = array_values(old('faqs', $product->faqs ?? [])) ?: [['q' => '', 'a' => '']])
                <div class="faq-rows" data-faq-rows>
                    @foreach ($faqs as $i => $faq)
                        <div class="faq-row" data-faq-row>
                            <input name="faqs[{{ $i }}][q]" value="{{ $faq['q'] ?? '' }}" placeholder="Question, e.g. Can it be mixed with fertilizers?" aria-label="Question">
                            <textarea name="faqs[{{ $i }}][a]" rows="2" placeholder="Answer" aria-label="Answer">{{ $faq['a'] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn--outline btn--sm" data-faq-add><x-icon name="plus" :size="14" /> Add question</button>
            </section>

            <section class="card form">
                <h3 class="card__title">Product page sections</h3>
                <p class="field__hint">The long product page: key figures, benefits, installation steps, coverage and downloads. Empty fields and sections are simply not shown.</p>
                <input type="hidden" name="sections_form" value="1">
                @php($sec = old('sections', (array) $product->sections))
                @foreach (\App\Support\ProductSections::schema() as $groupKey => $group)
                    <details class="sec-group" @if ($errors->has('sections.*')) open @endif>
                        <summary>{{ $group['label'] }} <span class="muted">({{ collect($group['fields'])->keys()->filter(fn ($k) => filled($sec[$k] ?? null))->count() }} filled)</span></summary>
                        @if (! empty($group['hint']))<p class="field__hint">{{ $group['hint'] }}</p>@endif
                        <div class="sec-fields">
                            @foreach ($group['fields'] as $key => $field)
                                <div class="field {{ $field['type'] === 'textarea' ? 'field--wide' : '' }}">
                                    <label for="sec-{{ $key }}">{{ $field['label'] }}</label>
                                    @if ($field['type'] === 'image')
                                        @php($current = $product->sections[$key] ?? null)
                                        @if ($current && ! str_starts_with($current, 'remote:'))
                                            <img src="{{ \App\Models\Product::assetUrl($current) }}" alt="" class="upload__preview">
                                            <label class="check"><input type="checkbox" name="remove_section_images[]" value="{{ $key }}"> Remove</label>
                                        @elseif ($current)
                                            <p class="field__hint">Waiting to be downloaded from the old website (System &amp; updates → Import old website content).</p>
                                        @endif
                                        <input id="sec-{{ $key }}" type="file" name="section_images[{{ $key }}]" accept="image/png,image/jpeg,image/webp">
                                    @elseif ($field['type'] === 'textarea')
                                        <textarea id="sec-{{ $key }}" name="sections[{{ $key }}]" rows="3">{{ $sec[$key] ?? '' }}</textarea>
                                    @else
                                        <input id="sec-{{ $key }}" name="sections[{{ $key }}]" value="{{ $sec[$key] ?? '' }}" @if ($field['type'] === 'url') type="url" placeholder="https://" @endif>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </section>

            <section class="card form">
                <h3 class="card__title">Sizes</h3>
                <p class="field__hint">Buyers pick one of these on the product page and it is used for the Size filter. Use the same format everywhere, e.g. "600 × 1200 mm".</p>
                <div class="rows" data-rows>
                    <div class="rows__head"><span>Size</span><span>SKU</span><span>MOQ</span><span></span></div>
                    @foreach ($variants as $i => $variant)
                        <div class="rows__row" data-row>
                            <input name="variants[{{ $i }}][label]" value="{{ $variant['label'] ?? '' }}" placeholder="e.g. 600 × 1200 mm" aria-label="Size">
                            <input name="variants[{{ $i }}][sku]" value="{{ $variant['sku'] ?? '' }}" placeholder="optional" aria-label="SKU">
                            <input name="variants[{{ $i }}][moq]" value="{{ $variant['moq'] ?? '' }}" placeholder="e.g. 100 bottles" aria-label="Minimum order quantity">
                            <button type="button" class="btn btn--ghost btn--sm" data-row-remove aria-label="Remove size"><x-icon name="x" :size="14" /></button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn--outline btn--sm" data-row-add><x-icon name="plus" :size="14" /> Add size</button>
            </section>

            <section class="card form">
                <h3 class="card__title">Photos &amp; video</h3>
                <div class="field">
                    <label for="video_url">Video <small>(YouTube, Vimeo or .mp4 link — shown in the gallery)</small></label>
                    <input id="video_url" name="video_url" value="{{ old('video_url', $product->video_url) }}" placeholder="https://www.youtube.com/watch?v=…">
                </div>
                <div class="field">
                    <label for="image">Main photo <small>(square works best, max 3 MB)</small></label>
                    <div class="upload">
                        @if ($product->image)<img src="{{ $product->imageUrl() }}" alt="" class="upload__preview upload__preview--sq">@else<span class="upload__empty">No photo</span>@endif
                        <div>
                            <input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp">
                            @if ($product->image)<label class="check"><input type="checkbox" name="remove_image" value="1"> Remove main photo</label>@endif
                        </div>
                    </div>
                </div>
                <div class="field">
                    <label for="gallery">More photos <small>(select several at once)</small></label>
                    @if ($product->exists && $product->images->isNotEmpty())
                        <div class="gallery-admin">
                            @foreach ($product->images as $image)
                                <label class="gallery-admin__item">
                                    <img src="{{ \App\Models\Product::assetUrl($image->path) }}" alt="">
                                    <span class="check"><input type="checkbox" name="remove_images[]" value="{{ $image->id }}"> Remove</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <input id="gallery" type="file" name="gallery[]" accept="image/png,image/jpeg,image/webp" multiple>
                </div>
            </section>

            <section class="card form">
                <h3 class="card__title">Downloads</h3>
                <p class="field__hint">Technical data sheets, labels, MSDS — PDF only, max 10 MB each.</p>
                @if ($product->exists && $product->documents->isNotEmpty())
                    <ul class="doc-admin">
                        @foreach ($product->documents as $doc)
                            <li>
                                <a href="{{ $doc->url() }}" target="_blank" rel="noopener" class="link">{{ $doc->title }}</a>
                                <span class="muted">{{ $doc->typeLabel() }}</span>
                                <label class="check"><input type="checkbox" name="remove_documents[]" value="{{ $doc->id }}"> Remove</label>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @for ($i = 0; $i < 2; $i++)
                    <div class="doc-row">
                        <input name="documents[{{ $i }}][title]" placeholder="Title (optional)" aria-label="Document title">
                        <select name="documents[{{ $i }}][type]" aria-label="Document type">
                            @foreach (config('unicrop.document_types') as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                        </select>
                        <input type="file" name="documents[{{ $i }}][file]" accept="application/pdf" aria-label="PDF file">
                    </div>
                @endfor
            </section>
        </div>

        <aside class="product-form__side">
            <section class="card form">
                <h3 class="card__title">Visibility</h3>
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Visible on the website</label>
                <label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> Featured (small boost in recommendations)</label>
                <label class="check"><input type="checkbox" name="exclude_from_recommendations" value="1" @checked(old('exclude_from_recommendations', $product->exclude_from_recommendations))> Never show in "Most inquired", "Trending" or "Recommended"</label>
                <div class="field">
                    <label for="pin_position">Pin to position <small>(1 = first on the home page and shop; empty = automatic)</small></label>
                    <input id="pin_position" type="number" name="pin_position" value="{{ old('pin_position', $product->pin_position) }}" min="1" max="100">
                </div>
                @if ($product->exists && ($product->rec_reasons || $product->inquiries_30d || $product->views_30d))
                    <div class="rec-why">
                        <p><strong>Why it's recommended</strong> <span class="muted">(score {{ (float) $product->rec_score }})</span></p>
                        <ul>@foreach ((array) $product->rec_reasons as $reason)<li>{{ $reason }}</li>@endforeach</ul>
                        <p class="muted">{{ $product->inquiries_30d }} inquiries · {{ $product->views_30d }} views in 30 days</p>
                    </div>
                @endif
                @if ($product->exists && $product->missing())
                    <p class="field__hint is-over">Still missing: {{ implode(', ', $product->missing()) }}.</p>
                @endif
                <div class="field">
                    <label for="sort">Order in category</label>
                    <input id="sort" type="number" name="sort" value="{{ old('sort', $product->sort ?? 0) }}" min="0">
                </div>
                <button class="btn btn--primary btn--block" type="submit">{{ $product->exists ? 'Save product' : 'Create product' }}</button>
            </section>

            <section class="card form">
                <h3 class="card__title">Buying info</h3>
                <div class="field">
                    <label for="price_note">Price text</label>
                    <input id="price_note" name="price_note" value="{{ old('price_note', $product->price_note) }}" placeholder="{{ $settings->get('default_price_note') }}">
                </div>
                <div class="field">
                    <label for="moq">Minimum order <small>(if no sizes)</small></label>
                    <input id="moq" name="moq" value="{{ old('moq', $product->moq) }}" placeholder="e.g. 50 kg">
                </div>
                <div class="field">
                    <label for="sku">SKU / code</label>
                    <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}">
                </div>
            </section>

            <section class="card form">
                <h3 class="card__title">SEO</h3>
                <div class="field">
                    <label for="slug">URL slug</label>
                    <input id="slug" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="auto from name">
                    @if ($product->legacy_slug && $product->legacy_slug !== $product->slug)
                        <p class="field__hint">Old address /product/{{ $product->legacy_slug }} redirects here.</p>
                    @endif
                </div>
                @include('admin.partials.seo-panel', ['model' => $product, 'previewUrl' => $product->exists ? $product->url() : url('/products'), 'defaultTitle' => $product->exists ? \App\Support\Seo::template('product', 'title', ['name' => $product->name, 'category' => $product->category?->name]) : ''])
            </section>
        </aside>
    </form>

    @if ($product->exists)
        <form method="post" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Delete {{ $product->name }} permanently?" class="danger-zone">
            @csrf @method('delete')
            <button class="btn btn--danger btn--sm" type="submit"><x-icon name="trash" :size="14" /> Delete product</button>
        </form>
    @endif

    <script>
        (function () {
            var rows = document.querySelector('[data-rows]');
            var next = rows.querySelectorAll('[data-row]').length;
            document.querySelector('[data-row-add]').addEventListener('click', function () {
                var row = rows.querySelector('[data-row]').cloneNode(true);
                row.querySelectorAll('input').forEach(function (input) {
                    input.value = '';
                    input.name = input.name.replace(/variants\[\d+\]/, 'variants[' + next + ']');
                });
                next++;
                rows.appendChild(row);
                row.querySelector('input').focus();
            });
            var faqRows = document.querySelector('[data-faq-rows]');
            var faqNext = faqRows.querySelectorAll('[data-faq-row]').length;
            document.querySelector('[data-faq-add]').addEventListener('click', function () {
                var row = faqRows.querySelector('[data-faq-row]').cloneNode(true);
                row.querySelectorAll('input, textarea').forEach(function (el) {
                    el.value = '';
                    el.name = el.name.replace(/faqs\[\d+\]/, 'faqs[' + faqNext + ']');
                });
                faqNext++;
                faqRows.appendChild(row);
                row.querySelector('input').focus();
            });
            rows.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-row-remove]');
                if (!btn) return;
                var all = rows.querySelectorAll('[data-row]');
                var row = btn.closest('[data-row]');
                if (all.length > 1) row.remove(); else row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
            });
        })();
    </script>
@endsection
