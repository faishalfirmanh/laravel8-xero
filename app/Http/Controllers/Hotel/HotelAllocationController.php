<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelAllocationRoom;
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
        if ($request->filled('reservation_bus_status')) {
            $query->where('reservation_bus_status', strtoupper($request->reservation_bus_status));
        }

        $perPage = $request->get('per_page', 25);
        $data = $query->orderBy('check_in', 'desc')->paginate($perPage);

        return $this->success($data, 'Daftar alokasi reservasi hotel berhasil diambil');
    }

    public function store(Request $request)
    {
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
            'reservation_hotel_status'    => 'nullable|in:PENDING,CONFIRMED,CHECKED_IN,CHECKED_OUT,CANCELLED',
            'reservation_catering_status' => 'nullable|in:NONE,ORDERED,CONFIRMED,DELIVERED',
            'reservation_bus_status'      => 'nullable|in:NONE,ORDERED,CONFIRMED,ASSIGNED',
            'total_charge_sar'            => 'nullable|numeric|min:0',
            'voucher_number'              => 'nullable|string|max:100',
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

            $allocation = HotelAllocation::create($data);

            if (!empty($rooms)) {
                $chargeTotal = 0;
                foreach ($rooms as $r) {
                    $nights = $allocation->total_nights ?: 1;
                    $rate = $r['rate_sar'] ?? 0;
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

            DB::commit();
            return $this->success($allocation->load('rooms'), 'Alokasi hotel berhasil disimpan', 201);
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

        $allocation->update($request->all());
        return $this->success($allocation, 'Alokasi hotel berhasil diperbarui');
    }

    public function destroy($id)
    {
        $allocation = HotelAllocation::find($id);
        if (!$allocation) {
            return $this->error('Alokasi tidak ditemukan', 404);
        }
        $allocation->delete();
        return $this->success(null, 'Alokasi hotel berhasil dihapus');
    }
}
