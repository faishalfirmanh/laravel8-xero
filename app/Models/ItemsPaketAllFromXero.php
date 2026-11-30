<?php

namespace App\Models;

use App\Models\MasterData\Coa;
use App\Models\MasterData\TrackingCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemsPaketAllFromXero extends Model
{
    use HasFactory;

    protected $casts = [
        'is_item_product' => 'boolean',
    ];

    //kalau di xero : products-and-services
    protected $fillable = [
        'uuid_proudct_and_service',
        'code',
        'nama_paket',
        'purchase_AccountCode',
        'sales_AccountCode',
        'total_hari',
        'jenis_item',  //#1 = paket umroh,->TIDAK DIpaket
        // #2 = paket haji,
        // #3 = perlengkapan haji,terkait haji, ex : visa, passport, guide, bis
        //  #4 = perlengkapan umroh,terkait umroh, ex : visa, passport, guide,bis
        // #5 = operasional kantor,
        //#6 = lain-lain

        'price_purchase',//yang ada  price purhcase ada di purchase bill & po
        'price_sales',//yang ada  price salles ada di salles invoices
        'desc',
        'account_id_purchase',//untuk coa id local kalau insert dari web, tidak sync dari xero, relasi dengan coas->id. 


        'account_id_salles',//untuk coa id local kalau insert dari web, tidak sync dari xero,
        'desc_salles',
        'tax_rate_salles',//0->salles tax on imports, 1 tax exempt, 2 tax on purchase, 3 tax on salles
        'tax_rate_purchase',

        'uuid_tracking_category',//UNTUK tracking kategory paket
        'va_number',
        'is_item_product',//jika true->barang kasir
        'departure_date',//jika paket umroh wajib diisi
        'created_by',
        'updated_by'
    ];




    public $appends = [
        'tracking_category_paket',
        'name_created_user'
    ];


    public function getCreated()
    {
        return $this->hasOne(User::class, 'id', 'created_by');
    }

    public function getUpdated()
    {
        return $this->hasOne(User::class, 'id', 'updated_by');
    }

    public function getNameCreatedUserAttribute()
    {
        return $this->getCreated->name ?? '';
    }

    public function getTrackingCategoryPaketAttribute(): ?string
    {
        static $category = null; // cache dalam 1 request lifecycle

        if ($category === null) {
            $category = TrackingCategory::where('name_parent_category', 'nama paket')
                ->first();
        }

        if (!$category)
            return null;

        $matched = collect($category->lines_category)
            ->firstWhere('item_uuid_category', $this->uuid_tracking_category);

        return $matched['item_name_category'] ?? null;
    }


    public function getCoaSalles()
    {
        return $this->hasOne(Coa::class, 'id', 'account_id_salles');
    }

    public function getCoaSallesByCode()
    {
        return $this->belongsTo(Coa::class, 'sales_AccountCode', 'code');
    }

    public function getCoaPurchase()
    {
        return $this->hasOne(Coa::class, 'id', 'account_id_purchase');
    }
}
