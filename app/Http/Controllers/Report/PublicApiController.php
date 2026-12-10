<?php

namespace App\Http\Controllers\Report; // sesuaikan namespace / folder controller Anda

use App\Http\Controllers\Controller;
use App\Http\Repository\MasterData\CoaRepo;
use App\Http\Repository\MasterData\Finance\InvoiceAllXeroRepo;
use App\Http\Repository\Transaction\TransBankRepo;
use App\Http\Repository\Transaction\TransCoaRepo;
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

class PublicApiController extends Controller
{
    use ApiResponse, PaymentReportHelper;

    private $coaCodes = ['4600', '4610', '4620', '4630'];
    private const TRANSFER_BANK_IDS = ['30', '21', '102', '33', '22', '24', '29', '27', '28', '25', '23'];
    private const DEFAULT_COA_CODE = '4100';
    private const CASH_BANK_ID = 20;
    protected $labaCoaMap = [
        '4100' => ['HPP TIKET*'],    // pendapatan tiket  -> dikurangi HPP TIKET ...
        '4112' => ['HPP HOTEL*'],    // pendapatan hotel  -> dikurangi HPP HOTEL ...
    ];
    private const COA_FEE_AGEN = '6023';
    protected $repo, $repo_trans_bank, $repo_invoice, $repo_trans_coa;

    public function __construct(
        CoaRepo $repo,
        TransBankRepo $repo_trans_bank,
        InvoiceAllXeroRepo $repo_invoice,
        TransCoaRepo $repo_trans_coa
    ) {
        $this->repo = $repo;
        $this->repo_trans_bank = $repo_trans_bank;
        $this->repo_invoice = $repo_invoice;
        $this->repo_trans_coa = $repo_trans_coa;
    }



