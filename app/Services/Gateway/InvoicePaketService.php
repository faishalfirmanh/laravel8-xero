<?php

namespace App\Services\Gateway;

use App\Http\Repository\MasterData\DataJamaahXeroRepository;
use App\Models\GoHalal\PaketUmroh;
use App\Models\GoHalal\PaketUmrohJamaah;
use App\Models\InvoicesAllFromXero;
use App\Models\ItemsPaketAllFromXero;
use App\Models\MasterData\BrandingThemes;
use App\Models\MasterData\ItemDetailInvoices;
use App\Models\Transaction\TransactionAllCoa;
use App\Services\GlobalService;
use App\Services\Jamaah\JamaahContactResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoicePaketService
{
    public function buatUntukBooking(int $bookingId): InvoicesAllFromXero
    {
        return DB::transaction(function () use ($bookingId) {
            $booking = PaketUmrohJamaah::lockForUpdate()->findOrFail($bookingId);
            if ($booking->invoice_paket_id) {
                return InvoicesAllFromXero::findOrFail($booking->invoice_paket_id);
            }

            $paket = PaketUmroh::findOrFail($booking->paket_umroh_id);
            if (!$paket->items_paket_id) {
                throw new RuntimeException('Paket belum terhubung ke item (items_paket_id kosong)');
            }
            if (strtoupper((string) $paket->currency_code) !== 'IDR') {
                throw new RuntimeException('Mata uang paket harus IDR');
            }
            $harga = round((float) $paket->hrgquad, 2);
            if ($harga <= 0) {
                throw new RuntimeException('hrgquad harus lebih dari 0');
            }

            $item = ItemsPaketAllFromXero::findOrFail($paket->items_paket_id);
            $gateway = config('gateway');

            $alhid = DB::connection('mysql_2')->table('data_jamaah')
                ->where('id_jamaah', $booking->id_jamaah_alhid)->first();
            if (!$alhid) {
                throw new RuntimeException('Data jamaah alhid tidak ditemukan');
            }
            $kontak = app(JamaahContactResolver::class)->ensure(
                (int) $alhid->id_jamaah,
                (string) $alhid->no_ktp,
                (string) $alhid->nama_jamaah,
                $alhid->no_tlp,
                $alhid->alamat_jamaah
            );

            $branding = BrandingThemes::where('travel_id', $paket->travel_id)
                ->orderByDesc('is_default')
                ->first();
            if (!$branding) {
                throw new RuntimeException('Branding theme untuk travel ' . $paket->travel_id . ' belum ada');
            }
            $global = app(GlobalService::class);
            $qty = (int) $booking->jumlah_jamaah;
            $total = round($harga * $qty, 2);
            $tanggal = Carbon::now('Asia/Jakarta')->toDateString();
            $nomor = $global->generateNewInvoiceNumber();

            $inv = new InvoicesAllFromXero();
            $inv->forceFill([
                'invoice_number' => $nomor,
                'invoice_uuid' => $global->generateUniqueRandomStringInvoice(),
                'contact_id' => $kontak->id,
                'contact_name' => trim((string) $kontak->full_name, '_ '),
                'uuid_contact' => 'from_local',
                'id_jamaah_alhid' => null,
                'issue_date' => $tanggal,
                'due_date' => $tanggal,
                'reference' => 'paket umroh booking ' . $booking->id,
                'status' => 'AUTHORISED',
                'code_curr' => 'IDR',
                'nominal_currency' => 1,
                'invoice_amount' => 0,
                'invoice_total' => $total,
                'less_nominal' => $total,
                'travel_id' => $branding->travel_id,
                'branding_theme_id' => $branding->id,
                'item_name' => $paket->nama_paket,
                'uuid_proudct_and_service' => $item->uuid_proudct_and_service,
                'created_by' => config('gateway.user_sistem_id'),
                'created_by_name' => 'sistem-gateway',
            ])->save();

            $uuidDetail = $global->generateUniqueString();
            $detail = new ItemDetailInvoices();
            $detail->forceFill([
                'invoice_number' => $nomor,
                'uuid_invoices' => 'from_local',
                'uuid_item' => 'from_local',
                'coa_id' => $gateway['coa_paket_umroh'],
                'desc' => $paket->nama_paket,
                'qty' => $qty,
                'unit_price' => $harga,
                'total_amount_each_row' => $total,
                'paket_tracking_uuid' => $item->uuid_tracking_category,
                'parent_inv_id' => $inv->id,
                'item_id' => $item->id,
                'sort_order' => 0,
                'uuid_detail_inv' => $uuidDetail,
            ])->save();

            $jurnal = new TransactionAllCoa();
            $jurnal->forceFill([
                'date_transaction' => $tanggal,
                'uuid_coa' => $gateway['coa_paket_umroh'],
                'reference' => $inv->reference,
                'is_speend' => 0,
                'nominal' => $total,
                'created_by' => config('gateway.user_sistem_id'),
                'uuid_detail' => $uuidDetail,
                'code_curr' => 'IDR',
                'nominal_currency' => 1,
                'base_nominal' => $total,
            ])->save();

            $booking->forceFill(['invoice_paket_id' => $inv->id])->save();

            return $inv;
        });
    }
}