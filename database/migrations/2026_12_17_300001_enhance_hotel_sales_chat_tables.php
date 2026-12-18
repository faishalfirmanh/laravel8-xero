<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnhanceHotelSalesChatTables extends Migration
{
    public function up()
    {
        if (Schema::hasTable('hotel_rate_offers')) {
            Schema::table('hotel_rate_offers', function (Blueprint $table) {
                if (!Schema::hasColumn('hotel_rate_offers', 'area_zone')) {
                    $table->string('area_zone', 60)->nullable()->after('city')->index();
                }
                if (!Schema::hasColumn('hotel_rate_offers', 'meal_plan')) {
                    $table->string('meal_plan', 30)->default('FB')->after('season_period');
                }
                if (!Schema::hasColumn('hotel_rate_offers', 'season_category')) {
                    $table->string('season_category', 40)->default('REGULER')->after('meal_plan')->index();
                }
                if (!Schema::hasColumn('hotel_rate_offers', 'rate_dbl_ro_sar')) {
                    $table->decimal('rate_dbl_ro_sar', 12, 2)->default(0)->after('rate_quint_sar');
                }
                if (!Schema::hasColumn('hotel_rate_offers', 'rate_trpl_ro_sar')) {
                    $table->decimal('rate_trpl_ro_sar', 12, 2)->default(0)->after('rate_dbl_ro_sar');
                }
                if (!Schema::hasColumn('hotel_rate_offers', 'rate_quad_ro_sar')) {
                    $table->decimal('rate_quad_ro_sar', 12, 2)->default(0)->after('rate_trpl_ro_sar');
                }
                if (!Schema::hasColumn('hotel_rate_offers', 'max_discount_sar')) {
                    $table->decimal('max_discount_sar', 8, 2)->default(5)->after('rate_quad_ro_sar');
                }
            });
        }

        if (!Schema::hasTable('hotel_sales_configs')) {
            Schema::create('hotel_sales_configs', function (Blueprint $table) {
                $table->id();
                $table->string('config_key', 80)->unique();
                $table->string('label', 150);
                $table->decimal('numeric_value', 15, 2)->default(0);
                $table->string('text_value', 255)->nullable();
                $table->string('unit', 30)->default('SAR');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hotel_chat_orders')) {
            Schema::create('hotel_chat_orders', function (Blueprint $table) {
                $table->id();
                $table->string('session_token', 64)->nullable()->index();
                $table->string('customer_name', 150)->nullable()->index();
                $table->string('customer_phone', 50)->nullable();
                $table->string('order_type', 40)->default('hotel_only')->index(); // hotel_only, upgrade_room, addon, ramadhan
                $table->string('hotel_name', 180)->nullable();
                $table->string('city', 30)->nullable();
                $table->string('area_zone', 60)->nullable();
                $table->string('check_in_label', 60)->nullable();
                $table->string('check_out_label', 60)->nullable();
                $table->unsignedSmallInteger('nights')->default(1);
                $table->unsignedSmallInteger('rooms_qty')->default(1);
                $table->string('room_type', 30)->default('QUAD');
                $table->string('meal_plan', 30)->default('FB');
                $table->decimal('rate_per_night_sar', 12, 2)->default(0);
                $table->decimal('discount_sar', 10, 2)->default(0);
                $table->decimal('total_sar', 15, 2)->default(0);
                $table->decimal('kurs_sar', 10, 2)->default(4900);
                $table->decimal('total_idr', 15, 2)->default(0);
                $table->text('addons_text')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 40)->default('quoted')->index(); // draft, quoted, negotiating, deal_pending_invoice, invoiced, paid, cancelled
                $table->string('invoice_number', 60)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('hotel_chat_orders');
        Schema::dropIfExists('hotel_sales_configs');
    }
}
