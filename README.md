# Porcelain Tiles — B2B Inquiry Website

A B2B lead-generation website for a porcelain tile manufacturer in Morbi, for the **Indian market**, in a black / charcoal / white
theme. It browses like a shop (collections, finish / size / application filters, product pages) but has **no cart, no quantities
and no payment**: every button leads to an inquiry, a callback or WhatsApp, and every visitor's journey is tracked until they
become a lead.

**Current state: all phases of `docs/REQUIREMENTS-GAP-AND-PHASE-PLAN.md` are built** (requirements v2.3). What the owner still has
to supply and switch on is in [`docs/HANDOVER.md`](docs/HANDOVER.md) — above all the real company details, which are placeholders.

Main features:
- **Lead capture everywhere:** Business Inquiry and Callback buttons in the menu bar, lead banner, 4-step inquiry pop-up on every
  product (saved at step 1), inline forms in blog posts and city pages, mobile footer bar (Home, Products, WhatsApp, Call).
- **One field for mobile or email** with country picker (India +91 by default); every form signs the customer in.
- **Customer dashboard** (`/account`): inquiries with sales replies, tickets, quotations, profile (changes confirmed by a code),
  and a **tile requirement calculator** (area → tiles and boxes, with wastage) instead of quantities.
- **SEO:** templated titles with the brand, SEO panel on every page, automatic 301s, schema, image sitemap, robots.txt with AI
  crawler switches, `llms.txt`, SEO checker and broken-link report.
- **Blog** at `/blog/{post}` (6 long guides), authors, FAQs, tags, RSS, drafts, scheduling, revisions.
- **City pages** such as `/pgvt-tiles-supplier-in-ahmedabad` (30 cities × 8 collections) with hubs and a city sitemap.
- **Campaigns & banners** by state / city / audience / time, **recommendations** (most inquired, trending, for you, seasons).
- **Tracking & tags** (GTM, GA4, Ads, Meta + Conversions API, LinkedIn, Clarity, Bing, TikTok, Hotjar) with consent.
- **Sales CRM:** leads, pipeline, scores (editable weights), follow-ups, quotations, tickets, tracked links, analytics.
- **Security:** private admin address, 2FA for admins, audit log with alerts, Security centre, package advisories, HSTS, CSP.

---

## Deploying on Hostinger (hPanel → Advanced → Git)

The repository root is the web root (`public_html`), so there is no `public/` folder.
`index.php` and `.htaccess` sit at the top and `.htaccess` blocks the application folders.

### First-time setup (no file editing)

1. **Create a MySQL database.** hPanel → Databases → MySQL Databases: type a database name, user and password, click **Create**.
2. **Choose PHP 8.2 or newer.** hPanel → Advanced → PHP Configuration.
3. **Deploy.** hPanel → Git → ⋮ → **Deploy** (Hostinger runs `composer install`; check **View latest build output**).
4. **Open `https://your-site/install`.** Enter the database name, user and password from step 1, your name and email,
   and click **Install website**. It writes `.env` (with a fresh `APP_KEY`), creates the tables, imports the catalogue,
   creates your admin and shows your **private admin link** (`/manage-xxxx/access/…`) — bookmark it. No ID or password needed.
   The admin lives at a random private address (`ADMIN_PATH` in `.env`) and asks admins to set up two-factor sign-in.
   The installer then locks itself.
5. **Fill in Settings** in the admin (logo, phone, WhatsApp, email, address, map).

Until step 4 is finished, every page redirects to `/install`. On Hostinger the database name and user must start
with your account prefix (like `u123456789_`), which proves the person installing owns the hosting.

If you prefer to write `.env` yourself (copy `.env.example`), the installer instead asks for its `INSTALL_TOKEN`.
`ADMIN_ACCESS_TOKEN` in `.env` is the secret in your admin link — empty it to turn the link off before launch
(set a password first in Admin → My profile).

**Sign in with Google:** add `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` to `.env`, and in Google Cloud Console add
`https://your-domain.com/auth/google/callback` to the OAuth client's *Authorised redirect URIs*. The button then shows on
the admin login page. Only emails that already have an active admin account get in, and two-factor still applies.

### AI assistant connector (MCP)

