@extends('layouts.admin')

@section('title', $city->exists ? 'Edit '.$city->name : 'Add city')

@section('content')
    @php
        $faqs = array_pad(array_values(old('faqs', $city->faqList())), max(count($city->faqList()) + 1, 3), ['q' => '', 'a' => '']);
        $nearby = old('nearby', (array) $city->nearby);
    @endphp
    <p class="back"><a href="{{ route('admin.cities.index') }}">← All cities</a></p>
    <form method="post" action="{{ $city->exists ? route('admin.cities.update', $city) : route('admin.cities.store') }}" enctype="multipart/form-data" class="card form">
        @csrf
        @if ($city->exists) @method('put') @endif
        <div class="grid-2">
            <div class="field"><label for="name">City</label><input id="name" name="name" value="{{ old('name', $city->name) }}" required maxlength="100"></div>
            <div class="field"><label for="slug">Address part <small>(…-supplier-in-<strong>this</strong>)</small></label><input id="slug" name="slug" value="{{ old('slug', $city->slug) }}" placeholder="auto from name"></div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="state">State</label>
                <select id="state" name="state"><option value="">—</option>@foreach (config('tiles.indian_states') as $s)<option value="{{ $s }}" @selected(old('state', $city->state) === $s)>{{ $s }}</option>@endforeach</select>
            </div>
            <div class="field"><label for="delivery_time">Delivery time from Morbi</label><input id="delivery_time" name="delivery_time" value="{{ old('delivery_time', $city->delivery_time) }}" maxlength="60" placeholder="2–3 days"></div>
        </div>
        <div class="grid-2">
            <div class="field"><label for="phone">Local phone <small>(optional; else the main number)</small></label><input id="phone" name="phone" value="{{ old('phone', $city->phone) }}" maxlength="30"></div>
            <div class="field"><label for="areas">Areas served <small>(comma separated)</small></label><input id="areas" name="areas" value="{{ old('areas', $city->areas) }}" maxlength="500" placeholder="SG Highway, Bopal, Sanand"></div>
        </div>
        <div class="field">
            <label for="nearby">Nearby cities <small>(linked from its pages)</small></label>
            <select id="nearby" name="nearby[]" multiple size="6">@foreach ($others as $slug => $name)<option value="{{ $slug }}" @selected(in_array($slug, $nearby, true))>{{ $name }}</option>@endforeach</select>
        </div>
        <div class="field"><label for="intro">Own intro for this city <small>(optional; replaces the template intro — makes the pages more unique)</small></label><textarea id="intro" name="intro" rows="3" maxlength="1000">{{ old('intro', $city->intro) }}</textarea></div>
        <fieldset class="fieldset">
            <legend>Local FAQs <small class="muted">(added to every collection page of this city)</small></legend>
            @foreach ($faqs as $i => $f)
                <div class="faq-row">
                    <input name="faqs[{{ $i }}][q]" value="{{ $f['q'] ?? '' }}" placeholder="Question" maxlength="300" aria-label="Question {{ $i + 1 }}">
                    <textarea name="faqs[{{ $i }}][a]" rows="2" placeholder="Answer" maxlength="1500" aria-label="Answer {{ $i + 1 }}">{{ $f['a'] ?? '' }}</textarea>
                </div>
            @endforeach
        </fieldset>
        <div class="field">
            <label for="image">Image <small>(optional; used for sharing)</small></label>
            <div class="upload">
                @if ($city->image)<img src="{{ $city->imageUrl() }}" alt="" class="upload__preview">@else<span class="upload__empty">None</span>@endif
                <div><input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp">@if ($city->image)<label class="check"><input type="checkbox" name="remove_image" value="1"> Remove</label>@endif</div>
            </div>
        </div>
        <div class="checks">
            <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $city->is_active))> Pages are live</label>
            <label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $city->is_featured))> Show in the footer</label>
            <label class="check"><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $city->noindex))> Hide from search engines (noindex)</label>
        </div>
        <div class="field"><label for="sort">Order</label><input id="sort" type="number" name="sort" value="{{ old('sort', $city->sort) }}" min="0"></div>
        <div class="form__actions"><button class="btn btn--primary" type="submit">Save city</button></div>
    </form>
    @if ($city->exists)
        @if (! empty($templates))
            <p class="muted">Pages: @foreach ($templates as $t)<a href="{{ $city->pageUrl($t) }}" target="_blank" rel="noopener" class="link">{{ $t->keyword }}</a>@if (! $loop->last) · @endif @endforeach</p>
        @endif
        <form method="post" action="{{ route('admin.cities.destroy', $city) }}" data-confirm="Delete {{ $city->name }} and all its pages?" class="danger-zone">
            @csrf @method('delete')
            <button class="btn btn--danger btn--sm" type="submit">Delete city</button>
        </form>
    @endif
@endsection
