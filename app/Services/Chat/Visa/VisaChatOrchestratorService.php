<?php

namespace App\Services\Chat\Visa;

use App\Models\Chat\VisaInquiry;
use App\Models\Chat\WebChatMessage;
use App\Models\Chat\WebChatSession;
use Carbon\Carbon;
use Illuminate\Support\Str;

class VisaChatOrchestratorService
{
    protected $pricing;
    protected $parser;

    public function __construct(VisaPricingService $pricing, VisaNlpParser $parser)
    {
        $this->pricing = $pricing;
        $this->parser = $parser;
    }

    public function startOrResumeSession($sessionToken = null, $channelSource = 'web', $visitorName = null, $visitorPhone = null)
    {
        $this->pricing->ensureDefaults();
        $session = null;
        if ($sessionToken) {
            $session = WebChatSession::where('session_token', $sessionToken)->where('channel', 'visa')->first();
        }
        $isNew = false;
        if (!$session) {
            $token = $sessionToken ?: ('visa_' . Str::random(24));
            $session = WebChatSession::create([
                'session_token'  => $token,
                'channel'        => 'visa',
                'visitor_name'   => $visitorName ?: 'Tamu Visa',
                'visitor_phone'  => $visitorPhone,
                'access_mode'    => $channelSource === 'whatsapp' ? 'whatsapp' : 'public',
                'context_json'   => json_encode([
                    'channel_source'    => $channelSource,
                    'service_type'      => null,
                    'pax_count'         => 0,
                    'makkah_days'       => 0,
                    'madinah_days'      => 0,
                    'include_bus'       => false,
                    'hotel_makkah'      => null,
                    'hotel_madinah'     => null,
                    'negotiation_level' => 0,
                    'awaiting_slot'     => 'service_type',
                ], JSON_UNESCAPED_UNICODE),
                'last_active_at' => Carbon::now(),
            ]);
            $isNew = true;
        } else {
            if ($visitorName && (!$session->visitor_name || $session->visitor_name === 'Tamu Visa')) {
                $session->visitor_name = $visitorName;
            }
            if ($visitorPhone && !$session->visitor_phone) {
                $session->visitor_phone = $visitorPhone;
            }
            $session->last_active_at = Carbon::now();
            $session->save();
        }

        $inquiry = $this->ensureInquiry($session, $channelSource);

        if ($isNew) {
            $cfg = $this->pricing->getConfigs();
            $company = isset($cfg['company_name']) ? $cfg['company_name'] : 'PT. An Namiroh Travelindo';
            $welcome = "Assalamu'alaikum warahmatullah 🌙\n"
                . "Selamat datang di Layanan *Visa Umroh 1448 H — {$company}*.\n\n"
                . "Silakan pilih layanan yang Bapak/Ibu/Ustadz butuhkan:\n"
                . "1️⃣ *Visa Only*\n"
                . "2️⃣ *Visa + Bus* (15–50 pax)\n"
                . "3️⃣ *Visa + BRN / Hotel* (Makkah & Madinah)\n\n"
                . "Atau langsung ketik kebutuhan, contoh:\n"
                . "• _\"Visa only 2 pax\"_\n"
                . "• _\"Visa + bus 35 pax\"_\n"
                . "• _\"Visa + BRN Makkah 4 hari Madinah 3 hari untuk 20 pax\"_";

            WebChatMessage::create([
                'session_id'   => $session->id,
                'sender'       => 'bot',
                'intent'       => 'welcome',
                'message_text' => $welcome,
                'payload_json' => json_encode([
                    'quick_replies' => $this->defaultQuickReplies(),
                ], JSON_UNESCAPED_UNICODE),
            ]);

            $inquiry->last_message_preview = mb_substr($welcome, 0, 200);
            $inquiry->last_message_at = Carbon::now();
            $inquiry->save();
        }

        return ['session' => $session, 'inquiry' => $inquiry, 'is_new' => $isNew];
    }

