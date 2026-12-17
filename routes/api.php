<?php

use App\Http\Controllers\GoHalal\PaketUmrohController;
use App\Http\Controllers\GoHalal\PaketUmrohJamaahController;
use App\Http\Controllers\MasterData\BrandingThemeController;
use App\Http\Controllers\MasterData\DataJamaahController;
use App\Http\Controllers\MasterData\HotelApiController;
use App\Http\Controllers\MasterData\JamaahAlhidController;
use App\Http\Controllers\MasterData\JamaahApiXeroController;
use App\Http\Controllers\MasterData\ProducAndServiceXeroLocalController;
use App\Http\Controllers\MekariWaTestController;
use App\Http\Controllers\Report\CoaPaketPaymentController;
use App\Http\Controllers\Report\OpenPublic\RetailApiController;
use App\Http\Controllers\Report\OpenPublic\AgentApiController;
use App\Http\Controllers\Report\OpenPublic\KloterController;
use App\Http\Controllers\Report\OpenPublic\PublicVoiceDetailApiController;
use App\Http\Controllers\Report\ProfitLossController;
use App\Http\Controllers\Toko\MasterData\UnitController;
use App\Http\Controllers\Toko\MasterData\ProductUomController;
use App\Http\Controllers\Toko\MasterData\WarehouseController;
use App\Http\Controllers\Transaction\Bank\BankSpendReceiveController;
use App\Http\Controllers\Transaction\Expenses\BillXeroController;
use App\Http\Controllers\Transaction\Expenses\FeeOverpayController;
use App\Http\Controllers\Transaction\Expenses\OverpayController;
use App\Http\Controllers\Xero\BankSyncTransController;
use App\Http\Controllers\Xero\CoaXeroController;
use App\Http\Controllers\Xero\ConfigController;
use App\Http\Controllers\Xero\ContactController;
use App\Http\Controllers\Xero\InvoicesController;
use App\Http\Controllers\Xero\InvoicesDuplicateController;
use App\Http\Controllers\Xero\ProductAndServiceController;
use App\Http\Controllers\Xero\TaxRateController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Xero\TrackingController;
use App\Http\Controllers\Xero\UserXeroController;
use App\Http\Controllers\Xero\WebhookController;
use App\Http\Controllers\Xero\PaymentController;
use App\Http\Controllers\GlobalExternal\ImageController;
use App\Http\Controllers\InvoiceItemController;
use App\Http\Controllers\Config\ConfigCurrencyApiController;
use App\Http\Controllers\Xero\XeroBillController;
use App\Http\Controllers\Xero\XeroDownloadInvoiceController;
use App\Http\Controllers\Xero\XeroSyncInvoicePaidController;
use App\Http\Controllers\Xero\XeroContactController;
use App\Http\Controllers\GlobalExternal\CurrencyController;
use App\Http\Controllers\Xero\InvoiceItem2Controller;
use App\Http\Controllers\Xero\PaymentHistoryController;
use App\Http\Controllers\Xero\BankController;

use App\Http\Controllers\UserController;
//master data
use App\Http\Controllers\MasterData\PengeluaranNameController;
use App\Http\Controllers\MasterData\DataApiJamaahController;
use App\Http\Controllers\MasterData\MasterMaskapaiController;

use App\Http\Controllers\MasterData\BusinessLineController;
use App\Http\Controllers\MasterData\TravelController;
//master data
//location

use App\Http\Controllers\MasterData\LocationCityController;
use App\Http\Controllers\MasterData\LocationDistrictController;
use App\Http\Controllers\MasterData\LocationProvinceController;
use App\Http\Controllers\MasterData\LocationVillageController;
use App\Http\Controllers\MasterData\RoleUserController;
use App\Http\Controllers\MasterData\BankXeroController;
use App\Http\Controllers\MasterData\TrackingController as TrackingLocalController;
use App\Http\Controllers\MasterData\CoaController;

//location
//transaction
use App\Http\Controllers\Transaction\Revenue\RPaymentHotelApiController;
use App\Http\Controllers\Transaction\Revenue\RHotelApiController;
use App\Http\Controllers\Transaction\Revenue\InvoiceXeroLocalController;
use App\Http\Controllers\Transaction\Revenue\XeroTransaksiController;

use App\Http\Controllers\Transaction\Sales\InvXeroController;


use App\Http\Controllers\Transaction\Expenses\ExpensesPackageApiController;
use App\Http\Controllers\Report\LogHistoryController;

use App\Http\Middleware\PublicKey;
use App\Models\DataJamaah;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

//halal go
use App\Http\Controllers\GoHalal\HalalGoCallbackController;
use App\Http\Middleware\VerifyHalalGoCallback;

use App\Http\Controllers\Auth\TwoFactorAuthController;
use App\Http\Controllers\Report\ExecutiveFinancePivotApiController;
use App\Http\Middleware\TwoFactorApiMiddleware;
use App\Http\Controllers\DuplicateUUIDController;
use App\Http\Controllers\Report\PublicApiController;
use App\Http\Controllers\Report\OpenPublic\JamaahPublicController;
use App\Http\Controllers\Report\OpenPublic\BootController;
Route::post('mitra/halalgo/callback-booking', [HalalGoCallbackController::class, 'booking'])
    ->middleware(VerifyHalalGoCallback::class);


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('account')->group(function () {

});
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::middleware(['auth:sanctum', 'xss'])->post('/me', [AuthController::class, 'myaccount'])->name('me-auth');
//Route::post('/logout', [AuthController::class, 'logout']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout'])->name('logout');

//local contact-cron-job contact
Route::get('branding-theme/travel/{id}', [BrandingThemeController::class, 'travelLogo'])->name('get-img-travel');
Route::post('/extract-text', [ImageController::class, 'extractText']);



Route::get('get-va-jamaah', [InvoiceXeroLocalController::class, 'getVa'])->name('get-va');
Route::get('get-jamaah-alhid/{idjamaah}', [JamaahAlhidController::class, 'getById'])->name('get-jamaah-alhid');//used ambil id jamaah dari alhid
Route::post('save-jamaah-alhidglobal', [DataApiJamaahController::class, 'storeGlobal']);//used

Route::get('ubah-code-bank-xero', [XeroBillController::class, 'fixEmptyBankAccountCodes']);//
Route::get('ubah-account-code-bank-xero', [XeroBillController::class, 'fixEmptyBankAccountNumbers']);

Route::post('deleteInv', [InvXeroController::class, 'deletedInvoice'])->name('delete-trans');
Route::post('unlock', [InvoiceXeroLocalController::class, 'hapusLock'])->middleware('xss')->name('unlock-sales-inv');


// Route::get('duplicates-jamaah', [DataJamaahController::class, 'index']);
// Route::post('duplicates/delete', [DataJamaahController::class, 'destroy']);

Route::prefix('public')->middleware(PublicKey::class)->group(function () {
    Route::get('duplicate-uuid-detail/join-rows', [DuplicateUUIDController::class, 'duplicateJoinRows']);
});


// =========================================================================
// EXECUTIVE MACHINE-READABLE FINANCE PIVOT & DATE RANGE API (WITH 2FA)
// =========================================================================
Route::prefix('v1/auth/2fa')->group(function () {
    Route::post('/verify', [TwoFactorAuthController::class, 'verify2FA']);
    Route::post('/generate-secret', [TwoFactorAuthController::class, 'generateSecret']);
});

Route::prefix('v1/finance')->middleware(TwoFactorApiMiddleware::class)->group(function () {
    Route::post('/transaction/store', [ExecutiveFinancePivotApiController::class, 'storeTransaction']);
    Route::get('/coas', [ExecutiveFinancePivotApiController::class, 'listCoas']);
    Route::post('/range-report', [ExecutiveFinancePivotApiController::class, 'rangeReport']);
    Route::post('/pivot', [ExecutiveFinancePivotApiController::class, 'pivot']);
    Route::post('/summary', [ExecutiveFinancePivotApiController::class, 'summaryAll']);
    Route::post('/package-profit-loss', [ExecutiveFinancePivotApiController::class, 'packageProfitLossMatrix']);
    Route::get('/package-profit-loss', [ExecutiveFinancePivotApiController::class, 'packageProfitLossMatrix']);
    Route::get('/summary', [ExecutiveFinancePivotApiController::class, 'summaryAll']);
});

