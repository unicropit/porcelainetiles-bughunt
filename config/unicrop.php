<?php

return [

    /*
    | One-time web installer. It only runs while the lock file is missing and
    | the visitor knows INSTALL_TOKEN from .env.
    */
    'install_token' => env('INSTALL_TOKEN'),

    /*
    | Secret sign-in link: opening /admin/access/{ADMIN_ACCESS_TOKEN} signs in
    | as ADMIN_ACCESS_EMAIL (or the first active admin) and remembers the
    | device. Only works with a token of 32+ characters; leave it empty to
    | turn the link off.
    */
    'access_token' => env('ADMIN_ACCESS_TOKEN'),

    /*
    | Address of the admin panel (requirements 19.3: not the default /admin).
    | New installs get a random path; set ADMIN_PATH in .env to change it.
    */
    'admin_path' => trim((string) env('ADMIN_PATH', 'admin'), '/') ?: 'admin',
    'access_email' => env('ADMIN_ACCESS_EMAIL'),

    /*
    | AI assistant connector (Model Context Protocol) at /mcp. Off until MCP_TOKEN
    | (32+ characters) is set. It works as MCP_USER_EMAIL, or the first active admin,
    | and can do what that person's role can do in the panel.
    */
    'mcp' => [
        'token' => env('MCP_TOKEN'),
        'user' => env('MCP_USER_EMAIL'),
    ],
    // Old addresses of the form /{prefix}-supplier-{city} that should 301 to a category: ['prefix' => 'category-slug'].
    'legacy_city_prefixes' => [],

    /*
    | Lead banner (requirements 2.3) is hidden on these routes and pages; add more here.
    */
    'lead_banner_hidden_routes' => ['contact', 'callback.page', 'account.*', 'city.*', 'cities.*'],
    'lead_banner_hidden_pages' => ['about'],

    // Apply new database updates automatically on the first visit after a deploy.
    'auto_update' => (bool) env('AUTO_UPDATE', true),

    // Daily database backups (blocked from the web by .htaccess).
    'backup_dir' => storage_path('app/backups'),

    'install_lock' => env('INSTALL_LOCK_PATH', storage_path('app/installed.lock')),
    'env_path' => env('INSTALL_ENV_PATH'), // defaults to base_path('.env')

    /*
    | Admin roles. Admin manages everything; Sales and Viewer get the CRM
    | screens that arrive in later phases.
    */
    'roles' => [
        'admin' => 'Admin',
        'sales' => 'Sales',
        'viewer' => 'Viewer',
    ],

    /*
    | Tile finishes (the "Finish" filter on the catalogue and the finish chip on
    | product cards). The catalogue itself (categories, products, sizes) is
    | imported from database/data/catalog.json by CatalogSeeder.
    */
    'product_forms' => [
        'glossy' => 'High Gloss',
        'matt' => 'Matt',
        'satin' => 'Satin Matt',
        'carving' => 'Carving',
        'rustic' => 'Rustic',
        'lappato' => 'Lappato (Semi-polished)',
        'nano' => 'Nano Polished',
        'sugar' => 'Sugar / Glitter',
        'structured' => 'Structured / 3D',
        'anti-skid' => 'Anti-Skid (R11)',
        'other' => 'Other',
    ],

    'document_types' => [
        'tds' => 'Technical data sheet',
        'msds' => 'Test report',
        'label' => 'Installation guide',
        'brochure' => 'Catalogue / brochure',
        'certificate' => 'Certificate (CE / ISO / BIS)',
        'other' => 'Document',
    ],

    // Icons an admin can pick for a category (names from components/icon.blade.php).
    'category_icons' => ['spark', 'layers', 'slab', 'wood', 'hex', 'grid', 'sun', 'wall', 'marble', 'home', 'bath', 'kitchen', 'shield', 'truck', 'drop', 'building'],

    'products_per_page' => 24,

    /*
    | Site settings edited in Admin → Settings. Each group is a tab.
    | type: text | textarea | email | url | tel | image | boolean
    */
    'settings' => [
        'brand' => [
            'label' => 'Brand settings',
            'fields' => [
                'logo' => ['label' => 'Main logo', 'type' => 'image', 'kind' => 'logo', 'default' => null,
                    'accept' => 'image/svg+xml,image/png,image/webp',
                    'hint' => 'SVG (sharpest, smallest) or PNG / WebP · transparent background · recommended 400 × 100 px (4:1 horizontal logo), upload at 2× for sharp screens · at least 100 px tall · max 200 KB. Shown in the menu bar on every page.',
                    'rules' => 'nullable|file|mimes:svg,png,webp|max:200'],
                'logo_light' => ['label' => 'Light logo (for dark backgrounds, e.g. the footer) – optional', 'type' => 'image', 'kind' => 'logo', 'default' => null,
                    'accept' => 'image/svg+xml,image/png,image/webp',
                    'hint' => 'Same rules as the main logo, in white or light colours. If empty, the footer shows the site name.',
                    'rules' => 'nullable|file|mimes:svg,png,webp|max:200'],
                'logo_square' => ['label' => 'Square logo / icon for small mobile screens – optional', 'type' => 'image', 'kind' => 'square', 'default' => null,
                    'accept' => 'image/svg+xml,image/png,image/webp',
                    'hint' => 'Square (1:1) SVG, PNG or WebP · at least 200 × 200 px · transparent background · max 200 KB.',
                    'rules' => 'nullable|file|mimes:svg,png,webp|max:200'],
                'favicon' => ['label' => 'Favicon', 'type' => 'image', 'kind' => 'favicon', 'default' => null,
                    'accept' => 'image/png,image/svg+xml',
                    'hint' => 'Square 512 × 512 px PNG (or SVG) · max 100 KB · a simple icon or monogram, not the full logo text · keep the shape inside the central 80%. All sizes (16, 32, 48, 180, 192, 512 px and favicon.ico) are made automatically from a PNG.',
                    'rules' => 'nullable|file|mimes:png,svg|max:100'],
                'favicon_background' => ['label' => 'Favicon background', 'type' => 'select', 'default' => 'auto',
                    'options' => ['auto' => 'Automatic (bright icon → dark background, dark icon → transparent)', 'dark' => 'Dark background', 'light' => 'White background', 'transparent' => 'Transparent'],
                    'rules' => 'required|in:auto,dark,light,transparent'],
                'og_default_image' => ['label' => 'Default social share image', 'type' => 'image', 'kind' => 'og', 'default' => null,
                    'accept' => 'image/png,image/jpeg,image/webp',
                    'hint' => '1200 × 630 px JPG, PNG or WebP · max 500 KB. Used when a page has no image of its own (WhatsApp, Facebook, LinkedIn previews).',
                    'rules' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:500'],
            ],
        ],
        'general' => [
            'label' => 'General',
            'fields' => [
                'site_name' => ['label' => 'Site name', 'type' => 'text', 'default' => 'Porcelain Tiles Co.', 'rules' => 'required|string|max:80'],
                'tagline' => ['label' => 'Tagline', 'type' => 'text', 'default' => 'Porcelain Tile Manufacturer · Morbi', 'rules' => 'nullable|string|max:80'],
                'lead_banner_enabled' => ['label' => 'Show the "get offers" lead banner at the top of every page', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean',
                    'hint' => 'Never shown on Contact, Callback, Login, About and city pages, and hidden for a visitor once they submit any form.'],
                'lead_banner_text' => ['label' => 'Lead banner message', 'type' => 'text', 'default' => 'Submit your contact details to get exclusive offers and factory price updates from us.', 'rules' => 'nullable|string|max:160'],
                'show_business_inquiry' => ['label' => 'Show the Business Inquiry button in the menu bar', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
            ],
        ],
        'home' => [
            'label' => 'Home page',
            'fields' => [
                'hero_eyebrow' => ['label' => 'Hero label', 'type' => 'text', 'default' => 'Porcelain tile manufacturer · Morbi, Gujarat', 'rules' => 'nullable|string|max:60'],
                'hero_title' => ['label' => 'Hero headline', 'type' => 'text', 'default' => 'Porcelain tiles, made in Morbi. Delivered across India.', 'rules' => 'required|string|max:120'],
                'hero_subtitle' => ['label' => 'Hero text', 'type' => 'textarea', 'default' => 'PGVT, GVT, large slabs, wooden plank, full body, parking and wall tiles for dealers, builders, contractors and architects. Pick designs and sizes, then get a factory price or chat on WhatsApp. No online payment.', 'rules' => 'nullable|string|max:400'],
                'about_intro' => ['label' => 'Short "About us" text on the home page', 'type' => 'textarea', 'default' => 'We manufacture porcelain and vitrified tiles in Morbi, Gujarat — the tile capital of India. From 600×600 mm floor tiles to 1200×2400 mm slabs, we supply tile dealers, builders, contractors and architects across India, direct from the factory by truck.', 'rules' => 'nullable|string|max:800'],
            ],
        ],
        'contact' => [
            'label' => 'Contact',
            'fields' => [
                'phone_primary' => ['label' => 'Primary phone', 'type' => 'tel', 'default' => null, 'rules' => 'nullable|string|max:30'],
                'phone_secondary' => ['label' => 'Second phone', 'type' => 'tel', 'default' => null, 'rules' => 'nullable|string|max:30'],
                'whatsapp_number' => ['label' => 'WhatsApp number (with country code, e.g. 919876543210)', 'type' => 'tel', 'default' => null, 'rules' => 'nullable|string|max:20'],
                'whatsapp_message' => ['label' => 'WhatsApp message – global button (menu bar, floating button, mobile footer)', 'type' => 'text', 'default' => 'Hi, I want more information about {company_name}.', 'rules' => 'nullable|string|max:200',
                    'hint' => 'Variables: {company_name}. Product pages use the message in Settings → Catalogue.'],
                'whatsapp_page_message' => ['label' => 'WhatsApp message – landing / content pages', 'type' => 'text', 'default' => 'Hi, I want more information about {page_title}.', 'rules' => 'nullable|string|max:200',
                    'hint' => 'Variables: {page_title}, {company_name}. A page can also have its own message (Admin → Pages).'],
                'whatsapp_blog_message' => ['label' => 'WhatsApp message – blog posts', 'type' => 'text', 'default' => 'Hi, I read your article "{page_title}" and want more information.', 'rules' => 'nullable|string|max:200'],
                'whatsapp_city_message' => ['label' => 'WhatsApp message – city pages', 'type' => 'text', 'default' => 'Hi, I want {category} supply in {city}.', 'rules' => 'nullable|string|max:200',
                    'hint' => 'Variables: {category}, {city}, {state}, {company_name}.'],
                'email_sales' => ['label' => 'Sales email', 'type' => 'email', 'default' => null, 'rules' => 'nullable|email|max:120'],
                'email_support' => ['label' => 'Support email', 'type' => 'email', 'default' => null, 'rules' => 'nullable|email|max:120'],
                'address' => ['label' => 'Address', 'type' => 'textarea', 'default' => null, 'rules' => 'nullable|string|max:400'],
                'business_hours' => ['label' => 'Business hours', 'type' => 'text', 'default' => 'Mon – Sat, 9:30 AM – 6:30 PM', 'rules' => 'nullable|string|max:100'],
                'map_embed_url' => ['label' => 'Google Maps embed URL (Share → Embed a map → copy the src="…" link)', 'type' => 'url', 'default' => null, 'rules' => ['nullable', 'url', 'max:1000', 'regex:#^https://(www\.)?google\.[a-z.]+/maps/embed#']],
                'gst_number' => ['label' => 'GSTIN (shown in footer)', 'type' => 'text', 'default' => null, 'rules' => 'nullable|string|max:20'],
            ],
        ],
        'location' => [
            'label' => 'Location',
            'intro' => 'Used for the phone country code, regional campaigns and "popular in your region" recommendations.',
            'fields' => [
                'primary_country' => ['label' => 'Primary country (default in the phone field when the visitor\'s location is unknown)', 'type' => 'select', 'default' => 'IN',
                    'options' => ['IN' => 'India', 'AE' => 'United Arab Emirates', 'US' => 'United States', 'GB' => 'United Kingdom', 'SA' => 'Saudi Arabia', 'NP' => 'Nepal', 'BD' => 'Bangladesh', 'LK' => 'Sri Lanka'],
                    'rules' => 'required|string|size:2'],
                'maxmind_license_key' => ['label' => 'MaxMind GeoLite2 licence key (free) – finds the visitor\'s state and city', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
                    'hint' => 'Create a free account at maxmind.com → GeoLite2 → Manage licence keys. The daily job downloads the location database weekly. With Cloudflare in front of the site the country works without it.'],
            ],
        ],
        'whatsapp_api' => [
            'label' => 'WhatsApp API',
            'intro' => 'Optional: send inquiry replies and ticket updates on WhatsApp through the WhatsApp Business (Cloud) API. The access token goes in .env as WHATSAPP_API_TOKEN (never here). Messages use templates approved in Meta Business Manager.',
            'fields' => [
                'wa_api_enabled' => ['label' => 'Send WhatsApp notifications through the API', 'type' => 'boolean', 'default' => '0', 'rules' => 'boolean'],
                'wa_api_phone_id' => ['label' => 'Phone number ID (from Meta → WhatsApp → API setup)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:40', 'regex:/^\d+$/']],
                'wa_api_language' => ['label' => 'Template language code', 'type' => 'text', 'default' => 'en', 'rules' => 'required|string|max:10'],
                'wa_tpl_reply' => ['label' => 'Template: sales team replied to an inquiry ({{1}} name, {{2}} reference, {{3}} link)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/']],
                'wa_tpl_ticket' => ['label' => 'Template: support ticket update ({{1}} name, {{2}} ticket number, {{3}} status, {{4}} link)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/']],
                'wa_tpl_lead' => ['label' => 'Template: inquiry received ({{1}} name, {{2}} reference)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/']],
            ],
        ],
        'social' => [
            'label' => 'Social links',
            'fields' => [
                'social_facebook' => ['label' => 'Facebook', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
                'social_instagram' => ['label' => 'Instagram', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
                'social_linkedin' => ['label' => 'LinkedIn', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
                'social_youtube' => ['label' => 'YouTube', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
                'social_x' => ['label' => 'X (Twitter)', 'type' => 'url', 'default' => null, 'rules' => 'nullable|url|max:255'],
            ],
        ],
        'leads' => [
            'label' => 'Leads & alerts',
            'fields' => [
                'lead_notify_emails' => ['label' => 'Send new-lead alerts to (comma-separated emails; blank = sales email)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:500', 'regex:/^\s*[^,\s]+@[^,\s]+(\s*,\s*[^,\s]+@[^,\s]+)*\s*$/']],
                'send_customer_confirmation' => ['label' => 'Email customers a confirmation with their reference number', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'thank_you_message' => ['label' => 'Message on the thank-you page', 'type' => 'textarea', 'default' => 'Our team usually replies within one working day. For anything urgent, message us on WhatsApp with your reference number.', 'rules' => 'nullable|string|max:400'],
            ],
        ],
        'tags' => [
            'label' => 'Tracking & tags',
            'intro' => 'Marketing and analytics tags. Fill in an ID to switch a tag on; leave it empty to switch it off. Every change is logged and emailed to the admins. If you use Google Tag Manager for GA4 / Google Ads, tick "managed in GTM" so they are not loaded twice. Leads are sent to every tag as a conversion (same event ID in the browser and on the server, so Meta and Google count each lead once).',
            'fields' => [
                'tags_consent' => ['label' => 'When may marketing tags load?', 'type' => 'select', 'default' => 'unless_declined',
                    'options' => ['unless_declined' => 'Always, unless the visitor clicks "No thanks" (India default)', 'after_consent' => 'Only after the visitor clicks "OK" (strict / GDPR)'],
                    'rules' => 'required|in:unless_declined,after_consent'],
                'gtm_id' => ['label' => 'Google Tag Manager container ID (GTM-XXXXXXX)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:20', 'regex:/^GTM-[A-Z0-9]{4,12}$/']],
                'ga4_measurement_id' => ['label' => 'Google Analytics 4 measurement ID (G-XXXXXXXXXX)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:20', 'regex:/^G-[A-Z0-9]{4,15}$/']],
                'google_ads_id' => ['label' => 'Google Ads conversion ID (AW-123456789)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:20', 'regex:/^AW-\d{6,12}$/']],
                'google_ads_lead_label' => ['label' => 'Google Ads conversion label for leads (e.g. AbC-D_efG-h12_34-567)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_\-]+$/']],
                'google_in_gtm' => ['label' => 'GA4 and Google Ads are managed in GTM (don\'t load them directly)', 'type' => 'boolean', 'default' => '0', 'rules' => 'boolean'],
                'meta_pixel_id' => ['label' => 'Meta (Facebook / Instagram) Pixel ID', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'regex:/^\d{15,16}$/']],
                'meta_capi_enabled' => ['label' => 'Also send leads to Meta from the server (Conversions API; token in .env as META_CAPI_TOKEN)', 'type' => 'boolean', 'default' => '0', 'rules' => 'boolean'],
                'ga4_mp_enabled' => ['label' => 'Also send leads to GA4 from the server (Measurement Protocol; secret in .env as GA4_API_SECRET)', 'type' => 'boolean', 'default' => '0', 'rules' => 'boolean'],
                'linkedin_partner_id' => ['label' => 'LinkedIn Insight Tag partner ID', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'regex:/^\d{4,10}$/']],
                'linkedin_conversion_id' => ['label' => 'LinkedIn conversion ID for leads (optional)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'regex:/^\d{4,12}$/']],
                'clarity_id' => ['label' => 'Microsoft Clarity project ID', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'regex:/^[a-z0-9]{8,12}$/']],
                'bing_uet_id' => ['label' => 'Microsoft Ads (Bing) UET tag ID', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'regex:/^\d{6,10}$/']],
                'tiktok_pixel_id' => ['label' => 'TikTok Pixel ID', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'regex:/^[A-Z0-9]{18,22}$/']],
                'hotjar_id' => ['label' => 'Hotjar site ID', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'regex:/^\d{5,9}$/']],
                'custom_head_code' => ['label' => 'Custom code in <head> (other tags; follows the consent rule above)', 'type' => 'textarea', 'mono' => true, 'rows' => 5, 'default' => null, 'rules' => 'nullable|string|max:20000'],
                'custom_body_code' => ['label' => 'Custom code at the end of <body>', 'type' => 'textarea', 'mono' => true, 'rows' => 5, 'default' => null, 'rules' => 'nullable|string|max:20000'],
                'custom_code_hosts' => ['label' => 'Websites your custom code loads from (one per line, e.g. https://cdn.example.com) – added to the security policy', 'type' => 'textarea', 'rows' => 3, 'default' => null,
                    'rules' => ['nullable', 'string', 'max:2000', 'regex:/^(\s*https:\/\/[a-z0-9.\-*]+(:\d+)?\s*)*$/i']],
                'tags_debug' => ['label' => 'Debug mode: show every tracking event in the browser console (switch off when done)', 'type' => 'boolean', 'default' => '0', 'rules' => 'boolean'],
            ],
        ],
        'tracking' => [
            'label' => 'Tracking & privacy',
            'fields' => [
                'tracking_enabled' => ['label' => 'Record visitor journeys (pages, products, searches, clicks)', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'consent_banner' => ['label' => 'Show the cookie notice with an opt-out button', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'consent_text' => ['label' => 'Cookie notice text', 'type' => 'textarea', 'default' => 'We use cookies to remember the tiles you look at, so our team can help you faster when you enquire.', 'rules' => 'nullable|string|max:300'],
                'anonymous_data' => ['label' => 'Visitors who leave without giving contact details', 'type' => 'select', 'default' => 'anonymize',
                    'options' => ['anonymize' => 'Anonymise after the visit ends (keep counts for charts, remove the token and anything identifying)', 'delete' => 'Delete their activity after the visit ends'],
                    'rules' => 'required|in:anonymize,delete'],
                'retention_months' => ['label' => 'Delete anonymous visitor history after (months). Customers\' journeys are kept.', 'type' => 'text', 'default' => '13', 'rules' => 'required|integer|min:1|max:120'],
            ],
        ],
        'links' => [
            'label' => 'Tracked links',
            'fields' => [
                'link_expiry_days' => ['label' => 'Personal links expire after (days, 0 = never)', 'type' => 'text', 'default' => '30', 'rules' => 'required|integer|min:0|max:3650'],
                'link_message' => ['label' => 'Message sent with a link ({name}, {product} and {link} are filled in)', 'type' => 'textarea', 'default' => "Hello {name}, here are the details of {product}: {link}\nReply here for price, stock and samples.", 'rules' => 'required|string|max:500'],
                'link_alert_email' => ['label' => 'Email the team member who made the link when the customer opens it', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
            ],
        ],
        'quotes' => [
            'label' => 'Quotations',
            'fields' => [
                'quote_prefix' => ['label' => 'Quotation number prefix (e.g. Q → Q/26-0001)', 'type' => 'text', 'default' => 'Q', 'rules' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/']],
                'quote_validity_days' => ['label' => 'Quotation valid for (days)', 'type' => 'text', 'default' => '15', 'rules' => 'required|integer|min:1|max:365'],
                'quote_default_gst' => ['label' => 'Default GST % on new lines', 'type' => 'text', 'default' => '18', 'rules' => 'required|numeric|min:0|max:28'],
                'quote_terms' => ['label' => 'Default terms & conditions', 'type' => 'textarea', 'default' => "1. Prices are ex-factory Morbi and exclusive of freight unless stated. GST extra as applicable.\n2. Payment: 30% advance with order, balance before dispatch, or as agreed in writing.\n3. Dispatch within 10–15 working days of order confirmation, subject to stock.\n4. Shade and calibre may vary between batches; please order the full quantity at once.\n5. Breakage in transit above 2% is replaced on photo proof reported within 48 hours.\n6. GST as applicable at the time of invoicing. Subject to Morbi jurisdiction.", 'rules' => 'nullable|string|max:3000'],
                'bank_details' => ['label' => 'Bank details printed on quotations', 'type' => 'textarea', 'default' => null, 'rules' => 'nullable|string|max:600'],
            ],
        ],
        'catalog' => [
            'label' => 'Catalogue',
            'fields' => [
                'default_price_note' => ['label' => 'Price text when a product has none', 'type' => 'text', 'default' => 'Price per sq m on request', 'rules' => 'required|string|max:60'],
                'whatsapp_product_message' => ['label' => 'WhatsApp message from a product page ({product_name}, {size}, {product_url} and {company_name} are filled in)', 'type' => 'textarea', 'default' => "Hi, I want price and bulk quantity details for {product_name}{size}.\n{product_url}", 'rules' => 'required|string|max:400'],
                'product_cta_title' => ['label' => 'Product page – closing banner heading', 'type' => 'text', 'default' => 'Get factory prices for your next project', 'rules' => 'required|string|max:120'],
                'product_cta_text' => ['label' => 'Product page – closing banner text', 'type' => 'textarea', 'default' => 'Tile dealers, builders and contractors across India buy direct from our Morbi factory. Tell us the design, size and area — we reply with a delivered price, usually within one working day.', 'rules' => 'nullable|string|max:300'],
                'trust_badges' => ['label' => 'Product page – trust badges (comma separated)', 'type' => 'text', 'default' => 'Direct from the Morbi factory, Delivery across India, GST invoice, Samples on request', 'rules' => 'nullable|string|max:200'],
            ],
        ],
        'seo' => [
            'label' => 'SEO',
            'fields' => [
                'meta_title' => ['label' => 'Default page title', 'type' => 'text', 'default' => 'Porcelain Tiles Manufacturer in Morbi – Supply Across India', 'rules' => 'nullable|string|max:120'],
                'meta_description' => ['label' => 'Default meta description', 'type' => 'textarea', 'default' => 'Porcelain tile manufacturer in Morbi: PGVT, GVT, large slabs, wooden plank, full body, parking and wall tiles. Factory prices, delivery across India. Get a quote.', 'rules' => 'nullable|string|max:300'],
                'google_site_verification' => ['label' => 'Google Search Console verification code', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/']],
                'allow_indexing' => ['label' => 'Let Google and other search engines list this website (turn on at go-live, on the real domain only)', 'type' => 'boolean', 'default' => '0', 'rules' => 'boolean'],
                'bing_site_verification' => ['label' => 'Bing Webmaster Tools verification code', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/']],
                'seo_brand_suffix' => ['label' => 'Add the brand to the end of every page title ("Title | Brand")', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'seo_separator' => ['label' => 'Separator before the brand', 'type' => 'select', 'default' => '|', 'options' => ['|' => '|', '–' => '–', '·' => '·'], 'rules' => 'required|in:|,–,·'],
                'seo_tpl_product_title' => ['label' => 'Template: product title (when a product has no own SEO title) – {name} {category} {size} {finish}', 'type' => 'text', 'default' => '{name} – {category}', 'rules' => 'required|string|max:120'],
                'seo_tpl_product_description' => ['label' => 'Template: product description – {name} {category} {size} {finish} {summary}', 'type' => 'text', 'default' => '{name}: {summary}', 'rules' => 'required|string|max:200'],
                'seo_tpl_category_title' => ['label' => 'Template: collection title – {name} {count}', 'type' => 'text', 'default' => '{name} Manufacturer & Supplier', 'rules' => 'required|string|max:120'],
                'seo_tpl_category_description' => ['label' => 'Template: collection description – {name} {blurb} {count} {brand}', 'type' => 'text', 'default' => '{blurb} Browse {count} designs and get factory prices from {brand}.', 'rules' => 'required|string|max:200'],
                'seo_tpl_city_title' => ['label' => 'Template: city page title – {keyword} {category} {city} {state}', 'type' => 'text', 'default' => '{keyword} Supplier in {city}', 'rules' => 'required|string|max:120'],
                'seo_tpl_city_description' => ['label' => 'Template: city page description – {keyword} {category} {city} {state} {delivery} {brand}', 'type' => 'text', 'default' => 'Buy {keyword} in {city}, {state} direct from the Morbi factory. Sizes, finishes, delivery in {delivery} and factory prices from {brand}.', 'rules' => 'required|string|max:200'],
            ],
        ],
        'robots' => [
            'label' => 'Robots & AI search',
            'intro' => 'Controls robots.txt and llms.txt. While "Let search engines list this website" (Settings → SEO) is off, robots.txt blocks everything anyway. AI assistants (ChatGPT, Claude, Perplexity, Gemini) can only recommend your tiles if they may read the site.',
            'fields' => [
                'ai_gptbot' => ['label' => 'Allow OpenAI (GPTBot, OAI-SearchBot, ChatGPT-User)', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'ai_claudebot' => ['label' => 'Allow Anthropic (ClaudeBot, Claude-User, Claude-SearchBot)', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'ai_perplexity' => ['label' => 'Allow Perplexity (PerplexityBot)', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'ai_google_extended' => ['label' => 'Allow Google Gemini training (Google-Extended) – Google Search itself is not affected', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'ai_ccbot' => ['label' => 'Allow Common Crawl (CCBot)', 'type' => 'boolean', 'default' => '0', 'rules' => 'boolean'],
                'robots_extra' => ['label' => 'Extra robots.txt lines (advanced)', 'type' => 'textarea', 'mono' => true, 'rows' => 4, 'default' => null,
                    'rules' => ['nullable', 'string', 'max:3000', 'regex:/^((User-agent|Allow|Disallow|Crawl-delay):[^\n]*\n?|#[^\n]*\n?|\s*\n?)*$/i']],
                'llms_intro' => ['label' => 'llms.txt – short description of the business for AI assistants', 'type' => 'textarea', 'rows' => 4, 'default' => 'Porcelain and vitrified tile manufacturer in Morbi, Gujarat, India, supplying tile dealers, builders, contractors and architects across India. Products: polished glazed vitrified tiles (PGVT), glazed vitrified tiles (GVT), large porcelain slabs, wood-look plank tiles, full body porcelain, double charge, outdoor / parking tiles and ceramic wall tiles. Buyers send an inquiry for factory prices; there is no online shop.', 'rules' => 'nullable|string|max:1500'],
            ],
        ],
        'scoring' => [
            'label' => 'Lead scoring',
            'intro' => 'Each customer gets a 0–100 score from the last 30 days, so sales can call the warmest buyers first. Suggested approach: keep the defaults for the first month, then compare the scores of customers who became orders with those who did not, and raise the points of the actions the buyers had in common (for tiles usually WhatsApp/call clicks, answered inquiry steps and quotation views). No activity for 14 days costs 20 points; 30 days halves the score.',
            'fields' => [
                'score_hot' => ['label' => 'Hot from (score)', 'type' => 'text', 'default' => '60', 'rules' => 'required|integer|min:2|max:100'],
                'score_warm' => ['label' => 'Warm from (score)', 'type' => 'text', 'default' => '25', 'rules' => 'required|integer|min:1|max:99'],
                'score_long_view' => ['label' => 'Points: Read a product page for 60s or more', 'type' => 'text', 'default' => '10', 'rules' => 'required|integer|min:0|max:100'],
                'score_product_view' => ['label' => 'Points: Viewed a product', 'type' => 'text', 'default' => '2', 'rules' => 'required|integer|min:0|max:100'],
                'score_inquiry_open' => ['label' => 'Points: Opened or answered an inquiry', 'type' => 'text', 'default' => '15', 'rules' => 'required|integer|min:0|max:100'],
                'score_contact_click' => ['label' => 'Points: Clicked WhatsApp or call', 'type' => 'text', 'default' => '25', 'rules' => 'required|integer|min:0|max:100'],
                'score_document_download' => ['label' => 'Points: Downloaded a document', 'type' => 'text', 'default' => '10', 'rules' => 'required|integer|min:0|max:100'],
                'score_link_open' => ['label' => 'Points: Opened a tracked link', 'type' => 'text', 'default' => '15', 'rules' => 'required|integer|min:0|max:100'],
                'score_quote_view' => ['label' => 'Points: Looked at a quotation', 'type' => 'text', 'default' => '20', 'rules' => 'required|integer|min:0|max:100'],
                'score_return_visit' => ['label' => 'Points: Came back within 7 days', 'type' => 'text', 'default' => '40', 'rules' => 'required|integer|min:0|max:100'],
                'score_lead' => ['label' => 'Points: Sent an inquiry', 'type' => 'text', 'default' => '30', 'rules' => 'required|integer|min:0|max:100'],
                'score_quote_lead' => ['label' => 'Points: Inquiry for a product', 'type' => 'text', 'default' => '10', 'rules' => 'required|integer|min:0|max:100'],
            ],
        ],
        'security' => [
            'label' => 'Security',
            'fields' => [
                'turnstile_site_key' => ['label' => 'Cloudflare Turnstile – site key (free "I am human" check on forms; leave empty to switch off)', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/']],
                'turnstile_secret_key' => ['label' => 'Cloudflare Turnstile – secret key', 'type' => 'text', 'default' => null, 'rules' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/']],
                'login_alerts' => ['label' => 'Email each admin user when their account signs in from a new place', 'type' => 'boolean', 'default' => '1', 'rules' => 'boolean'],
                'require_2fa' => ['label' => 'Two-factor sign-in (authenticator app code)', 'type' => 'select', 'default' => '1',
                    'options' => ['1' => 'Required for admins, optional for sales and viewers', 'all' => 'Required for everyone', '0' => 'Optional for everyone'],
                    'rules' => 'required|in:0,1,all'],
                'form_spike_threshold' => ['label' => 'Alert the admins when this many forms arrive within one hour (0 = off)', 'type' => 'text', 'default' => '40', 'rules' => 'required|integer|min:0|max:100000'],
            ],
        ],
        'system' => [
            'label' => 'Backups & alerts',
            'fields' => [
                'error_alert_email' => ['label' => 'Email me when the website has an error (at most once an hour per error)', 'type' => 'email', 'default' => null, 'rules' => 'nullable|email|max:190'],
                'backup_email' => ['label' => 'Off-site copy: email the daily backup to (use an address outside this hosting, e.g. Gmail; files up to 15 MB)', 'type' => 'email', 'default' => null, 'rules' => 'nullable|email|max:190'],
                'backup_keep' => ['label' => 'Daily database backups to keep', 'type' => 'text', 'default' => '7', 'rules' => 'required|integer|min:1|max:60'],
            ],
        ],
    ],
];
