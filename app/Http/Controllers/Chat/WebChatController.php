<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\Chat\B2bPackageRequest;
use App\Models\Chat\WebChatMessage;
use App\Models\Chat\WebChatSession;
use App\Services\Chat\B2bPricingService;
use App\Services\Chat\ChatOrchestratorService;
use App\Services\Chat\HotelChatQueryService;
use App\Services\Chat\RequestAgentExcelImportService;
use App\Services\Chat\TicketOnlyChatQueryService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WebChatController extends Controller
{
    use ApiResponse;

    protected $orchestrator;
    protected $b2bPricing;
    protected $hotelQuery;
    protected $ticketQuery;
    protected $excelImporter;

    const VALID_CHANNELS = ['b2b', 'hotel', 'ticketonly'];

    public function __construct(
        ChatOrchestratorService $orchestrator,
        B2bPricingService $b2bPricing,
        HotelChatQueryService $hotelQuery,
        TicketOnlyChatQueryService $ticketQuery,
        RequestAgentExcelImportService $excelImporter
    ) {
        $this->orchestrator  = $orchestrator;
        $this->b2bPricing    = $b2bPricing;
        $this->hotelQuery    = $hotelQuery;
        $this->ticketQuery   = $ticketQuery;
        $this->excelImporter = $excelImporter;
    }

    public function b2b(Request $request)
    {
        return $this->renderChannelView('b2b', $request);
    }

    public function hotel(Request $request)
    {
        return $this->renderChannelView('hotel', $request);
    }

    public function ticketonly(Request $request)
    {
        return $this->renderChannelView('ticketonly', $request);
    }

    protected function renderChannelView($channel, Request $request)
    {
        $meta = $this->buildChannelMeta($channel);
        return view('chat.portal', [
            'channel'     => $channel,
            'channelMeta' => $meta,
            'isInternal'  => $this->resolveInternalAccess($request),
        ]);
    }

    protected function resolveInternalAccess(Request $request)
    {
        if (Auth::check()) {
            return true;
        }
        try {
            if ($request->user('sanctum')) {
                return true;
            }
        } catch (\Throwable $e) {
        }
        $key = (string) ($request->header('X-Internal-Key') ?: $request->input('internal_key', ''));
        if ($key !== '' && $key === 'TubrukGajah2019#') {
            return true;
        }
        return false;
    }

    protected function resolveOrCreateSession(Request $request, $channel)
    {
        $token = trim((string) ($request->input('session_token') ?: $request->header('X-Chat-Session', '')));
        if ($token === '' || strlen($token) < 12) {
            $token = Str::random(32);
        }
        $isInternal = $this->resolveInternalAccess($request);
        $userId = Auth::id();

        $session = WebChatSession::firstOrCreate(
            ['session_token' => $token],
            [
                'channel'        => $channel,
                'visitor_name'   => $request->input('visitor_name') ? mb_substr(trim((string) $request->input('visitor_name')), 0, 120) : null,
                'visitor_phone'  => $request->input('visitor_phone') ? mb_substr(trim((string) $request->input('visitor_phone')), 0, 50) : null,
                'user_id'        => $userId,
                'access_mode'    => $isInternal ? 'internal' : 'public',
                'last_active_at' => Carbon::now(),
            ]
        );

        $dirty = false;
        if ($session->channel !== $channel) {
            $session->channel = $channel;
            $dirty = true;
        }
        if ($request->filled('visitor_name')) {
            $session->visitor_name = mb_substr(trim((string) $request->input('visitor_name')), 0, 120);
            $dirty = true;
        }
        if ($request->filled('visitor_phone')) {
            $session->visitor_phone = mb_substr(trim((string) $request->input('visitor_phone')), 0, 50);
            $dirty = true;
        }
        $newMode = $isInternal ? 'internal' : 'public';
        if ($session->access_mode !== $newMode) {
            $session->access_mode = $newMode;
            $dirty = true;
        }
        if ($dirty) {
            $session->save();
        }
        return $session;
    }

    public function sendMessage(Request $request, $channel)
    {
        $channel = strtolower((string) $channel);
        if (!in_array($channel, self::VALID_CHANNELS, true)) {
            return $this->error('Channel chat tidak valid', 404);
        }
        $v = Validator::make($request->all(), [
            'message' => 'required|string|max:2000',
        ]);
        if ($v->fails()) {
            return $this->error($v->errors()->first(), 422);
        }

        $session = $this->resolveOrCreateSession($request, $channel);
        $reply = $this->orchestrator->handleMessage($session, $request->input('message'));

        return $this->success([
            'session_token' => $session->session_token,
            'access_mode'   => $session->access_mode,
            'reply'         => $reply,
        ], 'Pesan diproses');
    }

    public function getHistory(Request $request, $channel)
    {
        $channel = strtolower((string) $channel);
        if (!in_array($channel, self::VALID_CHANNELS, true)) {
            return $this->error('Channel chat tidak valid', 404);
        }
        $token = trim((string) ($request->query('session_token') ?: $request->header('X-Chat-Session', '')));
        if ($token === '' || !Schema::hasTable('web_chat_sessions')) {
            return $this->success(['session_token' => $token, 'messages' => []]);
        }

        $session = WebChatSession::where('session_token', $token)->where('channel', $channel)->first();
        if (!$session) {
            return $this->success(['session_token' => $token, 'messages' => []]);
        }

        $msgs = $session->messages()->limit(100)->get()->map(function ($m) {
            return [
                'id'         => $m->id,
                'sender'     => $m->sender,
                'intent'     => $m->intent,
                'text'       => $m->message_text,
                'payload'    => $m->getPayloadArray(),
                'created_at' => $m->created_at ? $m->created_at->format('H:i') : '',
            ];
        })->values()->all();

        return $this->success([
            'session_token'  => $session->session_token,
            'visitor_name'   => $session->visitor_name,
            'access_mode'    => $session->access_mode,
            'human_takeover' => $session->isHumanTakeoverActive(),
            'messages'       => $msgs,
        ]);
    }

    public function pollMessages(Request $request, $channel)
    {
        $channel = strtolower((string) $channel);
        if (!in_array($channel, self::VALID_CHANNELS, true)) {
            return $this->error('Channel chat tidak valid', 404);
        }
        $token = trim((string) $request->query('session_token', ''));
        $afterId = (int) $request->query('after_id', 0);
        if ($token === '' || !Schema::hasTable('web_chat_sessions')) {
            return $this->success(['messages' => [], 'human_takeover' => false]);
        }
        $session = WebChatSession::where('session_token', $token)->where('channel', $channel)->first();
        if (!$session) {
            return $this->success(['messages' => [], 'human_takeover' => false]);
        }

        $msgs = WebChatMessage::where('session_id', $session->id)
            ->where('id', '>', $afterId)
            ->orderBy('id', 'asc')
            ->limit(50)
            ->get()
            ->map(function ($m) {
                return [
                    'id'         => $m->id,
                    'sender'     => $m->sender,
                    'intent'     => $m->intent,
                    'text'       => $m->message_text,
                    'payload'    => $m->getPayloadArray(),
                    'created_at' => $m->created_at ? $m->created_at->format('H:i') : '',
                ];
            })->values()->all();

        return $this->success([
            'human_takeover' => $session->isHumanTakeoverActive(),
            'chat_status'    => $session->chat_status ?: 'new',
            'messages'       => $msgs,
        ]);
    }

    public function getMeta(Request $request, $channel)
    {
        $channel = strtolower((string) $channel);
        if (!in_array($channel, self::VALID_CHANNELS, true)) {
            return $this->error('Channel chat tidak valid', 404);
        }
        return $this->success($this->buildChannelMeta($channel));
    }

    public function quickCalculateB2b(Request $request)
    {
        $isInternal = $this->resolveInternalAccess($request);
        $session = $this->resolveOrCreateSession($request, 'b2b');

        $input = $request->only([
            'agent_name', 'departure_date', 'departure_label', 'pax_per_bus', 'free_pax',
            'airline_route', 'ticket_price_idr', 'duration_days', 'kurs_sar', 'first_city',
            'hotel_1_name', 'hotel_1_rate_sar', 'hotel_1_nights',
            'hotel_2_name', 'hotel_2_rate_sar', 'hotel_2_nights',
            'include_koper', 'include_album', 'extras', 'extra_notes', 'extra_cost_idr',
        ]);
        if (empty($input['agent_name']) && $session->visitor_name) {
            $input['agent_name'] = $session->visitor_name;
        }
        if (!$isInternal) {
            // Public users cannot override profit/margin or internal SAR/ticket cost directly unless blank
            unset($input['profit_idr']);
        }

        $calc = $this->b2bPricing->calculatePackage($input, $isInternal);
        $ctx = $session->getContextArray();
        $ctx['last_b2b_input'] = $input;
        $session->setContextArray($ctx);
        $session->last_active_at = Carbon::now();
        $session->save();

        $summaryUser = sprintf(
            'Kalkulator B2B: %d pax (free %d), %s, %d hari, %s %dN + %s %dN',
            $calc['pax_per_bus'], $calc['free_pax'], $calc['airline_route'], $calc['duration_days'],
            $calc['hotel_1_name'], $calc['hotel_1_nights'], $calc['hotel_2_name'], $calc['hotel_2_nights']
        );
        WebChatMessage::create(['session_id' => $session->id, 'sender' => 'user', 'intent' => 'b2b_form', 'message_text' => $summaryUser]);

        $publicCalc = $calc;
        unset($publicCalc['_persist']);
        if (!$isInternal) {
            unset($publicCalc['internal_breakdown']);
        }

        $botMsg = WebChatMessage::create([
            'session_id'   => $session->id,
            'sender'       => 'bot',
            'intent'       => 'b2b_quotation',
            'message_text' => "Hasil Kalkulator Paket B2B ({$calc['pax_per_bus']} pax, {$calc['duration_days']} hari, {$calc['airline_route']}):",
            'payload_json' => json_encode(['type' => 'b2b_quotation', 'quotation' => $publicCalc], JSON_UNESCAPED_UNICODE),
        ]);

        return $this->success([
            'session_token' => $session->session_token,
            'reply'         => [
                'message_id' => $botMsg->id,
                'intent'     => 'b2b_quotation',
                'text'       => $botMsg->message_text,
                'payload'    => ['type' => 'b2b_quotation', 'quotation' => $publicCalc],
                'created_at' => $botMsg->created_at ? $botMsg->created_at->format('H:i') : date('H:i'),
            ],
        ]);
    }


    public function saveB2bRequest(Request $request)
    {
        $session = $this->resolveOrCreateSession($request, 'b2b');
        $ctx = $session->getContextArray();
        $input = $request->input('params');
        if (!is_array($input) || empty($input)) {
            $input = isset($ctx['last_b2b_input']) && is_array($ctx['last_b2b_input']) ? $ctx['last_b2b_input'] : [];
        }
        if (empty($input)) {
            return $this->error('Belum ada simulasi paket B2B yang bisa disimpan.', 422);
        }
        if ($request->filled('agent_name')) {
            $input['agent_name'] = trim((string) $request->input('agent_name'));
        }
        $calc = $this->b2bPricing->calculatePackage($input, true);
        $p = $calc['_persist'];

        $saved = B2bPackageRequest::create([
            'source_sheet'               => 'chat',
            'excel_row_no'               => null,
            'status'                     => 'draft',
            'departure_date'             => $calc['departure_date'],
            'departure_label'            => $calc['departure_label'],
            'agent_name'                 => $calc['agent_name'] ?: ($session->visitor_name ?: 'Agen Web Chat'),
            'agent_phone'                => $request->input('agent_phone') ?: $session->visitor_phone,
            'pax_per_bus'                => $calc['pax_per_bus'],
            'free_pax'                   => $calc['free_pax'],
            'airline_route'              => $calc['airline_route'],
            'ticket_price_idr'           => $p['ticket_price_idr'],
            'duration_days'              => $calc['duration_days'],
            'kurs_sar'                   => $calc['kurs_sar'],
            'first_city'                 => $calc['first_city'],
            'hotel_1_name'               => $calc['hotel_1_name'],
            'hotel_1_rate_sar'           => $p['hotel_1_rate_sar'],
            'hotel_1_nights'             => $calc['hotel_1_nights'],
            'hotel_1_meal_deduction_sar' => $p['hotel_1_meal_deduction_sar'],
            'hotel_2_name'               => $calc['hotel_2_name'],
            'hotel_2_rate_sar'           => $p['hotel_2_rate_sar'],
            'hotel_2_nights'             => $calc['hotel_2_nights'],
            'hotel_2_meal_deduction_sar' => $p['hotel_2_meal_deduction_sar'],
            'guide_sar_per_day'          => $p['guide_sar_per_day'],
            'baksis_sar'                 => $p['baksis_sar'],
            'visa_bus_idr'               => $p['visa_bus_idr'],
            'handling_saudi_idr'         => $p['handling_saudi_idr'],
            'handling_indo_idr'          => $p['handling_indo_idr'],
            'insurance_idr'              => $p['insurance_idr'],
            'koper_idr'                  => $p['koper_idr'],
            'album_idr'                  => $p['album_idr'],
            'extra_cost_idr'             => $p['extra_cost_idr'],
            'extra_notes'                => $calc['extra_notes'] ?: null,
            'profit_idr'                 => $p['profit_idr'],
            'price_quad_idr'             => $calc['price_quad_idr'],
            'upgrade_triple_idr'         => $calc['upgrade_triple_idr'],
            'upgrade_double_idr'         => $calc['upgrade_double_idr'],
            'initial_price_idr'          => $calc['price_quad_idr'],
            'price_diff_idr'             => 0,
            'session_token'              => $session->session_token,
            'created_by'                 => Auth::id(),
        ]);

        return $this->success([
            'request_id' => $saved->id,
            'request'    => $saved->toPublicArray(),
        ], 'Request B2B berhasil disimpan dengan nomor #' . $saved->id, 201);
    }


    protected function buildChannelMeta($channel)
    {
        $kurs = $this->b2bPricing->getActiveKursSar();
        $base = ['channel' => $channel, 'kurs_sar' => $kurs['kurs'], 'kurs_source' => $kurs['source']];

        if ($channel === 'hotel') {
            $base['title']    = 'CS Penjualan Hotel An Namiroh';
            $base['subtitle'] = 'Pemesanan Hotel Makkah & Madinah (FB/RO), Upgrade Double/Triple, Ramadhan & Layanan Tambahan';
            $base['stats']    = $this->hotelQuery->getMetaSummary();
            $base['quick_chips'] = [
                'Al Amin Ajyad in 10 jan - 20 jan 2 quad FB',
                'Harga hotel Madinah',
                'Upgrade kamar Matheer Jiwar 5 malam ke double',
                'Tarif Ramadhan Ajyad 10 hari terakhir',
                'Layanan tambahan (RO ke FB, Extra Bed, Ziarah)',
                'Kirim format request hotel',
            ];
            return $base;
        }

        if ($channel === 'ticketonly') {
            $base['title']    = 'Chatbot Ticket Only An Namiroh';
            $base['subtitle'] = 'Cek Tarif Maskapai 1448H, Ketersediaan Seat Penerbangan & Status Invoice Tiket (COA 4100)';
            $base['stats']    = $this->ticketQuery->getMetaSummary();
            $base['quick_chips'] = ['Harga tiket Lion Air SUB', 'Harga tiket Garuda Indonesia', 'Harga tiket Saudia', 'Cek seat penerbangan tersedia', 'Estimasi 35 pax tiket Lion SUB', 'Cek invoice INV-3519'];
            return $base;
        }

        $fixCount    = Schema::hasTable('b2b_package_requests') ? B2bPackageRequest::where('source_sheet', 'fix')->count() : 0;
        $hitungCount = Schema::hasTable('b2b_package_requests') ? B2bPackageRequest::where('source_sheet', 'HITUNG')->count() : 0;
        $chatCount   = Schema::hasTable('b2b_package_requests') ? B2bPackageRequest::where('source_sheet', 'chat')->count() : 0;

        $base['title']    = 'Chatbot B2B Request Paket Umroh';
        $base['subtitle'] = 'Kalkulator Harga Paket Group 1448H, Upgrade Room, Histori Fix & Generator Itinerary';
        $base['stats']    = ['fix_count' => $fixCount, 'hitung_count' => $hitungCount, 'chat_saved_count' => $chatCount];
        $base['quick_chips'] = [
            'Hitung 35 pax free 1 Lion SUB-JED 12 hari Madinah Amjad 4 malam Makkah Matheer Jiwar 6 malam',
            'Hitung 40 pax Garuda SUB-JED 16 hari Madinah Andalus Suite 7 malam Makkah Villa Hilton 7 malam + Thaif',
            'Upgrade kamar Amjad 4 malam Makkah Matheer Jiwar 6 malam',
            'Cari histori paket fix terbaru',
            'Cek kurs SAR dan ketentuan DP B2B',
        ];
        return $base;
    }

    public function runMigrate($token)
    {
        if ($token !== 'TubrukGajah2019#') {
            return $this->error('Unauthorized', 403);
        }
        Artisan::call('migrate', ['--force' => true]);
        $this->b2bPricing->ensureDefaultConfigs();
        $seededHotel = app(\App\Services\Chat\HotelSalesChatService::class)->seedEmail358Rates();
        return $this->success(['output' => Artisan::output(), 'hotel_email358_seeded' => $seededHotel], 'Migrasi & seed chat selesai');
    }

    public function importExcel($token)
    {
        if ($token !== 'TubrukGajah2019#') {
            return $this->error('Unauthorized', 403);
        }
        @set_time_limit(180);
        $summary = $this->excelImporter->importAll();
        return $this->success($summary, 'Import Excel request agent 1448 H selesai');
    }

    public function verifyFormulaAccuracy($token)
    {
        if ($token !== 'TubrukGajah2019#') {
            return $this->error('Unauthorized', 403);
        }
        $rows = B2bPackageRequest::where('source_sheet', 'fix')
            ->where('price_quad_idr', '>', 0)
            ->where('ticket_price_idr', '>', 0)
            ->where('hotel_1_rate_sar', '>', 0)
            ->where('hotel_2_rate_sar', '>', 0)
            ->orderByDesc('excel_row_no')
            ->limit(10)
            ->get();

        $checks = [];
        $exactMatches = 0;
        foreach ($rows as $r) {
            $calc = $this->b2bPricing->calculatePackage([
                'agent_name'                 => $r->agent_name,
                'pax_per_bus'                => $r->pax_per_bus,
                'free_pax'                   => $r->free_pax,
                'airline_route'              => $r->airline_route,
                'ticket_price_idr'           => $r->ticket_price_idr,
                'duration_days'              => $r->duration_days,
                'kurs_sar'                   => $r->kurs_sar,
                'first_city'                 => $r->first_city,
                'hotel_1_name'               => $r->hotel_1_name,
                'hotel_1_rate_sar'           => $r->hotel_1_rate_sar,
                'hotel_1_nights'             => $r->hotel_1_nights,
                'hotel_1_meal_deduction_sar' => $r->hotel_1_meal_deduction_sar ?: 35,
                'hotel_2_name'               => $r->hotel_2_name,
                'hotel_2_rate_sar'           => $r->hotel_2_rate_sar,
                'hotel_2_nights'             => $r->hotel_2_nights,
                'hotel_2_meal_deduction_sar' => $r->hotel_2_meal_deduction_sar ?: 35,
                'guide_sar_per_day'          => $r->guide_sar_per_day,
                'baksis_sar'                 => $r->baksis_sar,
                'visa_bus_idr'               => $r->visa_bus_idr,
                'handling_saudi_idr'         => $r->handling_saudi_idr,
                'handling_indo_idr'          => $r->handling_indo_idr,
                'insurance_idr'              => $r->insurance_idr,
                'koper_idr'                  => $r->koper_idr,
                'album_idr'                  => $r->album_idr,
                'extra_cost_idr'             => $r->extra_cost_idr,
                'profit_idr'                 => $r->profit_idr,
                'rounding_step_quad'         => 25000,
            ], true);
            $diff = abs((float) $calc['price_quad_idr'] - (float) $r->price_quad_idr);
            if ($diff === 0.0) {
                $exactMatches++;
            }
            $checks[] = [
                'excel_row'  => $r->excel_row_no,
                'agent'      => $r->agent_name,
                'excel_quad' => (float) $r->price_quad_idr,
                'calc_quad'  => (float) $calc['price_quad_idr'],
                'diff_idr'   => $diff,
            ];
        }

        return $this->success([
            'tested'        => count($checks),
            'exact_matches' => $exactMatches,
            'checks'        => $checks,
        ]);
    }
}
