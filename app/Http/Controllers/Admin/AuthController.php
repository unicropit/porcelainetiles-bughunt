<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        $credentials['email'] = Str::lower($credentials['email']);
        $credentials['is_active'] = true;

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($throttleKey, 60);
            $this->failed($credentials['email'], RateLimiter::tooManyAttempts($throttleKey, 5));

            throw ValidationException::withMessages(['email' => 'These details do not match an active account.']);
        }

        RateLimiter::clear($throttleKey);
        $user = User::where('email', $credentials['email'])->where('is_active', true)->firstOrFail();

        return $this->signIn($request, $user, $request->boolean('remember'), 'email and password');
    }

    /**
     * Secret sign-in link: /{admin}/access/{token}. The token lives only in .env,
     * so the link works for whoever holds it — treat it like a password.
     */
    public function access(Request $request, string $token)
    {
        $expected = (string) config('unicrop.access_token');

        abort_if(strlen($expected) < 32 || ! hash_equals($expected, $token), 404);

        $email = config('unicrop.access_email');
        $admin = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->when($email, fn ($q) => $q->where('email', Str::lower($email)))
            ->orderBy('id')
            ->first();

        if (! $admin) {
            return redirect()->route('admin.login')->with('status', 'No active admin account yet — finish the installer at /install first.');
        }

        Log::info('Admin access link opened', ['user' => $admin->email, 'ip' => $request->ip()]);

        // Redirect straight away so the secret isn't left in the address bar or history.
        return $this->signIn($request, $admin, true, 'private admin link', viaLink: true);
    }

    /** Second step when the account has two-factor sign-in switched on. */
    public function showTwoFactor(Request $request)
    {
        abort_unless($request->session()->has('2fa.user'), 404);

        return view('admin.auth.two-factor');
    }

    public function twoFactor(Request $request)
    {
        $pending = $request->session()->get('2fa.user');
        abort_unless($pending, 404);

        $request->validate(['code' => 'required|string|max:40']);
        $user = User::where('id', $pending['id'])->where('is_active', true)->first();
        $key = '2fa|'.$pending['id'].'|'.$request->ip();

        if (! $user || RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many attempts. Sign in again in a few minutes.']);
        }

        if (! $user->verifyTwoFactor($request->input('code'))) {
            RateLimiter::hit($key, 300);
            $this->failed($user->email, RateLimiter::tooManyAttempts($key, 5), 'two-factor code');

            throw ValidationException::withMessages(['code' => 'That code is not right. Use the 6-digit code from your authenticator app, or a recovery code.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget('2fa.user');

        return $this->complete($request, $user, (bool) $pending['remember'], $pending['via'].' + two-factor code', (bool) $pending['link']);
    }

    public function logout(Request $request)
    {
        AuditLog::record('logout', ($request->user()?->email ?? 'User').' signed out.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }

    protected function signIn(Request $request, User $user, bool $remember, string $via, bool $viaLink = false)
    {
        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put('2fa.user', ['id' => $user->id, 'remember' => $remember, 'via' => $via, 'link' => $viaLink]);

            return redirect()->route('admin.two-factor');
        }

        return $this->complete($request, $user, $remember, $via, $viaLink);
    }

    private function complete(Request $request, User $user, bool $remember, string $via, bool $viaLink)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        if ($viaLink) {
            // The installer gave this admin a random password nobody knows; let them set one without it.
            $request->session()->put('signed_in_with_link', true);
        }
        $user->forceFill(['last_login_at' => now()])->save();
        \App\Support\LoginAlert::check($user, $request, $via);
        AuditLog::record('login.success', "{$user->email} signed in ({$via}).", userId: $user->id);

        return $viaLink ? redirect()->route('admin.dashboard') : redirect()->intended(route('admin.dashboard'));
    }

    /** Logs the failure; locks and floods of failures alert the team (requirements 19.7). */
    protected function failed(string $email, bool $locked, string $what = 'password'): void
    {
        AuditLog::record('login.failed', "Failed admin sign-in for {$email} (wrong {$what}).");
        if ($locked) {
            AuditLog::record('login.locked', "Admin sign-in for {$email} locked after 5 wrong attempts.");
        }

        $window = 'failed-logins:'.intdiv(time(), 900);
        Cache::add($window, 0, now()->addMinutes(20));
        if (Cache::increment($window) === 20) {
            AuditLog::record('login.failed_spike', '20 failed admin sign-ins within 15 minutes (possible password-guessing attack).');
        }
    }
}
