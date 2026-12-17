<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdminFieldsToWebChatSessionsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('web_chat_sessions')) {
            Schema::table('web_chat_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('web_chat_sessions', 'chat_status')) {
                    $table->string('chat_status', 30)->default('new')->after('access_mode')->index();
                }
                if (!Schema::hasColumn('web_chat_sessions', 'human_takeover')) {
                    $table->boolean('human_takeover')->default(false)->after('chat_status')->index();
                }
                if (!Schema::hasColumn('web_chat_sessions', 'human_takeover_until')) {
                    $table->timestamp('human_takeover_until')->nullable()->after('human_takeover');
                }
                if (!Schema::hasColumn('web_chat_sessions', 'assigned_admin_name')) {
                    $table->string('assigned_admin_name', 80)->nullable()->after('human_takeover_until');
                }
                if (!Schema::hasColumn('web_chat_sessions', 'unread_admin_count')) {
                    $table->unsignedInteger('unread_admin_count')->default(0)->after('assigned_admin_name');
                }
                if (!Schema::hasColumn('web_chat_sessions', 'last_message_preview')) {
                    $table->string('last_message_preview', 255)->nullable()->after('unread_admin_count');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('web_chat_sessions')) {
            Schema::table('web_chat_sessions', function (Blueprint $table) {
                foreach (['last_message_preview', 'unread_admin_count', 'assigned_admin_name', 'human_takeover_until', 'human_takeover', 'chat_status'] as $col) {
                    if (Schema::hasColumn('web_chat_sessions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
}
