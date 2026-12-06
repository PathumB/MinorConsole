<?php

namespace App\Contracts;

use App\Models\Miner;

/**
 * Seam for talking to real hardware (Antminer / Whatsminer / Foreman APIs).
 * Only a logging implementation ships here; see docs/ARCHITECTURE.md.
 */
interface MinerGateway
{
    public function setPool(Miner $miner, string $poolUrl): void;
}
