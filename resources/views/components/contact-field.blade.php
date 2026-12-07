{{-- Single-entry identity field (requirements 2.1–2.2, 8.1): mobile number with a searchable country selector, or an email.
     The browser switches to "email" mode as soon as letters or @ are typed. See assets/js/site.js → contact fields. --}}
@props(['id', 'label' => 'Mobile number or email', 'required' => true, 'value' => '', 'placeholder' => 'Mobile number or email', 'hideLabel' => false, 'autofocus' => false])
@php
    $geo = \App\Support\GeoIp::locate(request());
    $country = old('country', isset(config('countries')[$geo['country']]) ? $geo['country'] : 'IN');
    [$countryName, $dial] = config('countries')[$country] ?? ['India', '91'];
    $flag = implode('', array_map(fn ($c) => mb_chr(0x1F1E6 + ord($c) - 65), str_split($country)));
    $value = old('contact', $value);
@endphp
<div {{ $attributes->merge(['class' => 'idf']) }} data-idf>
    <label for="{{ $id }}" class="{{ $hideLabel ? 'sr-only' : 'idf__label' }}">{{ $label }}@if ($required) <span aria-hidden="true">*</span>@endif</label>
    <div class="idf__row">
        <button type="button" class="idf__cc" data-idf-cc aria-haspopup="listbox" aria-expanded="false" aria-label="Country code: {{ $countryName }} +{{ $dial }}">
            <span class="idf__flag" data-idf-flag aria-hidden="true">{{ $flag }}</span><span data-idf-dial>+{{ $dial }}</span><x-icon name="chevron-down" :size="14" />
        </button>
        <input id="{{ $id }}" name="contact" type="text" value="{{ $value }}" @if ($required) required @endif maxlength="190"
               autocomplete="tel" inputmode="text" placeholder="{{ $placeholder }}" data-idf-input @if ($autofocus) autofocus @endif
               aria-describedby="{{ $id }}-err">
        <input type="hidden" name="country" value="{{ $country }}" data-idf-country>
    </div>
    <div class="idf__list" data-idf-list hidden>
        <input type="search" class="idf__search" placeholder="Search country or code, e.g. India or 91" aria-label="Search country" data-idf-search>
        <ul role="listbox" aria-label="Countries" data-idf-options></ul>
    </div>
    <p class="f__err" id="{{ $id }}-err" data-error-for="contact">{{ isset($errors) ? ($errors->first('contact') ?: $errors->first('phone')) : '' }}</p>
</div>
