<?php

namespace Tests\Feature\Gateway;

use App\Services\Jamaah\JamaahContactResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreAlhidCompensationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'xero171026_test') {
            $this->fail('Tes harus jalan di xero171026_test, sekarang: ' . DB::getDatabaseName());
        }
        $default = config('database.connections.mysql');
        config(['database.connections.mysql_2' => array_merge($default, ['database' => 'xero171026_test'])]);
        DB::purge('mysql_2');
    }

    public function test_resolver_menandai_kontak_baru_dan_reuse(): void
    {
        $resolver = app(JamaahContactResolver::class);
        $kontak = $resolver->ensure(999000111, '3201010101800001', 'Uji Resolver', '081200000000', 'Alamat uji');
        $this->assertNotNull($resolver->lastCreatedId);
        $this->assertSame((int) $kontak->id, $resolver->lastCreatedId);
        $this->assertSame(999000111, (int) $kontak->id_jamaah_alhid);

        $lagi = $resolver->ensure(999000111, '3201010101800001', 'Uji Resolver', '081200000000', 'Alamat uji');
        $this->assertSame((int) $kontak->id, (int) $lagi->id);
        $this->assertNull($resolver->lastCreatedId);
    }

    public function test_store_alhid_sukses_membuat_kontak_terhubung(): void
    {
        $nik = '3201010101800002';
        $user = \App\Models\User::forceCreate([
            'name' => 'Penguji P8',
            'email' => 'penguji-p8@example.test',
            'password' => 'uji',
        ]);
        $this->withoutMiddleware(\App\Http\Middleware\CheckRoleMenuAccess::class);
        // Skema data_jamaah di DB tes berbeda dari DB alhid asli; endpoint memakai skema asli (baris uji dihapus di finally).
        $default = config('database.connections.mysql');
        config(['database.connections.mysql_2' => array_merge($default, ['database' => 'an_21_04_26'])]);
        DB::purge('mysql_2');
        try {
            $this->actingAs($user, 'sanctum');
            $res = $this->postJson('/api/admin-web/master-data/jamaah/store-alhid', [
                'full_name' => 'Uji Alhid P8',
                'nik' => $nik,
                'phone_number' => '081200000000',
                'detail_address' => 'Alamat uji P8',
            ]);
            $res->assertStatus(200);

            $jamaah = DB::connection('mysql_2')->table('data_jamaah')->where('no_ktp', $nik)->first();
            $this->assertNotNull($jamaah, 'data_jamaah uji tidak dibuat');
            $kontak = DB::table('data_jamaah_xeros')->where('nik', $nik)->first();
            $this->assertNotNull($kontak, 'kontak Xero uji tidak dibuat');
            $this->assertSame((int) $jamaah->id_jamaah, (int) $kontak->id_jamaah_alhid);
        } finally {
            DB::connection('mysql_2')->table('data_jamaah')->where('no_ktp', $nik)->delete();
            DB::table('data_jamaah_xeros')->where('nik', $nik)->delete();
        }
    }
}
