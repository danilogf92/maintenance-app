<?php

namespace App\Modules\DataManagement\Models;

use Illuminate\Database\Eloquent\Model;

class DataOperation extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['summary' => 'array', 'issues' => 'array', 'context' => 'array', 'requested_by' => 'integer', 'protected_user_id' => 'integer',
            'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }
}
