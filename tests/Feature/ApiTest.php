<?php

use App\Models\Miner;
use App\Models\PoolChangeLog;
use App\Models\User;
use App\Services\TwoFactorService;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;

it('issues a token for valid credentials', function () {
    $user = User::factory()->create();

    $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'phone'])
        ->assertOk()->assertJsonStructure(['token']);

    $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'nope', 'device_name' => 'phone'])
        ->assertUnprocessable();
});

it('requires a TOTP code to issue a token when 2FA is enabled', function () {
    $user = User::factory()->create();
    $secret = app(TwoFactorService::class)->generateSecret();
    $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

    $payload = ['email' => $user->email, 'password' => 'password', 'device_name' => 'phone'];

    $this->postJson('/api/tokens', $payload)->assertUnprocessable();
    $this->postJson('/api/tokens', $payload + ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertOk();
});

it('lists only the token owner\'s miners', function () {
    $me = User::factory()->create();
    Miner::factory()->for($me)->create();
    Miner::factory()->count(2)->create();

    Sanctum::actingAs($me);
    $this->getJson('/api/miners')->assertOk()->assertJsonCount(1, 'data');
});

it('returns 403 when changing another user\'s miner over the API', function () {
    $miner = Miner::factory()->create(['pool_url' => 'stratum+tcp://honest.pool:3333']);

    Sanctum::actingAs(User::factory()->create());
    $this->patchJson("/api/miners/{$miner->id}/pool", ['pool_url' => 'stratum+tcp://evil.pool:3333'])
        ->assertForbidden();

    expect($miner->fresh()->pool_url)->toBe('stratum+tcp://honest.pool:3333');
});

it('lets the owner change the pool over the API with an audit log', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create();

    Sanctum::actingAs($user);
    $this->patchJson("/api/miners/{$miner->id}/pool", ['pool_url' => 'stratum+ssl://new.pool:443'])
        ->assertOk();

    expect(PoolChangeLog::sole()->new_pool_url)->toBe('stratum+ssl://new.pool:443');
});

it('rejects unauthenticated API calls', function () {
    $this->getJson('/api/miners')->assertUnauthorized();
});
