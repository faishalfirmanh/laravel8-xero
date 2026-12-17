<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVisaInquiriesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('web_chat_sessions')) {
            Schema::create('web_chat_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_token', 64)->unique();
                $table->string('channel', 30)->index(); // b2b, hotel, ticketonly, visa
                $table->string('visitor_name', 120)->nullable();
                $table->string('visitor_phone', 50)->nullable();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('access_mode', 20)->default('public');
                $table->longText('context_json')->nullable();
                $table->timestamp('last_active_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('web_chat_messages')) {
            Schema::create('web_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('session_id')->constrained('web_chat_sessions')->onDelete('cascade');
                $table->string('sender', 20)->index(); // user, bot, admin
                $table->string('intent', 80)->nullable()->index();
                $table->longText('message_text');
                $table->longText('payload_json')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('visa_inquiries')) {
            Schema::create('visa_inquiries', function (Blueprint $table) {
                $table->id();
                $table->string('session_token', 64)->unique();
                $table->string('channel_source', 30)->default('web')->index(); // web, whatsapp
                $table->string('customer_name', 150)->nullable();
                $table->string('customer_phone', 50)->nullable()->index();
                $table->string('service_type', 30)->nullable()->index(); // visa_only, visa_bus, visa_brn, visa_hotel
                $table->unsignedSmallInteger('pax_count')->default(0);
                $table->unsignedSmallInteger('makkah_days')->default(0);
                $table->unsignedSmallInteger('madinah_days')->default(0);
                $table->string('hotel_makkah', 150)->nullable();
                $table->string('hotel_madinah', 150)->nullable();
                $table->string('pricing_scheme', 30)->default('regular');
                $table->unsignedTinyInteger('negotiation_level')->default(0);
                $table->decimal('quoted_unit_usd', 10, 2)->default(0);
                $table->decimal('quoted_brn_sar_per_pax', 10, 2)->default(0);
                $table->decimal('quoted_hotel_sar_total', 15, 2)->default(0);
                $table->decimal('kurs_usd_idr', 12, 2)->default(0);
                $table->decimal('kurs_sar_idr', 12, 2)->default(0);
                $table->decimal('quoted_total_usd', 15, 2)->default(0);
                $table->decimal('quoted_total_sar', 15, 2)->default(0);
                $table->decimal('quoted_total_idr', 18, 2)->default(0);
                $table->string('status', 30)->default('new')->index(); // new, quoted, negotiating, handed_off, confirmed, cancelled
                $table->boolean('human_takeover')->default(false)->index();
                $table->timestamp('human_takeover_until')->nullable();
                $table->string('assigned_admin_name', 100)->nullable();
                $table->text('admin_notes')->nullable();
                $table->string('last_message_preview', 255)->nullable();
                $table->timestamp('last_message_at')->nullable()->index();
                $table->unsignedInteger('unread_admin_count')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('visa_inquiries');
    }
}