    public function ensureInquiry(WebChatSession $session, $channelSource = 'web')
    {
        $inquiry = VisaInquiry::where('session_token', $session->session_token)->first();
        if (!$inquiry) {
            $inquiry = VisaInquiry::create([
                'session_token'  => $session->session_token,
                'channel_source' => $channelSource ?: ($session->access_mode === 'whatsapp' ? 'whatsapp' : 'web'),
                'customer_name'  => $session->visitor_name ?: 'Tamu Visa',
                'customer_phone' => $session->visitor_phone,
                'status'         => 'new',
                'last_message_at'=> Carbon::now(),
            ]);
        } else {
            if ($session->visitor_name && (!$inquiry->customer_name || $inquiry->customer_name === 'Tamu Visa')) {
                $inquiry->customer_name = $session->visitor_name;
            }
            if ($session->visitor_phone && !$inquiry->customer_phone) {
                $inquiry->customer_phone = $session->visitor_phone;
            }
            $inquiry->save();
        }
        return $inquiry;
    }

    public function defaultQuickReplies()
    {
        return [
            ['label' => 'Visa Only', 'text' => 'Saya mau tanya harga Visa Only'],
            ['label' => 'Visa + Bus', 'text' => 'Saya mau cek tarif Visa + Bus'],
            ['label' => 'Visa + BRN/Hotel', 'text' => 'Saya mau cek Visa + BRN Makkah Madinah'],
            ['label' => 'Persyaratan Visa', 'text' => 'Apa saja persyaratan pengajuan visa?'],
            ['label' => 'Hubungi Admin Raiza', 'text' => 'Saya mau lanjut order ke Admin'],
        ];
    }

    public function handleIncomingMessage($sessionToken, $messageText, $channelSource = 'web', $visitorName = null, $visitorPhone = null)
    {
        $boot = $this->startOrResumeSession($sessionToken, $channelSource, $visitorName, $visitorPhone);
        /** @var WebChatSession $session */
        $session = $boot['session'];
        /** @var VisaInquiry $inquiry */
        $inquiry = $boot['inquiry'];

        $cleanMsg = trim((string) $messageText);
        $ctx = $session->getContextArray();
        $parsed = $this->parser->parse($cleanMsg, $ctx);

        $userMessage = WebChatMessage::create([
            'session_id'   => $session->id,
            'sender'       => 'user',
            'intent'       => $parsed['intent'],
            'message_text' => $cleanMsg,
            'payload_json' => json_encode(['parsed' => $parsed], JSON_UNESCAPED_UNICODE),
        ]);

        $session->last_active_at = Carbon::now();
        $inquiry->last_message_preview = mb_substr($cleanMsg, 0, 200);
        $inquiry->last_message_at = Carbon::now();
        $inquiry->unread_admin_count = (int) $inquiry->unread_admin_count + 1;

        // If Admin CS has taken over this conversation, pause automated bot reply
        if ($inquiry->isHumanTakeoverActive()) {
            $session->save();
            $inquiry->save();
            return [
                'session'      => $session,
                'inquiry'      => $inquiry,
                'user_message' => $userMessage,
                'bot_message'  => null,
                'bot_paused'   => true,
                'quote'        => isset($ctx['last_quote']) ? $ctx['last_quote'] : null,
                'quick_replies'=> [],
            ];
        }

        // Auto-release expired takeover
        if ($inquiry->human_takeover && !$inquiry->isHumanTakeoverActive()) {
            $inquiry->human_takeover = false;
            $inquiry->human_takeover_until = null;
        }

        $replyData = $this->buildBotReply($parsed, $ctx, $inquiry);

        $session->setContextArray($ctx);
        $session->save();

        $botMessage = WebChatMessage::create([
            'session_id'   => $session->id,
            'sender'       => 'bot',
            'intent'       => $replyData['intent'],
            'message_text' => $replyData['text'],
            'payload_json' => json_encode([
                'quote'         => isset($replyData['quote']) ? $replyData['quote'] : null,
                'quick_replies' => isset($replyData['quick_replies']) ? $replyData['quick_replies'] : [],
                'wa_url'        => isset($replyData['wa_url']) ? $replyData['wa_url'] : null,
            ], JSON_UNESCAPED_UNICODE),
        ]);

        $inquiry->last_message_preview = mb_substr($replyData['text'], 0, 200);
        $inquiry->last_message_at = Carbon::now();
        $inquiry->save();

        return [
            'session'      => $session,
            'inquiry'      => $inquiry,
            'user_message' => $userMessage,
            'bot_message'  => $botMessage,
            'bot_paused'   => false,
            'quote'        => isset($replyData['quote']) ? $replyData['quote'] : null,
            'quick_replies'=> isset($replyData['quick_replies']) ? $replyData['quick_replies'] : [],
            'wa_url'       => isset($replyData['wa_url']) ? $replyData['wa_url'] : null,
        ];
    }

