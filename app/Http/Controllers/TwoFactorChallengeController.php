<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled() || $request->session()->get('two_factor_passed') === true) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();

        $ok = ! empty($data['code'])
            ? $twoFactor->verifyTotp($user, $data['code'])
            : (! empty($data['recovery_code']) && $twoFactor->useRecoveryCode($user, $data['recovery_code']));

        if (! $ok) {
            throw ValidationException::withMessages(['code' => 'The provided code is invalid.']);
        }

        $request->session()->put('two_factor_passed', true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
