# Tiles website — Gap analysis and phase-wise plan

> **Status (30 Sep 2026): Phases 1–7 are built** on branch `claude/quirky-volta-y0cw09`, with the decisions you gave:
> market **India** (D1), **black / charcoal / white** theme (D2), **Business Inquiry** and **Callback** buttons (D3),
> MaxMind GeoLite2 for location (D4), email codes (D5), the **tile calculator** instead of quantities in the dashboard (D6),
> product URLs `/products/{collection}/{design}` (D9) and 30 starter cities (D10). Company details (D8) are still
> placeholders. What is left for you, and the few deliberate differences, are in [`HANDOVER.md`](HANDOVER.md).
> The tables below are the original gap analysis from before the build.

Checked against **Website Build Requirements v2.3 (29 Sep 2026)**, all sections 0–23.
Checked on: 30 Sep 2026, against the code on `main` (what is deployed to tiles.finchbyte.com).

**Website type (Section 0.1):** B2B catalogue and lead-generation website for a porcelain tile manufacturer in Morbi.
So the inquiry flow (Section 12) applies. The e-commerce sections do not: Add to Cart login (11), orders and shipment tracking (13), purchase events (10.3) and sticky Add to Cart (5.2).

Status key: ✅ done · 🟡 partly done · ❌ missing · ⚠️ **built, but against the document — must change**

---

## 1. Summary

| | Count |
|---|---|
| ⚠️ Built against the document (must change) | 14 |
| ❌ Missing | ~45 requirements |
| 🟡 Partly done | ~25 requirements |
| ✅ Already meets the document | ~30 requirements |

The biggest issues:
1. **The site has a cart.** The document says B2B sites must have **no cart of any kind** (17.4, 18.3). The "enquiry cart", the cart icon and the quantity selector must go. They are replaced by the multi-step Inquiry pop-up (Section 12).
2. **No single-entry identity.** Forms ask for name, phone and so on. The document wants **one field (mobile with country code, or email)** that registers or logs the visitor in, on every form (Sections 2, 8, 14).
3. **No customer accounts or dashboard.** There is no customer login, Account button or customer dashboard with inquiries, replies and tickets (14.4, 14.5).
4. **Missing header, lead banner and mobile footer rules.** There is no Callback button in the header, no "get offers" lead banner, and no mobile sticky footer (Sections 1, 2, 5).
5. **Missing modules.** Campaigns (7), the Tracking & Tags / event tool (10), the recommendation engine (18.2) and multi-city pages (22) don't exist yet.
6. **Process not followed.** The colour theme and dashboard extras were not confirmed with you before building (0.3, 14.6). These are listed as decisions below.

---

## 2. Things already built that must change (⚠️)

