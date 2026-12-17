<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVisaBusRateTiersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('visa_bus_rate_tiers')) {
            Schema::create('visa_bus_rate_tiers', function (Blueprint $table) {
                $table->id();
                $table->string('rate_scheme', 30)->default('regular')->index(); // regular, promo
                $table->unsignedSmallInteger('min_pax');
                $table->unsignedSmallInteger('max_pax');
                $table->decimal('price_usd_per_pax', 10, 2);
                $table->string('effective_label', 80)->default('VISA UPDATE 3 DES 26');
                $table->string('notes', 255)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->index(['rate_scheme', 'min_pax', 'max_pax'], 'idx_visa_bus_scheme_pax');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('visa_bus_rate_tiers');
    }
}
