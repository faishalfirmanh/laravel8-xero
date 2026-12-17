<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class VisaInquiry extends Model
{
    protected $table = 'visa_inquiries';

    protected $fillable = [
        'session_token',
        'channel_source',
        'customer_name',
        'customer_phone',
        'service_type',
        'pax_count',
        'makkah_days',
        'madinah_days',
        'hotel_makkah',
        'hotel_madinah',
        'pricing_scheme',
        'negotiation_level',
        'quoted_unit_usd',
        'quoted_brn_sar_per_pax',
        'quoted_hotel_sar_total',
        'kurs_usd_idr',
        'kurs_sar_idr',
        'quoted_total_usd',
        'quoted_total_sar',
        'quoted_total_idr',
        'status',
        'human_takeover',
        'human_takeover_until',
        'assigned_admin_name',
        'admin_notes',
        'last_message_preview',
        'last_message_at',
        'unread_admin_count',
    ];

    protected $casts = [
        'pax_count'              => 'integer',
        'makkah_days'            => 'integer',
        'madinah_days'           => 'integer',
        'negotiation_level'      => 'integer',
        'quoted_unit_usd'        => 'float',
        'quoted_brn_sar_per_pax' => 'float',
        'quoted_hotel_sar_total' => 'float',
        'kurs_usd_idr'           => 'float',
        'kurs_sar_idr'           => 'float',
        'quoted_total_usd'       => 'float',
        'quoted_total_sar'       => 'float',
        'quoted_total_idr'       => 'float',
        'human_takeover'         => 'boolean',
        'human_takeover_until'   => 'datetime',
        'last_message_at'        => 'datetime',
        'unread_admin_count'     => 'integer',
    ];

    public function session()
    {
        return $this->belongsTo(WebChatSession::class, 'session_token', 'session_token');
    }

    public function isHumanTakeoverActive()
    {
        if (!$this->human_takeover) {
            return false;
        }
        if ($this->human_takeover_until === null) {
            return true;
        }
        return $this->human_takeover_until->isFuture();
    }
}
