<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
class AddForPayment extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('paket_umroh_jamaahs', 'status_bayar')) {
            Schema::table('paket_umroh_jamaahs', function (Blueprint $t) {
                $t->string('status_bayar', 20)->default('BELUM_BAYAR')->after('source');
            });
            // baris lama tidak ditebak statusnya
            DB::table('paket_umroh_jamaahs')->update(['status_bayar' => 'LEGACY']);
        }

        if (!Schema::hasColumn('paket_umroh_jamaahs', 'paid_at')) {
            Schema::table('paket_umroh_jamaahs', function (Blueprint $t) {
                $t->timestamp('paid_at')->nullable()->after('status_bayar');
            });
        }

        if (!$this->slotIsGenerated()) {
            if (Schema::hasColumn('paket_umrohs', 'available_slot')) {
                DB::statement('ALTER TABLE paket_umrohs DROP COLUMN available_slot');
            }
            // CAST ke SIGNED agar hasil negatif (paket overbooking) tidak error
            DB::statement('ALTER TABLE paket_umrohs ADD COLUMN available_slot INT
                AS (CAST(max_slot AS SIGNED) - CAST(filled_slot AS SIGNED)) STORED
                AFTER filled_slot');
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if ($this->slotIsGenerated()) {
            DB::statement('ALTER TABLE paket_umrohs DROP COLUMN available_slot');
            DB::statement('ALTER TABLE paket_umrohs ADD COLUMN available_slot INT NOT NULL DEFAULT 0 AFTER filled_slot');
        }

        if (Schema::hasColumn('paket_umroh_jamaahs', 'paid_at')) {
            Schema::table('paket_umroh_jamaahs', fn(Blueprint $t) => $t->dropColumn('paid_at'));
        }
        if (Schema::hasColumn('paket_umroh_jamaahs', 'status_bayar')) {
            Schema::table('paket_umroh_jamaahs', fn(Blueprint $t) => $t->dropColumn('status_bayar'));
        }
    }

    private function slotIsGenerated(): bool
    {
        $row = DB::selectOne("SELECT EXTRA FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'paket_umrohs'
              AND COLUMN_NAME = 'available_slot'");

        return $row !== null && str_contains((string) $row->EXTRA, 'GENERATED');
    }
}