    /**
     * Route : /coa-trans-summary-by-date-type/{coaCode?}   (mis. .../4100)
     * Param (semua opsional):
     *   coa_code        : kode COA (query), mengalahkan route. Default 4100
     *   date_type       : payment | issue_date   (default payment)
     *   date_from       : Y-m-d                  (default awal bulan ini)
     *   date_to         : Y-m-d                  (default akhir bulan dari date_from)
     *   include_overdue : boolean                (hanya berlaku untuk date_type=payment)
     *   laba_bersih     : boolean
     */
    public function getCoaTransSummaryByDateType(Request $request, $coaCode = null)
    {
        $validator = Validator::make($request->all(), [
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur',
            //'date_type' => 'nullable|in:payment,issue_date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'include_overdue' => 'nullable|boolean',
            'laba_bersih' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $code = (string) ($request->input('coa_code') ?: ($coaCode ?: self::DEFAULT_COA_CODE));
        if (!isset($this->labaCoaMap[$code])) {
            return $this->error(
                'coa_code tidak didukung. Pilihan: ' . implode(', ', array_keys($this->labaCoaMap)),
                422
            );
        }

        $coa = DB::table('coas')->where('code', $code)->first(['id', 'code']);
        if (!$coa) {
            return $this->error('COA tidak ditemukan', 404);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        $dateType = $filterWaktu === 'tgl_faktur' ? 'issue_date' : 'payment';
        //
        //$dateType = $request->input('date_type', 'payment');

        [$dateFrom, $dateTo] = $this->dateRange($request);
        $withNetProfit = $request->filled('laba_bersih') ? $request->boolean('laba_bersih') : true;

        $rows = collect($this->getPaymentRows((int) $coa->id, $dateFrom, $dateTo, $dateType))
            ->map(fn($r) => $this->classifyPayment($r));

        // uang masuk = tanpa pembayaran via overpay (apply credit), karena uangnya sudah dicatat saat diterima
        $cash = fn($items) => $items->where('via_overpay', false)->sum('amount_base');

        $closing = $rows->whereIn('kind', ['dp', 'lunas_langsung']);
        $pelunas = $rows->where('kind', 'pelunasan');

        $due = collect($this->getDueUnpaid(
            (int) $coa->id,
            $dateFrom,
            $dateTo,
            $dateType,
            $dateType === 'payment' && $request->boolean('include_overdue')
        ));

        return response()->json([
            'status' => true,
            'data' => [
                'filter' => [
                    'coa_code' => $code,
                    'filter_waktu' => $dateType,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
                'all_count' => $closing->count() + $pelunas->count() + $due->count(),
                'closing_count' => $closing->count(),
                'closing_cash' => $cash($closing),
                'pelunasan_count' => $pelunas->count(),
                'pelunasan_cash' => $cash($pelunas),
                'segera_count' => $due->count(),
                'segera_sisa' => $due->sum('sisa_base'),
                'laba_bersih' => $withNetProfit
                    ? $this->buildNetProfit($coa, $dateFrom, $dateTo, $dateType)
                    : null,
            ],
        ]);
    }


    private function paketInvoiceSql(?string $depFrom = null, ?string $depTo = null): string
    {

        $ok = $this->paketOkSql('k', $depFrom, $depTo);
        return "SELECT d.parent_inv_id,

                       MIN(k.departure_date) AS dep_min,

                       SUBSTRING_INDEX(GROUP_CONCAT(k.nama_paket ORDER BY k.departure_date, k.id SEPARATOR '||'), '||', 1) AS nama_pick

                FROM item_detail_invoices d

                JOIN items_paket_all_from_xeros k ON k.id = d.item_id

                WHERE {$ok}

                GROUP BY d.parent_inv_id";

    }
    private function paketOkSql(string $k, ?string $depFrom = null, ?string $depTo = null): string
    {
        $ok = "{$k}.departure_date IS NOT NULL AND COALESCE({$k}.nama_paket, '') NOT LIKE 'A/%'";

        if ($depFrom !== null && $depTo !== null) {
            // dinormalkan lewat Carbon (Y-m-d), aman diinline ke SQL
            $from = Carbon::parse($depFrom)->toDateString();
            $to = Carbon::parse($depTo)->toDateString();
            $ok .= " AND {$k}.departure_date BETWEEN '{$from}' AND '{$to}'";
        }

        return $ok;
    }

    public function getTransferListByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1',
            'keyword' => 'nullable|string',
            'filter_waktu' => 'nullable|in:tgl_berangkat,tgl_bayar,tgl_faktur',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'bank_id' => 'nullable|in:' . implode(',', self::TRANSFER_BANK_IDS),
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_berangkat');
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $byBerangkat = $filterWaktu === 'tgl_berangkat';

        $bankIds = $request->filled('bank_id')
            ? [(string) $request->input('bank_id')]
            : self::TRANSFER_BANK_IDS;

        $inner = DB::table('transaction_nominal_bank_accounts as t')
            ->join('invoices_all_from_xeros as i', 'i.id', '=', 't.id_parent_invoice')
            ->leftJoin('data_jamaah_xeros as jc', 'jc.id', '=', 'i.contact_id')
            ->leftJoin('users as u', 'u.id', '=', 't.created_by')
            ->whereIn('t.uuid_bank', $bankIds)
            ->whereNull('t.trans_transfer_bank_id')
            ->whereRaw('COALESCE(t.total_base_receive, 0) <> 0');
        $this->applyPaketFilter($inner, 't', $byBerangkat ? $dateFrom : null, $byBerangkat ? $dateTo : null);

        if ($filterWaktu === 'tgl_faktur') {
            $inner->where('i.issue_date', '>=', $start)
                ->where('i.issue_date', '<', $endExclusive);
        } elseif ($filterWaktu === 'tgl_bayar') {
            $inner->whereRaw('t.date_transaction BETWEEN ? AND ?', [$dateFrom, $dateTo]);
        }

        $namaPaket = 'CASE WHEN t.item_id_for_payment IS NOT NULL THEN kp.nama_paket ELSE vi.nama_pick END';
        $departure = 'CASE WHEN t.item_id_for_payment IS NOT NULL THEN kp.departure_date ELSE vi.dep_min END';

        $inner->selectRaw("
            t.id                                    AS payment_id,
            t.uuid_bank                             AS bank_id,
            t.date_transaction                      AS date_transaction,
            COALESCE(t.total_base_receive, 0)       AS amount_base,
            t.nominal_receive                       AS amount,
            i.id                                    AS invoice_id,
            i.invoice_number                        AS invoice_number,
            COALESCE(jc.full_name, i.contact_name)  AS contact_name,
            i.issue_date                            AS issue_date,
            i.due_date                              AS due_date,
            i.invoice_total                         AS invoice_total,
            i.invoice_total * COALESCE(NULLIF(i.nominal_currency, 0), 1) AS total_tagihan,
            i.code_curr                             AS currency,
            i.status                                AS invoice_status,
            t.item_id_for_payment                   AS item_id_for_payment,
            {$namaPaket}                            AS nama_paket,
            {$departure}                            AS departure_date,
            t.reference_detail                      AS reference,
            u.name                                  AS dibuat_oleh
        ");

        $list = DB::query()->fromSub($inner, 'x');

        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $list->where(function ($q) use ($like) {
                $q->whereRaw('x.contact_name COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.invoice_number COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.reference COLLATE utf8mb4_unicode_ci LIKE ?', [$like]);
            });
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = max((int) $request->input('limit', 20), 1);

        $total = (clone $list)->count();

        $bankNames = $this->bankNameMap(self::TRANSFER_BANK_IDS);

        $rows = $list
            ->orderBy('x.date_transaction')
            ->orderBy('x.payment_id')
            ->forPage($page, $limit)
            ->get()
            ->map(function ($r) use ($bankNames) {
                $r->bank_name = $bankNames->get($r->bank_id);

                return $r;
            });

        $paginator = new LengthAwarePaginator($rows->values(), $total, $limit, $page);

        return $this->autoResponse($paginator);
    }

    private function applyPaketFilter($query, string $t = 't', ?string $depFrom = null, ?string $depTo = null)
    {
        $okKp = $this->paketOkSql('kp', $depFrom, $depTo);
        $vi = $this->paketInvoiceSql($depFrom, $depTo);

        return $query
            ->leftJoin('items_paket_all_from_xeros as kp', function ($j) use ($t, $okKp) {
                $j->on('kp.id', '=', "{$t}.item_id_for_payment")->whereRaw($okKp);
            })
            ->leftJoin(DB::raw("({$vi}) as vi"), 'vi.parent_inv_id', '=', "{$t}.id_parent_invoice")
            ->whereRaw($this->paketWhereSql($t));
    }



    public function getTransferSummaryByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'filter_waktu' => 'nullable|in:tgl_berangkat,tgl_bayar,tgl_faktur',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        $byBerangkat = $filterWaktu === 'tgl_berangkat';
        $byFaktur = $filterWaktu === 'tgl_faktur';
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $ids = self::TRANSFER_BANK_IDS;

        $base = function () use ($ids) {
            return DB::table('transaction_nominal_bank_accounts as t')
                ->whereIn('t.uuid_bank', $ids)
                ->whereNull('t.trans_transfer_bank_id');
        };

        // Pendapatan per bank (total_base_receive)
        $income = $base();
        if ($byFaktur) {
            $income->join('invoices_all_from_xeros as i', 'i.id', '=', 't.id_parent_invoice')
                ->where('i.issue_date', '>=', $start)
                ->where('i.issue_date', '<', $endExclusive);
        } else {
            $income->where('t.date_transaction', '>=', $start)
                ->where('t.date_transaction', '<', $endExclusive);
        }
        $incomeByBank = $income
            ->selectRaw('t.uuid_bank AS bank_id, COALESCE(SUM(COALESCE(t.total_base_receive, 0)), 0) AS total')
            ->groupBy('t.uuid_bank')
            ->pluck('total', 'bank_id');

        // Pengeluaran per bank (total_base_spend)
        $dateExpr = $byFaktur
            ? 'COALESCE(p.date_req, tp.date_h, t.date_transaction)'   // whitelist, bukan input user
            : 't.date_transaction';

        $expenseByBank = $base()
            ->leftJoin('p_bills as p', 'p.id', '=', 't.id_parent_bill')
            ->leftJoin('transaction_bank_trans_p_s as tp', function ($j) {
                $j->on('tp.id', '=', 't.id_parent_bank')->where('tp.is_spend', '=', 1);
            })
            ->whereRaw("{$dateExpr} BETWEEN ? AND ?", [$dateFrom, $dateTo])
            ->selectRaw('t.uuid_bank AS bank_id, COALESCE(SUM(COALESCE(t.total_base_spend, 0)), 0) AS total')
            ->groupBy('t.uuid_bank')
            ->pluck('total', 'bank_id');

        // Belum lunas: total (invoice unik) dan per bank
        $in = implode(',', array_fill(0, count($ids), '?'));
        $bindings = $ids;

        if ($byBerangkat) {
            $filter = '';   // rentang berangkat dipasang di EXISTS di bawah
        } elseif ($byFaktur) {
            $filter = 'AND i.issue_date >= ? AND i.issue_date < ?';
            $bindings = array_merge($bindings, [$start, $endExclusive]);
        } else {
            $filter = 'AND t.date_transaction >= ? AND t.date_transaction < ?';
            $bindings = array_merge($bindings, [$start, $endExclusive]);
        }

        // invoice paket retail: departure_date terisi & nama_paket bukan 'A/%'
        $ok = $this->paketOkSql('k', $byBerangkat ? $dateFrom : null, $byBerangkat ? $dateTo : null);

        $cte = "
        WITH bank_inv AS (
            SELECT t.uuid_bank AS bank_id, t.id_parent_invoice AS invoice_id
            FROM transaction_nominal_bank_accounts t
            JOIN invoices_all_from_xeros i ON i.id = t.id_parent_invoice
            WHERE t.uuid_bank IN ({$in})
            AND t.trans_transfer_bank_id IS NULL
            AND t.id_fee_overpay IS NULL
            {$filter}
            AND EXISTS (
                SELECT 1
                FROM item_detail_invoices d
                JOIN items_paket_all_from_xeros k ON k.id = d.item_id
                WHERE d.parent_inv_id = i.id
                    AND {$ok}
            )
            GROUP BY t.uuid_bank, t.id_parent_invoice
        ),
        unpaid AS (
            SELECT
                i.id AS invoice_id,
                GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) AS sisa,
                GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) * COALESCE(NULLIF(i.nominal_currency, 0), 1) AS sisa_base
            FROM invoices_all_from_xeros i
            JOIN (SELECT DISTINCT invoice_id FROM bank_inv) c ON c.invoice_id = i.id
            LEFT JOIN (
                SELECT
                    id_parent_invoice,
                    SUM(IF(overpay_id IS NULL, nominal_receive, nominal_spend)) AS paid_total
                FROM transaction_nominal_bank_accounts
                WHERE id_fee_overpay IS NULL
                AND id_parent_invoice IN (SELECT invoice_id FROM bank_inv)
                GROUP BY id_parent_invoice
            ) p ON p.id_parent_invoice = i.id
            WHERE UPPER(i.status) = 'AUTHORISED'
        )";

        $unpaidTotal = DB::selectOne(
            "{$cte} SELECT COUNT(*) AS cnt, COALESCE(SUM(sisa_base), 0) AS sisa_base FROM unpaid WHERE sisa > 0.01",
            $bindings
        );

        $unpaidByBank = collect(DB::select(
            "{$cte} SELECT b.bank_id, COUNT(*) AS cnt, COALESCE(SUM(u.sisa_base), 0) AS sisa_base
             FROM bank_inv b
             JOIN unpaid u ON u.invoice_id = b.invoice_id
             WHERE u.sisa > 0.01
             GROUP BY b.bank_id",
            $bindings
        ))->keyBy('bank_id');

        $bankCols = Schema::getColumnListing('bank_xeros');
        $nameCol = collect(['name', 'bank_name', 'nama_bank', 'account_name', 'nama'])
            ->first(fn($c) => in_array($c, $bankCols, true));
        $bankNames = $nameCol
            ? DB::table('bank_xeros')->whereIn('id', $ids)->pluck($nameCol, 'id')
            : collect();
        $perBank = [];
        foreach ($ids as $id) {
            $ub = $unpaidByBank->get($id);
            $perBank[] = [
                'bank_id' => (int) $id,
                'bank_name' => $bankNames->get($id),
                'pendapatan' => (float) ($incomeByBank->get($id) ?? 0),
                'pengeluaran' => (float) ($expenseByBank->get($id) ?? 0),
                'belum_lunas_count' => (int) ($ub->cnt ?? 0),
                'belum_lunas_sisa' => (float) ($ub->sisa_base ?? 0),
            ];
        }

        return response()->json([
            'status' => true,
            'data' => [
                'filter' => [
                    'bank_ids' => array_map('intval', $ids),
                    'filter_waktu' => $filterWaktu,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
                'total_pendapatan' => array_sum(array_column($perBank, 'pendapatan')),
                'total_pengeluaran' => array_sum(array_column($perBank, 'pengeluaran')),
                'belum_lunas_count' => (int) ($unpaidTotal->cnt ?? 0),
                'belum_lunas_sisa' => (float) ($unpaidTotal->sisa_base ?? 0),
                'per_bank' => $perBank,
            ],
        ]);
    }

    public function getCashUnpaidListByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1',
            'keyword' => 'nullable|string',
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $byFaktur = $request->input('filter_waktu', 'tgl_bayar') === 'tgl_faktur';
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $page = max((int) $request->input('page', 1), 1);
        $limit = max((int) $request->input('limit', 20), 1);
        $offset = ($page - 1) * $limit;

        // whitelist (bukan input user)
        $cashFilter = $byFaktur
            ? 'AND i.issue_date >= ? AND i.issue_date < ?'
            : 'AND t.date_transaction >= ? AND t.date_transaction < ?';

        $bindings = [self::CASH_BANK_ID, $start, $endExclusive];

        $keywordSql = '';
        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $keywordSql = 'AND (x.invoice_number COLLATE utf8mb4_unicode_ci LIKE ?
                 OR x.contact_name COLLATE utf8mb4_unicode_ci LIKE ?
                 OR x.nama_paket COLLATE utf8mb4_unicode_ci LIKE ?)';
            $bindings[] = $like;
            $bindings[] = $like;
            $bindings[] = $like;
        }

