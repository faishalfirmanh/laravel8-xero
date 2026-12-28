<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGatewayTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('payment_invoices')) {
            Schema::create('payment_invoices', function (Blueprint $t) {
                $t->id();
                $t->string('invoice_id', 64)->unique();
                $t->string('order_id', 64)->index();
                $t->string('purpose', 20);
                $t->unsignedBigInteger('amount');
                $t->unsignedBigInteger('fee')->default(0);
                $t->char('currency', 3);
                $t->string('method', 10);
                $t->string('channel', 20)->default('');
                $t->string('customer_name', 100);
                $t->string('customer_phone', 20)->default('');
                $t->string('return_url', 500)->default('');
                $t->string('status', 10)->default('PENDING');
                $t->string('payment_id', 64)->nullable()->unique();
                $t->json('payment')->nullable();
                $t->char('request_hash', 64);
                $t->dateTime('expires_at');
                $t->dateTime('paid_at')->nullable();
                $t->dateTime('closed_at')->nullable();
                $t->dateTime('posted_at')->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasColumn('payment_invoices', 'total_amount')) {
            Schema::table('payment_invoices', function (Blueprint $t) {
                $t->unsignedBigInteger('total_amount')->nullable();
                $t->text('request_body')->nullable();
            });
        }

        if (!Schema::hasTable('payment_nonces')) {
            Schema::create('payment_nonces', function (Blueprint $t) {
                $t->string('nonce', 128)->primary();
                $t->dateTime('created_at')->index();
            });
        }

        if (!Schema::hasTable('payment_kabar')) {
            Schema::create('payment_kabar', function (Blueprint $t) {
                $t->string('event_id', 100)->primary();
                $t->string('invoice_id', 64)->index();
                $t->char('body_hash', 64);
                $t->dateTime('created_at');
            });
        }
    }

    public function down()
    {
        // payment_invoices sengaja tidak dihapus: berisi catatan uang
        Schema::dropIfExists('payment_kabar');
    }
}
