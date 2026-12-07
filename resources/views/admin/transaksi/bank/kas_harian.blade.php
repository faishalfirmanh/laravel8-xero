@extends('layouts.app')

@section('content')

<style>
    .summary-card {
        border-radius: 6px;
        padding: 14px 18px;
        font-size: 13px;
        font-weight: 600;
        color: #fff;
    }
    .summary-card .label { font-size: 11px; font-weight: 400; opacity: 0.85; margin-bottom: 2px; }
    .summary-card .amount { font-size: 18px; font-weight: 700; letter-spacing: 0.3px; }
    .card-spend   { background: #c0392b; }
    .card-receive { background: #1a7a4a; }
    .filter-row { gap: 8px; }
</style>

<div class="card shadow mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Kas Harian</h5>
    </div>

    {{-- ── Filter Bar ── --}}
    <div class="px-3 pt-3 pb-2 border-bottom">
        <div class="d-flex flex-wrap align-items-end filter-row">

            {{-- Date Start --}}
            <div>
                <label class="small mb-1 d-block">Dari</label>
                <input type="date" id="filter_date_start" class="form-control form-control-sm"
                       value="{{ date('Y-m-d') }}" style="width:140px;">
            </div>

            {{-- Date End --}}
            <div>
                <label class="small mb-1 d-block">Sampai</label>
                <input type="date" id="filter_date_end" class="form-control form-control-sm"
                       value="{{ date('Y-m-d') }}" style="width:140px;">
            </div>

            {{-- Bank --}}
            <div style="width:220px;">
                <label class="small mb-1 d-block">Bank</label>
                <select id="filter_bank" class="form-control form-control-sm select2-filter-bank" style="width:100%;">
                    <option value="">Semua Bank</option>
                </select>
            </div>

            {{-- Keyword --}}
            <div style="width:200px;">
                <label class="small mb-1 d-block">Referensi</label>
                <input type="text" id="filter_keyword" class="form-control form-control-sm"
                       placeholder="Cari referensi...">
            </div>

            {{-- Tombol --}}
            <div>
                <button id="btn_filter" class="btn btn-primary btn-sm px-3">
                    <i class="ti ti-search"></i> Cari
                </button>
                <button id="btn_reset" class="btn btn-secondary btn-sm px-3 ml-1">
                    <i class="ti ti-refresh"></i> Reset
                </button>
            </div>
        </div>
    </div>

    {{-- ── Summary Cards ── --}}
    <div class="d-flex px-3 pt-3 pb-1" style="gap:12px;">
        <div class="summary-card card-spend" style="min-width:200px;">
            <div class="label">Total Pengeluaran</div>
            <div class="amount" id="summary_spend">Rp 0</div>
        </div>
        <div class="summary-card card-receive" style="min-width:200px;">
            <div class="label">Total Penerimaan</div>
            <div class="amount" id="summary_receive">Rp 0</div>
        </div>
    </div>

    {{-- ── Tabel ── --}}
    <div class="table-responsive p-3">
        <table class="table table-striped table-bordered mt-0" id="tableKasHarian">
            <thead class="table-dark">
                <tr>
                    <th width="4%">No</th>
                    <th width="10%">Tanggal</th>
                    <th>Bank</th>
                    <th>Referensi</th>
                    <th>Paket</th>
                    <th>Dibuat Oleh</th>
                    <th class="text-right">Pengeluaran</th>
                    <th class="text-right">Penerimaan</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {

   
   

    function getFilters() {
        return {
            date_start  : $('#filter_date_start').val() || '{{ date("Y-m-d") }}',
            date_end    : $('#filter_date_end').val()   || '{{ date("Y-m-d") }}',
            uuid_bank   : $('#filter_bank').val()       || null,
            keyword     : $('#filter_keyword').val()    || null,
            kolom_name  : 'reference_detail',
            limit       : 10,
            page        : 1,
        };
    }

    // ── Select2 Filter Bank ──────────────────────────────────────
    $('#filter_bank').select2({
        placeholder: 'Semua Bank',
        allowClear: true,
        ajax: {
            url: "{{ route('getbankselect2') }}",
            type: 'GET',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { page: params.page || 1, keyword: params.term || '', limit: 10, kolom_name: 'name',
                     ids        : ['30', '20','21', '102', '33', '22', '24', '29', '27', '28', '25', '23']
                 };
            },
            processResults: function (response, params) {
                params.page = params.page || 1;
                return {
                    results: $.map(response.data.data, function (item) {
                        return { id: item.id, text: item.name + (item.currency_code ? ' (' + item.currency_code + ')' : '') };
                    }),
                    pagination: { more: response.data.next_page_url !== null }
                };
            },
            cache: true
        }
    });

    // ── DataTable ────────────────────────────────────────────────
    var table = $('#tableKasHarian').DataTable({
        processing : true,
        serverSide : true,
        searching  : false,   // filter manual pakai filter bar
        ordering   : false,
        pageLength : 10,
        language   : { processing: '<div class="spinner-border spinner-border-sm text-primary"></div> Loading...' },
        ajax: {
            url  : "{{ route('list-kas-harian-all') }}",
            type : 'GET',
            headers: { 'Authorization': 'Bearer ' + localStorage.getItem('token') },
            data : function (d) {
                var f = getFilters();
                d.date_start  = f.date_start;
                d.date_end    = f.date_end;
                d.uuid_bank   = f.uuid_bank;
                d.keyword     = f.keyword;
                d.kolom_name  = f.kolom_name;
                d.limit       = d.length  || 10;
                d.page        = Math.floor(d.start / d.length) + 1 || 1;
            },
            dataSrc: function (json) {
                // Update summary cards
                var d = json.data || json;
                $('#summary_spend').text(formatCurrency(d.total_spend));
                $('#summary_receive').text(formatCurrency(d.total_receive));

                // DataTable butuh array rows
                var paginated = d.data;
                // support Laravel paginate envelope
                if (paginated && paginated.data) {
                    json.recordsTotal    = paginated.total    || 0;
                    json.recordsFiltered = paginated.total    || 0;
                    return paginated.data;
                }
                return [];
            }
        },
        columns: [
            {
                data: null,
                className: 'text-center',
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            {
                data: 'date_transaction',
                render: function (data) { return convertStringDateNew(data); }
            },
            { data: 'name_bank' },
            {
                data: 'reference_detail',
                render: function (data) {
                    return data
                        ? '<span title="' + data + '">' + (data.length > 30 ? data.substring(0, 30) + '…' : data) + '</span>'
                        : '-';
                }
            },
        { data: 'nama_paket_payment', defaultContent: '-' },
            { data: 'nama_pembuat',       defaultContent: '-' },
            {
                data: 'total_base_spend',
                className: 'text-right',
                render: function (data) { return data && data > 0 ? formatCurrency(data) : '-'; }
            },
            {
                data: 'total_base_receive',
                className: 'text-right',
                render: function (data) { return data && data > 0 ? formatCurrency(data) : '-'; }
            },
        ]
    });

    // ── Tombol Cari ─────────────────────────────────────────────
    $('#btn_filter').on('click', function () {
        table.ajax.reload(null, false);
    });

    // ── Tombol Reset ─────────────────────────────────────────────
    $('#btn_reset').on('click', function () {
        $('#filter_date_start').val('{{ date("Y-m-d") }}');
        $('#filter_date_end').val('{{ date("Y-m-d") }}');
        $('#filter_keyword').val('');
        $('#filter_bank').val(null).trigger('change');
        table.ajax.reload(null, false);
    });

    // ── Enter di keyword langsung cari ──────────────────────────
    $('#filter_keyword').on('keydown', function (e) {
        if (e.key === 'Enter') $('#btn_filter').trigger('click');
    });

});
</script>
@endpush