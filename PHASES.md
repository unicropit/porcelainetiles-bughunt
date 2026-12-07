# Unicrop Biochem — B2B Store with Lead Journey Tracking

B2B website for unicropbiochem.com, built like a B2C e-commerce store (catalogue, filters,
product pages, a cart) with **no payment gateway**. The cart turns into an **enquiry / quote
request**, and every visitor is tracked anonymously until they become a lead.

## Recommended stack

| Layer | Choice | Why |
|---|---|---|
| Backend | Laravel 12 (PHP 8.2+) | Same PHP/Apache hosting the old seoCRM ran on, so no server change needed |
| Database | MySQL 8 / MariaDB | Available on shared hosting; handles the event tables well with indexes |
| Frontend | Blade + Tailwind CSS + Alpine.js | Server-rendered pages are good for SEO and fast on mobile |
| Admin | Custom Blade admin (or Filament 3) | Customer list, journey timeline, analytics |
| Tracking | First-party JS (~3 KB) + `/t` collect endpoint | No third-party cookies; works with ad blockers better than GA |
| Queue | Laravel database queue + cron | Notifications and the daily rollup of analytics |

---

## Phase 0 — Clean slate ✅
- Remove the old SEO CRM: Laravel code, migrations, seeders, views, tests, and the helper scripts.
- Replace them with one static "coming soon" landing page (`index.html`) in the new theme.
- A hardened `.htaccess` that blocks dotfiles and sends unknown URLs to the landing page.
- **Server steps (manual, see README):** drop the old database, delete `vendor/`, `.env` and `storage/` on the server.

## Phase 1 — Foundation and theme ✅
- Fresh Laravel 12 install set up for Hostinger Git deploy: repository root is the web root, no build step,
  and a web installer at `/install` (generates APP_KEY, migrates, creates the first admin) for hosting without SSH.
- Design system: colours, type, buttons, product card, header with mega-menu, footer, mobile drawer, floating WhatsApp button.
- Admin panel: login with rate limiting, roles (Admin, Sales, Viewer), dashboard with launch checklist, user management, profile.
- Site settings in 5 tabs: General (logo, favicon), Home page text, Contact (phones, WhatsApp, emails, address, map),
  Social links, SEO (meta, Search Console, GA4).
- Public pages: Home, Products + 16 category pages (preview until Phase 2), About, Contact, Privacy, Terms, 404.
- SEO basics: per-page meta, Open Graph, canonical URLs, Organization JSON-LD, `/sitemap.xml`, `/robots.txt`.
- Click hooks (`data-track`) on WhatsApp, call and email buttons, ready for Phase 4 tracking.

## Phase 2 — Catalogue (e-commerce structure) ✅
- Categories → sub-categories, brands, crops, product attributes (form, pack size, composition).
- Product page like a shop: image gallery, pack-size variants, MOQ, dosage, crop use, TDS/MSDS PDF
  downloads, FAQs, related products, reviews/testimonials.
- Listing pages with filters (category, crop, form, pack size), sort, search with autosuggest.
- **Buttons on each product:** "Add to Enquiry Cart", "Get Quote", "WhatsApp" (message pre-filled with product name + URL).
- Import the existing products/categories from the current unicropbiochem.com (via its admin API/MCP), with images.
- SEO basics: slugs, meta, Open Graph, `Product` schema.org JSON-LD (no price, `availability` only), sitemap.xml.

**Delivered:** 16 categories and 239 products imported (names and categories from the old site; photos and
descriptions are added in Admin → Products). Shop-style listing with category, form, search and sort filters; product
page with gallery, pack-size picker, quantity, MOQ, tabs (overview, composition, usage, downloads), related products,
sticky mobile action bar and a WhatsApp message that includes the chosen pack and quantity. Header search with live
suggestions. Old product URLs 301-redirect to the new ones. Admin: products (photos, gallery, pack sizes, PDFs, SEO),
categories (icon, order, visibility) and **System & updates**, which runs database updates and the catalogue import from the browser.

## Phase 3 — Enquiry cart and lead capture ✅
- Enquiry cart (session-based, like a shopping cart): add/remove, quantity, pack size, notes.
- "Checkout" = quote request form (name, company, phone, email, GST no., city/state, message). No payment.
- Every form feeds one `leads` table: product enquiry, quote/cart, contact, callback, newsletter, bulk/distributor enquiry.
- Customer is created or matched by phone/email; repeat submissions attach to the same customer.
- Notifications: email to sales, optional WhatsApp/SMS alert, thank-you email to the customer.
- Spam protection: honeypot, rate limit, optional reCAPTCHA/Turnstile.

