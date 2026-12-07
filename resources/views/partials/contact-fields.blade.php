{{-- Shared customer fields. $full = show GST / address fields. --}}
@php($full = $full ?? true)
{{-- Single-entry identity first (requirements 8.1): mobile or email is all we need; the rest is optional. --}}
<x-contact-field id="f-contact" class="f f--full" />
<div class="form-grid">
    <div class="f">
        <label for="f-name">Your name <em>(optional)</em></label>
        <input id="f-name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name">
        <p class="f__err" data-error-for="name">@error('name'){{ $message }}@enderror</p>
    </div>
    <div class="f">
        <label for="f-company">Company / firm <em>(optional)</em></label>
        <input id="f-company" name="company" value="{{ old('company') }}" maxlength="150" autocomplete="organization">
    </div>
    @if ($full)
        <div class="f">
            <label for="f-city">City <em>(optional)</em></label>
            <input id="f-city" name="city" value="{{ old('city') }}" maxlength="100" autocomplete="address-level2">
        </div>
        <div class="f">
            <label for="f-state">State <em>(optional)</em></label>
            <input id="f-state" name="state" value="{{ old('state') }}" maxlength="100" autocomplete="address-level1" list="in-states">
        </div>
        <div class="f">
            <label for="f-pincode">Pincode <em>(optional)</em></label>
            <input id="f-pincode" name="pincode" value="{{ old('pincode') }}" inputmode="numeric" maxlength="6" autocomplete="postal-code">
            <p class="f__err" data-error-for="pincode">@error('pincode'){{ $message }}@enderror</p>
        </div>
        <div class="f">
            <label for="f-gst">GSTIN <small>(for dealers)</small></label>
            <input id="f-gst" name="gst_number" value="{{ old('gst_number') }}" maxlength="15" style="text-transform:uppercase">
            <p class="f__err" data-error-for="gst_number">@error('gst_number'){{ $message }}@enderror</p>
        </div>
        <datalist id="in-states">
            @foreach (['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Jammu and Kashmir','Ladakh','Puducherry','Chandigarh'] as $state)<option value="{{ $state }}">@endforeach
        </datalist>
    @endif
</div>
