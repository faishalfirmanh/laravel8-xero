<?php

namespace App\Services\Chat;

use App\Models\Chat\B2bPackageRequest;
use App\Models\Chat\WebChatMessage;
use App\Models\Chat\WebChatSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ChatOrchestratorService
{
    protected $b2bPricing;
    protected $hotelQuery;
    protected $hotelSales;
    protected $ticketQuery;

    public function __construct(
        B2bPricingService $b2bPricing,
        HotelChatQueryService $hotelQuery,
        HotelSalesChatService $hotelSales,
        TicketOnlyChatQueryService $ticketQuery
    ) {
        $this->b2bPricing  = $b2bPricing;
        $this->hotelQuery  = $hotelQuery;
        $this->hotelSales  = $hotelSales;
        $this->ticketQuery = $ticketQuery;
    }

    public function handleMessage(WebChatSession $session, $rawMessage)
    {
        $text = trim((string) $rawMessage);
        $isInternal = $session->access_mode === 'internal';
        $channel = strtolower((string) $session->channel);

        $userMsg = WebChatMessage::create([
            'session_id'   => $session->id,
            'sender'       => 'user',
            'intent'       => 'user_input',
            'message_text' => $text,
            'payload_json' => null,
        ]);

        $session->unread_admin_count = ((int) $session->unread_admin_count) + 1;
        $session->last_message_preview = mb_substr($text, 0, 200);
        $session->last_active_at = Carbon::now();

        // If Admin has active Human Takeover, bot pauses silently so Admin handles directly
        if ($session->isHumanTakeoverActive()) {
            $session->save();
            return [
                'message_id'      => $userMsg->id,
                'user_message_id' => $userMsg->id,
                'intent'          => 'human_takeover_active',
                'bot_paused'      => true,
                'text'            => null,
                'payload'         => null,
                'created_at'      => $userMsg->created_at ? $userMsg->created_at->format('H:i') : date('H:i'),
            ];
        }

        // Detect explicit request to speak with Human Admin / CS / Negotiation
        if (preg_match('/(bicara.*(admin|cs|staf|orang)|hubungi\s*(admin|cs)|minta\s*(admin|cs)|butuh\s*admin|operator|nego\s*harga)/i', mb_strtolower($text))) {
            $session->chat_status = 'handed_off';
            $session->human_takeover = true;
            $session->human_takeover_until = Carbon::now()->addMinutes(60);
            $session->save();

            $chLabel = $channel === 'hotel' ? 'Tim Hotel' : ($channel === 'ticketonly' ? 'Tim Ticket Only' : 'Tim B2B');
            $handoffText = "Baik, percakapan Anda sudah diteruskan ke Admin {$chLabel} An Namiroh. Mode bot dijeda sementara agar Admin dapat membalas Anda secara langsung di ruang chat ini.";
            $botMsg = WebChatMessage::create([
                'session_id'   => $session->id,
                'sender'       => 'bot',
                'intent'       => 'admin_handoff',
                'message_text' => $handoffText,
                'payload_json' => null,
            ]);
            return [
                'message_id'      => $botMsg->id,
                'user_message_id' => $userMsg->id,
                'intent'          => 'admin_handoff',
                'bot_paused'      => true,
                'text'            => $handoffText,
                'payload'         => null,
                'created_at'      => $botMsg->created_at ? $botMsg->created_at->format('H:i') : date('H:i'),
            ];
        }

        if ($channel === 'hotel') {
            $reply = $this->handleHotelMessage($session, $text, $isInternal);
        } elseif ($channel === 'ticketonly') {
            $reply = $this->handleTicketOnlyMessage($session, $text, $isInternal);
        } else {
            $reply = $this->handleB2bMessage($session, $text, $isInternal);
        }

        $intent = $reply['intent'] ?? 'general';
        if (in_array($intent, ['b2b_quotation', 'hotel_rates', 'ticket_rates'], true) && ($session->chat_status === 'new' || empty($session->chat_status))) {
            $session->chat_status = 'quoted';
        }
        $session->last_active_at = Carbon::now();
        $session->save();

        $botMsg = WebChatMessage::create([
            'session_id'   => $session->id,
            'sender'       => 'bot',
            'intent'       => $intent,
            'message_text' => $reply['text'],
            'payload_json' => !empty($reply['payload']) ? json_encode($reply['payload'], JSON_UNESCAPED_UNICODE) : null,
        ]);

        return [
            'message_id'      => $botMsg->id,
            'user_message_id' => $userMsg->id,
            'intent'          => $botMsg->intent,
            'bot_paused'      => false,
            'text'            => $botMsg->message_text,
            'payload'         => $reply['payload'] ?? null,
            'created_at'      => $botMsg->created_at ? $botMsg->created_at->format('H:i') : date('H:i'),
        ];
    }

    protected function handleB2bMessage(WebChatSession $session, $text, $isInternal)
    {
        $lower = mb_strtolower($text);
        $ctx = $session->getContextArray();
        $lastCalc = isset($ctx['last_b2b_input']) && is_array($ctx['last_b2b_input']) ? $ctx['last_b2b_input'] : null;

        if (preg_match('/^(halo|hai|hi|assalam|help|menu|mulai|start|\?)$/i', $lower)) {
            $kurs = $this->b2bPricing->getActiveKursSar();
            return [
                'intent'  => 'b2b_welcome',
                'text'    => "Assalamu'alaikum! Saya Asisten B2B Request Paket Umroh An Namiroh.\nAcuan Kurs SAR aktif: Rp " . number_format($kurs['kurs'], 0, ',', '.') . ".\n\nContoh perintah:\n• \"Hitung 35 pax free 1 Lion SUB-JED 12 hari Madinah Amjad 4 malam Makkah Matheer Jiwar 6 malam\"\n• \"Cari paket fix atas nama Masyudi\"\n• \"Upgrade kamar Amjad 4 malam & Matheer Jiwar 6 malam\"\n• \"Buatkan itinerary\"",
                'payload' => ['type' => 'quick_hints', 'hints' => ['Hitung 35 pax free 1 Lion SUB-JED 12 hari Madinah Amjad 4 malam Makkah Matheer Jiwar 6 malam', 'Hitung 40 pax Garuda SUB-JED 16 hari Madinah Andalus Suite 7 malam Makkah Villa Hilton 7 malam + Thaif', 'Cari histori paket fix terbaru', 'Cek kurs SAR dan ketentuan DP B2B']],
            ];
        }

        if (preg_match('/(kurs|dp|pelunasan|ketentuan|syarat|biaya dasar)/i', $lower) && !preg_match('/(hitung|pax|malam|hari|hotel|maskapai)/i', $lower)) {
            $kurs = $this->b2bPricing->getActiveKursSar();
            $cfg  = $this->b2bPricing->getConfigs();
            return [
                'intent'  => 'b2b_terms',
                'text'    => "Acuan B2B An Namiroh:\n• Kurs SAR: Rp " . number_format($kurs['kurs'], 0, ',', '.') . " ({$kurs['source']})\n• DP Block Seat: Rp " . number_format($cfg['dp_block_seat_idr'], 0, ',', '.') . "/pax | Deposit 50% H-45 | Pelunasan H-30\n• Tambahan: Koper Rp " . number_format($cfg['koper_idr'], 0, ',', '.') . ", Album Rp " . number_format($cfg['album_idr'], 0, ',', '.') . ", Thaif Rp " . number_format($cfg['extra_thaif_idr'], 0, ',', '.') . ", Raudhah Rp " . number_format($cfg['extra_raudhah_idr'], 0, ',', '.') . ".",
                'payload' => ['type' => 'terms_card', 'kurs_sar' => $kurs['kurs'], 'dp_block_seat_idr' => $cfg['dp_block_seat_idr']],
            ];
        }

        if (preg_match('/(itinerary|itenerary|rundown|jadwal perjalanan|program perjalanan)/i', $lower)) {
            if (!$lastCalc) {
                return ['intent' => 'b2b_itinerary_need_calc', 'text' => 'Silakan hitung satu paket dulu, lalu ketik "buatkan itinerary" agar saya susun jadwal harian lengkapnya.'];
            }
            $calc = $this->b2bPricing->calculatePackage($lastCalc, $isInternal);
            return [
                'intent'  => 'b2b_itinerary',
                'text'    => "Berikut draf Program Perjalanan Group ({$calc['duration_days']} Hari) untuk {$calc['agent_name']}:",
                'payload' => ['type' => 'itinerary', 'itinerary' => $this->b2bPricing->generateItinerary($calc)],
            ];
        }

        if (preg_match('/(upgrade|triple|double)/i', $lower) && !preg_match('/(pax|garuda|lion|saudia|hitung paket)/i', $lower)) {
            return $this->handleB2bUpgradeIntent($text, $lastCalc, $isInternal);
        }

        if (preg_match('/(cari|histori|history|daftar|list|paket fix|referensi)/i', $lower) && !preg_match('/(hitung|simulasi|ganti|ubah|tambah)/i', $lower)) {
            return $this->searchB2bHistory($text, $isInternal);
        }

        $isFollowUp = $lastCalc && preg_match('/(ganti|ubah|tambah|jadi|pakai|plus|tanpa|exclude|include|free|koper|album|thaif|raudhah|kereta|pax|hari|malam)/i', $lower);
        $parsed = $this->parseB2bNaturalText($text, $isFollowUp ? $lastCalc : null);
        if (empty($parsed['agent_name']) && $session->visitor_name) {
            $parsed['agent_name'] = $session->visitor_name;
        }

        $calc = $this->b2bPricing->calculatePackage($parsed, $isInternal);
        $ctx['last_b2b_input'] = $parsed;
        $session->setContextArray($ctx);

        $publicCalc = $calc;
        unset($publicCalc['_persist']);
        if (!$isInternal) {
            unset($publicCalc['internal_breakdown']);
        }

        return [
            'intent'  => 'b2b_quotation',
            'text'    => "Estimasi Harga Paket Group ({$calc['pax_per_bus']} pax, {$calc['duration_days']} hari, {$calc['airline_route']}). Ketik penyesuaian jika perlu (mis. \"tambah 1 free\", \"ganti hotel makkah ke villa hilton\", \"+ thaif & koper\", atau \"buatkan itinerary\").",
            'payload' => ['type' => 'b2b_quotation', 'quotation' => $publicCalc],
        ];
    }

    protected function handleB2bUpgradeIntent($text, $lastCalc, $isInternal)
    {
        if ($lastCalc && !preg_match('/(amjad|matheer|hilton|tower|andalus|miqat|zamzam|fayrus|sawaed|manazil|mawaddah)/i', $text)) {
            $calc = $this->b2bPricing->calculatePackage($lastCalc, $isInternal);
            return [
                'intent'  => 'b2b_upgrade',
                'text'    => "Estimasi Upgrade Kamar untuk simulasi terakhir ({$calc['hotel_1_name']} {$calc['hotel_1_nights']}N + {$calc['hotel_2_name']} {$calc['hotel_2_nights']}N):",
                'payload' => ['type' => 'upgrade_room', 'upgrade' => ['kurs_sar' => $calc['kurs_sar'], 'hotel_1_name' => $calc['hotel_1_name'], 'hotel_1_nights' => $calc['hotel_1_nights'], 'hotel_2_name' => $calc['hotel_2_name'], 'hotel_2_nights' => $calc['hotel_2_nights'], 'upgrade_triple_idr' => $calc['upgrade_triple_idr'], 'upgrade_double_idr' => $calc['upgrade_double_idr'], 'wa_text' => $calc['wa_quotation_text']]],
            ];
        }
        $parsed = $this->parseB2bNaturalText($text, null);
        $upg = $this->b2bPricing->calculateUpgradeRoom([
            'hotel_1_name'   => $parsed['hotel_1_name'] ?? 'Amjad Assalam',
            'hotel_1_nights' => $parsed['hotel_1_nights'] ?? 4,
            'hotel_2_name'   => $parsed['hotel_2_name'] ?? '',
            'hotel_2_nights' => $parsed['hotel_2_nights'] ?? 0,
        ]);
        return [
            'intent'  => 'b2b_upgrade',
            'text'    => 'Berikut hasil perhitungan Upgrade Kamar (Quad → Triple / Double) sesuai rumus Excel:',
            'payload' => ['type' => 'upgrade_room', 'upgrade' => $upg],
        ];
    }

    protected function searchB2bHistory($text, $isInternal)
    {
        if (!Schema::hasTable('b2b_package_requests')) {
            return ['intent' => 'b2b_history', 'text' => 'Data histori B2B belum tersedia.'];
        }
        $kw = trim(preg_replace('/\b(cari|histori|history|daftar|list|paket|fix|referensi|terbaru|atas|nama|agent|agen|yang|untuk|di|ke)\b/i', ' ', $text));
        $kw = trim(preg_replace('/\s+/', ' ', $kw));

        $q = B2bPackageRequest::query();
        if (stripos($text, 'fix') !== false) {
            $q->where('source_sheet', 'fix');
        }
        if ($kw !== '' && strlen($kw) >= 2) {
            if (preg_match('/^(\d{1,2})\s*(?:h|hari|d)$/i', $kw, $dm)) {
                $q->where('duration_days', (int) $dm[1]);
            } else {
                $q->where(function ($sub) use ($kw) {
                    $sub->where('agent_name', 'like', '%' . $kw . '%')
                        ->orWhere('airline_route', 'like', '%' . $kw . '%')
                        ->orWhere('hotel_1_name', 'like', '%' . $kw . '%')
                        ->orWhere('hotel_2_name', 'like', '%' . $kw . '%')
                        ->orWhere('departure_label', 'like', '%' . $kw . '%');
                });
            }
        }

        $rows = $q->orderByRaw("CASE WHEN source_sheet = 'fix' THEN 0 ELSE 1 END")
            ->orderByDesc('excel_row_no')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        if ($rows->isEmpty()) {
            return ['intent' => 'b2b_history_empty', 'text' => "Tidak ditemukan histori paket B2B dengan kata kunci \"{$kw}\". Coba kata kunci lain (nama agen, maskapai, atau hotel)."];
        }

        $items = $rows->map(function ($r) {
            return $r->toPublicArray();
        })->values()->all();

        return [
            'intent'  => 'b2b_history',
            'text'    => 'Ditemukan ' . count($items) . ' data referensi paket B2B' . ($kw ? " untuk \"{$kw}\"" : ' terbaru') . ' (dari sheet fix/HITUNG 1448H):',
            'payload' => ['type' => 'b2b_history', 'items' => $items],
        ];
    }



    protected function parseB2bNaturalText($text, $base = null)
    {
        $p = is_array($base) ? $base : [];
        $lower = mb_strtolower($text);

        if (preg_match('/(\d{1,3})\s*(?:pax|orang|jamaah|seat)/i', $text, $m)) {
            $p['pax_per_bus'] = (int) $m[1];
        }
        if (preg_match('/(?:tanpa\s*free|0\s*free|free\s*0)/i', $text)) {
            $p['free_pax'] = 0;
        } elseif (preg_match('/(?:free|gratis)\s*(\d{1,2})|(\d{1,2})\s*(?:free|gratis)/i', $text, $m)) {
            $p['free_pax'] = (int) ($m[1] !== '' ? $m[1] : $m[2]);
        }
        if (preg_match('/(\d{1,2})\s*(?:hari|h\b|d\b)/i', $text, $m)) {
            $d = (int) $m[1];
            if ($d >= 5 && $d <= 35) {
                $p['duration_days'] = $d;
            }
        }
        if (preg_match('/kurs\s*(?:sar\s*)?(\d{4,5})/i', $text, $m)) {
            $p['kurs_sar'] = (float) $m[1];
        }
        if (preg_match('/\b(makkah\s+dulu|mekah\s+dulu)\b/i', $lower)) {
            $p['first_city'] = 'MAKKAH';
        } elseif (preg_match('/\b(madinah\s+dulu)\b/i', $lower)) {
            $p['first_city'] = 'MADINAH';
        }

        if (preg_match('/(garuda|lion(?:\s*air)?|saudia|malindo|batik(?:\s*air)?|madani|\bga\b|\bsv\b|\bjt\b|\bod\b)(?:\s+(sub|cgk|kno|yia|soc)(?:[-]?(jed|med))?)?/i', $text, $am)) {
            $p['airline_route'] = strtoupper(trim($am[0]));
            unset($p['ticket_price_idr']);
        }

        if (preg_match('/madinah\s+(?:hotel\s+|ke\s+)?([a-z0-9\s\']{3,32}?)(?:\s+(\d{1,2})\s*(?:malam|n\b|mlm))?(?=\s+(?:makkah|mekah|plus|\+|koper|album|thaif|raudhah|,|$))/i', $text, $hm)) {
            $cand = trim($hm[1]);
            if ($cand !== '' && !preg_match('/^(dulu|ke|dan)$/i', $cand)) {
                $firstIsMad = strtoupper((string) ($p['first_city'] ?? 'MADINAH')) === 'MADINAH';
                $p[$firstIsMad ? 'hotel_1_name' : 'hotel_2_name'] = ucwords(strtolower($cand));
                unset($p[$firstIsMad ? 'hotel_1_rate_sar' : 'hotel_2_rate_sar']);
                if (!empty($hm[2])) {
                    $p[$firstIsMad ? 'hotel_1_nights' : 'hotel_2_nights'] = (int) $hm[2];
                }
            }
        }
        if (preg_match('/(?:makkah|mekah)\s+(?:hotel\s+|ke\s+)?([a-z0-9\s\']{3,32}?)(?:\s+(\d{1,2})\s*(?:malam|n\b|mlm))?(?=\s+(?:madinah|plus|\+|koper|album|thaif|raudhah|,|$))/i', $text, $hm)) {
            $cand = trim($hm[1]);
            if ($cand !== '' && !preg_match('/^(dulu|ke|dan)$/i', $cand)) {
                $firstIsMak = strtoupper((string) ($p['first_city'] ?? 'MADINAH')) === 'MAKKAH';
                $p[$firstIsMak ? 'hotel_1_name' : 'hotel_2_name'] = ucwords(strtolower($cand));
                unset($p[$firstIsMak ? 'hotel_1_rate_sar' : 'hotel_2_rate_sar']);
                if (!empty($hm[2])) {
                    $p[$firstIsMak ? 'hotel_1_nights' : 'hotel_2_nights'] = (int) $hm[2];
                }
            }
        }

        if (stripos($lower, 'tanpa koper') !== false || stripos($lower, 'exclude koper') !== false) {
            $p['include_koper'] = false;
        } elseif (stripos($lower, 'koper') !== false) {
            $p['include_koper'] = true;
        }
        if (stripos($lower, 'tanpa album') !== false || stripos($lower, 'exclude album') !== false) {
            $p['include_album'] = false;
        } elseif (stripos($lower, 'album') !== false) {
            $p['include_album'] = true;
        }

        $extras = isset($p['extras']) && is_array($p['extras']) ? $p['extras'] : [];
        if (stripos($lower, 'thaif') !== false && !in_array('thaif', $extras, true)) {
            $extras[] = 'thaif';
        }
        if (stripos($lower, 'raudhah') !== false && !in_array('raudhah', $extras, true)) {
            $extras[] = 'raudhah';
        }
        if (stripos($lower, 'kereta') !== false && !in_array('kereta', $extras, true)) {
            $extras[] = 'kereta';
        }
        if ((stripos($lower, 'jabal magnet') !== false || stripos($lower, 'museum wahyu') !== false) && !in_array('jabal_magnet', $extras, true)) {
            $extras[] = 'jabal_magnet';
        }
        if (!empty($extras)) {
            $p['extras'] = $extras;
        }

        if (preg_match('/\b(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember|syawal|ramadhan)\s*(\d{4})?\b/i', $text, $dm)) {
            $p['departure_label'] = trim($dm[0]);
        }

        return $p;
    }

    protected function handleHotelMessage(WebChatSession $session, $text, $isInternal)
    {
        $salesReply = $this->hotelSales->handleMessage($session, $text, $isInternal);
        if ($salesReply !== null) {
            return $salesReply;
        }
        $lower = mb_strtolower($text);

        if (preg_match('/^(halo|hai|hi|assalam|help|menu|mulai|start|\?)$/i', $lower)) {
            $meta = $this->hotelQuery->getMetaSummary();
            return [
                'intent'  => 'hotel_welcome',
                'text'    => "Assalamu'alaikum! Asisten Hotel An Namiroh (live Namiroh Hotel).\nData aktif: {$meta['active_groups']} grup, {$meta['active_allocations']} alokasi, {$meta['hotel_rates_count']} tarif hotel.\nContoh: \"Cek alokasi grup terbaru\", \"Harga hotel Makkah\", \"Estimasi Matheer Jiwar 5 malam 10 kamar quad\", \"Laporan check-in hari ini\", \"Ziarah tambahan\".",
                'payload' => ['type' => 'quick_hints', 'hints' => ['Cek alokasi grup terbaru', 'Harga hotel Makkah', 'Harga hotel Madinah', 'Laporan check-in hari ini', 'Cek ziarah tambahan']],
            ];
        }

        if (preg_match('/(laporan|report|check.?in|checkin|wa harian)/i', $lower)) {
            $date = preg_match('/(\d{4}-\d{2}-\d{2})/', $text, $dm) ? $dm[1]
                : (stripos($lower, 'besok') !== false ? Carbon::now('Asia/Jakarta')->addDay()->toDateString()
                : (stripos($lower, 'kemarin') !== false ? Carbon::now('Asia/Jakarta')->subDay()->toDateString() : Carbon::now('Asia/Jakarta')->toDateString()));
            $city = stripos($lower, 'makkah') !== false ? 'MAKKAH' : (stripos($lower, 'madinah') !== false ? 'MADINAH' : null);
            $src  = stripos($lower, 'kantor') !== false ? 'KANTOR' : (stripos($lower, 'agen') !== false ? 'AGEN' : null);
            $rep  = $this->hotelQuery->getDailyCheckInReport($date, $city, $src);
            return [
                'intent'  => 'hotel_daily_wa',
                'text'    => "Laporan Check-In Harian ({$date}): {$rep['total_groups']} grup / {$rep['total_allocations']} alokasi.",
                'payload' => ['type' => 'hotel_daily_wa', 'date' => $date, 'report' => $rep['report'], 'meta' => $rep],
            ];
        }

        if (preg_match('/(vendor|muassasah|syarikah|hutang|sisa tagihan|cash saudi|keuangan hotel)/i', $lower)) {
            if (!$isInternal) {
                return ['intent' => 'hotel_finance_restricted', 'text' => 'Data keuangan vendor & Cash Saudi khusus Mode Internal (login staf). Agen dapat cek harga kamar, status alokasi grup, atau estimasi hotel only.'];
            }
            $kw = trim(preg_replace('/\b(cek|rekap|vendor|muassasah|syarikah|hutang|sisa|tagihan|cash|saudi|keuangan|hotel)\b/i', ' ', $text));
            $fin = $this->hotelQuery->getInternalFinanceSummary($kw ?: null);
            return [
                'intent'  => 'hotel_finance_internal',
                'text'    => "Rekap Keuangan Hotel: {$fin['vendors_count']} vendor | Cash Saudi: SAR " . number_format($fin['cash_saudi_sar'], 0, ',', '.') . " ({$fin['cash_saudi_count']} tx).",
                'payload' => ['type' => 'hotel_finance_internal', 'finance' => $fin],
            ];
        }

        if (preg_match('/(ziarah|ziaroh|thaif)/i', $lower)) {
            $kw = trim(preg_replace('/\b(cek|daftar|list|ziarah|ziaroh|tambahan|ekstra|extra)\b/i', ' ', $text));
            $items = $this->hotelQuery->getExtraZiarahs($kw ?: null);
            return [
                'intent'  => 'hotel_ziarah',
                'text'    => empty($items) ? 'Belum ada jadwal ziarah tambahan yang cocok.' : ('Ditemukan ' . count($items) . ' jadwal ziarah tambahan:'),
                'payload' => ['type' => 'hotel_ziarah', 'items' => $items],
            ];
        }

        if (preg_match('/(harga|rate|tarif|estimasi|kamar|hotel only|quad|triple|double|quint)/i', $lower)) {
            $city   = stripos($lower, 'makkah') !== false || stripos($lower, 'mekah') !== false ? 'MAKKAH' : (stripos($lower, 'madinah') !== false ? 'MADINAH' : null);
            $nights = preg_match('/(\d{1,2})\s*(?:malam|mlm|night|n\b)/i', $text, $nm) ? max(1, (int) $nm[1]) : 1;
            $rooms  = preg_match('/(\d{1,3})\s*(?:kamar|room|kmr)/i', $text, $rm) ? max(1, (int) $rm[1]) : 1;
            $rtype  = stripos($lower, 'double') !== false ? 'DOUBLE' : (stripos($lower, 'triple') !== false ? 'TRIPLE' : (stripos($lower, 'quint') !== false ? 'QUINT' : 'QUAD'));
            $kw     = trim(preg_replace('/\s+/', ' ', preg_replace('/\b(cek|harga|rate|tarif|estimasi|hotel|only|kamar|room|kmr|makkah|mekah|madinah|quad|triple|double|quint|malam|mlm|night|untuk|di|\d+)\b/i', ' ', $text)));
            $rates  = $this->hotelQuery->searchHotelRates($kw ?: null, $city, $nights, $rooms, $rtype, 12);
            return [
                'intent'  => 'hotel_rates',
                'text'    => empty($rates['items']) ? "Tarif hotel tidak ditemukan untuk \"{$kw}\"." : ('Menampilkan ' . count($rates['items']) . " tarif hotel ({$rooms} kmr {$rtype} x {$nights}N, kurs SAR Rp " . number_format($rates['kurs_sar'], 0, ',', '.') . '):'),
                'payload' => ['type' => 'hotel_rates', 'rates' => $rates],
            ];
        }

        $city = stripos($lower, 'makkah') !== false || stripos($lower, 'mekah') !== false ? 'MAKKAH' : (stripos($lower, 'madinah') !== false ? 'MADINAH' : null);
        $date = preg_match('/(\d{4}-\d{2}-\d{2})/', $text, $dm) ? $dm[1] : null;
        $kw   = trim(preg_replace('/\s+/', ' ', preg_replace('/\b(cek|cari|status|alokasi|reservasi|grup|group|rombongan|hotel|terbaru|aktif|di|makkah|mekah|madinah|\d{4}-\d{2}-\d{2})\b/i', ' ', $text)));
        $groups = $this->hotelQuery->searchGroupsAndAllocations($kw ?: null, $city, $date, 8, $isInternal);
        return [
            'intent'  => 'hotel_groups',
            'text'    => empty($groups) ? "Tidak ditemukan grup/alokasi hotel untuk \"{$kw}\"." : ('Ditemukan ' . count($groups) . ' grup keberangkatan (status 3 pilar Hotel, Katering, Bus):'),
            'payload' => ['type' => 'hotel_groups', 'groups' => $groups],
        ];
    }


    protected function handleTicketOnlyMessage(WebChatSession $session, $text, $isInternal)
    {
        $lower = mb_strtolower($text);

        if (preg_match('/^(halo|hai|hi|assalam|help|menu|mulai|start|\?)$/i', $lower)) {
            $meta = $this->ticketQuery->getMetaSummary();
            return [
                'intent'  => 'ticket_welcome',
                'text'    => "Assalamu'alaikum! Asisten Ticket Only An Namiroh (terhubung ke sistem tiket an.alhidayah.id & rate sheet maskapai 1448H).\nData aktif: {$meta['ticket_rates_count']} tarif maskapai, {$meta['upcoming_flights']} jadwal keberangkatan aktif.\nContoh: \"Harga tiket Lion SUB\", \"Tarif Garuda CGK\", \"Cek seat tersedia\", \"Cek invoice INV-3519\", \"Estimasi 35 pax tiket Lion SUB\".",
                'payload' => ['type' => 'quick_hints', 'hints' => ['Harga tiket Lion Air SUB', 'Harga tiket Garuda Indonesia', 'Harga tiket Saudia', 'Cek seat penerbangan tersedia', 'Cek status invoice INV-3519']],
            ];
        }

        if (preg_match('/(inv[- ]?\d+|invoice|pelunasan|tagihan|bayar|faktur)/i', $lower) && !preg_match('/(rekap|summary|omset|pendapatan|bulan ini)/i', $lower)) {
            $kw = preg_match('/(INV[- ]?\d+)/i', $text, $im)
                ? strtoupper(str_replace(' ', '-', $im[1]))
                : trim(preg_replace('/\s+/', ' ', preg_replace('/\b(cek|status|invoice|pelunasan|tagihan|bayar|faktur|tiket|ticket|atas|nama|no|nomor)\b/i', ' ', $text)));
            if ($kw === '') {
                return ['intent' => 'ticket_invoice_prompt', 'text' => 'Masukkan nomor invoice (mis. "Cek invoice INV-3519") atau nama pemesan tiket.'];
            }
            $invs = $this->ticketQuery->lookupTicketInvoice($kw, $isInternal);
            return [
                'intent'  => 'ticket_invoice',
                'text'    => empty($invs) ? "Invoice tiket (COA 4100) tidak ditemukan untuk \"{$kw}\"." : ('Ditemukan ' . count($invs) . " invoice Ticket Only (COA 4100) untuk \"{$kw}\":"),
                'payload' => ['type' => 'ticket_invoices', 'invoices' => $invs],
            ];
        }

        if (preg_match('/(rekap|summary|omset|pendapatan|coa 4100|laporan tiket)/i', $lower)) {
            if (!$isInternal) {
                return ['intent' => 'ticket_finance_restricted', 'text' => 'Rekap keuangan COA 4100 khusus Mode Internal (login staf). Agen dapat cek tarif maskapai, seat tersedia, atau status nomor invoice tertentu.'];
            }
            $sum = $this->ticketQuery->getInternalTicketCoaSummary();
            return [
                'intent'  => 'ticket_finance_internal',
                'text'    => "Rekap COA 4100 ({$sum['date_from']} s/d {$sum['date_to']}): {$sum['total_invoices']} inv ({$sum['paid_invoices']} lunas) | Total Rp " . number_format($sum['total_amount'], 0, ',', '.') . ' | Sisa Rp ' . number_format($sum['remaining_due'], 0, ',', '.') . '.',
                'payload' => ['type' => 'ticket_finance_internal', 'summary' => $sum],
            ];
        }

        if (preg_match('/(seat|slot|kursi|jadwal|berangkat|flight|tersedia|kloter)/i', $lower) && !preg_match('/(harga|tarif|rate|berapa)/i', $lower)) {
            $flights = $this->ticketQuery->searchAvailableFlightSlots($this->extractAirlineFromText($text), $this->extractOriginFromText($text), null, 12);
            return [
                'intent'  => 'ticket_flights',
                'text'    => empty($flights) ? 'Belum ditemukan jadwal keberangkatan yang cocok di sistem an.alhidayah.id.' : ('Menampilkan ' . count($flights) . ' jadwal penerbangan & ketersediaan seat aktif dari an.alhidayah.id:'),
                'payload' => ['type' => 'ticket_flights', 'flights' => $flights],
            ];
        }

        $airline = $this->extractAirlineFromText($text);
        $origin  = $this->extractOriginFromText($text);
        $route   = preg_match('/(JED[- ]?JED|JED[- ]?MED|MED[- ]?JED|SUB[- ]?JED|CGK[- ]?JED)/i', $text, $rm) ? strtoupper($rm[1]) : null;
        $period  = preg_match('/\b(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember|syawal|ramadhan)\b/i', $text, $pm) ? $pm[1] : null;
        $pax     = preg_match('/(\d{1,3})\s*(?:pax|orang|seat|tiket)/i', $text, $xm) ? max(1, (int) $xm[1]) : 1;

        $rates   = $this->ticketQuery->searchTicketRates($airline, $origin, $route, $period, 12, $isInternal);
        $flights = $this->ticketQuery->searchAvailableFlightSlots($airline, $origin, null, 5);

        return [
            'intent'  => 'ticket_rates',
            'text'    => empty($rates) ? 'Tarif tiket tidak ditemukan. Coba kata kunci: Garuda, Lion, Saudia, Malindo, SUB, CGK, JED-MED.' : ('Menampilkan ' . count($rates) . ' referensi tarif Ticket Only' . ($pax > 1 ? " (estimasi {$pax} pax):" : ':')),
            'payload' => ['type' => 'ticket_rates', 'pax' => $pax, 'rates' => $rates, 'related_flights' => $flights],
        ];
    }

    protected function extractAirlineFromText($text)
    {
        if (preg_match('/(garuda|\bga\b)/i', $text)) { return 'GARUDA'; }
        if (preg_match('/(lion|\bjt\b)/i', $text)) { return 'LION'; }
        if (preg_match('/(saudia|\bsv\b)/i', $text)) { return 'SAUDIA'; }
        if (preg_match('/(malindo|batik|\bod\b)/i', $text)) { return 'MALINDO'; }
        if (preg_match('/(madani)/i', $text)) { return 'MADANI'; }
        return null;
    }

    protected function extractOriginFromText($text)
    {
        if (preg_match('/\b(sub|surabaya)\b/i', $text)) { return 'SUB'; }
        if (preg_match('/\b(cgk|jakarta)\b/i', $text)) { return 'CGK'; }
        if (preg_match('/\b(kno|medan)\b/i', $text)) { return 'KNO'; }
        if (preg_match('/\b(yia|jogja|yogya)\b/i', $text)) { return 'YIA'; }
        if (preg_match('/\b(soc|solo)\b/i', $text)) { return 'SOC'; }
        return null;
    }
}

