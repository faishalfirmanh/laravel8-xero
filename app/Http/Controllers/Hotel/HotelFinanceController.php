<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\Hotel\HotelSupplier;
use App\Models\Hotel\HotelVendorPayment;
use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelRateOffer;
use App\Models\LogHistory;
use App\Services\Hotel\HotelReportService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class HotelFinanceController extends Controller
{
    use ApiResponse;

    protected $reportService;

    public function __construct(HotelReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Get vendor balance sheet recap (Charges, Payments, Remaining Debt in SAR)
     */
    public function vendorRecap(Request $request)
    {
        $supplierId = $request->get('supplier_id');
        $data = $this->reportService->getVendorFinancialRecap($supplierId ? (int)$supplierId : null);
        return $this->success($data, 'Rekapitulasi keuangan vendor hotel berhasil diambil');
    }

    /**
     * Get list of all suppliers for dropdown / tabs
     */
    public function suppliersList(Request $request)
    {
        $suppliers = HotelSupplier::select('id', 'supplier_code', 'name')
            ->orderBy('name', 'asc')
            ->get();
        return $this->success($suppliers, 'Daftar vendor muassasah berhasil diambil');
    }

    /**
     * List payment history
     */
    public function payments(Request $request)
    {
        $query = HotelVendorPayment::with(['supplier', 'allocation.group']);

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        $perPage = (int) $request->get('per_page', 25);
        $data = $query->orderBy('payment_date', 'desc')->paginate($perPage);
        return $this->success($data, 'Riwayat pembayaran vendor hotel berhasil diambil');
    }

    /**
     * Detail of single payment
     */
    public function showPayment($id)
    {
        $payment = HotelVendorPayment::with(['supplier', 'allocation.group', 'items', 'creator'])->find($id);
        if (!$payment) {
            return $this->error('Pembayaran tidak ditemukan', 404);
        }
        return $this->success($payment, 'Detail pembayaran vendor berhasil diambil');
    }

    /**
     * Store new payment (Cash Saudi or Bank Transfer in SAR)
     */
    public function storePayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'supplier_id'       => 'required|exists:hotel_suppliers,id',
            'allocation_id'     => 'nullable|exists:hotel_allocations,id',
            'payment_date'      => 'required|date',
            'payment_method'    => 'required|in:CASH_SAUDI,BANK_TRANSFER,XERO_SPEND_MONEY,OTHER',
            'amount_sar'        => 'required|numeric|min:0.01',
            'amount_idr'        => 'nullable|numeric|min:0',
            'exchange_rate'     => 'nullable|numeric|min:0',
            'payment_reference' => 'nullable|string|max:100',
            'invoice_number'    => 'nullable|string|max:100',
            'remarks'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal', 422, $validator->errors());
        }

        DB::beginTransaction();
        try {
            $data = $validator->validated();
            $data['created_by'] = auth()->id() ?: 1;

            $items = $request->get('items', []);
            if (!empty($items) && is_array($items)) {
                $sumItems = array_sum(array_column($items, 'amount_sar'));
                if ($sumItems > 0) {
                    $data['amount_sar'] = $sumItems;
                }
            }

            $payment = HotelVendorPayment::create($data);

            if (!empty($items) && is_array($items)) {
                foreach ($items as $it) {
                    if (!empty($it['amount_sar']) && (float)$it['amount_sar'] > 0) {
                        \App\Models\Hotel\HotelVendorPaymentItem::create([
                            'payment_id'         => $payment->id,
                            'allocation_id'      => $it['allocation_id'] ?? null,
                            'hotel_name'         => $it['hotel_name'] ?? 'Hotel',
                            'reservation_number' => $it['reservation_number'] ?? null,
                            'payment_type'       => $it['payment_type'] ?? 'Pelunasan',
                            'amount_sar'         => (float) $it['amount_sar'],
                            'notes'              => $it['notes'] ?? null,
                        ]);
                    }
                }
            }

            // Catat log audit penambahan pembayaran
            try {
                LogHistory::create([
                    'created_by' => $data['created_by'],
                    'user_id'    => $data['created_by'],
                    'ip_address' => $request->ip() ?: '127.0.0.1',
                    'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                    'action'     => "INPUT PEMBAYARAN KAS HOTEL #{$payment->id} (SAR " . number_format($payment->amount_sar, 2) . ", {$payment->payment_method})",
                ]);
            } catch (\Throwable $t) {}

            // Update allocation paid status if linked
            if (!empty($data['allocation_id'])) {
                $alloc = HotelAllocation::find($data['allocation_id']);
                if ($alloc) {
                    if ($data['payment_method'] === 'CASH_SAUDI') {
                        $alloc->paid_cash_saudi_sar += (float) $data['amount_sar'];
                    } else {
                        $alloc->paid_transfer_sar += (float) $data['amount_sar'];
                    }
                    $alloc->total_paid_sar = $alloc->paid_cash_saudi_sar + $alloc->paid_transfer_sar;
                    $alloc->remaining_due_sar = max(0, $alloc->total_charge_sar - $alloc->total_paid_sar);
                    $alloc->payment_status = $alloc->remaining_due_sar <= 0 ? 'PAID' : 'PARTIAL';
                    $alloc->save();
                }
            }

            DB::commit();
            return $this->success($payment->load(['supplier', 'allocation.group']), 'Pembayaran vendor hotel berhasil disimpan', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Gagal mencatat pembayaran: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update payment (Inline edit / Quick edit)
     */
    public function updatePayment(Request $request, $id)
    {
        $payment = HotelVendorPayment::find($id);
        if (!$payment) {
            return $this->error('Pembayaran tidak ditemukan', 404);
        }

        $oldMethod = $payment->payment_method;
        $payment->update($request->all());

        // Catat Audit Log
        try {
            LogHistory::create([
                'created_by' => auth()->id() ?: 1,
                'user_id'    => auth()->id() ?: 1,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                'action'     => "UPDATE PEMBAYARAN KAS HOTEL #{$id} (Metode: {$oldMethod} -> {$payment->payment_method}, SAR " . number_format($payment->amount_sar, 2) . ")",
            ]);
        } catch (\Throwable $t) {}

        return $this->success($payment->load(['supplier', 'allocation.group']), 'Pembayaran vendor berhasil diperbarui');
    }

    /**
     * Delete payment with MANDATORY DELETION REASON and AUDIT LOG
     */
    public function deletePayment(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:3',
        ], [
            'reason.required' => 'Alasan penghapusan wajib dicantumkan!',
            'reason.min'      => 'Alasan penghapusan minimal 3 karakter!',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first('reason'), 422, $validator->errors());
        }

        $payment = HotelVendorPayment::with(['supplier', 'allocation'])->find($id);
        if (!$payment) {
            return $this->error('Pembayaran tidak ditemukan', 404);
        }

        $reason = trim($request->reason);
        $supName = $payment->supplier ? $payment->supplier->name : "Vendor #{$payment->supplier_id}";
        $amountSar = number_format($payment->amount_sar, 2);
        $userId = auth()->id() ?: 1;

        DB::beginTransaction();
        try {
            // 1. Audit Log in log_histories
            try {
                LogHistory::create([
                    'created_by' => $userId,
                    'user_id'    => $userId,
                    'ip_address' => $request->ip() ?: '127.0.0.1',
                    'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                    'action'     => "DELETE PAYMENT #{$id} ({$supName}, SAR {$amountSar}, {$payment->payment_method}) - ALASAN: {$reason}",
                ]);
            } catch (\Throwable $t) {
                Log::warning("Gagal menulis log_histories: " . $t->getMessage());
            }

            // 2. Reverse allocation paid amounts if linked
            if ($payment->allocation) {
                $alloc = $payment->allocation;
                if ($payment->payment_method === 'CASH_SAUDI') {
                    $alloc->paid_cash_saudi_sar = max(0, $alloc->paid_cash_saudi_sar - (float) $payment->amount_sar);
                } else {
                    $alloc->paid_transfer_sar = max(0, $alloc->paid_transfer_sar - (float) $payment->amount_sar);
                }
                $alloc->total_paid_sar = $alloc->paid_cash_saudi_sar + $alloc->paid_transfer_sar;
                $alloc->remaining_due_sar = max(0, $alloc->total_charge_sar - $alloc->total_paid_sar);
                $alloc->payment_status = $alloc->remaining_due_sar <= 0 ? 'PAID' : ($alloc->total_paid_sar > 0 ? 'PARTIAL' : 'UNPAID');
                $alloc->save();
            }

            $payment->delete();

            DB::commit();
            return $this->success(null, 'Pembayaran vendor berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Gagal menghapus pembayaran: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Rate offers (Kontrak Harga Musiman)
     */
    public function rateOffers(Request $request)
    {
        $query = HotelRateOffer::with(['hotel', 'supplier']);
        if ($request->filled('city')) {
            $query->where('city', strtoupper($request->city));
        }
        $data = $query->orderBy('valid_from', 'desc')->paginate($request->get('per_page', 25));
        return $this->success($data, 'Daftar penawaran harga hotel berhasil diambil');
    }

    public function storeRateOffer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'hotel_name'     => 'required|string|max:150',
            'city'           => 'required|in:MADINAH,MAKKAH,JEDDAH',
            'season_period'  => 'required|string|max:100',
            'rate_dbl_sar'   => 'nullable|numeric|min:0',
            'rate_trpl_sar'  => 'nullable|numeric|min:0',
            'rate_quad_sar'  => 'nullable|numeric|min:0',
            'rate_quint_sar' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal', 422, $validator->errors());
        }

        $offer = HotelRateOffer::create($validator->validated());
        return $this->success($offer, 'Penawaran harga hotel berhasil disimpan', 201);
    }

    /**
     * Audit Trail: Riwayat semua aktivitas perubahan data (Email #304)
     */
    public function auditLogs(Request $request)
    {
        $query = LogHistory::with('creator')
            ->where(function ($q) {
                $q->where('action', 'like', '%HOTEL%')
                  ->orWhere('action', 'like', '%PAYMENT%')
                  ->orWhere('action', 'like', '%ALOKASI%')
                  ->orWhere('action', 'like', '%KAS%')
                  ->orWhere('action', 'like', '%ROMBONGAN%');
            });

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('action', 'like', "%{$s}%")
                  ->orWhereHas('creator', function ($cq) use ($s) {
                      $cq->where('name', 'like', "%{$s}%")
                         ->orWhere('email', 'like', "%{$s}%");
                  });
            });
        }

        $perPage = (int) $request->get('per_page', 25);
        $logs = $query->orderBy('id', 'desc')->paginate($perPage);

        return $this->success($logs, 'Riwayat aktivitas audit berhasil diambil');
    }
}
