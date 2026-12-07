{{-- Callback Request pop-up, anchored below the menu-bar button (requirements 1.2–1.3). --}}
<div class="cbp" id="callback-pop" role="dialog" aria-label="Request a callback" hidden data-callback-pop>
    <button type="button" class="cbp__x" aria-label="Close" data-callback-close><x-icon name="x" :size="18" /></button>
    <p class="cbp__title">Get a call back</p>
    <p class="cbp__lead">Leave your number — our sales team will call you about designs, prices, samples or dealership.</p>
    <form method="post" action="{{ route('lead.callback') }}" class="cbp__form" data-ajax-form="callback" novalidate>
        @csrf
        <x-form-guard />
        <x-contact-field id="cbp-contact" label="Mobile number or email" />
        <div class="f">
            <label for="cbp-name">Name <em>(optional)</em></label>
            <input id="cbp-name" name="name" maxlength="100" autocomplete="name">
        </div>
        <div class="f">
            <label for="cbp-time">Best time to call <em>(optional)</em></label>
            <select id="cbp-time" name="preferred_time">
                @foreach (['Any time', 'Morning (9–12)', 'Afternoon (12–4)', 'Evening (4–7)'] as $slot)<option>{{ $slot }}</option>@endforeach
            </select>
        </div>
        <button class="btn btn--primary btn--block" type="submit" data-track="callback_submit">Request a call back</button>
        <p class="form-done" data-form-done hidden role="status"></p>
    </form>
</div>
