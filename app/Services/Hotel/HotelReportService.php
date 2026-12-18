<?php

namespace App\Services\Hotel;

use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelSupplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HotelReportService
{
    public function generateDailyWhatsAppReport(string $date, ?string $city = null, ?string $sourceCategory = null): string
    {
        return $this->generateDailyWhatsAppReportWithMeta($date, $city, $sourceCategory)['report'];
    }

    public function generateDailyWhatsAppReportWithMeta(string $date, ?string $city = null, ?string $sourceCategory = null): array
    {
        $srcNorm = strtoupper(trim((string) $sourceCategory));
        if ($srcNorm === 'AGENT') {
            $srcNorm = 'AGEN';
        } elseif ($srcNorm === 'BELI HOTEL') {
            $srcNorm = 'BELI_HOTEL';
        }

        $query = HotelAllocation::with(['group', 'rooms', 'supplier'])
            ->whereDate('check_in', $date)
            ->where('reservation_hotel_status', '!=', 'CANCELLED')
            ->whereHas('group', function ($q) use ($srcNorm) {
                $q->whereIn('record_origin', ['SCHEDULE', 'MANUAL'])
                  ->where('group_code', 'not like', 'VEN-GRP-%')
                  ->where('group_code', 'not like', 'BRK-%');
                if ($srcNorm === 'BELI_HOTEL') {
                    $q->where('source_category', 'BELI_HOTEL');
                } elseif ($srcNorm === 'KANTOR') {
                    $q->where('source_category', '!=', 'BELI_HOTEL')
                      ->where(function ($kq) {
                          $kq->where('source_category', 'KANTOR')->orWhereNotNull('office_brand');
                      });
                } elseif ($srcNorm === 'AGEN') {
                    $q->where('source_category', 'AGEN')->whereNull('office_brand');
                } else {
                    $q->where('source_category', '!=', 'BELI_HOTEL');
                }
            });

        if ($city) $query->where('city', strtoupper($city));
        $allocations = $query->orderBy('group_id')->orderBy('id')->get();

        $srcLabel = 'KANTOR & AGENT';
        if ($srcNorm === 'KANTOR') $srcLabel = 'KANTOR';
        elseif ($srcNorm === 'AGEN') $srcLabel = 'AGENT';
        elseif ($srcNorm === 'BELI_HOTEL') $srcLabel = 'BELI HOTEL';

        $dateFormatted = strtoupper(date('j M', strtotime($date)));
        $cityText = $city ? strtoupper($city) : 'MADINAH & MAKKAH';
        $headerTitle = "GRUP CHECK IN {$dateFormatted} {$cityText} -- {$srcLabel}";

        if ($allocations->isEmpty()) {
            return [
                'header'            => $headerTitle,
                'report'            => "{$headerTitle}\n\nTidak ada jadwal check-in pada tanggal " . date('d M Y', strtotime($date)) . ($city ? " di {$cityText}" : "") . " untuk {$srcLabel}.",
                'groups_meta'       => [],
                'total_groups'      => 0,
                'total_allocations' => 0,
            ];
        }

        $seen = [];
        $uniqueAllocations = collect();
        foreach ($allocations as $item) {
            $key = implode('|', [
                strtoupper(trim((string) ($item->group->group_name ?? ''))),
                ($item->group && $item->group->departure_date) ? $item->group->departure_date->format('Y-m-d') : '',
                strtoupper((string) $item->city),
                strtoupper(trim((string) $item->hotel_name_raw)),
                $item->check_in ? $item->check_in->format('Y-m-d') : '',
                $item->check_out ? $item->check_out->format('Y-m-d') : '',
            ]);
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $uniqueAllocations->push($item);
        }

        $lines = [$headerTitle, ""];
        $grouped = $uniqueAllocations->groupBy('group_id');
        $groupCount = count($grouped);
        $groupsMeta = [];
        $i = 0;

        foreach ($grouped as $groupId => $items) {
            $grp = $items->first()->group;
            $gName = $grp ? $grp->group_name : 'GRUP';
            $dur = ($grp && $grp->duration_days) ? $grp->duration_days : '';
            $pax = $grp ? (int) $grp->total_pax : 0;
            $brandMeta = $grp ? $grp->brand_meta : null;

            $brandTag = $brandMeta ? "{$brandMeta['emoji']} [{$brandMeta['label']} - {$brandMeta['color_name']}] " : '';
            $paxLabel = ($srcNorm === 'BELI_HOTEL' && $pax <= 0) ? 'BELI HOTEL' : "{$pax}PAX";
            $lines[] = "{$brandTag}{$dateFormatted} {$gName}" . ($dur ? " {$dur}" : '') . " -- {$paxLabel}";

            $allocList = [];
            foreach ($items as $alloc) {
                $vCode = $alloc->voucher_number
                    ? (stripos($alloc->voucher_number, 'CONF') === 0 ? $alloc->voucher_number : "CONF-{$alloc->voucher_number}")
                    : ($alloc->supplier ? $alloc->supplier->name : 'CONF-HOTEL');
                $hName = $alloc->hotel_name_raw ?: 'HOTEL';
                $inFmt = strtoupper(date('j M', strtotime($alloc->check_in)));
                $outFmt = strtoupper(date('j M', strtotime($alloc->check_out)));

                $roomParts = [];
                foreach ($alloc->rooms as $r) $roomParts[] = "{$r->quantity} {$r->room_type}";
                $roomText = !empty($roomParts) ? implode(', ', $roomParts) : '-';
                $paxSplit = ($items->count() > 1 && $alloc->allocated_pax > 0) ? " ({$alloc->allocated_pax}PAX)" : '';

                $lines[] = $vCode;
                $lines[] = "🏨 [{$alloc->city}] {$hName}{$paxSplit}";
                $lines[] = "IN {$inFmt} - {$outFmt}";
                $lines[] = $roomText;
                $lines[] = "";

                $allocList[] = [
                    'city' => $alloc->city, 'hotel' => $hName, 'rooms' => $roomText, 'voucher' => $vCode,
                    'check_in' => $alloc->check_in ? $alloc->check_in->format('Y-m-d') : null,
                    'check_out' => $alloc->check_out ? $alloc->check_out->format('Y-m-d') : null,
                ];
            }

            $groupsMeta[] = [
                'group_id' => $groupId, 'group_name' => $gName, 'duration_days' => $dur, 'total_pax' => $pax,
                'source_category' => $grp ? $grp->source_category : 'AGEN',
                'office_brand' => $grp ? $grp->office_brand : null, 'brand_meta' => $brandMeta,
                'departure_date' => ($grp && $grp->departure_date) ? $grp->departure_date->format('Y-m-d') : null,
                'allocations' => $allocList,
            ];
            if (++$i < $groupCount) $lines[] = "--------------------";
        }

        $lines[] = "==============";
        return [
            'header'            => $headerTitle,
            'report'            => implode("\n", $lines),
            'groups_meta'       => $groupsMeta,
            'total_groups'      => $groupCount,
            'total_allocations' => $uniqueAllocations->count(),
        ];
    }

    public function generateSplitDailyWhatsAppReport(string $date, string $sourceCategory): array
    {
        return [
            'madinah' => $this->generateDailyWhatsAppReportWithMeta($date, 'MADINAH', $sourceCategory),
            'makkah'  => $this->generateDailyWhatsAppReportWithMeta($date, 'MAKKAH', $sourceCategory),
        ];
    }

    /**
     * Get Occupancy Matrix per Date & City
     */
    public function getOccupancyMatrix(string $startDate, string $endDate, ?string $city = null): array
    {
        $query = DB::table('hotel_allocations')
            ->join('hotel_groups', 'hotel_allocations.group_id', '=', 'hotel_groups.id')
            ->where('hotel_allocations.check_in', '<=', $endDate)
            ->where('hotel_allocations.check_out', '>=', $startDate);

        if ($city) {
            $query->where('hotel_allocations.city', strtoupper($city));
        }

        return $query->select(
            'hotel_allocations.id',
            'hotel_allocations.city',
            'hotel_allocations.hotel_name_raw',
            'hotel_allocations.check_in',
            'hotel_allocations.check_out',
            'hotel_allocations.total_nights',
            'hotel_allocations.allocated_pax',
            'hotel_allocations.meals_plan',
            'hotel_groups.group_name',
            'hotel_groups.source_category'
        )->get()->toArray();
    }

    /**
     * Get Vendor Financial Recap (Charges, Payments, Remaining Debt in SAR)
     */
    public function getVendorFinancialRecap(?int $supplierId = null): array
    {
        $query = HotelSupplier::with(['allocations', 'payments'])
            ->where('is_active', true);

        if ($supplierId) {
            $query->where('id', $supplierId);
        }

        $suppliers = $query->orderBy('name', 'asc')->get();
        $recap = [];

        foreach ($suppliers as $s) {
            $totalCharge = (float) $s->allocations->sum('total_charge_sar');
            $totalTransfer = (float) $s->payments->where('payment_method', 'BANK_TRANSFER')->sum('amount_sar');
            $totalCash = (float) $s->payments->where('payment_method', 'CASH_SAUDI')->sum('amount_sar');
            $totalPaid = $totalTransfer + $totalCash;
            $debt = $totalCharge - $totalPaid;

            $recap[] = [
                'supplier_id'         => $s->id,
                'supplier_code'       => $s->supplier_code,
                'supplier_name'       => $s->name,
                'total_charge_sar'    => round($totalCharge, 2),
                'paid_transfer_sar'   => round($totalTransfer, 2),
                'paid_cash_saudi_sar' => round($totalCash, 2),
                'total_paid_sar'      => round($totalPaid, 2),
                'remaining_due_sar'   => round($debt, 2),
                'payment_status'      => $debt <= 0 ? 'LUNAS' : ($totalPaid > 0 ? 'SEBAGIAN' : 'BELUM_BAYAR'),
            ];
        }

        return $recap;
    }
}
