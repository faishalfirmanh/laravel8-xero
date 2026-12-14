<?php

namespace App\Http\Controllers\Report\OpenPublic; // sesuaikan namespace / folder controller Anda

use App\Http\Controllers\Controller;
use App\Http\Repository\Alhid\JamaahAlhidRepo;
use App\Http\Repository\MasterData\CoaRepo;
use App\Http\Repository\MasterData\Finance\InvoiceAllXeroRepo;
use App\Http\Repository\MasterData\PaketUmrohRepo;
use App\Http\Repository\Transaction\TransBankRepo;
use App\Http\Repository\Transaction\TransCoaRepo;
use App\Models\Alhidayah\DataJamaahAlhidayah;
use App\Traits\ApiResponse;
use App\Traits\PaymentReportHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Arr;
use DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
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

class JamaahPublicController extends Controller
{
    use ApiResponse;

    protected $repo, $repo_paket_umroh;
    public function __construct(
        JamaahAlhidRepo $repo,
        PaketUmrohRepo $repo_paket_umroh
    ) {
        $this->repo = $repo;
        $this->repo_paket_umroh = $repo_paket_umroh;
    }


    public function getPaketUmroh(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'kolom_name' => 'nullable|string',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $limit = (int) $request->input('limit', 10);
        $page = (int) $request->input('page', 1);
        $keyword = strtoupper(trim((string) $request->input('keyword', '')));

        $searchColumns = [
            'nama_paket',
            'maskapai',
            'fasilitas_tambahan',
        ];

        $with_nya = ['hotels'];

        // ── Filter tanggal berangkat (berlaku untuk dengan/tanpa keyword) ──────
        $dateStart = $request->filled('date_start')
            ? Carbon::parse($request->input('date_start'))->toDateString()
            : null;
        $dateEnd = $request->filled('date_end')
            ? Carbon::parse($request->input('date_end'))->toDateString()
            : null;

        // Batas bawah: date_start kalau diisi, kalau tidak default hari ini
        $where = [['tgl_berangkat', '>=', $dateStart ?: Carbon::today()->toDateString()]];

        // Batas atas: hanya kalau date_end diisi
        if ($dateEnd) {
            $where[] = ['tgl_berangkat', '<=', $dateEnd];
        }

        $hasKeyword = $keyword !== '';
        if ($hasKeyword) {
            $data = $this->repo_paket_umroh->searchMultiColumnV2(
                $where,
                $limit,
                $page,
                $keyword,
                $searchColumns,
                null,            // date_start sudah ada di $where
                null,            // date_end sudah ada di $where
                $with_nya,       // modelWith
                'tgl_berangkat', // dateColumn
                'tgl_berangkat', // orderBy
                'ASC'            // orderDir
            );
        } else {
            $data = $this->repo_paket_umroh->getAllDataWithDefault($where, $limit, $page, 'tgl_berangkat', 'ASC', $with_nya);
        }

        return $this->autoResponse($data);
    }

    public function getJamaah(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
            'keyword' => 'nullable|string|max:100',
            'kolom_name' => 'nullable|string',
            // Model hanya dipakai di sini: Laravel mengambil koneksi + nama tabel dari modelnya
            'nik' => ['nullable', 'string', 'max:32', Rule::exists(DataJamaahAlhidayah::class, 'no_ktp')],
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $limit = (int) $request->input('limit', 10);
        $page = (int) $request->input('page', 1);
        $keyword = strtoupper(trim((string) $request->input('keyword', '')));

        $hasKeyword = $keyword !== '';
        $hasDate = $request->filled('date_start') && $request->filled('date_end');

        $searchColumns = [
            'no_ktp',
            'hp_jamaah',
            'alamat_jamaah',
            'nama_jamaah',
        ];

        // nik -> where no_ktp = nik
        $where = $request->filled('nik') ? ['no_ktp' => trim($request->input('nik'))] : [];

        $with_nya = [
            'getSuratVaksin',
            'getSuratRekom',
            'getSuratIzin',
        ];

        if ($hasKeyword || $hasDate) {
            $data = $this->repo->searchMultiColumnV2(
                $where,
                $limit,
                $page,
                $keyword,
                $searchColumns,
                $request->input('date_start'),
                $request->input('date_end'),
                $with_nya,       // modelWith
                'created_at',    // dateColumn
                'id_jamaah',            // orderBy
                'DESC'           // orderDir
            );
        } else {
            $data = $this->repo->getAllDataWithDefault($where, $limit, $page, 'id_jamaah', 'DESC', $with_nya);
        }

        return $this->autoResponse($data);
    }

}