@extends('layouts.admin')

@section('title', $banner->exists ? 'Edit banner' : 'New banner')

@section('content')
    <p class="back">
        @if ($banner->campaign_id)<a href="{{ route('admin.campaigns.edit', $banner->campaign_id) }}">← Back to the campaign</a>@else<a href="{{ route('admin.banners.index') }}">← All banners</a>@endif
    </p>

    <form method="post" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" enctype="multipart/form-data" class="card form">
        @csrf
        @if ($banner->exists) @method('put') @endif

        <div class="grid-2">
            <div class="field">
                <label for="campaign_id">Campaign</label>
                <select id="campaign_id" name="campaign_id">
                    <option value="">Default banner (no campaign)</option>
                    @foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected((int) old('campaign_id', $banner->campaign_id) === $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="eyebrow">Small line above the headline</label>
                <input id="eyebrow" name="eyebrow" value="{{ old('eyebrow', $banner->eyebrow) }}" maxlength="80" placeholder="Direct from our Morbi factory">
            </div>
        </div>
        <div class="field">
            <label for="headline">Headline</label>
            <input id="headline" name="headline" value="{{ old('headline', $banner->headline) }}" maxlength="160" required>
        </div>
        <div class="grid-2">
            <div class="field"><label for="text">Supporting text</label><textarea id="text" name="text" rows="2" maxlength="400">{{ old('text', $banner->text) }}</textarea></div>
            <div class="field"><label for="offer">Offer badge <small>(optional)</small></label><input id="offer" name="offer" value="{{ old('offer', $banner->offer) }}" maxlength="120" placeholder="Dealer price list 2026 available"></div>
        </div>
        <div class="grid-2">
            <div class="field"><label for="cta_label">Main button text</label><input id="cta_label" name="cta_label" value="{{ old('cta_label', $banner->cta_label) }}" maxlength="40" placeholder="Explore collections"></div>
            <div class="field"><label for="cta_url">Main button link</label><input id="cta_url" name="cta_url" value="{{ old('cta_url', $banner->cta_url) }}" placeholder="/products"></div>
        </div>
        <div class="grid-2">
            <div class="field"><label for="cta2_label">Second button text</label><input id="cta2_label" name="cta2_label" value="{{ old('cta2_label', $banner->cta2_label) }}" maxlength="40"></div>
            <div class="field"><label for="cta2_url">Second button link</label><input id="cta2_url" name="cta2_url" value="{{ old('cta2_url', $banner->cta2_url) }}" placeholder="/contact"></div>
        </div>

        <div class="grid-2">
            @foreach (['image_desktop' => 'Desktop image (min. 800 px wide, 1440 × 900 recommended)', 'image_mobile' => 'Phone image (optional)'] as $field => $label)
                <div class="field">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <div class="upload">
                        @if ($banner->{$field})<img src="{{ asset($banner->{$field}) }}" alt="" class="upload__preview">@else<span class="upload__empty">No image</span>@endif
                        <div>
                            <input id="{{ $field }}" type="file" name="{{ $field }}" accept="image/png,image/jpeg,image/webp">
                            @if ($banner->{$field})<label class="check"><input type="checkbox" name="remove_{{ $field }}" value="1"> Remove</label>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="grid-2">
            <div class="field"><label for="image_alt">Image description (alt text)</label><input id="image_alt" name="image_alt" value="{{ old('image_alt', $banner->image_alt) }}" maxlength="190"></div>
            <div class="field"><label for="video_url">Video instead of image <small>(YouTube, Vimeo or .mp4)</small></label><input id="video_url" name="video_url" value="{{ old('video_url', $banner->video_url) }}"></div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="product_ids">Feature products <small>(up to 2)</small></label>
                <select id="product_ids" name="product_ids[]" multiple size="5">
                    @foreach ($products as $p)<option value="{{ $p->id }}" @selected(in_array($p->id, array_map('intval', old('product_ids', (array) $banner->product_ids)), true))>{{ $p->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <div class="field">
                    <label for="theme">Style</label>
                    <select id="theme" name="theme"><option value="dark" @selected(old('theme', $banner->theme) === 'dark')>Charcoal background, white text</option><option value="light" @selected(old('theme', $banner->theme) === 'light')>White background, black text</option></select>
                </div>
                <div class="field"><label for="sort">Order</label><input id="sort" type="number" name="sort" value="{{ old('sort', $banner->sort) }}" min="0"></div>
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active))> Show this banner</label>
            </div>
        </div>

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">{{ $banner->exists ? 'Save banner' : 'Create banner' }}</button>
        </div>
    </form>

    @if ($banner->exists)
        <form method="post" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?')" class="danger-zone">
            @csrf @method('delete')
            <button class="btn btn--danger btn--sm" type="submit">Delete banner</button>
        </form>
    @endif
@endsection
