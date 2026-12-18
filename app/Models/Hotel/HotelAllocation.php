<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MasterData\Hotel;

class HotelAllocation extends Model
{
    use HasFactory;

    protected $table = 'hotel_allocations';

    protected $fillable = [
        'group_id',
        'supplier_id',
        'hotel_id',
        'hotel_name_raw',
        'city',
        'check_in',
        'check_out',
        'total_nights',
        'allocated_pax',
        'meals_plan',
        'reservation_hotel_status',
        'reservation_catering_status',
        'reservation_bus_status',
        'catering_vendor',
        'bus_vendor_info',
        'guide_name',
        'voucher_number',
        'total_charge_sar',
        'paid_transfer_sar',
        'paid_cash_saudi_sar',
        'total_paid_sar',
        'remaining_due_sar',
        'payment_status',
        'is_extension',
        'remarks',
    ];

    protected $casts = [
        'check_in'            => 'date:Y-m-d',
        'check_out'           => 'date:Y-m-d',
        'total_nights'        => 'integer',
        'allocated_pax'       => 'integer',
        'total_charge_sar'    => 'decimal:2',
        'paid_transfer_sar'   => 'decimal:2',
        'paid_cash_saudi_sar' => 'decimal:2',
        'total_paid_sar'      => 'decimal:2',
        'remaining_due_sar'   => 'decimal:2',
        'is_extension'        => 'boolean',
    ];

    protected $appends = [
        'room_summary_text',
        'qty_double',
        'qty_triple',
        'qty_quad',
        'qty_quint',
        'rooms_pricing_text',
        'payment_status_label',
    ];

    public function group()
    {
        return $this->belongsTo(HotelGroup::class, 'group_id');
    }

    public function supplier()
    {
        return $this->belongsTo(HotelSupplier::class, 'supplier_id');
    }

    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function rooms()
    {
        return $this->hasMany(HotelAllocationRoom::class, 'allocation_id');
    }

    public function roomPassengers()
    {
        return $this->hasMany(HotelRoomPassenger::class, 'allocation_id');
    }

    public function payments()
    {
        return $this->hasMany(HotelVendorPayment::class, 'allocation_id');
    }

    public function getRoomSummaryTextAttribute()
    {
        $rooms = $this->rooms;
        if ($rooms->isEmpty()) {
            return '-';
        }
        $parts = [];
        foreach ($rooms as $r) {
            $parts[] = "{$r->quantity} {$r->room_type}";
        }
        return implode(', ', $parts);
    }

    public function getQtyDoubleAttribute()
    {
        return (int) $this->rooms->where('room_type', 'DOUBLE')->sum('quantity');
    }

    public function getQtyTripleAttribute()
    {
        return (int) $this->rooms->where('room_type', 'TRIPLE')->sum('quantity');
    }

    public function getQtyQuadAttribute()
    {
        return (int) $this->rooms->where('room_type', 'QUAD')->sum('quantity');
    }

    public function getQtyQuintAttribute()
    {
        return (int) $this->rooms->where('room_type', 'QUINT')->sum('quantity');
    }

    public function getRoomsPricingTextAttribute()
    {
        $prices = [];
        foreach ($this->rooms as $r) {
            if ($r->rate_sar > 0) {
                $prices[] = "{$r->room_type}: " . number_format($r->rate_sar, 0);
            }
        }
        if (!empty($prices)) {
            return implode(', ', $prices) . " (Tot: " . number_format($this->total_charge_sar, 0) . " SAR)";
        }
        return $this->total_charge_sar > 0 ? "SAR " . number_format($this->total_charge_sar, 0) : "-";
    }

    public function getPaymentStatusLabelAttribute()
    {
        $due = (float) $this->remaining_due_sar;
        $charge = (float) $this->total_charge_sar;
        $paid = (float) ($this->total_paid_sar ?: ($this->paid_transfer_sar + $this->paid_cash_saudi_sar));

        if ($charge > 0 && $due <= 0) {
            return 'LUNAS';
        }
        if ($paid > 0 && $due > 0) {
            return 'BELUM LUNAS (Sisa: ' . number_format($due, 0) . ' SAR)';
        }
        if ($charge > 0 && $paid == 0) {
            return 'BELUM LUNAS (' . number_format($charge, 0) . ' SAR)';
        }
        return 'BELUM ADA HARGA';
    }
}
