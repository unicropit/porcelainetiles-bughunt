# "Stone & Brass" redesign — local test build

This copy of the site carries the new design. Nothing here has been pushed to GitHub or the live site.

## What changed (6 files)

| File | Change |
|---|---|
| `assets/css/theme-stone.css` | **New.** The whole new look: warm stone background, charcoal text, brass accent, pill buttons, Cormorant Garamond + Manrope fonts, stone page headers, photo collection cards, ruled steps, dark dealer band. It loads after `site.css` and only overrides it. |
| `resources/views/layouts/site.blade.php` | Loads the new fonts and `theme-stone.css`; browser theme colour set to stone. |
| `resources/views/site/home.blade.php` | New home page layout: search + key numbers under the hero, photo cards for collections, shop by size and finish, shop by application, product rows, four ordering steps, dealer band with photo, factory section with arched photo and the callback form. |
| `resources/views/site/catalog.blade.php` | Collection pages get quick "look" chips (Statuario, Calacatta, Onyx, Gold, Black, Grey, Beige, White). Each is a one-tap search inside the collection and only shows when it finds designs. |
| `resources/views/site/product.blade.php` | A "How many boxes do I need?" link in the price box jumps to the existing box calculator. |
| `tests/Feature/CatalogTest.php` | The home page now says "20 designs" instead of "20 products". |

Every other page (collections, product pages, contact, blog, city pages, account, pop-ups) picks up the new colours, fonts and buttons from `theme-stone.css` without changes to its markup. All 174 automated tests pass.

**To switch the new look off:** delete the `theme-stone.css` line in `resources/views/layouts/site.blade.php` (the home page markup still works with the old stylesheet).

## Run it on your computer (PHP 8.2+, Composer, no MySQL needed)

```bash
cd porcelainetiles
composer install        # optional: vendor/ is already included in this zip
cp .env.example .env
```

In `.env` set:

```
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
DB_DATABASE=/full/path/to/porcelainetiles/database/local.sqlite
```

Then:

```bash
touch database/local.sqlite
php artisan key:generate
php artisan migrate --seed          # creates the tables and imports the sample catalogue
date > storage/app/installed.lock   # skips the /install wizard for this local copy
php -S 127.0.0.1:8000 server-local.php
```

Open http://127.0.0.1:8000. (`server-local.php` lets PHP's built-in server send CSS, JS and images as files; it is only for local testing and is not needed on Hostinger.)

Run the tests with `php artisan test`.

## Putting it live later

When you are happy with it, copy the 6 files above into the repository (or apply `stone-redesign.patch` with `git apply stone-redesign.patch`), commit and deploy as usual. No database changes are needed.

## Backend tests with Qwen Code

`QWEN.md` tells Qwen Code (or any coding assistant) how to run the backend tests and report the results. `run-backend-tests.ps1` runs the whole suite on Windows and saves the output to `storage\test-results\`. Two new test files were added: `tests/Feature/BackendAdminModulesTest.php` (admin modules and role access) and `tests/Feature/RedesignTest.php` (the redesign). One test is expected to fail today; see "Known finding" in `QWEN.md`.
