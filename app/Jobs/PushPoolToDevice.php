<?php

namespace App\Jobs;

use App\Contracts\MinerGateway;
use App\Models\Miner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PushPoolToDevice implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $minerId, public string $poolUrl) {}

    public function handle(MinerGateway $gateway): void
    {
        $miner = Miner::find($this->minerId);

        if ($miner !== null) {
            $gateway->setPool($miner, $this->poolUrl);
        }
    }
}
