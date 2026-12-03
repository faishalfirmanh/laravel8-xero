<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AlterHotelAllocationsColumns extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `hotel_allocations` MODIFY `total_charge_sar` DECIMAL(20, 2) DEFAULT 0.00");
        DB::statement("ALTER TABLE `hotel_allocations` MODIFY `total_paid_sar` DECIMAL(20, 2) DEFAULT 0.00");
        DB::statement("ALTER TABLE `hotel_allocations` MODIFY `remaining_due_sar` DECIMAL(20, 2) DEFAULT 0.00");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `hotel_allocations` MODIFY `total_charge_sar` DECIMAL(15, 2) DEFAULT 0.00");
    }
}
