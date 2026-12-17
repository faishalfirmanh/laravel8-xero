<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class WebChatSession extends Model
{
    protected $table = 'web_chat_sessions';

    protected $fillable = [
        'session_token',
        'channel',
        'visitor_name',
        'visitor_phone',
        'user_id',
        'access_mode',
        'chat_status',
        'human_takeover',
        'human_takeover_until',
        'assigned_admin_name',
        'unread_admin_count',
        'last_message_preview',
        'context_json',
        'last_active_at',
    ];

    protected $casts = [
        'last_active_at'       => 'datetime',
        'human_takeover'       => 'boolean',
        'human_takeover_until' => 'datetime',
        'unread_admin_count'   => 'integer',
    ];

    public function isHumanTakeoverActive()
    {
        if (!$this->human_takeover) {
            return false;
        }
        if ($this->human_takeover_until && $this->human_takeover_until->isPast()) {
            return false;
        }
        return true;
    }

    public function messages()
    {
        return $this->hasMany(WebChatMessage::class, 'session_id')->orderBy('id', 'asc');
    }

    public function getContextArray()
    {
        if (empty($this->context_json)) {
            return [];
        }
        $decoded = json_decode($this->context_json, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function setContextArray(array $ctx)
    {
        $this->context_json = json_encode($ctx, JSON_UNESCAPED_UNICODE);
    }
}
