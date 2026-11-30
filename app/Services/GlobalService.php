<?php

namespace App\Services;

use App\Models\InvoicePriceGap;
use App\Models\InvoicesAllFromXero;
use App\Models\Xero\XeroRequestUsedLimit;
use App\Models\PaymentsHistoryFix;
use App\Models\Revenue\Hotel\InvoicesHotel;
use Cache;
use DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use App\Models\LogHistory;
use Illuminate\Http\Request;
class GlobalService
{

    public function SavedInvoiceValue(
        $uuid_invoice,
        $invNumber,
        $contact_name,
        $total_xero,
        $total_local,
        $payment_return = 0
    ) {
        DB::beginTransaction();
        try {
            InvoicePriceGap::updateOrCreate(
                ['invoice_uuid' => $uuid_invoice],
                [
                    'invoice_number' => $invNumber,
                    'contact_name' => $contact_name,
                    'total_nominal_payment_xero' => $total_xero,
                    'total_nominal_payment_local' => $total_local,
                    'total_price_return' => $payment_return
                ]
            );
            DB::commit();
            Log::info("service SavedInvoiceValue berhasil tambah ke DB");
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Gagal SavedInvoiceValue $invNumber: " . $th->getMessage());
        }
    }


    public function getRatesApi(array $symbols = [])
    {
        $symbols = array_values(array_unique(array_map('strtoupper', $symbols)));

        if (!in_array('IDR', $symbols, true)) {
            $symbols[] = 'IDR';
        }

        sort($symbols);

        $cacheKey = 'currency_rates_' . md5(implode(',', $symbols));

        return Cache::remember($cacheKey, 60 * 60, function () use ($symbols) {

            $apiKey = env('KEY_CEK_CURRENCY');

            $response = Http::timeout(10)->get(
                'https://api.currencyfreaks.com/v2.0/rates/latest',
                [
                    'apikey' => $apiKey,
                    'symbols' => implode(',', $symbols),
                ]
            );

            if (!$response->successful()) {
                throw new \RuntimeException(
                    'Gagal mengambil currency rate: HTTP ' . $response->status()
                );
            }

            $rates = $response->json('rates');

            if (!is_array($rates)) {
                throw new \RuntimeException('Response currency rate tidak valid.');
            }

            return $rates;
        });
    }

    public function getTotalLocalPaymentByuuidInvoice($uuid)
    {
        $total = PaymentsHistoryFix::where('invoice_uuid', $uuid)->sum('amount');
        return $total;
    }

    public function hitungSelisih($angka1, $angka2, $presisi = 2)
    {
        // Pastikan input jadi string
        $str1 = (string) $angka1;
        $str2 = (string) $angka2;

        // Hitung pengurangan
        $hasil = bcsub($str1, $str2, $presisi);

        // Jika minus, kalikan dengan -1 agar jadi positif (absolute)
        if (bccomp($hasil, '0', $presisi) < 0) {
            $hasil = bcmul($hasil, '-1', $presisi);
        }

        return $hasil;
    }


    public function cekJenisPaketBasePagar(string $name)
    {
        if (strpos($name, '#') !== false) {
            $parts = explode('#', $name);
            if (isset($parts[1])) {
                return $parts[1];
            }
        } else {
            return 1;
        }
    }




    public function generateInvoiceHotel()
    {
        $now = Carbon::now();
        $prefix = 'INV/H/' . $now->format('Ymd') . '/';
        $lastInvoice = InvoicesHotel::where('no_invoice_hotel', 'like', $prefix . '%')
            ->orderBy('id', 'desc') // Ambil yang paling baru dibuat
            ->first();

        if (!$lastInvoice) {
            $newNumber = 1;
        } else {
            $parts = explode('/', $lastInvoice->no_invoice_hotel);
            $lastNumber = end($parts);
            $newNumber = intval($lastNumber) + 1;
        }
        $resultInvoice = $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
        return $resultInvoice;
    }

    function generateUniqueRandomStringInvoice(int $length = 6): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charLength = strlen($characters);
        $maxAttempts = 10;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {

            // random_int: cryptographically secure, karakter bisa repeat
            $result = '';
            for ($i = 0; $i < $length; $i++) {
                $result .= $characters[random_int(0, $charLength - 1)];
            }

            // Cek keunikan langsung ke kolom invoice_uuid
            $isUnique = !InvoicesAllFromXero::where('invoice_uuid', $result)->exists();

            if ($isUnique) {
                return $result; // ✅ langsung return jika unik
            }
        }

