<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelVendorPaymentItem extends Model
{
    use HasFactory;

    protected $table = 'hotel_vendor_payment_items';

    protected $fillable = [
        'payment_id',
        'allocation_id',
        'hotel_name',
        'reservation_number',
        'payment_type',
        'amount_sar',
        'notes',
    ];

    protected $casts = [
        'amount_sar' => 'decimal:2',
    ];

    public function payment()
    {
        return $this->belongsTo(HotelVendorPayment::class, 'payment_id');
    }

    public function allocation()
    {
        return $this->belongsTo(HotelAllocation::class, 'allocation_id');
    }
}
