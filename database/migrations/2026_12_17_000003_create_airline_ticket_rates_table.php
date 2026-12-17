<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAirlineTicketRatesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('airline_ticket_rates')) {
            Schema::create('airline_ticket_rates', function (Blueprint $table) {
                $table->id();
                $table->string('airline_name', 80)->index();
                $table->string('vendor_source', 80)->nullable()->index();
                $table->string('origin_airport', 30)->nullable()->index(); // SUB, CGK, KNO, YIA, SOC
                $table->string('route_pattern', 80)->nullable()->index(); // JED-JED, JED-MED, MED-JED, SUB-JED
                $table->string('duration_label', 60)->nullable(); // 9D, 12D, 13D, 14D, 16D
                $table->string('period_label', 150)->nullable()->index();
                $table->string('price_type', 30)->default('PUBLISH')->index(); // NETT, PUBLISH, PROMO, READY_PNR
                $table->decimal('nett_price_idr', 15, 2)->nullable();
                $table->decimal('publish_price_idr', 15, 2)->nullable();
                $table->decimal('less_discount_idr', 15, 2)->default(0);
                $table->text('flight_details')->nullable();
                $table->text('raw_note')->nullable();
                $table->string('source_updated_label', 60)->nullable();
                $table->unsignedInteger('excel_row_no')->nullable()->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('airline_ticket_rates');
    }
}