The site has a built-in [Model Context Protocol](https://modelcontextprotocol.io) server at `/mcp`, so Claude (or another
MCP client) can do everything the admin panel does: leads, follow-ups, customers, quotations, tickets, tracked links,
products and collections, pages, blog, city pages, campaigns, banners, seasons, redirects, settings, team members,
SEO checker, security centre and system tasks — 107 tools in all.

1. In `.env` add `MCP_TOKEN=` followed by a long random value (32+ characters; e.g. run `php -r "echo bin2hex(random_bytes(24));"`).
   Optionally add `MCP_USER_EMAIL=` with the team member it should act as; without it, it acts as the first active admin.
   A Sales or Viewer account only gets the tools that role has in the panel.
2. In Claude: **Settings → Connectors → Add custom connector**, URL `https://your-domain.com/mcp/<MCP_TOKEN>`.
   Clients that can send headers can use `https://your-domain.com/mcp` with `Authorization: Bearer <MCP_TOKEN>` instead.

Every tool runs the panel's own controller code, so validation, HTML clean-up, image conversion, emails to customers and
the audit log are the same as clicking Save. Each change is logged in Security centre as `mcp.<tool>`. Update tools only
change the fields sent. Files (photos, PDFs, CSV) can be given as an https link or base64; links to private network
addresses are refused. To switch the connector off, empty `MCP_TOKEN`; to cut off a client, change it.

### Automatic deploys (no clicking)

1. hPanel → Websites → your site → **Advanced → Git** → turn on **Auto Deployment** and copy the **Webhook URL** it shows.
2. GitHub → this repository → **Settings → Secrets and variables → Actions → New repository secret**:
   name `HOSTINGER_WEBHOOK_URL`, value = that URL. (Or send the URL to your developer to set it.)

From then on every push to `main` runs the tests and, if they pass, deploys. Database updates are applied by the
site itself on the first visit after the deploy (turn off with `AUTO_UPDATE=false` in `.env`).
GitHub → **Actions** shows each run; a red run means the tests failed and nothing was deployed.

### Later updates

Push to `main` → hPanel → Git → **Deploy** (or turn on **Auto Deployment** and add its webhook URL
in GitHub → Settings → Webhooks). Then sign in to `/admin`: if the new version needs database changes a yellow
banner appears — open **System & updates** and click **Run database updates** (SSH alternative: `php artisan migrate --force`).

**Upgrading the existing site to this version:** just deploy. On the first visit the database updates run by themselves:
new tables, the long blog posts (only posts nobody edited are replaced), 30 cities, starter banners and seasons.
The admin stays at `/admin` until you add `ADMIN_PATH=manage-something-private` to `.env`; admins are asked to set up
two-factor sign-in on their next visit (Settings → Security → Two-factor sign-in). See `docs/HANDOVER.md`.

### Receiving lead emails

