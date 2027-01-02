<?php

namespace App\Services\Gateway;

use App\Models\DataJamaah;
use App\Services\Paket\KursiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class SeatPaymentService
{
    const PER_ORANG = 500000;

    private $gateway;
    private $kursi;

    public function __construct(GatewayService $gateway, KursiService $kursi)
    {
        $this->gateway = $gateway;
        $this->kursi = $kursi;
    }

    public function createVa(int $bookingId, string $channel)
    {
        if (is_null(config('gateway.bank_akun.' . $channel))) {
            throw new RuntimeException('Bank belum dibuka: ' . $channel);
        }
        $order = 'BOOK-' . $bookingId;
        $lock = 'pay:' . $order;
        if (!DB::selectOne('SELECT GET_LOCK(?, 5) AS ok', [$lock])->ok) {
            throw new RuntimeException('Booking sedang diproses, ulangi');
        }

        try {
            $b = DB::table('paket_umroh_jamaahs')->where('id', $bookingId)->first();
            if (!$b || $b->status_bayar !== 'BELUM_BAYAR') {
                throw new RuntimeException('Booking tidak ada atau bukan BELUM_BAYAR');
            }

            $paket = DB::table('paket_umrohs')->where('id', $b->paket_umroh_id)->first();
            if (!$paket || (int) ($paket->max_slot - $paket->filled_slot) < (int) $b->jumlah_jamaah) {
                throw new RuntimeException('Kursi tidak cukup');
            }

            // VA yang masih aktif dengan channel yang sama dipakai lagi, supaya tidak ada dua VA untuk satu booking
            $active = DB::table('payment_invoices')->where('order_id', $order)
                ->where('status', 'PENDING')
                ->whereNull('closed_at')
                ->where('expires_at', '>', $this->gateway->now())
                ->where('channel', $channel)
                ->first();
            if ($active) {
                return $active->total_amount ? $active : $this->gateway->submit($active->invoice_id);
            }

            $id = 'ANM-B' . $bookingId . '-' . strtoupper(Str::random(8));
            $amount = self::PER_ORANG * (int) $b->jumlah_jamaah;
            $name = DataJamaah::where('id_jamaah', $b->id_jamaah_alhid)->value('nama_jamaah') ?: 'Jamaah ' . $bookingId;
            $name = mb_substr(trim($name), 0, 100);
            $expires = $this->gateway->now()->addHours(min(max(config('gateway.va_hours'), 1), 23));
            $body = json_encode([
                'invoice_id' => $id,
                'order_id' => $order,
                'purpose' => 'SEAT_LOCK',
                'amount' => $amount,
                'currency' => 'IDR',
                'method' => 'VA',
                'channel' => $channel,
                'customer_name' => $name,
                'expires_at' => $expires->toIso8601String(),
            ]);

            DB::table('payment_invoices')->insert([
                'invoice_id' => $id,
                'order_id' => $order,
                'purpose' => 'SEAT_LOCK',
                'amount' => $amount,
                'currency' => 'IDR',
                'method' => 'VA',
                'channel' => $channel,
                'customer_name' => $name,
                'request_hash' => hash('sha256', $body),
                'request_body' => $body,
                'expires_at' => $expires,
            ]);

            return $this->gateway->submit($id);
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    // dipanggil setelah tagihan PAID; aman diulang
    public function apply(string $invoiceId): void
    {
        $pay = DB::table('payment_invoices')->where('invoice_id', $invoiceId)->first();
        if (!$pay || $pay->purpose !== 'SEAT_LOCK' || strpos($pay->order_id, 'BOOK-') !== 0) {
            return;
        }
        $bookingId = (int) substr($pay->order_id, 5);
        // P11 opsi B: REVIEW (uang sudah masuk, kursi penuh saat itu) boleh dicoba lagi otomatis
        if (!in_array(DB::table('paket_umroh_jamaahs')->where('id', $bookingId)->value('status_bayar'), ['BELUM_BAYAR', 'REVIEW'], true)) {
            return;
        }
        if ($this->kursi->tandaiLunas($bookingId) === 'REVIEW') {
            Log::warning('gateway: uang masuk tetapi kursi penuh', ['booking' => $bookingId, 'invoice_id' => $invoiceId]);
        }
    }

    // PAID tetapi booking belum diperbarui (misalnya proses sebelumnya gagal)
    public function belumDiterapkan()
    {
        return DB::table('payment_invoices')->where('status', 'PAID')
            ->where('purpose', 'SEAT_LOCK')->where('order_id', 'like', 'BOOK-%')
            ->get(['invoice_id', 'order_id'])
            ->filter(function ($p) {
                // P11 opsi B: REVIEW ikut disapu agar bisa naik ke LUNAS bila kursi bebas
                return in_array(DB::table('paket_umroh_jamaahs')->where('id', (int) substr($p->order_id, 5))
                    ->value('status_bayar'), ['BELUM_BAYAR', 'REVIEW'], true);
            })
            ->pluck('invoice_id');
    }
}
