<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SeoCheckController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
use App\Mcp\AdminCall;
use App\Mcp\Present;
use App\Mcp\Schema;
use App\Mcp\Tool;
use App\Mcp\ToolError;
use App\Mcp\ToolGroup;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SeoChecker;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/** Site administration: settings, team members, SEO checker, security centre and system & updates. */
class AdminTools extends ToolGroup
{
    private const ADMIN = [User::ROLE_ADMIN];

    /** Settings shown as "set" instead of their value. */
    private const SECRET = ['turnstile_secret_key', 'maxmind_license_key'];

    public static function tools(): array
    {
        return [...self::settings(), ...self::users(), ...self::seo(), ...self::security(), ...self::system()];
    }

    /** @return list<Tool> */
    private static function settings(): array
    {
        $groups = config('unicrop.settings');

        return [
            Tool::read('get_settings', 'Site settings by group (brand, general, home, contact, SEO, tracking tags, quotations, lead scoring, security …) with each field\'s label, type, options and current value. Secret keys show only whether they are set.', [
                'group' => Schema::enum(array_keys($groups), 'One group (default: all)'),
            ], [], function (array $a) use ($groups) {
                $values = app(Settings::class)->all();
                $pick = isset($a['group']) ? [$a['group'] => $groups[$a['group']]] : $groups;

                return ['groups' => collect($pick)->map(fn ($g) => [
                    'label' => $g['label'],
                    'intro' => $g['intro'] ?? null,
                    'fields' => collect($g['fields'])->map(fn ($f, $key) => array_filter([
                        'label' => $f['label'],
                        'type' => $f['type'],
                        'options' => $f['options'] ?? null,
                        'value' => self::settingValue($key, $f, $values[$key] ?? null),
                    ], fn ($v) => $v !== null))->all(),
                ])->all()];
            }, self::ADMIN),

            new Tool('update_settings', 'Change settings in one group. Send only the keys to change in "values" (see get_settings for keys and types): booleans true/false, images as an https link, data: URI or base64, null to clear an image. Changes to tracking tags and custom code alert the admins.', [
                'group' => Schema::enum(array_keys($groups), 'Settings group'),
                'values' => Schema::object([], 'Setting key => new value'),
            ], ['group', 'values'], function (array $a, User $user) use ($groups) {
                $fields = $groups[$a['group']]['fields'];
                $unknown = array_diff(array_keys((array) $a['values']), array_keys($fields));
                if ($unknown) {
                    throw new ToolError('Not in the '.$a['group'].' group: '.implode(', ', $unknown).'. Use get_settings to see the keys.');
                }
                $current = app(Settings::class)->all();
                $input = [];
                foreach ($fields as $key => $field) {
                    $sent = array_key_exists($key, $a['values']);
                    $value = $a['values'][$key] ?? null;
                    if ($field['type'] === 'image') {
                        if ($sent && blank($value)) {
                            $input["remove_{$key}"] = true;
                        } elseif ($sent) {
                            $input[$key] = $value;
                        }

                        continue;
                    }
                    $input[$key] = $sent ? $value : ($field['type'] === 'boolean' ? ($current[$key] ?? '0') === '1' : $current[$key] ?? null);
                    if ($field['type'] === 'boolean') {
                        $input[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
                    }
                }
                $input = self::files($input, collect($fields)->where('type', 'image')->keys()->all());
                $result = self::call($user, SettingsController::class, 'update', $input, ['group' => $a['group']]);
                $values = app(Settings::class)->all();

                return self::done($result, ['values' => collect($fields)->map(fn ($f, $key) => self::settingValue($key, $f, $values[$key] ?? null))->all()]);
            }),
        ];
    }

    /** @return list<Tool> */
    private static function users(): array
    {
        $fields = [
            'name' => Schema::string('Name', 100),
            'email' => Schema::string('Email (also the sign-in name)', 190),
            'role' => Schema::enum(array_keys(config('unicrop.roles')), 'admin = everything, sales = leads and customers, viewer = read only'),
            'password' => Schema::string('Password: at least 10 characters with letters and numbers'),
            'is_active' => Schema::bool('Can sign in'),
        ];

        return [
            Tool::read('list_users', 'Team members (admin panel users) with role, status, last sign-in and whether two-factor is set up.', [], [], fn () => [
                'items' => User::orderBy('name')->get()->map(fn (User $u) => self::userRow($u))->all(),
            ], self::ADMIN),

            new Tool('create_user', 'Add a team member. Tell them their password through a private channel; admins are asked to set up two-factor sign-in.', $fields, ['name', 'email', 'role', 'password'], function (array $a, User $user) {
                $input = array_merge(['is_active' => true], $a, ['password_confirmation' => $a['password'] ?? null]);
                $before = self::maxId(User::class);
                $result = self::call($user, UserController::class, 'store', $input);

                return self::done($result, ['user' => ($u = self::created(User::class, $before)) ? self::userRow($u) : null]);
            }),

            new Tool('update_user', 'Edit a team member. Only the fields you send change (send password only to set a new one). You cannot demote or deactivate yourself.', ['user' => Schema::int('User id'), ...$fields], ['user'], function (array $a, User $user) {
                $target = self::find(User::class, $a['user']);
                $input = self::merge($target->only(['name', 'email', 'role', 'is_active']), $a, array_keys($a));
                unset($input['user']);
                $input['password_confirmation'] = $input['password'] ?? null;

                return self::done(self::call($user, UserController::class, 'update', $input, ['user' => $target]), ['user' => self::userRow($target->fresh())]);
            }),

            new Tool('delete_user', 'Delete a team member (not yourself, not the last admin). Prefer is_active=false. Confirm with the user first.', [
                'user' => Schema::int('User id'),
            ], ['user'], fn (array $a, User $user) => self::done(self::call($user, UserController::class, 'destroy', [], ['user' => self::find(User::class, $a['user'])])), destructive: true),
        ];
    }

    /** @return list<Tool> */
    private static function seo(): array
    {
        return [
            Tool::read('run_seo_check', 'SEO checker over every live product, collection, page and blog post: title and description length, focus keyword, duplicates, missing images and alt text, H1s; plus the last broken-link report.', [
                'type' => Schema::enum(['product', 'category', 'page', 'post'], 'Only this kind of page'),
                'level' => Schema::enum(['error', 'warn'], 'Only pages with problems of this level'),
            ], [], function (array $a) {
                $items = SeoChecker::scan();
                if (! empty($a['type'])) {
                    $items = $items->where('type', $a['type'])->values();
                }
                if (! empty($a['level'])) {
                    $items = $items->filter(fn ($i) => collect($i['issues'])->contains('level', $a['level']))->values();
                }

                return Present::plain([
                    'totals' => ['error' => $items->sum(fn ($i) => collect($i['issues'])->where('level', 'error')->count()), 'warn' => $items->sum(fn ($i) => collect($i['issues'])->where('level', 'warn')->count())],
                    'items' => $items,
                    'broken_links' => DB::table('broken_links')->orderBy('source_type')->orderBy('source_label')->get(),
                ]);
            }, self::ADMIN),

            new Tool('check_broken_links', 'Check every link in products, pages and posts now (external links with a quick request) and refresh the broken-link report. Takes up to a minute.', [], [], function (array $a, User $user) {
                $result = self::call($user, SeoCheckController::class, 'links');

                return self::done($result, ['broken_links' => DB::table('broken_links')->orderBy('source_type')->orderBy('source_label')->get()]);
            }),
        ];
    }

    /** @return list<Tool> */
    private static function security(): array
    {
        return [
            Tool::read('get_security_overview', 'Security centre: the checklist (debug off, HTTPS, private admin address, two-factor, backups, bot check), team two-factor status, package advisories and the file integrity report.', [], [], function (array $a, User $user) {
                $data = AdminCall::viewData($user, SecurityController::class, 'index');

                return Present::plain([
                    'checks' => $data['checks'] ?? [],
                    'team' => collect($data['team'] ?? [])->map(fn (User $u) => self::userRow($u)),
                    'advisories' => $data['advisories'] ?? null,
                    'file_integrity' => $data['integrity'] ?? null,
                ]);
            }, self::ADMIN),

            Tool::read('list_audit_log', 'Audit log (sign-ins, admin changes, alerts, AI assistant actions), newest first, 40 per page.', [
                'action' => Schema::string('Action, or prefix with * (e.g. login*, mcp.*, settings.updated)'),
                'user_id' => Schema::int('Only this team member'),
                'page' => Schema::page(),
            ], [], function (array $a) {
                $page = AuditLog::with('user:id,name,email')
                    ->when($a['action'] ?? null, fn ($q, $act) => $q->where('action', 'like', str_replace('*', '%', $act).'%'))
                    ->when($a['user_id'] ?? null, fn ($q, $u) => $q->where('user_id', (int) $u))
                    ->latest('id')->paginate(40, ['*'], 'page', (int) ($a['page'] ?? 1));

                return Present::page($page, fn ($e) => Present::model($e, ['user' => $e->user])) + [
                    'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
                ];
            }, self::ADMIN),

            new Tool('check_security_advisories', 'Check the installed PHP packages against known security advisories (Packagist) now.', [], [], function (array $a, User $user) {
                $result = self::call($user, SecurityController::class, 'advisories');

                return self::done($result, ['report' => \App\Support\Advisories::lastReport()]);
            }),
        ];
    }

    /** @return list<Tool> */
    private static function system(): array
    {
        return [
            Tool::read('get_system_status', 'System & updates: pending database updates, the go-live checklist, backups, last daily job run, recent errors, file integrity report, PHP and Laravel versions.', [], [], function (array $a, User $user) {
                $data = AdminCall::viewData($user, SystemController::class, 'index');

                return Present::plain([
                    'pending_database_updates' => $data['pending'] ?? [],
                    'go_live_checklist' => $data['checklist'] ?? [],
                    'backups' => $data['backups'] ?? [],
                    'last_daily_job' => isset($data['lastDaily']) ? date(DATE_ATOM, $data['lastDaily']) : null,
                    'recent_errors' => $data['errorLog'] ?? [],
                    'file_integrity' => $data['integrity'] ?? null,
                    'products' => $data['productCount'] ?? null,
                    'categories' => $data['categoryCount'] ?? null,
                    'php' => $data['php'] ?? PHP_VERSION,
                    'laravel' => $data['laravel'] ?? app()->version(),
                ]);
            }, self::ADMIN),

            new Tool('run_database_updates', 'Apply pending database updates after a deploy (normally automatic).', [], [], function (array $a, User $user) {
                $result = self::call($user, SystemController::class, 'migrate');

                return self::done($result, ['output' => $result['output'] ?? null]);
            }),

            new Tool('import_catalogue', 'Import the bundled tile catalogue: adds collections and designs that are missing; existing items are left unchanged.', [], [], fn (array $a, User $user) => self::done(self::call($user, SystemController::class, 'importCatalog'))),

            new Tool('run_daily_job', 'Run the daily job now: lead scores, follow-up reminder emails, privacy clean-up, recommendations and the daily backup.', [], [], fn (array $a, User $user) => self::done(self::call($user, SystemController::class, 'daily'))),

            new Tool('create_backup', 'Make a database backup now (kept on the server; download it from System & updates).', [], [], fn (array $a, User $user) => self::done(self::call($user, SystemController::class, 'backup'))),

            new Tool('run_file_integrity_check', 'Check the code files for changes made without a deploy and for malware patterns; suspicious uploads are quarantined.', [], [], function (array $a, User $user) {
                $result = self::call($user, SystemController::class, 'securityCheck');

                return self::done($result, ['report' => \App\Support\IntegrityMonitor::lastReport()]);
            }),

            new Tool('accept_file_integrity_baseline', 'Accept the current code files as the reference for the file check (only after confirming the changes are your own deploy). Confirm with the user first.', [], [], fn (array $a, User $user) => self::done(self::call($user, SystemController::class, 'securityAccept')), destructive: true),
        ];
    }

    private static function settingValue(string $key, array $field, mixed $value): mixed
    {
        return match (true) {
            in_array($key, self::SECRET, true) => filled($value) ? '(set — hidden)' : null,
            $field['type'] === 'boolean' => $value === '1' || $value === true,
            $field['type'] === 'image' => Present::asset($value),
            default => $value,
        };
    }

    private static function userRow(User $u): array
    {
        return Present::plain([
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_active' => $u->is_active,
            'two_factor' => $u->hasTwoFactor(), 'last_login_at' => $u->last_login_at, 'created_at' => $u->created_at,
        ]);
    }
}
