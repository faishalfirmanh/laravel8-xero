<?php

namespace App\Services\Chat\Visa;

class VisaPricingDefaults
{
    public static function configDefinitions()
    {
        return [
            'visa_only_publish_usd' => [
                'label' => 'Tarif Visa Only (Publish / Buka)', 'numeric_value' => 130.00, 'value_text' => null,
                'unit' => 'USD', 'category' => 'visa_only', 'notes' => 'Harga buka awal Visa Only per pax (Email #357).',
            ],
            'visa_only_nego_step1_usd' => [
                'label' => 'Tarif Visa Only (Nego Tahap 1)', 'numeric_value' => 127.00, 'value_text' => null,
                'unit' => 'USD', 'category' => 'visa_only', 'notes' => 'Harga turun tahap 1 saat customer menawar.',
            ],
            'visa_only_floor_usd' => [
                'label' => 'Tarif Visa Only (Batas Terendah / Promo)', 'numeric_value' => 123.00, 'value_text' => null,
                'unit' => 'USD', 'category' => 'visa_only', 'notes' => 'Batas bawah negosiasi & harga promo Visa Only.',
            ],
            'visa_only_promo_active' => [
                'label' => 'Aktifkan Harga Promo Langsung Visa Only (123 USD)', 'numeric_value' => 0.00, 'value_text' => '0',
                'unit' => 'FLAG', 'category' => 'mode', 'notes' => '0 = Reguler (130->123 nego); 1 = Promo langsung 123 USD.',
            ],
            'bus_pricing_mode' => [
                'label' => 'Skema Harga Visa + Bus Aktif', 'numeric_value' => null, 'value_text' => 'regular',
                'unit' => 'MODE', 'category' => 'mode', 'notes' => 'regular = Tabel 3 Des 26; promo = Poster 35/40/45.',
            ],
            'brn_two_cities_sar_per_pax_day' => [
                'label' => 'Tarif BRN 2 Kota (Makkah & Madinah)', 'numeric_value' => 5.00, 'value_text' => null,
                'unit' => 'SAR/pax/hari', 'category' => 'brn', 'notes' => 'Makkah 5 SAR & Madinah 5 SAR jika 2 kota.',
            ],
            'brn_single_city_sar_per_pax_day' => [
                'label' => 'Tarif BRN 1 Kota Saja', 'numeric_value' => 10.00, 'value_text' => null,
                'unit' => 'SAR/pax/hari', 'category' => 'brn', 'notes' => 'Jika hanya 1 kota saja maka 10 SAR/pax/hari.',
            ],
            'default_kurs_usd_idr' => [
                'label' => 'Fallback Kurs USD ke IDR', 'numeric_value' => 16500.00, 'value_text' => null,
                'unit' => 'IDR', 'category' => 'kurs', 'notes' => 'Dipakai jika USD belum ada di m_currency.',
            ],
            'default_kurs_sar_idr' => [
                'label' => 'Fallback Kurs SAR ke IDR', 'numeric_value' => 4900.00, 'value_text' => null,
                'unit' => 'IDR', 'category' => 'kurs', 'notes' => 'Dipakai jika SAR belum ada di m_currency.',
            ],
            'cs_pic_name' => [
                'label' => 'Nama Admin / PIC Visa', 'numeric_value' => null, 'value_text' => 'Raiza',
                'unit' => 'TEXT', 'category' => 'contact', 'notes' => 'PIC bagian Visa untuk eskalasi order.',
            ],
            'cs_pic_phone' => [
                'label' => 'Nomor WhatsApp PIC Visa', 'numeric_value' => null, 'value_text' => '6289682053296',
                'unit' => 'PHONE', 'category' => 'contact', 'notes' => 'Format 628xxx tanpa +.',
            ],
            'company_name' => [
                'label' => 'Nama Perusahaan', 'numeric_value' => null, 'value_text' => 'PT. An Namiroh Travelindo',
                'unit' => 'TEXT', 'category' => 'contact', 'notes' => 'Nama perusahaan pada header & broadcast.',
            ],
            'human_takeover_minutes' => [
                'label' => 'Durasi Pause Bot Saat Admin Takeover', 'numeric_value' => 60.00, 'value_text' => null,
                'unit' => 'MENIT', 'category' => 'bot', 'notes' => '0 = pause permanen sampai diaktifkan kembali.',
            ],
            'requirements_json' => [
                'label' => 'Daftar Persyaratan Pengajuan Visa', 'numeric_value' => null,
                'value_text' => json_encode([
                    'Scan Passport (format JPEG jelas)', 'Tiket pesawat PP',
                    'Booking Hotel Resmi Nusuk (BRN)', 'Manifest + Paket Info', 'Full payment',
                ], JSON_UNESCAPED_UNICODE),
                'unit' => 'JSON', 'category' => 'content', 'notes' => 'Persyaratan resmi Visa Umroh 1448 H.',
            ],
            'group_links_json' => [
                'label' => 'Link Grup & Saluran WhatsApp Promo', 'numeric_value' => null,
                'value_text' => json_encode([
                    'GRUP 1' => 'https://chat.whatsapp.com/JlWroRQiUMS7zV3FMZDGsu',
                    'GRUP 2' => 'https://chat.whatsapp.com/KEWwxeKcwiSGYkR0rYMJPX',
                    'GRUP 3' => 'https://chat.whatsapp.com/Fi4IpuneWHa1cxhnCOkzns',
                    'GRUP 4' => 'https://chat.whatsapp.com/JwNiZGfAQ08BHJvY0GaZ7k',
                    'JOIN SALURAN' => 'https://whatsapp.com/channel/0029Vb9pKr6DzgT86HT6NK45',
                ], JSON_UNESCAPED_UNICODE),
                'unit' => 'JSON', 'category' => 'content', 'notes' => 'Link grup promo WA.',
            ],
        ];
    }

