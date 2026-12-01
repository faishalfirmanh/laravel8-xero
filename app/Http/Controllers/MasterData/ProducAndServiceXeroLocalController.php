<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Repository\Expenses\PODBillRepository;
use App\Http\Repository\MasterData\Finance\InvoiceAllXeroRepo;
use App\Http\Repository\MasterData\Finance\ItemPaketAllXeroRepo;
use App\Http\Repository\MasterData\TrackingRepo;
use App\Http\Repository\Revenue\InvoiceDXeroLocalRepo;
use App\Http\Repository\Transaction\TransCoaRepo;
use App\Models\Expenses\Purchase\Bill\DBill;
use App\Models\ItemsPaketAllFromXero;
use DB;
use Illuminate\Http\Request;
use App\Services\GlobalService;
use App\Http\Repository\MasterData\CoaRepo;

use Illuminate\Validation\Rule;
use Str;
use Validator;
use App\Traits\ApiResponse;



class ProducAndServiceXeroLocalController extends Controller
{

    use ApiResponse;
    protected $repo, $repo_trans_all, $repo_d_bill, $repo_tracking, $global, $repo_coa, $repo_invoice, $repo_d_inv;

    public function __construct(
        ItemPaketAllXeroRepo $repo,
        TransCoaRepo $transCoaRepo,
        PODBillRepository $repo_d_bill,
        TrackingRepo $repo_tracking,
        GlobalService $globalService,
        CoaRepo $repo_coa,
        InvoiceAllXeroRepo $repo_invoice,
        InvoiceDXeroLocalRepo $repo_d_inv

    ) {
        $this->repo = $repo;
        $this->repo_trans_all = $transCoaRepo;
        $this->repo_d_bill = $repo_d_bill;
        $this->repo_tracking = $repo_tracking;
        $this->global = $globalService;
        $this->repo_coa = $repo_coa;
        $this->repo_invoice = $repo_invoice;
        $this->repo_d_inv = $repo_d_inv;
    }

    function generateRandom4Digit()
    {
        return str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    // controller
    public function lastId()
    {
        return response()->json([
            'status' => 200,
            'last_id' => (int) ItemsPaketAllFromXero::max('id'),
        ]);
    }

    public function store(Request $request)
    {
        $id = $request->id ?? null;
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer',
            'code' => [
                'required',
                'string',
                // Saat new  → cek seluruh tabel, tidak boleh sama
                // Saat edit → cek tabel KECUALI row miliknya sendiri (by id)
                Rule::unique('items_paket_all_from_xeros', 'code')
                    ->when(
                        $id && (int) $id > 0,
                        fn($rule) => $rule->ignore($id)
                    )
            ],
            'nama_paket' => [
                'required',
                'string',
                Rule::unique('items_paket_all_from_xeros', 'nama_paket')
                    ->when(
                        $id && (int) $id > 0,
                        fn($rule) => $rule->ignore($id)
                    )
            ],
            'departure_date' => 'nullable|date',
            'desc' => 'nullable|string',
            'desc_salles' => 'nullable|string',
            'account_id_purchase' => 'nullable|integer|exists:coas,id',
            'account_id_salles' => 'required|integer|exists:coas,id',
            'price_purchase' => 'nullable|integer',
            'price_sales' => 'required|integer',
            'va_number' => 'nullable|integer',
            'is_item_product' => 'required|boolean',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors(), 500);
        }

        if ($request->code == null)
            $request['code'] = $this->global->generateUniqueString();

        $cariAccountSales = $this->repo_coa->whereData(['id' => $request->account_id_salles])->value('code') ?? 'null from web';

        $request->merge([
            'uuid_product_and_service' => 'from_web',
            'purchase_AccountCode' => 'from_web',
            'sales_AccountCode' => $cariAccountSales,
            'tax_rate_salles' => 0,
            'tax_rate_purchase' => 0,
            'price_purchase' => $request->price_purchase ?? 0,
            'is_item_product' => $request->boolean('is_item_product'),
            'updated_by' => $request->user_login->id,
        ]);
        $request['uuid_proudct_and_service'] = 'from_web';
        if (!$request->id) {
            $request->merge(['created_by' => $request->user_login->id]);
        }

        $saved = $this->repo->CreateOrUpdate($request->all(), $request->id);

        $isUpdate = !empty($request->id);
        $actionLabel = $isUpdate
            ? 'paket ' . $request->code . ' | mengubah'
            : 'paket ' . $request->code . ' | membuat';
        $logMessage = $request->user_login->name . ' ' . $actionLabel . ' item paket ' . $request->nama_paket . '.';

        $this->global->saveLogHistory(
            $request->user_login->id,
            $logMessage,
            $request->userAgent(),
            $request->ip(),
            $saved->id
        );

        $cari = $this->repo_tracking->whereData(['name_parent_category' => 'Nama Paket'])->first();

