/* Site behaviour (no build step, no dependencies) */
(function () {
    'use strict';

    // Mobile drawer
    var drawer = document.querySelector('[data-drawer]');
    var opener = document.querySelector('[data-drawer-open]');

    function setDrawer(open) {
        if (!drawer) return;
        drawer.hidden = !open;
        document.body.classList.toggle('drawer-open', open);
        if (opener) opener.setAttribute('aria-expanded', String(open));
        if (open) {
            var first = drawer.querySelector('button, a');
            if (first) first.focus();
        } else if (opener) {
            opener.focus();
        }
    }

    if (opener) opener.addEventListener('click', function () { setDrawer(true); });
    document.querySelectorAll('[data-drawer-close]').forEach(function (el) {
        el.addEventListener('click', function () { setDrawer(false); });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && !drawer.hidden) setDrawer(false);
    });

    // Header shadow once the page scrolls
    var header = document.querySelector('[data-header]');
    if (header) {
        var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Filters / sort submit on change
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form && el.form.submit(); });
    });

    // Header search with suggestions
    var searchBox = document.querySelector('[data-search]');
    var searchToggle = document.querySelector('[data-search-toggle]');
    if (searchBox && searchToggle) {
        searchToggle.addEventListener('click', function () {
            var open = searchBox.hidden;
            searchBox.hidden = !open;
            searchToggle.setAttribute('aria-expanded', String(open));
            if (open) searchBox.querySelector('input').focus();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !searchBox.hidden) { searchBox.hidden = true; searchToggle.setAttribute('aria-expanded', 'false'); searchToggle.focus(); }
        });
    }

    var suggestInput = document.querySelector('[data-suggest]');
    if (suggestInput) {
        var list = document.getElementById(suggestInput.getAttribute('aria-controls'));
        var timer, lastTerm = '', active = -1;

        var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };

        var render = function (data, term) {
            active = -1;
            if (!data.items.length) {
                list.innerHTML = '<li class="suggest__empty">No products match “' + esc(term) + '”. Press Enter to search anyway.</li>';
            } else {
                list.innerHTML = data.items.map(function (item) {
                    var img = item.image ? '<img src="' + esc(item.image) + '" alt="">' : '●';
                    return '<li role="option"><a href="' + esc(item.url) + '"><span class="suggest__img">' + img + '</span><span><strong>' + esc(item.name) + '</strong><small>' + esc(item.category) + '</small></span></a></li>';
                }).join('') + '<li><a class="suggest__all" href="' + esc(data.all) + '">See all results for “' + esc(term) + '” →</a></li>';
            }
            list.hidden = false;
        };

        suggestInput.addEventListener('input', function () {
            var term = suggestInput.value.trim();
            clearTimeout(timer);
            if (term.length < 2) { list.hidden = true; lastTerm = ''; return; }
            timer = setTimeout(function () {
                if (term === lastTerm) return;
                lastTerm = term;
                fetch(suggestInput.getAttribute('data-suggest') + '?q=' + encodeURIComponent(term), { headers: { Accept: 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : { items: [] }; })
                    .then(function (data) { if (term === suggestInput.value.trim()) render(data, term); })
                    .catch(function () {});
            }, 180);
        });

        suggestInput.addEventListener('keydown', function (e) {
            var links = list.hidden ? [] : list.querySelectorAll('a');
            if (!links.length || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return;
            e.preventDefault();
            active = (active + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
            links.forEach(function (a, i) { a.classList.toggle('is-active', i === active); });
            links[active].focus();
        });
        list.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') suggestInput.dispatchEvent(new KeyboardEvent('keydown', { key: e.key }));
        });
    }

    // Product gallery
    var mainImg = document.querySelector('[data-gallery-main]');
    document.querySelectorAll('[data-gallery-thumb]').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            if (!mainImg) return;
            mainImg.src = thumb.getAttribute('data-gallery-thumb');
            mainImg.alt = thumb.getAttribute('data-alt') || '';
            document.querySelectorAll('[data-gallery-thumb]').forEach(function (t) { t.classList.toggle('is-active', t === thumb); });
        });
    });

    // Product tabs
    document.querySelectorAll('[data-tabs]').forEach(function (root) {
        var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
        var select = function (tab) {
            tabs.forEach(function (t) {
                var on = t === tab;
                t.setAttribute('aria-selected', String(on));
                t.tabIndex = on ? 0 : -1;
                document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
            });
        };
        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { select(tab); });
            tab.addEventListener('keydown', function (e) {
                var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
                if (!d) return;
                var next = tabs[(i + d + tabs.length) % tabs.length];
                select(next); next.focus();
            });
        });
    });

    // Size chips on the product page: the WhatsApp message and the Inquiry pop-up follow the chosen size.
    var sizes = document.querySelector('[data-sizes]');
    if (sizes) {
        var number = sizes.getAttribute('data-wa-number');
        var template = sizes.getAttribute('data-wa-template') || '';
        var update = function () {
            var picked = sizes.querySelector('input[name="size"]:checked');
            var label = picked ? picked.value : '';
            document.querySelectorAll('[data-inquiry]').forEach(function (b) { if (b.getAttribute('data-inquiry') === sizes.getAttribute('data-sizes')) b.setAttribute('data-size', label); });
            if (!number) return;
            var text = template.replace('{size}', label ? ' (' + label + ')' : '').replace('{pack}', label ? ' (' + label + ')' : '').replace('{qty}', '');
            document.querySelectorAll('[data-wa-link]').forEach(function (a) { a.href = 'https://wa.me/' + number + '?text=' + encodeURIComponent(text.trim()); });
        };
        sizes.addEventListener('change', update);
        update();
    }

    // Visitor tracking: time on page, scroll depth and key clicks (page views are recorded by the server)
    var trackMeta = document.querySelector('meta[name="ub-track"]');
    if (trackMeta && navigator.sendBeacon) {
        var endpoint = trackMeta.getAttribute('data-endpoint');
        var ref = trackMeta.getAttribute('content');
        var visibleMs = 0, shownAt = document.visibilityState === 'visible' ? Date.now() : 0, maxScroll = 0;

        var measureScroll = function () {
            var doc = document.documentElement;
            var h = Math.max(1, doc.scrollHeight - window.innerHeight);
            maxScroll = Math.max(maxScroll, Math.min(100, Math.round((window.scrollY / h) * 100)));
        };
        window.addEventListener('scroll', measureScroll, { passive: true });
        measureScroll();

        var beacon = function (fields) {
            var fd = new FormData();
            Object.keys(fields).forEach(function (k) { if (fields[k] != null) fd.append(k, fields[k]); });
            try { navigator.sendBeacon(endpoint, fd); } catch (e) {}
        };
        var flush = function () {
            if (shownAt) { visibleMs += Date.now() - shownAt; shownAt = 0; }
            beacon({ ref: ref, duration: Math.round(visibleMs / 1000), scroll: maxScroll });
        };
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') flush();
            else shownAt = Date.now();
        });
        window.addEventListener('pagehide', flush);

        document.addEventListener('click', function (e) {
            var el = e.target.closest ? e.target.closest('[data-track]') : null;
            if (!el) return;
            var type = el.getAttribute('data-track');
            if (['whatsapp_click', 'call_click', 'email_click', 'quote_click', 'inquiry_click', 'document_download', 'callback_open', 'business_open', 'banner_click', 'image_click', 'price_click', 'calculator_use'].indexOf(type) === -1) return;
            beacon({ type: type, product: el.getAttribute('data-product'), href: el.getAttribute('data-campaign') ? 'campaign:' + el.getAttribute('data-campaign') : el.getAttribute('href'), page: location.pathname });
        });

        // First time someone starts typing in an enquiry form on this page (to spot abandoned forms).
        var formStarted = {};
        document.addEventListener('focusin', function (e) {
            var form = e.target.closest ? e.target.closest('form[data-lead-form]') : null;
            if (!form || !/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.target.type === 'hidden') return;
            var name = form.getAttribute('data-lead-form');
            if (formStarted[name]) return;
            formStarted[name] = true;
            var pid = form.querySelector('[name="product_id"]');
            beacon({ type: 'form_start', href: name, product: pid ? pid.value : null, page: location.pathname });
        });
    }

    // Cookie notice
    var consent = document.querySelector('[data-consent]');
    if (consent) {
        consent.hidden = false;
        consent.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-consent-choice]');
            if (!btn) return;
            var choice = btn.getAttribute('data-consent-choice');
            document.cookie = 'ub_consent=' + choice + '; max-age=' + (60 * 60 * 24 * 365) + '; path=/; samesite=lax';
            document.dispatchEvent(new CustomEvent('ub:consent', { detail: choice }));
            consent.hidden = true;
        });
    }
})();

