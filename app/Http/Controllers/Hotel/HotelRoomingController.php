<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\Hotel\HotelRoomPassenger;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HotelRoomingController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = HotelRoomPassenger::with('allocation.group');

        if ($request->filled('allocation_id')) {
            $query->where('allocation_id', $request->allocation_id);
        }
        if ($request->filled('room_number')) {
            $query->where('room_number', 'like', "%{$request->room_number}%");
        }

        $data = $query->paginate($request->get('per_page', 50));
        return $this->success($data, 'Daftar nomor kamar dan jamaah berhasil diambil');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'allocation_id'   => 'required|exists:hotel_allocations,id',
            'room_number'     => 'required|string|max:50',
            'room_type'       => 'nullable|in:DOUBLE,TRIPLE,QUAD,QUINT,BED,ROOM_ONLY',
            'bed_capacity'    => 'nullable|integer|min:1',
            'actual_pax'      => 'nullable|integer|min:0',
            'passenger_names' => 'nullable|string',
            'notes'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal', 422, $validator->errors());
        }

        $room = HotelRoomPassenger::create($validator->validated());
        return $this->success($room, 'Data kamar jamaah berhasil disimpan', 201);
    }

    public function update(Request $request, $id)
    {
        $room = HotelRoomPassenger::find($id);
        if (!$room) {
            return $this->error('Data kamar tidak ditemukan', 404);
        }
        $room->update($request->all());
        return $this->success($room, 'Data kamar berhasil diperbarui');
    }

    public function destroy($id)
    {
        $room = HotelRoomPassenger::find($id);
        if (!$room) {
            return $this->error('Data kamar tidak ditemukan', 404);
        }
        $room->delete();
        return $this->success(null, 'Data kamar berhasil dihapus');
    }
}
