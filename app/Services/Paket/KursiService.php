<?php

namespace App\Services\Paket;

use Illuminate\Support\Facades\DB;

class KursiService
{
    /** Dipanggil saat uang booking ini sudah diterima. Mengembalikan LUNAS atau REVIEW. */
    public function tandaiLunas(int $bookingId): string
    {
        return DB::transaction(function () use ($bookingId) {
            // urutan kunci: booking dulu, lalu paket
            $b = DB::table('paket_umroh_jamaahs')
                ->where('id', $bookingId)->lockForUpdate()->first();

            if (!$b) {
                throw new \RuntimeException("Booking {$bookingId} tidak ditemukan");
            }
            if ($b->status_bayar === 'LUNAS') {
                return 'LUNAS'; // idempotent
            }
            if (!in_array($b->status_bayar, ['BELUM_BAYAR', 'REVIEW'], true)) {
                throw new \RuntimeException("Status {$b->status_bayar} tidak bisa dilunasi");
            }

            $n = (int) $b->jumlah_jamaah;

            // cek sisa dan tambah terisi dalam satu query
            $ok = DB::table('paket_umrohs')
                ->where('id', $b->paket_umroh_id)
                ->whereRaw('max_slot - filled_slot >= ?', [$n])
                ->increment('filled_slot', $n);

            $status = $ok === 1 ? 'LUNAS' : 'REVIEW';

            DB::table('paket_umroh_jamaahs')->where('id', $bookingId)->update([
                'status_bayar' => $status,
                'paid_at'      => now(),
                'updated_at'   => now(),
            ]);

            return $status;
        });
    }

    /**
     * P11 opsi B: booking REVIEW pada paket ini (uang sudah diterima, kursi penuh saat itu)
     * naik ke LUNAS otomatis secara FIFO (paid_at, lalu id) bila kursi bebas.
     * Mengembalikan jumlah booking yang naik. Aman dipanggil ulang (idempoten).
     */
    public function promosikanReviewPaket(int $paketId): int
    {
        $ids = DB::table('paket_umroh_jamaahs')
            ->where('paket_umroh_id', $paketId)
            ->where('status_bayar', 'REVIEW')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->pluck('id');

        $naik = 0;
        foreach ($ids as $id) {
            if ($this->tandaiLunas((int) $id) !== 'LUNAS') {
                break; // kursi habis: booking REVIEW berikutnya harus tetap menunggu
            }
            $naik++;
        }

        return $naik;
    }
}