/* Product page: highlight the section in view in the "On this page" bar */
(function () {
    var nav = document.querySelector('[data-pnav]');
    if (!nav || !('IntersectionObserver' in window)) return;
    var links = {};
    nav.querySelectorAll('a[href^="#"]').forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting || !links[entry.target.id]) return;
            nav.querySelectorAll('.is-active').forEach(function (el) { el.classList.remove('is-active'); });
            var link = links[entry.target.id];
            link.classList.add('is-active');
            var bar = nav.querySelector('.pnav__inner');
            if (bar) bar.scrollLeft = Math.max(0, link.offsetLeft - 16);
        });
    }, { rootMargin: '-45% 0px -50% 0px' });
    Object.keys(links).forEach(function (id) { var el = document.getElementById(id); if (el) observer.observe(el); });
})();

/* Anti-bot check: fill the "_js" field of every form (bots that don't run JavaScript leave it empty). See SpamGuard::jsProof. */
(function () {
    var fill = function () {
        document.querySelectorAll('input[name="_js"]').forEach(function (input) {
            var form = input.form || input.closest('form');
            var ts = form && form.querySelector('input[name="_ts"]');
            if (ts && ts.value) input.value = 'ok' + ts.value.slice(-12).split('').reverse().join('');
        });
    };
    fill();
    document.addEventListener('focusin', fill, { once: true });
    document.addEventListener('submit', fill, true);
})();

