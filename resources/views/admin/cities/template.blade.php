@extends('layouts.admin')

@section('title', 'City template: '.$template->keyword)

@section('content')
    @php
        $intros = array_pad(array_values(old('intros', (array) $template->intros)), max(count((array) $template->intros) + 1, 3), '');
        $bodies = array_pad(array_values(old('bodies', (array) $template->bodies)), max(count((array) $template->bodies), 3), '');
        $faqs = array_pad(array_values(old('faqs', (array) $template->faqs)), count((array) $template->faqs) + 2, ['q' => '', 'a' => '']);
    @endphp
    <p class="back"><a href="{{ route('admin.cities.index') }}">← City pages</a></p>
    <form method="post" action="{{ route('admin.cities.template.update', $template) }}" class="card form">
        @csrf @method('put')
        <p class="muted">Placeholders: <code>{city}</code> <code>{state}</code> <code>{keyword}</code> <code>{category}</code> <code>{delivery}</code> <code>{brand}</code>. Each city gets one intro and one text, picked by the city so neighbouring cities read differently. Write at least 3 of each.@if ($sample) Example: <a href="{{ $sample->pageUrl($template) }}" target="_blank" rel="noopener" class="link">{{ $sample->name }}</a>@endif</p>
        <div class="grid-2">
            <div class="field"><label for="keyword">Keyword <small>(shown in headings)</small></label><input id="keyword" name="keyword" value="{{ old('keyword', $template->keyword) }}" required maxlength="80"></div>
            <div class="field"><label for="slug">Address <small>(/<strong>this</strong>-supplier-in-city; changing it adds 301s)</small></label><input id="slug" name="slug" value="{{ old('slug', $template->slug) }}" required maxlength="80"></div>
        </div>
        <div class="field"><label for="h1">Heading (H1)</label><input id="h1" name="h1" value="{{ old('h1', $template->h1) }}" maxlength="190" placeholder="{keyword} Supplier in {city}"></div>
        <div class="grid-2">
            <div class="field"><label for="meta_title">SEO title <small>(empty = Settings → SEO template)</small></label><input id="meta_title" name="meta_title" value="{{ old('meta_title', $template->meta_title) }}" maxlength="190"></div>
            <div class="field"><label for="meta_description">SEO description</label><input id="meta_description" name="meta_description" value="{{ old('meta_description', $template->meta_description) }}" maxlength="300"></div>
        </div>
        <fieldset class="fieldset">
            <legend>Intro variants</legend>
            @foreach ($intros as $i => $intro)<textarea name="intros[]" rows="2" maxlength="600" aria-label="Intro {{ $i + 1 }}" style="margin-bottom:8px">{{ $intro }}</textarea>@endforeach
        </fieldset>
        <fieldset class="fieldset">
            <legend>Text variants (HTML)</legend>
            @foreach ($bodies as $i => $body)<textarea name="bodies[]" rows="8" maxlength="20000" class="mono" aria-label="Text {{ $i + 1 }}" style="margin-bottom:8px">{{ $body }}</textarea>@endforeach
        </fieldset>
        <fieldset class="fieldset">
            <legend>FAQs</legend>
            @foreach ($faqs as $i => $f)
                <div class="faq-row">
                    <input name="faqs[{{ $i }}][q]" value="{{ $f['q'] ?? '' }}" placeholder="Question" maxlength="300" aria-label="Question {{ $i + 1 }}">
                    <textarea name="faqs[{{ $i }}][a]" rows="2" placeholder="Answer" maxlength="1500" aria-label="Answer {{ $i + 1 }}">{{ $f['a'] ?? '' }}</textarea>
                </div>
            @endforeach
        </fieldset>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $template->is_active))> City pages for this collection are live</label>
        <div class="form__actions"><button class="btn btn--primary" type="submit">Save template</button></div>
    </form>
@endsection
