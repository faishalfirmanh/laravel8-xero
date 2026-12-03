<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Hotel\HotelSupplier;
use App\Models\Hotel\HotelAllocation;
use App\Models\Hotel\HotelVendorPayment;
use Illuminate\Support\Facades\DB;
use Exception;

class CleanMasterSuppliersSeeder extends Seeder
{
    /**
     * Run the database seeders for the 23 Clean Master Vendors (Saudi Arabia)
     */
    public function run()
    {
        DB::beginTransaction();
        try {
            // Master 23 Vendor Resmi tanpa angka
            $canonicalVendors = [
                'ALIF_BUROQ'          => ['name' => 'ALIF BUROQ', 'alias' => ['ALIF', 'BUROQ', 'ALIF-BUROQ', 'ALIF BUROQ']],
                'BINTANG_GLOBAL'      => ['name' => 'BINTANG GLOBAL (BG)', 'alias' => ['BG', 'BINTANG GLOBAL', 'BINTANG']],
                'VILLA_RETAJ'         => ['name' => 'NIDA UTAMA - VILLA RETAJ', 'alias' => ['NIDA UTAMA', 'VILLA RETAJ', 'RETAJ']],
                'MERAJ_AL_DIYAFA'     => ['name' => 'MERAJ AL DIYAFA', 'alias' => ['MERAJ', 'MERAJ AL DIYAFA', 'DIYAFA']],
                'MAWAKEB'             => ['name' => 'MAWAKEB', 'alias' => ['MAWAKEB', 'MAWAKIB']],
                'ALMISKHA_MR_SAAD'    => ['name' => 'ALMISKHA GOLDEN - MR SAAD', 'alias' => ['ALMISKHA', 'MR SAAD', 'SAAD']],
                'ASTON'               => ['name' => 'ASTON', 'alias' => ['ASTON']],
                'MALIKA'              => ['name' => 'MALIKA', 'alias' => ['MALIKA']],
                'DIYAR_AL_DIWANIYAH'  => ['name' => 'DIYAR AL DIWANIYAH', 'alias' => ['DIYAR', 'DIWANIYAH', 'DIYAR AL DIWANIYAH']],
                'ABU_AHMAD'           => ['name' => 'RS VILLA - ABU AHMAD', 'alias' => ['RS VILLA', 'ABU AHMAD', 'RS ABU AHMAD']],
                'HIJRAH_GOLDEN'       => ['name' => 'HIJRAH GOLDEN', 'alias' => ['HIJRAH GOLDEN', 'HIJRAH']],
                'ELROWAD_KUNUZ'       => ['name' => 'MAYSAN - ELROWAD - KUNUZ', 'alias' => ['ELROWAD', 'MAYSAN', 'KUNUZ', 'ELROWAD-KUNUZ']],
                'TAWAF_AHLAM'         => ['name' => 'TAWAF - ANGHOM - AHLAM GOLDEN', 'alias' => ['TAWAF', 'ANGHOM', 'AHLAM', 'AHLAM GOLDEN']],
                'MANAZIL_RAFIDZIN'    => ['name' => 'MANAZIL RAFIDZIN - GLOBAL FULCRUM', 'alias' => ['RAFIDZIN', 'GLOBAL FULCRUM', 'FULCRUM']],
                'AL_BAYAN'            => ['name' => 'AL BAYAN AL-DHAHABI', 'alias' => ['AL BAYAN', 'DHAHABI']],
                'MIDHAL_AL_AEZZ'      => ['name' => 'MIDHAL AL AEZZ', 'alias' => ['MIDHAL', 'MIDHAL AL AEZZ', 'MIDHAL AL AEZ']],
                'BASANBOL'            => ['name' => 'DREAM INDO - BASANBOL', 'alias' => ['BASANBOL', 'DREAM INDO']],
                'BUNDA_RISMA'         => ['name' => 'MANAZIL WISAM - BUNDA RISMA', 'alias' => ['BUNDA RISMA', 'WISAM', 'MANAZIL WISAM']],
                'RAFA_HANDLING'       => ['name' => 'RAFA HANDLING', 'alias' => ['RAFA', 'RAFA HANDLING']],
                'YAQUT_ATTALAYE'      => ['name' => 'MR-MUHAMMAD - YAQUT ATTALAYE', 'alias' => ['YAQUT', 'YAQUT ATTALAYE', 'MR MUHAMMAD', 'MR-MUHAMMAD']],
                'BAKKAH_STAR'         => ['name' => 'BAKKAH STAR', 'alias' => ['BAKKAH STAR', 'BAKKAH']],
                'RAHA_HANDLING'       => ['name' => 'RAHA HANDLING', 'alias' => ['RAHA', 'RAHA MADINAH', 'RAHA HANDLING', 'RAHA JUN- JUL', 'RAHA AUG 26']],
                'TAIBA'               => ['name' => 'MR AZHAR - TAIBA', 'alias' => ['TAIBA', 'MR AZHAR']],
            ];

            // 1. Simpan/update 23 vendor master
            $canonicalIds = [];
            foreach ($canonicalVendors as $code => $data) {
                $sup = HotelSupplier::updateOrCreate(
                    ['supplier_code' => $code],
                    [
                        'name'      => $data['name'],
                        'is_active' => true,
                    ]
                );
                $canonicalIds[$code] = $sup->id;
            }

            // 2. Remap seluruh alokasi hotel ke 23 vendor resmi
            $allocations = HotelAllocation::all();
            foreach ($allocations as $a) {
                $rawText = strtoupper($a->voucher_number . ' ' . $a->remarks . ' ' . ($a->supplier ? $a->supplier->name : ''));

                // Ekstrak nomor voucher jika ada angka
                if (preg_match('/([0-9]{2,10}|CONF[\-0-9A-Z]*|BR[\-_0-9A-Z]+)/i', $rawText, $vm)) {
                    $voucherOnly = $vm[1];
                    if (empty($a->voucher_number) || strlen($a->voucher_number) > 30) {
                        $a->voucher_number = $voucherOnly;
                    }
                }

                $matchedSupId = null;
                foreach ($canonicalVendors as $code => $data) {
                    foreach ($data['alias'] as $al) {
                        if (preg_match('/\b' . preg_quote($al, '/') . '\b/i', $rawText)) {
                            $matchedSupId = $canonicalIds[$code];
                            break 2;
                        }
                    }
                }

                $a->supplier_id = $matchedSupId;
                $a->save();
            }

            // 3. Remap seluruh pembayaran vendor
            $payments = HotelVendorPayment::all();
            foreach ($payments as $p) {
                $rawText = strtoupper($p->remarks . ' ' . ($p->supplier ? $p->supplier->name : '') . ' ' . $p->payment_reference);
                $matchedSupId = null;
                foreach ($canonicalVendors as $code => $data) {
                    foreach ($data['alias'] as $al) {
                        if (preg_match('/\b' . preg_quote($al, '/') . '\b/i', $rawText)) {
                            $matchedSupId = $canonicalIds[$code];
                            break 2;
                        }
                    }
                }

                if ($matchedSupId) {
                    $p->supplier_id = $matchedSupId;
                    $p->save();
                }
            }

            // 4. Hapus supplier duplikat / yang memiliki angka dalam kode yang tidak terpakai
            $allSuppliers = HotelSupplier::all();
            $deletedCount = 0;
            foreach ($allSuppliers as $s) {
                if (!in_array($s->id, $canonicalIds)) {
                    $hasAlloc = HotelAllocation::where('supplier_id', $s->id)->exists();
                    $hasPay = HotelVendorPayment::where('supplier_id', $s->id)->exists();
                    if (!$hasAlloc && !$hasPay) {
                        $s->delete();
                        $deletedCount++;
                    }
                }
            }

            DB::commit();
            return [
                'status'           => true,
                'canonical_count'  => count($canonicalIds),
                'cleaned_suppliers'=> $deletedCount,
                'message'          => "Berhasil menormalkan master vendor menjadi " . count($canonicalIds) . " vendor resmi tanpa angka.",
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
