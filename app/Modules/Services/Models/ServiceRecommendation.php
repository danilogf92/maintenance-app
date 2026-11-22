<?php

namespace App\Modules\Services\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRecommendation extends Model
{
    protected $guarded = ['id'];
    public function service() { return $this->belongsTo(Service::class); }
}
