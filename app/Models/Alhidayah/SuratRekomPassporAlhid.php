<?php

namespace App\Models\Alhidayah;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratRekomPassporAlhid extends Model
{
    use HasFactory;

    protected $connection = 'mysql_2';

    protected $table = 'surat_rekom_paspor';


    public function getJamaah()
    {
        return $this->hasOne(DataJamaahAlhidayah::class, 'jamaah_id', 'id_jamaah');
    }
}
