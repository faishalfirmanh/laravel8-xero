<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGatewayColumnsForInvoicePaket extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('paket_umroh_jamaahs', 'invoice_paket_id')) {
            Schema::table('paket_umroh_jamaahs', function (Blueprint $t) {
                $t->unsignedBigInteger('invoice_paket_id')->nullable()->unique();
            });
        }

        Schema::table('payment_transactions', function (Blueprint $t) {
            if (!Schema::hasColumn('payment_transactions', 'invoice_paket_id')) {
                $t->unsignedBigInteger('invoice_paket_id')->nullable()->index();
            }
            if (!Schema::hasColumn('payment_transactions', 'booking_id')) {
                $t->unsignedBigInteger('booking_id')->nullable()->index();
            }
            if (!Schema::hasColumn('payment_transactions', 'purpose')) {
                $t->string('purpose', 20)->nullable();
            }
            if (!Schema::hasColumn('payment_transactions', 'channel')) {
                $t->string('channel', 10)->nullable();
            }
            if (!Schema::hasColumn('payment_transactions', 'bank_id')) {
                $t->unsignedBigInteger('bank_id')->nullable()->index();
            }
            if (!Schema::hasColumn('payment_transactions', 'fee_mode')) {
                $t->string('fee_mode', 10)->nullable();
            }
            if (!Schema::hasColumn('payment_transactions', 'finance_payment_id')) {
                $t->unsignedBigInteger('finance_payment_id')->nullable()->unique();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('payment_transactions', function (Blueprint $t) {
            foreach (['invoice_paket_id', 'booking_id', 'bank_id', 'finance_payment_id'] as $k) {
                if (Schema::hasColumn('payment_transactions', $k)) {
                    $t->dropColumn($k);
                }
            }
            foreach (['purpose', 'channel', 'fee_mode'] as $k) {
                if (Schema::hasColumn('payment_transactions', $k)) {
                    $t->dropColumn($k);
                }
            }
        });

        if (Schema::hasColumn('paket_umroh_jamaahs', 'invoice_paket_id')) {
            Schema::table('paket_umroh_jamaahs', function (Blueprint $t) {
                $t->dropColumn('invoice_paket_id');
            });
        }
    }
}
