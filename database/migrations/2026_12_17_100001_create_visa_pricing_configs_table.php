<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVisaPricingConfigsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('visa_pricing_configs')) {
            Schema::create('visa_pricing_configs', function (Blueprint $table) {
                $table->id();
                $table->string('config_key', 80)->unique();
                $table->string('label', 150);
                $table->text('value_text')->nullable();
                $table->decimal('numeric_value', 15, 2)->nullable();
                $table->string('unit', 30)->default('USD');
                $table->string('category', 50)->default('visa');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('visa_pricing_configs');
    }
}
