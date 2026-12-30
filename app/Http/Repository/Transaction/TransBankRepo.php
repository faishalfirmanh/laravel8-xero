<?php
namespace App\Http\Repository\Transaction;

use App\Http\Repository\BaseRepository;


use App\Http\Repository\Support\PaketLineFilterSql;
use App\Models\MasterData\Coa;
use App\Models\Transaction\TransactionNominalBankAccount;
use DB;
use Illuminate\Support\Carbon;

class TransBankRepo extends BaseRepository
{
    use PaketLineFilterSql;
    public function __construct(TransactionNominalBankAccount $model)
    {
        $this->model = $model;
    }

    public function wherenDataIn($column, $value)
    {
        return $this->model->whereIn($column, $value);
    }

    /**
     * Base query builder untuk kas harian
     * Dipakai bersama oleh search dan getAll
     */
    private function buildKasHarianQuery(array $options)
    {
        $where = $options['where'] ?? [];
        $whereNull = $options['whereNull'] ?? ['trans_transfer_bank_id'];
        $dateStart = $options['date_start'] ?? Carbon::today()->toDateString();
        $dateEnd = $options['date_end'] ?? $dateStart;

        $query = $this->model
            ->with([])
            ->whereBetween('date_transaction', [$dateStart, $dateEnd]);

        // Filter kolom biasa (uuid_bank dll) jika ada
        if (!empty($where)) {
            $query->where($where);
        }

        // Wajib: trans_transfer_bank_id IS NULL
        foreach ($whereNull as $col) {
            $query->whereNull($col);
        }

        // Pengganti is_spend=1:
        // Ambil yang total_base_spend tidak null DAN lebih dari 0
        $query->where(function ($q) {
            $q->whereNotNull('total_base_spend')
                ->where('total_base_spend', '>', 0);
        });

        return $query;
    }

    /**
     * Pindahkan item_id_for_payment dari item lama ke item baru (null = lepas item).
     * Return jumlah baris yang berubah. Exception dilempar jika gagal,
     * sehingga transaksi di storeParent ikut di-rollback.
     */
    public function updateItemForPayment(int $invoiceId, int $oldItemId, ?int $newItemId): int
    {
        return $this->model
            ->where('id_parent_invoice', $invoiceId)
            ->where('item_id_for_payment', $oldItemId)
            ->update(['item_id_for_payment' => $newItemId]);
    }
    /**
     * Get kas harian dengan pagination (tanpa keyword)
     * Default: hari ini, is_spend=1, trans_transfer_bank_id IS NULL
     */
    public function getKasHarianPaginate(array $options)
    {
        $limit = $options['limit'] ?? 10;
        $sortColumn = $options['sort_column'] ?? 'date_transaction';
        $sortOrder = $options['sort_order'] ?? 'DESC';

        $query = $this->buildKasHarianQuery($options);

        // Hitung total sebelum paginate
        $totalSpend = (clone $query)->sum('nominal_spend');
        $totalReceive = (clone $query)->sum('nominal_receive');

        $paginated = $query
            ->orderBy($sortColumn, $sortOrder)
            ->paginate($limit, ['*'], 'page', $options['page'] ?? 1);

        return [
            'data' => $paginated,
            'total_spend' => $totalSpend,
            'total_receive' => $totalReceive,
        ];
    }

    /**
     * Search kas harian berdasarkan keyword di kolom tertentu
     * Default: hari ini, is_spend=1, trans_transfer_bank_id IS NULL
     */
    public function searchKasHarian(array $options)
    {
        $limit = $options['limit'] ?? 10;
        $keyword = $options['keyword'] ?? '';
        $kolomName = $options['kolom_name'] ?? 'reference_detail';

        // Sanitasi nama kolom — hindari SQL injection
        $allowedColumns = [
            'reference_detail',
            'account_transaction',
            'date_transaction',
            'nominal_spend',
            'nominal_receive',
        ];
        if (!in_array($kolomName, $allowedColumns)) {
            $kolomName = 'reference_detail';
        }

        $query = $this->buildKasHarianQuery($options);

        $query->whereRaw(
            "LOWER($kolomName) LIKE ?",
            ['%' . strtolower($keyword) . '%']
        );

        // Hitung total sebelum paginate
        $totalSpend = (clone $query)->sum('nominal_spend');
        $totalReceive = (clone $query)->sum('nominal_receive');

        $paginated = $query->paginate(
            $limit,
            ['*'],
            'page',
            $options['page'] ?? 1
        );

        return [
            'data' => $paginated,
            'total_spend' => $totalSpend,
            'total_receive' => $totalReceive,
        ];
    }

