<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\Hotel\HotelExtraZiarah;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HotelExtraZiarahController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = HotelExtraZiarah::with('group');

        if ($request->filled('group_id')) {
            $query->where('group_id', $request->group_id);
        }
        if ($request->filled('source_category')) {
            $query->where('source_category', strtoupper($request->source_category));
        }
        if ($request->filled('ziarah_date')) {
            $query->whereDate('ziarah_date', $request->ziarah_date);
        }

        $data = $query->orderBy('ziarah_date', 'desc')->paginate($request->get('per_page', 25));
        return $this->success($data, 'Daftar ziaroh tambahan berhasil diambil');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'group_id'             => 'required|exists:hotel_groups,id',
            'source_category'      => 'nullable|in:KANTOR,AGEN',
            'destination_name'     => 'required|string|max:150',
            'ziarah_date'          => 'required|date',
            'pax_count'            => 'nullable|integer|min:0',
            'bus_vendor_or_driver' => 'nullable|string|max:150',
            'guide_name'           => 'nullable|string|max:100',
            'cost_sar'             => 'nullable|numeric|min:0',
            'charge_to_jamaah_sar' => 'nullable|numeric|min:0',
            'status'               => 'nullable|in:PLANNED,CONFIRMED,COMPLETED,CANCELLED',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal', 422, $validator->errors());
        }

        $ziarah = HotelExtraZiarah::create($validator->validated());
        return $this->success($ziarah, 'Data ziaroh tambahan berhasil disimpan', 201);
    }

    public function update(Request $request, $id)
    {
        $ziarah = HotelExtraZiarah::find($id);
        if (!$ziarah) {
            return $this->error('Data ziaroh tambahan tidak ditemukan', 404);
        }
        $ziarah->update($request->all());
        return $this->success($ziarah, 'Data ziaroh tambahan berhasil diperbarui');
    }

    public function destroy($id)
    {
        $ziarah = HotelExtraZiarah::find($id);
        if (!$ziarah) {
            return $this->error('Data ziaroh tambahan tidak ditemukan', 404);
        }
        $ziarah->delete();
        return $this->success(null, 'Data ziaroh tambahan berhasil dihapus');
    }
}
