<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelAllocationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_allocations')) {
            Schema::create('hotel_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('group_id')->constrained('hotel_groups')->onDelete('cascade');
                $table->foreignId('supplier_id')->nullable()->constrained('hotel_suppliers')->nullOnDelete();
                $table->foreignId('hotel_id')->nullable()->constrained('hotels')->nullOnDelete();
                $table->string('hotel_name_raw', 150);
                $table->enum('city', ['MADINAH', 'MAKKAH', 'JEDDAH', 'TRANSIT'])->index();
                $table->date('check_in')->index();
                $table->date('check_out')->index();
                $table->integer('total_nights')->default(0);
                $table->integer('allocated_pax')->default(0);
                $table->enum('meals_plan', ['FB', 'BB', 'RO'])->default('FB');
                
                // 3 Pilar Status Reservasi
                $table->enum('reservation_hotel_status', ['PENDING', 'CONFIRMED', 'CHECKED_IN', 'CHECKED_OUT', 'CANCELLED'])->default('CONFIRMED');
                $table->enum('reservation_catering_status', ['NONE', 'ORDERED', 'CONFIRMED', 'DELIVERED'])->default('NONE');
                $table->enum('reservation_bus_status', ['NONE', 'ORDERED', 'CONFIRMED', 'ASSIGNED'])->default('NONE');
                
                $table->string('catering_vendor', 150)->nullable();
                $table->string('bus_vendor_info', 150)->nullable();
                $table->string('guide_name', 100)->nullable();
                $table->string('voucher_number', 100)->nullable();
                
                // Keuangan Alokasi (SAR & Kas Saudi)
                $table->decimal('total_charge_sar', 15, 2)->default(0.00);
                $table->decimal('paid_transfer_sar', 15, 2)->default(0.00);
                $table->decimal('paid_cash_saudi_sar', 15, 2)->default(0.00);
                $table->decimal('total_paid_sar', 15, 2)->default(0.00);
                $table->decimal('remaining_due_sar', 15, 2)->default(0.00);
                $table->enum('payment_status', ['UNPAID', 'PARTIAL', 'PAID'])->default('UNPAID');
                
                $table->boolean('is_extension')->default(false);
                $table->text('remarks')->nullable();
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
        Schema::dropIfExists('hotel_allocations');
    }
}
