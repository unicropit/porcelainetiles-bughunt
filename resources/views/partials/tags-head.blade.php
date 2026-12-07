{{-- Settings → Tracking & tags (requirements 10). Tags load once (guarded), honour the consent rule,
     and every lead / contact click is sent to each of them with the same event ID. --}}
@php
    $tagConfig = \App\Support\TagManager::config();
    $customHead = trim((string) $settings->get('custom_head_code'));
    $customBody = trim((string) $settings->get('custom_body_code'));
    $tagsOn = $tagConfig || $customHead !== '' || $customBody !== '';
@endphp
@if ($tagsOn)
    @if ($customHead !== '')<template id="ub-tags-head">{!! $customHead !!}</template>@endif
    @if ($customBody !== '')<template id="ub-tags-body">{!! $customBody !!}</template>@endif
    <script>
    (function () {
        var C = @json($tagConfig), strict = @json(\App\Support\TagManager::needsConsent()), debug = @json($settings->get('tags_debug') === '1');
        var w = window, d = document;
        w.dataLayer = w.dataLayer || [];
        w.gtag = w.gtag || function () { w.dataLayer.push(arguments); };
        var log = function () { if (debug && w.console) console.info.apply(console, ['[tags]'].concat([].slice.call(arguments))); };
        var consent = function () { var m = d.cookie.match(/(?:^|; )ub_consent=([^;]+)/); return m ? m[1] : null; };
        var allowed = function () { var c = consent(); return c !== 'no' && (!strict || c === 'yes'); };
        var js = function (src) { var s = d.createElement('script'); s.async = true; s.src = src; d.head.appendChild(s); return s; };
        var inject = function (id, parent) {
            var t = d.getElementById(id); if (!t) return;
            [].forEach.call(t.content.childNodes, function (n) {
                if (n.nodeName === 'SCRIPT') { var s = d.createElement('script'); [].forEach.call(n.attributes, function (a) { s.setAttribute(a.name, a.value); }); s.text = n.textContent; parent.appendChild(s); }
                else parent.appendChild(n.cloneNode(true));
            });
        };
        w.gtag('consent', 'default', { ad_storage: allowed() ? 'granted' : 'denied', analytics_storage: allowed() ? 'granted' : 'denied', ad_user_data: allowed() ? 'granted' : 'denied', ad_personalization: allowed() ? 'granted' : 'denied' });

        var load = function () {
            if (w.__ubTagsLoaded || !allowed()) return;
            w.__ubTagsLoaded = true;
            if (C.gtm) { w.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' }); js('https://www.googletagmanager.com/gtm.js?id=' + C.gtm); log('GTM', C.gtm); }
            if (C.ga4 || C.ads) { js('https://www.googletagmanager.com/gtag/js?id=' + (C.ga4 || C.ads)); w.gtag('js', new Date()); }
            if (C.ga4) { w.gtag('config', C.ga4); log('GA4', C.ga4); }
            if (C.ads) { w.gtag('config', C.ads); log('Google Ads', C.ads); }
            if (C.meta && !w.fbq) {
                var f = w.fbq = function () { f.callMethod ? f.callMethod.apply(f, arguments) : f.queue.push(arguments); };
                if (!w._fbq) w._fbq = f; f.push = f; f.loaded = true; f.version = '2.0'; f.queue = [];
                js('https://connect.facebook.net/en_US/fbevents.js'); w.fbq('init', C.meta); w.fbq('track', 'PageView'); log('Meta Pixel', C.meta);
            }
            if (C.linkedin) { w._linkedin_partner_id = C.linkedin; w._linkedin_data_partner_ids = [C.linkedin]; w.lintrk = w.lintrk || function (a, b) { (w.lintrk.q = w.lintrk.q || []).push([a, b]); }; js('https://snap.licdn.com/li.lms-analytics/insight.min.js'); log('LinkedIn', C.linkedin); }
            if (C.clarity) { w.clarity = w.clarity || function () { (w.clarity.q = w.clarity.q || []).push(arguments); }; js('https://www.clarity.ms/tag/' + C.clarity); log('Clarity', C.clarity); }
            if (C.bing) { w.uetq = w.uetq || []; var b = js('https://bat.bing.com/bat.js'); b.onload = function () { var o = { ti: C.bing, enableAutoSpaTracking: true }; o.q = w.uetq; w.uetq = new UET(o); w.uetq.push('pageLoad'); }; log('Bing UET', C.bing); }
            if (C.tiktok) {
                var t = w.ttq = w.ttq || []; t.methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie'];
                t.setAndDefer = function (o, m) { o[m] = function () { o.push([m].concat([].slice.call(arguments, 0))); }; };
                for (var i = 0; i < t.methods.length; i++) t.setAndDefer(t, t.methods[i]);
                js('https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=' + C.tiktok + '&lib=ttq'); t.page(); log('TikTok', C.tiktok);
            }
            if (C.hotjar) { w.hj = w.hj || function () { (w.hj.q = w.hj.q || []).push(arguments); }; w._hjSettings = { hjid: +C.hotjar, hjsv: 6 }; js('https://static.hotjar.com/c/hotjar-' + C.hotjar + '.js?sv=6'); log('Hotjar', C.hotjar); }
            inject('ub-tags-head', d.head);
            var body = function () { inject('ub-tags-body', d.body); };
            if (d.body) body(); else d.addEventListener('DOMContentLoaded', body);
        };

        // One place that fans an event out to every tag (and the dataLayer for GTM).
        w.ubTrack = function (name, data) {
            data = data || {};
            w.dataLayer.push(Object.assign({ event: name }, data));
            log('event', name, data);
            if (!w.__ubTagsLoaded) return;
            var id = data.lead_id || undefined;
            if (name === 'generate_lead') {
                if (C.ga4) w.gtag('event', 'generate_lead', { form: data.form, transaction_id: id });
                if (C.ads && C.adsLabel) w.gtag('event', 'conversion', { send_to: C.ads + '/' + C.adsLabel, transaction_id: id });
                if (w.fbq) w.fbq('track', 'Lead', { content_name: data.form }, id ? { eventID: id } : undefined);
                if (w.lintrk && C.linkedinConversion) w.lintrk('track', { conversion_id: +C.linkedinConversion });
                if (w.ttq && w.ttq.track) w.ttq.track('SubmitForm', { event_id: id });
                if (w.uetq && w.uetq.push) w.uetq.push('event', 'submit_lead_form', {});
                if (w.clarity) w.clarity('event', 'lead');
            } else if (name === 'contact_click') {
                if (C.ga4) w.gtag('event', 'contact', { method: data.method });
                if (w.fbq) w.fbq('track', 'Contact');
                if (w.ttq && w.ttq.track) w.ttq.track('Contact');
            } else if (C.ga4) {
                w.gtag('event', name, data);
            }
        };

        load();
        d.addEventListener('ub:consent', function (e) {
            var yes = e.detail === 'yes';
            w.gtag('consent', 'update', { ad_storage: yes ? 'granted' : 'denied', analytics_storage: yes ? 'granted' : 'denied', ad_user_data: yes ? 'granted' : 'denied', ad_personalization: yes ? 'granted' : 'denied' });
            if (yes) load();
        });
        d.addEventListener('ub:lead', function (e) { w.ubTrack('generate_lead', { form: e.detail && e.detail.form, lead_id: e.detail && e.detail.reference }); });
        d.addEventListener('click', function (e) {
            var el = e.target.closest ? e.target.closest('[data-track]') : null; if (!el) return;
            var type = el.getAttribute('data-track');
            if (type === 'whatsapp_click' || type === 'call_click' || type === 'email_click') w.ubTrack('contact_click', { method: type.replace('_click', '') });
            else if (['inquiry_click', 'callback_open', 'business_open', 'document_download', 'price_click', 'banner_click'].indexOf(type) !== -1) w.ubTrack(type, { product_id: el.getAttribute('data-product') || undefined });
        });
    })();
    </script>
@endif
