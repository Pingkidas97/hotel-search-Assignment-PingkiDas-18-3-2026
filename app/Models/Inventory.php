<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $fillable = ['room_type_id', 'date', 'available_rooms', 'base_price'];
    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
}
