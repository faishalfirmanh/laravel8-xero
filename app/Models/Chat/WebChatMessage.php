<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class WebChatMessage extends Model
{
    protected $table = 'web_chat_messages';

    protected $fillable = [
        'session_id',
        'sender',
        'intent',
        'message_text',
        'payload_json',
    ];

    public function session()
    {
        return $this->belongsTo(WebChatSession::class, 'session_id');
    }

    public function getPayloadArray()
    {
        if (empty($this->payload_json)) {
            return null;
        }
        $decoded = json_decode($this->payload_json, true);
        return is_array($decoded) ? $decoded : null;
    }
}
