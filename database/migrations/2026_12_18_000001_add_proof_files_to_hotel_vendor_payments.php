<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddProofFilesToHotelVendorPayments extends Migration
{
    public function up()
    {
        if (Schema::hasTable('hotel_vendor_payments')) {
            if (!Schema::hasColumn('hotel_vendor_payments', 'proof_files')) {
                Schema::table('hotel_vendor_payments', function (Blueprint $table) {
                    $table->text('proof_files')->nullable()->after('proof_file');
                });
            }

            // Backfill data lama yang sudah punya proof_file tunggal ke proof_files JSON array
            $rows = DB::table('hotel_vendor_payments')
                ->whereNotNull('proof_file')
                ->where('proof_file', '!=', '')
                ->where(function ($q) {
                    $q->whereNull('proof_files')->orWhere('proof_files', '');
                })
                ->select('id', 'proof_file')
                ->get();

            foreach ($rows as $row) {
                $path = trim((string) $row->proof_file);
                if ($path !== '') {
                    DB::table('hotel_vendor_payments')
                        ->where('id', $row->id)
                        ->update([
                            'proof_files' => json_encode([$path], JSON_UNESCAPED_SLASHES),
                        ]);
                }
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('hotel_vendor_payments') && Schema::hasColumn('hotel_vendor_payments', 'proof_files')) {
            Schema::table('hotel_vendor_payments', function (Blueprint $table) {
                $table->dropColumn('proof_files');
            });
        }
    }
}
