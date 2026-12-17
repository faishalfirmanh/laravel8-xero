<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\Chat\VisaInquiry;
use App\Models\Chat\WebChatMessage;
use App\Models\Chat\WebChatSession;
use App\Services\Chat\Visa\VisaChatOrchestratorService;
use App\Services\Chat\Visa\VisaPricingService;
use Illuminate\Http\Request;

class VisaChatPublicController extends Controller
{
    protected $orchestrator;
    protected $pricing;

    public function __construct(VisaChatOrchestratorService $orchestrator, VisaPricingService $pricing)
    {
        $this->orchestrator = $orchestrator;
        $this->pricing = $pricing;
    }

    public function viewChat()
    {
        $this->pricing->ensureDefaults();
        $cfg = $this->pricing->getConfigs();
        return view('chat.visa_public', [
            'companyName'   => isset($cfg['company_name']) ? $cfg['company_name'] : 'PT. An Namiroh Travelindo',
            'picName'       => isset($cfg['cs_pic_name']) ? $cfg['cs_pic_name'] : 'Raiza',
            'picPhone'      => isset($cfg['cs_pic_phone']) ? $cfg['cs_pic_phone'] : '6289682053296',
            'exchangeRates' => $this->pricing->getLiveExchangeRates(),
        ]);
    }

    protected function formatMsg($m)
    {
        if (!$m) {
            return null;
        }
        return [
            'id' => $m->id, 'sender' => $m->sender, 'intent' => $m->intent,
            'message_text' => $m->message_text, 'payload' => $m->getPayloadArray(),
            'created_at' => $m->created_at ? $m->created_at->format('H:i') : '',
        ];
    }

    public function startSession(Request $request)
    {
        $boot = $this->orchestrator->startOrResumeSession(
            $request->input('session_token'), 'web',
            $request->input('visitor_name'), $request->input('visitor_phone')
        );
        $session = $boot['session'];
        $inquiry = $boot['inquiry'];
        $messages = WebChatMessage::where('session_id', $session->id)->orderBy('id', 'asc')->get()->map(function ($m) {
            return $this->formatMsg($m);
        });

        return response()->json([
            'status' => true, 'session_token' => $session->session_token,
            'visitor_name' => $session->visitor_name, 'visitor_phone' => $session->visitor_phone,
            'human_takeover' => $inquiry->isHumanTakeoverActive(), 'inquiry' => $inquiry,
            'messages' => $messages, 'quick_replies' => $this->orchestrator->defaultQuickReplies(),
            'exchange_rates' => $this->pricing->getLiveExchangeRates(),
        ]);
    }

    public function sendMessage(Request $request)
    {
        $message = trim((string) $request->input('message', ''));
        if ($message === '') {
            return response()->json(['status' => false, 'message' => 'Pesan tidak boleh kosong.'], 422);
        }
        $res = $this->orchestrator->handleIncomingMessage(
            $request->input('session_token'), $message, 'web',
            $request->input('visitor_name'), $request->input('visitor_phone')
        );
        return response()->json([
            'status' => true, 'session_token' => $res['session']->session_token,
            'user_message' => $this->formatMsg($res['user_message']),
            'bot_message' => $this->formatMsg($res['bot_message']),
            'bot_paused' => $res['bot_paused'], 'quote' => $res['quote'],
            'quick_replies' => $res['quick_replies'], 'wa_url' => isset($res['wa_url']) ? $res['wa_url'] : null,
            'inquiry' => $res['inquiry'],
        ]);
    }

    public function pollMessages(Request $request)
    {
        $token = (string) $request->input('session_token', '');
        $afterId = (int) $request->input('after_id', 0);
        $session = $token !== '' ? WebChatSession::where('session_token', $token)->where('channel', 'visa')->first() : null;
        if (!$session) {
            return response()->json(['status' => false, 'messages' => []]);
        }
        $inquiry = VisaInquiry::where('session_token', $token)->first();
        $newMsgs = WebChatMessage::where('session_id', $session->id)->where('id', '>', $afterId)->orderBy('id', 'asc')->get()->map(function ($m) {
            return $this->formatMsg($m);
        });
        return response()->json([
            'status' => true, 'human_takeover' => $inquiry ? $inquiry->isHumanTakeoverActive() : false, 'messages' => $newMsgs,
        ]);
    }

    public function calculate(Request $request)
    {
        $this->pricing->ensureDefaults();
        return response()->json(['status' => true, 'quote' => $this->pricing->calculate($request->all())]);
    }

    public function submitLead(Request $request)
    {
        $name = trim((string) $request->input('customer_name', ''));
        $phone = trim((string) $request->input('customer_phone', ''));
        $boot = $this->orchestrator->startOrResumeSession($request->input('session_token') ?: null, 'web', $name ?: null, $phone ?: null);
        $inquiry = $boot['inquiry'];
        if ($name !== '') {
            $inquiry->customer_name = $name;
            $boot['session']->visitor_name = $name;
        }
        if ($phone !== '') {
            $inquiry->customer_phone = $phone;
            $boot['session']->visitor_phone = $phone;
        }
        $inquiry->status = 'handed_off';
        $inquiry->save();
        $boot['session']->save();
        return response()->json(['status' => true, 'inquiry' => $inquiry]);
    }
}
