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
use Illuminate\Support\Facades\Cache;

use DB;
use Illuminate\Support\Facades\Schema;
use Log;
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

class AgentApiController extends Controller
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

    public function getCoaPaketPaymentSummaryV2(Request $request)
    {
        // Logging SQL hanya saat debugging
        if (config('app.debug') && $request->boolean('debug_sql')) {
            DB::listen(function ($q) {
                Log::info('SQL ' . round($q->time) . 'ms', ['sql' => $q->sql]);
            });
        }

        $filterWaktu = $request->get('filter_waktu', 'tgl_bayar');
        $columnMap = ['tgl_bayar' => 'tgl_bayar', 'tgl_faktur' => 'tgl_faktur'];
        $dateColumn = $columnMap[$filterWaktu] ?? 'tgl_bayar';

        $dateFrom = $request->get('date_from') ?: now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->get('date_to') ?: now()->endOfMonth()->format('Y-m-d');

        $request->merge(['paket_id' => Arr::wrap($request->input('paket_id'))]);

        $validator = Validator::make($request->all(), [
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'paket_id' => 'nullable|array',
            'paket_id.*' => 'integer|exists:items_paket_all_from_xeros,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $paketIds = array_values(array_unique(array_map('intval', $request->input('paket_id', []))));

        // Tanpa filter paket -> selesaikan sekali ke daftar ID (kecil), dipakai kedua query
        if (empty($paketIds)) {
            $paketIds = $this->resolveDefaultPaketIds();
        }

        $coa = Cache::remember('coa_fee_agen_' . self::COA_FEE_AGEN, 600, function () {
            return $this->repo->getByCodes([self::COA_FEE_AGEN])->first();
        });
        if (!$coa) {
            return $this->error('COA ' . self::COA_FEE_AGEN . ' (fee agen) tidak ditemukan', 404);
        }

        // Tidak ada paket yang cocok -> tidak perlu query berat
        if (empty($paketIds)) {
            return response()->json([
                'status' => true,
                'data' => [
                    'fee_agen_coa' => $coa->code . ' | BIAYA KOMISI AGENT KANTOR',
                    'fee_agen_count' => 0,
                    'fee_agen_total' => 0,
                    'belum_bayar_count' => 0,
                    'belum_bayar_sisa' => 0,
                ],
            ]);
        }

        $t0 = microtime(true);
        $fee = $this->repo_trans_coa->sumByCoaId($coa->id, $dateFrom, $dateTo, $paketIds, $dateColumn);
        $t1 = microtime(true);
        $belum = $this->repo_invoice->sumUnpaidSummary($dateFrom, $dateTo, $paketIds, $dateColumn);
        $t2 = microtime(true);

        Log::info('coa-paket-summary', [
            'paket_ids' => count($paketIds),
            'fee_detik' => round($t1 - $t0, 2),
            'belum_detik' => round($t2 - $t1, 2),
        ]);

        return response()->json([
            'status' => true,
            'data' => [
                'fee_agen_coa' => $coa->code . ' | BIAYA KOMISI AGENT KANTOR',
                'fee_agen_count' => $fee['count'],
                'fee_agen_total' => $fee['total'],
                'belum_bayar_count' => $belum['count'],
                'belum_bayar_sisa' => $belum['sisa'],
            ],
        ]);
    }

    private function resolveDefaultPaketIds(): array
    {
        return Cache::remember('paket_ids_default_A', 300, function () {
            return DB::table('items_paket_all_from_xeros')
                ->where('jenis_item', 1)
                ->where('nama_paket', 'like', 'A/%')
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->all();
        });
    }

    public function getInvoiceByPaketArrival(Request $request)
    {
        // --- Auth key ---

        $page = max((int) $request->get('page', 1), 1);
        $limit = max((int) $request->get('limit', 10), 1);
        $offset = ($page - 1) * $limit;
        $keyword = trim($request->get('keyword', ''));
        $filterWaktu = $request->get('filter_waktu', 'tgl_bayar');

        $columnMap = [
            'tgl_bayar' => 'updated_at',
            'tgl_faktur' => 'invoice_date',
        ];
        $dateColumn = $columnMap[$filterWaktu] ?? 'updated_at';

        $dateFrom = $request->get('date_from')
            ? $request->get('date_from')
            : now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->get('date_to')
            ? $request->get('date_to')
            : now()->endOfMonth()->format('Y-m-d');

        // --- 1. Ambil paket A/ dengan departure_date dalam range ---
        $paketList = ItemsPaketAllFromXero::query()
            ->whereNotNull('departure_date')
            ->where('nama_paket', 'LIKE', 'A/%')
            ->whereBetween('departure_date', [$dateFrom, $dateTo])
            ->get(['id', 'nama_paket']);

        if ($paketList->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'results' => [],
                    'pagination' => [
                        'more' => false,
                        'current_page' => $page,
                        'total' => 0,
                    ],
                ],
            ], 200);
        }

        $paketIds = $paketList->pluck('id')->toArray();
        $paketMap = $paketList->keyBy('id');

        // --- 2. Query invoice via item_detail_invoices ---
        $invoiceQuery = DB::table('item_detail_invoices as idi')
            ->join('invoices_all_from_xeros as inv', 'inv.id', '=', 'idi.parent_inv_id')
            ->leftJoin('data_jamaah_xeros as djx', 'djx.id', '=', 'inv.contact_id')
            ->whereIn('idi.item_id', $paketIds)
            ->whereBetween(
                'inv.' . $dateColumn,
                [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']
            )
            ->groupBy(
                'inv.id',
                'inv.invoice_number',
                'inv.contact_name',
                'inv.invoice_total',
                'inv.invoice_amount',
                'inv.less_nominal',
                'inv.nominal_currency',
                'djx.phone_number',
                'idi.item_id'
            )
            ->select([
                'inv.id as invoice_id',
                'inv.invoice_number',
                'inv.contact_name as nama_jamaah',
                'inv.invoice_total',
                'inv.invoice_amount',
                'inv.less_nominal',
                'inv.nominal_currency',
                'djx.phone_number',
                'idi.item_id',
            ]);

        if ($keyword !== '') {
            $invoiceQuery->where(function ($q) use ($keyword) {
                $q->where('inv.invoice_number', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('inv.contact_name', 'LIKE', '%' . $keyword . '%');
            });
        }

        // Count total
        $total = DB::table(DB::raw("({$invoiceQuery->toSql()}) as sub"))
            ->mergeBindings($invoiceQuery)
            ->count();

        $rows = $invoiceQuery
            ->offset($offset)
            ->limit($limit)
            ->get();

        // --- 3. Format response ---
        $results = $rows->map(function ($row) use ($paketMap) {
            $namaPaket = optional($paketMap->get($row->item_id))->nama_paket ?? '';

            // Contoh: "A/6 DESEMBER 2026/16 HARI/ MASYUDI" → ambil last element setelah split '/'
            $parts = array_values(array_filter(array_map('trim', explode('/', $namaPaket))));
            $namaMitra = count($parts) > 0 ? end($parts) : '';

            $multiplier = (float) ($row->nominal_currency ?? 1);
            $totalTagihan = round((float) $row->invoice_total * $multiplier, 2);
            $terbayar = round((float) $row->invoice_amount * $multiplier, 2);
            $sisaPiutang = round((float) $row->less_nominal * $multiplier, 2);

            return [
                'invoice_number' => $row->invoice_number,
                'nama_jamaah' => $row->nama_jamaah,
                'nama_paket' => $namaPaket,
                'nama_mitra_agent' => $namaMitra,
                'phone_number' => $row->phone_number,
                'total_tagihan' => $totalTagihan,
                'terbayar' => $terbayar,
                'sisa_piutang' => $sisaPiutang,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => [
                'results' => $results,
                'pagination' => [
                    'more' => ($offset + $limit) < $total,
                    'current_page' => $page,
                    'total' => $total,
                ],
            ],
        ], 200);
    }


}