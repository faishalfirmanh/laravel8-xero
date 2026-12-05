<?php

namespace App\Http\Repository\MasterData;

use App\Http\Repository\BaseRepository;
use App\Models\GoHalal\PaketUmroh;



use DB;

class PaketUmrohRepo extends BaseRepository
{

    public $model;
    public function __construct(PaketUmroh $model)
    {
        $this->model = $model;
    }

}
