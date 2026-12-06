<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMinerRequest;
use App\Models\Miner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MinerController extends Controller
{
    public function index(Request $request): Response
    {
        // Scoped to the current user: other users' miners are never even loaded.
        return Inertia::render('Miners/Index', [
            'miners' => $request->user()->miners()->latest()->get(['id', 'name', 'ip_address', 'pool_url', 'worker']),
            'twoFactorEnabled' => $request->user()->hasTwoFactorEnabled(),
        ]);
    }

    public function store(StoreMinerRequest $request): RedirectResponse
    {
        $miner = $request->user()->miners()->create($request->validated());

        return to_route('miners.show', $miner)->with('status', 'Miner added.');
    }

    public function show(Request $request, Miner $miner): Response
    {
        Gate::authorize('view', $miner);

        return Inertia::render('Miners/Show', [
            'miner' => $miner->only(['id', 'name', 'ip_address', 'pool_url', 'worker']),
            'logs' => $miner->poolChangeLogs()
                ->with('user:id,name')
                ->latest('id')
                ->limit(50)
                ->get()
                ->map(fn ($l) => [
                    'id' => $l->id,
                    'user' => $l->user?->name ?? 'deleted user',
                    'old_pool_url' => $l->old_pool_url,
                    'new_pool_url' => $l->new_pool_url,
                    'ip_address' => $l->ip_address,
                    'created_at' => $l->created_at->toDateTimeString(),
                ]),
        ]);
    }
}
