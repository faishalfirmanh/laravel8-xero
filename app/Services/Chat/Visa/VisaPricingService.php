<?php

namespace App\Services\Chat\Visa;

use App\Models\Chat\VisaBusRateTier;
use App\Models\Chat\VisaPricingConfig;
use App\Models\Config\ConfigCurrency;
use App\Models\Hotel\HotelRateOffer;
use App\Models\MasterData\MasterCurrency;
use Illuminate\Support\Facades\Schema;

class VisaPricingService
{
    public function ensureDefaults()
    {
        try {
            if (Schema::hasTable('visa_pricing_configs')) {
                foreach (VisaPricingDefaults::configDefinitions() as $key => $meta) {
                    VisaPricingConfig::firstOrCreate(['config_key' => $key], $meta);
                }
            }
            if (Schema::hasTable('visa_bus_rate_tiers') && VisaBusRateTier::count() === 0) {
                foreach (VisaPricingDefaults::busRateTiers() as $tier) {
                    VisaBusRateTier::create(array_merge($tier, ['is_active' => true]));
                }
            }
        } catch (\Throwable $e) {
        }
    }

    public function getConfigs()
    {
        $result = [];
        foreach (VisaPricingDefaults::configDefinitions() as $key => $meta) {
            $result[$key] = $meta['numeric_value'] !== null ? (float) $meta['numeric_value'] : $meta['value_text'];
        }
        try {
            if (Schema::hasTable('visa_pricing_configs')) {
                foreach (VisaPricingConfig::all() as $row) {
                    $isNumUnit = in_array($row->unit, ['USD', 'SAR', 'SAR/pax/hari', 'IDR', 'FLAG', 'MENIT'], true);
                    if ($row->numeric_value !== null && ($isNumUnit || $row->value_text === null || $row->value_text === '')) {
                        $result[$row->config_key] = (float) $row->numeric_value;
                    } else {
                        $result[$row->config_key] = $row->value_text;
                    }
                }
            }
        } catch (\Throwable $e) {
        }
        return $result;
    }