/* Single-entry contact field: country selector with flag + dial code (searchable), email mode when letters or @ are typed */
(function () {
    var dataEl = document.getElementById('countries-data');
    var COUNTRIES = [];
    try { COUNTRIES = dataEl ? JSON.parse(dataEl.textContent) : []; } catch (e) {}
    var byCode = {};
    COUNTRIES.forEach(function (c) { byCode[c[0]] = c; });
    var flag = function (code) { return code.replace(/./g, function (ch) { return String.fromCodePoint(0x1F1E6 + ch.charCodeAt(0) - 65); }); };

    window.ubContactFields = function (root) {
        (root || document).querySelectorAll('[data-idf]:not([data-idf-ready])').forEach(function (box) {
            box.setAttribute('data-idf-ready', '1');
            var input = box.querySelector('[data-idf-input]');
            var cc = box.querySelector('[data-idf-cc]');
            var hidden = box.querySelector('[data-idf-country]');
            var list = box.querySelector('[data-idf-list]');
            var search = box.querySelector('[data-idf-search]');
            var ul = box.querySelector('[data-idf-options]');

            var mode = function () {
                var v = input.value.trim();
                var email = /[@a-z]/i.test(v);
                box.classList.toggle('is-email', email);
                input.setAttribute('inputmode', email ? 'email' : (v === '' ? 'text' : 'tel'));
                input.setAttribute('autocomplete', email ? 'email' : 'tel');
            };
            var render = function (term) {
                term = (term || '').trim().toLowerCase().replace(/^\+/, '');
                var items = COUNTRIES.filter(function (c) {
                    return !term || c[1].toLowerCase().indexOf(term) !== -1 || c[0].toLowerCase() === term || c[2].indexOf(term) === 0;
                }).slice(0, 80);
                ul.innerHTML = '';
                items.forEach(function (c) {
                    var li = document.createElement('li');
                    li.setAttribute('role', 'option');
                    li.setAttribute('data-code', c[0]);
                    li.innerHTML = '<span aria-hidden="true">' + flag(c[0]) + '</span><span></span><small>+' + c[2] + '</small>';
                    li.children[1].textContent = c[1];
                    if (c[0] === hidden.value) li.classList.add('is-active');
                    ul.appendChild(li);
                });
                if (!items.length) ul.innerHTML = '<li aria-disabled="true">No country found</li>';
            };
            var open = function (show) {
                list.hidden = !show;
                cc.setAttribute('aria-expanded', String(show));
                if (show) { render(''); search.value = ''; search.focus(); }
            };
            var choose = function (code) {
                var c = byCode[code]; if (!c) return;
                hidden.value = code;
                box.querySelector('[data-idf-flag]').textContent = flag(code);
                box.querySelector('[data-idf-dial]').textContent = '+' + c[2];
                cc.setAttribute('aria-label', 'Country code: ' + c[1] + ' +' + c[2]);
                open(false); input.focus();
            };

            cc.addEventListener('click', function () { open(list.hidden); });
            search.addEventListener('input', function () { render(search.value); });
            search.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); var first = ul.querySelector('li[data-code]'); if (first) choose(first.getAttribute('data-code')); }
                if (e.key === 'Escape') { e.stopPropagation(); open(false); cc.focus(); }
            });
            ul.addEventListener('click', function (e) { var li = e.target.closest('li[data-code]'); if (li) choose(li.getAttribute('data-code')); });
            document.addEventListener('click', function (e) { if (!list.hidden && !box.contains(e.target)) open(false); });
            input.addEventListener('input', mode);
            mode();

            // Checked again on the server; this just gives instant feedback.
            box.ubValidate = function () {
                var v = input.value.trim();
                if (!v) return input.required ? 'Please enter your mobile number or email.' : '';
                if (/[@a-z]/i.test(v)) return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : 'Please enter a valid email address.';
                var c = byCode[hidden.value] || byCode.IN;
                var digits = v.replace(/\D/g, '');
                if (v.charAt(0) === '+' && digits.indexOf(c[2]) === 0) digits = digits.slice(c[2].length);
                else if (digits.length > c[4] && digits.indexOf(c[2]) === 0) digits = digits.slice(c[2].length);
                if (digits.length === c[4] + 1 && digits.charAt(0) === '0') digits = digits.slice(1);
                var ok = digits.length >= c[3] && digits.length <= c[4] && (c[0] !== 'IN' || /^[6-9]/.test(digits));
                return ok ? '' : 'Please enter a valid ' + c[1] + ' mobile number (' + (c[3] === c[4] ? c[3] : c[3] + '–' + c[4]) + ' digits after +' + c[2] + ').';
            };
        });
    };
    window.ubContactFields();
})();

