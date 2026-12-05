<?php

namespace Tests\Unit\PublicApi;

use Tests\TestCase;
use Tests\Unit\PublicApi\Concerns\PublicApiHelpers;

/**
 * Test Online / Retail API:
 * - /online/summary   → getTransferSummaryByDateType
 * - /online/list      → getTransferListByDateType
 */
class OnlineApiTest extends TestCase
{
    use PublicApiHelpers;

    private const URL_SUMMARY = '/api/public/online/summary';
    private const URL_LIST    = '/api/public/online/list';

    // ========== AUTH TESTS ==========
    public function test_k1_summary_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_SUMMARY));
    }

    public function test_k2_summary_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_SUMMARY, ['key' => 'bad']));
    }

    public function test_k1_list_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_LIST));
    }

    public function test_k2_list_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_LIST, ['key' => 'bad']));
    }

    // ========== VALIDATION TESTS ==========
    public function test_v1_summary_filter_waktu_invalid(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, $this->params([
            'filter_waktu' => 'tgl_lahir', // tidak valid
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_summary_date_order_invalid(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, $this->params([
            'date_from' => '2026-12-15',
            'date_to'   => '2026-12-01',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_list_page_invalid(): void
    {
        $response = $this->callApi(self::URL_LIST, $this->params([
            'page' => 'abc',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_list_limit_zero(): void
    {
        $response = $this->callApi(self::URL_LIST, $this->params([
            'limit' => 0,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_list_keyword_not_string(): void
    {
        $response = $this->callApi(self::URL_LIST, $this->params([
            'keyword' => 999,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_list_filter_waktu_invalid(): void
    {
        $response = $this->callApi(self::URL_LIST, $this->params([
            'filter_waktu' => 'tgl_daftar', // tidak valid
        ]));
        $response->assertStatus(422);
    }
}
