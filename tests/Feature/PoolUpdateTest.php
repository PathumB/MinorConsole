<?php

use App\Jobs\PushPoolToDevice;
use App\Models\Miner;
use App\Models\PoolChangeLog;
use App\Models\User;
use App\Notifications\PoolChanged;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('lets the owner change the pool and writes an audit log row', function () {
    Notification::fake();
    Queue::fake();

    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create(['pool_url' => 'stratum+tcp://old.pool:3333']);

    actingAsConfirmed($user)
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_USER_AGENT' => 'PestBrowser'])
        ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+ssl://new.pool:443'])
        ->assertRedirect();

    expect($miner->fresh()->pool_url)->toBe('stratum+ssl://new.pool:443');

    $log = PoolChangeLog::sole();
    expect($log->user_id)->toBe($user->id)
        ->and($log->miner_id)->toBe($miner->id)
        ->and($log->old_pool_url)->toBe('stratum+tcp://old.pool:3333')
        ->and($log->new_pool_url)->toBe('stratum+ssl://new.pool:443')
        ->and($log->ip_address)->toBe('203.0.113.9')
        ->and($log->user_agent)->toBe('PestBrowser')
        ->and($log->created_at)->not->toBeNull();

    Notification::assertSentTo($user, PoolChanged::class);
    Queue::assertPushed(PushPoolToDevice::class);
});

it('rejects invalid pool URLs and writes no log', function (string $bad) {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create(['pool_url' => 'stratum+tcp://old.pool:3333']);

    actingAsConfirmed($user)
        ->patch(route('miners.pool.update', $miner), ['pool_url' => $bad])
        ->assertSessionHasErrors('pool_url');

    expect($miner->fresh()->pool_url)->toBe('stratum+tcp://old.pool:3333');
    expect(PoolChangeLog::count())->toBe(0);
})->with([
    'http scheme' => 'http://evil.com:80',
    'javascript' => 'javascript:alert(1)',
    'udp' => 'stratum+udp://pool.com:3333',
    'no port' => 'stratum+tcp://pool.com',
    'bad port' => 'stratum+tcp://pool.com:99999',
    'embedded space' => 'stratum+tcp://pool.com:3333 --evil',
    'credentials' => 'stratum+tcp://user:pass@pool.com:3333',
    'path' => 'stratum+tcp://pool.com:3333/../../etc',
    'query' => 'stratum+tcp://pool.com:3333?x=1',
    'no host' => 'stratum+tcp://:3333',
    'underscore host' => 'stratum+tcp://po_ol.com:3333',
    'too long' => 'stratum+tcp://'.str_repeat('a', 300).'.com:3333',
    'empty' => '',
]);

it('accepts valid pool URLs', function (string $good) {
    Queue::fake();
    Notification::fake();

    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create();

    actingAsConfirmed($user)
        ->patch(route('miners.pool.update', $miner), ['pool_url' => $good])
        ->assertSessionHasNoErrors();

    expect($miner->fresh()->pool_url)->toBe($good);
})->with([
    'tcp hostname' => 'stratum+tcp://stratum.slushpool.com:3333',
    'ssl hostname' => 'stratum+ssl://btc.f2pool.com:1314',
    'ipv4' => 'stratum+tcp://10.0.0.5:3333',
    'ipv6' => 'stratum+tcp://[2001:db8::1]:3333',
]);

it('does not log when the pool URL is unchanged', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create(['pool_url' => 'stratum+tcp://same.pool:3333']);

    actingAsConfirmed($user)
        ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://same.pool:3333']);

    expect(PoolChangeLog::count())->toBe(0);
});

it('rate limits pool updates to 10 per minute', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create();

    foreach (range(1, 10) as $i) {
        actingAsConfirmed($user)
            ->patch(route('miners.pool.update', $miner), ['pool_url' => 'nope'])
            ->assertSessionHasErrors('pool_url');
    }

    actingAsConfirmed($user)
        ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://a.pool:1'])
        ->assertStatus(429);
});

it('requires password confirmation for the owner', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create();

    $this->actingAs($user)->withSession(['two_factor_passed' => true])
        ->patch(route('miners.pool.update', $miner), ['pool_url' => 'stratum+tcp://a.pool:1'])
        ->assertRedirect(route('password.confirm'));
});

it('keeps audit rows immutable', function () {
    $log = PoolChangeLog::create([
        'miner_name' => 'x', 'old_pool_url' => 'a', 'new_pool_url' => 'b', 'ip_address' => '127.0.0.1',
    ]);

    expect(fn () => $log->update(['new_pool_url' => 'c']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});

it('keeps the audit log when the miner is deleted', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create();
    $log = PoolChangeLog::create([
        'miner_id' => $miner->id, 'user_id' => $user->id, 'miner_name' => $miner->name,
        'old_pool_url' => 'a', 'new_pool_url' => 'b', 'ip_address' => '127.0.0.1',
    ]);

    $miner->delete();

    expect($log->fresh()->miner_id)->toBeNull()->and($log->fresh()->miner_name)->toBe($miner->name);
});