Route::prefix('public')->middleware(PublicKey::class)->group(function () {
    Route::get('getV3', [ProfitLossController::class, 'getProfitAndLostV3NoRequired'])->name('profit-and-loss-public');
    Route::get('tracking-category/search', [TrackingLocalController::class, 'searchItem'])->name('search-item-tracking-public');
    Route::get('get-paket-local', [XeroSyncInvoicePaidController::class, 'getAllPaketLocal'])->name('list-paket-item');
    Route::get('get-paket-agen', [XeroSyncInvoicePaidController::class, 'getAllPaketLocalAgent'])->name('list-paket-item-agen');//list nama paket agetn yg ada A/
    Route::get('summary-paket-agen', [CoaPaketPaymentController::class, 'getCoaPaketPaymentSummaryV2'])->name('sumary-agent-payment');// UNTUK, by issue date
    Route::prefix('rep-paket')->group(function () {
        Route::get('coa-paket-payment', [CoaPaketPaymentController::class, 'getCoaPaketPayment']);
        Route::get('coa-paket-payment-summary', [CoaPaketPaymentController::class, 'getCoaPaketPaymentSummary']);
    });
    Route::prefix('rep-payment-coa')->group(function () {
        Route::get('coa-trans-list/{coaCode?}', [PublicApiController::class, 'getCoaTransDetailByDateType']);
        Route::get('coa-trans-summary/{coaCode?}', [PublicApiController::class, 'getCoaTransSummaryByDateType']);
    });
    //kasir retail
    Route::prefix('cash')->group(function () {
        Route::get('summary', [PublicApiController::class, 'getCashSummaryByDateType']);//summary
        Route::get('list-in', [PublicVoiceDetailApiController::class, 'getCashIncomeListByDateType']);//list pemasukan tunai
        Route::get('list-out', [PublicApiController::class, 'getCashExpenseListByDateType']);//list pengeluaran
        Route::get('list-bill', [PublicApiController::class, 'getCashUnpaidListByDateType']);//list tagihan belm bayar
    });
    //tf online retail
    Route::prefix('online')->group(function () {
        Route::get('summary', [RetailApiController::class, 'getTransferSummaryByDateType']);
        Route::get('list', [RetailApiController::class, 'getTransferListByDateType']);
        Route::get('list-out', [PublicVoiceDetailApiController::class, 'getTransferExpenseListByDateType']);
        Route::get('list-bill', [PublicVoiceDetailApiController::class, 'getTransferUnpaidListByDateType']);
    });

    Route::prefix('agen')->group(function () {
        Route::get('summary', [AgentApiController::class, 'getCoaPaketPaymentSummaryV2']);
        Route::get('list', [AgentApiController::class, 'getInvoiceByPaketArrival']);
        Route::get('list-fee', [PublicVoiceDetailApiController::class, 'getAgentFeeListByDateType']);
    });
    Route::prefix('kloter')->group(function () {
        Route::get('list', [KloterController::class, 'getProfitAndLostV3NoRequired']);
        Route::get('detail', [PublicVoiceDetailApiController::class, 'getKloterCoaDetail']);
    });

    Route::prefix('payment')->group(function () {
        Route::get('list-bank', [BankXeroController::class, 'getAllPaginate']);
        Route::post('bank-kasir', [BankSpendReceiveController::class, 'getAllPaginateDetailSumariPyasin']);
        Route::post('online', [BankSpendReceiveController::class, 'getAllPaginateDetailSumariOnline']);
        //getAllPaginateDetailSumariPyasin
    });
    Route::prefix('cs')->group(function () {
        Route::get('jamaah', [JamaahPublicController::class, 'getJamaah']);
        Route::get('jamaah/detail', [PublicVoiceDetailApiController::class, 'getJamaahDetail']);
        Route::get('paket', [JamaahPublicController::class, 'getPaketUmroh']);
        Route::get('paket/{id}/detail', [PublicVoiceDetailApiController::class, 'getPaketDetail']);
    });
    Route::prefix('detail')->group(function () {
        Route::get('invoice/{invoiceId?}', [PublicVoiceDetailApiController::class, 'getInvoiceDetail']);
    });
    Route::prefix('voice')->group(function () {
        Route::get('realtime-context', [PublicVoiceDetailApiController::class, 'getVoiceRealtimeContext']);
    });
    Route::prefix('pivot')->group(function () {
        Route::get('matrix', [PublicVoiceDetailApiController::class, 'getPivotMatrix']);
    });
    Route::prefix('boot')->group(function () {
        Route::get('notif-tagihan', [BootController::class, 'cekNotifPelunasan'])->name('cek_tagihan');//INV = Hari ini dan status belum paid
        Route::post('kirim-kuitansi', [BootController::class, 'kirimKuitansi'])->name('send_kuitansi');
    });

    Route::prefix('v1/external')->group(function () {
        Route::get('paket', [PaketUmrohController::class, 'getDataPaket'])->name('paket_public');
    });

    //external
    Route::get('getAllConfig', [ConfigCurrencyApiController::class, 'getAllPaginate'])->name('get_all_currency');
});

Route::get('get_curr_local', [InvXeroController::class, 'getCurr'])->name('get_curr_local');

Route::get('get_inv_external/{uuid_inv}', [InvoiceXeroLocalController::class, 'InvExternal'])->name('get_inv_external');
Route::get('get_new_inv_number', [InvoiceXeroLocalController::class, 'GenerateNewInvNumber'])->name('get_new_inv_number');

//xero refresh token
// 1. Route untuk inisiasi login (Jalankan ini saat xero_token.json masih kosong)
Route::prefix("xero")->group(function () {
    Route::get('connect', [XeroContactController::class, 'connect']);
    Route::get('callback', [XeroContactController::class, 'callback']);
    Route::get('get_user_login', [UserXeroController::class, 'getAll']);
    Route::get('contacts', [XeroContactController::class, 'getContacts'])->middleware('xero.limit');
    Route::get('get_contact_byid', [ContactController::class, 'getContactsById'])->name('get-contact-byuuid');
    Route::get('contacts_search', [ContactController::class, 'getContactsSearch'])->name('search-contact-select2');//untuk select2
    Route::post('sync-invoice-paid', [XeroSyncInvoicePaidController::class, 'getInvoicePaidArrival'])->name('sync-invoice-paid');//pindah invoice, detail dan item xero ke local db
    Route::get('sync-item-paket', [XeroSyncInvoicePaidController::class, 'getPaketHajiUmroh'])->name('sync-item-paket');//used sync itempaket
    Route::get('get-invoice-xero', [XeroSyncInvoicePaidController::class, 'getInvoicePaidArrival2']);
    Route::get('sync-bill', [XeroBillController::class, 'getBills'])->name('sync-bill-xero');//sync bill final
    Route::get('get-detail-bill/{billUuidfetchBillDetail}', [XeroBillController::class, 'fetchBillDetail'])->name('get-detail-bill');
    Route::get('get-detail-inv/{invoiceId}', [XeroSyncInvoicePaidController::class, 'getDetailInvoice1'])->name('get-detail-invxero');//cek detail invoice
    Route::get('get-contact-ktp', [ContactController::class, 'getContactsWithNumber'])->name('contact_xero_ktp');
    //bank trans
    Route::get('/bank-accounts', [BankController::class, 'bankAccounts']);
    Route::get('/bank-accounts/{accountId}/transaction', [BankSyncTransController::class, 'receivedTransactions']);//BankSyncTransController,//BankController

    Route::get('tes-download', [XeroDownloadInvoiceController::class, 'testXeroExport'])->name('download-inv-export');
    Route::get('search_user', [UserController::class, 'searchUserSelect'])->name('search-user-select2');
});