| # | What exists now | What the document says | Change |
|---|---|---|---|
| C1 | "Enquiry cart" page, cart icon in header, "Add to enquiry cart" buttons | 17.4 / 18.3: B2B = NO cart, no Add to Cart | Remove the cart and its routes. Every product gets a direct **Inquiry** button that opens the multi-step pop-up (C2). |
| C2 | Inquiry pop-up asks for name, mobile, quantity and email in one form | 12: Step 1 = mobile/email only (saved immediately), then optional Steps 2–4 with Skip and a progress bar | Rebuild as a 4-step pop-up. Known visitors start at Step 2. |
| C3 | Quantity selector (boxes) and size picker on the product page | 17.4: no quantity selector on B2B; quantity is asked in inquiry Step 2 | Show sizes as information chips only. Quantity and size move into inquiry Step 2. |
| C4 | Contact, callback and dealer forms need name + phone (+ other fields) | 8.1 / 1.3: one mobile-or-email field, name optional | Convert every form to the single-entry identity field. |
| C5 | Forms redirect to `/thank-you` | 14.3: stay on the same page and show the success message inside the form | Remove the redirect. The thank-you page stays only as a no-JavaScript fallback, marked noindex. |
| C6 | Top bar shows an announcement text only | 2: lead banner with a single mobile/email field, country selector, hide rules | Replace it with the lead banner. The announcement can move into the hero or campaign banner. |
| C7 | "Get a Quote" and cart icons in the header, no Callback button | 1.2: Callback (pop-up below the button) and WhatsApp on every page; Business Inquiry only if you ask for it | Rebuild the header actions. On mobile these buttons stay in the top bar. |
| C8 | Floating WhatsApp button also shows on mobile | 15.1: on mobile the sticky footer carries WhatsApp, with no second floating button | Floating button on desktop only. Add the mobile sticky footer (Home, Products, WhatsApp, Call Now). |
| C9 | Anonymous visitor history is kept for 13 months | 16.1: if the visitor never gives contact details, delete the token and its data when the session ends | Change the retention rule. Keep only anonymous totals for analytics. |
| C10 | Admin at `/admin`, password only | 19.3: non-default admin URL, 2FA, lockout | Move the admin to a secret path set in `.env`, and add 2FA (authenticator app) for admins. |
| C11 | Logo upload: any PNG/JPG/WebP up to 1 MB. Favicon: up to 256 KB, one size | 9: logo SVG/PNG/WebP ≤ 200 KB, 400×100 recommended; favicon 512×512 ≤ 100 KB with every size auto-generated; SVG sanitised; live preview and requirement text next to each field | Rebuild the Brand Settings uploads. |
| C12 | Product SEO titles end in "\| Manufacturer" with no brand | 20.2: 50–60 characters, keyword first, **brand at the end** | Title templates per page type, e.g. "{name} {size} PGVT Tiles \| {brand}", editable in admin. |
| C13 | Blog posts live at `/{slug}` and are 350–600 words | 20.1: `/blog/post` structure. 21.1: 1,200–2,500 words with TOC, key takeaways, FAQ and author bio | Move posts to `/blog/{slug}` (301 from the old addresses, since the site isn't launched yet) and expand the 6 posts. |
| C14 | Colour theme (charcoal + bronze) picked without asking | 0.3: ask first and confirm primary, secondary, accent, background and text colours | **Decision D2.** It is close to the "Premium Dark" option and is already built with CSS tokens, so confirming it costs nothing. |

---

## 3. Section-by-section check

### 0 – Process and theme
| Req | Status | Note |
|---|---|---|
| 0.1 Ask type, business, products, markets | 🟡 | Type, business and products are known. **Target markets are still to confirm (D1).** |
| 0.2 Phase-wise plan, approval per phase | 🟡 | This document. Nothing more gets built until you approve Phase 1. |
| 0.3 Confirm the colour theme | ⚠️ | C14 / D2 |
| 0.4 One set of colour tokens everywhere | 🟡 | The site CSS uses tokens. A few one-off colours remain in emails, the quote PDF and logo SVGs. |

### 1 – Menu bar
| Req | Status | Note |
|---|---|---|
| Same menu bar on every page | ✅ | |
| Callback button + pop-up below it | ❌ | C7 |
| WhatsApp button in the bar | ❌ | Only a floating button and a footer link exist. |
| Business Inquiry (if you ask for it) | ❌ | D3 |
| Mobile: action buttons in the top bar, other items in a slide-out sidebar | 🟡 | The sidebar exists. The action buttons need adding. |
| Logo from admin, 40–60 px on desktop / 32–40 px on mobile | ✅ / 🟡 | Loaded from admin. Check the sizes. |

### 2 – Lead banner
| Req | Status |
|---|---|
| Single field, detects mobile vs email | ❌ |
| Country selector (flag, searchable by name and dial code, default from visitor IP, per-country validation) | ❌ — needs an IP → country service (**D4**) |
| Shown on every page, hidden after any contact submission (cookie + account) | ❌ |
| Not shown on Contact, Callback, Login, Admin login, About or city pages | ❌ |

### 3 – Hero / campaign banner
| Req | Status | Note |
|---|---|---|
| B2B content, clickable CTAs | ✅ | Text comes from settings. |
| Content chosen by campaign (region, time, dates, audience) | ❌ | Phase 5 |
| Multiple slides, swipe/arrows, WebP/SVG, srcset, lazy-load all but the first | ❌ | The current hero is a single static block. |

### 4 – Home page product sections
| Req | Status |
|---|---|
| Trending / Recommended / Most-inquired sections | 🟡 "Featured" only |
| Most-inquired products in the first row | ❌ |
| Mobile: one-card swipe carousel with dots or a peek of the next card | ❌ (grid today) |

### 5 – Sticky elements
| Req | Status |
|---|---|
| Mobile sticky footer (Home, Products, WhatsApp, Call Now) | ❌ (only a product-page bar exists) |
| Nothing hidden behind sticky bars; safe-area padding; cookie notice clear of the bars | 🟡 must be tested on every page type |

### 6 – Footer
| Req | Status | Note |
|---|---|---|
| Policies, menus, contact details, GST, social links, copyright | ✅ | |
| Newsletter uses single-entry identity, subscribers in the customer list, unsubscribe link in every email | 🟡 | The form exists. It doesn't register a customer and emails have no unsubscribe link. |
| Links to city pages, Request a Quote | ❌ | Comes with Phase 3C |
| Mobile: footer columns collapse into accordions | ❌ | |

### 7 – Campaign module ❌ (all)
Targeting by region, audience, time window and dates; banner, offer, featured products, video and top-3–4 recommended products; create, duplicate and enable/disable; priority order; default banner.

### 8 – Identity and customer section
| Req | Status | Note |
|---|---|---|
| Every form = register/login by mobile or email | ❌ | C4 |
| Separate submission lists (contact, callback, banner, inquiry) | 🟡 | The Leads list has type filters. Banner/campaign submissions are missing. |
| One Customers section, one record per person | ✅ | Matched by phone or email today. |

### 9 – Brand settings
⚠️ C11. The favicon contrast rule and auto-generated favicon sizes are ❌.

### 10 – Tracking tags and events
| Req | Status |
|---|---|
| GA4, Search Console | ✅ |
| GTM, Google Ads, Meta Pixel (+ Conversions API), LinkedIn, Clarity/Bing, TikTok, Hotjar, custom head/body code, on/off switch and ID-format check per tag, load after consent | ❌ |
| Event tool: dataLayer events (view_item, view_item_list, generate_lead, sign_up, contact), per-platform mapping, debug mode, recent-events log, server-side sending | ❌ (first-party events are recorded, but not pushed to a dataLayer) |

### 11, 13, 10.3 – E-commerce
Not applicable (B2B).

### 12 – Multi-step inquiry
⚠️ C2

### 14 – Customer accounts and dashboard
| Req | Status | Note |
|---|---|---|
| Auto register/login from every form | ❌ | The browser is remembered today, but there is no real customer login. |
| Journey tracking, merged when the visitor is identified, returning visitors recognised | ✅ | Already built (visitor → customer merge). |
| Stay on the same page after forms | ⚠️ | C5 |
| Account button in the menu once identified | ❌ | |
| Dashboard: overview, inquiries with sales replies, profile (+ completion bar), tickets, products, contact, logout | ❌ | |
| Changing email or mobile verified by OTP | ❌ | Needs an SMS/WhatsApp OTP provider (**D5**). |
| Extra dashboard sections suggested and confirmed | ❌ | **D6** |

### 15 – WhatsApp policy
| Req | Status |
|---|---|
| Global message "Hi, I want more information about {company}" | 🟡 editable message exists; wording to align |
| Product-page button with product name, link and size | ✅ |
| Landing / city / blog WhatsApp messages, editable per page, variables {company_name} {product_name} {product_url} {page_title} {city} | ❌ |
| WhatsApp clicks tracked | ✅ first-party; ❌ dataLayer |

### 16 – Visitor tracking, scoring and customer analytics
| Req | Status | Note |
|---|---|---|
| Visitor token, activity, merge on contact | ✅ | |
| Delete anonymous data at session end | ⚠️ | C9 |
| Active time only (pause after 15 s idle or tab hidden), scroll depth, key clicks | 🟡 | Time and scroll are recorded. Idle rule to verify and adjust. |
| Hot / Warm / Cold score with a suggested sales approach | ✅ / 🟡 | Scores exist. Suggested approach text and **admin-editable weights** are missing. |
| Tracked links (identify, never log in) | ✅ | |
| Customer list sorted by last visit, filters (score, source, city, product viewed, …), View button | 🟡 | Some filters exist. Check the default sort. |
| Customer view: visit timeline chart with gap days, product-interest chart, activity, inquiries, forms, tickets, links | 🟡 | Journey list exists. Charts and tickets are missing. |

### 17 – Product page
| Req | Status | Note |
|---|---|---|
| Desktop: sticky gallery left, scrolling content right | ✅ | |
| Mobile: horizontal swipe gallery; video support; zoom | 🟡 | Swipe, video and zoom are missing. |
| B2B: direct Inquiry button, no cart, no quantity, WhatsApp, specifications table | ⚠️ / ✅ | C1, C3. The specifications table is done. |
| Documents (TDS, test reports, certificates, catalogue) + packaging | 🟡 | Document upload exists. Download cards are "request" buttons for now. |
| On-page SEO, Product/FAQ/Breadcrumb JSON-LD, server-rendered HTML | ✅ | |
| Images WebP, in the image sitemap; hreflang if multi-country | ❌ | Placeholders are SVG; real photos must be WebP. |

### 18 – Shop page, recommendations, cards
| Req | Status |
|---|---|
| Order: campaign products → most inquired → recommendations → rest; admin pin/override | ❌ (featured first, then by sort) |
| Recommendation engine (region, season/festival calendar, 7/30-day trends, own history, similar visitors), recalculated daily | ❌ |
| B2B card = image, name, key spec, Inquiry + WhatsApp, the same everywhere | ⚠️ card has a cart button and no key spec |
| No-image products shown last; "Incomplete products" admin list | ❌ |
| Category SEO titles, intro text, ItemList/CollectionPage schema, filter URLs noindex, editable title templates | 🟡 titles and intro done; schema and templates missing |

### 19 – Security
| Req | Status |
|---|---|
| Honeypot, time check, JS proof, rate limits, duplicate and spam detection, spam flagged not mixed with leads | ✅ |
| Invisible bot check (Turnstile) | 🟡 optional setting exists; turn it on |
| Per-country phone validation, block disposable emails, OTP | ❌ |
| ORM only, CSRF, HTML sanitising, upload allow-list, scripts blocked in uploads | ✅ |
| SVG sanitising on upload | ❌ (C11) |
| 2FA, non-default admin URL | ❌ (C10) |
| Roles (admin, sales, viewer), lockout after 5 tries | ✅ (super-admin role missing) |
| Security headers (CSP, XFO, nosniff, Referrer, Permissions) | ✅; HSTS ❌ |
| Daily backups | 🟡 on the server; **off-site copy missing** |
| WAF / DDoS (Cloudflare) | ❌ (hosting setup, **D7**) |
| Security Centre: file-integrity alarm, new-place login alerts, error alerts | ✅ |
| Security Centre: failed-login / form-spike / new-admin / tag-change alerts, admin action log, vulnerability advisories feed, uptime | ❌ |
| Written incident plan; ZAP scan before each phase | ❌ |

### 20 – SEO and AI search
| Req | Status |
|---|---|
| Clean slugs, canonical, one H1, breadcrumbs, sitemap, robots, custom 404, noindex on private pages | ✅ |
| Automatic 301 when any slug changes; redirect manager | 🟡 manager ✅; automatic only partly |
| Meta titles with brand at end, templates per page type | ⚠️ C12 |
| Organization schema site-wide (only on home today), WebSite + SearchAction | ❌ |
| OG image 1200×630 default fallback, per-page OG fields | ❌ |
| AI crawler rules (GPTBot, ClaudeBot, …) editable, robots.txt editor, image sitemap, llms.txt | ❌ |
| SEO panel per page (canonical, noindex, focus keyword, OG image), SEO checker, broken-link report | ❌ |
| E-E-A-T: real About (years, team, factory photos, certificates), testimonials, client logos | ❌ — **needs your real content (D8)** |
| Core Web Vitals targets | 🟡 to measure at launch |

### 21 – Blogs
| Req | Status |
|---|---|
| Categories, reading time, BlogPosting schema, related posts | ✅ |
| 1,200–2,500 words, TOC, key takeaways, FAQ, conclusion + CTA | ⚠️ C13 |
| Author bio and author page, updated date shown | ❌ |
| Featured image 1200×630 WebP + in-content images | 🟡 |
| Editor: product / CTA / form / FAQ blocks, drafts, preview, scheduling, revisions, tags, focus keyword, canonical, noindex | 🟡 basic editor only |
| Product cards linked to blog categories; sticky sidebar (products, Inquiry, WhatsApp, lead form, popular posts, search) | 🟡 sidebar exists; product cards and forms missing |
| Inline lead forms (top/middle/bottom), tag archives, RSS | ❌ |
| Blog read time, scroll and CTA clicks in the journey | 🟡 |

### 22 – Multi-city pages ❌ (all)
Category templates with {city}/{state} placeholders and text variants; city master list with CSV import; script-generated pages with a real 404 for unknown combinations; city FAQs, local contact, inquiry form, city WhatsApp message and LocalBusiness/Service schema; city sitemap; hub page per category; noindex per city; per-city lead report.
Example URL: `/pgvt-tiles-supplier-in-ahmedabad`.

---

## 4. Decisions needed before Phase 1 starts

| # | Question | My suggestion |
|---|---|---|
| D1 | Target markets: India only, or export (which countries)? Default country for the phone selector? | India + export (Middle East, Africa, Europe, USA). Default India (+91). If export: English-only site now, hreflang later. |
| D2 | Colour theme: keep the current **Premium Dark** (charcoal #1d2733 + bronze #b0703f + sand #e7c48f, light background), or pick another option / use your logo colours? Any brand HEX codes? | Keep it; it suits premium tiles. |
| D3 | Business Inquiry button in the menu bar? (IF INSTRUCTED) | Yes — "Dealer / Export Inquiry", stored as Business Inquiry leads. |
| D4 | IP → country/city lookup for the lead banner and campaigns | Free MaxMind GeoLite2 database on the server (no per-visit cost). Needs a free MaxMind licence key. |
| D5 | OTP for changing email/mobile (and optional login OTP): which provider? | Email OTP now (free). SMS or WhatsApp OTP (MSG91 / WhatsApp Business API) later. |
| D6 | Extra dashboard sections (14.6) | For a tile B2B buyer: **Quotations / RFQ history, Sample requests, Documents (catalogue, TDS, test reports, certificates), Tile quantity calculator (sq m → boxes), Notification centre**. Pick the ones you want. |
| D7 | Put the domain behind Cloudflare (free WAF, DDoS protection, CDN)? | Yes, before launch. |
| D8 | Real content: brand name, logo, factory address, GST, phone/WhatsApp, certifications, years in business, factory/team photos, product photos, clients/testimonials | Needed by Phase 3. The current "ISO / CE / 40+ countries" text is placeholder and must be replaced or removed (the document forbids fake data). |
| D9 | Product URL format: keep `/product/{slug}`, or change to `/{category}/{product}` as in 20.1? | Change now, before launch (free to do while nothing is indexed). |
| D10 | Priority cities for city pages (22.7) | Start with ~25–50 cities where you actually supply, e.g. Ahmedabad, Surat, Mumbai, Pune, Delhi, Jaipur, Hyderabad, Bengaluru, Chennai, Kolkata. |

---

## 5. Phase-wise development and deployment plan

**How every phase is deployed:**
1. Build on the working branch; automated tests plus new tests for that phase.
2. Security checks for the phase (dependency audit, header check, access-control tests, ZAP scan on staging).
3. Pull request → you review → merge to `main`.
4. hPanel → Git → **Deploy**. Database updates run by themselves on the first visit.
5. Smoke test on tiles.finchbyte.com (desktop + mobile). You approve the phase checklist.
6. tiles.finchbyte.com stays **noindex** (staging) until Phase 7.

### Phase 1 — Foundation (sections 0, 1, 5, 6, 9 + security baseline)
**Deliverables**
- Theme confirmed (D2); all colours moved into tokens, including emails, the quote PDF and logos.
- **Brand Settings** rebuilt: logo (SVG/PNG/WebP, ≤ 200 KB, size hint, live preview, validation, optional light and square versions), favicon (512×512 ≤ 100 KB, auto-generated 16/32/48/180/192/512 + favicon.ico + web manifest, contrast check), SVG sanitising.
- **Menu bar** rebuilt: logo, navigation, **Callback** button with a pop-up anchored below it, **WhatsApp** button, **Business Inquiry** (if D3). Cart icon removed. On mobile the action buttons stay in the top bar and the menu goes into the sidebar.
- **Mobile sticky footer**: Home, Products, WhatsApp, Call Now (tel:). Floating WhatsApp on desktop only. Bottom padding plus safe-area inset on every page; cookie notice and pop-ups kept clear of the bars.
- **Footer**: accordions on mobile, sitting above the sticky bar, with a Request a Quote link.
- Security baseline: secret admin path (C10), **2FA for admin users**, HSTS header, Turnstile switched on, off-site backup copy (email or Google Drive), written incident plan.

**Changes to existing:** C7, C8, C10, C11, C14 (part of C1: cart icon removed).
**Section 23 checklist items closed (numbered 1–83 in the order they appear):** 1–5, 16, 18–23, 60 (part), 61 (part), 65 (part).

### Phase 2 — Lead capture and identity (sections 2, 8, 14.1–14.4, 15)
**Deliverables**
- **Single-entry identity field** used on every form: one input that detects mobile vs email, country selector with flag (searchable by name or dial code, default from IP via D4, per-country length check), disposable-email block.
- **Customer accounts**: any form submission registers or logs in the customer (persistent login cookie). Login page (the only form that goes to the dashboard). **Account button** in the menu once identified.
- **Lead banner** at the very top of every page, with the exclusion list and "hide after any submission" (cookie + account flag), controlled per page type from config.
- **Callback pop-up** (single field + optional name + preferred time; closes on Esc, outside click or X; inline success).
- Contact, dealer/business inquiry and newsletter forms converted. **No redirects**: the success message shows in place (C4, C5). Unsubscribe link in every marketing email.
- **Separate submission lists** in admin: Contact, Callback, Lead banner (with page and campaign), Inquiry, Newsletter. All of them feed the one Customers section.
- **WhatsApp templates** in admin: global / product / landing / city / blog, with the {company_name}, {product_name}, {product_url}, {page_title} and {city} variables. The global message is changed to the document's wording.
- Anonymous visitor data deleted at session end if no contact is given (C9); anonymous totals kept for analytics.

**Changes to existing:** C4, C5, C6, C9.
**Checklist items closed:** 6–8, 33–36, 39–42, 82–83.

### Phase 3 — Products, home page, SEO, blogs, city pages (sections 3, 4, 17, 18, 20, 21, 22)
Split into three deploys so each can be checked on its own.

**3A — Products and home page**
- **Remove the enquiry cart** completely (routes, pages, buttons, cart JS). 301 from `/enquiry-cart` to `/products` (C1).
- **B2B product card** (the same everywhere): image, name, key spec (size · finish), **Inquiry** button, **WhatsApp** button.
- **Product page**: sizes as information only, no quantity selector (C3). Direct Inquiry button. Mobile swipe gallery with dots. Video in the gallery. Image zoom. Real document downloads (catalogue, TDS, test reports, certificates) plus packaging options.
- **Home**: hero **slider** (admin-managed slides, WebP desktop and mobile images with srcset, first slide preloaded, the rest lazy-loaded). Sections **Most Inquired**, **Trending**, **Recommended**, shown as one-card swipe carousels on mobile and rows with arrows on desktop.
- **Shop order**: pinned/campaign products → most inquired (last 30 days) → recommended → rest. Products without an image go last. Admin **"Incomplete products"** list.
- Image pipeline: uploads converted to WebP automatically, with alt text required.
- URL change for products if D9 = yes (301s from old URLs).

**3B — SEO standard and blogs**
- Title/description **templates per page type** with the brand at the end, editable (C12). **SEO panel** on every page, product, category, blog and city page: title, description, slug, canonical, noindex, focus keyword, OG image, FAQs.
- **Automatic 301 on every slug change** (pages, categories, blogs, cities).
- Schema: Organization site-wide, WebSite + SearchAction, CollectionPage/ItemList on shop and category pages, LocalBusiness. **Default OG image 1200×630**. Twitter/X card tags.
- **robots.txt editor** with AI-crawler switches (GPTBot, ClaudeBot, PerplexityBot, Google-Extended), **image sitemap**, **llms.txt**.
- **SEO checker** (missing or duplicate titles, H1, alt text, thin content) and a **broken-link report**.
- **Blogs**: move to `/blog/{slug}` (C13). Auto TOC, key-takeaways box, FAQ block, conclusion CTA, **author profiles** (bio, credentials, author page), updated date, in-content images, **product cards** linked to blog categories (or picked per post), sticky sidebar blocks chosen per post, **inline lead/inquiry forms** (top/middle/bottom), drafts, preview, scheduling, revision history, tags with archive pages, RSS.
- Rewrite the 6 starter posts to 1,200–2,000 words each, answer-first with FAQs.
- E-E-A-T content from D8: About page (story, years, factory, team, certificates), testimonials, client logos.

**3C — Multi-city pages**
- Category templates (one per tile collection) with {city}, {state} and {category} placeholders, and **3+ text variants** rotated across cities.
- **City master list** (city, state, country, slug, on/off, nearby areas, local phone, delivery time, local FAQs, intro, image) with CSV import.
- Generated pages, e.g. `/pgvt-tiles-supplier-in-ahmedabad`: real 200 pages, real 404 for invalid combinations, templated H1/title/meta, products, city FAQs, inquiry form, city WhatsApp message, breadcrumbs, nearby cities, LocalBusiness/Service schema with areaServed. **No lead banner.**
- City hub page per category, top cities in the footer, **city sitemap** (split at 50,000 URLs), noindex per city, leads and visits reported per city.
- Start with the D10 priority cities only.

**Checklist items closed:** 9, 12–15, 49–57, 66–81.

### Phase 4 — B2B multi-step inquiry (section 12)
- One pop-up on every Inquiry button (card, product page, blog, city page), with a progress bar ("Step 2 of 4"):
  1. mobile/email → customer created and the inquiry saved at once;
  2. quantity (sq m or boxes) + size + when needed;
  3. finish or customisation + message;
  4. company name, business type (dealer / builder / architect / importer), delivery city or port.
- Steps 2–4 optional with **Skip**, and each answer saved to the same inquiry as it is given. Known visitors start at Step 2. Thank-you screen inside the pop-up.
- Lead score bonus when Steps 2–3 are completed.

**Changes to existing:** C2 (replaces the current quick-enquiry pop-up).
**Checklist items closed:** 29.

### Phase 5 — Campaigns and tracking tags (sections 7, 10)
- **Campaigns** admin: targeting by country, state and city (IP), audience (new visitor / known customer / dealer / B2B), day and time window, start/end dates; content = banner (headline, text, WebP image, CTAs), offer text, featured products, video, top 3–4 recommended products; create, edit, duplicate, activate/deactivate, delete, **priority**, **default banner**. The hero slider and "Recommended" rows follow the matching campaign. Banner form submissions record the campaign.
- **Tracking & Tags** settings: GTM, GA4, Google Ads (+ labels per event), Meta Pixel (+ Conversions API token), LinkedIn, Clarity, Bing UET, TikTok, Hotjar, Search Console/Bing verification, and custom head / body-start / body-end code. Each has an on/off switch and an ID-format check; marketing tags load only after cookie consent; no double loading via GTM; every change is logged and alerts the admin.
- **Event tool**: dataLayer events (view_item, view_item_list, generate_lead, sign_up, contact) with product ID, name and value. Map or switch off each event per platform. **Debug mode** and **recent-events log**. Server-side Meta CAPI and GA4 Measurement Protocol with the same event ID.

**Checklist items closed:** 10–11, 24–25.

### Phase 6 — Customer dashboard and analytics (sections 14.5–14.6, 16, 18.2)
- **Customer dashboard** with a collapsible sidebar: Overview, **Inquiries** (conversation thread with sales-team replies), Profile & contact (completion bar, OTP-verified email/mobile change), **Support tickets**, Products, Contact us, Logout, plus the D6 extras (e.g. Quotations, Sample requests, Documents, Tile calculator, Notifications).
- Admin replies to inquiries and tickets appear in the dashboard and trigger email (and WhatsApp once the API is connected). Every notification is logged.
- **Lead scoring**: admin-editable weights and Hot/Warm/Cold thresholds, a suggested sales approach shown on each customer, and active-time rule (pause after 15 s idle or hidden tab).
- **Customer list**: default sort by last visit; filters for score, source, visit and registration dates, country/city, campaign, form type, product viewed.
- **Customer view**: visit-timeline chart with gap days, product-interest chart (views + active time), forms, inquiries with steps, tickets, tracked links.
- **Recommendation engine** (daily job): regional most-inquired products, 7/30-day and same-period-last-year trends, the visitor's own history, similar visitors, and a **season/festival calendar** per region (e.g. Diwali renovation season, monsoon → anti-skid and outdoor tiles). "Why recommended" view and admin override. Falls back to campaign products and top products while data is small.
- Security Centre additions: failed-login, form-spike, new-admin and tag-change alerts; admin action log; vulnerability advisories feed; uptime check.

**Checklist items closed:** 37–38, 43–47, 54, 63.

### Phase 7 — Testing and launch (sections 19, 20, 23)
- Full acceptance checklist (Section 23) walked page by page on desktop, Android and iPhone.
- Security: dependency audit, OWASP ZAP scan, header check, access-control tests (customers can only see their own data), 2FA and lockout test, restore-from-backup test.
- Speed: Lighthouse / PageSpeed on home, category, product, blog and city pages (LCP < 2.5 s, INP < 200 ms, CLS < 0.1).
- SEO: Rich Results Test for every schema type, SEO checker clean, broken-link report clean.
- Go-live: real domain + Cloudflare (D7), `APP_URL` / `APP_DEBUG=false`, force HTTPS, cron job, mail settings, **"Let Google list this website" on**, submit sitemaps (main, images, cities) to Google Search Console and Bing Webmaster Tools, uptime monitor, handover notes (defaults used, admin guide).

**Checklist items closed:** all remaining, including 58–61, 63–64 and 70.

---

## 6. Not applicable (B2B catalogue site)
Sections 5.2, 10.3, 11, 13; checklist items 17, 26–28, 30–32, 62. They can be added later if you ever sell online.

---

## 7. Next step
Please answer **D1–D10** (short answers are fine) and approve **Phase 1**. After each phase is deployed, I'll mark its checklist items as done in this document.
