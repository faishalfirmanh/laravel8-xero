<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateB2bPackageRequestsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('b2b_package_requests')) {
            Schema::create('b2b_package_requests', function (Blueprint $table) {
                $table->id();
                $table->string('source_sheet', 30)->default('chat')->index(); // fix, HITUNG, chat
                $table->unsignedInteger('excel_row_no')->nullable();
                $table->string('status', 30)->default('simulated')->index(); // draft, simulated, fix, cancelled
                $table->date('departure_date')->nullable()->index();
                $table->string('departure_label', 120)->nullable()->index();
                $table->string('agent_name', 150)->index();
                $table->string('agent_phone', 50)->nullable();
                $table->unsignedSmallInteger('pax_per_bus')->default(35);
                $table->unsignedSmallInteger('free_pax')->default(0);
                $table->string('airline_route', 150)->nullable()->index();
                $table->decimal('ticket_price_idr', 15, 2)->default(0);
                $table->unsignedSmallInteger('duration_days')->default(12);
                $table->decimal('kurs_sar', 10, 2)->default(4900);
                $table->string('first_city', 20)->default('MADINAH'); // MADINAH or MAKKAH
                $table->string('hotel_1_name', 150)->nullable()->index();
                $table->decimal('hotel_1_rate_sar', 12, 2)->default(0);
                $table->unsignedSmallInteger('hotel_1_nights')->default(0);
                $table->decimal('hotel_1_meal_deduction_sar', 8, 2)->default(0);
                $table->string('hotel_2_name', 150)->nullable()->index();
                $table->decimal('hotel_2_rate_sar', 12, 2)->default(0);
                $table->unsignedSmallInteger('hotel_2_nights')->default(0);
                $table->decimal('hotel_2_meal_deduction_sar', 8, 2)->default(0);
                $table->decimal('guide_sar_per_day', 10, 2)->default(200);
                $table->decimal('baksis_sar', 10, 2)->default(1150);
                $table->decimal('visa_bus_idr', 15, 2)->default(0);
                $table->decimal('handling_saudi_idr', 15, 2)->default(0);
                $table->decimal('handling_indo_idr', 15, 2)->default(100000);
                $table->decimal('insurance_idr', 15, 2)->default(100000);
                $table->decimal('koper_idr', 15, 2)->default(0);
                $table->decimal('album_idr', 15, 2)->default(0);
                $table->decimal('extra_cost_idr', 15, 2)->default(0);
                $table->text('extra_notes')->nullable();
                $table->decimal('profit_idr', 15, 2)->default(1000000);
                $table->decimal('price_quad_idr', 15, 2)->default(0)->index();
                $table->decimal('upgrade_triple_idr', 15, 2)->default(0);
                $table->decimal('upgrade_double_idr', 15, 2)->default(0);
                $table->decimal('initial_price_idr', 15, 2)->default(0);
                $table->decimal('price_diff_idr', 15, 2)->default(0);
                $table->string('session_token', 64)->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['source_sheet', 'excel_row_no']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('b2b_package_requests');
    }
}
