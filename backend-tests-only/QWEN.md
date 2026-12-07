# QWEN.md — instructions for Qwen Code in this project

This is the Porcelain Tiles Co. website (Laravel 12, PHP 8.2+). It is a B2B tile catalogue with no cart and no online payment: every visitor action becomes an inquiry (lead). The admin panel lives under `/admin`.

## Your job in this project: run the backend tests and report

1. Run the test suite with the script below. Do not use any other way to run tests.
2. Read the output and the report files it writes.
3. Write a short report for the user (format at the end of this file).

**Do not change any file in `app/`, `config/`, `routes/`, `resources/`, `database/` or `tests/` unless the user explicitly asks you to fix something.** Never edit a test to make it pass. Never delete or skip a test. A failing test is a finding to report, not something to hide.

## How to run the tests

Windows PowerShell, from the project folder:

```powershell
powershell -ExecutionPolicy Bypass -File .\run-backend-tests.ps1
```

Only one group (faster, for re-checking):

```powershell
powershell -ExecutionPolicy Bypass -File .\run-backend-tests.ps1 -Filter BackendAdminModulesTest
```

macOS / Linux:

```bash
php artisan config:clear && php artisan test --log-junit storage/test-results/junit.xml
```

The script clears cached config first (so the tests can never touch the local `database/local.sqlite`), runs every test against a throwaway in-memory SQLite database, and writes:

- `storage/test-results/output.txt`: the full console output
- `storage/test-results/junit.xml`: machine-readable results (one `<testcase>` per test, `<failure>` inside the failed ones)

The tests do **not** need MySQL, a web server, internet access or the local `.env`. They need PHP 8.2+ with the `pdo_sqlite`, `sqlite3`, `mbstring` and `fileinfo` extensions. If PHP reports a missing extension, tell the user which line to enable in `php.ini`; do not try to work around it.

## What the tests cover

There are 31 test files in `tests/Feature/`, about 203 tests. "Warnings" in the summary line are PHPUnit notices, not failures.

| Test file | Area |
|---|---|
| `BackendAdminModulesTest.php` | **New.** Role access to every admin page (admin / sales / viewer / guest), banners, blog authors and categories, CMS pages, team members, settings, redirects, season boosts, visitors, sent messages |
| `RedesignTest.php` | **New.** The "Stone & Brass" redesign: theme stylesheet and fonts, home page sections, collection cards, size / finish / application links, look chips, calculator link |
| `AdminAuthTest`, `AdminAccessTest`, `AdminAccessLinkTest`, `AdminGoogleLoginTest` | Admin sign-in, sign-in links, Google login |
| `AdminCatalogTest`, `CatalogTest`, `ProductSectionsTest` | Products, collections, catalogue filters |
| `AdminLeadsTest`, `LeadCaptureTest`, `InquiryTest`, `SalesWorkflowTest` | Leads, inquiry pop-up, follow-ups, pipeline, quotations |
| `CampaignAdminTest`, `CityPagesTest`, `BlogTest`, `SeoTest`, `TagsTest` | Campaigns, city pages, blog, SEO, tracking tags |
| `SecurityTest`, `SecurityCentreTest` | Security headers, spam guard, security centre |
| `InstallerTest`, `InstallerWipeTest`, `LaunchTest`, `AutoUpdateTest`, `SwitchToTilesTest` | Installer, launch checks, updates |
| `McpConnectorTest`, `TrackedLinkTest`, `TrackingTest`, `AnalyticsTest`, `SupportDeskTest` | AI connector, tracked links, analytics, support tickets |

## Known finding (expected to fail today)

`BackendAdminModulesTest > switched off member loses access on their next request`

Sign-in refuses team members whose account is switched off (`is_active = false`), but a member who is switched off while already signed in keeps using the admin panel until their session ends. Nothing re-checks `is_active` on each request. This test is expected to fail until the site gets a small fix (a middleware on the admin route group that signs out inactive users). Report it as a known security finding. Do not change it.

Every other test is expected to pass. Any other failure is new and should be reported in detail.

## Report format

```
Backend test report — <date and time>
PHP version: <php -v first line>

Result: <passed> passed, <failed> failed, <total> total (<time>)

Known finding:
- switched off member loses access on their next request — FAILED (expected) / PASSED (fixed)

New failures:
- <TestFile> > <test name>
  What it checks: <one line, in plain words>
  What went wrong: <the assertion message, shortened>
  Where: <file:line>
  Likely cause: <your best guess, or "unclear">

(or "None — every other test passed.")
```

Keep the report short and in plain words; the reader is the site owner, not a developer.
