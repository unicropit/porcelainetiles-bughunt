<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLog;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $setup = null;
        if (! $user->hasTwoFactor() && ($secret = $request->session()->get('2fa.setup'))) {
            // A broken QR image must not block setup: the key below it can be typed into the app instead.
            $qr = rescue(fn () => Totp::qrSvg(Totp::uri($secret, $user->email, (string) app(\App\Support\Settings::class)->get('site_name'))), null);
            $setup = ['secret' => $secret, 'qr' => $qr];
        }

        return view('admin.profile', ['user' => $user, 'viaLink' => (bool) $request->session()->get('signed_in_with_link'), 'setup' => $setup]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user)],
            // Signed in with the private admin link: the old (random) password isn't needed.
            'current_password' => $request->session()->get('signed_in_with_link') ? 'nullable' : 'required_with:password|nullable|current_password',
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        $user->name = $data['name'];
        $user->email = Str::lower($data['email']);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();
        if (! empty($data['password'])) {
            AuditLog::record('user.password', "{$user->email} changed their password.");
        }

        return back()->with('status', 'Profile updated.');
    }

    public function twoFactorStart(Request $request)
    {
        $request->session()->put('2fa.setup', Totp::secret());

        return redirect()->to(route('admin.profile.edit').'#two-factor');
    }

    public function twoFactorConfirm(Request $request)
    {
        $secret = $request->session()->get('2fa.setup');
        $request->validate(['code' => 'required|string|max:10']);

        if (! $secret || ! Totp::verify($secret, $request->input('code'))) {
            return redirect()->to(route('admin.profile.edit').'#two-factor')->withErrors(['tf_code' => 'That code is not right. Check the time on your phone and try the newest code.']);
        }

        $codes = Totp::recoveryCodes();
        $request->user()->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $codes, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('2fa.setup');
        AuditLog::record('user.2fa_on', $request->user()->email.' switched on two-factor sign-in.');

        return redirect()->to(route('admin.profile.edit').'#two-factor')->with('status', 'Two-factor sign-in is on.')->with('recovery_codes', $codes);
    }

    public function twoFactorDisable(Request $request)
    {
        $user = $request->user();
        abort_if($user->mustUseTwoFactor(), 403);
        $request->validate(['code' => 'required|string|max:40']);

        if (! $user->verifyTwoFactor($request->input('code'))) {
            return redirect()->to(route('admin.profile.edit').'#two-factor')->withErrors(['disable_code' => 'That code is not right.']);
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        AuditLog::record('user.2fa_off', $user->email.' switched off two-factor sign-in.');

        return redirect()->to(route('admin.profile.edit').'#two-factor')->with('status', 'Two-factor sign-in is off.');
    }
}
