<?php

use App\Http\Controllers\GoHalal\PaketUmrohController;
use App\Http\Controllers\MasterData\CoaController;
use App\Http\Controllers\MasterData\HotelApiController;
use App\Http\Controllers\Report\CoaPaketPaymentController;
use App\Http\Controllers\Report\ProfitLossController;
use App\Http\Controllers\Transaction\Revenue\InvoiceXeroLocalController;
use App\Http\Controllers\Web\MasterData\HotelController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Xero\ContactController;
use App\Http\Controllers\Xero\InvoicesController;
use App\Http\Controllers\Web\Config\CurrencyController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Xero\ProductAndServiceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Transaction\Revenue\XeroTransaksiController;
use App\Http\Controllers\MasterData\MasterMaskapaiController;
use App\Http\Controllers\MasterData\RoleUserController;
use App\Http\Controllers\Transaction\Revenue\RHotelApiController;
use App\Http\Controllers\Report\LogHistoryController;
use App\Http\Controllers\Chat\WebChatController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


// Route::get('/', function () {
//     return 'hello dunia';
// });



// Namiroh Hotel Management Dashboard
Route::get('/namiroh-hotel', function () {
    return view('hotel.dashboard');
})->name('namiroh-hotel.dashboard');

// Visa Chatbot Publik & Admin Multi-Chat Workspace (Email #357)
Route::get('/chat-visa', [\App\Http\Controllers\Chat\VisaChatPublicController::class, 'viewChat'])->name('chat-visa.public');
Route::get('/visa-bot-admin', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'viewAdminPanel'])->name('visa-bot.admin');
Route::get('/travel/admin/visa-bot', [\App\Http\Controllers\Chat\VisaBotAdminController::class, 'viewAdminPanel'])->name('admin-visa-bot');

