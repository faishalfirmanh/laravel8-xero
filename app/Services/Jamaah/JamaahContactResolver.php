<?php

namespace App\Services\Jamaah;

use App\Http\Repository\MasterData\DataJamaahXeroRepository;
use App\Services\GlobalService;
use RuntimeException;

class JamaahContactResolver
{
    private $repo;
    private $global;

    /** @var int|null id kontak Xero yang baru dibuat pada pemanggilan ensure() terakhir */
    public $lastCreatedId;

    public function __construct(DataJamaahXeroRepository $repo, GlobalService $global)
    {
        $this->repo = $repo;
        $this->global = $global;
    }

    // Mengembalikan kontak Xero untuk jamaah alhid. Membuat atau menautkan bila perlu.
    public function ensure(int $idJamaahAlhid, string $nik, string $nama, ?string $telp, ?string $alamat)
    {
        $this->lastCreatedId = null;
        $nik = trim($nik);
        if (!preg_match('/^\d{16}$/', $nik)) {
            throw new RuntimeException("NIK {$nik} tidak valid, harus 16 digit");
        }

        $kontak = $this->repo->whereData(['id_jamaah_alhid' => $idJamaahAlhid])->first()
            ?? $this->repo->whereData(['nik' => $nik])->first();

        if ($kontak) {
            if ($kontak->id_jamaah_alhid !== null && (int) $kontak->id_jamaah_alhid !== $idJamaahAlhid) {
                throw new RuntimeException("NIK {$nik} sudah tertaut ke jamaah alhid lain");
            }
            if ((int) $kontak->id_jamaah_alhid !== $idJamaahAlhid) {
                $kontak->id_jamaah_alhid = $idJamaahAlhid;
                $kontak->save();
            }
            return $kontak;
        }

        $kontak = $this->repo->model->create([
            'uuid_contact' => $this->global->generateUniqueString(),
            'full_name' => $nama,
            'nik' => $nik,
            'phone_number' => $telp,
            'detail_address' => $alamat,
            'id_jamaah_alhid' => $idJamaahAlhid,
        ]);
        $this->lastCreatedId = (int) $kontak->id;

        return $kontak;
    }
}