    protected function buildBotReply(array $parsed, array &$ctx, VisaInquiry $inquiry)
    {
        $intent = $parsed['intent'];

        if ($intent === 'reset') {
            $ctx = array_merge($ctx, [
                'service_type' => null, 'pax_count' => 0, 'makkah_days' => 0, 'madinah_days' => 0,
                'include_bus' => false, 'negotiation_level' => 0, 'awaiting_slot' => 'service_type', 'last_quote' => null,
            ]);
            return [
                'intent' => 'reset',
                'text' => "Baik, mari kita mulai perhitungan baru 😊\nSilakan pilih layanan:\n1️⃣ *Visa Only*\n2️⃣ *Visa + Bus*\n3️⃣ *Visa + BRN / Hotel*",
                'quick_replies' => $this->defaultQuickReplies(),
            ];
        }

        if ($parsed['service_type'] !== null) {
            if (isset($ctx['service_type']) && $ctx['service_type'] !== $parsed['service_type']) {
                $ctx['negotiation_level'] = 0;
            }
            $ctx['service_type'] = $parsed['service_type'];
        }
        if ($parsed['include_bus'] !== null) {
            $ctx['include_bus'] = (bool) $parsed['include_bus'];
        }
        if ($parsed['pax_count'] !== null && $parsed['pax_count'] > 0) {
            $ctx['pax_count'] = (int) $parsed['pax_count'];
        }
        if ($parsed['makkah_days'] !== null) {
            $ctx['makkah_days'] = (int) $parsed['makkah_days'];
        }
        if ($parsed['madinah_days'] !== null) {
            $ctx['madinah_days'] = (int) $parsed['madinah_days'];
        }

        if ($intent === 'requirements') {
            return $this->formatRequirementsReply();
        }
        if ($intent === 'price_table') {
            return $this->formatPriceTableReply();
        }
        if ($intent === 'order_handoff') {
            return $this->formatOrderHandoffReply($ctx, $inquiry);
        }
        if ($intent === 'greeting' && empty($ctx['service_type'])) {
            $ctx['awaiting_slot'] = 'service_type';
            return [
                'intent' => 'greeting',
                'text' => "Wa'alaikumussalam warahmatullah 🙏\nAda yang bisa kami bantu untuk pengajuan *Visa Umroh 1448 H*?\nUntuk *Visa Only*, *Visa + Bus*, atau *Visa + BRN/Hotel* nggih?",
                'quick_replies' => $this->defaultQuickReplies(),
            ];
        }
        if ($intent === 'price_inquiry' && empty($ctx['service_type'])) {
            $ctx['awaiting_slot'] = 'service_type';
            return [
                'intent' => 'ask_service_type',
                'text' => "Wa'alaikumussalam 🙏\nUntuk *Visa Only* nopo *Visa + Bus* atau *Visa + BRN/Hotel* nggih Pak/Bu/Ustadz?\nDan rencananya untuk *berapa pax*?",
                'quick_replies' => [
                    ['label' => 'Visa Only', 'text' => 'Visa only'],
                    ['label' => 'Visa + Bus', 'text' => 'Visa + bus'],
                    ['label' => 'Visa + BRN', 'text' => 'Visa + BRN'],
                    ['label' => 'Lihat Tabel Bus', 'text' => 'Lihat tabel harga Visa + Bus'],
                ],
            ];
        }
        if ($intent === 'negotiate') {
            return $this->handleNegotiation($parsed, $ctx, $inquiry);
        }
        if (empty($ctx['service_type'])) {
            $ctx['awaiting_slot'] = 'service_type';
            return [
                'intent' => 'ask_service_type',
                'text' => "Baik, untuk kebutuhan *{$ctx['pax_count']} pax* ini apakah *Visa Only*, *Visa + Bus*, atau *Visa + BRN/Hotel* nggih?",
                'quick_replies' => [
                    ['label' => 'Visa Only', 'text' => 'Visa only'],
                    ['label' => 'Visa + Bus', 'text' => 'Visa + bus'],
                    ['label' => 'Visa + BRN', 'text' => 'Visa + BRN'],
                ],
            ];
        }
        if (empty($ctx['pax_count']) || (int) $ctx['pax_count'] <= 0) {
            $ctx['awaiting_slot'] = 'pax_count';
            $svcLabel = $this->serviceLabel($ctx['service_type']);
            $hint = $ctx['service_type'] === 'visa_bus' ? "\n_(Tarif Visa + Bus tersedia otomatis untuk 15–50 pax)_" : '';
            return [
                'intent' => 'ask_pax',
                'text' => "Siap, untuk *{$svcLabel}* rencananya *berapa pax* nggih Pak/Bu/Ustadz?{$hint}",
                'quick_replies' => [
                    ['label' => '2 Pax', 'text' => '2 pax'], ['label' => '25 Pax', 'text' => '25 pax'],
                    ['label' => '35 Pax', 'text' => '35 pax'], ['label' => '45 Pax', 'text' => '45 pax'],
                ],
            ];
        }
        if (in_array($ctx['service_type'], ['visa_brn', 'visa_hotel'], true)
            && (int) $ctx['makkah_days'] <= 0 && (int) $ctx['madinah_days'] <= 0) {
            $ctx['awaiting_slot'] = 'brn_days';
            $cfg = $this->pricing->getConfigs();
            $r2 = (int) round((float) $cfg['brn_two_cities_sar_per_pax_day']);
            $r1 = (int) round((float) $cfg['brn_single_city_sar_per_pax_day']);
            return [
                'intent' => 'ask_brn_days',
                'text' => "Untuk *Visa + BRN* ({$ctx['pax_count']} pax), mohon info durasi hari BRN-nya:\n• *2 Kota* (Makkah & Madinah): *{$r2} SAR/pax/hari* per kota\n• *1 Kota saja*: *{$r1} SAR/pax/hari*\nContoh: _\"Makkah 4 hari Madinah 3 hari\"_",
                'quick_replies' => [
                    ['label' => 'Makkah 4H + Madinah 3H', 'text' => 'Makkah 4 hari Madinah 3 hari'],
                    ['label' => 'Makkah 5H + Madinah 4H', 'text' => 'Makkah 5 hari Madinah 4 hari'],
                    ['label' => 'Makkah saja 4H', 'text' => 'Makkah saja 4 hari'],
                    ['label' => 'Madinah saja 4H', 'text' => 'Madinah saja 4 hari'],
                ],
            ];
        }

        $ctx['awaiting_slot'] = null;
        return $this->computeAndFormatQuote($ctx, $inquiry, 'quote_provided');
    }

