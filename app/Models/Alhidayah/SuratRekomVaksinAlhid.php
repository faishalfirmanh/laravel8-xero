<?php

namespace App\Models\Alhidayah;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratRekomVaksinAlhid extends Model
{
    use HasFactory;

    protected $connection = 'mysql_2';

    protected $table = 'suratRekomVaksin';


    public function getJamaah()
    {
        return $this->hasOne(DataJamaahAlhidayah::class, 'id_nama_jamaah', 'id_jamaah');
    }

}
