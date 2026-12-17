<?php

namespace App\Services\Chat\Visa;

class VisaNlpParser
{
    public function parse($message, array $ctx = [])
    {
        $low = mb_strtolower(trim((string) $message), 'UTF-8');
        $res = [
            'intent' => 'general', 'service_type' => null, 'include_bus' => null,
            'pax_count' => null, 'makkah_days' => null, 'madinah_days' => null,
            'offered_price_usd' => null, 'wants_negotiate' => false,
            'wants_requirements' => false, 'wants_order' => false,
            'wants_reset' => false, 'wants_table' => false, 'wants_price' => false,
        ];

        if (preg_match('/\b(reset|ulang|mulai baru|ganti layanan|menu awal)\b/i', $low)) {
            $res['wants_reset'] = true;
            $res['intent'] = 'reset';
            return $res;
        }

        $res['wants_requirements'] = (bool) preg_match('/\b(syarat|persyaratan|dokumen|berkas|cara daftar|prosedur)\b/i', $low);
        $res['wants_order'] = (bool) preg_match('/\b(order|jadi|lanjut|booking|book|daftar|bayar|transfer|tf|deal|setuju|hubungi admin|hubungi cs|raiza|japri|invoice)\b/i', $low);
        $res['wants_negotiate'] = (bool) preg_match('/\b(nego|kurang|diskon|potongan|mahal|kemahalan|turun|mentok|nett|net|harga agen|harga khusus|promo|best price|tawar)\b/i', $low);
        $res['wants_table'] = (bool) preg_match('/\b(tabel|daftar harga|pricelist|price list|list harga)\b/i', $low);
        $res['wants_price'] = (bool) preg_match('/\b(tarif|harga|biaya|berapa|brp|rate|cek harga)\b/i', $low);

        if (preg_match('/\b(1[0-5]\d)\s*(?:usd|\$|dolar|dollar)\b/i', $low, $pm)) {
            $res['offered_price_usd'] = (float) $pm[1];
            $res['wants_negotiate'] = true;
        } elseif (preg_match('/\b(?:bisa|tawar|nego|jadi|minta|kasih)\s+(1[0-5]\d)\b/i', $low, $pm2)) {
            $res['offered_price_usd'] = (float) $pm2[1];
            $res['wants_negotiate'] = true;
        }

        $this->extractServiceAndDays($low, $ctx, $res);
        $this->extractPaxAndIntent($low, $ctx, $res);
        return $res;
    }

