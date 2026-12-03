<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Namiroh Hotel - Manajemen Alokasi & Keuangan Saudi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #f4f6f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 14px; }
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .nav-tabs .nav-link { font-weight: 600; color: #495057; border-radius: 8px 8px 0 0; }
        .nav-tabs .nav-link.active { background-color: #ffffff; color: #0d6efd; border-bottom-color: #ffffff; }
        .badge-madinah { background-color: #198754; color: white; }
        .badge-makkah { background-color: #0d6efd; color: white; }
        .report-box { background-color: #212529; color: #00ff66; font-family: monospace; padding: 15px; border-radius: 8px; white-space: pre-wrap; font-size: 13px; max-height: 420px; overflow-y: auto; }
        .stat-card { border-left: 5px solid #0d6efd; padding: 15px; }
        .btn-wa { background-color: #25D366; color: white; }
        .btn-wa:hover { background-color: #1ebe57; color: white; }
        .inline-select { padding: 2px 6px; font-size: 12px; border-radius: 6px; border: 1px solid #ced4da; }
        .table th { font-size: 13px; font-weight: 600; }
        .btn-action { padding: 3px 8px; font-size: 12px; border-radius: 6px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3 sticky-top">
        <a class="navbar-brand fw-bold" href="#"><i class="fa-solid fa-hotel me-2 text-warning"></i>Namiroh Hotel Command Center</a>
        <div class="ms-auto d-flex align-items-center">
            <span class="badge bg-success me-2"><i class="fa-solid fa-circle-check me-1"></i> Live Production</span>
            <a href="/" target="_blank" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-house me-1"></i> Dashboard Utama</a>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- STATS CARDS -->
        <div class="row mb-3">
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2">
                    <div class="text-muted small">Total Grup Keberangkatan</div>
                    <h3 class="fw-bold mb-0 text-primary" id="stat-groups">...</h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2" style="border-left-color: #198754;">
                    <div class="text-muted small">Total Alokasi Hotel</div>
                    <h3 class="fw-bold mb-0 text-success" id="stat-allocations">...</h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2" style="border-left-color: #ffc107;">
                    <div class="text-muted small">Vendor Muassasah Terdaftar</div>
                    <h3 class="fw-bold mb-0 text-warning" id="stat-suppliers">...</h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2" style="border-left-color: #dc3545;">
                    <div class="text-muted small">Total Kas Saudi Terbayar</div>
                    <h3 class="fw-bold mb-0 text-danger" id="stat-payments">...</h3>
                </div>
            </div>
        </div>

        <!-- NAVIGATION TABS -->
        <ul class="nav nav-tabs" id="hotelTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-alloc-btn" data-bs-toggle="tab" data-bs-target="#tab-alloc" type="button">
                    <i class="fa-solid fa-bed me-1 text-primary"></i> Alokasi Hotel & Rooming
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-wa-btn" data-bs-toggle="tab" data-bs-target="#tab-wa" type="button">
                    <i class="fa-brands fa-whatsapp me-1 text-success"></i> Laporan Harian WA
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-finance-btn" data-bs-toggle="tab" data-bs-target="#tab-finance" type="button">
                    <i class="fa-solid fa-money-bill-wave me-1 text-warning"></i> Kas Saudi & Vendor
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-import-btn" data-bs-toggle="tab" data-bs-target="#tab-import" type="button">
                    <i class="fa-solid fa-file-excel me-1 text-success"></i> Import Excel / CSV
                </button>
            </li>
        </ul>

        <div class="tab-content card p-4 border-top-0 rounded-top-0">
            <!-- TAB 1: ALOKASI HOTEL (CRUD & LIVE SEARCH) -->
            <div class="tab-pane fade show active" id="tab-alloc" role="tabpanel">
                <!-- TOOLBAR & FILTERS -->
                <div class="row g-2 mb-3 align-items-center">
                    <div class="col-lg-4 col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="filter-search" class="form-control" placeholder="Cari Hotel, Nama Grup, PIC, Voucher, Guide..." oninput="onSearchInput()">
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <select id="filter-city" class="form-select" onchange="loadAllocations(1)">
                            <option value="">Semua Kota</option>
                            <option value="MADINAH">Madinah</option>
                            <option value="MAKKAH">Makkah</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <select id="filter-status" class="form-select" onchange="loadAllocations(1)">
                            <option value="">Semua Status</option>
                            <option value="CONFIRMED">Confirmed</option>
                            <option value="CHECKED_IN">Checked In</option>
                            <option value="PENDING">Pending</option>
                            <option value="CHECKED_OUT">Checked Out</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <select id="filter-meals" class="form-select" onchange="loadAllocations(1)">
                            <option value="">Semua Meals</option>
                            <option value="FB">FB (Full Board)</option>
                            <option value="BB">BB (Bed & Breakfast)</option>
                            <option value="RO">RO (Room Only)</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6 text-end">
                        <button class="btn btn-primary w-100 fw-bold" data-bs-toggle="modal" data-bs-target="#modalAddAllocation">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Manual
                        </button>
                    </div>
                </div>

                <!-- TABLE ALOKASI -->
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 18%;">Grup / PIC</th>
                                <th style="width: 9%;">Kota</th>
                                <th style="width: 17%;">Hotel</th>
                                <th style="width: 14%;">Check In - Out</th>
                                <th style="width: 7%;" class="text-center">Malam</th>
                                <th style="width: 12%;">Kamar</th>
                                <th style="width: 8%;">Meals</th>
                                <th style="width: 11%;">Status Hotel</th>
                                <th style="width: 8%;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="alloc-table-body">
                            <tr><td colspan="9" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat alokasi kamar...</td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION CONTROLS -->
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap">
                    <div class="text-muted small" id="pagination-info">Menampilkan data...</div>
                    <nav>
                        <ul class="pagination pagination-sm mb-0" id="pagination-links"></ul>
                    </nav>
                </div>
            </div>

            <!-- TAB 2: LAPORAN WA -->
            <div class="tab-pane fade" id="tab-wa" role="tabpanel">
                <h5 class="fw-bold mb-3"><i class="fa-brands fa-whatsapp text-success me-2"></i>Generator Laporan Check-in Harian (Format Resmi Email #293)</h5>
                <div class="row g-3 align-items-center mb-3">
                    <div class="col-auto">
                        <label class="col-form-label fw-bold">Tanggal Check-In:</label>
                    </div>
                    <div class="col-auto">
                        <input type="date" id="report-date" class="form-control" value="2026-06-20">
                    </div>
                    <div class="col-auto">
                        <select id="report-city" class="form-select">
                            <option value="">Semua Kota</option>
                            <option value="MADINAH">Madinah</option>
                            <option value="MAKKAH">Makkah</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <select id="report-source" class="form-select">
                            <option value="">Kantor & Agen</option>
                            <option value="AGEN">Agen</option>
                            <option value="KANTOR">Kantor</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary" onclick="generateReport()"><i class="fa-solid fa-rotate me-1"></i> Tampilkan</button>
                        <button class="btn btn-wa" onclick="copyReport()"><i class="fa-regular fa-copy me-1"></i> Salin ke WhatsApp</button>
                    </div>
                </div>
                <div class="report-box" id="report-content">Pilih tanggal dan klik tombol Tampilkan...</div>
            </div>

            <!-- TAB 3: KEUANGAN KAS SAUDI & VENDOR -->
            <div class="tab-pane fade" id="tab-finance" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-calculator text-warning me-2"></i>Buku Besar Vendor & Rekap Kas Saudi (SAR)</h5>
                    <button class="btn btn-sm btn-outline-warning" onclick="loadVendorRecap()"><i class="fa-solid fa-rotate me-1"></i> Refresh Saldo</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Kode Vendor</th>
                                <th>Nama Vendor / Muassasah</th>
                                <th class="text-end">Total Tagihan (SAR)</th>
                                <th class="text-end">Transfer Bank (SAR)</th>
                                <th class="text-end text-success">Kas Saudi (SAR)</th>
                                <th class="text-end">Total Terbayar (SAR)</th>
                                <th class="text-end text-danger">Sisa Hutang (SAR)</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="vendor-table-body">
                            <tr><td colspan="8" class="text-center text-muted py-3">Memuat data keuangan vendor...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: IMPORT EXCEL -->
            <div class="tab-pane fade" id="tab-import" role="tabpanel">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-file-import text-success me-2"></i>Modul Import Data Excel / CSV (Semua Segmen)</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card p-4 border h-100">
                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-file-excel me-1"></i> 1. Import Alokasi Operasional Hotel</h6>
                            <p class="small text-muted mb-3">Format berkas: <code>DOC-20261203-WA0007.xlsx</code> (Sheet: Rihlah, Jun 26 - Mar 27, Haji, Extend).</p>
                            <form id="form-import-schedule" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Pilih Berkas XLSX / XLS:</label>
                                    <input type="file" id="file-schedule" name="file" class="form-control" required accept=".xlsx,.xls">
                                </div>
                                <button type="submit" id="btn-submit-schedule" class="btn btn-primary w-100 py-2 fw-bold">
                                    <i class="fa-solid fa-upload me-1"></i> Proses Import Alokasi
                                </button>
                            </form>
                            <div id="schedule-import-res" class="mt-3"></div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card p-4 border h-100">
                            <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-file-invoice-dollar me-1"></i> 2. Import Buku Besar Vendor & Kas</h6>
                            <p class="small text-muted mb-3">Format berkas: <code>KEUANGAN HOTEL 1448H.xlsx</code> (25 Sheet Vendor, Setoran, & Total Payment).</p>
                            <form id="form-import-finance" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Pilih Berkas XLSX / XLS:</label>
                                    <input type="file" id="file-finance" name="file" class="form-control" required accept=".xlsx,.xls">
                                </div>
                                <button type="submit" id="btn-submit-finance" class="btn btn-success w-100 py-2 fw-bold">
                                    <i class="fa-solid fa-upload me-1"></i> Proses Import Keuangan
                                </button>
                            </form>
                            <div id="finance-import-res" class="mt-3"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH ALOKASI MANUAL -->
    <div class="modal fade" id="modalAddAllocation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-2"></i>Tambah Alokasi Hotel Manual</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formAddAllocation">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Nama Grup / PIC / Rombongan <span class="text-danger">*</span></label>
                                <input type="text" name="group_name" class="form-control" placeholder="Contoh: PAK UMAM, SHIDIQ, dsb." required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Kategori Sumber</label>
                                <select name="source_category" class="form-select">
                                    <option value="AGEN">AGEN</option>
                                    <option value="KANTOR">KANTOR</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Jumlah Pax</label>
                                <input type="number" name="allocated_pax" class="form-control" min="1" value="40">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Kota Tujuan <span class="text-danger">*</span></label>
                                <select name="city" class="form-select" required>
                                    <option value="MADINAH">MADINAH</option>
                                    <option value="MAKKAH">MAKKAH</option>
                                    <option value="JEDDAH">JEDDAH</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Nama Hotel <span class="text-danger">*</span></label>
                                <input type="text" name="hotel_name_raw" class="form-control" placeholder="Contoh: AMJAD ASSALAM, GOLDEN TULIP, dsb." required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Tanggal Check-In <span class="text-danger">*</span></label>
                                <input type="date" name="check_in" id="add-check-in" class="form-control" required onchange="calculateNights()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Tanggal Check-Out <span class="text-danger">*</span></label>
                                <input type="date" name="check_out" id="add-check-out" class="form-control" required onchange="calculateNights()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Total Malam (Nights)</label>
                                <input type="number" name="total_nights" id="add-total-nights" class="form-control" readonly value="4">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Paket Makan (Meals)</label>
                                <select name="meals_plan" class="form-select">
                                    <option value="FB">FB (Full Board 3x)</option>
                                    <option value="BB">BB (Bed & Breakfast)</option>
                                    <option value="RO">RO (Room Only)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Status Reservasi Hotel</label>
                                <select name="reservation_hotel_status" class="form-select">
                                    <option value="CONFIRMED">CONFIRMED</option>
                                    <option value="PENDING">PENDING</option>
                                    <option value="CHECKED_IN">CHECKED_IN</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Nomor Voucher / KET</label>
                                <input type="text" name="voucher_number" class="form-control" placeholder="Contoh: CONF-RAHA, BAKKAH STAR">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Nama Pemandu / Guide</label>
                                <input type="text" name="guide_name" class="form-control" placeholder="Nama Muthowwif pendamping">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Total Biaya Program (SAR)</label>
                                <input type="number" step="0.01" name="total_charge_sar" class="form-control" placeholder="Contoh: 15500.00">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold">Komposisi Kamar (Rooms)</label>
                                <div class="row g-2">
                                    <div class="col-md-3 col-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">QUAD</span>
                                            <input type="number" name="qty_quad" class="form-control" value="10" min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">TRIPLE</span>
                                            <input type="number" name="qty_triple" class="form-control" value="0" min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">DOUBLE</span>
                                            <input type="number" name="qty_double" class="form-control" value="0" min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">QUINT</span>
                                            <input type="number" name="qty_quint" class="form-control" value="0" min="0">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="btn-save-alloc" class="btn btn-primary fw-bold">
                            <i class="fa-solid fa-save me-1"></i> Simpan Alokasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL DETAIL ALOKASI -->
    <div class="modal fade" id="modalDetailAllocation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-circle-info me-2 text-info"></i>Detail Alokasi Hotel</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" id="detail-modal-body">
                    <div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat detail...</div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let searchTimeout = null;
        let currentPage = 1;

        function onSearchInput() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                loadAllocations(1);
            }, 300);
        }

        function calculateNights() {
            const inDate = document.getElementById('add-check-in').value;
            const outDate = document.getElementById('add-check-out').value;
            if (inDate && outDate) {
                const diff = (new Date(outDate) - new Date(inDate)) / (1000 * 60 * 60 * 24);
                document.getElementById('add-total-nights').value = Math.max(0, Math.round(diff));
            }
        }

        // 1. LOAD DAFTAR ALOKASI HOTEL (AJAX SEARCH & FILTER & PAGINATION)
        function loadAllocations(page = 1) {
            currentPage = page;
            const tbody = document.getElementById('alloc-table-body');
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat alokasi kamar...</td></tr>';

            const keyword = document.getElementById('filter-search').value.trim();
            const city = document.getElementById('filter-city').value;
            const status = document.getElementById('filter-status').value;
            const meals = document.getElementById('filter-meals').value;

            let url = `/api/v1/namiroh-hotel/allocations?page=${page}&per_page=20`;
            if (keyword) url += `&search=${encodeURIComponent(keyword)}`;
            if (city) url += `&city=${encodeURIComponent(city)}`;
            if (status) url += `&reservation_hotel_status=${encodeURIComponent(status)}`;
            if (meals) url += `&meals_plan=${encodeURIComponent(meals)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(res => {
                    const paginated = res.data || {};
                    const items = paginated.data || [];
                    const total = paginated.total || 0;
                    const from = paginated.from || 0;
                    const to = paginated.to || 0;
                    const lastPage = paginated.last_page || 1;

                    // Update pagination info
                    document.getElementById('pagination-info').innerText = `Menampilkan ${from} - ${to} dari ${total.toLocaleString()} data`;

                    if (items.length > 0) {
                        tbody.innerHTML = items.map(a => {
                            const grpName = a.group?.group_name || a.group?.group_code || '-';
                            const cityBadge = a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah';

                            return `
                                <tr id="row-alloc-${a.id}">
                                    <td>
                                        <div class="fw-bold text-dark">${grpName}</div>
                                        <small class="text-muted">${a.voucher_number || '-'}</small>
                                    </td>
                                    <td><span class="badge ${cityBadge}">${a.city}</span></td>
                                    <td class="fw-semibold">${a.hotel_name_raw}</td>
                                    <td><small>${a.check_in} s/d<br>${a.check_out}</small></td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">${a.total_nights}N</span></td>
                                    <td><small>${a.room_summary_text || '-'}</small></td>
                                    <td>
                                        <select class="form-select inline-select" onchange="inlineUpdateMeals(${a.id}, this.value)">
                                            <option value="FB" ${a.meals_plan === 'FB' ? 'selected' : ''}>FB</option>
                                            <option value="BB" ${a.meals_plan === 'BB' ? 'selected' : ''}>BB</option>
                                            <option value="RO" ${a.meals_plan === 'RO' ? 'selected' : ''}>RO</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="form-select inline-select" onchange="inlineUpdateStatus(${a.id}, this.value)">
                                            <option value="CONFIRMED" ${a.reservation_hotel_status === 'CONFIRMED' ? 'selected' : ''}>CONFIRMED</option>
                                            <option value="CHECKED_IN" ${a.reservation_hotel_status === 'CHECKED_IN' ? 'selected' : ''}>CHECKED_IN</option>
                                            <option value="PENDING" ${a.reservation_hotel_status === 'PENDING' ? 'selected' : ''}>PENDING</option>
                                            <option value="CHECKED_OUT" ${a.reservation_hotel_status === 'CHECKED_OUT' ? 'selected' : ''}>CHECKED_OUT</option>
                                            <option value="CANCELLED" ${a.reservation_hotel_status === 'CANCELLED' ? 'selected' : ''}>CANCELLED</option>
                                        </select>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-info btn-action" title="Detail Alokasi" onclick="viewDetail(${a.id})">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-action" title="Hapus Alokasi" onclick="deleteAllocation(${a.id})">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('');

                        renderPaginationLinks(currentPage, lastPage);
                    } else {
                        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada data alokasi yang sesuai filter.</td></tr>';
                        document.getElementById('pagination-links').innerHTML = '';
                    }
                })
                .catch(err => {
                    tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat data: ${err.message}</td></tr>`;
                });
        }

        // 2. RENDER PAGINATION
        function renderPaginationLinks(current, totalPages) {
            const container = document.getElementById('pagination-links');
            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '';
            html += `<li class="page-item ${current === 1 ? 'disabled' : ''}">
                <button class="page-link" onclick="loadAllocations(${current - 1})">Prev</button>
            </li>`;

            let start = Math.max(1, current - 2);
            let end = Math.min(totalPages, current + 2);

            for (let i = start; i <= end; i++) {
                html += `<li class="page-item ${i === current ? 'active' : ''}">
                    <button class="page-link" onclick="loadAllocations(${i})">${i}</button>
                </li>`;
            }

            html += `<li class="page-item ${current === totalPages ? 'disabled' : ''}">
                <button class="page-link" onclick="loadAllocations(${current + 1})">Next</button>
            </li>`;

            container.innerHTML = html;
        }

        // 3. INLINE EDIT HANDLERS (AUTO-SAVE)
        function inlineUpdateMeals(id, mealsPlan) {
            fetch(`/api/v1/namiroh-hotel/allocations/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ meals_plan: mealsPlan })
            })
            .then(res => res.json())
            .then(res => {
                if (res.status) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Meals plan disimpan!', showConfirmButton: false, timer: 1500 });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal mengubah meals', 'error');
                }
            })
            .catch(err => Swal.fire('Error', err.message, 'error'));
        }

        function inlineUpdateStatus(id, status) {
            fetch(`/api/v1/namiroh-hotel/allocations/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ reservation_hotel_status: status })
            })
            .then(res => res.json())
            .then(res => {
                if (res.status) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Status diperbarui!', showConfirmButton: false, timer: 1500 });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal mengubah status', 'error');
                }
            })
            .catch(err => Swal.fire('Error', err.message, 'error'));
        }

        // 4. DELETE ALLOCATION WITH CONFIRMATION
        function deleteAllocation(id) {
            Swal.fire({
                title: 'Hapus Alokasi Ini?',
                text: 'Data kamar dan reservasi rombongan ini akan dihapus secara permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/api/v1/namiroh-hotel/allocations/${id}`, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status) {
                            Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Alokasi berhasil dihapus.', timer: 1500, showConfirmButton: false });
                            const row = document.getElementById(`row-alloc-${id}`);
                            if (row) row.remove();
                            loadOverallStats();
                        } else {
                            Swal.fire('Gagal', res.message || 'Gagal menghapus', 'error');
                        }
                    })
                    .catch(err => Swal.fire('Error', err.message, 'error'));
                }
            });
        }

        // 5. VIEW DETAIL ALLOCATION MODAL
        function viewDetail(id) {
            const modalBody = document.getElementById('detail-modal-body');
            modalBody.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat detail alokasi...</div>';
            const modal = new bootstrap.Modal(document.getElementById('modalDetailAllocation'));
            modal.show();

            fetch(`/api/v1/namiroh-hotel/allocations/${id}`, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(res => {
                    if (res.status && res.data) {
                        const a = res.data;
                        const grp = a.group || {};
                        const rooms = a.rooms || [];
                        let roomRows = rooms.map(r => `<tr><td>${r.room_type}</td><td>${r.quantity} Unit</td><td>${r.nights} Malam</td><td>${r.charge_sar ? Number(r.charge_sar).toLocaleString() + ' SAR' : '-'}</td></tr>`).join('');

                        modalBody.innerHTML = `
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded">
                                        <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-users me-1"></i> Data Rombongan</h6>
                                        <div><b>Grup:</b> ${grp.group_name || grp.group_code}</div>
                                        <div><b>Kategori:</b> <span class="badge bg-secondary">${grp.source_category || 'AGEN'}</span></div>
                                        <div><b>Total Pax:</b> ${grp.total_pax || a.allocated_pax} Pax</div>
                                        <div><b>Durasi & Rute:</b> ${grp.duration_days || '-'} (${grp.flight_route || '-'})</div>
                                        <div><b>Muthowwif:</b> ${a.guide_name || grp.guide_name || '-'}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded">
                                        <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-hotel me-1"></i> Detail Menginap</h6>
                                        <div><b>Kota & Hotel:</b> <span class="badge ${a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah'}">${a.city}</span> ${a.hotel_name_raw}</div>
                                        <div><b>Check-In:</b> ${a.check_in}</div>
                                        <div><b>Check-Out:</b> ${a.check_out} (${a.total_nights} Malam)</div>
                                        <div><b>Meals:</b> <span class="badge bg-info text-dark">${a.meals_plan}</span></div>
                                        <div><b>Voucher:</b> ${a.voucher_number || '-'}</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6 class="fw-bold text-dark mt-2"><i class="fa-solid fa-door-open me-1"></i> Rincian Kamar</h6>
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-light"><tr><th>Tipe Kamar</th><th>Kuantitas</th><th>Durasi</th><th>Subtotal Biaya</th></tr></thead>
                                        <tbody>${roomRows || '<tr><td colspan="4" class="text-center text-muted">Belum ada rincian kamar fisik.</td></tr>'}</tbody>
                                    </table>
                                </div>
                            </div>
                        `;
                    } else {
                        modalBody.innerHTML = '<div class="alert alert-danger">Gagal memuat rincian alokasi.</div>';
                    }
                })
                .catch(err => {
                    modalBody.innerHTML = `<div class="alert alert-danger">Error: ${err.message}</div>`;
                });
        }

        // 6. EVENT SUBMIT FORM TAMBAH MANUAL
        document.getElementById('formAddAllocation').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const btn = document.getElementById('btn-save-alloc');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';

            const rooms = [];
            const qQuad = parseInt(form.qty_quad.value) || 0;
            const qTrpl = parseInt(form.qty_triple.value) || 0;
            const qDbl = parseInt(form.qty_double.value) || 0;
            const qQuint = parseInt(form.qty_quint.value) || 0;

            if (qQuad > 0) rooms.push({ room_type: 'QUAD', quantity: qQuad });
            if (qTrpl > 0) rooms.push({ room_type: 'TRIPLE', quantity: qTrpl });
            if (qDbl > 0) rooms.push({ room_type: 'DOUBLE', quantity: qDbl });
            if (qQuint > 0) rooms.push({ room_type: 'QUINT', quantity: qQuint });

            const payload = {
                group_name: form.group_name.value,
                source_category: form.source_category.value,
                allocated_pax: parseInt(form.allocated_pax.value) || 0,
                city: form.city.value,
                hotel_name_raw: form.hotel_name_raw.value,
                check_in: form.check_in.value,
                check_out: form.check_out.value,
                meals_plan: form.meals_plan.value,
                reservation_hotel_status: form.reservation_hotel_status.value,
                voucher_number: form.voucher_number.value,
                guide_name: form.guide_name.value,
                total_charge_sar: parseFloat(form.total_charge_sar.value) || 0,
                rooms: rooms
            };

            fetch('/api/v1/namiroh-hotel/allocations', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Simpan Alokasi';

                if (res.status) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Alokasi hotel baru berhasil disimpan.', timer: 2000, showConfirmButton: false });
                    bootstrap.Modal.getInstance(document.getElementById('modalAddAllocation')).hide();
                    form.reset();
                    loadAllocations(1);
                    loadOverallStats();
                } else {
                    Swal.fire('Gagal Menyimpan', res.message || 'Periksa kembali data Anda.', 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Simpan Alokasi';
                Swal.fire('Error', err.message, 'error');
            });
        });

        // 7. GENERATE LAPORAN WHATSAPP
        function generateReport() {
            const date = document.getElementById('report-date').value;
            const city = document.getElementById('report-city').value;
            const source = document.getElementById('report-source').value;
            const box = document.getElementById('report-content');
            box.innerText = 'Menghasilkan laporan...';

            let url = '/api/v1/namiroh-hotel/report/daily-wa?date=' + encodeURIComponent(date);
            if (city) url += '&city=' + encodeURIComponent(city);
            if (source) url += '&source=' + encodeURIComponent(source);

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(res => {
                    if (res.status && res.data) {
                        box.innerText = res.data.report;
                    } else {
                        box.innerText = res.message || 'Gagal memuat laporan.';
                    }
                })
                .catch(err => { box.innerText = 'Error: ' + err.message; });
        }

        function copyReport() {
            const text = document.getElementById('report-content').innerText;
            if (!text || text.startsWith('Pilih tanggal') || text.startsWith('Menghasilkan')) {
                Swal.fire('Info', 'Silakan klik Tampilkan terlebih dahulu.', 'info');
                return;
            }
            navigator.clipboard.writeText(text).then(() => {
                Swal.fire({ icon: 'success', title: 'Berhasil Disalin!', text: 'Laporan telah disalin ke clipboard.', timer: 2000, showConfirmButton: false });
            });
        }

        // 8. LOAD REKAPITULASI VENDOR
        function loadVendorRecap() {
            const tbody = document.getElementById('vendor-table-body');
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-3 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat saldo vendor...</td></tr>';

            fetch('/api/v1/namiroh-hotel/finance/vendor-recap', { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(res => {
                    const items = res.data || [];
                    if (items.length > 0) {
                        tbody.innerHTML = items.map(v => {
                            const badgeBg = v.payment_status === 'LUNAS' ? 'bg-success' : (v.payment_status === 'SEBAGIAN' ? 'bg-warning text-dark' : 'bg-danger');
                            return `
                                <tr>
                                    <td class="fw-bold">${v.supplier_code}</td>
                                    <td>${v.supplier_name}</td>
                                    <td class="text-end">${Number(v.total_charge_sar).toLocaleString()} SAR</td>
                                    <td class="text-end">${Number(v.paid_transfer_sar).toLocaleString()} SAR</td>
                                    <td class="text-end text-success fw-bold">${Number(v.paid_cash_saudi_sar).toLocaleString()} SAR</td>
                                    <td class="text-end">${Number(v.total_paid_sar).toLocaleString()} SAR</td>
                                    <td class="text-end text-danger fw-bold">${Number(v.remaining_due_sar).toLocaleString()} SAR</td>
                                    <td class="text-center"><span class="badge ${badgeBg}">${v.payment_status}</span></td>
                                </tr>
                            `;
                        }).join('');
                    } else {
                        tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-3">Belum ada data vendor. Silakan import berkas keuangan.</td></tr>';
                    }
                })
                .catch(err => { tbody.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-3">Gagal memuat vendor: ${err.message}</td></tr>`; });
        }

        // 9. LOAD STATISTIK RINGKASAN KARTU
        function loadOverallStats() {
            fetch('/api/v1/namiroh-hotel/groups?per_page=1', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(d => {
                    document.getElementById('stat-groups').innerText = (d.data?.total || 0).toLocaleString();
                }).catch(() => {});

            fetch('/api/v1/namiroh-hotel/allocations?per_page=1', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(d => {
                    document.getElementById('stat-allocations').innerText = (d.data?.total || 0).toLocaleString();
                }).catch(() => {});

            fetch('/api/v1/namiroh-hotel/finance/vendor-recap', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(d => {
                    const list = d.data || [];
                    document.getElementById('stat-suppliers').innerText = list.length.toLocaleString();
                    const totalPaid = list.reduce((acc, v) => acc + (parseFloat(v.total_paid_sar) || 0), 0);
                    document.getElementById('stat-payments').innerText = 'SAR ' + Math.round(totalPaid).toLocaleString();
                }).catch(() => {});
        }

        // 10. EVENT FORM IMPORT
        document.getElementById('form-import-schedule').addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('file-schedule');
            if (!fileInput.files || fileInput.files.length === 0) return;
            const btn = document.getElementById('btn-submit-schedule');
            const resDiv = document.getElementById('schedule-import-res');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sedang Memproses...';
            resDiv.innerHTML = '<div class="alert alert-info py-2"><i class="fa-solid fa-spinner fa-spin me-2"></i>Mengunggah dan mengimpor alokasi...</div>';

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            fetch('/api/v1/namiroh-hotel/import/schedule', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Alokasi';
                if (res.status && res.data) {
                    const d = res.data;
                    const successMsg = `Berhasil mengimpor: <b>${d.total_groups || 0} Grup</b>, <b>${d.total_allocations || 0} Alokasi Hotel</b>, dan <b>${d.total_rooms || 0} Unit Kamar</b>.`;
                    resDiv.innerHTML = `<div class="alert alert-success py-2">${successMsg}</div>`;
                    Swal.fire({ icon: 'success', title: 'Import Sukses!', html: successMsg });
                    loadOverallStats();
                    loadAllocations(1);
                } else {
                    resDiv.innerHTML = `<div class="alert alert-danger py-2">${res.message || 'Gagal'}</div>`;
                    Swal.fire('Gagal Import', res.message || 'Gagal', 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Alokasi';
                resDiv.innerHTML = `<div class="alert alert-danger py-2">Error: ${err.message}</div>`;
            });
        });

        document.getElementById('form-import-finance').addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('file-finance');
            if (!fileInput.files || fileInput.files.length === 0) return;
            const btn = document.getElementById('btn-submit-finance');
            const resDiv = document.getElementById('finance-import-res');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sedang Memproses...';
            resDiv.innerHTML = '<div class="alert alert-info py-2"><i class="fa-solid fa-spinner fa-spin me-2"></i>Mengunggah dan mengimpor keuangan...</div>';

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            fetch('/api/v1/namiroh-hotel/import/finance', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Keuangan';
                if (res.status && res.data) {
                    const d = res.data;
                    const successMsg = `Berhasil mengimpor: <b>${d.total_suppliers || 0} Akun Vendor Muassasah</b> dan <b>${d.total_payments || 0} Mutasi Pembayaran Kas SAR</b>.`;
                    resDiv.innerHTML = `<div class="alert alert-success py-2">${successMsg}</div>`;
                    Swal.fire({ icon: 'success', title: 'Import Sukses!', html: successMsg });
                    loadOverallStats();
                    loadVendorRecap();
                } else {
                    resDiv.innerHTML = `<div class="alert alert-danger py-2">${res.message || 'Gagal'}</div>`;
                    Swal.fire('Gagal Import', res.message || 'Gagal', 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Keuangan';
                resDiv.innerHTML = `<div class="alert alert-danger py-2">Error: ${err.message}</div>`;
            });
        });

        // INIT LOAD
        document.addEventListener('DOMContentLoaded', () => {
            loadOverallStats();
            loadAllocations(1);
            generateReport();
            loadVendorRecap();
        });
    </script>
</body>
</html>
