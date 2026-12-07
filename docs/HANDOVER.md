# Handover: what is built and what you still need to do

The site now covers every phase of `docs/REQUIREMENTS-GAP-AND-PHASE-PLAN.md` (requirements v2.3), set up for the **Indian
market** in a **black / charcoal / white** theme. This page lists what you have to supply or switch on, and the few places
where the build differs from the requirements document.

## 1. Before launch: things only you can provide

| # | What | Where to change it |
|---|---|---|
| 1 | **Company details** (the site uses the placeholder "Porcelain Tiles Co."): name, tagline, logo, favicon, phone, WhatsApp number, sales/support email, factory address, GSTIN, business hours, map | Admin → Settings → **Brand**, **General**, **Contact** |
| 2 | **About page**: real story, years in business, factory and team photos, certificates you actually hold | Admin → Pages → About |
| 3 | **Trust badges** on product pages (now: "Direct from the Morbi factory, Delivery across India, GST invoice, Samples on request"). Add ISO / CE / BIS **only if you hold them** | Settings → Catalogue → trust badges |
| 4 | **Blog author**: the six posts are signed "Technical & Sales Team" with a generic bio. Put in a real person, role and experience | Admin → Blog → Authors |
| 5 | **Check these figures in the blog** before going live: the ₹-per-sq-ft price ranges in "Porcelain vs Vitrified vs Ceramic" and "GVT vs PGVT" (labelled as typical market ranges), and the tile weights per sq m in "Buying Tiles Direct from Morbi" | Admin → Blog |
| 6 | **Delivery times per city** (now typical truck times from Morbi, e.g. Ahmedabad 1–2 days, Kolkata 5–6 days) | Admin → City pages → each city, or CSV import |
| 7 | **Product photos**: the 39 catalogue products use images cut from the Porcious catalogue PDF (about 150 dpi — sharp on cards, a little soft when zoomed). Upload the original high-resolution photos when you have them, and a video where you have one | Admin → Products |
| 8 | **Home banners**: three starter slides use catalogue room photos. Replace with your own 1440 × 900 photos if you like | Admin → Home banners |
| 9 | **Default share image** (1200 × 630) for WhatsApp / Facebook previews | Settings → Brand |

## 2. Switch on after deploying

1. **Email (required).** Returning customers open their dashboard with a 6-digit code sent **by email**, and replies, tickets and
   lead alerts are emailed. Set the SMTP lines in `.env` (see README → Receiving lead emails). Without it, customers can't
   verify on a new device.
2. **Private admin address (existing site).** The live site keeps `/admin` until you add `ADMIN_PATH=manage-<something-random>`
   to `.env`. Bookmark the new address first. New installs get a random one automatically.
3. **Two-factor sign-in for admins** is required by default. On their next visit each admin is asked to scan a QR code with an
   authenticator app (Google Authenticator, Microsoft Authenticator…) and save the recovery codes. It can be relaxed in
   Settings → Security, but keep it on.
4. **Cron job** (hourly): `php …/public_html/artisan unicrop:daily` — scores, recommendations, reminders, clean-up, backups,
   security checks.
5. **Visitor location (state and city).** Campaigns by state/city and "Trending in your region" need the free **MaxMind
   GeoLite2** licence key (Settings → Location). Behind Cloudflare, the free "visitor location headers" also work.
6. **Off-site backup**: Settings → Backups & alerts → backup email.
7. **Tracking tags**: Settings → Tracking & tags (GTM / GA4 / Google Ads / Meta Pixel …). Choose the consent rule. For the Meta
   Conversions API and GA4 server events put `META_CAPI_TOKEN` / `GA4_API_SECRET` in `.env`.
8. **WhatsApp Business API** (optional): Settings → WhatsApp API and `WHATSAPP_API_TOKEN` in `.env` to send replies and ticket
   updates on WhatsApp as well as by email.
9. **Go live**: README → Going live on your domain, then turn on indexing, submit `/sitemap.xml` and `/sitemap-cities.xml`,
   run Admin → **SEO checker** and **Security centre → Check now**.

## 3. Where the build differs from the document (and why)

| Requirement | What was built | Reason |
|---|---|---|
| Delete anonymous visitor data when the session ends (16) | **Anonymised** by default (token and details removed, counts kept for charts); "delete" is an option in Settings → Tracking & privacy | Keeps analytics totals without keeping anything personal |
| OTP for sign-in / contact changes (14) | **Email** codes only | SMS / WhatsApp OTP needs a paid provider (MSG91 or the WhatsApp API). For mobile-only customers the team can create a 24-hour sign-in link on the customer page and send it on WhatsApp |
| Sign in from every form (8, 14) | Every form identifies the person; the **dashboard** needs the code (or a sign-in link) when the contact was typed on a new browser | Anyone could type someone else's number — this stops strangers reading another buyer's inquiries |
| Quantity in the dashboard | No quantities anywhere; a **tile requirement calculator** (area → tiles and boxes with wastage) in the dashboard and on product pages | As you asked |
| Product URL | `/products/{collection}/{design}`; old `/product/…` and `/category/…` addresses redirect | D9 in the plan |
| Blog URL | `/blog/{post}`; old `/{post}` addresses redirect | C13 in the plan |

## 4. How it was checked

- 160 automated tests (`vendor/bin/phpunit`), covering forms, inquiry steps, dashboard, tickets, campaigns, tags, SEO, blog,
  city pages, security and the upgrade migrations.
- The main public pages and all new admin screens were opened in a real browser at phone (390 px) and desktop width: no
  script errors and no sideways scrolling.
- The upgrade was run on a copy of a database from the current `main` branch: all updates applied, customers and leads kept,
  a blog post edited by the owner left alone, the other posts upgraded.
- `composer audit` found no advisories (from the local package cache — Packagist could not be reached from the build machine).
  After deploying, click **Security centre → Check now** once.
