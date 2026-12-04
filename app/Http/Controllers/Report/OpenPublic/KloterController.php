<?php

namespace App\Http\Controllers\Report\OpenPublic; // sesuaikan namespace / folder controller Anda

use App\Http\Controllers\Controller;
use App\Http\Repository\MasterData\CoaRepo;
use App\Http\Repository\MasterData\Finance\InvoiceAllXeroRepo;
use App\Http\Repository\Transaction\TransBankRepo;
use App\Http\Repository\Transaction\TransCoaRepo;
use App\Models\ItemsPaketAllFromXero;
use App\Traits\ApiResponse;
use App\Traits\PaymentReportHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Arr;
use DB;
use Illuminate\Support\Facades\Schema;
// use App\Traits\ApiResponse;            // sesuaikan namespace trait ApiResponse milik project
// use App\Traits\PaymentReportHelper;    // file 2_PaymentReportHelper.php
// use App\Http\Repository\...\CoaRepo; TransBankRepo; InvoiceAllXeroRepo;  // sesuaikan namespace repo

// =====================================================================
// Route:
//   web.php : Route::get('report/coa-paket-payment', [CoaPaketPaymentController::class, 'viewCoaPaketPayment'])->name('view-report-coa-paket-payment');
//   api.php : Route::get('coa-paket-payment', [CoaPaketPaymentController::class, 'getCoaPaketPayment'])->name('get-coa-paket-payment');
//             Route::get('coa-paket-payment-summary', [CoaPaketPaymentController::class, 'getCoaPaketPaymentSummary'])->name('get-coa-paket-payment-summary');
// (list-paket-select2 dan tracking-by-parent sudah ada, dipakai apa adanya)
// =====================================================================

class KloterController extends Controller
{
    use ApiResponse;


    private function buildDetailFilterUnion(array $paketIds, array $paketCodes, array $divisi, array $trackPaket)
    {
        $hasItem = !empty($paketIds);
        $hasTracking = !empty($divisi) || !empty($trackPaket);

        if (!$hasItem && !$hasTracking) {
            return null;
        }

        $tracking = function ($q) use ($divisi, $trackPaket) {
            if (!empty($divisi)) {
                $q->whereIn('divisi_travel_tracking_uuid', $divisi);
            }
            if (!empty($trackPaket)) {
                $q->whereIn('paket_tracking_uuid', $trackPaket);
            }
            return $q;
        };

        $sources = [];

        // ── Kelompok ITEM ────────────────────────────────────────
        if ($hasItem) {
            $sources[] = DB::table('item_detail_invoices')
                ->select('uuid_detail_inv as uuid_detail')
                ->distinct()
                ->whereIn('item_id', $paketIds);

            $sources[] = DB::table('d_bills')
                ->select('uuid_detail')
                ->distinct()
                ->whereIn('item_id_prod_serv', $paketIds);

            if (!empty($paketCodes)) {
                $sources[] = DB::table('d_bills')
                    ->select('uuid_detail')
                    ->distinct()
                    ->whereIn('item_code', $paketCodes);
            }

            $sources[] = DB::table('transaction_bank_trans_d_s')
                ->select('uuid_detail_trans_bank as uuid_detail')
                ->distinct()
                ->whereIn('item_code', $paketIds);
        }

        // ── Kelompok TRACKING ────────────────────────────────────
        if ($hasTracking) {
            $sources[] = $tracking(
                DB::table('item_detail_invoices')->select('uuid_detail_inv as uuid_detail')->distinct()
            );
            $sources[] = $tracking(
                DB::table('d_bills')->select('uuid_detail')->distinct()
            );
            $sources[] = $tracking(
                DB::table('transaction_bank_trans_d_s')->select('uuid_detail_trans_bank as uuid_detail')->distinct()
            );
        }

        $union = array_shift($sources);
        foreach ($sources as $s) {
            $union->union($s); // union() di Laravel sudah DISTINCT by default
        }

        return $union;
    }

