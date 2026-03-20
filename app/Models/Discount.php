<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = ['type', 'value', 'min_days', 'last_minute_days'];
    public function ratePlan()
    {
        return $this->belongsTo(RatePlan::class);
    }
}