    public function getRequirementsList()
    {
        $cfg = $this->getConfigs();
        $raw = isset($cfg['requirements_json']) ? $cfg['requirements_json'] : '[]';
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($decoded) || empty($decoded)) {
            return ['Scan Passport (JPEG)', 'Tiket pesawat PP', 'Booking Hotel Resmi Nusuk (BRN)', 'Manifest + Paket Info', 'Full payment'];
        }
        return array_values($decoded);
    }

    public function getGroupLinks()
    {
        $cfg = $this->getConfigs();
        $raw = isset($cfg['group_links_json']) ? $cfg['group_links_json'] : '{}';
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        return is_array($decoded) ? $decoded : [];
    }

    public function getLiveExchangeRates()
    {
        $cfg = $this->getConfigs();
        $usdRate = (float) (isset($cfg['default_kurs_usd_idr']) ? $cfg['default_kurs_usd_idr'] : 16500);
        $sarRate = (float) (isset($cfg['default_kurs_sar_idr']) ? $cfg['default_kurs_sar_idr'] : 4900);
        $usdSource = 'config_default';
        $sarSource = 'config_default';

        try {
            if (Schema::hasTable('m_currency')) {
                $usd = MasterCurrency::whereRaw('UPPER(code_curr) = ?', ['USD'])->where('nominal_currency', '>', 1000)->orderByDesc('updated_at')->first();
                if ($usd) {
                    $usdRate = (float) $usd->nominal_currency;
                    $usdSource = 'm_currency';
                }
                $sar = MasterCurrency::whereRaw('UPPER(code_curr) = ?', ['SAR'])->where('nominal_currency', '>', 1000)->orderByDesc('updated_at')->first();
                if ($sar) {
                    $sarRate = (float) $sar->nominal_currency;
                    $sarSource = 'm_currency';
                }
            }
            if ($sarSource === 'config_default' && Schema::hasTable('config_currencies')) {
                $cc = ConfigCurrency::orderByDesc('updated_at')->first();
                if ($cc && (float) $cc->nominal_rupiah_1_riyal > 1000) {
                    $sarRate = (float) $cc->nominal_rupiah_1_riyal;
                    $sarSource = 'config_currencies';
                }
            }
        } catch (\Throwable $e) {
        }

        return ['usd_idr' => $usdRate, 'usd_source' => $usdSource, 'sar_idr' => $sarRate, 'sar_source' => $sarSource];
    }

    public function getBusTiers($scheme = null)
    {
        try {
            if (Schema::hasTable('visa_bus_rate_tiers') && VisaBusRateTier::count() > 0) {
                $q = VisaBusRateTier::where('is_active', true);
                if ($scheme) {
                    $q->where('rate_scheme', $scheme);
                }
                return $q->orderBy('rate_scheme')->orderBy('min_pax')->get()->toArray();
            }
        } catch (\Throwable $e) {
        }
        $tiers = VisaPricingDefaults::busRateTiers();
        if (!$scheme) {
            return $tiers;
        }
        return array_values(array_filter($tiers, function ($t) use ($scheme) {
            return $t['rate_scheme'] === $scheme;
        }));
    }

    public function lookupBusTier($pax, $scheme = null)
    {
        $paxInt = (int) $pax;
        $cfg = $this->getConfigs();
        $activeScheme = $scheme ?: (isset($cfg['bus_pricing_mode']) ? (string) $cfg['bus_pricing_mode'] : 'regular');

        $findIn = function ($schemeName) use ($paxInt) {
            foreach ($this->getBusTiers($schemeName) as $tier) {
                if ($paxInt >= (int) $tier['min_pax'] && $paxInt <= (int) $tier['max_pax']) {
                    return $tier;
                }
            }
            return null;
        };

        $match = $findIn($activeScheme);
        if ($match) {
            return $match;
        }
        return $activeScheme === 'promo' ? $findIn('regular') : null;
    }

    public function lookupHotelEstimate($hotelName, $city = null)
    {
        $clean = trim((string) $hotelName);
        if ($clean === '') {
            return null;
        }
        try {
            if (Schema::hasTable('hotel_rate_offers')) {
                $q = HotelRateOffer::where('hotel_name', 'like', '%' . $clean . '%')->where('rate_quad_sar', '>', 0);
                if ($city) {
                    $q->where('city', strtoupper($city));
                }
                $offer = $q->orderByDesc('updated_at')->first();
                if ($offer) {
                    return [
                        'hotel_name' => $offer->hotel_name, 'city' => $offer->city,
                        'rate_quad_sar' => (float) $offer->rate_quad_sar, 'rate_trpl_sar' => (float) $offer->rate_trpl_sar,
                        'rate_dbl_sar' => (float) $offer->rate_dbl_sar, 'season_period' => $offer->season_period,
                    ];
                }
            }
        } catch (\Throwable $e) {
        }
        return null;
    }

    public function quoteVisaOnly($pax, $negotiationLevel = 0, $forcePromo = null)
    {
        $cfg = $this->getConfigs();
        $rates = $this->getLiveExchangeRates();

        $paxCount = max(1, (int) $pax);
        $publishUsd = (float) $cfg['visa_only_publish_usd'];
        $step1Usd   = (float) $cfg['visa_only_nego_step1_usd'];
        $floorUsd   = (float) $cfg['visa_only_floor_usd'];

        if ($floorUsd > $publishUsd) {
            $floorUsd = $publishUsd;
        }
        if ($step1Usd < $floorUsd || $step1Usd > $publishUsd) {
            $step1Usd = round(($publishUsd + $floorUsd) / 2, 2);
        }

        $promoActive = $forcePromo !== null ? (bool) $forcePromo : ((float) $cfg['visa_only_promo_active'] >= 1.0);
        $negoLvl = max(0, (int) $negotiationLevel);
        $atFloor = false;
        $pricingMode = 'regular';

        if ($promoActive) {
            $unitUsd = $floorUsd;
            $atFloor = true;
            $pricingMode = 'promo';
        } elseif ($negoLvl === 0) {
            $unitUsd = $publishUsd;
        } elseif ($negoLvl === 1) {
            $unitUsd = $step1Usd;
            $pricingMode = 'nego_step_1';
        } else {
            $unitUsd = $floorUsd;
            $atFloor = true;
            $pricingMode = 'nego_floor';
        }

        $totalUsd = round($unitUsd * $paxCount, 2);
        $totalIdr = round($totalUsd * $rates['usd_idr']);

        return [
            'ok' => true, 'service_type' => 'visa_only', 'service_label' => 'Visa Only',
            'pax_count' => $paxCount, 'pricing_scheme' => $pricingMode, 'negotiation_level' => $negoLvl,
            'unit_usd' => $unitUsd, 'publish_usd' => $publishUsd, 'floor_usd' => $floorUsd, 'at_floor' => $atFloor,
            'total_usd' => $totalUsd, 'brn_sar_per_pax' => 0.0, 'total_sar' => 0.0,
            'kurs_usd_idr' => $rates['usd_idr'], 'kurs_sar_idr' => $rates['sar_idr'],
            'kurs_sources' => ['usd' => $rates['usd_source'], 'sar' => $rates['sar_source']],
            'total_idr' => $totalIdr, 'needs_admin_quote' => false,
            'notes' => $promoActive ? 'Harga spesial promo Visa Only.' : 'Tarif standar Visa Only.',
        ];
    }

    public function quoteVisaBus($pax, $scheme = null, $negotiationLevel = 0)
    {
        $cfg = $this->getConfigs();
        $rates = $this->getLiveExchangeRates();
        $paxCount = max(1, (int) $pax);
        $activeScheme = $scheme ?: (isset($cfg['bus_pricing_mode']) ? (string) $cfg['bus_pricing_mode'] : 'regular');
        $negoLvl = max(0, (int) $negotiationLevel);

        $tier = $this->lookupBusTier($paxCount, $activeScheme);
        if (!$tier) {
            return [
                'ok' => false, 'service_type' => 'visa_bus', 'service_label' => 'Visa + Bus',
                'pax_count' => $paxCount, 'pricing_scheme' => $activeScheme, 'negotiation_level' => $negoLvl,
                'unit_usd' => 0.0, 'total_usd' => 0.0, 'brn_sar_per_pax' => 0.0, 'total_sar' => 0.0,
                'kurs_usd_idr' => $rates['usd_idr'], 'kurs_sar_idr' => $rates['sar_idr'], 'total_idr' => 0.0,
                'needs_admin_quote' => true,
                'reason' => $paxCount < 15
                    ? 'Tarif tabel Visa + Bus tersedia mulai 15 s.d 50 pax. Untuk di bawah 15 pax silakan konfirmasi ke Admin untuk penyesuaian unit bus.'
                    : 'Untuk rombongan di atas 50 pax (>1 bus), silakan konfirmasi ke Admin agar dihitung harga spesial rombongan.',
            ];
        }

        $unitUsd = (float) $tier['price_usd_per_pax'];
        $usedScheme = isset($tier['rate_scheme']) ? $tier['rate_scheme'] : $activeScheme;
        $atFloor = false;

        if ($negoLvl >= 1 && $usedScheme === 'regular' && $paxCount >= 35 && $paxCount <= 50) {
            $promoTier = $this->lookupBusTier($paxCount, 'promo');
            if ($promoTier && (float) $promoTier['price_usd_per_pax'] < $unitUsd) {
                $unitUsd = (float) $promoTier['price_usd_per_pax'];
                $usedScheme = 'promo_nego';
                $atFloor = true;
            }
        } else {
            $atFloor = ($negoLvl >= 1);
        }

        $totalUsd = round($unitUsd * $paxCount, 2);
        $totalIdr = round($totalUsd * $rates['usd_idr']);

        return [
            'ok' => true, 'service_type' => 'visa_bus', 'service_label' => 'Visa + Bus',
            'pax_count' => $paxCount, 'pricing_scheme' => $usedScheme,
            'tier_label' => isset($tier['effective_label']) ? $tier['effective_label'] : 'VISA UPDATE 3 DES 26',
            'tier_range' => ((int) $tier['min_pax'] === (int) $tier['max_pax'])
                ? ($tier['min_pax'] . ' pax')
                : ($tier['min_pax'] . '-' . $tier['max_pax'] . ' pax'),
            'negotiation_level' => $negoLvl, 'unit_usd' => $unitUsd, 'at_floor' => $atFloor,
            'total_usd' => $totalUsd, 'brn_sar_per_pax' => 0.0, 'total_sar' => 0.0,
            'kurs_usd_idr' => $rates['usd_idr'], 'kurs_sar_idr' => $rates['sar_idr'],
            'kurs_sources' => ['usd' => $rates['usd_source'], 'sar' => $rates['sar_source']],
            'total_idr' => $totalIdr, 'needs_admin_quote' => false,
            'notes' => 'Termasuk Visa Umroh + Bus bandara-hotel-ziarah Madinah & Makkah.',
        ];
    }

    public function quoteVisaBrn($pax, $makkahDays = 0, $madinahDays = 0, $includeBus = false, $negotiationLevel = 0, $hotelMakkah = null, $hotelMadinah = null)
    {
        $cfg = $this->getConfigs();
        $rates = $this->getLiveExchangeRates();
        $paxCount = max(1, (int) $pax);
        $mkDays = max(0, (int) $makkahDays);
        $mdDays = max(0, (int) $madinahDays);

        $baseVisa = $includeBus ? $this->quoteVisaBus($paxCount, null, $negotiationLevel) : $this->quoteVisaOnly($paxCount, $negotiationLevel);
        if (!$baseVisa['ok']) {
            $baseVisa = $this->quoteVisaOnly($paxCount, $negotiationLevel);
            $baseVisa['bus_out_of_range_note'] = 'Bus belum termasuk karena jumlah pax di luar tabel 15-50 pax.';
        }

        $twoCityRate = (float) $cfg['brn_two_cities_sar_per_pax_day'];
        $oneCityRate = (float) $cfg['brn_single_city_sar_per_pax_day'];
        $hasMakkah = $mkDays > 0;
        $hasMadinah = $mdDays > 0;
        $citiesCount = ($hasMakkah ? 1 : 0) + ($hasMadinah ? 1 : 0);

        $brnRatePerDay = 0.0;
        $brnRuleLabel = 'Belum pilih jumlah hari BRN';
        if ($citiesCount === 2) {
            $brnRatePerDay = $twoCityRate;
            $brnRuleLabel = '2 Kota (Makkah & Madinah): ' . $twoCityRate . ' SAR/pax/hari per kota';
        } elseif ($citiesCount === 1) {
            $brnRatePerDay = $oneCityRate;
            $brnRuleLabel = '1 Kota (' . ($hasMakkah ? 'Makkah saja' : 'Madinah saja') . '): ' . $oneCityRate . ' SAR/pax/hari';
        }

        $brnMkPax = $hasMakkah ? ($mkDays * $brnRatePerDay) : 0.0;
        $brnMdPax = $hasMadinah ? ($mdDays * $brnRatePerDay) : 0.0;
        $brnSarPerPax = round($brnMkPax + $brnMdPax, 2);
        $brnTotalSar = round($brnSarPerPax * $paxCount, 2);

        $hotelEstimates = [];
        $hotelTotalSar = 0.0;
        if (!empty($hotelMakkah) && ($hMk = $this->lookupHotelEstimate($hotelMakkah, 'MAKKAH'))) {
            $hotelEstimates['makkah'] = $hMk;
            if ($mkDays > 0) {
                $hotelTotalSar += round(($hMk['rate_quad_sar'] * $mkDays / 4.0) * $paxCount, 2);
            }
        }
        if (!empty($hotelMadinah) && ($hMd = $this->lookupHotelEstimate($hotelMadinah, 'MADINAH'))) {
            $hotelEstimates['madinah'] = $hMd;
            if ($mdDays > 0) {
                $hotelTotalSar += round(($hMd['rate_quad_sar'] * $mdDays / 4.0) * $paxCount, 2);
            }
        }

        $totalSar = round($brnTotalSar + $hotelTotalSar, 2);
        $totalIdr = round(($baseVisa['total_usd'] * $rates['usd_idr']) + ($totalSar * $rates['sar_idr']));
        $serviceType = (!empty($hotelMakkah) || !empty($hotelMadinah)) ? 'visa_hotel' : 'visa_brn';
        $serviceLabel = $serviceType === 'visa_hotel'
            ? ($includeBus ? 'Visa + Bus + Hotel/BRN' : 'Visa + Hotel/BRN')
            : ($includeBus ? 'Visa + Bus + BRN' : 'Visa + BRN');

        return [
            'ok' => true, 'service_type' => $serviceType, 'service_label' => $serviceLabel,
            'include_bus' => (bool) $includeBus, 'pax_count' => $paxCount,
            'makkah_days' => $mkDays, 'madinah_days' => $mdDays, 'cities_count' => $citiesCount,
            'brn_rate_sar_per_day' => $brnRatePerDay, 'brn_rule_label' => $brnRuleLabel,
            'brn_makkah_sar_pax' => $brnMkPax, 'brn_madinah_sar_pax' => $brnMdPax,
            'brn_sar_per_pax' => $brnSarPerPax, 'brn_total_sar' => $brnTotalSar,
            'hotel_estimates' => $hotelEstimates, 'hotel_total_sar' => $hotelTotalSar,
            'pricing_scheme' => $baseVisa['pricing_scheme'], 'negotiation_level' => $baseVisa['negotiation_level'],
            'unit_usd' => $baseVisa['unit_usd'], 'at_floor' => !empty($baseVisa['at_floor']),
            'total_usd' => $baseVisa['total_usd'], 'total_sar' => $totalSar,
            'kurs_usd_idr' => $rates['usd_idr'], 'kurs_sar_idr' => $rates['sar_idr'],
            'kurs_sources' => ['usd' => $rates['usd_source'], 'sar' => $rates['sar_source']],
            'total_idr' => $totalIdr, 'needs_admin_quote' => ($citiesCount === 0 && empty($hotelEstimates)),
            'notes' => isset($baseVisa['bus_out_of_range_note']) ? $baseVisa['bus_out_of_range_note'] : $brnRuleLabel,
        ];
    }

    public function calculate(array $params)
    {
        $serviceType = isset($params['service_type']) ? strtolower(trim((string) $params['service_type'])) : 'visa_only';
        $pax = isset($params['pax_count']) ? (int) $params['pax_count'] : 1;
        $negoLevel = isset($params['negotiation_level']) ? (int) $params['negotiation_level'] : 0;

        if ($serviceType === 'visa_bus') {
            return $this->quoteVisaBus($pax, isset($params['pricing_scheme']) ? $params['pricing_scheme'] : null, $negoLevel);
        }
        if ($serviceType === 'visa_brn' || $serviceType === 'visa_hotel') {
            return $this->quoteVisaBrn(
                $pax,
                isset($params['makkah_days']) ? (int) $params['makkah_days'] : 0,
                isset($params['madinah_days']) ? (int) $params['madinah_days'] : 0,
                !empty($params['include_bus']),
                $negoLevel,
                isset($params['hotel_makkah']) ? $params['hotel_makkah'] : null,
                isset($params['hotel_madinah']) ? $params['hotel_madinah'] : null
            );
        }
        return $this->quoteVisaOnly($pax, $negoLevel, isset($params['force_promo']) ? (bool) $params['force_promo'] : null);
    }

    public function buildWhatsappHandoffUrl($summaryText)
    {
        $cfg = $this->getConfigs();
        $phone = preg_replace('/[^0-9]/', '', (string) (isset($cfg['cs_pic_phone']) ? $cfg['cs_pic_phone'] : '6289682053296'));
        if (strpos($phone, '0') === 0) {
            $phone = '62' . substr($phone, 1);
        }
        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($summaryText);
    }

    public function generateBroadcastPromoText()
    {
        $cfg = $this->getConfigs();
        $company = isset($cfg['company_name']) ? $cfg['company_name'] : 'PT. An Namiroh Travelindo';
        $picName = isset($cfg['cs_pic_name']) ? $cfg['cs_pic_name'] : 'Raiza';
        $picPhone = isset($cfg['cs_pic_phone']) ? $cfg['cs_pic_phone'] : '6289682053296';
        $promoVisa = (int) round((float) $cfg['visa_only_floor_usd']);
        $publishVisa = (int) round((float) $cfg['visa_only_publish_usd']);
        $b35 = $this->lookupBusTier(35, 'promo');
        $b40 = $this->lookupBusTier(40, 'promo');
        $b45 = $this->lookupBusTier(45, 'promo');
        $p35 = $b35 ? (int) round($b35['price_usd_per_pax']) : 130;
        $p40 = $b40 ? (int) round($b40['price_usd_per_pax']) : 129;
        $p45 = $b45 ? (int) round($b45['price_usd_per_pax']) : 128;
        $brn2 = (int) round((float) $cfg['brn_two_cities_sar_per_pax_day']);
        $brn1 = (int) round((float) $cfg['brn_single_city_sar_per_pax_day']);

        $reqLines = [];
        foreach ($this->getRequirementsList() as $i => $item) {
            $reqLines[] = ($i + 1) . '. ' . $item;
        }
        $linkLines = [];
        foreach ($this->getGroupLinks() as $k => $v) {
            $linkLines[] = $k . ' : ' . $v;
        }

        $lines = [
            '_Assalamualaikum warahmatullah_', '',
            '*KAMI MENYEDIAKAN VISA UMROH 1448 H*', '',
            '⭐ *READY APPLY VISA UMROH 1448 SPESIAL PROMO* ⭐', '',
            '*VISA ONLY* BISA BANGET',
            '🔶 HANYA *' . $promoVisa . ' USD* (Normal ' . $publishVisa . ' USD)', '',
            '*VISA PLUS BUS*',
            '• 35 PAX = *' . $p35 . ' USD*',
            '• 40 PAX = *' . $p40 . ' USD*',
            '• 45 PAX = *' . $p45 . ' USD*', '',
            '*BRN HOTEL RESMI NUSUK*',
            '• Makkah & Madinah (2 Kota): *' . $brn2 . ' SAR/pax/hari* per kota',
            '• 1 Kota Saja: *' . $brn1 . ' SAR/pax/hari*', '',
            '📌 CEK HARGA SELAIN PAX DI ATAS LANGSUNG CHAT BOT / JAPRI SAJA', '',
            '💡 *Persyaratan :*', implode("\n", $reqLines), '',
            'Yuk segera order ‼️',
            'Hubungi untuk reservasi :', $company,
            '📞 +' . ltrim($picPhone, '+') . ' (' . $picName . ')',
        ];
        if (!empty($linkLines)) {
            $lines[] = '';
            $lines[] = implode("\n", $linkLines);
        }
        return implode("\n", $lines);
    }
}
