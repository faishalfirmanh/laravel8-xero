<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelRoomPassenger extends Model
{
    use HasFactory;

    protected $table = 'hotel_room_passengers';

    protected $fillable = [
        'allocation_id',
        'room_number',
        'room_type',
        'bed_capacity',
        'actual_pax',
        'passenger_names',
        'notes',
    ];

    protected $casts = [
        'bed_capacity' => 'integer',
        'actual_pax'   => 'integer',
    ];

    public function allocation()
    {
        return $this->belongsTo(HotelAllocation::class, 'allocation_id');
    }
}
