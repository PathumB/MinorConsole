<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public function __construct(private Google2FA $google2fa = new Google2FA) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function otpauthUri(User $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl(config('app.name'), $user->email, $secret);
    }

    /**
     * Verify a TOTP code. A code can be used only once: the accepted time-step must be
     * newer than the last accepted one (replay protection). Window of 1 step = ±30 s drift.
     */
    public function verifyTotp(User $user, string $code): bool
    {
        if ($user->two_factor_secret === null || ! preg_match('/\A\d{6}\z/', $code)) {
            return false;
        }

        // We check the time-steps ourselves rather than via Google2FA::verifyKeyNewer():
        // when no previous timestamp exists that method returns a plain `true` (not a
        // time-step), which would corrupt the replay-protection counter.
        $current = $this->google2fa->getTimestamp();
        $last = $user->two_factor_last_timestep ?? -1;
        $timestep = false;

        foreach ([0, -1, 1] as $offset) {
            $candidate = $current + $offset;

            if ($candidate > $last && hash_equals($this->google2fa->oathTotp($user->two_factor_secret, $candidate), $code)) {
                $timestep = $candidate;
                break;
            }
        }

        if ($timestep === false) {
            return false;
        }

        $user->forceFill(['two_factor_last_timestep' => $timestep])->save();

        return true;
    }

    /** @return list<string> plain-text codes (shown once); only HMAC hashes are stored. */
    public function generateRecoveryCodes(User $user): array
    {
        $plain = collect(range(1, 8))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();

        $user->forceFill([
            'two_factor_recovery_codes' => array_map($this->hashCode(...), $plain),
        ])->save();

        return $plain;
    }

    /** Consume a recovery code (single use). */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $hash = $this->hashCode(Str::lower(trim($code)));
        $stored = $user->two_factor_recovery_codes ?? [];

        foreach ($stored as $i => $candidate) {
            if (hash_equals($candidate, $hash)) {
                unset($stored[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($stored)])->save();

                return true;
            }
        }

        return false;
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
