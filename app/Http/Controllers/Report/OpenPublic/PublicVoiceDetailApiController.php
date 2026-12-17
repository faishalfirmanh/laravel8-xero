<?php

namespace App\Http\Controllers\Report\OpenPublic;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Report\PublicApiController;
use App\Models\Alhidayah\DataJamaahAlhidayah;
use App\Models\GoHalal\PaketUmroh;
use App\Models\GoHalal\PaketUmrohJamaah;
use App\Traits\ApiResponse;
use App\Traits\PaymentReportHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class PublicVoiceDetailApiController extends Controller
{
    use ApiResponse, PaymentReportHelper;

    private const TRANSFER_BANK_IDS = ['30', '21', '102', '33', '22', '24', '29', '27', '28', '25', '23'];
    private const CASH_BANK_ID = 20;
    private const COA_FEE_AGEN = '6023';

    private function nowWib(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    private function resolvePeriodDates(Request $request): array
    {
        $now = $this->nowWib();
        $today = $now->toDateString();
        $period = strtolower(trim((string) $request->input('period', '')));

        if ($period === 'today' || $period === 'hari_ini') {
            return [$today, $today, 'today', 'Hari Ini (' . $this->formatIndoDate($now) . ')'];
        }
        if ($period === 'yesterday' || $period === 'kemarin') {
            $y = $now->copy()->subDay();
            return [$y->toDateString(), $y->toDateString(), 'yesterday', 'Kemarin (' . $this->formatIndoDate($y) . ')'];
        }
        if ($period === 'this_month' || $period === 'bulan_ini') {
            $from = $now->copy()->startOfMonth()->toDateString();
            return [$from, $today, 'this_month', 'Rekap Bulan Ini (' . $this->formatIndoMonthYear($now) . ')'];
        }
        if ($period === 'last_month' || $period === 'bulan_lalu') {
            $lm = $now->copy()->subMonthNoOverflow();
            return [
                $lm->copy()->startOfMonth()->toDateString(),
                $lm->copy()->endOfMonth()->toDateString(),
                'last_month',
                'Rekap Bulan Lalu (' . $this->formatIndoMonthYear($lm) . ')',
            ];
        }
        if ($period === 'this_year' || $period === 'tahun_ini') {
            $from = $now->copy()->startOfYear()->toDateString();
            return [$from, $today, 'this_year', 'Rekap Tahun Ini (' . $now->year . ')'];
        }
        if ($period === 'last_year' || $period === 'tahun_lalu') {
            $ly = $now->copy()->subYear();
            return [
                $ly->copy()->startOfYear()->toDateString(),
                $ly->copy()->endOfYear()->toDateString(),
                'last_year',
                'Rekap Tahun Lalu (' . $ly->year . ')',
            ];
        }

        if ($request->filled('date_from') || $request->filled('date_to')) {
            $from = $request->filled('date_from')
                ? Carbon::parse($request->input('date_from'))->toDateString()
                : Carbon::parse($request->input('date_to'))->toDateString();
            $to = $request->filled('date_to')
                ? Carbon::parse($request->input('date_to'))->toDateString()
                : $from;
            if ($to < $from) {
                $tmp = $from;
                $from = $to;
                $to = $tmp;
            }
            $label = ($from === $to)
                ? 'Tanggal ' . $this->formatIndoDate(Carbon::parse($from))
                : 'Periode ' . $this->formatIndoDate(Carbon::parse($from)) . ' s/d ' . $this->formatIndoDate(Carbon::parse($to));
            return [$from, $to, 'custom', $label];
        }

        $from = $now->copy()->startOfMonth()->toDateString();
        return [$from, $today, 'this_month', 'Rekap Bulan Ini (' . $this->formatIndoMonthYear($now) . ')'];
    }

    private function formatIndoDate(Carbon $d): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $d->day . ' ' . ($months[(int) $d->month] ?? $d->month) . ' ' . $d->year;
    }

    private function formatIndoDayName(Carbon $d): string
    {
        $days = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];
        return $days[(int) $d->dayOfWeek] ?? '';
    }

    private function formatIndoMonthYear(Carbon $d): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return ($months[(int) $d->month] ?? $d->month) . ' ' . $d->year;
    }

    private function bankNameMap(array $ids)
    {
        $cols = Schema::getColumnListing('bank_xeros');
        $nameCol = null;
        foreach (['name', 'bank_name', 'nama_bank', 'account_name', 'nama'] as $c) {
            if (in_array($c, $cols, true)) {
                $nameCol = $c;
                break;
            }
        }
        if (!$nameCol) {
            return collect();
        }
        return DB::table('bank_xeros')->whereIn('id', $ids)->pluck($nameCol, 'id');
    }

    /**
     * 1. TAB 3 (RETAIL CASH) - Detail Pemasukan Kasir Tunai (Bank ID 20)
     * GET /api/public/cash/list-in
     */
    public function getCashIncomeListByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'keyword' => 'nullable|string',
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        [$dateFrom, $dateTo] = $this->resolvePeriodDates($request);
        $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $paketSub = "
            SELECT d.parent_inv_id,
                   SUBSTRING_INDEX(GROUP_CONCAT(k.nama_paket ORDER BY k.departure_date, k.id SEPARATOR '||'), '||', 1) AS nama_pick
            FROM item_detail_invoices d
            JOIN items_paket_all_from_xeros k ON k.id = d.item_id
            GROUP BY d.parent_inv_id
        ";

        $inner = DB::table('transaction_nominal_bank_accounts as t')
            ->leftJoin('invoices_all_from_xeros as i', 'i.id', '=', 't.id_parent_invoice')
            ->leftJoin('data_jamaah_xeros as jc', 'jc.id', '=', 'i.contact_id')
            ->leftJoin('items_paket_all_from_xeros as kp', 'kp.id', '=', 't.item_id_for_payment')
            ->leftJoin(DB::raw("({$paketSub}) as vi"), 'vi.parent_inv_id', '=', 't.id_parent_invoice')
            ->leftJoin('users as u', 'u.id', '=', 't.created_by')
            ->where('t.uuid_bank', self::CASH_BANK_ID)
            ->whereNull('t.trans_transfer_bank_id')
            ->whereRaw('COALESCE(t.total_base_receive, 0) <> 0');

        if ($filterWaktu === 'tgl_faktur') {
            $inner->whereRaw('COALESCE(i.issue_date, t.date_transaction) >= ? AND COALESCE(i.issue_date, t.date_transaction) < ?', [$start, $endExclusive]);
        } else {
            $inner->where('t.date_transaction', '>=', $start)
                ->where('t.date_transaction', '<', $endExclusive);
        }

        $inner->selectRaw("
            t.id                                                       AS payment_id,
            t.date_transaction                                         AS date_transaction,
            COALESCE(t.total_base_receive, 0)                          AS amount_base,
            COALESCE(t.nominal_receive, 0)                             AS amount,
            i.id                                                       AS invoice_id,
            COALESCE(i.invoice_number, '-')                            AS invoice_number,
            COALESCE(jc.full_name, i.contact_name, 'Penerimaan Tunai') AS contact_name,
            i.issue_date                                               AS issue_date,
            i.due_date                                                 AS due_date,
            COALESCE(i.invoice_total, 0)                               AS invoice_total,
            COALESCE(i.invoice_total, 0) * COALESCE(NULLIF(i.nominal_currency, 0), 1) AS total_tagihan,
            COALESCE(i.code_curr, 'IDR')                               AS currency,
            COALESCE(i.status, 'PAID')                                 AS invoice_status,
            COALESCE(kp.nama_paket, vi.nama_pick, 'Umum / Non-Paket')  AS nama_paket,
            COALESCE(t.reference_detail, '')                           AS reference,
            COALESCE(u.name, '-')                                      AS dibuat_oleh
        ");

        $list = DB::query()->fromSub($inner, 'x');
        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $list->where(function ($q) use ($like) {
                $q->whereRaw('x.contact_name COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.invoice_number COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.nama_paket COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.reference COLLATE utf8mb4_unicode_ci LIKE ?', [$like]);
            });
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = min(max((int) $request->input('limit', 20), 1), 100);
        $total = (clone $list)->count();

        $rows = $list
            ->orderByDesc('x.date_transaction')
            ->orderByDesc('x.payment_id')
            ->forPage($page, $limit)
            ->get();

        $paginator = new LengthAwarePaginator($rows->values(), $total, $limit, $page);
        return $this->autoResponse($paginator);
    }

    /**
     * 2. TAB 4 (RETAIL ONLINE) - Detail Pengeluaran Transfer Online (11 Bank Holding)
     * GET /api/public/online/list-out
     */
    public function getTransferExpenseListByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'keyword' => 'nullable|string',
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur,tgl_berangkat',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'bank_id' => 'nullable|in:' . implode(',', self::TRANSFER_BANK_IDS),
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        [$dateFrom, $dateTo] = $this->resolvePeriodDates($request);
        $bankIds = $request->filled('bank_id') ? [(string) $request->input('bank_id')] : self::TRANSFER_BANK_IDS;
        $dateExpr = ($filterWaktu === 'tgl_faktur') ? 'COALESCE(p.date_req, tp.date_h, t.date_transaction)' : 't.date_transaction';

        $inner = DB::table('transaction_nominal_bank_accounts as t')
            ->leftJoin('p_bills as p', 'p.id', '=', 't.id_parent_bill')
            ->leftJoin('transaction_bank_trans_p_s as tp', function ($j) {
                $j->on('tp.id', '=', 't.id_parent_bank')->where('tp.is_spend', '=', 1);
            })
            ->leftJoin('data_jamaah_xeros as jp', 'jp.id', '=', 'p.uuid_from')
            ->leftJoin('data_jamaah_xeros as jt', 'jt.id', '=', 'tp.uuid_to')
            ->leftJoin('users as u', 'u.id', '=', 't.created_by')
            ->whereIn('t.uuid_bank', $bankIds)
            ->whereNull('t.trans_transfer_bank_id')
            ->whereRaw('COALESCE(t.total_base_spend, 0) <> 0')
            ->whereRaw("{$dateExpr} BETWEEN ? AND ?", [$dateFrom, $dateTo])
            ->selectRaw("
                t.id AS payment_id, t.uuid_bank AS bank_id, t.date_transaction AS date_transaction,
                COALESCE(t.total_base_spend, 0) AS amount_base, COALESCE(t.nominal_spend, 0) AS amount,
                CASE WHEN p.id IS NOT NULL THEN 'bill' WHEN tp.id IS NOT NULL THEN 'bank_trans' ELSE 'lainnya' END AS sumber,
                COALESCE(p.id, tp.id) AS parent_id, COALESCE(p.date_req, tp.date_h) AS tanggal_faktur,
                COALESCE(NULLIF(p.reference, ''), NULLIF(tp.reference, ''), t.reference_detail) AS reference,
                CASE WHEN p.id IS NOT NULL THEN p.total_base WHEN tp.id IS NOT NULL THEN tp.base_nominal ELSE NULL END AS total_tagihan,
                COALESCE(p.currency, tp.code_currency, 'IDR') AS currency,
                CASE WHEN p.id IS NOT NULL THEN jp.full_name WHEN tp.id IS NOT NULL THEN jt.full_name ELSE NULL END AS contact_name,
                COALESCE(u.name, '-') AS dikeluarkan_oleh
            ");

        $list = DB::query()->fromSub($inner, 'x');
        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $list->where(function ($q) use ($like) {
                $q->whereRaw('x.reference COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.contact_name COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.dikeluarkan_oleh COLLATE utf8mb4_unicode_ci LIKE ?', [$like]);
            });
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = min(max((int) $request->input('limit', 20), 1), 100);
        $total = (clone $list)->count();
        $bankNames = $this->bankNameMap(self::TRANSFER_BANK_IDS);

        $rows = $list->orderByDesc('x.date_transaction')->orderByDesc('x.payment_id')->forPage($page, $limit)->get();
        $billIds = $rows->where('sumber', 'bill')->pluck('parent_id')->unique()->values()->all();
        $bankParentIds = $rows->where('sumber', 'bank_trans')->pluck('parent_id')->unique()->values()->all();

        $billDetails = empty($billIds) ? collect() : DB::table('d_bills')
            ->whereIn('bills_parent_id', $billIds)->orderBy('id')
            ->get(['id', 'bills_parent_id as parent_id', 'item_code', 'desc as description', 'qty', 'unit_price', 'amount', 'total_base as amount_base'])
            ->groupBy('parent_id');

        $bankDetails = empty($bankParentIds) ? collect() : DB::table('transaction_bank_trans_d_s')
            ->whereIn('trans_bank_parent_id', $bankParentIds)->orderBy('id')
            ->get(['id', 'trans_bank_parent_id as parent_id', 'item_code', 'desc as description', 'qty', 'unit_price', 'amount', 'total_base_nominal as amount_base'])
            ->groupBy('parent_id');

        $rows = $rows->map(function ($r) use ($bankNames, $billDetails, $bankDetails) {
            $r->bank_name = $bankNames->get($r->bank_id) ?: ('Bank #' . $r->bank_id);
            if ($r->sumber === 'bill') {
                $r->details = ($billDetails->get($r->parent_id) ?? collect())->values();
            } elseif ($r->sumber === 'bank_trans') {
                $r->details = ($bankDetails->get($r->parent_id) ?? collect())->values();
            } else {
                $r->details = collect();
            }
            return $r;
        });

        return $this->autoResponse(new LengthAwarePaginator($rows->values(), $total, $limit, $page));
    }

    /**
     * 3. TAB 4 (RETAIL ONLINE) - Detail Piutang Belum Lunas Transfer Online
     * GET /api/public/online/list-bill
     */
    public function getTransferUnpaidListByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'keyword' => 'nullable|string',
            'filter_waktu' => 'nullable|in:tgl_bayar,tgl_faktur,tgl_berangkat',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'bank_id' => 'nullable|in:' . implode(',', self::TRANSFER_BANK_IDS),
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        [$dateFrom, $dateTo] = $this->resolvePeriodDates($request);
        $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $bankIds = $request->filled('bank_id') ? [(string) $request->input('bank_id')] : self::TRANSFER_BANK_IDS;
        $in = implode(',', array_fill(0, count($bankIds), '?'));
        $bindings = $bankIds;
        if ($filterWaktu === 'tgl_faktur') {
            $dateFilter = 'AND i.issue_date >= ? AND i.issue_date < ?';
        } else {
            $dateFilter = 'AND t.date_transaction >= ? AND t.date_transaction < ?';
        }
        $bindings[] = $start;
        $bindings[] = $endExclusive;

        $keywordSql = '';
        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $keywordSql = 'AND (x.invoice_number COLLATE utf8mb4_unicode_ci LIKE ? OR x.contact_name COLLATE utf8mb4_unicode_ci LIKE ? OR x.nama_paket COLLATE utf8mb4_unicode_ci LIKE ?)';
            $bindings[] = $like;
            $bindings[] = $like;
            $bindings[] = $like;
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = min(max((int) $request->input('limit', 20), 1), 100);
        $offset = ($page - 1) * $limit;

        $cte = "WITH bank_inv AS (
            SELECT t.id_parent_invoice AS invoice_id, MAX(t.uuid_bank) AS bank_id,
                   SUM(COALESCE(t.total_base_receive, 0)) AS transfer_paid_base,
                   COUNT(*) AS transfer_payment_count, MAX(t.date_transaction) AS last_transfer_date
            FROM transaction_nominal_bank_accounts t
            JOIN invoices_all_from_xeros i ON i.id = t.id_parent_invoice
            WHERE t.uuid_bank IN ({$in}) AND t.trans_transfer_bank_id IS NULL AND t.id_fee_overpay IS NULL {$dateFilter}
            GROUP BY t.id_parent_invoice
        )";

        $inner = "SELECT i.id AS invoice_id, i.invoice_number, b.bank_id, COALESCE(j.full_name, i.contact_name) AS contact_name,
            i.issue_date, i.due_date, i.invoice_total, i.code_curr, i.status AS invoice_status,
            b.transfer_paid_base, b.transfer_payment_count, b.last_transfer_date,
            COALESCE(pk.nama_paket, 'Umum / Non-Paket') AS nama_paket, COALESCE(p.paid_total, 0) AS paid_total,
            GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) AS sisa,
            GREATEST(i.invoice_total - COALESCE(p.paid_total, 0), 0) * COALESCE(NULLIF(i.nominal_currency, 0), 1) AS sisa_base,
            GREATEST(DATEDIFF(CURDATE(), DATE(i.due_date)), 0) AS overdue_days, j.phone_number
        FROM invoices_all_from_xeros i
        JOIN bank_inv b ON b.invoice_id = i.id
        LEFT JOIN data_jamaah_xeros j ON j.id = i.contact_id
        LEFT JOIN (
            SELECT d.parent_inv_id, SUBSTRING_INDEX(GROUP_CONCAT(k.nama_paket ORDER BY k.departure_date, k.id SEPARATOR '||'), '||', 1) AS nama_paket
            FROM item_detail_invoices d JOIN items_paket_all_from_xeros k ON k.id = d.item_id GROUP BY d.parent_inv_id
        ) pk ON pk.parent_inv_id = i.id
        LEFT JOIN (
            SELECT id_parent_invoice, SUM(IF(overpay_id IS NULL, nominal_receive, nominal_spend)) AS paid_total
            FROM transaction_nominal_bank_accounts WHERE id_fee_overpay IS NULL AND id_parent_invoice IN (SELECT invoice_id FROM bank_inv)
            GROUP BY id_parent_invoice
        ) p ON p.id_parent_invoice = i.id
        WHERE UPPER(i.status) = 'AUTHORISED'";

        $total = (int) (DB::selectOne("{$cte} SELECT COUNT(*) AS cnt FROM ({$inner}) x WHERE x.sisa > 0.01 {$keywordSql}", $bindings)->cnt ?? 0);
        $bankNames = $this->bankNameMap(self::TRANSFER_BANK_IDS);

        $rows = collect(DB::select(
            "{$cte} SELECT x.* FROM ({$inner}) x WHERE x.sisa > 0.01 {$keywordSql} ORDER BY x.due_date ASC, x.invoice_number ASC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $bindings
        ))->map(function ($r) use ($bankNames) {
            $r->bank_name = $bankNames->get($r->bank_id) ?: ('Bank #' . $r->bank_id);
            $r->wa_number = $this->normalizeWaNumber($r->phone_number ?? null);
            unset($r->phone_number);
            return $r;
        });

        return $this->autoResponse(new LengthAwarePaginator($rows->values(), $total, $limit, $page));
    }

    /**
     * 4. TAB 5 (PAKET AGEN) - Detail Komisi / Fee Agen (COA 6023)
     * GET /api/public/agen/list-fee
     */
    public function getAgentFeeListByDateType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'keyword' => 'nullable|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        [$dateFrom, $dateTo] = $this->resolvePeriodDates($request);
        $from = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $toExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $coa = DB::table('coas')->where('code', self::COA_FEE_AGEN)->first(['id', 'code', 'name']);
        if (!$coa) {
            return $this->error('COA ' . self::COA_FEE_AGEN . ' tidak ditemukan', 404);
        }

        $q = DB::table('transaction_all_coas as tc')
            ->leftJoin('item_detail_invoices as idi', 'idi.uuid_detail_inv', '=', 'tc.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'idi.parent_inv_id')
            ->leftJoin('items_paket_all_from_xeros as ip', 'ip.id', '=', 'idi.item_id')
            ->where('tc.uuid_coa', $coa->id)
            ->where('tc.date_transaction', '>=', $from)
            ->where('tc.date_transaction', '<', $toExclusive)
            ->selectRaw("
                tc.id AS id, tc.date_transaction AS date_transaction,
                tc.nominal AS nominal, tc.base_nominal AS base_nominal,
                COALESCE(tc.code_curr, 'IDR') AS code_curr, COALESCE(tc.reference, '') AS reference,
                inv.id AS invoice_id, COALESCE(inv.invoice_number, '-') AS invoice_number,
                COALESCE(inv.contact_name, '-') AS contact_name, COALESCE(ip.nama_paket, idi.desc, '-') AS nama_paket
            ");

        $wrapped = DB::query()->fromSub($q, 'x');
        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $wrapped->where(function ($w) use ($like) {
                $w->whereRaw('x.contact_name COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.invoice_number COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.nama_paket COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.reference COLLATE utf8mb4_unicode_ci LIKE ?', [$like]);
            });
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = min(max((int) $request->input('limit', 20), 1), 100);
        $total = (clone $wrapped)->count();

        $rows = $wrapped->orderByDesc('x.date_transaction')->orderByDesc('x.id')->forPage($page, $limit)->get()
            ->map(function ($r) use ($coa) {
                $r->coa_code = $coa->code;
                $r->coa_name = $coa->name;
                $parts = array_values(array_filter(array_map('trim', explode('/', (string) $r->nama_paket))));
                $r->nama_mitra_agent = count($parts) > 1 ? end($parts) : $r->contact_name;
                return $r;
            });

        return $this->autoResponse(new LengthAwarePaginator($rows->values(), $total, $limit, $page));
    }

    /**
     * 5. TAB 6 (BEBAN COA KLOTER) - Detail Transaksi Pembentuk COA Kloter
     * GET /api/public/kloter/detail
     */
    public function getKloterCoaDetail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uuid_tracking_category' => 'nullable|string|max:100',
            'coa_id' => 'nullable|integer',
            'coa_code' => 'nullable|string|max:30',
            'account_type' => 'nullable|in:REVENUE,DIRECTCOSTS,OTHERINCOME,EXPENSE',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'keyword' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $uuidTrack = trim((string) $request->input('uuid_tracking_category', ''));
        $hasDates = $request->filled('date_from') || $request->filled('date_to');
        $dateFrom = null;
        $dateTo = null;
        if ($hasDates || $uuidTrack === '') {
            [$dateFrom, $dateTo] = $this->resolvePeriodDates($request);
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = min(max((int) $request->input('limit', 20), 1), 100);

        // Fast path tanpa keyword: paginate di transaction_all_coas dulu, lalu JOIN detail pada 1 halaman saja (<300ms untuk 1 tahun penuh)
        if (!$request->filled('keyword')) {
            $baseQ = DB::table('transaction_all_coas as t')
                ->join('coas as c', 'c.id', '=', 't.uuid_coa')
                ->whereIn('c.account_type', ['REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE']);

            if ($uuidTrack !== '') {
                $u1 = DB::table('item_detail_invoices')->select('uuid_detail_inv as uuid_detail')->where('paket_tracking_uuid', $uuidTrack);
                $u2 = DB::table('d_bills')->select('uuid_detail')->where('paket_tracking_uuid', $uuidTrack);
                $u3 = DB::table('transaction_bank_trans_d_s')->select('uuid_detail_trans_bank as uuid_detail')->where('paket_tracking_uuid', $uuidTrack);
                $baseQ->joinSub($u1->union($u2)->union($u3), 'f', 'f.uuid_detail', '=', 't.uuid_detail');
            }
            if ($dateFrom !== null && $dateTo !== null) {
                $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
                $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();
                $baseQ->where('t.date_transaction', '>=', $start)->where('t.date_transaction', '<', $endExclusive);
            }
            if ($request->filled('coa_id')) $baseQ->where('c.id', (int) $request->input('coa_id'));
            if ($request->filled('coa_code')) $baseQ->where('c.code', trim((string) $request->input('coa_code')));
            if ($request->filled('account_type')) $baseQ->where('c.account_type', $request->input('account_type'));

            $total = (clone $baseQ)->count();
            $pageIds = (clone $baseQ)->orderByDesc('t.date_transaction')->orderByDesc('t.id')->forPage($page, $limit)->pluck('t.id')->all();
            if (empty($pageIds)) {
                return $this->autoResponse(new LengthAwarePaginator([], $total, $limit, $page));
            }
            $rows = DB::table('transaction_all_coas as t')
                ->join('coas as c', 'c.id', '=', 't.uuid_coa')
                ->leftJoin('item_detail_invoices as idi', 'idi.uuid_detail_inv', '=', 't.uuid_detail')
                ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'idi.parent_inv_id')
                ->leftJoin('d_bills as db', 'db.uuid_detail', '=', 't.uuid_detail')
                ->leftJoin('p_bills as pb', 'pb.id', '=', 'db.bills_parent_id')
                ->leftJoin('data_jamaah_xeros as jp', 'jp.id', '=', 'pb.uuid_from')
                ->leftJoin('transaction_bank_trans_d_s as btd', 'btd.uuid_detail_trans_bank', '=', 't.uuid_detail')
                ->leftJoin('transaction_bank_trans_p_s as btp', 'btp.id', '=', 'btd.trans_bank_parent_id')
                ->leftJoin('data_jamaah_xeros as jb', 'jb.id', '=', 'btp.uuid_to')
                ->whereIn('t.id', $pageIds)
                ->selectRaw("
                    t.id AS id, t.date_transaction AS date_transaction,
                    c.id AS coa_id, c.code AS coa_code, c.name AS coa_name, c.account_type AS account_type,
                    t.is_speend AS is_speend, t.nominal AS nominal, t.base_nominal AS base_nominal,
                    COALESCE(t.code_curr, 'IDR') AS code_curr,
                    CASE WHEN c.account_type IN ('REVENUE', 'OTHERINCOME')
                        THEN CASE WHEN t.is_speend = 0 THEN t.base_nominal ELSE -t.base_nominal END
                        ELSE CASE WHEN t.is_speend = 1 THEN t.base_nominal ELSE -t.base_nominal END END AS signed_amount,
                    CASE WHEN idi.id IS NOT NULL THEN 'invoice' WHEN db.id IS NOT NULL THEN 'bill' WHEN btd.id IS NOT NULL THEN 'bank_trans' ELSE 'coa' END AS source,
                    COALESCE(inv.id, pb.id, btp.id) AS doc_id,
                    COALESCE(inv.invoice_number, pb.reference, btp.reference, t.reference, '-') AS doc_number,
                    COALESCE(inv.contact_name, jp.full_name, jb.full_name, '-') AS contact_name,
                    COALESCE(idi.desc, db.desc, btd.desc, t.reference, '-') AS description,
                    COALESCE(idi.qty, db.qty, btd.qty, 1) AS qty,
                    COALESCE(idi.unit_price, db.unit_price, btd.unit_price, t.nominal) AS unit_price
                ")
                ->orderByDesc('t.date_transaction')->orderByDesc('t.id')->get();
            return $this->autoResponse(new LengthAwarePaginator($rows->values(), $total, $limit, $page));
        }

        $query = DB::table('transaction_all_coas as t')
            ->join('coas as c', 'c.id', '=', 't.uuid_coa')
            ->leftJoin('item_detail_invoices as idi', 'idi.uuid_detail_inv', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'idi.parent_inv_id')
            ->leftJoin('d_bills as db', 'db.uuid_detail', '=', 't.uuid_detail')
            ->leftJoin('p_bills as pb', 'pb.id', '=', 'db.bills_parent_id')
            ->leftJoin('data_jamaah_xeros as jp', 'jp.id', '=', 'pb.uuid_from')
            ->leftJoin('transaction_bank_trans_d_s as btd', 'btd.uuid_detail_trans_bank', '=', 't.uuid_detail')
            ->leftJoin('transaction_bank_trans_p_s as btp', 'btp.id', '=', 'btd.trans_bank_parent_id')
            ->leftJoin('data_jamaah_xeros as jb', 'jb.id', '=', 'btp.uuid_to')
            ->whereIn('c.account_type', ['REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE']);

        if ($uuidTrack !== '') {
            $u1 = DB::table('item_detail_invoices')->select('uuid_detail_inv as uuid_detail')->where('paket_tracking_uuid', $uuidTrack);
            $u2 = DB::table('d_bills')->select('uuid_detail')->where('paket_tracking_uuid', $uuidTrack);
            $u3 = DB::table('transaction_bank_trans_d_s')->select('uuid_detail_trans_bank as uuid_detail')->where('paket_tracking_uuid', $uuidTrack);
            $union = $u1->union($u2)->union($u3);
            $query->joinSub($union, 'f', 'f.uuid_detail', '=', 't.uuid_detail');
        }

        if ($dateFrom !== null && $dateTo !== null) {
            $start = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
            $endExclusive = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();
            $query->where('t.date_transaction', '>=', $start)->where('t.date_transaction', '<', $endExclusive);
        }

        if ($request->filled('coa_id')) {
            $query->where('c.id', (int) $request->input('coa_id'));
        }
        if ($request->filled('coa_code')) {
            $query->where('c.code', trim((string) $request->input('coa_code')));
        }
        if ($request->filled('account_type')) {
            $query->where('c.account_type', $request->input('account_type'));
        }

        $query->selectRaw("
            t.id AS id, t.date_transaction AS date_transaction,
            c.id AS coa_id, c.code AS coa_code, c.name AS coa_name, c.account_type AS account_type,
            t.is_speend AS is_speend, t.nominal AS nominal, t.base_nominal AS base_nominal,
            COALESCE(t.code_curr, 'IDR') AS code_curr,
            CASE
                WHEN c.account_type IN ('REVENUE', 'OTHERINCOME')
                    THEN CASE WHEN t.is_speend = 0 THEN t.base_nominal ELSE -t.base_nominal END
                ELSE CASE WHEN t.is_speend = 1 THEN t.base_nominal ELSE -t.base_nominal END
            END AS signed_amount,
            CASE WHEN idi.id IS NOT NULL THEN 'invoice' WHEN db.id IS NOT NULL THEN 'bill' WHEN btd.id IS NOT NULL THEN 'bank_trans' ELSE 'coa' END AS source,
            COALESCE(inv.id, pb.id, btp.id) AS doc_id,
            COALESCE(inv.invoice_number, pb.reference, btp.reference, t.reference, '-') AS doc_number,
            COALESCE(inv.contact_name, jp.full_name, jb.full_name, '-') AS contact_name,
            COALESCE(idi.desc, db.desc, btd.desc, t.reference, '-') AS description,
            COALESCE(idi.qty, db.qty, btd.qty, 1) AS qty,
            COALESCE(idi.unit_price, db.unit_price, btd.unit_price, t.nominal) AS unit_price
        ");

        $wrapped = DB::query()->fromSub($query, 'x');
        if ($request->filled('keyword')) {
            $like = '%' . addcslashes((string) $request->input('keyword'), '\\%_') . '%';
            $wrapped->where(function ($w) use ($like) {
                $w->whereRaw('x.coa_name COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.coa_code COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.doc_number COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.contact_name COLLATE utf8mb4_unicode_ci LIKE ?', [$like])
                    ->orWhereRaw('x.description COLLATE utf8mb4_unicode_ci LIKE ?', [$like]);
            });
        }

        $page = max((int) $request->input('page', 1), 1);
        $limit = min(max((int) $request->input('limit', 20), 1), 100);
        $total = (clone $wrapped)->count();
        $rows = $wrapped->orderByDesc('x.date_transaction')->orderByDesc('x.id')->forPage($page, $limit)->get();

        return $this->autoResponse(new LengthAwarePaginator($rows->values(), $total, $limit, $page));
    }

    /**
     * 6. LINTAS TAB - Detail Lengkap Satu Invoice (Header + Reference + Saved By + Line Items + Riwayat Pembayaran)
     * GET /api/public/detail/invoice/{invoiceId?} atau ?invoice_number=3738
     */
    public function getInvoiceDetail(Request $request, $invoiceId = null)
    {
        $raw = trim((string) ($invoiceId !== null && $invoiceId !== '' ? $invoiceId : $request->input('invoice_number', $request->input('keyword', ''))));
        if ($raw === '') {
            return $this->error('Nomor invoice wajib diisi.', 422);
        }

        $detail = $this->buildInvoiceDetailData($raw);
        if (!$detail) {
            return $this->error('Invoice ' . $raw . ' tidak ditemukan', 404);
        }

        return response()->json(['status' => true, 'data' => $detail]);
    }

    private function buildInvoiceDetailData(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === '') return null;

        $makeBase = function () {
            return DB::table('invoices_all_from_xeros as i')
                ->leftJoin('data_jamaah_xeros as j', 'j.id', '=', 'i.contact_id')
                ->leftJoin('data_jamaah_xeros as ag', 'ag.id', '=', 'i.id_agen_xero')
                ->leftJoin('users as uc', 'uc.id', '=', 'i.created_by')
                ->select([
                    'i.id', 'i.invoice_number', 'i.reference', 'i.contact_id', 'i.va_number',
                    DB::raw('COALESCE(j.full_name, i.contact_name) as contact_name'),
                    DB::raw("COALESCE(NULLIF(i.created_by_name, ''), uc.name, '-') as saved_by"),
                    DB::raw("COALESCE(ag.full_name, '-') as nama_agen"),
                    'j.phone_number', 'i.issue_date', 'i.due_date',
                    'i.invoice_total', 'i.invoice_amount', 'i.less_nominal',
                    'i.code_curr', 'i.nominal_currency', 'i.status',
                ]);
        };

        $inv = null;
        // Normalisasi longgar untuk input suara (mis. "3.738", "3 7 3 8", "invois 3738", "INV-3738")
        $stripped = preg_replace('/^(?:inv(?:oice|ois|oys)?|infois|faktur|no\.?|nomor|#|\s|-)+/i', '', $raw);
        $digitsOnly = preg_replace('/[\s.,\-_#]+/', '', (string) $stripped);
        if ($digitsOnly !== '' && ctype_digit($digitsOnly)) {
            $candidates = ['INV-' . $digitsOnly, 'INV-0' . $digitsOnly, $digitsOnly];
            $inv = $makeBase()->whereIn('i.invoice_number', $candidates)->orderByDesc('i.id')->first();
            if (!$inv) $inv = $makeBase()->where('i.invoice_number', 'LIKE', '%-' . $digitsOnly)->orderByDesc('i.id')->first();
            if (!$inv) $inv = $makeBase()->where('i.invoice_number', 'LIKE', '%' . $digitsOnly . '%')->orderByDesc('i.id')->first();
            if (!$inv) $inv = $makeBase()->where('i.id', (int) $digitsOnly)->first();
        } else {
            $norm = preg_match('/^inv[-\s]+(\d+)$/i', $raw, $m) ? ('INV-' . $m[1]) : strtoupper($raw);
            $inv = $makeBase()->where('i.invoice_number', $norm)->orderByDesc('i.id')->first();
            if (!$inv) $inv = $makeBase()->where('i.invoice_number', 'LIKE', '%' . $raw . '%')->orderByDesc('i.id')->first();
        }

        if (!$inv) {
            return null;
        }

        $items = DB::table('item_detail_invoices as d')
            ->leftJoin('coas as c', 'c.id', '=', 'd.coa_id')
            ->leftJoin('items_paket_all_from_xeros as k', 'k.id', '=', 'd.item_id')
            ->where('d.parent_inv_id', $inv->id)
            ->orderBy('d.sort_order')->orderBy('d.id')
            ->get([
                'd.id', 'd.desc as description', 'd.qty', 'd.unit_price',
                'd.total_amount_each_row as line_amount', 'c.code as coa_code',
                'c.name as coa_name', 'k.nama_paket', 'k.departure_date', 'd.paket_tracking_uuid',
            ]);

        $bankCols = Schema::getColumnListing('bank_xeros');
        $bankNameCol = null;
        foreach (['name', 'bank_name', 'nama_bank', 'account_name', 'nama'] as $col) {
            if (in_array($col, $bankCols, true)) {
                $bankNameCol = $col;
                break;
            }
        }

        $payQuery = DB::table('transaction_nominal_bank_accounts as t')
            ->leftJoin('users as u', 'u.id', '=', 't.created_by')
            ->where('t.id_parent_invoice', $inv->id)
            ->whereNull('t.id_fee_overpay')
            ->orderBy('t.date_transaction')->orderBy('t.id');

        if ($bankNameCol) {
            $payQuery->leftJoin('bank_xeros as b', 'b.id', '=', 't.uuid_bank')
                ->select([
                    't.id as payment_id', 't.date_transaction', 't.uuid_bank as bank_id',
                    DB::raw("COALESCE(b.{$bankNameCol}, CONCAT('Bank #', t.uuid_bank)) as bank_name"),
                    't.nominal_receive as amount', 't.total_base_receive as amount_base',
                    't.reference_detail as reference', 't.overpay_id', 'u.name as dibuat_oleh',
                ]);
        } else {
            $payQuery->select([
                't.id as payment_id', 't.date_transaction', 't.uuid_bank as bank_id',
                DB::raw("CONCAT('Bank #', t.uuid_bank) as bank_name"),
                't.nominal_receive as amount', 't.total_base_receive as amount_base',
                't.reference_detail as reference', 't.overpay_id', 'u.name as dibuat_oleh',
            ]);
        }

        $payments = $payQuery->get();
        $mult = (float) ($inv->nominal_currency ?: 1);
        $paidTotal = (float) $payments->sum('amount_base');
        $totalBase = round((float) $inv->invoice_total * $mult, 2);
        $sisaBase = max(0, round($totalBase - $paidTotal, 2));

        return [
            'invoice' => [
                'id' => (int) $inv->id,
                'invoice_number' => $inv->invoice_number,
                'reference' => $inv->reference ?: '-',
                'contact_name' => $inv->contact_name,
                'saved_by' => $inv->saved_by ?: '-',
                'nama_agen' => $inv->nama_agen ?: '-',
                'va_number' => $inv->va_number ?: null,
                'wa_number' => $this->normalizeWaNumber($inv->phone_number ?? null),
                'issue_date' => $inv->issue_date,
                'due_date' => $inv->due_date,
                'status' => $inv->status,
                'currency' => $inv->code_curr ?: 'IDR',
                'invoice_total' => (float) $inv->invoice_total,
                'total_base' => $totalBase,
                'paid_total_base' => $paidTotal,
                'sisa_base' => $sisaBase,
            ],
            'items' => $items,
            'payments' => $payments,
        ];
    }

    /**
     * 7. TAB 7 (CS MBAK OSI) - Detail Paket Umroh + Daftar Jamaah Terdaftar
     * GET /api/public/cs/paket/{id}/detail
     */
    public function getPaketDetail($id)
    {
        $paket = PaketUmroh::with(['hotels', 'travel'])->find((int) $id);
        if (!$paket) {
            return $this->error('Paket umroh tidak ditemukan', 404);
        }

        $jamaahs = PaketUmrohJamaah::with(['jamaah', 'jamaahAlhid'])
            ->where('paket_umroh_id', $paket->id)
            ->orderByDesc('id')->limit(100)->get()
            ->map(function ($row) {
                $alhid = $row->jamaahAlhid;
                $xero = $row->jamaah;
                return [
                    'row_id' => $row->id,
                    'kode_booking' => $row->kode_booking,
                    'tanggal_booked' => $row->tanggal_booked ? $row->tanggal_booked->format('Y-m-d') : null,
                    'jumlah_jamaah' => (int) $row->jumlah_jamaah,
                    'source' => $row->source,
                    'nama_jamaah' => $alhid ? $alhid->nama_jamaah : ($xero ? $xero->full_name : '-'),
                    'nik' => $alhid ? $alhid->no_ktp : ($xero ? ($xero->nik ?? null) : null),
                    'hp' => $alhid ? ($alhid->hp_jamaah ?: $alhid->no_tlp) : ($xero ? ($xero->phone_number ?? null) : null),
                ];
            });

        return response()->json([
            'status' => true,
            'data' => [
                'paket' => $paket,
                'jamaah_count' => (int) $jamaahs->sum('jumlah_jamaah'),
                'jamaah_rows' => $jamaahs->values(),
            ],
        ]);
    }

    /**
     * 8. TAB 7 (CS MBAK OSI) - Detail Jamaah (NIK/Keyword + Surat + Ringkasan Invoice)
     * GET /api/public/cs/jamaah/detail
     */
    public function getJamaahDetail(Request $request)
    {
        $nik = preg_replace('/[^0-9]/', '', (string) $request->input('nik', ''));
        $keyword = trim((string) $request->input('keyword', ''));

        if ($nik === '' && $keyword === '') {
            return $this->error('Parameter nik atau keyword wajib diisi.', 422);
        }

        $q = DataJamaahAlhidayah::with(['getSuratVaksin', 'getSuratRekom', 'getSuratIzin']);
        if ($nik !== '') {
            $q->where('no_ktp', $nik);
        } else {
            $q->where(function ($w) use ($keyword) {
                $w->where('no_ktp', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('nama_jamaah', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('hp_jamaah', 'LIKE', '%' . $keyword . '%');
            });
        }

        $jamaahs = $q->orderByDesc('id_jamaah')->limit(10)->get();
        if ($jamaahs->isEmpty()) {
            return response()->json([
                'status' => true,
                'data' => ['found' => false, 'total' => 0, 'items' => []],
            ]);
        }

        $items = $jamaahs->map(function ($j) {
            $invoices = DB::table('invoices_all_from_xeros')
                ->where('contact_name', 'LIKE', '%' . trim((string) $j->nama_jamaah) . '%')
                ->orderByDesc('issue_date')->limit(10)
                ->get(['id', 'invoice_number', 'issue_date', 'due_date', 'invoice_total', 'invoice_amount', 'less_nominal', 'code_curr', 'status']);

            return [
                'id_jamaah' => $j->id_jamaah,
                'no_ktp' => $j->no_ktp,
                'nama_jamaah' => $j->nama_jamaah,
                'tempat_lahir' => $j->tempat_lahir,
                'tgl_lahir' => $j->tgl_lahir,
                'hp_jamaah' => $j->hp_jamaah,
                'no_tlp' => $j->no_tlp,
                'full_address' => $j->full_address,
                'passport' => $j->passport,
                'surat' => [
                    'rekom_paspor' => $j->getSuratRekom,
                    'izin' => $j->getSuratIzin,
                    'vaksin' => $j->getSuratVaksin,
                ],
                'invoices' => $invoices,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => ['found' => true, 'total' => $items->count(), 'items' => $items->values()],
        ]);
    }

    /**
     * 9. ENDPOINT TERPADU REAL-TIME CONTEXT 7 TAB UNTUK VOICE ASSISTANT & DASHBOARD
     * GET /api/public/voice/realtime-context
     */
    public function getVoiceRealtimeContext(Request $request)
    {
        $tStart = microtime(true);
        $now = $this->nowWib();
        [$dateFrom, $dateTo, $period, $periodLabel] = $this->resolvePeriodDates($request);

        $filterWaktu = $request->input('filter_waktu', 'tgl_bayar');
        if (!in_array($filterWaktu, ['tgl_bayar', 'tgl_faktur'], true)) {
            $filterWaktu = 'tgl_bayar';
        }

        $includeDetails = $request->input('include_details', '1') !== '0';
        $limit = min(max((int) $request->input('limit', 10), 1), 50);
        $keyword = trim((string) $request->input('keyword', ''));
        $uuidTrack = trim((string) $request->input('uuid_tracking_category', ''));

        $allTabs = ['ticket', 'hotel', 'retail_cash', 'retail_online', 'package_agent', 'coa_cost', 'cs_osi'];
        $rawTabs = trim((string) $request->input('tabs', 'all'));
        if ($rawTabs === '' || strtolower($rawTabs) === 'all') {
            $requestedTabs = $allTabs;
        } else {
            $requestedTabs = array_values(array_intersect(
                $allTabs,
                array_map('trim', explode(',', strtolower($rawTabs)))
            ));
            if (empty($requestedTabs)) {
                $requestedTabs = $allTabs;
            }
        }

        $baseQuery = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'filter_waktu' => $filterWaktu,
            'page' => 1,
            'limit' => $limit,
        ];
        if ($keyword !== '') {
            $baseQuery['keyword'] = $keyword;
        }

        $tabsData = [];
        foreach ($requestedTabs as $tab) {
            $tabsData[$tab] = $this->buildSingleTabContext($tab, $baseQuery, $dateFrom, $dateTo, $keyword, $uuidTrack, $includeDetails, $limit);
        }

        $includePivot = $request->input('include_pivot', '1') !== '0';
        $pivotSummary = $includePivot ? $this->buildFastPivotCoaSummary($dateFrom, $dateTo) : null;
        $invNumberParam = trim((string) $request->input('invoice_number', ''));
        $invoiceDetail = ($invNumberParam !== '') ? $this->buildInvoiceDetailData($invNumberParam) : null;

        return response()->json([
            'status' => true,
            'realtime' => true,
            'meta' => [
                'server_now_wib' => $now->format('Y-m-d H:i:s') . ' WIB',
                'today_iso' => $now->toDateString(),
                'today_day_name' => $this->formatIndoDayName($now),
                'today_label_id' => $this->formatIndoDayName($now) . ', ' . $this->formatIndoDate($now),
                'period' => $period,
                'period_label' => $periodLabel,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'filter_waktu' => $filterWaktu,
                'requested_tabs' => $requestedTabs,
                'elapsed_ms' => (int) round((microtime(true) - $tStart) * 1000),
            ],
            'tabs' => $tabsData,
            'pivot' => $pivotSummary,
            'invoice_detail' => $invoiceDetail,
        ]);
    }

    private function buildSingleTabContext(string $tab, array $baseQuery, string $dateFrom, string $dateTo, string $keyword, string $uuidTrack, bool $includeDetails, int $limit): array
    {
        try {
            if ($tab === 'ticket' || $tab === 'hotel') {
                $coaCode = ($tab === 'hotel') ? '4112' : '4100';
                $label = ($tab === 'hotel') ? '2. Hotel Only (COA 4112)' : '1. Tiket Only (COA 4100)';
                $ctrl = app(PublicApiController::class);
                $params = array_merge($baseQuery, ['laba_bersih' => 1, 'include_overdue' => 0]);
                $sumJson = json_decode($ctrl->getCoaTransSummaryByDateType(Request::create('/sum', 'GET', $params), $coaCode)->getContent(), true);
                $rows = [];
                $total = 0;
                if ($includeDetails) {
                    $listJson = json_decode($ctrl->getCoaTransDetailByDateType(Request::create('/list', 'GET', $params), $coaCode)->getContent(), true);
                    $rows = $listJson['data']['data'] ?? [];
                    $total = (int) ($listJson['data']['total'] ?? count($rows));
                }
                return ['label' => $label, 'summary' => $sumJson['data'] ?? null, 'details_total' => $total, 'details' => $rows];
            }

            if ($tab === 'retail_cash') {
                $ctrl = app(PublicApiController::class);
                $sumJson = json_decode($ctrl->getCashSummaryByDateType(Request::create('/sum', 'GET', $baseQuery))->getContent(), true);
                $inRows = [];
                $outRows = [];
                $billRows = [];
                if ($includeDetails) {
                    $inJson = json_decode($this->getCashIncomeListByDateType(Request::create('/in', 'GET', $baseQuery))->getContent(), true);
                    $inRows = $inJson['data']['data'] ?? [];
                    $outJson = json_decode($ctrl->getCashExpenseListByDateType(Request::create('/out', 'GET', $baseQuery))->getContent(), true);
                    $outRows = $outJson['data']['data'] ?? [];
                    $billJson = json_decode($ctrl->getCashUnpaidListByDateType(Request::create('/bill', 'GET', $baseQuery))->getContent(), true);
                    $billRows = $billJson['data']['data'] ?? [];
                }
                return [
                    'label' => '3. Retail Cash (Kasir Tunai)',
                    'summary' => $sumJson['data'] ?? null,
                    'details' => ['pemasukan' => $inRows, 'pengeluaran' => $outRows, 'belum_lunas' => $billRows],
                ];
            }

            if ($tab === 'retail_online') {
                $ctrl = app(RetailApiController::class);
                $sumJson = json_decode($ctrl->getTransferSummaryByDateType(Request::create('/sum', 'GET', $baseQuery))->getContent(), true);
                $inRows = [];
                $outRows = [];
                $billRows = [];
                if ($includeDetails) {
                    $inJson = json_decode($ctrl->getTransferListByDateType(Request::create('/in', 'GET', $baseQuery))->getContent(), true);
                    $inRows = $inJson['data']['data'] ?? [];
                    $outJson = json_decode($this->getTransferExpenseListByDateType(Request::create('/out', 'GET', $baseQuery))->getContent(), true);
                    $outRows = $outJson['data']['data'] ?? [];
                    $billJson = json_decode($this->getTransferUnpaidListByDateType(Request::create('/bill', 'GET', $baseQuery))->getContent(), true);
                    $billRows = $billJson['data']['data'] ?? [];
                }
                return [
                    'label' => '4. Retail Online (Transfer Bank)',
                    'summary' => $sumJson['data'] ?? null,
                    'details' => ['pemasukan' => $inRows, 'pengeluaran' => $outRows, 'belum_lunas' => $billRows],
                ];
            }

            return $this->buildSingleTabContextPart2($tab, $baseQuery, $dateFrom, $dateTo, $keyword, $uuidTrack, $includeDetails, $limit);
        } catch (\Throwable $e) {
            return ['label' => $tab, 'error' => $e->getMessage()];
        }
    }

    private function buildSingleTabContextPart2(string $tab, array $baseQuery, string $dateFrom, string $dateTo, string $keyword, string $uuidTrack, bool $includeDetails, int $limit): array
    {
        if ($tab === 'package_agent') {
            $ctrl = app(AgentApiController::class);
            $sumJson = json_decode($ctrl->getCoaPaketPaymentSummaryV2(Request::create('/sum', 'GET', $baseQuery))->getContent(), true);
            $invRows = [];
            $invTotal = 0;
            $feeRows = [];
            if ($includeDetails) {
                $listJson = json_decode($ctrl->getInvoiceByPaketArrival(Request::create('/list', 'GET', $baseQuery))->getContent(), true);
                $invRows = $listJson['data']['results'] ?? [];
                $invTotal = (int) ($listJson['data']['pagination']['total'] ?? count($invRows));
                $feeJson = json_decode($this->getAgentFeeListByDateType(Request::create('/fee', 'GET', $baseQuery))->getContent(), true);
                $feeRows = $feeJson['data']['data'] ?? [];
            }
            return [
                'label' => '5. Paket Agen',
                'summary' => $sumJson['data'] ?? null,
                'details_total' => $invTotal,
                'details' => ['tagihan_agen' => $invRows, 'komisi_fee' => $feeRows],
            ];
        }

        if ($tab === 'coa_cost') {
            $tradingItems = [];
            $cosItems = [];
            $tiTotal = 0.0;
            $cosTotal = 0.0;
            $otherIncTotal = 0.0;
            $opexTotal = 0.0;
            $kloters = [];
            $totalKloter = 0;

            if ($uuidTrack !== '') {
                $ctrl = app(KloterController::class);
                $klJson = json_decode($ctrl->getProfitAndLostV3NoRequired(Request::create('/kloter', 'GET', [
                    'page' => 1, 'limit' => 1, 'month' => '', 'year' => '', 'uuid_tracking_category' => $uuidTrack,
                ]))->getContent(), true);
                $klData = $klJson['data'] ?? [];
                $totalKloter = (int) ($klData['pagination']['total'] ?? 0);
                $tiTotal = (float) ($klData['trading_income']['total'] ?? 0);
                $cosTotal = (float) ($klData['cost_of_sales']['total'] ?? 0);
                $opexTotal = (float) ($klData['operating_expenses']['total'] ?? 0);
                $otherIncTotal = (float) ($klData['other_income']['total'] ?? 0);
                $tradingItems = $klData['trading_income']['items'] ?? [];
                $cosItems = $klData['cost_of_sales']['items'] ?? [];
                foreach (($klData['columns'] ?? []) as $c) {
                    $kloters[] = ['label' => $c['label'] ?? '', 'uuid' => $c['filters']['tracking_paket_name'][0] ?? null];
                }
            } else {
                // Single fast SQL aggregate across date range (eliminates 10s+ N+1 kloter loop)
                $startDt = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
                $endExclDt = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

                $rows = DB::table('transaction_all_coas as t')
                    ->join('coas as c', 'c.id', '=', 't.uuid_coa')
                    ->whereIn('c.account_type', ['REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE'])
                    ->where('t.date_transaction', '>=', $startDt)
                    ->where('t.date_transaction', '<', $endExclDt)
                    ->selectRaw("
                        c.id as coa_id, c.code as coa_code, c.name as coa_name, c.account_type as account_type,
                        SUM(CASE
                            WHEN c.account_type IN ('REVENUE', 'OTHERINCOME')
                                THEN CASE WHEN t.is_speend = 0 THEN t.base_nominal ELSE -t.base_nominal END
                            ELSE CASE WHEN t.is_speend = 1 THEN t.base_nominal ELSE -t.base_nominal END
                        END) as total
                    ")
                    ->groupBy('c.id', 'c.code', 'c.name', 'c.account_type')
                    ->orderByDesc('total')
                    ->get();

                foreach ($rows as $r) {
                    $val = (float) $r->total;
                    if ($r->account_type === 'REVENUE') {
                        $tiTotal += $val;
                        $tradingItems[] = ['coa_id' => $r->coa_id, 'coa_code' => (string) $r->coa_code, 'name' => $r->coa_name, 'total' => $val];
                    } elseif ($r->account_type === 'DIRECTCOSTS') {
                        $cosTotal += $val;
                        $cosItems[] = ['coa_id' => $r->coa_id, 'coa_code' => (string) $r->coa_code, 'name' => $r->coa_name, 'total' => $val];
                    } elseif ($r->account_type === 'OTHERINCOME') {
                        $otherIncTotal += $val;
                    } elseif ($r->account_type === 'EXPENSE') {
                        $opexTotal += $val;
                    }
                }

                $kloterQuery = DB::table('items_paket_all_from_xeros')
                    ->whereNotNull('uuid_tracking_category')
                    ->where('uuid_tracking_category', '<>', '')
                    ->where('departure_date', '>=', $dateFrom)
                    ->where('departure_date', '<=', $dateTo);
                $totalKloter = (int) (clone $kloterQuery)->distinct()->count('uuid_tracking_category');
                $klRows = $kloterQuery->select('uuid_tracking_category', 'nama_paket')->groupBy('uuid_tracking_category', 'nama_paket')->limit(10)->get();
                foreach ($klRows as $kr) {
                    $kloters[] = ['label' => $kr->nama_paket, 'uuid' => $kr->uuid_tracking_category];
                }
            }

            $grossTotal = $tiTotal - $cosTotal;
            $netTotal = $grossTotal + $otherIncTotal - $opexTotal;

            $detailRows = [];
            if ($includeDetails) {
                $detParams = ['page' => 1, 'limit' => $limit];
                if ($uuidTrack !== '') {
                    $detParams['uuid_tracking_category'] = $uuidTrack;
                } else {
                    $detParams['date_from'] = $dateFrom;
                    $detParams['date_to'] = $dateTo;
                }
                if ($keyword !== '') {
                    $detParams['keyword'] = $keyword;
                }
                $detJson = json_decode($this->getKloterCoaDetail(Request::create('/det', 'GET', $detParams))->getContent(), true);
                $detailRows = $detJson['data']['data'] ?? [];
            }

            return [
                'label' => '6. Beban COA Kloter',
                'summary' => [
                    'period' => ['date_start' => $dateFrom, 'date_end' => $dateTo],
                    'total_kloter' => $totalKloter,
                    'kloters' => $kloters,
                    'trading_income_total' => $tiTotal,
                    'cost_of_sales_total' => $cosTotal,
                    'gross_profit_total' => $grossTotal,
                    'operating_expenses_total' => $opexTotal,
                    'net_profit_total' => $netTotal,
                    'trading_income_items' => array_slice($tradingItems, 0, 15),
                    'cost_of_sales_items' => array_slice($cosItems, 0, 15),
                ],
                'details' => $detailRows,
            ];
        }

        if ($tab === 'cs_osi') {
            $ctrl = app(JamaahPublicController::class);
            $pktParams = ['page' => 1, 'limit' => $limit, 'date_start' => $dateFrom, 'date_end' => $dateTo, 'keyword' => $keyword];
            $pktJson = json_decode($ctrl->getPaketUmroh(Request::create('/pkt', 'GET', $pktParams))->getContent(), true);
            $pktList = $pktJson['data']['data'] ?? [];
            $pktTotal = (int) ($pktJson['data']['total'] ?? count($pktList));

            $jmParams = ['page' => 1, 'limit' => $limit, 'keyword' => $keyword];
            if ($keyword === '') {
                $jmParams['date_start'] = $dateFrom;
                $jmParams['date_end'] = $dateTo;
            }
            $jmJson = json_decode($ctrl->getJamaah(Request::create('/jm', 'GET', $jmParams))->getContent(), true);
            $jmList = $jmJson['data']['data'] ?? [];
            $jmTotal = (int) ($jmJson['data']['total'] ?? count($jmList));

            return [
                'label' => '7. CS Mbak Osi (Paket & Jamaah)',
                'summary' => ['paket_aktif_total' => $pktTotal, 'jamaah_tercatat_total' => $jmTotal],
                'details' => ['paket' => $includeDetails ? $pktList : [], 'jamaah' => $includeDetails ? $jmList : []],
            ];
        }

        return ['label' => $tab, 'error' => 'Tab tidak dikenali'];
    }

    /**
     * Ringkasan cepat Pivot COA (kode akun + nama akun + total) dalam 1 query (<70ms)
     * Digunakan sebagai sumber data pelengkap di /api/public/voice/realtime-context
     */
    private function buildFastPivotCoaSummary(string $dateFrom, string $dateTo): array
    {
        $startDt = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclDt = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        $rows = DB::table('transaction_all_coas as t')
            ->join('coas as c', 'c.id', '=', 't.uuid_coa')
            ->whereIn('c.account_type', ['REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE'])
            ->where('t.date_transaction', '>=', $startDt)
            ->where('t.date_transaction', '<', $endExclDt)
            ->selectRaw("
                c.id as coa_id, c.code as coa_code, c.name as coa_name, c.account_type as account_type,
                SUM(CASE
                    WHEN c.account_type IN ('REVENUE', 'OTHERINCOME')
                        THEN CASE WHEN t.is_speend = 0 THEN t.base_nominal ELSE -t.base_nominal END
                    ELSE CASE WHEN t.is_speend = 1 THEN t.base_nominal ELSE -t.base_nominal END
                END) as total
            ")
            ->groupBy('c.id', 'c.code', 'c.name', 'c.account_type')
            ->orderBy('c.code')
            ->orderBy('c.name')
            ->get();

        $ti = 0.0;
        $cos = 0.0;
        $oi = 0.0;
        $opex = 0.0;
        $accounts = [];

        foreach ($rows as $r) {
            $val = (float) $r->total;
            if (abs($val) < 0.01) {
                continue;
            }
            $code = trim((string) ($r->coa_code ?: $r->coa_id));
            $name = trim((string) $r->coa_name);
            if ($r->account_type === 'REVENUE') $ti += $val;
            elseif ($r->account_type === 'DIRECTCOSTS') $cos += $val;
            elseif ($r->account_type === 'OTHERINCOME') $oi += $val;
            elseif ($r->account_type === 'EXPENSE') $opex += $val;

            $accounts[] = [
                'coa_id' => (int) $r->coa_id,
                'coa_code' => $code,
                'coa_name' => $name,
                'label' => '[' . $code . '] ' . $name,
                'account_type' => $r->account_type,
                'total' => round($val, 2),
            ];
        }

        $gross = $ti - $cos;
        $net = $gross + $oi - $opex;

        return [
            'totals' => [
                'trading_income' => round($ti, 2),
                'cost_of_sales' => round($cos, 2),
                'gross_profit' => round($gross, 2),
                'other_income' => round($oi, 2),
                'operating_expenses' => round($opex, 2),
                'net_profit' => round($net, 2),
            ],
            'total_accounts' => count($accounts),
            'coa_accounts' => $accounts,
        ];
    }

    /**
     * 10. ENDPOINT REAL-TIME TABEL PIVOT P&L (BARIS: PAKET UMROH, KOLOM: KODE AKUN + NAMA AKUN COA)
     * GET /api/public/pivot/matrix
     */
    public function getPivotMatrix(Request $request)
    {
        $tStart = microtime(true);
        $now = $this->nowWib();
        [$dateFrom, $dateTo, $period, $periodLabel] = $this->resolvePeriodDates($request);
        $pkgFilter = strtolower(trim((string) $request->input('package_keyword', '')));
        $coaFilter = strtolower(trim((string) $request->input('coa_keyword', '')));
        $summaryOnly = $request->input('summary_only', '0') === '1';

        if ($summaryOnly && $pkgFilter === '') {
            $fast = $this->buildFastPivotCoaSummary($dateFrom, $dateTo);
            $accts = $fast['coa_accounts'];
            if ($coaFilter !== '') {
                $accts = array_values(array_filter($accts, function ($a) use ($coaFilter) {
                    return stripos($a['coa_code'], $coaFilter) !== false || stripos($a['coa_name'], $coaFilter) !== false;
                }));
            }
            return response()->json([
                'status' => true,
                'realtime' => true,
                'meta' => [
                    'server_now_wib' => $now->format('Y-m-d H:i:s') . ' WIB',
                    'period' => $period,
                    'period_label' => $periodLabel,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'total_accounts' => count($accts),
                    'elapsed_ms' => (int) round((microtime(true) - $tStart) * 1000),
                ],
                'totals' => $fast['totals'],
                'coa_accounts' => $accts,
                'rows' => [],
            ]);
        }

        $startDt = Carbon::parse($dateFrom)->startOfDay()->toDateTimeString();
        $endExclDt = Carbon::parse($dateTo)->addDay()->startOfDay()->toDateTimeString();

        // Lookup maps di memori via TrackingRepo (JSON lines_category) + items_paket_all_from_xeros
        $trackMap = app(\App\Http\Repository\MasterData\TrackingRepo::class)->getPaketNameMap();
        $itemById = DB::table('items_paket_all_from_xeros')->pluck('nama_paket', 'id')->toArray();
        $itemByCode = DB::table('items_paket_all_from_xeros')
            ->whereNotNull('code')->where('code', '<>', '')
            ->pluck('nama_paket', 'code')
            ->toArray();

        $rawRows = DB::select("
            WITH tx AS (
                SELECT t.uuid_detail, c.id AS coa_id, c.code AS coa_code, c.name AS coa_name, c.account_type,
                       t.is_speend,
                       CASE
                           WHEN c.account_type IN ('REVENUE', 'OTHERINCOME')
                               THEN CASE WHEN t.is_speend = 0 THEN t.base_nominal ELSE -t.base_nominal END
                           ELSE CASE WHEN t.is_speend = 1 THEN t.base_nominal ELSE -t.base_nominal END
                       END AS signed_amount
                FROM transaction_all_coas t
                JOIN coas c ON c.id = t.uuid_coa
                WHERE t.date_transaction >= ? AND t.date_transaction < ?
                  AND c.account_type IN ('REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE')
            )
            SELECT
                tx.coa_id, tx.coa_code, tx.coa_name, tx.account_type,
                COALESCE(idi.paket_tracking_uuid, db.paket_tracking_uuid, btd.paket_tracking_uuid) AS track_uuid,
                COALESCE(idi.item_id, db.item_id_prod_serv, btd.item_code) AS item_id_ref,
                db.item_code AS bill_item_code,
                SUM(tx.signed_amount) AS total,
                SUM(CASE WHEN tx.account_type = 'REVENUE' AND tx.is_speend = 0 AND idi.qty > 0 THEN idi.qty ELSE 0 END) AS pax
            FROM tx
            LEFT JOIN item_detail_invoices idi ON idi.uuid_detail_inv = tx.uuid_detail
            LEFT JOIN d_bills db ON db.uuid_detail = tx.uuid_detail
            LEFT JOIN transaction_bank_trans_d_s btd ON btd.uuid_detail_trans_bank = tx.uuid_detail
            GROUP BY tx.coa_id, tx.coa_code, tx.coa_name, tx.account_type, track_uuid, item_id_ref, bill_item_code
        ", [$startDt, $endExclDt]);

        $trackingFirstItems = ['PENDAPATAN HOTEL ONLY', 'BIAYA HOTEL', 'TIKET PESAWAT', 'BIAYA TIKET'];
        $pkgMap = [];
        $coaCatalog = [];

        foreach ($rawRows as $r) {
            $code = trim((string) ($r->coa_code ?: $r->coa_id));
            $name = trim((string) $r->coa_name);
            if ($coaFilter !== '' && stripos($code, $coaFilter) === false && stripos($name, $coaFilter) === false) {
                continue;
            }

            $itemName = '';
            if (!empty($r->item_id_ref) && isset($itemById[$r->item_id_ref])) {
                $itemName = trim((string) $itemById[$r->item_id_ref]);
            } elseif (!empty($r->bill_item_code) && isset($itemByCode[$r->bill_item_code])) {
                $itemName = trim((string) $itemByCode[$r->bill_item_code]);
            }
            $trackName = (!empty($r->track_uuid) && isset($trackMap[$r->track_uuid]))
                ? trim((string) $trackMap[$r->track_uuid])
                : '';

            if (in_array(strtoupper($itemName), $trackingFirstItems, true) && $trackName !== '') {
                $pkg = $trackName;
            } else {
                $pkg = ($trackName !== '') ? $trackName : ($itemName !== '' ? $itemName : 'Tanpa Paket');
            }

            if ($pkgFilter !== '' && stripos($pkg, $pkgFilter) === false) {
                continue;
            }

            $val = (float) $r->total;
            $pax = (float) $r->pax;
            $accType = (string) $r->account_type;

            if (!isset($coaCatalog[$code])) {
                $coaCatalog[$code] = [
                    'coa_id' => (int) $r->coa_id,
                    'coa_code' => $code,
                    'coa_name' => $name,
                    'label' => '[' . $code . '] ' . $name,
                    'account_type' => $accType,
                    'total' => 0.0,
                ];
            }
            $coaCatalog[$code]['total'] += $val;

            if (!isset($pkgMap[$pkg])) {
                $pkgMap[$pkg] = [
                    'package_name' => $pkg,
                    'is_total_row' => false,
                    'pax' => 0.0,
                    'total_trading_income' => 0.0,
                    'total_cost_of_sales' => 0.0,
                    'gross_profit' => 0.0,
                    'total_other_income' => 0.0,
                    'total_operating_expenses' => 0.0,
                    'net_profit' => 0.0,
                    'laba_per_pax' => 0.0,
                    'accounts' => [],
                ];
            }
            $pkgMap[$pkg]['pax'] += $pax;
            $pkgMap[$pkg]['accounts'][$code] = ($pkgMap[$pkg]['accounts'][$code] ?? 0.0) + $val;
            if ($accType === 'REVENUE') $pkgMap[$pkg]['total_trading_income'] += $val;
            elseif ($accType === 'DIRECTCOSTS') $pkgMap[$pkg]['total_cost_of_sales'] += $val;
            elseif ($accType === 'OTHERINCOME') $pkgMap[$pkg]['total_other_income'] += $val;
            elseif ($accType === 'EXPENSE') $pkgMap[$pkg]['total_operating_expenses'] += $val;
        }

        $incomeCols = [];
        $expenseCols = [];
        $opexCols = [];
        $otherIncCols = [];
        ksort($coaCatalog, SORT_NATURAL);
        $coaList = [];
        foreach ($coaCatalog as $c) {
            if (abs($c['total']) < 0.01) continue;
            $c['total'] = round($c['total'], 2);
            $coaList[] = $c;
            if ($c['account_type'] === 'REVENUE') $incomeCols[] = $c;
            elseif ($c['account_type'] === 'DIRECTCOSTS') $expenseCols[] = $c;
            elseif ($c['account_type'] === 'EXPENSE') $opexCols[] = $c;
            elseif ($c['account_type'] === 'OTHERINCOME') $otherIncCols[] = $c;
        }

        $totalRow = [
            'package_name' => 'TOTAL KONSOLIDASI',
            'is_total_row' => true,
            'pax' => 0.0,
            'total_trading_income' => 0.0,
            'total_cost_of_sales' => 0.0,
            'gross_profit' => 0.0,
            'total_other_income' => 0.0,
            'total_operating_expenses' => 0.0,
            'net_profit' => 0.0,
            'laba_per_pax' => 0.0,
            'accounts' => [],
        ];

        $finalRows = [];
        foreach ($pkgMap as $row) {
            $row['gross_profit'] = round($row['total_trading_income'] - $row['total_cost_of_sales'], 2);
            $row['net_profit'] = round($row['gross_profit'] + $row['total_other_income'] - $row['total_operating_expenses'], 2);
            $row['laba_per_pax'] = ($row['pax'] > 0) ? round($row['net_profit'] / $row['pax'], 2) : 0.0;
            $row['total_trading_income'] = round($row['total_trading_income'], 2);
            $row['total_cost_of_sales'] = round($row['total_cost_of_sales'], 2);
            $row['total_other_income'] = round($row['total_other_income'], 2);
            $row['total_operating_expenses'] = round($row['total_operating_expenses'], 2);

            $totalRow['pax'] += $row['pax'];
            $totalRow['total_trading_income'] += $row['total_trading_income'];
            $totalRow['total_cost_of_sales'] += $row['total_cost_of_sales'];
            $totalRow['total_other_income'] += $row['total_other_income'];
            $totalRow['total_operating_expenses'] += $row['total_operating_expenses'];
            foreach ($row['accounts'] as $acCode => $acVal) {
                $totalRow['accounts'][$acCode] = round(($totalRow['accounts'][$acCode] ?? 0.0) + $acVal, 2);
            }
            $finalRows[] = $row;
        }

        usort($finalRows, function ($a, $b) {
            return abs($b['total_trading_income']) <=> abs($a['total_trading_income']);
        });
        $totalRow['gross_profit'] = round($totalRow['total_trading_income'] - $totalRow['total_cost_of_sales'], 2);
        $totalRow['net_profit'] = round($totalRow['gross_profit'] + $totalRow['total_other_income'] - $totalRow['total_operating_expenses'], 2);
        $totalRow['laba_per_pax'] = ($totalRow['pax'] > 0) ? round($totalRow['net_profit'] / $totalRow['pax'], 2) : 0.0;

        return response()->json([
            'status' => true,
            'realtime' => true,
            'meta' => [
                'server_now_wib' => $now->format('Y-m-d H:i:s') . ' WIB',
                'period' => $period,
                'period_label' => $periodLabel,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'total_packages' => count($finalRows),
                'total_accounts' => count($coaList),
                'elapsed_ms' => (int) round((microtime(true) - $tStart) * 1000),
            ],
            'totals' => [
                'pax' => $totalRow['pax'],
                'trading_income' => round($totalRow['total_trading_income'], 2),
                'cost_of_sales' => round($totalRow['total_cost_of_sales'], 2),
                'gross_profit' => $totalRow['gross_profit'],
                'other_income' => round($totalRow['total_other_income'], 2),
                'operating_expenses' => round($totalRow['total_operating_expenses'], 2),
                'net_profit' => $totalRow['net_profit'],
                'laba_per_pax' => $totalRow['laba_per_pax'],
            ],
            'columns' => [
                'income_accounts' => $incomeCols,
                'expense_accounts' => $expenseCols,
                'opex_accounts' => $opexCols,
                'other_income_accounts' => $otherIncCols,
            ],
            'coa_accounts' => $coaList,
            'rows' => array_merge($finalRows, [$totalRow]),
        ]);
    }
}
