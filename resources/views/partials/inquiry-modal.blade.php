{{-- Multi-step inquiry pop-up (requirements 12). App\Http\Controllers\Site\InquiryController + assets/js/site.js → inquiry. --}}
<dialog class="modal iq" id="inquiry" aria-labelledby="iq-title"
        data-start="{{ route('inquiry.start') }}" data-contact="{{ route('inquiry.contact') }}" data-step-url="{{ url('/inquiry') }}">
    @csrf
    <button type="button" class="modal__x" data-dialog-close aria-label="Close"><x-icon name="x" :size="20" /></button>
    <p class="modal__kicker">Inquiry · <span data-iq-product>this product</span></p>
    <div class="iq__progress" aria-hidden="true"><span data-iq-bar></span></div>
    <p class="iq__stepno" data-iq-stepno aria-live="polite">Step 1 of 4</p>

    <div class="iq__step" data-iq-step="loading" hidden><span class="qe__spinner" aria-hidden="true"></span><p>One moment…</p></div>

    <form class="iq__step modal__form" data-iq-step="1" novalidate>
        <x-form-guard />
        <h2 id="iq-title" class="modal__title">Get the best price</h2>
        <p class="modal__lead">Enter your mobile number or email. That's all we need — the rest is optional.</p>
        <x-contact-field id="iq-contact" />
        <button type="submit" class="btn btn--primary btn--block" data-track="inquiry_step1">Continue</button>
        <p class="modal__fine">We only use your details to reply to this inquiry. <a href="{{ route('page', 'privacy-policy') }}" target="_blank">Privacy policy</a></p>
    </form>

    <form class="iq__step modal__form" data-iq-step="2" novalidate hidden>
        <h2 class="modal__title">Your requirement</h2>
        <p class="modal__lead"><span data-iq-saved>Your inquiry is saved.</span> Tell us the quantity to get an exact quote.</p>
        <div class="modal__grid">
            <div class="f">
                <label for="iq-qty">Quantity</label>
                <div class="iq__qty"><input id="iq-qty" name="quantity" type="number" min="0" step="1" inputmode="numeric" placeholder="e.g. 500">
                    <select name="unit" aria-label="Unit">@foreach (\App\Http\Controllers\Site\InquiryController::UNITS as $unit)<option>{{ $unit }}</option>@endforeach</select></div>
            </div>
            <div class="f" data-iq-size-field>
                <label for="iq-size">Size</label>
                <select id="iq-size" name="size" data-iq-sizes><option value="">Not sure yet</option></select>
            </div>
        </div>
        <div class="f">
            <label for="iq-when">When do you need it?</label>
            <select id="iq-when" name="when"><option value="">Select…</option>@foreach (\App\Http\Controllers\Site\InquiryController::WHEN as $w)<option>{{ $w }}</option>@endforeach</select>
        </div>
        <div class="iq__btns"><button type="submit" class="btn btn--primary">Next</button><button type="button" class="btn btn--outline" data-iq-skip>Skip</button></div>
    </form>

    <form class="iq__step modal__form" data-iq-step="3" novalidate hidden>
        <h2 class="modal__title">Product details</h2>
        <p class="modal__lead">Any finish, customisation or questions about this product?</p>
        <div class="f"><label for="iq-finish">Finish / look you want</label><input id="iq-finish" name="finish" maxlength="150" placeholder="e.g. high gloss, matt, carving, wood look"></div>
        <div class="f"><label for="iq-custom">Changes or customisation</label><input id="iq-custom" name="customisation" maxlength="500" placeholder="e.g. thickness, private label, mixed container"></div>
        <div class="f"><label for="iq-msg">Message</label><textarea id="iq-msg" name="message" rows="3" maxlength="3000" placeholder="Project, room, or any question"></textarea></div>
        <div class="iq__btns"><button type="submit" class="btn btn--primary">Next</button><button type="button" class="btn btn--outline" data-iq-skip>Skip</button></div>
    </form>

    <form class="iq__step modal__form" data-iq-step="4" novalidate hidden>
        <h2 class="modal__title">A little about you</h2>
        <p class="modal__lead">Helps us send the right price list.</p>
        <div class="modal__grid">
            <div class="f"><label for="iq-name">Your name</label><input id="iq-name" name="name" maxlength="100" autocomplete="name"></div>
            <div class="f"><label for="iq-company">Company</label><input id="iq-company" name="company" maxlength="150" autocomplete="organization"></div>
            <div class="f"><label for="iq-btype">You are a</label>
                <select id="iq-btype" name="business_type"><option value="">Select…</option>@foreach (\App\Http\Controllers\Site\LeadController::BUSINESS_TYPES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
            </div>
            <div class="f"><label for="iq-city">Delivery city</label><input id="iq-city" name="city" maxlength="100" autocomplete="address-level2"></div>
        </div>
        <div class="iq__btns"><button type="submit" class="btn btn--primary">Send</button><button type="button" class="btn btn--outline" data-iq-skip>Skip</button></div>
    </form>

    <div class="iq__step" data-iq-step="done" hidden>
        <span class="qe__tick" aria-hidden="true"><x-icon name="check" :size="28" /></span>
        <h2 class="modal__title">Thank you!</h2>
        <p class="modal__lead" data-iq-thanks>Your inquiry is with our sales team. We'll contact you shortly with the price and availability.</p>
        <button type="button" class="btn btn--primary btn--block" data-dialog-close>Close</button>
    </div>
</dialog>
