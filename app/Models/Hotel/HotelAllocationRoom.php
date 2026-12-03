<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelAllocationRoom extends Model
{
    use HasFactory;

    protected $table = 'hotel_allocation_rooms';

    protected $fillable = [
        'allocation_id',
        'room_type',
        'quantity',
        'nights',
        'rate_sar',
        'charge_sar',
        'notes',
    ];

    protected $casts = [
        'quantity'   => 'integer',
        'nights'     => 'integer',
        'rate_sar'   => 'decimal:2',
        'charge_sar' => 'decimal:2',
    ];

    public function allocation()
    {
        return $this->belongsTo(HotelAllocation::class, 'allocation_id');
    }
}
