<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users who enabled 2FA are "half logged in" after the password step until
 * they pass the TOTP / recovery-code challenge in this session.
 */
class EnsureTwoFactorPassed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasTwoFactorEnabled() && $request->session()->get('two_factor_passed') !== true) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
