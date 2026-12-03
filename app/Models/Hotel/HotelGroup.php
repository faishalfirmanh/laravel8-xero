<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelGroup extends Model
{
    use HasFactory;

    protected $table = 'hotel_groups';

    protected $fillable = [
        'group_code',
        'group_name',
        'source_category',
        'departure_date',
        'total_pax',
        'duration_days',
        'flight_route',
        'guide_name',
        'season_type',
        'source_sheet',
        'notes',
    ];

    protected $casts = [
        'departure_date' => 'date',
        'total_pax'      => 'integer',
    ];

    public function allocations()
    {
        return $this->hasMany(HotelAllocation::class, 'group_id');
    }

    public function extraZiarahs()
    {
        return $this->hasMany(HotelExtraZiarah::class, 'group_id');
    }
}
