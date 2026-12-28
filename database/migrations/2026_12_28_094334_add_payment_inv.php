<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentInv extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('payment_invoices')) {
            return;
        }

        if (!Schema::hasColumn('payment_invoices', 'posted_at')) {
            Schema::table('payment_invoices', function (Blueprint $table) {
                $table->dateTime('posted_at')->nullable()->after('closed_at');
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
        if (!Schema::hasTable('payment_invoices')) {
            return;
        }

        if (!Schema::hasColumn('payment_invoices', 'posted_at')) {
            Schema::table('payment_invoices', function (Blueprint $table) {
                $table->dateTime('posted_at')->nullable()->after('closed_at');
            });
        }
    }
}