        // Sangat jarang terjadi — jika 10x masih bentrok, tambah panjang otomatis
        // daripada throw error yang mengganggu flow
        return $this->generateUniqueRandomString($length + 2);
    }

    function generateUniqueRandomString($length = 6)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $shuffled = str_shuffle($characters);
        return substr($shuffled, 0, $length);
    }

    // Contoh Hasil: "a4B9zK", "1mP2xR" (Tidak ada huruf/angka yang dobel)

    public function requestCalculationXero(int $available_min, int $avilabe_day)
    {
        $used_min = 60 - $available_min;
        $used_day = 5000 - $avilabe_day;
        $day_now = now()->format('Y-m-d');//Carbon::now()->format('Y-m-d');
        XeroRequestUsedLimit::updateOrCreate([
            'tracking_date' => $day_now,
        ], [
            'total_request_used_min' => $used_min,
            'total_request_used_day' => $used_day,
            'available_request_min' => $available_min,
            'available_request_day' => $avilabe_day,
            'tracking_date' => $day_now
        ]);

        return true;
    }

    function xeroDateToPhp($xeroDate, $format = 'Y-m-d')
    {
        if (empty($xeroDate))
            return null;
        preg_match('/\/Date\((-?\d+)/', $xeroDate, $matches);

        if (!isset($matches[1]))
            return null;
        return date($format, $matches[1] / 1000);
    }

    public function getDataAvailabeRequestXero()
    {
        $day_now = now()->format('Y-m-d');//Carbon::now()->format('Y-m-d');
        $data = XeroRequestUsedLimit::where('tracking_date', $day_now, )->first();
        return $data;
    }

    public function saveLogHistory($idUserLogin, string $action, $bowser, $ip_address, $sales_inv_id = null, $bills_id = null)
    {
        try {
            LogHistory::create([
                'created_by' => $idUserLogin,
                'user_id' => $idUserLogin,
                'ip_address' => $ip_address,
                'browser' => $bowser,
                'action' => $action,
                'salles_inv_id' => $sales_inv_id,
                'bills_id' => $bills_id,
            ]);
        } catch (\Throwable $th) {
            Log::error('Gagal simpan log history: ' . $th->getMessage());
        }
    }

    public function generateNewInvoiceNumber(): string
    {
        // Ambil semua angka dari invoice_number yang formatnya INV-[angka] murni
        $existingNumbers = InvoicesAllFromXero::selectRaw(
            "CAST(SUBSTRING_INDEX(invoice_number, '-', -1) AS UNSIGNED) as num"
        )
            ->whereRaw("invoice_number REGEXP '^INV-[0-9]+$'")
            ->pluck('num')
            ->map(fn($n) => (int) $n)
            ->filter(fn($n) => $n > 0)
            ->sort()
            ->values();

        if ($existingNumbers->isEmpty()) {
            return 'INV-0001';
        }

        // Cari angka terbesar yang masih dalam barisan berurutan (tanpa lompatan besar)
        // Lompatan > 1000 dari angka sebelumnya dianggap input manual → diabaikan
        $lastValid = 0;
        foreach ($existingNumbers as $num) {
            if ($num <= $lastValid + 1000) {
                $lastValid = $num;
            }
            // kalau loncat > 1000, skip — anggap input manual salah
        }

        $next = $lastValid + 1;

        return 'INV-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    function generateRandomCode()
    {
        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';

        $code = '';

        // 3 huruf
        for ($i = 0; $i < 3; $i++) {
            $code .= $letters[random_int(0, strlen($letters) - 1)];
        }

        // 3 angka
        for ($i = 0; $i < 3; $i++) {
            $code .= $numbers[random_int(0, strlen($numbers) - 1)];
        }

        return $code;
    }


    public function generateUniqueString(): string
    {
        $tablesToCheck = [
            'd_bills' => 'uuid_detail',
            'transaction_bank_trans_d_s' => 'uuid_detail_trans_bank',
            'item_detail_invoices' => 'uuid_detail_inv',
            'data_jamaah_xeros' => 'uuid_contact',
            'items_paket_all_from_xeros' => 'code',
            'p_bills' => 'bills_uuid_xero',
            'fee_overpays' => 'uuid_details_feeoverpay'
        ];

        do {
            $isDuplicate = false;

            // 2. Generate 5 huruf acak (Kapital)
            $letters = '';
            for ($i = 0; $i < 5; $i++) {
                $letters .= chr(rand(65, 90)); // ASCII 65-90 adalah A-Z
            }

            // 3. Generate 5 angka acak (0-9)
            $numbers = '';
            for ($i = 0; $i < 5; $i++) {
                $numbers .= rand(0, 9);
            }

            // 4. Gabungkan dan acak posisinya (agar tidak selalu huruf dulu baru angka)
            $randomString = str_shuffle($letters . $numbers);

            // 5. Pengecekan ke database
            foreach ($tablesToCheck as $table => $column) {
                // Jika string sudah ada di salah satu tabel, tandai duplicate dan hentikan pengecekan
                if (DB::table($table)->where($column, $randomString)->exists()) {
                    $isDuplicate = true;
                    break; // Keluar dari perulangan foreach, ulangi proses do-while
                }
            }

        } while ($isDuplicate);
        return $randomString;
    }

}