**Delivered:** session enquiry cart (add from product pages and cards without reloading, header badge, pack size,
quantity and notes per line) whose "checkout" is a quote form. Contact form with enquiry type (general, product, bulk,
dealership), home-page callback form and footer newsletter signup. Every form creates a lead with a reference number
(UB2600001…) and a customer matched by phone (last 10 digits) or email, so repeat enquiries join one customer.
Email alert to sales and an optional confirmation to the customer (mail failures never lose the lead). Honeypot +
time-trap spam filter (stored under a Spam tab, no alerts) and 6-per-minute rate limit. Admin: Leads list with status
tabs, search, filters and CSV export; lead page with products, pipeline status, assignee, notes, call / WhatsApp /
email buttons and earlier enquiries; Customers list and profile with products of interest; dashboard widgets.
Admin and Sales work leads, Viewer can only view.

## Phase 4 — Visitor tracking and customer journey (the core CRM) ✅
- **Anonymous token:** on first visit a random `visitor_id` (UUID) is set in a first-party cookie + localStorage.
  A `session_id` groups each visit (30-minute inactivity timeout).
- **Events tracked:** page view, product view (with time on page and scroll depth), category/filter use, search terms,
  add/remove from enquiry cart, WhatsApp click, call click, PDF download, form start/abandon, form submit.
- **Attribution per session:** UTM parameters, referrer, landing page, device, browser, city (IP geo lookup, IP not stored raw).
- **Stitching:** when the visitor submits a form, every earlier event under that `visitor_id` is linked to the new
  customer, so the full pre-lead journey shows up.
- **Return visits:** later visits from the same token appear on the customer's timeline ("Returned after 6 days, viewed X").
- Admin → **Customers** list (source, last seen, lead score, products of interest, status), and
  **Customer detail**: a timeline of every session and event, products of interest ranked by engagement, all enquiries.
- Consent banner + privacy policy update (needed for tracking; see suggestions).

**Delivered:** first-party tracking with no third-party scripts. A random visitor token (`ub_vid`, 2 years) and a visit cookie
(`ub_sid`, 30-minute idle timeout). The server records every page, product, category and search view with UTM, referrer,
source (Google, Facebook, WhatsApp…) and device. A small beacon adds time on page, scroll depth and WhatsApp, call,
email, quote and download clicks; add-to-cart and enquiries are recorded server-side. When someone enquires, their
browser is linked to the customer, so earlier and later visits appear on the customer page as a visit-by-visit timeline,
with "most engaged products" ranked by views, time, cart adds and clicks. Leads show "what they did before enquiring".
New **Visitor journeys** page (anonymous and known visitors, returning filter, live "on the site now"), and dashboard traffic and
top products. Bots, signed-in staff and visitors who click "No thanks" on the cookie notice are not tracked. Everything can be
switched off in Settings → Tracking & privacy.

## Phase 5 — Personal tracked links (SMS / WhatsApp / Email) ✅
- From a customer's page, sales can generate a **personal short link**, e.g. `unicropbiochem.com/l/Ab3xK9`,
  pointing to any product, category or page.
- Each link records the channel (WhatsApp, SMS, email, other), who created it, and an expiry date.
- When opened: the visit is tied to that customer (even on a new device), the channel is logged,
  and sales get a "Customer opened your link" alert.
- Link report: sent → opened → products viewed → re-enquired.

**Delivered:** "Send a tracked link" on every customer and lead page: pick a product, category or page and a channel, and
get a short `/l/xxxxxxxx` link (8 random characters, expires after 30 days by default). One-tap **Send on WhatsApp / SMS /
email** buttons open with the customer's number and a ready message. Opening the link ties that phone or browser to the customer
(flagged "new device"), starts a visit credited to the channel, shows "Opened tracked link" on the journey and emails the
team member who sent it on first open. WhatsApp and Facebook link previews don't count; forwarded links never move a browser that
belongs to another customer; expired links still open the page but aren't credited. **Tracked links** page with open rate per
channel, filters, campaign links (for WhatsApp status, posters, ads) and "switch link off"; recent opens on the dashboard.

## Phase 6 — Analytics dashboard ✅
- Overview: visitors, sessions, leads, conversion rate, top sources/UTMs, top products by views vs. enquiries.
- Funnel: visit → product view → cart → enquiry.
- Product interest heatmap by state/city and by crop.
- Customer analytics: new vs. returning, hot leads (score), silent leads to re-engage.
- Link and channel performance (WhatsApp vs. SMS vs. email).
- CSV/Excel export.

