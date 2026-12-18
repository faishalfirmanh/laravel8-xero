<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Services\Hotel\HotelReportService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class HotelReportController extends Controller
{
    use ApiResponse;

    protected $reportService;

    public function __construct(HotelReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Daily WhatsApp Broadcast Report Generator
     * Matching Email #293 format
     */
    public function dailyWhatsApp(Request $request)
    {
        $date = $request->get('date', now('Asia/Jakarta')->format('Y-m-d'));
        $city = $request->get('city'); // MADINAH or MAKKAH
        $source = $request->get('source', 'KANTOR'); // KANTOR, AGENT/AGEN, or BELI_HOTEL

        if ($request->boolean('split_city') && empty($city)) {
            $split = $this->reportService->generateSplitDailyWhatsAppReport($date, (string) $source);
            return $this->success([
                'date'       => $date,
                'city'       => null,
                'source'     => strtoupper((string) $source),
                'split_city' => true,
                'madinah'    => $split['madinah'],
                'makkah'     => $split['makkah'],
                'report'     => $split['madinah']['report'] . "\n\n" . $split['makkah']['report'],
                'total_groups'      => ($split['madinah']['total_groups'] ?? 0) + ($split['makkah']['total_groups'] ?? 0),
                'total_allocations' => ($split['madinah']['total_allocations'] ?? 0) + ($split['makkah']['total_allocations'] ?? 0),
            ], 'Laporan WhatsApp harian terpisah (Madinah & Makkah) berhasil dihasilkan');
        }

        $res = $this->reportService->generateDailyWhatsAppReportWithMeta($date, $city, $source);

        return $this->success([
            'date'              => $date,
            'city'              => $city,
            'source'            => $source,
            'header'            => $res['header'] ?? null,
            'report'            => $res['report'],
            'groups_meta'       => $res['groups_meta'],
            'total_groups'      => $res['total_groups'],
            'total_allocations' => $res['total_allocations'],
        ], 'Laporan WhatsApp harian berhasil dihasilkan');
    }

    /**
     * Occupancy Matrix Calendar
     */
    public function occupancyMatrix(Request $request)
    {
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate = $request->get('end_date', date('Y-m-t'));
        $city = $request->get('city');

        $data = $this->reportService->getOccupancyMatrix($startDate, $endDate, $city);
        return $this->success($data, 'Data matriks okupansi hotel berhasil diambil');
    }

    /**
     * Vendor summary
     */
    public function vendorSummary(Request $request)
    {
        $supplierId = $request->get('supplier_id');
        $data = $this->reportService->getVendorFinancialRecap($supplierId ? (int)$supplierId : null);
        return $this->success($data, 'Ringkasan finansial vendor hotel berhasil diambil');
    }
}