        $cte = "
        WITH cash_inv AS (
            SELECT
                t.id_parent_invoice                       AS invoice_id,
                SUM(COALESCE(t.total_base_receive, 0))    AS cash_paid_base,
                COUNT(*)                                  AS cash_payment_count,
                MAX(t.date_transaction)                   AS last_cash_date,
                GROUP_CONCAT(
                    DISTINCT COALESCE(NULLIF(TRIM(ip.nama_paket), ''), 'no set')
                    ORDER BY COALESCE(NULLIF(TRIM(ip.nama_paket), ''), 'no set')
                    SEPARATOR ', '
                ) AS nama_paket
            FROM transaction_nominal_bank_accounts t
            JOIN invoices_all_from_xeros i ON i.id = t.id_parent_invoice
            LEFT JOIN items_paket_all_from_xeros ip ON ip.id = t.item_id_for_payment
            WHERE t.uuid_bank = ?
            AND t.trans_transfer_bank_id IS NULL
            AND t.id_fee_overpay IS NULL
            {$cashFilter}
            GROUP BY t.id_parent_invoice
        )";

        $inner = "
        SELECT
            i.id AS invoice_id,
            i.invoice_number,
            COALESCE(j.full_name, i.contact_name) AS contact_name,
            COALESCE(jx.full_name) AS nama_agen,
            i.issue_date,
            i.due_date,
            i.invoice_total,
            i.code_curr,
            i.status AS invoice_status,
            c.cash_paid_base,
            c.cash_payment_count,
            c.last_cash_date,
            c.nama_paket,     
            COALESCE(p.paid_total, 0) AS paid_total,
            GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) AS sisa,
            GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) * COALESCE(NULLIF(i.nominal_currency, 0), 1) AS sisa_base,
            GREATEST(DATEDIFF(CURDATE(), DATE(i.due_date)), 0) AS overdue_days,
            j.phone_number
        FROM invoices_all_from_xeros i
        JOIN cash_inv c ON c.invoice_id = i.id
        LEFT JOIN data_jamaah_xeros j ON j.id = i.contact_id
        LEFT JOIN data_jamaah_xeros jx ON jx.id = i.id_agen_xero 
        LEFT JOIN (
            SELECT
                id_parent_invoice,
                SUM(IF(overpay_id IS NULL, nominal_receive, nominal_spend)) AS paid_total
            FROM transaction_nominal_bank_accounts
            WHERE id_fee_overpay IS NULL
              AND id_parent_invoice IN (SELECT invoice_id FROM cash_inv)
            GROUP BY id_parent_invoice
        ) p ON p.id_parent_invoice = i.id
        WHERE UPPER(i.status) = 'AUTHORISED'";

        $total = (int) (DB::selectOne(
            "{$cte} SELECT COUNT(*) AS cnt FROM ({$inner}) x WHERE x.sisa > 0.01 {$keywordSql}",
            $bindings
        )->cnt ?? 0);

        $rows = collect(DB::select(
            "{$cte} SELECT x.* FROM ({$inner}) x WHERE x.sisa > 0.01 {$keywordSql}
             ORDER BY x.due_date, x.invoice_number
             LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $bindings
        ))->map(function ($r) {
            $r->wa_number = $this->normalizeWaNumber($r->phone_number ?? null);
            unset($r->phone_number);

            return $r;
        });

        $paginator = new LengthAwarePaginator($rows->values(), $total, $limit, $page);

        return $this->autoResponse($paginator);
    }

    public function getCashExpenseListByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1',
            'keyword' => 'nullable|string',
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        [$dateFrom, $dateTo] = $this->dateRange($request);

        // whitelist ekspresi (bukan input user)
        $dateExpr = $filterWaktu === 'tgl_faktur'
            ? 'COALESCE(p.date_req, tp.date_h, t.date_transaction)'
            : 't.date_transaction';

        $inner = DB::table('transaction_nominal_bank_accounts as t')
            ->leftJoin('p_bills as p', 'p.id', '=', 't.id_parent_bill')
            ->leftJoin('transaction_bank_trans_p_s as tp', function ($j) {
                $j->on('tp.id', '=', 't.id_parent_bank')->where('tp.is_spend', '=', 1);
            })
            ->leftJoin('data_jamaah_xeros as jp', 'jp.id', '=', 'p.uuid_from')    // kontak bill
            ->leftJoin('data_jamaah_xeros as jt', 'jt.id', '=', 'tp.uuid_to')     // kontak transaksi bank
            ->leftJoin('users as u', 'u.id', '=', 't.created_by')
            ->where('t.uuid_bank', self::CASH_BANK_ID)
            ->whereNull('t.trans_transfer_bank_id')
            ->whereRaw('COALESCE(t.total_base_spend, 0) <> 0')
            ->whereRaw("{$dateExpr} BETWEEN ? AND ?", [$dateFrom, $dateTo])
            ->selectRaw("
                t.id                                AS payment_id,
                t.date_transaction                  AS date_transaction,
                COALESCE(t.total_base_spend, 0)     AS amount_base,
                t.nominal_spend                     AS amount,
                CASE
                    WHEN p.id  IS NOT NULL THEN 'bill'
                    WHEN tp.id IS NOT NULL THEN 'bank_trans'
                    ELSE 'lainnya'
                END                                 AS sumber,
                COALESCE(p.id, tp.id)               AS parent_id,
                COALESCE(p.date_req, tp.date_h)     AS tanggal_faktur,
                COALESCE(NULLIF(p.reference, ''), NULLIF(tp.reference, ''), t.reference_detail) AS reference,
                CASE
                    WHEN p.id  IS NOT NULL THEN p.total_base
                    WHEN tp.id IS NOT NULL THEN tp.base_nominal
                    ELSE NULL
                END                                 AS total_tagihan,
                COALESCE(p.currency, tp.code_currency) AS currency,
                COALESCE(p.id_jamaah_alhid, tp.id_jamaah_alhid) AS id_jamaah_alhid,
                CASE
                    WHEN p.id  IS NOT NULL THEN jp.full_name
                    WHEN tp.id IS NOT NULL THEN jt.full_name
                    ELSE NULL
                END                                 AS contact_name,
                u.name                              AS dikeluarkan_oleh
            ");

        $list = DB::query()->fromSub($inner, 'x');

        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $list->where(function ($q) use ($like) {
                $q->whereRaw('x.contact_name COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.reference COLLATE utf8mb4_unicode_ci LIKE ?', [$like]);
            });
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = max((int) $request->input('limit', 20), 1);

        $total = (clone $list)->count();

        $rows = $list
            ->orderBy('x.date_transaction')
            ->orderBy('x.payment_id')
            ->forPage($page, $limit)
            ->get();

        // Detail baris untuk halaman ini saja
        $billIds = $rows->where('sumber', 'bill')->pluck('parent_id')->unique()->values()->all();
        $bankIds = $rows->where('sumber', 'bank_trans')->pluck('parent_id')->unique()->values()->all();

        $billDetails = empty($billIds) ? collect() : DB::table('d_bills')
            ->whereIn('bills_parent_id', $billIds)
            ->orderBy('id')
            ->get([
                'id',
                'bills_parent_id as parent_id',
                'item_code',
                'desc as description',
                'qty',
                'unit_price',
                'amount',
                'total_base as amount_base',
            ])
            ->groupBy('parent_id');

        $bankDetails = empty($bankIds) ? collect() : DB::table('transaction_bank_trans_d_s')
            ->whereIn('trans_bank_parent_id', $bankIds)
            ->orderBy('id')
            ->get([
                'id',
                'trans_bank_parent_id as parent_id',
                'item_code',
                'desc as description',
                'qty',
                'unit_price',
                'amount',
                'total_base_nominal as amount_base',
            ])
            ->groupBy('parent_id');

        $rows = $rows->map(function ($r) use ($billDetails, $bankDetails) {
            $r->details = $r->sumber === 'bill'
                ? ($billDetails->get($r->parent_id) ?? collect())->values()
                : ($r->sumber === 'bank_trans'
                    ? ($bankDetails->get($r->parent_id) ?? collect())->values()
                    : collect());

            return $r;
        });

        $paginator = new LengthAwarePaginator($rows->values(), $total, $limit, $page);

        return $this->autoResponse($paginator);
    }


    public function getCashSummaryByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        $byFaktur = $filterWaktu === 'tgl_faktur';
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $base = function () {
            return DB::table('transaction_nominal_bank_accounts as t')
                ->where('t.uuid_bank', self::CASH_BANK_ID)
                ->whereNull('t.trans_transfer_bank_id');
        };

        // Pendapatan (total_base_receive)
        $income = $base();
        if ($byFaktur) {
            $income->join('invoices_all_from_xeros as i', 'i.id', '=', 't.id_parent_invoice')
                ->where('i.issue_date', '>=', $start)
                ->where('i.issue_date', '<', $endExclusive);
        } else {
            $income->where('t.date_transaction', '>=', $start)
                ->where('t.date_transaction', '<', $endExclusive);
        }
        $pendapatan = (float) $income
            ->selectRaw('COALESCE(SUM(COALESCE(t.total_base_receive, 0)), 0) as total')
            ->value('total');

        // Pengeluaran (total_base_spend), selalu menurut date_transaction
        $pengeluaran = (float) $base()
            ->where('t.date_transaction', '>=', $start)
            ->where('t.date_transaction', '<', $endExclusive)
            ->selectRaw('COALESCE(SUM(COALESCE(t.total_base_spend, 0)), 0) as total')
            ->value('total');

        // Belum lunas: invoice yang punya pembayaran cash, masih ada sisa
        $cashFilter = $byFaktur
            ? 'AND i.issue_date >= ? AND i.issue_date < ?'
            : 'AND t.date_transaction >= ? AND t.date_transaction < ?';

        $belumLunas = DB::selectOne("
        WITH cash_inv AS (
            SELECT DISTINCT t.id_parent_invoice AS invoice_id
            FROM transaction_nominal_bank_accounts t
            JOIN invoices_all_from_xeros i ON i.id = t.id_parent_invoice
            WHERE t.uuid_bank = ?
              AND t.trans_transfer_bank_id IS NULL
              AND t.id_fee_overpay IS NULL
              {$cashFilter}
        )
        SELECT COUNT(*) AS cnt, COALESCE(SUM(x.sisa_base), 0) AS sisa_base
        FROM (
            SELECT
                GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) AS sisa,
                GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) * COALESCE(NULLIF(i.nominal_currency, 0), 1) AS sisa_base
            FROM invoices_all_from_xeros i
            JOIN cash_inv c ON c.invoice_id = i.id
            LEFT JOIN (
                SELECT
                    id_parent_invoice,
                    SUM(IF(overpay_id IS NULL, nominal_receive, nominal_spend)) AS paid_total
                FROM transaction_nominal_bank_accounts
                WHERE id_fee_overpay IS NULL
                  AND id_parent_invoice IN (SELECT invoice_id FROM cash_inv)
                GROUP BY id_parent_invoice
            ) p ON p.id_parent_invoice = i.id
            WHERE UPPER(i.status) = 'AUTHORISED'
        ) x
        WHERE x.sisa > 0.01
    ", [self::CASH_BANK_ID, $start, $endExclusive]);

        return response()->json([
            'status' => true,
            'data' => [
                'filter' => [
                    'bank_id' => self::CASH_BANK_ID,
                    'filter_waktu' => $filterWaktu,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
                'total_pendapatan' => $pendapatan,
                'total_pengeluaran' => $pengeluaran,
                'belum_lunas_count' => (int) ($belumLunas->cnt ?? 0),
                'belum_lunas_sisa' => (float) ($belumLunas->sisa_base ?? 0),
            ],
        ]);
    }
    /**
     * Default: bulan berjalan.
     * date_from kosong -> awal bulan dari date_to (atau bulan ini jika date_to kosong).
     * date_to kosong   -> akhir bulan dari date_from.
     */
    private function dateRange(Request $request): array
    {
        $from = $request->filled('date_from')
            ? Carbon::parse($request->input('date_from'))->toDateString()
            : Carbon::parse($request->filled('date_to') ? $request->input('date_to') : Carbon::now())
                ->startOfMonth()->toDateString();

        $to = $request->filled('date_to')
            ? Carbon::parse($request->input('date_to'))->toDateString()
            : Carbon::parse($from)->endOfMonth()->toDateString();

        return [$from, $to];
    }

    // =========================================================
    // PEMBAYARAN (closing / pelunasan)
    // =========================================================

    /**
     * Pembayaran invoice COA tiket.
     * pay_no / paid_after dihitung atas SEMUA pembayaran invoice (filter tanggal
     * dipasang di luar), jadi klasifikasi dp / pelunasan tetap benar di kedua mode.
     */
    private function getPaymentRows(int $coaId, string $dateFrom, string $dateTo, string $dateType): array
    {
        // whitelist kolom (bukan input user)
        $dateColumn = $dateType === 'issue_date' ? 'x.issue_date' : 'x.date_transaction';

        $sql = "
        SELECT x.*
        FROM (
            SELECT
                t.id                 AS payment_id,
                t.id_parent_invoice  AS invoice_id,
                t.date_transaction,
                t.reference_detail,
                t.uuid_bank,
                t.overpay_id,
                IF(t.overpay_id IS NULL, t.nominal_receive, t.nominal_spend) AS amount,
                IF(t.overpay_id IS NULL,
                    COALESCE(t.total_base_receive, t.nominal_receive),
                    COALESCE(t.total_base_spend, t.nominal_spend)) AS amount_base,
                ROW_NUMBER() OVER (
                    PARTITION BY t.id_parent_invoice
                    ORDER BY t.date_transaction, t.id
                ) AS pay_no,
                SUM(IF(t.overpay_id IS NULL, t.nominal_receive, t.nominal_spend)) OVER (
                    PARTITION BY t.id_parent_invoice
                    ORDER BY t.date_transaction, t.id
                ) AS paid_after,
                i.invoice_number,
                i.invoice_total,
                i.contact_name,
                i.code_curr,
                i.status AS invoice_status,
                i.issue_date,
                d.coa_amount,
                d.other_lines
            FROM transaction_nominal_bank_accounts t
            JOIN invoices_all_from_xeros i ON i.id = t.id_parent_invoice
            JOIN (
                SELECT
                    parent_inv_id,
                    SUM(IF(coa_id = ?, total_amount_each_row, 0)) AS coa_amount,
                    SUM(IF(coa_id = ?, 0, 1))                     AS other_lines
                FROM item_detail_invoices
                GROUP BY parent_inv_id
                HAVING SUM(coa_id = ?) > 0
            ) d ON d.parent_inv_id = t.id_parent_invoice
            WHERE t.id_fee_overpay IS NULL
        ) x
        WHERE DATE({$dateColumn}) BETWEEN ? AND ?
        ORDER BY x.date_transaction, x.payment_id
    ";

        return DB::select($sql, [$coaId, $coaId, $coaId, $dateFrom, $dateTo]);
    }

    private function classifyPayment($r)
    {
        $eps = 0.01;
        $total = (float) $r->invoice_total;
        $paidAfter = (float) $r->paid_after;
        $paidBefore = $paidAfter - (float) $r->amount;

        $lunasNow = $total > 0 && $paidAfter >= $total - $eps && $paidBefore < $total - $eps;
        $isFirst = (int) $r->pay_no === 1;

        if ($isFirst && $lunasNow) {
            $kind = 'lunas_langsung';
        } elseif ($isFirst) {
            $kind = 'dp';
        } elseif ($lunasNow) {
            $kind = 'pelunasan';
        } else {
            $kind = 'cicilan';
        }

        $r->kind = $kind;
        $r->sisa = max($total - $paidAfter, 0);
        $r->via_overpay = !is_null($r->overpay_id);
        $r->mixed = (int) $r->other_lines > 0;

        return $r;
    }

    // =========================================================
    // SEGERA (invoice AUTHORISED yang masih ada sisa)
    //   payment    : due_date di rentang (atau <= date_to jika include_overdue)
    //   issue_date : issue_date di rentang
    // =========================================================
    private function getDueUnpaid(int $coaId, string $dateFrom, string $dateTo, string $dateType, bool $includeOverdue): array
    {
        if ($dateType === 'issue_date') {
            $dateSql = 'DATE(i.issue_date) BETWEEN ? AND ?';
            $dateBindings = [$dateFrom, $dateTo];
        } elseif ($includeOverdue) {
            $dateSql = 'DATE(i.due_date) <= ?';
            $dateBindings = [$dateTo];
        } else {
            $dateSql = 'DATE(i.due_date) BETWEEN ? AND ?';
            $dateBindings = [$dateFrom, $dateTo];
        }

        $sql = "
        SELECT x.*
        FROM (
            SELECT
                i.id AS invoice_id,
                i.invoice_number,
                i.contact_name,
                i.issue_date,
                i.due_date,
                i.invoice_total,
                i.code_curr,
                i.status AS invoice_status,
                d.coa_amount,
                d.other_lines,
                COALESCE(p.paid_total, 0) AS paid_total,
                GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) AS sisa,
                GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) * COALESCE(NULLIF(i.nominal_currency, 0), 1) AS sisa_base,
                GREATEST(DATEDIFF(CURDATE(), DATE(i.due_date)), 0) AS overdue_days
            FROM invoices_all_from_xeros i
            JOIN (
                SELECT
                    parent_inv_id,
                    SUM(IF(coa_id = ?, total_amount_each_row, 0)) AS coa_amount,
                    SUM(IF(coa_id = ?, 0, 1))                     AS other_lines
                FROM item_detail_invoices
                GROUP BY parent_inv_id
                HAVING SUM(coa_id = ?) > 0
            ) d ON d.parent_inv_id = i.id
            LEFT JOIN (
                SELECT
                    id_parent_invoice,
                    SUM(IF(overpay_id IS NULL, nominal_receive, nominal_spend)) AS paid_total
                FROM transaction_nominal_bank_accounts
                WHERE id_parent_invoice IS NOT NULL
                  AND id_fee_overpay IS NULL
                  AND id_parent_invoice IN (SELECT parent_inv_id FROM item_detail_invoices WHERE coa_id = ?)
                GROUP BY id_parent_invoice
            ) p ON p.id_parent_invoice = i.id
            WHERE UPPER(i.status) = 'AUTHORISED'
              AND {$dateSql}
        ) x
        WHERE x.sisa > 0.01
        ORDER BY x.due_date, x.invoice_number
    ";

        return DB::select($sql, array_merge([$coaId, $coaId, $coaId, $coaId], $dateBindings));
    }


    public function getCoaTransDetailByDateType(Request $request, $coaCode = null)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1',
            'kolom_name' => 'nullable|string',
            'keyword' => 'nullable|string',
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur',
            //'date_type' => 'nullable|in:payment,issue_date',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'status' => 'nullable|in:closing,pelunasan,segera,all',
            'include_overdue' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $code = (string) ($request->input('coa_code') ?: ($coaCode ?: self::DEFAULT_COA_CODE));
        if (!isset($this->labaCoaMap[$code])) {
            return $this->error(
                'coa_code tidak didukung. Pilihan: ' . implode(', ', array_keys($this->labaCoaMap)),
                422
            );
        }

        $coa = DB::table('coas')->where('code', $code)->first(['id', 'code']);
        if (!$coa) {
            return $this->error('COA tidak ditemukan', 404);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        $dateType = $filterWaktu === 'tgl_faktur' ? 'issue_date' : 'payment';
        // $dateType = $request->input('date_type', 'payment');
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $data = $this->buildTransRows(
            (int) $coa->id,
            $dateFrom,
            $dateTo,
            $request->input('status', 'all'),
            $dateType,
            $dateType === 'payment' && $request->boolean('include_overdue')
        );

        if ($request->filled('keyword')) {
            $kw = $request->input('keyword');
            $data = $data->filter(function ($r) use ($kw) {
                return mb_stripos((string) $r->invoice_number, $kw) !== false
                    || mb_stripos((string) $r->contact_name, $kw) !== false;
            });
        }

        $data = $data->values();
        $page = max((int) $request->input('page', 1), 1);
        $limit = max((int) $request->input('limit', 20), 1);

        $paginator = new LengthAwarePaginator(
            $data->forPage($page, $limit)->values(),
            $data->count(),
            $limit,
            $page
        );

        return $this->autoResponse($paginator);
    }

    private function buildTransRows(int $coaId, string $dateFrom, string $dateTo, string $status, string $dateType, bool $includeOverdue)
    {
        $result = collect();

        if (in_array($status, ['closing', 'pelunasan', 'all'], true)) {
            $payments = collect($this->getPaymentRows($coaId, $dateFrom, $dateTo, $dateType))
                ->map(fn($r) => $this->classifyPayment($r));

            if ($status !== 'pelunasan') {
                $result = $result->merge($payments->whereIn('kind', ['dp', 'lunas_langsung'])->values());
            }
            if ($status !== 'closing') {
                $result = $result->merge($payments->where('kind', 'pelunasan')->values());
            }
        }

        if (in_array($status, ['segera', 'all'], true)) {
            $due = collect($this->getDueUnpaid($coaId, $dateFrom, $dateTo, $dateType, $includeOverdue))
                ->map(function ($r) {
                    $r->kind = 'segera';
                    $r->wa_number = $this->normalizeWaNumber($r->phone_number ?? null);
                    unset($r->phone_number);
                    return $r;
                });
            $result = $result->merge($due->values());
        }

        return $result->values();
    }

    // =========================================================
    // LABA BERSIH
    //   payment    : transaksi dengan date_transaction di rentang (sama seperti controller lama)
    //   issue_date : pendapatan = baris invoice yang issue_date-nya di rentang;
    //                HPP        = baris HPP dengan date_transaction di rentang
    // =========================================================
    private function buildNetProfit($coa, string $dateFrom, string $dateTo, string $dateType): array
    {
        $coaId = (int) $coa->id;
        $coaCode = (string) data_get($coa, 'code');
        $hppMap = $this->labaCoaMap[$coaCode] ?? [];

        if (empty($hppMap)) {
            return [
                'mapping_ok' => false,
                'pesan' => 'Mapping COA HPP untuk ' . $coaCode . ' belum diatur (lihat $labaCoaMap di controller).',
            ];
        }

        $start = Carbon::parse($dateFrom)->startOfDay();
        $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay();

        $rows = $this->queryCoaDaily($coaId, $hppMap, $start, $endExclusive, $dateType);
        $qty = $this->queryRevenueQtyDaily($coaId, $start, $endExclusive, $dateType);

        $result = $this->aggregateNetProfit($rows, $qty);

        return array_merge([
            'mapping_ok' => true,
            'scope_label' => 'COA ' . $coaCode . ' dikurangi ' . implode(', ', array_map('strval', $hppMap)),
        ], $result);
    }

    // Subquery: uuid_detail baris invoice yang issue_date-nya di rentang
    private function invoiceDetailIdsByIssueDate($start, $endExclusive)
    {
        return function ($s) use ($start, $endExclusive) {
            $s->select('idi.uuid_detail_inv')
                ->from('item_detail_invoices as idi')
                ->join('invoices_all_from_xeros as inv', 'inv.id', '=', 'idi.parent_inv_id')
                ->where('inv.issue_date', '>=', $start->toDateTimeString())
                ->where('inv.issue_date', '<', $endExclusive->toDateTimeString());
        };
    }

    private function queryCoaDaily(int $coaId, array $hppMap, $start, $endExclusive, string $dateType = 'payment'): array
    {
        $hppIds = array_map('intval', array_filter($hppMap, 'is_int'));
        $hppLikes = array_map([$this, 'wildcardToLike'], array_values(array_filter($hppMap, 'is_string')));
        $byIssue = $dateType === 'issue_date';

        $startStr = $start->toDateTimeString();
        $endStr = $endExclusive->toDateTimeString();

        $hppFilter = function ($n) use ($hppIds, $hppLikes) {
            if ($hppIds) {
                $n->orWhereIn('c.id', $hppIds);
            }
            foreach ($hppLikes as $like) {
                $n->orWhereRaw('LOWER(c.name) LIKE ?', [$like]);
            }
        };

        // SELECT + GROUP BY yang sama untuk semua query
        $applySelect = function ($q) {
            return $q->selectRaw("
                c.id           as coa_id,
                c.name         as coa_name,
                c.account_type as account_type,
                DATE(t.date_transaction) as d,
                SUM(
                    CASE
                        WHEN c.account_type IN ('REVENUE', 'OTHERINCOME')
                            THEN CASE WHEN t.is_speend = 0 THEN t.base_nominal ELSE -t.base_nominal END
                        ELSE CASE WHEN t.is_speend = 1 THEN t.base_nominal ELSE -t.base_nominal END
                    END
                ) as total
            ")
                ->groupBy('c.id', 'c.name', 'c.account_type', DB::raw('DATE(t.date_transaction)'));
        };

        if ($byIssue) {
            // Cabang A: revenue COA ini, dibatasi invoice berdasarkan issue_date
            $revenue = DB::table('transaction_all_coas as t')
                ->join('coas as c', 'c.id', '=', 't.uuid_coa')
                ->where('c.id', $coaId)
                ->where('c.account_type', 'REVENUE')
                ->whereIn('t.uuid_detail', $this->invoiceDetailIdsByIssueDate($start, $endExclusive));
            $applySelect($revenue);

            // Cabang B: HPP, dibatasi date_transaction
            // (HPP bisa terklasifikasi Cost of Sales atau Expense, dua-duanya pengurang)
            $hpp = DB::table('transaction_all_coas as t')
                ->join('coas as c', 'c.id', '=', 't.uuid_coa')
                ->whereIn('c.account_type', ['DIRECTCOSTS', 'EXPENSE'])
                ->where($hppFilter)
                ->where('t.date_transaction', '>=', $startStr)
                ->where('t.date_transaction', '<', $endStr);
            $applySelect($hpp);

            // Tidak ada tumpang tindih: cabang A bertipe REVENUE, cabang B DIRECTCOSTS/EXPENSE
            return $revenue->unionAll($hpp)->get()->all();
        }

        // Mode payment: tetap satu query seperti sebelumnya
        $query = DB::table('transaction_all_coas as t')
            ->join('coas as c', 'c.id', '=', 't.uuid_coa')
            ->where(function ($w) use ($coaId, $hppFilter) {
                $w->where(function ($r) use ($coaId) {
                    $r->where('c.id', $coaId)->where('c.account_type', 'REVENUE');
                })->orWhere(function ($h) use ($hppFilter) {
                    $h->whereIn('c.account_type', ['DIRECTCOSTS', 'EXPENSE'])
                        ->where($hppFilter);
                });
            })
            ->where('t.date_transaction', '>=', $startStr)
            ->where('t.date_transaction', '<', $endStr);

        return $applySelect($query)->get()->all();
    }

    private function paketWhereSql(string $t = 't'): string
    {

        return "(({$t}.item_id_for_payment IS NOT NULL AND kp.id IS NOT NULL)

                 OR ({$t}.item_id_for_payment IS NULL AND vi.parent_inv_id IS NOT NULL))";
    }

    private function bankNameMap(array $ids)
    {
        $cols = Schema::getColumnListing('bank_xeros');
        $nameCol = collect(['name', 'bank_name', 'nama_bank', 'account_name', 'nama'])
            ->first(fn($c) => in_array($c, $cols, true));

        return $nameCol
            ? DB::table('bank_xeros')->whereIn('id', $ids)->pluck($nameCol, 'id')
            : collect();
    }

    private function queryRevenueQtyDaily(int $coaId, $start, $endExclusive, string $dateType = 'payment'): array
    {
        $byIssue = $dateType === 'issue_date';

        $makeRevenueRows = function () use ($coaId, $start, $endExclusive, $byIssue) {
            $q = DB::table('transaction_all_coas as t')->where('t.uuid_coa', $coaId);

            if ($byIssue) {
                $q->whereIn('t.uuid_detail', $this->invoiceDetailIdsByIssueDate($start, $endExclusive));
            } else {
                $q->where('t.date_transaction', '>=', $start->toDateTimeString())
                    ->where('t.date_transaction', '<', $endExclusive->toDateTimeString());
            }

            return $q->selectRaw('t.uuid_detail, t.is_speend, MIN(DATE(t.date_transaction)) as d')
                ->groupBy('t.uuid_detail', 't.is_speend');
        };

        $out = [];
        foreach ([
            ['item_detail_invoices', 'uuid_detail_inv'],
            ['transaction_bank_trans_d_s', 'uuid_detail_trans_bank'],
        ] as $src) {
            $rows = DB::query()
                ->fromSub($makeRevenueRows(), 'r')
                ->join($src[0] . ' as q', 'q.' . $src[1], '=', 'r.uuid_detail')
                ->selectRaw('r.d, SUM(CASE WHEN r.is_speend = 0 THEN q.qty ELSE -q.qty END) as qty')
                ->groupBy('r.d')
                ->get();

            foreach ($rows as $x) {
                $out[$x->d] = ($out[$x->d] ?? 0.0) + (float) $x->qty;
            }
        }

        return $out;
    }

    // 'HPP TIKET*' -> 'hpp tiket%' (untuk LOWER(c.name) LIKE ?)
    private function wildcardToLike(string $pattern): string
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($pattern));

        return str_replace('*', '%', $escaped);
    }

    private function aggregateNetProfit(array $rows, array $qty): array
    {
        $days = [];   // d => [rev, hpp]
        $coas = [];

        foreach ($rows as $r) {
            $isRev = $r->account_type === 'REVENUE';
            $t = (float) $r->total;
            $d = (string) $r->d;

            $days[$d] = $days[$d] ?? ['rev' => 0.0, 'hpp' => 0.0];
            $days[$d][$isRev ? 'rev' : 'hpp'] += $t;

            $k = $r->coa_id;
            if (!isset($coas[$k])) {
                $coas[$k] = [
                    'order' => $isRev ? 1 : 2,
                    'coa_id' => $r->coa_id,
                    'name' => $r->coa_name,
                    'type' => $isRev ? 'Pendapatan' : 'HPP',
                    'amount' => 0.0,
                    'selected' => $isRev,
                ];
            }
            $coas[$k]['amount'] += $isRev ? $t : -$t;
        }

        foreach ($qty as $d => $q) {
            $days[$d] = $days[$d] ?? ['rev' => 0.0, 'hpp' => 0.0];
        }
        ksort($days);

        $add = function (array &$bucket, string $key, array $meta, float $rev, float $hpp, float $q) {
            if (!isset($bucket[$key])) {
                $bucket[$key] = $meta + ['periode' => $key, 'pendapatan' => 0.0, 'hpp' => 0.0, 'pax' => 0.0];
            }
            $bucket[$key]['pendapatan'] += $rev;
            $bucket[$key]['hpp'] += $hpp;
            $bucket[$key]['pax'] += $q;
        };

        $weeks = [];
        $months = [];
        $rev = $hpp = $pax = 0.0;

        foreach ($days as $d => $v) {
            $q = (float) ($qty[$d] ?? 0);
            $dt = new \DateTimeImmutable($d);
            $ws = $dt->modify('monday this week');

            $rev += $v['rev'];
            $hpp += $v['hpp'];
            $pax += $q;

            $add(
                $weeks,
                $dt->format('o-\WW'),
                ['awal' => $ws->format('Y-m-d'), 'akhir' => $ws->modify('+6 days')->format('Y-m-d')],
                $v['rev'],
                $v['hpp'],
                $q
            );
            $add($months, $dt->format('Y-m'), [], $v['rev'], $v['hpp'], $q);
        }

        $finish = function (array $bucket) {
            return array_values(array_map(function ($b) {
                $b['laba'] = $b['pendapatan'] - $b['hpp'];
                $b['per_orang'] = $b['pax'] > 0 ? round($b['laba'] / $b['pax'], 2) : 0;
                $b['pax'] = (int) round($b['pax']);
                return $b;
            }, $bucket));
        };

        usort($coas, function ($a, $b) {
            return [$a['order'], mb_strtolower($a['name'])] <=> [$b['order'], mb_strtolower($b['name'])];
        });

        $laba = $rev - $hpp;

        return [
            'pendapatan' => $rev,
            'hpp' => $hpp,
            'laba' => $laba,
            'pax' => (int) round($pax),
            'per_orang' => $pax > 0 ? round($laba / $pax, 2) : 0,
            'per_minggu' => $finish($weeks),
            'per_bulan' => $finish($months),
            'per_coa' => array_values($coas),
        ];
    }

}