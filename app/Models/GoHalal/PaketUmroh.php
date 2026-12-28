<?php

namespace App\Models\GoHalal;

use App\Models\MasterData\TravelName;
use App\Models\User;
use DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Log;

class PaketUmroh extends Model
{
    use HasFactory;

    protected $fillable = [
        'tipe',
        'travel_id',
        'nama_paket',
        'tgl_berangkat',
        'jumlah_hari',
        'maskapai',
        'keberangkatan',
        'landing',
        'kodeflight',
        'hrginfant',
        'hrgquad',
        'hrgtriple',
        'hrgdouble',
        'hrgperlengkapan',
        'imgpaketumroh',
        'itinerary',
        'max_slot',
        'available_slot',
        'filled_slot',
        'created_by',
        'random_uuid_paket',
        'price',
        'fasilitas_tambahan',
        'is_internal',// yang dikirim ke go halal go hanya yang status is_internal false & is_Posting true
        'is_posting',//
        'va_number',
        'currency_code',
        'nominal_currency',
        'tgl_kedatangan'
    ];

    const STATUS_ISI_KURSI = ['LUNAS', 'LEGACY'];
    protected $appends = [
        'name_created_user',
        'selisih'
    ];
    protected $casts = [
        'tgl_berangkat' => 'date:Y-m-d',
        'jumlah_hari' => 'integer',
        'hrginfant' => 'float',
        'hrgquad' => 'float',
        'hrgtriple' => 'float',
        'hrgdouble' => 'float',
        'hrgperlengkapan' => 'float',
        'max_slot' => 'integer',
        'available_slot' => 'integer',
        'filled_slot' => 'integer',
    ];

    public function getNameCreatedUserAttribute()
    {
        return $this->getUserCreated->name ?? '';
    }

    public function kursiLunas(): int
    {
        return (int) DB::table('paket_umroh_jamaahs')
            ->where('paket_umroh_id', $this->id)
            ->where('status_bayar', 'LUNAS')
            ->sum('jumlah_jamaah');
    }
    public function getSelisihAttribute()
    {
        $isi = $this->jamaahs->whereIn('status_bayar', self::STATUS_ISI_KURSI)->sum('jumlah_jamaah');

        return abs($isi - $this->filled_slot);
    }


    public function getUserCreated()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }


    public function travel()
    {
        return $this->belongsTo(TravelName::class, 'travel_id');
    }

    public function jamaahs()
    {
        return $this->hasMany(PaketUmrohJamaah::class, 'paket_umroh_id');
    }
    public function hotels()
    {
        return $this->hasMany(PaketUmrohHotel::class, 'paket_umroh_id');
    }

    /**
     * Hitung ulang filled_slot & available_slot dari semua baris PaketUmrohJamaah
     * (jamaah internal + booking Halal Go).
     */
    public function syncSlot(): void
    {
        $filled = (int) $this->jamaahs()
            ->whereIn('status_bayar', self::STATUS_ISI_KURSI)
            ->sum('jumlah_jamaah');

        $this->update(['filled_slot' => $filled]);
        $this->refresh(); // ambil available_slot dari MySQL
    }

    public static function recalcFilled(int $paketId): ?int
    {
        return DB::transaction(function () use ($paketId) {
            $paket = self::lockForUpdate()->find($paketId);
            if (!$paket) {
                return null;
            }
            $paket->syncSlot();

            return (int) $paket->filled_slot;
        });
    }

    // app/Models/GoHalal/PaketUmroh.php
    public static function recalcFilledOld(int $paketId): ?int
    {
        return DB::transaction(function () use ($paketId) {
            // Jangan timpa paket yang masih punya data LEGACY, sampai keputusan diambil
            $legacy = DB::table('paket_umroh_jamaahs')
                ->where('paket_umroh_id', $paketId)
                ->where('status_bayar', 'LEGACY')
                ->exists();

            if ($legacy) {
                Log::warning('[Kursi] recalc dilewati, paket punya booking LEGACY', ['paket_id' => $paketId]);
                return null;
            }

            // Kunci paket. KursiService juga mengunci baris ini, jadi keduanya berurutan
            DB::select('SELECT id FROM paket_umrohs WHERE id = ? FOR UPDATE', [$paketId]);

            $row = DB::selectOne(
                "SELECT COALESCE(SUM(jumlah_jamaah), 0) AS total
               FROM paket_umroh_jamaahs
              WHERE paket_umroh_id = ? AND status_bayar = 'LUNAS'",
                [$paketId]
            );

            $total = (int) $row->total;
            DB::table('paket_umrohs')->where('id', $paketId)->update(['filled_slot' => $total]);

            return $total;
        });
    }
}
