<?php

namespace App\Services\Gateway;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class GatewayService
{
    private $client;

    public function __construct(GatewayClient $client)
    {
        $this->client = $client;
    }

    public function createVa(string $invoiceNumber, string $channel, int $amount = 0)
    {
        if (is_null(config('gateway.bank_akun.' . $channel))) {
            throw new RuntimeException('Bank belum dibuka: ' . $channel);
        }

        $lock = 'pay:' . sha1($invoiceNumber);
        if (!DB::selectOne('SELECT GET_LOCK(?, 5) AS ok', [$lock])->ok) {
            throw new RuntimeException('Invoice sedang diproses, ulangi');
        }

        try {
            $rows = DB::table('invoices_all_from_xeros')->where('invoice_number', $invoiceNumber)->get();
            if ($rows->count() !== 1) {
                throw new RuntimeException('Invoice tidak ditemukan atau nomornya ganda');
            }
            $inv = $rows->first();
            if ($inv->status !== 'AUTHORISED' || $inv->code_curr !== 'IDR') {
                throw new RuntimeException('Invoice tidak bisa ditagih (status atau mata uang)');
            }

            $reserved = (int) DB::table('payment_invoices')->where('order_id', $invoiceNumber)
                ->where(function ($q) {
                    $q->where(function ($p) {
                        $p->where('status', 'PENDING')->whereNull('closed_at')->where('expires_at', '>', $this->now());
                    })->orWhere(function ($p) {
                        $p->where('status', 'PAID')->whereNull('posted_at');
                    });
                })->sum('amount');

            $left = (int) floor($inv->less_nominal) - $reserved;
            $amount = $amount ?: $left;
            if ($amount < 10000 || $amount > $left) {
                throw new RuntimeException('Nominal tidak sah. Sisa yang bisa ditagih: ' . max($left, 0));
            }

            $id = 'ANM-' . $inv->id . '-' . strtoupper(Str::random(8));
            $expires = $this->now()->addHours(min(max(config('gateway.va_hours'), 1), 23));
            $body = json_encode([
                'invoice_id' => $id,
                'order_id' => $invoiceNumber,
                'purpose' => $amount === $left ? 'SETTLEMENT' : 'INSTALLMENT',
                'amount' => $amount,
                'currency' => 'IDR',
                'method' => 'VA',
                'channel' => $channel,
                'customer_name' => mb_substr(trim($inv->contact_name, "_ "), 0, 100),
                'expires_at' => $expires->toIso8601String(),
            ]);

            DB::table('payment_invoices')->insert([
                'invoice_id' => $id,
                'order_id' => $invoiceNumber,
                'purpose' => $amount === $left ? 'SETTLEMENT' : 'INSTALLMENT',
                'amount' => $amount,
                'currency' => 'IDR',
                'method' => 'VA',
                'channel' => $channel,
                'customer_name' => mb_substr(trim($inv->contact_name, "_ "), 0, 100),
                'request_hash' => hash('sha256', $body),
                'request_body' => $body,
                'expires_at' => $expires,
            ]);
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        return $this->submit($id);
    }

    // dipakai juga untuk kirim ulang: isi dan Idempotency-Key harus sama persis
    public function submit(string $id)
    {
        $row = $this->find($id);
        $res = $this->client->send('POST', '/v1/invoices', $row->request_body, ['Idempotency-Key' => $id]);

        if ($res->status() === 409) {
            throw new RuntimeException('IDEMPOTENCY_CONFLICT: ' . $res->body());
        }
        if ($res->clientError() && $res->status() !== 429) {
            DB::table('payment_invoices')->where('id', $row->id)->update(['status' => 'REJECTED']);
            throw new RuntimeException('Ditolak: ' . $res->body());
        }
        if (!$res->successful()) {
            throw new RuntimeException("Belum diproses, jalankan: php artisan gateway retry {$id}");
        }

        DB::table('payment_invoices')->where('id', $row->id)->update([
            'payment' => json_encode($res->json('payment')),
            'fee' => (int) $res->json('fee'),
            'total_amount' => (int) $res->json('total_amount'),
        ]);

        return $this->find($id);
    }

    // tanya ulang status; yang dicatat adalah jawaban ini, bukan isi kabar
    public function sync(string $id): string
    {
        $res = $this->client->send('GET', '/v1/invoices/' . $id);
        if (!$res->successful()) {
            throw new RuntimeException('Status belum bisa diperiksa: ' . $res->status());
        }
        $data = $res->json();

        $row = DB::table('payment_invoices')->where('invoice_id', $id)->first();
        if (!$row) {
            throw new RuntimeException('Tagihan tidak dikenal');
        }
        if ($data['status'] !== 'PAID' || empty($data['payment_id'])) {
            return $row->status;
        }

        $status = DB::transaction(function () use ($id, $data) {
            $row = DB::table('payment_invoices')->where('invoice_id', $id)->lockForUpdate()->first();
            if (!$row) {
                throw new RuntimeException('Tagihan tidak dikenal');
            }
            if (DB::table('payment_transactions')->where('payment_id', $data['payment_id'])->exists()) {
                return $row->status;
            }
            if ((int) $data['amount'] !== (int) $row->amount || $data['currency'] !== $row->currency) {
                DB::table('payment_invoices')->where('id', $row->id)->update(['status' => 'HOLD']);
                Log::error('gateway: nominal atau mata uang tidak cocok', ['invoice_id' => $id, 'data' => $data]);
                // Kembalikan sentinel agar update HOLD ter-commit, exception dilempar setelah transaksi selesai.
                return '__AMOUNT_MISMATCH__';
            }
            $paid = Carbon::parse($data['paid_at'])->setTimezone('Asia/Jakarta');
            $limit = Carbon::parse($row->expires_at, 'Asia/Jakarta');
            // terlambat atau sudah dibatalkan: ditahan untuk diperiksa petugas
            $status = ($row->closed_at || $paid->gt($limit)) ? 'HOLD' : 'PAID';

            $ptId = DB::table('payment_transactions')->insertGetId([
                'payment_id' => $data['payment_id'],
                'invoice_id' => $id,
                'amount' => (int) $row->amount,
                'currency' => $row->currency,
                'fee' => (int) ($data['fee'] ?? 0),
                'status' => $status,
                'paid_at' => $paid,
            ]);

            DB::table('payment_invoices')->where('id', $row->id)->update([
                'status' => $status,
                'payment_id' => $data['payment_id'],
                'paid_at' => $paid,
            ]);

            if ($status === 'PAID') {
                app(FinancePostingService::class)->posting((int) $ptId);
            }

            return $status;
        });

        if ($status === '__AMOUNT_MISMATCH__') {
            throw new RuntimeException('AMOUNT_MISMATCH');
        }

        return $status;
    }

    public function cancel(string $id): string
    {
        $row = $this->find($id);
        if ($row->status !== 'PENDING') {
            throw new RuntimeException('Hanya untuk status PENDING');
        }
        $res = $this->client->send('POST', "/v1/invoices/{$id}/cancel", '{}', ['Idempotency-Key' => 'batal-' . $id]);
        if ($res->status() === 409) {
            if (strpos((string) $res->body(), 'ALREADY_PAID') !== false) {
                return $this->sync($id);
            }
            throw new RuntimeException('Gagal batal: ' . $res->body());
        }
        if (!$res->successful()) {
            throw new RuntimeException('Gagal batal: ' . $res->body());
        }
        DB::table('payment_invoices')->where('invoice_id', $id)->update(['closed_at' => $this->now()]);

        return 'DIBATALKAN';
    }

    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    private function find(string $id)
    {
        $row = DB::table('payment_invoices')->where('invoice_id', $id)->first();
        if (!$row) {
            throw new RuntimeException('Tagihan tidak dikenal');
        }

        return $row;
    }
}
