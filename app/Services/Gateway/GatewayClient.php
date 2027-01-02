<?php

namespace App\Services\Gateway;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GatewayClient
{
    public function send(string $method, string $path, string $body = '', array $headers = [])
    {
        $key = (string) config('gateway.key_request');
        $time = (string) time();
        $nonce = bin2hex(random_bytes(16));

        $headers += [
            'Accept' => 'application/json',
            'X-Client-Id' => config('gateway.client_id'),
            'X-Timestamp' => $time,
            'X-Nonce' => $nonce,
            'X-Signature' => $this->sign($key, [$method, $path, $time, $nonce, hash('sha256', $body)]),
        ];

        // Paksa IPv4: IP yang didaftarkan di sandbox adalah IPv4 server; egress IPv6 ditolak.
        $request = Http::withHeaders($headers)->timeout(15)
            ->withOptions(['force_ip_resolve' => 'v4', 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]]);
        if ($body !== '') {
            $request = $request->withBody($body, 'application/json');
        }
        $response = $request->send($method, rtrim(config('gateway.base_url'), '/') . $path);

        // jawaban 2xx tanpa tanda tangan sah dianggap tidak ada
        if ($response->successful()) {
            $at = (string) $response->header('X-Timestamp');
            $expected = $this->sign($key, [$response->status(), $path, $at, $nonce, hash('sha256', $response->body())]);
            if (abs(time() - (int) $at) > 120 || !hash_equals($expected, (string) $response->header('X-Signature'))) {
                throw new RuntimeException('Tanda tangan jawaban server pembayaran tidak sah');
            }
        }

        return $response;
    }

    public function sign(string $key, array $parts): string
    {
        return hash_hmac('sha512', implode("\n", $parts), $key);
    }
}