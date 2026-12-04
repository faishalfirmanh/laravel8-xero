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
        'season_period',
        'valid_from',
        'valid_until',
        'rate_dbl_sar',
        'rate_trpl_sar',
        'rate_quad_sar',
        'rate_quint_sar',
        'notes',
    ];

    protected $casts = [
        'valid_from'     => 'date',
        'valid_until'    => 'date',
        'rate_dbl_sar'   => 'decimal:2',
        'rate_trpl_sar'  => 'decimal:2',
        'rate_quad_sar'  => 'decimal:2',
        'rate_quint_sar' => 'decimal:2',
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
