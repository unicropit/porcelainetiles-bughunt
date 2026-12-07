{{-- SEO panel (requirements 20.3). Needs $model; optional $titleMax, $previewUrl, $defaultTitle. --}}
@php
    $defaultTitle = $defaultTitle ?? '';
    $brandSuffix = $settings->get('seo_brand_suffix', '1') === '1' ? ' '.$settings->get('seo_separator', '|').' '.$settings->get('site_name') : '';
@endphp
<div class="seo-panel" data-seo-panel data-brand="{{ $brandSuffix }}">
    <div class="serp" aria-hidden="true">
        <span class="serp__url">{{ $previewUrl ?? url('/') }}</span>
        <span class="serp__title" data-serp-title>{{ ($model->meta_title ?: $defaultTitle).$brandSuffix }}</span>
        <span class="serp__desc" data-serp-desc>{{ $model->meta_description }}</span>
    </div>
    <div class="field">
        <label for="meta_title">SEO title <small data-count-for="meta_title">({{ mb_strlen((string) $model->meta_title) }} characters; about 50–60 incl. brand)</small></label>
        <input id="meta_title" name="meta_title" value="{{ old('meta_title', $model->meta_title) }}" maxlength="{{ $titleMax ?? 190 }}" placeholder="{{ $defaultTitle }}" data-serp-source="title">
        <p class="field__hint">Leave empty to use the template from Settings → SEO. The brand is added at the end automatically.</p>
    </div>
    <div class="field">
        <label for="meta_description">SEO description <small data-count-for="meta_description">({{ mb_strlen((string) $model->meta_description) }} characters; aim for 140–155)</small></label>
        <textarea id="meta_description" name="meta_description" rows="3" maxlength="300" data-serp-source="desc">{{ old('meta_description', $model->meta_description) }}</textarea>
    </div>
    <div class="field">
        <label for="focus_keyword">Focus keyword <small>(for the SEO checker)</small></label>
        <input id="focus_keyword" name="focus_keyword" value="{{ old('focus_keyword', $model->focus_keyword) }}" maxlength="120" placeholder="e.g. pgvt tiles 600x1200">
    </div>
    <div class="field">
        <label for="canonical_url">Canonical URL <small>(only if this content lives at another address)</small></label>
        <input id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $model->canonical_url) }}" placeholder="leave empty = this page">
    </div>
    <div class="field">
        <label for="og_image">Social share image <small>(1200 × 630 px; empty = main image or the default)</small></label>
        <div class="upload">
            @if ($model->og_image)<img src="{{ \App\Models\Product::assetUrl($model->og_image) }}" alt="" class="upload__preview">@else<span class="upload__empty">Default</span>@endif
            <div>
                <input id="og_image" type="file" name="og_image" accept="image/png,image/jpeg,image/webp">
                @if ($model->og_image)<label class="check"><input type="checkbox" name="remove_og_image" value="1"> Remove</label>@endif
            </div>
        </div>
    </div>
    <label class="check"><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $model->noindex))> Hide from search engines (noindex, left out of the sitemap)</label>
</div>
