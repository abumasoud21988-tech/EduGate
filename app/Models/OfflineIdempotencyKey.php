<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfflineIdempotencyKey extends Model
{
    protected $fillable = ['user_id', 'idempotency_key', 'resource_type', 'resource_id'];
}
