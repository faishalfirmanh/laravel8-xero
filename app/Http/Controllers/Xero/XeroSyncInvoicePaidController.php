<?php

namespace App\Http\Controllers\Xero;
use App\Http\Repository\MasterData\CoaRepo;
use App\Jobs\SyncXeroPaketJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\ConfigRefreshXero;
use App\Models\InvoicesAllFromXero;
use Validator;
use App\Traits\ApiResponse;
use App\Models\MasterData\ItemDetailInvoices;
use App\Models\ItemsPaketAllFromXero;
use Illuminate\Support\Str;
use App\Services\GlobalService;
use App\Services\XeroRateLimitService;
use Illuminate\Support\Facades\DB;
use PhpParser\Node\Stmt\TryCatch;

class XeroSyncInvoicePaidController extends Controller
{
    use ApiResponse;
    protected $rateLimiter;
    use ConfigRefreshXero;
    protected $global, $coas;

    public function __construct(XeroRateLimitService $rateLimiter, GlobalService $global, CoaRepo $coas)
    {
        $this->rateLimiter = $rateLimiter;
        $this->global = $global;
        $this->coas = $coas;
    }



    public function getDetailInvoice1($invoiceId)
    {

        $tokenData = $this->getValidToken();
        $accessToken = $tokenData['access_token'];
        $tenantId = $this->getTenantId($accessToken);

        try {
            if (empty($invoiceId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice ID wajib diisi',
                    'data' => null,
                ], 422);
            }


            if (
                empty($tokenData) ||
                empty($tokenData['access_token'])
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access token Xero tidak tersedia',
                    'data' => null,
                ], 401);
            }



            if (empty($tenantId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Xero Tenant ID belum dikonfigurasi',
                    'data' => null,
                ], 500);
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Xero-Tenant-Id' => $tenantId,
                'Accept' => 'application/json',
            ])
                ->timeout(30)
                ->retry(3, 1000)
                ->get(
                    'https://api.xero.com/api.xro/2.0/Invoices/' . urlencode($invoiceId)
                );

            if (!$response->successful()) {
                Log::error('Gagal mengambil detail invoice dari Xero', [
                    'invoice_id' => $invoiceId,
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengambil detail invoice dari Xero',
                    'status_code' => $response->status(),
                    'error' => $response->json(),
                    'data' => null,
                ], $response->status());
            }

            $invoices = $response->json('Invoices', []);

            if (empty($invoices) || !isset($invoices[0])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice tidak ditemukan',
                    'data' => null,
                ], 404);
            }

            $data = $invoices[0];

            return response()->json([
                'success' => true,
                'message' => 'Detail invoice berhasil diambil',
                'data' => $data,
            ], 200);

        } catch (\Throwable $e) {
            Log::error('Exception get detail invoice Xero', [
                'invoice_id' => $invoiceId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail invoice',
                'data' => null,
            ], 500);
        }
    }

    public function syncSingleInvoice($invoiceId)
    {
        $tokenData = $this->getValidToken();
        $tenantId = env('XERO_TENANT_ID');

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $tokenData['access_token'],
            'Xero-Tenant-Id' => $tenantId,
            'Accept' => 'application/json',
        ])
            ->retry(3, 1000) // Coba 3x jika gagal
            ->get('https://api.xero.com/api.xro/2.0/Invoices/' . $invoiceId);

        if ($response->successful()) {
            $invoices = $response->json('Invoices');

            if (empty($invoices))
                return;

            $data = $invoices[0]; // INI DATA HEADER INVOICE

            // Pastikan ada LineItems
            $lineItems = $data['LineItems'] ?? [];

            foreach ($lineItems as $lineItem) {

                //dd($data);

                InvoicesAllFromXero::updateOrCreate(
                    [
                        // KUNCI PENCARIAN
                        'invoice_uuid' => $data['InvoiceID'], // Ambil dari $data (Header)
                        //'uuid_proudct_and_service' => $lineItem['LineItemID'] // Ambil dari $lineItem (Detail)
                    ],
                    [
                        // --- DATA HEADER (Ambil dari variabel $data) ---
                        'invoice_uuid' => $data['InvoiceID'],
                        'invoice_amount' => $data['AmountPaid'],
                        'invoice_number' => $data['InvoiceNumber'],
                        'invoice_total' => $data['Total'], // Biasanya 'Total', bukan 'SubTotal' utk total akhir
                        'issue_date' => $data['DateString'],
                        'due_date' => $data['DueDateString'],
                        'status' => $data['Status'],
                        'uuid_contact' => $data['Contact']['ContactID'],
                        'contact_name' => $data['Contact']['Name'],

                        // --- DATA DETAIL ITEM (Ambil dari variabel $lineItem) ---
                        'uuid_proudct_and_service' => $lineItem['LineItemID'],
                        'item_name' => $lineItem['Description'] ?? ($lineItem['Item']['Name'] ?? ''),
                        //'item_code'      => $lineItem['ItemCode'] ?? null,
                        // Tambahan jika perlu:
                        // 'quantity'    => $lineItem['Quantity'],
                        // 'unit_amount' => $lineItem['UnitAmount'],
                    ]
                );
            }

            Log::info("Sukses Sync Single Invoice: " . $data['InvoiceNumber']);
        } else {
            Log::error("Gagal Sync Single Invoice $invoiceId: " . $response->body());
        }
    }

    public function getAllInvoiceLocal(Request $request)
    {
        $page = max((int) $request->get('page', 1), 1);
        $limit = 10; // Naikkan sedikit limitnya biar UX lebih enak (misal 10 atau 20)
        $offset = ($page - 1) * $limit;

        // Ambil keyword dari parameter 'term' (default Select2) atau 'keyword'
        $keyword = strtoupper(trim($request->get('keyword', '')));
        //dd($keyword);
        $query = InvoicesAllFromXero::query()
            //->where('status','PAID')
            ->select([
                'status',
                'invoice_uuid', // Ini akan jadi ID
                'invoice_number', // Ini akan jadi Text yang tampil
                'invoice_amount',
                'contact_name',
                'due_date'
            ]);

        if ($keyword !== '') {
            // Pastikan nama kolom sesuai database (misal: invoice_number)
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('UPPER(invoice_number) LIKE ?', ['%' . $keyword . '%'])
                    ->orWhereRaw('UPPER(contact_name) LIKE ?', ['%' . $keyword . '%'])
                    ->orWhereRaw("UPPER(DATE_FORMAT(due_date, '%W, %e %M %Y')) LIKE ?", ['%' . $keyword . '%']);
            });
        }

        $totalQuery = clone $query; // Clone untuk hitung total sebelum limit
        $total = $totalQuery->count();

        $data = $query->orderBy('created_at', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return response()->json([
            'status' => 'success',
            // Struktur ini disesuaikan agar mudah dibaca JS
            'results' => $data,
            'pagination' => [
                'more' => ($offset + $limit) < $total
            ]
        ], 200);
    }

    public function getDetaPaketByInvoice(Request $request)
    {
        $invoiceIds = $request->input('invoice_ids', []);
        $filter = explode(",", $invoiceIds);
        //dd($filter);
        $data = ItemDetailInvoices::whereIn('uuid_invoices', $filter)->get();
        return response()->json([
            'status' => 'success',
            'data' => $data
        ], 200);
    }

    public function getPaketByUuuidInvoice(Request $request)
    {
        $page = max((int) $request->get('page', 1), 1);
        $limit = 5;
        $offset = ($page - 1) * $limit;
        //$paket_uuid = $request->uuid_paket;
        $invoiceIds = $request->input('paket_uuid', []);
        $keyword = strtoupper(trim($request->get('keyword', '')));
        //dd($invoiceIds)
        //$list_uuid =  array_column($paket_uuid, 'id');
        $query = ItemsPaketAllFromXero::query()
            ->whereIn('uuid_proudct_and_service', $invoiceIds)
            ->select([
                'jenis_item',
                'uuid_proudct_and_service',
                'nama_paket',
                'total_hari',
                'created_at'
            ]);
        if ($keyword !== '') {
            // Pastikan nama kolom sesuai database (misal: invoice_number)
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('UPPER(nama_paket) LIKE ?', ['%' . $keyword . '%']);
            });
        }
        $query->orderBy('created_at', 'desc');
        $total = $query->count();
        $data = $query
            ->offset($offset)
            ->limit($limit)
            ->get();
        //dd($data);

        return response()->json([
            'status' => 'success',
            'data' => [
                'results' => $data,
                'pagination' => [
                    'more' => ($offset + $limit) < $total
                ]
            ]
        ], 200);
    }

    public function getAllPaketLocalAgent(Request $request)
    {
        $page = max((int) $request->get('page', 1), 1);
        $limit = 5;
        $offset = ($page - 1) * $limit;
        $keyword = strtoupper(trim($request->get('keyword', '')));

        $query = ItemsPaketAllFromXero::query()
            ->with('getCoaSallesByCode')
            ->where('jenis_item', 1)
            ->where('nama_paket', 'like', 'A/%')
            ->select([
                'code',
                'id',
                'jenis_item',
                'uuid_proudct_and_service',
                'desc',
                'desc_salles',
                'nama_paket',
                'total_hari',
                'created_at',
                'price_sales',
                'sales_AccountCode',
                'uuid_tracking_category',
                'va_number'
            ]);

        if ($keyword !== '') {
            // Pastikan nama kolom sesuai database (misal: invoice_number)
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('UPPER(nama_paket) LIKE ?', ['%' . $keyword . '%']);
            });
        }

        $query->orderBy('created_at', 'desc');

        $total = $query->count();
        $data = $query
            ->offset($offset)
            ->limit($limit)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'results' => $data,
                'pagination' => [
                    'more' => ($offset + $limit) < $total
                ]
            ]
        ], 200);
    }

    public function getAllPaketLocal(Request $request)
    {

        $page = max((int) $request->get('page', 1), 1);
        $limit = 5;
        $offset = ($page - 1) * $limit;
        $keyword = strtoupper(trim($request->get('keyword', '')));

        $query = ItemsPaketAllFromXero::query()
            ->with('getCoaSallesByCode')
            ->where('jenis_item', 1)
            ->select([
                'code',
                'id',
                'jenis_item',
                'uuid_proudct_and_service',
                'desc',
                'desc_salles',
                'nama_paket',
                'total_hari',
                'created_at',
                'price_sales',
                'sales_AccountCode',
                'uuid_tracking_category',
                'va_number'
            ]);

        if ($keyword !== '') {
            // Pastikan nama kolom sesuai database (misal: invoice_number)
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('UPPER(nama_paket) LIKE ?', ['%' . $keyword . '%']);
            });
        }

        $query->orderBy('created_at', 'desc');

        $total = $query->count();
        $data = $query
            ->offset($offset)
            ->limit($limit)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'results' => $data,
                'pagination' => [
                    'more' => ($offset + $limit) < $total
                ]
            ]
        ], 200);
    }


    //bisa tapi lama, sync semua item  dan invoice detail
    public function getInvoicePaidArrivalLama()
    {
        //set_time_limit(600); // Naikkan jadi 10 menit jika data ribuan

        ini_set('max_execution_time', 0);
        set_time_limit(0);

        $tokenData = $this->getValidToken();
        if (!$tokenData) {
            return response()->json(['message' => 'Token kosong/invalid.'], 401);
        }

        $page = 1;
        $tenantId = $this->getTenantId($tokenData['access_token']);

        $totalSyncedInvoiceLines = 0;
        $totalSyncedItem = 0;
        $isFinished = false;

        try {
            // --- BAGIAN 1: SYNC INVOICE ---
            // $start_time = Carbon::now()->format('d-m-Y H.i');
            Log::info("(/admin/list-invoice) mulai sync invoice ");
            while (!$isFinished) {
                $this->rateLimiter->checkAndHit($tenantId);

                $response = $this->xeroRequestWithRetry(function () use ($tokenData, $tenantId, $page) {
                    return Http::withHeaders([
                        'Authorization' => 'Bearer ' . $tokenData['access_token'],
                        'Xero-Tenant-Id' => $tenantId,
                        'Accept' => 'application/json',
                    ])
                        ->timeout(15) // Naikkan timeout sedikit untuk jaga-jaga
                        ->get('https://api.xero.com/api.xro/2.0/Invoices', [
                            'where' => 'Status=="PAID"',
                            'order' => 'Date DESC',
                            'page' => $page
                        ]);
                });

                if ($response->serverError()) {
                    Log::error('Xero 500 Error Page ' . $page);
                    break;
                }

                // Hitung Limit
                $min_rem = (int) $response->header('X-MinLimit-Remaining');
                $day_rem = (int) $response->header('X-DayLimit-Remaining');
                $this->global->requestCalculationXero($min_rem, $day_rem);

                $data_invoice_all = $response->json('Invoices') ?? [];

                if (count($data_invoice_all) < 1) {
                    $isFinished = true;
                    break;
                }

                // --- OPTIMASI DIMULAI DI SINI ---
                // Kita tampung dulu datanya ke Array (RAM), jangan langsung ke DB.
                $batchInvoices = [];
                $batchLineItems = [];

                foreach ($data_invoice_all as $invoice) {
                    if (empty($invoice['InvoiceNumber']))
                        continue;

                    // 1. Tampung Header Invoice
                    $batchInvoices[] = [
                        'invoice_uuid' => $invoice['InvoiceID'],
                        'invoice_amount' => $invoice['AmountPaid'],
                        'invoice_number' => $invoice['InvoiceNumber'],
                        'invoice_total' => $invoice['SubTotal'],
                        'issue_date' => $invoice['DateString'], // Pastikan format tanggal sesuai kolom DB
                        'due_date' => $invoice['DueDateString'] ?? null,
                        'status' => $invoice['Status'],
                        'uuid_contact' => $invoice['Contact']['ContactID'],
                        'contact_name' => $invoice['Contact']['Name'],
                        // Tambahkan created_at/updated_at manual jika perlu
                        'updated_at' => now(),
                    ];

                    // 2. Tampung Line Items
                    $lineItems = $invoice['LineItems'] ?? [];
                    foreach ($lineItems as $lineItem) {
                        if (isset($lineItem["Item"])) {
                            // Pastikan LineItemID ada, jika null (jarang terjadi) buat fallback
                            $lineItemId = $lineItem['LineItemID'] ?? $invoice['InvoiceID'] . '-' . $lineItem["Item"]["ItemID"];
                            if (substr_count($lineItem["Item"]["Name"], '/') !== 2)
                                continue;

                            $batchLineItems[] = [
                                'line_item_uuid' => $lineItemId, // Pastikan kolom ini ada di DB & Unique
                                'uuid_invoices' => $invoice['InvoiceID'],
                                'uuid_item' => $lineItem["Item"]["ItemID"],
                                'qty' => $lineItem['Quantity'],
                                'unit_price' => $lineItem['UnitAmount'],
                                'total_amount_each_row' => $lineItem['LineAmount'],
                                'invoice_number' => $invoice['InvoiceNumber'],
                                'updated_at' => now(),
                            ];
                            $totalSyncedInvoiceLines++;
                        }
                    }
                }

                // EKSEKUSI DATABASE SEKALI JALAN (BULK UPSERT)
                DB::beginTransaction();
                try {
                    // Upsert Header
                    // Param 2: Kolom Unique Key (untuk mendeteksi update vs insert)
                    // Param 3: Kolom yang mau di-update jika data sudah ada
                    if (!empty($batchInvoices)) {
                        InvoicesAllFromXero::upsert($batchInvoices, ['invoice_uuid'], [
                            // 'invoice_amount',//biar tidak terlalu berat
                            // 'invoice_total',
                            // 'status',
                            // 'issue_date',
                            // 'due_date',
                            'updated_at'
                        ]);
                    }

                    // Upsert Line Items
                    if (!empty($batchLineItems)) {
                        ItemDetailInvoices::upsert($batchLineItems, ['line_item_uuid'], [
                            'qty',
                            'unit_price',
                            'total_amount_each_row',
                            'updated_at'
                        ]);
                    }

                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    throw $e;
                }

                // Pagination Logic
                if (count($data_invoice_all) < 100) {
                    $isFinished = true;
                } else {
                    $page++;
                    // Smart Sleep: Jika sisa request banyak (>10), gas terus (sleep 0.2s).
                    // Jika sisa dikit (<10), baru sleep lama (2s).
                    $sleepTime = ($min_rem > 10) ? 200000 : 2000000;
                    usleep($sleepTime);
                }
            }

            // --- BAGIAN 2: SYNC ITEMS (PAKET) ---
            $page_item = 1;
            $isFinished_item = false;

            while (!$isFinished_item) {
                $this->rateLimiter->checkAndHit($tenantId);

                $resItem = $this->xeroRequestWithRetry(function () use ($tokenData, $tenantId, $page_item) {
                    return Http::withHeaders([
                        'Authorization' => 'Bearer ' . $tokenData['access_token'],
                        'Xero-Tenant-Id' => $tenantId,
                        'Accept' => 'application/json',
                    ])
                        ->timeout(15)
                        ->get('https://api.xero.com/api.xro/2.0/Items', [
                            'order' => 'Code ASC',
                            'page' => $page_item
                        ]);
                });

                $min_rem = (int) $resItem->header('X-MinLimit-Remaining');
                $day_rem = (int) $resItem->header('X-DayLimit-Remaining');
                $this->global->requestCalculationXero($min_rem, $day_rem);

                $itemPaketAndProduct = $resItem->json('Items') ?? [];

                if (empty($itemPaketAndProduct)) {
                    $isFinished_item = true;
                    break;
                }

                // BATCH ARRAY ITEM
                $batchItems = [];
                foreach ($itemPaketAndProduct as $value) {
                    if (!isset($value['Name']) || trim($value['Name']) === '')
                        continue;

                    $hari = self::getTotalHari($value['Name']) ?? 0;

                    $batchItems[] = [
                        'uuid_proudct_and_service' => $value['ItemID'],
                        'code' => $value['Code'] ?? null,
                        'nama_paket' => $value['Name'],
                        'purchase_AccountCode' => data_get($value, 'PurchaseDetails.AccountCode', '-'),
                        'sales_AccountCode' => data_get($value, 'SalesDetails.AccountCode', '-'),
                        'total_hari' => $hari,
                        'jenis_item' => $this->global->cekJenisPaketBasePagar($value['Name']),
                        'price_purchase' => data_get($value, 'PurchaseDetails.UnitPrice', 0),
                        'price_sales' => data_get($value, 'SalesDetails.UnitPrice', 0),
                        'desc' => $value['Description'] ?? '',
                        'updated_at' => now(),
                    ];
                    $totalSyncedItem++;
                }

                // EKSEKUSI DB ITEM
                if (!empty($batchItems)) {
                    ItemsPaketAllFromXero::upsert($batchItems, ['uuid_proudct_and_service'], [
                        // 'code', //biar tidak terlalu berat
                        // 'nama_paket',
                        // 'price_purchase',
                        // 'price_sales',
                        // 'desc',
                        'updated_at'
                    ]);
                }

                if (count($itemPaketAndProduct) < 100) {
                    $isFinished_item = true;
                } else {
                    $page_item++;
                    $sleepTime = ($min_rem > 10) ? 200000 : 2000000;
                    usleep($sleepTime);
                }
            }

            $view_req = $this->global->getDataAvailabeRequestXero();
            $end_time_sync = Carbon::now()->format('d-m-Y H.i');
            Log::info("(/admin/list-invoice) selesai sync invoice " . $end_time_sync);
            return response()->json([
                'status' => 'success',
                'pesan_invoice' => 'Total Baris Item Invoice tersimpan: ' . $totalSyncedInvoiceLines,
                'pesan_paket' => 'Total Paket tersimpan: ' . $totalSyncedItem,
                'request_min_tersisa_hari' => $view_req->available_request_day,
                'request_min_tersisa_menit' => $view_req->available_request_min,
            ]);

        } catch (\Exception $e) {
            Log::error("Sync Error: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'type' => 'process_error',
            ], 500);
        }
    }

    public function deletedDataLocal()
    {
        DB::beginTransaction();
        try {
            $hapus_detail = ItemDetailInvoices::query()->delete();
            $hapus_invoice = InvoicesAllFromXero::query()->delete();
            $hapus_paket = ItemsPaketAllFromXero::query()->delete();
            DB::commit();
            Log::info("deleted all invoice success: ");
            return response()->json([
                'status' => 'success',
                'message' => "berhasil hapus invoice"
            ]);
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error("deleted all invoice Error: " . $th->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $th->getMessage(),
                'type' => 'process_error',
            ], 500);
        }

    }


    public function getInvoicePaidArrival2(Request $request)
    {
        // Hindari timeout PHP
        ini_set('max_execution_time', 0);
        set_time_limit(0);

        $validator = Validator::make($request->all(), [
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors());
        }

        $startStr = Carbon::parse($request->startDate)->format('Y,m,d');
        $endStr = Carbon::parse($request->endDate)->format('Y,m,d');

        $tokenData = $this->getValidToken();
        if (!$tokenData) {
            return response()->json(['message' => 'Token kosong/invalid.'], 401);
        }

        $tenantId = $this->getTenantId($tokenData['access_token']);

        // Status DRAFT = draft, AUTHORISED = "Awaiting Payment" di tampilan Xero
        // Kurung wajib ada supaya AND Date tidak salah presedensi sama OR di atas
        if ($request->has('force_all') && $request->force_all == 'true') {
            $whereClause = '(Status=="DRAFT" OR Status=="AUTHORISED")';
            Log::warning("Melakukan Full Sync Invoice Draft/Awaiting Payment Xero");
        } else {
            $whereClause = '(Status=="DRAFT" OR Status=="AUTHORISED") AND Date >= DateTime(' . $startStr . ') AND Date <= DateTime(' . $endStr . ')';
            Log::info("Melakukan Partial Sync Invoice Draft/Awaiting Payment Xero mulai dari: " . $startStr . " => " . $endStr);
        }

        $page = 1;
        $allInvoices = [];
        $isFinished = false;

        try {
            while (!$isFinished) {
                $this->rateLimiter->checkAndHit($tenantId);

                $response = $this->xeroRequestWithRetry(function () use ($tokenData, $tenantId, $page, $whereClause) {
                    return Http::withHeaders([
                        'Authorization' => 'Bearer ' . $tokenData['access_token'],
                        'Xero-Tenant-Id' => $tenantId,
                        'Accept' => 'application/json',
                    ])
                        ->timeout(20)
                        ->get('https://api.xero.com/api.xro/2.0/Invoices', [
                            'where' => $whereClause,
                            'order' => 'Date DESC',
                            'page' => $page,
                            'unitdp' => 4,
                            'SummaryOnly' => 'false', // pastikan LineItems & Contact ikut terbawa (detail penuh)
                        ]);
                });

                if ($response->serverError()) {
                    Log::error('Xero 500 Error Page ' . $page);
                    break;
                }

                // Rate Limit Handling
                $min_rem = (int) $response->header('X-MinLimit-Remaining');
                $day_rem = (int) $response->header('X-DayLimit-Remaining');
                $this->global->requestCalculationXero($min_rem, $day_rem);

                $data_invoice_page = $response->json('Invoices') ?? [];

                // Jika kosong, selesai
                if (count($data_invoice_page) == 0) {
                    $isFinished = true;
                    break;
                }
                Log::info("Page {$page}: dapat " . count($data_invoice_page) . " invoice");

                $allInvoices = array_merge($allInvoices, $data_invoice_page);
                $page++;
            }

            Log::info("Berhasil Melakukan Sync Invoice Draft/Awaiting Payment. Total: " . count($allInvoices));
            return response()->json([
                'status' => 'success',
                'data' => $allInvoices,
            ]);

        } catch (\Exception $e) {
            Log::error("Sync Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    //hanya sync invoice
    public function getInvoicePaidArrival(Request $request)
    {
        // Hindari timeout PHP
        ini_set('max_execution_time', 0);
        set_time_limit(0);

        $validator = Validator::make($request->all(), [
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors());
        }

        $startStr = Carbon::parse($request->startDate)->format('Y,m,d');
        $endStr = Carbon::parse($request->endDate)->format('Y,m,d');

        $tokenData = $this->getValidToken();
        if (!$tokenData) {
            return response()->json(['message' => 'Token kosong/invalid.'], 401);
        }

        $tenantId = $this->getTenantId($tokenData['access_token']);

        // --- OPTIMASI 1: FILTER TANGGAL (INCREMENTAL SYNC) ---
        // Default: Ambil data 30 hari terakhir saja.
        // Jika ingin semua, kirim parameter ?force_all=true
        $startDate = now()->subDays(30);
        if ($request->has('force_all') && $request->force_all == 'true') {
            $whereClause = 'Status=="PAID"'; // Hati-hati, ini berat!
            Log::warning("Melakukan Full Sync Invoice Xero");
        } else {
            // Format Xero untuk Date filtering: DateTime(YYYY,MM,DD)
            $dateStr = $startDate->format('Y,m,d');
            //$whereClause = 'Status=="PAID" AND Date >= DateTime(' . $dateStr . ')';
            $whereClause = 'Status=="PAID" AND Date >= DateTime(' . $startStr . ') AND Date <= DateTime(' . $endStr . ')';
            Log::info("Melakukan Partial Sync Invoice Xero mulai dari: " . $startStr . " => " . $endStr);
        }

        $page = 1;
        $totalSyncedInvoiceLines = 0;
        $totalSyncedItem = 0;
        $isFinished = false;

        try {
            // --- BAGIAN 1: SYNC INVOICE ---
            while (!$isFinished) {
                $this->rateLimiter->checkAndHit($tenantId);

                $response = $this->xeroRequestWithRetry(function () use ($tokenData, $tenantId, $page, $whereClause) {
                    return Http::withHeaders([
                        'Authorization' => 'Bearer ' . $tokenData['access_token'],
                        'Xero-Tenant-Id' => $tenantId,
                        'Accept' => 'application/json',
                    ])
                        ->timeout(20)
                        ->get('https://api.xero.com/api.xro/2.0/Invoices', [
                            'where' => $whereClause, // Filter tanggal diterapkan disini
                            'order' => 'Date DESC',
                            'page' => $page,
                            'unitdp' => 4 // Optimasi desimal presisi
                        ]);
                });

                if ($response->serverError()) {
                    Log::error('Xero 500 Error Page ' . $page);
                    break;
                }

                // Rate Limit Handling yang lebih aman
                $min_rem = (int) $response->header('X-MinLimit-Remaining');
                $day_rem = (int) $response->header('X-DayLimit-Remaining');
                $this->global->requestCalculationXero($min_rem, $day_rem);

                $data_invoice_all = $response->json('Invoices') ?? [];

                // Jika kosong, selesai
                if (count($data_invoice_all) == 0) {
                    $isFinished = true;
                    break;
                }

                $batchInvoices = [];
                $batchLineItems = [];

                foreach ($data_invoice_all as $invoice) {
                    if (empty($invoice['InvoiceNumber']))
                        continue;

                    // Tampung Header
                    $batchInvoices[] = [
                        'invoice_uuid' => $invoice['InvoiceID'],
                        'invoice_amount' => $invoice['AmountPaid'],
                        'invoice_number' => $invoice['InvoiceNumber'],
                        'invoice_total' => $invoice['SubTotal'],
                        'issue_date' => $invoice['DateString'],
                        'due_date' => $invoice['DueDateString'] ?? null,
                        'status' => $invoice['Status'],
                        'uuid_contact' => $invoice['Contact']['ContactID'],
                        'contact_name' => $invoice['Contact']['Name'],
                        'updated_at' => now(),
                    ];

                    // Tampung Line Items
                    if (isset($invoice['LineItems'])) {
                        foreach ($invoice['LineItems'] as $lineItem) {
                            if (isset($lineItem["Item"])) {
                                // Validasi nama item sederhana
                                if (!isset($lineItem["Item"]["Name"]) || substr_count($lineItem["Item"]["Name"], '/') !== 2)
                                    continue;

                                $lineItemId = $lineItem['LineItemID'] ?? $invoice['InvoiceID'] . '-' . $lineItem["Item"]["ItemID"];

                                $batchLineItems[] = [
                                    'line_item_uuid' => $lineItemId,
                                    'uuid_invoices' => $invoice['InvoiceID'],
                                    'uuid_item' => $lineItem["Item"]["ItemID"],
                                    'qty' => $lineItem['Quantity'],
                                    'unit_price' => $lineItem['UnitAmount'],
                                    'total_amount_each_row' => $lineItem['LineAmount'],
                                    'invoice_number' => $invoice['InvoiceNumber'],
                                    'updated_at' => now(),
                                ];
                                $totalSyncedInvoiceLines++;
                            }
                        }
                    }
                }

                DB::transaction(function () use ($batchInvoices, $batchLineItems) {
                    if (!empty($batchInvoices)) {
                        InvoicesAllFromXero::upsert($batchInvoices, ['invoice_uuid'], ['updated_at']); // Update updated_at saja kalau ada
                    }
                    if (!empty($batchLineItems)) {
                        ItemDetailInvoices::upsert($batchLineItems, ['line_item_uuid'], ['qty', 'unit_price', 'total_amount_each_row', 'updated_at']);
                    }
                });

                // Pagination Logic
                // Xero Max page size standard is 100 via API, tapi default paging mereka juga 100.
                if (count($data_invoice_all) < 100) {
                    $isFinished = true;
                } else {
                    $page++;
                    // Smart Sleep: Mencegah 429
                    // Jika sisa > 10, sleep 0.5 detik. Jika kritis, sleep 2 detik.
                    $sleepTime = ($min_rem > 10) ? 500000 : 2000000;
                    usleep($sleepTime);
                }
            }

            $view_req = $this->global->getDataAvailabeRequestXero();
            Log::info("Berhasil Melakukan Partial Sync Invoice");
            return response()->json([
                // 'status' => 'success',
                // 'pesan' => 'Sync Invoice (Filter: '. ($request->force_all ? 'ALL' : 'Last 30 Days') .') selesai.',
                // 'total_lines' => $totalSyncedInvoiceLines,
                // 'request_sisa' => $view_req->available_request_min,
                'status' => 'success',
                'pesan_invoice' => 'Total Baris Item Invoice tersimpan: ' . $totalSyncedInvoiceLines,
                'pesan_paket' => 'Total Paket tersimpan: ',
                'request_min_tersisa_hari' => $view_req->available_request_day,
                'request_min_tersisa_menit' => $view_req->available_request_min,
            ]);

        } catch (\Exception $e) {
            Log::error("Sync Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    function cekFormatStringPaket($text)
    {
        if (substr($text, -2) === '#1') {
            return true;
        }
        if (substr_count($text, '/') === 2) {
            return true;
        }
        return false;
    }

    public function getPaketHajiUmrohSyncJob(Request $request)
    {
        $tokenData = $this->getValidToken();
        if (!$tokenData) {
            return response()->json(['message' => 'Token kosong/invalid.'], 401);
        }

        SyncXeroPaketJob::dispatch($tokenData);

        return response()->json([
            'status' => 'queued',
            'message' => 'Sync paket sedang diproses.',
        ]);
    }

    public function getPaketHajiUmroh(Request $request)
    {
        Log::info('mulai sync paket');

        $tokenData = $this->getValidToken();
        if (!$tokenData) {
            return response()->json(['message' => 'Token kosong/invalid.'], 401);
        }

        $tenantId = $this->getTenantId($tokenData['access_token']);

        $itemPaketAndProduct = [];
        $page_item = 1;
        $maxPages = 50;

        do {
            $items = self::fetchXeroItemsPage($tokenData, $tenantId, $page_item);

            if ($items === null) {
                // Gagal walau sudah di-retry -> STOP total.
                // Jangan lanjut proses dengan data parsial yang bisa
                // "menimpa" data lama seolah-olah sync berhasil sempurna.
                Log::error('(/xero/sync-item-paket) sync DIBATALKAN, gagal fetch Items dari Xero setelah retry habis.');
                return response()->json([
                    'message' => 'Gagal mengambil data Items dari Xero (rate limit/koneksi) setelah beberapa kali percobaan. Sync dibatalkan, data lama tidak diubah, silakan coba lagi.',
                ], 502);
            }

            $itemPaketAndProduct = array_merge($itemPaketAndProduct, $items);
            $page_item++;

            // Catatan: GET /Items di Xero terindikasi TIDAK mendukung parameter
            // "page" (selalu balikin semua item dalam 1 response). Loop ini
            // sengaja dipertahankan sebagai fallback, bukan asumsi bahwa tiap
            // sync akan selalu butuh banyak halaman.
        } while (count($items) === 100 && $page_item <= $maxPages);

        $totalSyncedItem = 0;
        $totalSkipped = 0;
        $batchItems = [];
        $contohSkip = [];

        foreach ($itemPaketAndProduct as $value) {
            if (!isset($value['Name']) || trim($value['Name']) === '') {
                continue;
            }

            $salesCode = trim((string) data_get($value, 'SalesDetails.AccountCode', ''));
            $purchaseCode = trim((string) data_get($value, 'PurchaseDetails.AccountCode', ''));

            // Lookup COA hanya jika kode tidak kosong
            $cek_account_code_sales = $salesCode !== ''
                ? optional($this->coas->whereData(['code' => $salesCode])->first())->id
                : null;

            $cek_account_code_purchase = $purchaseCode !== ''
                ? optional($this->coas->whereData(['code' => $purchaseCode])->first())->id
                : null;

            $nama = $value['Name'];
            // ✅ Case 1: Xero tidak punya AccountCode untuk item ini
            if ($salesCode === '') {
                Log::info('[getPaketHajiUmroh] SalesAccountCode kosong di Xero. Item=' . $nama);
            }
            if ($purchaseCode === '') {
                Log::info('[getPaketHajiUmroh] PurchaseAccountCode kosong di Xero. Item=' . $nama);
            }

            // ✅ Case 2: Xero punya AccountCode, tapi tidak ditemukan di COA lokal
            if ($salesCode !== '' && $cek_account_code_sales === null) {
                Log::warning('[getPaketHajiUmroh] COA Sales tidak ditemukan. Item=' . $nama
                    . ', SalesAccountCode=' . $salesCode);
            }
            if ($purchaseCode !== '' && $cek_account_code_purchase === null) {
                Log::warning('[getPaketHajiUmroh] COA Purchase tidak ditemukan. Item=' . $nama
                    . ', PurchaseAccountCode=' . $purchaseCode);
            }

            //if (self::cekFormatStringPaket($value['Name'])) {
            $hari = self::getTotalHari($value['Name']) ?? 0;
            $batchItems[] = [
                'uuid_proudct_and_service' => $value['ItemID'],
                'code' => $value['Code'] ?? null,
                'nama_paket' => $value['Name'],
                'purchase_AccountCode' => data_get($value, 'PurchaseDetails.AccountCode', '-'),
                'sales_AccountCode' => data_get($value, 'SalesDetails.AccountCode', '-'),
                'total_hari' => $hari,
                'account_id_purchase' => $cek_account_code_purchase,
                'account_id_salles' => $cek_account_code_sales,
                'jenis_item' => $this->global->cekJenisPaketBasePagar($value['Name']),
                'price_purchase' => data_get($value, 'PurchaseDetails.UnitPrice', 0),
                'price_sales' => data_get($value, 'SalesDetails.UnitPrice', 0),
                'desc' => $value['Description'] ?? '',
                'updated_at' => now(),
                'tax_rate_salles' => 0,
                'tax_rate_purchase' => 0,
            ];
            $totalSyncedItem++;
            // } else {
            //     $totalSkipped++;
            //     if (count($contohSkip) < 15) {
            //         $contohSkip[] = $value['Name']; // buat debug regex format
            //     }
            // }
        }

        Log::info("(/xero/sync-item-paket) total item Xero: " . count($itemPaketAndProduct)
            . ", cocok format: " . $totalSyncedItem
            . ", tidak cocok format: " . $totalSkipped);
        Log::info("(/xero/sync-item-paket) contoh nama item yang TIDAK match format: " . json_encode($contohSkip));

        if (!empty($batchItems) && $request->is_sync == 1) {
            foreach (array_chunk($batchItems, 200) as $chunk) {
                ItemsPaketAllFromXero::upsert($chunk, ['uuid_proudct_and_service'], [
                    'code',
                    'nama_paket',
                    'purchase_AccountCode',
                    'sales_AccountCode',
                    'total_hari',
                    'jenis_item',
                    'account_id_purchase',
                    'account_id_salles',
                    'price_purchase',
                    'price_sales',
                    'desc',
                    'updated_at',
                ]);
            }
        } else if ($request->is_sync == 0) {
            return response()->json([
                'status' => 'success',
                'total' => count($itemPaketAndProduct),
                'total_cocok_format' => $totalSyncedItem,
                'total_tidak_cocok_format' => $totalSkipped,
                'data' => $itemPaketAndProduct,
            ]);
        }

        $view_req = $this->global->getDataAvailabeRequestXero();
        $end_time_sync = Carbon::now()->format('d-m-Y H.i');
        Log::info("(/xero/sync-item-paket) selesai sync paket " . $end_time_sync);

        return response()->json([
            'status' => 'success',
            'pesan_paket' => 'Total Paket tersimpan: ' . $totalSyncedItem . ' dari ' . count($itemPaketAndProduct) . ' item Xero',
            'request_min_tersisa_hari' => $view_req->available_request_day,
            'request_min_tersisa_menit' => $view_req->available_request_min,
        ]);
    }

    /**
     * Fetch satu "halaman" Items dari Xero, dengan retry + rate-limit guard.
     * Return null kalau gagal total setelah $maxAttempts percobaan.
     */
    private function fetchXeroItemsPage(array $tokenData, string $tenantId, int $page, int $maxAttempts = 4)
    {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $resItem = $this->xeroRequestWithRetry(function () use ($tokenData, $tenantId, $page) {
                return Http::withHeaders([
                    'Authorization' => 'Bearer ' . $tokenData['access_token'],
                    'Xero-Tenant-Id' => $tenantId,
                    'Accept' => 'application/json',
                ])
                    ->timeout(30) // dinaikkan dari 15s, payload Items bisa lumayan besar
                    ->get('https://api.xero.com/api.xro/2.0/Items', [
                        'order' => 'Code ASC',
                        'page' => $page,
                    ]);
            });

            if (!$resItem) {
                Log::error("(/xero/sync-item-paket) request page {$page} tidak dapat response, percobaan {$attempt}/{$maxAttempts}");
                if ($attempt < $maxAttempts)
                    sleep(min(2 ** $attempt, 20));
                continue;
            }

            $minRem = (int) $resItem->header('X-MinLimit-Remaining');
            $dayRem = (int) $resItem->header('X-DayLimit-Remaining');
            $this->global->requestCalculationXero($minRem, $dayRem);

            // Jatah per-menit mepet -> jeda dulu biar request lain (job/endpoint
            // lain yang pakai tenant sama) nggak ikut kena 429.
            if ($minRem > 0 && $minRem <= 3) {
                Log::warning("(/xero/sync-item-paket) X-MinLimit-Remaining tinggal {$minRem}, jeda 10 detik.");
                sleep(10);
            }

            if ($resItem->status() === 429) {
                $retryAfter = (int) $resItem->header('Retry-After');
                $retryAfter = $retryAfter > 0 ? $retryAfter : 60;
                Log::warning("(/xero/sync-item-paket) kena rate limit Xero (429) di page {$page}, tunggu {$retryAfter}s. percobaan {$attempt}/{$maxAttempts}");
                sleep($retryAfter);
                continue;
            }

            if ($resItem->successful()) {
                return $resItem->json('Items') ?? [];
            }

            Log::error("(/xero/sync-item-paket) gagal fetch page {$page}, status: " . $resItem->status() . ", percobaan {$attempt}/{$maxAttempts}");
            if ($attempt < $maxAttempts)
                sleep(min(2 ** $attempt, 20));
        }

        return null;
    }


    private function xeroRequestWithRetry($callback, $maxRetries = 3)
    {
        $attempts = 0;

        do {
            $attempts++;
            $response = $callback();

            // Jika status 429 (Too Many Requests)
            if ($response->status() === 429) {
                // Ambil header Retry-After, jika tidak ada default 2 detik
                $retryAfter = (int) $response->header('Retry-After');
                $sleepSeconds = $retryAfter > 0 ? $retryAfter : 2;

                Log::warning("Xero 429 Hit. Sleeping for {$sleepSeconds} seconds. Attempt {$attempts}/{$maxRetries}");

                // Tidur sesuai permintaan Xero
                sleep($sleepSeconds);
                continue; // Coba loop lagi
            }

            // Jika sukses atau error lain (bukan 429), kembalikan response
            return $response;

        } while ($attempts < $maxRetries);

        throw new \Exception("Xero API Rate Limit Exceeded after {$maxRetries} attempts.");
    }

    function getTotalHari(string $text): ?int
    {
        if (preg_match('/(\d{1,3})\s*(?:hari|h)\b/i', $text, $matches)) {
            return (int) $matches[1];
        }
        return null;
    }

}
