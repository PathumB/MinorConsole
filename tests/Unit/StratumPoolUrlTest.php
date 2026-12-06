<?php

use App\Rules\StratumPoolUrl;

// Called directly (bypassing Laravel's TrimStrings middleware) to prove the rule itself is strict.
it('rejects whitespace and control characters at the rule level', function ($bad) {
    expect(StratumPoolUrl::isValid($bad))->toBeFalse();
})->with([
    'trailing newline' => "stratum+tcp://pool.com:3333\n",
    'leading space' => ' stratum+tcp://pool.com:3333',
    'tab' => "stratum+tcp://pool\t.com:3333",
    'null byte' => "stratum+tcp://pool.com:3333\0",
    'unicode host' => 'stratum+tcp://pооl.com:3333',
    'uppercase scheme attack' => 'STRATUM+TCP://pool.com:3333',
    'non string' => 123,
]);

it('accepts well-formed URLs', function () {
    expect(StratumPoolUrl::isValid('stratum+tcp://pool.example.com:3333'))->toBeTrue()
        ->and(StratumPoolUrl::isValid('stratum+ssl://192.168.1.10:443'))->toBeTrue();
});