    protected function handleNegotiation(array $parsed, array &$ctx, VisaInquiry $inquiry)
    {
        if (empty($ctx['service_type'])) {
            $ctx['service_type'] = 'visa_only';
        }
        if (empty($ctx['pax_count']) || (int) $ctx['pax_count'] <= 0) {
            $ctx['pax_count'] = 1;
        }

        $cfg = $this->pricing->getConfigs();
        $floorUsd = (float) $cfg['visa_only_floor_usd'];
        $offered = $parsed['offered_price_usd'];

        if ($ctx['service_type'] === 'visa_only' && $offered !== null && $offered < $floorUsd) {
            $ctx['negotiation_level'] = 2;
            $resp = $this->computeAndFormatQuote($ctx, $inquiry, 'negotiation_floor_limit');
            $pic = isset($cfg['cs_pic_name']) ? $cfg['cs_pic_name'] : 'Raiza';
            $resp['text'] = "Mohon maaf Pak/Bu/Ustadz, untuk *{$offered} USD* belum bisa masuk 🙏\n"
                . "Harga paling mentok / spesial terbaik kami untuk *Visa Only* adalah *{$floorUsd} USD/pax*.\n\n"
                . $resp['text']
                . "\n\nJika ada kebutuhan khusus rombongan besar, silakan klik *Hubungi Admin {$pic}*.";
            $inquiry->status = 'negotiating';
            return $resp;
        }

        $ctx['negotiation_level'] = min(2, (isset($ctx['negotiation_level']) ? (int) $ctx['negotiation_level'] : 0) + 1);
        $inquiry->status = 'negotiating';

        $resp = $this->computeAndFormatQuote($ctx, $inquiry, 'negotiation_offer');
        $q = isset($resp['quote']) ? $resp['quote'] : null;
        if ($q && !empty($q['ok'])) {
            $prefix = !empty($q['at_floor'])
                ? "Baik Pak/Bu/Ustadz, kami bantu berikan *harga terbaik (nett mentok)* kami ya 🙏\n\n"
                : "Baik Pak/Bu/Ustadz, khusus untuk Bapak/Ibu kami bantu sesuaikan harganya ya 🙏\n\n";
            $resp['text'] = $prefix . $resp['text'];
        }
        return $resp;
    }

