<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class VisaPricingConfig extends Model
{
    protected $table = 'visa_pricing_configs';

    protected $fillable = [
        'config_key',
        'label',
        'value_text',
        'numeric_value',
        'unit',
        'category',
        'notes',
    ];

    protected $casts = [
        'numeric_value' => 'float',
    ];
}