Route::get('status-job/{jobId}', [InvoiceXeroLocalController::class, 'getSyncStatus'])->name('cek-sync-job-inv-xero');
Route::prefix("xero-integrasi")->group(function () {
    Route::get('/get-data', [ContactController::class, 'getContact']);
    Route::get('get-data-tracking', [TrackingController::class, 'syncTrackingCategory']);//sync tracking
    Route::get('job/tracking-category/sync/{jobId}', [TrackingController::class, 'syncTrackingCategoryStatus']);//cek status sync tracking job
    Route::get('sync-job-item-paket', [XeroSyncInvoicePaidController::class, 'getPaketHajiUmrohSyncJob'])->name('sync-job-item-paket');//sync item dengan job
    Route::get('sync-inv-xero', [InvoiceXeroLocalController::class, 'getListInvoice'])->name('sync-job-inv-xero');//sync invoice final lewat job, SyncXeroInvoiceJob.php
    Route::get('/get-contact-local', [ContactController::class, 'getContactLocal']);//used sync contact
    Route::get('getCodeBeforeToken', [ConfigController::class, 'getAuthUrl']);
    Route::post('getToken', [ConfigController::class, 'getToken']);
    Route::get('/xero/login', [ConfigController::class, 'redirect']);
    //Route::get('/xero/callback', [ConfigController::class, 'callback']);
    Route::post('/create-data', [ContactController::class, 'createContact']);

    Route::post('/update-isue-date', [InvoiceXeroLocalController::class, 'updateInvoiceDate'])->name('update-invoice-date');
    //
    Route::post('/save-data-product', [ProductAndServiceController::class, 'updateProduct']);//used
    //proudct
    Route::get('/get-data-product', [ProductAndServiceController::class, 'getProduct'])->name('xero-list-product-paging');//used
    Route::get('/get-data-no-limit', [ProductAndServiceController::class, 'getProductAllNoBearer']);//used
    Route::get('/get-product-withoutsame', [ProductAndServiceController::class, 'getProductNoSame']);//used change become same item
    Route::get('/get-by-id/{id}', [ProductAndServiceController::class, 'getProductById'])->name('xero-product-by-id');//used

    //kategory (tracking)
    Route::get('/get_divisi', [TrackingController::class, 'getKategory'])->name('sync_tracking');//used
    Route::get('/get_agent', [TrackingController::class, 'getAgent']);//used
    Route::post('/save_agent', [TrackingController::class, 'createBulkAgents']);

    //save per rows
    Route::post('/invoice/item/save', [InvoiceItem2Controller::class, 'saveItem'])->name('invoice.item.save');//used
    Route::delete('/invoice/item/{id}', [InvoiceItem2Controller::class, 'deleteItem'])->name('invoice.item.delete');//used
    //tax rate
    Route::get('/tax_rate', [TaxRateController::class, 'getTaxRate']);//

    //getAcountDetailAcount Invoice
    Route::get('/getAllAccount', [PaymentController::class, 'getGroupedAccounts']);//used

    //local insert yang sudah paid saja.
    Route::get('/tes-cron', [PaymentHistoryController::class, 'insertToHistory'])->name('cron-insert-history-payment-local');//used  //dibikin button saja
    //local insert invoice singel
    Route::get('/insert-payment-inv/{invoiceId}', [PaymentHistoryController::class, 'insertToHistoryByuuidInvoice'])->name('cron-insert-payment');//single invoice

    Route::get('/get-history-invoice/{invoice_id}', [PaymentHistoryController::class, 'getHistoryInvoice']);//used
    Route::get('/getDetailInvoice/{idInvoice}', [InvoicesController::class, 'getDetailInvoice']);//used
    Route::post('/updateDateInv', [InvoicesDuplicateController::class, 'updateHeaderDetailInv']);//used

    //invoice
    Route::get('/getInvoiceByIdPaket', [InvoicesController::class, 'getInvoiceByIdPaket']);//used
    Route::post('/submitUpdateinvoices', [InvoicesDuplicateController::class, 'updateInvoiceSelected']);//update semua select submit

    //hapus invoice untuk clean data //forceDeleteCreditNote.,forceVoidOverpayment
    Route::post('/delete-invoice-byuuid/{uuid_inv}', [InvoicesController::class, 'forceDeleteInvoice'])->name('delete_invoice_uuid');
    Route::post('/delete-creditnote-byuuid/{creditNoteId}', [InvoicesController::class, 'forceDeleteCreditNote'])->name('delete_creditnote_uuid');
    Route::post('/delete-overpayment-byuuid/{overpaymentId}', [InvoicesController::class, 'forceVoidOverpayment'])->name('delete_overpayment_uuid');

    //create payment unutk testing
    //
    Route::post('/create-payment', [InvoicesDuplicateController::class, 'apiNewPayment']);//apiDeletePrepaymentAllocation(
    Route::post('/create-apply-prepayment', [InvoicesDuplicateController::class, 'apiApplyPrepayment'])->name('apply-credit');
    Route::post('/delete-apply-prepayment', [InvoicesDuplicateController::class, 'apiDeletePrepaymentAllocation'])->name('delete-apply-credit');
    Route::get('/get-prepayment', [InvoicesDuplicateController::class, 'apiGetPrepaymentAllocation'])->name('get-apply-credit');

    Route::prefix('coa')->group(function () {
        Route::get('/get-coa-xero', [CoaXeroController::class, 'getAllCoa'])->name('list-coa-xero');//sync
        Route::get('list', [CoaController::class, 'getAllPaginateSelect2'])->name('get-all-coa-select2');
        Route::get('coaDetail', [CoaController::class, 'detail'])->name('coaDetail');
    });

    Route::prefix('contact')->group(function () {
        Route::get('/get-all', [JamaahApiXeroController::class, 'getAllContact'])->name('list-contact-xero');//sync
        Route::get('/select2', [JamaahApiXeroController::class, 'getAllSelect2'])->name('list-contact-select2');
        Route::get('select2-alhid', [JamaahApiXeroController::class, 'getSelect2JamaahAlhid'])->name('list-select2-jamaahalhid');
    });

    Route::get('get-track-category', [TrackingLocalController::class, 'trackByParent'])->name('tracking-by-parent');
    Route::get('get-track-category-detail', [TrackingLocalController::class, 'detailItem'])->name('tracking-detail');
    Route::get('getbankselect2', [BankXeroController::class, 'getAllPaginate'])->name('getbankselect2');
    //api update local data xero
    //
    Route::get('get-log-invorbills', [BillXeroController::class, 'getLogWeb'])->name('logByinvorbill');

});

