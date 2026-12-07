<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SALES = 'sales';

    public const ROLE_VIEWER = 'viewer';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** Checks an authenticator code, or uses up one recovery code. */
    public function verifyTwoFactor(string $code): bool
    {
        if (! $this->hasTwoFactor()) {
            return false;
        }
        if (\App\Support\Totp::verify($this->two_factor_secret, $code, 'user'.$this->id)) {
            return true;
        }

        $code = strtolower(trim($code));
        $codes = (array) $this->two_factor_recovery_codes;
        foreach ($codes as $i => $recovery) {
            if (strlen($code) > 10 && hash_equals($recovery, $code)) {
                unset($codes[$i]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                \App\Support\AuditLog::record('login.recovery_code', "{$this->email} used a recovery code (".count($codes).' left).', userId: $this->id);

                return true;
            }
        }

        return false;
    }

    /** Two-factor is required for admins when switched on in Settings → Security. */
    public function mustUseTwoFactor(): bool
    {
        $setting = rescue(fn () => app(\App\Support\Settings::class)->get('require_2fa', '1'), '1', report: false);

        return $setting === 'all' || ($setting === '1' && $this->isAdmin());
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Admin and Sales can work leads, reply to customers and handle tickets. */
    public function canWorkLeads(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SALES], true);
    }

    public function roleLabel(): string
    {
        return config('unicrop.roles.'.$this->role, ucfirst((string) $this->role));
    }
}
