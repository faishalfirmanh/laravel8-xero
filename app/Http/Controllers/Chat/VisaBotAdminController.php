<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\Chat\VisaBusRateTier;
use App\Models\Chat\VisaInquiry;
use App\Models\Chat\VisaPricingConfig;
use App\Models\Chat\WebChatMessage;
use App\Models\Chat\WebChatSession;
use App\Services\Chat\Visa\FonnteWhatsappService;
use App\Services\Chat\Visa\VisaChatOrchestratorService;
use App\Services\Chat\Visa\VisaPricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class VisaBotAdminController extends Controller
{
    protected $pricing;
    protected $orchestrator;
    protected $fonnte;

    public function __construct(
        VisaPricingService $pricing,
        VisaChatOrchestratorService $orchestrator,
        FonnteWhatsappService $fonnte
    ) {
        $this->pricing = $pricing;
        $this->orchestrator = $orchestrator;
        $this->fonnte = $fonnte;
    }

    public function viewAdminPanel()
    {
        $this->pricing->ensureDefaults();
        $cfg = $this->pricing->getConfigs();
        return view('chat.visa_admin', [
            'companyName'   => isset($cfg['company_name']) ? $cfg['company_name'] : 'PT. An Namiroh Travelindo',
            'picName'       => isset($cfg['cs_pic_name']) ? $cfg['cs_pic_name'] : 'Raiza',
            'picPhone'      => isset($cfg['cs_pic_phone']) ? $cfg['cs_pic_phone'] : '6289682053296',
            'exchangeRates' => $this->pricing->getLiveExchangeRates(),
        ]);
    }

    public function listSessions(Request $request)
    {
        $this->pricing->ensureDefaults();
        $q = VisaInquiry::orderByDesc('last_message_at')->orderByDesc('id');

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $q->where('status', $request->input('status'));
        }
        if ($request->filled('channel') && $request->input('channel') !== 'all') {
            $q->where('channel_source', $request->input('channel'));
        }
        if ($request->filled('mode') && $request->input('mode') !== 'all') {
            if ($request->input('mode') === 'takeover') {
                $q->where('human_takeover', true);
            } elseif ($request->input('mode') === 'bot') {
                $q->where('human_takeover', false);
            }
        }
        if ($request->filled('search')) {
            $kw = trim((string) $request->input('search'));
            $q->where(function ($sub) use ($kw) {
                $sub->where('customer_name', 'like', '%' . $kw . '%')
                    ->orWhere('customer_phone', 'like', '%' . $kw . '%')
                    ->orWhere('session_token', 'like', '%' . $kw . '%')
                    ->orWhere('last_message_preview', 'like', '%' . $kw . '%');
            });
        }

        $limit = min(200, max(10, (int) $request->input('limit', 100)));
        $items = $q->limit($limit)->get()->map(function ($inq) {
            return [
                'id'                   => $inq->id,
                'session_token'        => $inq->session_token,
                'channel_source'       => $inq->channel_source,
                'customer_name'        => $inq->customer_name ?: 'Tamu Visa',
                'customer_phone'       => $inq->customer_phone,
                'service_type'         => $inq->service_type,
                'pax_count'            => $inq->pax_count,
                'makkah_days'          => $inq->makkah_days,
                'madinah_days'         => $inq->madinah_days,
                'quoted_unit_usd'      => $inq->quoted_unit_usd,
                'quoted_total_usd'     => $inq->quoted_total_usd,
                'quoted_total_sar'     => $inq->quoted_total_sar,
                'quoted_total_idr'     => $inq->quoted_total_idr,
                'status'               => $inq->status,
                'human_takeover'       => $inq->isHumanTakeoverActive(),
                'assigned_admin_name'  => $inq->assigned_admin_name,
                'admin_notes'          => $inq->admin_notes,
                'last_message_preview' => $inq->last_message_preview,
                'last_message_at'      => $inq->last_message_at ? $inq->last_message_at->format('d/m H:i') : '',
                'unread_admin_count'   => (int) $inq->unread_admin_count,
            ];
        });

        $stats = [
            'total'      => VisaInquiry::count(),
            'takeover'   => VisaInquiry::where('human_takeover', true)->count(),
            'handed_off' => VisaInquiry::where('status', 'handed_off')->count(),
            'confirmed'  => VisaInquiry::where('status', 'confirmed')->count(),
            'unread'     => (int) VisaInquiry::sum('unread_admin_count'),
        ];

        return response()->json(['status' => true, 'sessions' => $items, 'stats' => $stats]);
    }

    public function getSessionMessages($sessionToken, Request $request)
    {
        $session = WebChatSession::where('session_token', $sessionToken)->where('channel', 'visa')->first();
        if (!$session) {
            return response()->json(['status' => false, 'message' => 'Sesi chat tidak ditemukan.'], 404);
        }
        $inquiry = VisaInquiry::where('session_token', $sessionToken)->first();
        $afterId = (int) $request->input('after_id', 0);

        $msgQuery = WebChatMessage::where('session_id', $session->id)->orderBy('id', 'asc');
        if ($afterId > 0) {
            $msgQuery->where('id', '>', $afterId);
        }
        $messages = $msgQuery->get()->map(function ($m) {
            return [
                'id'           => $m->id,
                'sender'       => $m->sender,
                'intent'       => $m->intent,
                'message_text' => $m->message_text,
                'payload'      => $m->getPayloadArray(),
                'created_at'   => $m->created_at ? $m->created_at->format('d/m H:i') : '',
            ];
        });

        if ($inquiry && $request->boolean('mark_read', true) && (int) $inquiry->unread_admin_count > 0) {
            $inquiry->unread_admin_count = 0;
            $inquiry->save();
        }

        $ctx = $session->getContextArray();
        return response()->json([
            'status'   => true,
            'session'  => [
                'session_token' => $session->session_token,
                'visitor_name'  => $session->visitor_name,
                'visitor_phone' => $session->visitor_phone,
                'context'       => $ctx,
            ],
            'inquiry'  => $inquiry,
            'messages' => $messages,
        ]);
    }

    public function sendAdminReply($sessionToken, Request $request)
    {
        $text = trim((string) $request->input('message', ''));
        if ($text === '') {
            return response()->json(['status' => false, 'message' => 'Balasan tidak boleh kosong.'], 422);
        }

        $session = WebChatSession::where('session_token', $sessionToken)->where('channel', 'visa')->first();
        if (!$session) {
            return response()->json(['status' => false, 'message' => 'Sesi chat tidak ditemukan.'], 404);
        }

        $cfg = $this->pricing->getConfigs();
        $authUser = $request->user();
        $defaultAdmin = ($authUser && !empty($authUser->name))
            ? $authUser->name
            : (isset($cfg['cs_pic_name']) ? $cfg['cs_pic_name'] : 'Admin Visa');
        $adminName = trim((string) $request->input('admin_name', $defaultAdmin));
        if ($adminName === '') {
            $adminName = $defaultAdmin;
        }
        $pauseMinutes = (int) round((float) (isset($cfg['human_takeover_minutes']) ? $cfg['human_takeover_minutes'] : 60));

        $inquiry = $this->orchestrator->ensureInquiry($session, $session->access_mode === 'whatsapp' ? 'whatsapp' : 'web');
        $inquiry->human_takeover = true;
        $inquiry->human_takeover_until = $pauseMinutes > 0 ? Carbon::now()->addMinutes($pauseMinutes) : null;
        $inquiry->assigned_admin_name = $adminName;
        $inquiry->unread_admin_count = 0;

        $msg = WebChatMessage::create([
            'session_id'   => $session->id,
            'sender'       => 'admin',
            'intent'       => 'admin_reply',
            'message_text' => $text,
            'payload_json' => json_encode(['admin_name' => $adminName], JSON_UNESCAPED_UNICODE),
        ]);

        $inquiry->last_message_preview = '[Admin] ' . mb_substr($text, 0, 180);
        $inquiry->last_message_at = Carbon::now();
        $inquiry->save();

        $session->last_active_at = Carbon::now();
        $session->save();

        $waDispatch = null;
        if ($inquiry->channel_source === 'whatsapp' && !empty($inquiry->customer_phone)) {
            $waDispatch = $this->fonnte->sendText($inquiry->customer_phone, $text);
        }

        return response()->json([
            'status'      => true,
            'message'     => [
                'id'           => $msg->id,
                'sender'       => $msg->sender,
                'intent'       => $msg->intent,
                'message_text' => $msg->message_text,
                'payload'      => $msg->getPayloadArray(),
                'created_at'   => $msg->created_at ? $msg->created_at->format('d/m H:i') : '',
            ],
            'inquiry'     => $inquiry,
            'wa_dispatch' => $waDispatch,
        ]);
    }

    public function toggleTakeover($sessionToken, Request $request)
    {
        $inquiry = VisaInquiry::where('session_token', $sessionToken)->first();
        if (!$inquiry) {
            return response()->json(['status' => false, 'message' => 'Inquiry tidak ditemukan.'], 404);
        }
        $enable = $request->has('human_takeover') ? (bool) $request->input('human_takeover') : !$inquiry->isHumanTakeoverActive();
        $cfg = $this->pricing->getConfigs();
        $pauseMinutes = (int) round((float) (isset($cfg['human_takeover_minutes']) ? $cfg['human_takeover_minutes'] : 60));

        $inquiry->human_takeover = $enable;
        $inquiry->human_takeover_until = ($enable && $pauseMinutes > 0) ? Carbon::now()->addMinutes($pauseMinutes) : null;
        if ($enable && $request->filled('admin_name')) {
            $inquiry->assigned_admin_name = trim((string) $request->input('admin_name'));
        }
        $inquiry->save();

        return response()->json(['status' => true, 'human_takeover' => $inquiry->isHumanTakeoverActive(), 'inquiry' => $inquiry]);
    }

    public function updateInquiryStatus($sessionToken, Request $request)
    {
        $inquiry = VisaInquiry::where('session_token', $sessionToken)->first();
        if (!$inquiry) {
            return response()->json(['status' => false, 'message' => 'Inquiry tidak ditemukan.'], 404);
        }
        $allowed = ['new', 'quoted', 'negotiating', 'handed_off', 'confirmed', 'cancelled'];
        if ($request->filled('status') && in_array($request->input('status'), $allowed, true)) {
            $inquiry->status = $request->input('status');
        }
        if ($request->has('admin_notes')) {
            $inquiry->admin_notes = $request->input('admin_notes');
        }
        if ($request->filled('customer_name')) {
            $inquiry->customer_name = trim((string) $request->input('customer_name'));
        }
        if ($request->filled('customer_phone')) {
            $inquiry->customer_phone = trim((string) $request->input('customer_phone'));
        }
        $inquiry->save();
        return response()->json(['status' => true, 'inquiry' => $inquiry]);
    }

    public function createDemoSession(Request $request)
    {
        $name = trim((string) $request->input('customer_name', 'Agen Simulasi ' . rand(100, 999)));
        $phone = trim((string) $request->input('customer_phone', '62812' . rand(10000000, 99999999)));
        $initialMsg = trim((string) $request->input('message', 'Assalamualaikum, tarif visa only 2 pax berapa?'));
        $channel = $request->input('channel_source', 'web') === 'whatsapp' ? 'whatsapp' : 'web';

        $res = $this->orchestrator->handleIncomingMessage(null, $initialMsg, $channel, $name, $phone);
        return response()->json([
            'status'        => true,
            'session_token' => $res['session']->session_token,
            'inquiry'       => $res['inquiry'],
        ]);
    }

    public function getSettings()
    {
        $this->pricing->ensureDefaults();
        return response()->json([
            'status'         => true,
            'configs'        => VisaPricingConfig::orderBy('category')->orderBy('id')->get(),
            'bus_tiers'      => VisaBusRateTier::orderBy('rate_scheme')->orderBy('min_pax')->get(),
            'exchange_rates' => $this->pricing->getLiveExchangeRates(),
            'broadcast_text' => $this->pricing->generateBroadcastPromoText(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $this->pricing->ensureDefaults();
        $configs = $request->input('configs', []);
        if (is_array($configs)) {
            foreach ($configs as $item) {
                if (empty($item['config_key'])) {
                    continue;
                }
                $row = VisaPricingConfig::where('config_key', $item['config_key'])->first();
                if (!$row) {
                    continue;
                }
                if (array_key_exists('numeric_value', $item) && $item['numeric_value'] !== '' && $item['numeric_value'] !== null) {
                    $row->numeric_value = (float) $item['numeric_value'];
                }
                if (array_key_exists('value_text', $item)) {
                    $row->value_text = $item['value_text'];
                }
                $row->save();
            }
        }

        $tiers = $request->input('bus_tiers', []);
        if (is_array($tiers)) {
            foreach ($tiers as $t) {
                if (!empty($t['id'])) {
                    $tierRow = VisaBusRateTier::find($t['id']);
                    if ($tierRow) {
                        if (isset($t['min_pax'])) {
                            $tierRow->min_pax = (int) $t['min_pax'];
                        }
                        if (isset($t['max_pax'])) {
                            $tierRow->max_pax = (int) $t['max_pax'];
                        }
                        if (isset($t['price_usd_per_pax'])) {
                            $tierRow->price_usd_per_pax = (float) $t['price_usd_per_pax'];
                        }
                        if (isset($t['effective_label'])) {
                            $tierRow->effective_label = trim((string) $t['effective_label']);
                        }
                        if (array_key_exists('is_active', $t)) {
                            $tierRow->is_active = (bool) $t['is_active'];
                        }
                        $tierRow->save();
                    }
                } elseif (isset($t['min_pax'], $t['max_pax'], $t['price_usd_per_pax'])) {
                    VisaBusRateTier::create([
                        'rate_scheme'       => isset($t['rate_scheme']) ? $t['rate_scheme'] : 'regular',
                        'min_pax'           => (int) $t['min_pax'],
                        'max_pax'           => (int) $t['max_pax'],
                        'price_usd_per_pax' => (float) $t['price_usd_per_pax'],
                        'effective_label'   => isset($t['effective_label']) ? $t['effective_label'] : 'CUSTOM',
                        'notes'             => isset($t['notes']) ? $t['notes'] : null,
                        'is_active'         => true,
                    ]);
                }
            }
        }

        return response()->json([
            'status'         => true,
            'message'        => 'Pengaturan tarif Visa berhasil disimpan.',
            'broadcast_text' => $this->pricing->generateBroadcastPromoText(),
        ]);
    }

    public function deleteBusTier($id)
    {
        $tier = VisaBusRateTier::find($id);
        if (!$tier) {
            return response()->json(['status' => false, 'message' => 'Tier tidak ditemukan.'], 404);
        }
        $tier->delete();
        return response()->json(['status' => true, 'message' => 'Tier berhasil dihapus.']);
    }

    public function getBroadcastPromo()
    {
        $this->pricing->ensureDefaults();
        return response()->json(['status' => true, 'broadcast_text' => $this->pricing->generateBroadcastPromoText()]);
    }
}