**Delivered:** Admin → **Analytics** with one date-range row (today, 7/30/90 days, 12 months or custom) that scopes everything:
KPI tiles with change vs the previous period (visitors, enquiries, visitor→enquiry %, cart adds, WhatsApp clicks, link
opens); visitors and enquiries per day (hover tooltips + table view); funnel (visited → viewed product → buying interest →
enquired); traffic sources with enquiries credited to the visit they came from, and UTM campaigns; product table (views,
viewers, average time, cart adds, WhatsApp/call, enquiries, viewer→enquiry %); category interest; top searches; enquiries by
state and city; enquiry types; new vs returning and device; tracked links by channel (open rate, enquired after opening);
**Hot right now** (customers active this week, scored) and **Gone quiet** (open enquiries silent 14+ days, with a Send link
button). CSV export of daily, products, sources and locations.

## Phase 7 — Sales CRM workflow ✅
- Lead status pipeline (New → Contacted → Quoted → Won/Lost), assign to sales staff, notes, follow-up reminders.
- Lead scoring rules (e.g. +10 product view > 60 s, +25 WhatsApp click, +40 return visit within 7 days).
- Quote builder: turn an enquiry cart into a PDF quotation, then send it by email or as a tracked WhatsApp link.
- Optional: WhatsApp Business API integration, dealer/distributor login with price lists.

**Delivered:** **Pipeline** board (New → Contacted → Quoted → Won / Lost, with "Assigned to me" and a reason when a lead is lost).
**Lead score** 0–100 per customer from their journey (long product views, cart adds, WhatsApp / call clicks, return visits,
tracked-link opens, enquiries), shown as hot / warm / cold with filters on Customers. **Follow-ups**: schedule a call, WhatsApp
or visit from any lead, then mark it done or snooze it. The Follow-ups page shows overdue, today and upcoming, and a daily
email lists each person's follow-ups due today. **Quotation builder**: turn an enquiry cart into a quotation (numbering
Q/26-0001, pack, HSN, quantity, rate, GST per line, discount, freight, terms and bank details from Settings → Quotations). It
produces a PDF with ₹ amounts and sends a tracked link by WhatsApp, SMS or email. The customer opens an online quotation page
with a **Download PDF** button and **Accept / Decline** buttons. Sales see when it was viewed and get an email when the customer answers;
accepting marks the lead Won. Expired quotes can't be accepted. The cron job `php artisan unicrop:daily` refreshes scores and sends
reminders, and it can also be run from System & updates.

**Gap fixes (phases 2–6):** product FAQs (also as FAQ rich results), a crop filter on the catalogue, form-start tracking
("started a form but didn't send it"), enquiries by state per product in Analytics, and a form-abandon count.

## Phase 8 — Hardening and launch ✅
- Performance (image WebP, caching, CDN), Lighthouse ≥ 90 on mobile.
- Security review, backups, error monitoring, uptime check.
- 301 redirects from old unicropbiochem.com URLs, Google Search Console, GA4 alongside first-party tracking.
- Data retention job (e.g. anonymous events older than 13 months are deleted).
- Go-live on unicropbiochem.com.

**Delivered:** a **Go-live checklist** on System & updates. It checks https, debug mode off, email sending, the daily cron, a recent
backup, error alerts, contact details, redirects, Search Console, GA4, search-engine access and the private admin link, with the fix
for each item. **Search engines are kept out until launch**: robots.txt, a noindex tag and header stay on until Settings → SEO →
"Let Google list this website" is switched on, so the seo.finchbyte.com test copy never competes with unicropbiochem.com.
**Redirects** (admin): paste old addresses and their new pages (full URLs or paths; case, domain and trailing slash ignored), and the
old addresses get permanent 301 redirects with a hit count. A **Not found recently** list shows addresses that got "page not found",
with a one-click Redirect button. **Backups**: the daily job makes a gzipped SQL backup and keeps the last 7 (Settings → Backups &
alerts). You can also click **Back up now**, download any backup (restore through phpMyAdmin → Import) and download all photos and PDFs as a zip.
**Privacy clean-up**: anonymous visitor history older than 13 months (changeable) is deleted; customers' journeys are kept.
**Error alerts** by email (at most once an hour per error) and a **Recent errors** list. **Uptime**: `/up` also checks the database,
for UptimeRobot or similar. **Speed**: uploaded JPEG/PNG photos are resized to 1600 px and saved as WebP (phone photos are turned
upright), the main product photo loads first, and gzip compression plus long browser caching apply to versioned CSS and JS.
**Security**: nosniff, frame, referrer and permissions headers, HSTS on https, and no caching or indexing of admin, quotation and link pages.

