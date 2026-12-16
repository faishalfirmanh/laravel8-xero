<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCashSaudiFieldsToHotelVendorPayments extends Migration
{
    /**
     * Tambahan kolom Report Pembayaran Cash Saudi (Email #348):
     * - note_date   : Tanggal Note Pembayaran
     * - paid_by     : Yang Membayarkan
     * - received_by : Yang Menerima Pembayaran
     */
    public function up()
    {
        if (Schema::hasTable('hotel_vendor_payments')) {
            Schema::table('hotel_vendor_payments', function (Blueprint $table) {
                if (!Schema::hasColumn('hotel_vendor_payments', 'note_date')) {
                    $table->date('note_date')->nullable()->after('allocation_id')->index();
                }
                if (!Schema::hasColumn('hotel_vendor_payments', 'paid_by')) {
                    $table->string('paid_by', 150)->nullable()->after('payment_reference');
                }
                if (!Schema::hasColumn('hotel_vendor_payments', 'received_by')) {
                    $table->string('received_by', 150)->nullable()->after('paid_by');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('hotel_vendor_payments')) {
            Schema::table('hotel_vendor_payments', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('hotel_vendor_payments', 'note_date')) {
                    $cols[] = 'note_date';
                }
                if (Schema::hasColumn('hotel_vendor_payments', 'paid_by')) {
                    $cols[] = 'paid_by';
                }
                if (Schema::hasColumn('hotel_vendor_payments', 'received_by')) {
                    $cols[] = 'received_by';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
}
