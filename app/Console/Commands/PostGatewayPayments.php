<?php

namespace App\Console\Commands;

use App\Http\Controllers\Transaction\Sales\InvXeroController;
use App\Models\User; // SESUAIKAN bila model user kasir berbeda
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PostGatewayPayments extends Command
{
    protected $signature = 'payment:post {--bank= : id di bank_xeros} {--user= : id user pencatat}';

    protected $description = 'Catat pembayaran PAID dari payment_invoices ke invoice keuangan';

    public function handle()
    {
        $user = User::findOrFail($this->option('user'));
        $bankId = (int) $this->option('bank');

        if (!DB::table('bank_xeros')->where('id', $bankId)->exists()) {
            $this->error('Bank tidak ditemukan.');
            return 1;
        }

        $payments = DB::table('payment_invoices as p')
            ->where('p.status', 'PAID')
            ->whereNull('p.posted_at')
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('invoices_all_from_xeros as i')
                    ->whereColumn('i.invoice_number', 'p.order_id');
            })
            ->orderBy('p.id')->limit(50)->get(['p.id', 'p.order_id']);

        $controller = app(InvXeroController::class);

        foreach ($payments as $row) {
            try {
                $ids = DB::table('invoices_all_from_xeros')->where('invoice_number', $row->order_id)->pluck('id');
                if ($ids->count() !== 1) {
                    throw new RuntimeException('Nomor invoice ganda: ' . $row->order_id);
                }

                DB::transaction(function () use ($controller, $row, $ids, $user, $bankId) {
                    // kunci baris supaya tidak tercatat dua kali
                    $pay = DB::table('payment_invoices')->where('id', $row->id)->lockForUpdate()->first();
                    if (!$pay || $pay->status !== 'PAID' || $pay->posted_at) {
                        return;
                    }

                    $controller->storePaymentGateway(
                        (int) $ids->first(),
                        $bankId,
                        (int) $pay->amount,
                        'PG ' . $pay->invoice_id . ' ' . $pay->payment_id,
                        substr($pay->paid_at, 0, 10),
                        $user
                    );

                    DB::table('payment_invoices')->where('id', $pay->id)->update(['posted_at' => now()]);
                });

                $this->info('OK ' . $row->order_id);
            } catch (\Throwable $e) {
                Log::error('payment:post gagal', ['id' => $row->id, 'error' => $e->getMessage()]);
                $this->error($row->order_id . ': ' . $e->getMessage());
            }
        }

        return 0;
    }
}