/* Forms that stay on the page (requirements 14.3): JSON submit, inline errors, inline thank-you */
(function () {
    var setFlag = function () {
        document.cookie = 'ub_contact=1; max-age=' + (60 * 60 * 24 * 365) + '; path=/; samesite=lax';
        var banner = document.querySelector('[data-lead-banner]');
        if (banner && !banner.contains(document.activeElement)) banner.classList.add('is-hidden');
    };

    document.addEventListener('submit', function (e) {
        var form = e.target.closest ? e.target.closest('form[data-ajax-form]') : null;
        if (!form || !window.fetch || !window.FormData) return;
        e.preventDefault();

        form.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; });
        var idf = form.querySelector('[data-idf]');
        if (idf && idf.ubValidate) {
            var problem = idf.ubValidate();
            if (problem) { idf.querySelector('[data-error-for="contact"]').textContent = problem; idf.querySelector('[data-idf-input]').focus(); return; }
        }

        var btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        var body = new FormData(form);
        if (!body.get('page_url')) body.append('page_url', location.href);

        fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { d._status = r.status; return d; }); })
            .then(function (data) {
                if (data._status === 422) {
                    var errors = data.errors || {};
                    Object.keys(errors).forEach(function (field) {
                        var el = form.querySelector('[data-error-for="' + (field === 'phone' || field === 'email' && form.querySelector('[data-idf]') ? 'contact' : field) + '"]') || form.querySelector('[data-error-for]');
                        if (el) el.textContent = errors[field][0];
                    });
                    return;
                }
                if (!data.ok) throw new Error('failed');
                var done = form.querySelector('[data-form-done]');
                if (done) {
                    done.textContent = data.message + (data.reference ? ' Reference: ' + data.reference + '.' : '');
                    done.hidden = false;
                }
                form.classList.add('is-done');
                setFlag();
                document.dispatchEvent(new CustomEvent('ub:lead', { detail: { form: form.getAttribute('data-ajax-form'), reference: data.reference } }));
            })
            .catch(function () { form.removeAttribute('data-ajax-form'); form.submit(); })
            .finally(function () { if (btn) btn.disabled = false; });
    });

    // Lead banner "x": hides it for this browsing session only.
    var banner = document.querySelector('[data-lead-banner]');
    if (banner) {
        try { if (sessionStorage.getItem('ub_banner_closed') === '1') banner.classList.add('is-hidden'); } catch (e) {}
        var x = banner.querySelector('[data-lead-banner-close]');
        if (x) x.addEventListener('click', function () {
            banner.classList.add('is-hidden');
            try { sessionStorage.setItem('ub_banner_closed', '1'); } catch (e) {}
        });
    }
})();

