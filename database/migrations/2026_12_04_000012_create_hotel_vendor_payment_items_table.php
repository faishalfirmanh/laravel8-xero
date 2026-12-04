<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelVendorPaymentItemsTable extends Migration
{
    /**
     * Run the migrations for Multi-Reservation Payment Details (Email #303)
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_vendor_payment_items')) {
            Schema::create('hotel_vendor_payment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('hotel_vendor_payments')->onDelete('cascade');
                $table->foreignId('allocation_id')->nullable()->constrained('hotel_allocations')->nullOnDelete();
                $table->string('hotel_name', 150);
                $table->string('reservation_number', 100)->nullable();
                $table->enum('payment_type', ['Deposit', 'Pelunasan', 'DP', 'Cicilan', 'Lainnya'])->default('Pelunasan');
                $table->decimal('amount_sar', 15, 2)->default(0.00);
                $table->text('notes')->nullable();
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
        Schema::dropIfExists('hotel_vendor_payment_items');
    }
}
