<?php

namespace App\Models;

use Database\Factories\MinerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Miner extends Model
{
    /** @use HasFactory<MinerFactory> */
    use HasFactory;

    // user_id is deliberately NOT fillable: ownership is set from the session, never from input.
    protected $fillable = ['name', 'ip_address', 'pool_url', 'worker'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function poolChangeLogs(): HasMany
    {
        return $this->hasMany(PoolChangeLog::class);
    }
}
