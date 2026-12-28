<?php

namespace App\Http\Controllers\GoHalal;

use App\Http\Controllers\Controller;

use App\Models\DataJamaah;
use App\Models\GoHalal\PaketUmroh;
use App\Models\GoHalal\PaketUmrohJamaah;
use App\Models\MasterData\DataJamaahXero;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Services\HalalGoService;
class PaketUmrohJamaahController extends Controller
{
    use ApiResponse;

    // GET /api/paket-umroh/jamaah-select2?keyword=
    public function jamaahSelect2(Request $request)
    {
        $keyword = trim((string) $request->input('keyword', ''));

        $results = DataJamaahXero::query()
            ->select('id', 'full_name', 'nik')
            ->when($keyword !== '', function ($q) use ($keyword) {
                $q->where(function ($w) use ($keyword) {
                    $w->where('full_name', 'like', '%' . $keyword . '%')
                        ->orWhere('nik', 'like', '%' . $keyword . '%');
                });
            })
            ->orderBy('full_name')
            ->limit(20)
            ->get()
            ->map(fn($j) => [
                'id' => $j->id,
                'text' => $j->full_name . ' (' . $j->nik . ')',
            ]);

        return $this->autoResponse(['results' => $results]);
    }

    public function jamaahSelect2Alhid(Request $request)
    {
        $keyword = trim((string) $request->input('keyword', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $rows = DataJamaah::query()
            ->select('id_jamaah', 'nama_jamaah', 'no_ktp')
            ->when($keyword !== '', function ($q) use ($keyword) {
                $q->where(function ($w) use ($keyword) {
                    $w->where('nama_jamaah', 'like', '%' . $keyword . '%')
                        ->orWhere('no_ktp', 'like', '%' . $keyword . '%');
                });
            })
            ->orderBy('nama_jamaah')
            ->orderBy('id_jamaah')                  // urutan stabil antar halaman
            ->offset(($page - 1) * $perPage)
            ->limit($perPage + 1)                   // ambil 1 lebih untuk cek masih ada data atau tidak
            ->get();

        $more = $rows->count() > $perPage;

        $results = $rows->take($perPage)->map(function ($j) {
            return [
                'id' => $j->id_jamaah,
                'text' => $j->nama_jamaah . ' (' . $j->no_ktp . ')',
            ];
        })->values();

        return $this->autoResponse([
            'results' => $results,
            'pagination' => ['more' => $more],
        ]);
    }

    public function pindah(Request $request, $id, $rowId)
    {
        $validator = Validator::make($request->all(), [
            'target_paket_id' => 'required|integer|exists:paket_umrohs,id',
            'jumlah_jamaah' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        if ((int) $request->target_paket_id === (int) $id) {
            return $this->error('Paket tujuan tidak boleh sama dengan paket asal', 422);
        }

        DB::beginTransaction();
        try {
            // Lock dua paket dengan urutan id yang konsisten agar tidak deadlock
            $pakets = PaketUmroh::whereIn('id', [(int) $id, (int) $request->target_paket_id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $asal = $pakets->get((int) $id);
            $tujuan = $pakets->get((int) $request->target_paket_id);

            if (!$asal || !$tujuan) {
                throw new \RuntimeException('Paket umroh tidak ditemukan');
            }

            $row = PaketUmrohJamaah::where('id', $rowId)
                ->where('paket_umroh_id', $asal->id)
                ->lockForUpdate()
                ->first();

            if (!$row) {
                throw new \RuntimeException('Data jamaah pada paket asal tidak ditemukan');
            }

            if ($row->kode_booking) {
                throw new \RuntimeException('Booking dari Halal Go tidak bisa dipindah dari sini');
            }

            $jumlah = (int) $request->jumlah_jamaah;

            if ($jumlah > (int) $row->jumlah_jamaah) {
                throw new \RuntimeException('Jumlah pindah melebihi jumlah jamaah di paket asal (' . $row->jumlah_jamaah . ')');
            }

            $sisa = (int) $tujuan->max_slot - (int) $this->totalJamaah($tujuan->id);
            if ($jumlah > $sisa) {
                throw new \RuntimeException('Slot paket tujuan tidak cukup. Sisa slot: ' . max(0, $sisa));
            }

            // Paket tujuan: update kalau sudah ada, create kalau belum
            $existing = PaketUmrohJamaah::where('paket_umroh_id', $tujuan->id)
                // ->where('data_jamaah_id', $row->data_jamaah_id)
                ->where('id_jamaah_alhid', $row->id_jamaah_alhid)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->update([
                    'jumlah_jamaah' => (int) $existing->jumlah_jamaah + $jumlah,
                ]);
            } else {
                PaketUmrohJamaah::create([
                    'paket_umroh_id' => $tujuan->id,
                    // 'data_jamaah_id' => $row->data_jamaah_id,
                    'id_jamaah_alhid' => $row->id_jamaah_alhid,
                    'jumlah_jamaah' => $jumlah,
                    'created_by' => optional($request->user_login)->id,
                    'status_bayar' => $row->status_bayar,
                    'paid_at' => $row->paid_at,
                ]);
            }

            // Paket asal: hapus kalau semua pindah, kurangi kalau sebagian
            if ($jumlah === (int) $row->jumlah_jamaah) {
                $row->delete();
            } else {
                $row->update(['jumlah_jamaah' => (int) $row->jumlah_jamaah - $jumlah]);
            }

            $this->syncSlot($asal);
            $this->syncSlot($tujuan);

            DB::commit();

            // return $this->success([
            //     'paket_asal_id' => $asal->id,
            //     'paket_tujuan_id' => $tujuan->id,
            // ], 'Jamaah berhasil dipindahkan');

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[PaketUmrohJamaah] pindah: ' . $e->getMessage());

            return $this->error($e->getMessage(), 422);
        }

        $halal = $this->pushSeats($asal, $tujuan);

        return $this->success([
            'paket_asal_id' => $asal->id,
            'paket_tujuan_id' => $tujuan->id,
            'halal_go' => $halal,
        ], $this->seatMessage('Jamaah berhasil dipindahkan', $halal));
    }

    public function NamaPaketSelect2(Request $request)
    {
        $keyword = trim((string) $request->input('keyword', ''));

        $results = PaketUmroh::query()
            ->select('id', 'nama_paket', 'tipe')
            ->when($keyword !== '', function ($q) use ($keyword) {
                $q->where(function ($w) use ($keyword) {
                    $w->where('nama_paket', 'like', '%' . $keyword . '%')
                        ->orWhere('tipe', 'like', '%' . $keyword . '%');
                });
            })
            ->orderBy('nama_paket')
            ->limit(20)
            ->get()
            ->map(fn($j) => [
                'id' => $j->id,
                'text' => $j->nama_paket . ' (' . $j->tipe . ')',
            ]);

        return $this->autoResponse(['results' => $results]);
    }

    // GET /api/paket-umroh/{id}/jamaah
    public function index($id)
    {
        $paket = PaketUmroh::find($id);
        if (!$paket) {
            return $this->error('Paket umroh tidak ditemukan', 404);
        }

        $jamaah = PaketUmrohJamaah::with('jamaah:id,full_name,nik')
            ->where('paket_umroh_id', $id)
            ->orderBy('id')
            ->get();

        return $this->autoResponse([
            'paket' => [
                'id' => $paket->id,
                'nama_paket' => $paket->nama_paket,
                'max_slot' => (int) $paket->max_slot,
                'filled_slot' => (int) $paket->filled_slot,
                'available_slot' => (int) $paket->available_slot,
            ],
            'jamaah' => $jamaah,
        ]);
    }

    public function index2($id)
    {
        $paket = PaketUmroh::find($id);
        if (!$paket) {
            return $this->error('Paket umroh tidak ditemukan', 404);
        }
        $jamaah = PaketUmrohJamaah::with('jamaahAlhid:id_jamaah,nama_jamaah,no_ktp')
            ->where('paket_umroh_id', $id)
            ->orderBy('id')
            ->get();
        $cek_selisih = $paket->selisih;//abs($jamaah->sum('jumlah_jamaah') - $paket->filled_slot);

        return $this->autoResponse([
            'paket' => [
                'id' => $paket->id,
                'nama_paket' => $paket->nama_paket,
                'max_slot' => (int) $paket->max_slot,
                'filled_slot' => (int) $paket->filled_slot,
                'available_slot' => (int) $paket->available_slot,
                'selisih' => (int) $cek_selisih
            ],
            'jamaah' => $jamaah,
        ]);
    }

    // POST /api/paket-umroh/{id}/jamaah
    public function store(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'data_jamaah_id' => 'required|integer|exists:data_jamaah_xeros,id',
            'jumlah_jamaah' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        DB::beginTransaction();
        try {
            // Kunci baris paket agar dua input bersamaan tidak melewati batas slot
            $paket = PaketUmroh::lockForUpdate()->find($id);
            if (!$paket) {
                throw new \RuntimeException('Paket umroh tidak ditemukan');
            }

            $sudahAda = PaketUmrohJamaah::where('paket_umroh_id', $paket->id)
                // ->where('data_jamaah_id', $request->data_jamaah_id)
                ->where('id_jamaah_alhid', $request->data_jamaah_id)
                ->exists();

            if ($sudahAda) {
                throw new \RuntimeException('Jamaah ini sudah terdaftar di paket ini');
            }

            $sisa = (int) $paket->max_slot - (int) $this->totalJamaah($paket->id);
            // if ((int) $request->jumlah_jamaah > $sisa) {
            //     throw new \RuntimeException('Slot tidak cukup. Sisa slot: ' . max(0, $sisa));
            // }

            PaketUmrohJamaah::create([
                'paket_umroh_id' => $paket->id,
                // 'data_jamaah_id' => $request->data_jamaah_id,//xero
                'jumlah_jamaah' => $request->jumlah_jamaah,
                'id_jamaah_alhid' => $request->data_jamaah_id,
                'created_by' => optional($request->user_login)->id,
            ]);

            $this->syncSlot($paket);

            DB::commit();

            //return $this->success(['paket_id' => $paket->id], 'Jamaah berhasil ditambahkan', 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[PaketUmrohJamaah] store: ' . $e->getMessage());

            return $this->error($e->getMessage(), 422);
        }

        $halal = $this->pushSeats($paket);

        return $this->success(
            ['paket_id' => $paket->id, 'halal_go' => $halal],
            $this->seatMessage('Jamaah berhasil ditambahkan', $halal),
            201
        );
    }

    // DELETE /api/paket-umroh/{id}/jamaah/{rowId}
    public function destroy($id, $rowId)
    {
        DB::beginTransaction();
        try {
            $paket = PaketUmroh::lockForUpdate()->find($id);
            if (!$paket) {
                throw new \RuntimeException('Paket umroh tidak ditemukan');
            }

            $row = PaketUmrohJamaah::where('paket_umroh_id', $id)->where('id', $rowId)->first();
            if (!$row) {
                throw new \RuntimeException('Data jamaah tidak ditemukan');
            }


            if ($row->kode_booking) {
                throw new \RuntimeException('Booking dari Halal Go tidak bisa dihapus dari sini');
            }

            $row->delete();
            $this->syncSlot($paket);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[PaketUmrohJamaah] destroy: ' . $e->getMessage());

            return $this->error($e->getMessage(), 422);
        }

        $halal = $this->pushSeats($paket);

        return $this->success(
            ['halal_go' => $halal],
            $this->seatMessage('Jamaah berhasil dihapus', $halal)
        );
    }

    /**
     * Kirim seat terbaru ke Halal Go. Hanya untuk paket yang sudah punya kode_paket Halal Go.
     * Gagal kirim TIDAK membatalkan data lokal (sudah commit); hasilnya dikembalikan & di-log.
     *
     * @return array<int, array>  [paket_id => hasil service]
     */
    private function pushSeats(PaketUmroh ...$pakets): array
    {
        $service = app(HalalGoService::class);
        $out = [];

        foreach ($pakets as $paket) {
            // Ambil ulang dari DB: kalau ada dua request berdekatan, yang terkirim selalu angka terbaru
            $paket = $paket->fresh();

            if (!$paket || !$service->hasKodePaket($paket)) {
                continue; // paket lokal / internal, belum ada di Halal Go
            }

            $out[$paket->id] = $service->updateSeat(
                $paket->random_uuid_paket,
                (int) $paket->max_slot,
                (int) $paket->available_slot,
                (int) $paket->filled_slot
            );
        }

        return $out;
    }

    private function seatMessage(string $base, array $halal): string
    {
        $gagal = array_filter($halal, fn($r) => !$r['ok']);

        if (!$gagal) {
            return $base;
        }

        $detail = implode('; ', array_map(fn($r) => $r['message'] ?? 'tidak diketahui', $gagal));

        return $base . ', tetapi sinkronisasi seat ke Halal Go gagal (' . $detail . ')';
    }

    // ================================================================
    // HELPER
    // ================================================================

    private function totalJamaah($paketId): int
    {
        return (int) PaketUmrohJamaah::where('paket_umroh_id', $paketId)->sum('jumlah_jamaah');
    }

    /**
     * Hitung ulang filled_slot dan available_slot dari semua booking jamaah.
     */
    private function syncSlot(PaketUmroh $paket): void
    {
        $paket->syncSlot();
        // $filled = $this->totalJamaah($paket->id);

        // $paket->update([
        //     'filled_slot' => $filled,
        //     'available_slot' => $paket->max_slot - $filled,
        // ]);
    }
}