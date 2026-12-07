<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\MasterData\BankXero;
use App\Models\MasterData\BrandingThemes;
use App\Models\MasterData\MasterCurrency;
use Illuminate\Http\Request;
use App\Models\MasterData\Menu;
use App\Models\MasterData\MasterRoleUser;
use App\Models\MasterData\TravelName;
use App\Models\MasterData\BusinessLine;
use Validator;
use App\Traits\ApiResponse;

class DashboardController extends Controller
{
    public function index()
    {
        // Contoh data dummy untuk Select2
        $data['agen_list'] = [
            ['id' => 1, 'nama' => 'Agen Jakarta'],
            ['id' => 2, 'nama' => 'Agen Bandung'],
            ['id' => 3, 'nama' => 'Agen Surabaya'],
        ];

        return view('admin.dashboard', $data);
    }

    public function viewListInvXeroLocal()
    {
        return view('admin.transaksi.sales.list_inv_from_xero');
    }


    public function cekVa()
    {
        return view('xero.cekva');
    }

    public function profitAndLoss()
    {
        // return view('admin.report.profit_loss');//jadi 1 total
        return view('admin.report.profit_loss_masing2');//masing-masing
    }

    public function viewCoaTrans()
    {
        return view('admin.report.payment_coa');
    }

    // public function profitAndLossDetail($account, $date_start, $date_end, $track_paket = [], $track_divisi)
    // {
    //     return view('admin.report.profit_loss_detail');
    // }


    public function getWebListInvoice()
    {
        $list_currency = MasterCurrency::where("is_active", 1)->get();
        return view('admin.list_invoices', compact('list_currency'));
    }

    public function getWebListPengeluaran()
    {
        return view('admin.master.list_pengeluaran');
    }

    public function getWebListBank()
    {
        return view('admin.master.bank');
    }

    public function getWebListPembelianHotel()
    {
        return view('admin.transaksi.pembelian_hotel');
    }

    public function getConfigCurrency()
    {
        return view('admin.config.config_currency');
    }

    public function getJamaah()
    {
        return view('admin.master.jamaah');
    }

    public function branding()
    {
        $travels = TravelName::get();
        return view('admin.master.branding_thames', compact('travels'));
    }

    public function getHotelSalesList()
    {
        return view('admin.master.hotel_sales');
    }

    public function getTrackingKategoryist()
    {
        return view('admin.master.tracking');
    }

    public function getCoaList()
    {
        return view('admin.master.coa');
    }

    public function getBusiness()
    {
        return view('admin.master.business');
    }

    public function getTravel()
    {
        return view('admin.master.travel');
    }


    public function getConfigRolesMenu()
    {
        $get_menu = Menu::orderBy('urutan', 'asc')->get();
        $get_divisi = MasterRoleUser::orderBy('id', 'desc')->get();
        $get_all_travel = TravelName::orderBy('id', 'desc')->get();
        return view('admin.config.config_role', ['menu_list' => $get_menu, 'get_divisi' => $get_divisi, 'travel' => $get_all_travel]);
    }

    public function getConfigRoleUser()
    {
        $get_menu = Menu::orderBy('urutan', 'asc')->get();
        $get_divisi = MasterRoleUser::orderBy('id', 'desc')->get();
        $get_all_travel = TravelName::orderBy('id', 'desc')->get();
        return view('admin.config.config_role_user', ['menu_list' => $get_menu, 'get_divisi' => $get_divisi, 'travel' => $get_all_travel]);
    }

    public function getTransInvoice($idInvoice = null)
    {
        $travel = TravelName::get();
        $bank = BankXero::get();
        $cur = MasterCurrency::where('is_active', 1)->get();
        $branding = BrandingThemes::all();
        return view('admin.transaksi.sales.list_inv_from_xero', compact('travel', 'bank', 'idInvoice', 'cur', 'branding'));
    }

    public function getOverpayWeb()
    {
        return view('admin.transaksi.overpay');
    }

    public function warehouse()
    {

        return view('admin.toko.master_data.warehouse');
    }

    public function unitsSatuan()
    {
        return view('admin.toko.master_data.unit');
    }

    public function productUom()
    {
        return view('admin.toko.master_data.productuom');
    }

    public function getWebProduct()
    {
        return view('admin.master.product_service');
    }


    public function getTransPurchaseOrder()
    {
        return view('admin.transaksi.purchase.list_po');
    }
    //


    public function profitAndLossDetail(Request $request, $account, $date_start, $date_end)
    {
        return view('admin.report.profitlossdetailv2', [
            'account' => $account,
            'dateStart' => $date_start,
            'dateEnd' => $date_end,
        ]);
    }

    public function getTransPurchaseBill($idBill = null)
    {
        $list_currency = MasterCurrency::where("is_active", 1)->get();
        return view('admin.transaksi.purchase.list_bill', compact('list_currency', 'idBill'));
    }

    public function getTransBank()
    {
        return view('admin.transaksi.bank.list_bank');
    }

    public function kasHarian()
    {
        return view('admin.transaksi.bank.kas_harian');
    }

    public function getTransDetailBank($idBank = null)
    {
        return view('admin.transaksi.bank.list_trans_bank', ['id' => $idBank]);
    }

    public function getDetailTransBank($idBank, $id_trans_bank = null)
    {
        return view('admin.transaksi.bank.list_trans_bank', ['idBank' => $idBank, 'id' => $id_trans_bank]);
    }


    public function caoList()
    {
        return view('admin.report.report_coa');
    }

    public function detailCoaReport($idCoa)
    {
        return view('admin.report.report_detail_coa', ['id' => $idCoa]);
    }
}
