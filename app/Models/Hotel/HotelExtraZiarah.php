<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelExtraZiarah extends Model
{
    use HasFactory;

    protected $table = 'hotel_extra_ziarahs';

    protected $fillable = [
        'group_id',
        'source_category',
        'destination_name',
        'ziarah_date',
        'pax_count',
        'bus_vendor_or_driver',
        'guide_name',
        'cost_sar',
        'charge_to_jamaah_sar',
        'status',
        'notes',
    ];

    protected $casts = [
        'ziarah_date'          => 'date',
        'pax_count'            => 'integer',
        'cost_sar'             => 'decimal:2',
        'charge_to_jamaah_sar' => 'decimal:2',
    ];

    public function group()
    {
        return $this->belongsTo(HotelGroup::class, 'group_id');
    }
}
