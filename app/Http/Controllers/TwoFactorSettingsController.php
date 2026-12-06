<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorSettingsController extends Controller
{
    /** Step 1: generate a secret (not active until confirmed). */
    public function enable(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            $user->forceFill([
                'two_factor_secret' => $twoFactor->generateSecret(),
                'two_factor_confirmed_at' => null,
                'two_factor_last_timestep' => null,
            ])->save();
        }

        return back();
    }

    /** Step 2: prove the authenticator app works, then activate and show recovery codes once. */
    public function confirm(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();

        if ($user->two_factor_secret === null || $user->hasTwoFactorEnabled() || ! $twoFactor->verifyTotp($user, $request->string('code'))) {
            throw ValidationException::withMessages(['code' => 'The provided code is invalid.']);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $request->session()->put('two_factor_passed', true);

        return back()->with('recovery_codes', $twoFactor->generateRecoveryCodes($user));
    }

    public function regenerateCodes(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        abort_unless($request->user()->hasTwoFactorEnabled(), 404);

        return back()->with('recovery_codes', $twoFactor->generateRecoveryCodes($request->user()));
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_timestep' => null,
        ])->save();

        return back();
    }
}