New-lead alerts go to Settings → Leads & alerts (or the sales email). To actually send email, set the mail
settings in `.env` with a Hostinger mailbox (hPanel → Emails):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=no-reply@your-domain
MAIL_PASSWORD=the-mailbox-password
MAIL_FROM_ADDRESS=no-reply@your-domain
```

With the default `MAIL_MAILER=log` no email leaves the server, but every lead still appears in Admin → Leads.

### Daily job (scores, reminders, clean-up, backup)

hPanel → Advanced → **Cron Jobs** → Custom: add `php /home/<your-user>/domains/<your-domain>/public_html/artisan unicrop:daily`
to run **every hour**. It refreshes lead scores and recommendations, emails each person their follow-ups due today, anonymises
visitors who left without giving contact details, deletes old anonymous history, checks packages for security advisories, checks
links weekly, refreshes the visitor-location database (with a MaxMind key) and makes one database backup a day (last 7 kept in
`storage/app/backups`, optionally emailed off-site). Without cron, click **Run now** in Admin → System & updates.

### Tile catalogue

The collections, designs, sizes, surfaces, technical data, packing, FAQs and SEO text come from `database/data/catalog.json` —
the **Porcious product catalogue** (29 glazed porcelain designs in PGVT and GVT, 10 porcelain mosaics) — and are imported on
install (Admin → System & updates → **Import catalogue** adds anything missing; edits are never overwritten). The product photos in
`assets/tiles/porcious/` (tile faces and room photos) were cut from the catalogue PDF. The existing site switches to this catalogue
on the first visit after the deploy (`2026_10_17_000001_import_porcious_catalogue.php`): the earlier placeholder designs are removed
(leads keep the product names), empty collections are hidden and their addresses redirect. A site first installed with the old agri-input
catalogue switches to the tile catalogue by itself on the first visit after the deploy
(`database/migrations/2026_10_10_000001_switch_to_porcelain_tiles.php`); leads and customers are kept.

### Protection against bots and hacking

Built in, nothing to set up:
- **Form spam:** every form has a hidden trap field, a signed time stamp and a JavaScript proof. It also checks for bot
  programs, links or code in names, spam words, more than 20 sends per day from one address and the same message repeated.
  Caught messages are still saved as leads marked **Spam**, with the reason shown, so nothing real is lost.
- **Code injection:** HTML typed in the admin (product, category, blog and page text) is cleaned, so scripts, iframes and
  forms are dropped. Pages send a Content-Security-Policy. The `uploads` folder can never run PHP or scripts.
- **Tamper alarm:** every hour the daily job fingerprints all code files. A file that is changed or added without a deploy,
  or that contains typical malware code, is listed in Admin → System & updates → **Security check** and emailed to the
  *error alert* address. A PHP or script file found in `uploads`/`assets` is moved to `storage/app/quarantine`.
- **Admin sign-ins** from a new place send an email alert (Settings → Security).

Optional: for an "I am human" tick box, create a free Cloudflare Turnstile widget and paste its site key and secret
key in Settings → Security.

### Going live on your domain

1. Admin → System & updates → **Go-live checklist**: fix every red item.
2. Point the domain at this hosting, then in `.env` set `APP_URL=https://your-domain.com` and `APP_DEBUG=false`; hPanel → SSL → Force HTTPS.
3. Admin → **Redirects**: add old pages that had Google traffic (old `/product/…` addresses already redirect). Keep an eye on "Not found recently".
4. Settings → SEO: turn on **Let Google list this website**, add the Search Console code, then submit `/sitemap.xml` and
   `/sitemap-cities.xml` in Search Console. Run Admin → **SEO checker** and fix the red items.
5. Add a free uptime monitor (e.g. UptimeRobot) for `https://your-domain.com/up`.

### Left over from the old seoCRM

If the old CRM's files are still on the server, delete `.env` (then recreate it from step 4),
`storage/framework/sessions/*` and `bootstrap/cache/*.php`. Also drop the old database, or
create a new one.

---

## Local development

```bash
composer install
cp .env.example .env        # set DB_CONNECTION=sqlite, DB_DATABASE=/absolute/path/db.sqlite, APP_DEBUG=true
touch /absolute/path/db.sqlite
php artisan key:generate
php artisan migrate --seed
php artisan unicrop:admin you@example.com --name="Your Name"
touch storage/app/installed.lock   # skip the web installer
php -S localhost:8000 index.php    # static files: use a router script, or `php artisan serve`
```

Tests: `vendor/bin/phpunit`

## Where things are

