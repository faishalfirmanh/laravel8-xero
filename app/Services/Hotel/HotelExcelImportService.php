<?php

namespace App\Services\Hotel;

use App\Models\Hotel\HotelGroup;
use App\Models\Hotel\HotelSupplier;
use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelAllocationRoom;
use App\Models\Hotel\HotelVendorPayment;
use App\Models\MasterData\Hotel;
use Illuminate\Support\Facades\DB;
use Exception;

class HotelExcelImportService
{
    protected $parser;

    // 23 Master Vendor Resmi Saudi tanpa angka
    protected $canonicalVendors = [
        'ALIF_BUROQ'          => ['name' => 'ALIF BUROQ', 'alias' => ['ALIF', 'BUROQ', 'ALIF-BUROQ', 'ALIF BUROQ']],
        'BINTANG_GLOBAL'      => ['name' => 'BINTANG GLOBAL (BG)', 'alias' => ['BG', 'BINTANG GLOBAL', 'BINTANG']],
        'VILLA_RETAJ'         => ['name' => 'NIDA UTAMA - VILLA RETAJ', 'alias' => ['NIDA UTAMA', 'VILLA RETAJ', 'RETAJ']],
        'MERAJ_AL_DIYAFA'     => ['name' => 'MERAJ AL DIYAFA', 'alias' => ['MERAJ', 'MERAJ AL DIYAFA', 'DIYAFA']],
        'MAWAKEB'             => ['name' => 'MAWAKEB', 'alias' => ['MAWAKEB', 'MAWAKIB']],
        'ALMISKHA_MR_SAAD'    => ['name' => 'ALMISKHA GOLDEN - MR SAAD', 'alias' => ['ALMISKHA', 'MR SAAD', 'SAAD']],
        'ASTON'               => ['name' => 'ASTON', 'alias' => ['ASTON']],
        'MALIKA'              => ['name' => 'MALIKA', 'alias' => ['MALIKA']],
        'DIYAR_AL_DIWANIYAH'  => ['name' => 'DIYAR AL DIWANIYAH', 'alias' => ['DIYAR', 'DIWANIYAH', 'DIYAR AL DIWANIYAH']],
        'ABU_AHMAD'           => ['name' => 'RS VILLA - ABU AHMAD', 'alias' => ['RS VILLA', 'ABU AHMAD', 'RS ABU AHMAD']],
        'HIJRAH_GOLDEN'       => ['name' => 'HIJRAH GOLDEN', 'alias' => ['HIJRAH GOLDEN', 'HIJRAH']],
        'ELROWAD_KUNUZ'       => ['name' => 'MAYSAN - ELROWAD - KUNUZ', 'alias' => ['ELROWAD', 'MAYSAN', 'KUNUZ', 'ELROWAD-KUNUZ']],
        'TAWAF_AHLAM'         => ['name' => 'TAWAF - ANGHOM - AHLAM GOLDEN', 'alias' => ['TAWAF', 'ANGHOM', 'AHLAM', 'AHLAM GOLDEN']],
        'MANAZIL_RAFIDZIN'    => ['name' => 'MANAZIL RAFIDZIN - GLOBAL FULCRUM', 'alias' => ['RAFIDZIN', 'GLOBAL FULCRUM', 'FULCRUM']],
        'AL_BAYAN'            => ['name' => 'AL BAYAN AL-DHAHABI', 'alias' => ['AL BAYAN', 'DHAHABI']],
        'MIDHAL_AL_AEZZ'      => ['name' => 'MIDHAL AL AEZZ', 'alias' => ['MIDHAL', 'MIDHAL AL AEZZ', 'MIDHAL AL AEZ']],
        'BASANBOL'            => ['name' => 'DREAM INDO - BASANBOL', 'alias' => ['BASANBOL', 'DREAM INDO']],
        'BUNDA_RISMA'         => ['name' => 'MANAZIL WISAM - BUNDA RISMA', 'alias' => ['BUNDA RISMA', 'WISAM', 'MANAZIL WISAM']],
        'RAFA_HANDLING'       => ['name' => 'RAFA HANDLING', 'alias' => ['RAFA', 'RAFA HANDLING']],
        'YAQUT_ATTALAYE'      => ['name' => 'MR-MUHAMMAD - YAQUT ATTALAYE', 'alias' => ['YAQUT', 'YAQUT ATTALAYE', 'MR MUHAMMAD', 'MR-MUHAMMAD']],
        'BAKKAH_STAR'         => ['name' => 'BAKKAH STAR', 'alias' => ['BAKKAH STAR', 'BAKKAH']],
        'RAHA_HANDLING'       => ['name' => 'RAHA HANDLING', 'alias' => ['RAHA', 'RAHA MADINAH', 'RAHA HANDLING', 'RAHA JUN- JUL', 'RAHA AUG 26']],
        'TAIBA'               => ['name' => 'MR AZHAR - TAIBA', 'alias' => ['TAIBA', 'MR AZHAR']],
    ];

    public function __construct(NativeXlsxParserService $parser)
    {
        $this->parser = $parser;
    }

    public function matchVendorAndVoucher(?string $ket): array
    {
        if (empty($ket)) return [null, null];
        $raw = trim($ket);

        $voucher = null;
        if (preg_match('/([0-9]{2,10}|CONF[\-0-9A-Z]*|BR[\-_0-9A-Z]+)/i', $raw, $vm)) {
            $voucher = $vm[1];
        }

        $matchedSupplierId = null;
        foreach ($this->canonicalVendors as $code => $data) {
            foreach ($data['alias'] as $al) {
                if (preg_match('/\b' . preg_quote($al, '/') . '\b/i', $raw)) {
                    $sup = HotelSupplier::firstOrCreate(
                        ['supplier_code' => $code],
                        ['name' => $data['name'], 'is_active' => true]
                    );
                    $matchedSupplierId = $sup->id;
                    break 2;
                }
            }
        }

        return [$matchedSupplierId, $voucher];
    }

