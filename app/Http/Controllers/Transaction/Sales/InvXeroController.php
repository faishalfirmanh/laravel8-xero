<?php
namespace App\Http\Controllers\Transaction\Sales;

use App\Http\Controllers\Controller;
use App\Http\Repository\MasterData\JamaahAlhidRepository;
use App\Http\Repository\Revenue\InvoiceDXeroLocalRepo;
use App\Http\Repository\Transaction\FeeOverpayRepo;
use App\Http\Repository\Transaction\OverPayRepo;
use App\Http\Repository\Transaction\SummaryBankRepo;
use App\Http\Repository\Transaction\TransBankRepo;
use App\Http\Repository\Transaction\TransCoaRepo;
use App\Models\MasterData\BrandingThemes;
use App\Models\MasterData\ItemDetailInvoices;
use App\Models\MasterData\MasterCurrency;
use App\Models\Transaction\TransactionAllCoa;
use App\Models\Transaction\TransactionNominalBankAccount;
use Cache;
use Illuminate\Http\Request;
use App\Http\Repository\Revenue\InvoiceXeroLocalRepo;
use App\Http\Repository\MasterData\DataJamaahXeroRepository;
use App\Http\Repository\Revenue\HotelDetailInvoicesRepository;
use Validator;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Auth;
use App\Services\GlobalService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\PaymentParams;
use Illuminate\Support\Facades\Http;
use App\ConfigRefreshXero;
use App\Models\Revenue\Hotel\DetailInvoicesHotel;
use App\Models\Revenue\Hotel\InvoicesHotel;
use App\Models\Config\ConfigCurrency;
use Illuminate\Support\Facades\File;
use Barryvdh\DomPDF\Facade\Pdf;
use Intervention\Image\Facades\Image;
use Illuminate\Validation\Rule;
class InvXeroController extends Controller
{

    private $xeroBaseUrl = 'https://api.xero.com/api.xro/2.0';
    protected $repo, $repo_detail, $service_global, $repo_jamaah, $repo_all_trans, $repo_trans_bank, $repo_over, $repo_jamaah_alhid, $repo_bank_summary, $repo_fee_over;
    use ConfigRefreshXero;
    use ApiResponse;


    public function __construct(
        InvoiceXeroLocalRepo $repo,
        InvoiceDXeroLocalRepo $repo_detail,
        TransCoaRepo $repo_all_trans,
        TransBankRepo $repo_trans_bank,
        GlobalService $service_global,
        DataJamaahXeroRepository $repo_jamaah,
        OverPayRepo $repo_over,
        JamaahAlhidRepository $repo_jamaah_alhid,
        SummaryBankRepo $repo_bank_summary,
        FeeOverpayRepo $repo_fee_over
    ) {
        $this->repo = $repo;
        $this->repo_detail = $repo_detail;
        $this->repo_all_trans = $repo_all_trans;
        $this->service_global = $service_global;
        $this->repo_jamaah = $repo_jamaah;
        $this->repo_trans_bank = $repo_trans_bank;
        $this->repo_over = $repo_over;
        $this->repo_jamaah_alhid = $repo_jamaah_alhid;
        $this->repo_bank_summary = $repo_bank_summary;
        $this->repo_fee_over = $repo_fee_over;
    }

    public function getListInvoice(Request $request)
    {


    }

    private function getRates()
    {
        // Cache selama 60 menit agar hemat kuota API dan loading cepat
        return Cache::remember('currency_rates', 60 * 60, function () {
            $apiKey = 'f759b7cefeb24896bc934f6a01c498a1';

            $response = Http::get("https://api.currencyfreaks.com/v2.0/rates/latest", [
                'apikey' => $apiKey,
                'symbols' => 'IDR,SAR,USD'
            ]);

            if ($response->successful()) {
                return $response->json()['rates'];
            }

            return null; // Handle jika error
        });
    }




    public function sarToIdr($amount)
    {
        $amountSar = $amount;
        $rates = $this->getRates();

        if (!$rates)
            return response()->json(['error' => 'Gagal ambil rate'], 500);

        $rateIDR = floatval($rates['IDR']);
        $rateSAR = floatval($rates['SAR']);
        $result = ($amountSar / $rateSAR) * $rateIDR;
        return round($result, 2);
    }

