<?php

namespace Tests\Feature\Gateway;

use App\Http\Controllers\Transaction\Sales\InvXeroController;
use App\Http\Repository\Transaction\TransBankRepo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class StorePaymentAtomicityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'xero171026_test') {
            $this->fail('Tes harus jalan di xero171026_test, sekarang: ' . DB::getDatabaseName());
        }
    }

    public function test_gagal_tulis_pembayaran_tidak_mengubah_invoice(): void
    {
        $invoiceId = DB::table('invoices_all_from_xeros')->insertGetId([
            'invoice_number' => 'INV-UJI-ATOMIC-1',
            'invoice_uuid' => (string) Str::uuid(),
            'status' => 'AUTHORISED',
            'code_curr' => 'IDR',
            'nominal_currency' => 1,
            'invoice_total' => 100000,
            'invoice_amount' => 20000,
            'less_nominal' => 80000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->mock(TransBankRepo::class, function ($mock) {
            $mock->shouldReceive('CreateOrUpdate')->andReturn('error saved');
        });

        $user = (object) ['id' => 1, 'name' => 'Penguji'];

        try {
            app(InvXeroController::class)->storePaymentGateway(
                $invoiceId, 25, 10000, 'PG UJI atomic', now('Asia/Jakarta')->toDateString(), $user
            );
            $this->fail('Seharusnya RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Gagal mencatat pembayaran', $e->getMessage());
        }

        $inv = DB::table('invoices_all_from_xeros')->where('id', $invoiceId)->first();
        $this->assertEquals(20000, (float) $inv->invoice_amount);
        $this->assertEquals(80000, (float) $inv->less_nominal);
        $this->assertSame(0, DB::table('transaction_nominal_bank_accounts')
            ->where('id_parent_invoice', $invoiceId)->count());
    }
}
