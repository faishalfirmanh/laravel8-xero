<?php

namespace App\Http\Controllers\Transaction\Bank;

use App\Http\Controllers\Controller;
use App\Http\Repository\Expenses\PODBillRepository;
use App\Http\Repository\Expenses\POPBillRepository;
use App\Http\Repository\MasterData\BankXeroRepo;
use App\Http\Repository\Transaction\SummaryBankRepo;
use App\Http\Repository\Transaction\TransBankDRepository;
use App\Http\Repository\Transaction\TransBankPRepository;
use App\Http\Repository\Transaction\TransBankRepo;
use App\Http\Repository\Transaction\TransCoaRepo;
use App\Http\Repository\Transaction\TransferBankRepo;
use App\Models\MasterData\MasterCurrency;
use Illuminate\Http\Request;

use App\Http\Repository\Expenses\DPackageExpensesRepository;
use App\Http\Repository\MasterData\Finance\ItemPaketAllXeroRepo;
use App\Http\Repository\MasterData\Finance\InvoiceAllXeroRepo;
use App\Http\Repository\Expenses\DInvPackageExpensesRepository;
use App\Http\Repository\Expenses\PackageExpensesRepository;
use Validator;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Auth;
use App\Services\GlobalService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use App\ConfigRefreshXero;
use App\Models\Revenue\Hotel\DetailInvoicesHotel;
use App\Models\Revenue\Hotel\InvoicesHotel;
use App\Models\Config\ConfigCurrency;
use Barryvdh\DomPDF\Facade\Pdf;


class BankSpendReceiveController extends Controller
{
    //
    protected $repo, $repo_detail, $service_global, $repo_all_trans, $repo_trans_all_bank, $repo_transfer_bank;
    protected $repo_bank_p_trans, $repo_bank_d_trans, $repo_bank_summary;

    const TYPE_PARENT_COLUMNS = [
        'bank' => 'id_parent_bank',
        'invoice' => 'id_parent_invoice',
        'bills' => 'id_parent_bill',
    ];
    use ConfigRefreshXero;
    use ApiResponse;
    public function __construct(
        BankXeroRepo $repo,
        PODBillRepository $repo_detail,
        GlobalService $service_global,
        TransCoaRepo $repo_all_trans,
        TransBankRepo $repo_trans_all_bank,
        TransBankPRepository $repo_bank_p_trans,
        TransBankDRepository $repo_bank_d_trans,
        TransferBankRepo $repo_transfer_bank,
        SummaryBankRepo $repo_bank_summary
    ) {
        $this->repo = $repo;
        $this->repo_detail = $repo_detail;
        $this->service_global = $service_global;
        $this->repo_all_trans = $repo_all_trans;
        $this->repo_trans_all_bank = $repo_trans_all_bank;

        $this->repo_bank_p_trans = $repo_bank_p_trans;
        $this->repo_bank_d_trans = $repo_bank_d_trans;
        $this->repo_transfer_bank = $repo_transfer_bank;
        $this->repo_bank_summary = $repo_bank_summary;
    }