    protected function computeAndFormatQuote(array &$ctx, VisaInquiry $inquiry, $intentName)
    {
        $quote = $this->pricing->calculate([
            'service_type' => $ctx['service_type'], 'pax_count' => $ctx['pax_count'],
            'makkah_days' => isset($ctx['makkah_days']) ? (int) $ctx['makkah_days'] : 0,
            'madinah_days' => isset($ctx['madinah_days']) ? (int) $ctx['madinah_days'] : 0,
            'include_bus' => !empty($ctx['include_bus']),
            'negotiation_level' => isset($ctx['negotiation_level']) ? (int) $ctx['negotiation_level'] : 0,
            'hotel_makkah' => isset($ctx['hotel_makkah']) ? $ctx['hotel_makkah'] : null,
            'hotel_madinah' => isset($ctx['hotel_madinah']) ? $ctx['hotel_madinah'] : null,
        ]);

        $ctx['last_quote'] = $quote;
        $this->syncInquiryFromQuote($ctx, $quote, $inquiry);

        $cfg = $this->pricing->getConfigs();
        $pic = isset($cfg['cs_pic_name']) ? $cfg['cs_pic_name'] : 'Raiza';

        if (empty($quote['ok'])) {
            $waUrl = $this->pricing->buildWhatsappHandoffUrl("Halo Admin {$pic}, saya mau tanya tarif {$quote['service_label']} untuk {$quote['pax_count']} pax.");
            $inquiry->status = 'handed_off';
            return [
                'intent' => 'admin_quote_needed', 'quote' => $quote, 'wa_url' => $waUrl,
                'text' => "📌 *{$quote['service_label']} ({$quote['pax_count']} pax)*\n{$quote['reason']}\n\nSilakan lanjut konfirmasi dengan *Admin {$pic}* atau cek *Visa Only*.",
                'quick_replies' => [
                    ['label' => 'Cek Visa Only', 'text' => 'Visa only ' . $quote['pax_count'] . ' pax'],
                    ['label' => 'Lihat Tabel Bus', 'text' => 'Lihat tabel harga Visa + Bus'],
                    ['label' => 'Hubungi Admin ' . $pic, 'text' => 'Saya mau lanjut order ke Admin'],
                ],
            ];
        }

        $unitUsd = number_format($quote['unit_usd'], 0, ',', '.');
        $totalUsd = number_format($quote['total_usd'], 0, ',', '.');
        $totalIdr = number_format($quote['total_idr'], 0, ',', '.');
        $kursUsd = number_format($quote['kurs_usd_idr'], 0, ',', '.');

        $lines = [
            "📋 *Estimasi {$quote['service_label']} — {$quote['pax_count']} Pax*",
            "• Visa: *{$unitUsd} USD × {$quote['pax_count']} = {$totalUsd} USD*",
        ];
        if (!empty($quote['brn_total_sar']) && $quote['brn_total_sar'] > 0) {
            $brnPax = number_format($quote['brn_sar_per_pax'], 0, ',', '.');
            $brnTot = number_format($quote['brn_total_sar'], 0, ',', '.');
            $kursSar = number_format($quote['kurs_sar_idr'], 0, ',', '.');
            $lines[] = "• Aturan BRN: _{$quote['brn_rule_label']}_";
            $lines[] = "• Total BRN: *{$brnPax} SAR × {$quote['pax_count']} = {$brnTot} SAR* _(kurs Rp {$kursSar}/SAR)_";
        }
        $lines[] = "• Estimasi Total Rupiah: *≈ Rp {$totalIdr}* _(kurs Rp {$kursUsd}/USD)_";
        $lines[] = "\nJika cocok, ketik *\"Lanjut Order\"* atau cek *\"Persyaratan Visa\"*.";

        $waSummary = "Assalamualaikum Admin {$pic}, saya mau proses {$quote['service_label']} untuk {$quote['pax_count']} pax (Estimasi {$totalUsd} USD"
            . (!empty($quote['total_sar']) ? " + {$quote['total_sar']} SAR" : '') . ").";

        $qReplies = [
            ['label' => 'Lanjut Order', 'text' => 'Saya mau lanjut order'],
            ['label' => 'Persyaratan Visa', 'text' => 'Apa saja persyaratan visa?'],
        ];
        if (empty($quote['at_floor'])) {
            $qReplies[] = ['label' => 'Bisa Nego?', 'text' => 'Bisa kurang lagi harganya?'];
        }
        $qReplies[] = ['label' => 'Hitung Ulang', 'text' => 'Reset'];

        return [
            'intent' => $intentName, 'text' => implode("\n", $lines), 'quote' => $quote,
            'wa_url' => $this->pricing->buildWhatsappHandoffUrl($waSummary), 'quick_replies' => $qReplies,
        ];
    }