/* Callback Request pop-up under its menu-bar button; closes on outside click, Esc or X */
(function () {
    var wrap = document.querySelector('[data-callback-wrap]');
    if (!wrap) return;
    var btn = wrap.querySelector('[data-callback-toggle]');
    var pop = wrap.querySelector('[data-callback-pop]');
    var set = function (open) {
        if (open) {
            var header = document.querySelector('[data-header]');
            var rect = header ? header.getBoundingClientRect() : { bottom: 70 };
            var b = btn.getBoundingClientRect();
            document.documentElement.style.setProperty('--cbp-top', Math.max(0, rect.bottom) + 'px');
            document.documentElement.style.setProperty('--cbp-arrow', Math.max(16, window.innerWidth - b.right + b.width / 2 - 18) + 'px');
        }
        pop.hidden = !open;
        btn.setAttribute('aria-expanded', String(open));
        if (open) { var first = pop.querySelector('input:not([type=hidden])'); if (first) setTimeout(function () { first.focus(); }, 20); }
    };
    btn.addEventListener('click', function (e) { e.stopPropagation(); set(pop.hidden); });
    pop.querySelector('[data-callback-close]').addEventListener('click', function () { set(false); btn.focus(); });
    document.addEventListener('click', function (e) { if (!pop.hidden && !wrap.contains(e.target)) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { set(false); btn.focus(); } });
    document.querySelectorAll('[data-open-callback]').forEach(function (el) {
        el.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); window.scrollTo({ top: 0, behavior: 'smooth' }); set(true); });
    });
})();

/* Pop-up dialogs (business inquiry): open buttons, close on X, backdrop click or Esc */
(function () {
    document.addEventListener('click', function (e) {
        var opener = e.target.closest ? e.target.closest('[data-open-dialog]') : null;
        if (opener) {
            var dialog = document.getElementById(opener.getAttribute('data-open-dialog'));
            if (dialog && typeof dialog.showModal === 'function') {
                e.preventDefault();
                var drawer = document.querySelector('[data-drawer]');
                if (drawer && !drawer.hidden) { drawer.hidden = true; document.body.classList.remove('drawer-open'); }
                if (!dialog.open) dialog.showModal();
            }
            return;
        }
        var closer = e.target.closest ? e.target.closest('[data-dialog-close]') : null;
        if (closer) { var d = closer.closest('dialog'); if (d) d.close(); return; }
        if (e.target.tagName === 'DIALOG' && e.target.classList.contains('modal')) e.target.close();
    });
})();

/* Footer: columns are accordions on phones, always open on larger screens */
(function () {
    var cols = document.querySelectorAll('[data-footer-col]');
    if (!cols.length) return;
    var mq = window.matchMedia('(max-width: 960px)');
    var apply = function () { cols.forEach(function (d) { d.open = !mq.matches; }); };
    apply();
    if (mq.addEventListener) mq.addEventListener('change', apply);
    cols.forEach(function (d) {
        d.querySelector('summary').addEventListener('click', function (e) { if (!mq.matches) e.preventDefault(); });
    });
})();

