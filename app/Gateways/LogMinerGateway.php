<?php

namespace App\Gateways;

use App\Contracts\MinerGateway;
use App\Models\Miner;
use Illuminate\Support\Facades\Log;

/**
 * Placeholder driver: it logs and never opens a network connection.
 * A real driver must only target the stored, validated miner IP (never a request-supplied host)
 * and be reachable over the hosting site's private network/VPN to avoid SSRF.
 */
class LogMinerGateway implements MinerGateway
{
    public function setPool(Miner $miner, string $poolUrl): void
    {
        Log::info('Would push pool to device', ['miner_id' => $miner->id, 'pool' => $poolUrl]);
    }
}