    private function queryPlRows(?Carbon $dateStart, ?Carbon $dateEndExclusive, $detailFilter)
    {
        $query = DB::table('transaction_all_coas as t')
            ->join('coas as c', 'c.id', '=', 't.uuid_coa')
            ->whereIn('c.account_type', ['REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE']);

        // Filter tanggal hanya jika keduanya tersedia
        if ($dateStart !== null && $dateEndExclusive !== null) {
            $query->where('t.date_transaction', '>=', $dateStart->toDateTimeString())
                ->where('t.date_transaction', '<', $dateEndExclusive->toDateTimeString());
        }

        if ($detailFilter !== null) {
            $query->joinSub($detailFilter, 'f', 'f.uuid_detail', '=', 't.uuid_detail');
        }

        return $query
            ->selectRaw("
            c.id           as coa_id,
            c.name         as coa_name,
            c.account_type as account_type,
            SUM(
                CASE
                    WHEN c.account_type IN ('REVENUE', 'OTHERINCOME')
                        THEN CASE WHEN t.is_speend = 0 THEN t.base_nominal ELSE -t.base_nominal END
                    ELSE CASE WHEN t.is_speend = 1 THEN t.base_nominal ELSE -t.base_nominal END
                END
            ) as total
        ")
            ->groupBy('c.id', 'c.name', 'c.account_type')
            ->orderBy('c.name')
            ->get();
    }
    public function getProfitAndLostV3NoRequired(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'month' => ['nullable', 'regex:/^(all|0?[1-9]|1[0-2])$/'],
            'year' => ['nullable', 'regex:/^(all|\d{4})$/'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'uuid_tracking_category' => ['nullable', 'string'],   // tambahan: pilih 1 paket by uuid
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $now = Carbon::now();

        // --- Jika uuid_tracking_category diisi, bypass month/year/pagination ---
        $uuidFilter = $request->filled('uuid_tracking_category')
            ? trim($request->input('uuid_tracking_category'))
            : null;

        if ($uuidFilter !== null) {
            // Langsung pakai uuid yang diberikan, skip semua logika bulan/tahun
            $paketRows = DB::table('items_paket_all_from_xeros')
                ->where('uuid_tracking_category', $uuidFilter)
                ->whereNotNull('uuid_tracking_category')
                ->where('uuid_tracking_category', '<>', '')
                ->orderBy('nama_paket')
                ->get(['uuid_tracking_category', 'nama_paket', 'departure_date']);

            $depStart = null;
            $depEndExclusive = null;
            $periodStart = null;
            $periodEnd = null;

            if ($paketRows->isNotEmpty()) {
                $minDep = $paketRows->min('departure_date');
                $maxDep = $paketRows->max('departure_date');
                $periodStart = $minDep ? Carbon::parse($minDep)->toDateString() : null;
                $periodEnd = $maxDep ? Carbon::parse($maxDep)->toDateString() : null;
            }

            $limit = 1;
            $page = 1;
            $lastPage = 1;

        } else {
            // --- Logika default: cari paket dengan departure_date terdekat >= hari ini ---
            $allMonth = $request->input('month') === 'all';
            $allYear = $request->input('year') === 'all';

            $month = $allMonth ? null : (int) ($request->filled('month') ? $request->input('month') : $now->month);
            $year = $allYear ? null : (int) ($request->filled('year') ? $request->input('year') : $now->year);

            $limit = (int) ($request->filled('limit') ? $request->input('limit') : 20);
            $page = (int) ($request->filled('page') ? $request->input('page') : 1);

            $depStart = null;
            $depEndExclusive = null;
            $onlyMonth = null;

            if (!$request->filled('month') && !$request->filled('year')) {
                // --- DEFAULT: cari paket dengan departure_date terdekat >= hari ini ---
                $today = $now->toDateString();

                // Cari departure_date >= hari ini yang paling dekat
                $nearestRow = DB::table('items_paket_all_from_xeros')
                    ->whereNotNull('uuid_tracking_category')
                    ->where('uuid_tracking_category', '<>', '')
                    ->whereNotNull('departure_date')
                    ->whereDate('departure_date', '>=', $today)
                    ->orderBy('departure_date', 'asc')
                    ->first(['departure_date', 'uuid_tracking_category']);

                if ($nearestRow) {
                    // Ambil semua paket yang departure_date-nya sama dengan yang terdekat
                    $nearestDate = Carbon::parse($nearestRow->departure_date);
                    $depStart = $nearestDate->copy()->startOfDay();
                    $depEndExclusive = $nearestDate->copy()->endOfDay()->addSecond();
                    $periodStart = $nearestDate->toDateString();
                    $periodEnd = $nearestDate->toDateString();
                } else {
                    // Tidak ada paket >= hari ini, ambil yang paling dekat sebelum hari ini (terbaru)
                    $nearestRow = DB::table('items_paket_all_from_xeros')
                        ->whereNotNull('uuid_tracking_category')
                        ->where('uuid_tracking_category', '<>', '')
                        ->whereNotNull('departure_date')
                        ->orderBy('departure_date', 'desc')
                        ->first(['departure_date', 'uuid_tracking_category']);

                    if ($nearestRow) {
                        $nearestDate = Carbon::parse($nearestRow->departure_date);
                        $depStart = $nearestDate->copy()->startOfDay();
                        $depEndExclusive = $nearestDate->copy()->endOfDay()->addSecond();
                        $periodStart = $nearestDate->toDateString();
                        $periodEnd = $nearestDate->toDateString();
                    } else {
                        $periodStart = null;
                        $periodEnd = null;
                    }
                }
            } else {
                // --- Pakai month/year dari request ---
                if ($year !== null && $month !== null) {
                    $depStart = Carbon::create($year, $month, 1)->startOfDay();
                    $depEndExclusive = $depStart->copy()->addMonth();
                } elseif ($year !== null) {
                    $depStart = Carbon::create($year, 1, 1)->startOfDay();
                    $depEndExclusive = $depStart->copy()->addYear();
                } elseif ($month !== null) {
                    $onlyMonth = $month;
                }

                $periodStart = null;
                $periodEnd = null;
            }

            // --- Query paket ---
            $paketQuery = DB::table('items_paket_all_from_xeros')
                ->whereNotNull('uuid_tracking_category')
                ->where('uuid_tracking_category', '<>', '');

            if ($depStart !== null) {
                $paketQuery->where('departure_date', '>=', $depStart->toDateTimeString())
                    ->where('departure_date', '<', $depEndExclusive->toDateTimeString());
            } elseif (!empty($onlyMonth)) {
                $paketQuery->whereMonth('departure_date', $onlyMonth);
            }

            $paketRows = $paketQuery
                ->orderBy('nama_paket')
                ->orderBy('uuid_tracking_category')
                ->get(['uuid_tracking_category', 'nama_paket', 'departure_date']);

            if ($periodStart === null && $paketRows->isNotEmpty()) {
                $minDep = $paketRows->min('departure_date');
                $maxDep = $paketRows->max('departure_date');
                $periodStart = $minDep ? Carbon::parse($minDep)->toDateString() : null;
                $periodEnd = $maxDep ? Carbon::parse($maxDep)->toDateString() : null;
            }
        }

        // --- uuid tracking unik => nama paket ---
        $trackNameByUuid = [];
        foreach ($paketRows as $p) {
            $uuid = (string) $p->uuid_tracking_category;
            if (!isset($trackNameByUuid[$uuid])) {
                $trackNameByUuid[$uuid] = $p->nama_paket ?: $uuid;
            }
        }
        $filterTrackPaket = array_map('strval', array_keys($trackNameByUuid));

        // --- Pagination ---
        $totalPaket = count($filterTrackPaket);
        $lastPage = max(1, (int) ceil($totalPaket / $limit));
        $pageTrack = array_slice($filterTrackPaket, ($page - 1) * $limit, $limit);

        // --- Columns ---
        $columns = [];
        foreach ($pageTrack as $uuid) {
            $columns[] = [
                'key' => 'c' . count($columns),
                'label' => $trackNameByUuid[$uuid],
                'filters' => [
                    'nama_paket' => [],
                    'tracking_divisi' => [],
                    'tracking_paket_name' => [$uuid],
                ],
                '_track' => [$uuid],
            ];
        }

        $hasSplit = !empty($columns);

        if (!$hasSplit) {
            $columns[] = [
                'key' => 'all',
                'label' => 'Total',
                'filters' => [
                    'nama_paket' => [],
                    'tracking_divisi' => [],
                    'tracking_paket_name' => [],
                ],
                '_track' => [],
            ];
        }

        // --- Agregasi per kolom ---
        $coaMap = [];
        if ($hasSplit) {
            foreach ($columns as $col) {
                $detailFilter = $this->buildDetailFilterUnion([], [], [], $col['_track']);

                foreach ($this->queryPlRows(null, null, $detailFilter) as $r) {
                    $coaMap[$r->account_type][$r->coa_id]['coa_id'] = $r->coa_id;
                    $coaMap[$r->account_type][$r->coa_id]['name'] = $r->coa_name;
                    $coaMap[$r->account_type][$r->coa_id]['amounts'][$col['key']] = (float) $r->total;
                }
            }
        }

        $colKeys = array_column($columns, 'key');

        $buildSection = function (string $accountType) use ($coaMap, $colKeys) {
            $items = collect($coaMap[$accountType] ?? [])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->map(function ($c) use ($colKeys) {
                    $amounts = [];
                    foreach ($colKeys as $k) {
                        $amounts[$k] = (float) ($c['amounts'][$k] ?? 0);
                    }
                    return [
                        'coa_id' => $c['coa_id'],
                        'name' => $c['name'],
                        'amounts' => $amounts,
                        'total' => array_sum($amounts),
                    ];
                })
                ->values();

            $colTotals = [];
            foreach ($colKeys as $k) {
                $colTotals[$k] = (float) $items->sum(fn($i) => $i['amounts'][$k]);
            }

            return [
                'items' => $items,
                'column_totals' => $colTotals,
                'total' => array_sum($colTotals),
            ];
        };

        $tradingIncome = $buildSection('REVENUE');
        $costOfSales = $buildSection('DIRECTCOSTS');
        $otherIncome = $buildSection('OTHERINCOME');
        $operatingExpenses = $buildSection('EXPENSE');

        $gross = [];
        $net = [];
        foreach ($colKeys as $k) {
            $gross[$k] = $tradingIncome['column_totals'][$k] - $costOfSales['column_totals'][$k];
            $net[$k] = $gross[$k]
                + $otherIncome['column_totals'][$k]
                - $operatingExpenses['column_totals'][$k];
        }

        $data = [
            'period' => [
                'date_start' => $periodStart,
                'date_end' => $periodEnd,
            ],

            'has_split' => $hasSplit,
            'columns' => array_map(fn($c) => [
                'key' => $c['key'],
                'label' => $c['label'],
                'filters' => $c['filters'],
            ], $columns),

            'active_filters' => [
                'uuid_tracking_category' => $uuidFilter,
                'nama_paket' => null,
                'item_paket' => [],
                'tracking_divisi' => null,
                'tracking_paket_name' => $hasSplit ? $pageTrack : null,
                'divisi_name' => [],
                'paket_name' => array_map(fn($uuid) => [
                    'item_uuid_category' => $uuid,
                    'item_name_category' => $trackNameByUuid[$uuid],
                ], $pageTrack),
            ],

            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalPaket,
                'last_page' => $lastPage,
                'from' => $totalPaket > 0 && !empty($pageTrack) ? (($page - 1) * $limit) + 1 : null,
                'to' => $totalPaket > 0 && !empty($pageTrack) ? (($page - 1) * $limit) + count($pageTrack) : null,
            ],

            'trading_income' => $tradingIncome,
            'cost_of_sales' => $costOfSales,
            'gross_profit' => ['column_totals' => $gross, 'total' => array_sum($gross)],
            'other_income' => $otherIncome,
            'operating_expenses' => $operatingExpenses,
            'net_profit' => ['column_totals' => $net, 'total' => array_sum($net)],
        ];

        return $this->autoResponse($data);
    }

}