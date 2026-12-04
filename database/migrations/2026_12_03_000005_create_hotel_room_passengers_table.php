<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelRoomPassengersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_room_passengers')) {
            Schema::create('hotel_room_passengers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('allocation_id')->constrained('hotel_allocations')->onDelete('cascade');
                $table->string('room_number', 50)->index();
                $table->enum('room_type', ['DOUBLE', 'TRIPLE', 'QUAD', 'QUINT', 'BED', 'ROOM_ONLY'])->default('QUAD');
                $table->integer('bed_capacity')->default(4);
                $table->integer('actual_pax')->default(0);
                $table->text('passenger_names')->nullable();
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
        Schema::dropIfExists('hotel_room_passengers');
    }
}
