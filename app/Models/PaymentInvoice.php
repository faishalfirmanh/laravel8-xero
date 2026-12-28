<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentInvoice extends Model
{
    use HasFactory;


    protected $table = 'payment_invoices';
    protected $fillable = [
        'invoice_id',
        'order_id',
        'purpose',
        'amount',
        'fee',
        'currency',
        'method',
        'channel',
        'customer_name',
        'customer_phone',
        'return_url',
        'status',
        'payment_id',
        'payment',
        'request_hash',
        'expires_at',
        'paid_at',
        'posted_at',
    ];
}
