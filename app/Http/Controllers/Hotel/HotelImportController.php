<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Services\Hotel\HotelExcelImportService;
use App\Models\Hotel\HotelGroup;
use App\Models\Hotel\HotelSupplier;
use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelRoomPassenger;
use App\Models\Hotel\HotelVendorPayment;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Exception;

class HotelImportController extends Controller
{
    use ApiResponse;

    protected $importService;

    public function __construct(HotelExcelImportService $importService)
    {
        $this->importService = $importService;
    }

    /**
     * Import Master Rooming & Allocation Excel
     */
    public function importSchedule(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:51200', // max 50MB
        ]);

        if ($validator->fails()) {
            return $this->error('Berkas tidak valid', 422, $validator->errors());
        }

        try {
            $path = $request->file('file')->getRealPath();
            $result = $this->importService->importScheduleExcel($path);
            return $this->success($result, 'Berhasil mengimpor alokasi hotel dari Excel');
        } catch (Exception $e) {
            return $this->error('Gagal mengimpor berkas: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Import Vendor Ledgers Excel
     */
    public function importFinance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:51200',
        ]);

        if ($validator->fails()) {
            return $this->error('Berkas tidak valid', 422, $validator->errors());
        }

        try {
            $path = $request->file('file')->getRealPath();
            $result = $this->importService->importFinanceExcel($path);
            return $this->success($result, 'Berhasil mengimpor keuangan vendor hotel dari Excel');
        } catch (Exception $e) {
            return $this->error('Gagal mengimpor berkas: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Universal Segment Importer (CSV / JSON data across all menu segments)
     */
    public function importSegment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'segment' => 'required|in:groups,allocations,rooming,payments,rate_offers,extra_ziarah',
            'data'    => 'required|array',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi segmen import gagal', 422, $validator->errors());
        }

        $segment = $request->segment;
        $items = $request->data;
        $count = 0;

        DB::beginTransaction();
        try {
            foreach ($items as $row) {
                switch ($segment) {
                    case 'groups':
                        HotelGroup::updateOrCreate(
                            ['group_code' => $row['group_code']],
                            $row
                        );
                        $count++;
                        break;

                    case 'allocations':
                        HotelAllocation::create($row);
                        $count++;
                        break;

                    case 'rooming':
                        HotelRoomPassenger::create($row);
                        $count++;
                        break;

                    case 'payments':
                        HotelVendorPayment::create($row);
                        $count++;
                        break;
                }
            }
            DB::commit();
            return $this->success(['imported_count' => $count], "Berhasil mengimpor {$count} data pada segmen {$segment}");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->error("Gagal mengimpor segmen {$segment}: " . $e->getMessage(), 500);
        }
    }
}