## Old website content import ✅
Taken from the old site's database export and its code repository (for the photos):
- **Products (239):** description, composition, dosage and "how it works" steps, cleaned of the old inline styles and split into the
  product tabs; 3–4 FAQs each, built from the product's own data; **new SEO titles** (unique, ≤ 60 characters) and **descriptions**
  (unique, ≤ 155; 64 hand-written where the old text was weak or wrong). 236 main photos and 279 gallery photos (WebP, `uploads/legacy`).
- **Categories:** description, image and SEO title/description.
- **Blog:** 125 posts at their old addresses (`/{slug}`), list at `/blogs`, admin editor, BlogPosting schema, sitemap, and
  "products mentioned in this article".
- **Pages:** shipping and refund policies (privacy and terms stay the new site's own).
- **Old addresses:** ~50 redirects (/aboutus, /contact-us, /product-category/…, broken old blog links). The 11,325 script-made city pages
  (`/{type}-supplier-{city}`) 301 to their category until city pages are rebuilt.

- **Product page layout like the old site:** hero badge, subtitle, three key figures and labels on the photo; an "On this page" bar;
  How it works (main ingredient, features, picture, process steps); In the field (picture with labels, timeline, figures);
  stage-by-stage cards and a highlight box; key benefits; usage & dosage (dose card, pro tip, steps, ideal for); product details
  tabs; MSDS / COA / brochure downloads; a closing "Get the best price" banner with trust badges. Filled for the 160 products that
  had these sections on the old site, editable in Admin → Products → *Product page sections*.
  The ~315 section pictures weren't in the old code repository: the import button downloads them from the old site on the server,
  a batch per click, so it must be done **before** the domain moves.

- **Named after the active ingredient (what buyers search for):** 175 products renamed, e.g. *Master 40* → **Paclobutrazol 40% SC**
  (brand kept as "Brand: Master 40", searchable, in the product schema). New addresses (/product/paclobutrazol-40-sc) with 301s
  from the old ones, brand-free headings and text, SEO titles "… Manufacturer & Supplier in India" and descriptions
  "Paclobutrazol 40% SC (Master 40) …". Full product pages take the clean address; bulk-supply duplicates move to "-bulk".
  The list is `database/data/legacy/renames.json`; spelling fixed (Paclobutrazol, Triacontanol).

- **"Send enquiry" pop-up** (product pages, cards, mobile bar, closing banner): a new visitor gets a 4-field form (name, mobile,
  quantity, email); a visitor we already know (earlier enquiry or personal link) is sent in one click, then asked at most three
  optional questions — quantity plus only the contact details still missing — which are added to the same enquiry. A repeat
  click within an hour doesn't create a duplicate. The enquiry cart stays for multi-product quotes.

Run it from Admin → System & updates → **Import old website content** (only fills empty fields; safe to repeat).
The conversion script is `database/data/legacy/extract.py` (re-run it on a newer export to refresh the JSON).

---

## Suggestions

1. **Call the cart an "Enquiry Cart" / "Quote Basket".** It keeps the e-commerce habit while making it clear that no payment is taken.
2. **Show "Price on request" or a price range** rather than hiding price entirely. B2B buyers bounce less when they see a signal.
3. **Put the WhatsApp number in settings**, and pre-fill each message with the product name, pack size and a tracked link,
   so a WhatsApp chat can be matched back to the visitor's journey.
4. **Consent and privacy:** India's DPDP Act 2023 applies to personal-data tracking. Show a short consent banner,
   keep anonymous analytics minimal before consent, and never store raw IPs.
5. **Personal links should expire** (e.g. after 30 days) and use random tokens, never customer IDs, so a forwarded link can't be guessed or enumerated.
6. **Use GST number and pincode fields** in the quote form. They help qualify dealers and plan dispatch.
7. **Downloadable TDS/label PDFs gated by phone number** make a strong lead magnet for agro products.
8. **Multilingual later (Hindi + regional)** for farmer/dealer audiences. Plan slugs and content tables for it from Phase 2.
9. **Keep tracking data in separate tables** (`visitors`, `visits`, `events`) with a nightly rollup, so the admin stays fast as events grow.
