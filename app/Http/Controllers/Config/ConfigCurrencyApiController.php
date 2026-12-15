<?php

namespace App\Http\Controllers\Config;

use App\Http\Controllers\Controller;
use App\Http\Repository\Config\ConfigCurrencyRepository;
use App\Http\Repository\Config\ConfigMasterCurrencyRepository;
use App\Services\HalalGoService;
use DB;
use Illuminate\Http\Request;
use Log;
use Validator;
use App\Traits\ApiResponse;
class ConfigCurrencyApiController
{
    //

    protected $repo, $repo_master;
    use ApiResponse;
    public function __construct(ConfigCurrencyRepository $repo, ConfigMasterCurrencyRepository $repo_master)
    {
        $this->repo = $repo;
        $this->repo_master = $repo_master;
    }
    public function getData()
    {

    }

    public function getAllPaginate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'required|integer',
            'keyword' => 'nullable|string',
            'limit' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }
        $where = [];
        if ($request->keyword != null) {
            $data = $this->repo_master->searchData($where, $request->limit, $request->page, 'code_curr', strtoupper($request->keyword));
        } else {
            $data = $this->repo_master->getAllDataWithDefault($where, $request->limit, $request->page, 'code_curr', 'ASC');//getDataPaginate("name",10,$request->keyword);
        }
        return $this->autoResponse($data);
    }

    public function savedMasterConfigCurrency(Request $request)
    {

        $isSyncHalal = $request->boolean('is_save_go_halal');
        $validator = Validator::make($request->all(), [
            'id' => 'required|numeric|exists:m_currency,id',
            // Halal Go mewajibkan kurs > 0
            'nominal_currency' => 'required|numeric' . ($isSyncHalal ? '|gt:0' : ''),
            'satu_rupiah' => 'nullable|numeric',
            'is_active' => 'nullable|boolean',
            'is_save_go_halal' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }
        // 1) Simpan ke database lokal (flag is_save_go_halal hanya penanda, bukan kolom tabel)
        $savedd = $this->repo_master->CreateOrUpdate($request->all(), $request->id);

        if (!$isSyncHalal) {
            return $this->autoResponse($savedd);
        }

        // 2) Kirim kurs ke Halal Go
        $currency = DB::table('m_currency')->where('id', $request->id)->first();
        $code = $currency ? strtoupper(trim((string) $currency->code_curr)) : '';

        if ($code === '') {
            return $this->error('Kurs tersimpan di sistem, tetapi kode mata uang kosong sehingga tidak dikirim ke Halal Go.', 422);
        }

        $result = app(HalalGoService::class)->updateKurs($code, (float) $request->nominal_currency);

        if (!$result['ok']) {
            Log::error('[HalalGo] savedMasterConfigCurrency: sync kurs gagal', [
                'id' => $request->id,
                'currency' => $code,
                'kurs' => $request->nominal_currency,
                'result' => $result,
            ]);

            $detail = !empty($result['errors']) ? ' (' . implode('; ', $result['errors']) . ')' : '';

            return $this->error(
                'Kurs tersimpan di sistem, tetapi gagal dikirim ke Halal Go: ' . $result['message'] . $detail,
                422
            );
        }
        return $this->autoResponse($savedd);
    }

    public function fingByIdMaster($idMaster)
    {
        $get = $this->repo_master->find($idMaster);
        return $this->autoResponse($get);
    }

    public function fingById(Request $request)
    {
        $get = $this->repo->find(1);
        return $this->autoResponse($get);
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nominal_rupiah_1_riyal' => 'required|integer',
            //'id' => 'required|exists:config_currencies,id',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors());
        }

        $saved = $this->repo->CreateOrUpdate($request->all(), 1);
        return $this->autoResponse($saved);
    }

}