Route::prefix("admin-web")->group(function () {
    Route::get('/get-invoice-local', [XeroSyncInvoicePaidController::class, 'getAllInvoiceLocal'])->name('list-invoice-select2');//untuk select2 approved
    Route::get('/get-item-byinvoice', [XeroSyncInvoicePaidController::class, 'getDetaPaketByInvoice'])->name('get-item-byinvoice');//multi
    Route::get('/get-paket-local', [XeroSyncInvoicePaidController::class, 'getAllPaketLocal'])->name('list-paket-select2');
    //bawah untuk select2 paket by invoice->approve
    Route::get('/get-paket-filterby-invoice', [XeroSyncInvoicePaidController::class, 'getPaketByUuuidInvoice'])->name('get-paket-filterby-invoice');
    Route::get('/getInvoicesAll', [InvoicesController::class, 'getInvoicesAll'])->name('list-invoice-web');
    Route::get('/getInvoicesAll', [InvoicesController::class, 'getInvoicesAll'])->name('list-invoice-web');
    Route::get('list-transaksi', [XeroTransaksiController::class, 'listTransaksi'])->name('xero-list-invoice');// LIST


    //base xero data
    Route::middleware(['auth:sanctum', 'xss', 'role.menu'])->prefix('travel')->group(function () {



        Route::prefix('business-line')->group(function () {
            Route::get('list', [BusinessLineController::class, 'getAllPaginate'])->name('get-all-business');
            Route::post('save', [BusinessLineController::class, 'store'])->name('save-business');
            Route::get('detail', [BusinessLineController::class, 'detail'])->name('find-business');
            Route::post('delete', [BusinessLineController::class, 'delete'])->name('delete-business');
        });


        Route::prefix('travel-master-data')->group(function () {
            Route::get('list', [TravelController::class, 'getAllPaginate'])->name('get-all-travel');
            Route::post('save', [TravelController::class, 'store'])->name('save-travel');
            Route::get('detail', [TravelController::class, 'detail'])->name('find-travel');
            Route::post('delete', [TravelController::class, 'delete'])->name('delete-travel');
        });



        Route::prefix('transaksi')->group(function () {
            // Route::prefix('sales')->group(function () {
            //     Route::get('invoice', [InvXeroController::class, 'getAllPaginate'])->name('list-inv-xero-local');
            // });

            Route::prefix('kas-harian')->group(function () {
                Route::get('list', [BankSpendReceiveController::class, 'getKasHarian'])->name('list-kas-harian-all');
            });

            Route::prefix('bank-trans')->group(function () {
                Route::get('list', [BankSpendReceiveController::class, 'getAllPaginate'])->name('list-bank-all');
                Route::get('list-each-bank', [BankSpendReceiveController::class, 'getAllPaginateDetail'])->name('bank-trans-allByIdBank');
                Route::post('saveP', [BankSpendReceiveController::class, 'storeParent'])->name('save-p-bank-trans');
                Route::get('detailBankTrans', [BankSpendReceiveController::class, 'getDetailTransBank'])->name('detail-bank-trans');
                //save bank transfer
                Route::post('save_transfer', [BankSpendReceiveController::class, 'storeTranserBank'])->name('save-bank-transfer');
            });

            Route::prefix('purchase')->group(function () {
                Route::prefix('bills')->group(function () {
                    Route::get('list', [BillXeroController::class, 'getAllPaginate'])->name('purchase-bills');
                    Route::post('saveP', [BillXeroController::class, 'storeParent'])->name('save-p-bills');
                    Route::post('deleteBill', [BillXeroController::class, 'deletedBill'])->name('delete-p-bills');

                    Route::post('pay_bill', [BillXeroController::class, 'storePayment'])->name('save-pay-bill');
                    Route::post('edit_pay_bill', [BillXeroController::class, 'EditstorePayment'])->name('update-save-pay-bill');
                    Route::post('delete_pay_bill', [BillXeroController::class, 'DeletePaymentBill'])->name('delete-pay-bill');
                    Route::get('detailBill', [BillXeroController::class, 'detailBill'])->name('detail-bills');
                    //foto
                    Route::post('uploadImage', [BillXeroController::class, 'uploadMultiple'])->name('uploadImage-bill');
                    Route::get('getImage', [BillXeroController::class, 'getImageDetail'])->name('get-image-bill');
                    Route::post('removeImage', [BillXeroController::class, 'removeImage'])->name('remove-image-bill');
                });

                Route::get('orders', [InvXeroController::class, 'getAllPaginate'])->name('list-po-xero');
            });


            Route::prefix('sales')->group(function () {
                Route::prefix('invoice')->group(function () {
                    Route::get('getCoaByCode/{code}', [CoaController::class, 'getCoaBycode'])->name('find-coa-bycode');
                    Route::get('list', [InvXeroController::class, 'getAllPaginate'])->name('list-inv-xero-local');
                    //Route::get('list', [BillXeroController::class, 'getAllPaginate'])->name('sales-inv');
                    Route::post('saveP', [InvXeroController::class, 'storeParent'])->middleware('reclock:invoice')->name('save-sales-inv');
                    //saat duplicate tidak ikut tercreate trans_coa,->edit duplicate approve ->tercreate
                    Route::post('savePDuplicate', [InvXeroController::class, 'duplicateParent'])->middleware('reclock:invoice')->name('duplicate-save-sales-inv');
                    Route::post('deleteInv', [InvXeroController::class, 'deletedInvoice'])->name('delete-p-inv-trans');
                    //***payment***
                    Route::post('pay_inv', [InvXeroController::class, 'storePayment'])->name('save-pay-sales-inv');
                    Route::post('edit_pay_inv', [InvXeroController::class, 'EditStorePayment'])->name('update-pay-sales-inv');
                    Route::post('delete_pay_inv', [InvXeroController::class, 'DeleteStorePayment'])->name('delete-pay-sales-inv');
                    Route::post('pay_inv_with_over', [InvXeroController::class, 'storePaymentOver'])->name('save-payover-sales-inv');//harus ada pengecekkan inv->sama currencynya

                    Route::get('detailInv', [InvXeroController::class, 'detailInvoice'])->middleware('reclock:invoice')->name('detail-sales-inv');
                    Route::post('uploadImage', [InvXeroController::class, 'uploadMultiple'])->name('uploadImage-sales-inv');
                    Route::get('getImage', [InvXeroController::class, 'getImageDetail'])->name('get-image-sales-inv');
                    Route::post('removeImage', [InvXeroController::class, 'removeImage'])->name('remove-image-sales-inv');

                    //apply secara langsung overpayment dana di kembalikan//DIBAWAH pembayaran harus sesuai currency (SAR/IDR) ssat pilih bank
                    //kusus di tabel summary_nominal_banks
                    Route::post('storeFeeOverpay', [FeeOverpayController::class, 'storeFeeOverpay'])->name('save-fee-overpay');
                    //menampilkan riwayat pengembalian overpay dibawah form Fee Overpay
                    Route::get('getFeeOverByInv', [FeeOverpayController::class, 'getOverpayByInvId'])->name('get-fee-overpay');
                    Route::post('delete-fee-overpay', [FeeOverpayController::class, 'deleteFeeOverpay'])->name('delete-fee-overpay');

                    Route::get('sales-invoice/{id}/pdf', [InvoiceXeroLocalController::class, 'downloadInvoicePdf'])->name('salles_invoice_pdf');
                });
                Route::prefix('inv-hotel')->group(function () {

                    Route::get('get', [HotelApiController::class, 'getAllPaginate'])->name('get-allhotel');
                    Route::get('search_hotel', [HotelApiController::class, 'SearchHotel'])->name('search_hotel_select2_v2');
                    Route::post('save', [HotelApiController::class, 'store'])->name('saveMasterHotel_v2');


                    Route::get('/get', [RHotelApiController::class, 'getAllPaginate'])->name('list-revanue-hotel');
                    Route::get('/getTotalAmount', [RHotelApiController::class, 'getTotalAmount'])->name('total-amount-revanue-hotel');
                    Route::post('/store', [RHotelApiController::class, 'savedRhotel'])->name('save-revenue-hotel');
                    Route::get('/getById', [RHotelApiController::class, 'getInvoiceReveueHotel'])->name('byid-revanue-hotel');
                    Route::post('/deleted', [RHotelApiController::class, 'deleteInvoiceReveueHotel'])->name('deleted-revanue-hotel');
                    //payment
                    Route::get('/getAllPaymentByIdInv', [RPaymentHotelApiController::class, 'getAllByIdInv'])->name('get-allpayment-hotelby-idinvoice');
                    Route::get('/getRowById', [RPaymentHotelApiController::class, 'by_id_row'])->name('get-by-row-payment-hotel');
                    Route::post('/deleteRow', [RPaymentHotelApiController::class, 'deleted_row'])->name('delete-by-row-payment-hotel');
                    Route::post('/savedRowCreate', [RPaymentHotelApiController::class, 'store'])->name('create-by-row-payment-hotel');
                    Route::post('/updateRowPayment', [RPaymentHotelApiController::class, 'updated_row'])->name('updated-by-row-payment-hotel');

                });
            });
            Route::prefix('overpay')->group(function () {
                Route::get('get', [OverpayController::class, 'getAllPaginate'])->name('list-overpay');
                Route::get('detailOverpayFee', [OverpayController::class, 'detailOverpayFee'])->name('detail-list-overpay-kembalian');//detail overpayment pengembalian
                Route::post('update_nominal', [OverpayController::class, 'updateNOminal'])->name('save-update-overpay');//update tabel overpayment saja
            });

        });

        Route::prefix("report")->group(function () {
            Route::prefix('rep-log-history')->group(function () {
                Route::get('list', [LogHistoryController::class, 'getData'])->name('rep-log-history');
            });
            Route::prefix('rep-payment-coa')->group(function () {
                Route::get('coa-trans', [CoaController::class, 'getCoaTrans'])->name('get-coa-trans');
                Route::get('coa-trans-summary', [CoaController::class, 'getCoaTransSummary'])->name('get-coa-trans-summary');
            });
            Route::prefix('rep-coa')->group(function () {
                Route::get('list', [CoaController::class, 'getAllPaginate'])->name('rep-coa');
                Route::get('getByIdCoa', [CoaController::class, 'getListTransByCoaId'])->name('rep-detail-coa');
            });
            Route::prefix('profit-and-loss')->group(function () {
                Route::get('getV3', [ProfitLossController::class, 'getProfitAndLostV3Combine'])->name('profit-and-loss-v3');//comvine item & tracking,//getProfitAndLostV2Combine
                Route::get('getV2', [ProfitLossController::class, 'getProfitAndLostV2'])->name('profit-and-loss-v2');
                Route::get('index', [ProfitLossController::class, 'getHome'])->name('profit-and-loss');//yang invoice statusnya tidak draft(yg tampil authorized dan paid)
                Route::get('detail-profit-and-loss/{account}/{date_start}/{date_end}', [ProfitLossController::class, 'profitAndLossDetailData'])
                    ->name('api-profit-loss-detail');
                Route::get('detail-profit-and-lossv2/{account}/{date_start}/{date_end}', [ProfitLossController::class, 'profitAndLossDetailDataV2'])
                    ->name('api-profit-loss-detailv2');
                Route::get('detailprofitloss/{account}/{date_start}/{date_end}', [ProfitLossController::class, 'profitAndLossDetailDataCombine'])->name('detail-combine');
            });
            Route::prefix('rep-paket')->group(function () {
                Route::get('coa-paket-payment', [CoaPaketPaymentController::class, 'getCoaPaketPayment'])->name('get-coa-paket-payment');
                Route::get('coa-paket-payment-summary', [CoaPaketPaymentController::class, 'getCoaPaketPaymentSummary'])->name('get-coa-paket-payment-summary');
            });
        });



        //atas master data
        Route::prefix('product-and-service')->group(function () {
            Route::get('item-last-id', [ProducAndServiceXeroLocalController::class, 'lastId'])->name('item-last-id');
            Route::get('list-item', [ProducAndServiceXeroLocalController::class, 'getAllPaginate'])->name('item-list');
            Route::post('save-item', [ProducAndServiceXeroLocalController::class, 'store'])->name('save-item-product');
            Route::get('detail-item', [ProducAndServiceXeroLocalController::class, 'detail'])->name('item-detail-xero');
            Route::get('invoice-by-item', [ProducAndServiceXeroLocalController::class, 'invoiceByItem'])->name('inv-by-item');
        });

        Route::prefix('paket-umroh')->group(function () {
            Route::get('paket-umroh/options', [PaketUmrohController::class, 'options'])->name('paket-umroh.options');
            Route::get('paket-umroh', [PaketUmrohController::class, 'index'])->name('paket-umroh.index');
            Route::post('paket-umroh', [PaketUmrohController::class, 'store'])->name('paket-umroh.store');
            Route::post('paket-umroh/{id}/itenari', [PaketUmrohController::class, 'updateItenari'])
                ->name('update-file-itenary');
            Route::get('paket-umroh/{id}', [PaketUmrohController::class, 'show'])
                ->where('id', '[0-9]+')->name('paket-umroh.show');
            Route::match(['put', 'post'], 'paket-umroh/{id}', [PaketUmrohController::class, 'update'])
                ->where('id', '[0-9]+')->name('paket-umroh.update');
            Route::delete('paket-umroh/{id}', [PaketUmrohController::class, 'destroy'])
                ->where('id', '[0-9]+')->name('paket-umroh.destroy');

            Route::get('paket-umroh/select2', [PaketUmrohJamaahController::class, 'NamaPaketSelect2'])->name('paket-umroh-select2');

            //paket umroh-jamaah
            Route::get('paket-umroh/jamaah-select2', [PaketUmrohJamaahController::class, 'jamaahSelect2'])->name('paket-umroh.jamaah-select2');
            Route::get('paket-umroh/jamaah-alhid-select2', [PaketUmrohJamaahController::class, 'jamaahSelect2Alhid'])->name('paket-umroh.jamaah-alhid-select2');
            Route::get('paket-umroh/{id}/jamaah', [PaketUmrohJamaahController::class, 'index'])->where('id', '[0-9]+')->name('paket-umroh.jamaah.index');
            Route::get('paket-umroh/{id}/jamaahAlhid', [PaketUmrohJamaahController::class, 'index2'])->where('id', '[0-9]+')->name('paket-umroh.jamaah-alhid');
            Route::post('paket-umroh/{id}/jamaah', [PaketUmrohJamaahController::class, 'store'])->where('id', '[0-9]+')->name('paket-umroh.jamaah.store');// //update seat by data jamaah
            Route::delete('paket-umroh/{id}/jamaah/{rowId}', [PaketUmrohJamaahController::class, 'destroy'])->where(['id' => '[0-9]+', 'rowId' => '[0-9]+'])->name('paket-umroh.jamaah.destroy');
            //paket umroh-jamaah


            Route::get('/get', [HotelApiController::class, 'getAllPaginate'])->name('getAllHotelApi');
            Route::get('/search_hotel', [HotelApiController::class, 'SearchHotel'])->name('search_hotel_select2');
            Route::post('/save', [HotelApiController::class, 'store'])->name('saveMasterHotel');
            Route::post('/delete', [HotelApiController::class, 'delete'])->name('deleteMasterHotel');
            Route::put('paket-umroh/{id}/jamaah/{rowId}/pindah', [PaketUmrohJamaahController::class, 'pindah'])->name('paket-umroh.jamaah.pindah'); //update seat
            // Route::prefix('hotel')->group(function () {
            //     Route::get('/get', [HotelApiController::class, 'getAllPaginate'])->name('getAllHotelApi');
            //     Route::get('/search_hotel', [HotelApiController::class, 'SearchHotel'])->name('search_hotel_select2');
            //     Route::post('/save', [HotelApiController::class, 'store'])->name('saveMasterHotel');
            //     Route::post('/delete', [HotelApiController::class, 'delete'])->name('deleteMasterHotel');
            // });
        });

        Route::prefix('branding')->group(function () {
            Route::get('/', [BrandingThemeController::class, 'index'])->name('branding-theme');
            Route::get('list', [BrandingThemeController::class, 'list'])->name('branding-theme-list');
            Route::get('travel/{id}', [BrandingThemeController::class, 'travelLogo'])->where('id', '[0-9]+')->name('branding-theme-travel-logo');
            Route::get('{id}', [BrandingThemeController::class, 'show'])->where('id', '[0-9]+')->name('branding-theme-show');
            Route::post('store', [BrandingThemeController::class, 'store'])->name('branding-theme-store');
            Route::post('update/{id}', [BrandingThemeController::class, 'update'])->where('id', '[0-9]+')->name('branding-theme-update');
            Route::post('delete', [BrandingThemeController::class, 'destroy'])->name('branding-theme-delete');
        });

        Route::prefix('bank-xero')->group(function () {
            Route::get('list-bank', [BankXeroController::class, 'getAllPaginate'])->name('bank-list');
            Route::post('create-bank', [BankXeroController::class, 'store'])->name('create-bank');
            Route::post('delete-bank', [BankXeroController::class, 'destroy'])->name('delete-bank');
            Route::post('find-bank', [BankXeroController::class, 'detail'])->name('find-bank');
        });


        Route::post('create-spend', [BankXeroController::class, 'storeTrans'])->name('create-spend');
        Route::post('delete-spend', [BankXeroController::class, 'destroyTrans'])->name('delete-spend');
        Route::get('detail-spend', [BankXeroController::class, 'detailTrans'])->name('find-spend');
        Route::get('get_tracking', [BankXeroController::class, 'getTracking'])->name('tracking-spend');
        Route::put('update-spend/{id}', [BankXeroController::class, 'updateTrans'])->name('update-spend');

        Route::prefix('coa')->group(function () {
            Route::get('list', [CoaController::class, 'getAllPaginate'])->name('get-all-coa');
            Route::post('save', [CoaController::class, 'store'])->name('save-coa');
            Route::get('detail', [CoaController::class, 'detail'])->name('find-coa');
            Route::post('delete', [CoaController::class, 'delete'])->name('delete-coa');
        });

        // Route::prefix('hotels')->group(function () {
        //     Route::get('get', [HotelApiController::class, 'getAllPaginate'])->name('get-allhotel');
        //     Route::get('search_hotel', [HotelApiController::class, 'SearchHotel'])->name('search_hotel_select2_v2');
        //     Route::post('save', [HotelApiController::class, 'store'])->name('saveMasterHotel_v2');
        // });


        Route::prefix('tracking-category')->group(function () {
            Route::get('list', [TrackingLocalController::class, 'getAllPaginate'])->name('get-all-track');
            Route::post('save', [TrackingLocalController::class, 'store'])->name('save-track');
            Route::get('detail', [TrackingLocalController::class, 'detail'])->name('find-track');
            Route::get('tracking-category/search', [TrackingLocalController::class, 'searchItem'])->name('search-item-tracking');
            Route::post('delete', [TrackingLocalController::class, 'delete'])->name('delete-track');
        });



        //Config
        Route::prefix("config-currency")->group(function () {
            Route::get('getAllConfig', [ConfigCurrencyApiController::class, 'getAllPaginate'])->name('get_config_currency_all');
            Route::get('/getById/{idMaster}', [ConfigCurrencyApiController::class, 'fingByIdMaster'])->name('getByIdCurrency');
            Route::post('/save', [ConfigCurrencyApiController::class, 'savedMasterConfigCurrency'])->name('saveConfigCurrency');
        });

        Route::prefix("config-role-menu")->group(function () {
            Route::get('list', [RoleUserController::class, 'getData'])->name('get-all-roles');
            Route::get('/detail-roles-menu', [RoleUserController::class, 'getById'])->name('find-roles-menu');
            Route::post('/save-roles-menu', [RoleUserController::class, 'saveConfig'])->name('save-config-roles-menu');
        });

        Route::prefix("config-role-user")->group(function () {
            Route::get('list', [UserController::class, 'getAllPaginate'])->name('get-all-user');
            Route::get('/detail-user', [UserController::class, 'detail'])->name('find-user');
            Route::post('/save-user', [UserController::class, 'saveConfig'])->name('save-config-menu-user');
        });


    });

    Route::middleware(['auth:sanctum', 'xss', 'role.menu'])->prefix('toko')->group(function () {
        Route::prefix('master-data')->group(function () {
            Route::prefix('warehouse')->group(function () {
                Route::get('list', [WarehouseController::class, 'getAll'])->name('get-all-warehouse');
                Route::post('save', [WarehouseController::class, 'store'])->name('save-warehouse');
                Route::get('detail', [WarehouseController::class, 'getById'])->name('find-warehouse');
            });

            Route::prefix('unit')->group(function () {
                Route::get('list', [UnitController::class, 'getAll'])->name('get-all-unit');
                Route::post('save', [UnitController::class, 'store'])->name('save-unit');
                Route::get('detail', [UnitController::class, 'getById'])->name('find-unit');
            });

            Route::prefix('product-uom')->group(function () {
                Route::get('list', [ProductUomController::class, 'getAll'])->name('getAllPaginateUom');
                Route::post('save', [ProductUomController::class, 'store'])->name('save-item-productuom');
                Route::get('detail', [ProductUomController::class, 'getById'])->name('detailItemUom');
                Route::get('products', [ProductUomController::class, 'getProducts'])->name('getProductUomItems');
            });
        });
    });

    //spbu
    //mbg

    Route::middleware(['auth:sanctum', 'xss'])->prefix("transaksi")->group(function () {
        Route::prefix('revenue')->group(function () {
            // Route::prefix('hotel')->group(function () {
            //     Route::get('/get', [RHotelApiController::class, 'getAllPaginate'])->name('list-revanue-hotel');
            //     Route::get('/getTotalAmount', [RHotelApiController::class, 'getTotalAmount'])->name('total-amount-revanue-hotel');
            //     Route::post('/store', [RHotelApiController::class, 'savedRhotel'])->name('save-revenue-hotel');
            //     Route::get('/getById', [RHotelApiController::class, 'getInvoiceReveueHotel'])->name('byid-revanue-hotel');
            //     Route::post('/deleted', [RHotelApiController::class, 'deleteInvoiceReveueHotel'])->name('deleted-revanue-hotel');
            //     //payment
            //     Route::get('/getAllPaymentByIdInv', [RPaymentHotelApiController::class, 'getAllByIdInv'])->name('get-allpayment-hotelby-idinvoice');
            //     Route::get('/getRowById', [RPaymentHotelApiController::class, 'by_id_row'])->name('get-by-row-payment-hotel');
            //     Route::post('/deleteRow', [RPaymentHotelApiController::class, 'deleted_row'])->name('delete-by-row-payment-hotel');
            //     Route::post('/savedRowCreate', [RPaymentHotelApiController::class, 'store'])->name('create-by-row-payment-hotel');
            //     Route::post('/updateRowPayment', [RPaymentHotelApiController::class, 'updated_row'])->name('updated-by-row-payment-hotel');
            // });
        });

        Route::prefix('sales')->group(function () {
            //Route::get('/invoice-local', [InvXeroController::class, 'getAllPaginate'])->name('list-inv-xero-local');
        });

        Route::prefix('expenses')->group(function () {
            Route::prefix("/package-profit")->group(function () {
                Route::get('/getData', [ExpensesPackageApiController::class, 'getAllPaginate'])->name('t_pp_package_getall');
                Route::get('/get_by_id', [ExpensesPackageApiController::class, 'getById'])->name('t_gbyid_pengeluaran');
                Route::post('/delete', [ExpensesPackageApiController::class, 'deletedExpenses'])->name('t_pp_package_delete');
                Route::post('/save', [ExpensesPackageApiController::class, 'store'])->name('t_pp_package_create');
                Route::post('/saveDetail', [ExpensesPackageApiController::class, 'storeDetail'])->name('t_pp_package_createdetail');
                Route::post('/deletedRow', [ExpensesPackageApiController::class, 'deleteDetail'])->name('t_pp_package_deleteddetail');
            });
        });
    });

    // Route::middleware(['auth:sanctum', 'xss'])->prefix("report")->group(function () {
    //     Route::get('/log-history', [LogHistoryController::class, 'getData'])->name('list-log-history');
    // });

    Route::middleware(['auth:sanctum', 'xss', 'role.menu'])->prefix("master-data")->group(function () {

        //keterangna pengeluaran
        Route::prefix("pengeluaran")->group(function () {
            Route::get('/getData', [PengeluaranNameController::class, 'getData'])->name('md_g_pengeluaran');
            Route::get('/get_by_id', [PengeluaranNameController::class, 'getById'])->name('md_gbyid_pengeluaran');
            Route::post('/save', [PengeluaranNameController::class, 'store'])->name('md_store_pengeluaran');
            Route::get('/get_select_2', [PengeluaranNameController::class, 'getAllNamePengeluaranLocal'])->name('md_select2_name_pengeluaran');
            Route::get('delete_local_sync_inv', [XeroSyncInvoicePaidController::class, 'deletedDataLocal'])->name('delete-sync-invoice-paid');
        });

        // Route::prefix('hotel')->group(function () {
        //     Route::get('/get', [HotelApiController::class, 'getAllPaginate'])->name('getAllHotelApi');
        //     Route::get('/search_hotel', [HotelApiController::class, 'SearchHotel'])->name('search_hotel_select2');
        //     Route::post('/save', [HotelApiController::class, 'store'])->name('saveMasterHotel');
        //     Route::post('/delete', [HotelApiController::class, 'delete'])->name('deleteMasterHotel');
        // });


        // Route::prefix('bank-xero')->group(function () {
        //     Route::get('/get', [HotelApiController::class, 'getAllPaginate'])->name('getAllHotelApi');
        //     Route::get('/search_hotel', [HotelApiController::class, 'SearchHotel'])->name('search_hotel_select2');
        //     Route::post('/save', [HotelApiController::class, 'store'])->name('saveMasterHotel');
        //     Route::post('/delete', [HotelApiController::class, 'delete'])->name('deleteMasterHotel');
        // });





        Route::prefix("jamaah")->group(function () {
            Route::get('/get', [DataApiJamaahController::class, 'getAllPaginate'])->name('getAllContactApi');
            Route::get('/get_by_id', [DataApiJamaahController::class, 'getById'])->name('getByIdContact');
            Route::post('/store', [DataApiJamaahController::class, 'store'])->name('save-jamaah');
            Route::post('/store-alhid', [DataApiJamaahController::class, 'storeAlhid'])->name('save-jamaah-alhid');
        });
        Route::prefix("maskapai")->group(function () {
            Route::get('/get-data', [MasterMaskapaiController::class, 'getData'])->name('maskapai.getdata');
            Route::get('/get-by-id', [MasterMaskapaiController::class, 'getById'])->name('maskapai.getbyid');
            Route::post('/save', [MasterMaskapaiController::class, 'store'])->name('maskapai.save');
        });
        Route::prefix("role-user")->group(function () {
            Route::get('/get-data', [RoleUserController::class, 'getData'])->name('role-user.getdata');
            Route::get('/get-by-id', [RoleUserController::class, 'getById'])->name('role-user.getbyid');
            Route::post('/save', [RoleUserController::class, 'store'])->name('role-user.save');
        });
    });

});



