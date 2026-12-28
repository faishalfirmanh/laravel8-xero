<?php

namespace App\Services\Paket;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class KursiBookingService
{
    /**
     * Simpan booking dari Halal Go lalu perbarui kursi paket terkait.
     * Aman dikirim ulang: selisih dihitung dari isi yang tersimpan, bukan dari kiriman.
     *
     * Urutan kunci: booking dulu, lalu paket terkait urut id (sama seperti KursiService).
     */
    public function simpan(string $kodePaket, string $kodeBooking, int $totalSeat, string $tanggalBooked): array
    {
        return DB::transaction(function () use ($kodePaket, $kodeBooking, $totalSeat, $tanggalBooked) {

            // 1. Kunci booking lama (jika sudah ada)
            $lama = DB::table('paket_umroh_jamaahs')
                ->where('kode_booking', $kodeBooking)
                ->lockForUpdate()
                ->first();

            // 2. Cari paket tujuan
            $paketBaruId = (int) DB::table('paket_umrohs')
                ->where('random_uuid_paket', $kodePaket)
                ->value('id');

            if ($paketBaruId === 0) {
                throw new RuntimeException("Paket {$kodePaket} tidak ditemukan");
            }

            // 3. Kunci paket tujuan dan paket asal (jika pindah), urut id
            $paketIds = collect([$paketBaruId, $lama ? (int) $lama->paket_umroh_id : null])
                ->filter()
                ->unique()
                ->sort()
                ->values();

            $paket = DB::table('paket_umrohs')
                ->whereIn('id', $paketIds->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'filled_slot'])
                ->keyBy('id');

            // 4. Tulis booking
            $data = [
                'paket_umroh_id' => $paketBaruId,
                'jumlah_jamaah' => $totalSeat,
                'tanggal_booked' => $tanggalBooked,
                'source' => 'halalgo',
                'status_bayar' => 'LUNAS',
                'paid_at' => now(),
                'updated_at' => now(),
            ];

            if ($lama) {
                DB::table('paket_umroh_jamaahs')->where('id', $lama->id)->update($data);
                $created = false;
            } else {
                DB::table('paket_umroh_jamaahs')->insert($data + [
                    'kode_booking' => $kodeBooking,
                    'data_jamaah_id' => $this->placeholderJamaahId(),
                    'id_jamaah_alhid' => null,
                    'created_by' => null,
                    'created_at' => now(),
                ]);
                $created = true;
            }

            // 5. Selisih kursi LUNAS per paket.
            //    Booking lama dikurangi dari paket asal, booking baru ditambahkan ke paket tujuan.
            $delta = [];
            if ($lama && $lama->status_bayar === 'LUNAS') {
                $asal = (int) $lama->paket_umroh_id;
                $delta[$asal] = ($delta[$asal] ?? 0) - (int) $lama->jumlah_jamaah;
            }
            $delta[$paketBaruId] = ($delta[$paketBaruId] ?? 0) + $totalSeat;

            // 6. Terapkan ke setiap paket terkait
            foreach ($paketIds as $id) {
                $this->terapkanKePaket((int) $id, (int) ($delta[$id] ?? 0), (int) $paket[$id]->filled_slot);
            }

            // 7. Baca hasil akhir di dalam transaksi
            $hasil = DB::table('paket_umrohs')
                ->where('id', $paketBaruId)
                ->first(['max_slot', 'filled_slot', 'available_slot']);

            return [
                'created' => $created,
                'paket_id' => $paketBaruId,
                'max_slot' => (int) $hasil->max_slot,
                'filled_slot' => (int) $hasil->filled_slot,
                'available_slot' => (int) $hasil->available_slot,
            ];
        });
    }

    /**
     * Dipanggil hanya di dalam transaksi yang sudah mengunci paket.
     * Pembacaan di sini dilakukan setelah kunci didapat, jadi data yang dibaca sudah termasuk commit terbaru.
     */
    private function terapkanKePaket(int $paketId, int $delta, int $filledSebelum): void
    {
        $legacy = DB::table('paket_umroh_jamaahs')
            ->where('paket_umroh_id', $paketId)
            ->where('status_bayar', 'LEGACY')
            ->exists();

        if ($legacy) {
            // Angka awal paket belum pasti, jadi hanya selisih yang diterapkan.
            // Dihapus setelah keputusan LEGACY diambil.
            if ($delta !== 0) {
                DB::table('paket_umrohs')->where('id', $paketId)->update([
                    'filled_slot' => DB::raw('GREATEST(0, filled_slot + ' . $delta . ')'),
                ]);
            }
            return;
        }

        // Paket normal: hitung ulang dari sumber kebenaran, sekaligus memperbaiki drift.
        $total = (int) DB::table('paket_umroh_jamaahs')
            ->where('paket_umroh_id', $paketId)
            ->where('status_bayar', 'LUNAS')
            ->sum('jumlah_jamaah');

        if ($total !== $filledSebelum) {
            Log::warning('[KursiBooking] koreksi filled_slot', [
                'paket_id' => $paketId,
                'filled_lama' => $filledSebelum,
                'filled_baru' => $total,
            ]);
        }

        DB::table('paket_umrohs')->where('id', $paketId)->update(['filled_slot' => $total]);
    }

    private function placeholderJamaahId(): int
    {
        $id = (int) config('services.halal.placeholder_jamaah_id');

        if ($id <= 0) {
            throw new RuntimeException('HALAL_PLACEHOLDER_JAMAAH_ID belum diisi di .env');
        }

        return $id;
    }
}