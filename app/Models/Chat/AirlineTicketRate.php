<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class AirlineTicketRate extends Model
{
    protected $table = 'airline_ticket_rates';

    protected $fillable = [
        'airline_name',
        'vendor_source',
        'origin_airport',
        'route_pattern',
        'duration_label',
        'period_label',
        'price_type',
        'nett_price_idr',
        'publish_price_idr',
        'less_discount_idr',
        'flight_details',
        'raw_note',
        'source_updated_label',
        'excel_row_no',
        'is_active',
    ];

    protected $casts = [
        'nett_price_idr'    => 'float',
        'publish_price_idr' => 'float',
        'less_discount_idr' => 'float',
        'is_active'         => 'boolean',
    ];

    /**
     * Public-safe array (never leaks internal nett vendor price or vendor discount).
     */
    public function toPublicArray($isInternal = false)
    {
        $sellPrice = $this->publish_price_idr;
        if (!$sellPrice && $this->nett_price_idr) {
            // Default public estimate markup Rp 500.000 above nett if publish price is not explicitly entered
            $sellPrice = $this->nett_price_idr + 500000;
        }

        $row = [
            'id'                   => $this->id,
            'airline_name'         => $this->airline_name,
            'origin_airport'       => $this->origin_airport,
            'route_pattern'        => $this->route_pattern,
            'duration_label'       => $this->duration_label,
            'period_label'         => $this->period_label,
            'price_type'           => $this->price_type === 'NETT' && !$isInternal ? 'ESTIMASI' : $this->price_type,
            'sell_price_idr'       => $sellPrice ? (float) $sellPrice : null,
            'flight_details'       => $this->flight_details,
            'source_updated_label' => $this->source_updated_label,
        ];

        if ($isInternal) {
            $row['vendor_source']     = $this->vendor_source;
            $row['nett_price_idr']    = $this->nett_price_idr ? (float) $this->nett_price_idr : null;
            $row['publish_price_idr'] = $this->publish_price_idr ? (float) $this->publish_price_idr : null;
            $row['less_discount_idr'] = (float) $this->less_discount_idr;
            $row['raw_note']          = $this->raw_note;
        }

        return $row;
    }
}
