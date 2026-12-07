{{-- Tile requirement calculator (requirements 14.6): room size or area → tiles and boxes with wastage.
     $sendable: show "Send as inquiry" (customer dashboard). $product: preselect a product's sizes. --}}
@php
    $boxes = config('tiles.boxes');
    $products = $products ?? collect();
    $product = $product ?? null;
    $sizesFor = $product ? $product->variants->pluck('label')->filter(fn ($l) => isset($boxes[$l]))->values()->all() : [];
@endphp
<form class="calc" data-calc data-boxes='@json($boxes)' @if ($sendable ?? false) method="post" action="{{ route('account.calculator.inquiry') }}" @else onsubmit="return false" @endif>
    @csrf
    <div class="calc__grid">
        <fieldset class="calc__block">
            <legend>1. Area to cover</legend>
            <div class="seg" role="radiogroup" aria-label="How do you know the area?">
                <label class="seg__opt"><input type="radio" name="mode" value="room" checked data-calc-mode><span>Room size</span></label>
                <label class="seg__opt"><input type="radio" name="mode" value="area" data-calc-mode><span>Total area</span></label>
            </div>
            <div class="calc__row" data-calc-room>
                <div class="f"><label for="calc-l">Length</label><input id="calc-l" type="number" min="0" step="0.01" inputmode="decimal" value="12" data-calc-input="length"></div>
                <div class="f"><label for="calc-w">Width</label><input id="calc-w" type="number" min="0" step="0.01" inputmode="decimal" value="10" data-calc-input="width"></div>
            </div>
            <div class="calc__row" data-calc-area hidden>
                <div class="f"><label for="calc-a">Area</label><input id="calc-a" type="number" min="0" step="0.01" inputmode="decimal" value="120" data-calc-input="area"></div>
            </div>
            <div class="f">
                <label for="calc-unit">Unit</label>
                <select id="calc-unit" data-calc-input="unit"><option value="ft">Feet (ft / sq ft)</option><option value="m">Metres (m / sq m)</option></select>
            </div>
        </fieldset>
        <fieldset class="calc__block">
            <legend>2. Tile</legend>
            @if ($products->isNotEmpty())
                <div class="f">
                    <label for="calc-product">Design <em>(optional)</em></label>
                    <select id="calc-product" name="product_id" data-calc-product>
                        <option value="">Any design</option>
                        @foreach ($products as $p)<option value="{{ $p->id }}" data-sizes='@json($p->variants->pluck('label'))'>{{ $p->name }}</option>@endforeach
                    </select>
                </div>
            @elseif ($product)
                <input type="hidden" name="product_id" value="{{ $product->id }}">
            @endif
            <div class="f">
                <label for="calc-size">Tile size</label>
                <select id="calc-size" name="size" data-calc-input="size">
                    @foreach ($boxes as $label => $box)
                        @continue($sizesFor && ! in_array($label, $sizesFor, true))
                        <option value="{{ $label }}" @selected($label === ($sizesFor[0] ?? '600 × 1200 mm'))>{{ $label }} · {{ $box['pcs'] }} per box ({{ rtrim(rtrim(number_format($box['sqm'], 2), '0'), '.') }} sq m)</option>
                    @endforeach
                </select>
            </div>
            <div class="f">
                <label for="calc-waste">Extra for cutting &amp; breakage</label>
                <select id="calc-waste" name="wastage" data-calc-input="wastage">
                    <option value="5">5% — simple rectangular room</option>
                    <option value="10" selected>10% — normal (recommended)</option>
                    <option value="15">15% — many corners / diagonal layout</option>
                    <option value="0">0% — exact area</option>
                </select>
            </div>
        </fieldset>
    </div>

    <div class="calc__result" aria-live="polite">
        <div><span>Area</span><strong data-calc-out="area">–</strong></div>
        <div><span>Tiles needed</span><strong data-calc-out="tiles">–</strong></div>
        <div class="calc__main"><span>Boxes to order</span><strong data-calc-out="boxes">–</strong></div>
        <div><span>You'll receive</span><strong data-calc-out="order">–</strong></div>
    </div>
    <input type="hidden" name="area_sqm" data-calc-hidden="area_sqm">
    <input type="hidden" name="boxes" data-calc-hidden="boxes">
    <p class="muted calc__note">Buy the full quantity from one batch so shade and size match. Keep 2–3 spare tiles for future repairs.</p>

    @if ($sendable ?? false)
        <div class="f"><label for="calc-msg">Note for our team <em>(optional)</em></label><textarea id="calc-msg" name="message" rows="2" maxlength="1000" placeholder="Room, delivery city, when you need it…"></textarea></div>
        <button class="btn btn--primary" type="submit">Send as inquiry</button>
    @endif
</form>
