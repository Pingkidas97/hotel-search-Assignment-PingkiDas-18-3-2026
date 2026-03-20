<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RatePlanPrice extends Model
{
    protected $fillable = [
        'rate_plan_id',
        'date',
        'price'
    ];

    public function ratePlan()
    {
        return $this->belongsTo(RatePlan::class);
    }
}