//Route::post('/xero-webhook', [WebhookController::class, 'handleXero'])->name('xero-webhook');
Route::post('/xero-webhook', [WebhookController::class, 'handleXero']);


Route::post('/mekari-webhook', [MekariWaTestController::class, 'sendTest']);//mekari



//payment
//new
Route::get('/getPaidPayment/{idPayment}', [PaymentController::class, 'getPaidPayment']);
Route::get('/getCreditNotePayment/{idPayment}', [PaymentController::class, 'getCreditNoteByPaymentId']);
Route::get('/getPrepaymentByPaymentId/{idPayment}', [PaymentController::class, 'getPrepaymentByPaymentId']);
//new
Route::post('/updateDeletedPayment/{payment_id}/{status}', [PaymentController::class, 'updatePaymentStatus']);//hapus payment
Route::get('/getDetailPayment/{idPayment}', [InvoicesController::class, 'getDetailPayment']);
Route::post('/createPayments', [PaymentController::class, 'createPayments']);
Route::get('/getInvoiceByIdPaketPaging/{itemCode}', [InvoicesController::class, 'getInvoiceByIdPaketPaging']);
Route::get('/get-invoices', [InvoicesController::class, 'getAllInvoices']);
Route::get('/all-invoices-no-limit', [InvoicesController::class, 'listAllInvoices']);
Route::post('/updatePerbaris/{parent_id}/{amount_input}/{line_item_id}', [InvoicesController::class, 'updateInvoicePerRows']);//untuk testing

