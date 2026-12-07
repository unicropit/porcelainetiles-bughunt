@extends('layouts.admin')

@section('title', $quotation->exists ? 'Edit '.$quotation->number : 'New quotation')

@section('content')
    @php($lines = array_values(old('lines', $lines)))
    <p class="back"><a href="{{ $quotation->exists ? route('admin.quotations.show', $quotation) : ($quotation->lead_id ? route('admin.leads.show', $quotation->lead_id) : route('admin.quotations.index')) }}">← Back</a></p>

    <form method="post" action="{{ $quotation->exists ? route('admin.quotations.update', $quotation) : route('admin.quotations.store') }}" class="quote-form" data-quote-form data-default-gst="{{ $defaultGst }}">
        @csrf
        @if ($quotation->exists) @method('put') @endif
        <input type="hidden" name="lead_id" value="{{ old('lead_id', $quotation->lead_id) }}">

        <section class="card form">
            <h3 class="card__title">Customer</h3>
            <div class="grid-2">
                <div class="field"><label for="customer_name">Name</label><input id="customer_name" name="customer_name" value="{{ old('customer_name', $quotation->customer_name) }}" required></div>
                <div class="field"><label for="customer_company">Company</label><input id="customer_company" name="customer_company" value="{{ old('customer_company', $quotation->customer_company) }}"></div>
                <div class="field"><label for="customer_phone">Phone</label><input id="customer_phone" name="customer_phone" value="{{ old('customer_phone', $quotation->customer_phone) }}"></div>
                <div class="field"><label for="customer_email">Email</label><input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email', $quotation->customer_email) }}"></div>
                <div class="field"><label for="customer_gst">GSTIN</label><input id="customer_gst" name="customer_gst" value="{{ old('customer_gst', $quotation->customer_gst) }}" maxlength="15"></div>
                <div class="field"><label for="valid_until">Valid until</label><input id="valid_until" type="date" name="valid_until" value="{{ old('valid_until', $quotation->valid_until?->toDateString()) }}"></div>
            </div>
            <div class="field"><label for="customer_address">Address</label><textarea id="customer_address" name="customer_address" rows="2">{{ old('customer_address', $quotation->customer_address) }}</textarea></div>
        </section>

        <section class="card form">
            <h3 class="card__title">Items</h3>
            <datalist id="product-names">@foreach ($products as $id => $name)<option value="{{ $name }}" data-id="{{ $id }}">@endforeach</datalist>
            <div class="qlines" data-lines>
                <div class="qlines__head"><span>Item</span><span>Pack</span><span>HSN</span><span>Qty</span><span>Unit</span><span>Rate (₹)</span><span>GST %</span><span class="num">Amount</span><span></span></div>
                @foreach ($lines as $i => $line)
                    <div class="qlines__row" data-line>
                        <input type="hidden" name="lines[{{ $i }}][product_id]" value="{{ $line['product_id'] ?? '' }}" data-product-id>
                        <input name="lines[{{ $i }}][description]" value="{{ $line['description'] ?? '' }}" placeholder="Product or service" list="product-names" aria-label="Item" data-description>
                        <input name="lines[{{ $i }}][pack]" value="{{ $line['pack'] ?? '' }}" placeholder="e.g. 1 L" aria-label="Pack">
                        <input name="lines[{{ $i }}][hsn]" value="{{ $line['hsn'] ?? '' }}" aria-label="HSN code">
                        <input name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" inputmode="decimal" aria-label="Quantity" data-qty>
                        <input name="lines[{{ $i }}][unit]" value="{{ $line['unit'] ?? 'nos' }}" aria-label="Unit">
                        <input name="lines[{{ $i }}][unit_price]" value="{{ $line['unit_price'] ?? '' }}" inputmode="decimal" placeholder="0.00" aria-label="Rate" data-price>
                        <input name="lines[{{ $i }}][gst_percent]" value="{{ $line['gst_percent'] ?? $defaultGst }}" inputmode="decimal" aria-label="GST percent" data-gst>
                        <span class="num" data-amount>—</span>
                        <button type="button" class="btn btn--ghost btn--sm" data-line-remove aria-label="Remove item"><x-icon name="x" :size="14" /></button>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn--outline btn--sm" data-line-add><x-icon name="plus" :size="14" /> Add item</button>

            <div class="qsum">
                <div class="grid-2">
                    <div class="field"><label for="discount">Discount (₹)</label><input id="discount" name="discount" value="{{ old('discount', $quotation->discount ?: '') }}" inputmode="decimal" data-discount></div>
                    <div class="field"><label for="shipping">Freight / shipping (₹)</label><input id="shipping" name="shipping" value="{{ old('shipping', $quotation->shipping ?: '') }}" inputmode="decimal" data-shipping></div>
                </div>
                <dl class="qsum__totals">
                    <dt>Subtotal</dt><dd data-subtotal>—</dd>
                    <dt>GST</dt><dd data-tax>—</dd>
                    <dt class="qsum__grand">Total</dt><dd class="qsum__grand" data-total>—</dd>
                </dl>
            </div>
        </section>

        <section class="card form">
            <h3 class="card__title">Notes &amp; terms</h3>
            <div class="field"><label for="notes">Notes for the customer</label><textarea id="notes" name="notes" rows="2">{{ old('notes', $quotation->notes) }}</textarea></div>
            <div class="field"><label for="terms">Terms &amp; conditions</label><textarea id="terms" name="terms" rows="5">{{ old('terms', $quotation->terms) }}</textarea></div>
        </section>

        <div class="form__actions">
            <button class="btn btn--primary" type="submit">{{ $quotation->exists ? 'Save changes' : 'Save quotation' }}</button>
        </div>
    </form>

    <script>
        (function () {
            var form = document.querySelector('[data-quote-form]');
            var rows = form.querySelector('[data-lines]');
            var gstDefault = form.getAttribute('data-default-gst');
            var ids = {};
            document.querySelectorAll('#product-names option').forEach(function (o) { ids[o.value] = o.getAttribute('data-id'); });
            var num = function (v) { var n = parseFloat(String(v).replace(/,/g, '')); return isNaN(n) ? 0 : n; };
            var inr = function (n) { return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
            var recalc = function () {
                var sub = 0, tax = 0;
                rows.querySelectorAll('[data-line]').forEach(function (r) {
                    var amt = num(r.querySelector('[data-qty]').value) * num(r.querySelector('[data-price]').value);
                    sub += amt; tax += amt * num(r.querySelector('[data-gst]').value) / 100;
                    r.querySelector('[data-amount]').textContent = amt ? inr(amt) : '—';
                });
                var disc = Math.min(sub, num(form.querySelector('[data-discount]').value));
                var ratio = sub ? (sub - disc) / sub : 0;
                tax = tax * ratio;
                form.querySelector('[data-subtotal]').textContent = inr(sub);
                form.querySelector('[data-tax]').textContent = inr(tax);
                form.querySelector('[data-total]').textContent = inr(sub - disc + tax + num(form.querySelector('[data-shipping]').value));
            };
            var next = rows.querySelectorAll('[data-line]').length;
            form.querySelector('[data-line-add]').addEventListener('click', function () {
                var row = rows.querySelector('[data-line]').cloneNode(true);
                row.querySelectorAll('input').forEach(function (i) {
                    i.name = i.name.replace(/lines\[\d+\]/, 'lines[' + next + ']');
                    i.value = i.hasAttribute('data-qty') ? '1' : i.hasAttribute('data-gst') ? gstDefault : (i.name.indexOf('[unit]') > -1 ? 'nos' : '');
                });
                next++; rows.appendChild(row); row.querySelector('[data-description]').focus(); recalc();
            });
            rows.addEventListener('click', function (e) {
                var b = e.target.closest('[data-line-remove]'); if (!b) return;
                if (rows.querySelectorAll('[data-line]').length > 1) b.closest('[data-line]').remove();
                recalc();
            });
            form.addEventListener('input', function (e) {
                if (e.target.hasAttribute('data-description')) {
                    e.target.closest('[data-line]').querySelector('[data-product-id]').value = ids[e.target.value] || '';
                }
                recalc();
            });
            recalc();
        })();
    </script>
@endsection