    public function getAllPaginate(Request $request)
    {
        // ✅ Bangun rules sebagai ARRAY dulu (array support offset assignment)
        $rules = [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ];

        if ($request->filled('date_from')) {
            $rules['date_to'] = 'nullable|date|after_or_equal:date_from';
        }

        $messages = [
            'date_from.required_with' => 'Tanggal awal wajib diisi jika tanggal akhir diisi.',
            'date_to.required_with' => 'Tanggal akhir wajib diisi jika tanggal awal diisi.',
            'date_to.required' => 'Tanggal akhir wajib diisi jika tanggal awal diisi.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $searchColumns = ['invoice_number', 'contact_name', 'reference', 'created_by_name'];
        $where = [];

        if ($request->filled('keyword') || $request->filled('date_from') || $request->filled('date_to')) {
            $data = $this->repo->searchMultiColumn(
                [],
                (int) $request->limit,
                (int) $request->page,
                $request->keyword ?? '',
                $searchColumns,
                $request->date_from,
                $request->date_to
            );
        } else {
            $data = $this->repo->getAllDataWithDefault($where, $request->limit, $request->page, 'id', 'DESC');
        }

        return $this->autoResponse($data);
    }

    private function getRateToIdr(string $currency): float
    {
        $currency = strtoupper(trim($currency));
        if (env('CONFIG_CURR_LOCAL')) {
            return MasterCurrency::where('code_curr', $currency)->value('nominal_currency');
        }

        if ($currency === 'IDR') {
            return 1.0;
        }

        $rates = $this->service_global->getRatesApi([
            'IDR',
            $currency
        ]);

        if (!isset($rates['IDR'], $rates[$currency])) {
            throw new \RuntimeException(
                "Rate {$currency} -> IDR tidak tersedia."
            );
        }

        $rateIdr = (float) $rates['IDR'];
        $rateCurrency = (float) $rates[$currency];

        if ($rateIdr <= 0 || $rateCurrency <= 0) {
            throw new \RuntimeException(
                "Rate {$currency} tidak valid."
            );
        }

        return round(
            $rateIdr / $rateCurrency,
            8
        );
    }

    public function deletedInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:invoices_all_from_xeros,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        DB::beginTransaction();
        try {
            $invParent = $this->repo->whereData(['id' => $request->id])->lockForUpdate()->first();
            if (!$invParent) {
                throw new \RuntimeException('Invoice tidak ditemukan.');
            }

            // 1. Kumpulkan data sebelum ada yang dihapus
            $detailUuids = ItemDetailInvoices::where('parent_inv_id', $invParent->id)
                ->pluck('uuid_detail_inv')
                ->filter()
                ->values()
                ->all();

            $fees = $this->repo_fee_over->whereData(['invoice_id' => $invParent->id])->get();

            $feeUuids = $fees->pluck('uuid_details_feeoverpay')->filter()->values()->all();

            $affectedBanks = TransactionNominalBankAccount::where('id_parent_invoice', $invParent->id)
                ->pluck('uuid_bank')
                ->merge($fees->pluck('bank_id_origin'))
                ->filter()
                ->map(fn($v) => (int) $v)
                ->unique()
                ->values()
                ->all();

            // 6. Hitung ulang saldo bank yang terdampak
            foreach ($affectedBanks as $bankId) {
                $this->recallDeleteSummary($bankId, $request->id);
            }
            // 2. Hapus jurnal (detail invoice + fee overpay)
            $allUuids = array_values(array_unique(array_merge($detailUuids, $feeUuids)));
            if (!empty($allUuids)) {
                TransactionAllCoa::whereIn('uuid_detail', $allUuids)->delete();
            }

            // 3. Hapus pembayaran bank (termasuk baris fee yang terkait invoice)
            TransactionNominalBankAccount::where('id_parent_invoice', $invParent->id)->delete();

            $feeIds = $fees->pluck('id')->filter()->values()->all();
            if (!empty($feeIds)) {
                TransactionNominalBankAccount::whereIn('id_fee_overpay', $feeIds)->delete();
            }

            // 4. Hapus fee overpay, overpay, detail, dan header
            $this->repo_fee_over->whereData(['invoice_id' => $invParent->id])->delete();
            $this->repo_over->whereData(['invoice_id' => $invParent->id])->delete();
            ItemDetailInvoices::where('parent_inv_id', $invParent->id)->delete();
            $invParent->delete();

            // 5. Lepas lock record
            DB::table('record_locks')
                ->where('lockable_type', 'invoice')
                ->where('lockable_id', $request->id)
                ->delete();

            $logMessage = $request->user_login->name
                . ' menghapus invoice ' . $invParent->invoice_number
                . ' (ID ' . $invParent->id . ')'
                . ', total ' . number_format((float) $invParent->invoice_total, 2, ',', '.')
                . ', beserta ' . count($detailUuids) . ' detail item'
                . ', ' . $fees->count() . ' fee overpay'
                . ' dan ' . count($affectedBanks) . ' bank terdampak';

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                null,
                $invParent->id
            );


            DB::commit();

            return $this->success(null, 'Invoice berhasil dihapus');

        } catch (\Throwable $th) {
            DB::rollBack();

            return $this->error(
                $th->getMessage() . ' at line ' . $th->getLine(),
                422
            );
        }
    }

    public function duplicateParent(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:invoices_all_from_xeros,id',
            'id_contact_duplicate' => 'required|integer|exists:data_jamaah_xeros,id',
            'issue_date' => 'required|date',
            'due_date' => 'required|date',
            'action_save' => 'required|integer|between:0,2',
            'travel_id' => 'required|integer|exists:travel_names,id',
            'va_number' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        DB::beginTransaction();

        try {
            /*
            |--------------------------------------------------------------
            | 1. Ambil invoice sumber dan detailnya
            |--------------------------------------------------------------
            */
            $src = $this->repo->whereData(['id' => $request->id])->first();
            if (!$src) {
                return $this->error('Invoice sumber tidak ditemukan.', 500);
                //throw new \RuntimeException('Invoice sumber tidak ditemukan.');
            }

            $srcDetails = $this->repo_detail
                ->whereData(['parent_inv_id' => $src->id])
                ->get();

            if ($srcDetails->isEmpty()) {
                //throw new \RuntimeException('Invoice sumber tidak memiliki detail.');
                return $this->error('Invoice sumber tidak memiliki detail.', 500);
            }

            /*
            |--------------------------------------------------------------
            | 2. Contact baru
            |--------------------------------------------------------------
            */
            $getContact = $this->repo_jamaah
                ->whereData(['id' => $request->id_contact_duplicate])
                ->first();

            if (!$getContact) {
                return $this->error('Contact tidak ditemukan ', 404);
            }

            /*
            |--------------------------------------------------------------
            | 3. Currency & rate: invoice baru selalu ambil rate terbaru
            |--------------------------------------------------------------
            */
            $currency = strtoupper(trim($src->code_curr));

            $nominalCurrency = $src->nominal_currency;//$this->getRateToIdr($currency);

            $status = 'DRAFT';// $request->action_save == 0 ? 'DRAFT' : 'AUTHORISED';

            /*
            |--------------------------------------------------------------
            | 4. Header invoice baru
            |--------------------------------------------------------------
            */
            $newParent = $this->repo->CreateOrUpdate([
                'invoice_number' => $this->service_global->generateNewInvoiceNumber(),
                'invoice_uuid' => $this->service_global->generateUniqueRandomStringInvoice(),
                'contact_id' => $getContact->id,
                'id_jamaah_alhid' => null,
                'contact_name' => $getContact->full_name,
                'uuid_contact' => 'from_local',
                'issue_date' => $request->issue_date,
                'due_date' => $request->due_date,
                'reference' => strtolower(trim((string) $src->reference)),
                'va_number' => $request->va_number ?? $src->va_number,
                'travel_id' => $request->travel_id,
                'uuid_proudct_and_service' => $src->uuid_proudct_and_service,
                'item_name' => $src->item_name,
                'status' => $status,
                'code_curr' => $currency,
                'nominal_currency' => $nominalCurrency,
                'created_by' => $request->user_login->id,
                'invoice_amount' => 0,
                'invoice_total' => 0,
                'less_nominal' => 0,
            ], null);

            /*
            |--------------------------------------------------------------
            | 5. Detail + jurnal (repo_detail & repo_all_trans)
            |--------------------------------------------------------------
            */
            $sumD = 0.0;

            foreach ($srcDetails as $key => $d) {
                $qty = (float) $d->qty;
                $unitPrice = (float) $d->unit_price;
                $totalRow = round($qty * $unitPrice, 4);
                $uuidNew = $this->service_global->generateUniqueString();

                $this->repo_detail->CreateOrUpdate([
                    'invoice_number' => $newParent->invoice_number,
                    'uuid_invoices' => 'from_local',
                    'uuid_item' => 'from_local',
                    'coa_id' => $d->coa_id,
                    'desc' => $d->desc,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'total_amount_each_row' => $totalRow,
                    'paket_tracking_uuid' => $d->paket_tracking_uuid,
                    'divisi_travel_tracking_uuid' => $d->divisi_travel_tracking_uuid,
                    'parent_inv_id' => $newParent->id,
                    'item_id' => $d->item_id,
                    'sort_order' => $d->sort_order ?? $key,
                    'uuid_detail_inv' => $uuidNew,
                ], null);

                $sumD += $totalRow;

                // Jurnal hanya untuk baris yang punya item & status bukan DRAFT
                if ($status != 'DRAFT' && !empty($d->item_id)) {
                    $this->repo_all_trans->CreateOrUpdate([
                        'date_transaction' => $request->issue_date,
                        'uuid_coa' => $d->coa_id,
                        'reference' => $newParent->reference,
                        'is_speend' => false,
                        'nominal' => $totalRow,
                        'created_by' => $request->user_login->id,
                        'uuid_detail' => $uuidNew,
                        'code_curr' => $currency,
                        'nominal_currency' => $nominalCurrency,
                        'base_nominal' => round($totalRow * $nominalCurrency, 2),
                    ], null);
                }
            }

            /*
            |--------------------------------------------------------------
            | 6. Total invoice baru (tanpa payment, karena payment tidak disalin)
            |--------------------------------------------------------------
            */
            $newParent = $this->repo->CreateOrUpdate([
                'invoice_total' => $sumD,
                'less_nominal' => $sumD,
            ], $newParent->id);

            /*
            |--------------------------------------------------------------
            | 7. Log
            |--------------------------------------------------------------
            */
            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $request->user_login->name
                . " menduplikat invoice {$src->invoice_number} menjadi {$newParent->invoice_number}"
                . " untuk contact {$getContact->full_name} [{$currency}, rate {$nominalCurrency}]",
                $request->userAgent(),
                $request->ip(),
                $newParent->id
            );

            DB::commit();

            return $this->autoResponse($newParent);

        } catch (\Throwable $th) {
            DB::rollBack();

            return $this->error(
                $th->getMessage() . ' at line ' . $th->getLine(),
                422
            );
        }
    }

    public function getCurr(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code_curr' => 'required|string|exists:code_curr,m_currency',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }
        $data = MasterCurrency::where('code_curr', $request->code_curr)->first();
        return $this->autoResponse($data);
    }

    public function storeParent(Request $request)//store with multy currency
    {
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer|exists:invoices_all_from_xeros,id',
            // 'contact_id' => 'nullable|integer'|exists:data_jamaah_xeros,id',
            'contact_id' => 'nullable|integer|required_without:id_jamaah_alhid',
            'id_jamaah_alhid' => 'nullable|integer|required_without:contact_id',
            'issue_date' => 'required|date',
            'due_date' => 'required|date',
            'reference' => 'required|string',
            'va_number' => 'nullable|integer',
            'action_save' => 'required|integer|between:0,2',
            'branding_theme_id' => 'required|integer|exists:branding_themes,id',
            'invoice_number' => [
                'required',
                'string',
                Rule::unique('invoices_all_from_xeros', 'invoice_number')
                    ->ignore($request->id),
            ],
            // contoh 3 huruf ISO currency
            // 'code_curr' => 'required|string|exists:m_currency,code_curr',
            'code_curr' => [
                'required',
                'string',
                'in:IDR,SAR',
                // create: hanya IDR/SAR. update: currency tidak berubah, jadi boleh currency lama
                //$request->id ? 'exists:m_currency,code_curr' : 'in:IDR,SAR',
            ],
            'nominal_currency' => [
                'nullable',
                'numeric',
                'min:1',
                Rule::requiredIf(fn() => !$request->id && strtoupper($request->code_curr) === 'SAR'),
            ],
            'item_id' => 'nullable|array|min:1',
            'desc' => 'required|array|min:1',
            'qty' => 'required|array',
            'unit_price' => 'required|array|min:1',
            'coa_id' => 'required|array|min:1',

            'paket_tracking_uuid' => 'nullable|array',
            'divisi_travel_tracking_uuid' => 'nullable|array',
            'id_detail' => 'nullable|array',
            'sort_order' => 'nullable|array',
            'id_agen_xero' => 'nullable|exists:data_jamaah_xeros,id',
            //'travel_id' => 'nullable|integer|exists:travel_names,id'
        ]);

        // var_dump($request->contact_id);
        // echo "<br>";
        // dd($request->id_jamaah_alhid);
        $validator->after(function ($validator) use ($request) {
            $itemIds = $request->item_id ?? [];
            $coaIds = $request->coa_id ?? [];

            //validasi lama boleh bebas row invoice
            // foreach ($itemIds as $i => $itemId) {
            //     if (empty($itemId)) {
            //         continue;
            //     }

            //     $qty = $request->qty[$i] ?? null;
            //     $price = $request->unit_price[$i] ?? null;
            //     $coa = $request->coa_id[$i] ?? null;
            //     $rowLabel = 'Baris ke-' . ($i + 1);

            //     if ($qty === null || $qty === '' || (float) $qty <= 0) {
            //         $validator->errors()->add("qty.$i", "$rowLabel: Qty wajib diisi dan lebih dari 0.");
            //     }

            //     if ($price === null || $price === '' || (float) $price <= 0) {
            //         $validator->errors()->add("unit_price.$i", "$rowLabel: Harga wajib diisi dan lebih dari 0.");
            //     }

            //     if (empty($coa)) {
            //         $validator->errors()->add("coa_id.$i", "$rowLabel: Account (COA) wajib dipilih.");
            //     }
            // }

            //validasi baru tidak bebas row invoice
            foreach ($coaIds as $i => $coa) {
                $qty = $request->qty[$i] ?? null;
                $price = $request->unit_price[$i] ?? null;
                $rowLabel = 'Baris ke-' . ($i + 1);

                // if ($qty === null || $qty === '' || (float) $qty <= 0) {
                //     $validator->errors()->add("qty.$i", "$rowLabel: Qty wajib diisi dan lebih dari 0.");
                // }

                //boleh minus
                // if ($price === null || $price === '' || (float) $price <= 0) {
                //     $validator->errors()->add("unit_price.$i", "$rowLabel: Harga wajib diisi dan lebih dari 0.");
                // }

                // if (empty($coa)) {
                //     $validator->errors()->add("coa_id.$i", "$rowLabel: Account (COA) wajib dipilih.");
                // }
            }

        });

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        $currency = strtoupper(trim($request->code_curr));
        $isUpdate = !empty($request->id);

        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | 1. Snapshot data lama
            |--------------------------------------------------------------------------
            */

            $oldParent = $isUpdate
                ? $this->repo->whereData(['id' => $request->id])->lockForUpdate()->first()
                : null;

            if ($isUpdate && !$oldParent) {
                throw new \RuntimeException('Invoice tidak ditemukan.');
            }

            $oldDetails = $isUpdate
                ? $this->repo_detail
                    ->whereData(['parent_inv_id' => $request->id])
                    ->get()
                    ->keyBy('id')
                : collect();

            /*
            |--------------------------------------------------------------------------
            | 2. Cek payment
            |--------------------------------------------------------------------------
            */

            $paymentCount = 0;

            if ($isUpdate) {
                $paymentCount = $this->repo_trans_bank
                    ->whereData([
                        'id_parent_invoice' => $request->id
                    ])
                    ->get()
                    ->count();
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Currency change protection
            |--------------------------------------------------------------------------
            */

            $oldCurrency = $oldParent ? strtoupper((string) $oldParent->code_curr) : null;

            $currencyChanged = $isUpdate && $oldCurrency && $oldCurrency !== $currency;

            if ($currencyChanged) {
                throw new \RuntimeException(
                    "Currency invoice tidak boleh diubah dari {$oldCurrency} ke {$currency}."
                );
            }

            $nominalCurrency = 0;
            if ($request->code_curr == 'IDR')
                $request->nominal_currency = 1;



            if ($request->nominal_currency <= 0) {
                throw new \RuntimeException('Kurs (nominal_currency) tidak valid. Isi kurs terlebih dahulu.');
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Tentukan RATE
            |--------------------------------------------------------------------------
            |
            | Invoice existing + currency sama:
            |    JANGAN ambil rate baru.
            |
            | Currency berubah / invoice baru:
            |    Ambil rate baru.
            |
            */

            // if (
            //     $isUpdate
            //     && !$currencyChanged
            //     && !empty($oldParent->nominal_currency)
            // ) {
            //     $nominalCurrency = (float) $oldParent->nominal_currency;
            // } else {
            //     $nominalCurrency = $this->getRateToIdr($currency);
            // }

            if ($isUpdate && !empty($oldParent->nominal_currency)) {
                // edit: kurs dikunci, pakai snapshot lama
                $nominalCurrency = (float) $oldParent->nominal_currency;
            } else {
                // create: IDR selalu 1, SAR dari input user
                $nominalCurrency = $currency === 'IDR'
                    ? 1
                    : (float) $request->nominal_currency;
            }

            /*
            |--------------------------------------------------------------------------
            | 5. Status
            |--------------------------------------------------------------------------
            */

            $status = $request->action_save == 0
                ? 'DRAFT'
                : 'AUTHORISED';

            /*
            |--------------------------------------------------------------------------
            | 6. Contact
            |--------------------------------------------------------------------------
            */

            $getContact = $request->contact_id ? $this->repo_jamaah
                ->whereData(['id' => $request->contact_id])
                ->first() : $this->repo_jamaah_alhid
                    ->whereData(['id_jamaah' => $request->id_jamaah_alhid])
                    ->first();

            if (!$getContact) {
                throw new \RuntimeException('Contact tidak ditemukan.');
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Parent invoice
            |--------------------------------------------------------------------------
            */

            $cekIdContact = $request->contact_id
                ? ['contact_id' => $request->contact_id]
                : ['id_jamaah_alhid' => $request->id_jamaah_alhid];

            $find_travelBrand = BrandingThemes::find($request->branding_theme_id);
            $mergeData = [
                'contact_name' => $getContact->full_name ?? $getContact->nama_jamaah,
                'uuid_contact' => 'from_local',
                'status' => $status,
                'created_by_name' => 'web-' . $request->user_login->name,
                'reference' => strtolower(trim($request->reference)),
                'code_curr' => $currency,
                'created_by' => $request->user_login->id,
                // snapshot rate
                'nominal_currency' => $nominalCurrency,
                'travel_id' => $find_travelBrand->travel_id,
                'branding_theme_id' => $request->branding_theme_id ?: BrandingThemes::defaultId(),
                $cekIdContact//untuk kondisi conatc atau alhid
            ];

            if (!$isUpdate) {
                // $mergeData['invoice_number'] =
                //     $request->invoice_number != 'auto'
                //     || $request->invoice_number == null
                //     ? $request->invoice_number
                //     : $this->service_global->generateNewInvoiceNumber();

                if (empty($request->invoice_number) || $request->invoice_number === 'auto') {
                    $mergeData['invoice_number'] =
                        $this->service_global->generateNewInvoiceNumber();
                } else {
                    $mergeData['invoice_number'] =
                        $request->invoice_number;
                }

                $mergeData['invoice_uuid'] =
                    $this->service_global->generateUniqueRandomStringInvoice();

                // invoice baru selalu 0
                $mergeData['invoice_amount'] = 0;
                $mergeData['invoice_total'] = 0;
                $mergeData['less_nominal'] = 0;
            }

            $request->merge($mergeData);

            $saveP = $this->repo->CreateOrUpdate(
                $request->except([
                    'coa_id',
                    'desc',
                    'qty',
                    'unit_price',
                    'nama_paket',
                    'divisi',
                    'id_detail',
                    'action_save',
                    'invoice_nuber'
                ]),
                $request->id
            );

            /*
            |--------------------------------------------------------------------------
            | 8. Hapus detail yang dihapus user
            |--------------------------------------------------------------------------
            */

            $allDetailIds = $this->repo_detail
                ->whereData(['parent_inv_id' => $saveP->id])
                ->pluck('id')
                ->toArray();

            $providedDetailIds = $request->id_detail
                ? array_filter($request->id_detail)
                : [];

            $deletedArray = array_diff(
                $allDetailIds,
                $providedDetailIds
            );

            if (!empty($deletedArray)) {

                $deletedUuids = $this->repo_detail
                    ->wherenDataIn('id', $deletedArray)
                    ->pluck('uuid_detail_inv')
                    ->toArray();

                if (!empty($deletedUuids)) {
                    $this->repo_all_trans
                        ->wherenDataIn('uuid_detail', $deletedUuids)
                        ->delete();
                }

                $this->repo_detail
                    ->wherenDataIn('id', $deletedArray)
                    ->delete();
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Save details + transaction
            |--------------------------------------------------------------------------
            */

            $detailChangeLogs = [];

            foreach ($request->coa_id as $key => $accountId) {

                $detailId = $request->id_detail[$key] ?? null;

                $qty = (float) ($request->qty[$key] ?? 0);
                $unitPrice = (float) ($request->unit_price[$key] ?? 0);

                $totalRow = round(
                    $qty * $unitPrice,
                    4
                );

                $detailData = [
                    'invoice_number' => $saveP->invoice_number,
                    'uuid_invoices' => 'from_local',
                    'uuid_item' => 'from_local',

                    'coa_id' => $accountId,
                    'desc' => $request->desc[$key] ?? null,

                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'total_amount_each_row' => $totalRow,

                    'paket_tracking_uuid' =>
                        $request->paket_tracking_uuid[$key] ?? null,

                    'divisi_travel_tracking_uuid' =>
                        $request->divisi_travel_tracking_uuid[$key] ?? null,

                    'parent_inv_id' => $saveP->id,
                    'item_id' => $request->item_id[$key] ?? null,
                    'sort_order' => isset($request->sort_order[$key])
                        ? (int) $request->sort_order[$key]
                        : $key,
                ];

                if (empty($detailId)) {
                    $detailData['uuid_detail_inv'] =
                        $this->service_global->generateUniqueString();
                }

                /*
                |--------------------------------------------------------------------------
                | Log perubahan detail
                |--------------------------------------------------------------------------
                */

                if (!empty($detailId) && $oldDetails->has($detailId)) {

                    $diffText = $this->diffDetailRow(
                        $oldDetails->get($detailId),
                        $detailData
                    );

                    if ($diffText !== '') {
                        $detailChangeLogs[] =
                            "Item '{$detailData['desc']}' diubah ({$diffText})";
                    }

                } elseif (empty($detailId)) {

                    $detailChangeLogs[] =
                        "Item '{$detailData['desc']}' ditambahkan "
                        . "(Qty: {$qty}, Harga: {$unitPrice})";
                }

                /*
                |--------------------------------------------------------------------------
                | Save detail
                |--------------------------------------------------------------------------
                */

                $saveD = $this->repo_detail->CreateOrUpdate(
                    $detailData,
                    $detailId
                );

                /*
                |--------------------------------------------------------------------------
                | Transaction COA
                |--------------------------------------------------------------------------
                */
                // $rowItemId = $request->item_id[$key] ?? null;
                //sebelumnya : if ($request->action_save != 0 && !empty($rowItemId)) { hilang agar trans tanpoa pilih item masih bisa ke insert

                if ($request->action_save != 0 && !empty($accountId)) { //kusus detail yang ada itemnya

                    $nominal = (float) $saveD->total_amount_each_row;

                    $baseNominal = round(
                        $nominal * $nominalCurrency,
                        2
                    );

                    // Cari berdasarkan uuid_detail saja.
                    // Jangan pakai reference + coa sebagai identitas utama.
                    $trans = $this->repo_all_trans
                        ->whereData([
                            'uuid_detail' => $saveD->uuid_detail_inv
                        ])
                        ->first();

                    $transactionData = [
                        'date_transaction' => $request->issue_date,
                        'uuid_coa' => $accountId,
                        'reference' => $request->reference,

                        'is_speend' => false,

                        // nominal dalam currency invoice
                        'nominal' => $nominal,

                        'created_by' => $request->user_login->id,
                        'uuid_detail' => $saveD->uuid_detail_inv,

                        // MULTI CURRENCY
                        'code_curr' => $currency,
                        'nominal_currency' => $nominalCurrency,

                        // base IDR
                        'base_nominal' => $baseNominal,
                    ];

                    $this->repo_all_trans->CreateOrUpdate(
                        $transactionData,
                        $trans ? $trans->id : null
                    );
                } else {
                    $this->repo_all_trans
                        ->whereData([
                            'uuid_detail' => $saveD->uuid_detail_inv
                        ])
                        ->delete();
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 10. Jika DRAFT -> hapus semua transaksi COA invoice
            |--------------------------------------------------------------------------
            */

            if ($request->action_save == 0) {

                $currentDetailUuids = $this->repo_detail
                    ->whereData(['parent_inv_id' => $saveP->id])
                    ->pluck('uuid_detail_inv')
                    ->filter()
                    ->toArray();

                if (!empty($currentDetailUuids)) {
                    $this->repo_all_trans
                        ->wherenDataIn(
                            'uuid_detail',
                            $currentDetailUuids
                        )
                        ->delete();
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 11. Hitung total invoice
            |--------------------------------------------------------------------------
            */

            $sumD = (float) $this->repo_detail
                ->sumDataWhereDinamis(
                    ['parent_inv_id' => $saveP->id],
                    'total_amount_each_row'
                );

            /*
            |--------------------------------------------------------------------------
            | 12. Hitung payment
            |--------------------------------------------------------------------------
            |
            | Semua payment harus dikonversi ke BASE IDR dahulu.
            | Kemudian baru dibandingkan dengan invoice.
            |
            */
            $totalPaidBase = $this->repo_trans_bank->sumPaidBaseByInvoice($saveP->id);
            // $payments = $this->repo_trans_bank
            //     ->whereData([
            //         'id_parent_invoice' => $saveP->id
            //     ])
            //     ->get();

            // $totalPaidBase = 0;

            // foreach ($payments as $payment) {

            //     if (!empty($payment->total_base_receive)) {

            //         $totalPaidBase +=
            //             (float) $payment->total_base_receive;

            //         continue;
            //     }

            //     /*
            //     | Backward compatibility untuk data lama.
            //     */

            //     if (!empty($payment->nominal_currency) && !empty($payment->nominal_receive)) {
            //         // $totalPaidBase +=
            //         //     (float) $payment->nominal_receive
            //         //     * (float) $payment->nominal_currency; //saat ada pembayaran yang menggunakan
            //         //overpya, ->menaikkan tagihan invoice, pembayaran overpay tidak terhitung
            //         $totalPaidBase = $this->repo_trans_bank->sumPaidBaseByInvoice($saveP->id);
            //     }
            // }

            /*
            |--------------------------------------------------------------------------
            | 13. Convert total payment BASE -> invoice currency
            |--------------------------------------------------------------------------
            */

            $totalPayInvoiceCurrency = 0;

            if ($nominalCurrency > 0) {
                $totalPayInvoiceCurrency = round(
                    $totalPaidBase / $nominalCurrency,
                    4
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 14. Update parent totals
            |--------------------------------------------------------------------------
            */

            $newLessNominal = max(
                0,
                $sumD - $totalPayInvoiceCurrency
            );

            $invoiceStatus = $status;

            if (
                $request->action_save != 0
                && $sumD > 0
                && $totalPayInvoiceCurrency >= $sumD
            ) {
                $invoiceStatus = 'PAID';
            }

            $updateParent = [
                'invoice_total' => $sumD,

                // disimpan dalam currency invoice
                'invoice_amount' => $totalPayInvoiceCurrency,

                'less_nominal' => $newLessNominal,

                'status' => $invoiceStatus,

                'code_curr' => $currency,
                'nominal_currency' => $nominalCurrency,
            ];

            $saveP = $this->repo->CreateOrUpdate(
                $updateParent,
                $saveP->id
            );

            /*
            |--------------------------------------------------------------------------
            | 15. Overpayment
            |--------------------------------------------------------------------------
            */

            $existingOver = $this->repo_over
                ->whereData([
                    'invoice_id' => $saveP->id
                ])
                ->first();
            $remaining = $this->repo_over->getRemainingBalance($saveP);

            if (bccomp($remaining, '0', 4) > 0) {
                if ($existingOver) {
                    $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $remaining], $existingOver->id);
                } else {
                    $this->repo_over->CreateOrUpdate([
                        'nominal_overpayment' => $remaining,
                        'invoice_id' => $saveP->id,
                        'trans_bank_id' => null,
                    ], null);
                }
            } elseif ($existingOver && (float) $existingOver->nominal_overpayment != 0) {
                $this->repo_over->CreateOrUpdate(['nominal_overpayment' => 0], $existingOver->id);
            }
            //--olde 4-11-2026
            // if ($totalPayInvoiceCurrency > $sumD) {

            //     $totalOverpayment = round(
            //         $totalPayInvoiceCurrency - $sumD,
            //         4
            //     ) * $saveP->nominal_currency;

            //     if ($existingOver) {

            //         $this->repo_over->CreateOrUpdate([
            //             'nominal_overpayment' => $totalOverpayment,
            //         ], $existingOver->id);

            //     } else {

            //         $this->repo_over->CreateOrUpdate([
            //             'nominal_overpayment' => $totalOverpayment,
            //             'invoice_id' => $saveP->id,
            //             'trans_bank_id' => null,
            //         ], null);
            //     }

            // } elseif (
            //     $existingOver
            //     && (float) $existingOver->nominal_overpayment > 0
            // ) {

            //     $this->repo_over->CreateOrUpdate([
            //         'nominal_overpayment' => 0,
            //     ], $existingOver->id);
            // }
            //--olde 4-11-2026
            /*
            |--------------------------------------------------------------------------
            | 16. Log perubahan currency/rate
            |--------------------------------------------------------------------------
            */

            $parentChangeText = $isUpdate
                ? $this->diffParentRow(
                    $oldParent,
                    $request,
                    $saveP
                )
                : '';

            if ($currencyChanged) {
                $parentChangeText .=
                    ($parentChangeText !== '' ? '; ' : '')
                    . "Currency: {$oldCurrency} → {$currency}"
                    . "; Rate: {$nominalCurrency}";
            }

            $summaryParts = [];

            if ($parentChangeText !== '') {
                $summaryParts[] = $parentChangeText;
            }

            if (!empty($detailChangeLogs)) {
                $summaryParts[] = implode(
                    '; ',
                    $detailChangeLogs
                );
            }

            $actionLabel = $isUpdate
                ? 'mengubah'
                : 'membuat';

            $logMessage =
                $request->user_login->name
                . " {$actionLabel} transaksi invoice "
                . $saveP->contact_name
                . " [{$currency}, rate {$nominalCurrency}]";

            if (!empty($summaryParts)) {
                $logMessage .=
                    '. Detail: '
                    . implode('. ', $summaryParts);
            } else {
                $logMessage .= '.';
            }

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                $saveP->id
            );

            DB::commit();

            return $this->autoResponse($saveP);

        } catch (\Throwable $th) {

            DB::rollBack();

            return $this->error(
                $th->getMessage()
                . ' at line '
                . $th->getLine(),
                422
            );
        }
    }

    public function storeParentNoCurrency(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer',
            'contact_id' => 'required|integer|exists:data_jamaah_xeros,id',
            'issue_date' => 'required|date',
            'due_date' => 'required|date',
            'reference' => 'required|string',
            'action_save' => 'required|integer|between:0,2',
            'code_curr' => 'required|string',
            // 'invoice_number' => 'nullable|string',

            'item_id' => 'required|array|min:1',
            'desc' => 'required|array|min:1',
            'qty' => 'required|array|min:1',
            'unit_price' => 'required|array|min:1',
            'coa_id' => 'required|array|min:1',
            'paket_tracking_uuid' => 'nullable|array',
            'divisi_travel_tracking_uuid' => 'nullable|array',
            'id_detail' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors());
        }

        if (env('CONFIG_CURR_LOCAL')) {
            $cek_nominal_currency = MasterCurrency::where('code_curr', $request->code_curr)->value('nominal_currency');
        } else {
            $cek_nominal_currency = $request->code_curr == 'SAR' ? self::sarToIdr(1) : 1;
        }

        $request->merge([
            'status' => $request->action_save == 0 ? 'DRAFT' : 'AUTHORISED', // 0->draft, 1/2->approve, harus di perbaiki
            'reference' => strtolower($request->reference),
            'nominal_currency' => $cek_nominal_currency
        ]);

        $total_pay = 0;
        $isUpdate = !empty($request->id);

        DB::beginTransaction();
        try {
            // ================== SNAPSHOT "SEBELUM" — WAJIB diambil sebelum ada mutasi apapun ==================
            $oldParent = $isUpdate ? $this->repo->whereData(['id' => $request->id])->first() : null;
            $oldDetails = $isUpdate
                ? $this->repo_detail->whereData(['parent_inv_id' => $request->id])->get()->keyBy('id')
                : collect();

            // 1. Save Parent
            $get_contact = $this->repo_jamaah->whereData(['id' => $request->contact_id])->first();

            $mergeData = [
                'contact_name' => $get_contact->full_name,
                'uuid_contact' => 'from_local'
            ];
            if (empty($request->id)) {
                $mergeData['invoice_number'] = $request->invoice_number != 'auto' || $request->invoice_number == null ? $request->invoice_number : $this->service_global->generateNewInvoiceNumber();
                $mergeData['invoice_uuid'] = $this->service_global->generateUniqueRandomStringInvoice();
            }
            $request->merge($mergeData);

            $saveP = $this->repo->CreateOrUpdate(
                $request->except(['coa_id', 'desc', 'qty', 'unit_price', 'nama_paket', 'divisi', 'id_detail', 'action_save', 'invoice_nuber']),
                $request->id
            );

            // 2. Hapus Detail yang Dibuang
            $deleted_array = [];
            if ($saveP->id) {
                $allDetailIds = $this->repo_detail->whereData(['parent_inv_id' => $saveP->id])->pluck('id')->toArray();
                $providedDetailIds = $request->id_detail ? array_filter($request->id_detail) : [];
                $deleted_array = array_diff($allDetailIds, $providedDetailIds);

                if (!empty($deleted_array)) {
                    $deletedUuids = $this->repo_detail->wherenDataIn('id', $deleted_array)->pluck('uuid_detail_inv')->toArray();
                    if (!empty($deletedUuids)) {
                        $this->repo_all_trans->wherenDataIn('uuid_detail', $deletedUuids)->delete();
                    }
                    $this->repo_detail->wherenDataIn('id', $deleted_array)->delete();
                }
            }

            // 3. Save Details (Create / Update) + catat perubahan tiap baris utk log
            $detailChangeLogs = [];

            foreach ($request->coa_id as $key => $accountId) {
                $detailId = $request->id_detail[$key] ?? null;

                $detailData = [
                    'invoice_number' => $saveP->invoice_number,
                    'uuid_invoices' => 'from_local',
                    'uuid_item' => 'from_local',
                    'coa_id' => $accountId,
                    'desc' => $request->desc[$key] ?? null,
                    'qty' => $request->qty[$key] ?? 0,
                    'unit_price' => $request->unit_price[$key] ?? 0,
                    'total_amount_each_row' => ($request->qty[$key] ?? 0) * ($request->unit_price[$key] ?? 0),
                    'paket_tracking_uuid' => $request->paket_tracking_uuid[$key] ?? null,
                    'divisi_travel_tracking_uuid' => $request->divisi_travel_tracking_uuid[$key] ?? null,
                    'parent_inv_id' => $saveP->id,
                    'item_id' => $request->item_id[$key] ?? null
                ];

                if (empty($detailId)) {
                    $detailData['uuid_detail_inv'] = $this->service_global->generateUniqueString();
                }

                // --- Bandingkan SEBELUM disimpan, terhadap snapshot lama ---
                if (!empty($detailId) && $oldDetails->has($detailId)) {
                    $diffText = $this->diffDetailRow($oldDetails->get($detailId), $detailData);
                    if ($diffText !== '') {
                        $detailChangeLogs[] = "Item '{$detailData['desc']}' diubah ({$diffText})";
                    }
                } elseif (empty($detailId)) {
                    $detailChangeLogs[] = "Item '{$detailData['desc']}' ditambahkan (Qty: {$detailData['qty']}, Harga: {$detailData['unit_price']})";
                }

                $save_d = $this->repo_detail->CreateOrUpdate($detailData, $detailId);

                // 4. Manajemen Transaksi
                if ($request->action_save != 0) {
                    $cek_create_trans = $this->repo_all_trans->whereData([
                        'reference' => $request->reference,
                        'uuid_coa' => $accountId,
                        'uuid_detail' => $save_d->uuid_detail_inv
                    ])->first();

                    if ($cek_create_trans) {
                        $cek_create_trans->is_speend = false;
                        $cek_create_trans->nominal = $save_d->total_amount_each_row ?? 0;
                        $cek_create_trans->save();
                    } else {
                        $data_trans_create = [
                            'date_transaction' => $request->issue_date,
                            'uuid_coa' => $accountId,
                            'reference' => $request->reference,
                            'is_speend' => false,
                            'nominal' => $save_d->total_amount_each_row,
                            'created_by' => $request->user_login->id,
                            'uuid_detail' => $save_d->uuid_detail_inv
                        ];
                        $this->repo_all_trans->CreateOrUpdate($data_trans_create, null);
                    }
                }
            }

            // Item yang dihapus, catat juga (nama diambil dari snapshot lama)
            foreach ($deleted_array as $delId) {
                $old = $oldDetails->get($delId);
                if ($old) {
                    $detailChangeLogs[] = "Item '{$old->desc}' dihapus";
                }
            }

            // 5. Update Total Keseluruhan Parent

            if ($isUpdate) {
                $total_pay = $this->repo_trans_bank
                    ->whereData(['id_parent_invoice' => $request->id]) // <- perbaiki di sini
                    ->get()
                    ->sum(fn($t) => $t->nominal_receive + $t->nominal_spend);
            }

            $sumD = $this->repo_detail->sumDataWhereDinamis(['parent_inv_id' => $saveP->id], 'total_amount_each_row');
            $invoiceAmount = $saveP->invoice_amount ?? 0;
            $newLessNominal = max(0, $sumD - $total_pay); //max(0, $sumD - $invoiceAmount);

            $this->repo->CreateOrUpdate(['invoice_total' => $sumD, 'less_nominal' => $newLessNominal], $saveP->id);
            $existingOver = $this->repo_over->whereData(['invoice_id' => $saveP->id])->first();
            if ($total_pay > $sumD) {//if ($invoiceAmount > $sumD) {
                // harga BERKURANG sampai di bawah yang sudah dibayar -> overpayment baru muncul / membesar
                $totalOverpayment = $total_pay - $sumD;

                if ($existingOver) {
                    $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $totalOverpayment], $existingOver->id);
                } else {
                    $this->repo_over->CreateOrUpdate([
                        'nominal_overpayment' => $totalOverpayment,
                        'invoice_id' => $saveP->id,
                        'trans_bank_id' => null // tidak ada transaksi bank baru di alur ini — lihat catatan di bawah
                    ], null);
                }
            } elseif ($existingOver && $existingOver->nominal_overpayment > 0) {
                // harga BERTAMBAH sampai menutup overpayment lama -> di-nol-kan, bukan dibiarkan nyangkut
                $this->repo_over->CreateOrUpdate(['nominal_overpayment' => 0], $existingOver->id);
            }

            // ================== SUSUN PESAN LOG BERISI DETAIL PERUBAHAN ==================
            $parentChangeText = $isUpdate ? $this->diffParentRow($oldParent, $request, $saveP) : '';

            $summaryParts = [];
            if ($parentChangeText !== '') {
                $summaryParts[] = $parentChangeText;
            }
            if (!empty($detailChangeLogs)) {
                $summaryParts[] = implode('; ', $detailChangeLogs);
            }

            $actionLabel = $isUpdate ? 'currency ' . $request->code_curr . "-" . $cek_nominal_currency . ' | mengubah' : 'currency ' . $request->code_curr . "-" . $cek_nominal_currency . '| membuat';
            $logMessage = $request->user_login->name . ' ' . $actionLabel . ' transaksi invoice ' . $saveP->contact_name;
            $logMessage .= !empty($summaryParts)
                ? '. Detail: ' . implode('. ', $summaryParts)
                : ($isUpdate ? '. Tidak ada perubahan data.' : '.');

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                $saveP->id
            );

            DB::commit();
            return $this->autoResponse($saveP);

        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->error($th->getMessage() . ' at line ' . $th->getLine(), 500);
        }
    }

    /**
     * Bandingkan field parent invoice (lama vs baru). Tanggal dinormalisasi ke 'Y-m-d'
     * dulu, biar '2026-01-05' vs '2026-01-05 00:00:00' tidak dianggap beda.
     */
    private function diffParentRow($oldParent, Request $request, $saveP): string
    {
        if (!$oldParent) {
            return '';
        }

        $fieldLabels = [
            'contact_name' => 'Kontak',
            'issue_date' => 'Tgl Invoice',
            'due_date' => 'Jatuh Tempo',
            'reference' => 'Referensi',
            'status' => 'Status',
            'code_curr' => 'Currency',
            'nominal_currency' => 'Rate',
        ];
        $dateFields = ['issue_date', 'due_date'];

        $newValues = [
            'contact_name' => $saveP->contact_name,
            'issue_date' => $request->issue_date,
            'due_date' => $request->due_date,
            'reference' => $request->reference,
            'status' => $request->status,
            'code_curr' => $saveP->code_curr,
            'nominal_currency' => $saveP->nominal_currency,
        ];

        $changes = [];
        foreach ($fieldLabels as $field => $label) {
            $oldVal = $oldParent->{$field} ?? null;
            $newVal = $newValues[$field] ?? null;

            if ($field === 'nominal_currency') {
                $oldVal = round((float) $oldVal, 8);
                $newVal = round((float) $newVal, 8);
            } elseif (in_array($field, $dateFields, true)) {
                $oldVal = $oldVal
                    ? Carbon::parse($oldVal)->format('Y-m-d')
                    : null;

                $newVal = $newVal
                    ? Carbon::parse($newVal)->format('Y-m-d')
                    : null;
            } else {
                $oldVal = (string) $oldVal;
                $newVal = (string) $newVal;
            }
        }

        return implode('; ', $changes);
    }

    /**
     * Bandingkan field 1 baris detail invoice (lama vs baru).
     */
    private function diffDetailRow($oldDetail, array $newDetailData): string
    {
        $fieldLabels = [
            'desc' => 'Deskripsi',
            'qty' => 'Qty',
            'unit_price' => 'Harga',
            'coa_id' => 'Akun',
            'item_id' => 'Item',
        ];

        $changes = [];
        foreach ($fieldLabels as $field => $label) {
            $oldVal = (string) ($oldDetail->{$field} ?? '');
            $newVal = (string) ($newDetailData[$field] ?? '');
            if ($oldVal !== $newVal) {
                $changes[] = "{$label}: '{$oldVal}' → '{$newVal}'";
            }
        }

        return implode(', ', $changes);
    }
    public function getImageDetailOld(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'invoice_id' => 'required|exists:invoices_all_from_xeros,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()->first()
            ], 400);
        }

        try {
            $invoiceId = $request->input('invoice_id');
            $directory = public_path('uploads/images/invoices');

            // Jika folder belum ada, berarti belum ada gambar sama sekali
            if (!File::exists($directory)) {
                return response()->json([
                    'success' => true,
                    'data' => []
                ], 200);
            }
            $pattern = $directory . '/*_' . $invoiceId . '.webp';
            $matchedFiles = glob($pattern);

            $images = [];

            if ($matchedFiles) {
                foreach ($matchedFiles as $file) {
                    $filename = basename($file);

                    $images[] = [
                        'name' => $filename,
                        'size' => filesize($file), // Dropzone butuh ukuran file (bytes)
                        'url' => url('uploads/images/invoices/' . $filename) // Full path URL
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data' => $images
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal mengambil data gambar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function removeImage(Request $request)
    {
        $fileName = basename($request->input('file_name'));   // sanitize!

        $imgPath = public_path('uploads/images/invoices/' . $fileName);
        $pdfPath = public_path('uploads/pdf/invoices/' . $fileName);

        $deleted = false;
        if (file_exists($imgPath))
            $deleted = unlink($imgPath);
        if (file_exists($pdfPath))
            $deleted = unlink($pdfPath) || $deleted;

        if ($deleted) {
            // Format nama file dari uploadMultiple: {invoice_number}_{sha1}_{invoiceId}.{webp|pdf}
            $invoiceNumber = null;
            $invoiceId = null;
            if (preg_match('/^(.+)_[a-f0-9]{40}_(\d+)\.(webp|pdf)$/i', $fileName, $m)) {
                $invoiceNumber = $m[1];
                $invoiceId = (int) $m[2];
            }

            $logMessage = $request->user_login->name
                . ' menghapus file ' . $fileName
                . ($invoiceNumber ? ' dari invoice ' . $invoiceNumber : '');

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                $invoiceId,
                null
            );
        }
        return response()->json([
            'success' => (bool) $deleted,
            'message' => $deleted ? 'File dihapus.' : 'File tidak ditemukan.',
        ]);
    }

    public function removeImageOld(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file_name' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()->first()
            ], 400);
        }

        try {
            $filename = $request->input('file_name');

            // Keamanan tambahan: Cegah directory traversal attack (misal nama file '../gambar.webp')
            if (preg_match('/\.\./', $filename)) {
                return response()->json(['error' => 'Nama file tidak valid.'], 400);
            }

            $filePath = public_path('uploads/images/invoices/' . $filename);

            // Cek apakah file fisik ada, lalu hapus
            if (File::exists($filePath)) {
                File::delete($filePath);

                return response()->json([
                    'success' => true,
                    'message' => 'Gambar berhasil dihapus dari server.'
                ], 200);
            }

            return response()->json(['error' => 'Gambar tidak ditemukan di server.'], 404);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }


    public function uploadMultiple(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|array',
            'file.*' => 'required|file|mimes:jpeg,png,jpg,webp,pdf|max:5000',
            'invoice_id' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()->first()
            ], 400);
        }

        try {
            $files = $request->file('file');
            $invoiceId = $request->input('invoice_id');

            // ── Dua folder terpisah ──
            $imagePath = public_path('uploads/images/invoices');
            $pdfPath = public_path('uploads/pdf/invoices');

            if (!file_exists($imagePath)) {
                mkdir($imagePath, 0755, true);
            }
            if (!file_exists($pdfPath)) {
                mkdir($pdfPath, 0755, true);
            }

            $invNumber = $this->repo->whereData(['id' => $invoiceId])->first();
            if (!$invNumber) {
                return response()->json(['error' => 'Invoice tidak ditemukan.'], 404);
            }

            // Nomor invoice berisi "/" (mis. INV/H/20261214/0002) → tidak boleh
            // dipakai mentah-mentah sebagai nama file, karena dianggap sub-folder.
            // Semua karakter selain huruf/angka/minus diganti "-".
            $safeInvNumber = trim(
                preg_replace('/[^A-Za-z0-9\-]+/', '-', (string) $invNumber->invoice_number),
                '-'
            );
            if ($safeInvNumber === '') {
                $safeInvNumber = 'INV';
            }

            $uploadedFilesData = [];
            $duplicateFilesData = [];
            $seenHashesInThisRequest = [];

            foreach ($files as $index => $file) {

                $fileHash = sha1_file($file->getRealPath());

                // ── Cek global: hash masih ada di folder image ATAU pdf ──
                $existingImg = glob($imagePath . '/*_' . $fileHash . '_*.webp') ?: [];
                $existingPdf = glob($pdfPath . '/*_' . $fileHash . '_*.pdf') ?: [];

                if (
                    !empty($existingImg) || !empty($existingPdf)
                    || in_array($fileHash, $seenHashesInThisRequest)
                ) {

                    $duplicateFilesData[] = [
                        'original_name' => $file->getClientOriginalName(),
                        'message' => 'File ini sudah pernah diupload sebelumnya dan masih tersimpan di server.',
                    ];
                    continue;
                }

                $seenHashesInThisRequest[] = $fileHash;

                // ── Deteksi tipe ──
                $mimeType = $file->getMimeType();
                $extension = strtolower($file->getClientOriginalExtension());
                $isPdf = ($mimeType === 'application/pdf') || ($extension === 'pdf');

                // ── 4A. PDF → simpan ke folder pdf ──
                if ($isPdf) {
                    $filename = $safeInvNumber . '_' . $fileHash . '_' . $invoiceId . '.pdf';
                    $file->move($pdfPath, $filename);
                    $finalSizeKb = round(filesize($pdfPath . '/' . $filename) / 1024, 2);

                    $uploadedFilesData[] = [
                        'file_name' => $filename,
                        'file_url' => url('uploads/pdf/invoices/' . $filename),
                        'final_size' => $finalSizeKb . ' KB',
                        'type' => 'pdf',
                    ];
                    continue;
                }

                // ── 4B. Gambar → resize + compress → webp, simpan ke folder image ──
                $img = Image::make($file->getRealPath());

                if ($img->width() > 1200) {
                    $img->resize(1200, null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }

                $quality = 90;
                $targetSize = 90 * 1024;
                $encodedData = $img->encode('webp', $quality);

                while (strlen($encodedData) > $targetSize && $quality > 10) {
                    $quality -= 10;
                    $encodedData = $img->encode('webp', $quality);
                }
                if (strlen($encodedData) > $targetSize) {
                    $img->resize($img->width() * 0.7, null, function ($constraint) {
                        $constraint->aspectRatio();
                    });
                    $encodedData = $img->encode('webp', 40);
                }

                $filename = $safeInvNumber . '_' . $fileHash . '_' . $invoiceId . '.webp';
                file_put_contents($imagePath . '/' . $filename, $encodedData);

                $finalSizeKb = round(filesize($imagePath . '/' . $filename) / 1024, 2);

                $uploadedFilesData[] = [
                    'file_name' => $filename,
                    'file_url' => url('uploads/images/invoices/' . $filename),
                    'final_size' => $finalSizeKb . ' KB',
                    'type' => 'image',
                ];
            }

            if (count($uploadedFilesData) > 0) {
                $jmlPdf = collect($uploadedFilesData)->where('type', 'pdf')->count();
                $jmlImage = collect($uploadedFilesData)->where('type', 'image')->count();

                $logMessage = $request->user_login->name
                    . ' mengupload ' . count($uploadedFilesData) . ' file'
                    . ' (' . $jmlImage . ' gambar, ' . $jmlPdf . ' PDF)'
                    . ' untuk invoice ' . $invNumber->invoice_number
                    . (count($duplicateFilesData) > 0
                        ? ', ' . count($duplicateFilesData) . ' file duplikat dilewati'
                        : '');

                $this->service_global->saveLogHistory(
                    $request->user_login->id,
                    $logMessage,
                    $request->userAgent(),
                    $request->ip(),
                    $invNumber->id,
                    null
                );
            }

            return response()->json([
                'success' => true,
                'message' => count($uploadedFilesData) > 0
                    ? 'Proses upload selesai.'
                    : 'Semua file yang dikirim sudah pernah diupload sebelumnya.',
                'data' => $uploadedFilesData,
                'duplicates' => $duplicateFilesData,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal memproses file: ' . $e->getMessage()
            ], 500);
        }
    }

    public function detailInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:invoices_all_from_xeros,id'
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors());
        }
        // dd(222);
        $data = $this->repo->WhereDataWith([
            'getDetailById',
            'getDetailById.getCoa',
            'getDetailById.getItem',
            'getPayment',
            'getHistoryInvoice',
            'getOverPay',
            'getJamaah.listAllOverpay',
            'brandingTheme.travel',
            'getFeeOverpay',//history pengembalian
            // 'getDetailById.trackingCategoryPaket'
        ], ['id' => $request->id])->first();
        return $this->autoResponse($data);
    }


    public function storePaymentOver(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer',
            'uuid_bank' => 'required|integer|exists:bank_xeros,id',
            'nominal_spend' => 'required|integer',//nominal overpay yang dibayarkan
            'reference_detail' => 'required|string',
            'date_transaction' => 'required|date',
            'parent_inv_id' => 'required|integer|exists:invoices_all_from_xeros,id',
            'overpay_id' => 'required|integer|exists:overpayments,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 500);
        }

        $cekData = $this->repo->whereData(['id' => $request->parent_inv_id])->first();
        $cekBankOver = $this->repo_over->whereData(['id' => $request->overpay_id])->first();

        //repo_over : data unutk menyimpan ketika terjadi overpayment saja
        //repo : invoice parent
        //repo_trans_bank : transaksi bank -> add payemnt
        if ($request->nominal_spend > $cekBankOver->nominal_overpayment) {
            return $this->error('nominal transfer melebihi total overpayment', 400);
        }


        $request->merge([
            'created_by' => $request->user_login->id,
            'nominal_transfer' => 0,
            'nominal_receive' => 0,
            'uuid_bank' => $request->uuid_bank,//$cekBankOver->bank_id,
            'overpay_id' => $request->overpay_id
        ]);


        DB::beginTransaction();
        try {
            $nominal_paid_final = $cekData->invoice_amount + $request->nominal_spend;
            $final_less = max(0, $cekData->invoice_total - $nominal_paid_final);
            $param_inv_save = ['invoice_amount' => $nominal_paid_final, 'less_nominal' => $final_less];
            $invP = $this->repo->CreateOrUpdate($param_inv_save, $request->parent_inv_id);//update invoice nominal
            //dd($cekData->nominal_currency);
            $request->merge([
                'id_parent_invoice' => $request->parent_inv_id,
                'nominal_currency' => $cekData->nominal_currency, //AMBIL CUrrency invoice baru, bukan invoice lama
                'total_base_spend' => $cekData->nominal_currency * $request->nominal_spend
            ]);
            $saveP = $this->repo_trans_bank->CreateOrUpdate($request->all(), null);//create transaksi
            $this->_recalcBankSummary((int) $request->uuid_bank);
            if ($invP->invoice_amount >= $invP->invoice_total) {//update status transinvoice
                $this->repo->CreateOrUpdate(['status' => 'PAID'], $request->parent_inv_id);
            }

            $actionLabel = 'membuat pembayaran invoice ' . $invP->invoice_number . " ";
            $logMessage = $request->user_login->name . ' ' . $actionLabel . ' ' . $saveP->name_contact . " sebesar " . $request->nominal_spend .
                " pada bank overpayment ";

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                $invP->id,
                null
            );
            $update_repo_ = ['nominal_overpayment' => $cekBankOver->nominal_overpayment - $request->nominal_spend];
            $this->repo_over->CreateOrUpdate($update_repo_, $request->overpay_id);
            DB::commit();
            return $this->autoResponse($saveP);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->error($th->getMessage(), 400);
        }

    }

    public function getImageDetail(Request $request)
    {
        $invoiceId = $request->input('invoice_id');

        if (!$invoiceId) {
            return response()->json([
                'data' => ['success' => false, 'data' => [], 'message' => 'invoice_id kosong']
            ], 400);
        }

        // ── Path dua folder ──
        $imagePath = public_path('uploads/images/invoices');
        $pdfPath = public_path('uploads/pdf/invoices');

        // ── Pola file: {invoice_number}_{hash}_{invoice_id}.{ext} ──
        // Karena invoice_number tidak diketahui di sini, pakai pola:
        //   *_*_{invoiceId}.webp  dan  *_*_{invoiceId}.pdf
        $imgPattern = $imagePath . '/*_' . $invoiceId . '.webp';
        $pdfPattern = $pdfPath . '/*_' . $invoiceId . '.pdf';

        $result = [];

        // ── Gambar (webp) ──
        foreach (glob($imgPattern) ?: [] as $filePath) {
            $name = basename($filePath);
            $result[] = [
                'name' => $name,
                'size' => filesize($filePath),
                'url' => url('uploads/images/invoices/' . $name),
                'type' => 'image',
            ];
        }

        // ── PDF ──
        foreach (glob($pdfPattern) ?: [] as $filePath) {
            $name = basename($filePath);
            $result[] = [
                'name' => $name,
                'size' => filesize($filePath),
                'url' => url('uploads/pdf/invoices/' . $name),
                'type' => 'pdf',
            ];
        }

        // ── Urutkan: gambar dulu, lalu PDF, lalu nama ──
        usort($result, function ($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'image' ? -1 : 1;
            }
            return strcmp($a['name'], $b['name']);
        });

        return response()->json([
            'data' => [
                'success' => true,
                'data' => $result,
            ]
        ]);
    }

    private function recallDeleteSummary(int $bankId, $inv_id)
    {
        $receive = $this->repo_trans_bank->sumDataWhereDinamis(
            ['uuid_bank' => $bankId, 'id_parent_invoice' => $inv_id],
            'total_base_receive'
        );
        $spend = $this->repo_trans_bank->sumDataWhereDinamis(
            ['uuid_bank' => $bankId, 'id_parent_invoice' => $inv_id],
            'total_base_spend'
        );

        $oldIn = $this->repo_bank_summary->whereData(['bank_id' => $bankId])->first();
        $this->repo_bank_summary->updateCreate([
            'bank_id' => $bankId,
            'nominal_in' => $oldIn->nominal_in - $receive,
            'nominal_out' => $oldIn->nominal_out - $spend,
            'final_nominal' => $oldIn->final_nominal - ($receive - $spend),
        ]);
    }

    // Summary bank dalam mata uang dokumen (nominal_receive / nominal_spend), bukan base IDR.