    protected function formatRequirementsReply()
    {
        $lines = ["💡 *Persyaratan Pengajuan Visa Umroh 1448 H:*"];
        foreach ($this->pricing->getRequirementsList() as $idx => $item) {
            $lines[] = ($idx + 1) . '. ' . $item;
        }
        $lines[] = "\nApakah Bapak/Ibu ingin sekalian hitung estimasi biayanya?";
        return ['intent' => 'requirements', 'text' => implode("\n", $lines), 'quick_replies' => $this->defaultQuickReplies()];
    }

    protected function formatPriceTableReply()
    {
        $cfg = $this->pricing->getConfigs();
        $lines = ["📊 *Daftar Tarif Visa + Bus (VISA UPDATE 3 DES 26):*"];
        foreach ($this->pricing->getBusTiers('regular') as $t) {
            $range = ((int) $t['min_pax'] === (int) $t['max_pax']) ? ($t['min_pax'] . ' pax') : ($t['min_pax'] . '-' . $t['max_pax'] . ' pax');
            $lines[] = "• {$range}: *" . (int) round((float) $t['price_usd_per_pax']) . " USD*";
        }
        $lines[] = "\n• *Visa Only*: " . (int) round((float) $cfg['visa_only_publish_usd']) . " USD/pax";
        $lines[] = "• *BRN 2 Kota*: " . (int) round((float) $cfg['brn_two_cities_sar_per_pax_day']) . " SAR/pax/hari per kota";
        $lines[] = "• *BRN 1 Kota Saja*: " . (int) round((float) $cfg['brn_single_city_sar_per_pax_day']) . " SAR/pax/hari";
        return [
            'intent' => 'price_table', 'text' => implode("\n", $lines),
            'quick_replies' => [
                ['label' => '25 Pax + Bus', 'text' => 'Visa + bus 25 pax'],
                ['label' => '35 Pax + Bus', 'text' => 'Visa + bus 35 pax'],
                ['label' => '45 Pax + Bus', 'text' => 'Visa + bus 45 pax'],
                ['label' => 'Lanjut Order', 'text' => 'Saya mau lanjut order'],
            ],
        ];
    }

