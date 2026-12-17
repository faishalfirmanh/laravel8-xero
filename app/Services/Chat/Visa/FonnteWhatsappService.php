<?php

namespace App\Services\Chat\Visa;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteWhatsappService
{
    public function resolveToken($deviceNumber = null)
    {
        $devices = config('fonnte.devices', []);
        if ($deviceNumber && is_array($devices)) {
            $cleanDevice = preg_replace('/[^0-9]/', '', (string) $deviceNumber);
            foreach ($devices as $devKey => $token) {
                if (!$devKey || !$token) {
                    continue;
                }
                $cleanKey = preg_replace('/[^0-9]/', '', (string) $devKey);
                if ($cleanKey === $cleanDevice || substr($cleanKey, -10) === substr($cleanDevice, -10)) {
                    return $token;
                }
            }
        }

        $visaSpecific = env('FONNTE_TOKEN_VISA');
        if (!empty($visaSpecific)) {
            return $visaSpecific;
        }

        return config('fonnte.default_token') ?: env('FONNTE_TOKEN');
    }

    public function sendText($targetPhone, $message, $deviceNumber = null)
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $targetPhone);
        if (strpos($phone, '0') === 0) {
            $phone = '62' . substr($phone, 1);
        }

        $token = $this->resolveToken($deviceNumber);
        if (empty($token) || empty($phone)) {
            Log::warning('FonnteWhatsappService: token atau nomor tujuan kosong', [
                'phone'      => $phone,
                'has_token'  => !empty($token),
                'device'     => $deviceNumber,
            ]);
            return [
                'sent'   => false,
                'reason' => empty($token) ? 'FONNTE_TOKEN belum dikonfigurasi' : 'Nomor tujuan kosong',
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['Authorization' => $token])
                ->post('https://api.fonnte.com/send', [
                    'target'      => $phone,
                    'message'     => $message,
                    'countryCode' => '62',
                ]);

            return [
                'sent'   => $response->successful(),
                'status' => $response->status(),
                'body'   => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('FonnteWhatsappService send error: ' . $e->getMessage());
            return [
                'sent'   => false,
                'reason' => $e->getMessage(),
            ];
        }
    }
}