/* Tile requirement calculator: area → tiles and boxes (with wastage) */
(function () {
    document.querySelectorAll('[data-calc]').forEach(function (form) {
        var boxes = {};
        try { boxes = JSON.parse(form.getAttribute('data-boxes')); } catch (e) {}
        var q = function (sel) { return form.querySelector(sel); };
        var val = function (name) { var el = q('[data-calc-input="' + name + '"]'); return el ? el.value : ''; };
        var fmt = function (n, d) { return Number(n).toLocaleString('en-IN', { maximumFractionDigits: d == null ? 2 : d }); };

        var calc = function () {
            var roomMode = (q('[data-calc-mode]:checked') || {}).value !== 'area';
            q('[data-calc-room]').hidden = !roomMode;
            q('[data-calc-area]').hidden = roomMode;
            var unitFt = val('unit') === 'ft';
            var raw = roomMode ? (parseFloat(val('length')) || 0) * (parseFloat(val('width')) || 0) : (parseFloat(val('area')) || 0);
            var sqm = unitFt ? raw * 0.092903 : raw;
            var box = boxes[val('size')];
            var out = function (k, v) { q('[data-calc-out="' + k + '"]').textContent = v; };
            if (!box || sqm <= 0) { ['area', 'tiles', 'boxes', 'order'].forEach(function (k) { out(k, '–'); }); return; }
            var waste = (parseFloat(val('wastage')) || 0) / 100;
            var tileSqm = (box.width / 1000) * (box.length / 1000);
            var tiles = Math.ceil((sqm * (1 + waste)) / tileSqm);
            var nBoxes = Math.ceil(tiles / box.pcs);
            out('area', fmt(sqm) + ' sq m' + (unitFt ? ' (' + fmt(raw, 0) + ' sq ft)' : ''));
            out('tiles', fmt(tiles, 0));
            out('boxes', fmt(nBoxes, 0));
            out('order', fmt(nBoxes * box.sqm) + ' sq m · ' + fmt(nBoxes * box.pcs, 0) + ' tiles');
            q('[data-calc-hidden="area_sqm"]').value = sqm.toFixed(2);
            q('[data-calc-hidden="boxes"]').value = nBoxes;
        };

        var product = q('[data-calc-product]');
        if (product) product.addEventListener('change', function () {
            var opt = product.options[product.selectedIndex];
            var sizes = []; try { sizes = JSON.parse(opt.getAttribute('data-sizes') || '[]'); } catch (e) {}
            var size = q('[data-calc-input="size"]');
            Array.prototype.forEach.call(size.options, function (o) { o.hidden = sizes.length > 0 && sizes.indexOf(o.value) === -1; });
            if (sizes.length && sizes.indexOf(size.value) === -1) { var first = sizes.filter(function (s) { return boxes[s]; })[0]; if (first) size.value = first; }
            calc();
        });
        form.addEventListener('input', calc);
        form.addEventListener('change', calc);
        calc();
    });
})();

/* Account sidebar: collapsed on phones */
(function () {
    var nav = document.querySelector('[data-acct-nav]');
    if (!nav) return;
    var mq = window.matchMedia('(max-width: 960px)');
    var apply = function () { nav.open = !mq.matches; };
    apply();
    nav.querySelector('summary').addEventListener('click', function (e) { if (!mq.matches) e.preventDefault(); });
})();

