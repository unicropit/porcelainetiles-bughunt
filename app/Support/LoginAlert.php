<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Emails an admin user when their account signs in from a new place (a different internet address). */
class LoginAlert
{
    public static function check(User $user, Request $request, string $how): void
    {
        $hash = SpamGuard::ipHash($request);
        $previous = $user->last_login_ip_hash;
        $user->forceFill(['last_login_ip_hash' => $hash])->save();

        if (! $previous || $previous === $hash || ! $user->email || ! rescue(fn () => app(Settings::class)->get('login_alerts', '1'), '1', report: false)) {
            return;
        }

        $agent = UserAgent::parse($request->userAgent());
        $body = implode("\n", [
            "Hello {$user->name},",
            '',
            'Your admin account on '.config('app.url').' was just signed in from a new place.',
            'When: '.now()->format('j M Y, H:i'),
            'How: '.$how,
            'Device: '.trim(($agent['browser'] ?? '').' on '.($agent['os'] ?? '').' ('.($agent['device'] ?? '').')'),
            '',
            'If this was you, there is nothing to do.',
            'If not: change your password in Admin → My profile, remove ADMIN_ACCESS_TOKEN from .env, and tell your developer.',
        ]);

        try {
            Mail::to($user->email)->send(new \App\Mail\SecurityNotice('New sign-in to your website admin account', $body));
        } catch (Throwable $e) {
            Log::warning('Login alert email failed: '.$e->getMessage());
        }
    }
}
