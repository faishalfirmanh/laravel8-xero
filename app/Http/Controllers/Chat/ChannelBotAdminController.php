<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\Chat\AirlineTicketRate;
use App\Models\Chat\B2bCostConfig;
use App\Models\Chat\B2bPackageRequest;
use App\Models\Chat\WebChatMessage;
use App\Models\Chat\WebChatSession;
use App\Models\Hotel\HotelRateOffer;
use App\Services\Chat\B2bPricingService;
use App\Services\Chat\ChatOrchestratorService;
use App\Services\Chat\HotelChatQueryService;
use App\Services\Chat\TicketOnlyChatQueryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChannelBotAdminController extends Controller
{
    const VALID_CHANNELS = ['b2b', 'hotel', 'ticketonly'];

    protected $b2bPricing;
    protected $hotelQuery;
    protected $ticketQuery;
    protected $orchestrator;

    public function __construct(
        B2bPricingService $b2bPricing,
        HotelChatQueryService $hotelQuery,
        TicketOnlyChatQueryService $ticketQuery,
        ChatOrchestratorService $orchestrator
    ) {
        $this->b2bPricing   = $b2bPricing;
        $this->hotelQuery   = $hotelQuery;
        $this->ticketQuery  = $ticketQuery;
        $this->orchestrator = $orchestrator;
    }

    public function viewB2bAdmin()
    {
        return $this->renderAdminView('b2b');
    }

    public function viewHotelAdmin()
    {
        return $this->renderAdminView('hotel');
    }

    public function viewTicketOnlyAdmin()
    {
        return $this->renderAdminView('ticketonly');
    }

    protected function renderAdminView($channel)
    {
        $kurs = $this->b2bPricing->getActiveKursSar();
        $metaMap = [
            'b2b' => [
                'title'      => 'Admin Multi-Chat B2B Request Paket',
                'icon'       => 'fa-handshake',
                'pic_name'   => 'Admin B2B',
                'public_url' => url('/chat/b2b'),
                'manage_tab' => 'Biaya B2B & Request',
                'extra_link' => ['label' => 'Kurs SAR', 'url' => url('/travel/admin/config/currency')],
            ],
            'hotel' => [
                'title'      => 'Admin Multi-Chat Hotel Namiroh',
                'icon'       => 'fa-hotel',
                'pic_name'   => 'Admin Hotel',
                'public_url' => url('/chat/hotel'),
                'manage_tab' => 'Tarif Kamar Hotel',
                'extra_link' => ['label' => 'Dashboard Namiroh Hotel', 'url' => url('/namiroh-hotel')],
            ],
            'ticketonly' => [
                'title'      => 'Admin Multi-Chat Ticket Only',
                'icon'       => 'fa-plane-departure',
                'pic_name'   => 'Admin Tiket',
                'public_url' => url('/chat/ticketonly'),
                'manage_tab' => 'Rate Sheet Maskapai & COA 4100',
                'extra_link' => ['label' => 'Laporan COA 4100', 'url' => url('/travel/admin/report/rep-payment-coa')],
            ],
        ];

        return view('chat.channel_admin', [
            'channel' => $channel,
            'meta'    => $metaMap[$channel],
            'kursSar' => $kurs['kurs'],
        ]);
    }

    protected function validateChannel($channel)
    {
        $ch = strtolower((string) $channel);
        return in_array($ch, self::VALID_CHANNELS, true) ? $ch : null;
    }

    protected function formatSessionSummary(WebChatSession $s)
    {
        $defaultLabel = $s->channel === 'hotel' ? 'Tamu Hotel' : ($s->channel === 'ticketonly' ? 'Tamu Tiket' : 'Agen B2B');
        return [
            'id'                   => $s->id,
            'session_token'        => $s->session_token,
            'channel'              => $s->channel,
            'customer_name'        => $s->visitor_name ?: $defaultLabel . ' #' . $s->id,
            'customer_phone'       => $s->visitor_phone,
            'status'               => $s->chat_status ?: 'new',
            'human_takeover'       => $s->isHumanTakeoverActive(),
            'assigned_admin_name'  => $s->assigned_admin_name,
            'unread_admin_count'   => (int) $s->unread_admin_count,
            'last_message_preview' => $s->last_message_preview ?: '-',
            'last_message_at'      => $s->last_active_at ? $s->last_active_at->format('d/m H:i') : ($s->updated_at ? $s->updated_at->format('d/m H:i') : ''),
        ];
    }

    public function listSessions($channel, Request $request)
    {
        $ch = $this->validateChannel($channel);
        if (!$ch) {
            return response()->json(['status' => false, 'message' => 'Channel tidak valid'], 404);
        }

        $q = WebChatSession::where('channel', $ch)->orderByDesc('last_active_at')->orderByDesc('id');
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $q->where('chat_status', $request->input('status'));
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
                $sub->where('visitor_name', 'like', '%' . $kw . '%')
                    ->orWhere('visitor_phone', 'like', '%' . $kw . '%')
                    ->orWhere('session_token', 'like', '%' . $kw . '%')
                    ->orWhere('last_message_preview', 'like', '%' . $kw . '%');
            });
        }

        $items = $q->limit(150)->get()->map(function ($s) {
            return $this->formatSessionSummary($s);
        })->values()->all();

        return response()->json([
            'status'   => true,
            'channel'  => $ch,
            'sessions' => $items,
            'stats'    => [
                'total'      => WebChatSession::where('channel', $ch)->count(),
                'takeover'   => WebChatSession::where('channel', $ch)->where('human_takeover', true)->count(),
                'handed_off' => WebChatSession::where('channel', $ch)->where('chat_status', 'handed_off')->count(),
            ],
        ]);
    }

    public function getSessionMessages($channel, $sessionToken, Request $request)
    {
        $ch = $this->validateChannel($channel);
        if (!$ch) {
            return response()->json(['status' => false, 'message' => 'Channel tidak valid'], 404);
        }
        $session = WebChatSession::where('channel', $ch)->where('session_token', $sessionToken)->first();
        if (!$session) {
            return response()->json(['status' => false, 'message' => 'Sesi tidak ditemukan'], 404);
        }

        $afterId = (int) $request->query('after_id', 0);
        if ($session->unread_admin_count > 0) {
            $session->unread_admin_count = 0;
            $session->save();
        }

        $msgs = WebChatMessage::where('session_id', $session->id)
            ->when($afterId > 0, function ($q) use ($afterId) {
                $q->where('id', '>', $afterId);
            })
            ->orderBy('id', 'asc')
            ->limit(120)
            ->get()
            ->map(function ($m) {
                return [
                    'id'           => $m->id,
                    'sender'       => $m->sender,
                    'intent'       => $m->intent,
                    'message_text' => $m->message_text,
                    'payload'      => $m->getPayloadArray(),
                    'created_at'   => $m->created_at ? $m->created_at->format('d/m H:i') : '',
                ];
            })->values()->all();

        return response()->json([
            'status'   => true,
            'session'  => $this->formatSessionSummary($session),
            'messages' => $msgs,
        ]);
    }

    public function sendAdminReply($channel, $sessionToken, Request $request)
    {
        $ch = $this->validateChannel($channel);
        if (!$ch) {
            return response()->json(['status' => false, 'message' => 'Channel tidak valid'], 404);
        }
        $text = trim((string) $request->input('message', ''));
        if ($text === '') {
            return response()->json(['status' => false, 'message' => 'Balasan tidak boleh kosong'], 422);
        }
        $session = WebChatSession::where('channel', $ch)->where('session_token', $sessionToken)->first();
        if (!$session) {
            return response()->json(['status' => false, 'message' => 'Sesi tidak ditemukan'], 404);
        }

        $defaultAdmin = $ch === 'hotel' ? 'Admin Hotel' : ($ch === 'ticketonly' ? 'Admin Tiket' : 'Admin B2B');
        $adminName = trim((string) $request->input('admin_name', $defaultAdmin)) ?: $defaultAdmin;

        $session->human_takeover = true;
        $session->human_takeover_until = Carbon::now()->addMinutes(60);
        $session->assigned_admin_name = $adminName;
        $session->unread_admin_count = 0;
        $session->last_message_preview = '[Admin] ' . mb_substr($text, 0, 180);
        $session->last_active_at = Carbon::now();
        $session->save();

        $msg = WebChatMessage::create([
            'session_id'   => $session->id,
            'sender'       => 'admin',
            'intent'       => 'admin_reply',
            'message_text' => $text,
            'payload_json' => json_encode(['admin_name' => $adminName], JSON_UNESCAPED_UNICODE),
        ]);

        return response()->json([
            'status'  => true,
            'session' => $this->formatSessionSummary($session),
            'message' => [
                'id'           => $msg->id,
                'sender'       => $msg->sender,
                'intent'       => $msg->intent,
                'message_text' => $msg->message_text,
                'payload'      => $msg->getPayloadArray(),
                'created_at'   => $msg->created_at ? $msg->created_at->format('d/m H:i') : '',
            ],
        ]);
    }

    public function toggleTakeover($channel, $sessionToken, Request $request)
    {
        $ch = $this->validateChannel($channel);
        $session = $ch ? WebChatSession::where('channel', $ch)->where('session_token', $sessionToken)->first() : null;
        if (!$session) {
            return response()->json(['status' => false, 'message' => 'Sesi tidak ditemukan'], 404);
        }
        $enable = $request->has('human_takeover') ? (bool) $request->input('human_takeover') : !$session->isHumanTakeoverActive();
        $session->human_takeover = $enable;
        $session->human_takeover_until = $enable ? Carbon::now()->addMinutes(60) : null;
        if ($enable && $request->filled('admin_name')) {
            $session->assigned_admin_name = trim((string) $request->input('admin_name'));
        }
        $session->save();

        return response()->json(['status' => true, 'session' => $this->formatSessionSummary($session)]);
    }

    public function updateSessionStatus($channel, $sessionToken, Request $request)
    {
        $ch = $this->validateChannel($channel);
        $session = $ch ? WebChatSession::where('channel', $ch)->where('session_token', $sessionToken)->first() : null;
        if (!$session) {
            return response()->json(['status' => false, 'message' => 'Sesi tidak ditemukan'], 404);
        }
        $allowed = ['new', 'quoted', 'negotiating', 'handed_off', 'confirmed', 'cancelled'];
        $st = (string) $request->input('status', 'new');
        if (!in_array($st, $allowed, true)) {
            return response()->json(['status' => false, 'message' => 'Status tidak valid'], 422);
        }
        $session->chat_status = $st;
        $session->save();
        return response()->json(['status' => true, 'session' => $this->formatSessionSummary($session)]);
    }

    public function createDemoSession($channel)
    {
        $ch = $this->validateChannel($channel);
        if (!$ch) {
            return response()->json(['status' => false, 'message' => 'Channel tidak valid'], 404);
        }
        $token = 'demo_' . $ch . '_' . Str::random(10);
        $demos = [
            'b2b'        => ['name' => 'Simulasi Agen B2B', 'msg' => 'Hitung 35 pax free 1 Lion SUB-JED 12 hari Madinah Amjad 4 malam Makkah Matheer Jiwar 6 malam + Thaif'],
            'hotel'      => ['name' => 'Simulasi Tamu Hotel', 'msg' => 'Estimasi harga hotel Matheer Jiwar 5 malam 10 kamar quad'],
            'ticketonly' => ['name' => 'Simulasi Agen Tiket', 'msg' => 'Harga tiket Lion Air SUB 35 pax'],
        ];
        $session = WebChatSession::create([
            'session_token'  => $token,
            'channel'        => $ch,
            'visitor_name'   => $demos[$ch]['name'],
            'visitor_phone'  => '0812' . rand(10000000, 99999999),
            'access_mode'    => 'public',
            'chat_status'    => 'new',
            'last_active_at' => Carbon::now(),
        ]);
        $this->orchestrator->handleMessage($session, $demos[$ch]['msg']);
        $session->refresh();
        return response()->json(['status' => true, 'session' => $this->formatSessionSummary($session)]);
    }

    public function getManageData($channel, Request $request)
    {
        $ch = $this->validateChannel($channel);
        if (!$ch) {
            return response()->json(['status' => false, 'message' => 'Channel tidak valid'], 404);
        }

        if ($ch === 'b2b') {
            $this->b2bPricing->ensureDefaultConfigs();
            $configs = B2bCostConfig::orderBy('category')->orderBy('id')->get();
            $requests = B2bPackageRequest::orderByRaw("CASE WHEN source_sheet = 'chat' THEN 0 ELSE 1 END")
                ->orderByDesc('id')->limit(60)->get();
            return response()->json(['status' => true, 'channel' => 'b2b', 'configs' => $configs, 'requests' => $requests]);
        }

        if ($ch === 'hotel') {
            app(\App\Services\Chat\HotelSalesChatService::class)->ensureDefaults();
            $kw = trim((string) $request->query('search', ''));
            $q = HotelRateOffer::query();
            if ($kw !== '') {
                $q->where('hotel_name', 'like', '%' . $kw . '%')->orWhere('city', 'like', '%' . $kw . '%')->orWhere('area_zone', 'like', '%' . $kw . '%');
            }
            $offers = $q->orderByDesc('updated_at')->limit(120)->get();
            $orders = Schema::hasTable('hotel_chat_orders') ? \App\Models\Chat\HotelChatOrder::orderByDesc('id')->limit(60)->get() : [];
            $salesConfigs = Schema::hasTable('hotel_sales_configs') ? \App\Models\Chat\HotelSalesConfig::orderBy('id')->get() : [];
            return response()->json([
                'status'        => true,
                'channel'       => 'hotel',
                'offers'        => $offers,
                'orders'        => $orders,
                'sales_configs' => $salesConfigs,
                'meta'          => $this->hotelQuery->getMetaSummary(),
            ]);
        }

        $kw = trim((string) $request->query('search', ''));
        $q = AirlineTicketRate::query();
        if ($kw !== '') {
            $q->where(function ($sub) use ($kw) {
                $sub->where('airline_name', 'like', '%' . $kw . '%')
                    ->orWhere('origin_airport', 'like', '%' . $kw . '%')
                    ->orWhere('route_pattern', 'like', '%' . $kw . '%')
                    ->orWhere('period_label', 'like', '%' . $kw . '%');
            });
        }
        $rates = $q->orderByDesc('id')->limit(120)->get();
        return response()->json(['status' => true, 'channel' => 'ticketonly', 'rates' => $rates, 'coa_summary' => $this->ticketQuery->getInternalTicketCoaSummary()]);
    }

    public function saveManageData($channel, Request $request)
    {
        $ch = $this->validateChannel($channel);
        if (!$ch) {
            return response()->json(['status' => false, 'message' => 'Channel tidak valid'], 404);
        }

        if ($ch === 'b2b') {
            $items = $request->input('configs', []);
            if (is_array($items)) {
                foreach ($items as $k => $val) {
                    if (is_numeric($val)) {
                        B2bCostConfig::where('config_key', $k)->update(['numeric_value' => (float) $val]);
                    }
                }
            }
            if ($request->filled('request_id') && $request->filled('request_status')) {
                B2bPackageRequest::where('id', (int) $request->input('request_id'))
                    ->update(['status' => (string) $request->input('request_status')]);
            }
            return response()->json(['status' => true, 'message' => 'Pengaturan B2B berhasil disimpan']);
        }

        if ($ch === 'hotel') {
            if ($request->filled('order_id')) {
                $upd = [];
                if ($request->filled('order_status')) {
                    $upd['status'] = (string) $request->input('order_status');
                }
                if ($request->has('invoice_number')) {
                    $upd['invoice_number'] = trim((string) $request->input('invoice_number')) ?: null;
                }
                \App\Models\Chat\HotelChatOrder::where('id', (int) $request->input('order_id'))->update($upd);
                return response()->json(['status' => true, 'message' => 'Status order hotel diperbarui']);
            }
            if ($request->has('sales_configs') && is_array($request->input('sales_configs'))) {
                foreach ($request->input('sales_configs') as $k => $v) {
                    $row = \App\Models\Chat\HotelSalesConfig::where('config_key', $k)->first();
                    if ($row) {
                        if ($row->unit === 'TEXT') {
                            $row->text_value = trim((string) $v);
                        } else {
                            $row->numeric_value = (float) $v;
                        }
                        $row->save();
                    }
                }
                return response()->json(['status' => true, 'message' => 'Pengaturan jualan hotel disimpan']);
            }
            $id = $request->input('id');
            $data = [
                'hotel_name'       => trim((string) $request->input('hotel_name', '')),
                'city'             => strtoupper((string) $request->input('city', 'MAKKAH')),
                'area_zone'        => strtoupper(trim((string) $request->input('area_zone', ''))) ?: null,
                'season_period'    => trim((string) $request->input('season_period', 'Reguler 1448H')),
                'meal_plan'        => strtoupper(trim((string) $request->input('meal_plan', 'FB'))),
                'season_category'  => strtoupper(trim((string) $request->input('season_category', 'REGULER'))),
                'rate_dbl_sar'     => (float) $request->input('rate_dbl_sar', 0),
                'rate_trpl_sar'    => (float) $request->input('rate_trpl_sar', 0),
                'rate_quad_sar'    => (float) $request->input('rate_quad_sar', 0),
                'rate_quint_sar'   => (float) $request->input('rate_quint_sar', 0),
                'rate_dbl_ro_sar'  => (float) $request->input('rate_dbl_ro_sar', 0),
                'max_discount_sar' => (float) $request->input('max_discount_sar', 5),
                'notes'            => trim((string) $request->input('notes', '')) ?: null,
            ];
            if ($data['hotel_name'] === '') {
                return response()->json(['status' => false, 'message' => 'Nama hotel wajib diisi'], 422);
            }
            $offer = $id ? HotelRateOffer::find($id) : null;
            if ($offer) {
                $offer->update($data);
            } else {
                $offer = HotelRateOffer::create($data);
            }
            return response()->json(['status' => true, 'message' => 'Tarif hotel tersimpan', 'item' => $offer]);
        }

        $id = $request->input('id');
        $data = [
            'airline_name'         => strtoupper(trim((string) $request->input('airline_name', ''))),
            'vendor_source'        => trim((string) $request->input('vendor_source', '')) ?: null,
            'origin_airport'       => strtoupper(trim((string) $request->input('origin_airport', ''))) ?: null,
            'route_pattern'        => strtoupper(trim((string) $request->input('route_pattern', ''))) ?: null,
            'duration_label'       => trim((string) $request->input('duration_label', '')) ?: null,
            'period_label'         => trim((string) $request->input('period_label', '1448H')),
            'price_type'           => strtoupper(trim((string) $request->input('price_type', 'PUBLISH'))),
            'nett_price_idr'       => $request->filled('nett_price_idr') ? (float) $request->input('nett_price_idr') : null,
            'publish_price_idr'    => $request->filled('publish_price_idr') ? (float) $request->input('publish_price_idr') : null,
            'source_updated_label' => date('d/m/Y'),
            'is_active'            => true,
        ];
        if ($data['airline_name'] === '') {
            return response()->json(['status' => false, 'message' => 'Nama maskapai wajib diisi'], 422);
        }
        $rate = $id ? AirlineTicketRate::find($id) : null;
        if ($rate) {
            $rate->update($data);
        } else {
            $rate = AirlineTicketRate::create($data);
        }
        return response()->json(['status' => true, 'message' => 'Tarif maskapai tersimpan', 'item' => $rate]);
    }

    public function deleteManageItem($channel, $id)
    {
        $ch = $this->validateChannel($channel);
        if ($ch === 'hotel') {
            HotelRateOffer::where('id', (int) $id)->delete();
            return response()->json(['status' => true, 'message' => 'Tarif hotel dihapus']);
        }
        if ($ch === 'ticketonly') {
            AirlineTicketRate::where('id', (int) $id)->delete();
            return response()->json(['status' => true, 'message' => 'Tarif maskapai dihapus']);
        }
        return response()->json(['status' => false, 'message' => 'Tidak didukung'], 400);
    }
}
