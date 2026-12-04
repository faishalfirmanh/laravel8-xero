<?php

namespace App\Http\Controllers\Report\OpenPublic; // sesuaikan namespace / folder controller Anda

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

class RetailApiController extends Controller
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


}