<?php

namespace App\Support;

use App\Models\AuditLog as Entry;
use Illuminate\Support\Str;
use Throwable;

/**
 * Security log (Admin → Security centre): sign-ins, admin changes, blocked requests.
 * Actions listed in ALERT are also sent to the team straight away (SecurityAlerts).
 */
class AuditLog
{
    public const ALERT = ['settings.tags', 'user.created', 'user.role', 'login.locked', 'backup.failed', 'forms.spike', 'files.changed', 'login.failed_spike', 'security.advisory', 'user.2fa_off'];

    public static function record(string $action, string $description, array $meta = [], ?int $userId = null): void
    {
        try {
            $request = request();
            Entry::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => Str::limit($action, 60, ''),
                'description' => Str::limit($description, 490),
                'meta' => $meta ?: null,
                'ip_hash' => $request?->ip() ? hash('sha256', $request->ip().config('app.key')) : null,
                'created_at' => now(),
            ]);

            // Tag / custom-code changes are a supply-chain risk (requirements 19.6): always alert.
            if ($action === 'settings.updated' && ($meta['group'] ?? null) === 'tags') {
                $action = 'settings.tags';
            }
            if (in_array($action, self::ALERT, true)) {
                SecurityAlerts::send($action, $description);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
