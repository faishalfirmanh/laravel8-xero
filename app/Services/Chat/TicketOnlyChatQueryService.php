<?php

namespace App\Services\Chat;

use App\Models\Chat\AirlineTicketRate;
use App\Models\GoHalal\PaketUmroh;
use App\Models\InvoicesAllFromXero;
use App\Models\MasterData\Coa;
use App\Models\MasterData\MasterMaskapai;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TicketOnlyChatQueryService
{
    /**
     * Search airline ticket rates from airline_ticket_rates (seeded from sheet "maskapai").
     */
    public function searchTicketRates($airline = null, $origin = null, $route = null, $period = null, $limit = 15, $isInternal = false)
    {
        if (!Schema::hasTable('airline_ticket_rates')) {
            return [];
        }

        $q = AirlineTicketRate::where('is_active', true)
            ->where(function ($sub) {
                $sub->where('publish_price_idr', '>', 0)
                    ->orWhere('nett_price_idr', '>', 0);
            });

        if ($airline) {
            $kw = strtoupper(trim($airline));
            if ($kw === 'GA') {
                $kw = 'GARUDA';
            } elseif ($kw === 'JT') {
                $kw = 'LION';
            } elseif ($kw === 'SV') {
                $kw = 'SAUDIA';
            } elseif ($kw === 'OD') {
                $kw = 'MALINDO';
            }
            $q->where(function ($sub) use ($kw) {
                $sub->where('airline_name', 'like', '%' . $kw . '%')
                    ->orWhere('raw_note', 'like', '%' . $kw . '%');
            });
        }

        if ($origin) {
            $orig = strtoupper(trim($origin));
            $q->where(function ($sub) use ($orig) {
                $sub->where('origin_airport', $orig)
                    ->orWhere('route_pattern', 'like', '%' . $orig . '%')
                    ->orWhere('raw_note', 'like', '%' . $orig . '%');
            });
        }

        if ($route) {
            $rt = strtoupper(str_replace([' ', '-'], '', trim($route)));
            $q->where(function ($sub) use ($rt, $route) {
                $sub->whereRaw("REPLACE(REPLACE(UPPER(COALESCE(route_pattern,'')), '-', ''), ' ', '') LIKE ?", ['%' . $rt . '%'])
                    ->orWhere('raw_note', 'like', '%' . trim($route) . '%');
            });
        }

        if ($period) {
            $per = trim($period);
            $q->where(function ($sub) use ($per) {
                $sub->where('period_label', 'like', '%' . $per . '%')
                    ->orWhere('raw_note', 'like', '%' . $per . '%');
            });
        }

        $rows = $q->orderByDesc('excel_row_no')->orderByDesc('id')->limit($limit)->get();

        return $rows->map(function ($r) use ($isInternal) {
            return $r->toPublicArray($isInternal);
        })->values()->all();
    }

    /**
     * Query upcoming flights & available seat slots from existing an.alhidayah.id paket_umrohs table.
     */
    public function searchAvailableFlightSlots($airline = null, $origin = null, $dateFrom = null, $limit = 12)
    {
        if (!Schema::hasTable('paket_umrohs')) {
            return [];
        }

        $from = $dateFrom ?: Carbon::now('Asia/Jakarta')->toDateString();
        $q = PaketUmroh::whereDate('tgl_berangkat', '>=', $from);

        if ($airline) {
            $kw = strtoupper(trim($airline));
            $q->where(function ($sub) use ($kw) {
                $sub->where('maskapai', 'like', '%' . $kw . '%')
                    ->orWhere('nama_paket', 'like', '%' . $kw . '%')
                    ->orWhere('kodeflight', 'like', '%' . $kw . '%');
            });
        }

        if ($origin) {
            $origMap = ['SUB' => 'SURABAYA', 'CGK' => 'JAKARTA', 'KNO' => 'MEDAN', 'YIA' => 'YOGYA', 'SOC' => 'SOLO'];
            $origUp = strtoupper(trim($origin));
            $cityWord = $origMap[$origUp] ?? $origUp;
            $q->where(function ($sub) use ($origUp, $cityWord) {
                $sub->where('keberangkatan', 'like', '%' . $origUp . '%')
                    ->orWhere('keberangkatan', 'like', '%' . $cityWord . '%');
            });
        }

        return $q->orderBy('tgl_berangkat', 'asc')->limit($limit)->get()->map(function ($p) {
            return [
                'paket_id'       => $p->id,
                'nama_paket'     => $p->nama_paket,
                'tgl_berangkat'  => $p->tgl_berangkat ? $p->tgl_berangkat->format('Y-m-d') : null,
                'jumlah_hari'    => (int) $p->jumlah_hari,
                'maskapai'       => $p->maskapai,
                'keberangkatan'  => $p->keberangkatan,
                'landing'        => $p->landing,
                'kodeflight'     => $p->kodeflight,
                'max_slot'       => (int) $p->max_slot,
                'filled_slot'    => (int) $p->filled_slot,
                'available_slot' => (int) $p->available_slot,
            ];
        })->values()->all();
    }

    /**
     * Lookup specific Ticket Only invoice (COA 4100) from existing an.alhidayah.id system.
     */
    public function lookupTicketInvoice($queryStr, $isInternal = false)
    {
        $clean = trim((string) $queryStr);
        if ($clean === '' || !Schema::hasTable('invoices_all_from_xeros')) {
            return [];
        }

        $coa4100 = Coa::where('code', '4100')->first();
        $invQuery = InvoicesAllFromXero::query()
            ->where('status', '!=', 4); // exclude void

        if ($coa4100 && Schema::hasTable('item_detail_invoices')) {
            $invQuery->whereExists(function ($sub) use ($coa4100) {
                $sub->select(DB::raw(1))
                    ->from('item_detail_invoices')
                    ->whereColumn('item_detail_invoices.parent_inv_id', 'invoices_all_from_xeros.id')
                    ->where('item_detail_invoices.coa_id', $coa4100->id);
            });
        }

        $invQuery->where(function ($q) use ($clean) {
            $q->where('invoice_number', 'like', '%' . $clean . '%')
                ->orWhere('contact_name', 'like', '%' . $clean . '%')
                ->orWhere('reference', 'like', '%' . $clean . '%');
        });

        $rows = $invQuery->orderByDesc('issue_date')->limit(10)->get();
        $statusMap = [0 => 'DRAFT', 1 => 'BELUM LUNAS / DP', 3 => 'LUNAS (PAID)', 4 => 'VOID'];

        return $rows->map(function ($inv) use ($statusMap, $isInternal) {
            $total = (float) $inv->invoice_total;
            $paid  = (float) $inv->invoice_amount;
            $sisa  = max(0.0, (float) ($inv->less_nominal !== null ? $inv->less_nominal : ($total - $paid)));
            $item = [
                'invoice_number' => $inv->invoice_number,
                'contact_name'   => $inv->contact_name,
                'reference'      => $inv->reference,
                'issue_date'     => $inv->issue_date,
                'due_date'       => $inv->due_date,
                'status_label'   => $statusMap[(int) $inv->status] ?? 'PROSES',
                'invoice_total'  => $total,
                'paid_amount'    => $paid,
                'remaining_due'  => $sisa,
                'va_number'      => $inv->va_number,
            ];
            if ($isInternal) {
                $item['invoice_id'] = $inv->id;
                $item['code_curr']  = $inv->code_curr;
            }
            return $item;
        })->values()->all();
    }

    /**
     * Internal-only COA 4100 (Tiket Only) live financial recap.
     */
    public function getInternalTicketCoaSummary($dateFrom = null, $dateTo = null)
    {
        $from = $dateFrom ?: Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();
        $to   = $dateTo ?: Carbon::now('Asia/Jakarta')->toDateString();

        $coa = Coa::where('code', '4100')->first();
        if (!$coa || !Schema::hasTable('item_detail_invoices')) {
            return ['coa_code' => '4100', 'date_from' => $from, 'date_to' => $to, 'total_invoices' => 0, 'total_amount' => 0, 'paid_amount' => 0, 'unpaid_amount' => 0];
        }

        $stats = InvoicesAllFromXero::where('status', '!=', 4)
            ->whereBetween('issue_date', [$from, $to])
            ->whereExists(function ($sub) use ($coa) {
                $sub->select(DB::raw(1))
                    ->from('item_detail_invoices')
                    ->whereColumn('item_detail_invoices.parent_inv_id', 'invoices_all_from_xeros.id')
                    ->where('item_detail_invoices.coa_id', $coa->id);
            })
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(invoice_total),0) as tot, COALESCE(SUM(invoice_amount),0) as paid, COALESCE(SUM(CASE WHEN status = 3 THEN 1 ELSE 0 END),0) as paid_cnt')
            ->first();

        $tot  = $stats ? (float) $stats->tot : 0.0;
        $paid = $stats ? (float) $stats->paid : 0.0;

        return [
            'coa_code'        => '4100',
            'coa_name'        => $coa->name,
            'date_from'       => $from,
            'date_to'         => $to,
            'total_invoices'  => $stats ? (int) $stats->cnt : 0,
            'paid_invoices'   => $stats ? (int) $stats->paid_cnt : 0,
            'total_amount'    => $tot,
            'paid_amount'     => $paid,
            'remaining_due'   => max(0.0, $tot - $paid),
        ];
    }

    public function getMetaSummary()
    {
        $ratesCount = Schema::hasTable('airline_ticket_rates') ? AirlineTicketRate::where('is_active', true)->count() : 0;
        $airlines = Schema::hasTable('master_maskapais')
            ? MasterMaskapai::where('is_active', 1)->orderBy('nama_maskapai')->pluck('nama_maskapai')->toArray()
            : [];
        $upcomingFlights = Schema::hasTable('paket_umrohs')
            ? PaketUmroh::whereDate('tgl_berangkat', '>=', Carbon::now('Asia/Jakarta')->toDateString())->count()
            : 0;

        return [
            'ticket_rates_count' => $ratesCount,
            'master_maskapai'    => $airlines,
            'upcoming_flights'   => $upcomingFlights,
        ];
    }
}
