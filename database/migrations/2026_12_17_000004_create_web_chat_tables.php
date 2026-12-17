<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWebChatTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('web_chat_sessions')) {
            Schema::create('web_chat_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_token', 64)->unique();
                $table->string('channel', 30)->index(); // b2b, hotel, ticketonly
                $table->string('visitor_name', 120)->nullable();
                $table->string('visitor_phone', 50)->nullable();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('access_mode', 20)->default('public'); // public, internal
                $table->longText('context_json')->nullable();
                $table->timestamp('last_active_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('web_chat_messages')) {
            Schema::create('web_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('session_id')->constrained('web_chat_sessions')->onDelete('cascade');
                $table->string('sender', 20)->index(); // user, bot
                $table->string('intent', 80)->nullable()->index();
                $table->longText('message_text');
                $table->longText('payload_json')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('web_chat_messages');
        Schema::dropIfExists('web_chat_sessions');
    }
}
