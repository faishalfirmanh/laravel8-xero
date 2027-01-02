<?php

namespace Tests\Feature;

use App\Services\Paket\KursiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class KursiLunasTest extends TestCase
{
    use DatabaseTransactions; // rollback otomatis, tidak menghapus tabel

    private function paket(int $max, int $filled = 0): int
    {
        return DB::table('paket_umrohs')->insertGetId([
            'random_uuid_paket' => (string) Str::uuid(),
            'tipe' => 'Umroh',
            'travel_id' => 1,
            'nama_paket' => 'UJI-KURSI',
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

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'xero171026_test') {
            $this->fail('Tes harus jalan di xero171026_test, sekarang: ' . DB::getDatabaseName());
        }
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

    public function test_kursi_cukup_menjadi_lunas(): void
    {
        $p = $this->paket(10);
        $b = $this->booking($p, 3);

        $this->assertSame('LUNAS', app(KursiService::class)->tandaiLunas($b));

        $paket = DB::table('paket_umrohs')->find($p);
        $this->assertSame(3, (int) $paket->filled_slot);
        $this->assertSame(7, (int) $paket->available_slot);
    }

    public function test_dipanggil_dua_kali_tidak_menambah_kuota(): void
    {
        $p = $this->paket(10);
        $b = $this->booking($p, 3);

        app(KursiService::class)->tandaiLunas($b);
        app(KursiService::class)->tandaiLunas($b);

        $this->assertSame(3, (int) DB::table('paket_umrohs')->find($p)->filled_slot);
    }

    public function test_kursi_terakhir_hanya_satu_yang_lunas(): void
    {
        $p = $this->paket(3);
        $a = $this->booking($p, 2);
        $c = $this->booking($p, 2);

        $svc = app(KursiService::class);
        $this->assertSame('LUNAS', $svc->tandaiLunas($a));
        $this->assertSame('REVIEW', $svc->tandaiLunas($c));

        $paket = DB::table('paket_umrohs')->find($p);
        $this->assertSame(2, (int) $paket->filled_slot);
        $this->assertSame(1, (int) $paket->available_slot);
    }

    public function test_status_legacy_tidak_bisa_dilunasi_ulang(): void
    {
        $p = $this->paket(10);
        $b = $this->booking($p, 1);
        DB::table('paket_umroh_jamaahs')->where('id', $b)->update(['status_bayar' => 'LEGACY']);

        $this->expectException(\RuntimeException::class);
        app(KursiService::class)->tandaiLunas($b);
    }
}
