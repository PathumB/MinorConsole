<?php

namespace App\Http\Controllers;

use App\Actions\ChangeMinerPool;
use App\Http\Requests\UpdatePoolRequest;
use App\Models\Miner;
use Illuminate\Http\RedirectResponse;

class MinerPoolController extends Controller
{
    public function update(UpdatePoolRequest $request, Miner $miner, ChangeMinerPool $changePool): RedirectResponse
    {
        $log = $changePool(
            $miner,
            $request->user(),
            $request->validated('pool_url'),
            $request->ip(),
            $request->userAgent(),
        );

        return back()->with('status', $log ? 'Pool URL updated.' : 'Pool URL is unchanged.');
    }
}
