<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoolChangeAudit extends Model
{
    public const UPDATED_AT = null;

    public function miner(): BelongsTo
    {
        return $this->belongsTo(Miner::class);
    }
}
