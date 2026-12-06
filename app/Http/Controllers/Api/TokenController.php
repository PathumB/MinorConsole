<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    /** Mobile login: email + password (+ TOTP / recovery code when 2FA is on) -> bearer token. */
    public function store(Request $request, TwoFactorService $twoFactor): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:32'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // Same message for unknown user / wrong password to avoid user enumeration.
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        if ($user->hasTwoFactorEnabled()) {
            $ok = ! empty($data['code'])
                ? $twoFactor->verifyTotp($user, $data['code'])
                : (! empty($data['recovery_code']) && $twoFactor->useRecoveryCode($user, $data['recovery_code']));

            if (! $ok) {
                throw ValidationException::withMessages(['code' => 'A valid two-factor code is required.']);
            }
        }

        return response()->json([
            'token' => $user->createToken($data['device_name'])->plainTextToken,
        ]);
    }
}