    // =====================================================================
// A. Tempel di CoaRepo (App\Http\Repository\...)
//    use App\Models\MasterData\Coa;
//    use Illuminate\Support\Facades\DB;
//    Kalau CoaRepo sudah punya method cari-by-code, pakai itu saja.
//    Asumsi: tabel coa punya kolom id, code, name.
// =====================================================================

    public function getByCodes(array $codes)
    {
        return DB::table((new Coa)->getTable())
            ->whereIn('code', $codes)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
    }


    public function getPaketPaymentReport(int $coaId, array $itemIds, array $trackingUuids, string $dateFrom, string $dateTo): array
    {
        list($f2, $b2) = $this->paketLineFilter('l2', $itemIds, $trackingUuids);
        list($f, $b) = $this->paketLineFilter('l', $itemIds, $trackingUuids);

        $sql = "
        SELECT x.*
        FROM (
            SELECT
                t.id                 AS payment_id,
                t.id_parent_invoice  AS invoice_id,
                t.date_transaction,
                t.reference_detail,
                t.uuid_bank,
                t.overpay_id,
                t.item_id_for_payment,
                it.nama_paket        AS payment_item_name,
                (t.item_id_for_payment IS NULL OR EXISTS (
                    SELECT 1 FROM item_detail_invoices l2
                    WHERE l2.parent_inv_id = t.id_parent_invoice
                      AND l2.coa_id = ?
                      AND l2.item_id = t.item_id_for_payment
                      AND {$f2}
                )) AS in_scope,
                IF(t.overpay_id IS NULL, t.nominal_receive, t.nominal_spend) AS amount,
                IF(t.overpay_id IS NULL,
                    COALESCE(t.total_base_receive, t.nominal_receive),
                    COALESCE(t.total_base_spend, t.nominal_spend)) AS amount_base,
                ROW_NUMBER() OVER (
                    PARTITION BY t.id_parent_invoice
                    ORDER BY t.date_transaction, t.id
                ) AS pay_no,
                SUM(IF(t.overpay_id IS NULL, t.nominal_receive, t.nominal_spend)) OVER (
                    PARTITION BY t.id_parent_invoice
                    ORDER BY t.date_transaction, t.id
                ) AS paid_after,
                i.invoice_number,
                i.invoice_total,
                i.contact_name,
                i.code_curr,
                i.status AS invoice_status,
                i.issue_date,
                d.item_amount,
                d.other_lines,
                j.phone_number
            FROM transaction_nominal_bank_accounts t
            JOIN invoices_all_from_xeros i ON i.id = t.id_parent_invoice
            LEFT JOIN data_jamaah_xeros j ON j.id = i.contact_id
            LEFT JOIN items_paket_all_from_xeros it ON it.id = t.item_id_for_payment
            JOIN (
                SELECT
                    l.parent_inv_id,
                    SUM(IF(l.coa_id = ? AND {$f}, l.total_amount_each_row, 0)) AS item_amount,
                    SUM(IF(l.coa_id = ? AND {$f}, 0, 1))                       AS other_lines
                FROM item_detail_invoices l
                GROUP BY l.parent_inv_id
                HAVING SUM(l.coa_id = ? AND {$f}) > 0
            ) d ON d.parent_inv_id = t.id_parent_invoice
            WHERE t.id_fee_overpay IS NULL
        ) x
        WHERE x.in_scope = 1
          AND DATE(x.date_transaction) BETWEEN ? AND ?
        ORDER BY x.date_transaction, x.payment_id
    ";

        $bindings = array_merge(
            [$coaId],
            $b2,          // in_scope
            [$coaId],
            $b,           // item_amount
            [$coaId],
            $b,           // other_lines
            [$coaId],
            $b,           // HAVING
            [$dateFrom, $dateTo]
        );

        return DB::select($sql, $bindings);
    }

    // =====================================================================
// B. Tempel di TransBankRepo
//    use Illuminate\Support\Facades\DB;
//
//    Butuh window function: MariaDB 10.11 (production) dan MySQL 8 (lokal) sudah mendukung.
// =====================================================================

