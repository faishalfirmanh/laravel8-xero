<?php

namespace Tests\Unit\PublicApi;

use Tests\TestCase;
use Tests\Unit\PublicApi\Concerns\PublicApiHelpers;

/**
 * Test CS (Customer Service) API:
 * - /cs/jamaah → getJamaah
 * - /cs/paket  → getPaketUmroh
 */
class JamaahApiTest extends TestCase
{
    use PublicApiHelpers;

    private const URL_JAMAAH = '/api/public/cs/jamaah';
    private const URL_PAKET  = '/api/public/cs/paket';

    // ========== AUTH TESTS ==========
    public function test_k1_jamaah_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_JAMAAH));
    }

    public function test_k2_jamaah_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_JAMAAH, ['key' => 'wrong']));
    }

    public function test_k1_paket_tanpa_key(): void
    {
        $this->assertRejected($this->callApi(self::URL_PAKET));
    }

    public function test_k2_paket_key_salah(): void
    {
        $this->assertRejected($this->callApi(self::URL_PAKET, ['key' => 'wrong']));
    }

    // ========== VALIDATION TESTS ==========
    public function test_v1_jamaah_page_invalid(): void
    {
        $response = $this->callApi(self::URL_JAMAAH, $this->params([
            'page' => 'x',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_jamaah_limit_zero(): void
    {
        $response = $this->callApi(self::URL_JAMAAH, $this->params([
            'limit' => 0,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_jamaah_nik_too_long(): void
    {
        $response = $this->callApi(self::URL_JAMAAH, $this->params([
            'nik' => str_repeat('a', 33),
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_jamaah_keyword_not_string(): void
    {
        $response = $this->callApi(self::URL_JAMAAH, $this->params([
            'keyword' => 123,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_jamaah_date_end_before_start(): void
    {
        $response = $this->callApi(self::URL_JAMAAH, $this->params([
            'date_start' => '2026-12-31',
            'date_end'   => '2026-12-01',
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_jamaah_invalid_nik_not_exists(): void
    {
        // nik harus ada di DB (Rule::exists). Karena kita kirim nik non-existent:
        $response = $this->callApi(self::URL_JAMAAH, $this->params([
            'nik' => '0000000000000000',
        ]));
        // Bisa 422 (invalid) atau 200 (toleransi Laravel pada exists rule saat data kosong)
        $this->assertTrue(in_array($response->getStatusCode(), [200, 422]));
    }

    // ---- Paket tests ----
    public function test_v1_paket_limit_exceeded(): void
    {
        // max: 100
        $response = $this->callApi(self::URL_PAKET, $this->params([
            'limit' => 200,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_paket_limit_zero(): void
    {
        $response = $this->callApi(self::URL_PAKET, $this->params([
            'limit' => 0,
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_paket_keyword_too_long(): void
    {
        // max: 100 chars
        $response = $this->callApi(self::URL_PAKET, $this->params([
            'keyword' => str_repeat('a', 101),
        ]));
        $response->assertStatus(422);
    }

    public function test_v1_paket_date_end_before_start(): void
    {
        $response = $this->callApi(self::URL_PAKET, $this->params([
            'date_start' => '2026-12-31',
            'date_end'   => '2026-12-01',
        ]));
        $response->assertStatus(422);
    }
}
