<?php

namespace App\Http\Controllers\Report\OpenPublic; // sesuaikan namespace / folder controller Anda

use App\Http\Controllers\Controller;
use App\Http\Repository\Alhid\JamaahAlhidRepo;

use App\Http\Repository\MasterData\Finance\InvoiceAllXeroRepo;
use App\Http\Repository\MasterData\PaketUmrohRepo;

use App\Traits\ApiResponse;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;


class BootController extends Controller
{
    use ApiResponse;

    protected $repo, $repo_paket_umroh, $repo_inv;
    public function __construct(
        JamaahAlhidRepo $repo,
        PaketUmrohRepo $repo_paket_umroh,
        InvoiceAllXeroRepo $repo_inv
    ) {
        $this->repo = $repo;
        $this->repo_paket_umroh = $repo_paket_umroh;
        $this->repo_inv = $repo_inv;
    }


    public function cekNotifPelunasan(Request $request)
    {
        $data = $this->repo_inv->cekInvPelunasan();
        return $this->autoResponse($data);

    }

    public function kirimKuitansi(Request $request)
    {



    }

}