// Untuk kembali ke IDR: ganti pemanggilan ke _recalcBankSummary.
    private function _recalcBankSummaryCurrency(int $bankId): void //nominal ori
    {
        $nominalIn = (float) ($this->repo_trans_bank->sumDataWhereDinamis(
            ['uuid_bank' => $bankId],
            'nominal_receive'
        ) ?? 0);

        $nominalOut = (float) ($this->repo_trans_bank->sumDataWhereDinamis(
            ['uuid_bank' => $bankId],
            'nominal_spend'
        ) ?? 0);

        $summary = $this->repo_bank_summary
            ->whereData(['bank_id' => $bankId])
            ->first();

        $this->repo_bank_summary->CreateOrUpdate([
            'bank_id' => $bankId,
            'nominal_in' => round($nominalIn, 4),
            'nominal_out' => round($nominalOut, 4),
            'final_nominal' => round($nominalIn - $nominalOut, 4),
        ], $summary ? $summary->id : null);
    }
    private function _recalcBankSummary(int $bankId): void
    {
        $nominalIn = (float) ($this->repo_trans_bank->sumDataWhereDinamis(
            ['uuid_bank' => $bankId],
            'total_base_receive'
        ) ?? 0);

        $nominalOut = (float) ($this->repo_trans_bank->sumDataWhereDinamis(
            ['uuid_bank' => $bankId],
            'total_base_spend'
        ) ?? 0);

        $summary = $this->repo_bank_summary
            ->whereData(['bank_id' => $bankId])
            ->first();

        $this->repo_bank_summary->CreateOrUpdate([
            'bank_id' => $bankId,
            'nominal_in' => round($nominalIn, 4),
            'nominal_out' => round($nominalOut, 4),
            'final_nominal' => round($nominalIn - $nominalOut, 4),
        ], $summary ? $summary->id : null);
    }
    public function storePayment(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer',
            'uuid_bank' => 'required|integer|exists:bank_xeros,id',
            'nominal_receive' => 'required|integer|min:1',
            'reference_detail' => 'required|string',
            'date_transaction' => 'required|date',
            'parent_inv_id' => 'required|integer|exists:invoices_all_from_xeros,id',
            //'item_id_for_payment' => 'nullable|integer|exists:items_paket_all_from_xeros,id',
            // 'item_id_for_payment' => 'nullable|array',
            // 'item_id_for_payment.*' => 'integer|exists:items_paket_all_from_xeros,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 500);
        }

        $cekData = $this->repo->whereData(['id' => $request->parent_inv_id])->first();


        //$sisaTagihan = $cekData->less_nominal;

        // if ($request->nominal_receive > $cekData->invoice_total) { //izinkan overpayment
        //     return $this->error("Nominal melebihi total tagihan (due: {$cekData->invoice_total})", 400);
        // }

        // if ($request->nominal_receive > $sisaTagihan) { //izinkan overpayment
        //     return $this->error("Nominal melebihi sisa tagihan yang belum dibayar (sisa: {$sisaTagihan})", 400);
        // }

        $request->merge([
            'created_by' => $request->user_login->id,
            'nominal_transfer' => 0,
            'nominal_spend' => 0
        ]);

        DB::beginTransaction();
        try {
            $nominal_paid_final = $cekData->invoice_amount + $request->nominal_receive;
            // sisa tagihan = total tagihan - total dibayar, tidak boleh minus.
// kalau sudah lebih bayar (overpay), sisa tagihan otomatis 0.
            $final_less = max(0, $cekData->invoice_total - $nominal_paid_final);

            $param_inv_save = ['invoice_amount' => $nominal_paid_final, 'less_nominal' => $final_less];
            $invP = $this->repo->CreateOrUpdate($param_inv_save, $request->parent_inv_id);
            $nominalReceiveBase = ceil($request->nominal_receive * $cekData->nominal_currency);
            $request->merge([
                'id_parent_invoice' => $request->parent_inv_id,
                'total_base_receive' => $nominalReceiveBase,
                'nominal_currency' => $invP->nominal_currency
            ]);
            $saveP = $this->repo_trans_bank->CreateOrUpdate($request->all(), null);
            $this->_recalcBankSummary((int) $request->uuid_bank);//_recalcBankSummaryCurrency

            if ($invP->invoice_amount >= $invP->invoice_total) {
                $this->repo->CreateOrUpdate(['status' => 'PAID'], $request->parent_inv_id);
            }

            $actionLabel = 'membuat pembayaran invoice ' . $invP->invoice_number . " ";
            $logMessage = $request->user_login->name . ' ' . $actionLabel . ' ' . $saveP->name_contact . " sebesar " . $request->nominal_receive .
                " pada bank " . $saveP->name_bank;

            if ($invP->invoice_amount > $invP->invoice_total) {
                $cek_over_sbelumnya = $this->repo_over->whereData(['invoice_id' => $invP->id])->first();

                // invoice_amount sudah kumulatif -> ini otomatis TOTAL overpayment saat ini,
                // jadi ditulis ulang (bukan dijumlahkan lagi ke nominal_overpayment lama)
                //$totalOverpayment = $invP->invoice_amount - $invP->invoice_total;
                $totalOverpayment = $this->repo_over->getRemainingBalance($invP);

                if ($cek_over_sbelumnya) {
                    $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $totalOverpayment], $cek_over_sbelumnya->id);
                } else {
                    $this->repo_over->CreateOrUpdate([
                        'nominal_overpayment' => $totalOverpayment,
                        'invoice_id' => $request->parent_inv_id,
                        'trans_bank_id' => $saveP->id,
                        'jamaah_contact_id' => $invP->contact_id,
                        'bank_id' => $request->uuid_bank
                    ], null);
                }
            }

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                $invP->id,
                null
            );
            DB::commit();
            return $this->autoResponse($saveP);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->error($th->getMessage(), 400);
        }


    }

    /**
     * Salinan storePayment khusus payment gateway, dipanggil dari command.
     * Jangan dibuatkan route. Kalau gagal, melempar exception.
     */
    public function storePaymentGateway(int $invoiceId, int $bankId, int $amount, string $reference, string $date, $user, ?int $itemId = null)
    {
        return DB::transaction(function () use ($invoiceId, $bankId, $amount, $reference, $date, $user, $itemId) {
            $cekData = $this->repo->whereData(['id' => $invoiceId])->lockForUpdate()->first();

            if (!$cekData) {
                throw new \RuntimeException('Invoice tidak ditemukan.');
            }
            if (!in_array($cekData->status, ['AUTHORISED', 'PAID'], true)) {
                throw new \RuntimeException('Status invoice tidak bisa dibayar: ' . $cekData->status);
            }
            if (strtoupper((string) $cekData->code_curr) !== 'IDR') {
                throw new \RuntimeException('Payment gateway hanya untuk invoice IDR.');
            }
            if ($amount < 1) {
                throw new \RuntimeException('Nominal tidak valid.');
            }

            $paidFinal = $cekData->invoice_amount + $amount;

            $invP = $this->repo->CreateOrUpdate([
                'invoice_amount' => $paidFinal,
                'less_nominal' => max(0, $cekData->invoice_total - $paidFinal),
            ], $invoiceId);
            if (is_string($invP) || !$invP) {
                throw new \RuntimeException('Gagal mencatat pembayaran: ' . (is_string($invP) ? $invP : 'tidak ada data'));
            }

            $saveP = $this->repo_trans_bank->CreateOrUpdate([
                'uuid_bank' => $bankId,
                'nominal_receive' => $amount,
                'nominal_spend' => 0,
                'nominal_transfer' => 0,
                'reference_detail' => $reference,
                'date_transaction' => $date,
                'parent_inv_id' => $invoiceId,
                'id_parent_invoice' => $invoiceId,
                'total_base_receive' => ceil($amount * $cekData->nominal_currency),
                'nominal_currency' => $invP->nominal_currency,
                'created_by' => $user->id,
            ], null);
            if (is_string($saveP) || !$saveP) {
                throw new \RuntimeException('Gagal mencatat pembayaran: ' . (is_string($saveP) ? $saveP : 'tidak ada data'));
            }
            if ($itemId !== null) {
                $saveP->forceFill(['item_id_for_payment' => $itemId])->save();
            }

            $this->_recalcBankSummary($bankId);

            if ($invP->invoice_amount >= $invP->invoice_total) {
                $x = $this->repo->CreateOrUpdate(['status' => 'PAID'], $invoiceId);
                if (is_string($x) || !$x) {
                    throw new \RuntimeException('Gagal mencatat pembayaran: ' . (is_string($x) ? $x : 'tidak ada data'));
                }
            }

            if ($invP->invoice_amount > $invP->invoice_total) {
                $over = $this->repo_over->whereData(['invoice_id' => $invP->id])->first();
                $total = $this->repo_over->getRemainingBalance($invP);

                if ($over) {
                    $x = $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $total], $over->id);
                    if (is_string($x) || !$x) {
                        throw new \RuntimeException('Gagal mencatat pembayaran: ' . (is_string($x) ? $x : 'tidak ada data'));
                    }
                } else {
                    $x = $this->repo_over->CreateOrUpdate([
                        'nominal_overpayment' => $total,
                        'invoice_id' => $invoiceId,
                        'trans_bank_id' => $saveP->id,
                        'jamaah_contact_id' => $invP->contact_id,
                        'bank_id' => $bankId,
                    ], null);
                    if (is_string($x) || !$x) {
                        throw new \RuntimeException('Gagal mencatat pembayaran: ' . (is_string($x) ? $x : 'tidak ada data'));
                    }
                }
            }

            $this->service_global->saveLogHistory(
                $user->id,
                $user->name . ' membuat pembayaran invoice ' . $invP->invoice_number
                . ' sebesar ' . $amount . ' pada bank ' . $saveP->name_bank . ' (payment gateway)',
                'payment-gateway',
                '127.0.0.1',
                $invP->id,
                null
            );

            return $saveP;
        });
    }

    private function _num($value, int $scale = 4): string
    {
        return number_format((float) $value, $scale, '.', '');
    }


    private function _paidAmount($payment)
    {
        // payment via overpay: nominal ada di nominal_spend, bukan nominal_receive
        $receive = $this->_num($payment->nominal_receive ?? 0);
        return bccomp($receive, '0', 4) > 0
            ? $receive
            : $this->_num($payment->nominal_spend ?? 0);
    }

    private function _fmtMoney($amount, $rate): string
    {
        $rate = (float) ($rate ?: 1);
        if (abs($rate - 1) < 0.00001) {
            return 'Rp ' . number_format((float) $amount, 0, ',', '.');
        }
        return number_format((float) $amount, 2, ',', '.')
            . ' (kurs ' . number_format($rate, 2, ',', '.') . ')';
    }

    public function EditStorePayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer',
            'uuid_bank' => 'required|integer|exists:bank_xeros,id',
            'nominal_receive' => 'required|numeric|min:1',
            'reference_detail' => 'nullable|string',
            'date_transaction' => 'required|date',
            'parent_inv_id' => 'required|integer|exists:invoices_all_from_xeros,id',
            'overpay_id' => 'nullable|integer|exists:overpays,id',
            'item_id_for_payment' => 'nullable|integer|exists:items_paket_all_from_xeros,id',
            // 'item_id_for_payment' => 'nullable|array',
            // 'item_id_for_payment.*' => 'integer|exists:items_paket_all_from_xeros,id',
        ]);
        if ($validator->fails())
            return $this->error($validator->errors(), 422);

        DB::beginTransaction();
        try {
            $oldPayment = $this->repo_trans_bank
                ->whereData(['id' => $request->id])
                ->lockForUpdate()->first();

            if (!$oldPayment) {
                DB::rollBack();
                return $this->error('Data pembayaran tidak ditemukan', 404);
            }

            $cekData = $this->repo
                ->whereData(['id' => $request->parent_inv_id])
                ->lockForUpdate()->first();

            if (!$cekData) {
                DB::rollBack();
                return $this->error('Invoice tidak ditemukan', 404);
            }

            if ($oldPayment->id_parent_invoice && (int) $oldPayment->id_parent_invoice !== (int) $request->parent_inv_id) {
                DB::rollBack();
                return $this->error('Pembayaran tidak sesuai dengan invoice', 422);
            }

            $oldBankId = (int) $oldPayment->uuid_bank;
            $bankPindah = $oldBankId !== (int) $request->uuid_bank;

            $nominalIn = $this->_num($request->nominal_receive);
            $oldPaid = $this->_paidAmount($oldPayment);

            // Kurs: pertahankan kurs payment lama agar total_base tidak bergeser
            $oldRate = $this->_num($oldPayment->nominal_currency ?? 0);
            $rate = bccomp($oldRate, '0', 4) > 0
                ? $oldRate
                : $this->_num($cekData->nominal_currency ?: 1);

            // Kembalikan dulu overpay lama yang dipakai payment ini (jika ada)
            $this->_reverseOverpayUsage($oldPayment);

            // Reverse nominal lama (invoice_amount = total yang sudah dibayar)
            $invoice_amount_reversed = bcsub($this->_num($cekData->invoice_amount), $oldPaid, 4);
            if (bccomp($invoice_amount_reversed, '0', 4) < 0) {
                $invoice_amount_reversed = '0.0000';
            }

            // Overpay yang dipakai setelah edit
            $overpayIdToUse = $request->has('overpay_id') ? $request->overpay_id : $oldPayment->overpay_id;

            // Payment via overpay tidak boleh melebihi sisa tagihan (mencegah overpayment baru)
            if ($overpayIdToUse) {
                $sisa = bcsub($this->_num($cekData->invoice_total), $invoice_amount_reversed, 4);
                if (bccomp($nominalIn, $sisa, 4) > 0) {
                    throw new \Exception('Nominal overpay melebihi sisa tagihan invoice');
                }
            }

            // Apply nominal baru
            $nominal_paid_final = bcadd($invoice_amount_reversed, $nominalIn, 4);
            $final_less = bcsub($this->_num($cekData->invoice_total), $nominal_paid_final, 4);
            if (bccomp($final_less, '0', 4) < 0) {
                $final_less = '0.0000';
            }
            $newStatus = bccomp($nominal_paid_final, $this->_num($cekData->invoice_total), 4) >= 0 ? 'PAID' : 'AUTHORISED';

            // invoice_amount : total yang sudah dibayarkan
            // invoice_total  : total yang harus dibayarkan
            // less_nominal   : kekurangan bayar
            $invP = $this->repo->CreateOrUpdate([
                'invoice_amount' => $nominal_paid_final,
                'less_nominal' => $final_less,
                'status' => $newStatus,
            ], $request->parent_inv_id);

            // Update payment record
            $nominalBase = ceil((float) bcmul($nominalIn, $rate, 4));
            $cekPaymentOver = $overpayIdToUse
                ? [
                    'total_base_spend' => $nominalBase,
                    'total_base_receive' => 0,
                    'nominal_receive' => 0,
                    'nominal_spend' => $nominalIn,
                ]
                : [
                    'total_base_receive' => $nominalBase,
                    'total_base_spend' => 0,
                    'nominal_spend' => 0,
                    'nominal_receive' => $nominalIn,
                ];

            $request->merge(array_merge([
                'created_by' => $request->user_login->id,
                'id_parent_invoice' => $request->parent_inv_id,
                'nominal_currency' => $rate,
                'nominal_transfer' => 0,
                'overpay_id' => $overpayIdToUse,
            ], $cekPaymentOver));
            $saveP = $this->repo_trans_bank->CreateOrUpdate($request->all(), $request->id);


            if ((int) $nominal_paid_final > (int) $cekData->invoice_total && $overpayIdToUse == null) {
                $this->repo_over->CreateOrUpdate([
                    'nominal_overpayment' => (int) $nominal_paid_final - $cekData->invoice_total,
                    'invoice_id' => $request->parent_inv_id,
                    'trans_bank_id' => $saveP->id,
                    'jamaah_contact_id' => $invP->contact_id,
                    'bank_id' => $request->uuid_bank
                ], null);
            }

            // Pakai overpay sesuai nominal baru (row overpay tidak pernah dihapus)
            if ($overpayIdToUse) {
                $this->_applyOverpayUsage($overpayIdToUse, $nominalIn, $request->parent_inv_id);
            }

            // Hitung ulang saldo bank (kedua bank jika dipindah)
            $this->_recalcBankSummary((int) $request->uuid_bank);
            if ($bankPindah) {
                $this->_recalcBankSummary($oldBankId);
            }

            $this->_syncOverpayment($invP, $saveP, $request->uuid_bank);

            // Log
            $bankName = DB::table('bank_xeros')->where('id', $request->uuid_bank)->value('name') ?? '-';
            $logMessage = $request->user_login->name
                . ' mengedit pembayaran invoice ' . $invP->invoice_number
                . ' dari ' . $this->_fmtMoney($oldPaid, $rate)
                . ' menjadi ' . $this->_fmtMoney($nominalIn, $rate)
                . " pada bank {$bankName}"
                . ($overpayIdToUse ? ' (via overpay)' : '');

            if ($bankPindah) {
                $oldBankName = DB::table('bank_xeros')->where('id', $oldBankId)->value('name') ?? '-';
                $logMessage .= " (dipindah dari {$oldBankName})";
            }

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                $invP->id,
                null
            );

            DB::commit();
            return $this->autoResponse($saveP);

        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->error($th->getMessage(), 400);
        }
    }


    public function DeleteStorePayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer',
            'parent_inv_id' => 'required|integer|exists:invoices_all_from_xeros,id',
        ]);
        if ($validator->fails())
            return $this->error($validator->errors(), 422);

        DB::beginTransaction();
        try {
            $oldPayment = $this->repo_trans_bank
                ->whereData(['id' => $request->id])
                ->lockForUpdate()->first();

            if (!$oldPayment) {
                DB::rollBack();
                return $this->error('Data pembayaran tidak ditemukan', 404);
            }

            $cekData = $this->repo
                ->whereData(['id' => $request->parent_inv_id])
                ->lockForUpdate()->first();

            if (!$cekData) {
                DB::rollBack();
                return $this->error('Invoice tidak ditemukan', 404);
            }

            if ($oldPayment->id_parent_invoice && (int) $oldPayment->id_parent_invoice !== (int) $request->parent_inv_id) {
                DB::rollBack();
                return $this->error('Pembayaran tidak sesuai dengan invoice', 422);
            }

            // Simpan sebelum record dihapus
            $bankId = (int) $oldPayment->uuid_bank;
            $paid = $this->_paidAmount($oldPayment);
            $rate = $oldPayment->nominal_currency ?: $cekData->nominal_currency;

            // Kembalikan overpay yang dipakai payment ini SEBELUM dihapus
            $this->_reverseOverpayUsage($oldPayment);

            $invoice_amount_new = bcsub($this->_num($cekData->invoice_amount), $paid, 4);
            if (bccomp($invoice_amount_new, '0', 4) < 0) {
                $invoice_amount_new = '0.0000';
            }
            $final_less = bcsub($this->_num($cekData->invoice_total), $invoice_amount_new, 4);
            if (bccomp($final_less, '0', 4) < 0) {
                $final_less = '0.0000';
            }
            $newStatus = bccomp($invoice_amount_new, $this->_num($cekData->invoice_total), 4) >= 0 ? 'PAID' : 'AUTHORISED';

            $invP = $this->repo->CreateOrUpdate([
                'invoice_amount' => $invoice_amount_new,
                'less_nominal' => $final_less,
                'status' => $newStatus,
            ], $request->parent_inv_id);

            // Hapus payment dulu, baru sync (agar sum spend tidak ikut menghitung payment ini)
            $this->repo_trans_bank->delete($request->id);

            $this->_syncOverpayment($invP, null, null);
            $this->_recalcBankSummary($bankId);

            $bankName = DB::table('bank_xeros')->where('id', $bankId)->value('name') ?? '-';

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $request->user_login->name
                . ' menghapus pembayaran invoice ' . $invP->invoice_number
                . ' id trans ' . $request->id
                . ' sebesar ' . $this->_fmtMoney($paid, $rate)
                . " pada bank {$bankName}"
                . ($oldPayment->overpay_id ? ' (via overpay)' : ''),
                $request->userAgent(),
                $request->ip(),
                $invP->id,
                null
            );

            DB::commit();
            return $this->autoResponse(['message' => 'Pembayaran berhasil dihapus']);

        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->error($th->getMessage(), 400);
        }
    }


    private function _syncOverpayment($invP, $saveP, $bankId)
    {
        if (!$invP)
            return;

        $cek_over = $this->repo_over->whereData(['invoice_id' => $invP->id])->lockForUpdate()->first();
        $excess = bcsub($this->_num($invP->invoice_amount), $this->_num($invP->invoice_total), 4);

        $used = $cek_over
            ? $this->_num($this->repo_trans_bank->sumDataWhereDinamis(['overpay_id' => $cek_over->id], 'nominal_spend') ?? 0)
            : '0.0000';

        $refunds = $cek_over ? $this->_num(DB::table('fee_overpays')->where('overpay_id', $cek_over->id)->sum('nominal')) : '0.0000';
        $committed = bcadd($used, $refunds, 4);


        if (bccomp($excess, '0', 4) > 0) {
            // Kelebihan bayar berkurang tapi overpay sudah terpakai lebih besar dari itu
            if (bccomp($excess, $committed, 4) < 0) {
                throw new \Exception('Overpayment invoice ini sudah dipakai di invoice lain, tidak bisa dikurangi');
            }
            $remaining = bcsub($excess, $committed, 4);

            if ($cek_over) {
                $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $remaining], $cek_over->id);
            } elseif ($saveP && !$saveP->overpay_id) {
                $this->repo_over->CreateOrUpdate([
                    'nominal_overpayment' => $excess,
                    'invoice_id' => $invP->id,
                    'trans_bank_id' => $saveP->id,
                    'jamaah_contact_id' => $invP->contact_id,
                    'bank_id' => $bankId,
                ], null);
            }
        } elseif ($cek_over) {
            if (bccomp($committed, '0', 4) > 0) {
                throw new \Exception('Overpayment invoice ini sudah dipakai di invoice lain, tidak bisa dihapus/dikurangi');
            }
            if (bccomp($this->_num($cek_over->nominal_overpayment), '0', 4) != 0) {
                $this->repo_over->CreateOrUpdate(['nominal_overpayment' => 0], $cek_over->id);
            }
        }
    }
    // ── Sinkronisasi overpay yang DIHASILKAN oleh kelebihan bayar invoice ini sendiri ──
