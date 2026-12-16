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

class HotelGroupController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = HotelGroup::with(['allocations.rooms', 'allocations.supplier', 'extraZiarahs']);

        if (!$request->boolean('include_vendor_ledger')) {
            $query->whereIn('record_origin', ['SCHEDULE', 'MANUAL']);
        }
        if ($request->filled('source_category')) {
            $src = strtoupper($request->source_category);
            if ($src === 'KANTOR') {
                $query->where(function ($q) {
                    $q->where('source_category', 'KANTOR')->orWhereNotNull('office_brand');
                });
            } else {
                $query->where('source_category', $src);
            }
        }
        if ($request->filled('office_brand')) $query->where('office_brand', strtoupper($request->office_brand));
        if ($request->filled('season_type')) $query->where('season_type', $request->season_type);
        if ($request->filled('departure_date')) $query->whereDate('departure_date', $request->departure_date);
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('group_code', 'like', "%{$s}%")
                  ->orWhere('group_name', 'like', "%{$s}%")
                  ->orWhere('guide_name', 'like', "%{$s}%")
                  ->orWhere('flight_route', 'like', "%{$s}%");
            });
        }

        $perPage = (int) $request->get('per_page', 20);
        $data = $query->orderBy('departure_date', 'desc')->orderBy('id', 'asc')->paginate($perPage);
        return $this->success($data, 'Daftar grup keberangkatan hotel berhasil diambil');
    }

    /**
     * Daftar Bulan Keberangkatan yang tersedia untuk filter per bulan (Email #347)
     */
    public function availableMonths(Request $request)
    {
        $query = HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])
            ->where('group_code', 'not like', 'VEN-GRP-%')
            ->where('group_code', 'not like', 'BRK-%')
            ->whereNotNull('departure_date');

        if ($request->filled('source_category')) {
            $src = strtoupper($request->source_category);
            if ($src === 'KANTOR') {
                $query->where(function ($q) {
                    $q->where('source_category', 'KANTOR')->orWhereNotNull('office_brand');
                });
            } else {
                $query->where('source_category', $src);
            }
        }

        $rows = $query->selectRaw("DATE_FORMAT(departure_date, '%Y-%m') as ym, COUNT(*) as total_groups")
            ->groupBy('ym')
            ->orderBy('ym', 'asc')
            ->get();

        $totalAll = HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])
            ->where('group_code', 'not like', 'VEN-GRP-%')
            ->where('group_code', 'not like', 'BRK-%')
            ->count();

        $currentMonth = now('Asia/Jakarta')->format('Y-m');

        return $this->success([
            'current_month' => $currentMonth,
            'total_all'     => $totalAll,
            'months'        => $rows,
        ], 'Daftar bulan keberangkatan berhasil diambil');
    }

    /**
     * Group-Centric View: Rombongan beserta alokasi Madinah & Makkah lengkap
     * Sesuai Email #297, #346, #347
     */
    public function groupsWithAllocations(Request $request)
    {
        $cityFilter = $request->filled('city') ? strtoupper($request->city) : null;
        $statusFilter = $request->filled('status') ? strtoupper($request->status) : null;

        $query = HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])
            ->where('group_code', 'not like', 'VEN-GRP-%')
            ->where('group_code', 'not like', 'BRK-%')
            ->with([
                'allocations' => function ($q) use ($cityFilter, $statusFilter) {
                    if ($cityFilter) $q->where('city', $cityFilter);
                    if ($statusFilter) $q->where('reservation_hotel_status', $statusFilter);
                    $q->with(['rooms', 'supplier'])->orderBy('check_in', 'asc')->orderBy('id', 'asc');
                }
            ]);

        if ($cityFilter || $statusFilter) {
            $query->whereHas('allocations', function ($aq) use ($cityFilter, $statusFilter) {
                if ($cityFilter) $aq->where('city', $cityFilter);
                if ($statusFilter) $aq->where('reservation_hotel_status', $statusFilter);
            });
        }

        if ($request->filled('source_category')) {
            $src = strtoupper($request->source_category);
            if ($src === 'KANTOR') {
                $query->where(function ($q) {
                    $q->where('source_category', 'KANTOR')->orWhereNotNull('office_brand');
                });
            } else {
                $query->where('source_category', $src);
            }
        }
        if ($request->filled('office_brand')) $query->where('office_brand', strtoupper($request->office_brand));
        if ($request->filled('departure_date')) $query->whereDate('departure_date', $request->departure_date);
        if ($request->filled('departure_month') && preg_match('/^\d{4}-\d{2}$/', $request->departure_month)) {
            $startMonth = $request->departure_month . '-01';
            $endMonth = date('Y-m-t', strtotime($startMonth));
            $query->whereBetween('departure_date', [$startMonth, $endMonth]);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('group_code', 'like', "%{$s}%")
                  ->orWhere('group_name', 'like', "%{$s}%")
                  ->orWhere('guide_name', 'like', "%{$s}%")
                  ->orWhere('flight_route', 'like', "%{$s}%")
                  ->orWhere('office_brand', 'like', "%{$s}%")
                  ->orWhereHas('allocations', function ($aq) use ($s) {
                      $aq->where('hotel_name_raw', 'like', "%{$s}%")
                         ->orWhere('voucher_number', 'like', "%{$s}%")
                         ->orWhereHas('supplier', function ($sq) use ($s) {
                             $sq->where('name', 'like', "%{$s}%");
                         });
                  });
            });
        }

        // Default urut dari tanggal awal sampai akhir (Email #347)
        $sortDir = strtolower((string) $request->get('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = min(200, max(1, (int) $request->get('per_page', 50)));
        $data = $query->orderByRaw('departure_date IS NULL ASC')
            ->orderBy('departure_date', $sortDir)
            ->orderBy('id', 'asc')
            ->paginate($perPage);

        $data->getCollection()->transform(function ($group) {
            $order = $group->program_order ?: 'MADINAH_FIRST';
            $sorted = $group->allocations->sort(function ($a, $b) use ($order) {
                $rank = function ($city) use ($order) {
                    $c = strtoupper((string) $city);
                    if ($order === 'MAKKAH_FIRST') return $c === 'MAKKAH' ? 0 : ($c === 'MADINAH' ? 1 : 2);
                    return $c === 'MADINAH' ? 0 : ($c === 'MAKKAH' ? 1 : 2);
                };
                $ra = $rank($a->city);
                $rb = $rank($b->city);
                if ($ra !== $rb) return $ra <=> $rb;
                $cmp = strcmp((string) ($a->check_in ?? ''), (string) ($b->check_in ?? ''));
                return $cmp !== 0 ? $cmp : ($a->id <=> $b->id);
            })->values();
            $group->setRelation('allocations', $sorted);
            return $group;
        });

        return $this->success($data, 'Data rombongan beserta alokasi hotel berhasil diambil');
    }

    public function store(Request $request)
    {
        $rawName = trim((string) $request->input('group_name', ''));
        if (HotelGroup::isLikelySyarikahName($rawName)) {
            return $this->error('Nama grup keberangkatan tidak boleh menggunakan nama syarikah/vendor!', 422);
        }

        $validator = Validator::make($request->all(), [
            'group_code'      => 'required|string|max:100',
            'group_name'      => 'required|string|max:150',
            'source_category' => 'nullable|in:KANTOR,AGEN',
            'departure_date'  => 'nullable|date',
            'total_pax'       => 'nullable|integer|min:0',
            'duration_days'   => 'nullable|string|max:30',
            'flight_route'    => 'nullable|string|max:150',
            'program_order'   => 'nullable|in:MADINAH_FIRST,MAKKAH_FIRST',
            'guide_name'      => 'nullable|string|max:100',
            'season_type'     => 'nullable|in:umroh_reguler,rihlah,haji,ramadhan',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal', 422, $validator->errors());
        }

        $data = $validator->validated();
        $data['office_brand'] = HotelGroup::detectOfficeBrand($rawName);
        $data['source_category'] = HotelGroup::detectSourceCategory($rawName, $data['source_category'] ?? null);
        $data['record_origin'] = 'MANUAL';

        $group = HotelGroup::create($data);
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

    public function destroy(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|min:3',
        ], [
            'reason.required' => 'Alasan penghapusan rombongan wajib dicantumkan!',
            'reason.min'      => 'Alasan minimal 3 karakter!',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first('reason'), 422, $validator->errors());
        }

        $group = HotelGroup::find($id);
        if (!$group) {
            return $this->error('Grup tidak ditemukan', 404);
        }

        $reason = trim($request->reason);
        $userId = auth()->id() ?: 1;

        // Audit Trail
        try {
            \App\Models\LogHistory::create([
                'created_by' => $userId,
                'user_id'    => $userId,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                'action'     => "DELETE GRUP ROMBONGAN #{$id} ({$group->group_name}, Pax: {$group->total_pax}) - ALASAN: {$reason}",
            ]);
        } catch (\Throwable $t) {}

        $group->delete();
        return $this->success(null, 'Grup rombongan berhasil dihapus');
    }

    public function storeWithAllocations(Request $request)
    {
        $rawName = trim((string) $request->input('group_name', ''));
        if (HotelGroup::isLikelySyarikahName($rawName)) {
            return $this->error('Nama grup keberangkatan tidak boleh menggunakan nama syarikah/vendor!', 422);
        }

        $validator = Validator::make($request->all(), [
            'group_name' => 'required|string|max:150',
            'source_category' => 'nullable|in:KANTOR,AGEN',
            'departure_date' => 'required|date',
            'total_pax' => 'nullable|integer|min:0',
            'duration_days' => 'nullable|string|max:30',
            'flight_route' => 'nullable|string|max:150',
            'program_order' => 'required|in:MADINAH_FIRST,MAKKAH_FIRST',
            'guide_name' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'allocations' => 'required|array|min:1',
            'allocations.*.city' => 'required|in:MADINAH,MAKKAH,JEDDAH,TRANSIT',
            'allocations.*.hotel_name_raw' => 'required|string|max:150',
            'allocations.*.supplier_id' => 'nullable|exists:hotel_suppliers,id',
            'allocations.*.check_in' => 'required|date',
            'allocations.*.check_out' => 'required|date|after_or_equal:allocations.*.check_in',
            'allocations.*.total_nights' => 'nullable|integer|min:0',
            'allocations.*.meals_plan' => 'nullable|in:FB,BB,RO',
            'allocations.*.reservation_hotel_status' => 'nullable|in:PENDING,CONFIRMED,CHECKED_IN,CHECKED_OUT,AMEND,CANCELLED',
            'allocations.*.voucher_number' => 'nullable|string|max:100',
            'allocations.*.rooms' => 'nullable|array',
            'allocations.*.rooms.*.room_type' => 'required_with:allocations.*.rooms|in:DOUBLE,TRIPLE,QUAD,QUINT,BED,ROOM_ONLY',
            'allocations.*.rooms.*.quantity' => 'required_with:allocations.*.rooms|integer|min:1',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first(), 422, $validator->errors());
        }

        DB::beginTransaction();
        try {
            $officeBrand = HotelGroup::detectOfficeBrand($rawName);
            $sourceCat = HotelGroup::detectSourceCategory($rawName, $request->input('source_category'));
            $depDate = $request->input('departure_date');
            $slug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rawName), 0, 20));

            $group = HotelGroup::create([
                'group_code' => 'MAN-' . str_replace('-', '', $depDate) . '-' . $slug . '-' . substr((string) time(), -4),
                'group_name' => $rawName, 'source_category' => $sourceCat, 'office_brand' => $officeBrand,
                'departure_date' => $depDate, 'total_pax' => (int) $request->input('total_pax', 0),
                'duration_days' => $request->input('duration_days'), 'flight_route' => $request->input('flight_route'),
                'program_order' => $request->input('program_order', 'MADINAH_FIRST'),
                'guide_name' => $request->input('guide_name'), 'season_type' => $request->input('season_type', 'umroh_reguler'),
                'record_origin' => 'MANUAL', 'notes' => $request->input('notes'),
            ]);

            foreach ($request->input('allocations', []) as $al) {
                $nights = isset($al['total_nights']) && $al['total_nights'] !== ''
                    ? (int) $al['total_nights']
                    : max(0, (int) round((strtotime($al['check_out']) - strtotime($al['check_in'])) / 86400));

                $allocation = HotelAllocation::create([
                    'group_id' => $group->id,
                    'supplier_id' => !empty($al['supplier_id']) ? (int) $al['supplier_id'] : null,
                    'hotel_name_raw' => trim((string) $al['hotel_name_raw']),
                    'city' => strtoupper((string) $al['city']),
                    'check_in' => $al['check_in'], 'check_out' => $al['check_out'], 'total_nights' => $nights,
                    'allocated_pax' => (int) ($al['allocated_pax'] ?? $group->total_pax),
                    'meals_plan' => strtoupper((string) ($al['meals_plan'] ?? 'FB')),
                    'reservation_hotel_status' => strtoupper((string) ($al['reservation_hotel_status'] ?? 'CONFIRMED')),
                    'voucher_number' => $al['voucher_number'] ?? null, 'guide_name' => $group->guide_name,
                ]);

                foreach (($al['rooms'] ?? []) as $r) {
                    if ((int) ($r['quantity'] ?? 0) > 0) {
                        HotelAllocationRoom::create([
                            'allocation_id' => $allocation->id, 'room_type' => strtoupper((string) $r['room_type']),
                            'quantity' => (int) $r['quantity'], 'nights' => $nights ?: 1,
                        ]);
                    }
                }
            }

            try {
                \App\Models\LogHistory::create([
                    'created_by' => auth()->id() ?: 1, 'user_id' => auth()->id() ?: 1,
                    'ip_address' => $request->ip() ?: '127.0.0.1',
                    'browser' => substr($request->userAgent() ?: 'Unknown', 0, 255),
                    'action' => "TAMBAH GRUP KEBERANGKATAN #{$group->id} ({$group->group_name}, Keb: {$depDate}, Rute: {$group->program_order})",
                ]);
            } catch (\Throwable $t) {}

            DB::commit();
            return $this->success($group->load(['allocations.rooms', 'allocations.supplier']), 'Grup keberangkatan berhasil disimpan', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error('Gagal menyimpan grup keberangkatan: ' . $e->getMessage(), 500);
        }
    }

    public function destroyAll(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reason'       => 'required|string|min:3',
            'confirm_text' => 'required|in:HAPUS SEMUA',
        ], [
            'reason.required' => 'Alasan penghapusan wajib dicantumkan!',
            'confirm_text.in' => 'Konfirmasi harus bertuliskan HAPUS SEMUA!',
        ]);

        if ($validator->fails()) {
            return $this->error('Validasi gagal: ' . $validator->errors()->first(), 422, $validator->errors());
        }

        DB::beginTransaction();
        try {
            $groupIds = HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])->pluck('id')->toArray();
            $allocIds = !empty($groupIds) ? HotelAllocation::whereIn('group_id', $groupIds)->pluck('id')->toArray() : [];

            $deletedAllocs = count($allocIds);
            $deletedGroups = count($groupIds);

            if (!empty($allocIds)) {
                DB::table('hotel_room_passengers')->whereIn('allocation_id', $allocIds)->delete();
                DB::table('hotel_allocation_rooms')->whereIn('allocation_id', $allocIds)->delete();
                DB::table('hotel_allocations')->whereIn('id', $allocIds)->delete();
            }
            if (!empty($groupIds)) {
                DB::table('hotel_extra_ziarahs')->whereIn('group_id', $groupIds)->delete();
                DB::table('hotel_groups')->whereIn('id', $groupIds)->delete();
            }

            try {
                \App\Models\LogHistory::create([
                    'created_by' => auth()->id() ?: 1,
                    'user_id'    => auth()->id() ?: 1,
                    'ip_address' => $request->ip() ?: '127.0.0.1',
                    'browser'    => substr($request->userAgent() ?: 'Unknown', 0, 255),
                    'action'     => "DELETE SEMUA GRUP KEBERANGKATAN ({$deletedGroups} Grup, {$deletedAllocs} Alokasi) - ALASAN: " . trim($request->reason),
                ]);
            } catch (\Throwable $t) {}

            DB::commit();
            return $this->success([
                'deleted_groups'      => $deletedGroups,
                'deleted_allocations' => $deletedAllocs,
            ], "Berhasil menghapus {$deletedGroups} grup keberangkatan dan {$deletedAllocs} alokasi hotel.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error('Gagal menghapus semua grup: ' . $e->getMessage(), 500);
        }
    }
}
