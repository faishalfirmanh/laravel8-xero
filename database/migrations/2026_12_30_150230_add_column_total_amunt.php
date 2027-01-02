<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnTotalAmunt extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('payment_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_invoices', 'total_amount')) {
                Schema::table('payment_invoices', function (Blueprint $t) {
                    $t->unsignedBigInteger('total_amount')->nullable()->after('fee');
                });
            }

            if (!Schema::hasColumn('payment_invoices', 'seat_applied_at')) {
                Schema::table('payment_invoices', function (Blueprint $t) {
                    $t->dateTime('seat_applied_at')->nullable()->after('posted_at');
                });
            }

            if (!Schema::hasTable('payment_transactions')) {
                Schema::create('payment_transactions', function (Blueprint $t) {
                    $t->id();
                    $t->string('payment_id', 64)->unique();
                    $t->string('invoice_id', 64)->index();
                    $t->unsignedBigInteger('amount');
                    $t->string('currency', 3)->default('IDR');
                    $t->unsignedBigInteger('fee')->default(0);
                    $t->string('status', 16);          // PAID atau HOLD
                    $t->dateTime('paid_at');
                    $t->dateTime('posted_at')->nullable();
                    $t->timestamps();
                });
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
        Schema::dropIfExists('payment_transactions');

        if (Schema::hasColumn('payment_invoices', 'seat_applied_at')) {
            Schema::table('payment_invoices', function (Blueprint $t) {
                $t->dropColumn('seat_applied_at');
            });
        }
        if (Schema::hasColumn('payment_invoices', 'total_amount')) {
            Schema::table('payment_invoices', function (Blueprint $t) {
                $t->dropColumn('total_amount');
            });
        }
    }
}