/* Multi-step inquiry pop-up (requirements 12): saved at Step 1, Steps 2–4 optional with Skip */
(function () {
    var dialog = document.getElementById('inquiry');
    if (!dialog || !window.fetch || !window.FormData || typeof dialog.showModal !== 'function') return;
    var token = dialog.querySelector('input[name="_token"]').value;
    var state = {};
    var TOTAL = 4;

    var show = function (name) {
        dialog.querySelectorAll('[data-iq-step]').forEach(function (el) { el.hidden = el.getAttribute('data-iq-step') !== String(name); });
        var n = name === 'done' ? TOTAL : (name === 'loading' ? (state.first || 1) : Number(name));
        dialog.querySelector('[data-iq-bar]').style.width = Math.round((name === 'done' ? 1 : (n - 1) / TOTAL) * 100) + '%';
        var label = dialog.querySelector('[data-iq-stepno]');
        label.textContent = name === 'done' ? 'Done' : 'Step ' + n + ' of ' + TOTAL;
        var first = dialog.querySelector('[data-iq-step="' + name + '"] input:not([type=hidden]), [data-iq-step="' + name + '"] select, [data-iq-step="' + name + '"] button');
        if (first && name !== 'loading') setTimeout(function () { first.focus(); }, 30);
    };
    var post = function (url, body) {
        body.append('_token', token);
        return fetch(url, { method: 'POST', body: body, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { d._status = r.status; return d; }); });
    };
    var fillSizes = function (sizes, chosen) {
        var sel = dialog.querySelector('[data-iq-sizes]');
        sel.innerHTML = '<option value="">Not sure yet</option>';
        (sizes || []).forEach(function (s) { var o = document.createElement('option'); o.value = o.textContent = s; if (s === chosen) o.selected = true; sel.appendChild(o); });
        dialog.querySelector('[data-iq-size-field]').hidden = !(sizes && sizes.length);
    };
    var afterStart = function (data) {
        if (!data || !data.step) { fallback(); return; }
        dialog.querySelectorAll('[data-iq-product]').forEach(function (el) { el.textContent = data.product; });
        fillSizes(data.sizes, state.size);
        if (data.reference) { state.reference = data.reference; state.token = data.token; }
        dialog.querySelector('[data-iq-saved]').textContent = data.reference ? 'Your inquiry is saved (Ref ' + data.reference + ').' : 'Your inquiry is saved.';
        if (data.reference) document.dispatchEvent(new CustomEvent('ub:lead', { detail: { form: 'inquiry', reference: data.reference } }));
        show(data.step);
    };
    var fallback = function () { if (state.href) window.location.href = state.href; else dialog.close(); };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-inquiry]') : null;
        if (!btn) return;
        e.preventDefault();
        state = { href: btn.getAttribute('href'), size: btn.getAttribute('data-size') || '', first: 1 };
        dialog.querySelectorAll('form').forEach(function (f) { f.reset(); f.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; }); });
        dialog.querySelectorAll('[data-iq-product]').forEach(function (el) { el.textContent = btn.getAttribute('data-name') || 'your requirement'; });
        var body = new FormData();
        if (btn.getAttribute('data-inquiry')) body.append('product_id', btn.getAttribute('data-inquiry'));
        if (btn.getAttribute('data-category')) body.append('category_id', btn.getAttribute('data-category'));
        if (state.size) body.append('size', state.size);
        body.append('context', btn.getAttribute('data-context') || location.pathname);
        state.body = body;
        show('loading');
        dialog.showModal();
        post(dialog.getAttribute('data-start'), body).then(afterStart).catch(fallback);
    });

    // Step 1: contact → saved at once
    dialog.querySelector('[data-iq-step="1"]').addEventListener('submit', function (e) {
        e.preventDefault();
        var form = e.target;
        var idf = form.querySelector('[data-idf]');
        var problem = idf && idf.ubValidate ? idf.ubValidate() : '';
        if (problem) { form.querySelector('[data-error-for="contact"]').textContent = problem; return; }
        var body = new FormData(form);
        ['product_id', 'category_id', 'size', 'context'].forEach(function (k) { if (state.body.get(k)) body.append(k, state.body.get(k)); });
        var btn = form.querySelector('button[type="submit"]'); btn.disabled = true;
        post(dialog.getAttribute('data-contact'), body).then(function (data) {
            if (data._status === 422) { var err = (data.errors || {}); form.querySelector('[data-error-for="contact"]').textContent = (err.contact || err.phone || err.email || [data.message])[0]; return; }
            document.cookie = 'ub_contact=1; max-age=' + (60 * 60 * 24 * 365) + '; path=/; samesite=lax';
            var banner = document.querySelector('[data-lead-banner]'); if (banner) banner.classList.add('is-hidden');
            afterStart(data);
        }).catch(fallback).finally(function () { btn.disabled = false; });
    });

    // Steps 2–4: each answer is added to the same inquiry; Skip just moves on
    ['2', '3', '4'].forEach(function (n) {
        var form = dialog.querySelector('[data-iq-step="' + n + '"]');
        var next = function (data) { var to = (data && data.step) || (n === '4' ? 'done' : Number(n) + 1); show(to); };
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!state.reference) { next(); return; }
            var body = new FormData(form); body.append('token', state.token); body.append('step', n);
            post(dialog.getAttribute('data-step-url') + '/' + encodeURIComponent(state.reference), body).then(next).catch(function () { next(); });
        });
        form.querySelector('[data-iq-skip]').addEventListener('click', function () { next(); });
    });
})();

