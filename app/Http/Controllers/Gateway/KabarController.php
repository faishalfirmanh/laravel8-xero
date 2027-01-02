<?php

namespace App\Http\Controllers\Gateway;

use App\Http\Controllers\Controller;
use App\Services\Gateway\GatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class KabarController extends Controller
{
    public function receive(Request $request)
    {
        // 1. IP harus ada di allowlist
        if (!in_array($request->ip(), config('gateway.allowed_ips'), true)) {
            return response()->json(['error' => 'IP_NOT_ALLOWED'], 403);
        }

        // 2. X-Timestamp
        $ts = (string) $request->header('X-Timestamp');
        if (!ctype_digit($ts) || abs(time() - (int) $ts) > 120) {
            return response()->json(['error' => 'TIMESTAMP_EXPIRED'], 401);
        }

        // 3. Signature: HMAC-SHA512(key_kabar, "POST\n{path}\n{ts}\n{nonce}\n" . sha256(body))
        $path = '/api/pembayaran/kabar';
        $nonce = (string) $request->header('X-Nonce');
        $body = (string) $request->getContent();
        $key = (string) config('gateway.key_kabar');
        $expected = hash_hmac('sha512', "POST\n{$path}\n{$ts}\n{$nonce}\n" . hash('sha256', $body), $key);
        $sig = (string) $request->header('X-Signature');
        if (!hash_equals($expected, strtolower($sig))) {
            return response()->json(['error' => 'INVALID_SIGNATURE'], 401);
        }

        // 4. Nonce
        if (!Cache::add('kabar_nonce:' . $nonce, 1, 600)) {
            return response()->json(['error' => 'NONCE_USED'], 409);
        }

        $event = json_decode($body, true);
        $eventId = is_array($event) ? (isset($event['event_id']) ? $event['event_id'] : null) : null;
        $data = is_array($event) ? (isset($event['data']) && is_array($event['data']) ? $event['data'] : []) : [];
        $eventName = is_array($event) ? (isset($event['event']) ? $event['event'] : null) : null;

        // 5. event_id sudah ada -> duplicate
        if ($eventId !== null && DB::table('payment_kabar')->where('event_id', $eventId)->first()) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        // 6. Simpan baris payment_kabar (event_id & invoice_id NOT NULL di skema)
        if (!empty($eventId)) {
            $cols = Schema::getColumnListing('payment_kabar');
            $values = [
                'event_id' => $eventId,
                'invoice_id' => isset($data['invoice_id']) ? (string) $data['invoice_id'] : '',
                'body_hash' => hash('sha256', $body),
                'created_at' => now(),
            ];
            $values = array_intersect_key($values, array_flip($cols));
            DB::table('payment_kabar')->insert($values);
        }

        // 7. event invoice.paid
        if ($eventName === 'invoice.paid') {
            $invoiceId = isset($data['invoice_id']) ? $data['invoice_id'] : null;
            if (empty($invoiceId)) {
                return response()->json(['error' => 'INVALID_REQUEST'], 400);
            }
            try {
                $status = app(GatewayService::class)->sync($invoiceId);
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === 'AMOUNT_MISMATCH') {
                    return response()->json(['error' => 'AMOUNT_MISMATCH'], 422);
                }
                throw $e;
            }
            if ($status !== 'PAID') {
                return response()->json(['error' => 'VERIFICATION_PENDING'], 503);
            }
            return response()->json(['received' => true]);
        }

        return response()->json(['received' => true]);
    }
}