    public static function busRateTiers()
    {
        $regularSingle = [
            15 => 159, 16 => 157, 17 => 154, 18 => 152, 19 => 150,
            20 => 148, 21 => 146, 22 => 144, 23 => 143, 24 => 141,
            25 => 140, 26 => 139, 27 => 138, 28 => 137, 29 => 136,
            30 => 136, 31 => 135, 32 => 134, 33 => 133, 34 => 133,
            35 => 132,
        ];

        $tiers = [];
        foreach ($regularSingle as $pax => $price) {
            $tiers[] = [
                'rate_scheme' => 'regular', 'min_pax' => $pax, 'max_pax' => $pax,
                'price_usd_per_pax' => (float) $price, 'effective_label' => 'VISA UPDATE 3 DES 26',
                'notes' => $pax . ' pax',
            ];
        }

        $tiers[] = ['rate_scheme' => 'regular', 'min_pax' => 36, 'max_pax' => 39, 'price_usd_per_pax' => 131.0, 'effective_label' => 'VISA UPDATE 3 DES 26', 'notes' => 'Tier grup 35-39 pax'];
        $tiers[] = ['rate_scheme' => 'regular', 'min_pax' => 40, 'max_pax' => 44, 'price_usd_per_pax' => 130.0, 'effective_label' => 'VISA UPDATE 3 DES 26', 'notes' => 'Tier grup 40-44 pax'];
        $tiers[] = ['rate_scheme' => 'regular', 'min_pax' => 45, 'max_pax' => 49, 'price_usd_per_pax' => 129.0, 'effective_label' => 'VISA UPDATE 3 DES 26', 'notes' => 'Tier grup 45-49 pax'];
        $tiers[] = ['rate_scheme' => 'regular', 'min_pax' => 50, 'max_pax' => 50, 'price_usd_per_pax' => 128.0, 'effective_label' => 'VISA UPDATE 3 DES 26', 'notes' => 'Tier grup 50 pax'];

        // Promo Poster (Email #357 Image 4)
        $tiers[] = ['rate_scheme' => 'promo', 'min_pax' => 35, 'max_pax' => 39, 'price_usd_per_pax' => 130.0, 'effective_label' => 'PROMO VISA 1448H', 'notes' => 'Promo min 35 pax'];
        $tiers[] = ['rate_scheme' => 'promo', 'min_pax' => 40, 'max_pax' => 44, 'price_usd_per_pax' => 129.0, 'effective_label' => 'PROMO VISA 1448H', 'notes' => 'Promo min 40 pax'];
        $tiers[] = ['rate_scheme' => 'promo', 'min_pax' => 45, 'max_pax' => 50, 'price_usd_per_pax' => 128.0, 'effective_label' => 'PROMO VISA 1448H', 'notes' => 'Promo min 45 pax'];

        return $tiers;
    }
}
