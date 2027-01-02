<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddItemsPaketIdToPaketUmrohsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('paket_umrohs', 'items_paket_id')) {
            Schema::table('paket_umrohs', function (Blueprint $table) {
                $table->unsignedBigInteger('items_paket_id')->nullable()->index()->after('random_uuid_paket');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('paket_umrohs', 'items_paket_id')) {
            Schema::table('paket_umrohs', function (Blueprint $table) {
                $table->dropIndex(['items_paket_id']);
                $table->dropColumn('items_paket_id');
            });
        }
    }
}
