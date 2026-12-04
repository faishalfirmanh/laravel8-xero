<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelRateOffersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_rate_offers')) {
            Schema::create('hotel_rate_offers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hotel_id')->nullable()->constrained('hotels')->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('hotel_suppliers')->nullOnDelete();
                $table->string('hotel_name', 150);
                $table->enum('city', ['MADINAH', 'MAKKAH', 'JEDDAH'])->default('MADINAH');
                $table->string('season_period', 100);
                $table->date('valid_from')->nullable();
                $table->date('valid_until')->nullable();
                $table->decimal('rate_dbl_sar', 12, 2)->default(0.00);
                $table->decimal('rate_trpl_sar', 12, 2)->default(0.00);
                $table->decimal('rate_quad_sar', 12, 2)->default(0.00);
                $table->decimal('rate_quint_sar', 12, 2)->default(0.00);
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
        Schema::dropIfExists('hotel_rate_offers');
    }
}
