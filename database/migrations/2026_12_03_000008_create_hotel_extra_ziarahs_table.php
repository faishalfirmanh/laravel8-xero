<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelExtraZiarahsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_extra_ziarahs')) {
            Schema::create('hotel_extra_ziarahs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('group_id')->constrained('hotel_groups')->onDelete('cascade');
                $table->enum('source_category', ['KANTOR', 'AGEN'])->default('AGEN');
                $table->string('destination_name', 150); // Thaif, Badar, Hudaibiyah, Jabal Magnet, Museum Haramain, dll.
                $table->date('ziarah_date')->index();
                $table->integer('pax_count')->default(0);
                $table->string('bus_vendor_or_driver', 150)->nullable();
                $table->string('guide_name', 100)->nullable();
                $table->decimal('cost_sar', 12, 2)->default(0.00);
                $table->decimal('charge_to_jamaah_sar', 12, 2)->default(0.00);
                $table->enum('status', ['PLANNED', 'CONFIRMED', 'COMPLETED', 'CANCELLED'])->default('PLANNED');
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
        Schema::dropIfExists('hotel_extra_ziarahs');
    }
}
