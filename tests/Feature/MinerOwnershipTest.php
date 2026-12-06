<?php

use App\Models\Miner;
use App\Models\PoolChangeLog;
use App\Models\User;

it('returns 403 when a user changes the pool of another user\'s miner', function () {
    $owner = User::factory()->create();
    $attacker = User::factory()->create();
    $miner = Miner::factory()->for($owner)->create(['pool_url' => 'stratum+tcp://honest.pool:3333']);

    actingAsConfirmed($attacker)
        ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://evil.pool:3333'])
        ->assertForbidden();

    expect($miner->fresh()->pool_url)->toBe('stratum+tcp://honest.pool:3333');
    expect(PoolChangeLog::count())->toBe(0);
});

it('returns 403 for non-owners even without a recent password confirmation', function () {
    $miner = Miner::factory()->create();

    $this->actingAs(User::factory()->create())
        ->withSession(['two_factor_passed' => true])
        ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://evil.pool:3333'])
        ->assertForbidden();
});

it('does not let a user view another user\'s miner', function () {
    $miner = Miner::factory()->create();

    actingAsConfirmed(User::factory()->create())
        ->get(route('miners.show', $miner))
        ->assertForbidden();
});

it('only lists the current user\'s miners', function () {
    $me = User::factory()->create();
    Miner::factory()->for($me)->create(['name' => 'mine']);
    Miner::factory()->create(['name' => 'theirs']);

    actingAsConfirmed($me)
        ->get(route('miners.index'))
        ->assertInertia(fn ($page) => $page->has('miners', 1)->where('miners.0.name', 'mine'));
});

it('ignores user_id supplied in the request when creating a miner', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    actingAsConfirmed($me)->post(route('miners.store'), [
        'name' => 'M1',
        'ip_address' => '192.168.1.50',
        'pool_url' => 'stratum+ssl://pool.example.com:443',
        'worker' => 'rig.01',
        'user_id' => $other->id,
    ])->assertRedirect();

    expect(Miner::first()->user_id)->toBe($me->id);
});

it('requires authentication', function () {
    $miner = Miner::factory()->create();

    $this->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://x.pool:1'])
        ->assertRedirect(route('login'));
});
