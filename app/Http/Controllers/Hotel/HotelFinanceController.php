<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\Hotel\HotelSupplier;
use App\Models\Hotel\HotelVendorPayment;
use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelRateOffer;
use App\Services\Hotel\HotelReportService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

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

        $data = $query->orderBy('payment_date', 'desc')->paginate($request->get('per_page', 25));
        return $this->success($data, 'Riwayat pembayaran vendor hotel berhasil diambil');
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
            $data['created_by'] = auth()->id();

            $payment = HotelVendorPayment::create($data);

            // Update allocation paid status if linked
            if (!empty($data['allocation_id'])) {
                $alloc = HotelAllocation::find($data['allocation_id']);
                if ($alloc) {
                    if ($data['payment_method'] === 'CASH_SAUDI') {
                        $alloc->paid_cash_saudi_sar += $data['amount_sar'];
                    } else {
                        $alloc->paid_transfer_sar += $data['amount_sar'];
                    }
                    $alloc->total_paid_sar = $alloc->paid_cash_saudi_sar + $alloc->paid_transfer_sar;
                    $alloc->remaining_due_sar = max(0, $alloc->total_charge_sar - $alloc->total_paid_sar);
                    $alloc->payment_status = $alloc->remaining_due_sar <= 0 ? 'PAID' : 'PARTIAL';
                    $alloc->save();
                }
            }

            DB::commit();
            return $this->success($payment, 'Pembayaran vendor hotel berhasil disimpan', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Gagal mencatat pembayaran: ' . $e->getMessage(), 500);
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
}
