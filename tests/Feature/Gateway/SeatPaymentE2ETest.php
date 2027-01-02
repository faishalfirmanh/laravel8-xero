<?php

namespace Tests\Feature\Gateway;

use App\Services\Gateway\GatewayClient;
use App\Services\Gateway\GatewayService;
use App\Services\Gateway\SeatPaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SeatPaymentE2ETest extends TestCase
{
    use DatabaseTransactions;

    private $fakeStatus = 'PAID';
    private $fakePaymentId = 'PAY-UJI-1';
    private $fakePaidAt;
    private $fakeAmount;
    private $fakeCancelAlreadyPaid = false;
    private $userId;
    private $itemId;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'xero171026_test') {
            $this->fail('Tes harus jalan di xero171026_test, sekarang: ' . DB::getDatabaseName());
        }

        // mysql_2 untuk lookup alhid: arahkan ke DB alhid lokal yang sebenarnya (read lookup saja).
        $default = config('database.connections.mysql');
        config(['database.connections.mysql_2' => array_merge($default, ['database' => 'an_21_04_26'])]);
        DB::purge('mysql_2');

        $this->userId = DB::table('users')->insertGetId([
            'name' => 'Sistem Uji',
            'email' => 'sistem-uji@example.test',
            'password' => 'uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        config([
            'gateway.base_url' => 'https://sandbox.invalid',
            'gateway.client_id' => 'uji-client',
            'gateway.key_request' => str_repeat('a', 43),
            'gateway.key_kabar' => str_repeat('b', 43),
            'gateway.allowed_ips' => ['127.0.0.1'],
            'gateway.va_hours' => 3,
            'gateway.fee' => ['ditanggung_jamaah' => true, 'coa_pendapatan' => 180, 'coa_beban' => 181],
            'gateway.bank_akun' => ['BCA' => 25, 'BNI' => 23, 'MANDIRI' => 21],
            'gateway.coa_paket_umroh' => 21,
            'gateway.user_sistem_id' => $this->userId,
        ]);

        $this->itemId = DB::table('items_paket_all_from_xeros')->insertGetId([
            'uuid_proudct_and_service' => (string) Str::uuid(),
            'code' => 'UJI1',
            'nama_paket' => 'PAKET UJI E2E',
            'total_hari' => 10,
            'price_sales' => 33000000,
            'tax_rate_salles' => 0,
            'tax_rate_purchase' => 0,
            'uuid_tracking_category' => 'track-uji-e2e',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('branding_themes')->insert([
            'name' => 'Uji',
            'travel_id' => 1,
            'is_default' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->pasangHttpFake();
    }

    private function pasangHttpFake(): void
    {
        Http::fake(['*' => function ($request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $method = $request->method();

            if ($method === 'POST' && $path === '/v1/invoices') {
                $data = $request->data();
                $amount = (int) ($data['amount'] ?? 0);
                $body = json_encode([
                    'payment' => ['va_number' => 'VA-UJI-1'],
                    'fee' => 2500,
                    'total_amount' => $amount + 2500,
                ]);
                return $this->signedResponse($body, $path, $request);
            }

            if ($method === 'POST' && substr($path, -7) === '/cancel') {
                if ($this->fakeCancelAlreadyPaid) {
                    return Http::response(json_encode(['error' => 'ALREADY_PAID']), 409);
                }
                return $this->signedResponse('{}', $path, $request);
            }

            if ($method === 'GET' && strpos($path, '/v1/invoices/') === 0) {
                $invId = substr($path, strlen('/v1/invoices/'));
                $row = DB::table('payment_invoices')->where('invoice_id', $invId)->first();
                $body = json_encode([
                    'invoice_id' => $invId,
                    'status' => $this->fakeStatus,
                    'payment_id' => $this->fakePaymentId,
                    'amount' => $this->fakeAmount !== null ? $this->fakeAmount : (int) $row->amount,
                    'currency' => 'IDR',
                    'fee' => 2500,
                    'paid_at' => $this->fakePaidAt ?: now('Asia/Jakarta')->toIso8601String(),
                ]);
                return $this->signedResponse($body, $path, $request);
            }

            return Http::response('{"error":"not found"}', 404);
        }]);
    }

    private function signedResponse(string $body, string $path, $request)
    {
        $ts = (string) time();
        $nonceHeader = $request->header('X-Nonce');
        $nonce = is_array($nonceHeader) ? (string) ($nonceHeader[0] ?? '') : (string) $nonceHeader;
        $sig = app(GatewayClient::class)->sign(
            (string) config('gateway.key_request'),
            [200, $path, $ts, $nonce, hash('sha256', $body)]
        );
        return Http::response($body, 200, ['X-Timestamp' => $ts, 'X-Signature' => $sig]);
    }

    private function buatPaketBooking(int $jumlah = 2): int
    {
        $paketId = DB::table('paket_umrohs')->insertGetId([
            'random_uuid_paket' => (string) Str::uuid(),
            'tipe' => 'Umroh',
            'travel_id' => 1,
            'nama_paket' => 'PAKET UJI E2E',
            'tgl_berangkat' => '2027-06-01',
            'jumlah_hari' => 10,
            'keberangkatan' => 'SBY',
            'landing' => 'JED',
            'max_slot' => 10,
            'filled_slot' => 0,
            'items_paket_id' => $this->itemId,
            'currency_code' => 'IDR',
            'hrgquad' => 33000000,
            'nominal_currency' => 1,
            'created_by' => $this->userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('paket_umroh_jamaahs')->insertGetId([
            'paket_umroh_id' => $paketId,
            'jumlah_jamaah' => $jumlah,
            'id_jamaah_alhid' => 24832,
            'status_bayar' => 'BELUM_BAYAR',
            'source' => 'internal',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function kirimKabar(array $payload, array $override = [])
    {
        $body = json_encode($payload);
        $ts = isset($override['ts']) ? (string) $override['ts'] : (string) time();
        $nonce = isset($override['nonce']) ? $override['nonce'] : Str::random(32);
        $key = isset($override['key']) ? $override['key'] : (string) config('gateway.key_kabar');
        $sig = hash_hmac('sha512', "POST\n/api/pembayaran/kabar\n{$ts}\n{$nonce}\n" . hash('sha256', $body), $key);

        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_TIMESTAMP' => $ts,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => $sig,
        ];
        if (isset($override['server'])) {
            $server = array_merge($server, $override['server']);
        }

        return $this->call('POST', '/api/pembayaran/kabar', [], [], [], $server, $body);
    }

    public function test_s1_s2_s3_va_kursi_lunas_dan_kabar_duplikat(): void
    {
        $bookingId = $this->buatPaketBooking(2);

        // S1: buat VA kursi
        $va = app(SeatPaymentService::class)->createVa($bookingId, 'BCA');
        $row = DB::table('payment_invoices')->where('invoice_id', $va->invoice_id)->first();
        $this->assertNotNull($row);
        $this->assertSame('PENDING', $row->status);
        $this->assertSame(1000000, (int) $row->amount);
        $this->assertSame('BOOK-' . $bookingId, $row->order_id);

        // S2: status PAID dari gateway lalu sync
        $this->fakePaymentId = 'PAY-UJI-1';
        $status = app(GatewayService::class)->sync($va->invoice_id);
        $this->assertSame('PAID', $status);

        $pt = DB::table('payment_transactions')->where('payment_id', 'PAY-UJI-1')->first();
        $this->assertNotNull($pt);
        $this->assertSame('PAID', $pt->status);
        $this->assertNotNull($pt->posted_at);
        $this->assertNotNull($pt->finance_payment_id);

        $booking = DB::table('paket_umroh_jamaahs')->where('id', $bookingId)->first();
        $this->assertNotNull($booking->invoice_paket_id);
        $inv = DB::table('invoices_all_from_xeros')->where('id', $booking->invoice_paket_id)->first();
        // total paket = 2 x 33.000.000
        $this->assertEquals(1000000, (float) $inv->invoice_amount);
        $this->assertEquals(66000000 - 1000000, (float) $inv->less_nominal);
        $this->assertSame('LUNAS', $booking->status_bayar);
        $this->assertSame(1, DB::table('transaction_nominal_bank_accounts')
            ->where('id_parent_invoice', $inv->id)
            ->where('item_id_for_payment', $this->itemId)->count());
        $this->assertSame(1, DB::table('transaction_nominal_bank_accounts')
            ->where('reference_detail', 'FEE PG PAY-UJI-1')->count());
        $this->assertSame(1, DB::table('transaction_all_coas')
            ->where('uuid_coa', 180)
            ->where('reference', 'PG ' . $inv->id . ' PAY-UJI-1')->count());

        // S3: kabar sama 3 kali (event_id sama, nonce baru)
        $payload = [
            'event' => 'invoice.paid',
            'event_id' => 'EVT-UJI-1',
            'data' => ['invoice_id' => $va->invoice_id],
        ];
        $r1 = $this->kirimKabar($payload);
        $r1->assertStatus(200);
        $r2 = $this->kirimKabar($payload);
        $r2->assertStatus(200);
        $this->assertTrue($r2->json('duplicate') === true);
        $r3 = $this->kirimKabar($payload);
        $r3->assertStatus(200);
        $this->assertTrue($r3->json('duplicate') === true);
        $this->assertSame(1, DB::table('payment_transactions')->where('invoice_id', $va->invoice_id)->count());
    }

    public function test_s4_kabar_ditolak_untuk_ip_signature_timestamp_dan_nonce(): void
    {
        $payload = [
            'event' => 'invoice.paid',
            'event_id' => 'EVT-UJI-S4',
            'data' => ['invoice_id' => 'ANM-B999-UJI'],
        ];

        // IP di luar allowlist
        $this->kirimKabar($payload, ['server' => ['REMOTE_ADDR' => '8.8.8.8']])->assertStatus(403);

        // Signature salah (key lain)
        $this->kirimKabar($payload, ['key' => str_repeat('x', 43)])->assertStatus(401);

        // Timestamp kedaluwarsa (>120 detik), signature tetap benar untuk ts itu
        $this->kirimKabar($payload, ['ts' => time() - 121])->assertStatus(401);

        // Nonce dipakai ulang: pertama lolos (bukan invoice.paid -> 200 simpan saja), kedua 409
        $nonce = Str::random(32);
        $ping = [
            'event' => 'ping',
            'event_id' => 'EVT-PING-1',
            'data' => ['invoice_id' => 'ANM-B999-UJI'],
        ];
        $this->kirimKabar($ping, ['nonce' => $nonce])->assertStatus(200);
        $ping2 = $ping;
        $ping2['event_id'] = 'EVT-PING-2';
        $this->kirimKabar($ping2, ['nonce' => $nonce])->assertStatus(409);
    }

    public function test_s5_cancel_setelah_gateway_sudah_bayar(): void
    {
        $bookingId = $this->buatPaketBooking(2);
        $va = app(SeatPaymentService::class)->createVa($bookingId, 'BCA');

        $this->fakeCancelAlreadyPaid = true;
        $this->fakePaymentId = 'PAY-UJI-CANCEL';
        $hasil = app(GatewayService::class)->cancel($va->invoice_id);
        $this->assertSame('PAID', $hasil);

        $row = DB::table('payment_invoices')->where('invoice_id', $va->invoice_id)->first();
        $this->assertSame('PAID', $row->status);
        $pt = DB::table('payment_transactions')->where('payment_id', 'PAY-UJI-CANCEL')->first();
        $this->assertNotNull($pt->posted_at);
    }

    public function test_s6_pembayaran_kedua_terlambat_menjadi_hold_tanpa_posting_kedua(): void
    {
        $bookingId = $this->buatPaketBooking(2);
        $va = app(SeatPaymentService::class)->createVa($bookingId, 'BCA');

        $this->fakePaymentId = 'PAY-UJI-1';
        $this->assertSame('PAID', app(GatewayService::class)->sync($va->invoice_id));

        $booking = DB::table('paket_umroh_jamaahs')->where('id', $bookingId)->first();
        $inv = DB::table('invoices_all_from_xeros')->where('id', $booking->invoice_paket_id)->first();
        $bayarSebelum = DB::table('transaction_nominal_bank_accounts')
            ->where('id_parent_invoice', $inv->id)->count();

        // Pembayaran kedua dengan payment_id baru, paid_at setelah expires_at -> HOLD
        $row = DB::table('payment_invoices')->where('invoice_id', $va->invoice_id)->first();
        $this->fakePaymentId = 'PAY-UJI-2';
        $this->fakePaidAt = \Carbon\Carbon::parse($row->expires_at)->addHours(2)->toIso8601String();
        $status2 = app(GatewayService::class)->sync($va->invoice_id);
        $this->assertSame('HOLD', $status2);

        $pt2 = DB::table('payment_transactions')->where('payment_id', 'PAY-UJI-2')->first();
        $this->assertNotNull($pt2);
        $this->assertSame('HOLD', $pt2->status);
        $this->assertNull($pt2->posted_at);

        $inv2 = DB::table('invoices_all_from_xeros')->where('id', $inv->id)->first();
        $this->assertEquals((float) $inv->invoice_amount, (float) $inv2->invoice_amount);
        $this->assertSame($bayarSebelum, DB::table('transaction_nominal_bank_accounts')
            ->where('id_parent_invoice', $inv->id)->count());
    }

    public function test_s7_channel_permata_ditolak(): void
    {
        $bookingId = $this->buatPaketBooking(2);
        try {
            app(SeatPaymentService::class)->createVa($bookingId, 'PERMATA');
            $this->fail('Seharusnya exception untuk channel PERMATA');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Bank belum dibuka', $e->getMessage());
        }
        $this->assertSame(0, DB::table('payment_invoices')
            ->where('order_id', 'BOOK-' . $bookingId)->count());
    }
}
