<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class VisaBusRateTier extends Model
{
    protected $table = 'visa_bus_rate_tiers';

    protected $fillable = [
        'rate_scheme',
        'min_pax',
        'max_pax',
        'price_usd_per_pax',
        'effective_label',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'min_pax'           => 'integer',
        'max_pax'           => 'integer',
        'price_usd_per_pax' => 'float',
        'is_active'         => 'boolean',
    ];
}
