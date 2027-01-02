<?php

namespace Tests\Feature\Gateway;

use App\Services\Gateway\SeatPaymentService;
use App\Services\Paket\KursiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * P11 opsi B: booking REVIEW (uang sudah diterima, kursi penuh saat itu)
 * naik ke LUNAS otomatis secara FIFO bila kursi bebas. Jalan di xero171026_test.
 */
class ReviewAutoPromoteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'xero171026_test') {
            $this->fail('Tes harus jalan di xero171026_test, sekarang: ' . DB::getDatabaseName());
        }
    }

    private function paket(int $max, int $filled = 0): int
    {
        return DB::table('paket_umrohs')->insertGetId([
            'random_uuid_paket' => (string) Str::uuid(),
            'tipe' => 'Umroh',
            'travel_id' => 1,
            'nama_paket' => 'UJI-REVIEW',
            'tgl_berangkat' => '2027-06-01',
            'jumlah_hari' => 10,
            'keberangkatan' => 'SBY',
            'landing' => 'JED',
            'max_slot' => $max,
            'filled_slot' => $filled,
            'created_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function booking(int $paketId, int $n): int
    {
        return DB::table('paket_umroh_jamaahs')->insertGetId([
            'paket_umroh_id' => $paketId,
            'jumlah_jamaah' => $n,
            'created_by' => 1,
            'source' => 'internal',
            'status_bayar' => 'BELUM_BAYAR',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function status(int $bookingId): string
    {
        return (string) DB::table('paket_umroh_jamaahs')->where('id', $bookingId)->value('status_bayar');
    }

    public function test_review_naik_lunas_bila_kursi_bebas_dan_idempoten(): void
    {
        $p = $this->paket(1);
        $a = $this->booking($p, 1);
        $b = $this->booking($p, 1);
        $svc = app(KursiService::class);

        $this->assertSame('LUNAS', $svc->tandaiLunas($a));
        $this->assertSame('REVIEW', $svc->tandaiLunas($b));
        $this->assertSame(1, (int) DB::table('paket_umrohs')->where('id', $p)->value('filled_slot'));

        // kursi bebas (mis. max_slot ditambah petugas) -> promosi otomatis
        DB::table('paket_umrohs')->where('id', $p)->update(['max_slot' => 2]);
        $this->assertSame(1, $svc->promosikanReviewPaket($p));
        $this->assertSame('LUNAS', $this->status($b));
        $this->assertSame(2, (int) DB::table('paket_umrohs')->where('id', $p)->value('filled_slot'));

        // panggilan ulang tidak mengubah apa pun
        $this->assertSame(0, $svc->promosikanReviewPaket($p));
        $this->assertSame(2, (int) DB::table('paket_umrohs')->where('id', $p)->value('filled_slot'));
    }

    public function test_promosi_fifo_hanya_satu_kursi(): void
    {
        $p = $this->paket(1);
        $a = $this->booking($p, 1);
        $b = $this->booking($p, 1);
        $c = $this->booking($p, 1);
        $svc = app(KursiService::class);

        $svc->tandaiLunas($a);
        $this->assertSame('REVIEW', $svc->tandaiLunas($c)); // C membayar lebih dulu
        $this->assertSame('REVIEW', $svc->tandaiLunas($b));
        // paid_at C < B karena dipanggil lebih dulu; samakan jaraknya secara eksplisit:
        DB::table('paket_umroh_jamaahs')->where('id', $c)->update(['paid_at' => now()->subMinutes(2)]);
        DB::table('paket_umroh_jamaahs')->where('id', $b)->update(['paid_at' => now()->subMinute()]);

        DB::table('paket_umrohs')->where('id', $p)->update(['max_slot' => 2]);
        $this->assertSame(1, $svc->promosikanReviewPaket($p));

        $this->assertSame('LUNAS', $this->status($c));  // FIFO: yang lebih dulu dibayar naik
        $this->assertSame('REVIEW', $this->status($b)); // berikutnya tetap menunggu
        $this->assertSame(2, (int) DB::table('paket_umrohs')->where('id', $p)->value('filled_slot'));
    }

    public function test_apply_mencoba_lagi_booking_review(): void
    {
        $p = $this->paket(1);
        $a = $this->booking($p, 1);
        $b = $this->booking($p, 1);
        $svc = app(KursiService::class);
        $svc->tandaiLunas($a);
        $this->assertSame('REVIEW', $svc->tandaiLunas($b));

        DB::table('payment_invoices')->insert([
            'invoice_id' => 'UJI-P11-1',
            'order_id' => 'BOOK-' . $b,
            'purpose' => 'SEAT_LOCK',
            'amount' => 500000,
            'currency' => 'IDR',
            'method' => 'VA',
            'channel' => 'BCA',
            'customer_name' => 'Uji P11',
            'request_hash' => hash('sha256', 'uji-p11'),
            'request_body' => '{}',
            'expires_at' => now()->addHour(),
            'status' => 'PAID',
            'created_at' => now(),
        ]);

        // belum ada kursi: apply() membiarkan REVIEW apa adanya
        app(SeatPaymentService::class)->apply('UJI-P11-1');
        $this->assertSame('REVIEW', $this->status($b));

        // kursi bebas: apply() (sweep gateway check) menaikkan REVIEW ke LUNAS
        DB::table('paket_umrohs')->where('id', $p)->update(['max_slot' => 2]);
        app(SeatPaymentService::class)->apply('UJI-P11-1');
        $this->assertSame('LUNAS', $this->status($b));
        $this->assertSame(2, (int) DB::table('paket_umrohs')->where('id', $p)->value('filled_slot'));
    }
}