    //used
    public function getAllPaginate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }
        $where = [];
        if ($request->keyword != null) {
            $data = $this->repo->searchData($where, $request->limit, $request->page, 'name', strtoupper($request->keyword));
        } else {
            $data = $this->repo->getAllDataWithDefault($where, $request->limit, $request->page, 'name', 'ASC');//getDataPaginate("name",10,$request->keyword);
        }
        return $this->autoResponse($data);
    }

    public function getKasHarian(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date',
            'uuid_bank' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 422);
        }

        // Tidak ada kolom is_spend — filter by uuid_bank jika ada
        $where = [];

        if ($request->uuid_bank != null) {
            $where['uuid_bank'] = $request->uuid_bank;
        }

        // trans_transfer_bank_id wajib null (bukan transaksi transfer antar bank)
        $whereNull = ['trans_transfer_bank_id'];

        $dateStart = $request->date_start ?? Carbon::today()->toDateString();
        $dateEnd = $request->date_end ?? $request->date_start ?? Carbon::today()->toDateString();

        $options = [
            'where' => $where,
            'whereNull' => $whereNull,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
            'limit' => $request->limit,
            'page' => $request->page,
            'keyword' => $request->keyword,
            'kolom_name' => $request->kolom_name,
        ];

        if ($request->keyword != null) {
            $data = $this->repo_trans_all_bank->searchKasHarian($options);
        } else {
            $data = $this->repo_trans_all_bank->getKasHarianPaginate($options);
        }

        return $this->autoResponse($data);
    }
    public function getAllPaginateDetailSumariOnline(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
            'bank_id_xero' => 'required|array|min:1',
            'bank_id_xero.*' => 'required|integer|exists:bank_xeros,id',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $bankIds = $request->input('bank_id_xero');

        $where = function ($q) use ($request, $bankIds) {
            $q->whereIn('uuid_bank', $bankIds)
                ->when($request->date_start, function ($q, $v) {
                    $q->whereDate('date_transaction', '>=', $v);
                })
                ->when($request->date_end, function ($q, $v) {
                    $q->whereDate('date_transaction', '<=', $v);
                });
        };

        $with = ['getPbill', 'getPBank', 'getInv', 'getFeeOver', 'getBank'];
        $whereNull = [];

        if ($request->keyword != null) {
            $paginator = $this->repo_trans_all_bank->searchData(
                $where,
                $request->limit,
                $request->page,
                'reference_detail',
                $request->keyword,
                $with,
                $whereNull
            );
        } else {
            $paginator = $this->repo_trans_all_bank->getAllDataWithDefault(
                $where,
                $request->limit,
                $request->page,
                'date_transaction',
                'DESC',
                $with,
                $whereNull
            );
        }

        // Hitung total sesuai filter (semua bank)
        $totals = DB::table('transaction_nominal_bank_accounts')
            ->whereIn('uuid_bank', $bankIds)
            ->when($request->date_start, function ($q, $v) {
                $q->whereDate('date_transaction', '>=', $v);
            })
            ->when($request->date_end, function ($q, $v) {
                $q->whereDate('date_transaction', '<=', $v);
            })
            ->when($request->keyword, function ($q, $v) {
                $q->where('reference_detail', 'like', '%' . $v . '%');
            })
            ->selectRaw('SUM(total_base_receive) as total_penerimaan, SUM(total_base_spend) as total_pengeluaran')
            ->first();

        // Total per bank
        $totalsPerBank = DB::table('transaction_nominal_bank_accounts as t')
            ->join('bank_xeros as b', 'b.id', '=', 't.uuid_bank')
            ->whereIn('t.uuid_bank', $bankIds)
            ->when($request->date_start, function ($q, $v) {
                $q->whereDate('t.date_transaction', '>=', $v);
            })
            ->when($request->date_end, function ($q, $v) {
                $q->whereDate('t.date_transaction', '<=', $v);
            })
            ->when($request->keyword, function ($q, $v) {
                $q->where('t.reference_detail', 'like', '%' . $v . '%');
            })
            ->selectRaw('
        t.uuid_bank,
        b.name as nama_bank,
        SUM(t.total_base_receive) as total_penerimaan,
        SUM(t.total_base_spend)   as total_pengeluaran
    ')
            ->groupBy('t.uuid_bank', 'b.name')
            ->get()
            ->keyBy('uuid_bank');

        // Map manual — ambil field yang dibutuhkan saja
        $rows = $paginator->getCollection()->map(function ($item) use ($totalsPerBank) {
            $pb = $item->getPbill;
            $ppb = $item->getPBank;
            $inv = $item->getInv;
            $fee = $item->getFeeOver;
            $bk = $item->get_bank;

            $bankTotal = $totalsPerBank->get((string) $item->uuid_bank);

            return [
                'id' => $item->id,
                'uuid_bank' => $item->uuid_bank,
                'date_transaction' => $item->date_transaction,
                'reference_detail' => $item->reference_detail,
                'nominal_spend' => $item->nominal_spend,
                'nominal_receive' => $item->nominal_receive,
                'nominal_currency' => $item->nominal_currency,
                'name_bank' => $item->name_bank,
                'nama_paket_payment' => $item->nama_paket_payment,
                'nama_pembuat' => $item->nama_pembuat,

                'get_pbill' => $pb ? [
                    'id' => $pb->id,
                    'reference' => $pb->reference,
                    'total' => $pb->total,
                    'nominal_paid' => $pb->nominal_paid,
                    'nominal_due' => $pb->nominal_due,
                    'name_contact_bill' => $pb->name_contact_bill,
                ] : null,

                'get_p_bank' => $ppb ? [
                    'id' => $ppb->id,
                    'reference' => $ppb->reference,
                    'total' => $ppb->total,
                    'is_spend' => $ppb->is_spend,
                    'name_contact_trans_bank' => $ppb->name_contact_trans_bank,
                ] : null,

                'get_inv' => $inv ? [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'invoice_total' => $inv->invoice_total,
                    'issue_date' => $inv->issue_date,
                    'contact_name' => $inv->contact_name,
                    'reference' => $inv->reference,
                ] : null,

                'get_fee_over' => $fee ? [
                    'id' => $fee->id,
                    'invoice_number' => $fee->invoice_number,
                    'reference' => $fee->reference,
                ] : null,

                'get_bank' => $bk ? [
                    'id' => $bk->id,
                    'name' => $bk->name,
                    'currency_code' => $bk->currency_code,
                    'sum_curr_spend' => $bk->sum_curr_spend,
                    'sum_curr_receive' => $bk->sum_curr_receive,
                    'final_nominal_currency' => $bk->final_nominal_currency,
                    // Total per bank sesuai filter tanggal/keyword
                    'filtered_penerimaan' => (float) ($bankTotal->total_penerimaan ?? 0),
                    'filtered_pengeluaran' => (float) ($bankTotal->total_pengeluaran ?? 0),
                ] : null,
            ];
        });

        $paginator->appends($request->query());
        $data = $paginator->toArray();
        $data['data'] = $rows->values()->all();
        $data['summary_per_bank'] = $totalsPerBank->values()->map(function ($row) {
            return [
                'uuid_bank' => $row->uuid_bank,
                'nama_bank' => $row->nama_bank,
                'total_penerimaan' => (float) ($row->total_penerimaan ?? 0),
                'total_pengeluaran' => (float) ($row->total_pengeluaran ?? 0),
            ];
        })->values()->all();

        // Grand total semua bank
        $data['total_penerimaan'] = (float) $totalsPerBank->sum('total_penerimaan');
        $data['total_pengeluaran'] = (float) $totalsPerBank->sum('total_pengeluaran');

        return $this->autoResponse($data);
    }

    public function getAllPaginateDetailSumariPyasin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
            'bank_id_xero' => 'required|integer|exists:bank_xeros,id',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $where = function ($q) use ($request) {
            $q->where('uuid_bank', $request->bank_id_xero)
                ->when($request->date_start, function ($q, $v) {
                    $q->whereDate('date_transaction', '>=', $v);
                })
                ->when($request->date_end, function ($q, $v) {
                    $q->whereDate('date_transaction', '<=', $v);
                });
        };

        $with = ['getPbill', 'getPBank', 'getInv', 'getFeeOver', 'getBank'];
        $whereNull = [];

        if ($request->keyword != null) {
            $paginator = $this->repo_trans_all_bank->searchData(
                $where,
                $request->limit,
                $request->page,
                'reference_detail',
                $request->keyword,
                $with,
                $whereNull
            );
        } else {
            $paginator = $this->repo_trans_all_bank->getAllDataWithDefault(
                $where,
                $request->limit,
                $request->page,
                'date_transaction',
                'DESC',
                $with,
                $whereNull
            );
        }

        // Hitung total sesuai filter
        $totals = DB::table('transaction_nominal_bank_accounts')
            ->where('uuid_bank', $request->bank_id_xero)
            ->when($request->date_start, function ($q, $v) {
                $q->whereDate('date_transaction', '>=', $v);
            })
            ->when($request->date_end, function ($q, $v) {
                $q->whereDate('date_transaction', '<=', $v);
            })
            ->when($request->keyword, function ($q, $v) {
                $q->where('reference_detail', 'like', '%' . $v . '%');
            })
            ->selectRaw('SUM(total_base_receive) as total_penerimaan, SUM(total_base_spend) as total_pengeluaran')
            ->first();

        // Map manual — ambil field yang dibutuhkan saja
        $rows = $paginator->getCollection()->map(function ($item) {
            $pb = $item->getPbill;
            $ppb = $item->getPBank;
            $inv = $item->getInv;
            $fee = $item->get_fee_over;
            $bk = $item->get_bank;

            return [
                'id' => $item->id,
                'uuid_bank' => $item->uuid_bank,
                'date_transaction' => $item->date_transaction,
                'reference_detail' => $item->reference_detail,
                'nominal_spend' => $item->nominal_spend,
                'nominal_receive' => $item->nominal_receive,
                'nominal_currency' => $item->nominal_currency,
                'name_bank' => $item->name_bank,
                'nama_paket_payment' => $item->nama_paket_payment,
                'nama_pembuat' => $item->nama_pembuat,

                'get_pbill' => $pb ? [
                    'id' => $pb->id,
                    'reference' => $pb->reference,
                    'total' => $pb->total,
                    'nominal_paid' => $pb->nominal_paid,
                    'nominal_due' => $pb->nominal_due,
                    'name_contact_bill' => $pb->name_contact_bill,
                ] : null,

                'get_p_bank' => $ppb ? [
                    'id' => $ppb->id,
                    'reference' => $ppb->reference,
                    'total' => $ppb->total,
                    'is_spend' => $ppb->is_spend,
                    'name_contact_trans_bank' => $ppb->name_contact_trans_bank,
                ] : null,

                'get_inv' => $inv ? [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'invoice_total' => $inv->invoice_total,
                    'issue_date' => $inv->issue_date,
                    'contact_name' => $inv->contact_name,
                    'reference' => $inv->reference,
                ] : null,

                'get_fee_over' => $fee ? [
                    'id' => $fee->id,
                    'invoice_number' => $fee->invoice_number,
                    'reference' => $fee->reference,
                ] : null,

                'get_bank' => $bk ? [
                    'id' => $bk->id,
                    'name' => $bk->name,
                    'currency_code' => $bk->currency_code,
                    'sum_curr_spend' => $bk->sum_curr_spend,
                    'sum_curr_receive' => $bk->sum_curr_receive,
                    'final_nominal_currency' => $bk->final_nominal_currency,
                ] : null,
            ];
        });

        $paginator->appends($request->query());
        $data = $paginator->toArray();
        $data['data'] = $rows->values()->all();
        $data['total_penerimaan'] = (float) ($totals->total_penerimaan ?? 0);
        $data['total_pengeluaran'] = (float) ($totals->total_pengeluaran ?? 0);

        return $this->autoResponse($data);
    }

    public function getAllPaginateDetail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
            'bank_id_xero' => 'required|integer|exists:bank_xeros,id',
            'date_start' => 'nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
            'user_id' => 'nullable|integer',
            'type' => 'nullable|string|in:all,bank,invoice,bills',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        // null = tampilkan semua tipe
        $type = $request->input('type') ?: 'all';
        $parentColumn = self::TYPE_PARENT_COLUMNS[$type] ?? null;

        $where = function ($q) use ($request, $parentColumn) {
            $q->where('uuid_bank', $request->bank_id_xero)
                ->when($request->date_start, function ($q, $v) {
                    $q->whereDate('date_transaction', '>=', $v);
                })
                ->when($request->date_end, function ($q, $v) {
                    $q->whereDate('date_transaction', '<=', $v);
                })
                ->when($request->filled('user_id'), function ($q) use ($request) {
                    $q->where('created_by', $request->user_id);
                })
                ->when($parentColumn !== null, function ($q) use ($parentColumn) {
                    $q->whereNotNull($parentColumn);
                });
        };
        $whereNull = [];

        if ($request->keyword != null) {
            $data = $this->repo_trans_all_bank->searchData($where, $request->limit, $request->page, 'reference_detail', $request->keyword, ['getPbill', 'getPBank', 'getInv', 'getFeeOver'], $whereNull);
        } else {
            $data = $this->repo_trans_all_bank->getAllDataWithDefault($where, $request->limit, $request->page, 'date_transaction', 'DESC', ['getPbill', 'getPBank', 'getInv', 'getFeeOver'], $whereNull);
        }

        $keyword = $request->filled('keyword') ? trim($request->input('keyword')) : null;
        $totals = DB::table('transaction_nominal_bank_accounts')
            ->where($where)
            ->when($keyword !== null, function ($q) use ($keyword) {
                $q->where('reference_detail', 'like', '%' . $keyword . '%');
            })
            // ->whereNull('deleted_at') // aktifkan jika modelnya SoftDeletes
            ->selectRaw('
            COALESCE(SUM(total_base_receive), 0) AS total_penerimaan,
            COALESCE(SUM(total_base_spend), 0)   AS total_pengeluaran
        ')
            ->first();

        $data->appends($request->query());
        $data = $data->toArray();
        $data['total_penerimaan'] = (float) ($totals->total_penerimaan ?? 0);
        $data['total_pengeluaran'] = (float) ($totals->total_pengeluaran ?? 0);

        return $this->autoResponse($data);
    }



    public function getAllPaginateDetaiaal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'kolom_name' => 'required|string',
            'limit' => 'required|integer',
            'bank_id_xero' => 'required|integer|exists:bank_xeros,id'
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }
        $where = ['bank_id_xero' => $request->bank_id_xero];
        if ($request->keyword != null) {
            $data = $this->repo_bank_p_trans->searchData($where, $request->limit, $request->page, 'reference', strtoupper($request->keyword), ['getPbill', 'getPBank', 'getInv']);
        } else {
            $data = $this->repo_bank_p_trans->getAllDataWithDefault($where, $request->limit, $request->page, 'date_h', 'DESC', ['getDetail']);//getDataPaginate("name",10,$request->keyword);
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

    public function storeParent(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer',
            'uuid_to' => 'required|string',
            'date_h' => 'required|date',
            'reference' => 'required|string',
            'ammounts_are' => 'required|integer|between:0,2',
            'is_spend' => 'required|boolean',
            'bank_id_xero' => 'required|integer|exists:bank_xeros,id',


            'account_id' => 'required|array|min:1',
            'account_id.*' => 'required',
            'id_detail' => 'nullable|array',
            'item_code' => 'nullable|array',
            'desc' => 'required|array|min:1',
            'qty' => 'required|array|min:1',
            'unit_price' => 'required|array|min:1',
            'paket_tracking_uuid' => 'nullable|array',
            'divisi_travel_tracking_uuid' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors());
        }

        // Gunakan merge agar field ini terbaca dengan baik saat request->except() atau validasi lanjutan
        $request->merge([
            'reference' => strtolower($request->reference),
            'created_by' => $request->user_login->id,
        ]);

        $isUpdate = !empty($request->id);
        DB::beginTransaction();
        try {
            // 1. Save Parent
            $saveP = $this->repo_bank_p_trans->CreateOrUpdate(
                $request->except(['item_code', 'account_id', 'desc', 'qty', 'unit_price', 'tax_rate', 'nama_paket', 'divisi']),
                $request->id
            );

            //dd($saveP);
            // 2. Hapus Detail yang Dibuang (Lakukan DI LUAR LOOP)
            // Pastikan kita hanya mengecek jika ini adalah proses Update (id tidak null)
            if ($saveP->id) {
                $allDetailIds = $this->repo_bank_d_trans->whereData(['trans_bank_parent_id' => $saveP->id])->pluck('id')->toArray();

                // Hindari error jika $request->id_detail kosong/null
                $providedDetailIds = $request->id_detail ? array_filter($request->id_detail) : [];
                $deleted_array = array_diff($allDetailIds, $providedDetailIds);

                if (!empty($deleted_array)) {
                    // Asumsi wherenDataIn adalah fungsi custom repository Anda (mirip whereIn eloquent)
                    //$deletedUuids = $this->repo_bank_d_trans->wherenDataIn('id', $deleted_array)->pluck('uuid_detail')->toArray();
                    $deletedUuids = $this->repo_bank_d_trans
                        ->wherenDataIn('id', $deleted_array)
                        ->pluck('uuid_detail_trans_bank')
                        ->toArray();

                    // B. Hapus data di tabel all_trans berdasarkan uuid_detail tersebut
                    if (!empty($deletedUuids)) {
                        // Asumsi repo_all_trans juga memiliki fungsi wherenDataIn
                        $this->repo_all_trans->wherenDataIn('uuid_detail', $deletedUuids)->delete();
                    }
                    $this->repo_bank_d_trans->wherenDataIn('id', $deleted_array)->delete();
                }
            }


            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $request->user_login->name . ' save transaksi bank ' . $saveP->name_contact,
                $request->userAgent(),
                $request->ip()
            );

            // 3. Save Details (Create / Update)
            foreach ($request->account_id as $key => $accountId) {
                //$detailId = $request->id_detail[$key] ?? null;
                $detailId = !empty($request->id_detail[$key]) ? $request->id_detail[$key] : null;

                $detailData = [
                    'trans_bank_parent_id' => $saveP->id,
                    'account_id_coa' => $accountId,
                    'desc' => $request->desc[$key] ?? null,
                    'qty' => $request->qty[$key] ?? 0,
                    'unit_price' => $request->unit_price[$key] ?? 0,
                    'amount' => ($request->qty[$key] ?? 0) * ($request->unit_price[$key] ?? 0),
                    'paket_tracking_uuid' => $request->paket_tracking_uuid[$key] ?? null,
                    'divisi_travel_tracking_uuid' => $request->divisi_travel_tracking_uuid[$key] ?? null,
                    'item_code' => $request->item_code[$key] ?? null
                ];

                // FIX: Hanya generate UUID_DETAIL jika ini adalah baris baru (bukan edit)
                if (empty($detailId)) {
                    $detailData['uuid_detail_trans_bank'] = $this->service_global->generateUniqueString();
                }

                // Create atau Update Detail
                $save_d = $this->repo_bank_d_trans->CreateOrUpdate($detailData, $detailId);

                // 4. Manajemen Transaksi (Jika approve / action_save != 0)
                //if ($request->action_save != 0) {

                //cek coa
                $cek_create_trans = $this->repo_all_trans->whereData([//coa
                    // 'reference' => $request->reference,
                    // 'uuid_coa' => $accountId,
                    'uuid_detail' => $save_d->uuid_detail_trans_bank
                ])->first();


                if ($cek_create_trans) {
                    // FIX: Jika transaksi sudah ada, update nominal menggunakan data terbaru dari $save_d
                    $cek_create_trans->date_transaction = $request->date_h;
                    $cek_create_trans->uuid_coa = $accountId;
                    $cek_create_trans->reference = $request->reference;
                    $cek_create_trans->is_speend = $request->is_spend;
                    $cek_create_trans->nominal = $save_d->amount;
                    $cek_create_trans->base_nominal = $save_d->amount;
                    $cek_create_trans->nominal_currency = 1;
                    $cek_create_trans->code_curr = 'IDR';
                    $cek_create_trans->save();
                } else {
                    // FIX: uuid_detail harus disamakan dengan punya tabel detail ($save_d->uuid_detail), bukan di-generate ulang
                    $data_trans_create = [
                        'date_transaction' => $request->date_h,
                        'uuid_coa' => $accountId,
                        'reference' => $request->reference,
                        'is_speend' => $request->is_spend,
                        'nominal' => $save_d->amount,
                        'created_by' => $request->user_login->id, // Pastikan user_login dilampirkan via middleware
                        'uuid_detail' => $save_d->uuid_detail_trans_bank,
                        'code_curr' => 'IDR',
                        'nominal_currency' => 1,
                        'base_nominal' => $save_d->amount,
                        'trans_transfer_bank_id' => null
                    ];
                    $this->repo_all_trans->CreateOrUpdate($data_trans_create, null);
                }
                //}
            }

            // 5. Update Total Keseluruhan Parent
            $sumD = $this->repo_bank_d_trans->sumDataWhereDinamis(['trans_bank_parent_id' => $saveP->id], 'amount');
            $this->repo_bank_p_trans->CreateOrUpdate(['total' => $sumD], $saveP->id);


            //dd($request->is_spend);
            $send_money_bank = [
                'date_transaction' => $request->date_h,
                'uuid_bank' => $request->bank_id_xero,
                'reference_detail' => $request->reference,
                'id_parent_bank' => $saveP->id,
                'created_by' => $request->user_login->id,
                // reset kedua sisi, supaya aman jika tipe berubah / nilai berubah
                'nominal_spend' => 0,
                'total_base_spend' => 0,
                'nominal_receive' => 0,
                'total_base_receive' => 0,
            ];

            if ($request->is_spend == 1) {
                $send_money_bank['nominal_spend'] = $sumD;
                $send_money_bank['total_base_spend'] = $sumD;
            } else {
                $send_money_bank['nominal_receive'] = $sumD;
                $send_money_bank['total_base_receive'] = $sumD;
            }

            // cari baris bank milik parent ini, kalau ada → update, kalau tidak → create
            $existingBank = $this->repo_trans_all_bank
                ->whereData(['id_parent_bank' => $saveP->id])
                ->first();

            if (!$existingBank) {
                $send_money_bank['created_by'] = $request->user_login->id;
            }

            $this->repo_trans_all_bank->CreateOrUpdate(
                $send_money_bank,
                $existingBank ? $existingBank->id : null
            );
            // Hitung ulang seluruh saldo berdasarkan transaksi bank
            $receive = $this->repo_trans_all_bank
                ->sumDataWhereDinamis(
                    ['uuid_bank' => $request->bank_id_xero],
                    'nominal_receive'
                );
            $spend = $this->repo_trans_all_bank
                ->sumDataWhereDinamis(
                    ['uuid_bank' => $request->bank_id_xero],
                    'nominal_spend'
                );
            $save_nom_bank = [
                'bank_id' => $request->bank_id_xero,
                'nominal_in' => $receive,
                'nominal_out' => $spend,
                'final_nominal' => $receive - $spend,
            ];
            // Cari summary berdasarkan bank_id
            $this->repo_bank_summary->updateCreate($save_nom_bank);

            $logMessage = $request->user_login->name
                . ($isUpdate ? ' mengubah' : ' membuat')
                . ' transaksi bank ' . ($request->is_spend == 1 ? '(Spend Money)' : '(Receive Money)')
                . ' ' . $saveP->name_contact
                . ', reference ' . $saveP->reference
                . ', total ' . number_format($sumD, 2, ',', '.')
                . ', ' . count($request->account_id) . ' baris detail';

            $this->service_global->saveLogHistory(
                $request->user_login->id,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                null,
                $saveP->id
            );

            DB::commit();
            return $this->autoResponse($saveP);

        } catch (\Throwable $th) {
            DB::rollBack();
            // Memunculkan pesan error dengan lengkap sangat membantu saat debugging di network tab inspect element
            return $this->error($th->getMessage() . ' at line ' . $th->getLine(), 500);
        }
    }

    //used
    public function getDetailTransBank(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:transaction_bank_trans_p_s,id'
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors());
        }
        // dd(222);
        $data = $this->repo_bank_p_trans->WhereDataWith(['getDetail'], ['id' => $request->id])->first();
        return $this->autoResponse($data);
    }


    public function storeTranserBank(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'nullable|integer|exists:transaction_transfer_banks,id',
            'bank_id_from' => 'required|integer|exists:bank_xeros,id',
            'bank_id_to' => 'required|integer|exists:bank_xeros,id|different:bank_id_from',
            'date_trans' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'reference_transfer_bank' => 'nullable|string|max:255',
            'code_tracking_paket_from' => 'nullable|string',
            'code_tracking_divisi_from' => 'nullable|string',
            'code_tracking_paket_to' => 'nullable|string',
            'code_tracking_divisi_to' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors());
        }

        $bank_from = $this->repo->whereData(['id' => $request->bank_id_from])->first();
        $bank_to = $this->repo->whereData(['id' => $request->bank_id_to])->first();

        if ($bank_from->currency_code != $bank_to->currency_code) {
            return $this->error('transfer gagal, beda mata uang', 500);
        }

        DB::beginTransaction();
        try {
            $from = $request->bank_id_from;
            $to = $request->bank_id_to;
            $amount = $request->amount;
            $ref = $request->reference_transfer_bank ?? null;
            $uid = $request->user_login->id;

            // Saat edit: bank lama bisa berbeda dengan yang baru, simpan dulu untuk hitung ulang summary
            $affectedBanks = [$from, $to];
            if ($request->id) {
                $oldRows = $this->repo_trans_all_bank
                    ->whereData(['trans_transfer_bank_id' => $request->id])
                    ->pluck('uuid_bank')->toArray();
                $affectedBanks = array_unique(array_merge($affectedBanks, $oldRows));

                // hapus 3 baris lama, lalu dibuat ulang
                $this->repo_trans_all_bank
                    ->whereData(['trans_transfer_bank_id' => $request->id])
                    ->delete();
            }

            // 1. Parent transfer
            $data = $this->repo_transfer_bank->CreateOrUpdate($request->all(), $request->id);

            // 2. Baris history
            $this->repo_trans_all_bank->CreateOrUpdate([
                'nominal_transfer' => $amount,
                'uuid_bank' => $to,
                'reference_detail' => $ref,
                'date_transaction' => $request->date_trans,
                'trans_transfer_bank_id' => $data->id,
                'created_by' => $uid,
            ], null);

            // 3. Bank asal = SPEND
            $this->repo_trans_all_bank->CreateOrUpdate([
                'is_spend' => 1,
                'uuid_bank' => $from,
                'nominal_spend' => $amount,
                'total_base_spend' => $amount,
                'date_transaction' => $request->date_trans,
                'reference_detail' => $ref,
                'trans_transfer_bank_id' => $data->id,
                'created_by' => $uid,
            ], null);

            // 4. Bank tujuan = RECEIVE
            $this->repo_trans_all_bank->CreateOrUpdate([
                'is_spend' => 0,
                'uuid_bank' => $to,
                'nominal_receive' => $amount,
                'total_base_receive' => $amount,
                'date_transaction' => $request->date_trans,
                'reference_detail' => $ref,
                'trans_transfer_bank_id' => $data->id,
                'created_by' => $uid,
            ], null);

            // 5. Hitung ulang summary dari sum (aman untuk create, edit, dan baris summary yang belum ada)
            foreach ($affectedBanks as $bankId) {
                $receive = $this->repo_trans_all_bank
                    ->sumDataWhereDinamis(['uuid_bank' => $bankId], 'nominal_receive');
                $spend = $this->repo_trans_all_bank
                    ->sumDataWhereDinamis(['uuid_bank' => $bankId], 'nominal_spend');

                $this->repo_bank_summary->updateCreate([
                    'bank_id' => $bankId,
                    'nominal_in' => $receive,
                    'nominal_out' => $spend,
                    'final_nominal' => $receive - $spend,
                ]);
            }

            $logMessage = $request->user_login->name
                . ($request->id ? ' mengubah' : ' membuat')
                . ' transfer bank dari bank ID ' . $from . ' → bank ID ' . $to
                . ', nominal ' . number_format($amount, 2, ',', '.') . ' ' . $bank_from->currency_code
                . ($ref ? ', reference ' . $ref : '');

            $this->service_global->saveLogHistory(
                $uid,
                $logMessage,
                $request->userAgent(),
                $request->ip(),
                null,
                $data->id
            );

            DB::commit();
            return $this->autoResponse($data);

        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->error($th->getMessage() . ' at line ' . $th->getLine(), 500);
        }
    }



}
