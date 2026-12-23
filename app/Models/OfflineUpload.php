<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfflineUpload extends Model
{
    protected $fillable = ['user_id', 'uuid', 'original_name', 'stored_path', 'size', 'mime', 'status'];
}
