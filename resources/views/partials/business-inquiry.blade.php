{{-- Business Inquiry pop-up from the menu bar (requirements 1.2): stored as "Business inquiry" leads. --}}
<dialog class="modal" id="business-inquiry" aria-labelledby="bi-title">
    <button type="button" class="modal__x" data-dialog-close aria-label="Close"><x-icon name="x" :size="20" /></button>
    <p class="modal__kicker">Business inquiry</p>
    <h2 id="bi-title" class="modal__title">Dealer, project &amp; bulk supply</h2>
    <p class="modal__lead">Tell us about your business. Our sales team replies with the dealer price list, project rates and samples.</p>
    <form method="post" action="{{ route('lead.business') }}" class="modal__form" data-ajax-form="business" novalidate>
        @csrf
        <x-form-guard />
        <x-contact-field id="bi-contact" />
        <div class="modal__grid">
            <div class="f">
                <label for="bi-name">Your name <em>(optional)</em></label>
                <input id="bi-name" name="name" maxlength="100" autocomplete="name">
            </div>
            <div class="f">
                <label for="bi-company">Company <em>(optional)</em></label>
                <input id="bi-company" name="company" maxlength="150" autocomplete="organization">
            </div>
            <div class="f">
                <label for="bi-type">You are a <em>(optional)</em></label>
                <select id="bi-type" name="business_type">
                    <option value="">Select…</option>
                    @foreach (\App\Http\Controllers\Site\LeadController::BUSINESS_TYPES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="f">
                <label for="bi-city">City <em>(optional)</em></label>
                <input id="bi-city" name="city" maxlength="100" autocomplete="address-level2">
            </div>
        </div>
        <div class="f">
            <label for="bi-msg">Requirement <em>(optional)</em></label>
            <textarea id="bi-msg" name="message" rows="3" maxlength="3000" placeholder="Designs, sizes, monthly quantity, project details…"></textarea>
        </div>
        <button class="btn btn--primary btn--block" type="submit" data-track="business_submit">Send business inquiry</button>
        <p class="form-done" data-form-done hidden role="status"></p>
        <p class="modal__fine">We only use your details to reply. <a href="{{ route('page', 'privacy-policy') }}" target="_blank">Privacy policy</a></p>
    </form>
</dialog>