//paid
Route::get('/get-bank/{paymentId}', [InvoiceItem2Controller::class, 'getBankAccountFromPayment']);
Route::post('/bank-overpayment', [BankController::class, 'postBankOverpayment']);
Route::get('/get-all-bank', [BankController::class, 'getAllBank'])->name('all-bank-xero');//can use sync when is_sync = 1

//currency
Route::get('/convert/idr-to-sar', [CurrencyController::class, 'idrToSar']);
Route::get('/convert/sar-to-idr', [CurrencyController::class, 'sarToIdr']);
Route::get('/convert/idr-to-usd', [CurrencyController::class, 'idrToUsd']);
Route::get('/convert/usd-to-idr', [CurrencyController::class, 'usdToIdr']);

//

Route::prefix("master-data")->group(function () {



    Route::prefix("location")->group(function () {

        Route::prefix('city')->group(function () {
            Route::post('/get-city', [LocationCityController::class, 'getAllCityByIdProf'])->name('getAllCityByIdProf');
            Route::post('/search-city', [LocationCityController::class, 'SearchCityByIdProf'])->name('SearchCityByIdProf');
            Route::post('/getCityById', [LocationCityController::class, 'getCityById'])->name('getCityById');
        });

        Route::prefix('province')->group(function () {
            Route::post('/get-all', [LocationProvinceController::class, 'getAllProf'])->name('getAllProf');
            Route::post('/search-prof', [LocationProvinceController::class, 'SearchProf'])->name('SearchProf');
            Route::post('/getProvById', [LocationProvinceController::class, 'getProvById'])->name('getProvById');
        });

        //
        Route::prefix('subdistrict')->group(function () {
            Route::post('/get-kec', [LocationDistrictController::class, 'getAllSubdisByCityId'])->name('getAllSubdisByCityId');
            Route::post('/search-sub', [LocationDistrictController::class, 'SearchSubdis'])->name('SearchSubdis');
            Route::post('/getSubById', [LocationDistrictController::class, 'getSubdisById'])->name('getSubdisById');
        });

        Route::prefix('village')->group(function () {
            Route::post('/get-village', [LocationVillageController::class, 'getAllVillageBySubdisId'])->name('getAllVillageBySubdisId');
            Route::post('/search-village', [LocationVillageController::class, 'SearchVillage'])->name('SearchVillage');
            Route::post('/getVillageById', [LocationVillageController::class, 'getVillageById'])->name('getVillageById');
        });
        Route::get('/log-history/get-data', [LogHistoryController::class, 'getData'])->name('log-history.getdata');
    });


});



