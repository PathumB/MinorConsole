<?php

namespace App\Http\Controllers\Api;

use App\Actions\ChangeMinerPool;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePoolRequest;
use App\Models\Miner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MinerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->miners()->get(['id', 'name', 'ip_address', 'pool_url', 'worker']),
        ]);
    }

    public function updatePool(UpdatePoolRequest $request, Miner $miner, ChangeMinerPool $changePool): JsonResponse
    {
        $changePool($miner, $request->user(), $request->validated('pool_url'), $request->ip(), $request->userAgent());

        return response()->json(['data' => $miner->fresh()->only(['id', 'name', 'pool_url'])]);
    }
}