// Web Chatbot Portal (B2B Request Paket, Sistem Hotel, Ticket Only)
Route::prefix('chat')->group(function () {
    Route::get('/', function () {
        return redirect()->route('chat.b2b');
    });
    Route::get('/b2b', [WebChatController::class, 'b2b'])->name('chat.b2b');
    Route::get('/hotel', [WebChatController::class, 'hotel'])->name('chat.hotel');
    Route::get('/ticketonly', [WebChatController::class, 'ticketonly'])->name('chat.ticketonly');
    Route::get('/b2b/admin', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewB2bAdmin'])->name('chat.b2b.admin');
    Route::get('/hotel/admin', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewHotelAdmin'])->name('chat.hotel.admin');
    Route::get('/ticketonly/admin', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewTicketOnlyAdmin'])->name('chat.ticketonly.admin');
});

// Alias Admin Multi-Chat Workspace (konsisten dengan /visa-bot-admin & /travel/admin/visa-bot)
Route::get('/b2b-bot-admin', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewB2bAdmin'])->name('b2b-bot.admin');
Route::get('/hotel-bot-admin', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewHotelAdmin'])->name('hotel-bot.admin');
Route::get('/ticketonly-bot-admin', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewTicketOnlyAdmin'])->name('ticketonly-bot.admin');
Route::get('/travel/admin/chat-b2b', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewB2bAdmin'])->name('admin-chat-b2b');
Route::get('/travel/admin/chat-hotel', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewHotelAdmin'])->name('admin-chat-hotel');
Route::get('/travel/admin/chat-ticketonly', [\App\Http\Controllers\Chat\ChannelBotAdminController::class, 'viewTicketOnlyAdmin'])->name('admin-chat-ticketonly');

Route::view('/game', 'game', ['name' => 'game']);
Route::get('/cek-path', function () {
    return [
        'base_path' => base_path(),
        'public_path' => public_path(),
        'storage_path' => storage_path(),
    ];
});

Route::get('/', [DashboardController::class, 'index'])->name('home.index');
//Route::get('/', [DashboardController::class, 'cekVa'])->name('cekVaWeb');

Route::prefix('travel')->group(function () {

    Route::prefix('admin')->group(function () {


        Route::get('/list-pengeluaran', [DashboardController::class, 'getWebListPengeluaran'])->name('admin-list-pengeluaran');
        Route::get('/list-invoice', [DashboardController::class, 'getWebListInvoice'])->name('admin-list-invoice');
        Route::get('/hotel-sales-list', [DashboardController::class, 'getHotelSalesList'])->name('admin-list-invoice-sales-hotel');


        Route::prefix('transaction')->group(function () {
            Route::get('inv-local', [DashboardController::class, 'viewListInvXeroLocal'])->name('admin-list-inv-xero-web');
        });

        Route::prefix('master-data')->group(function () {
            Route::get('/hotel', [HotelController::class, 'index'])->name('admin-master-hotel');
            Route::get('/jamaah', [DashboardController::class, 'getJamaah'])->name('admin-master-jamaah');//semua client
            Route::get('/tracking-category', [DashboardController::class, 'getTrackingKategoryist'])->name('admin-master-tracking');
            Route::get('/coa', [DashboardController::class, 'getCoaList'])->name('admin-master-coa');
            Route::get('/role-user', [RoleUserController::class, 'index'])->name('role-user.index');
            Route::get('/maskapai', [MasterMaskapaiController::class, 'index'])->name('maskapai.index');
            Route::get('/business-line', [DashboardController::class, 'getBusiness'])->name('business.index');
            Route::get('/travel', [DashboardController::class, 'getTravel'])->name('travel.index');
            Route::get('/bank-xero', [DashboardController::class, 'getWebListBank'])->name('bank-web-travel');
            Route::get('product-and-service', [DashboardController::class, 'getWebProduct'])->name('product-and-service');
            Route::get('branding', [DashboardController::class, 'branding'])->name('branding');
            Route::get('paket-umroh', [PaketUmrohController::class, 'view'])->name('paket-umroh');
        });

        Route::prefix('config')->group(function () {

            Route::get('/currency', [DashboardController::class, 'getConfigCurrency'])->name('config-currency-web');
            Route::get('/role-user', [DashboardController::class, 'getConfigRoleUser'])->name('config-role-user');
            Route::get('/role-menu', [DashboardController::class, 'getConfigRolesMenu'])->name('config-role-menu');//nama prefix di api
        });


        Route::prefix('transaksi')->group(function () {
            Route::get('bank-trans', [DashboardController::class, 'getTransBank'])->name('web-bank-trans');
            Route::get('kas-harian', [DashboardController::class, 'kasHarian'])->name('web-kas-harian');
            Route::get('bank-trans/{idBank}', [DashboardController::class, 'getTransDetailBank'])->name('web-bank-trans-detail');
            Route::get('bank-trans/{idBank}/{id_trans_bank}', [DashboardController::class, 'getDetailTransBank'])->name('web-bank-trans-detail-detail-trans');
            Route::get('sales-invoice/{idInvoice?}', [DashboardController::class, 'getTransInvoice'])->name('web-sales-inv');
            Route::get('overpay', [DashboardController::class, 'getOverpayWeb'])->name('web-overpay');
            //
            Route::get('/sales-invoice/print/{id}', [InvoiceXeroLocalController::class, 'printInvoice'])->name('salles_invoice_print');
            // routes/web.php
            Route::get('/sales-invoice/preview/{id}', [InvoiceXeroLocalController::class, 'previewInvoice'])
                ->name('salles_invoice_preview');

            Route::get('sales-inv-hotel', [DashboardController::class, 'getWebListPembelianHotel'])->name('web-sales-inv-hotel');
            Route::get('purchase-orders', [DashboardController::class, 'getTransPurchaseOrder'])->name('web-purchase-or');
            Route::get('purchase-bills/{idBill?}', [DashboardController::class, 'getTransPurchaseBill'])->name('web-purchase-bill');//
        });



        Route::prefix('report')->group(function () {
            Route::get('/rep-log-history', [LogHistoryController::class, 'index'])->name('web-log-history-list');
            Route::get('/rep-coa', [DashboardController::class, 'caoList'])->name('web-rep-coa');
            Route::get('rep-coa/{idCoa}', [DashboardController::class, 'detailCoaReport'])->name('view-report-detail-coa');
            Route::get('profit-and-loss', [DashboardController::class, 'profitAndLoss'])->name('view-report-profit-loss');
            Route::get('rep-payment-coa', [CoaController::class, 'viewCoaTrans'])->name('view-report-coa-trans');
            Route::get('detail-profit-and-loss/{account}/{date_start}/{date_end}/', [DashboardController::class, 'profitAndLossDetail'])->name('view-report-profit-loss-detail');
            Route::get('rep-paket', [CoaPaketPaymentController::class, 'viewCoaPaketPayment'])->name('view-report-coa-paket-payment');
        });
    });
});

Route::prefix('toko')->group(function () {
    Route::prefix('admin')->group(function () {
        Route::prefix('master-data')->group(function () {
            Route::get('warehouse', [DashboardController::class, 'warehouse'])->name('admin-master-warehouse');
            Route::get('unit', [DashboardController::class, 'unitsSatuan'])->name('admin-master-unit');
            Route::get('product-uom', [DashboardController::class, 'productUom'])->name('product-uom-web');
        });
    });
});

//print-pdf
Route::get('/invoice/print/{id}', [RHotelApiController::class, 'printInvoice'])->name('invoice_hotel_print');



Route::get('/coba_redirect', function () {
    return "aaa";
});

Route::get('/contactnya', [ContactController::class, 'viewContackForm']);
Route::get('/login_view', [HomeController::class, 'getLogin']);
Route::post('/createContact', [ContactController::class, 'createContact']);
Route::get('/getContact', [ContactController::class, 'getContact']);

//get product &

Route::get('/list_productAndService', [ProductAndServiceController::class, 'viewProduct']);
Route::get('/detailInvoiceWeb/{invoiceId}', [InvoicesController::class, 'viewDetailInvoice']);


Route::get('/xero/list-transaksi', [XeroTransaksiController::class, 'index'])
    ->name('xero-list-transaksi');

Route::get('/api/xero/list-transaksi', [XeroTransaksiController::class, 'listTransaksi']);
Route::post('/api/xero/void/{id}', [XeroTransaksiController::class, 'voidInvoice']);