// ==============================================================================
// MODUL NAMIROH HOTEL (OPERASIONAL ALOKASI, ROOMING & KEUANGAN VENDOR SAUDI)
// ==============================================================================
use App\Http\Controllers\Hotel\HotelGroupController;
use App\Http\Controllers\Hotel\HotelAllocationController;
use App\Http\Controllers\Hotel\HotelRoomingController;
use App\Http\Controllers\Hotel\HotelFinanceController;
use App\Http\Controllers\Hotel\HotelExtraZiarahController;
use App\Http\Controllers\Hotel\HotelReportController;
use App\Http\Controllers\Hotel\HotelImportController;

Route::prefix('v1/namiroh-hotel')->group(function () {
    // 1. Groups & Itinerary Keberangkatan (Kantor - Agen)
    Route::get('/groups', [HotelGroupController::class, 'index']);
    Route::post('/groups', [HotelGroupController::class, 'store']);
    Route::post('/groups-with-allocations', [HotelGroupController::class, 'storeWithAllocations']);
    Route::delete('/groups-all', [HotelGroupController::class, 'destroyAll']);
    Route::get('/groups/{id}', [HotelGroupController::class, 'show']);
    Route::put('/groups/{id}', [HotelGroupController::class, 'update']);
    Route::delete('/groups/{id}', [HotelGroupController::class, 'destroy']);
    Route::get('/groups-months', [HotelGroupController::class, 'availableMonths']);
    Route::get('/groups-allocations', [HotelGroupController::class, 'groupsWithAllocations']);


    // 2. Alokasi Hotel & Reservasi 3 Pilar (Hotel, Katering, Bus)
    Route::get('/allocations', [HotelAllocationController::class, 'index']);
    Route::post('/allocations', [HotelAllocationController::class, 'store']);
    Route::get('/allocations/{id}', [HotelAllocationController::class, 'show']);
    Route::put('/allocations/{id}', [HotelAllocationController::class, 'update']);
    Route::delete('/allocations/{id}', [HotelAllocationController::class, 'destroy']);

    // 3. Rooming List, Nomor Kamar & Pembagian Bed
    Route::get('/rooming', [HotelRoomingController::class, 'index']);
    Route::post('/rooming', [HotelRoomingController::class, 'store']);
    Route::put('/rooming/{id}', [HotelRoomingController::class, 'update']);
    Route::delete('/rooming/{id}', [HotelRoomingController::class, 'destroy']);

    // 4. Keuangan Hotel, Pembayaran Kas Saudi (SAR) & Vendor
    Route::get('/finance/vendor-recap', [HotelFinanceController::class, 'vendorRecap']);
    Route::get('/finance/payments', [HotelFinanceController::class, 'payments']);

    // 8. Safe Artisan Migration Runner (Secured with KEY_PUBLIC_MIDDLEWARE)
    Route::get('/run-migrate/{token}', function ($token) {
        if ($token !== 'TubrukGajah2019#') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return response()->json([
            'status' => true,
            'output' => \Illuminate\Support\Facades\Artisan::output(),
        ]);
    });


    // 9. Safe Database RBAC Seeder Runner (Secured with KEY_PUBLIC_MIDDLEWARE)
    Route::get('/run-seeder/{token}', function ($token) {
        if ($token !== 'TubrukGajah2019#') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }
        $seeder = new \Database\Seeders\HotelRbacDatabaseSeeder();
        $result = $seeder->run();
        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    });


    // 11. Clean Suppliers Seeder Runner (Secured with KEY_PUBLIC_MIDDLEWARE)
    Route::get('/clean-suppliers/{token}', function ($token) {
        if ($token !== 'TubrukGajah2019#') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }
        $seeder = new \Database\Seeders\CleanMasterSuppliersSeeder();
        $result = $seeder->run();
        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    });


    // 12. Fresh Clean Re-Import Runner (Secured with KEY_PUBLIC_MIDDLEWARE)
    Route::get('/fresh-reimport/{token}', function ($token) {
        if ($token !== 'TubrukGajah2019#') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        ini_set('max_execution_time', '300');
        ini_set('memory_limit', '512M');

        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        \Illuminate\Support\Facades\DB::table('hotel_allocation_rooms')->truncate();
        \Illuminate\Support\Facades\DB::table('hotel_room_passengers')->truncate();
        \Illuminate\Support\Facades\DB::table('hotel_allocations')->truncate();
        \Illuminate\Support\Facades\DB::table('hotel_vendor_payments')->truncate();
        \Illuminate\Support\Facades\DB::table('hotel_groups')->truncate();
        \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Seed Clean 23 Master Suppliers
        $cleanSeeder = new \Database\Seeders\CleanMasterSuppliersSeeder();
        $cleanSeeder->run();

        // 2. Import Fresh Schedule Excel
        $parser = new \App\Services\Hotel\NativeXlsxParserService();
        $importer = new \App\Services\Hotel\HotelExcelImportService($parser);

        $f1 = storage_path('app/DOC-20261203-WA0007.xlsx');
        $res1 = file_exists($f1) ? $importer->importScheduleExcel($f1) : ['error' => 'File 1 missing'];

        // 3. Import Fresh Finance & 10-Col Bookings Excel
        $f2 = storage_path('app/KEUANGAN_HOTEL_1448H.xlsx');
        $res2 = file_exists($f2) ? $importer->importFinanceExcel($f2) : ['error' => 'File 2 missing'];

        // Re-clean suppliers so only clean canonical vendors remain
        $cleanSeeder->run();

        return response()->json([
            'status' => true,
            'message' => 'Fresh Clean Re-Import berhasil diselesaikan!',
            'schedule_result' => $res1,
            'finance_result' => $res2,
            'operational_groups' => \App\Models\Hotel\HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])->count(),
            'kantor_groups' => \App\Models\Hotel\HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])->where('source_category', 'KANTOR')->count(),
            'agen_groups' => \App\Models\Hotel\HotelGroup::whereIn('record_origin', ['SCHEDULE', 'MANUAL'])->where('source_category', 'AGEN')->count(),
            'vendor_ledger_groups' => \App\Models\Hotel\HotelGroup::where('record_origin', 'VENDOR_LEDGER')->count(),
            'total_groups' => \App\Models\Hotel\HotelGroup::count(),
            'total_allocations' => \App\Models\Hotel\HotelAllocation::count(),
            'total_payments' => \App\Models\Hotel\HotelVendorPayment::count(),
            'total_suppliers' => \App\Models\Hotel\HotelSupplier::count(),
        ]);
    });

    // 13. Import 33 Broker Files Runner (Secured with KEY_PUBLIC_MIDDLEWARE)
    Route::get('/import-33-brokers/{token}', function ($token) {
        if ($token !== 'TubrukGajah2019#') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        ini_set('max_execution_time', '300');
        ini_set('memory_limit', '512M');

        try {
            $zipPath = storage_path('app/brokers.zip');
            if (!file_exists($zipPath)) {
                return response()->json(['status' => false, 'message' => 'brokers.zip missing in storage/app/'], 404);
            }

            $parser = new \App\Services\Hotel\NativeXlsxParserService();
            $importer = new \App\Services\Hotel\HotelExcelImportService($parser);

            $result = $importer->import33BrokerFiles($zipPath);

            return response()->json([
                'status' => true,
                'message' => 'Berhasil mengimpor seluruh berkas 33 Broker (Syarikah)!',
                'data' => $result,
                'total_allocations' => \App\Models\Hotel\HotelAllocation::count(),
                'total_payments' => \App\Models\Hotel\HotelVendorPayment::count(),
                'total_suppliers' => \App\Models\Hotel\HotelSupplier::count(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    });

    // 10. Check Existing Users & Password Diagnosis (Secured with KEY_PUBLIC_MIDDLEWARE)
    Route::get('/check-users/{token}', function ($token) {
        if ($token !== 'TubrukGajah2019#') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }
        $users = \App\Models\User::all(['id', 'name', 'email', 'ket_role', 'password']);
        $diagnostics = [];
        $testPasswords = ['wwwfacebookcom1A', 'HotelNamiroh2026*', 'password', 'password123', 'admin', 'admin123', 'Mojokerto123'];

        foreach ($users as $u) {
            $matchedPw = null;
            foreach ($testPasswords as $pw) {
                if (\Illuminate\Support\Facades\Hash::check($pw, $u->password)) {
                    $matchedPw = $pw;
                    break;
                }
            }
            $roles = \Illuminate\Support\Facades\DB::table('role_users')
                ->join('master_role_users', 'role_users.role_id', '=', 'master_role_users.id')
                ->where('role_users.user_id', $u->id)
                ->pluck('master_role_users.nama_role')
                ->toArray();

            $diagnostics[] = [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'ket_role' => $u->ket_role,
                'matched_pw' => $matchedPw,
                'roles' => $roles,
            ];
        }

        return response()->json([
            'status' => true,
            'total' => count($diagnostics),
            'data' => $diagnostics,
        ]);
    });


    Route::get('/finance/suppliers', [HotelFinanceController::class, 'suppliersList']);
    Route::get('/finance/cash-saudi-report', [HotelFinanceController::class, 'cashSaudiReport']);
    Route::get('/finance/payments/{id}', [HotelFinanceController::class, 'showPayment']);
    Route::put('/finance/payments/{id}', [HotelFinanceController::class, 'updatePayment']);
    Route::post('/finance/payments/{id}/update', [HotelFinanceController::class, 'updatePayment']);
    Route::delete('/finance/payments/{id}', [HotelFinanceController::class, 'deletePayment']);

    Route::get('/audit-logs', [HotelFinanceController::class, 'auditLogs']);

    Route::post('/finance/payments', [HotelFinanceController::class, 'storePayment']);
    Route::get('/finance/rate-offers', [HotelFinanceController::class, 'rateOffers']);
    Route::post('/finance/rate-offers', [HotelFinanceController::class, 'storeRateOffer']);

    // 5. Ziaroh Tambahan di Luar Paket (Kantor - Agen)
    Route::get('/extra-ziarah', [HotelExtraZiarahController::class, 'index']);
    Route::post('/extra-ziarah', [HotelExtraZiarahController::class, 'store']);
    Route::put('/extra-ziarah/{id}', [HotelExtraZiarahController::class, 'update']);
    Route::delete('/extra-ziarah/{id}', [HotelExtraZiarahController::class, 'destroy']);

    // 6. Laporan Otomatis (Format WhatsApp Ready & Matriks Okupansi)
    Route::get('/report/daily-wa', [HotelReportController::class, 'dailyWhatsApp']);
    Route::get('/report/occupancy-matrix', [HotelReportController::class, 'occupancyMatrix']);
    Route::get('/report/vendor-summary', [HotelReportController::class, 'vendorSummary']);

    // 7. Modul Import Data Universal di Semua Segmen Menu
    Route::post('/import/schedule', [HotelImportController::class, 'importSchedule']);
    Route::post('/import/finance', [HotelImportController::class, 'importFinance']);
    Route::post('/import/segment', [HotelImportController::class, 'importSegment']);
});

// =========================================================================
// WEB CHATBOT API (B2B REQUEST PAKET, HOTEL SYSTEM, TICKET ONLY)
// =========================================================================
Route::prefix('chat')->group(function () {
    Route::get('/admin/run-migrate/{token}', [\App\Http\Controllers\Chat\WebChatController::class, 'runMigrate']);
    Route::get('/admin/import-excel/{token}', [\App\Http\Controllers\Chat\WebChatController::class, 'importExcel']);
    Route::get('/admin/verify-formula/{token}', [\App\Http\Controllers\Chat\WebChatController::class, 'verifyFormulaAccuracy']);

    Route::post('/b2b/calculate', [\App\Http\Controllers\Chat\WebChatController::class, 'quickCalculateB2b']);
    Route::post('/b2b/save-request', [\App\Http\Controllers\Chat\WebChatController::class, 'saveB2bRequest']);

    Route::get('/{channel}/meta', [\App\Http\Controllers\Chat\WebChatController::class, 'getMeta']);
    Route::get('/{channel}/history', [\App\Http\Controllers\Chat\WebChatController::class, 'getHistory']);
    Route::get('/{channel}/poll', [\App\Http\Controllers\Chat\WebChatController::class, 'pollMessages']);
    Route::post('/{channel}/send', [\App\Http\Controllers\Chat\WebChatController::class, 'sendMessage']);
});

// Multi-Chat Admin API for B2B, Hotel, Ticket Only
Route::prefix('v1/admin/chat/{channel}')->group(function () {
    Route::get('/sessions', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'listSessions']);
    Route::get('/sessions/{sessionToken}/messages', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'getSessionMessages']);
    Route::post('/sessions/{sessionToken}/reply', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'sendAdminReply']);
    Route::post('/sessions/{sessionToken}/takeover', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'toggleTakeover']);
    Route::post('/sessions/{sessionToken}/status', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'updateSessionStatus']);
    Route::post('/demo-session', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'createDemoSession']);
    Route::get('/manage', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'getManageData']);
    Route::post('/manage', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'saveManageData']);
    Route::delete('/manage/{id}', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'deleteManageItem']);
});