| Area | Location |
|---|---|
| Public routes / admin routes | `routes/web.php` |
| Web installer | `routes/install.php`, `app/Support/Installer.php` |
| Settings fields (tabs, labels, validation) | `config/unicrop.php` → `settings` |
| Tile catalogue (import source) | `database/data/catalog.json`, `database/seeders/CatalogSeeder.php` |
| Tile finishes (Finish filter) | `config/unicrop.php` → `product_forms` |
| Imported product list | `database/data/catalog.json`, `database/seeders/CatalogSeeder.php` |
| Catalogue pages | `app/Http/Controllers/Site/CatalogController.php`, `ProductController.php`, `resources/views/site/catalog.blade.php`, `product.blade.php` |
| Admin updates page | `app/Support/Updater.php`, `app/Http/Controllers/Admin/SystemController.php` |
| Lead capture (all forms) | `app/Support/LeadService.php`, `app/Support/SpamGuard.php`, `app/Http/Controllers/Site/LeadController.php` |
| 4-step inquiry pop-up | `app/Http/Controllers/Site/InquiryController.php`, `resources/views/partials/inquiry-modal.blade.php` |
| Mobile / email field, sign-in | `app/Support/ContactIdentity.php`, `CustomerSession.php`, `config/countries.php`, `resources/views/components/contact-field.blade.php` |
| Customer dashboard | `app/Http/Controllers/Site/AccountController.php`, `resources/views/site/account/` |
| Tickets, inquiry replies, message log | `app/Http/Controllers/Admin/TicketController.php`, `LeadController@reply`, `NotificationController.php`, `app/Support/Notifier.php` |
| Campaigns, banners, seasons | `app/Support/CampaignResolver.php`, `Admin/CampaignController.php`, `BannerController.php`, `SeasonBoostController.php` |
| Recommendations | `app/Support/Recommendations.php` (daily refresh + per visitor) |
| Tracking & tags, server conversions | `app/Support/TagManager.php`, `resources/views/partials/tags-head.blade.php` |
| SEO (titles, schema, panel, checker) | `app/Support/Seo.php`, `SeoFields.php`, `SeoChecker.php`, `app/Models/Concerns/RedirectsOnSlugChange.php`, `Site/SeoController.php` |
| City pages | `app/Support/CityPages.php`, `Site/CityController.php`, `Admin/CityController.php`, `database/data/cities.php`, `resources/views/site/city/` |
| Security centre, 2FA, audit | `Admin/SecurityController.php`, `app/Support/Advisories.php`, `Totp.php`, `AuditLog.php`, `SecurityAlerts.php` |
| Visitor tracking | `app/Support/Tracker.php`, `app/Http/Middleware/TrackVisit.php`, `app/Http/Controllers/Site/TrackController.php`, `assets/js/site.js` |
| Journeys (admin) | `app/Support/Journey.php`, `resources/views/admin/partials/journey.blade.php`, `app/Http/Controllers/Admin/VisitorController.php` |
| Tracked links | `app/Models/TrackedLink.php`, `app/Http/Controllers/Site/LinkController.php` (opens), `app/Http/Controllers/Admin/LinkController.php` |
| Analytics | `app/Support/Analytics.php`, `app/Http/Controllers/Admin/AnalyticsController.php`, `resources/views/components/chart/*` |
| Pipeline, follow-ups, lead score | `LeadController@board`, `app/Http/Controllers/Admin/FollowUpController.php`, `app/Support/LeadScore.php`, `FollowUpReminders.php` |
| Quotations | `app/Http/Controllers/Admin/QuotationController.php`, `Site/QuoteController.php` (customer page), `app/Support/QuotePdf.php`, `resources/views/quote/` |
| Launch tools (checklist, backups, errors) | `app/Http/Controllers/Admin/SystemController.php`, `app/Support/Backup.php`, `DailyJob.php`, `Retention.php`, `ErrorAlert.php`, `ErrorLog.php` |
| Product page sections (old-site layout) | `app/Support/ProductSections.php`, `resources/views/site/product/` |
| Blog | `app/Http/Controllers/Site/BlogController.php`, `Admin/BlogPostController.php`, `BlogAuthorController.php`, `resources/views/site/blog/`, `database/data/blog-posts.php` |
| Redirects / not-found log | `app/Models/Redirect.php`, `app/Support/Redirects.php`, `app/Http/Controllers/Admin/RedirectController.php` |
| Security headers, noindex until launch | `app/Http/Middleware/SecurityHeaders.php`, `.htaccess` |
| Form spam, HTML cleaning, tamper alarm | `app/Support/SpamGuard.php`, `HtmlSanitizer.php`, `IntegrityMonitor.php` |
| Leads & customers admin | `app/Http/Controllers/Admin/LeadController.php`, `CustomerController.php`, `resources/views/admin/leads`, `customers` |
| Settings service (`$settings` in every view) | `app/Support/Settings.php` |
| Public views | `resources/views/site`, `layouts/site.blade.php`, `partials/` |
| Admin views | `resources/views/admin`, `layouts/admin.blade.php` |
| CSS / JS (no build step) | `assets/css/site.css`, `assets/css/admin.css`, `assets/js/site.js` |
| Uploads (logo, product photos, PDFs) | `uploads/` (PHP execution disabled) |

### Roles

| Role | Can do |
|---|---|
| Admin | Everything: settings, pages, users |
| Sales | View and work leads (status, assignee, notes, replies, export), tickets and customers |
| Viewer | View leads and customers, read-only |
