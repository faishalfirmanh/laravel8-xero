<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class HotelChatOrder extends Model
{
    protected $table = 'hotel_chat_orders';

    protected $fillable = [
        'session_token',
        'customer_name',
        'customer_phone',
        'order_type',
        'hotel_name',
        'city',
        'area_zone',
        'check_in_label',
        'check_out_label',
        'nights',
        'rooms_qty',
        'room_type',
        'meal_plan',
        'rate_per_night_sar',
        'discount_sar',
        'total_sar',
        'kurs_sar',
        'total_idr',
        'addons_text',
        'notes',
        'status',
        'invoice_number',
    ];

    protected $casts = [
        'nights'             => 'integer',
        'rooms_qty'          => 'integer',
        'rate_per_night_sar' => 'float',
        'discount_sar'       => 'float',
        'total_sar'          => 'float',
        'kurs_sar'           => 'float',
        'total_idr'          => 'float',
    ];
}
