<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class B2bPackageRequest extends Model
{
    protected $table = 'b2b_package_requests';

    protected $fillable = [
        'source_sheet',
        'excel_row_no',
        'status',
        'departure_date',
        'departure_label',
        'agent_name',
        'agent_phone',
        'pax_per_bus',
        'free_pax',
        'airline_route',
        'ticket_price_idr',
        'duration_days',
        'kurs_sar',
        'first_city',
        'hotel_1_name',
        'hotel_1_rate_sar',
        'hotel_1_nights',
        'hotel_1_meal_deduction_sar',
        'hotel_2_name',
        'hotel_2_rate_sar',
        'hotel_2_nights',
        'hotel_2_meal_deduction_sar',
        'guide_sar_per_day',
        'baksis_sar',
        'visa_bus_idr',
        'handling_saudi_idr',
        'handling_indo_idr',
        'insurance_idr',
        'koper_idr',
        'album_idr',
        'extra_cost_idr',
        'extra_notes',
        'profit_idr',
        'price_quad_idr',
        'upgrade_triple_idr',
        'upgrade_double_idr',
        'initial_price_idr',
        'price_diff_idr',
        'session_token',
        'created_by',
    ];

    protected $casts = [
        'departure_date'             => 'date:Y-m-d',
        'pax_per_bus'                => 'integer',
        'free_pax'                   => 'integer',
        'ticket_price_idr'           => 'float',
        'duration_days'              => 'integer',
        'kurs_sar'                   => 'float',
        'hotel_1_rate_sar'           => 'float',
        'hotel_1_nights'             => 'integer',
        'hotel_1_meal_deduction_sar' => 'float',
        'hotel_2_rate_sar'           => 'float',
        'hotel_2_nights'             => 'integer',
        'hotel_2_meal_deduction_sar' => 'float',
        'guide_sar_per_day'          => 'float',
        'baksis_sar'                 => 'float',
        'visa_bus_idr'               => 'float',
        'handling_saudi_idr'         => 'float',
        'handling_indo_idr'          => 'float',
        'insurance_idr'              => 'float',
        'koper_idr'                  => 'float',
        'album_idr'                  => 'float',
        'extra_cost_idr'             => 'float',
        'profit_idr'                 => 'float',
        'price_quad_idr'             => 'float',
        'upgrade_triple_idr'         => 'float',
        'upgrade_double_idr'         => 'float',
        'initial_price_idr'          => 'float',
        'price_diff_idr'             => 'float',
    ];

    /**
     * Public-safe array (never exposes internal profit/margin or raw HPP breakdown).
     */
    public function toPublicArray()
    {
        $firstCity = strtoupper((string) ($this->first_city ?: 'MADINAH'));
        $secondCity = $firstCity === 'MAKKAH' ? 'MADINAH' : 'MAKKAH';

        return [
            'id'                 => $this->id,
            'source_sheet'       => $this->source_sheet,
            'status'             => $this->status,
            'departure_date'     => $this->departure_date ? $this->departure_date->format('Y-m-d') : null,
            'departure_label'    => $this->departure_label,
            'agent_name'         => $this->agent_name,
            'pax_per_bus'        => (int) $this->pax_per_bus,
            'free_pax'           => (int) $this->free_pax,
            'airline_route'      => $this->airline_route,
            'duration_days'      => (int) $this->duration_days,
            'kurs_sar'           => (float) $this->kurs_sar,
            'first_city'         => $firstCity,
            'second_city'        => $secondCity,
            'hotel_1_name'       => $this->hotel_1_name,
            'hotel_1_nights'     => (int) $this->hotel_1_nights,
            'hotel_2_name'       => $this->hotel_2_name,
            'hotel_2_nights'     => (int) $this->hotel_2_nights,
            'include_koper'      => ((float) $this->koper_idr) > 0,
            'include_album'      => ((float) $this->album_idr) > 0,
            'extra_notes'        => $this->extra_notes,
            'price_quad_idr'     => (float) $this->price_quad_idr,
            'upgrade_triple_idr' => (float) $this->upgrade_triple_idr,
            'upgrade_double_idr' => (float) $this->upgrade_double_idr,
        ];
    }
}
