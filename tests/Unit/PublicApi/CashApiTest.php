<?php

namespace Tests\Unit\PublicApi;

use Tests\TestCase;
use Tests\Unit\PublicApi\Concerns\PublicApiHelpers;

/**
 * Test Cash Summary API:
 * - /cash/summary          → getCashSummaryByDateType
 * - /cash/list-bill        → getCashUnpaidListByDateType
 * - /cash/list-out         → getCashExpenseListByDateType
 */
class CashApiTest extends TestCase
{
    use PublicApiHelpers;

    private const URL_SUMMARY  = '/api/public/cash/summary';
    private const URL_BILL     = '/api/public/cash/list-bill';
    private const URL_EXPENSE  = '/api/public/cash/list-out';

    // ========== AUTH TESTS ==========
    public function test_k1_summary_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_SUMMARY));
    }

    public function test_k2_summary_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_SUMMARY, ['key' => 'bad-key']));
    }

    public function test_k1_bill_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_BILL));
    }

    public function test_k2_bill_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_BILL, ['key' => 'bad-key']));
    }

    public function test_k1_expense_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_EXPENSE));
    }

    public function test_k2_expense_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_EXPENSE, ['key' => 'bad-key']));
    }

    // ========== VALIDATION TESTS ==========
    public function test_v1_summary_filter_waktu_invalid(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, $this->params([
            'filter_waktu' => 'tgl_berangkat',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_summary_date_to_earlier(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, $this->params([
            'date_from' => '2026-12-15',
            'date_to'   => '2026-12-01',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_summary_invalid_date(): void
    {
        $response = $this->callApi(self::URL_SUMMARY, $this->params([
            'date_from' => 'not-a-date',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_bill_page_negative(): void
    {
        $response = $this->callApi(self::URL_BILL, $this->params([
            'page' => -1,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_bill_limit_zero(): void
    {
        $response = $this->callApi(self::URL_BILL, $this->params([
            'limit' => 0,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_bill_keyword_not_string(): void
    {
        $response = $this->callApi(self::URL_BILL, $this->params([
            'keyword' => 123,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_expense_filter_waktu_invalid(): void
    {
        // Cash hanya terima tgl_bayar/tgl_faktur
        $response = $this->callApi(self::URL_EXPENSE, $this->params([
            'filter_waktu' => 'tgl_berangkat',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_expense_date_order_invalid(): void
    {
        $response = $this->callApi(self::URL_EXPENSE, $this->params([
            'date_from' => '2026-12-31',
            'date_to'   => '2026-12-01',
        ]));
        $response->assertStatus(422);
    }
}
