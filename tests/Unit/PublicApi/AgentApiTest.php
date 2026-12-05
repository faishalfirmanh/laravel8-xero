<?php

namespace Tests\Unit\PublicApi;

use Tests\TestCase;
use Tests\Unit\PublicApi\Concerns\PublicApiHelpers;

/**
 * Test Agent API:
 * - /agen/summary → getCoaPaketPaymentSummaryV2
 * - /agen/list    → getInvoiceByPaketArrival
 *
 * Note: AgentApiController punya hardcoded key check di dalam method-nya.
 * Jadi auth test akan work lebih baik daripada endpoint lain yang bergantung middleware.
 */
class AgentApiTest extends TestCase
{
    use PublicApiHelpers;

    private const URL_SUMMARY = '/api/public/agen/summary';
    private const URL_LIST    = '/api/public/agen/list';

    // ========== AUTH TESTS ==========
    public function test_k1_summary_tanpa_key(): void
    {
        // AgentApiController langsung cek key di method: $request->get('key') !== 'TubrukGajah2019'
        $response = $this->callApi(self::URL_SUMMARY);
        // Tanpa key → should return 401 dari controller
        $response->assertStatus(401);
    }

    public function test_k2_summary_key_salah(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, ['key' => 'agent-wrong-key']);
        $response->assertStatus(401);
    }

    public function test_k1_list_tanpa_key(): void
    {
        $response = $this->callApi(self::URL_LIST);
        $response->assertStatus(401);
    }

    public function test_k2_list_key_salah(): void
    {
        $response = $this->callApi(self::URL_LIST, ['key' => 'wrong']);
        $response->assertStatus(401);
    }

    // ========== VALIDATION TESTS ==========
    public function test_v1_summary_date_format_invalid(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, $this->params([
            'date_from' => 'invalid-format',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_summary_date_to_before_from(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, $this->params([
            'date_from' => '2026-12-31',
            'date_to'   => '2026-12-01',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_list_date_invalid(): void
    {
        $response = $this->callApi(self::URL_LIST, $this->params([
            'date_from' => 'not-date',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_list_page_negative(): void
    {
        $response = $this->callApi(self::URL_LIST, $this->params([
            'page' => -5,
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
}
