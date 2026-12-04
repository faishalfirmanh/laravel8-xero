<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelSuppliersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_suppliers')) {
            Schema::create('hotel_suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('supplier_code', 50)->unique();
                $table->string('name', 150);
                $table->string('contact_person', 100)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('bank_account_sar', 100)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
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
        Schema::dropIfExists('hotel_suppliers');
    }
}