// Overpay row TIDAK PERNAH dihapus, hanya nominal_overpayment yang diupdate.
    private function _syncOverpaymentOld($invP, $saveP, $bankId)//saat edit dan delete nom !=idr masih salah
    {
        if (!$invP)
            return;

        $cek_over = $this->repo_over
            ->whereData(['invoice_id' => $invP->id])
            ->lockForUpdate()->first();

        if (bccomp($invP->invoice_amount, $invP->invoice_total, 4) > 0) {
            // Masih ada overpayment → buat atau update
            $total = bcsub($invP->invoice_amount, $invP->invoice_total, 4);
            if ($cek_over) {
                $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $total], $cek_over->id);
            } elseif ($saveP) {
                $this->repo_over->CreateOrUpdate([
                    'nominal_overpayment' => $total,
                    'invoice_id' => $invP->id,
                    'trans_bank_id' => $saveP->id,
                    'jamaah_contact_id' => $invP->contact_id,
                    'bank_id' => $bankId,
                ], null);
            }
        } else {
            // Tidak ada overpayment lagi → JANGAN hapus row, cukup nolkan nominalnya
            if ($cek_over && bccomp($cek_over->nominal_overpayment, 0, 4) != 0) {
                $this->repo_over->CreateOrUpdate(['nominal_overpayment' => 0], $cek_over->id);
            }
        }
    }

    // ── Kembalikan nominal overpay yang tadinya DIPAKAI oleh sebuah payment ──
