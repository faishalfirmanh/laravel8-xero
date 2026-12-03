<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelVendorPaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_vendor_payments')) {
            Schema::create('hotel_vendor_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_id')->constrained('hotel_suppliers')->onDelete('cascade');
                $table->foreignId('allocation_id')->nullable()->constrained('hotel_allocations')->nullOnDelete();
                $table->date('payment_date')->index();
                $table->enum('payment_method', ['CASH_SAUDI', 'BANK_TRANSFER', 'XERO_SPEND_MONEY', 'OTHER'])->default('CASH_SAUDI');
                $table->decimal('amount_sar', 15, 2)->default(0.00);
                $table->decimal('amount_idr', 18, 2)->default(0.00);
                $table->decimal('exchange_rate', 10, 4)->default(1.0000);
                $table->string('payment_reference', 100)->nullable();
                $table->string('invoice_number', 100)->nullable();
                $table->string('proof_file', 255)->nullable();
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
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
        Schema::dropIfExists('hotel_vendor_payments');
    }
}
