<?php

namespace App\Services\Chat;

use App\Models\Chat\AirlineTicketRate;
use App\Models\Chat\B2bPackageRequest;
use App\Models\Hotel\HotelRateOffer;
use App\Services\Hotel\NativeXlsxParserService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RequestAgentExcelImportService
{
    protected $parser;
    protected $pricingService;

    public function __construct(NativeXlsxParserService $parser, B2bPricingService $pricingService)
    {
        $this->parser = $parser;
        $this->pricingService = $pricingService;
    }

    public function importAll($filePath = null, $includeHitungLimit = 600)
    {
        if (!$filePath) {
            $filePath = storage_path('app/imports/request_agent_1448H.xlsx');
        }
        $this->pricingService->ensureDefaultConfigs();
        $sheets = $this->parser->parseXlsx($filePath, ['fix', 'HITUNG', 'upgade room', 'maskapai']);

        $summary = [
            'file'                => basename($filePath),
            'fix_imported'        => 0,
            'hitung_imported'     => 0,
            'maskapai_imported'   => 0,
            'hotel_offers_seeded' => 0,
            'configs_ready'       => true,
        ];

        $hotelRateBuckets = [];
        if (!empty($sheets['fix'])) {
            $summary['fix_imported'] = $this->importB2bSheet($sheets['fix'], 'fix', null, $hotelRateBuckets);
        }
        if (!empty($sheets['HITUNG'])) {
            $summary['hitung_imported'] = $this->importB2bSheet($sheets['HITUNG'], 'HITUNG', $includeHitungLimit, $hotelRateBuckets);
        }
        if (!empty($sheets['upgade room'])) {
            $this->collectUpgradeRoomHotelRates($sheets['upgade room'], $hotelRateBuckets);
        }
        $summary['hotel_offers_seeded'] = $this->seedHotelRateOffers($hotelRateBuckets);
        if (!empty($sheets['maskapai'])) {
            $summary['maskapai_imported'] = $this->importMaskapaiSheet($sheets['maskapai']);
        }
        return $summary;
    }

    protected function cleanNum($val)
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        $s = str_replace([',', ' '], '', trim((string) $val));
        if ($s === '' || $s === '-' || stripos($s, '#') === 0) {
            return 0.0;
        }
        return is_numeric($s) ? (float) $s : 0.0;
    }

    protected function importB2bSheet(array $rows, $sheetName, $limitLatest, array &$hotelRateBuckets)
    {
        $validRows = [];
        foreach ($rows as $rowNum => $r) {
            if ($rowNum <= 2) {
                continue;
            }
            $agentName = trim((string) ($r['C'] ?? ''));
            $quadPrice = $this->cleanNum($r['AB'] ?? 0);
            if ($agentName === '' || $quadPrice <= 0) {
                continue;
            }
            $validRows[$rowNum] = $r;
        }
        if ($limitLatest !== null && count($validRows) > $limitLatest) {
            $validRows = array_slice($validRows, -$limitLatest, null, true);
        }

        B2bPackageRequest::where('source_sheet', $sheetName)->delete();

        $count = 0;
        $now = date('Y-m-d H:i:s');
        $batch = [];

        foreach ($validRows as $rowNum => $r) {
            $rawTgl = trim((string) ($r['B'] ?? ''));
            $parsedDate = NativeXlsxParserService::excelDateToDate($rawTgl);
            $departureLabel = $parsedDate ? date('d M Y', strtotime($parsedDate)) : ($rawTgl !== '' ? mb_substr($rawTgl, 0, 120) : '1448H');

            $firstCityRaw = strtoupper(trim((string) ($r['J'] ?? 'MADINAH')));
            $firstCity = (stripos($firstCityRaw, 'MAK') !== false) ? 'MAKKAH' : 'MADINAH';
            $secondCity = $firstCity === 'MAKKAH' ? 'MADINAH' : 'MAKKAH';

            $h1Name = trim((string) ($r['K'] ?? ''));
            $h1Rate = min(99999.0, max(0.0, $this->cleanNum($r['L'] ?? 0)));
            $h1Nights = min(60, max(0, (int) round($this->cleanNum($r['M'] ?? 0))));
            $h1DedRaw = $this->cleanNum($r['AC'] ?? 0);
            $h1Ded = ($h1DedRaw >= 0 && $h1DedRaw <= 500) ? $h1DedRaw : 0.0;

            $h2Name = trim((string) ($r['N'] ?? ''));
            $h2Rate = min(99999.0, max(0.0, $this->cleanNum($r['O'] ?? 0)));
            $h2Nights = min(60, max(0, (int) round($this->cleanNum($r['P'] ?? 0))));
            $h2DedRaw = $this->cleanNum($r['AD'] ?? 0);
            $h2Ded = ($h2DedRaw >= 0 && $h2DedRaw <= 500) ? $h2DedRaw : 0.0;

            $days = min(90, max(1, (int) round($this->cleanNum($r['H'] ?? 12))));
            if ($h2Nights <= 0 && $days > 2 && $h1Nights > 0) {
                $h2Nights = min(60, max(1, $days - 2 - $h1Nights));
            }

            $kursRaw = $this->cleanNum($r['I'] ?? 4900);
            $kursVal = ($kursRaw >= 1000 && $kursRaw <= 25000) ? $kursRaw : 4900.0;
            $guideVal = min(9999.0, max(0.0, $this->cleanNum($r['Q'] ?? 200)));
            $baksisVal = min(99999.0, max(0.0, $this->cleanNum($r['R'] ?? 1150)));
            $paxVal = min(500, max(1, (int) round($this->cleanNum($r['D'] ?? 35))));
            $freeVal = min(100, max(0, (int) round($this->cleanNum($r['E'] ?? 0))));

            if ($h1Name !== '' && $h1Rate >= 100 && $h1Rate <= 5000) {
                $this->pushHotelRateBucket($hotelRateBuckets, $h1Name, $firstCity, $h1Rate, $h1Ded, $departureLabel);
            }
            if ($h2Name !== '' && $h2Rate >= 100 && $h2Rate <= 5000) {
                $this->pushHotelRateBucket($hotelRateBuckets, $h2Name, $secondCity, $h2Rate, $h2Ded, $departureLabel);
            }

            $batch[] = [
                'source_sheet'               => $sheetName,
                'excel_row_no'               => (int) $rowNum,
                'status'                     => $sheetName === 'fix' ? 'fix' : 'simulated',
                'departure_date'             => $parsedDate,
                'departure_label'            => $departureLabel,
                'agent_name'                 => mb_substr(trim((string) ($r['C'] ?? '')), 0, 150),
                'agent_phone'                => null,
                'pax_per_bus'                => $paxVal,
                'free_pax'                   => $freeVal,
                'airline_route'              => mb_substr(trim((string) ($r['F'] ?? '')), 0, 150),
                'ticket_price_idr'           => min(99999999999, max(0, $this->cleanNum($r['G'] ?? 0))),
                'duration_days'              => $days,
                'kurs_sar'                   => $kursVal,
                'first_city'                 => $firstCity,
                'hotel_1_name'               => mb_substr($h1Name, 0, 150),
                'hotel_1_rate_sar'           => $h1Rate,
                'hotel_1_nights'             => max(0, $h1Nights),
                'hotel_1_meal_deduction_sar' => $h1Ded,
                'hotel_2_name'               => mb_substr($h2Name, 0, 150),
                'hotel_2_rate_sar'           => $h2Rate,
                'hotel_2_nights'             => max(0, $h2Nights),
                'hotel_2_meal_deduction_sar' => $h2Ded,
                'guide_sar_per_day'          => $guideVal,
                'baksis_sar'                 => $baksisVal,
                'visa_bus_idr'               => $this->cleanNum($r['S'] ?? 0),
                'handling_saudi_idr'         => $this->cleanNum($r['T'] ?? 0),
                'handling_indo_idr'          => $this->cleanNum($r['U'] ?? 100000),
                'insurance_idr'              => $this->cleanNum($r['V'] ?? 100000),
                'koper_idr'                  => $this->cleanNum($r['W'] ?? 0),
                'album_idr'                  => $this->cleanNum($r['X'] ?? 0),
                'extra_cost_idr'             => $this->cleanNum($r['Y'] ?? 0),
                'extra_notes'                => trim((string) ($r['Z'] ?? '')) ?: null,
                'profit_idr'                 => $this->cleanNum($r['AA'] ?? 1000000),
                'price_quad_idr'             => $this->cleanNum($r['AB'] ?? 0),
                'upgrade_triple_idr'         => $this->cleanNum($r['AE'] ?? 0),
                'upgrade_double_idr'         => $this->cleanNum($r['AF'] ?? 0),
                'initial_price_idr'          => $this->cleanNum($r['AG'] ?? 0),
                'price_diff_idr'             => $this->cleanNum($r['AH'] ?? 0),
                'session_token'              => null,
                'created_by'                 => null,
                'created_at'                 => $now,
                'updated_at'                 => $now,
            ];
            $count++;
            if (count($batch) >= 200) {
                DB::table('b2b_package_requests')->insert($batch);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            DB::table('b2b_package_requests')->insert($batch);
        }
        return $count;
    }

    protected function collectUpgradeRoomHotelRates(array $rows, array &$hotelRateBuckets)
    {
        foreach ($rows as $rowNum => $r) {
            if ($rowNum <= 1) {
                continue;
            }
            $makHotel = trim((string) ($r['D'] ?? ''));
            $makQuad  = $this->cleanNum($r['E'] ?? 0);
            $makTpl   = $this->cleanNum($r['F'] ?? 0);
            $makDbl   = $this->cleanNum($r['G'] ?? 0);
            if ($makHotel !== '' && $makQuad >= 100 && $makQuad <= 5000) {
                $ded = ($makTpl > 0 && $makQuad > $makTpl) ? ($makQuad - $makTpl) : 35;
                $this->pushHotelRateBucket($hotelRateBuckets, $makHotel, 'MAKKAH', $makQuad, $ded, '1448H', $makTpl, $makDbl);
            }
            $madHotel = trim((string) ($r['I'] ?? ''));
            $madQuad  = $this->cleanNum($r['J'] ?? 0);
            $madTpl   = $this->cleanNum($r['K'] ?? 0);
            $madDbl   = $this->cleanNum($r['L'] ?? 0);
            if ($madHotel !== '' && $madQuad >= 100 && $madQuad <= 5000) {
                $ded = ($madTpl > 0 && $madQuad > $madTpl) ? ($madQuad - $madTpl) : 35;
                $this->pushHotelRateBucket($hotelRateBuckets, $madHotel, 'MADINAH', $madQuad, $ded, '1448H', $madTpl, $madDbl);
            }
        }
    }

    protected function pushHotelRateBucket(array &$buckets, $name, $city, $quadSar, $ded, $season, $tplSar = 0, $dblSar = 0)
    {
        $normName = strtoupper(preg_replace('/\s+/', ' ', trim((string) $name)));
        if (strlen($normName) < 3) {
            return;
        }
        $key = $city . '|' . $normName;
        $dedVal = ($ded >= 15 && $ded <= 150) ? $ded : ($quadSar >= 900 ? 70 : 35);
        $buckets[$key] = [
            'hotel_name'     => ucwords(strtolower($normName)),
            'city'           => $city,
            'season_period'  => '1448H (' . mb_substr((string) $season, 0, 60) . ')',
            'rate_quad_sar'  => $quadSar,
            'rate_trpl_sar'  => $tplSar > 0 ? $tplSar : max(0, $quadSar - $dedVal),
            'rate_dbl_sar'   => $dblSar > 0 ? $dblSar : max(0, $quadSar - (2 * $dedVal)),
            'rate_quint_sar' => $quadSar + $dedVal,
        ];
    }

    protected function seedHotelRateOffers(array $buckets)
    {
        if (!Schema::hasTable('hotel_rate_offers') || empty($buckets)) {
            return 0;
        }
        $seeded = 0;
        foreach ($buckets as $item) {
            $exists = HotelRateOffer::whereRaw('UPPER(hotel_name) = ?', [strtoupper($item['hotel_name'])])
                ->where('city', $item['city'])
                ->exists();
            if ($exists) {
                continue;
            }
            HotelRateOffer::create([
                'hotel_name'     => mb_substr($item['hotel_name'], 0, 150),
                'city'           => $item['city'],
                'season_period'  => mb_substr($item['season_period'], 0, 100),
                'rate_dbl_sar'   => $item['rate_dbl_sar'],
                'rate_trpl_sar'  => $item['rate_trpl_sar'],
                'rate_quad_sar'  => $item['rate_quad_sar'],
                'rate_quint_sar' => $item['rate_quint_sar'],
                'notes'          => 'Auto-seeded referensi 1448H dari request agent 1448 H.xlsx',
            ]);
            $seeded++;
        }
        return $seeded;
    }


    protected function importMaskapaiSheet(array $rows)
    {
        if (!Schema::hasTable('airline_ticket_rates')) {
            return 0;
        }
        AirlineTicketRate::whereNotNull('excel_row_no')->delete();

        $ctx = [
            'airline' => 'GARUDA INDONESIA', 'vendor' => null, 'origin' => null,
            'route' => null, 'duration' => null, 'type' => 'PUBLISH',
            'updated' => null, 'period' => null,
        ];
        $batch = [];
        $now = date('Y-m-d H:i:s');
        $count = 0;

        foreach ($rows as $rowNum => $r) {
            $line = trim(implode(' ', array_filter([
                trim((string) ($r['A'] ?? '')),
                trim((string) ($r['B'] ?? '')),
                trim((string) ($r['C'] ?? '')),
                trim((string) ($r['D'] ?? '')),
            ])));
            if ($line === '' || preg_match('/^[-=_*.\s]+$/', $line)) {
                continue;
            }
            $this->updateMaskapaiContext($ctx, strtoupper($line));

            $extractedPrice = $this->extractIndonesianTicketPrice($line, $r);
            if ($extractedPrice <= 0) {
                continue;
            }
            $nettVal = $ctx['type'] === 'NETT' ? $extractedPrice : null;
            $pubVal  = $ctx['type'] !== 'NETT' ? $extractedPrice : null;
            if (preg_match('/>>\s*([0-9.,]+)/', $line, $gm)) {
                $afterArrow = $this->parseShortOrFullRupiah($gm[1]);
                if ($afterArrow >= 5000000) {
                    $pubVal = $extractedPrice;
                    $nettVal = $afterArrow;
                }
            }

            $batch[] = [
                'airline_name'         => $ctx['airline'],
                'vendor_source'        => $ctx['vendor'],
                'origin_airport'       => $ctx['origin'],
                'route_pattern'        => $ctx['route'],
                'duration_label'       => $ctx['duration'] ? mb_substr($ctx['duration'], 0, 60) : null,
                'period_label'         => mb_substr($ctx['period'] ?: '1448H', 0, 150),
                'price_type'           => $ctx['type'],
                'nett_price_idr'       => $nettVal,
                'publish_price_idr'    => $pubVal,
                'less_discount_idr'    => ($pubVal && $nettVal && $pubVal > $nettVal) ? ($pubVal - $nettVal) : 0,
                'flight_details'       => null,
                'raw_note'             => mb_substr($line, 0, 500),
                'source_updated_label' => $ctx['updated'] ? mb_substr($ctx['updated'], 0, 60) : null,
                'excel_row_no'         => (int) $rowNum,
                'is_active'            => true,
                'created_at'           => $now,
                'updated_at'           => $now,
            ];
            $count++;
            if (count($batch) >= 100) {
                DB::table('airline_ticket_rates')->insert($batch);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            DB::table('airline_ticket_rates')->insert($batch);
        }
        return $count;
    }

    protected function updateMaskapaiContext(array &$ctx, $upper)
    {
        if (stripos($upper, 'GARUDA') !== false || preg_match('/\bGA\b/', $upper)) {
            $ctx['airline'] = 'GARUDA INDONESIA';
        } elseif (stripos($upper, 'LION') !== false) {
            $ctx['airline'] = 'LION AIR';
        } elseif (stripos($upper, 'SAUDIA') !== false || preg_match('/\bSV\b/', $upper)) {
            $ctx['airline'] = 'SAUDIA AIRLINES';
        } elseif (stripos($upper, 'MALINDO') !== false || preg_match('/\bOD\b/', $upper)) {
            $ctx['airline'] = 'MALINDO / BATIK AIR';
        } elseif (stripos($upper, 'MADANI') !== false) {
            $ctx['airline'] = 'LION AIR (MADANI)';
        }

        foreach (['DREAM', 'MADANI', 'AGEN LION', 'SAUDIA SUB', 'RATU'] as $vnd) {
            if (stripos($upper, $vnd) !== false) {
                $ctx['vendor'] = $vnd;
                break;
            }
        }

        if (stripos($upper, 'NETT') !== false || stripos($upper, 'NET ') !== false) {
            $ctx['type'] = 'NETT';
        } elseif (stripos($upper, 'READY') !== false && stripos($upper, 'PNR') !== false) {
            $ctx['type'] = 'READY_PNR';
        } elseif (stripos($upper, 'PROMO') !== false) {
            $ctx['type'] = 'PROMO';
        } elseif (stripos($upper, 'PUBLISH') !== false) {
            $ctx['type'] = 'PUBLISH';
        }

        foreach (['SUB' => 'SURABAYA', 'CGK' => 'JAKARTA', 'KNO' => 'MEDAN', 'YIA' => 'JOGJA', 'SOC' => 'SOLO'] as $code => $city) {
            if (preg_match('/\b(' . $code . '|' . $city . ')\b/i', $upper)) {
                $ctx['origin'] = $code;
                break;
            }
        }
        if (preg_match('/(JED\s*[- ]?\s*JED|JEDJED|JEDMED|MEDJED|CGKMED|CGKJED|SUBJED|MEDCGK|JEDCGK)/i', $upper, $rm)) {
            $ctx['route'] = strtoupper(preg_replace('/\s+/', '-', trim($rm[1])));
        }
        if (preg_match('/(\d{1,2}\s*(?:&|,|\/)?\s*\d{0,2}\s*(?:D|HARI))/i', $upper, $dm)) {
            $ctx['duration'] = trim($dm[1]);
        }
        if (preg_match('/(\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4})/', $upper, $um)) {
            if (stripos($upper, 'UPDATE') !== false || stripos($upper, 'HARGA') !== false || stripos($upper, 'PER ') !== false) {
                $ctx['updated'] = $um[1];
            }
        }
        if (preg_match('/(\d{1,2}\s*[-–]\s*\d{1,2}\s+[A-Z]+(?:\s+\d{4})?|(?:JANUARI|FEBRUARI|MARET|APRIL|MEI|JUNI|JULI|AGUSTUS|SEPTEMBER|OKTOBER|NOVEMBER|DESEMBER|SYAWAL|RAMADHAN)\s*\d{0,4})/i', $upper, $pm)) {
            $ctx['period'] = trim($pm[1]);
        }
    }

    protected function extractIndonesianTicketPrice($line, array $row)
    {
        foreach (['D', 'C', 'B'] as $col) {
            if (!empty($row[$col])) {
                $v = $this->cleanNum($row[$col]);
                if ($v >= 5000000 && $v <= 60000000) {
                    return $v;
                }
            }
        }
        if (preg_match('/(\d{2}[.,]\d{3}[.,]\d{3})/', $line, $m)) {
            $num = (float) str_replace(['.', ','], '', $m[1]);
            if ($num >= 5000000 && $num <= 60000000) {
                return $num;
            }
        }
        if (preg_match('/(?:=|:|\s)(\d{2}[.,]\d{3})(?:\s|$|>)/', $line, $m)) {
            $num = (float) str_replace(['.', ','], '', $m[1]) * 1000;
            if ($num >= 5000000 && $num <= 60000000) {
                return $num;
            }
        }
        if (preg_match('/(\d{2}(?:[.,]\d{1,2})?)\s*jt/i', $line, $m)) {
            $num = (float) str_replace(',', '.', $m[1]) * 1000000;
            if ($num >= 5000000 && $num <= 60000000) {
                return $num;
            }
        }
        return 0.0;
    }

    protected function parseShortOrFullRupiah($raw)
    {
        $clean = str_replace(['.', ','], '', trim((string) $raw));
        if (!is_numeric($clean)) {
            return 0.0;
        }
        $n = (float) $clean;
        return ($n >= 5000 && $n <= 60000) ? ($n * 1000) : $n;
    }
}

