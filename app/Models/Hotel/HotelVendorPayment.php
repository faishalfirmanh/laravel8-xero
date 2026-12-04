<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class HotelVendorPayment extends Model
{
    use HasFactory;

    protected $table = 'hotel_vendor_payments';

    protected $fillable = [
        'supplier_id',
        'allocation_id',
        'payment_date',
        'payment_method',
        'amount_sar',
        'amount_idr',
        'exchange_rate',
        'payment_reference',
        'invoice_number',
        'proof_file',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'payment_date'  => 'date',
        'amount_sar'    => 'decimal:2',
        'amount_idr'    => 'decimal:2',
        'exchange_rate' => 'decimal:4',
    ];

    public function supplier()
    {
        return $this->belongsTo(HotelSupplier::class, 'supplier_id');
    }

    public function allocation()
    {
        return $this->belongsTo(HotelAllocation::class, 'allocation_id');
    }

    public function items()
    {
        return $this->hasMany(HotelVendorPaymentItem::class, 'payment_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
