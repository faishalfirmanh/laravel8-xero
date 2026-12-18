<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelAllocationRoom;
use App\Models\Hotel\HotelGroup;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HotelAllocationController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = HotelAllocation::with(['group', 'supplier', 'rooms', 'roomPassengers']);

        if ($request->boolean('operational_only')) {
            $query->whereHas('group', function ($gq) {
                $gq->whereIn('record_origin', ['SCHEDULE', 'MANUAL'])
                   ->where('group_code', 'not like', 'VEN-GRP-%')
                   ->where('group_code', 'not like', 'BRK-%');
            });
        }

        if ($request->filled('source_category')) {
            $src = strtoupper(trim((string) $request->source_category));
            if ($src === 'AGENT') $src = 'AGEN';
            $query->whereHas('group', function ($gq) use ($src) {
                if ($src === 'BELI_HOTEL') {
                    $gq->where('source_category', 'BELI_HOTEL');
                } elseif ($src === 'KANTOR') {
                    $gq->where('source_category', '!=', 'BELI_HOTEL')
                       ->where(function ($kq) {
                           $kq->where('source_category', 'KANTOR')->orWhereNotNull('office_brand');
                       });
                } elseif ($src === 'AGEN') {
                    $gq->where('source_category', 'AGEN')->whereNull('office_brand');
                } else {
                    $gq->where('source_category', $src);
                }
            });
        } elseif ($request->boolean('operational_only') && !$request->boolean('include_beli_hotel')) {
            $query->whereHas('group', function ($gq) {
                $gq->where('source_category', '!=', 'BELI_HOTEL');
            });
        }

        // Filter Penanda Otomatis Check-In & Check-Out Hari Ini / Besok (Email #359)
        $scheduleAlert = strtolower(trim((string) $request->get('schedule_alert', '')));
        if ($scheduleAlert !== '') {
            $todayWib = now('Asia/Jakarta')->format('Y-m-d');
            $tomorrowWib = now('Asia/Jakarta')->addDay()->format('Y-m-d');
            $query->where('reservation_hotel_status', '!=', 'CANCELLED');
            if ($scheduleAlert === 'checkin_today') {
                $query->whereDate('check_in', $todayWib);
            } elseif ($scheduleAlert === 'checkin_tomorrow') {
                $query->whereDate('check_in', $tomorrowWib);
            } elseif ($scheduleAlert === 'checkout_today') {
                $query->whereDate('check_out', $todayWib);
            } elseif ($scheduleAlert === 'checkout_tomorrow') {
                $query->whereDate('check_out', $tomorrowWib);
            } elseif ($scheduleAlert === 'any_alert') {
                $query->where(function ($aq) use ($todayWib, $tomorrowWib) {
                    $aq->whereIn(DB::raw('DATE(check_in)'), [$todayWib, $tomorrowWib])
                       ->orWhereIn(DB::raw('DATE(check_out)'), [$todayWib, $tomorrowWib]);
                });
            }
        }

        // 1. Live Keyword Search across Hotel, Voucher, Guide, and Group Name
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('hotel_name_raw', 'like', "%{$s}%")
                  ->orWhere('voucher_number', 'like', "%{$s}%")
                  ->orWhere('guide_name', 'like', "%{$s}%")
                  ->orWhereHas('group', function ($gq) use ($s) {
                      $gq->where('group_name', 'like', "%{$s}%")
                         ->orWhere('group_code', 'like', "%{$s}%");
                  });
            });
        }

        if ($scheduleAlert === '' && $request->filled('departure_month') && preg_match('/^\d{4}-\d{2}$/', $request->departure_month)) {
            $startMonth = $request->departure_month . '-01';
            $endMonth = date('Y-m-t', strtotime($startMonth));
            $query->whereHas('group', function ($gq) use ($startMonth, $endMonth) {
                $gq->whereBetween('departure_date', [$startMonth, $endMonth]);
            });
        }

        if ($request->filled('city')) {
            $query->where('city', strtoupper($request->city));
        }
        if ($request->filled('check_in')) {
            $query->whereDate('check_in', $request->check_in);
        }
        if ($request->filled('group_id')) {
            $query->where('group_id', $request->group_id);
        }
        if ($request->filled('meals_plan')) {
            $query->where('meals_plan', strtoupper($request->meals_plan));
        }
        if ($request->filled('reservation_hotel_status')) {
            $query->where('reservation_hotel_status', strtoupper($request->reservation_hotel_status));
        }
        if ($request->filled('reservation_catering_status')) {
            $query->where('reservation_catering_status', strtoupper($request->reservation_catering_status));
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('reservation_bus_status')) {
            $query->where('reservation_bus_status', strtoupper($request->reservation_bus_status));
        }

        $sortDir = strtolower((string) $request->get('sort_dir', $request->filled('departure_month') ? 'asc' : 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->get('per_page', 25);
        $data = $query->orderBy('check_in', $sortDir)->orderBy('id', 'asc')->paginate($perPage);

        return $this->success($data, 'Daftar alokasi reservasi hotel berhasil diambil');
    }

    public function store(Request $request)
    {
        // Support creating a new group on the fly if group_id is not given
        $groupId = $request->group_id;
        if (empty($groupId) && $request->filled('group_name')) {
            $rawName = trim((string) $request->group_name);
            if (HotelGroup::isLikelySyarikahName($rawName)) {
                return $this->error('Nama grup keberangkatan tidak boleh menggunakan nama syarikah/vendor!', 422);
            }
            $brand = HotelGroup::detectOfficeBrand($rawName);
            $srcCat = HotelGroup::detectSourceCategory($rawName, $request->get('source_category'));
            $depDate = $request->get('departure_date') ?: $request->check_in;
            $grp = HotelGroup::firstOrCreate(
                ['group_code' => 'MAN-' . ($depDate ?: date('Ymd')) . '-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rawName), 0, 20))],
                [
                    'group_name'      => $rawName,
                    'source_category' => $srcCat,
                    'office_brand'    => $brand,
                    'departure_date'  => $depDate,
                    'total_pax'       => (int) $request->get('allocated_pax', 0),
                    'duration_days'   => $request->get('duration_days', null),
                    'flight_route'    => $request->get('flight_route', null),
                    'program_order'   => $request->get('program_order', 'MADINAH_FIRST'),
                    'guide_name'      => $request->get('guide_name', null),
                    'record_origin'   => 'MANUAL',
                ]
            );
            $groupId = $grp->id;
            $request->merge(['group_id' => $groupId]);
        }

        $validator = Validator::make($request->all(), [
            'group_id'                    => 'required|exists:hotel_groups,id',
            'supplier_id'                 => 'nullable|exists:hotel_suppliers,id',
            'hotel_name_raw'              => 'required|string|max:150',
            'city'                        => 'required|in:MADINAH,MAKKAH,JEDDAH,TRANSIT',
            'check_in'                    => 'required|date',
            'check_out'                   => 'required|date|after_or_equal:check_in',
            'total_nights'                => 'nullable|integer|min:0',
            'allocated_pax'               => 'nullable|integer|min:0',
            'meals_plan'                  => 'nullable|in:FB,BB,RO',
            'reservation_hotel_status'    => 'nullable|in:PENDING,CONFIRMED,CHECKED_IN,CHECKED_OUT,AMEND,CANCELLED',
            'reservation_catering_status' => 'nullable|in:NONE,ORDERED,CONFIRMED,DELIVERED',
            'reservation_bus_status'      => 'nullable|in:NONE,ORDERED,CONFIRMED,ASSIGNED',
            'total_charge_sar'            => 'nullable|numeric|min:0',
            'voucher_number'              => 'nullable|string|max:100',
            'guide_name'                  => 'nullable|string|max:100',
            'catering_vendor'             => 'nullable|string|max:150',
            'bus_vendor_info'             => 'nullable|string|max:150',
            'rooms'                       => 'nullable|array',
            'rooms.*.room_type'           => 'required_with:rooms|in:DOUBLE,TRIPLE,QUAD,QUINT,BED,ROOM_ONLY',
            'rooms.*.quantity'            => 'required_with:rooms|integer|min:1',
            'rooms.*.rate_sar'            => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal', 422, $validator->errors());
        }

        DB::beginTransaction();
        try {
            $data = $validator->validated();
            $rooms = $data['rooms'] ?? [];
            unset($data['rooms']);

            if (empty($data['total_nights'])) {
                $in = strtotime($data['check_in']);
                $out = strtotime($data['check_out']);
                $data['total_nights'] = max(0, round(($out - $in) / 86400));
            }

            if (!isset($data['remaining_due_sar']) && isset($data['total_charge_sar'])) {
                $data['remaining_due_sar'] = $data['total_charge_sar'];
            }

            $allocation = HotelAllocation::create($data);

            if (!empty($rooms)) {
                $chargeTotal = 0;
                foreach ($rooms as $r) {
                    $nights = $allocation->total_nights ?: 1;
                    $rate = (float) ($r['rate_sar'] ?? 0);
                    $charge = $r['quantity'] * $nights * $rate;
                    $chargeTotal += $charge;

                    HotelAllocationRoom::create([
                        'allocation_id' => $allocation->id,
                        'room_type'     => $r['room_type'],
                        'quantity'      => $r['quantity'],
                        'nights'        => $nights,
                        'rate_sar'      => $rate,
                        'charge_sar'    => $charge,
                    ]);
                }
                if ($chargeTotal > 0 && empty($data['total_charge_sar'])) {
                    $allocation->update([
                        'total_charge_sar'  => $chargeTotal,
                        'remaining_due_sar' => $chargeTotal,
                    ]);
                }
            }

            // Catat Audit Trail
            try {
                \App\Models\LogHistory::create([
                    'created_by' => auth()->id() ?: 1,
                    'user_id'    => auth()->id() ?: 1,
                    'ip_address' => $request->ip() ?: '127.0.0.1',
                    'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                    'action'     => "TAMBAH ALOKASI HOTEL #{$allocation->id} ({$allocation->hotel_name_raw}, {$allocation->city}, In: {$allocation->check_in}, Status: {$allocation->reservation_hotel_status})",
                ]);
            } catch (\Throwable $t) {}

            DB::commit();
            return $this->success($allocation->load(['group', 'supplier', 'rooms']), 'Alokasi hotel berhasil disimpan', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Gagal menyimpan alokasi: ' . $e->getMessage(), 500);
        }
    }

    public function show($id)
    {
        $allocation = HotelAllocation::with(['group', 'supplier', 'rooms', 'roomPassengers', 'payments'])->find($id);
        if (!$allocation) {
            return $this->error('Alokasi hotel tidak ditemukan', 404);
        }
        return $this->success($allocation, 'Detail alokasi hotel berhasil diambil');
    }

    public function update(Request $request, $id)
    {
        $allocation = HotelAllocation::find($id);
        if (!$allocation) {
            return $this->error('Alokasi tidak ditemukan', 404);
        }

        $data = $request->all();

        // Auto recalculate nights if dates are updated
        if (isset($data['check_in']) && isset($data['check_out'])) {
            $in = strtotime($data['check_in']);
            $out = strtotime($data['check_out']);
            $data['total_nights'] = max(0, round(($out - $in) / 86400));
        }

        $oldStatus = $allocation->reservation_hotel_status;
        $allocation->update($data);

        // Catat Audit Trail
        try {
            $changedDesc = [];
            if (isset($data['reservation_hotel_status'])) $changedDesc[] = "Status: {$oldStatus} -> {$data['reservation_hotel_status']}";
            if (isset($data['meals_plan'])) $changedDesc[] = "Meals: {$data['meals_plan']}";
            if (isset($data['check_in'])) $changedDesc[] = "In: {$data['check_in']}";
            if (isset($data['check_out'])) $changedDesc[] = "Out: {$data['check_out']}";
            $descStr = !empty($changedDesc) ? implode(', ', $changedDesc) : 'Update data alokasi';

            \App\Models\LogHistory::create([
                'created_by' => auth()->id() ?: 1,
                'user_id'    => auth()->id() ?: 1,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                'action'     => "UPDATE ALOKASI HOTEL #{$id} ({$allocation->hotel_name_raw}) - {$descStr}",
            ]);
        } catch (\Throwable $t) {}

        return $this->success($allocation->load(['group', 'rooms', 'supplier']), 'Alokasi hotel berhasil diperbarui');
    }

    public function destroy(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:3',
        ], [
            'reason.required' => 'Alasan penghapusan wajib dicantumkan!',
            'reason.min'      => 'Alasan penghapusan minimal 3 karakter!',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first('reason'), 422, $validator->errors());
        }

        $allocation = HotelAllocation::with('group')->find($id);
        if (!$allocation) {
            return $this->error('Alokasi tidak ditemukan', 404);
        }

        $reason = trim($request->reason);
        $grpName = $allocation->group ? $allocation->group->group_name : "Grup #{$allocation->group_id}";
        $userId = auth()->id() ?: 1;

        // Catat Audit Trail ke log_histories
        try {
            \App\Models\LogHistory::create([
                'created_by' => $userId,
                'user_id'    => $userId,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                'action'     => "DELETE ALOKASI HOTEL #{$id} ({$allocation->hotel_name_raw}, Kota: {$allocation->city}, Grup: {$grpName}) - ALASAN: {$reason}",
            ]);
        } catch (\Throwable $t) {
            \Illuminate\Support\Facades\Log::warning("Gagal menulis log_histories: " . $t->getMessage());
        }

        $allocation->delete();
        return $this->success(null, 'Alokasi hotel berhasil dihapus');
    }
}
