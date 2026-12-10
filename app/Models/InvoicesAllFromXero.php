<?php

namespace App\Models;

use App\Models\MasterData\BrandingThemes;
use App\Models\MasterData\DataJamaahXero;
use App\Models\MasterData\ItemDetailInvoices;
use App\Models\MasterData\TravelName;
use App\Models\Revenue\Hotel\InvoicesHotel;
use App\Models\Transaction\FeeOverpay;
use App\Models\Transaction\Overpayment;
use App\Models\Transaction\TransactionNominalBankAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoicesAllFromXero extends Model
{
    use HasFactory;

    //     InvoicesAllFromXero : untuk parent invoice,
// ItemDetailInvoices : untuk detail item invoice,
// TransactionNominalBankAccount : untuk transaksi ketika terjadi payment di bank,
// TransactionAllCoa : untuk menyimpan detail invoice, masuk ke coa (account mana)
// Overpayment : ketika ada pembayaran, yang ada overpaymentnya,
// SaveLogHistory :
// SummaryNominalBank : opsional


    protected $fillable = [
        'invoice_number',
        'invoice_uuid',
        'invoice_amount',//invoice paid
        'invoice_total',//total yang harus di bayarkan
        'uuid_proudct_and_service',
        'issue_date',
        'due_date',
        'status',
        'uuid_contact',
        'contact_name',
        'item_name',
        'reference',
        'contact_id',//pengganti uuid_contact
        'less_nominal',//nominal kurang
        //0 ->draft,  1->awaiting payment (AUTHORISED),3,->paid ,4->void (VOIDED) = batal.
        //semua coa / account yang tercatat ketika approved / awaiting payment.
        'code_curr',//code mata 
        'nominal_currency',//mata uang currency,//RATE
        'created_by',
        'id_jamaah_alhid',//jamaah id dari server alhidayah
        'travel_id',
        'va_number',
        'created_by_name',
        'branding_theme_id',
        'xero_hash',
        'id_agen_xero'//diisi saaat invoice ada nama agennya
    ];

    protected $appends = [
        'name_created_user',
        'title',
        'jabatan_name',
        'name_agen'
    ];

    public function brandingTheme()
    {
        return $this->belongsTo(BrandingThemes::class, 'branding_theme_id');
    }
    public function getNameCreatedUserAttribute()
    {
        return $this->getCreated->name ?? '';
    }

    public function getNameAgenAttribute()
    {
        return $this->getAgen->full_name ?? '-';
    }

    public function getAgen()
    {
        return $this->hasOne(DataJamaahXero::class, 'id', 'id_agen_xero');
    }

    public function getTitleAttribute()
    {
        return $this->getCreated->list_role ?? '';
    }

    public function getJabatanNameAttribute()
    {
        return $this->getUserCreated->ket_role ?? '';
    }

    public function getInvHotel()
    {
        return $this->hasOne(InvoicesHotel::class, 'no_invoice_hotel', 'invoice_number');
    }

    public function getCreated()
    {
        return $this->hasOne(User::class, 'id', 'created_by');
    }

    public function getUserCreated()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function getTravel()
    {
        return $this->hasOne(TravelName::class, 'id', 'travel_id');
    }

    public function getPayment()
    {
        return $this->hasMany(TransactionNominalBankAccount::class, 'id_parent_invoice')->where('id_fee_overpay', NULL);
    }

    public function getFeeOverpay()
    {
        return $this->hasMany(FeeOverpay::class, 'invoice_id');
    }

    public function getJamaah()
    {
        return $this->hasOne(DataJamaahXero::class, 'id', 'contact_id');
    }

    public function jamaahDirectAlhid()//data jamaah dari alhidayah
    {
        return $this->belongsTo(DataJamaah::class, 'id_jamaah_alhid', 'id_jamaah_alhid');
    }

    public function getOverPay()
    {
        return $this->hasOne(Overpayment::class, 'invoice_id');
    }

    public function getHistoryInvoice()
    {
        return $this->hasMany(LogHistory::class, 'salles_inv_id');
    }

    public function getDetailById()
    {
        return $this->hasMany(ItemDetailInvoices::class, 'parent_inv_id', 'id')->orderBy('sort_order')
            ->orderBy('id');
    }

    public function getDetailByUUID()
    {
        return $this->hasMany(ItemDetailInvoices::class, 'invoice_uuid', 'invoice_uuid');
    }

}
