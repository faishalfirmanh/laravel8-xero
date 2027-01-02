<?php

namespace App\Console\Commands;

use App\Services\Gateway\GatewayClient;
use App\Services\Gateway\GatewayService;
use App\Services\Gateway\SeatPaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GatewayCommand extends Command
{
    protected $signature = 'gateway {action : ping|va|seat|retry|cancel|check} {target? : nomor invoice, id booking, atau invoice_id}
        {--channel=BCA} {--amount=0}';

    protected $description = 'Perintah sambungan server pembayaran';

    public function handle(GatewayClient $client, GatewayService $service)
    {
        $action = $this->argument('action');
        $target = (string) $this->argument('target');

        try {
            if ($action === 'ping') {
                $res = $client->send('GET', '/v1/transactions?date=' . $service->now()->toDateString());
                $this->line($res->status() . ' ' . $res->body());
            } elseif ($action === 'va' || $action === 'seat' || $action === 'retry') {
                $row = $action === 'va'
                    ? $service->createVa($target, strtoupper($this->option('channel')), (int) $this->option('amount'))
                    : ($action === 'seat'
                        ? app(SeatPaymentService::class)->createVa((int) $target, strtoupper($this->option('channel')))
                        : $service->submit($target));
                $va = json_decode($row->payment, true);
                $this->table(['invoice_id', 'VA', 'Dibayar jamaah', 'Batas'], [
                    [$row->invoice_id, $va['va_number'] ?? '-', $row->total_amount, $row->expires_at],
                ]);
            } elseif ($action === 'cancel') {
                $this->info($service->cancel($target));
            } elseif ($action === 'check') {
                $belum = app(SeatPaymentService::class)->belumDiterapkan();
                $ids = DB::table('payment_invoices')->where('status', 'PENDING')->whereNull('closed_at')
                    ->whereNotNull('total_amount')
                    ->where('expires_at', '>', $service->now()->subMinutes(10))->pluck('invoice_id')
                    ->merge($belum);
                foreach ($ids as $id) {
                    try {
                        $this->line($id . ' ' . $service->sync($id));
                    } catch (\Throwable $e) {
                        report($e);
                        $this->error($id . ' ' . $e->getMessage());
                    }
                }
                // P11 opsi B: booking REVIEW yang uangnya sudah PAID naik ke LUNAS bila kursi bebas.
                // sync() tidak memposting ulang yang sudah PAID, jadi kursi disapu lewat apply().
                foreach ($belum as $id) {
                    try {
                        app(SeatPaymentService::class)->apply($id);
                    } catch (\Throwable $e) {
                        report($e);
                        $this->error($id . ' kursi: ' . $e->getMessage());
                    }
                }
            } else {
                $this->error('Aksi tidak dikenal');
                return 1;
            }
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }

        return 0;
    }
}