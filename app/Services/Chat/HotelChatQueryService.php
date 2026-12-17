<?php

namespace App\Services\Chat;

use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelExtraZiarah;
use App\Models\Hotel\HotelGroup;
use App\Models\Hotel\HotelRateOffer;
use App\Models\Hotel\HotelRoomPassenger;
use App\Models\Hotel\HotelSupplier;
use App\Models\Hotel\HotelVendorPayment;
use App\Models\Revenue\Hotel\InvoicesHotel;
use App\Services\Hotel\HotelReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class HotelChatQueryService
{
    protected $reportService;
    protected $pricingService;

    public function __construct(HotelReportService $reportService, B2bPricingService $pricingService)
    {
        $this->reportService = $reportService;
        $this->pricingService = $pricingService;
    }

    /**
     * Search active hotel groups & their 3-pillar allocations from the existing Namiroh Hotel system.
     */
    public function searchGroupsAndAllocations($keyword = null, $city = null, $date = null, $limit = 10, $isInternal = false)
    {
        $query = HotelGroup::with(['allocations.rooms', 'allocations.supplier'])
            ->whereIn('record_origin', ['SCHEDULE', 'MANUAL'])
            ->where('group_code', 'not like', 'VEN-GRP-%')
            ->where('group_code', 'not like', 'BRK-%');

        if ($keyword) {
            $kw = trim((string) $keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('group_name', 'like', '%' . $kw . '%')
                    ->orWhere('group_code', 'like', '%' . $kw . '%')
                    ->orWhere('office_brand', 'like', '%' . $kw . '%')
                    ->orWhere('guide_name', 'like', '%' . $kw . '%')
                    ->orWhereHas('allocations', function ($aq) use ($kw) {
                        $aq->where('hotel_name_raw', 'like', '%' . $kw . '%')
                            ->orWhere('voucher_number', 'like', '%' . $kw . '%');
                    });
            });
        }

        if ($city) {
            $cityUp = strtoupper($city);
            $query->whereHas('allocations', function ($aq) use ($cityUp) {
                $aq->where('city', $cityUp);
            });
        }

        if ($date) {
            $query->where(function ($q) use ($date) {
                $q->whereDate('departure_date', $date)
                    ->orWhereHas('allocations', function ($aq) use ($date) {
                        $aq->whereDate('check_in', '<=', $date)
                            ->whereDate('check_out', '>=', $date);
                    });
            });
        }

        $groups = $query->orderByDesc('departure_date')->limit($limit)->get();

        return $groups->map(function ($g) use ($isInternal) {
            $allocs = $g->allocations->map(function ($a) use ($isInternal) {
                $row = [
                    'allocation_id'      => $a->id,
                    'city'               => $a->city,
                    'hotel_name'         => $a->hotel_name_raw,
                    'check_in'           => $a->check_in ? $a->check_in->format('Y-m-d') : null,
                    'check_out'          => $a->check_out ? $a->check_out->format('Y-m-d') : null,
                    'total_nights'       => (int) $a->total_nights,
                    'allocated_pax'      => (int) $a->allocated_pax,
                    'meals_plan'         => $a->meals_plan,
                    'rooms_summary'      => $a->room_summary_text,
                    'hotel_status'       => $a->reservation_hotel_status,
                    'catering_status'    => $a->reservation_catering_status,
                    'bus_status'         => $a->reservation_bus_status,
                    'voucher_number'     => $a->voucher_number,
                ];
                if ($isInternal) {
                    $row['supplier_name']    = $a->supplier ? $a->supplier->name : null;
                    $row['total_charge_sar'] = (float) $a->total_charge_sar;
                    $row['remaining_due_sar'] = (float) $a->remaining_due_sar;
                    $row['payment_status']   = $a->payment_status_label;
                }
                return $row;
            })->values()->all();

            return [
                'group_id'        => $g->id,
                'group_code'      => $g->group_code,
                'group_name'      => $g->group_name,
                'source_category' => $g->source_category,
                'office_brand'    => $g->office_brand,
                'departure_date'  => $g->departure_date ? $g->departure_date->format('Y-m-d') : null,
                'total_pax'       => (int) $g->total_pax,
                'duration_days'   => $g->duration_days,
                'flight_route'    => $g->flight_route,
                'guide_name'      => $g->guide_name,
                'allocations'     => $allocs,
            ];
        })->values()->all();
    }

    public function searchHotelRates($keyword = null, $city = null, $nights = 1, $rooms = 1, $roomType = 'QUAD', $limit = 12)
    {
        $kursInfo = $this->pricingService->getActiveKursSar();
        $kurs = (float) $kursInfo['kurs'];
        $nights = max(1, (int) $nights);
        $rooms  = max(1, (int) $rooms);
        $roomType = strtoupper(trim((string) $roomType));
        if (!in_array($roomType, ['DOUBLE', 'TRIPLE', 'QUAD', 'QUINT'], true)) {
            $roomType = 'QUAD';
        }

        $items = [];
        if (Schema::hasTable('hotel_rate_offers')) {
            $q = HotelRateOffer::query();
            if ($keyword) {
                $q->where('hotel_name', 'like', '%' . trim($keyword) . '%');
            }
            if ($city) {
                $q->where('city', strtoupper($city));
            }
            $offers = $q->orderByDesc('updated_at')->limit($limit)->get();
            foreach ($offers as $o) {
                $rateSar = (float) $o->rate_quad_sar;
                if ($roomType === 'DOUBLE' && (float) $o->rate_dbl_sar > 0) {
                    $rateSar = (float) $o->rate_dbl_sar;
                } elseif ($roomType === 'TRIPLE' && (float) $o->rate_trpl_sar > 0) {
                    $rateSar = (float) $o->rate_trpl_sar;
                } elseif ($roomType === 'QUINT' && (float) $o->rate_quint_sar > 0) {
                    $rateSar = (float) $o->rate_quint_sar;
                }
                $totalSar = $rateSar * $nights * $rooms;
                $items[] = [
                    'id'                => $o->id,
                    'hotel_name'        => $o->hotel_name,
                    'city'              => $o->city,
                    'season_period'     => $o->season_period,
                    'rate_dbl_sar'      => (float) $o->rate_dbl_sar,
                    'rate_trpl_sar'     => (float) $o->rate_trpl_sar,
                    'rate_quad_sar'     => (float) $o->rate_quad_sar,
                    'rate_quint_sar'    => (float) $o->rate_quint_sar,
                    'selected_type'     => $roomType,
                    'selected_rate_sar' => $rateSar,
                    'nights'            => $nights,
                    'rooms'             => $rooms,
                    'estimate_sar'      => round($totalSar, 2),
                    'estimate_idr'      => round($totalSar * $kurs),
                ];
            }
        }

        return [
            'kurs_sar'    => $kurs,
            'kurs_source' => $kursInfo['source'],
            'room_type'   => $roomType,
            'nights'      => $nights,
            'rooms'       => $rooms,
            'items'       => $items,
        ];
    }

    public function getDailyCheckInReport($date = null, $city = null, $sourceCategory = null)
    {
        $targetDate = $date ?: Carbon::now('Asia/Jakarta')->toDateString();
        return $this->reportService->generateDailyWhatsAppReportWithMeta($targetDate, $city, $sourceCategory);
    }

    public function getExtraZiarahs($keyword = null, $limit = 15)
    {
        $q = HotelExtraZiarah::with('group');
        if ($keyword) {
            $kw = trim($keyword);
            $q->where(function ($sub) use ($kw) {
                $sub->where('destination_name', 'like', '%' . $kw . '%')
                    ->orWhereHas('group', function ($gq) use ($kw) {
                        $gq->where('group_name', 'like', '%' . $kw . '%');
                    });
            });
        }
        return $q->orderByDesc('ziarah_date')->limit($limit)->get()->map(function ($z) {
            return [
                'id'               => $z->id,
                'group_name'       => $z->group ? $z->group->group_name : '-',
                'destination_name' => $z->destination_name,
                'ziarah_date'      => $z->ziarah_date ? $z->ziarah_date->format('Y-m-d') : null,
                'pax_count'        => (int) $z->pax_count,
                'guide_name'       => $z->guide_name,
                'status'           => $z->status,
            ];
        })->values()->all();
    }

    public function getInternalFinanceSummary($supplierKeyword = null)
    {
        $recap = $this->reportService->getVendorFinancialRecap();
        $vendors = isset($recap['vendors']) ? $recap['vendors'] : (is_array($recap) ? $recap : []);
        if ($supplierKeyword) {
            $kw = strtolower(trim($supplierKeyword));
            $vendors = array_values(array_filter($vendors, function ($v) use ($kw) {
                $name = strtolower((string) ($v['supplier_name'] ?? ($v['name'] ?? '')));
                return stripos($name, $kw) !== false;
            }));
        }
        return [
            'vendors_count'        => count($vendors),
            'vendors_top'          => array_slice($vendors, 0, 12),
            'cash_saudi_sar'       => round((float) HotelVendorPayment::where('payment_method', 'CASH_SAUDI')->sum('amount_sar'), 2),
            'cash_saudi_count'     => (int) HotelVendorPayment::where('payment_method', 'CASH_SAUDI')->count(),
            'invoices_hotel_count' => Schema::hasTable('invoices_hotels') ? (int) InvoicesHotel::count() : 0,
        ];
    }

    public function getMetaSummary()
    {
        return [
            'active_groups'      => HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])->where('group_code', 'not like', 'VEN-GRP-%')->where('group_code', 'not like', 'BRK-%')->count(),
            'active_allocations' => HotelAllocation::where('reservation_hotel_status', '!=', 'CANCELLED')->count(),
            'hotel_rates_count'  => Schema::hasTable('hotel_rate_offers') ? HotelRateOffer::count() : 0,
            'top_hotels'         => Schema::hasTable('hotel_rate_offers') ? HotelRateOffer::select('hotel_name', 'city', 'rate_quad_sar')->orderByDesc('updated_at')->limit(12)->get()->toArray() : [],
        ];
    }
}

