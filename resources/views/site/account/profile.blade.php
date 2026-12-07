@extends('site.account.layout')

@section('title', 'Profile — '.$settings->get('site_name'))

@section('account')
    <h1 class="acct__title">Profile &amp; contact details</h1>
    <div class="progress" role="progressbar" aria-valuenow="{{ $customer->completion() }}" aria-valuemin="0" aria-valuemax="100" aria-label="Profile complete"><span style="width: {{ $customer->completion() }}%"></span></div>
    <p class="muted">Profile {{ $customer->completion() }}% complete. A complete profile gets you faster, more accurate quotes.</p>

    <section class="acct-card">
        <h2>Your details</h2>
        <form method="post" action="{{ route('account.profile.update') }}" class="acct-form">
            @csrf
            @method('put')
            <div class="acct-form__grid">
                @foreach (['name' => 'Name', 'company' => 'Company / showroom', 'gst_number' => 'GSTIN', 'city' => 'City', 'state' => 'State', 'pincode' => 'Pincode'] as $field => $label)
                    <div class="f">
                        <label for="p-{{ $field }}">{{ $label }}</label>
                        <input id="p-{{ $field }}" name="{{ $field }}" value="{{ old($field, $customer->{$field}) }}" maxlength="150">
                        @error($field)<p class="f__err">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <button class="btn btn--primary" type="submit">Save profile</button>
        </form>
    </section>

    <section class="acct-card">
        <h2>Mobile &amp; email</h2>
        <dl class="acct-dl">
            <div><dt>Mobile</dt><dd>{{ $customer->phone ?: '—' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $customer->email ?: '—' }}</dd></div>
        </dl>
        @if ($pending)
            <form method="post" action="{{ route('account.profile.contact.confirm') }}" class="acct-form">
                @csrf
                <p>Enter the code we sent to {{ $pending['sent_to'] }} to confirm <strong>{{ $pending['value'] }}</strong>.</p>
                <div class="f"><label for="cc-code">Code</label><input id="cc-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required>@error('code')<p class="f__err">{{ $message }}</p>@enderror</div>
                <button class="btn btn--primary" type="submit">Confirm change</button>
            </form>
        @else
            <form method="post" action="{{ route('account.profile.contact') }}" class="acct-form">
                @csrf
                <x-contact-field id="cc-contact" label="Add or change your mobile number or email" />
                <button class="btn btn--outline" type="submit">Send confirmation code</button>
                <p class="muted">We confirm every change with a one-time code, and update your existing account — nothing is duplicated.</p>
            </form>
        @endif
    </section>
@endsection