    /**
     * Semua pembayaran invoice (bukan refund fee_overpay) untuk invoice yang punya
     * minimal 1 baris item di COA $coaId, pada rentang date_transaction.
     *
     * pay_no     : urutan pembayaran per invoice (1 = pembayaran pertama / DP)
     * paid_after : total terbayar per invoice setelah baris ini (dalam mata uang invoice)
     * Window dihitung SEBELUM filter tanggal, jadi pay_no & paid_after selalu dari riwayat penuh.
     *
     * Nominal baris:
     *  - pembayaran biasa : nominal_receive / total_base_receive
     *  - bayar via overpay (overpay_id terisi) : nominal_spend / total_base_spend
     */
    public function getTicketPaymentReport(int $coaId, string $dateFrom, string $dateTo): array
    {
        $sql = "
        SELECT x.*
        FROM (
            SELECT
                t.id                 AS payment_id,
                t.id_parent_invoice  AS invoice_id,
                t.date_transaction,
                t.reference_detail,
                t.uuid_bank,
                t.overpay_id,
                IF(t.overpay_id IS NULL, t.nominal_receive, t.nominal_spend) AS amount,
                IF(t.overpay_id IS NULL,
                    COALESCE(t.total_base_receive, t.nominal_receive),
                    COALESCE(t.total_base_spend, t.nominal_spend)) AS amount_base,
                ROW_NUMBER() OVER (
                    PARTITION BY t.id_parent_invoice
                    ORDER BY t.date_transaction, t.id
                ) AS pay_no,
                SUM(IF(t.overpay_id IS NULL, t.nominal_receive, t.nominal_spend)) OVER (
                    PARTITION BY t.id_parent_invoice
                    ORDER BY t.date_transaction, t.id
                ) AS paid_after,
                i.invoice_number,
                i.invoice_total,
                i.contact_name,
                i.code_curr,
                i.status AS invoice_status,
                i.issue_date,
                d.coa_amount,
                d.other_lines,
                j.phone_number
            FROM transaction_nominal_bank_accounts t
            JOIN invoices_all_from_xeros i ON i.id = t.id_parent_invoice
            LEFT JOIN data_jamaah_xeros j ON j.id = i.contact_id
            JOIN (
                SELECT
                    parent_inv_id,
                    SUM(IF(coa_id = ?, total_amount_each_row, 0)) AS coa_amount,
                    SUM(IF(coa_id = ?, 0, 1))                     AS other_lines
                FROM item_detail_invoices
                GROUP BY parent_inv_id
                HAVING SUM(coa_id = ?) > 0
            ) d ON d.parent_inv_id = t.id_parent_invoice
            WHERE t.id_fee_overpay IS NULL
        ) x
        WHERE DATE(x.date_transaction) BETWEEN ? AND ?
        ORDER BY x.date_transaction, x.payment_id
    ";

        return DB::select($sql, [$coaId, $coaId, $coaId, $dateFrom, $dateTo]);
    }


    // =====================================================================
// C. Index yang disarankan (migration terpisah, cek dulu apakah sudah ada)
// =====================================================================
// transaction_nominal_bank_accounts : (id_parent_invoice, date_transaction, id)
// item_detail_invoices              : (coa_id, parent_inv_id)

    public function searchData($where = array(), $per_page = 10, $offset = 1, $search_column = "", $keyword = "", $modelWith = [], $whereNull = [])
    {
        $query = $this->model->with($modelWith)->where($where);

        foreach ($whereNull as $col) {
            $query->whereNull($col);
        }

        return $query
            ->whereRaw("LOWER($search_column) like ?", ['%' . strtolower($keyword) . '%'])
            ->paginate($per_page);
    }

    public function getAllDataWithDefault($where = array(), $per_page = 10, $offset = 1, $sort_column = 'id', $sort_order = "ASC", $modelWith = [], $whereNull = [])
    {
        $query = $this->model->with($modelWith)->where($where);

        foreach ($whereNull as $col) {
            $query->whereNull($col);
        }

        return $query->orderBy($sort_column, $sort_order)->paginate($per_page);
    }

    // TransBankRepo
    public function sumPaidBaseByInvoice(int $invoiceId): float
    {
        $total = 0;

        foreach ($this->whereData(['id_parent_invoice' => $invoiceId])->get() as $p) {

            // pembayaran biasa (uang masuk bank)
            if ((float) $p->total_base_receive > 0) {
                $total += (float) $p->total_base_receive;
                continue;
            }

            // pembayaran via apply credit: overpay_id terisi, nilainya ada di sisi spend.
            // baris refund (id_fee_overpay terisi) sengaja tidak dihitung.
            if (!empty($p->overpay_id) && empty($p->id_fee_overpay)) {
                $total += (float) $p->total_base_spend;
                continue;
            }

            // data lama sebelum ada kolom base
            if (!empty($p->nominal_currency) && !empty($p->nominal_receive)) {
                $total += (float) $p->nominal_receive * (float) $p->nominal_currency;
            }
        }

        return $total;
    }

    public function invoiceIdsPaidWithOverpay(): array
    {
        return $this->model
            ->whereNotNull('overpay_id')
            ->whereNull('id_fee_overpay')
            ->whereNotNull('id_parent_invoice')
            ->distinct()
            ->pluck('id_parent_invoice')
            ->toArray();
    }
}
