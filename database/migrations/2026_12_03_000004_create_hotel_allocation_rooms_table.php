<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelAllocationRoomsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('hotel_allocation_rooms')) {
            Schema::create('hotel_allocation_rooms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('allocation_id')->constrained('hotel_allocations')->onDelete('cascade');
                $table->enum('room_type', ['DOUBLE', 'TRIPLE', 'QUAD', 'QUINT', 'BED', 'ROOM_ONLY'])->default('QUAD');
                $table->integer('quantity')->default(1);
                $table->integer('nights')->default(1);
                $table->decimal('rate_sar', 12, 2)->default(0.00);
                $table->decimal('charge_sar', 15, 2)->default(0.00);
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
        Schema::dropIfExists('hotel_allocation_rooms');
    }
}