        if ($cari) {
            $lines = $cari->lines_category ?? [];
            if (!is_array($lines)) {
                $lines = json_decode($lines, true) ?? [];
            }

            if (!$isUpdate) {
                // ===== CREATE: generate uuid baru, append line baru =====
                $newUuid = $this->global->generateUniqueString();

                $lines[] = [
                    'id_parent' => $cari->id,
                    'item_name_category' => $request->nama_paket,
                    'item_uuid_category' => $newUuid,
                ];

                $cari->lines_category = $lines;
                $cari->save();

                $saved->uuid_tracking_category = $newUuid;
                $saved->save();
            } else {
                // ===== UPDATE: cari line berdasarkan uuid_tracking_category =====
                $existingUuid = $saved->uuid_tracking_category ?? null;
                $updated = false;

                if ($existingUuid) {
                    foreach ($lines as &$line) {
                        if (($line['item_uuid_category'] ?? null) === $existingUuid) {
                            $line['item_name_category'] = $request->nama_paket;
                            $updated = true;
                            break;
                        }
                    }
                    unset($line);
                }

                // Fallback: data lama belum punya uuid, atau line-nya tidak ketemu
                if (!$updated) {
                    $uuid = $existingUuid ?: $this->global->generateUniqueString();

                    $lines[] = [
                        'id_parent' => $cari->id,
                        'item_name_category' => $request->nama_paket,
                        'item_uuid_category' => $uuid,
                    ];

                    if (!$existingUuid) {
                        $saved->uuid_tracking_category = $uuid;
                        $saved->save();
                    }
                    $updated = true;
                }

                $cari->lines_category = $lines;
                $cari->save();
            }
        }

        return $this->autoResponse($saved);
    }

    private function getAllUsedUuids(): array
    {
        $uuids = [];

        DB::table('tracking_categories')
            ->select('lines_category')
            ->whereNotNull('lines_category')
            ->orderBy('id')
            ->each(function ($row) use (&$uuids) {
                foreach (json_decode($row->lines_category, true) ?? [] as $line) {
                    if (!empty($line['item_uuid_category'])) {
                        $uuids[] = $line['item_uuid_category'];
                    }
                }
            });

        return array_unique($uuids);
    }
    private function generateUniqueRandom4Digit(array &$usedUuids): string
    {
        for ($attempt = 0; $attempt < 200; $attempt++) {
            $uuid = (string) Str::uuid();

            if (!in_array($uuid, $usedUuids, true)) {
                $usedUuids[] = $uuid;
                return $uuid;
            }
        }

        throw new \RuntimeException('Gagal menghasilkan item_uuid_category unik — coba lagi.');
    }


    public function getAllPaginateSelect2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',

        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }
        //dd($request->menu);
        $where = [];//$request->type ? ['account_type' => $request->type] : [];
        if ($request->keyword != null) {
            $data = $this->repo->searchData($where, 10, $request->page, 'nama_paket', strtoupper($request->keyword));
        } else {
            $data = $this->repo->getAllDataWithDefault($where, 10, $request->page, 'nama_paket', 'ASC');//getDataPaginate("name",10,$request->keyword);
        }
        //$data['menu']= $request->menu;
        return $this->autoResponse($data);
        //return $this->success($data);
    }

    public function getAllPaginate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
            'type' => 'nullable|string|in:EXPENSE,REVENUE,ALL',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|required_with:date_start|after_or_equal:date_start',
        ]);


        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $hasKeyword = filled($request->keyword);
        $hasDate = filled($request->date_start) && filled($request->date_end);
        //dd($request->menu);
        $searchColumns = [
            'code',
            'desc',
            'nama_paket',   // accessor inv_number
            'desc_salles',     // accessor name_contact
            // accessor bank_name
        ];
        $where = []; //$request->type == 'ALL' || $request->type == null ? [] : ['account_type' => $request->type];
        if ($hasKeyword || $hasDate) {
            $data = $this->repo->searchMultiColumnV2(
                $where,
                $request->limit,
                $request->page,
                strtoupper($request->keyword ?? ''),
                $searchColumns,
                $request->date_start,
                $request->date_end,
                [],                  // modelWith
                'departure_date',    // dateColumn
                'id',                // orderBy
                'DESC'               // orderDir
            );
        } else {
            $data = $this->repo->getAllDataWithDefault($where, $request->limit, $request->page, 'id', 'DESC');
        }

        return $this->autoResponse($data);

    }

    public function invoiceByItem(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:items_paket_all_from_xeros,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 400);
        }
        $data = $this->repo_d_inv->WhereDataWith(['getParent'], ['item_id' => $request->id])->get();
        return $this->autoResponse($data);
    }


    public function getListTransByCoaId(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code_coa' => 'required|exists:coas,id',
            'page' => 'required|integer',
            'limit' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $where = ['uuid_coa' => $request->code_coa];

        $data = $this->repo_trans_all->getAllDataWithDefault(
            $where,
            $request->limit,
            $request->page,
            'date_transaction',
            'DESC',
            ['d_bill', 'd_bill.getParent', 'd_bank', 'd_bank.getParent', 'd_invoice', 'd_invoice.getParent']
        );

        //$data['menu']= $request->menu;
        return $this->autoResponse($data);
        //return $this->success($data);
    }



    public function delete(Request $request)
    {
        $id = $request->id;

        $validator = Validator::make($request->all(), [
            'id' => 'required|numeric|exists:coas,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $cekDbill = $this->repo_d_bill->whereData(['account_id_coa' => $request->id])->first();
        if ($cekDbill) {
            return $this->error("coa sedang di gunakan pada bills", 407, "failed deleted");
        }

        $blog = $this->repo->find($id);

        if ($blog) {
            $data = $this->repo->delete($id);
            return $this->autoResponse($data);
        }

        return $this->error('hotel not found', 404);
    }


    public function detail(Request $request)
    {
        $data = $this->repo->WhereDataWith(['getCoaSalles', 'getCoaPurchase'], ['id' => $request->id])->first();
        return $this->autoResponse($data);
    }

    //
}
