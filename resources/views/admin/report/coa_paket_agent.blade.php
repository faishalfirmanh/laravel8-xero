

{{-- CSS select2: hapus dua baris <link> ini kalau layout / @push('styles') Anda sudah memuatnya --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css">

<style>
    .ag-filter label { display: block; margin-bottom: .25rem; font-size: .85rem; font-weight: 600; }
    .ag-filter .select2-container { width: 100% !important; }
    .ag-filter .ag-quick { margin: 0 .25rem .25rem 0; }
</style>

<div class="card shadow mb-5">
    <div class="card-header ag-filter">
        <h5 class="mb-3">Laporan Paket Agent</h5>

        <div class="row">
            <div class="col-12 col-md-6 mb-3">
                <label for="agPaketId">Nama item paket agent</label>
                <select id="agPaketId" class="form-control" multiple="multiple"></select>
                <div class="small text-muted mt-1">Boleh pilih lebih dari satu. Kosongkan untuk menampilkan semua paket agent.</div>
            </div>
            <div class="col-6 col-md-2 mb-3">
                <label for="agDateStart">Dari tanggal <span class="text-danger">*(issue date)</span></label>
                <input type="date" id="agDateStart" class="form-control" value="{{ $today ?? now()->format('Y-m-d') }}">
            </div>
            <div class="col-6 col-md-2 mb-3">
                <label for="agDateEnd">Sampai tanggal  <span class="text-danger">*(issue date)</span></label>
                <input type="date" id="agDateEnd" class="form-control" value="{{ $today ?? now()->format('Y-m-d') }}">
            </div>
            <div class="col-12 col-md-2 mb-3">
                <label class="d-none d-md-block">&nbsp;</label>
                <button type="button" id="agBtnApply" class="btn btn-primary w-100">Tampilkan</button>
            </div>
        </div>

        <div>
            <button type="button" class="btn btn-sm btn-outline-secondary ag-quick" data-range="today">Hari ini</button>
            <button type="button" class="btn btn-sm btn-outline-secondary ag-quick" data-range="yesterday">Kemarin</button>
            <button type="button" class="btn btn-sm btn-outline-secondary ag-quick" data-range="7days">7 hari ke belakang</button>
            <button type="button" class="btn btn-sm btn-outline-secondary ag-quick" data-range="next7days">7 hari ke depan</button>
            <button type="button" class="btn btn-sm btn-outline-secondary ag-quick" data-range="month">Bulan ini</button>
        </div>

        <div id="agHint" class="alert alert-warning py-2 mt-3 mb-0" style="display:none;"></div>
    </div>

    <div class="card-body pb-0" id="agSummary" style="display:none;">
        <div class="row">
            <div class="col-12 col-md-6 mb-2">
                <div class="border rounded p-3">
                    <div class="text-muted small">Fee agen (COA <span id="agCoaLabel">-</span>)</div>
                    <div class="h4 mb-0"><span id="agFeeCount">-</span> <small class="text-muted">transaksi</small></div>
                    <div class="small">Total fee: Rp <span id="agFeeTotal">-</span></div>
                </div>
            </div>
            <div class="col-12 col-md-6 mb-2">
                <div class="border rounded p-3 border-danger">
                    <div class="text-muted small">Invoice belum bayar</div>
                    <div class="h4 mb-0"><span id="agDueCount">-</span> <small class="text-muted">invoice</small></div>
                    <div class="small">Total tagihan: Rp <span id="agDueTotal">-</span></div>
                </div>
            </div>
        </div>
    </div>

    <div id="agLoading" class="text-center my-4" style="display:none;">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="mt-2">Loading data...</div>
    </div>

    <div class="table-responsive p-3" id="agWrapTable" style="display:none;">
        <div class="font-weight-bold mb-2">Daftar invoice yang dihitung</div>
        <table class="table table-striped table-bordered mt-0" id="agTable" style="width:100%;">
            <thead class="table-dark">
                <tr>
                    <th width="4%">No</th>
                    <th>Invoice</th>
                    <th>Tgl invoice</th>
                    <th>Jatuh tempo</th>
                    <th>Status</th>
                    <th class="text-right">Total (Rp)</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function () {

    // ====== KONFIGURASI ======
    const AG_KEY    = 'TubrukGajah2019';                // key API (terlihat di browser, lihat catatan)
    const AG_METHOD = 'GET';                             // ganti 'POST' kalau route summary-nya POST
    const AG_URL_SUMMARY = `{{ route('sumary-agent-payment') }}`;   // nama route sesuai ejaan Anda
    const AG_URL_PAKET   = `{{ route('list-paket-item-agen') }}`;

    let agTable = null;

    function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }

    function fmtNum(n) {
        n = parseFloat(n) || 0;
        return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    function fmtDate(v) {
        if (!v) return '-';
        let p = String(v).substring(0, 10).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : v;
    }

    function ymd(d) {
        const z = n => String(n).padStart(2, '0');
        return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
    }

    function authHeaders() {
        let h = { 'Accept': 'application/json' };
        let token = localStorage.getItem('token');
        if (token) h['Authorization'] = 'Bearer ' + token;
        return h;
    }

    // ====== SELECT2 MULTI: paket_id[] ======
    function initPaketSelect() {
        const limit = 10;

        $('#agPaketId').select2({
            theme: 'bootstrap4',
            placeholder: 'Pilih nama item paket agent',
            allowClear: true,
            width: '100%',
            dropdownParent: $('body'),
            language: {
                searching:   function () { return 'Mencari...'; },
                noResults:   function () { return 'Paket tidak ditemukan'; },
                loadingMore: function () { return 'Memuat lainnya...'; }
            },
            ajax: {
                url: AG_URL_PAKET,
                dataType: 'json',
                delay: 300,
                headers: authHeaders(),
                data: function (params) {
                    return {
                        key: AG_KEY,
                        keyword: params.term || '',
                        page: params.page || 1,
                        limit: limit
                    };
                },
                processResults: function (response, params) {
                    params.page = params.page || 1;

                    // toleran terhadap bentuk respons: data.results | data | results
                    let items = (response && response.data && response.data.results)
                             || (response && Array.isArray(response.data) ? response.data : null)
                             || (response && response.results)
                             || [];

                    return {
                        results: $.map(items, function (item) {
                            return { id: item.id, text: item.nama_paket || item.text || item.name };
                        }),
                        pagination: { more: items.length >= limit }
                    };
                },
                cache: true
            }
        });
    }

    // ====== HIT API ======
    function resetView() {
        $('#agSummary, #agWrapTable').hide();
    }

    function renderTable(list) {
        if (agTable) {
            agTable.destroy();
            $('#agTable tbody').empty();
        }

        agTable = $('#agTable').DataTable({
            data: list,
            destroy: true,
            order: [[2, 'asc']],
            columns: [
                { data: null, className: 'text-center', orderable: false,
                  render: function (d, t, r, meta) { return meta.row + 1; } },
                { data: 'invoice_number', render: function (d) { return esc(d); } },
                { data: 'issue_date',     render: function (d) { return fmtDate(d); } },
                { data: 'due_date',       render: function (d) { return fmtDate(d); } },
                { data: 'status',         render: function (d) { return '<span class="badge badge-info">' + esc(d) + '</span>'; } },
                { data: 'total_rupiah',   className: 'text-right', render: function (d) { return fmtNum(d); } }
            ]
        });
    }

    function loadAgent() {
        let start = $('#agDateStart').val();
        let end   = $('#agDateEnd').val();

        if (!start || !end) {
            $('#agHint').text('Tanggal awal dan akhir wajib diisi.').show();
            resetView();
            return;
        }
        if (end < start) {
            $('#agHint').text('Tanggal akhir tidak boleh lebih kecil dari tanggal awal.').show();
            resetView();
            return;
        }
        $('#agHint').hide();

        $('#agLoading').show();
        resetView();

        $.ajax({
            url: AG_URL_SUMMARY,
            method: AG_METHOD,
            headers: authHeaders(),
            data: {
                key: AG_KEY,
                date_start: start,
                date_end: end,
                paket_id: $('#agPaketId').val() || []     // terkirim sebagai paket_id[]=..&paket_id[]=..
            },
            success: function (res) {
                let d = (res && res.data) || {};

                $('#agCoaLabel').text(d.fee_agen_coa || '-');
                $('#agFeeCount').text(d.fee_agen_count ?? 0);
                $('#agFeeTotal').text(fmtNum(d.fee_agen_total));
                $('#agDueCount').text(d.belum_bayar_count ?? 0);
                $('#agDueTotal').text(fmtNum(d.belum_bayar_sisa));

                renderTable(d.belum_bayar_list || []);

                $('#agSummary, #agWrapTable').show();
            },
            error: function (xhr) {
                let j = xhr.responseJSON || {};
                let msg = j.message || '';

                // error validasi: gabungkan pesan per field
                let errs = j.errors || (j.message && typeof j.message === 'object' ? j.message : null);
                if (errs && typeof errs === 'object') {
                    msg = Object.values(errs).flat().join(' ');
                }
                $('#agHint').text(msg || 'Gagal mengambil data.').show();
            },
            complete: function () {
                $('#agLoading').hide();
            }
        });
    }

    // ====== EVENT ======
    $('#agBtnApply').on('click', loadAgent);

    $('.ag-quick').on('click', function () {
        let now = new Date(), from = new Date(), to = new Date();
        switch ($(this).data('range')) {
            case 'yesterday': from.setDate(now.getDate() - 1); to = new Date(from); break;
            case '7days':     from.setDate(now.getDate() - 6); break;
            case 'next7days': to.setDate(now.getDate() + 7); break;
            case 'month':     from = new Date(now.getFullYear(), now.getMonth(), 1); break;
        }
        $('#agDateStart').val(ymd(from));
        $('#agDateEnd').val(ymd(to));
        loadAgent();
    });

    initPaketSelect();
});
</script>
@endpush