    /**
     * Import Schedule & Allocation Excel (DOC-20261203-WA0007.xlsx)
     */
    public function importScheduleExcel(string $filePath): array
    {
        $sheets = $this->parser->parseXlsx($filePath);
        $totalGroups = 0;
        $totalBeliHotel = 0;
        $totalAllocations = 0;
        $totalRooms = 0;

        DB::beginTransaction();
        try {
            foreach ($sheets as $sheetName => $rows) {
                $isRihlah = (stripos($sheetName, 'RIHLAH') !== false);
                $isHaji = (stripos($sheetName, 'HAJI') !== false);
                $isExtend = (stripos($sheetName, 'EXTEND') !== false);
                $seasonType = $isHaji ? 'haji' : ($isRihlah ? 'rihlah' : 'umroh_reguler');

                $headerRowIdx = null;
                foreach ($rows as $rNum => $rData) {
                    $joined = strtoupper(implode(' ', $rData));
                    if (strpos($joined, 'GROUP') !== false && (strpos($joined, 'HOTEL') !== false || strpos($joined, 'KEB') !== false)) {
                        $headerRowIdx = $rNum;
                        break;
                    }
                }

                if (!$headerRowIdx) continue;

                $currentGroup = null;
                $inBeliHotelSection = false;
                $lastBeliBuyerName = null;
                $lastActiveRowNum = $headerRowIdx;
                $groupExplicitOrder = [];
                $groupCityTimeline = [];
                $rowNumbers = array_keys($rows);
                sort($rowNumbers);

                foreach ($rowNumbers as $rNum) {
                    if ($rNum <= $headerRowIdx) continue;
                    $r = $rows[$rNum];

                    $keb = trim((string) ($r['A'] ?? ''));
                    $groupName = trim(preg_replace('/\s+/', ' ', (string) ($r['B'] ?? '')));
                    $pax = trim((string) ($r['C'] ?? ''));
                    $day = trim((string) ($r['D'] ?? ''));
                    $rute = trim(preg_replace('/\s+/', ' ', (string) ($r['E'] ?? '')));
                    $cityOrHotel = trim((string) ($r['F'] ?? ''));
                    $hotelDetail = trim((string) ($r['G'] ?? ''));
                    $night = trim((string) ($r['H'] ?? ''));
                    $checkIn = trim((string) ($r['I'] ?? ''));
                    $checkOut = trim((string) ($r['J'] ?? ''));
                    $roomStr = trim((string) ($r['K'] ?? ''));
                    $ket = trim((string) ($r['L'] ?? ''));
                    $programCost = trim((string) ($r['M'] ?? ''));
                    $picCol = trim((string) ($r['N'] ?? ''));

                    if (HotelGroup::isBeliHotelHeaderRow($keb, $groupName)) {
                        $inBeliHotelSection = true;
                        $currentGroup = null;
                        $lastBeliBuyerName = null;
                        $lastActiveRowNum = $rNum;
                        continue;
                    }

                    if (empty($keb) && empty($groupName) && empty($cityOrHotel) && empty($hotelDetail) && empty($checkIn) && empty($roomStr)) {
                        continue;
                    }
                    if (is_numeric($groupName) && (empty($hotelDetail) || is_numeric($hotelDetail)) && empty($checkIn)) {
                        continue;
                    }

                    $depDate = NativeXlsxParserService::excelDateToDate($keb);
                    $paxInt = is_numeric($pax) ? (int) round((float) $pax) : 0;
                    $isValidName = !empty($groupName)
                        && !is_numeric($groupName)
                        && !HotelGroup::isScheduleNoteRow($groupName)
                        && !HotelGroup::isLikelySyarikahName($groupName);

                    if (!$inBeliHotelSection && $depDate === null && $paxInt === 0 && $isValidName && !empty($checkIn) && (!empty($cityOrHotel) || !empty($hotelDetail))) {
                        $rowGap = $rNum - $lastActiveRowNum;
                        if ($rowGap >= 3 || preg_match('/\bBELI(\s+HOTEL)?\b/i', $groupName)) {
                            $inBeliHotelSection = true;
                            $currentGroup = null;
                            $lastBeliBuyerName = null;
                        }
                    }

                    if ($inBeliHotelSection) {
                        if ($isValidName) $lastBeliBuyerName = $groupName;
                        $resBeli = $this->importBeliHotelRow(
                            $sheetName, $seasonType, $isExtend, $rNum,
                            $lastBeliBuyerName ?: ($isValidName ? $groupName : 'BELI HOTEL'),
                            $keb, $paxInt, $day, $rute, $cityOrHotel, $hotelDetail,
                            $night, $checkIn, $checkOut, $roomStr, $ket, $programCost, $picCol
                        );
                        $totalBeliHotel += $resBeli['groups'];
                        $totalAllocations += $resBeli['allocations'];
                        $totalRooms += $resBeli['rooms'];
                        if ($resBeli['allocations'] > 0) $lastActiveRowNum = $rNum;
                        continue;
                    }

                    if (($depDate !== null && $isValidName) || ($depDate === null && $isValidName && $paxInt > 0)) {
                        $officeBrand = HotelGroup::detectOfficeBrand($groupName);
                        $sourceCat = $officeBrand ? 'KANTOR' : 'AGEN';
                        $sheetSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $sheetName), 0, 12));
                        $nameSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $groupName), 0, 20));
                        $groupCode = 'SCH-' . $sheetSlug . '-' . ($depDate ?: 'ND') . '-' . $nameSlug . '-R' . $rNum;

                        $existingQuery = HotelGroup::where('record_origin', 'SCHEDULE')
                            ->whereRaw('UPPER(TRIM(group_name)) = ?', [strtoupper($groupName)]);
                        $depDate ? $existingQuery->whereDate('departure_date', $depDate) : $existingQuery->whereNull('departure_date');
                        if ($paxInt > 0) $existingQuery->where('total_pax', $paxInt);
                        if (!empty($day)) $existingQuery->whereRaw('UPPER(TRIM(COALESCE(duration_days, ""))) = ?', [strtoupper($day)]);

                        $existing = $existingQuery->first();
                        if ($existing) {
                            $currentGroup = $existing;
                            if ($existing->source_category !== $sourceCat || $existing->office_brand !== $officeBrand) {
                                $existing->update(['source_category' => $sourceCat, 'office_brand' => $officeBrand]);
                            }
                        } else {
                            $initOrder = (stripos($groupName . ' ' . $rute, 'MAKKAH DULU') !== false) ? 'MAKKAH_FIRST' : 'MADINAH_FIRST';
                            $currentGroup = HotelGroup::create([
                                'group_code'      => substr($groupCode, 0, 100),
                                'group_name'      => substr($groupName, 0, 150),
                                'source_category' => $sourceCat,
                                'office_brand'    => $officeBrand,
                                'departure_date'  => $depDate,
                                'total_pax'       => $paxInt,
                                'duration_days'   => $day ? substr($day, 0, 30) : null,
                                'flight_route'    => $rute ? substr($rute, 0, 150) : null,
                                'program_order'   => $initOrder,
                                'season_type'     => $seasonType,
                                'source_sheet'    => trim($sheetName),
                                'record_origin'   => 'SCHEDULE',
                            ]);
                            $totalGroups++;
                            if ($initOrder === 'MAKKAH_FIRST') $groupExplicitOrder[$currentGroup->id] = 'MAKKAH_FIRST';
                        }
                    } elseif ($currentGroup) {
                        $grpUpdates = [];
                        if (!empty($groupName)) {
                            if (preg_match('/MAKK?AH\s+DULU/i', $groupName)) {
                                $grpUpdates['program_order'] = 'MAKKAH_FIRST';
                                $groupExplicitOrder[$currentGroup->id] = 'MAKKAH_FIRST';
                            } elseif (preg_match('/MADINAH\s+DULU/i', $groupName)) {
                                $grpUpdates['program_order'] = 'MADINAH_FIRST';
                                $groupExplicitOrder[$currentGroup->id] = 'MADINAH_FIRST';
                            }
                            $existingNotes = (string) ($currentGroup->notes ?? '');
                            if (stripos($existingNotes, $groupName) === false) {
                                $grpUpdates['notes'] = trim($existingNotes ? "{$existingNotes} | {$groupName}" : $groupName);
                            }
                        }
                        if (!empty($rute) && stripos((string) ($currentGroup->flight_route ?? ''), $rute) === false) {
                            $curRoute = (string) ($currentGroup->flight_route ?? '');
                            $grpUpdates['flight_route'] = substr(trim($curRoute ? "{$curRoute} / {$rute}" : $rute), 0, 150);
                        }
                        if (!empty($grpUpdates)) $currentGroup->update($grpUpdates);
                    }

                    if ($currentGroup && (!empty($cityOrHotel) || !empty($hotelDetail) || !empty($checkIn))) {
                        $inDate = NativeXlsxParserService::excelDateToDate($checkIn);
                        $outDate = NativeXlsxParserService::excelDateToDate($checkOut);
                        $nightInt = is_numeric($night) ? max(0, (int) round((float) $night)) : 0;

                        $cityUpper = strtoupper($cityOrHotel);
                        $city = (stripos($cityOrHotel, 'MADINAH') !== false) ? 'MADINAH' :
                               ((stripos($cityOrHotel, 'MAKKAH') !== false) ? 'MAKKAH' :
                               ((stripos($cityOrHotel, 'JEDDAH') !== false) ? 'JEDDAH' :
                               ((stripos($hotelDetail, 'MADINAH') !== false) ? 'MADINAH' : 'MAKKAH')));

                        $hotelName = $hotelDetail ?: (!in_array($cityUpper, ['MADINAH', 'MAKKAH', 'JEDDAH', ''], true) ? $cityOrHotel : '');
                        if (empty($hotelName) && $inDate === null && $outDate === null && empty($roomStr)) continue;
                        if (empty($hotelName)) $hotelName = 'TBD Hotel ' . ucfirst(strtolower($city));

                        $finalIn = $inDate ?: ($currentGroup->departure_date ? $currentGroup->departure_date->format('Y-m-d') : null);
                        if (!$finalIn) continue;
                        if ($outDate === null && $nightInt > 0) $outDate = date('Y-m-d', strtotime("{$finalIn} +{$nightInt} days"));
                        $finalOut = $outDate ?: $finalIn;
                        if ($nightInt === 0) $nightInt = max(0, (int) round((strtotime($finalOut) - strtotime($finalIn)) / 86400));

                        $costSar = is_numeric($programCost) ? (float) $programCost : 0.00;
                        if ($costSar > 9999999.00) $costSar = 0.00;
                        list($supplierId, $extractedVoucher) = $this->matchVendorAndVoucher($ket);

                        $dupAlloc = HotelAllocation::where('group_id', $currentGroup->id)
                            ->where('city', $city)
                            ->whereRaw('UPPER(TRIM(hotel_name_raw)) = ?', [strtoupper(trim($hotelName))])
                            ->whereDate('check_in', $finalIn)
                            ->whereDate('check_out', $finalOut)
                            ->exists();

                        if (!$dupAlloc) {
                            $allocation = HotelAllocation::create([
                                'group_id' => $currentGroup->id, 'supplier_id' => $supplierId,
                                'hotel_name_raw' => substr(trim($hotelName), 0, 150), 'city' => $city,
                                'check_in' => $finalIn, 'check_out' => $finalOut, 'total_nights' => $nightInt,
                                'allocated_pax' => $currentGroup->total_pax, 'meals_plan' => 'FB',
                                'reservation_hotel_status' => 'CONFIRMED',
                                'voucher_number' => $extractedVoucher ?: ($ket ? substr($ket, 0, 100) : null),
                                'total_charge_sar' => $costSar, 'remaining_due_sar' => $costSar,
                                'is_extension' => $isExtend,
                                'remarks' => "Sheet: {$sheetName} Row: {$rNum}" . ($ket ? " | KET: {$ket}" : ''),
                            ]);
                            $totalAllocations++;

                            if (!empty($roomStr)) {
                                foreach ($this->parseRoomString($roomStr) as $pr) {
                                    HotelAllocationRoom::create([
                                        'allocation_id' => $allocation->id, 'room_type' => $pr['type'],
                                        'quantity' => $pr['qty'], 'nights' => $nightInt ?: 1, 'notes' => $roomStr,
                                    ]);
                                    $totalRooms++;
                                }
                            }
                        }

                        if (in_array($city, ['MAKKAH', 'MADINAH'], true)) {
                            $groupCityTimeline[$currentGroup->id][] = ['city' => $city, 'check_in' => $finalIn, 'row' => $rNum];
                        }
                        $lastActiveRowNum = $rNum;
                    }
                }

                foreach ($groupCityTimeline as $gid => $entries) {
                    if (isset($groupExplicitOrder[$gid])) continue;
                    $minMakkah = null; $minMadinah = null;
                    $firstCityRow = $entries[0]['city'] ?? 'MADINAH';
                    foreach ($entries as $e) {
                        if ($e['city'] === 'MAKKAH' && ($minMakkah === null || $e['check_in'] < $minMakkah)) $minMakkah = $e['check_in'];
                        if ($e['city'] === 'MADINAH' && ($minMadinah === null || $e['check_in'] < $minMadinah)) $minMadinah = $e['check_in'];
                    }
                    $order = 'MADINAH_FIRST';
                    if ($minMakkah && $minMadinah) {
                        if ($minMakkah < $minMadinah || ($minMakkah === $minMadinah && $firstCityRow === 'MAKKAH')) $order = 'MAKKAH_FIRST';
                    } elseif ($firstCityRow === 'MAKKAH') {
                        $order = 'MAKKAH_FIRST';
                    }
                    HotelGroup::where('id', $gid)->update(['program_order' => $order]);
                }
            }

            DB::commit();
            return [
                'status'            => true,
                'total_groups'      => $totalGroups,
                'total_beli_hotel'  => $totalBeliHotel,
                'total_allocations' => $totalAllocations,
                'total_rooms'       => $totalRooms,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function importBeliHotelRow(
        string $sheetName, string $seasonType, bool $isExtend, int $rNum, string $buyerName,
        string $keb, int $paxInt, string $day, string $rute, string $cityOrHotel, string $hotelDetail,
        string $night, string $checkIn, string $checkOut, string $roomStr, string $ket, string $programCost, string $picCol
    ): array {
        $inDate = NativeXlsxParserService::excelDateToDate($checkIn);
        $outDate = NativeXlsxParserService::excelDateToDate($checkOut);
        $nightInt = is_numeric($night) ? max(0, (int) round((float) $night)) : 0;

        $cityUpper = strtoupper($cityOrHotel);
        $city = (stripos($cityOrHotel, 'MADINAH') !== false) ? 'MADINAH' :
               ((stripos($cityOrHotel, 'MAKKAH') !== false) ? 'MAKKAH' :
               ((stripos($cityOrHotel, 'JEDDAH') !== false) ? 'JEDDAH' :
               ((stripos($hotelDetail, 'MADINAH') !== false) ? 'MADINAH' : 'MAKKAH')));

        $hotelName = $hotelDetail ?: (!in_array($cityUpper, ['MADINAH', 'MAKKAH', 'JEDDAH', ''], true) ? $cityOrHotel : '');
        if (!$inDate || ((empty($hotelName) || is_numeric($hotelName)) && $outDate === null && empty($roomStr))) {
            return ['groups' => 0, 'allocations' => 0, 'rooms' => 0];
        }
        if (empty($hotelName)) $hotelName = 'TBD Hotel ' . ucfirst(strtolower($city));
        if ($outDate === null && $nightInt > 0) $outDate = date('Y-m-d', strtotime("{$inDate} +{$nightInt} days"));
        $finalOut = $outDate ?: $inDate;
        if ($nightInt === 0) $nightInt = max(0, (int) round((strtotime($finalOut) - strtotime($inDate)) / 86400));

        $sheetSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $sheetName), 0, 12));
        $nameSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $buyerName), 0, 20));
        $groupCode = substr('BLH-' . $sheetSlug . '-' . $inDate . '-' . $nameSlug . '-R' . $rNum, 0, 100);

        $notesParts = [];
        if (!empty($keb) && !is_numeric($keb)) $notesParts[] = $keb;
        if (!empty($programCost) && !is_numeric($programCost)) $notesParts[] = $programCost;
        if (!empty($picCol) && !is_numeric($picCol)) $notesParts[] = 'PIC: ' . $picCol;
        $beliNotes = !empty($notesParts) ? implode(' | ', $notesParts) : null;

        $createdGroups = 0; $createdAllocs = 0; $createdRooms = 0;
        $beliGroup = HotelGroup::where('record_origin', 'SCHEDULE')
            ->where('source_category', 'BELI_HOTEL')->where('group_code', $groupCode)->first();
        if (!$beliGroup) {
            $beliGroup = HotelGroup::create([
                'group_code' => $groupCode, 'group_name' => substr($buyerName, 0, 150),
                'source_category' => 'BELI_HOTEL', 'office_brand' => null,
                'departure_date' => $inDate, 'total_pax' => $paxInt,
                'duration_days' => $nightInt ? ($nightInt . 'N') : ($day ? substr($day, 0, 30) : null),
                'flight_route' => null, 'program_order' => $city === 'MAKKAH' ? 'MAKKAH_FIRST' : 'MADINAH_FIRST',
                'season_type' => $seasonType, 'source_sheet' => trim($sheetName),
                'record_origin' => 'SCHEDULE', 'notes' => $beliNotes,
            ]);
            $createdGroups++;
        }

        $costSar = is_numeric($programCost) ? (float) $programCost : 0.00;
        if ($costSar > 9999999.00) $costSar = 0.00;
        $vendorSource = $ket ?: $rute;
        list($supplierId, $extractedVoucher) = $this->matchVendorAndVoucher($vendorSource);

        $dupAlloc = HotelAllocation::where('group_id', $beliGroup->id)->where('city', $city)
            ->whereRaw('UPPER(TRIM(hotel_name_raw)) = ?', [strtoupper(trim($hotelName))])
            ->whereDate('check_in', $inDate)->whereDate('check_out', $finalOut)->exists();
        if (!$dupAlloc) {
            $alloc = HotelAllocation::create([
                'group_id' => $beliGroup->id, 'supplier_id' => $supplierId,
                'hotel_name_raw' => substr(trim($hotelName), 0, 150), 'city' => $city,
                'check_in' => $inDate, 'check_out' => $finalOut, 'total_nights' => $nightInt,
                'allocated_pax' => $paxInt,
                'meals_plan' => (stripos($roomStr, 'ROOM ONLY') !== false || stripos($hotelName, '(RO)') !== false) ? 'RO' : 'FB',
                'reservation_hotel_status' => 'CONFIRMED',
                'voucher_number' => $extractedVoucher ?: ($vendorSource ? substr($vendorSource, 0, 100) : null),
                'total_charge_sar' => $costSar, 'remaining_due_sar' => $costSar, 'is_extension' => $isExtend,
                'remarks' => "Sheet: {$sheetName} Row: {$rNum}" . ($ket ? " | KET: {$ket}" : ''),
            ]);
            $createdAllocs++;
            if (!empty($roomStr)) {
                foreach ($this->parseRoomString($roomStr) as $pr) {
                    HotelAllocationRoom::create([
                        'allocation_id' => $alloc->id, 'room_type' => $pr['type'],
                        'quantity' => $pr['qty'], 'nights' => $nightInt ?: 1, 'notes' => $roomStr,
                    ]);
                    $createdRooms++;
                }
            }
        }
        return ['groups' => $createdGroups, 'allocations' => $createdAllocs, 'rooms' => $createdRooms];
    }

    /**
     * Import Vendor Ledgers & 10-Column Bookings Excel (KEUANGAN HOTEL 1448H.xlsx)
     * Solves Email #298, #299, and #300!
     */
    public function importFinanceExcel(string $filePath): array
    {
        $sheets = $this->parser->parseXlsx($filePath);
        $totalPayments = 0;
        $totalSuppliers = 0;
        $totalVendorBookings = 0;

        DB::beginTransaction();
        try {
            foreach ($sheets as $sheetName => $rows) {
                if (in_array(strtoupper(trim($sheetName)), ['TOTAL PAYMENT', 'PENAWARAN HARGA HOTEL', 'JADWAL GUIDE', 'HAJI MUJAMALAH', 'SHEET1', 'SHEET2', 'CAMPURAN'])) {
                    continue;
                }

                list($supplierId, $v) = $this->matchVendorAndVoucher($sheetName);
                if (!$supplierId) {
                    $cleanCode = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $sheetName), 0, 20));
                    $supplier = HotelSupplier::firstOrCreate(
                        ['supplier_code' => $cleanCode],
                        ['name' => trim($sheetName), 'is_active' => true]
                    );
                    $supplierId = $supplier->id;
                }
                $totalSuppliers++;

                foreach ($rows as $rNum => $r) {
                    if ($rNum < 6) continue;

                    // 1. Ekstrak Booking Alokasi Vendor (Kolom A s/d U) Sesuai Email #298, #299, #300
                    $grpRaw = trim($r['A'] ?? '');
                    $vouchRaw = trim($r['B'] ?? '');
                    $hotelRaw = trim($r['C'] ?? '');
                    $cinRaw = trim($r['D'] ?? '');
                    $coutRaw = trim($r['E'] ?? '');
                    $nightsRaw = trim($r['F'] ?? '');

                    $cinDate = NativeXlsxParserService::excelDateToDate($cinRaw);
                    $coutDate = NativeXlsxParserService::excelDateToDate($coutRaw);

                    $dblQty = (int) (is_numeric($r['G'] ?? null) ? $r['G'] : 0);
                    $trplQty = (int) (is_numeric($r['H'] ?? null) ? $r['H'] : 0);
                    $quadQty = (int) (is_numeric($r['I'] ?? null) ? $r['I'] : 0);
                    $quintQty = (int) (is_numeric($r['J'] ?? null) ? $r['J'] : 0);

                    $pDbl = (float) (is_numeric($r['K'] ?? null) ? $r['K'] : 0);
                    $pTrpl = (float) (is_numeric($r['L'] ?? null) ? $r['L'] : 0);
                    $pQuad = (float) (is_numeric($r['M'] ?? null) ? $r['M'] : 0);
                    $pQuint = (float) (is_numeric($r['N'] ?? null) ? $r['N'] : 0);

                    $chargeSar = (float) (is_numeric($r['S'] ?? null) ? $r['S'] : 0);
                    if ($chargeSar > 9999999.00) $chargeSar = 0;

                    // Buat alokasi ledger vendor (TIDAK mencemari Tab Alokasi Grup Operasional / Tab WA)
                    if (!empty($hotelRaw) && !in_array(strtoupper($hotelRaw), ['0', '-', 'PRICE', 'CHARGE', 'REMARKS', 'TRPL', 'QUD', 'QNT', 'DBL']) && ($cinDate || $chargeSar > 0)) {
                        $groupName = !empty($grpRaw) && !is_numeric($grpRaw) && !HotelGroup::isLikelySyarikahName($grpRaw)
                            ? $grpRaw
                            : (!empty($vouchRaw) ? "Booking {$vouchRaw}" : "Ledger {$sheetName} #{$rNum}");
                        $officeBrand = HotelGroup::detectOfficeBrand($groupName);
                        $sourceCat = $officeBrand ? 'KANTOR' : 'AGEN';

                        $group = HotelGroup::firstOrCreate(
                            ['group_code' => "VEN-GRP-{$supplierId}-{$rNum}"],
                            [
                                'group_name'      => substr($groupName, 0, 150),
                                'source_category' => $sourceCat,
                                'office_brand'    => $officeBrand,
                                'departure_date'  => $cinDate,
                                'total_pax'       => ($dblQty * 2) + ($trplQty * 3) + ($quadQty * 4) + ($quintQty * 5),
                                'season_type'     => 'umroh_reguler',
                                'source_sheet'    => trim($sheetName),
                                'record_origin'   => 'VENDOR_LEDGER',
                            ]
                        );

                        $city = (stripos($hotelRaw, 'MADINAH') !== false) ? 'MADINAH' : 'MAKKAH';
                        $nightInt = is_numeric($nightsRaw) ? (int)$nightsRaw : 4;
                        if ($cinDate && $coutDate && $nightInt <= 0) {
                            $nightInt = max(1, (int) round((strtotime($coutDate) - strtotime($cinDate)) / 86400));
                        }
                        $calcInDate = $cinDate ?: date('Y-m-d');
                        $calcOutDate = $coutDate ?: date('Y-m-d', strtotime("{$calcInDate} +{$nightInt} days"));

                        $existsVenAlloc = HotelAllocation::where('supplier_id', $supplierId)
                            ->whereRaw('UPPER(TRIM(hotel_name_raw)) = ?', [strtoupper(trim($hotelRaw))])
                            ->whereDate('check_in', $calcInDate)
                            ->whereDate('check_out', $calcOutDate)
                            ->where('total_charge_sar', $chargeSar)
                            ->exists();
                        if ($existsVenAlloc) {
                            continue;
                        }

                        $alloc = HotelAllocation::create([
                            'group_id'                 => $group->id,
                            'supplier_id'              => $supplierId,
                            'hotel_name_raw'           => trim($hotelRaw),
                            'city'                     => $city,
                            'check_in'                 => $calcInDate,
                            'check_out'                => $calcOutDate,
                            'total_nights'             => $nightInt,
                            'allocated_pax'            => $group->total_pax,
                            'meals_plan'               => 'FB',
                            'reservation_hotel_status' => 'CONFIRMED',
                            'voucher_number'           => $vouchRaw ?: null,
                            'total_charge_sar'         => $chargeSar,
                            'remaining_due_sar'        => $chargeSar,
                            'remarks'                  => "Sheet {$sheetName} Row {$rNum}",
                        ]);

                        // Simpan kamar presisi sesuai kolom G, H, I, J
                        if ($dblQty > 0) {
                            HotelAllocationRoom::create([
                                'allocation_id' => $alloc->id,
                                'room_type'     => 'DOUBLE',
                                'quantity'      => $dblQty,
                                'nights'        => $nightInt,
                                'rate_sar'      => $pDbl,
                                'charge_sar'    => $dblQty * $nightInt * $pDbl,
                            ]);
                        }
                        if ($trplQty > 0) {
                            HotelAllocationRoom::create([
                                'allocation_id' => $alloc->id,
                                'room_type'     => 'TRIPLE',
                                'quantity'      => $trplQty,
                                'nights'        => $nightInt,
                                'rate_sar'      => $pTrpl,
                                'charge_sar'    => $trplQty * $nightInt * $pTrpl,
                            ]);
                        }
                        if ($quadQty > 0) {
                            HotelAllocationRoom::create([
                                'allocation_id' => $alloc->id,
                                'room_type'     => 'QUAD',
                                'quantity'      => $quadQty,
                                'nights'        => $nightInt,
                                'rate_sar'      => $pQuad,
                                'charge_sar'    => $quadQty * $nightInt * $pQuad,
                            ]);
                        }
                        if ($quintQty > 0) {
                            HotelAllocationRoom::create([
                                'allocation_id' => $alloc->id,
                                'room_type'     => 'QUINT',
                                'quantity'      => $quintQty,
                                'nights'        => $nightInt,
                                'rate_sar'      => $pQuint,
                                'charge_sar'    => $quintQty * $nightInt * $pQuint,
                            ]);
                        }

                        $totalVendorBookings++;
                    }

                    // 2. Ekstrak Pembayaran / Copy Payment (Kolom Y & Z)
                    $payDate = trim($r['Y'] ?? '');
                    $payAmount = trim($r['Z'] ?? '');
                    $payRef = trim($r['AA'] ?? '');

                    if (!empty($payAmount) && is_numeric($payAmount) && (float)$payAmount > 0) {
                        $dateVal = NativeXlsxParserService::excelDateToDate($payDate) ?: date('Y-m-d');
                        HotelVendorPayment::create([
                            'supplier_id'       => $supplierId,
                            'payment_date'      => $dateVal,
                            'payment_method'    => 'BANK_TRANSFER',
                            'amount_sar'        => (float)$payAmount,
                            'payment_reference' => $payRef ?: null,
                            'remarks'           => "Sheet {$sheetName} Row {$rNum}",
                        ]);
                        $totalPayments++;
                    }
                }
            }

            DB::commit();
            return [
                'status'                => true,
                'total_suppliers'       => $totalSuppliers,
                'total_vendor_bookings' => $totalVendorBookings,
                'total_payments'        => $totalPayments,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function parseRoomString(string $roomStr): array
    {
        $results = [];
        $parts = preg_split('/[,;\+\/]+/', $roomStr);

        foreach ($parts as $p) {
            $p = trim(strtoupper($p));
            if (empty($p)) continue;

            preg_match('/(\d+)\s*([A-Z]+)/', $p, $matches);
            if (!empty($matches)) {
                $qty = (int)$matches[1];
                $rawType = $matches[2];

                $type = 'QUAD';
                if (strpos($rawType, 'DBL') !== false || strpos($rawType, 'DOUBLE') !== false || $rawType === 'D') {
                    $type = 'DOUBLE';
                } elseif (strpos($rawType, 'TR') !== false || strpos($rawType, 'TRIPLE') !== false || $rawType === 'T') {
                    $type = 'TRIPLE';
                } elseif (strpos($rawType, 'QUAD') !== false || strpos($rawType, 'QUD') !== false || $rawType === 'Q') {
                    $type = 'QUAD';
                } elseif (strpos($rawType, 'QUINT') !== false || strpos($rawType, 'QNT') !== false || $rawType === 'QU') {
                    $type = 'QUINT';
                } elseif (strpos($rawType, 'BED') !== false) {
                    $type = 'BED';
                }

                $results[] = ['type' => $type, 'qty' => $qty];
            }
        }

        if (empty($results)) {
            $results[] = ['type' => 'QUAD', 'qty' => 1];
        }

        return $results;
    }

    /**
     * Import all 33 individual Broker Excel files from Email #301
     */
    public function import33BrokerFiles(string $brokersZipPath): array
    {
        $extractDir = storage_path('app/brokers');
        if (!is_dir($extractDir)) {
            mkdir($extractDir, 0755, true);
        }

        // Unzip brokers.zip
        $zip = new \ZipArchive();
        if ($zip->open($brokersZipPath) === true) {
            $zip->extractTo($extractDir);
            $zip->close();
        }

        $files = glob($extractDir . '/*.xlsx');
        $totalBookings = 0;
        $totalPayments = 0;
        $totalBrokers = 0;

        DB::beginTransaction();
        try {
            foreach ($files as $filePath) {
                $rawFileName = basename($filePath, '.xlsx');
                $brokerName = trim($rawFileName);
                $cleanCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '_', $brokerName), 0, 30));

                $supplier = HotelSupplier::firstOrCreate(
                    ['supplier_code' => $cleanCode],
                    ['name' => $brokerName, 'is_active' => true]
                );
                $totalBrokers++;

                $sheets = $this->parser->parseXlsx($filePath);
                foreach ($sheets as $sheetName => $rows) {
                    foreach ($rows as $rNum => $r) {
                        if ($rNum < 6) continue;

                        $grpRaw = trim($r['A'] ?? '');
                        $vouchRaw = trim($r['B'] ?? '');
                        $hotelRaw = trim($r['C'] ?? '');
                        $cinRaw = trim($r['D'] ?? '');
                        $coutRaw = trim($r['E'] ?? '');
                        $nightsRaw = trim($r['F'] ?? '');

                        $cinDate = NativeXlsxParserService::excelDateToDate($cinRaw);
                        $coutDate = NativeXlsxParserService::excelDateToDate($coutRaw);

                        $dblQty = (int) (is_numeric($r['G'] ?? null) ? $r['G'] : 0);
                        $trplQty = (int) (is_numeric($r['H'] ?? null) ? $r['H'] : 0);
                        $quadQty = (int) (is_numeric($r['I'] ?? null) ? $r['I'] : 0);
                        $quintQty = (int) (is_numeric($r['J'] ?? null) ? $r['J'] : 0);

                        $pDbl = (float) (is_numeric($r['K'] ?? null) ? $r['K'] : 0);
                        $pTrpl = (float) (is_numeric($r['L'] ?? null) ? $r['L'] : 0);
                        $pQuad = (float) (is_numeric($r['M'] ?? null) ? $r['M'] : 0);
                        $pQuint = (float) (is_numeric($r['N'] ?? null) ? $r['N'] : 0);

                        $chargeSar = (float) (is_numeric($r['S'] ?? null) ? $r['S'] : 0);
                        if ($chargeSar > 9999999.00) $chargeSar = 0;

                        if (!empty($hotelRaw) && !in_array(strtoupper($hotelRaw), ['0', '-', 'PRICE', 'CHARGE', 'REMARKS', 'TRPL', 'QUD', 'QNT', 'DBL']) && ($cinDate || $chargeSar > 0)) {
                            $groupName = !empty($grpRaw) && !is_numeric($grpRaw) && !HotelGroup::isLikelySyarikahName($grpRaw)
                                ? $grpRaw
                                : (!empty($vouchRaw) ? "Booking {$vouchRaw}" : "Ledger {$brokerName} #{$rNum}");
                            $paxTotal = ($dblQty * 2) + ($trplQty * 3) + ($quadQty * 4) + ($quintQty * 5);
                            $officeBrand = HotelGroup::detectOfficeBrand($groupName);
                            $sourceCat = $officeBrand ? 'KANTOR' : 'AGEN';

                            $group = HotelGroup::firstOrCreate(
                                ['group_code' => "BRK-{$cleanCode}-{$rNum}"],
                                [
                                    'group_name'      => substr($groupName, 0, 150),
                                    'source_category' => $sourceCat,
                                    'office_brand'    => $officeBrand,
                                    'departure_date'  => $cinDate,
                                    'total_pax'       => $paxTotal ?: 40,
                                    'season_type'     => 'umroh_reguler',
                                    'source_sheet'    => $brokerName,
                                    'record_origin'   => 'VENDOR_LEDGER',
                                ]
                            );

                            $city = (stripos($hotelRaw, 'MADINAH') !== false) ? 'MADINAH' : 'MAKKAH';
                            $nightInt = is_numeric($nightsRaw) ? (int)$nightsRaw : 4;
                            if ($cinDate && $coutDate && $nightInt <= 0) {
                                $nightInt = max(1, (int) round((strtotime($coutDate) - strtotime($cinDate)) / 86400));
                            }
                            $calcInDate = $cinDate ?: date('Y-m-d');
                            $calcOutDate = $coutDate ?: date('Y-m-d', strtotime("{$calcInDate} +{$nightInt} days"));

                            $existsBrkAlloc = HotelAllocation::where('supplier_id', $supplier->id)
                                ->whereRaw('UPPER(TRIM(hotel_name_raw)) = ?', [strtoupper(trim($hotelRaw))])
                                ->whereDate('check_in', $calcInDate)
                                ->whereDate('check_out', $calcOutDate)
                                ->where('total_charge_sar', $chargeSar)
                                ->exists();
                            if ($existsBrkAlloc) {
                                continue;
                            }

                            $alloc = HotelAllocation::create([
                                'group_id'                 => $group->id,
                                'supplier_id'              => $supplier->id,
                                'hotel_name_raw'           => trim($hotelRaw),
                                'city'                     => $city,
                                'check_in'                 => $calcInDate,
                                'check_out'                => $calcOutDate,
                                'total_nights'             => $nightInt,
                                'allocated_pax'            => $group->total_pax,
                                'meals_plan'               => 'FB',
                                'reservation_hotel_status' => 'CONFIRMED',
                                'voucher_number'           => $vouchRaw ?: null,
                                'total_charge_sar'         => $chargeSar,
                                'remaining_due_sar'        => $chargeSar,
                                'remarks'                  => "Broker: {$brokerName} Row: {$rNum}",
                            ]);

                            if ($dblQty > 0) {
                                HotelAllocationRoom::create([
                                    'allocation_id' => $alloc->id,
                                    'room_type'     => 'DOUBLE',
                                    'quantity'      => $dblQty,
                                    'nights'        => $nightInt,
                                    'rate_sar'      => $pDbl,
                                    'charge_sar'    => $dblQty * $nightInt * $pDbl,
                                ]);
                            }
                            if ($trplQty > 0) {
                                HotelAllocationRoom::create([
                                    'allocation_id' => $alloc->id,
                                    'room_type'     => 'TRIPLE',
                                    'quantity'      => $trplQty,
                                    'nights'        => $nightInt,
                                    'rate_sar'      => $pTrpl,
                                    'charge_sar'    => $trplQty * $nightInt * $pTrpl,
                                ]);
                            }
                            if ($quadQty > 0) {
                                HotelAllocationRoom::create([
                                    'allocation_id' => $alloc->id,
                                    'room_type'     => 'QUAD',
                                    'quantity'      => $quadQty,
                                    'nights'        => $nightInt,
                                    'rate_sar'      => $pQuad,
                                    'charge_sar'    => $quadQty * $nightInt * $pQuad,
                                ]);
                            }
                            if ($quintQty > 0) {
                                HotelAllocationRoom::create([
                                    'allocation_id' => $alloc->id,
                                    'room_type'     => 'QUINT',
                                    'quantity'      => $quintQty,
                                    'nights'        => $nightInt,
                                    'rate_sar'      => $pQuint,
                                    'charge_sar'    => $quintQty * $nightInt * $pQuint,
                                ]);
                            }

                            $totalBookings++;
                        }

                        $payDate = trim($r['Y'] ?? '');
                        $payAmount = trim($r['Z'] ?? '');
                        $payRef = trim($r['AA'] ?? '');

                        if (!empty($payAmount) && is_numeric($payAmount) && (float)$payAmount > 0) {
                            $dateVal = NativeXlsxParserService::excelDateToDate($payDate) ?: date('Y-m-d');
                            HotelVendorPayment::create([
                                'supplier_id'       => $supplier->id,
                                'payment_date'      => $dateVal,
                                'payment_method'    => 'BANK_TRANSFER',
                                'amount_sar'        => (float)$payAmount,
                                'payment_reference' => $payRef ?: null,
                                'remarks'           => "Broker {$brokerName} Row {$rNum}",
                            ]);
                            $totalPayments++;
                        }
                    }
                }
            }

            DB::commit();
            return [
                'status'         => true,
                'total_brokers'  => $totalBrokers,
                'total_bookings' => $totalBookings,
                'total_payments' => $totalPayments,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
