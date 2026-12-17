<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateB2bCostConfigsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('b2b_cost_configs')) {
            Schema::create('b2b_cost_configs', function (Blueprint $table) {
                $table->id();
                $table->string('config_key', 80)->unique();
                $table->string('label', 150);
                $table->decimal('numeric_value', 15, 2)->default(0);
                $table->string('unit', 30)->default('IDR'); // SAR, IDR, PAX, DAYS
                $table->string('category', 50)->default('general'); // visa_bus, hotel, ops, extra, margin, terms
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('b2b_cost_configs');
    }
}
