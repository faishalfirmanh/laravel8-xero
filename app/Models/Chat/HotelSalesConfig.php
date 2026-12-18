<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class HotelSalesConfig extends Model
{
    protected $table = 'hotel_sales_configs';

    protected $fillable = [
        'config_key',
        'label',
        'numeric_value',
        'text_value',
        'unit',
        'notes',
    ];

    protected $casts = [
        'numeric_value' => 'float',
    ];
}
