<?php

use App\Models\User;
use App\Services\TwoFactorService;
use PragmaRX\Google2FA\Google2FA;

function userWithTwoFactor(): array
{
    $service = app(TwoFactorService::class);
    $user = User::factory()->create();
    $secret = $service->generateSecret();
    $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

    return [$user, $secret, $service];
}

it('can enable 2FA end to end and receives recovery codes', function () {
    $user = User::factory()->create();

    actingAsConfirmed($user)->post(route('two-factor.enable'))->assertRedirect();
    $user->refresh();
    expect($user->two_factor_secret)->not->toBeNull()->and($user->hasTwoFactorEnabled())->toBeFalse();

    $code = (new Google2FA)->getCurrentOtp($user->two_factor_secret);
    actingAsConfirmed($user)->post(route('two-factor.confirm'), ['code' => $code])
        ->assertSessionHas('recovery_codes');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();
    expect(session('recovery_codes'))->toHaveCount(8);
});

it('rejects a wrong code during setup', function () {
    $user = User::factory()->create();
    actingAsConfirmed($user)->post(route('two-factor.enable'));

    actingAsConfirmed($user->fresh())->post(route('two-factor.confirm'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('blocks the app after password login until the TOTP challenge is passed', function () {
    [$user, $secret] = userWithTwoFactor();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->get(route('miners.index'))->assertRedirect(route('two-factor.challenge'));

    $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
    $this->get(route('miners.index'))->assertRedirect(route('two-factor.challenge'));

    $this->post(route('two-factor.verify'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertSessionHasNoErrors();
    $this->get(route('miners.index'))->assertOk();
});

it('does not accept the same TOTP code twice (replay protection)', function () {
    [$user, $secret, $service] = userWithTwoFactor();
    $code = (new Google2FA)->getCurrentOtp($secret);

    expect($service->verifyTotp($user->fresh(), $code))->toBeTrue();
    expect($service->verifyTotp($user->fresh(), $code))->toBeFalse();
});

it('accepts each recovery code only once', function () {
    [$user, , $service] = userWithTwoFactor();
    $codes = $service->generateRecoveryCodes($user);

    expect($service->useRecoveryCode($user->fresh(), $codes[0]))->toBeTrue();
    expect($service->useRecoveryCode($user->fresh(), $codes[0]))->toBeFalse();
    expect($service->useRecoveryCode($user->fresh(), 'wrong-code'))->toBeFalse();
    expect($user->fresh()->two_factor_recovery_codes)->toHaveCount(7);
});

it('stores the secret encrypted and never exposes it in the user JSON', function () {
    [$user, $secret] = userWithTwoFactor();

    expect(DB::table('users')->where('id', $user->id)->value('two_factor_secret'))->not->toBe($secret);
    expect($user->toArray())->not->toHaveKey('two_factor_secret');
});

it('requires the password to disable 2FA', function () {
    [$user] = userWithTwoFactor();

    actingAsConfirmed($user)->delete(route('two-factor.disable'), ['password' => 'wrong'])
        ->assertSessionHasErrors('password');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();

    actingAsConfirmed($user)->delete(route('two-factor.disable'), ['password' => 'password']);
    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});