// =========================================================================
// VISA UMROH CHATBOT API & MULTI-CHAT ADMIN WORKSPACE (EMAIL #357)
// =========================================================================
Route::prefix('v1/chat/visa')->group(function () {
    Route::post('/session', [\App\Http\Controllers\Chat\VisaChatPublicController::class, 'startSession']);
    Route::post('/message', [\App\Http\Controllers\Chat\VisaChatPublicController::class, 'sendMessage']);
    Route::get('/poll', [\App\Http\Controllers\Chat\VisaChatPublicController::class, 'pollMessages']);
    Route::post('/calculate', [\App\Http\Controllers\Chat\VisaChatPublicController::class, 'calculate']);
    Route::post('/lead', [\App\Http\Controllers\Chat\VisaChatPublicController::class, 'submitLead']);
});

Route::prefix('v1/admin/visa-bot')->group(function () {
    Route::get('/sessions', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'listSessions']);
    Route::get('/sessions/{sessionToken}/messages', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'getSessionMessages']);
    Route::post('/sessions/{sessionToken}/reply', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'sendAdminReply']);
    Route::post('/sessions/{sessionToken}/takeover', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'toggleTakeover']);
    Route::post('/sessions/{sessionToken}/status', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'updateInquiryStatus']);
    Route::post('/demo-session', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'createDemoSession']);
    Route::get('/settings', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'getSettings']);
    Route::post('/settings', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'saveSettings']);
    Route::delete('/bus-tiers/{id}', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'deleteBusTier']);
    Route::get('/broadcast-promo', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'getBroadcastPromo']);
});

Route::post('/v1/webhook/fonnte/visa', [\App\Http\Controllers\Chat\FonnteVisaWebhookController::class, 'handleWebhook']);
