<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Http\Repository\MasterData\CoaRepo;
use App\Http\Repository\MasterData\TrackingRepo;
use App\Http\Repository\Transaction\TransCoaRepo;
use App\Models\Transaction\TransactionAllCoa;
use DB;
use Illuminate\Http\Request;
use App\Http\Repository\LogHistoryRepository;
use App\Traits\ApiResponse;
use Illuminate\Support\Carbon;
use Validator;

use Illuminate\Support\Str;

class ProfitLossController extends Controller
{
    use ApiResponse;

    protected $repo, $repo_coa, $tracing;

    public function __construct(TransCoaRepo $repo, CoaRepo $repo_coa, TrackingRepo $tracing)
    {
        $this->repo = $repo;
        $this->repo_coa = $repo_coa;
        $this->tracing = $tracing;
    }


    private function parseTrackingFilter($raw): array
    {
        if ($raw === null) {
            return [];
        }

        $parts = array_map('trim', explode(',', str_replace('?', '', $raw)));

        return array_values(array_filter($parts, function ($v) {
            return $v !== '';
        }));
    }

    public function profitAndLossDetailDataV2(Request $request, $account, $date_start, $date_end)
    {

    }


    //dengan penambahan id bill dan inv
    public function profitAndLossDetailDataCombine(Request $request, $account, $date_start, $date_end)
    {//detail support, tracking dan nama paket item
        // ── 1. Validasi tanggal (end dibuat exclusive, sama seperti getProfitAndLostV2) ──
        try {
            $start = Carbon::parse($date_start)->startOfDay();
            $endExclusive = Carbon::parse($date_end)->addDay()->startOfDay();
        } catch (\Exception $e) {
            return $this->error('Format tanggal tidak valid', 422);
        }

        if ($start->gte($endExclusive)) {
            return $this->error('date_start tidak boleh lebih besar dari date_end', 422);
        }

        // ── 2. Validasi & normalisasi filter parent ──────────────────────
        $validator = Validator::make($request->all(), [
            'nama_paket' => 'nullable',      // id item paket: scalar / array
            'nama_paket.*' => 'nullable|max:255',
            'tracking_divisi' => 'nullable',      // uuid tracking Divisi
            'tracking_divisi.*' => 'nullable|string|max:255',
            'tracking_paket_name' => 'nullable',      // uuid tracking Nama Paket
            'tracking_paket_name.*' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $paketIds = $this->normalizeList($request->input('nama_paket'));
        $filterDivisi = $this->normalizeList($request->input('tracking_divisi'));
        $filterTrackPaket = $this->normalizeList($request->input('tracking_paket_name'));

        $coa = DB::table('coas')->where('id', $account)->first();
        if (!$coa) {
            return $this->error('Akun COA tidak ditemukan', 404);
        }

        // Info item paket (code dipakai untuk matching d_bills.item_code)
        $paketRows = collect();
        $paketCodes = [];
        if (!empty($paketIds)) {
            $paketRows = DB::table('items_paket_all_from_xeros')
                ->whereIn('id', $paketIds)
                ->get(['id', 'code', 'nama_paket']);

            $paketCodes = $paketRows->pluck('code')->filter()->unique()->values()->all();
        }

        // Filter yang SAMA dengan laporan: item OR tracking; divisi AND paket tracking
        $detailFilter = $this->buildDetailFilterUnion($paketIds, $paketCodes, $filterDivisi, $filterTrackPaket);

        // Satu baris per kontak supaya join jamaah tidak menggandakan transaksi
        $jamaahSub = DB::table('data_jamaah_xeros')
            ->select('uuid_contact', DB::raw('MIN(full_name) as full_name'))
            ->whereNotNull('uuid_contact')
            ->where('uuid_contact', '<>', '')
            ->groupBy('uuid_contact');

        // ── 3. Query ─────────────────────────────────────────────────────
        $query = DB::table('transaction_all_coas as t');

        // Filter dipasang paling awal: hanya uuid_detail yang lolos filter yang diproses.
        // Fee overpay otomatis tidak ikut karena uuid_detail-nya tidak ada di tabel detail.
        if ($detailFilter !== null) {
            $query->joinSub($detailFilter, 'f', 'f.uuid_detail', '=', 't.uuid_detail');
        }

        $query
            // Invoice (ACCREC)
            ->leftJoin('item_detail_invoices as di', 'di.uuid_detail_inv', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'di.parent_inv_id')
            // Bill (ACCPAY)
            ->leftJoin('d_bills as db', 'db.uuid_detail', '=', 't.uuid_detail')
            ->leftJoin('p_bills as pb', 'pb.id', '=', 'db.bills_parent_id')
            ->leftJoin('data_jamaah_xeros as jb', 'jb.id', '=', 'pb.uuid_from')
            // Bank (receive & spend)
            ->leftJoin('transaction_bank_trans_d_s as dtbi', 'dtbi.uuid_detail_trans_bank', '=', 't.uuid_detail')
            ->leftJoin('transaction_bank_trans_p_s as ptbi', 'ptbi.id', '=', 'dtbi.trans_bank_parent_id')
            // Fee overpay
            ->leftJoin('fee_overpays as fo', 'fo.uuid_details_feeoverpay', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as fi', 'fi.id', '=', 'fo.invoice_id')
            ->leftJoinSub($jamaahSub, 'jamaah_bank', 'jamaah_bank.uuid_contact', '=', 'ptbi.uuid_to')
            ->leftJoinSub($jamaahSub, 'jamaah_invoice', 'jamaah_invoice.uuid_contact', '=', 'inv.uuid_contact')
            ->leftJoinSub($jamaahSub, 'jamaah_fee', 'jamaah_fee.uuid_contact', '=', 'fi.uuid_contact')

            ->leftJoin('users as u_inv', 'u_inv.id', '=', 'inv.created_by')
            ->leftJoin('users as u_bill', 'u_bill.id', '=', 'pb.created_by')
            ->leftJoin('users as u_bank', 'u_bank.id', '=', 'ptbi.created_by')
            ->leftJoin('users as u_fee', 'u_fee.id', '=', 'fi.created_by')

            ->where('t.uuid_coa', $account)
            ->where('t.date_transaction', '>=', $start->toDateTimeString())
            ->where('t.date_transaction', '<', $endExclusive->toDateTimeString());

        $transactions = $query
            ->selectRaw("
            t.id,
            t.date_transaction,
            t.base_nominal as nominal,
            t.is_speend,
            t.uuid_detail,
            inv.id as invoice_parent_id,
            pb.id  as bill_parent_id,
            ptbi.id as bank_parent_id,
            ptbi.bank_id_xero as bank_id_xero,
            fi.id  as fee_invoice_id,
            inv.invoice_number,
            inv.reference as invoice_reference,
            pb.reference as bill_reference,
            ptbi.reference as bank_reference,
            di.desc as invoice_desc,
            db.desc as bill_desc,
            dtbi.desc as bank_desc,
            fi.invoice_number as fee_invoice_number,
            fo.reference as fee_reference,
            fo.bank_tujuan_jamaah_rek as fee_rek,
            u_inv.name  as invoice_creator,
            u_bill.name as bill_creator,
            u_bank.name as bank_creator,
            u_fee.name  as fee_creator,
            CASE
                WHEN di.id IS NOT NULL THEN jamaah_invoice.full_name
                WHEN db.id IS NOT NULL THEN jb.full_name
                WHEN dtbi.id IS NOT NULL THEN jamaah_bank.full_name
                WHEN fo.id IS NOT NULL THEN jamaah_fee.full_name
                ELSE NULL
            END as jamaah_name,
            CASE
                WHEN di.id IS NOT NULL THEN 'invoice'
                WHEN db.id IS NOT NULL THEN 'bill'
                WHEN dtbi.id IS NOT NULL THEN 'bank'
                WHEN fo.id IS NOT NULL THEN 'fee'
                ELSE NULL
            END as source
        ")
            ->orderBy('t.date_transaction')
            ->orderBy('t.id')
            ->get()
            ->unique('id')
            ->values();

        // ── 4. Tanda +/- (sama dengan getProfitAndLostV2) ────────────────
        $isRevenue = in_array(
            strtoupper((string) $coa->account_type),
            ['REVENUE', 'SALES', 'OTHERINCOME'],
            true
        );

        $total = 0.0;

        $items = $transactions->map(function ($t) use ($isRevenue, &$total) {
            $nominal = (float) $t->nominal;

            $signed = $isRevenue
                ? ((int) $t->is_speend === 0 ? $nominal : -$nominal)
                : ((int) $t->is_speend === 1 ? $nominal : -$nominal);

            $total += $signed;

            switch ($t->source) {
                case 'invoice':
                    $reference = $t->invoice_number ?? $t->invoice_reference;
                    $desc = $t->invoice_desc;
                    $createdBy = $t->invoice_creator;
                    break;

                case 'bill':
                    $reference = $t->bill_reference;
                    $desc = $t->bill_desc;
                    $createdBy = $t->bill_creator;
                    break;

                case 'bank':
                    $reference = $t->bank_reference;
                    $desc = $t->bank_desc;
                    $createdBy = $t->bank_creator;
                    break;

                case 'fee':
                    $reference = $t->fee_invoice_number ?? $t->fee_reference;
                    $desc = 'Fee overpay' . ($t->fee_rek ? ' ke ' . $t->fee_rek : '');
                    $createdBy = $t->fee_creator;
                    break;

                default:
                    $reference = null;
                    $desc = null;
                    $createdBy = null;
            }

            // Data untuk link ke dokumen sumber (dibentuk jadi URL di view)
            switch ($t->source) {
                case 'invoice':
                    $link = ['type' => 'invoice', 'id' => $t->invoice_parent_id];
                    break;
                case 'bill':
                    $link = ['type' => 'bill', 'id' => $t->bill_parent_id];
                    break;
                case 'bank':
                    $link = ['type' => 'bank', 'id' => $t->bank_parent_id, 'bank_id_xero' => $t->bank_id_xero];
                    break;
                case 'fee':
                    $link = ['type' => 'fee', 'id' => $t->fee_invoice_id];
                    break;
                default:
                    $link = null;
            }
            if ($link !== null && empty($link['id'])) {
                $link = null;
            }

            $parts = array_filter([$t->jamaah_name, $desc], function ($v) {
                return $v !== null && trim($v) !== '';
            });

            return [
                'date' => $t->date_transaction,
                'nominal' => $signed,
                'reference' => $reference,
                'description' => count($parts) ? implode(' - ', $parts) : null,
                'source' => $t->source,
                'created_by' => $createdBy,
                'link' => $link,
            ];
        })->values();

        return $this->autoResponse([
            'coa' => ['id' => $coa->id, 'name' => $coa->name, 'account_type' => $coa->account_type],
            'period' => ['date_start' => $date_start, 'date_end' => $date_end],

            // Filter aktif (opsional dipakai di view detail untuk menampilkan badge)
            'filters' => [
                'nama_paket' => $paketRows->map(fn($p) => [
                    'id' => $p->id,
                    'nama_paket' => $p->nama_paket,
                ])->values(),
                'tracking_divisi' => !empty($filterDivisi)
                    ? $this->tracing->getUUIDKategory('Divisi', $filterDivisi)
                    : [],
                'tracking_paket_name' => !empty($filterTrackPaket)
                    ? $this->tracing->getUUIDKategory('Nama Paket', $filterTrackPaket)
                    : [],
            ],

            'transactions' => $items,
            'total' => $total,
        ]);
    }


    //old sebelum penambahan id bill dan inv
    public function profitAndLossDetailDataCombineV1(Request $request, $account, $date_start, $date_end)
    {//detail support, tracking dan nama paket item
        // ── 1. Validasi tanggal (end dibuat exclusive, sama seperti getProfitAndLostV2) ──
        try {
            $start = Carbon::parse($date_start)->startOfDay();
            $endExclusive = Carbon::parse($date_end)->addDay()->startOfDay();
        } catch (\Exception $e) {
            return $this->error('Format tanggal tidak valid', 422);
        }

        if ($start->gte($endExclusive)) {
            return $this->error('date_start tidak boleh lebih besar dari date_end', 422);
        }

        // ── 2. Validasi & normalisasi filter parent ──────────────────────
        $validator = Validator::make($request->all(), [
            'nama_paket' => 'nullable',      // id item paket: scalar / array
            'nama_paket.*' => 'nullable|max:255',
            'tracking_divisi' => 'nullable',      // uuid tracking Divisi
            'tracking_divisi.*' => 'nullable|string|max:255',
            'tracking_paket_name' => 'nullable',      // uuid tracking Nama Paket
            'tracking_paket_name.*' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $paketIds = $this->normalizeList($request->input('nama_paket'));
        $filterDivisi = $this->normalizeList($request->input('tracking_divisi'));
        $filterTrackPaket = $this->normalizeList($request->input('tracking_paket_name'));

        $coa = DB::table('coas')->where('id', $account)->first();
        if (!$coa) {
            return $this->error('Akun COA tidak ditemukan', 404);
        }

        // Info item paket (code dipakai untuk matching d_bills.item_code)
        $paketRows = collect();
        $paketCodes = [];
        if (!empty($paketIds)) {
            $paketRows = DB::table('items_paket_all_from_xeros')
                ->whereIn('id', $paketIds)
                ->get(['id', 'code', 'nama_paket']);

            $paketCodes = $paketRows->pluck('code')->filter()->unique()->values()->all();
        }

        // Filter yang SAMA dengan laporan: item OR tracking; divisi AND paket tracking
        $detailFilter = $this->buildDetailFilterUnion($paketIds, $paketCodes, $filterDivisi, $filterTrackPaket);

        // Satu baris per kontak supaya join jamaah tidak menggandakan transaksi
        $jamaahSub = DB::table('data_jamaah_xeros')
            ->select('uuid_contact', DB::raw('MIN(full_name) as full_name'))
            ->whereNotNull('uuid_contact')
            ->where('uuid_contact', '<>', '')
            ->groupBy('uuid_contact');

        // ── 3. Query ─────────────────────────────────────────────────────
        $query = DB::table('transaction_all_coas as t');

        // Filter dipasang paling awal: hanya uuid_detail yang lolos filter yang diproses.
        // Fee overpay otomatis tidak ikut karena uuid_detail-nya tidak ada di tabel detail.
        if ($detailFilter !== null) {
            $query->joinSub($detailFilter, 'f', 'f.uuid_detail', '=', 't.uuid_detail');
        }

        $query
            // Invoice (ACCREC)
            ->leftJoin('item_detail_invoices as di', 'di.uuid_detail_inv', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'di.parent_inv_id')
            // Bill (ACCPAY)
            ->leftJoin('d_bills as db', 'db.uuid_detail', '=', 't.uuid_detail')
            ->leftJoin('p_bills as pb', 'pb.id', '=', 'db.bills_parent_id')
            ->leftJoin('data_jamaah_xeros as jb', 'jb.id', '=', 'pb.uuid_from')
            // Bank (receive & spend)
            ->leftJoin('transaction_bank_trans_d_s as dtbi', 'dtbi.uuid_detail_trans_bank', '=', 't.uuid_detail')
            ->leftJoin('transaction_bank_trans_p_s as ptbi', 'ptbi.id', '=', 'dtbi.trans_bank_parent_id')
            // Fee overpay
            ->leftJoin('fee_overpays as fo', 'fo.uuid_details_feeoverpay', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as fi', 'fi.id', '=', 'fo.invoice_id')
            ->leftJoinSub($jamaahSub, 'jamaah_bank', 'jamaah_bank.uuid_contact', '=', 'ptbi.uuid_to')
            ->leftJoinSub($jamaahSub, 'jamaah_invoice', 'jamaah_invoice.uuid_contact', '=', 'inv.uuid_contact')
            ->leftJoinSub($jamaahSub, 'jamaah_fee', 'jamaah_fee.uuid_contact', '=', 'fi.uuid_contact')

            ->leftJoin('users as u_inv', 'u_inv.id', '=', 'inv.created_by')
            ->leftJoin('users as u_bill', 'u_bill.id', '=', 'pb.created_by')
            ->leftJoin('users as u_bank', 'u_bank.id', '=', 'ptbi.created_by')
            ->leftJoin('users as u_fee', 'u_fee.id', '=', 'fi.created_by')

            ->where('t.uuid_coa', $account)
            ->where('t.date_transaction', '>=', $start->toDateTimeString())
            ->where('t.date_transaction', '<', $endExclusive->toDateTimeString());

        $transactions = $query
            ->selectRaw("
            t.id,
            t.date_transaction,
            t.base_nominal as nominal,
            t.is_speend,
            t.uuid_detail,
            inv.invoice_number,
            inv.reference as invoice_reference,
            pb.reference as bill_reference,
            ptbi.reference as bank_reference,
            di.desc as invoice_desc,
            db.desc as bill_desc,
            dtbi.desc as bank_desc,
            fi.invoice_number as fee_invoice_number,
            fo.reference as fee_reference,
            fo.bank_tujuan_jamaah_rek as fee_rek,
            u_inv.name  as invoice_creator,
            u_bill.name as bill_creator,
            u_bank.name as bank_creator,
            u_fee.name  as fee_creator,
            CASE
                WHEN di.id IS NOT NULL THEN jamaah_invoice.full_name
                WHEN db.id IS NOT NULL THEN jb.full_name
                WHEN dtbi.id IS NOT NULL THEN jamaah_bank.full_name
                WHEN fo.id IS NOT NULL THEN jamaah_fee.full_name
                ELSE NULL
            END as jamaah_name,
            CASE
                WHEN di.id IS NOT NULL THEN 'invoice'
                WHEN db.id IS NOT NULL THEN 'bill'
                WHEN dtbi.id IS NOT NULL THEN 'bank'
                WHEN fo.id IS NOT NULL THEN 'fee'
                ELSE NULL
            END as source
        ")
            ->orderBy('t.date_transaction')
            ->orderBy('t.id')
            ->get()
            ->unique('id')
            ->values();

        // ── 4. Tanda +/- (sama dengan getProfitAndLostV2) ────────────────
        $isRevenue = in_array(
            strtoupper((string) $coa->account_type),
            ['REVENUE', 'SALES', 'OTHERINCOME'],
            true
        );

        $total = 0.0;

        $items = $transactions->map(function ($t) use ($isRevenue, &$total) {
            $nominal = (float) $t->nominal;

            $signed = $isRevenue
                ? ((int) $t->is_speend === 0 ? $nominal : -$nominal)
                : ((int) $t->is_speend === 1 ? $nominal : -$nominal);

            $total += $signed;

            switch ($t->source) {
                case 'invoice':
                    $reference = $t->invoice_number ?? $t->invoice_reference;
                    $desc = $t->invoice_desc;
                    $createdBy = $t->invoice_creator;
                    break;

                case 'bill':
                    $reference = $t->bill_reference;
                    $desc = $t->bill_desc;
                    $createdBy = $t->bill_creator;
                    break;

                case 'bank':
                    $reference = $t->bank_reference;
                    $desc = $t->bank_desc;
                    $createdBy = $t->fee_creator;
                    break;

                case 'fee':
                    $reference = $t->fee_invoice_number ?? $t->fee_reference;
                    $desc = 'Fee overpay' . ($t->fee_rek ? ' ke ' . $t->fee_rek : '');
                    $createdBy = $t->fee_creator;
                    break;

                default:
                    $reference = null;
                    $desc = null;
                    $createdBy = null;
            }

            $parts = array_filter([$t->jamaah_name, $desc], function ($v) {
                return $v !== null && trim($v) !== '';
            });

            return [
                'date' => $t->date_transaction,
                'nominal' => $signed,
                'reference' => $reference,
                'description' => count($parts) ? implode(' - ', $parts) : null,
                'source' => $t->source,
                'created_by' => $createdBy,
            ];
        })->values();

        return $this->autoResponse([
            'coa' => ['id' => $coa->id, 'name' => $coa->name, 'account_type' => $coa->account_type],
            'period' => ['date_start' => $date_start, 'date_end' => $date_end],

            // Filter aktif (opsional dipakai di view detail untuk menampilkan badge)
            'filters' => [
                'nama_paket' => $paketRows->map(fn($p) => [
                    'id' => $p->id,
                    'nama_paket' => $p->nama_paket,
                ])->values(),
                'tracking_divisi' => !empty($filterDivisi)
                    ? $this->tracing->getUUIDKategory('Divisi', $filterDivisi)
                    : [],
                'tracking_paket_name' => !empty($filterTrackPaket)
                    ? $this->tracing->getUUIDKategory('Nama Paket', $filterTrackPaket)
                    : [],
            ],

            'transactions' => $items,
            'total' => $total,
        ]);
    }

    public function profitAndLossDetailData(Request $request, $account, $date_start, $date_end)
    {
        // ── 1. Validasi tanggal ──────────────────────────────────────────
        try {
            $start = Carbon::parse($date_start)->startOfDay();
            $end = Carbon::parse($date_end)->endOfDay();
        } catch (\Exception $e) {
            return $this->error('Format tanggal tidak valid', 422);
        }

        if ($start->gt($end)) {
            return $this->error('date_start tidak boleh lebih besar dari date_end', 422);
        }

        $filterPaket = $this->parseTrackingFilter($request->query('track_paket'));
        $filterDivisi = $this->parseTrackingFilter($request->query('track_divisi'));
        $hasTracking = count($filterDivisi) > 0 || count($filterPaket) > 0;

        $coa = DB::table('coas')->where('id', $account)->first();
        if (!$coa) {
            return $this->error('Akun COA tidak ditemukan', 404);
        }

        // Satu baris per kontak supaya join jamaah tidak menggandakan transaksi
        $jamaahSub = DB::table('data_jamaah_xeros')
            ->select('uuid_contact', DB::raw('MIN(full_name) as full_name'))
            ->whereNotNull('uuid_contact')
            ->where('uuid_contact', '<>', '')
            ->groupBy('uuid_contact');

        // ── 2. Query: sumber sama dengan getHome ─────────────────────────
        $query = DB::table('transaction_all_coas as t')
            // Invoice (ACCREC)
            ->leftJoin('item_detail_invoices as di', 'di.uuid_detail_inv', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'di.parent_inv_id')
            // Bill (ACCPAY)
            ->leftJoin('d_bills as db', 'db.uuid_detail', '=', 't.uuid_detail')
            ->leftJoin('p_bills as pb', 'pb.id', '=', 'db.bills_parent_id')
            ->leftJoin('data_jamaah_xeros as jb', 'jb.id', '=', 'pb.uuid_from')
            // Bank (receive & spend)
            ->leftJoin('transaction_bank_trans_d_s as dtbi', 'dtbi.uuid_detail_trans_bank', '=', 't.uuid_detail')
            ->leftJoin('transaction_bank_trans_p_s as ptbi', 'ptbi.id', '=', 'dtbi.trans_bank_parent_id')
            // Fee overpay
            ->leftJoin('fee_overpays as fo', 'fo.uuid_details_feeoverpay', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as fi', 'fi.id', '=', 'fo.invoice_id')
            ->leftJoinSub($jamaahSub, 'jamaah_bank', 'jamaah_bank.uuid_contact', '=', 'ptbi.uuid_to')
            ->leftJoinSub($jamaahSub, 'jamaah_invoice', 'jamaah_invoice.uuid_contact', '=', 'inv.uuid_contact')
            ->leftJoinSub($jamaahSub, 'jamaah_fee', 'jamaah_fee.uuid_contact', '=', 'fi.uuid_contact')
            ->where('t.uuid_coa', $account)
            ->where('t.date_transaction', '>=', $start->toDateTimeString())
            ->where('t.date_transaction', '<=', $end->toDateTimeString())
            ->where(function ($src) {
                $src->whereNotNull('di.id')
                    ->orWhereNotNull('db.id')
                    ->orWhereNotNull('dtbi.id')
                    ->orWhereNotNull('fo.id');
            });

        if ($hasTracking) {
            // Fee overpay tidak punya tracking divisi/paket, jadi dikecualikan
            $query->whereNull('fo.id');
        }

        if (count($filterDivisi) > 0) {
            $query->where(function ($sub) use ($filterDivisi) {
                $sub->whereIn('di.divisi_travel_tracking_uuid', $filterDivisi)
                    ->orWhereIn('db.divisi_travel_tracking_uuid', $filterDivisi)
                    ->orWhereIn('dtbi.divisi_travel_tracking_uuid', $filterDivisi);
            });
        }

        if (count($filterPaket) > 0) {
            $query->where(function ($sub) use ($filterPaket) {
                $sub->whereIn('di.paket_tracking_uuid', $filterPaket)
                    ->orWhereIn('db.paket_tracking_uuid', $filterPaket)
                    ->orWhereIn('dtbi.paket_tracking_uuid', $filterPaket);
            });
        }

        $transactions = $query
            ->selectRaw("
            t.id,
            t.date_transaction,
            t.base_nominal as nominal,
            t.is_speend,
            t.uuid_detail,
            inv.invoice_number,
            inv.reference as invoice_reference,
            pb.reference as bill_reference,
            ptbi.reference as bank_reference,
            di.desc as invoice_desc,
            db.desc as bill_desc,
            dtbi.desc as bank_desc,
            fi.invoice_number as fee_invoice_number,
            fo.reference as fee_reference,
            fo.bank_tujuan_jamaah_rek as fee_rek,
            CASE
                WHEN di.id IS NOT NULL THEN jamaah_invoice.full_name
                WHEN db.id IS NOT NULL THEN jb.full_name
                WHEN dtbi.id IS NOT NULL THEN jamaah_bank.full_name
                WHEN fo.id IS NOT NULL THEN jamaah_fee.full_name
                ELSE NULL
            END as jamaah_name,
            CASE
                WHEN di.id IS NOT NULL THEN 'invoice'
                WHEN db.id IS NOT NULL THEN 'bill'
                WHEN dtbi.id IS NOT NULL THEN 'bank'
                WHEN fo.id IS NOT NULL THEN 'fee'
                ELSE NULL
            END as source
        ")
            ->orderBy('t.date_transaction')
            ->orderBy('t.id')
            ->get()
            ->unique('id')
            ->values();

        // ── 3. Tanda +/- (sama dengan getHome) ───────────────────────────
        $isRevenue = in_array(
            strtoupper((string) $coa->account_type),
            ['REVENUE', 'SALES', 'OTHERINCOME'],
            true
        );

        $total = 0.0;

        $items = $transactions->map(function ($t) use ($isRevenue, &$total) {
            $nominal = (float) $t->nominal;

            $signed = $isRevenue
                ? ((int) $t->is_speend === 0 ? $nominal : -$nominal)
                : ((int) $t->is_speend === 1 ? $nominal : -$nominal);

            $total += $signed;

            switch ($t->source) {
                case 'invoice':
                    $reference = $t->invoice_number ?? $t->invoice_reference;
                    $desc = $t->invoice_desc;
                    break;

                case 'bill':
                    $reference = $t->bill_reference;
                    $desc = $t->bill_desc;
                    break;

                case 'bank':
                    $reference = $t->bank_reference;
                    $desc = $t->bank_desc;
                    break;

                case 'fee':
                    $reference = $t->fee_invoice_number ?? $t->fee_reference;
                    $desc = 'Fee overpay' . ($t->fee_rek ? ' ke ' . $t->fee_rek : '');
                    break;

                default:
                    $reference = null;
                    $desc = null;
            }

            $parts = array_filter([$t->jamaah_name, $desc], function ($v) {
                return $v !== null && trim($v) !== '';
            });

            return [
                'date' => $t->date_transaction,
                'nominal' => $signed,
                'reference' => $reference,
                'description' => count($parts) ? implode(' - ', $parts) : null,
                'source' => $t->source,
            ];
        })->values();

        return $this->autoResponse([
            'coa' => ['id' => $coa->id, 'name' => $coa->name, 'account_type' => $coa->account_type],
            'period' => ['date_start' => $date_start, 'date_end' => $date_end],
            'transactions' => $items,
            'total' => $total,
        ]);
    }

    public function profitAndLossDetailDataOld(Request $request, $account, $date_start, $date_end)
    {
        // ── 1. Validasi tanggal ──────────────────────────────────────────
        try {
            $start = Carbon::parse($date_start)->startOfDay();
            $end = Carbon::parse($date_end)->endOfDay();
        } catch (\Exception $e) {
            return $this->error('Format tanggal tidak valid', 422);
        }

        if ($start->gt($end)) {
            return $this->error('date_start tidak boleh lebih besar dari date_end', 422);
        }

        $filterPaket = $this->parseTrackingFilter($request->query('track_paket'));
        $filterDivisi = $this->parseTrackingFilter($request->query('track_divisi'));
        $hasTracking = count($filterDivisi) > 0 || count($filterPaket) > 0;

        $coa = DB::table('coas')->where('id', $account)->first();

        if (!$coa) {
            return $this->error('Akun COA tidak ditemukan', 404);
        }

        // Satu baris per kontak supaya join jamaah tidak menggandakan transaksi
        $jamaahSub = DB::table('data_jamaah_xeros')
            ->select('uuid_contact', DB::raw('MIN(full_name) as full_name'))
            ->whereNotNull('uuid_contact')
            ->where('uuid_contact', '<>', '')
            ->groupBy('uuid_contact');

        // ── 2. Query ─────────────────────────────────────────────────────
        // Sumber: invoice receivable, receive money, dan fee overpay
        $query = DB::table('transaction_all_coas as t')
            ->leftJoin('item_detail_invoices as di', 'di.uuid_detail_inv', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'di.parent_inv_id')
            ->leftJoin('transaction_bank_trans_d_s as dtbi', 'dtbi.uuid_detail_trans_bank', '=', 't.uuid_detail')
            ->leftJoin('transaction_bank_trans_p_s as ptbi', 'ptbi.id', '=', 'dtbi.trans_bank_parent_id')
            ->leftJoin('fee_overpays as fo', 'fo.uuid_details_feeoverpay', '=', 't.uuid_detail')
            ->leftJoin('invoices_all_from_xeros as fi', 'fi.id', '=', 'fo.invoice_id')
            ->leftJoinSub($jamaahSub, 'jamaah_bank', 'jamaah_bank.uuid_contact', '=', 'ptbi.uuid_to')
            ->leftJoinSub($jamaahSub, 'jamaah_invoice', 'jamaah_invoice.uuid_contact', '=', 'inv.uuid_contact')
            ->leftJoinSub($jamaahSub, 'jamaah_fee', 'jamaah_fee.uuid_contact', '=', 'fi.uuid_contact')
            ->where('t.uuid_coa', $account)
            ->where('t.date_transaction', '>=', $start->toDateTimeString())
            ->where('t.date_transaction', '<=', $end->toDateTimeString())
            ->where(function ($src) {
                // Sumber 1: invoice receivable authorised/paid (sesuai P&L Xero)
                $src->where(function ($inv) {
                    $inv->whereNotNull('di.id')
                        ->whereIn('inv.status', ['AUTHORISED', 'PAID']);
                })
                    // Sumber 2: receive money (uang masuk)
                    ->orWhere(function ($bank) {
                    $bank->whereNotNull('dtbi.id')
                        ->where('t.is_speend', 0);
                })
                    // Sumber 3: fee overpay (tanpa detail, tanpa tracking)
                    ->orWhereNotNull('fo.id');
            });

        if ($hasTracking) {
            // Fee overpay tidak punya tracking divisi/paket, jadi dikecualikan
            $query->whereNull('fo.id');
        }

        if (count($filterDivisi) > 0) {
            $query->where(function ($sub) use ($filterDivisi) {
                $sub->whereIn('di.divisi_travel_tracking_uuid', $filterDivisi)
                    ->orWhereIn('dtbi.divisi_travel_tracking_uuid', $filterDivisi);
            });
        }

        if (count($filterPaket) > 0) {
            $query->where(function ($sub) use ($filterPaket) {
                $sub->whereIn('di.paket_tracking_uuid', $filterPaket)
                    ->orWhereIn('dtbi.paket_tracking_uuid', $filterPaket);
            });
        }

        $transactions = $query
            ->selectRaw("
            t.id,
            t.date_transaction,
            t.base_nominal as nominal,
            t.is_speend,
            t.uuid_detail,
            inv.invoice_number,
            inv.reference as invoice_reference,
            ptbi.reference as bank_reference,
            di.desc as invoice_desc,
            dtbi.desc as bank_desc,
            fi.invoice_number as fee_invoice_number,
            fo.reference as fee_reference,
            fo.bank_tujuan_jamaah_rek as fee_rek,
            CASE
                WHEN di.id IS NOT NULL THEN jamaah_invoice.full_name
                WHEN dtbi.id IS NOT NULL THEN jamaah_bank.full_name
                WHEN fo.id IS NOT NULL THEN jamaah_fee.full_name
                ELSE NULL
            END as jamaah_name,
            CASE
                WHEN di.id IS NOT NULL THEN 'invoice'
                WHEN dtbi.id IS NOT NULL THEN 'bank'
                WHEN fo.id IS NOT NULL THEN 'fee'
                ELSE NULL
            END as source
        ")
            ->orderBy('t.date_transaction')
            ->orderBy('t.id')
            ->get()
            ->unique('id')   // pengaman: satu baris per transaksi
            ->values();

        // ── 3. Tanda +/- ─────────────────────────────────────────────────
        $isRevenue = in_array(
            strtoupper((string) $coa->account_type),
            ['REVENUE', 'SALES', 'OTHERINCOME'],
            true
        );

        $total = 0.0;

        $items = $transactions->map(function ($t) use ($isRevenue, &$total) {
            $nominal = (float) $t->nominal;

            $signed = $isRevenue
                ? ((int) $t->is_speend === 0 ? $nominal : -$nominal)
                : ((int) $t->is_speend === 1 ? $nominal : -$nominal);

            $total += $signed;

            // Referensi & deskripsi per sumber
            switch ($t->source) {
                case 'invoice':
                    $reference = $t->invoice_number ?? $t->invoice_reference;
                    $desc = $t->invoice_desc;
                    break;

                case 'bank':
                    $reference = $t->bank_reference;
                    $desc = $t->bank_desc;
                    break;

                case 'fee':
                    $reference = $t->fee_invoice_number ?? $t->fee_reference;
                    $desc = 'Fee overpay' . ($t->fee_rek ? ' ke ' . $t->fee_rek : '');
                    break;

                default:
                    $reference = null;
                    $desc = null;
            }

            $parts = array_filter([$t->jamaah_name, $desc], function ($v) {
                return $v !== null && trim($v) !== '';
            });

            return [
                'date' => $t->date_transaction,
                'nominal' => $signed,
                'reference' => $reference,
                'description' => count($parts) ? implode(' - ', $parts) : null,
                'source' => $t->source,
            ];
        })->values();

        return $this->autoResponse([
            'coa' => ['id' => $coa->id, 'name' => $coa->name, 'account_type' => $coa->account_type],
            'period' => ['date_start' => $date_start, 'date_end' => $date_end],
            'transactions' => $items,
            'total' => $total,
        ]);
    }

    // public function profitAndLossDetailDataOLd1(Request $request, $account, $date_start, $date_end)
    // {
    //     $track_paket = $request->query('track_paket');
    //     $track_divisi = $request->query('track_divisi');

    //     if ($track_paket !== null) {
    //         $track_paket = str_replace('?', '', $track_paket);
    //     }

    //     if ($track_divisi !== null) {
    //         $track_divisi = str_replace('?', '', $track_divisi);
    //     }

    //     $filterPaket = $track_paket ? explode(',', $track_paket) : [];
    //     $filterDivisi = $track_divisi ? explode(',', $track_divisi) : [];

    //     $coa = DB::table('coas')->where('id', $account)->first();

    //     if (!$coa) {
    //         return $this->error('Akun COA tidak ditemukan', 404);
    //     }

    //     $query = DB::table('transaction_all_coas as t')
    //         ->leftJoin('item_detail_invoices as di', 'di.uuid_detail_inv', '=', 't.uuid_detail')
    //         ->leftJoin('invoices_all_from_xeros as inv', 'inv.id', '=', 'di.parent_inv_id')
    //         ->leftJoin('d_bills as dbi', 'dbi.uuid_detail', '=', 't.uuid_detail')
    //         ->leftJoin('p_bills as pbi', 'pbi.id', '=', 'dbi.bills_parent_id')
    //         ->leftJoin('transaction_bank_trans_d_s as dtbi', 'dtbi.uuid_detail_trans_bank', '=', 't.uuid_detail')
    //         ->leftJoin('transaction_bank_trans_p_s as ptbi', 'ptbi.id', '=', 'dtbi.trans_bank_parent_id')
    //         // ->Join('data_jamaah_xeros as dtj', 'dtj.uuid_contact', '=', 'ptbi.uuid_to')
    //         // ->Join('data_jamaah_xeros as dtj', 'dtj.uuid_contact', '=', 'pbi.uuid_from')
    //         // ->Join('data_jamaah_xeros as dtj', 'dtj.uuid_contact', '=', 'inv.contact_id')
    //         ->where('t.uuid_coa', $account)
    //         ->whereBetween('t.date_transaction', [$date_start, $date_end]);

    //     if (count($filterDivisi) > 0) {
    //         $query->where(function ($sub) use ($filterDivisi) {
    //             $sub->whereIn('di.divisi_travel_tracking_uuid', $filterDivisi)
    //                 ->orWhereIn('dbi.divisi_travel_tracking_uuid', $filterDivisi)
    //                 ->orWhereIn('dtbi.divisi_travel_tracking_uuid', $filterDivisi);
    //         });
    //     }

    //     if (count($filterPaket) > 0) {
    //         $query->where(function ($sub) use ($filterPaket) {
    //             $sub->whereIn('di.paket_tracking_uuid', $filterPaket)
    //                 ->orWhereIn('dbi.paket_tracking_uuid', $filterPaket)
    //                 ->orWhereIn('dtbi.paket_tracking_uuid', $filterPaket);
    //         });
    //     }

    //     $transactions = $query
    //         ->selectRaw('
    //         t.id,
    //         t.date_transaction,
    //         t.base_nominal   as nominal,
    //         t.is_speend,
    //         t.uuid_detail,
    //         inv.invoice_number,                 -- ⚠️ sesuaikan nama kolom no. invoice
    //         pbi.reference     as bill_reference, -- ⚠️ sesuaikan nama kolom no. bill
    //         ptbi.reference    as bank_reference,
    //         di.desc           as invoice_desc,   -- ⚠️ sesuaikan kalau nama kolomnya beda
    //         dbi.desc          as bill_desc,      -- ⚠️ sesuaikan kalau nama kolomnya beda
    //         dtbi.desc         as bank_desc,
    //         CASE
    //             WHEN di.id IS NOT NULL THEN \'invoice\'
    //             WHEN dbi.id IS NOT NULL THEN \'bill\'
    //             WHEN dtbi.id IS NOT NULL THEN \'bank\'
    //             ELSE NULL
    //         END as source
    //     ')
    //         ->orderBy('t.date_transaction')
    //         ->get();

    //     $isRevenue = $coa->account_type === 'REVENUE';
    //     $total = 0;

    //     $items = $transactions->map(function ($t) use ($isRevenue, &$total) {
    //         $signed = $isRevenue
    //             ? ($t->is_speend == 0 ? $t->nominal : -$t->nominal)
    //             : ($t->is_speend == 1 ? $t->nominal : -$t->nominal);
    //         $total += $signed;

    //         return [
    //             'date' => $t->date_transaction,
    //             'nominal' => (float) $signed,
    //             'reference' => $t->invoice_number ?? $t->bill_reference ?? $t->bank_reference,
    //             'description' => $t->invoice_desc ?? $t->bill_desc ?? $t->bank_desc,
    //             'source' => $t->source,
    //         ];
    //     })->values();

    //     return $this->autoResponse([
    //         'coa' => ['id' => $coa->id, 'name' => $coa->name, 'account_type' => $coa->account_type],
    //         'period' => ['date_start' => $date_start, 'date_end' => $date_end],
    //         'transactions' => $items,
    //         'total' => (float) $total,
    //     ]);
    // }

    /**
     * Normalisasi input scalar / array -> array string bersih & unik.
     */
    private function normalizeList($raw): array
    {
        return collect(is_array($raw) ? $raw : [$raw])
            ->filter(fn($v) => is_scalar($v))
            ->map(fn($v) => trim((string) $v))
            ->filter(fn($v) => $v !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Subquery daftar uuid_detail yang lolos filter item paket dan/atau tracking.
     * Semua kondisi (item + divisi + paket tracking) diterapkan pada BARIS DETAIL
     * YANG SAMA (AND). Antar sumber (invoice / bill / bank) digabung UNION.
     * Return null jika tidak ada filter sama sekali.
     *
     * Bisa dipakai ulang di endpoint detail supaya angkanya selalu konsisten.
     */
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

    /*
   <?php

/*
 * Tempel di controller yang SAMA dengan getProfitAndLostV2Combine
 * (butuh: normalizeList(), buildDetailFilterUnion(), $this->tracing, autoResponse(), error()).
 *
 * Perubahan dari V2:
 *  - Jika "nama_paket" (item) dan/atau "tracking_paket_name" dipilih, laporan dipecah
 *    menjadi 1 kolom per paket (bukan digabung jadi 1 angka). Jika keduanya dipilih,
 *    kolom = kombinasi item x tracking.
 *  - Kolom "Total" = jumlah semua kolom (dihitung di view / field `total`).
 *  - Filter divisi tetap berlaku (AND) di setiap kolom.
 *  - Tiap kolom membawa `filters` sendiri supaya link detail per sel tepat sasaran.
 *
 * Jangan lupa arahkan route 'profit-and-loss-v3' ke method ini.
 */

    public function getProfitAndLostV3Combine(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
            'nama_paket' => 'nullable',
            'nama_paket.*' => 'nullable|max:255',
            'tracking_divisi' => 'nullable',
            'tracking_divisi.*' => 'nullable|string|max:255',
            'tracking_paket_name' => 'nullable',
            'tracking_paket_name.*' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }


        if ($request->filled('date_start') && !$request->filled('date_end')) {
            return $this->error('date_end wajib diisi jika date_start diisi.', 422);
        }

        if ($request->filled('date_end') && !$request->filled('date_start')) {
            return $this->error('date_start wajib diisi jika date_end diisi.', 422);
        }

        $rawPaketCheck = $request->input('nama_paket');
        $rawTrackCheck = $request->input('tracking_paket_name');
        $paketCheck = is_array($rawPaketCheck) ? array_filter($rawPaketCheck) : ($rawPaketCheck ? [$rawPaketCheck] : []);
        $trackCheck = is_array($rawTrackCheck) ? array_filter($rawTrackCheck) : ($rawTrackCheck ? [$rawTrackCheck] : []);

        // if (empty($paketCheck) && empty($trackCheck)) {
        //     return $this->error('Minimal isi nama_paket (min 1) atau tracking_paket_name (min 1) ', 422);
        // }


        $hasDateFilter = $request->filled('date_start') && $request->filled('date_end');
        $dateStart = $hasDateFilter ? Carbon::parse($request->input('date_start'))->startOfDay() : null;
        $dateEndExclusive = $hasDateFilter ? Carbon::parse($request->input('date_end'))->addDay()->startOfDay() : null;

        // Normalisasi filter -> array bersih
        $rawPaket = $request->input('nama_paket');
        $paketIds = $this->normalizeList($rawPaket);
        $filterDivisi = $this->normalizeList($request->input('tracking_divisi'));
        $filterTrackPaket = $this->normalizeList($request->input('tracking_paket_name'));

        $hasFilterPaket = !empty($paketIds);
        $hasFilterDivisi = !empty($filterDivisi);
        $hasFilterTrackPaket = !empty($filterTrackPaket);

        // Info item paket (code dipakai untuk matching d_bills.item_code)
        $paketRows = collect();
        if ($hasFilterPaket) {
            $paketRows = DB::table('items_paket_all_from_xeros')
                ->whereIn('id', $paketIds)
                ->get(['id', 'code', 'nama_paket']);
        }
        $paketById = $paketRows->keyBy(fn($p) => (string) $p->id);

        // Label tracking (hanya query jika filternya dipakai)
        $divisiLabels = $hasFilterDivisi
            ? $this->tracing->getUUIDKategory('Divisi', $filterDivisi)
            : [];

        $paketTrackLabels = $hasFilterTrackPaket
            ? $this->tracing->getUUIDKategory('Nama Paket', $filterTrackPaket)
            : [];

        // uuid tracking -> nama (untuk judul kolom). Fallback ke uuid jika tidak ketemu.
        $trackNameByUuid = collect($paketTrackLabels)->mapWithKeys(function ($o) {
            $uuid = data_get($o, 'item_uuid_category') ?? data_get($o, 'uuid') ?? data_get($o, 'id') ?? data_get($o, 'code');
            return [(string) $uuid => data_get($o, 'item_name_category')];
        });

        /*
         * Susun daftar kolom.
         * - item dipilih            -> 1 kolom per item
         * - tracking paket dipilih  -> 1 kolom per tracking paket
         * - keduanya                -> kombinasi item x tracking
         * - tidak ada               -> 1 kolom saja (tanpa pemisahan)
         */
        $itemList = $hasFilterPaket ? array_map('strval', $paketIds) : [null];
        $trackList = $hasFilterTrackPaket ? array_map('strval', $filterTrackPaket) : [null];

        $columns = [];
        foreach ($itemList as $itemId) {
            foreach ($trackList as $trackUuid) {
                if ($itemId === null && $trackUuid === null) {
                    continue;
                }

                $labelParts = [];
                $ids = [];
                $codes = [];
                $track = [];

                if ($itemId !== null) {
                    $row = $paketById->get($itemId);
                    $labelParts[] = $row->nama_paket ?? $itemId;
                    $ids = [$itemId];
                    $codes = ($row && $row->code) ? [$row->code] : [];
                }

                if ($trackUuid !== null) {
                    $labelParts[] = $trackNameByUuid->get($trackUuid, $trackUuid);
                    $track = [$trackUuid];
                }

                $columns[] = [
                    'key' => 'c' . count($columns),
                    'label' => implode(' / ', $labelParts),
                    'filters' => [
                        'nama_paket' => $ids,
                        'tracking_divisi' => $filterDivisi,
                        'tracking_paket_name' => $track,
                    ],
                    '_ids' => $ids,
                    '_codes' => $codes,
                    '_track' => $track,
                ];
            }
        }

        $hasSplit = !empty($columns);

        if (!$hasSplit) {
            $columns[] = [
                'key' => 'all',
                'label' => 'Total',
                'filters' => [
                    'nama_paket' => [],
                    'tracking_divisi' => $filterDivisi,
                    'tracking_paket_name' => [],
                ],
                '_ids' => [],
                '_codes' => [],
                '_track' => [],
            ];
        }

        // Batas aman supaya laporan tidak meledak (mis. 5 item x 5 tracking = 25)
        // if (count($columns) > 24) {
        //     return $this->error(
        //         ['filter' => ['Terlalu banyak kolom (' . count($columns) . '). Kurangi pilihan paket (maksimal 24 kolom).']],
        //         422
        //     );
        // }

        /*
         * Jalankan 1 query agregasi per kolom, lalu gabungkan per akun (COA).
         */
        $coaMap = [];   // [account_type][coa_id] => ['coa_id','name','amounts'=>[colKey=>float]]
        foreach ($columns as $col) {
            $detailFilter = $this->buildDetailFilterUnion(
                $col['_ids'],
                $col['_codes'],
                $filterDivisi,
                $col['_track']
            );

            foreach ($this->queryPlRows($dateStart, $dateEndExclusive, $detailFilter) as $r) {
                $coaMap[$r->account_type][$r->coa_id]['coa_id'] = $r->coa_id;
                $coaMap[$r->account_type][$r->coa_id]['name'] = $r->coa_name;
                $coaMap[$r->account_type][$r->coa_id]['amounts'][$col['key']] = (float) $r->total;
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
                'date_start' => $dateStart !== null ? $dateStart->toDateString() : null,
                'date_end' => $dateEndExclusive !== null ? $dateEndExclusive->copy()->subDay()->toDateString() : null,
            ],

            'has_split' => $hasSplit,
            'columns' => array_map(fn($c) => [
                'key' => $c['key'],
                'label' => $c['label'],
                'filters' => $c['filters'],
            ], $columns),

            'active_filters' => [
                'nama_paket' => $hasFilterPaket
                    ? (is_array($rawPaket) ? $paketIds : $paketIds[0])
                    : null,
                'item_paket' => $paketRows->map(fn($p) => [
                    'id' => $p->id,
                    'nama_paket' => $p->nama_paket,
                ])->values(),

                'tracking_divisi' => $hasFilterDivisi ? $filterDivisi : null,
                'tracking_paket_name' => $hasFilterTrackPaket ? $filterTrackPaket : null,
                'divisi_name' => $divisiLabels,
                'paket_name' => $paketTrackLabels,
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

    /**
     * Satu query agregasi P&L untuk satu kombinasi filter detail.
     * Pendapatan : is_speend = 0 -> +, selain itu -
     * Biaya      : is_speend = 1 -> +, selain itu -
     */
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
    public function getProfitAndLostV2Combine(Request $request)//bisa tracking BISA item lebih dari 1 ditotal
    {
        $validator = Validator::make($request->all(), [
            'date_start' => 'required|date',
            'date_end' => 'required|date|after_or_equal:date_start',
            'nama_paket' => 'nullable',          // id item paket: scalar atau array
            'nama_paket.*' => 'nullable|max:255',
            'tracking_divisi' => 'nullable',          // uuid tracking kategori Divisi
            'tracking_divisi.*' => 'nullable|string|max:255',
            'tracking_paket_name' => 'nullable',          // uuid tracking kategori Nama Paket
            'tracking_paket_name.*' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $dateStart = Carbon::parse($request->date_start)->startOfDay();
        $dateEndExclusive = Carbon::parse($request->date_end)->addDay()->startOfDay();

        // Normalisasi semua filter -> array bersih
        $rawPaket = $request->input('nama_paket');
        $paketIds = $this->normalizeList($rawPaket);
        $filterDivisi = $this->normalizeList($request->input('tracking_divisi'));
        $filterTrackPaket = $this->normalizeList($request->input('tracking_paket_name'));

        $hasFilterPaket = !empty($paketIds);
        $hasFilterDivisi = !empty($filterDivisi);
        $hasFilterTrackPaket = !empty($filterTrackPaket);

        // Info item paket (code dipakai untuk matching d_bills.item_code)
        $paketRows = collect();
        $paketCodes = [];
        if ($hasFilterPaket) {
            $paketRows = DB::table('items_paket_all_from_xeros')
                ->whereIn('id', $paketIds)
                ->get(['id', 'code', 'nama_paket']);

            $paketCodes = $paketRows->pluck('code')->filter()->unique()->values()->all();
        }

        /*
         * Base query: transaksi pada rentang tanggal, hanya akun P&L.
         */
        $baseQuery = DB::table('transaction_all_coas as t')
            ->join('coas as c', 'c.id', '=', 't.uuid_coa')
            ->where('t.date_transaction', '>=', $dateStart->toDateTimeString())
            ->where('t.date_transaction', '<', $dateEndExclusive->toDateTimeString())
            ->whereIn('c.account_type', ['REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE']);

        /*
         * Filter item + tracking (kombinasi AND pada baris detail yang sama).
         * Jika ada filter apa pun, fee overpay otomatis tidak ikut karena
         * uuid_detail-nya tidak ada di tabel detail (sama seperti getHome).
         */
        $detailFilter = $this->buildDetailFilterUnion($paketIds, $paketCodes, $filterDivisi, $filterTrackPaket);

        if ($detailFilter !== null) {
            $baseQuery->joinSub($detailFilter, 'f', 'f.uuid_detail', '=', 't.uuid_detail');
        }

        /*
         * Satu query agregasi untuk semua section.
         * Pendapatan  : is_speend = 0 -> +, selain itu -
         * Biaya       : is_speend = 1 -> +, selain itu -
         */
        $rows = $baseQuery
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
            ->get()
            ->groupBy('account_type');

        $buildSection = function (string $accountType) use ($rows) {
            $items = $rows->get($accountType, collect())
                ->map(fn($row) => [
                    'coa_id' => $row->coa_id,
                    'name' => $row->coa_name,
                    'total' => (float) $row->total,
                ])
                ->values();

            return [
                'items' => $items,
                'total' => (float) $items->sum('total'),
            ];
        };

        $tradingIncome = $buildSection('REVENUE');
        $costOfSales = $buildSection('DIRECTCOSTS');
        $otherIncome = $buildSection('OTHERINCOME');
        $operatingExpenses = $buildSection('EXPENSE');

        $grossProfit = $tradingIncome['total'] - $costOfSales['total'];
        $netProfit = $grossProfit + $otherIncome['total'] - $operatingExpenses['total'];

        // Label tracking (hanya query jika filternya dipakai)
        $divisiLabels = $hasFilterDivisi
            ? $this->tracing->getUUIDKategory('Divisi', $filterDivisi)
            : [];

        $paketTrackLabels = $hasFilterTrackPaket
            ? $this->tracing->getUUIDKategory('Nama Paket', $filterTrackPaket)
            : [];

        $data = [
            'period' => [
                'date_start' => $dateStart->toDateString(),
                'date_end' => $dateEndExclusive->copy()->subDay()->toDateString(),
            ],

            'active_filters' => [
                // Filter item (id paket), bentuk sama seperti input
                'nama_paket' => $hasFilterPaket
                    ? (is_array($rawPaket) ? $paketIds : $paketIds[0])
                    : null,
                'item_paket' => $paketRows->map(fn($p) => [
                    'id' => $p->id,
                    'nama_paket' => $p->nama_paket,
                ])->values(),

                // Filter tracking kategori
                'tracking_divisi' => $hasFilterDivisi ? $filterDivisi : null,
                'tracking_paket_name' => $hasFilterTrackPaket ? $filterTrackPaket : null,
                'divisi_name' => $divisiLabels,
                'paket_name' => $paketTrackLabels,
            ],

            'trading_income' => $tradingIncome,
            'cost_of_sales' => $costOfSales,
            'gross_profit' => $grossProfit,
            'other_income' => $otherIncome,
            'operating_expenses' => $operatingExpenses,
            'net_profit' => $netProfit,
        ];

        return $this->autoResponse($data);
    }

    public function getProfitAndLostV2(Request $request)//filter by Item
    {
        $validator = Validator::make($request->all(), [
            'date_start' => 'required|date',
            'date_end' => 'required|date|after_or_equal:date_start',
            'nama_paket' => 'nullable',               // berisi id paket: boleh scalar atau array
            'nama_paket.*' => 'nullable|max:255',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $dateStart = Carbon::parse($request->date_start)->startOfDay();
        $dateEndExclusive = Carbon::parse($request->date_end)->addDay()->startOfDay();

        // Normalisasi nama_paket (id paket): scalar / array -> array id bersih
        $rawPaket = $request->input('nama_paket');
        $paketIds = collect(is_array($rawPaket) ? $rawPaket : [$rawPaket])
            ->map(fn($v) => trim((string) $v))
            ->filter(fn($v) => $v !== '')
            ->unique()
            ->values()
            ->all();

        $hasFilterPaket = count($paketIds) > 0;
        $paketRows = collect();

        /*
         * Base query: transaksi pada rentang tanggal, hanya akun P&L.
         */
        $baseQuery = DB::table('transaction_all_coas as t')
            ->join('coas as c', 'c.id', '=', 't.uuid_coa')
            ->where('t.date_transaction', '>=', $dateStart->toDateTimeString())
            ->where('t.date_transaction', '<', $dateEndExclusive->toDateTimeString())
            ->whereIn('c.account_type', ['REVENUE', 'DIRECTCOSTS', 'OTHERINCOME', 'EXPENSE']);

        /*
         * Filter paket (berdasarkan id), tanpa LIKE dan tanpa join ke tabel paket.
         * Invoice : d.item_id           IN (ids)
         * Bill    : d.item_id_prod_serv IN (ids)  ATAU  d.item_code IN (code paket)
         * Bank    : d.item_code         IN (ids)
         *
         * Semua digabung jadi satu daftar uuid_detail (UNION), lalu di-join ke transaksi.
         * Ini menggantikan 3x EXISTS yang digabung OR (penyebab utama lambat).
         */
        if ($hasFilterPaket) {
            $paketRows = DB::table('items_paket_all_from_xeros')
                ->whereIn('id', $paketIds)
                ->get(['id', 'code', 'nama_paket']);

            $paketCodes = $paketRows->pluck('code')->filter()->unique()->values()->all();

            $detailUnion = DB::table('item_detail_invoices')
                ->select('uuid_detail_inv as uuid_detail')
                ->whereIn('item_id', $paketIds)
                ->union(
                    DB::table('d_bills')
                        ->select('uuid_detail')
                        ->whereIn('item_id_prod_serv', $paketIds)
                )
                ->union(
                    DB::table('transaction_bank_trans_d_s')
                        ->select('uuid_detail_trans_bank as uuid_detail')
                        ->whereIn('item_code', $paketIds)
                );

            if (!empty($paketCodes)) {
                $detailUnion->union(
                    DB::table('d_bills')
                        ->select('uuid_detail')
                        ->whereIn('item_code', $paketCodes)
                );
            }

            // UNION (bukan UNION ALL) sehingga uuid_detail unik dan baris transaksi tidak ganda
            $baseQuery->joinSub($detailUnion, 'f', 'f.uuid_detail', '=', 't.uuid_detail');
        }

        /*
         * Satu query agregasi untuk semua section (sebelumnya 4 query + derived table).
         * Pendapatan  : is_speend = 0 -> +, selain itu -
         * Biaya       : is_speend = 1 -> +, selain itu -
         */
        $rows = $baseQuery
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
            ->get()
            ->groupBy('account_type');

        $buildSection = function (string $accountType) use ($rows) {
            $items = $rows->get($accountType, collect())
                ->map(fn($row) => [
                    'coa_id' => $row->coa_id,
                    'name' => $row->coa_name,
                    'total' => (float) $row->total,
                ])
                ->values();

            return [
                'items' => $items,
                'total' => (float) $items->sum('total'),
            ];
        };

        $tradingIncome = $buildSection('REVENUE');
        $costOfSales = $buildSection('DIRECTCOSTS');
        $otherIncome = $buildSection('OTHERINCOME');
        $operatingExpenses = $buildSection('EXPENSE');

        $grossProfit = $tradingIncome['total'] - $costOfSales['total'];
        $netProfit = $grossProfit + $otherIncome['total'] - $operatingExpenses['total'];

        $data = [
            'period' => [
                'date_start' => $dateStart->toDateString(),
                'date_end' => $dateEndExclusive->copy()->subDay()->toDateString(),
            ],

            'active_filters' => [
                // id paket, bentuk sama seperti input (string jika dikirim scalar, array jika multiple)
                'nama_paket' => $hasFilterPaket
                    ? (is_array($rawPaket) ? $paketIds : $paketIds[0])
                    : null,
                // info paket untuk ditampilkan di view
                'paket' => $paketRows->map(fn($p) => [
                    'id' => $p->id,
                    'nama_paket' => $p->nama_paket,
                ])->values(),
            ],

            'trading_income' => $tradingIncome,
            'cost_of_sales' => $costOfSales,
            'gross_profit' => $grossProfit,
            'other_income' => $otherIncome,
            'operating_expenses' => $operatingExpenses,
            'net_profit' => $netProfit,
        ];

        return $this->autoResponse($data);
    }

    public function getHome(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date_start' => 'required|date',
            'date_end' => 'required|date|after_or_equal:date_start',
            'tracking_divisi' => 'nullable|array',
            'tracking_divisi.*' => 'nullable|string',
            'tracking_paket_name' => 'nullable|array',
            'tracking_paket_name.*' => 'nullable|string',
            'currency' => 'nullable|string|size:3',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $dateStart = Carbon::parse($request->date_start)->startOfDay();
        $dateEndExclusive = Carbon::parse($request->date_end)
            ->addDay()
            ->startOfDay();

        $filterDivisi = array_values(array_filter(
            (array) $request->input('tracking_divisi', [])
        ));

        $filterPaket = array_values(array_filter(
            (array) $request->input('tracking_paket_name', [])
        ));

        $hasFilterDivisi = !empty($filterDivisi);
        $hasFilterPaket = !empty($filterPaket);

        /*
         * Base query per sumber transaksi.
         * whereExists digunakan agar satu t.id tidak berlipat
         * akibat relasi detail yang memiliki banyak baris.
         */
        $makeSourceQuery = function ($detailTable, $detailUuidColumn) use ($dateStart, $dateEndExclusive, $filterDivisi, $filterPaket, $hasFilterDivisi, $hasFilterPaket) {
            $query = DB::table('transaction_all_coas as t')
                ->join('coas as c', 'c.id', '=', 't.uuid_coa')
                //->leftJoin('fee_overpays as f', 'f.uuid_details_feeoverpay', '=', 't.uuid_detail') //fee overpay
                ->where('t.date_transaction', '>=', $dateStart)
                ->where('t.date_transaction', '<', $dateEndExclusive)
                ->whereExists(function ($sub) use ($detailTable, $detailUuidColumn, $filterDivisi, $filterPaket, $hasFilterDivisi, $hasFilterPaket) {
                    $sub->select(DB::raw(1))
                        ->from($detailTable . ' as d')
                        ->whereColumn(
                            'd.' . $detailUuidColumn,
                            't.uuid_detail'
                        );

                    if ($hasFilterDivisi) {
                        $sub->whereIn(
                            'd.divisi_travel_tracking_uuid',
                            $filterDivisi
                        );
                    }

                    if ($hasFilterPaket) {
                        $sub->whereIn(
                            'd.paket_tracking_uuid',
                            $filterPaket
                        );
                    }
                })
                ->select(
                    't.id as trx_row_id',
                    't.uuid_detail',
                    't.date_transaction',
                    't.is_speend',
                    't.base_nominal',
                    't.nominal_currency',
                    't.code_curr',
                    'c.id as coa_id',
                    'c.name as coa_name',
                    'c.account_type'
                );

            return $query;
        };

        $feeQuery = DB::table('transaction_all_coas as t')
            ->join('coas as c', 'c.id', '=', 't.uuid_coa')
            ->join('fee_overpays as f', 'f.uuid_details_feeoverpay', '=', 't.uuid_detail')
            ->where('t.date_transaction', '>=', $dateStart)
            ->where('t.date_transaction', '<', $dateEndExclusive)
            ->select(
                't.id as trx_row_id',
                't.uuid_detail',
                't.date_transaction',
                't.is_speend',
                't.base_nominal',
                't.nominal_currency',
                't.code_curr',
                'c.id as coa_id',
                'c.name as coa_name',
                'c.account_type'
            );


        if ($hasFilterDivisi || $hasFilterPaket) {
            $feeQuery->whereRaw('1 = 0');
        }

        // Invoice: Accounts Receivable (ACCREC)
        $invoiceQuery = $makeSourceQuery(
            'item_detail_invoices',
            'uuid_detail_inv'
        );

        // Bill: Accounts Payable (ACCPAY)
        $billQuery = $makeSourceQuery(
            'd_bills',
            'uuid_detail'
        );

        // Bank Transactions: Receive Money / Spend Money
        $bankQuery = $makeSourceQuery(
            'transaction_bank_trans_d_s',
            'uuid_detail_trans_bank'
        );

        /*
         * Gabungkan seluruh sumber.
         * UNION menghilangkan baris identik, sementara trx_row_id
         * mempertahankan transaksi berbeda walaupun nominal sama.
         */
        $baseQuery = $invoiceQuery
            ->union($billQuery)
            ->union($bankQuery)
            ->union($feeQuery);

        /*
         * Ambil bagian laporan sesuai account_type Xero.
         * Asumsi: is_speend = 1 berarti pengeluaran dengan
         * base_nominal tersimpan positif.
         */

        $getSection = function (array $accountTypes, bool $isExpense) use ($baseQuery) {

            $normalSpend = $isExpense ? 1 : 0;

            // Sama dengan profitAndLossDetailData:
            // arah normal = positif, arah sebaliknya = negatif, tanda base_nominal dipertahankan
            $amountExpression = "
        CASE
            WHEN unified.is_speend = ?
            THEN unified.base_nominal
            ELSE -unified.base_nominal
        END
    ";

            // Detail per COA
            $rows = DB::query()
                ->fromSub(clone $baseQuery, 'unified')
                ->whereIn('unified.account_type', $accountTypes)
                ->selectRaw("
            unified.coa_id as id,
            unified.coa_name as name,
            SUM($amountExpression) as total
        ", [$normalSpend])
                ->groupBy('unified.coa_id', 'unified.coa_name')
                ->orderBy('unified.coa_name')
                ->get();

            // Total section = jumlah dari baris per COA, supaya selalu konsisten
            $total = $rows->sum(function ($row) {
                return (float) $row->total;
            });

            return [
                'items' => $rows->map(function ($row) {
                    return [
                        'coa_id' => $row->id,
                        'name' => $row->name,
                        'total' => (float) $row->total,
                    ];
                })->values(),

                'total' => (float) $total,
            ];
        };


        // Mapping sesuai kategori Profit & Loss Xero
        $tradingIncome = $getSection(['REVENUE'], false);

        $costOfSales = $getSection(['DIRECTCOSTS'], true);

        $otherIncome = $getSection(['OTHERINCOME'], false);

        $operatingExpenses = $getSection(['EXPENSE'], true);

        // Perhitungan Profit & Loss
        $grossProfit = $tradingIncome['total']
            - $costOfSales['total'];

        $netProfit = $grossProfit
            + $otherIncome['total']
            - $operatingExpenses['total'];

        // Tracking labels
        $divisi = $this->tracing->getUUIDKategory(
            'Divisi',
            $filterDivisi
        );

        $paket = $this->tracing->getUUIDKategory(
            'Nama Paket',
            $filterPaket
        );

        $data = [
            'period' => [
                'date_start' => $dateStart->toDateString(),
                'date_end' => $dateEndExclusive
                    ->copy()
                    ->subDay()
                    ->toDateString(),
            ],

            'active_filters' => [
                'tracking_divisi' => $hasFilterDivisi
                    ? $filterDivisi : null,
                'tracking_paket_name' => $hasFilterPaket
                    ? $filterPaket : null,
                'divisi_name' => $divisi,
                'paket_name' => $paket,
            ],

            'trading_income' => $tradingIncome,
            'cost_of_sales' => $costOfSales,
            'gross_profit' => $grossProfit,
            'other_income' => $otherIncome,
            'operating_expenses' => $operatingExpenses,
            'net_profit' => $netProfit,
        ];

        return $this->autoResponse($data);
    }



    public function getData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'limit' => 'required|integer',
            'kolom_name' => 'required|string',
            'keyword' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $where = [];

        if ($request->keyword != null) {
            $data = $this->repo->searchData(
                $where,
                $request->limit,
                $request->page,
                $request->kolom_name,
                strtoupper($request->keyword)
            );
        } else {
            $data = $this->repo->getAllDataWithDefault(
                $where,
                $request->limit,
                $request->page,
                'id',
                'desc'
            );
        }

        return $this->autoResponse($data);
    }

    /**
     * Profit & Loss tanpa filter manual. Filter paket dibentuk otomatis dari
     * items_paket_all_from_xeros berdasarkan departure_date pada periode.
     *
     * Input (opsional):
     *   month : 1-12 | all   -> kosong = bulan berjalan
     *   year  : YYYY  | all  -> kosong = tahun berjalan
     *   limit : jumlah paket (kolom) per halaman, default 20, maks 100
     *   page  : nomor halaman, default 1
     *
     * Alur:
     *   1. Tentukan periode KEBERANGKATAN (default bulan ini, mis. 01-12-2026 s/d 31-12-2026).
     *   2. Ambil items_paket_all_from_xeros yang departure_date-nya di periode.
     *   3. Kumpulkan uuid_tracking_category (unik) -> filter tracking_paket_name.
     *   4. 1 kolom per uuid tracking (judul = nama_paket), diproses seperti
     *      getProfitAndLostV3Combine.
     *   5. Transaksi TIDAK dibatasi tanggal (transaksi sebuah paket bisa terjadi
     *      jauh sebelum keberangkatan). Periode hanya memilih paket.
     *   6. Tidak ada paket berangkat di periode -> 1 kolom "Total" bernilai 0.
     */
    public function getProfitAndLostV3NoRequired(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'month' => ['nullable', 'regex:/^(all|0?[1-9]|1[0-2])$/'],
            'year' => ['nullable', 'regex:/^(all|\d{4})$/'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $now = Carbon::now();

        $allMonth = $request->input('month') === 'all';
        $allYear = $request->input('year') === 'all';

        $month = $allMonth ? null : (int) ($request->filled('month') ? $request->input('month') : $now->month);
        $year = $allYear ? null : (int) ($request->filled('year') ? $request->input('year') : $now->year);

        $limit = (int) ($request->filled('limit') ? $request->input('limit') : 20);
        $page = (int) ($request->filled('page') ? $request->input('page') : 1);

        /*
         * Rentang tanggal keberangkatan.
         * $depStart / $depEndExclusive null = tanpa batas tanggal.
         * $onlyMonth terisi = batasi ke bulan tsb di semua tahun.
         */
        $depStart = null;
        $depEndExclusive = null;
        $onlyMonth = null;

        if ($year !== null && $month !== null) {
            $depStart = Carbon::create($year, $month, 1)->startOfDay();
            $depEndExclusive = $depStart->copy()->addMonth();
        } elseif ($year !== null) {
            $depStart = Carbon::create($year, 1, 1)->startOfDay();
            $depEndExclusive = $depStart->copy()->addYear();
        } elseif ($month !== null) {
            $onlyMonth = $month;
        }

        /*
         * Paket yang berangkat pada periode -> filter tracking_paket_name.
         */
        $paketQuery = DB::table('items_paket_all_from_xeros')
            ->whereNotNull('uuid_tracking_category')
            ->where('uuid_tracking_category', '<>', '');

        if ($depStart !== null) {
            $paketQuery->where('departure_date', '>=', $depStart->toDateTimeString())
                ->where('departure_date', '<', $depEndExclusive->toDateTimeString());
        } elseif ($onlyMonth !== null) {
            $paketQuery->whereMonth('departure_date', $onlyMonth);
        }

        $paketRows = $paketQuery
            ->orderBy('nama_paket')
            ->orderBy('uuid_tracking_category')   // urutan stabil antar halaman
            ->get(['uuid_tracking_category', 'nama_paket', 'departure_date']);

        // Period yang dikembalikan
        if ($depStart !== null) {
            $periodStart = $depStart->toDateString();
            $periodEnd = $depEndExclusive->copy()->subDay()->toDateString();
        } else {
            // year=all: keberangkatan paling awal & akhir dari paket yang cocok
            $minDep = $paketRows->min('departure_date');
            $maxDep = $paketRows->max('departure_date');
            $periodStart = $minDep ? Carbon::parse($minDep)->toDateString() : null;
            $periodEnd = $maxDep ? Carbon::parse($maxDep)->toDateString() : null;
        }

        // uuid tracking (unik) => nama paket
        $trackNameByUuid = [];
        foreach ($paketRows as $p) {
            $uuid = (string) $p->uuid_tracking_category;
            if (!isset($trackNameByUuid[$uuid])) {
                $trackNameByUuid[$uuid] = $p->nama_paket ?: $uuid;
            }
        }
        $filterTrackPaket = array_map('strval', array_keys($trackNameByUuid));

        // Pagination atas daftar paket (1 paket = 1 kolom)
        $totalPaket = count($filterTrackPaket);
        $lastPage = max(1, (int) ceil($totalPaket / $limit));
        $pageTrack = array_slice($filterTrackPaket, ($page - 1) * $limit, $limit);

        /*
         * Kolom: 1 per uuid tracking paket. Tidak ada paket -> 1 kolom "Total" (kosong).
         */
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

        /*
         * 1 query agregasi per kolom, digabung per akun (COA).
         * Tanpa filter tanggal transaksi. Tanpa paket -> tidak ada query (laporan kosong),
         * supaya tidak menampilkan seluruh transaksi.
         */
        $coaMap = [];   // [account_type][coa_id] => ['coa_id','name','amounts'=>[colKey=>float]]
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
