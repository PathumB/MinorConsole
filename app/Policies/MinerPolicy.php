<?php

namespace App\Policies;

use App\Models\Miner;
use App\Models\User;

class MinerPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // the index query is itself scoped to the user's own miners
    }

    public function view(User $user, Miner $miner): bool
    {
        return $miner->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Only the owner may change a miner (including its pool URL). */
    public function update(User $user, Miner $miner): bool
    {
        return $miner->user_id === $user->id;
    }
}
