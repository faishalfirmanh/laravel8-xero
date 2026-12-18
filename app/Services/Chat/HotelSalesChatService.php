<?php

namespace App\Services\Chat;

use App\Models\Chat\HotelChatOrder;
use App\Models\Chat\HotelSalesConfig;
use App\Models\Chat\WebChatSession;
use App\Models\Hotel\HotelRateOffer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class HotelSalesChatService
{
    protected $pricingService;
    protected $hotelQuery;

    public function __construct(B2bPricingService $pricingService, HotelChatQueryService $hotelQuery)
    {
        $this->pricingService = $pricingService;
        $this->hotelQuery = $hotelQuery;
    }

    public static function defaultSalesConfigs()
    {
        return [
            'max_auto_less_sar'      => ['label' => 'Batas Less SAR Otomatis/Malam', 'val' => 5, 'txt' => null, 'unit' => 'SAR', 'notes' => 'Batas nego otomatis sebelum eskalasi Admin'],
            'addon_ro_to_fb_sar'     => ['label' => 'Upgrade Meal RO -> Full Board (FB)', 'val' => 140, 'txt' => null, 'unit' => 'SAR', 'notes' => 'Per kamar per malam'],
            'addon_extra_bed_sar'    => ['label' => 'Extra Bed per Malam', 'val' => 120, 'txt' => null, 'unit' => 'SAR', 'notes' => 'Anak <5 th gratis sharing bed'],
            'addon_ziarah_thaif_idr' => ['label' => 'Layanan Tambahan: Ziarah Thaif', 'val' => 300000, 'txt' => null, 'unit' => 'IDR', 'notes' => 'Per pax'],
            'addon_jabal_magnet_idr' => ['label' => 'Layanan Tambahan: Jabal Magnet + Wahyu', 'val' => 245000, 'txt' => null, 'unit' => 'IDR', 'notes' => 'Per pax'],
            'addon_bus_transfer_sar' => ['label' => 'Sewa Bus / Transfer Saudi', 'val' => 2300, 'txt' => null, 'unit' => 'SAR', 'notes' => 'Per bis'],
            'pic_hotel_name'         => ['label' => 'PIC Admin Hotel', 'val' => 0, 'txt' => 'Tim Hotel An Namiroh (Nia / Hilda)', 'unit' => 'TEXT', 'notes' => 'PIC Admin'],
        ];
    }

    public function ensureDefaults()
    {
        if (Schema::hasTable('hotel_sales_configs')) {
            foreach (self::defaultSalesConfigs() as $key => $m) {
                HotelSalesConfig::firstOrCreate(
                    ['config_key' => $key],
                    ['label' => $m['label'], 'numeric_value' => $m['val'], 'text_value' => $m['txt'], 'unit' => $m['unit'], 'notes' => $m['notes']]
                );
            }
        }
    }

    public function getConfigs()
    {
        $map = [];
        foreach (self::defaultSalesConfigs() as $k => $m) {
            $map[$k] = $m['txt'] !== null ? $m['txt'] : (float) $m['val'];
        }
        if (Schema::hasTable('hotel_sales_configs')) {
            foreach (HotelSalesConfig::all() as $row) {
                $map[$row->config_key] = $row->unit === 'TEXT' ? (string) $row->text_value : (float) $row->numeric_value;
            }
        }
        return $map;
    }

    public function seedEmail358Rates()
    {
        $this->ensureDefaults();
        if (!Schema::hasTable('hotel_rate_offers')) {
            return 0;
        }
        $rows = array_merge($this->email358RegulerRows(), $this->email358RamadhanRows());
        $count = 0;
        foreach ($rows as $r) {
            HotelRateOffer::updateOrCreate(
                ['hotel_name' => $r[0], 'city' => $r[1], 'season_category' => $r[5]],
                [
                    'area_zone'        => $r[2],
                    'season_period'    => $r[3],
                    'meal_plan'        => $r[4],
                    'rate_dbl_sar'     => $r[6],
                    'rate_trpl_sar'    => $r[7],
                    'rate_quad_sar'    => $r[8],
                    'rate_quint_sar'   => $r[9],
                    'rate_dbl_ro_sar'  => $r[10],
                    'rate_trpl_ro_sar' => $r[11],
                    'rate_quad_ro_sar' => $r[12],
                    'max_discount_sar' => $r[13],
                    'notes'            => $r[14],
                ]
            );
            $count++;
        }
        return $count;
    }

    protected function email358RegulerRows()
    {
        return [
            ['Al Amin Ajyad', 'MAKKAH', 'AJYAD', 'Reguler 1448H (Jan-Feb)', 'FB', 'REGULER', 260, 290, 320, 355, 0, 0, 0, 5, 'Area Ajyad Mushofi · QUAD FB 320'],
            ['Midhal Al Aez', 'MAKKAH', 'AJYAD', 'Reguler 1448H (Jan-Feb)', 'FB', 'REGULER', 280, 315, 350, 385, 0, 0, 0, 5, 'Area Ajyad · QUAD FB 350'],
            ['Matheer Jiwar', 'MAKKAH', 'MISFALAH', 'Reguler 1448H (Jan-Feb)', 'FB', 'REGULER', 270, 300, 335, 370, 0, 0, 0, 5, 'Area Misfalah · QUAD FB 335'],
            ['Tara Zahaby', 'MAKKAH', 'MISFALAH', 'Reguler 1448H (Des-Jan)', 'FB', 'REGULER', 350, 385, 415, 450, 275, 310, 340, 5, 'Misfalah · DBL RO 275 & QUAD FB 415'],
            ['Emar Sultan', 'MAKKAH', 'AJYAD', 'Reguler 1448H (Des-Jan)', 'FB', 'REGULER', 465, 500, 530, 565, 0, 0, 0, 5, 'Area Ajyad · DBL FB 465'],
            ['Sunrise Ajyad', 'MAKKAH', 'AJYAD', 'Reguler 1448H (Jan-Feb)', 'FB', 'REGULER', 405, 440, 475, 510, 0, 0, 0, 5, 'Area Ajyad · QUAD FB 475'],
            ['Nada Ajyad', 'MAKKAH', 'AJYAD', 'Reguler 1448H (Jan)', 'FB', 'REGULER', 505, 540, 575, 610, 0, 0, 0, 5, 'Area Ajyad · DBL FB 505'],
            ['Rawabi Zamzam', 'MAKKAH', 'AJYAD', 'Reguler 1448H (Jan)', 'FB', 'REGULER', 510, 545, 580, 615, 0, 0, 0, 5, 'Area Ajyad · DBL FB 510'],
            ['Azka Assafwa', 'MAKKAH', 'AJYAD', 'Reguler 1448H', 'FB', 'REGULER', 670, 710, 750, 790, 0, 0, 0, 5, 'Area Ajyad · DBL FB 670'],
            ['Burj Mawaddah', 'MADINAH', 'MARKAZIYAH', 'Reguler 1448H (Jan)', 'FB', 'REGULER', 395, 425, 455, 490, 0, 0, 0, 5, 'Setaraf Burj Muchtara · QUAD FB 455'],
            ['Andalus Dar Salam', 'MADINAH', 'MARKAZIYAH', 'Reguler 1448H (1-15 Jan)', 'FB', 'REGULER', 615, 650, 685, 720, 0, 0, 0, 5, 'Markaziyah · QUAD FB 685'],
            ['Merag Salam', 'MADINAH', 'MARKAZIYAH', 'Reguler 1448H (1-15 Jan)', 'FB', 'REGULER', 675, 710, 745, 780, 0, 0, 0, 5, 'Markaziyah · QUAD FB 745'],
            ['Fayrus Satta', 'MADINAH', 'MARKAZIYAH', 'Reguler 1448H', 'FB', 'REGULER', 665, 700, 745, 790, 565, 600, 640, 5, 'DBL RO 565, TPL FB 700, QUAD FB 745, QUINT FB 790'],
            ['Royal Andalus', 'MADINAH', 'MARKAZIYAH', 'Reguler 1448H (1-15 Jan)', 'FB', 'REGULER', 765, 800, 835, 870, 0, 0, 0, 5, 'Markaziyah · QUAD FB 835'],
            ['Al Anshor Golden Tulip', 'MADINAH', 'MARKAZIYAH', 'Reguler 1448H (Des-Jan)', 'FB', 'REGULER', 875, 915, 955, 995, 0, 0, 0, 5, 'Markaziyah · DBL FB 875'],
        ];
    }

    protected function email358RamadhanRows()
    {
        return [
            ['Hibba Mohagren', 'MAKKAH', 'MISFALAH', '01-20 Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_1_20', 460, 490, 525, 560, 0, 0, 0, 5, 'Misfalah · per malam'],
            ['Hibba Mohagren', 'MAKKAH', 'MISFALAH', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 12600, 13100, 13700, 14200, 0, 0, 0, 0, 'Paket Last 10 Days Misfalah'],
            ['Hibba Mohagren', 'MAKKAH', 'MISFALAH', 'Full Ramadhan', 'IFTAR_SAHOUR', 'FULL_RAMADHAN', 21000, 21800, 22500, 23200, 0, 0, 0, 0, 'Paket Full Ramadhan Misfalah'],
            ['Tara Zahaby', 'MAKKAH', 'MISFALAH', '01-20 Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_1_20', 395, 425, 455, 490, 0, 0, 0, 5, 'Misfalah · per malam'],
            ['Tara Zahaby', 'MAKKAH', 'MISFALAH', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 9100, 9800, 10500, 11000, 0, 0, 0, 0, 'Paket Last 10 Days Misfalah'],
            ['Tara Zahaby', 'MAKKAH', 'MISFALAH', 'Full Ramadhan', 'IFTAR_SAHOUR', 'FULL_RAMADHAN', 16000, 16800, 17500, 18200, 0, 0, 0, 0, 'Paket Full Ramadhan Misfalah'],
            ['Matheer Jiwar', 'MAKKAH', 'MISFALAH', '01-20 Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_1_20', 365, 395, 425, 460, 0, 0, 0, 5, 'Misfalah · per malam'],
            ['Matheer Jiwar', 'MAKKAH', 'MISFALAH', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 8100, 8800, 9500, 10000, 0, 0, 0, 0, 'Paket Last 10 Days Misfalah'],
            ['Matheer Jiwar', 'MAKKAH', 'MISFALAH', 'Full Ramadhan', 'IFTAR_SAHOUR', 'FULL_RAMADHAN', 15000, 15800, 16500, 17200, 0, 0, 0, 0, 'Paket Full Ramadhan Misfalah'],
            ['Snood Ajyad', 'MAKKAH', 'AJYAD', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 17000, 17500, 18000, 18500, 0, 0, 0, 0, 'Ajyad Mushofi · Quad Iftar Sahour'],
            ['Nada Ajyad', 'MAKKAH', 'AJYAD', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 15000, 15500, 16000, 16500, 0, 0, 0, 0, 'Ajyad Mushofi · Quad Iftar Sahour'],
            ['Wahat Ajyad', 'MAKKAH', 'AJYAD', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 15000, 15500, 16000, 16500, 0, 0, 0, 0, 'Ajyad Mushofi · Quad Iftar Sahour'],
            ['Address Ajyad', 'MAKKAH', 'AJYAD', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 13000, 13500, 14000, 14500, 0, 0, 0, 0, 'Ajyad Mushofi · Quad Iftar Sahour'],
            ['Romance Ajyad', 'MAKKAH', 'AJYAD', 'Last 10 Days Ramadhan', 'IFTAR_SAHOUR', 'RAMADHAN_LAST10', 12000, 12500, 13000, 13500, 0, 0, 0, 0, 'Ajyad Mushofi · Quad Iftar Sahour'],
        ];
    }

    public function handleMessage(WebChatSession $session, $text, $isInternal = false)
    {
        $lower = mb_strtolower(trim((string) $text));
        $ctx = $session->getContextArray();
        $lastQuote = isset($ctx['last_hotel_quote']) && is_array($ctx['last_hotel_quote']) ? $ctx['last_hotel_quote'] : null;

        // 1. Greeting / Welcome
        if (preg_match('/^(halo|hai|hi|assalam|assalamu|p|mbak|mas|help|menu|mulai|start|\?)/i', $lower) && strlen($lower) < 28) {
            return [
                'intent'  => 'hotel_sales_welcome',
                'text'    => "Wa'alaikumussalam wr. wb. 🙏 Selamat datang di Layanan Penjualan Hotel *PT. An Namiroh Travelindo*.\n\nKami siap membantu:\n🏨 *Pesan / Cek Harga Hotel Makkah & Madinah* (Full Board / Room Only)\n🛏️ *Upgrade Kamar ke Double / Triple*\n🌙 *Tarif Hotel Ramadhan* (01-20, Last 10 Days, Full Ramadhan · Zona Ajyad & Misfalah)\n✨ *Layanan Tambahan* (Upgrade RO→FB, Extra Bed, Extend Malam, Ziarah Thaif, Bus)\n\nSilakan langsung ketik request hotel Anda, contoh:\n_\"Al Amin Ajyad in 10 jan - 20 jan 2 quad FB\"_ atau _\"Upgrade Manazil 5 malam ke double berapa?\"_",
                'payload' => ['type' => 'quick_hints', 'hints' => [
                    'Al Amin Ajyad in 10 jan - 20 jan 2 quad FB',
                    'Upgrade kamar Matheer Jiwar 5 malam ke double',
                    'Tarif Ramadhan Ajyad 10 hari terakhir',
                    'Layanan tambahan (RO ke FB, Extra Bed, Ziarah)',
                    'Kirim format request hotel',
                ]],
            ];
        }

        // 2. Request Format Template (exact SOP from Email #356 & #358)
        if (preg_match('/(format\s*request|format\s*pesan|cara\s*pesan|cara\s*order)/i', $lower)) {
            $fmt = "Nama : \nNo. HP / WA : \nKota : MAKKAH / MADINAH\nNama Hotel : \nCheck-in : \nCheck-out : \nJumlah & Tipe Kamar : (mis. 2 Quad FB / 1 Double RO)\nLayanan Tambahan : (opsional)";
            return [
                'intent'  => 'hotel_format_template',
                'text'    => "Silakan lengkapi format berikut nggih Bapak/Ibu agar kami langsung hitungkan ketersediaan & harganya:\n\n" . $fmt . "\n\nAtau klik ikon 🧮 Kalkulator di pojok kanan atas untuk mengisi cepat.",
                'payload' => ['type' => 'hotel_format_template', 'template' => $fmt],
            ];
        }

        // 3. Closing / Deal ("saya ambil", "ok deal", "buatkan invoice", "pesan ini")
        if (preg_match('/(saya ambil|sy ambil|kita ambil|ok ambil|jadi mbak|jadi pak|deal|lanjut order|buatkan inv|terbitkan inv|pesan sekarang|fix ambil|ambil ini)/i', $lower)) {
            return $this->handleClosingDeal($session, $text, $lastQuote);
        }

        // 4. Negotiation / Less SAR ("kurang", "less", "tawar", "800 aja", "bisa turun")
        if ($lastQuote && preg_match('/(kurang|less|nego|tawar|diskon|potong|turun|\b\d{3,5}\s*(?:aja|saja|sar|ya|mbak|pak))/i', $lower)) {
            return $this->handleNegotiation($session, $text, $lastQuote);
        }

        // 5. Add-on / Extra Services (RO->FB, Extra Bed, Anak <5th, Extend, Ziarah Thaif, Bus)
        if (preg_match('/(layanan tambahan|add.?on|extra\s*bed|ekstra\s*bed|anak|children|extend|perpanjang|ro\s*(?:ke|to)\s*fb|makan|ziarah|thaif|bus)/i', $lower) && !preg_match('/\b(in\s+\d|check.?in)\b/i', $lower)) {
            return $this->handleAddonServices($text);
        }

        // 6. Upgrade Room (Quad -> Double / Triple)
        if (preg_match('/(upgrade|up\s*grade|ganti\s*ke\s*(?:double|dobel|doble|triple)|klo\s*(?:double|dobel|doble|triple)|kalau\s*(?:double|dobel|doble|triple)|selisih\s*(?:double|triple))/i', $lower)) {
            return $this->handleRoomUpgrade($session, $text, $lastQuote);
        }

        // 7. Ramadhan / Area Zone Inquiry (Ajyad / Misfalah / Last 10 Days / Full Ramadhan)
        if (preg_match('/(ramadhan|ramadan|akhir\s*ramad|last\s*10|full\s*ramad|iftar|sahour|sahur|ajyad\s*mushofi|daerah\s*(?:ajyad|misfalah)|zona\s*(?:ajyad|misfalah))/i', $lower)) {
            return $this->handleRamadhanAndZone($session, $text);
        }

        // 8. Internal-only operational check (only if internal staff)
        if ($isInternal && preg_match('/(laporan\s*check.?in|vendor|muassasah|cash\s*saudi|alokasi\s*grup)/i', $lower)) {
            return null; // delegate back to existing internal hotel query
        }

        // 9. Default: Free-text Hotel Sales Quotation (supports hotel name, In-Out dates, room count, QUAD/TPL/DBL/QUINT, FB/RO, equivalent alternatives)
        return $this->handleHotelBookingQuote($session, $text);
    }

    protected function handleAddonServices($text)
    {
        $cfg = $this->getConfigs();
        $kurs = (float) $this->pricingService->getActiveKursSar()['kurs'];

        $addons = [
            ['name' => 'Upgrade Meal RO → Full Board (FB)', 'price' => 'SAR ' . number_format($cfg['addon_ro_to_fb_sar'], 0, ',', '.') . ' / kamar / malam', 'est_idr' => round($cfg['addon_ro_to_fb_sar'] * $kurs), 'note' => 'Termasuk makan 3x/hari (Indonesia/buffet)'],
            ['name' => 'Extra Bed Tambahan', 'price' => 'SAR ' . number_format($cfg['addon_extra_bed_sar'], 0, ',', '.') . ' / malam', 'est_idr' => round($cfg['addon_extra_bed_sar'] * $kurs), 'note' => 'Anak usia <5 tahun gratis sharing bed dgn orang tua'],
            ['name' => 'Extend / Tambah Malam Hotel', 'price' => 'Mengikuti rate harian hotel', 'est_idr' => 0, 'note' => 'Sebutkan nama hotel & tanggal check-out baru'],
            ['name' => 'Ziarah Tambahan: City Tour Thaif', 'price' => 'Rp ' . number_format($cfg['addon_ziarah_thaif_idr'], 0, ',', '.') . ' / pax', 'est_idr' => (float) $cfg['addon_ziarah_thaif_idr'], 'note' => 'Include transport & makan siang'],
            ['name' => 'Ziarah Jabal Magnet + Museum Wahyu', 'price' => 'Rp ' . number_format($cfg['addon_jabal_magnet_idr'], 0, ',', '.') . ' / pax', 'est_idr' => (float) $cfg['addon_jabal_magnet_idr'], 'note' => 'Include tiket masuk Museum Wahyu'],
            ['name' => 'Bus / Transfer Bandara Saudi', 'price' => 'SAR ' . number_format($cfg['addon_bus_transfer_sar'], 0, ',', '.') . ' / bis', 'est_idr' => round($cfg['addon_bus_transfer_sar'] * $kurs), 'note' => 'Rute Jeddah – Madinah – Makkah – Jeddah'],
        ];

        $noteChild = (stripos($text, 'anak') !== false || stripos($text, 'children') !== false)
            ? "\n\n📌 *Info Anak:* Anak usia di bawah 5 tahun aman untuk *sharing bed* bersama orang tua (tanpa biaya bed tambahan)."
            : '';

        return [
            'intent'  => 'hotel_addons',
            'text'    => "Berikut daftar *Layanan Tambahan Hotel & Saudi* PT. An Namiroh Travelindo (Kurs SAR Rp " . number_format($kurs, 0, ',', '.') . "):" . $noteChild . "\n\nKetik layanan yang ingin ditambahkan atau ketik *\"Hubungi Admin\"* untuk pemesanan langsung.",
            'payload' => ['type' => 'hotel_addons', 'kurs_sar' => $kurs, 'addons' => $addons],
        ];
    }

    protected function handleRoomUpgrade(WebChatSession $session, $text, $lastQuote)
    {
        $nights = $this->extractNightsFromText($text);
        if ($nights <= 0) {
            $nights = ($lastQuote && !empty($lastQuote['nights'])) ? (int) $lastQuote['nights'] : 4;
        }
        $hotelName = $this->extractHotelKeyword($text);
        if ($hotelName === '' && $lastQuote && !empty($lastQuote['hotel_name'])) {
            $hotelName = $lastQuote['hotel_name'];
        }
        if ($hotelName === '') {
            $hotelName = 'Matheer Jiwar';
        }

        $upg = $this->pricingService->calculateUpgradeRoom([
            'hotel_1_name'   => $hotelName,
            'hotel_1_nights' => $nights,
        ]);

        $offer = HotelRateOffer::where('hotel_name', 'like', '%' . $hotelName . '%')
            ->where('season_category', 'REGULER')->orderByDesc('updated_at')->first();
        if (!$offer) {
            $offer = HotelRateOffer::where('hotel_name', 'like', '%' . $hotelName . '%')->orderByDesc('updated_at')->first();
        }

        $kurs = (float) $upg['kurs_sar'];
        $roomInfo = null;
        if ($offer) {
            $dblRate = (float) $offer->rate_dbl_sar;
            $tplRate = (float) $offer->rate_trpl_sar;
            $quadRate = (float) $offer->rate_quad_sar;
            $roomInfo = [
                'hotel_name'      => $offer->hotel_name,
                'city'            => $offer->city,
                'area_zone'       => $offer->area_zone,
                'rate_dbl_sar'    => $dblRate,
                'rate_dbl_ro_sar' => (float) $offer->rate_dbl_ro_sar,
                'rate_trpl_sar'   => $tplRate,
                'rate_quad_sar'   => $quadRate,
                'dbl_total_sar'   => round($dblRate * $nights, 2),
                'dbl_total_idr'   => round($dblRate * $nights * $kurs),
            ];
            $ctx = $session->getContextArray();
            $ctx['last_hotel_quote'] = [
                'order_type'         => 'upgrade_room',
                'hotel_name'         => $offer->hotel_name,
                'city'               => $offer->city,
                'area_zone'          => $offer->area_zone,
                'nights'             => $nights,
                'rooms_qty'          => 1,
                'room_type'          => stripos($text, 'triple') !== false ? 'TRIPLE' : 'DOUBLE',
                'meal_plan'          => stripos($text, 'ro') !== false ? 'RO' : 'FB',
                'rate_per_night_sar' => stripos($text, 'triple') !== false ? $tplRate : $dblRate,
                'max_discount_sar'   => (float) ($offer->max_discount_sar ?: 5),
                'discount_sar'       => 0,
                'kurs_sar'           => $kurs,
            ];
            $session->setContextArray($ctx);
        }

        $upg['room_rates'] = $roomInfo;
        return [
            'intent'  => 'hotel_room_upgrade',
            'text'    => "Berikut estimasi *Upgrade Kamar ke Double / Triple* untuk *{$hotelName}* ({$nights} malam):\n• Dari paket Quad → lihat *Tambahan per Pax*.\n• Pesan 1 kamar terpisah → lihat *Rate Kamar SAR/Malam*.\n\nKetik *\"Saya ambil\"* untuk proses invoice atau *\"Nego\"* untuk penawaran.",
            'payload' => ['type' => 'hotel_upgrade', 'upgrade' => $upg],
        ];
    }

    protected function handleRamadhanAndZone(WebChatSession $session, $text)
    {
        $lower = mb_strtolower($text);
        $kurs = (float) $this->pricingService->getActiveKursSar()['kurs'];

        $zone = stripos($lower, 'ajyad') !== false ? 'AJYAD'
            : (stripos($lower, 'misfalah') !== false ? 'MISFALAH'
            : ((stripos($lower, 'markaziyah') !== false || stripos($lower, 'madinah') !== false) ? 'MARKAZIYAH' : null));

        $season = preg_match('/(last\s*10|10\s*hari\s*terakhir|akhir\s*ramad)/i', $lower) ? 'RAMADHAN_LAST10'
            : (preg_match('/(full\s*ramad)/i', $lower) ? 'FULL_RAMADHAN'
            : (preg_match('/(1\s*[-–]\s*20|01\s*[-–]\s*20|awal\s*ramad)/i', $lower) ? 'RAMADHAN_1_20' : null));

        $q = HotelRateOffer::query();
        if ($season) {
            $q->where('season_category', $season);
        } elseif (preg_match('/(ramadhan|ramadan|iftar|sahour|sahur)/i', $lower)) {
            $q->whereIn('season_category', ['RAMADHAN_1_20', 'RAMADHAN_LAST10', 'FULL_RAMADHAN']);
        }
        if ($zone) {
            $q->where('area_zone', $zone);
        }

        $offers = $q->orderBy('season_category')->orderBy('rate_quad_sar')->limit(15)->get();
        $items = $offers->map(function ($o) use ($kurs) {
            $isPkg = in_array($o->season_category, ['RAMADHAN_LAST10', 'FULL_RAMADHAN'], true);
            return [
                'id'              => $o->id,
                'hotel_name'      => $o->hotel_name,
                'city'            => $o->city,
                'area_zone'       => $o->area_zone ?: '-',
                'season_period'   => $o->season_period,
                'season_category' => $o->season_category,
                'meal_plan'       => $o->meal_plan ?: 'IFTAR_SAHOUR',
                'is_package_rate' => $isPkg,
                'rate_quad_sar'   => (float) $o->rate_quad_sar,
                'rate_dbl_sar'    => (float) $o->rate_dbl_sar,
                'est_quad_idr'    => round((float) $o->rate_quad_sar * $kurs),
                'notes'           => $o->notes,
            ];
        })->values()->all();

        $title = 'Tarif Hotel' . ($season ? (' ' . str_replace('_', ' ', $season)) : ' Ramadhan / Zona') . ($zone ? " — Area {$zone}" : '');
        return [
            'intent'  => 'hotel_ramadhan_zone',
            'text'    => empty($items)
                ? "Belum ditemukan tarif untuk kriteria tersebut. Coba ketik *\"Tarif Ramadhan Ajyad\"* atau *\"Tarif Ramadhan Misfalah\"*."
                : "Berikut daftar *{$title}* (Iftar & Sahour / FB · Kurs SAR Rp " . number_format($kurs, 0, ',', '.') . "):\nSebutkan nama hotel & jumlah kamar untuk hitung total dan pesan.",
            'payload' => ['type' => 'hotel_ramadhan_list', 'title' => $title, 'kurs_sar' => $kurs, 'items' => $items],
        ];
    }

    protected function handleNegotiation(WebChatSession $session, $text, array $q)
    {
        $cfg = $this->getConfigs();
        $baseRate = (float) ($q['rate_per_night_sar'] ?? 0);
        $maxLess  = min((float) ($cfg['max_auto_less_sar'] ?? 5), (float) ($q['max_discount_sar'] ?? 5));
        $floor    = max(0.0, $baseRate - $maxLess);

        $offered = null;
        if (preg_match('/\b(\d{3,5})\b/', $text, $m)) {
            $cand = (float) $m[1];
            if ($cand >= 100 && $cand < $baseRate) {
                $offered = $cand;
            }
        }

        $session->chat_status = 'negotiating';
        if ($maxLess > 0 && ($offered === null || $offered >= $floor)) {
            $newRate = $offered !== null ? $offered : ($baseRate - min(3.0, $maxLess));
            $lessAmt = round($baseRate - $newRate, 2);
            $nights  = max(1, (int) ($q['nights'] ?? 1));
            $rooms   = max(1, (int) ($q['rooms_qty'] ?? 1));
            $kurs    = (float) ($q['kurs_sar'] ?? $this->pricingService->getActiveKursSar()['kurs']);

            $q['discount_sar']   = $lessAmt;
            $q['final_rate_sar'] = $newRate;
            $q['total_sar']      = round($newRate * $nights * $rooms, 2);
            $q['total_idr']      = round($q['total_sar'] * $kurs);
            $ctx = $session->getContextArray();
            $ctx['last_hotel_quote'] = $q;
            $session->setContextArray($ctx);
            $session->save();

            return [
                'intent'  => 'hotel_nego_approved',
                'text'    => "Boleh Bapak/Ibu 🙏 Untuk *{$q['hotel_name']}* ({$rooms} {$q['room_type']} {$q['meal_plan']} × {$nights}N), kami bantu *less {$lessAmt} SAR/malam* menjadi *SAR " . number_format($newRate, 0, ',', '.') . "/malam*.\nTotal: *SAR " . number_format($q['total_sar'], 0, ',', '.') . "* (est. Rp " . number_format($q['total_idr'], 0, ',', '.') . ").\n\nPripun Bapak/Ibu? Jika cocok, ketik *\"Saya ambil\"* agar segera kami terbitkan invoicenya.",
                'payload' => ['type' => 'hotel_sales_quote', 'quote' => $q],
            ];
        }

        $session->chat_status = 'handed_off';
        $session->human_takeover = true;
        $session->human_takeover_until = Carbon::now()->addMinutes(60);
        $session->save();

        $pic = (string) ($cfg['pic_hotel_name'] ?? 'Tim Hotel An Namiroh');
        return [
            'intent'  => 'hotel_nego_handoff',
            'text'    => "Baik Bapak/Ibu 🙏 Harga penawaran tersebut sudah mendekati nett hotel, jadi saya teruskan dulu ke *{$pic}* untuk dicekkan kemungkinan harga spesialnya. Mohon ditunggu sebentar nggih, Admin akan langsung membalas di chat ini.",
            'payload' => null,
        ];
    }

    protected function handleClosingDeal(WebChatSession $session, $text, $lastQuote)
    {
        if (!$lastQuote) {
            return [
                'intent' => 'hotel_deal_need_quote',
                'text'   => "Baik Bapak/Ibu 🙏 Mohon infokan dulu *nama hotel, tanggal check-in/out, dan jumlah/tipe kamar* (mis. *\"Al Amin Ajyad in 10 jan - 20 jan 2 quad FB\"*) agar kami catat pesanan & terbitkan invoicenya.",
            ];
        }

        $kurs     = (float) ($lastQuote['kurs_sar'] ?? $this->pricingService->getActiveKursSar()['kurs']);
        $nights   = max(1, (int) ($lastQuote['nights'] ?? 1));
        $rooms    = max(1, (int) ($lastQuote['rooms_qty'] ?? 1));
        $rate     = (float) ($lastQuote['final_rate_sar'] ?? ($lastQuote['rate_per_night_sar'] ?? 0));
        $disc     = (float) ($lastQuote['discount_sar'] ?? 0);
        $totalSar = !empty($lastQuote['is_package_rate']) ? round($rate * $rooms, 2) : round($rate * $nights * $rooms, 2);
        $totalIdr = round($totalSar * $kurs);

        $order = HotelChatOrder::create([
            'session_token'      => $session->session_token,
            'customer_name'      => $session->visitor_name ?: 'Customer Hotel #' . $session->id,
            'customer_phone'     => $session->visitor_phone,
            'order_type'         => $lastQuote['order_type'] ?? 'hotel_only',
            'hotel_name'         => $lastQuote['hotel_name'] ?? '-',
            'city'               => $lastQuote['city'] ?? 'MAKKAH',
            'area_zone'          => $lastQuote['area_zone'] ?? null,
            'check_in_label'     => $lastQuote['check_in_label'] ?? null,
            'check_out_label'    => $lastQuote['check_out_label'] ?? null,
            'nights'             => $nights,
            'rooms_qty'          => $rooms,
            'room_type'          => $lastQuote['room_type'] ?? 'QUAD',
            'meal_plan'          => $lastQuote['meal_plan'] ?? 'FB',
            'rate_per_night_sar' => $rate,
            'discount_sar'       => $disc,
            'total_sar'          => $totalSar,
            'kurs_sar'           => $kurs,
            'total_idr'          => $totalIdr,
            'notes'              => mb_substr($text, 0, 250),
            'status'             => 'deal_pending_invoice',
        ]);

        $session->chat_status = 'handed_off';
        $session->human_takeover = true;
        $session->human_takeover_until = Carbon::now()->addMinutes(60);
        $session->save();

        $waReminder = empty($session->visitor_phone)
            ? "\n\n📱 Mohon klik ikon 👤 di kanan atas untuk mengisi *Nama & No. WA* agar pengiriman Invoice PDF & Voucher lebih cepat."
            : '';

        return [
            'intent'  => 'hotel_order_confirmed',
            'text'    => "Alhamdulillah, siap Bapak/Ibu 🙏 Pesanan hotel Anda sudah kami catat (*#ORD-{$order->id}*):\n• Hotel: *{$order->hotel_name}* ({$order->city})\n• Kamar: *{$rooms} {$order->room_type} {$order->meal_plan}* ({$nights} malam)\n• Total: *SAR " . number_format($totalSar, 0, ',', '.') . "* (est. Rp " . number_format($totalIdr, 0, ',', '.') . ")\n\nTim Admin Hotel akan segera menerbitkan *Invoice PDF* di chat ini. Setelah pembayaran selesai, kami langsung ajukan konfirmasi & Voucher Hotelnya nggih 🙏" . $waReminder,
            'payload' => ['type' => 'hotel_order_confirmed', 'order' => $order->toArray()],
        ];
    }

    protected function handleHotelBookingQuote(WebChatSession $session, $text)
    {
        $lower  = mb_strtolower($text);
        $kurs   = (float) $this->pricingService->getActiveKursSar()['kurs'];
        $city   = (stripos($lower, 'makkah') !== false || stripos($lower, 'mekah') !== false) ? 'MAKKAH'
            : (stripos($lower, 'madinah') !== false ? 'MADINAH' : null);
        $meal   = preg_match('/\b(ro|room\s*only|tanpa\s*makan)\b/i', $lower) ? 'RO' : 'FB';
        $rtype  = preg_match('/\b(double|dobel|doble|dbl)\b/i', $lower) ? 'DOUBLE'
            : (preg_match('/\b(triple|tpl)\b/i', $lower) ? 'TRIPLE'
            : (preg_match('/\b(quint|qnt)\b/i', $lower) ? 'QUINT' : 'QUAD'));

        $rooms = 1;
        if (preg_match('/(\d{1,3})\s*(?:kamar|kmr|room|quad|qourd|triple|tpl|double|dobel|doble|dbl|quint)/i', $text, $rm)) {
            $rooms = max(1, (int) $rm[1]);
        }

        $dateInfo = $this->extractDateRangeAndNights($text);
        $nights = $dateInfo['nights'] > 0 ? $dateInfo['nights'] : 1;
        $kw = $this->extractHotelKeyword($text);

        // Find matching regular offers
        $q = HotelRateOffer::where('season_category', 'REGULER');
        if ($kw !== '') {
            $q->where('hotel_name', 'like', '%' . $kw . '%');
        }
        if ($city) {
            $q->where('city', $city);
        }
        $matches = $q->orderByDesc('updated_at')->limit(8)->get();

        // Fallback: if specific hotel not found, suggest equivalent hotels in same city or all reguler
        $isAlternative = false;
        if ($matches->isEmpty() && $kw !== '') {
            $isAlternative = true;
            $altQ = HotelRateOffer::where('season_category', 'REGULER');
            if ($city) {
                $altQ->where('city', $city);
            }
            $matches = $altQ->orderBy('rate_quad_sar')->limit(6)->get();
        }

        if ($matches->isEmpty()) {
            return [
                'intent' => 'hotel_not_found',
                'text'   => "Mohon maaf Bapak/Ibu, tarif untuk *\"{$kw}\"* belum ada di katalog instan. Ketik *\"Hubungi Admin\"* agar tim kami langsung cekkan ketersediaan & harga terbaru ke Saudi nggih 🙏",
            ];
        }

        // Single exact/top hotel quote when customer mentioned a specific hotel name & not alternative
        if (!$isAlternative && $kw !== '' && $matches->count() >= 1) {
            $best = $matches->first();
            $rate = $this->pickOfferRate($best, $rtype, $meal);
            $totalSar = round($rate * $nights * $rooms, 2);
            $totalIdr = round($totalSar * $kurs);

            $quote = [
                'order_type'         => 'hotel_only',
                'hotel_name'         => $best->hotel_name,
                'city'               => $best->city,
                'area_zone'          => $best->area_zone ?: '-',
                'season_period'      => $best->season_period,
                'check_in_label'     => $dateInfo['in_label'],
                'check_out_label'    => $dateInfo['out_label'],
                'nights'             => $nights,
                'rooms_qty'          => $rooms,
                'room_type'          => $rtype,
                'meal_plan'          => $meal,
                'rate_per_night_sar' => $rate,
                'final_rate_sar'     => $rate,
                'discount_sar'       => 0,
                'max_discount_sar'   => (float) ($best->max_discount_sar ?: 5),
                'total_sar'          => $totalSar,
                'kurs_sar'           => $kurs,
                'total_idr'          => $totalIdr,
                'rate_dbl_sar'       => (float) $best->rate_dbl_sar,
                'rate_trpl_sar'      => (float) $best->rate_trpl_sar,
                'rate_quad_sar'      => (float) $best->rate_quad_sar,
                'rate_dbl_ro_sar'    => (float) $best->rate_dbl_ro_sar,
                'wa_text'            => "*PENAWARAN HOTEL — PT. AN NAMIROH TRAVELINDO*\n🏨 *{$best->hotel_name}* ({$best->city}" . ($best->area_zone ? " · {$best->area_zone}" : '') . ")\n" . ($dateInfo['in_label'] ? "📅 IN {$dateInfo['in_label']} - {$dateInfo['out_label']} ({$nights}N)\n" : "⏱️ Durasi: {$nights} Malam\n") . "🛏️ {$rooms} Kamar {$rtype} {$meal}\n💰 Rate: *SAR " . number_format($rate, 0, ',', '.') . "* / kamar / malam\n💵 Total: *SAR " . number_format($totalSar, 0, ',', '.') . "* (est. Rp " . number_format($totalIdr, 0, ',', '.') . ")",
            ];

            $ctx = $session->getContextArray();
            $ctx['last_hotel_quote'] = $quote;
            $session->setContextArray($ctx);
            $session->chat_status = 'quoted';
            $session->save();

            return [
                'intent'  => 'hotel_sales_quote',
                'text'    => "Berikut penawaran *{$best->hotel_name}* ({$rooms} {$rtype} {$meal} × {$nights} malam):\n• Rate: *SAR " . number_format($rate, 0, ',', '.') . " / malam*\n• Total: *SAR " . number_format($totalSar, 0, ',', '.') . "* (est. Rp " . number_format($totalIdr, 0, ',', '.') . ")\n\nBagaimana Bapak/Ibu, apakah berkenan? Ketik *\"Saya ambil\"* untuk proses invoice, *\"Upgrade double\"*, atau *\"Bisa less?\"*.",
                'payload' => ['type' => 'hotel_sales_quote', 'quote' => $quote],
            ];
        }

        // Multiple options / equivalent hotel recommendations
        $items = $matches->map(function ($o) use ($rtype, $meal, $nights, $rooms, $kurs) {
            $rate = $this->pickOfferRate($o, $rtype, $meal);
            $totSar = round($rate * $nights * $rooms, 2);
            return [
                'id'                => $o->id,
                'hotel_name'        => $o->hotel_name,
                'city'              => $o->city,
                'area_zone'         => $o->area_zone ?: '-',
                'season_period'     => $o->season_period,
                'rate_dbl_sar'      => (float) $o->rate_dbl_sar,
                'rate_trpl_sar'     => (float) $o->rate_trpl_sar,
                'rate_quad_sar'     => (float) $o->rate_quad_sar,
                'rate_dbl_ro_sar'   => (float) $o->rate_dbl_ro_sar,
                'selected_type'     => $rtype . ' ' . $meal,
                'selected_rate_sar' => $rate,
                'nights'            => $nights,
                'rooms'             => $rooms,
                'estimate_sar'      => $totSar,
                'estimate_idr'      => round($totSar * $kurs),
            ];
        })->values()->all();

        $intro = $isAlternative
            ? "Untuk *\"{$kw}\"* sedang kami konfirmasikan ketersediaannya ke tim Saudi. Sementara itu, apakah Bapak/Ibu berkenan dengan opsi hotel setaraf berikut ({$rooms} {$rtype} {$meal} × {$nights}N)?"
            : "Berikut pilihan tarif hotel" . ($city ? " {$city}" : '') . " ({$rooms} {$rtype} {$meal} × {$nights}N · Kurs SAR Rp " . number_format($kurs, 0, ',', '.') . "):";

        return [
            'intent'  => 'hotel_rates',
            'text'    => $intro . "\nSebutkan nama hotel yang dipilih untuk penawaran detail & pemesanan.",
            'payload' => ['type' => 'hotel_rates', 'rates' => ['kurs_sar' => $kurs, 'room_type' => $rtype . ' ' . $meal, 'nights' => $nights, 'rooms' => $rooms, 'items' => $items]],
        ];
    }

    protected function pickOfferRate(HotelRateOffer $o, $rtype, $meal)
    {
        if ($meal === 'RO') {
            if ($rtype === 'DOUBLE' && (float) $o->rate_dbl_ro_sar > 0) { return (float) $o->rate_dbl_ro_sar; }
            if ($rtype === 'TRIPLE' && (float) $o->rate_trpl_ro_sar > 0) { return (float) $o->rate_trpl_ro_sar; }
            if ($rtype === 'QUAD' && (float) $o->rate_quad_ro_sar > 0) { return (float) $o->rate_quad_ro_sar; }
        }
        if ($rtype === 'DOUBLE' && (float) $o->rate_dbl_sar > 0) { return (float) $o->rate_dbl_sar; }
        if ($rtype === 'TRIPLE' && (float) $o->rate_trpl_sar > 0) { return (float) $o->rate_trpl_sar; }
        if ($rtype === 'QUINT' && (float) $o->rate_quint_sar > 0) { return (float) $o->rate_quint_sar; }
        return (float) ($o->rate_quad_sar ?: $o->rate_dbl_sar);
    }

    protected function extractNightsFromText($text)
    {
        $di = $this->extractDateRangeAndNights($text);
        return $di['nights'];
    }

    protected function extractDateRangeAndNights($text)
    {
        if (preg_match('/(\d{1,2})\s*(?:malam|mlm|night|n\b)/i', $text, $nm)) {
            return ['in_label' => null, 'out_label' => null, 'nights' => max(1, (int) $nm[1])];
        }
        $months = [
            'jan' => 1, 'januari' => 1, 'feb' => 2, 'februari' => 2, 'mar' => 3, 'maret' => 3,
            'apr' => 4, 'april' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'juni' => 6,
            'jul' => 7, 'juli' => 7, 'agu' => 8, 'ags' => 8, 'agustus' => 8, 'aug' => 8,
            'sep' => 9, 'sept' => 9, 'september' => 9, 'okt' => 10, 'oct' => 10, 'oktober' => 10,
            'nov' => 11, 'nop' => 11, 'november' => 11, 'des' => 12, 'dec' => 12, 'desember' => 12,
        ];
        if (preg_match('/(\d{1,2})\s*([a-z]{3,9})?\s*(?:-|–|s\/d|sd|sampai|to)\s*(\d{1,2})\s*([a-z]{3,9})/i', $text, $m)) {
            $d1 = (int) $m[1];
            $m2Key = strtolower($m[4]);
            $m1Key = !empty($m[2]) ? strtolower($m[2]) : $m2Key;
            $d2 = (int) $m[3];
            if (isset($months[$m1Key]) && isset($months[$m2Key])) {
                $y1 = (int) date('Y');
                $y2 = $months[$m2Key] < $months[$m1Key] ? ($y1 + 1) : $y1;
                try {
                    $maxD1 = Carbon::create($y1, $months[$m1Key], 1)->daysInMonth;
                    $maxD2 = Carbon::create($y2, $months[$m2Key], 1)->daysInMonth;
                    $c1 = Carbon::create($y1, $months[$m1Key], min($maxD1, max(1, $d1)));
                    $c2 = Carbon::create($y2, $months[$m2Key], min($maxD2, max(1, $d2)));
                    $diff = $c1->diffInDays($c2, false);
                    if ($diff >= 1 && $diff <= 45) {
                        return [
                            'in_label'  => $d1 . ' ' . strtoupper(substr($m1Key, 0, 3)),
                            'out_label' => $d2 . ' ' . strtoupper(substr($m2Key, 0, 3)),
                            'nights'    => (int) $diff,
                        ];
                    }
                } catch (\Throwable $e) {
                }
            }
        }
        return ['in_label' => null, 'out_label' => null, 'nights' => 0];
    }

    protected function extractHotelKeyword($text)
    {
        $clean = preg_replace('/\b(\d{1,2})\s*(?:jan|januari|feb|februari|mar|maret|apr|april|mei|may|jun|juni|jul|juli|agu|ags|agustus|aug|sep|sept|september|okt|oct|oktober|nov|nop|november|des|dec|desember)\b/i', ' ', $text);
        $clean = preg_replace('/\b(cek|cari|beli|pesan|request|req|harga|rate|tarif|estimasi|upgrade|up|grade|klo|kalau|berapa|brp|ya|mbak|pak|bu|bunda|hotel|only|kamar|kmr|room|makkah|mekah|madinah|quad|qourd|triple|tpl|double|dobel|doble|dbl|quint|fb|ro|full|board|malam|mlm|night|in|out|check|cek|untuk|di|ke|sd|sampai|dan|ada|kah|tidak|selisih|\d{1,4})\b/i', ' ', $clean);
        $clean = trim(preg_replace('/[^a-zA-Z\s]/', ' ', $clean));
        return trim(preg_replace('/\s+/', ' ', $clean));
    }
}
