<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Sign in with Google" (OpenID Connect, authorisation-code flow). Google only proves
 * who the person is: they get in only when their verified Google email already belongs
 * to an active admin account, and two-factor sign-in still applies.
 */
class GoogleAuthController extends AuthController
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request)
    {
        abort_unless(self::enabled(), 404);

        $state = Str::random(40);
        $request->session()->put('google.state', $state);
        $request->session()->put('google.remember', $request->boolean('remember'));

        return redirect()->away(self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request)
    {
        abort_unless(self::enabled(), 404);

        $state = $request->session()->pull('google.state');
        $remember = (bool) $request->session()->pull('google.remember', false);

        if (! $state || ! is_string($request->query('state')) || ! hash_equals($state, $request->query('state'))) {
            return $this->back('Google sign-in expired. Please try again.');
        }

        if ($request->filled('error') || ! is_string($request->query('code'))) {
            return $this->back('Google sign-in was cancelled.');
        }

        try {
            $token = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'code' => $request->query('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ])->throw()->json('access_token');

            $profile = Http::withToken((string) $token)->timeout(10)->get(self::USERINFO_URL)->throw()->json();
        } catch (Throwable $e) {
            Log::warning('Google sign-in failed', ['error' => $e->getMessage()]);

            return $this->back('Could not reach Google. Please try again, or sign in with your password.');
        }

        $email = Str::lower((string) ($profile['email'] ?? ''));
        if ($email === '' || ($profile['email_verified'] ?? false) !== true) {
            return $this->back('Your Google account has no verified email address.');
        }

        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user) {
            $this->failed($email, false, 'Google account');

            return $this->back("{$email} does not have an active admin account. Ask an admin to add you under Users first.");
        }

        return $this->signIn($request, $user, $remember, 'Google');
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('admin.login.google.callback');
    }

    private function back(string $message)
    {
        return redirect()->route('admin.login')->withErrors(['email' => $message]);
    }
}
