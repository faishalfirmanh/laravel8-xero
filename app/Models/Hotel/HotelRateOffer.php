<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterData\Hotel;

class HotelRateOffer extends Model
{
    use HasFactory;

    protected $table = 'hotel_rate_offers';

    protected $fillable = [
        'hotel_id',
        'supplier_id',
        'hotel_name',
        'city',
        'area_zone',
        'season_period',
        'meal_plan',
        'season_category',
        'valid_from',
        'valid_until',
        'rate_dbl_sar',
        'rate_trpl_sar',
        'rate_quad_sar',
        'rate_quint_sar',
        'rate_dbl_ro_sar',
        'rate_trpl_ro_sar',
        'rate_quad_ro_sar',
        'max_discount_sar',
        'notes',
    ];

    protected $casts = [
        'valid_from'       => 'date:Y-m-d',
        'valid_until'      => 'date:Y-m-d',
        'rate_dbl_sar'     => 'decimal:2',
        'rate_trpl_sar'    => 'decimal:2',
        'rate_quad_sar'    => 'decimal:2',
        'rate_quint_sar'   => 'decimal:2',
        'rate_dbl_ro_sar'  => 'decimal:2',
        'rate_trpl_ro_sar' => 'decimal:2',
        'rate_quad_ro_sar' => 'decimal:2',
        'max_discount_sar' => 'decimal:2',
    ];

    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function supplier()
    {
        return $this->belongsTo(HotelSupplier::class, 'supplier_id');
    }
}
