<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Services\Chat\Visa\FonnteWhatsappService;
use App\Services\Chat\Visa\VisaChatOrchestratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FonnteVisaWebhookController extends Controller
{
    protected $orchestrator;
    protected $fonnte;

    public function __construct(VisaChatOrchestratorService $orchestrator, FonnteWhatsappService $fonnte)
    {
        $this->orchestrator = $orchestrator;
        $this->fonnte = $fonnte;
    }

    public function handleWebhook(Request $request)
    {
        $payload = $request->all();
        Log::info('FonnteVisaWebhook incoming', ['raw' => $payload]);

        // Optional shared secret validation if configured in .env
        $expectedSecret = env('FONNTE_VISA_WEBHOOK_SECRET');
        if (!empty($expectedSecret)) {
            $provided = $request->header('X-Webhook-Secret') ?: $request->input('secret');
            if ($provided !== $expectedSecret) {
                return response()->json(['status' => false, 'message' => 'Invalid webhook secret'], 403);
            }
        }

        // Ignore group chats by default to avoid spamming WA groups
        $isGroup = !empty($payload['isGroup']) && ($payload['isGroup'] === true || $payload['isGroup'] === 'true' || $payload['isGroup'] === 1);
        if ($isGroup) {
            return response()->json(['status' => true, 'ignored' => 'group_message']);
        }

        $sender = preg_replace('/[^0-9]/', '', (string) (isset($payload['sender']) ? $payload['sender'] : ''));
        $message = trim((string) (isset($payload['message']) ? $payload['message'] : ''));
        $pushName = trim((string) (isset($payload['name']) ? $payload['name'] : ''));
        $device = isset($payload['device']) ? (string) $payload['device'] : null;

        if ($sender === '' || $message === '') {
            return response()->json(['status' => true, 'ignored' => 'empty_sender_or_message']);
        }

        $sessionToken = 'wa_visa_' . $sender;
        $res = $this->orchestrator->handleIncomingMessage(
            $sessionToken,
            $message,
            'whatsapp',
            $pushName !== '' ? $pushName : ('WA ' . $sender),
            $sender
        );

        if (!empty($res['bot_paused']) || empty($res['bot_message'])) {
            return response()->json([
                'status'     => true,
                'bot_paused' => true,
                'session'    => $sessionToken,
            ]);
        }

        $sendResult = $this->fonnte->sendText($sender, $res['bot_message']->message_text, $device);

        return response()->json([
            'status'      => true,
            'session'     => $sessionToken,
            'bot_replied' => true,
            'fonnte'      => $sendResult,
        ]);
    }
}
