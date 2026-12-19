<?php

namespace App\Http\Repository\MasterData;

use App\Http\Repository\BaseRepository;
use App\Models\GoHalal\PaketUmroh;



use DB;
use Illuminate\Support\Carbon;

class PaketUmrohRepo extends BaseRepository
{

    public $model;
    public function __construct(PaketUmroh $model)
    {
        $this->model = $model;
    }

    public function getPaginateFiltered(array $f)
    {
        $sortDir = strtolower($f['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc'; // whitelist

        $query = $this->model
            ->with(['travel:id,name', 'hotels'])
            ->when(!empty($f['tipe']), fn($q) => $q->where('tipe', $f['tipe']))
            ->when(!empty($f['travel']), fn($q) => $q->where('travel_id', $f['travel']))
            ->when(!empty($f['keyword']), fn($q) => $q->where('nama_paket', 'like', '%' . $f['keyword'] . '%'))
            ->orderBy('tgl_berangkat', $sortDir)
            ->orderBy('id', $sortDir); // penentu urutan kalau tanggal berangkat sama

        $perPage = $f['per_page'] ?? 10;
        $perPage = $perPage === 'all'
            ? max((clone $query)->count(), 1)   // tetap paginate() supaya struktur response sama
            : max((int) $perPage, 1);

        return $query->paginate($perPage);
    }

    public function getPublicPaginate(array $filter, int $limit, int $page)
    {
        $today = Carbon::today()->toDateString();

        $query = $this->model->newQuery()
            ->with(['hotels:id,paket_umroh_id,kota,nama_hotel,jarak,bintang,night'])
            // ->where('is_posting', 1)      // draft tidak tampil di publik
            // ->where('is_internal', 0)     // harga umum, bukan harga agent
            ->whereRaw('UPPER(tipe) = ?', [strtoupper($filter['type'])])
            ->when(!empty($filter['keyword']), fn($q) => $q->where('nama_paket', 'like', '%' . $filter['keyword'] . '%'))
            ->when(!empty($filter['departure_date']), fn($q) => $q->whereDate('tgl_berangkat', $filter['departure_date']))
            ->orderBy('tgl_berangkat')
            ->orderBy('id');

        switch ($filter['status'] ?? null) {
            case 'open':
                $query->where('tgl_berangkat', '>=', $today)->where('available_slot', '>', 0);
                break;
            case 'full':
                $query->where('tgl_berangkat', '>=', $today)->where('available_slot', '<=', 0);
                break;
            case 'closed':
                $query->where('tgl_berangkat', '<', $today);
                break;
            default:
                // Tanpa status: sembunyikan closed, KECUALI tanggal diminta eksplisit
                if (empty($filter['departure_date'])) {
                    $query->where('tgl_berangkat', '>=', $today);
                }
        }

        return $query->paginate($limit, ['*'], 'page', $page);
    }
}
