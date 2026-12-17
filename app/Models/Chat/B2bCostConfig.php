<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class B2bCostConfig extends Model
{
    protected $table = 'b2b_cost_configs';

    protected $fillable = [
        'config_key',
        'label',
        'numeric_value',
        'unit',
        'category',
        'notes',
    ];

    protected $casts = [
        'numeric_value' => 'float',
    ];
}
