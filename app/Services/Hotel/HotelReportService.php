<?php

namespace App\Services\Hotel;

use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelSupplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HotelReportService
{
    /**
     * Generate Daily Check-in WhatsApp Report (Matching Email #293 & #295)
     * Deduplicated and segregated by KANTOR vs AGEN
     */
    public function generateDailyWhatsAppReport(string $date, ?string $city = null, ?string $sourceCategory = null): string
    {
        $query = HotelAllocation::with(['group', 'rooms', 'supplier'])
            ->whereDate('check_in', $date);

        if ($city) {
            $query->where('city', strtoupper($city));
        }

        if ($sourceCategory) {
            $query->whereHas('group', function ($q) use ($sourceCategory) {
                $q->where('source_category', strtoupper($sourceCategory));
            });
        }

        $allocations = $query->orderBy('group_id')->get();

        if ($allocations->isEmpty()) {
            $srcLabel = $sourceCategory ? strtoupper($sourceCategory) : 'KANTOR & AGEN';
            return "Tidak ada jadwal check-in pada tanggal " . date('d M Y', strtotime($date)) . ($city ? " di {$city}" : "") . " untuk {$srcLabel}.";
        }

        // Deduplikasi: hindari double report jika ada alokasi identik
        $uniqueAllocations = $allocations->unique(function ($item) {
            return $item->group_id . '_' . strtoupper(trim($item->hotel_name_raw)) . '_' . $item->check_in . '_' . $item->check_out;
        });

        $dateFormatted = strtoupper(date('j M', strtotime($date)));
        $cityText = $city ? strtoupper($city) : 'MADINAH & MAKKAH';
        $srcText = $sourceCategory ? strtoupper($sourceCategory) : 'KANTOR & AGEN';

        $lines = [];
        $lines[] = "GRUP CHECK IN {$dateFormatted} {$cityText} -- {$srcText}";
        $lines[] = "";

        // Group by group_id
        $grouped = $uniqueAllocations->groupBy('group_id');
        $groupCount = count($grouped);
        $i = 0;

        foreach ($grouped as $groupId => $items) {
            $first = $items->first();
            $grp = $first->group;

            $gName = $grp ? $grp->group_name : 'GRUP';
            $dur = $grp && $grp->duration_days ? $grp->duration_days : '';
            $pax = $grp ? $grp->total_pax : 0;

            $durText = $dur ? " {$dur}" : "";
            $lines[] = "{$dateFormatted} {$gName}{$durText} -- {$pax}PAX";

            foreach ($items as $alloc) {
                $vCode = $alloc->voucher_number ? "CONF-{$alloc->voucher_number}" : ($alloc->supplier ? $alloc->supplier->name : 'CONF-HOTEL');
                $hName = $alloc->hotel_name_raw ?: 'HOTEL';
                $inFmt = strtoupper(date('j M', strtotime($alloc->check_in)));
                $outFmt = strtoupper(date('j M', strtotime($alloc->check_out)));

                // Room string
                $roomParts = [];
                foreach ($alloc->rooms as $r) {
                    $roomParts[] = "{$r->quantity} {$r->room_type}";
                }
                $roomText = !empty($roomParts) ? implode(', ', $roomParts) : ($alloc->remarks ?: '10 QUAD');

                $paxSplitText = ($items->count() > 1 && $alloc->allocated_pax > 0) ? " ({$alloc->allocated_pax}PAX)" : '';

                $lines[] = $vCode;
                $lines[] = "🏨 {$hName}{$paxSplitText}";
                $lines[] = "IN {$inFmt} - {$outFmt}";
                $lines[] = $roomText;
                $lines[] = "";
            }

            $i++;
            if ($i < $groupCount) {
                $lines[] = "--------------------";
            }
        }

        $lines[] = "==============";
        return implode("
", $lines);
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
