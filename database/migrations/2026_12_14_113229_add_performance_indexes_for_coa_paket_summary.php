<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
class AddPerformanceIndexesForCoaPaketSummary extends Migration
{
    private function indexes(): array
    {
        return [
            'transaction_all_coas' => [
                // filter utama: COA + rentang tanggal
                'idx_tc_coa_date' => ['uuid_coa', 'date_transaction'],
            ],
            'item_detail_invoices' => [
                // transaction_all_coas.uuid_detail -> item_detail_invoices.uuid_detail_inv (TEXT)
                'idx_idi_uuid_detail_inv' => [['uuid_detail_inv', 64]],
                // cek apakah invoice punya item paket tertentu
                'idx_idi_parent_item' => ['parent_inv_id', 'item_id'],
                'idx_idi_item_parent' => ['item_id', 'parent_inv_id'],
            ],
            'invoices_all_from_xeros' => [
                'idx_inv_status_issue' => ['status', 'issue_date'],
            ],
            'items_paket_all_from_xeros' => [
                'idx_ip_jenis_nama' => ['jenis_item', 'nama_paket'],
            ],
        ];
    }

    public function up(): void
    {
        foreach ($this->indexes() as $table => $defs) {
            foreach ($defs as $indexName => $columns) {
                if ($this->indexExists($table, $indexName)) {
                    continue; // sudah ada, lewati
                }

                $cols = collect($columns)
                    ->map(fn($c) => $this->columnSql($table, $c))
                    ->implode(', ');

                DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$cols})");
            }

            DB::statement("ANALYZE TABLE `{$table}`");
        }
    }

    public function down(): void
    {
        foreach ($this->indexes() as $table => $defs) {
            foreach (array_keys($defs) as $indexName) {
                if ($this->indexExists($table, $indexName)) {
                    DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$indexName}`");
                }
            }
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return !empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]));
    }

    /**
     * Bentuk potongan SQL untuk satu kolom index.
     * Kolom TEXT/BLOB dikasih prefix length, kolom lain dipakai utuh.
     */
    private function columnSql(string $table, $column): string
    {
        [$name, $prefix] = is_array($column) ? [$column[0], $column[1] ?? null] : [$column, null];

        $info = DB::select("SHOW COLUMNS FROM `{$table}` WHERE Field = ?", [$name]);
        if (empty($info)) {
            throw new RuntimeException("Kolom {$table}.{$name} tidak ditemukan.");
        }

        $isLob = (bool) preg_match('/text|blob/i', $info[0]->Type);

        if ($isLob) {
            return sprintf('`%s`(%d)', $name, $prefix ?? 64);
        }

        return $prefix ? sprintf('`%s`(%d)', $name, $prefix) : "`{$name}`";
    }
}
