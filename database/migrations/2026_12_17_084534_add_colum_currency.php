<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumCurrency extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('paket_umrohs', function (Blueprint $table) {
            //
            $table->string('currency_code')->default('IDR');
            $table->decimal('nominal_currency', 19, 4)->default(1);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('paket_umrohs', function (Blueprint $table) {
            //
            $table->dropColumn('currency_code');
            $table->dropColumn('nominal_currency');
        });
    }
}
