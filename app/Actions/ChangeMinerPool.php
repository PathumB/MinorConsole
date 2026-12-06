<?php

namespace App\Actions;

use App\Jobs\PushPoolToDevice;
use App\Models\Miner;
use App\Models\PoolChangeLog;
use App\Models\User;
use App\Notifications\PoolChanged;
use Illuminate\Support\Facades\DB;

/**
 * The single code path for changing a pool URL, shared by the web UI and the mobile API.
 */
class ChangeMinerPool
{
    public function __invoke(Miner $miner, User $actor, string $newPoolUrl, string $ip, ?string $userAgent): ?PoolChangeLog
    {
        $log = DB::transaction(function () use ($miner, $actor, $newPoolUrl, $ip, $userAgent) {
            // Lock the row so the recorded "old value" is always the real previous value.
            $locked = Miner::query()->whereKey($miner->getKey())->lockForUpdate()->firstOrFail();

            $old = $locked->pool_url;

            if ($old === $newPoolUrl) {
                return null;
            }

            $locked->pool_url = $newPoolUrl;
            $locked->save();

            // Update + audit row commit (or roll back) together.
            return PoolChangeLog::create([
                'miner_id' => $locked->id,
                'user_id' => $actor->id,
                'miner_name' => $locked->name,
                'old_pool_url' => $old,
                'new_pool_url' => $newPoolUrl,
                'ip_address' => $ip,
                'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ]);
        });

        if ($log !== null) {
            $miner->refresh();
            // Queued side effects run only after the transaction has committed.
            $miner->user->notify((new PoolChanged($log))->afterCommit());
            PushPoolToDevice::dispatch($miner->id, $newPoolUrl)->afterCommit();
        }

        return $log;
    }
}
