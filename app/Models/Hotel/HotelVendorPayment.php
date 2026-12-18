<?php

namespace App\Models\Hotel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class HotelVendorPayment extends Model
{
    use HasFactory;

    protected $table = 'hotel_vendor_payments';

    protected $fillable = [
        'supplier_id',
        'allocation_id',
        'note_date',
        'payment_date',
        'payment_method',
        'amount_sar',
        'amount_idr',
        'exchange_rate',
        'payment_reference',
        'paid_by',
        'received_by',
        'invoice_number',
        'proof_file',
        'proof_files',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'note_date'     => 'date:Y-m-d',
        'payment_date'  => 'date:Y-m-d',
        'amount_sar'    => 'decimal:2',
        'amount_idr'    => 'decimal:2',
        'exchange_rate' => 'decimal:4',
        'proof_files'   => 'array',
    ];

    protected $appends = ['proof_url', 'proof_urls', 'proof_count'];

    public function getNormalizedProofPaths(): array
    {
        $paths = [];
        $rawList = $this->proof_files;
        if (is_string($rawList) && trim($rawList) !== '') {
            $decoded = json_decode($rawList, true);
            $rawList = is_array($decoded) ? $decoded : [];
        }
        if (is_array($rawList)) {
            foreach ($rawList as $p) {
                $p = trim((string) $p);
                if ($p !== '' && !in_array($p, $paths, true)) {
                    $paths[] = $p;
                }
            }
        }
        $single = trim((string) ($this->proof_file ?? ''));
        if ($single !== '' && !in_array($single, $paths, true)) {
            array_unshift($paths, $single);
        }
        return $paths;
    }

    protected function formatProofPublicUrl(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return '/' . ltrim($path, '/');
    }

    public function getProofUrlAttribute()
    {
        $paths = $this->getNormalizedProofPaths();
        if (empty($paths)) {
            return null;
        }
        return $this->formatProofPublicUrl($paths[0]);
    }

    public function getProofUrlsAttribute()
    {
        $paths = $this->getNormalizedProofPaths();
        $out = [];
        foreach ($paths as $p) {
            $url = $this->formatProofPublicUrl($p);
            $out[] = [
                'path'     => $p,
                'url'      => $url,
                'filename' => basename($p),
                'is_pdf'   => (bool) preg_match('/\.pdf$/i', $p),
            ];
        }
        return $out;
    }

    public function getProofCountAttribute()
    {
        return count($this->getNormalizedProofPaths());
    }

    public function supplier()
    {
        return $this->belongsTo(HotelSupplier::class, 'supplier_id');
    }

    public function allocation()
    {
        return $this->belongsTo(HotelAllocation::class, 'allocation_id');
    }

    public function items()
    {
        return $this->hasMany(HotelVendorPaymentItem::class, 'payment_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
