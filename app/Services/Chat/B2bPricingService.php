<?php

namespace App\Services\Chat;

use App\Models\Chat\AirlineTicketRate;
use App\Models\Chat\B2bCostConfig;
use App\Models\Chat\B2bPackageRequest;
use App\Models\Config\ConfigCurrency;
use App\Models\Hotel\HotelRateOffer;
use App\Models\MasterData\MasterCurrency;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class B2bPricingService
{
    public static function defaultConfigDefinitions()
    {
        return [
            'visa_sar'                   => ['label' => 'Tarif Visa Umroh/Pax', 'value' => 443, 'unit' => 'SAR', 'category' => 'visa_bus', 'notes' => '1448H'],
            'bus_sar'                    => ['label' => 'Bus Saudi/Bis', 'value' => 2300, 'unit' => 'SAR', 'category' => 'visa_bus', 'notes' => 'Per bis'],
            'seat_penalty_threshold'     => ['label' => 'Min Kursi Bis', 'value' => 35, 'unit' => 'PAX', 'category' => 'visa_bus', 'notes' => 'Seat'],
            'seat_penalty_sar'           => ['label' => 'Penalti Seat', 'value' => 0, 'unit' => 'SAR', 'category' => 'visa_bus', 'notes' => '0=off'],
            'handling_saudi_sar'         => ['label' => 'Handling Saudi', 'value' => 165, 'unit' => 'SAR', 'category' => 'ops', 'notes' => 'Per pax'],
            'guide_sar_per_day'          => ['label' => 'Guide/Hari/Bis', 'value' => 200, 'unit' => 'SAR', 'category' => 'ops', 'notes' => 'Per hari'],
            'baksis_sar_standard'        => ['label' => 'Baksis Standar', 'value' => 1150, 'unit' => 'SAR', 'category' => 'ops', 'notes' => 'Per bis'],
            'baksis_sar_vip'             => ['label' => 'Baksis Hotel *5', 'value' => 1350, 'unit' => 'SAR', 'category' => 'ops', 'notes' => 'Per bis'],
            'handling_indo_idr'          => ['label' => 'Handling RI', 'value' => 100000, 'unit' => 'IDR', 'category' => 'ops', 'notes' => 'Per pax'],
            'insurance_under_17d_idr'    => ['label' => 'Asuransi <17H', 'value' => 100000, 'unit' => 'IDR', 'category' => 'ops', 'notes' => '<17H'],
            'insurance_17d_plus_idr'     => ['label' => 'Asuransi >=17H', 'value' => 200000, 'unit' => 'IDR', 'category' => 'ops', 'notes' => '>=17H'],
            'koper_idr'                  => ['label' => 'Koper', 'value' => 1000000, 'unit' => 'IDR', 'category' => 'extra', 'notes' => 'Opsional'],
            'album_idr'                  => ['label' => 'Album', 'value' => 100000, 'unit' => 'IDR', 'category' => 'extra', 'notes' => 'Opsional'],
            'default_profit_idr'         => ['label' => 'Margin B2B', 'value' => 1000000, 'unit' => 'IDR', 'category' => 'margin', 'notes' => 'INTERNAL'],
            'rounding_step_quad'         => ['label' => 'MROUND QUAD', 'value' => 25000, 'unit' => 'IDR', 'category' => 'margin', 'notes' => '25000'],
            'rounding_step_upgrade'      => ['label' => 'MROUND Upgrade', 'value' => 50000, 'unit' => 'IDR', 'category' => 'margin', 'notes' => '50000'],
            'upgrade_margin_idr'         => ['label' => 'Margin Upgrade', 'value' => 250000, 'unit' => 'IDR', 'category' => 'margin', 'notes' => 'Upgrade'],
            'default_meal_deduction_sar' => ['label' => 'Potongan Meal', 'value' => 35, 'unit' => 'SAR', 'category' => 'hotel', 'notes' => 'AC/AD'],
            'dp_block_seat_idr'          => ['label' => 'DP Block Seat', 'value' => 3000000, 'unit' => 'IDR', 'category' => 'terms', 'notes' => 'Per pax'],
            'extra_thaif_idr'            => ['label' => 'Ziarah Thaif', 'value' => 300000, 'unit' => 'IDR', 'category' => 'extra', 'notes' => 'Per pax'],
            'extra_raudhah_idr'          => ['label' => 'Tasreh Raudhah', 'value' => 50000, 'unit' => 'IDR', 'category' => 'extra', 'notes' => 'Per pax'],
            'extra_kereta_idr'           => ['label' => 'Transport Kereta', 'value' => 70000, 'unit' => 'IDR', 'category' => 'extra', 'notes' => 'Per pax'],
            'extra_jabal_magnet_idr'     => ['label' => 'Jabal Magnet+Wahyu', 'value' => 245000, 'unit' => 'IDR', 'category' => 'extra', 'notes' => 'Per pax'],
        ];
    }

    public function ensureDefaultConfigs()
    {
        if (!Schema::hasTable('b2b_cost_configs')) {
            return;
        }
        foreach (self::defaultConfigDefinitions() as $key => $meta) {
            B2bCostConfig::firstOrCreate(
                ['config_key' => $key],
                ['label' => $meta['label'], 'numeric_value' => $meta['value'], 'unit' => $meta['unit'], 'category' => $meta['category'], 'notes' => $meta['notes']]
            );
        }
    }

    public function getConfigs()
    {
        $map = [];
        foreach (self::defaultConfigDefinitions() as $k => $meta) {
            $map[$k] = (float) $meta['value'];
        }
        if (Schema::hasTable('b2b_cost_configs')) {
            foreach (B2bCostConfig::all() as $row) {
                $map[$row->config_key] = (float) $row->numeric_value;
            }
        }
        return $map;
    }

    public function getActiveKursSar()
    {
        try {
            if (Schema::hasTable('m_currency')) {
                $sar = MasterCurrency::whereRaw('UPPER(code_curr) = ?', ['SAR'])->orderByDesc('updated_at')->first();
                if ($sar && (float) $sar->nominal_currency > 1000) {
                    return ['kurs' => (float) $sar->nominal_currency, 'source' => 'm_currency (an.alhidayah.id)'];
                }
            }
            if (Schema::hasTable('config_currencies')) {
                $cfg = ConfigCurrency::orderByDesc('updated_at')->first();
                if ($cfg && (float) $cfg->nominal_rupiah_1_riyal > 1000) {
                    return ['kurs' => (float) $cfg->nominal_rupiah_1_riyal, 'source' => 'config_currencies (an.alhidayah.id)'];
                }
            }
        } catch (\Throwable $e) {
        }
        return ['kurs' => 4900.0, 'source' => 'default_1448H'];
    }

    public static function mround($value, $multiple)
    {
        $mult = (float) $multiple;
        return $mult <= 0 ? (float) $value : round(((float) $value) / $mult) * $mult;
    }

    public function lookupHotelRateSar($hotelName, $city = null)
    {
        $clean = trim((string) $hotelName);
        if ($clean === '') {
            return null;
        }
        if (Schema::hasTable('hotel_rate_offers')) {
            $q = HotelRateOffer::where('hotel_name', 'like', '%' . $clean . '%')->where('rate_quad_sar', '>', 0);
            if ($city) {
                $q->where('city', strtoupper($city));
            }
            $offer = $q->orderByDesc('updated_at')->first();
            if ($offer) {
                $mealDed = 35.0;
                if ((float) $offer->rate_quad_sar > 0 && (float) $offer->rate_trpl_sar > 0) {
                    $diff = (float) $offer->rate_quad_sar - (float) $offer->rate_trpl_sar;
                    if ($diff >= 15 && $diff <= 150) {
                        $mealDed = $diff;
                    }
                }
                return [
                    'hotel_name'     => $offer->hotel_name,
                    'city'           => $offer->city,
                    'rate_quad_sar'  => (float) $offer->rate_quad_sar,
                    'rate_trpl_sar'  => (float) $offer->rate_trpl_sar,
                    'rate_dbl_sar'   => (float) $offer->rate_dbl_sar,
                    'meal_deduction' => $mealDed,
                    'source'         => 'hotel_rate_offers',
                    'season'         => $offer->season_period,
                ];
            }
        }
        if (Schema::hasTable('b2b_package_requests')) {
            $row1 = B2bPackageRequest::where('hotel_1_name', 'like', '%' . $clean . '%')
                ->where('hotel_1_rate_sar', '>', 0)
                ->orderByRaw("CASE WHEN source_sheet = 'fix' THEN 0 ELSE 1 END")
                ->orderByDesc('excel_row_no')
                ->first();
            if ($row1) {
                $ded = (float) ($row1->hotel_1_meal_deduction_sar ?: 35);
                return [
                    'hotel_name'     => $row1->hotel_1_name,
                    'city'           => strtoupper((string) ($row1->first_city ?: 'MADINAH')),
                    'rate_quad_sar'  => (float) $row1->hotel_1_rate_sar,
                    'rate_trpl_sar'  => max(0, (float) $row1->hotel_1_rate_sar - $ded),
                    'rate_dbl_sar'   => max(0, (float) $row1->hotel_1_rate_sar - (2 * $ded)),
                    'meal_deduction' => $ded,
                    'source'         => 'b2b_' . $row1->source_sheet,
                    'season'         => $row1->departure_label ?: '1448H',
                ];
            }
            $row2 = B2bPackageRequest::where('hotel_2_name', 'like', '%' . $clean . '%')
                ->where('hotel_2_rate_sar', '>', 0)
                ->orderByRaw("CASE WHEN source_sheet = 'fix' THEN 0 ELSE 1 END")
                ->orderByDesc('excel_row_no')
                ->first();
            if ($row2) {
                $ded = (float) ($row2->hotel_2_meal_deduction_sar ?: 35);
                $secondCity = strtoupper((string) $row2->first_city) === 'MAKKAH' ? 'MADINAH' : 'MAKKAH';
                return [
                    'hotel_name'     => $row2->hotel_2_name,
                    'city'           => $secondCity,
                    'rate_quad_sar'  => (float) $row2->hotel_2_rate_sar,
                    'rate_trpl_sar'  => max(0, (float) $row2->hotel_2_rate_sar - $ded),
                    'rate_dbl_sar'   => max(0, (float) $row2->hotel_2_rate_sar - (2 * $ded)),
                    'meal_deduction' => $ded,
                    'source'         => 'b2b_' . $row2->source_sheet,
                    'season'         => $row2->departure_label ?: '1448H',
                ];
            }
        }
        return null;
    }


    public function lookupTicketPriceIdr($airlineQuery, $days = null, $period = null)
    {
        $q = strtoupper(trim((string) $airlineQuery));
        if ($q === '') {
            return null;
        }
        $airlineKeyword = null;
        if (stripos($q, 'LION') !== false || stripos($q, 'JT') !== false) {
            $airlineKeyword = 'LION';
        } elseif (stripos($q, 'GARUDA') !== false || preg_match('/\bGA\b/i', $q)) {
            $airlineKeyword = 'GARUDA';
        } elseif (stripos($q, 'SAUDIA') !== false || preg_match('/\bSV\b/i', $q)) {
            $airlineKeyword = 'SAUDIA';
        } elseif (stripos($q, 'MALINDO') !== false || stripos($q, 'BATIK') !== false || preg_match('/\bOD\b/i', $q)) {
            $airlineKeyword = 'MALINDO';
        } elseif (stripos($q, 'MADANI') !== false) {
            $airlineKeyword = 'MADANI';
        }

        $origin = null;
        foreach (['SUB', 'CGK', 'KNO', 'YIA', 'SOC', 'UPG'] as $apt) {
            if (stripos($q, $apt) !== false) {
                $origin = $apt;
                break;
            }
        }

        if (Schema::hasTable('airline_ticket_rates')) {
            $query = AirlineTicketRate::where('is_active', true)->where(function ($sub) {
                $sub->where('publish_price_idr', '>', 0)->orWhere('nett_price_idr', '>', 0);
            });
            if ($airlineKeyword) {
                $query->where('airline_name', 'like', '%' . $airlineKeyword . '%');
            } else {
                $query->where(function ($sub) use ($q) {
                    $sub->where('airline_name', 'like', '%' . $q . '%')->orWhere('route_pattern', 'like', '%' . $q . '%');
                });
            }
            if ($origin) {
                $query->where(function ($sub) use ($origin) {
                    $sub->where('origin_airport', $origin)->orWhere('route_pattern', 'like', '%' . $origin . '%');
                });
            }
            if ($period) {
                $periodRow = (clone $query)->where('period_label', 'like', '%' . $period . '%')->orderByDesc('excel_row_no')->first();
                if ($periodRow) {
                    return [
                        'airline_route' => trim($periodRow->airline_name . ' ' . ($periodRow->origin_airport ?: '') . ' ' . ($periodRow->route_pattern ?: '')),
                        'ticket_idr'    => (float) ($periodRow->nett_price_idr ?: $periodRow->publish_price_idr),
                        'period'        => $periodRow->period_label,
                        'source'        => 'airline_ticket_rates',
                    ];
                }
            }
            $rate = $query->orderByDesc('excel_row_no')->first();
            if ($rate) {
                return [
                    'airline_route' => trim($rate->airline_name . ' ' . ($rate->origin_airport ?: '') . ' ' . ($rate->route_pattern ?: '')),
                    'ticket_idr'    => (float) ($rate->nett_price_idr ?: $rate->publish_price_idr),
                    'period'        => $rate->period_label,
                    'source'        => 'airline_ticket_rates',
                ];
            }
        }
        if (Schema::hasTable('b2b_package_requests')) {
            $b2b = B2bPackageRequest::where('ticket_price_idr', '>', 0)
                ->where('airline_route', 'like', '%' . ($airlineKeyword ?: $q) . '%')
                ->when($origin, function ($sq) use ($origin) {
                    $sq->where('airline_route', 'like', '%' . $origin . '%');
                })
                ->orderByRaw("CASE WHEN source_sheet = 'fix' THEN 0 ELSE 1 END")
                ->orderByDesc('excel_row_no')
                ->first();
            if ($b2b) {
                return [
                    'airline_route' => $b2b->airline_route,
                    'ticket_idr'    => (float) $b2b->ticket_price_idr,
                    'period'        => $b2b->departure_label ?: '1448H',
                    'source'        => 'b2b_' . $b2b->source_sheet,
                ];
            }
        }
        return null;
    }


    public function calculatePackage(array $input, $isInternal = false)
    {
        $cfg = $this->getConfigs();
        $kursInfo = $this->getActiveKursSar();

        $agentName      = trim((string) ($input['agent_name'] ?? 'Agen Mitra'));
        $departureLabel = trim((string) ($input['departure_label'] ?? ($input['departure_date'] ?? 'Sesuai Request')));
        $departureDate  = !empty($input['departure_date']) ? $input['departure_date'] : null;

        $pax     = max(1, (int) ($input['pax_per_bus'] ?? 35));
        $freePax = max(0, (int) ($input['free_pax'] ?? 0));
        if ($freePax >= $pax) {
            $freePax = max(0, $pax - 1);
        }

        $days = max(5, (int) ($input['duration_days'] ?? 12));
        $kurs = isset($input['kurs_sar']) && (float) $input['kurs_sar'] > 0 ? (float) $input['kurs_sar'] : (float) $kursInfo['kurs'];

        $firstCity  = strtoupper(trim((string) ($input['first_city'] ?? 'MADINAH'))) === 'MAKKAH' ? 'MAKKAH' : 'MADINAH';
        $secondCity = $firstCity === 'MAKKAH' ? 'MADINAH' : 'MAKKAH';

        $airlineRoute = trim((string) ($input['airline_route'] ?? 'Lion Air SUB-JED'));
        $ticketIdr    = isset($input['ticket_price_idr']) && (float) $input['ticket_price_idr'] > 0 ? (float) $input['ticket_price_idr'] : 0.0;
        $ticketSource = 'input_manual';
        if ($ticketIdr <= 0) {
            $foundTicket = $this->lookupTicketPriceIdr($airlineRoute, $days, $departureLabel);
            if ($foundTicket) {
                $ticketIdr    = (float) $foundTicket['ticket_idr'];
                $ticketSource = $foundTicket['source'];
            } else {
                $ticketIdr    = (stripos($airlineRoute, 'GARUDA') !== false || preg_match('/\bGA\b/i', $airlineRoute)) ? 18500000.0 : 17500000.0;
                $ticketSource = 'estimasi_default_1448H';
            }
        }

        $h1Name    = trim((string) ($input['hotel_1_name'] ?? ($firstCity === 'MADINAH' ? 'Amjad Assalam' : 'Matheer Jiwar')));
        $h1Nights  = isset($input['hotel_1_nights']) && (int) $input['hotel_1_nights'] > 0 ? (int) $input['hotel_1_nights'] : ($days >= 15 ? 7 : ($days >= 12 ? 4 : 3));
        $h1Rate    = isset($input['hotel_1_rate_sar']) && (float) $input['hotel_1_rate_sar'] > 0 ? (float) $input['hotel_1_rate_sar'] : 0.0;
        $h1MealDed = isset($input['hotel_1_meal_deduction_sar']) && (float) $input['hotel_1_meal_deduction_sar'] > 0 ? (float) $input['hotel_1_meal_deduction_sar'] : 0.0;
        $h1Source  = 'input_manual';
        if ($h1Rate <= 0) {
            $foundH1 = $this->lookupHotelRateSar($h1Name, $firstCity);
            if ($foundH1) {
                $h1Rate    = (float) $foundH1['rate_quad_sar'];
                $h1MealDed = $h1MealDed > 0 ? $h1MealDed : (float) $foundH1['meal_deduction'];
                $h1Source  = $foundH1['source'];
            } else {
                $h1Rate   = $firstCity === 'MADINAH' ? 610.0 : 550.0;
                $h1Source = 'estimasi_default';
            }
        }
        if ($h1MealDed <= 0) {
            $h1MealDed = $h1Rate >= 900 ? 70.0 : (float) $cfg['default_meal_deduction_sar'];
        }

        $h2Name    = trim((string) ($input['hotel_2_name'] ?? ($secondCity === 'MAKKAH' ? 'Matheer Jiwar' : 'Amjad Assalam')));
        $h2Nights  = isset($input['hotel_2_nights']) && (int) $input['hotel_2_nights'] > 0 ? (int) $input['hotel_2_nights'] : max(1, $days - 2 - $h1Nights);
        $h2Rate    = isset($input['hotel_2_rate_sar']) && (float) $input['hotel_2_rate_sar'] > 0 ? (float) $input['hotel_2_rate_sar'] : 0.0;
        $h2MealDed = isset($input['hotel_2_meal_deduction_sar']) && (float) $input['hotel_2_meal_deduction_sar'] > 0 ? (float) $input['hotel_2_meal_deduction_sar'] : 0.0;
        $h2Source  = 'input_manual';
        if ($h2Rate <= 0) {
            $foundH2 = $this->lookupHotelRateSar($h2Name, $secondCity);
            if ($foundH2) {
                $h2Rate    = (float) $foundH2['rate_quad_sar'];
                $h2MealDed = $h2MealDed > 0 ? $h2MealDed : (float) $foundH2['meal_deduction'];
                $h2Source  = $foundH2['source'];
            } else {
                $h2Rate   = $secondCity === 'MAKKAH' ? 550.0 : 610.0;
                $h2Source = 'estimasi_default';
            }
        }
        if ($h2MealDed <= 0) {
            $h2MealDed = $h2Rate >= 900 ? 70.0 : (float) $cfg['default_meal_deduction_sar'];
        }

        return $this->finalizePackageCalculation($input, $cfg, $kursInfo, [
            'agent_name' => $agentName, 'departure_label' => $departureLabel, 'departure_date' => $departureDate,
            'pax' => $pax, 'free_pax' => $freePax, 'days' => $days, 'kurs' => $kurs,
            'first_city' => $firstCity, 'second_city' => $secondCity,
            'airline_route' => $airlineRoute, 'ticket_idr' => $ticketIdr, 'ticket_source' => $ticketSource,
            'h1_name' => $h1Name, 'h1_nights' => $h1Nights, 'h1_rate' => $h1Rate, 'h1_ded' => $h1MealDed, 'h1_source' => $h1Source,
            'h2_name' => $h2Name, 'h2_nights' => $h2Nights, 'h2_rate' => $h2Rate, 'h2_ded' => $h2MealDed, 'h2_source' => $h2Source,
        ], $isInternal);
    }


    protected function finalizePackageCalculation(array $input, array $cfg, array $kursInfo, array $p, $isInternal)
    {
        $pax = $p['pax'];
        $freePax = $p['free_pax'];
        $days = $p['days'];
        $kurs = $p['kurs'];

        $guideSarPerDay = isset($input['guide_sar_per_day']) && (float) $input['guide_sar_per_day'] >= 0
            ? (float) $input['guide_sar_per_day'] : (float) $cfg['guide_sar_per_day'];

        $comboName = strtoupper($p['h1_name'] . ' ' . $p['h2_name']);
        $isVip = ($p['h1_rate'] >= 800 || $p['h2_rate'] >= 800 || stripos($comboName, 'HILTON') !== false || stripos($comboName, 'TOWER') !== false || stripos($comboName, 'PULLMAN') !== false);
        $baksisSar = isset($input['baksis_sar']) && (float) $input['baksis_sar'] >= 0
            ? (float) $input['baksis_sar'] : (float) ($isVip ? $cfg['baksis_sar_vip'] : $cfg['baksis_sar_standard']);

        $visaSar = isset($input['visa_sar']) && (float) $input['visa_sar'] > 0 ? (float) $input['visa_sar'] : (float) $cfg['visa_sar'];
        $busSar  = isset($input['bus_sar']) && (float) $input['bus_sar'] >= 0 ? (float) $input['bus_sar'] : (float) $cfg['bus_sar'];
        $seatPen = isset($input['seat_penalty_sar']) ? (float) $input['seat_penalty_sar'] : (float) $cfg['seat_penalty_sar'];
        $seatThr = (float) $cfg['seat_penalty_threshold'];

        if (isset($input['visa_bus_idr']) && (float) $input['visa_bus_idr'] > 0) {
            $visaBusIdr = (float) $input['visa_bus_idr'];
        } else {
            $visaBusIdr = ($visaSar * $kurs) + ($busSar * $kurs / $pax);
            if ($seatPen > 0 && $pax < $seatThr) {
                $visaBusIdr += (($seatThr - $pax) * $seatPen * $kurs / $pax);
            }
        }

        $hSaudiSar        = isset($input['handling_saudi_sar']) && (float) $input['handling_saudi_sar'] >= 0 ? (float) $input['handling_saudi_sar'] : (float) $cfg['handling_saudi_sar'];
        $handlingSaudiIdr = isset($input['handling_saudi_idr']) && (float) $input['handling_saudi_idr'] > 0 ? (float) $input['handling_saudi_idr'] : ($hSaudiSar * $kurs);
        $handlingIndoIdr  = isset($input['handling_indo_idr']) ? (float) $input['handling_indo_idr'] : (float) $cfg['handling_indo_idr'];
        $insuranceIdr     = isset($input['insurance_idr']) ? (float) $input['insurance_idr'] : ($days < 17 ? (float) $cfg['insurance_under_17d_idr'] : (float) $cfg['insurance_17d_plus_idr']);
        $koperIdr         = isset($input['koper_idr']) ? (float) $input['koper_idr'] : (!empty($input['include_koper']) ? (float) $cfg['koper_idr'] : 0.0);
        $albumIdr         = isset($input['album_idr']) ? (float) $input['album_idr'] : (!empty($input['include_album']) ? (float) $cfg['album_idr'] : 0.0);

        $extraNotes = trim((string) ($input['extra_notes'] ?? ''));
        $extraIdr   = isset($input['extra_cost_idr']) ? (float) $input['extra_cost_idr'] : 0.0;
        if ($extraIdr <= 0 && !empty($input['extras']) && is_array($input['extras'])) {
            $notesList = [];
            foreach ($input['extras'] as $ex) {
                $k = strtolower(trim((string) $ex));
                if ($k === 'thaif') { $extraIdr += (float) $cfg['extra_thaif_idr']; $notesList[] = 'Ziarah Thaif'; }
                elseif ($k === 'raudhah') { $extraIdr += (float) $cfg['extra_raudhah_idr']; $notesList[] = 'Tasreh Raudhah'; }
                elseif ($k === 'kereta') { $extraIdr += (float) $cfg['extra_kereta_idr']; $notesList[] = 'Transport Kereta'; }
                elseif ($k === 'jabal_magnet') { $extraIdr += (float) $cfg['extra_jabal_magnet_idr']; $notesList[] = 'Jabal Magnet + Tanim (include tiket Museum Wahyu)'; }
            }
            if ($extraNotes === '' && !empty($notesList)) {
                $extraNotes = implode(', ', $notesList);
            }
        }

        $profitIdr    = isset($input['profit_idr']) ? (float) $input['profit_idr'] : (float) $cfg['default_profit_idr'];
        $h1PerPax     = ($p['h1_rate'] * $p['h1_nights'] / 4.0) * $kurs;
        $h2PerPax     = ($p['h2_rate'] * $p['h2_nights'] / 4.0) * $kurs;
        $guidePerPax  = ($guideSarPerDay * $days * $kurs) / $pax;
        $baksisPerPax = ($baksisSar * $kurs) / $pax;

        $baseWithProfit = $p['ticket_idr'] + $visaBusIdr + $handlingSaudiIdr + $handlingIndoIdr + $insuranceIdr
            + $koperIdr + $albumIdr + $extraIdr + $profitIdr + $h1PerPax + $h2PerPax + $guidePerPax + $baksisPerPax;

        $rawQuadIdr   = ($baseWithProfit * $pax) / max(1, ($pax - $freePax));
        $roundQuad    = isset($input['rounding_step_quad']) && (float) $input['rounding_step_quad'] > 0 ? (float) $input['rounding_step_quad'] : (float) $cfg['rounding_step_quad'];
        $priceQuadIdr = self::mround($rawQuadIdr, $roundQuad);

        $quadTot   = (($p['h1_rate'] * $p['h1_nights']) + ($p['h2_rate'] * $p['h2_nights'])) / 4.0 * $kurs;
        $tripleTot = ((($p['h1_rate'] - $p['h1_ded']) * $p['h1_nights']) + (($p['h2_rate'] - $p['h2_ded']) * $p['h2_nights'])) / 3.0 * $kurs;
        $doubleTot = ((($p['h1_rate'] - 2 * $p['h1_ded']) * $p['h1_nights']) + (($p['h2_rate'] - 2 * $p['h2_ded']) * $p['h2_nights'])) / 2.0 * $kurs;

        $upgMargin = (float) $cfg['upgrade_margin_idr'];
        $roundUpg  = (float) $cfg['rounding_step_upgrade'];
        $upgTriple = max(0.0, self::mround(($tripleTot - $quadTot) + $upgMargin, $roundUpg));
        $upgDouble = max(0.0, self::mround(($doubleTot - $quadTot) + $upgMargin, $roundUpg));

        return $this->assemblePackageResult($p, $cfg, $kursInfo, compact(
            'pax', 'freePax', 'days', 'kurs', 'guideSarPerDay', 'baksisSar', 'visaBusIdr',
            'handlingSaudiIdr', 'handlingIndoIdr', 'insuranceIdr', 'koperIdr', 'albumIdr',
            'extraIdr', 'extraNotes', 'profitIdr', 'h1PerPax', 'h2PerPax', 'guidePerPax',
            'baksisPerPax', 'baseWithProfit', 'rawQuadIdr', 'priceQuadIdr', 'upgTriple', 'upgDouble'
        ), $isInternal);
    }

    protected function assemblePackageResult(array $p, array $cfg, array $kursInfo, array $c, $isInternal)
    {
        $result = [
            'agent_name'         => $p['agent_name'],
            'departure_date'     => $p['departure_date'],
            'departure_label'    => $p['departure_label'],
            'pax_per_bus'        => $c['pax'],
            'free_pax'           => $c['freePax'],
            'airline_route'      => $p['airline_route'],
            'duration_days'      => $c['days'],
            'kurs_sar'           => $c['kurs'],
            'kurs_source'        => $kursInfo['source'],
            'first_city'         => $p['first_city'],
            'second_city'        => $p['second_city'],
            'hotel_1_name'       => $p['h1_name'],
            'hotel_1_nights'     => $p['h1_nights'],
            'hotel_2_name'       => $p['h2_name'],
            'hotel_2_nights'     => $p['h2_nights'],
            'include_koper'      => $c['koperIdr'] > 0,
            'include_album'      => $c['albumIdr'] > 0,
            'has_extra'          => $c['extraIdr'] > 0 || $c['extraNotes'] !== '',
            'extra_notes'        => $c['extraNotes'],
            'price_quad_idr'     => $c['priceQuadIdr'],
            'upgrade_triple_idr' => $c['upgTriple'],
            'upgrade_double_idr' => $c['upgDouble'],
            'price_triple_idr'   => $c['priceQuadIdr'] + $c['upgTriple'],
            'price_double_idr'   => $c['priceQuadIdr'] + $c['upgDouble'],
            'dp_block_seat_idr'  => (float) $cfg['dp_block_seat_idr'],
            'data_sources'       => ['ticket' => $p['ticket_source'], 'hotel_1' => $p['h1_source'], 'hotel_2' => $p['h2_source']],
        ];

        if ($isInternal) {
            $hpp = (($c['baseWithProfit'] - $c['profitIdr']) * $c['pax']) / max(1, ($c['pax'] - $c['freePax']));
            $result['internal_breakdown'] = [
                'ticket_price_idr'    => $p['ticket_idr'],
                'hotel_1_rate_sar'    => $p['h1_rate'],
                'hotel_2_rate_sar'    => $p['h2_rate'],
                'hotel_1_per_pax_idr' => round($c['h1PerPax']),
                'hotel_2_per_pax_idr' => round($c['h2PerPax']),
                'guide_per_pax_idr'   => round($c['guidePerPax']),
                'baksis_per_pax_idr'  => round($c['baksisPerPax']),
                'visa_bus_idr'        => round($c['visaBusIdr']),
                'handling_saudi_idr'  => round($c['handlingSaudiIdr']),
                'handling_indo_idr'   => round($c['handlingIndoIdr']),
                'insurance_idr'       => round($c['insuranceIdr']),
                'koper_idr'           => round($c['koperIdr']),
                'album_idr'           => round($c['albumIdr']),
                'extra_cost_idr'      => round($c['extraIdr']),
                'profit_idr'          => round($c['profitIdr']),
                'hpp_per_pax_idr'     => round($hpp),
                'raw_quad_idr'        => round($c['rawQuadIdr']),
            ];
        }

        $result['_persist'] = [
            'ticket_price_idr'           => $p['ticket_idr'],
            'hotel_1_rate_sar'           => $p['h1_rate'],
            'hotel_1_meal_deduction_sar' => $p['h1_ded'],
            'hotel_2_rate_sar'           => $p['h2_rate'],
            'hotel_2_meal_deduction_sar' => $p['h2_ded'],
            'guide_sar_per_day'          => $c['guideSarPerDay'],
            'baksis_sar'                 => $c['baksisSar'],
            'visa_bus_idr'               => round($c['visaBusIdr'], 2),
            'handling_saudi_idr'         => round($c['handlingSaudiIdr'], 2),
            'handling_indo_idr'          => round($c['handlingIndoIdr'], 2),
            'insurance_idr'              => round($c['insuranceIdr'], 2),
            'koper_idr'                  => round($c['koperIdr'], 2),
            'album_idr'                  => round($c['albumIdr'], 2),
            'extra_cost_idr'             => round($c['extraIdr'], 2),
            'profit_idr'                 => round($c['profitIdr'], 2),
        ];
        $result['wa_quotation_text'] = $this->formatQuotationOutOk($result);
        return $result;
    }

    public function formatQuotationOutOk(array $calc)
    {
        $fmt = function ($n) {
            return 'Rp ' . number_format((float) $n, 0, ',', '.');
        };
        $freeText = ((int) $calc['free_pax']) > 0 ? ($calc['free_pax'] . ' FREE') : 'Tanpa FREE';
        $c1 = ucfirst(strtolower($calc['first_city']));
        $c2 = ucfirst(strtolower($calc['second_city']));
        $reqText = !empty($calc['extra_notes']) ? $calc['extra_notes'] : 'Tanpa request tambahan';

        return implode("\n", [
            '*ESTIMASI HARGA PAKET GROUP BY REQUEST*',
            '_PT An Namiroh Travelindo (B2B)_',
            '━━━━━━━━━━━━━━━━━━━━━━',
            '📅 Keberangkatan : ' . $calc['departure_label'],
            '👤 Pemesan : ' . $calc['agent_name'],
            '🚌 Jamaah : ' . $calc['pax_per_bus'] . ' pax / bis (' . $freeText . ')',
            '✈️ Maskapai : ' . strtoupper($calc['airline_route']),
            '⏱️ Durasi : ' . $calc['duration_days'] . ' Hari (Rute ' . $c1 . ' dulu)',
            '🏨 Hotel ' . $c1 . ' : ' . $calc['hotel_1_nights'] . 'N ' . $calc['hotel_1_name'] . ' / Setaraf',
            '🏨 Hotel ' . $c2 . ' : ' . $calc['hotel_2_nights'] . 'N ' . $calc['hotel_2_name'] . ' / Setaraf',
            '━━━━━━━━━━━━━━━━━━━━━━',
            '💰 *Harga Paket QUAD* : *' . $fmt($calc['price_quad_idr']) . '* / pax',
            '   • Tambahan TRIPLE : +' . $fmt($calc['upgrade_triple_idr']) . ' / pax (Total ' . $fmt($calc['price_triple_idr']) . ')',
            '   • Tambahan DOUBLE : +' . $fmt($calc['upgrade_double_idr']) . ' / pax (Total ' . $fmt($calc['price_double_idr']) . ')',
            '━━━━━━━━━━━━━━━━━━━━━━',
            '✅ Include: Tiket PP, Hotel ' . $c1 . ' & ' . $c2 . ', Visa & Bus Saudi, Guide, Tips/Op, Handling Saudi & Indo, Asuransi.',
            '🧳 Koper: ' . ($calc['include_koper'] ? 'Include' : 'Exclude (-)') . ' | 📖 Album: ' . ($calc['include_album'] ? 'Include' : 'Exclude (-)'),
            '✨ Request Tambahan: ' . $reqText,
            '🕌 Ziarah Standar: Madinah (Quba, Uhud, Kebun Kurma) & Makkah (Jabal Rahmah, Jabal Nur, Ji\'ronah).',
            '📌 Ketentuan: Acuan kurs SAR ' . number_format((float) $calc['kurs_sar'], 0, ',', '.') . ' • Wajib full seat • DP Block Seat ' . $fmt($calc['dp_block_seat_idr']) . '/pax • Deposit 50% H-45 • Pelunasan H-30.',
            '_Update: ' . Carbon::now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB_',
        ]);
    }

    public function calculateUpgradeRoom(array $input)
    {
        $cfg = $this->getConfigs();
        $kurs = isset($input['kurs_sar']) && (float) $input['kurs_sar'] > 0 ? (float) $input['kurs_sar'] : (float) $this->getActiveKursSar()['kurs'];
        $h1Name = trim((string) ($input['hotel_1_name'] ?? 'Hotel 1'));
        $h1Quad = (float) ($input['hotel_1_quad_sar'] ?? 0);
        $h1Nights = max(1, (int) ($input['hotel_1_nights'] ?? 4));
        $h1Ded = (float) ($input['hotel_1_meal_deduction_sar'] ?? 0);
        if ($h1Quad <= 0 && $h1Name !== '') {
            $f = $this->lookupHotelRateSar($h1Name);
            if ($f) {
                $h1Quad = $f['rate_quad_sar'];
                $h1Ded = $h1Ded > 0 ? $h1Ded : $f['meal_deduction'];
            }
        }
        $h1Ded = $h1Ded > 0 ? $h1Ded : ($h1Quad >= 900 ? 70.0 : (float) $cfg['default_meal_deduction_sar']);

        $h2Name = trim((string) ($input['hotel_2_name'] ?? ''));
        $h2Quad = (float) ($input['hotel_2_quad_sar'] ?? 0);
        $h2Nights = (int) ($input['hotel_2_nights'] ?? 0);
        $h2Ded = (float) ($input['hotel_2_meal_deduction_sar'] ?? 0);
        if ($h2Quad <= 0 && $h2Name !== '') {
            $f2 = $this->lookupHotelRateSar($h2Name);
            if ($f2) {
                $h2Quad = $f2['rate_quad_sar'];
                $h2Ded = $h2Ded > 0 ? $h2Ded : $f2['meal_deduction'];
            }
        }
        $h2Ded = $h2Ded > 0 ? $h2Ded : ($h2Quad >= 900 ? 70.0 : (float) $cfg['default_meal_deduction_sar']);

        $quadBase = (($h1Quad * $h1Nights) + ($h2Quad * $h2Nights)) / 4.0 * $kurs;
        $tplBase  = ((($h1Quad - $h1Ded) * $h1Nights) + (($h2Quad - $h2Ded) * $h2Nights)) / 3.0 * $kurs;
        $dblBase  = ((($h1Quad - 2 * $h1Ded) * $h1Nights) + (($h2Quad - 2 * $h2Ded) * $h2Nights)) / 2.0 * $kurs;

        $tripleSell = max(0.0, self::mround(($tplBase - $quadBase) + (float) $cfg['upgrade_margin_idr'], (float) $cfg['rounding_step_upgrade']));
        $doubleSell = max(0.0, self::mround(($dblBase - $quadBase) + (float) $cfg['upgrade_margin_idr'], (float) $cfg['rounding_step_upgrade']));

        return [
            'kurs_sar'           => $kurs,
            'hotel_1_name'       => $h1Name,
            'hotel_1_nights'     => $h1Nights,
            'hotel_2_name'       => $h2Name,
            'hotel_2_nights'     => $h2Nights,
            'upgrade_triple_idr' => $tripleSell,
            'upgrade_double_idr' => $doubleSell,
            'wa_text'            => "*ESTIMASI UPGRADE KAMAR*\n🏨 {$h1Name} ({$h1Nights}N)" . ($h2Name && $h2Nights > 0 ? "\n🏨 {$h2Name} ({$h2Nights}N)" : '') . "\n• Tambahan TRIPLE: *Rp " . number_format($tripleSell, 0, ',', '.') . "*/pax\n• Tambahan DOUBLE: *Rp " . number_format($doubleSell, 0, ',', '.') . "*/pax",
        ];
    }

    public function generateItinerary(array $calc)
    {
        $days = max(5, (int) ($calc['duration_days'] ?? 12));
        $n1 = (int) ($calc['hotel_1_nights'] ?? 4);
        $n2 = (int) ($calc['hotel_2_nights'] ?? max(1, $days - 2 - $n1));
        $firstCity = strtoupper((string) ($calc['first_city'] ?? 'MADINAH'));
        $secondCity = $firstCity === 'MAKKAH' ? 'MADINAH' : 'MAKKAH';
        $h1 = $calc['hotel_1_name'] ?? 'Hotel 1';
        $h2 = $calc['hotel_2_name'] ?? 'Hotel 2';

        $startDate = null;
        if (!empty($calc['departure_date'])) {
            try {
                $startDate = Carbon::parse($calc['departure_date']);
            } catch (\Throwable $e) {
            }
        }
        $fmtDay = function ($d) use ($startDate) {
            return $startDate ? ('Hari ' . $d . ' (' . $startDate->copy()->addDays($d - 1)->format('d M Y') . ')') : ('Hari ' . $d);
        };

        $schedule = [];
        $schedule[] = ['day' => 1, 'label' => $fmtDay(1), 'city' => 'INDONESIA -> SAUDI', 'activity' => 'Berkumpul di Bandara keberangkatan, check-in, imigrasi & penerbangan menuju Arab Saudi (' . strtoupper($calc['airline_route'] ?? 'Maskapai') . ').'];

        for ($i = 1; $i <= $n1; $i++) {
            $d = 1 + $i;
            if ($firstCity === 'MADINAH') {
                $act = $i === 1 ? "Tiba di Madinah, check-in Hotel {$h1} ({$n1} malam), ibadah di Masjid Nabawi."
                    : ($i === 2 ? 'Ziarah Madinah: Masjid Quba, Jabal Uhud, Kebun Kurma, & Raudhah (sesuai Tasreh).'
                    : ($i === $n1 ? "Check-out Hotel {$h1}, Miqat di Bir Ali, menuju Makkah untuk melaksanakan Umroh." : 'Memperbanyak ibadah di Masjid Nabawi & ziarah sekitar Nabawi.'));
            } else {
                $act = $i === 1 ? "Tiba di Jeddah, menuju Makkah, check-in Hotel {$h1} ({$n1} malam), melaksanakan Umroh."
                    : ($i === 3 ? "Ziarah Makkah: Jabal Rahmah, Arafah, Mina, Jabal Nur, & Miqat Ji'ronah."
                    : ($i === $n1 ? "Thawaf Wada' / check-out Hotel {$h1} Makkah, perjalanan menuju Madinah." : 'Memperbanyak ibadah di Masjidil Haram.'));
            }
            $schedule[] = ['day' => $d, 'label' => $fmtDay($d), 'city' => $firstCity, 'activity' => $act];
        }

        for ($j = 1; $j <= $n2; $j++) {
            $d = 1 + $n1 + $j;
            if ($secondCity === 'MAKKAH') {
                $act = $j === 1 ? "Tiba di Makkah, check-in Hotel {$h2} ({$n2} malam), melaksanakan ibadah Umroh."
                    : ($j === 2 ? "Ziarah Makkah: Jabal Rahmah, Jabal Nur, Arafah, Mina, & Miqat Ji'ronah."
                    : ($j === $n2 ? "Thawaf Wada', check-out Hotel {$h2}, menuju Bandara Jeddah untuk kepulangan." : 'Memperbanyak ibadah di Masjidil Haram & program opsional.'));
            } else {
                $act = $j === 1 ? "Tiba di Madinah, check-in Hotel {$h2} ({$n2} malam), ibadah di Masjid Nabawi."
                    : ($j === 2 ? 'Ziarah Madinah: Masjid Quba, Jabal Uhud, Kebun Kurma, & Raudhah.'
                    : ($j === $n2 ? "Check-out Hotel {$h2} Madinah, menuju Bandara untuk penerbangan pulang." : 'Memperbanyak ibadah di Masjid Nabawi.'));
            }
            $schedule[] = ['day' => $d, 'label' => $fmtDay($d), 'city' => $secondCity, 'activity' => $act];
        }

        $finalDay = max($days, 1 + $n1 + $n2 + 1);
        $schedule[] = ['day' => $finalDay, 'label' => $fmtDay($finalDay), 'city' => 'INDONESIA', 'activity' => 'Tiba kembali di Indonesia dengan selamat. Semoga menjadi Umroh yang Mabrur.'];

        $lines = [
            '*PROGRAM PERJALANAN GROUP (DRAF ITINERARY)*',
            '👤 Pemesan: ' . ($calc['agent_name'] ?? 'Agen Mitra') . ' | ✈️ ' . strtoupper($calc['airline_route'] ?? '-'),
            '⏱️ Durasi: ' . $days . ' Hari (' . $h1 . ' ' . $n1 . 'N + ' . $h2 . ' ' . $n2 . 'N)',
            '━━━━━━━━━━━━━━━━━━━━━━',
        ];
        foreach ($schedule as $item) {
            $lines[] = '*' . $item['label'] . '* [' . $item['city'] . '] - ' . $item['activity'];
        }
        if (!empty($calc['extra_notes'])) {
            $lines[] = '✨ Request Tambahan: ' . $calc['extra_notes'];
        }
        return ['summary' => ['duration_days' => $days, 'first_city' => $firstCity, 'hotel_1' => $h1 . ' (' . $n1 . 'N)', 'hotel_2' => $h2 . ' (' . $n2 . 'N)'], 'schedule' => $schedule, 'wa_text' => implode("\n", $lines)];
    }
}

