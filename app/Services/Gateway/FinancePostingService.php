<?php

namespace App\Services\Gateway;

use App\Http\Controllers\Transaction\Sales\InvXeroController;
use App\Models\GoHalal\PaketUmroh;
use App\Models\Transaction\TransactionAllCoa;
use App\Models\Transaction\TransactionNominalBankAccount;
use App\Models\User;
use App\Services\Paket\KursiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class FinancePostingService
{
    public function posting(int $paymentTransactionId): void
    {
        DB::transaction(function () use ($paymentTransactionId) {
            $pt = DB::table('payment_transactions')->where('id', $paymentTransactionId)->lockForUpdate()->first();
            if (!$pt) {
                throw new RuntimeException('Payment transaction tidak ditemukan');
            }
            if ($pt->posted_at) {
                return;
            }
            if ($pt->status !== 'PAID') {
                return;
            }

            $pi = DB::table('payment_invoices')->where('invoice_id', $pt->invoice_id)->first();
            if (!$pi) {
                throw new RuntimeException('Invoice pembayaran tidak ditemukan');
            }

            $purpose = $pi->purpose;
            $orderId = $pi->order_id;
            $bookingId = null;
            $invoiceId = null;
            $itemId = null;
            $packageInvoiceId = null;

            if ($purpose === 'SEAT_LOCK' && strpos($orderId, 'BOOK-') === 0) {
                $bookingId = (int) substr($orderId, 5);
                $booking = DB::table('paket_umroh_jamaahs')->where('id', $bookingId)->first();
                if (!$booking) {
                    throw new RuntimeException('Booking tidak ditemukan');
                }
                $invoice = app(InvoicePaketService::class)->buatUntukBooking($bookingId);
                $invoiceId = $invoice->id;
                $packageInvoiceId = $invoice->id;
                $paket = PaketUmroh::findOrFail($booking->paket_umroh_id);
                $itemId = $paket->items_paket_id;
            } else {
                $invoice = DB::table('invoices_all_from_xeros')->where('invoice_number', $orderId)->first();
                if (!$invoice) {
                    throw new RuntimeException('Invoice tidak ditemukan untuk order_id ' . $orderId);
                }
                $invoiceId = $invoice->id;
            }

            $bankId = config('gateway.bank_akun.' . $pi->channel);
            if (is_null($bankId)) {
                throw new RuntimeException('Bank tidak ditemukan untuk channel ' . $pi->channel);
            }

            if (empty($pt->paid_at)) {
                throw new RuntimeException('paid_at belum tersedia');
            }
            $tanggal = Carbon::parse($pt->paid_at)->setTimezone('Asia/Jakarta')->toDateString();
            $user = User::findOrFail(config('gateway.user_sistem_id'));

            $reference = "PG {$invoiceId} {$pt->payment_id}";
            $saveBank = app(InvXeroController::class)->storePaymentGateway(
                $invoiceId,
                $bankId,
                (int) $pt->amount,
                $reference,
                $tanggal,
                $user,
                $itemId
            );

            if (config('gateway.fee.ditanggung_jamaah') !== true) {
                throw new RuntimeException('Mode ditanggung travel belum didukung');
            }
            $fee = (int) $pt->fee;
            if ($fee > 0) {
                $bankRow = new TransactionNominalBankAccount();
                $bankRow->forceFill([
                    'uuid_bank' => $bankId,
                    'nominal_receive' => $fee,
                    'total_base_receive' => $fee,
                    'nominal_currency' => 1,
                    'nominal_spend' => 0,
                    'nominal_transfer' => 0,
                    'id_parent_invoice' => null,
                    'date_transaction' => $tanggal,
                    'reference_detail' => "FEE PG {$pt->payment_id}",
                    'created_by' => $user->id,
                    'payment_uuid' => (string) Str::uuid(),
                ])->save();

                $jurnal = new TransactionAllCoa();
                $jurnal->forceFill([
                    'uuid_coa' => config('gateway.fee.coa_pendapatan'),
                    'nominal' => $fee,
                    'is_speend' => 0,
                    'uuid_detail' => (string) Str::uuid(),
                    'code_curr' => 'IDR',
                    'nominal_currency' => 1,
                    'base_nominal' => $fee,
                    'reference' => $reference,
                    'date_transaction' => $tanggal,
                    'created_by' => $user->id,
                ])->save();
            }

            if ($purpose === 'SEAT_LOCK' && $bookingId !== null) {
                $kursiStatus = app(KursiService::class)->tandaiLunas($bookingId);
                if ($kursiStatus === 'REVIEW') {
                    Log::warning('gateway: uang masuk tetapi kursi penuh', ['booking' => $bookingId, 'payment_transaction' => $pt->id]);
                }
            }

            DB::table('payment_transactions')->where('id', $pt->id)->update([
                'posted_at' => now(),
                'finance_payment_id' => $saveBank->id,
                'invoice_paket_id' => $packageInvoiceId,
                'booking_id' => $bookingId,
                'purpose' => $pi->purpose,
                'channel' => $pi->channel,
                'bank_id' => $bankId,
                'fee_mode' => 'JAMAAH',
            ]);
        });
    }
}
