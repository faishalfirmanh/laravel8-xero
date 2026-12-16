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
        $date = $request->get('date', date('Y-m-d'));
        $city = $request->get('city'); // MADINAH or MAKKAH
        $source = $request->get('source'); // KANTOR or AGEN

        $res = $this->reportService->generateDailyWhatsAppReportWithMeta($date, $city, $source);

        return $this->success([
            'date'              => $date,
            'city'              => $city,
            'source'            => $source,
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
