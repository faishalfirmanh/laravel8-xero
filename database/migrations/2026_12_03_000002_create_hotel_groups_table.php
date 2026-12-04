<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelGroupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_groups')) {
            Schema::create('hotel_groups', function (Blueprint $table) {
                $table->id();
                $table->string('group_code', 100)->index();
                $table->string('group_name', 150);
                $table->enum('source_category', ['KANTOR', 'AGEN'])->default('AGEN');
                $table->date('departure_date')->nullable()->index();
                $table->integer('total_pax')->default(0);
                $table->string('duration_days', 30)->nullable();
                $table->string('flight_route', 150)->nullable();
                $table->string('guide_name', 100)->nullable();
                $table->enum('season_type', ['umroh_reguler', 'rihlah', 'haji', 'ramadhan'])->default('umroh_reguler');
                $table->string('source_sheet', 50)->nullable();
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
        Schema::dropIfExists('hotel_groups');
    }
}
