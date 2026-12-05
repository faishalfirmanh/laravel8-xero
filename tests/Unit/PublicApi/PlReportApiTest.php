<?php

namespace Tests\Unit\PublicApi;

use Tests\TestCase;
use Tests\Unit\PublicApi\Concerns\PublicApiHelpers;

/**
 * Test GetV3 dan Kloter API (Laporan Profit/Loss):
 * - /getV3           → getProfitAndLostV3NoRequired
 * - /kloter/list     → getProfitAndLostV3NoRequired (KloterController sama)
 */
class PlReportApiTest extends TestCase
{
    use PublicApiHelpers;

    private const URL_GETV3   = '/api/public/getV3';
    private const URL_KLOTER  = '/api/public/kloter/list';

    // ========== AUTH TESTS ==========
    public function test_k1_getv3_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_GETV3));
    }

    public function test_k2_getv3_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_GETV3, ['key' => 'wrong']));
    }

    public function test_k1_kloter_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_KLOTER));
    }

    public function test_k2_kloter_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_KLOTER, ['key' => 'wrong']));
    }

    // ========== VALIDATION TESTS ==========
    // Regex: /^(all|0?[1-9]|1[0-2])$/
    public function test_v1_getv3_month_invalid(): void
    {
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'month' => '0',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_getv3_month_above_twelve(): void
    {
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'month' => '13',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_getv3_month_all_accepted(): void
    {
        // month=all adalah nilai valid
        $response = $this->callApi(self::URL_GETV3, $this->params(['month' => 'all']));
        // Tidak boleh 422 atau 401 (harus lanjut ke proses atau OK)
        $this->assertTrue(in_array($response->getStatusCode(), [200, 500]));
    }

    // Regex: /^(all|\d{4})$/
    public function test_v1_getv3_year_invalid_alpha(): void
    {
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'year' => 'abcd',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_getv3_year_short(): void
    {
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'year' => '202',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_getv3_year_zero(): void
    {
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'year' => '0',
        ]));
        $response->assertStatus(422);
    }

    // Pagination
    public function test_v1_getv3_limit_zero(): void
    {
        // min: 1
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'limit' => 0,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_getv3_limit_max_exceeded(): void
    {
        // max: 100
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'limit' => 200,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_getv3_page_zero(): void
    {
        // min: 1
        $response = $this->callApi(self::URL_GETV3, $this->params([
            'page' => 0,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_kloter_month_invalid(): void
    {
        $response = $this->callApi(self::URL_KLOTER, $this->params([
            'month' => '0',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_kloter_year_invalid(): void
    {
        $response = $this->callApi(self::URL_KLOTER, $this->params([
            'year' => 'abc',
        ]));
        $response->assertStatus(422);
    }
}