    protected function extractServiceAndDays($low, array $ctx, array &$res)
    {
        $hasBrn = (bool) preg_match('/\b(brn|nusuk)\b/i', $low);
        $hasHotel = (bool) preg_match('/\b(hotel)\b/i', $low);
        $hasBus = (bool) preg_match('/\b(bus|bis|transport)\b/i', $low);
        $hasVisaOnly = (bool) preg_match('/\b(visa\s*(?:only|aja|saja)|cuma\s*visa|hanya\s*visa)\b/i', $low);
        $awaiting = isset($ctx['awaiting_slot']) ? $ctx['awaiting_slot'] : null;

        if ($hasBrn || $hasHotel) {
            $res['service_type'] = ($hasHotel && !$hasBrn) ? 'visa_hotel' : 'visa_brn';
            if ($hasBus) {
                $res['include_bus'] = true;
            }
        } elseif ($hasBus) {
            $res['service_type'] = 'visa_bus';
            $res['include_bus'] = true;
        } elseif ($hasVisaOnly) {
            $res['service_type'] = 'visa_only';
            $res['include_bus'] = false;
        } elseif (preg_match('/^\s*(1|visa)\s*$/i', $low)) {
            $res['service_type'] = 'visa_only';
        } elseif (preg_match('/^\s*2\s*$/i', $low) && $awaiting === 'service_type') {
            $res['service_type'] = 'visa_bus';
            $res['include_bus'] = true;
        } elseif (preg_match('/^\s*3\s*$/i', $low) && $awaiting === 'service_type') {
            $res['service_type'] = 'visa_brn';
        }

        if (preg_match('/(?:makkah|mekah|makah|mkh)\s*(?:saja|aja)?\s*[:=]?\s*(\d{1,2})\s*(?:hari|h|malam|m|mlm|day|days)\b/i', $low, $m1)) {
            $res['makkah_days'] = (int) $m1[1];
        } elseif (preg_match('/(\d{1,2})\s*(?:hari|h|malam|m|mlm|day|days)\s*(?:di\s*)?(?:makkah|mekah|makah|mkh)\b/i', $low, $m2)) {
            $res['makkah_days'] = (int) $m2[1];
        }

        if (preg_match('/(?:madinah|medinah|medina|mdn)\s*(?:saja|aja)?\s*[:=]?\s*(\d{1,2})\s*(?:hari|h|malam|m|mlm|day|days)\b/i', $low, $d1)) {
            $res['madinah_days'] = (int) $d1[1];
        } elseif (preg_match('/(\d{1,2})\s*(?:hari|h|malam|m|mlm|day|days)\s*(?:di\s*)?(?:madinah|medinah|medina|mdn)\b/i', $low, $d2)) {
            $res['madinah_days'] = (int) $d2[1];
        }

        if ($res['makkah_days'] === null && $res['madinah_days'] === null) {
            $mk = (bool) preg_match('/\b(makkah|mekah|makah)\b/i', $low);
            $md = (bool) preg_match('/\b(madinah|medinah|medina)\b/i', $low);
            if (preg_match('/(\d{1,2})\s*(?:hari|malam|day|days)\b/i', $low, $gd)) {
                $n = (int) $gd[1];
                if ($mk && !$md) {
                    $res['makkah_days'] = $n;
                    $res['madinah_days'] = 0;
                } elseif ($md && !$mk) {
                    $res['madinah_days'] = $n;
                    $res['makkah_days'] = 0;
                } elseif ($mk && $md) {
                    $res['makkah_days'] = $n;
                    $res['madinah_days'] = $n;
                } elseif (preg_match('/\b1\s*kota\b/i', $low)) {
                    $res['makkah_days'] = $n;
                    $res['madinah_days'] = 0;
                }
            }
        }
    }

    protected function extractPaxAndIntent($low, array $ctx, array &$res)
    {
        $awaiting = isset($ctx['awaiting_slot']) ? $ctx['awaiting_slot'] : null;
        if (preg_match('/(\d{1,3})\s*(?:pax|orang|org|jamaah|jemaah|peserta|seat|kursi)\b/i', $low, $px)) {
            $res['pax_count'] = (int) $px[1];
        } elseif (preg_match('/\b(?:untuk|utk|jumlah|total|rombongan)\s*(\d{1,3})\b/i', $low, $px2)) {
            $cand = (int) $px2[1];
            if ($cand >= 1 && $cand <= 500 && $cand !== $res['makkah_days'] && $cand !== $res['madinah_days']) {
                $res['pax_count'] = $cand;
            }
        } elseif ($awaiting === 'pax_count' && preg_match('/^\s*(\d{1,3})\s*$/', $low, $px3)) {
            $res['pax_count'] = (int) $px3[1];
        }

        if ($res['wants_order']) {
            $res['intent'] = 'order_handoff';
        } elseif ($res['wants_requirements'] && !$res['service_type'] && !$res['pax_count']) {
            $res['intent'] = 'requirements';
        } elseif ($res['wants_table']) {
            $res['intent'] = 'price_table';
        } elseif ($res['wants_negotiate']) {
            $res['intent'] = 'negotiate';
        } elseif ($res['service_type'] || $res['pax_count'] || $res['makkah_days'] !== null || $res['madinah_days'] !== null) {
            $res['intent'] = 'quote_request';
        } elseif ($res['wants_price']) {
            $res['intent'] = 'price_inquiry';
        } elseif (preg_match('/\b(assalam|salam|halo|hallo|hai|hi|pagi|siang|sore|malam|permisi|ust|ustadz)\b/i', $low)) {
            $res['intent'] = 'greeting';
        }
    }
}
