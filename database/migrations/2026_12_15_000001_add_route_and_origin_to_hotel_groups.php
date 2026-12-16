<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddRouteAndOriginToHotelGroups extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('hotel_groups')) {
            Schema::table('hotel_groups', function (Blueprint $table) {
                if (!Schema::hasColumn('hotel_groups', 'program_order')) {
                    $table->enum('program_order', ['MADINAH_FIRST', 'MAKKAH_FIRST'])
                        ->default('MADINAH_FIRST')
                        ->after('flight_route');
                }
                if (!Schema::hasColumn('hotel_groups', 'office_brand')) {
                    $table->string('office_brand', 30)
                        ->nullable()
                        ->index()
                        ->after('source_category');
                }
                if (!Schema::hasColumn('hotel_groups', 'record_origin')) {
                    $table->enum('record_origin', ['SCHEDULE', 'MANUAL', 'VENDOR_LEDGER'])
                        ->default('SCHEDULE')
                        ->index()
                        ->after('source_sheet');
                }
            });

            // Backfill existing records safely
            DB::table('hotel_groups')
                ->where(function ($q) {
                    $q->where('group_code', 'like', 'VEN-GRP-%')
                      ->orWhere('group_code', 'like', 'BRK-%');
                })
                ->update(['record_origin' => 'VENDOR_LEDGER']);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('hotel_groups')) {
            Schema::table('hotel_groups', function (Blueprint $table) {
                if (Schema::hasColumn('hotel_groups', 'program_order')) {
                    $table->dropColumn('program_order');
                }
                if (Schema::hasColumn('hotel_groups', 'office_brand')) {
                    $table->dropColumn('office_brand');
                }
                if (Schema::hasColumn('hotel_groups', 'record_origin')) {
                    $table->dropColumn('record_origin');
                }
            });
        }
    }
}
