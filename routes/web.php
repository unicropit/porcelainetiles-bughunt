<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

/*
| Public website
*/
Route::get('/', Site\HomeController::class)->name('home');
Route::get('/products', [Site\CatalogController::class, 'index'])->name('products.index');
// Keyword-based URLs (requirements 20.1): /products/{collection} and /products/{collection}/{design}.
Route::get('/products/{category}', [Site\CatalogController::class, 'category'])->where('category', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('products.category');
Route::get('/products/{category}/{product}', [Site\ProductController::class, 'show'])->where(['category' => '[a-z0-9]+(?:-[a-z0-9]+)*', 'product' => '[a-z0-9]+(?:-[a-z0-9]+)*'])->name('products.show');
// Earlier addresses redirect permanently.
Route::get('/category/{slug}', [Site\CatalogController::class, 'legacyCategory'])->name('products.category.legacy');
Route::get('/product/{slug}', [Site\ProductController::class, 'legacy'])->name('products.show.legacy');
Route::permanentRedirect('/enquiry-cart', '/products');
Route::get('/search/suggest', [Site\CatalogController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');
Route::get('/contact', [Site\ContactController::class, 'show'])->name('contact');

// Multi-step inquiry pop-up (requirements 12): no cart on this B2B site.
Route::post('/inquiry/start', [Site\InquiryController::class, 'start'])->middleware('throttle:30,1')->name('inquiry.start');
Route::post('/inquiry/contact', [Site\InquiryController::class, 'contact'])->middleware('throttle:leads')->name('inquiry.contact');
Route::post('/inquiry/{reference}', [Site\InquiryController::class, 'step'])->where('reference', 'UB\d+')->middleware('throttle:40,1')->name('inquiry.step');

// Lead forms
Route::post('/enquiry', [Site\LeadController::class, 'enquiry'])->middleware('throttle:leads')->name('lead.enquiry');
Route::post('/callback', [Site\LeadController::class, 'callback'])->middleware('throttle:leads')->name('lead.callback');
Route::post('/get-offers', [Site\LeadController::class, 'banner'])->middleware('throttle:leads')->name('lead.banner');
Route::post('/business-inquiry', [Site\LeadController::class, 'business'])->middleware('throttle:leads')->name('lead.business');
Route::post('/newsletter', [Site\LeadController::class, 'newsletter'])->middleware('throttle:leads')->name('lead.newsletter');
Route::get('/newsletter/unsubscribe/{customer}', [Site\LeadController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
Route::get('/thank-you', [Site\LeadController::class, 'thanks'])->name('thanks');
Route::get('/callback-request', [Site\ContactController::class, 'callbackPage'])->name('callback.page');

// Customer account: single-entry sign-in, verified by a one-time code before personal data is shown.
Route::get('/login', [Site\AccountController::class, 'login'])->name('account.login');
Route::post('/login', [Site\AccountController::class, 'loginSubmit'])->middleware('throttle:leads')->name('account.login.submit');
Route::get('/login/verify', [Site\AccountController::class, 'verify'])->name('account.verify');
Route::post('/login/verify', [Site\AccountController::class, 'verifySubmit'])->middleware('throttle:10,1')->name('account.verify.submit');
Route::post('/login/resend', [Site\AccountController::class, 'resend'])->middleware('throttle:3,1')->name('account.verify.resend');
Route::get('/login/link/{customer}', [Site\AccountController::class, 'magic'])->middleware('throttle:10,1')->name('account.magic');
Route::post('/logout', [Site\AccountController::class, 'logout'])->name('account.logout');
Route::prefix('account')->name('account.')->middleware(\App\Http\Middleware\EnsureCustomer::class)->group(function () {
    Route::get('/', [Site\AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('inquiries', [Site\AccountController::class, 'inquiries'])->name('inquiries');
    Route::get('inquiries/{reference}', [Site\AccountController::class, 'inquiry'])->name('inquiry');
    Route::post('inquiries/{reference}/reply', [Site\AccountController::class, 'inquiryReply'])->middleware('throttle:20,1')->name('inquiry.reply');
    Route::get('tickets', [Site\AccountController::class, 'tickets'])->name('tickets');
    Route::post('tickets', [Site\AccountController::class, 'ticketStore'])->middleware('throttle:10,1')->name('tickets.store');
    Route::get('tickets/{ticket}', [Site\AccountController::class, 'ticket'])->name('ticket');
    Route::post('tickets/{ticket}/reply', [Site\AccountController::class, 'ticketReply'])->middleware('throttle:20,1')->name('ticket.reply');
    Route::get('profile', [Site\AccountController::class, 'profile'])->name('profile');
    Route::put('profile', [Site\AccountController::class, 'profileUpdate'])->name('profile.update');
    Route::post('profile/contact', [Site\AccountController::class, 'contactChange'])->middleware('throttle:5,1')->name('profile.contact');
    Route::post('profile/contact/confirm', [Site\AccountController::class, 'contactConfirm'])->middleware('throttle:10,1')->name('profile.contact.confirm');
    Route::get('calculator', [Site\AccountController::class, 'calculator'])->name('calculator');
    Route::post('calculator/inquiry', [Site\AccountController::class, 'calculatorInquiry'])->middleware('throttle:10,1')->name('calculator.inquiry');
    Route::get('quotations', [Site\AccountController::class, 'quotations'])->name('quotations');
    Route::get('products', [Site\AccountController::class, 'products'])->name('products');
    Route::get('contact', [Site\AccountController::class, 'contact'])->name('contact');
});

// Personal tracked links (WhatsApp / SMS / email)
Route::get('/l/{code}', [Site\LinkController::class, 'open'])->where('code', '[A-Za-z0-9]{4,16}')->middleware('throttle:30,1')->name('link.open');

// Customer's quotation (32-character private token)
Route::get('/quote/{token}', [Site\QuoteController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->name('quote.show');
Route::get('/quote/{token}/pdf', [Site\QuoteController::class, 'pdf'])->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:20,1')->name('quote.pdf');
Route::post('/quote/{token}/respond', [Site\QuoteController::class, 'respond'])->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:10,1')->name('quote.respond');

// Visitor tracking beacon (time on page, scroll, clicks)
Route::post('/t', Site\TrackController::class)->middleware('throttle:120,1')->name('track');
Route::get('/sitemap.xml', [Site\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [Site\SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [Site\SeoController::class, 'llms'])->name('llms');
Route::get('/sitemap-cities.xml', [Site\CityController::class, 'sitemap'])->name('sitemap.cities');

// City pages (requirements 22): /cities, /cities/{city}; the pages themselves are root addresses (see the end of this file).
Route::get('/cities', [Site\CityController::class, 'index'])->name('cities.index');
Route::get('/cities/{city}', [Site\CityController::class, 'city'])->where('city', '[a-z0-9-]+')->name('cities.show');
Route::get('/site.webmanifest', [Site\SeoController::class, 'manifest'])->name('manifest');

// Blog (requirements 21): /blog, /blog/{post}, categories, tags, authors, RSS. Old /blogs and /{post} addresses 301 here.
Route::permanentRedirect('/blogs', '/blog');
Route::get('/blog', [Site\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/feed.xml', [Site\BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/category/{slug}', [Site\BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{tag}', [Site\BlogController::class, 'tag'])->where('tag', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('blog.tag');
Route::get('/blog/author/{slug}', [Site\BlogController::class, 'author'])->name('blog.author');
Route::get('/blog/preview/{post}', [Site\BlogController::class, 'preview'])->middleware('signed')->name('blog.preview');
Route::get('/blog/{slug}', [Site\BlogController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('blog.show');

// Google sign-in returns here: a fixed address (outside the private admin path) to register in Google Cloud Console.
Route::get('/auth/google/callback', [Admin\GoogleAuthController::class, 'callback'])->middleware(['guest', 'throttle:10,1'])->name('admin.login.google.callback');

/*
| Admin panel
*/
Route::prefix(config('unicrop.admin_path'))->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->name('login.attempt');
        Route::get('login/google', [Admin\GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1')->name('login.google');
    });

    // Secret sign-in link (see ADMIN_ACCESS_TOKEN in .env). Without the code, explain where to find it.
    Route::get('access', fn () => view('admin.auth.access-help'))->name('access.help');
    Route::get('access/{token}', [Admin\AuthController::class, 'access'])
        ->middleware('throttle:10,1')
        ->where('token', '[A-Za-z0-9_\-]+')
        ->name('access');

    Route::get('two-factor', [Admin\AuthController::class, 'showTwoFactor'])->name('two-factor');
    Route::post('two-factor', [Admin\AuthController::class, 'twoFactor'])->middleware('throttle:10,1')->name('two-factor.verify');

    Route::middleware(['auth', \App\Http\Middleware\RequireTwoFactor::class])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::post('profile/two-factor', [Admin\ProfileController::class, 'twoFactorStart'])->name('profile.two-factor.start');
        Route::post('profile/two-factor/confirm', [Admin\ProfileController::class, 'twoFactorConfirm'])->middleware('throttle:10,1')->name('profile.two-factor.confirm');
        Route::delete('profile/two-factor', [Admin\ProfileController::class, 'twoFactorDisable'])->name('profile.two-factor.disable');

        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');

        // Leads & customers: everyone signed in can view; Admin and Sales can work them.
        Route::get('leads', [Admin\LeadController::class, 'index'])->name('leads.index');
        Route::get('pipeline', [Admin\LeadController::class, 'board'])->name('leads.board');
        Route::get('follow-ups', [Admin\FollowUpController::class, 'index'])->name('followups.index');
        Route::get('quotations', [Admin\QuotationController::class, 'index'])->name('quotations.index');
        Route::get('quotations/{quotation}/pdf', [Admin\QuotationController::class, 'pdf'])->name('quotations.pdf');
        Route::get('quotations/{quotation}', [Admin\QuotationController::class, 'show'])->whereNumber('quotation')->name('quotations.show');
        Route::get('leads/export', [Admin\LeadController::class, 'export'])->name('leads.export');
        Route::get('leads/{lead}', [Admin\LeadController::class, 'show'])->name('leads.show');
        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        Route::get('analytics', [Admin\AnalyticsController::class, 'index'])->name('analytics');
        Route::get('analytics/export/{report}', [Admin\AnalyticsController::class, 'export'])->name('analytics.export');
        Route::get('links', [Admin\LinkController::class, 'index'])->name('links.index');
        Route::get('links/{link}', [Admin\LinkController::class, 'show'])->name('links.show');
        Route::get('tickets', [Admin\TicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
        Route::get('messages-sent', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('visitors', [Admin\VisitorController::class, 'index'])->name('visitors.index');
        Route::get('visitors/{visitor}', [Admin\VisitorController::class, 'show'])->name('visitors.show');

        Route::middleware('role:admin,sales')->group(function () {
            Route::put('leads/{lead}', [Admin\LeadController::class, 'update'])->name('leads.update');
            Route::post('leads/{lead}/notes', [Admin\LeadController::class, 'note'])->name('leads.note');
            Route::post('leads/{lead}/reply', [Admin\LeadController::class, 'reply'])->middleware('throttle:30,1')->name('leads.reply');
            Route::post('tickets/{ticket}/reply', [Admin\TicketController::class, 'reply'])->middleware('throttle:30,1')->name('tickets.reply');
            Route::put('tickets/{ticket}', [Admin\TicketController::class, 'update'])->name('tickets.update');
            Route::post('customers/{customer}/sign-in-link', [Admin\CustomerController::class, 'sendLink'])->middleware('throttle:10,1')->name('customers.link');
            Route::post('links', [Admin\LinkController::class, 'store'])->name('links.store');
            Route::post('leads/{lead}/follow-ups', [Admin\FollowUpController::class, 'store'])->name('followups.store');
            Route::post('follow-ups/{followUp}/done', [Admin\FollowUpController::class, 'complete'])->name('followups.complete');
            Route::post('follow-ups/{followUp}/snooze', [Admin\FollowUpController::class, 'snooze'])->name('followups.snooze');
            Route::get('quotations/create', [Admin\QuotationController::class, 'create'])->name('quotations.create');
            Route::post('quotations', [Admin\QuotationController::class, 'store'])->name('quotations.store');
            Route::get('quotations/{quotation}/edit', [Admin\QuotationController::class, 'edit'])->name('quotations.edit');
            Route::put('quotations/{quotation}', [Admin\QuotationController::class, 'update'])->name('quotations.update');
            Route::post('quotations/{quotation}/duplicate', [Admin\QuotationController::class, 'duplicate'])->name('quotations.duplicate');
            Route::post('quotations/{quotation}/send', [Admin\QuotationController::class, 'send'])->name('quotations.send');
            Route::delete('quotations/{quotation}', [Admin\QuotationController::class, 'destroy'])->name('quotations.destroy');
            Route::post('links/{link}/expire', [Admin\LinkController::class, 'expire'])->name('links.expire');
        });

        Route::middleware('role:admin')->group(function () {
            Route::delete('leads/{lead}', [Admin\LeadController::class, 'destroy'])->name('leads.destroy');

            Route::get('settings/{group?}', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings/{group}', [Admin\SettingsController::class, 'update'])->name('settings.update');

            Route::get('pages', [Admin\PageController::class, 'index'])->name('pages.index');
            Route::get('pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
            Route::put('pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');

            Route::resource('users', Admin\UserController::class)->except('show');

            Route::resource('categories', Admin\CategoryController::class)->except('show');
            Route::resource('products', Admin\ProductController::class)->except('show');

            Route::get('seo', [Admin\SeoCheckController::class, 'index'])->name('seo');
            Route::post('seo/links', [Admin\SeoCheckController::class, 'links'])->middleware('throttle:3,1')->name('seo.links');
            Route::get('security', [Admin\SecurityController::class, 'index'])->name('security');
            Route::post('security/advisories', [Admin\SecurityController::class, 'advisories'])->middleware('throttle:5,1')->name('security.advisories');
            Route::get('system', [Admin\SystemController::class, 'index'])->name('system');
            Route::post('system/migrate', [Admin\SystemController::class, 'migrate'])->name('system.migrate');
            Route::post('system/import-catalog', [Admin\SystemController::class, 'importCatalog'])->name('system.import');
            Route::post('system/daily', [Admin\SystemController::class, 'daily'])->name('system.daily');
            Route::post('system/backup', [Admin\SystemController::class, 'backup'])->name('system.backup');
            Route::post('system/security-check', [Admin\SystemController::class, 'securityCheck'])->name('system.security.check');
            Route::post('system/security-accept', [Admin\SystemController::class, 'securityAccept'])->name('system.security.accept');
            Route::get('system/backup/{name}', [Admin\SystemController::class, 'downloadBackup'])->where('name', 'backup-\d{8}-\d{6}\.sql\.gz')->name('system.backup.download');
            Route::get('system/uploads.zip', [Admin\SystemController::class, 'downloadUploads'])->name('system.uploads');

            Route::resource('blog', Admin\BlogPostController::class)->except('show');
            Route::post('blog/{blog}/revisions/{revision}/restore', [Admin\BlogPostController::class, 'restore'])->name('blog.restore');
            Route::resource('blog-authors', Admin\BlogAuthorController::class)->except('show')->parameters(['blog-authors' => 'blogAuthor']);
            Route::resource('blog-categories', Admin\BlogCategoryController::class)->only(['index', 'edit', 'update'])->parameters(['blog-categories' => 'blogCategory']);

            Route::post('cities/import', [Admin\CityController::class, 'import'])->name('cities.import');
            Route::get('cities/templates/{template}', [Admin\CityController::class, 'editTemplate'])->name('cities.template');
            Route::put('cities/templates/{template}', [Admin\CityController::class, 'updateTemplate'])->name('cities.template.update');
            Route::resource('cities', Admin\CityController::class)->except('show');
            Route::resource('campaigns', Admin\CampaignController::class)->except('show');
            Route::post('campaigns/{campaign}/duplicate', [Admin\CampaignController::class, 'duplicate'])->name('campaigns.duplicate');
            Route::resource('banners', Admin\BannerController::class)->except('show');
            Route::post('banners/{banner}/duplicate', [Admin\BannerController::class, 'duplicate'])->name('banners.duplicate');
            Route::resource('season-boosts', Admin\SeasonBoostController::class)->except('show')->parameters(['season-boosts' => 'seasonBoost']);

            Route::get('redirects', [Admin\RedirectController::class, 'index'])->name('redirects.index');
            Route::post('redirects', [Admin\RedirectController::class, 'store'])->name('redirects.store');
            Route::delete('redirects/{redirect}', [Admin\RedirectController::class, 'destroy'])->name('redirects.destroy');
        });
    });
});

/*
| Addresses at the site root, registered last so every other route wins:
| CMS pages (/about, /privacy-policy …), city pages (/pgvt-tiles-supplier-in-ahmedabad) and
| 301s for blog posts that used to live here. Unknown slugs 404 (then the redirect manager runs).
*/
Route::get('/{slug}', [Site\PageController::class, 'show'])
    ->where('slug', '(?!(?:'.implode('|', \App\Models\BlogPost::RESERVED_SLUGS).')$)[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('page');