/* Product gallery: swipe track, thumbnails, dots, zoom */
(function () {
    var root = document.querySelector('[data-gallery]');
    if (!root) return;
    var track = root.querySelector('[data-gallery-track]');
    var slides = track ? track.children : [];
    var thumbs = root.querySelectorAll('[data-goto]');
    var dots = root.querySelectorAll('.pdp__dots span');
    var go = function (i) { if (slides[i]) track.scrollTo({ left: slides[i].offsetLeft, behavior: 'smooth' }); };
    thumbs.forEach(function (t) { t.addEventListener('click', function () { go(parseInt(t.getAttribute('data-goto'), 10)); }); });
    var mark = function () {
        var i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
        thumbs.forEach(function (t, n) { t.classList.toggle('is-active', n === i); });
        dots.forEach(function (d, n) { d.classList.toggle('is-active', n === i); });
    };
    if (track) track.addEventListener('scroll', function () { window.requestAnimationFrame(mark); }, { passive: true });
    var zoom = document.getElementById('zoom');
    if (zoom && typeof zoom.showModal === 'function') {
        root.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-zoom]');
            if (!btn) return;
            var img = zoom.querySelector('[data-zoom-img]');
            img.src = btn.getAttribute('data-zoom'); img.alt = btn.getAttribute('data-alt') || '';
            zoom.showModal();
        });
        zoom.addEventListener('click', function (e) { if (e.target === zoom || e.target.hasAttribute('data-zoom-img')) zoom.close(); });
    }
})();

/* Hero slider: auto-rotate (paused on hover / focus / hidden tab), arrows, dots, swipe */
(function () {
    document.querySelectorAll('[data-slider]').forEach(function (root) {
        var track = root.querySelector('[data-slider-track]');
        var slides = track.querySelectorAll('[data-slide]');
        if (slides.length < 2) return;
        var dots = root.querySelectorAll('[data-slider-dot]');
        var index = 0, timer = null, paused = false;
        var interval = parseInt(root.getAttribute('data-interval'), 10) || 6500;
        var go = function (i) { index = (i + slides.length) % slides.length; track.scrollTo({ left: slides[index].offsetLeft, behavior: 'smooth' }); };
        var mark = function () {
            index = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
            dots.forEach(function (d, n) { d.classList.toggle('is-active', n === index); d.setAttribute('aria-selected', String(n === index)); });
        };
        var start = function () { stop(); if (!paused && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function () { go(index + 1); }, interval); };
        var stop = function () { if (timer) clearInterval(timer); timer = null; };
        track.addEventListener('scroll', function () { window.requestAnimationFrame(mark); }, { passive: true });
        var prev = root.querySelector('[data-slider-prev]'), next = root.querySelector('[data-slider-next]');
        if (prev) prev.addEventListener('click', function () { go(index - 1); start(); });
        if (next) next.addEventListener('click', function () { go(index + 1); start(); });
        dots.forEach(function (d) { d.addEventListener('click', function () { go(parseInt(d.getAttribute('data-slider-dot'), 10)); start(); }); });
        root.addEventListener('mouseenter', function () { paused = true; stop(); });
        root.addEventListener('mouseleave', function () { paused = false; start(); });
        root.addEventListener('focusin', function () { paused = true; stop(); });
        root.addEventListener('touchstart', function () { stop(); }, { passive: true });
        document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else start(); });
        start();
    });
})();

/* Product rows: arrows on desktop, dots for the one-card swipe on phones */
(function () {
    document.querySelectorAll('[data-row]').forEach(function (row) {
        var track = row.querySelector('[data-row-track]');
        var section = row.closest('section');
        var dots = row.querySelectorAll('.prow__dots span');
        var step = function (dir) { var item = track.querySelector('.prow__item'); track.scrollBy({ left: dir * (item ? item.getBoundingClientRect().width + 20 : 300), behavior: 'smooth' }); };
        if (section) {
            var p = section.querySelector('[data-row-prev]'), n = section.querySelector('[data-row-next]');
            if (p) p.addEventListener('click', function () { step(-1); });
            if (n) n.addEventListener('click', function () { step(1); });
        }
        track.addEventListener('scroll', function () {
            window.requestAnimationFrame(function () {
                var item = track.querySelector('.prow__item');
                var w = item ? item.getBoundingClientRect().width + 12 : 1;
                var i = Math.round(track.scrollLeft / w);
                dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
            });
        }, { passive: true });
    });
})();
