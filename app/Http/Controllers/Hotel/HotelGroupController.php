<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\Hotel\HotelGroup;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HotelGroupController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = HotelGroup::with(['allocations.rooms', 'allocations.supplier', 'extraZiarahs']);

        if ($request->filled('source_category')) {
            $query->where('source_category', strtoupper($request->source_category));
        }
        if ($request->filled('season_type')) {
            $query->where('season_type', $request->season_type);
        }
        if ($request->filled('departure_date')) {
            $query->whereDate('departure_date', $request->departure_date);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('group_code', 'like', "%{$s}%")
                  ->orWhere('group_name', 'like', "%{$s}%")
                  ->orWhere('guide_name', 'like', "%{$s}%");
            });
        }

        $perPage = $request->get('per_page', 20);
        $data = $query->orderBy('departure_date', 'desc')->paginate($perPage);

        return $this->success($data, 'Daftar grup keberangkatan hotel berhasil diambil');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'group_code'      => 'required|string|max:100',
            'group_name'      => 'required|string|max:150',
            'source_category' => 'nullable|in:KANTOR,AGEN',
            'departure_date'  => 'nullable|date',
            'total_pax'       => 'nullable|integer|min:0',
            'duration_days'   => 'nullable|string|max:30',
            'flight_route'    => 'nullable|string|max:150',
            'guide_name'      => 'nullable|string|max:100',
            'season_type'     => 'nullable|in:umroh_reguler,rihlah,haji,ramadhan',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal', 422, $validator->errors());
        }

        $group = HotelGroup::create($validator->validated());
        return $this->success($group, 'Grup hotel berhasil disimpan', 201);
    }

    public function show($id)
    {
        $group = HotelGroup::with(['allocations.rooms', 'allocations.supplier', 'extraZiarahs'])->find($id);
        if (!$group) {
            return $this->error('Grup tidak ditemukan', 404);
        }
        return $this->success($group, 'Detail grup berhasil diambil');
    }

    public function update(Request $request, $id)
    {
        $group = HotelGroup::find($id);
        if (!$group) {
            return $this->error('Grup tidak ditemukan', 404);
        }

        $group->update($request->all());
        return $this->success($group, 'Grup berhasil diperbarui');
    }

    public function destroy($id)
    {
        $group = HotelGroup::find($id);
        if (!$group) {
            return $this->error('Grup tidak ditemukan', 404);
        }
        $group->delete();
        return $this->success(null, 'Grup berhasil dihapus');
    }
}
