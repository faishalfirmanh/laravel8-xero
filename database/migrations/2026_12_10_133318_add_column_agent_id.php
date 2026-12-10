<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnAgentId extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        if (!Schema::hasColumn('invoices_all_from_xeros', 'id_agen_xero')) {
            Schema::table('invoices_all_from_xeros', function (Blueprint $table) {
                $table->unsignedBigInteger('id_agen_xero')->nullable();

                $table->foreign('id_agen_xero')
                    ->references('id')
                    ->on('data_jamaah_xeros')
                    ->nullOnDelete();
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
        Schema::table('invoices_all_from_xeros', function (Blueprint $table) {
            //
        });
    }
}
