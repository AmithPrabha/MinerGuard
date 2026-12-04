<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Miner extends Model
{
    protected $fillable = ['name', 'ip_address', 'worker_name', 'pool_url'];
}