    protected function formatOrderHandoffReply(array &$ctx, VisaInquiry $inquiry)
    {
        $cfg = $this->pricing->getConfigs();
        $pic = isset($cfg['cs_pic_name']) ? $cfg['cs_pic_name'] : 'Raiza';
        $picPhone = isset($cfg['cs_pic_phone']) ? $cfg['cs_pic_phone'] : '6289682053296';
        $company = isset($cfg['company_name']) ? $cfg['company_name'] : 'PT. An Namiroh Travelindo';
        $quote = isset($ctx['last_quote']) ? $ctx['last_quote'] : null;

        $summary = 'Layanan Visa Umroh 1448 H';
        if ($quote && !empty($quote['ok'])) {
            $summary = "{$quote['service_label']} ({$quote['pax_count']} pax) — {$quote['total_usd']} USD"
                . (!empty($quote['total_sar']) ? " + {$quote['total_sar']} SAR" : '')
                . ' (≈ Rp ' . number_format($quote['total_idr'], 0, ',', '.') . ')';
        }
        $inquiry->status = 'handed_off';
        $reqLines = [];
        foreach ($this->pricing->getRequirementsList() as $i => $r) {
            $reqLines[] = ($i + 1) . '. ' . $r;
        }
        $waUrl = $this->pricing->buildWhatsappHandoffUrl("Assalamu'alaikum Admin {$pic} ({$company}), saya ingin proses order:\n{$summary}\nNama: " . ($inquiry->customer_name ?: '-'));
        $text = "✅ *Siap Proses Order Visa Umroh!*\nRingkasan: *{$summary}*\n\nMohon siapkan berkas:\n"
            . implode("\n", $reqLines) . "\n\nTim *{$company}* — *Admin {$pic}* (+{$picPhone}) sudah menerima permintaan ini.";

        return ['intent' => 'order_handoff', 'text' => $text, 'quote' => $quote, 'wa_url' => $waUrl, 'quick_replies' => [['label' => 'Hitung Paket Lain', 'text' => 'Reset']]];
    }

    protected function syncInquiryFromQuote(array $ctx, array $quote, VisaInquiry $inquiry)
    {
        $inquiry->service_type = $quote['service_type'];
        $inquiry->pax_count = (int) $quote['pax_count'];
        $inquiry->makkah_days = isset($ctx['makkah_days']) ? (int) $ctx['makkah_days'] : 0;
        $inquiry->madinah_days = isset($ctx['madinah_days']) ? (int) $ctx['madinah_days'] : 0;
        $inquiry->pricing_scheme = isset($quote['pricing_scheme']) ? (string) $quote['pricing_scheme'] : 'regular';
        $inquiry->negotiation_level = isset($quote['negotiation_level']) ? (int) $quote['negotiation_level'] : 0;
        $inquiry->quoted_unit_usd = (float) (isset($quote['unit_usd']) ? $quote['unit_usd'] : 0);
        $inquiry->quoted_brn_sar_per_pax = (float) (isset($quote['brn_sar_per_pax']) ? $quote['brn_sar_per_pax'] : 0);
        $inquiry->quoted_hotel_sar_total = (float) (isset($quote['hotel_total_sar']) ? $quote['hotel_total_sar'] : 0);
        $inquiry->kurs_usd_idr = (float) (isset($quote['kurs_usd_idr']) ? $quote['kurs_usd_idr'] : 0);
        $inquiry->kurs_sar_idr = (float) (isset($quote['kurs_sar_idr']) ? $quote['kurs_sar_idr'] : 0);
        $inquiry->quoted_total_usd = (float) (isset($quote['total_usd']) ? $quote['total_usd'] : 0);
        $inquiry->quoted_total_sar = (float) (isset($quote['total_sar']) ? $quote['total_sar'] : 0);
        $inquiry->quoted_total_idr = (float) (isset($quote['total_idr']) ? $quote['total_idr'] : 0);
        if (!in_array($inquiry->status, ['negotiating', 'handed_off', 'confirmed'], true)) {
            $inquiry->status = !empty($quote['ok']) ? 'quoted' : 'handed_off';
        }
    }

    protected function serviceLabel($code)
    {
        $map = ['visa_only' => 'Visa Only', 'visa_bus' => 'Visa + Bus', 'visa_brn' => 'Visa + BRN', 'visa_hotel' => 'Visa + BRN / Hotel'];
        return isset($map[$code]) ? $map[$code] : 'Visa Umroh';
    }
}
