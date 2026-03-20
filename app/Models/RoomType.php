<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomType extends Model
{
    protected $fillable = ['name', 'max_adults', 'total_rooms'];
    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
    public function ratePlans()
    {
        return $this->hasMany(RatePlan::class);
    }
}
