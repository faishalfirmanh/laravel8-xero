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
use Illuminate\Support\Facades\Schema;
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
     * Get list of all active suppliers for dropdown / tabs
     */
    public function suppliersList(Request $request)
    {
        $suppliers = HotelSupplier::select('id', 'supplier_code', 'name', 'contact_person', 'phone', 'bank_account_sar', 'notes', 'is_active')
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();
        return $this->success($suppliers, 'Daftar vendor muassasah berhasil diambil');
    }

    /**
     * Tambah Syarikah / Vendor Baru secara manual (Email #367)
     */
    public function storeSupplier(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'             => 'required|string|min:2|max:150',
            'contact_person'   => 'nullable|string|max:100',
            'phone'            => 'nullable|string|max:50',
            'bank_account_sar' => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:500',
        ], [
            'name.required' => 'Nama syarikah / vendor wajib diisi.',
            'name.min'      => 'Nama syarikah minimal 2 karakter.',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first(), 422, $validator->errors());
        }

        $cleanName = strtoupper(preg_replace('/\s+/', ' ', trim((string) $request->input('name'))));
        $existing = HotelSupplier::whereRaw('UPPER(TRIM(name)) = ?', [$cleanName])->first();

        if ($existing) {
            if ($existing->is_active) {
                return $this->error("Syarikah \"{$existing->name}\" sudah terdaftar di sistem.", 422, [
                    'existing_supplier' => $existing,
                ]);
            }
            $existing->update([
                'is_active'        => true,
                'contact_person'   => $request->filled('contact_person') ? trim((string) $request->contact_person) : $existing->contact_person,
                'phone'            => $request->filled('phone') ? trim((string) $request->phone) : $existing->phone,
                'bank_account_sar' => $request->filled('bank_account_sar') ? trim((string) $request->bank_account_sar) : $existing->bank_account_sar,
                'notes'            => $request->filled('notes') ? trim((string) $request->notes) : $existing->notes,
            ]);
            try {
                LogHistory::create([
                    'created_by' => auth()->id() ?: 1,
                    'user_id'    => auth()->id() ?: 1,
                    'ip_address' => $request->ip() ?: '127.0.0.1',
                    'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                    'action'     => "AKTIFKAN KEMBALI SYARIKAH #{$existing->id} ({$existing->name})",
                ]);
            } catch (\Throwable $t) {}
            return $this->success($existing, "Syarikah \"{$existing->name}\" berhasil diaktifkan kembali.", 200);
        }

        $baseCode = trim(preg_replace('/[^A-Z0-9]+/', '_', $cleanName), '_');
        if ($baseCode === '') $baseCode = 'SYARIKAH';
        $baseCode = substr($baseCode, 0, 42);
        $code = $baseCode;
        $suffix = 2;
        while (HotelSupplier::where('supplier_code', $code)->exists()) {
            $code = substr($baseCode, 0, 42) . '_' . $suffix;
            $suffix++;
        }

        $supplier = HotelSupplier::create([
            'supplier_code'    => $code,
            'name'             => $cleanName,
            'contact_person'   => $request->filled('contact_person') ? trim((string) $request->contact_person) : null,
            'phone'            => $request->filled('phone') ? trim((string) $request->phone) : null,
            'bank_account_sar' => $request->filled('bank_account_sar') ? trim((string) $request->bank_account_sar) : null,
            'notes'            => $request->filled('notes') ? trim((string) $request->notes) : null,
            'is_active'        => true,
        ]);

        try {
            LogHistory::create([
                'created_by' => auth()->id() ?: 1,
                'user_id'    => auth()->id() ?: 1,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                'action'     => "TAMBAH SYARIKAH BARU #{$supplier->id} ({$supplier->name})",
            ]);
        } catch (\Throwable $t) {}

        return $this->success($supplier, "Syarikah \"{$supplier->name}\" berhasil ditambahkan.", 201);
    }

    public function updateSupplier(Request $request, $id)
    {
        $supplier = HotelSupplier::find($id);
        if (!$supplier) return $this->error('Syarikah tidak ditemukan', 404);
        $validator = Validator::make($request->all(), [
            'name'             => 'sometimes|required|string|min:2|max:150',
            'contact_person'   => 'nullable|string|max:100',
            'phone'            => 'nullable|string|max:50',
            'bank_account_sar' => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) return $this->error('Validasi gagal: ' . $validator->errors()->first(), 422, $validator->errors());
        $data = $validator->validated();
        if (isset($data['name'])) {
            $cleanName = strtoupper(preg_replace('/\s+/', ' ', trim((string) $data['name'])));
            if (HotelSupplier::whereRaw('UPPER(TRIM(name)) = ?', [$cleanName])->where('id', '!=', $id)->exists()) {
                return $this->error("Nama syarikah \"{$cleanName}\" sudah digunakan.", 422);
            }
            $data['name'] = $cleanName;
        }
        $supplier->update($data);
        try {
            LogHistory::create([
                'created_by' => auth()->id() ?: 1,
                'user_id'    => auth()->id() ?: 1,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                'action'     => "UPDATE SYARIKAH #{$supplier->id} ({$supplier->name})",
            ]);
        } catch (\Throwable $t) {}
        return $this->success($supplier, 'Data syarikah berhasil diperbarui.');
    }

    public function deleteSupplier(Request $request, $id)
    {
        $supplier = HotelSupplier::find($id);
        if (!$supplier) return $this->error('Syarikah tidak ditemukan', 404);
        if ($supplier->allocations()->exists() || $supplier->payments()->exists()) {
            return $this->error('Syarikah tidak dapat dihapus karena masih memiliki data alokasi atau pembayaran terkait.', 422);
        }
        $name = $supplier->name;
        $supplier->delete();
        try {
            LogHistory::create([
                'created_by' => auth()->id() ?: 1,
                'user_id'    => auth()->id() ?: 1,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                'action'     => "HAPUS SYARIKAH #{$id} ({$name})",
            ]);
        } catch (\Throwable $t) {}
        return $this->success(null, "Syarikah \"{$name}\" berhasil dihapus.");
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
     * Report Pembayaran Cash Saudi (Email #348)
     * Menampilkan daftar pembayaran CASH_SAUDI beserta ringkasan agregat
     */
    public function cashSaudiReport(Request $request)
    {
        $baseQuery = HotelVendorPayment::with(['supplier', 'allocation.group', 'items', 'creator'])
            ->where('payment_method', 'CASH_SAUDI');

        if ($request->filled('supplier_id')) {
            $baseQuery->where('supplier_id', $request->supplier_id);
        }

        $dateCol = $request->get('date_field') === 'note_date' ? 'note_date' : 'payment_date';
        if ($request->filled('date_from')) {
            $baseQuery->whereDate($dateCol, '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $baseQuery->whereDate($dateCol, '<=', $request->date_to);
        }

        $hasProofFilesCol = Schema::hasColumn('hotel_vendor_payments', 'proof_files');

        if ($request->filled('receipt_status')) {
            if ($request->receipt_status === 'WITH_RECEIPT') {
                $baseQuery->where(function ($q) use ($hasProofFilesCol) {
                    $q->where(function ($sq) {
                        $sq->whereNotNull('proof_file')->where('proof_file', '!=', '');
                    });
                    if ($hasProofFilesCol) {
                        $q->orWhere(function ($sq) {
                            $sq->whereNotNull('proof_files')
                               ->where('proof_files', '!=', '')
                               ->where('proof_files', '!=', '[]')
                               ->where('proof_files', '!=', 'null');
                        });
                    }
                });
            } elseif ($request->receipt_status === 'WITHOUT_RECEIPT') {
                $baseQuery->where(function ($q) {
                    $q->whereNull('proof_file')->orWhere('proof_file', '');
                });
                if ($hasProofFilesCol) {
                    $baseQuery->where(function ($q) {
                        $q->whereNull('proof_files')
                          ->orWhere('proof_files', '')
                          ->orWhere('proof_files', '[]')
                          ->orWhere('proof_files', 'null');
                    });
                }
            }
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $baseQuery->where(function ($q) use ($s) {
                $q->where('paid_by', 'like', "%{$s}%")
                  ->orWhere('received_by', 'like', "%{$s}%")
                  ->orWhere('payment_reference', 'like', "%{$s}%")
                  ->orWhere('invoice_number', 'like', "%{$s}%")
                  ->orWhere('remarks', 'like', "%{$s}%")
                  ->orWhereHas('supplier', function ($sq) use ($s) {
                      $sq->where('name', 'like', "%{$s}%");
                  });
            });
        }

        $summaryQuery = clone $baseQuery;
        $totalTransactions = (clone $summaryQuery)->count();
        $totalAmountSar = (float) ((clone $summaryQuery)->sum('amount_sar') ?: 0);
        $withReceipt = (clone $summaryQuery)->where(function ($q) use ($hasProofFilesCol) {
            $q->where(function ($sq) {
                $sq->whereNotNull('proof_file')->where('proof_file', '!=', '');
            });
            if ($hasProofFilesCol) {
                $q->orWhere(function ($sq) {
                    $sq->whereNotNull('proof_files')
                       ->where('proof_files', '!=', '')
                       ->where('proof_files', '!=', '[]')
                       ->where('proof_files', '!=', 'null');
                });
            }
        })->count();
        $withoutReceipt = max(0, $totalTransactions - $withReceipt);

        $perPage = min(200, max(1, (int) $request->get('per_page', 25)));
        $payments = $baseQuery
            ->orderBy('payment_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return $this->success([
            'summary' => [
                'total_transactions'    => $totalTransactions,
                'total_amount_sar'      => round($totalAmountSar, 2),
                'with_receipt_count'    => $withReceipt,
                'without_receipt_count' => $withoutReceipt,
            ],
            'payments' => $payments,
        ], 'Report pembayaran Cash Saudi berhasil diambil');
    }

    /**
     * Helper hapus 1 file kwitansi dari public/uploads/hotel_receipts
     */
    protected function deleteReceiptFileFromDisk(?string $path): void
    {
        $path = trim((string) $path);
        if ($path !== '' && strpos($path, 'uploads/hotel_receipts/') === 0 && strpos($path, '..') === false) {
            $full = public_path($path);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }

    /**
     * Helper simpan 1 file kwitansi ke public/uploads/hotel_receipts
     */
    protected function storeUploadedReceiptFile($file): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }
        $uploadDir = public_path('uploads/hotel_receipts');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'jpg';
        $filename = 'kwitansi_' . date('Ymd_His') . '_' . substr(md5(uniqid((string) mt_rand(), true)), 0, 8) . '.' . $safeExt;
        $file->move($uploadDir, $filename);
        return 'uploads/hotel_receipts/' . $filename;
    }

    /**
     * Helper unggah multi-kwitansi (Email #364): mendukung proof_files[] dan proof_file tunggal,
     * penambahan file baru tanpa menimpa file lama, serta penghapusan selektif per-file.
     */
    protected function handleMultipleReceiptUploads(
        Request $request,
        array $existingPaths = [],
        array $removePaths = [],
        bool $clearAll = false
    ): array {
        $paths = array_values(array_unique(array_filter(array_map(function ($p) {
            return trim((string) $p);
        }, $existingPaths))));

        if ($clearAll) {
            foreach ($paths as $old) {
                $this->deleteReceiptFileFromDisk($old);
            }
            $paths = [];
        } elseif (!empty($removePaths)) {
            $toRemove = array_values(array_unique(array_filter(array_map(function ($p) {
                return ltrim(trim((string) $p), '/');
            }, $removePaths))));
            $kept = [];
            foreach ($paths as $old) {
                $normOld = ltrim($old, '/');
                if (in_array($normOld, $toRemove, true)) {
                    $this->deleteReceiptFileFromDisk($old);
                } else {
                    $kept[] = $old;
                }
            }
            $paths = $kept;
        }

        $uploadedFiles = [];
        if ($request->hasFile('proof_files')) {
            $raw = $request->file('proof_files');
            if (is_array($raw)) {
                foreach ($raw as $f) {
                    if ($f) $uploadedFiles[] = $f;
                }
            } elseif ($raw) {
                $uploadedFiles[] = $raw;
            }
        }
        if ($request->hasFile('proof_file')) {
            $rawSingle = $request->file('proof_file');
            if (is_array($rawSingle)) {
                foreach ($rawSingle as $f) {
                    if ($f) $uploadedFiles[] = $f;
                }
            } elseif ($rawSingle) {
                $uploadedFiles[] = $rawSingle;
            }
        }

        foreach ($uploadedFiles as $file) {
            if (count($paths) >= 20) {
                break;
            }
            $stored = $this->storeUploadedReceiptFile($file);
            if ($stored !== null && !in_array($stored, $paths, true)) {
                $paths[] = $stored;
            }
        }

        return $paths;
    }

    /**
     * Store new payment (Cash Saudi or Bank Transfer in SAR)
     */
    public function storePayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'supplier_id'       => 'required|exists:hotel_suppliers,id',
            'allocation_id'     => 'nullable|exists:hotel_allocations,id',
            'note_date'         => 'nullable|date',
            'payment_date'      => 'required|date',
            'payment_method'    => 'required|in:CASH_SAUDI,BANK_TRANSFER,XERO_SPEND_MONEY,OTHER',
            'amount_sar'        => 'required|numeric|min:0.01',
            'amount_idr'        => 'nullable|numeric|min:0',
            'exchange_rate'     => 'nullable|numeric|min:0',
            'payment_reference' => 'nullable|string|max:100',
            'paid_by'           => 'nullable|string|max:150',
            'received_by'       => 'nullable|string|max:150',
            'invoice_number'    => 'nullable|string|max:100',
            'proof_file'        => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp,jfif,pdf|max:10240',
            'proof_files'       => 'nullable|array|max:20',
            'proof_files.*'     => 'file|mimes:jpg,jpeg,png,webp,gif,bmp,jfif,pdf|max:10240',
            'remarks'           => 'nullable|string',
        ], [
            'proof_files.max'     => 'Maksimal 20 file kwitansi per transaksi.',
            'proof_files.*.mimes' => 'Format kwitansi harus JPG, PNG, WEBP, GIF, BMP, atau PDF.',
            'proof_files.*.max'   => 'Ukuran tiap file kwitansi maksimal 10 MB.',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first(), 422, $validator->errors());
        }

        DB::beginTransaction();
        try {
            $data = $validator->validated();
            unset($data['proof_file'], $data['proof_files']);
            $data['created_by'] = auth()->id() ?: 1;

            $uploadedPaths = $this->handleMultipleReceiptUploads($request, [], [], false);
            if (!empty($uploadedPaths)) {
                $data['proof_file'] = $uploadedPaths[0];
                if (Schema::hasColumn('hotel_vendor_payments', 'proof_files')) {
                    $data['proof_files'] = $uploadedPaths;
                }
            }

            $items = $request->get('items', []);
            if (is_string($items)) {
                $decoded = json_decode($items, true);
                $items = is_array($decoded) ? $decoded : [];
            }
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
     * Update payment (Inline edit / Full edit termasuk upload kwitansi Cash Saudi)
     */
    public function updatePayment(Request $request, $id)
    {
        $payment = HotelVendorPayment::find($id);
        if (!$payment) {
            return $this->error('Pembayaran tidak ditemukan', 404);
        }

        $validator = Validator::make($request->all(), [
            'supplier_id'       => 'sometimes|required|exists:hotel_suppliers,id',
            'note_date'         => 'nullable|date',
            'payment_date'      => 'sometimes|required|date',
            'payment_method'    => 'sometimes|required|in:CASH_SAUDI,BANK_TRANSFER,XERO_SPEND_MONEY,OTHER',
            'amount_sar'        => 'sometimes|required|numeric|min:0.01',
            'payment_reference' => 'nullable|string|max:100',
            'paid_by'           => 'nullable|string|max:150',
            'received_by'       => 'nullable|string|max:150',
            'invoice_number'    => 'nullable|string|max:100',
            'proof_file'        => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp,jfif,pdf|max:10240',
            'proof_files'       => 'nullable|array|max:20',
            'proof_files.*'     => 'file|mimes:jpg,jpeg,png,webp,gif,bmp,jfif,pdf|max:10240',
            'remarks'           => 'nullable|string',
        ], [
            'proof_files.max'     => 'Maksimal 20 file kwitansi per transaksi.',
            'proof_files.*.mimes' => 'Format kwitansi harus JPG, PNG, WEBP, GIF, BMP, atau PDF.',
            'proof_files.*.max'   => 'Ukuran tiap file kwitansi maksimal 10 MB.',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first(), 422, $validator->errors());
        }

        $oldMethod = $payment->payment_method;
        $updateData = $validator->validated();
        unset($updateData['proof_file'], $updateData['proof_files']);

        $removePaths = $request->input('remove_proof_paths', []);
        if (is_string($removePaths)) {
            $decodedRemove = json_decode($removePaths, true);
            $removePaths = is_array($decodedRemove) ? $decodedRemove : [];
        }
        if (!is_array($removePaths)) {
            $removePaths = [];
        }

        $clearAll = $request->boolean('remove_proof_file');
        $hasReceiptMutation = $clearAll
            || !empty($removePaths)
            || $request->hasFile('proof_file')
            || $request->hasFile('proof_files');

        if ($hasReceiptMutation) {
            $existingPaths = $payment->getNormalizedProofPaths();
            $finalPaths = $this->handleMultipleReceiptUploads($request, $existingPaths, $removePaths, $clearAll);
            $updateData['proof_file'] = $finalPaths[0] ?? null;
            if (Schema::hasColumn('hotel_vendor_payments', 'proof_files')) {
                $updateData['proof_files'] = !empty($finalPaths) ? $finalPaths : null;
            }
        }

        $payment->update($updateData);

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

        return $this->success($payment->load(['supplier', 'allocation.group', 'items']), 'Pembayaran vendor berhasil diperbarui');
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

            $receiptPathsToDelete = $payment->getNormalizedProofPaths();
            $payment->delete();

            DB::commit();

            foreach ($receiptPathsToDelete as $rp) {
                $this->deleteReceiptFileFromDisk($rp);
            }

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
     * Audit Trail: Riwayat semua aktivitas perubahan data modul Hotel (Email #304)
     */
    public function auditLogs(Request $request)
    {
        $query = LogHistory::with('creator')
            ->whereNull('salles_inv_id')
            ->whereNull('bills_id')
            ->where(function ($q) {
                $q->where('action', 'like', '%ALOKASI HOTEL%')
                  ->orWhere('action', 'like', '%PEMBAYARAN KAS HOTEL%')
                  ->orWhere('action', 'like', '%DELETE PAYMENT%')
                  ->orWhere('action', 'like', '%HAPUS GRUP%')
                  ->orWhere('action', 'like', '%HAPUS SEMUA GRUP%')
                  ->orWhere('action', 'like', '%UPDATE GRUP%')
                  ->orWhere('action', 'like', '%TAMBAH GRUP%')
                  ->orWhere('action', 'like', '%ROMBONGAN%')
                  ->orWhere('action', 'like', '%CASH SAUDI%')
                  ->orWhere('action', 'like', '%SYARIKAH%')
                  ->orWhere('action', 'like', '%HOTEL_%');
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
