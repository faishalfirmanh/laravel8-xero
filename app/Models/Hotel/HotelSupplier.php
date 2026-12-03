<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelSupplier extends Model
{
    use HasFactory;

    protected $table = 'hotel_suppliers';

    protected $fillable = [
        'supplier_code',
        'name',
        'contact_person',
        'phone',
        'bank_account_sar',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function allocations()
    {
        return $this->hasMany(HotelAllocation::class, 'supplier_id');
    }

    public function payments()
    {
        return $this->hasMany(HotelVendorPayment::class, 'supplier_id');
    }

    public function rateOffers()
    {
        return $this->hasMany(HotelRateOffer::class, 'supplier_id');
    }
}
