<?php

namespace Tests\Unit\PublicApi\Concerns;

trait PublicApiHelpers
{
    protected function setUp(): void
    {
        parent::setUp();

        // Debug dimatikan agar stack trace tidak bocor ke respons.
        config(['app.debug' => false]);
    }

    protected function validKey(): string
    {
        $key = getenv('API_PUBLIC_KEY');
        if ($key === false || $key === '') {
            $this->fail('API_PUBLIC_KEY belum di-export');
        }

        return $key;
    }

    protected function params(array $extra = []): array
    {
        return array_merge(['key' => $this->validKey()], $extra);
    }

    /**
     * Helper untuk membuat request API.
     */
    protected function callApi(string $url, array $params = [], bool $asJsonBody = false)
    {
        if ($asJsonBody) {
            return $this->json('GET', $url, $params);
        }

        return $this->getJson($url . '?' . http_build_query($params));
    }

    /**
     * Helper untuk cek apakah request ditolak (status != 200).
     */
    protected function assertRejected(\Illuminate\Testing\TestResponse $response): void
    {
        $this->assertNotEquals(
            200,
            $response->getStatusCode(),
            'Endpoint harus menolak permintaan tanpa/salah key.'
        );
    }
}
