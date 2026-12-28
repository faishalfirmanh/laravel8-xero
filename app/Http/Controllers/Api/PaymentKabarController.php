<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Gateway\GatewayClient;
use App\Services\Gateway\GatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentKabarController extends Controller
{
    public function __invoke(Request $request, GatewayClient $client, GatewayService $service)
    {
        $response = $this->process($request, $client, $service);
        Log::info('gateway kabar', [
            'ip' => $request->server('REMOTE_ADDR'),
            'status' => $response->getStatusCode(),
            'body' => substr($request->getContent(), 0, 2000),
        ]);

        return $response;
    }

    private function process(Request $request, GatewayClient $client, GatewayService $service)
    {
        if (!in_array($request->server('REMOTE_ADDR'), config('gateway.allowed_ips'), true)) {
            return $this->reject(403, 'IP_NOT_ALLOWED');
        }
        $key = (string) config('gateway.key_kabar');
        if (strlen($key) < 32) {
            return $this->reject(503, 'SERVICE_PAUSED');
        }

        $time = (string) $request->header('X-Timestamp');
        $nonce = (string) $request->header('X-Nonce');
        $body = (string) $request->getContent();
        if (!ctype_digit($time) || abs(time() - (int) $time) > 120) {
            return $this->reject(401, 'TIMESTAMP_EXPIRED');
        }
        if (strlen($body) > 65536 || strlen($nonce) < 16 || strlen($nonce) > 128) {
            return $this->reject(400, 'INVALID_REQUEST');
        }
        $expected = $client->sign($key, ['POST', $request->getRequestUri(), $time, $nonce, hash('sha256', $body)]);
        if (!hash_equals($expected, (string) $request->header('X-Signature'))) {
            return $this->reject(401, 'INVALID_SIGNATURE');
        }
        if (!DB::table('payment_nonces')->insertOrIgnore(['nonce' => $nonce, 'created_at' => now()])) {
            return $this->reject(409, 'NONCE_USED');
        }

        $event = json_decode($body, true);
        $eventId = $event['event_id'] ?? '';
        $data = $event['data'] ?? [];
        if (
            ($event['event'] ?? '') !== 'invoice.paid' || !is_string($eventId) || $eventId === ''
            || strlen($eventId) > 100 || empty($data['invoice_id'])
        ) {
            return $this->reject(400, 'INVALID_REQUEST');
        }

        $seen = DB::table('payment_kabar')->where('event_id', $eventId)->first();
        if ($seen) {
            return $seen->body_hash === hash('sha256', $body)
                ? response()->json(['received' => true, 'duplicate' => true])
                : $this->reject(409, 'IDEMPOTENCY_CONFLICT');
        }

        $row = DB::table('payment_invoices')->where('invoice_id', $data['invoice_id'])->first();
        if (!$row || (int) ($data['amount'] ?? 0) !== (int) $row->amount || ($data['currency'] ?? '') !== $row->currency) {
            Log::error('gateway: kabar tidak cocok', ['event_id' => $eventId]);
            return $this->reject(422, 'AMOUNT_MISMATCH');
        }

        try {
            $status = $service->sync($row->invoice_id);
        } catch (\Throwable $e) {
            report($e);
            return $this->reject(503, 'VERIFICATION_PENDING');
        }
        if ($status === 'PENDING') {
            return $this->reject(503, 'VERIFICATION_PENDING');
        }

        DB::table('payment_kabar')->insertOrIgnore([
            'event_id' => $eventId,
            'invoice_id' => $row->invoice_id,
            'body_hash' => hash('sha256', $body),
            'created_at' => now(),
        ]);

        return response()->json(['received' => true]);
    }

    private function reject(int $status, string $error)
    {
        return response()->json(['error' => $error], $status);
    }
}