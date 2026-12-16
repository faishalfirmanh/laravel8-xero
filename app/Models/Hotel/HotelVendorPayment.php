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
        'note_date',
        'payment_date',
        'payment_method',
        'amount_sar',
        'amount_idr',
        'exchange_rate',
        'payment_reference',
        'paid_by',
        'received_by',
        'invoice_number',
        'proof_file',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'note_date'     => 'date',
        'payment_date'  => 'date',
        'amount_sar'    => 'decimal:2',
        'amount_idr'    => 'decimal:2',
        'exchange_rate' => 'decimal:4',
    ];

    protected $appends = ['proof_url'];

    public function getProofUrlAttribute()
    {
        if (empty($this->proof_file)) {
            return null;
        }
        if (preg_match('#^https?://#i', $this->proof_file)) {
            return $this->proof_file;
        }
        return '/' . ltrim($this->proof_file, '/');
    }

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