// Overpay row TIDAK PERNAH dihapus, hanya ditambah kembali nominalnya.
    private function _reverseOverpayUsage($payment)
    {
        if (!$payment || !$payment->overpay_id)
            return;

        $overpay = $this->repo_over
            ->whereData(['id' => $payment->overpay_id])
            ->lockForUpdate()->first();

        if (!$overpay)
            return;

        $cekPay = $payment->nominal_spend;
        $restored = bcadd($overpay->nominal_overpayment, $cekPay, 4);

        //$payment->nominal_spend
        //dd($payment->nominal_spend);
        $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $restored], $overpay->id);
    }

    // ── Pakai kembali overpay sebesar nominal tertentu (dipanggil setelah edit) ──
// Overpay row TIDAK PERNAH dihapus; jika habis terpakai, nominal_overpayment diset 0.
    private function _applyOverpayUsage($overpayId, $nominal)
    {
        if (!$overpayId || (int) $nominal <= 0)
            return;

        $overpay = $this->repo_over
            ->whereData(['id' => $overpayId])
            ->lockForUpdate()->first();

        if (!$overpay)
            return;

        $remaining = bcsub($overpay->nominal_overpayment, $nominal, 4);

        if (bccomp($remaining, 0, 4) <= 0) {
            // Overpay habis terpakai → nolkan, row tetap ada
            $this->repo_over->CreateOrUpdate(['nominal_overpayment' => 0], $overpay->id);
        } else {
            $this->repo_over->CreateOrUpdate(['nominal_overpayment' => $remaining], $overpay->id);
        }
    }

    private function getHeaders()
    {
        $tokenData = $this->getValidToken();
        if (!$tokenData) {
            return response()->json(['message' => 'Token kosong/invalid. Silakan akses /xero/connect dulu.'], 401);
        }
        //dd($tokenData);
        return [
            'Authorization' => 'Bearer ' . $tokenData["access_token"],
            'Xero-Tenant-Id' => env("XERO_TENANT_ID"),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }



    public function cekPaymentAda($paymentId)
    {
        $responsePayment = Http::withHeaders($this->getHeaders())->get($this->xeroBaseUrl . '/Payments/' . $paymentId);
        $res = $responsePayment->json('Payments.0');
        if ($res != null) {
            return $res;
        } else {
            return NULL;
        }
    }







}
