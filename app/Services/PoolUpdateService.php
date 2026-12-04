<?php

namespace App\Services;

use App\Models\PoolChangeAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PoolUpdateService
{
    public function update(User $actor, int|string $minerId, string $pool, string $ip): bool
    {
        return DB::transaction(function () use ($actor, $minerId, $pool, $ip) {
            $miner = $actor->miners()->lockForUpdate()->findOrFail($minerId);
            Gate::forUser($actor)->authorize('updatePool', $miner);
            $previous = $miner->pool_url;
            if ($previous === $pool) {
                return false;
            }
            $miner->pool_url = $pool;
            $miner->saveOrFail();
            $audit = new PoolChangeAudit;
            $audit->miner_id = $miner->id;
            $audit->user_id = $actor->id;
            $audit->old_pool_url = $previous;
            $audit->new_pool_url = $pool;
            $audit->ip_address = $ip;
            $audit->saveOrFail();

            return true;
        }, 3);
    }
}
