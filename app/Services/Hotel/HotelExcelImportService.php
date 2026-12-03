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

    public function __construct(NativeXlsxParserService $parser)
    {
        $this->parser = $parser;
    }

    /**
     * Import Schedule & Allocation Excel (DOC-20261203-WA0007.xlsx)
     */
    public function importScheduleExcel(string $filePath): array
    {
        $sheets = $this->parser->parseXlsx($filePath);
        $totalGroups = 0;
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
                $rowNumbers = array_keys($rows);
                sort($rowNumbers);

                foreach ($rowNumbers as $rNum) {
                    if ($rNum <= $headerRowIdx) continue;
                    $r = $rows[$rNum];

                    $keb = trim($r['A'] ?? '');
                    $groupName = trim($r['B'] ?? '');
                    $pax = trim($r['C'] ?? '');
                    $day = trim($r['D'] ?? '');
                    $rute = trim($r['E'] ?? '');
                    $cityOrHotel = trim($r['F'] ?? '');
                    $hotelDetail = trim($r['G'] ?? '');
                    $night = trim($r['H'] ?? '');
                    $checkIn = trim($r['I'] ?? '');
                    $checkOut = trim($r['J'] ?? '');
                    $roomStr = trim($r['K'] ?? '');
                    $ket = trim($r['L'] ?? '');
                    $programCost = trim($r['M'] ?? '');

                    if (!empty($keb) || (!empty($groupName) && is_numeric($pax))) {
                        $depDate = NativeXlsxParserService::excelDateToDate($keb);
                        $paxInt = is_numeric($pax) ? (int)$pax : 0;
                        $groupCode = $groupName ?: ('GRP-' . ($depDate ?: date('Ymd')) . '-' . $rNum);

                        $currentGroup = HotelGroup::firstOrCreate(
                            ['group_code' => $groupCode, 'source_sheet' => $sheetName],
                            [
                                'group_name'      => $groupName ?: 'Rombongan ' . $groupCode,
                                'source_category' => 'AGEN',
                                'departure_date'  => $depDate,
                                'total_pax'       => $paxInt,
                                'duration_days'   => $day ?: null,
                                'flight_route'    => $rute ?: null,
                                'season_type'     => $seasonType,
                            ]
                        );
                        $totalGroups++;
                    }

                    if ($currentGroup && (!empty($cityOrHotel) || !empty($hotelDetail) || !empty($checkIn))) {
                        $city = (stripos($cityOrHotel, 'MADINAH') !== false) ? 'MADINAH' :
                               ((stripos($cityOrHotel, 'MAKKAH') !== false) ? 'MAKKAH' :
                               ((stripos($hotelDetail, 'MADINAH') !== false) ? 'MADINAH' : 'MAKKAH'));

                        $hotelName = $hotelDetail ?: $cityOrHotel;
                        if (empty($hotelName) || in_array(strtoupper($hotelName), ['MADINAH', 'MAKKAH'])) {
                            $hotelName = $cityOrHotel ?: 'Hotel ' . $city;
                        }

                        $inDate = NativeXlsxParserService::excelDateToDate($checkIn);
                        $outDate = NativeXlsxParserService::excelDateToDate($checkOut);
                        $nightInt = is_numeric($night) ? (int)$night : 0;
                        $costSar = is_numeric($programCost) ? (float)$programCost : 0.00;
                        if ($costSar > 9999999.00) {
                            // Large number is a booking code / phone number, not SAR cost
                            $costSar = 0.00;
                        }

                        $supplierId = null;
                        if (!empty($ket)) {
                            $supCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $ket), 0, 20));
                            if ($supCode) {
                                $supplier = HotelSupplier::firstOrCreate(
                                    ['supplier_code' => $supCode],
                                    ['name' => $ket]
                                );
                                $supplierId = $supplier->id;
                            }
                        }

                        $allocation = HotelAllocation::create([
                            'group_id'                 => $currentGroup->id,
                            'supplier_id'              => $supplierId,
                            'hotel_name_raw'           => $hotelName,
                            'city'                     => $city,
                            'check_in'                 => $inDate ?: ($currentGroup->departure_date ?: date('Y-m-d')),
                            'check_out'                => $outDate ?: ($inDate ?: date('Y-m-d')),
                            'total_nights'             => $nightInt,
                            'allocated_pax'            => $currentGroup->total_pax,
                            'meals_plan'               => 'FB',
                            'reservation_hotel_status' => 'CONFIRMED',
                            'voucher_number'           => $ket ?: null,
                            'total_charge_sar'         => $costSar,
                            'remaining_due_sar'        => $costSar,
                            'is_extension'             => $isExtend,
                            'remarks'                  => "Sheet: {$sheetName} Row: {$rNum}",
                        ]);
                        $totalAllocations++;

                        if (!empty($roomStr)) {
                            $parsedRooms = $this->parseRoomString($roomStr);
                            foreach ($parsedRooms as $pr) {
                                HotelAllocationRoom::create([
                                    'allocation_id' => $allocation->id,
                                    'room_type'     => $pr['type'],
                                    'quantity'      => $pr['qty'],
                                    'nights'        => $nightInt ?: 1,
                                    'notes'         => $roomStr,
                                ]);
                                $totalRooms++;
                            }
                        }
                    }
                }
            }

            DB::commit();
            return [
                'status'            => true,
                'total_groups'      => $totalGroups,
                'total_allocations' => $totalAllocations,
                'total_rooms'       => $totalRooms,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Import Vendor Ledgers Excel (KEUANGAN HOTEL 1448H.xlsx)
     */
    public function importFinanceExcel(string $filePath): array
    {
        $sheets = $this->parser->parseXlsx($filePath);
        $totalPayments = 0;
        $totalSuppliers = 0;

        DB::beginTransaction();
        try {
            foreach ($sheets as $sheetName => $rows) {
                if (in_array(strtoupper(trim($sheetName)), ['TOTAL PAYMENT', 'PENAWARAN HARGA HOTEL', 'JADWAL GUIDE', 'HAJI MUJAMALAH', 'SHEET1', 'SHEET2'])) {
                    continue;
                }

                $supCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $sheetName), 0, 20));
                if (!$supCode) continue;

                $supplier = HotelSupplier::firstOrCreate(
                    ['supplier_code' => $supCode],
                    ['name' => trim($sheetName)]
                );
                $totalSuppliers++;

                foreach ($rows as $rNum => $r) {
                    if ($rNum < 6) continue;

                    // Payment columns: Y (Date), Z (Amount SAR), AA (Ref/Inv)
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
                            'remarks'           => "Imported from Sheet {$sheetName} Row {$rNum}",
                        ]);
                        $totalPayments++;
                    }
                }
            }

            DB::commit();
            return [
                'status'          => true,
                'total_suppliers' => $totalSuppliers,
                'total_payments'  => $totalPayments,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Parse room string into structured array
     * e.g. "4 QUAD, 1 QUINT, 2 DBL, 1 TRIPLE"
     */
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
                } elseif (strpos($rawType, 'QUINT') !== false || strpos($rawType, 'QNT') !== false || strpos($rawType, 'QU') !== false) {
                    $type = 'QUINT';
                } elseif (strpos($rawType, 'QUAD') !== false || strpos($rawType, 'QUD') !== false || $rawType === 'Q') {
                    $type = 'QUAD';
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
}
