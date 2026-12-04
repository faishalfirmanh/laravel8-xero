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
        body { background-color: #f4f6f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 13.5px; }
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .nav-tabs .nav-link { font-weight: 600; color: #495057; border-radius: 8px 8px 0 0; }
        .nav-tabs .nav-link.active { background-color: #ffffff; color: #0d6efd; border-bottom-color: #ffffff; }
        .badge-madinah { background-color: #198754; color: white; }
        .badge-makkah { background-color: #0d6efd; color: white; }
        .report-box { background-color: #212529; color: #00ff66; font-family: monospace; padding: 15px; border-radius: 8px; white-space: pre-wrap; font-size: 13px; max-height: 420px; overflow-y: auto; }
        .stat-card { border-left: 5px solid #0d6efd; padding: 15px; }
        .btn-wa { background-color: #25D366; color: white; }
        .btn-wa:hover { background-color: #1ebe57; color: white; }
        .table th { font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        .btn-action { padding: 2px 7px; font-size: 11.5px; border-radius: 5px; }
        
        /* STATUS COLORS SESUAI EMAIL #297 */
        .status-select-CONFIRMED { background-color: #0d6efd !important; color: #ffffff !important; font-weight: bold; }
        .status-select-CHECKED_IN { background-color: #fd7e14 !important; color: #ffffff !important; font-weight: bold; }
        .status-select-CHECKED_OUT { background-color: #6c757d !important; color: #ffffff !important; }
        .status-select-AMEND { background-color: #ffc107 !important; color: #000000 !important; font-weight: bold; border: 1px solid #d39e00; }
        .status-select-PENDING { background-color: #ffffff !important; color: #212529 !important; border: 1px solid #ced4da; }
        .status-select-CANCELLED { background-color: #dc3545 !important; color: #ffffff !important; font-weight: bold; }

        .vendor-pill { cursor: pointer; white-space: nowrap; border-radius: 20px; font-weight: 600; font-size: 12.5px; padding: 5px 14px; margin-right: 6px; margin-bottom: 6px; border: 1px solid #dee2e6; background: #fff; color: #495057; transition: all 0.2s; }
        .vendor-pill:hover { background-color: #e9ecef; }
        .vendor-pill.active { background-color: #ffc107; color: #000; border-color: #ffc107; box-shadow: 0 2px 6px rgba(255,193,7,0.4); }
        .pills-scroller { display: flex; overflow-x: auto; padding-bottom: 4px; scrollbar-width: thin; }
        .sub-tab-btn { font-size: 13px; font-weight: 600; padding: 6px 16px; border-radius: 20px; }
        
        .group-card { border: 1px solid #dee2e6; border-radius: 10px; margin-bottom: 15px; overflow: hidden; background: #fff; }
        .group-card-header { background: #f8f9fa; border-bottom: 1px solid #dee2e6; padding: 10px 15px; font-weight: 600; }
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
                    <div class="text-muted small">Vendor Muassasah Resmi</div>
                    <h3 class="fw-bold mb-0 text-warning" id="stat-suppliers">23</h3>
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
                    <i class="fa-solid fa-bed me-1 text-primary"></i> Alokasi Hotel (Group-Centric View)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-finance-btn" data-bs-toggle="tab" data-bs-target="#tab-finance" type="button">
                    <i class="fa-solid fa-money-bill-wave me-1 text-warning"></i> Kas Saudi & Vendor (Email #296)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-wa-btn" data-bs-toggle="tab" data-bs-target="#tab-wa" type="button">
                    <i class="fa-brands fa-whatsapp me-1 text-success"></i> Laporan Harian WA (Email #295)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-import-btn" data-bs-toggle="tab" data-bs-target="#tab-import" type="button">
                    <i class="fa-solid fa-file-excel me-1 text-success"></i> Import Excel / CSV
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-audit-btn" data-bs-toggle="tab" data-bs-target="#tab-audit" type="button" onclick="loadAuditLogs(1)">
                    <i class="fa-solid fa-clock-rotate-left me-1 text-info"></i> Jejak Riwayat (Audit Trail)
                </button>
            </li>
        </ul>

        <div class="tab-content card p-4 border-top-0 rounded-top-0">
            <!-- TAB 1: ALOKASI HOTEL (EMAIL #297: GROUPED VIEW, STATUS WARNA, SYARIKAH) -->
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
                        <select id="filter-city" class="form-select" onchange="loadGroupCentricAllocations(1)">
                            <option value="">Semua Kota</option>
                            <option value="MADINAH">Madinah</option>
                            <option value="MAKKAH">Makkah</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <select id="filter-status" class="form-select" onchange="loadGroupCentricAllocations(1)">
                            <option value="">Semua Status</option>
                            <option value="CONFIRMED">Confirmed (Biru)</option>
                            <option value="CHECKED_IN">Check In (Orange)</option>
                            <option value="CHECKED_OUT">Check Out (Abu-abu)</option>
                            <option value="AMEND">Amend (Kuning)</option>
                            <option value="PENDING">Pending (Putih)</option>
                            <option value="CANCELLED">Cancelled (Merah)</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <select id="filter-source" class="form-select" onchange="loadGroupCentricAllocations(1)">
                            <option value="">Kantor & Agen</option>
                            <option value="KANTOR">Khusus Kantor</option>
                            <option value="AGEN">Khusus Agen</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6 text-end">
                        <button class="btn btn-primary w-100 fw-bold" data-bs-toggle="modal" data-bs-target="#modalAddAllocation">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Manual
                        </button>
                    </div>
                </div>

                <!-- VIEW TOGGLE BUTTONS -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="small text-muted" id="group-view-count">Memuat grup keberangkatan...</span>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary active" id="btn-view-grouped" onclick="toggleViewMode('grouped')">
                            <i class="fa-solid fa-table-cells-large me-1"></i> Tampilan Berdasarkan Grup Rombongan
                        </button>
                        <button class="btn btn-outline-secondary" id="btn-view-flat" onclick="toggleViewMode('flat')">
                            <i class="fa-solid fa-list me-1"></i> Tampilan Tabel Datar
                        </button>
                    </div>
                </div>

                <!-- CONTAINER GROUP-CENTRIC VIEW (EMAIL #297) -->
                <div id="grouped-allocations-container">
                    <div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat rombongan hotel...</div>
                </div>

                <!-- CONTAINER FLAT TABLE VIEW -->
                <div class="table-responsive d-none" id="flat-table-container">
                    <table class="table table-hover table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Grup / PIC</th>
                                <th>Kota</th>
                                <th>Hotel</th>
                                <th>Check In - Out</th>
                                <th class="text-center">Malam</th>
                                <th>Kamar</th>
                                <th>Syarikah & No. Res</th>
                                <th>Status Hotel</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="alloc-flat-table-body">
                            <tr><td colspan="9" class="text-center py-4 text-muted">Memuat data alokasi...</td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION CONTROLS -->
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap">
                    <div class="text-muted small" id="pagination-info">Menampilkan data...</div>
                    <nav><ul class="pagination pagination-sm mb-0" id="pagination-links"></ul></nav>
                </div>
            </div>

            <!-- TAB 2: KAS SAUDI & VENDOR (PER VENDOR TABS + 10 KOLOM EMAIL #296) -->
            <div class="tab-pane fade" id="tab-finance" role="tabpanel">
                <!-- VENDOR TABS PILLS -->
                <div class="card p-3 bg-light mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                        <span class="small fw-bold text-muted"><i class="fa-solid fa-building me-1 text-warning"></i>PILIH TAB VENDOR MUASSASAH (23 VENDOR RESMI):</span>
                        <div style="min-width: 280px;">
                            <select id="select-vendor-dropdown" class="form-select form-select-sm" onchange="selectVendorById(this.value)">
                                <option value="">-- Tampilkan Semua Vendor --</option>
                            </select>
                        </div>
                    </div>
                    <div class="pills-scroller" id="vendor-pills-container">
                        <button class="vendor-pill active" id="pill-all" onclick="selectVendorById('')">Semua Vendor</button>
                    </div>
                </div>

                <!-- VENDOR FINANCIAL SUMMARY CARD -->
                <div class="card p-3 mb-3 border" id="active-vendor-card" style="background: linear-gradient(135deg, #ffffff 0%, #f1f3f5 100%);">
                    <div class="row align-items-center">
                        <div class="col-md-3 col-6 mb-2">
                            <span class="text-muted small">Vendor Aktif:</span>
                            <h5 class="fw-bold mb-0 text-primary" id="lbl-vendor-name">Semua Vendor Muassasah</h5>
                        </div>
                        <div class="col-md-2 col-6 mb-2 text-end">
                            <span class="text-muted small">Total Tagihan (SAR):</span>
                            <h5 class="fw-bold mb-0" id="lbl-vendor-charge">-</h5>
                        </div>
                        <div class="col-md-2 col-6 mb-2 text-end">
                            <span class="text-muted small">Transfer Bank (SAR):</span>
                            <h5 class="fw-bold mb-0 text-primary" id="lbl-vendor-transfer">-</h5>
                        </div>
                        <div class="col-md-2 col-6 mb-2 text-end">
                            <span class="text-muted small">Kas Saudi Tunai (SAR):</span>
                            <h5 class="fw-bold mb-0 text-success" id="lbl-vendor-cash">-</h5>
                        </div>
                        <div class="col-md-3 col-6 mb-2 text-end">
                            <span class="text-muted small">Sisa Hutang:</span>
                            <h5 class="fw-bold mb-0 text-danger" id="lbl-vendor-due">-</h5>
                        </div>
                    </div>
                </div>

                <!-- SECTION 1: TABEL 10 KOLOM STANDAR KEUANGAN EMAIL #296 -->
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-table-list text-primary me-2"></i>Daftar Alokasi Kamar Sesuai Vendor (Format 10 Kolom Email #296)
                    </h6>
                    <button class="btn btn-primary btn-sm fw-bold" onclick="openAddAllocationForVendor()">
                        <i class="fa-solid fa-plus me-1"></i> + Tambah Alokasi Manual
                    </button>
                </div>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>1. Nama Grup Keberangkatan</th>
                                <th>2. Broker (Syarikah)</th>
                                <th>3. Status Confirm</th>
                                <th>4. Nama Hotel</th>
                                <th>5. Check In</th>
                                <th>6. Check Out</th>
                                <th class="text-center">7. DBL</th>
                                <th class="text-center">8. TRPL</th>
                                <th class="text-center">9. QUAD</th>
                                <th class="text-center">10. QUINT</th>
                                <th>Harga Room / Biaya (SAR)</th>
                                <th class="text-center">Status Pembayaran</th>
                                <th class="text-center" style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="vendor-alloc-table-body">
                            <tr><td colspan="12" class="text-center py-3 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat alokasi kamar vendor...</td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- SECTION 2: BUKU KAS & RIWAYAT PEMBAYARAN VENDOR INI -->
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fa-solid fa-receipt text-success me-2"></i>Riwayat Pembayaran Kas Saudi & Setoran Bank Vendor Ini
                    </h6>
                    <button class="btn btn-success btn-sm fw-bold" onclick="openAddPaymentModal()">
                        <i class="fa-solid fa-cash-register me-1"></i> + Input Kas Saudi / Bayar Vendor
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 12%;">Tanggal</th>
                                <th style="width: 18%;">Vendor / Muassasah</th>
                                <th style="width: 14%;">Metode Bayar</th>
                                <th style="width: 15%;" class="text-end">Jumlah (SAR)</th>
                                <th style="width: 16%;">No. Ref / Voucher</th>
                                <th style="width: 15%;">Catatan</th>
                                <th style="width: 10%;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="payment-table-body">
                            <tr><td colspan="7" class="text-center py-3 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat riwayat pembayaran...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: LAPORAN WA (EMAIL #295) -->
            <div class="tab-pane fade" id="tab-wa" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                    <h5 class="fw-bold mb-0 text-success"><i class="fa-brands fa-whatsapp me-2"></i>Laporan Harian WhatsApp Terpilah (Email #295)</h5>
                    <div>
                        <button class="btn btn-outline-primary btn-sm me-2" data-bs-toggle="modal" data-bs-target="#modalAddAllocation">
                            <i class="fa-solid fa-plus me-1"></i> + Input Manual di Laporan
                        </button>
                    </div>
                </div>

                <!-- SUB-TABS: PEMISAHAN KANTOR VS AGEN (EMAIL #295) -->
                <div class="btn-group mb-3" role="group">
                    <button type="button" class="btn btn-primary sub-tab-btn active" id="btn-subtab-all" onclick="setReportSource('')">
                        <i class="fa-solid fa-layer-group me-1"></i> Semua Rombongan
                    </button>
                    <button type="button" class="btn btn-outline-primary sub-tab-btn" id="btn-subtab-kantor" onclick="setReportSource('KANTOR')">
                        <i class="fa-solid fa-building me-1"></i> Khusus Kantor
                    </button>
                    <button type="button" class="btn btn-outline-primary sub-tab-btn" id="btn-subtab-agen" onclick="setReportSource('AGEN')">
                        <i class="fa-solid fa-handshake me-1"></i> Khusus Agen Mitra
                    </button>
                </div>

                <div class="row g-3 align-items-center mb-3">
                    <div class="col-auto">
                        <label class="col-form-label fw-bold">Tanggal Check-In:</label>
                    </div>
                    <div class="col-auto">
                        <input type="date" id="report-date" class="form-control" value="2026-06-20">
                    </div>
                    <div class="col-auto">
                        <select id="report-city" class="form-select">
                            <option value="">Semua Kota (Madinah & Makkah)</option>
                            <option value="MADINAH">Khusus Madinah</option>
                            <option value="MAKKAH">Khusus Makkah</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary" onclick="generateReport()"><i class="fa-solid fa-rotate me-1"></i> Tampilkan</button>
                        <button class="btn btn-wa" onclick="copyReport()"><i class="fa-regular fa-copy me-1"></i> Salin ke WhatsApp</button>
                    </div>
                </div>
                <div class="report-box" id="report-content">Pilih tanggal dan klik tombol Tampilkan...</div>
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

            <!-- TAB 5: JEJAK RIWAYAT AKTIVITAS SISTEM (AUDIT TRAIL - EMAIL #304) -->
            <div class="tab-pane fade" id="tab-audit" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-clock-rotate-left text-info me-2"></i>Jejak Riwayat Aktivitas & Perubahan Data (Audit Trail - Email #304)
                    </h5>
                    <button class="btn btn-outline-primary btn-sm fw-bold" onclick="loadAuditLogs(1)">
                        <i class="fa-solid fa-rotate me-1"></i> Segarkan Log
                    </button>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="filter-audit-search" class="form-control" placeholder="Cari aktivitas, nama hotel, atau user..." onkeyup="if(event.key==='Enter') loadAuditLogs(1)">
                            <button class="btn btn-primary" onclick="loadAuditLogs(1)">Cari</button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 5%;" class="text-center">#</th>
                                <th style="width: 18%;">Waktu / Tanggal</th>
                                <th style="width: 20%;">Pengguna / Operator</th>
                                <th>Deskripsi Perubahan Data / Aksi</th>
                                <th style="width: 15%;">IP & Perangkat</th>
                            </tr>
                        </thead>
                        <tbody id="audit-logs-tbody">
                            <tr><td colspan="5" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat jejak riwayat...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="audit-pagination" class="d-flex justify-content-between align-items-center mt-3"></div>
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
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Vendor Muassasah (Syarikah)</label>
                                <select name="supplier_id" id="add-alloc-supplier-id" class="form-select">
                                    <option value="">-- Pilih Syarikah --</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Nama Hotel <span class="text-danger">*</span></label>
                                <input type="text" name="hotel_name_raw" class="form-control" placeholder="Contoh: AMJAD ASSALAM, GOLDEN TULIP" required>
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
                                <label class="form-label fw-bold">Status Reservasi</label>
                                <select name="reservation_hotel_status" class="form-select">
                                    <option value="CONFIRMED">CONFIRMED (Biru)</option>
                                    <option value="CHECKED_IN">CHECK IN (Orange)</option>
                                    <option value="CHECKED_OUT">CHECK OUT (Abu-abu)</option>
                                    <option value="AMEND">AMEND (Kuning)</option>
                                    <option value="PENDING">PENDING (Putih)</option>
                                    <option value="CANCELLED">CANCELLED (Merah)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Nomor Voucher (Angka)</label>
                                <input type="text" name="voucher_number" class="form-control" placeholder="Contoh: 794, 244, CONF-RAHA">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Program Berapa Hari</label>
                                <input type="text" name="duration_days" class="form-control" placeholder="Contoh: 12D, 14D, 16D">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Rute Penerbangan</label>
                                <input type="text" name="flight_route" class="form-control" placeholder="Contoh: GASOCMED, JT JEDSUB">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Nama Pemandu / Guide</label>
                                <input type="text" name="guide_name" class="form-control" placeholder="Nama Muthowwif pendamping">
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

    <!-- MODAL TAMBAH PEMBAYARAN KAS SAUDI / VENDOR -->
    <div class="modal fade" id="modalAddPayment" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-cash-register me-2"></i>Input Pembayaran Kas Saudi / Vendor</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formAddPayment">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Vendor Muassasah <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="pay-supplier-id" class="form-select" required>
                                <option value="">-- Pilih Vendor --</option>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold">Tanggal Pembayaran <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="pay-date" class="form-control" required value="2026-12-04">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Metode Pembayaran <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select">
                                    <option value="CASH_SAUDI">CASH SAUDI (Kas Lapangan SAR)</option>
                                    <option value="BANK_TRANSFER">BANK TRANSFER (SAR)</option>
                                    <option value="XERO_SPEND_MONEY">XERO SPEND MONEY</option>
                                </select>
                            </div>
                        </div>

                        <!-- SECTION RINCIAN MULTI-RESERVASI (EMAIL #303) -->
                        <div class="mb-3 p-3 bg-light rounded border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold mb-0 text-primary">
                                    <i class="fa-solid fa-list-check me-1"></i> Rincian Pembayaran Per Reservasi / Hotel (Email #303)
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="addPaymentItemRow()">
                                    <i class="fa-solid fa-plus me-1"></i> + Tambah Rincian
                                </button>
                            </div>
                            <div class="small text-muted mb-2">
                                Digunakan bila 1x bayar cash Saudi mencakup lebih dari 1 reservasi (misal: 10.000 SAR deposit Hotel A & 19.575 SAR pelunasan Hotel B).
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nama Hotel</th>
                                            <th style="width: 22%;">No. Reservasi</th>
                                            <th style="width: 22%;">Tipe Bayar</th>
                                            <th style="width: 24%;">Nominal (SAR)</th>
                                            <th style="width: 8%;" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="payment-items-tbody">
                                        <!-- Dynamic sub-items -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Total Nominal Pembayaran (SAR) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">SAR</span>
                                <input type="number" step="0.01" name="amount_sar" id="pay-amount-sar" class="form-control fw-bold text-end fs-5 text-success" placeholder="Contoh: 15000.00" required>
                            </div>
                            <small class="text-muted">Total otomatis terkalkulasi saat rincian diisi, atau bisa diinput manual langsung.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nomor Referensi / Bukti Kuitansi</label>
                            <input type="text" name="payment_reference" class="form-control" placeholder="Contoh: Kuitansi #884 / Transfer BSI SAR">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Catatan / Peruntukan</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="Contoh: Pelunasan kamar rombongan Pak Umam di Madinah"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="btn-save-payment" class="btn btn-success fw-bold">
                            <i class="fa-solid fa-check-circle me-1"></i> Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL DETAIL PEMBAYARAN -->
    <div class="modal fade" id="modalDetailPayment" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-receipt me-2 text-warning"></i>Detail Bukti Kas & Pembayaran</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" id="detail-payment-body">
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
        let currentVendorId = '';
        let currentReportSource = '';
        let viewMode = 'grouped'; // 'grouped' (Email #297) or 'flat'
        let allSuppliersList = [];
        let allVendorRecapList = [];

        function onSearchInput() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                if (viewMode === 'grouped') {
                    loadGroupCentricAllocations(1);
                } else {
                    loadAllocations(1);
                }
            }, 300);
        }

        function toggleViewMode(mode) {
            viewMode = mode;
            if (mode === 'grouped') {
                document.getElementById('btn-view-grouped').classList.add('active', 'btn-outline-primary');
                document.getElementById('btn-view-flat').classList.remove('active', 'btn-outline-primary');
                document.getElementById('grouped-allocations-container').classList.remove('d-none');
                document.getElementById('flat-table-container').classList.add('d-none');
                loadGroupCentricAllocations(currentPage);
            } else {
                document.getElementById('btn-view-flat').classList.add('active', 'btn-outline-primary');
                document.getElementById('btn-view-grouped').classList.remove('active', 'btn-outline-primary');
                document.getElementById('flat-table-container').classList.remove('d-none');
                document.getElementById('grouped-allocations-container').classList.add('d-none');
                loadAllocations(currentPage);
            }
        }

        function calculateNights() {
            const inDate = document.getElementById('add-check-in').value;
            const outDate = document.getElementById('add-check-out').value;
            if (inDate && outDate) {
                const diff = (new Date(outDate) - new Date(inDate)) / (1000 * 60 * 60 * 24);
                document.getElementById('add-total-nights').value = Math.max(0, Math.round(diff));
            }
        }

        // HELPER WARNA STATUS SESUAI EMAIL #297
        function getStatusBadgeClass(status) {
            switch(status) {
                case 'CONFIRMED': return 'status-select-CONFIRMED';
                case 'CHECKED_IN': return 'status-select-CHECKED_IN';
                case 'CHECKED_OUT': return 'status-select-CHECKED_OUT';
                case 'AMEND': return 'status-select-AMEND';
                case 'PENDING': return 'status-select-PENDING';
                case 'CANCELLED': return 'status-select-CANCELLED';
                default: return 'status-select-CONFIRMED';
            }
        }

        // =========================================================================
        // 1. GROUP-CENTRIC VIEW TAB (EMAIL #297: GROUPED, MADINAH & MAKKAH SEJAJAR)
        // =========================================================================
        function loadGroupCentricAllocations(page = 1) {
            currentPage = page;
            const container = document.getElementById('grouped-allocations-container');
            container.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat data rombongan hotel...</div>';

            const keyword = document.getElementById('filter-search').value.trim();
            const city = document.getElementById('filter-city').value;
            const status = document.getElementById('filter-status').value;
            const source = document.getElementById('filter-source').value;

            let url = `/api/v1/namiroh-hotel/groups-allocations?page=${page}&per_page=12`;
            if (keyword) url += `&search=${encodeURIComponent(keyword)}`;
            if (city) url += `&city=${encodeURIComponent(city)}`;
            if (status) url += `&status=${encodeURIComponent(status)}`;
            if (source) url += `&source_category=${encodeURIComponent(source)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    const paginated = res.data || {};
                    const groups = paginated.data || [];
                    const total = paginated.total || 0;
                    const from = paginated.from || 0;
                    const to = paginated.to || 0;
                    const lastPage = paginated.last_page || 1;

                    document.getElementById('group-view-count').innerText = `Menampilkan ${from} - ${to} dari ${total.toLocaleString()} grup keberangkatan`;
                    document.getElementById('pagination-info').innerText = `Halaman ${currentPage} dari ${lastPage} (${total.toLocaleString()} total rombongan)`;

                    if (groups.length > 0) {
                        let html = '';
                        groups.forEach(g => {
                            const depDate = g.departure_date ? g.departure_date.substring(0, 10) : '-';
                            const allocs = g.allocations || [];
                            const dur = g.duration_days ? ` (${g.duration_days})` : '';
                            const route = g.flight_route ? ` | RUTE: ${g.flight_route}` : '';
                            const guide = g.guide_name ? ` | GUIDE: ${g.guide_name}` : '';
                            const srcBadge = g.source_category === 'KANTOR' ? 'bg-primary' : 'bg-secondary';

                            let allocRows = '';
                            if (allocs.length > 0) {
                                allocs.forEach(a => {
                                    const cIn = a.check_in ? a.check_in.substring(0, 10) : '-';
                                    const cOut = a.check_out ? a.check_out.substring(0, 10) : '-';
                                    const cityBadge = a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah';
                                    const supName = a.supplier ? a.supplier.name : 'Muassasah Saudi';
                                    const voucherText = a.voucher_number ? `No. Res: <b>${a.voucher_number}</b>` : '-';
                                    const statusClass = getStatusBadgeClass(a.reservation_hotel_status);

                                    const due = parseFloat(a.remaining_due_sar) || 0;
                                    const charge = parseFloat(a.total_charge_sar) || 0;
                                    const paid = parseFloat(a.total_paid_sar) || (parseFloat(a.paid_transfer_sar) || 0) + (parseFloat(a.paid_cash_saudi_sar) || 0);
                                    let payBadge = '';
                                    if (charge > 0 && due <= 0) {
                                        payBadge = '<span class="badge bg-success"><i class="fa-solid fa-check-circle me-1"></i>LUNAS</span>';
                                    } else if (paid > 0 && due > 0) {
                                        payBadge = `<span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>BELUM LUNAS<br><small>Sisa: ${due.toLocaleString()} SAR</small></span>`;
                                    } else if (charge > 0) {
                                        payBadge = `<span class="badge bg-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>BELUM LUNAS<br><small>${charge.toLocaleString()} SAR</small></span>`;
                                    } else {
                                        payBadge = '<span class="badge bg-success"><i class="fa-solid fa-check-circle me-1"></i>LUNAS</span>';
                                    }

                                    allocRows += `
                                        <tr id="row-alloc-${a.id}">
                                            <td style="width: 8%;"><span class="badge ${cityBadge}">${a.city}</span></td>
                                            <td style="width: 16%;" class="fw-bold">${a.hotel_name_raw}</td>
                                            <td style="width: 14%;"><span class="badge bg-light text-dark border fw-bold">${supName}</span></td>
                                            <td style="width: 13%;"><small>${cIn} s/d<br>${cOut} (${a.total_nights}N)</small></td>
                                            <td style="width: 13%;"><small class="fw-semibold">${a.room_summary_text || '-'}</small></td>
                                            <td style="width: 9%;"><small class="text-muted">${voucherText}</small></td>
                                            <td style="width: 7%;">
                                                <select class="form-select inline-select" onchange="inlineUpdateMeals(${a.id}, this.value)">
                                                    <option value="FB" ${a.meals_plan === 'FB' ? 'selected' : ''}>FB</option>
                                                    <option value="BB" ${a.meals_plan === 'BB' ? 'selected' : ''}>BB</option>
                                                    <option value="RO" ${a.meals_plan === 'RO' ? 'selected' : ''}>RO</option>
                                                </select>
                                            </td>
                                            <td style="width: 10%;">
                                                <select class="form-select inline-select ${statusClass}" onchange="inlineUpdateStatusWithColor(this, ${a.id})">
                                                    <option value="CONFIRMED" ${a.reservation_hotel_status === 'CONFIRMED' ? 'selected' : ''}>CONFIRMED</option>
                                                    <option value="CHECKED_IN" ${a.reservation_hotel_status === 'CHECKED_IN' ? 'selected' : ''}>CHECK IN</option>
                                                    <option value="CHECKED_OUT" ${a.reservation_hotel_status === 'CHECKED_OUT' ? 'selected' : ''}>CHECK OUT</option>
                                                    <option value="AMEND" ${a.reservation_hotel_status === 'AMEND' ? 'selected' : ''}>AMEND</option>
                                                    <option value="PENDING" ${a.reservation_hotel_status === 'PENDING' ? 'selected' : ''}>PENDING</option>
                                                    <option value="CANCELLED" ${a.reservation_hotel_status === 'CANCELLED' ? 'selected' : ''}>CANCELLED</option>
                                                </select>
                                            </td>
                                            <td style="width: 10%;">${payBadge}</td>
                                            <td style="width: 5%;" class="text-center">
                                                <button class="btn btn-outline-danger btn-action" title="Hapus (Wajib Alasan)" onclick="deleteAllocationWithReason(${a.id})">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    `;
                                });
                            } else {
                                allocRows = '<tr><td colspan="10" class="text-center text-muted py-2 small">Belum ada alokasi hotel untuk rombongan ini.</td></tr>';
                            }

                            html += `
                                <div class="group-card shadow-sm mb-3">
                                    <div class="group-card-header d-flex justify-content-between align-items-center flex-wrap">
                                        <div>
                                            <span class="badge ${srcBadge} me-1">${g.source_category || 'AGEN'}</span>
                                            <span class="text-primary fw-bold fs-6">${g.group_name || g.group_code}</span>
                                            <span class="text-dark fw-bold">${dur}</span>
                                            <span class="badge bg-dark ms-2">${g.total_pax || 0} PAX</span>
                                            <small class="text-muted ms-2"><i class="fa-regular fa-calendar me-1"></i>KEB: <b>${depDate}</b>${route}${guide}</small>
                                        </div>
                                        <div>
                                            <button class="btn btn-sm btn-outline-danger btn-action" title="Hapus Rombongan" onclick="deleteGroupWithReason(${g.id}, '${g.group_name || g.group_code}')">
                                                <i class="fa-solid fa-trash me-1"></i> Hapus Grup
                                            </button>
                                        </div>
                                    </div>
                                    <div class="table-responsive p-0 m-0">
                                        <table class="table table-sm table-hover align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Kota</th>
                                                    <th>Hotel</th>
                                                    <th>Broker (Syarikah)</th>
                                                    <th>Check In - Out</th>
                                                    <th>Komposisi Kamar</th>
                                                    <th>No. Reservasi</th>
                                                    <th>Meals</th>
                                                    <th>Status</th>
                                                    <th>Status Bayar</th>
                                                    <th class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>${allocRows}</tbody>
                                        </table>
                                    </div>
                                </div>
                            `;
                        });

                        container.innerHTML = html;
                        renderPaginationLinks(currentPage, lastPage);
                    } else {
                        container.innerHTML = '<div class="alert alert-light text-center py-4">Tidak ada data rombongan yang sesuai filter pencarian.</div>';
                        document.getElementById('pagination-links').innerHTML = '';
                    }
                });
        }

        // STATUS COLOR CHANGER (EMAIL #297)
        function inlineUpdateStatusWithColor(selectEl, id) {
            const status = selectEl.value;
            // Ganti class visual seketika
            selectEl.className = 'form-select inline-select ' + getStatusBadgeClass(status);

            fetch(`/api/v1/namiroh-hotel/allocations/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ reservation_hotel_status: status })
            }).then(r => r.json()).then(res => {
                if (res.status) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: `Status diubah: ${status}`, showConfirmButton: false, timer: 1500 });
                }
            });
        }

        // DELETE GROUP WITH MANDATORY REASON
        function deleteGroupWithReason(id, name) {
            Swal.fire({
                title: 'Hapus Rombongan Ini?',
                text: `Sesuai SOP, wajib mencantumkan alasan penghapusan rombongan '${name}':`,
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'Alasan Penghapusan (Wajib Minimal 3 Karakter):',
                inputPlaceholder: 'Tuliskan alasan pembatalan rombongan...',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya, Hapus Grup',
                cancelButtonText: 'Batal',
                inputValidator: (v) => { if (!v || v.trim().length < 3) return 'Alasan wajib diisi (minimal 3 karakter)!'; }
            }).then((res) => {
                if (res.isConfirmed) {
                    fetch(`/api/v1/namiroh-hotel/groups/${id}`, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ reason: res.value.trim() })
                    })
                    .then(r => r.json()).then(r => {
                        if (r.status) {
                            Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Grup rombongan berhasil dihapus.', timer: 2000, showConfirmButton: false });
                            loadGroupCentricAllocations(currentPage);
                            loadOverallStats();
                        }
                    });
                }
            });
        }

        // DELETE ALLOCATION WITH MANDATORY REASON
        function deleteAllocationWithReason(id) {
            Swal.fire({
                title: 'Hapus Alokasi Hotel?',
                text: 'Sesuai SOP, wajib mencantumkan alasan penghapusan alokasi ini:',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'Alasan Penghapusan (Wajib Minimal 3 Karakter):',
                inputPlaceholder: 'Tuliskan alasan penghapusan secara rinci...',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya, Hapus Data',
                cancelButtonText: 'Batal',
                inputValidator: (v) => { if (!v || v.trim().length < 3) return 'Alasan wajib diisi (minimal 3 karakter)!'; }
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/api/v1/namiroh-hotel/allocations/${id}`, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ reason: result.value.trim() })
                    })
                    .then(r => r.json()).then(res => {
                        if (res.status) {
                            Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Alokasi dan log audit berhasil dicatat.', timer: 2000, showConfirmButton: false });
                            const row = document.getElementById(`row-alloc-${id}`);
                            if (row) row.remove();
                            loadOverallStats();
                        }
                    });
                }
            });
        }

        function deletePaymentWithReason(id) {
            Swal.fire({
                title: 'Hapus Pembayaran Kas Ini?',
                text: 'Sesuai SOP, wajib mencantumkan alasan penghapusan mutasi kas ini:',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'Alasan Penghapusan (Wajib Minimal 3 Karakter):',
                inputPlaceholder: 'Tuliskan alasan mengapa pembayaran ini dihapus...',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya, Hapus Data',
                cancelButtonText: 'Batal',
                inputValidator: (v) => { if (!v || v.trim().length < 3) return 'Alasan wajib diisi (minimal 3 karakter)!'; }
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/api/v1/namiroh-hotel/finance/payments/${id}`, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ reason: result.value.trim() })
                    })
                    .then(r => r.json()).then(res => {
                        if (res.status) {
                            Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Pembayaran kas berhasil dihapus.', timer: 2000, showConfirmButton: false });
                            const row = document.getElementById(`row-pay-${id}`);
                            if (row) row.remove();
                            loadVendorRecap();
                            loadOverallStats();
                        }
                    });
                }
            });
        }

        // =========================================================================
        // 2. TAB KAS SAUDI & VENDOR (PER VENDOR TABS & 10 KOLOM EMAIL #296)
        // =========================================================================
        function loadSuppliersAndTabs() {
            fetch('/api/v1/namiroh-hotel/finance/suppliers', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    allSuppliersList = res.data || [];
                    const selectEl = document.getElementById('select-vendor-dropdown');
                    const modalPaySelect = document.getElementById('pay-supplier-id');
                    const modalAllocSelect = document.getElementById('add-alloc-supplier-id');
                    const pillsBox = document.getElementById('vendor-pills-container');

                    let selectHtml = '<option value="">-- Tampilkan Semua Vendor Muassasah --</option>';
                    let modalHtml = '<option value="">-- Pilih Vendor Muassasah --</option>';
                    let pillsHtml = '<button class="vendor-pill active" id="pill-all" onclick="selectVendorById(\'\')">Semua Vendor</button>';

                    allSuppliersList.forEach((s) => {
                        selectHtml += `<option value="${s.id}">${s.name}</option>`;
                        modalHtml += `<option value="${s.id}">${s.name}</option>`;
                        pillsHtml += `<button class="vendor-pill" id="pill-${s.id}" onclick="selectVendorById(${s.id})">${s.name}</button>`;
                    });

                    selectEl.innerHTML = selectHtml;
                    modalPaySelect.innerHTML = modalHtml;
                    if (modalAllocSelect) modalAllocSelect.innerHTML = modalHtml;
                    pillsBox.innerHTML = pillsHtml;
                });
        }

        function selectVendorById(supplierId) {
            currentVendorId = supplierId ? String(supplierId) : '';
            document.querySelectorAll('.vendor-pill').forEach(p => p.classList.remove('active'));
            const activePill = document.getElementById(currentVendorId ? `pill-${currentVendorId}` : 'pill-all');
            if (activePill) activePill.classList.add('active');
            document.getElementById('select-vendor-dropdown').value = currentVendorId;

            // Update Vendor Balance Summary Card
            if (currentVendorId) {
                const rec = allVendorRecapList.find(v => String(v.supplier_id) === String(currentVendorId));
                if (rec) {
                    document.getElementById('lbl-vendor-name').innerText = rec.supplier_name;
                    document.getElementById('lbl-vendor-charge').innerText = Number(rec.total_charge_sar).toLocaleString();
                    document.getElementById('lbl-vendor-transfer').innerText = Number(rec.paid_transfer_sar).toLocaleString();
                    document.getElementById('lbl-vendor-cash').innerText = Number(rec.paid_cash_saudi_sar).toLocaleString();
                    document.getElementById('lbl-vendor-due').innerText = Number(rec.remaining_due_sar).toLocaleString();
                } else {
                    document.getElementById('lbl-vendor-name').innerText = "Vendor #" + currentVendorId;
                }
            } else {
                document.getElementById('lbl-vendor-name').innerText = "Semua Vendor Muassasah";
                const totCharge = allVendorRecapList.reduce((acc, v) => acc + (parseFloat(v.total_charge_sar) || 0), 0);
                const totTrans = allVendorRecapList.reduce((acc, v) => acc + (parseFloat(v.paid_transfer_sar) || 0), 0);
                const totCash = allVendorRecapList.reduce((acc, v) => acc + (parseFloat(v.paid_cash_saudi_sar) || 0), 0);
                const totDue = allVendorRecapList.reduce((acc, v) => acc + (parseFloat(v.remaining_due_sar) || 0), 0);
                document.getElementById('lbl-vendor-charge').innerText = Math.round(totCharge).toLocaleString();
                document.getElementById('lbl-vendor-transfer').innerText = Math.round(totTrans).toLocaleString();
                document.getElementById('lbl-vendor-cash').innerText = Math.round(totCash).toLocaleString();
                document.getElementById('lbl-vendor-due').innerText = Math.round(totDue).toLocaleString();
            }

            loadVendorAllocations10Col();
            loadVendorPayments();
        }

        // LOAD 10-COLUMN ALLOCATIONS TABLE (EMAIL #296 & EMAIL #304 STATUS BAYAR)
        function loadVendorAllocations10Col() {
            const tbody = document.getElementById('vendor-alloc-table-body');
            tbody.innerHTML = '<tr><td colspan="12" class="text-center py-3 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat alokasi kamar vendor...</td></tr>';

            let url = `/api/v1/namiroh-hotel/allocations?per_page=50`;
            if (currentVendorId) {
                url += `&supplier_id=${currentVendorId}`;
            }

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    const items = res.data?.data || res.data || [];
                    if (items.length > 0) {
                        tbody.innerHTML = items.map(a => {
                            const grpName = a.group?.group_name || a.group?.group_code || '-';
                            const cIn = a.check_in ? a.check_in.substring(0, 10) : '-';
                            const cOut = a.check_out ? a.check_out.substring(0, 10) : '-';
                            const statusClass = getStatusBadgeClass(a.reservation_hotel_status);

                            const due = parseFloat(a.remaining_due_sar) || 0;
                            const charge = parseFloat(a.total_charge_sar) || 0;
                            const paid = parseFloat(a.total_paid_sar) || (parseFloat(a.paid_transfer_sar) || 0) + (parseFloat(a.paid_cash_saudi_sar) || 0);
                            let payBadge = '';
                            if (charge > 0 && due <= 0) {
                                payBadge = '<span class="badge bg-success px-2 py-1"><i class="fa-solid fa-check-circle me-1"></i>LUNAS</span>';
                            } else if (paid > 0 && due > 0) {
                                payBadge = `<span class="badge bg-warning text-dark px-2 py-1"><i class="fa-solid fa-clock me-1"></i>BELUM LUNAS<br><small>Sisa: ${due.toLocaleString()} SAR</small></span>`;
                            } else if (charge > 0) {
                                payBadge = `<span class="badge bg-danger px-2 py-1"><i class="fa-solid fa-circle-exclamation me-1"></i>BELUM LUNAS<br><small>${charge.toLocaleString()} SAR</small></span>`;
                            } else {
                                payBadge = '<span class="badge bg-success px-2 py-1"><i class="fa-solid fa-check-circle me-1"></i>LUNAS</span>';
                            }

                            return `
                                <tr id="row-vendor-alloc-${a.id}">
                                    <td>
                                        <span class="fw-bold text-dark">${grpName}</span>
                                        ${a.voucher_number ? `<br><small class="text-muted">No. Res: ${a.voucher_number}</small>` : ''}
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border fw-bold">${a.supplier ? a.supplier.name : 'Muassasah'}</span>
                                    </td>
                                    <td>
                                        <select class="form-select inline-select ${statusClass}" onchange="inlineUpdateStatusWithColor(this, ${a.id})">
                                            <option value="CONFIRMED" ${a.reservation_hotel_status === 'CONFIRMED' ? 'selected' : ''}>CONFIRMED</option>
                                            <option value="CHECKED_IN" ${a.reservation_hotel_status === 'CHECKED_IN' ? 'selected' : ''}>CHECK IN</option>
                                            <option value="CHECKED_OUT" ${a.reservation_hotel_status === 'CHECKED_OUT' ? 'selected' : ''}>CHECK OUT</option>
                                            <option value="AMEND" ${a.reservation_hotel_status === 'AMEND' ? 'selected' : ''}>AMEND</option>
                                            <option value="PENDING" ${a.reservation_hotel_status === 'PENDING' ? 'selected' : ''}>PENDING</option>
                                            <option value="CANCELLED" ${a.reservation_hotel_status === 'CANCELLED' ? 'selected' : ''}>CANCELLED</option>
                                        </select>
                                    </td>
                                    <td><b>${a.hotel_name_raw}</b> <small class="badge ${a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah'}">${a.city}</small></td>
                                    <td>${cIn}</td>
                                    <td>${cOut} <small class="text-muted">(${a.total_nights}N)</small></td>
                                    <td class="text-center fw-bold">${a.qty_double || 0}</td>
                                    <td class="text-center fw-bold">${a.qty_triple || 0}</td>
                                    <td class="text-center fw-bold">${a.qty_quad || 0}</td>
                                    <td class="text-center fw-bold">${a.qty_quint || 0}</td>
                                    <td class="fw-semibold text-end">${a.rooms_pricing_text || '-'}</td>
                                    <td class="text-center">${payBadge}</td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-info btn-action" title="Detail" onclick="viewDetail(${a.id})"><i class="fa-solid fa-eye"></i></button>
                                            <button class="btn btn-outline-danger btn-action" title="Hapus (Wajib Alasan)" onclick="deleteAllocationWithReason(${a.id})"><i class="fa-solid fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('');
                    } else {
                        tbody.innerHTML = '<tr><td colspan="12" class="text-center py-3 text-muted">Belum ada jadwal alokasi kamar untuk vendor ini.</td></tr>';
                    }
                });
        }

        function loadVendorPayments() {
            const tbody = document.getElementById('payment-table-body');
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat riwayat kas...</td></tr>';

            let url = `/api/v1/namiroh-hotel/finance/payments?per_page=30`;
            if (currentVendorId) {
                url += `&supplier_id=${currentVendorId}`;
            }

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    const items = res.data?.data || res.data || [];
                    if (items.length > 0) {
                        tbody.innerHTML = items.map(p => {
                            const sup = p.supplier ? p.supplier.name : `Vendor #${p.supplier_id}`;
                            const isCash = p.payment_method === 'CASH_SAUDI';

                            return `
                                <tr id="row-pay-${p.id}">
                                    <td><b>${p.payment_date}</b></td>
                                    <td><span class="fw-bold">${sup}</span></td>
                                    <td>
                                        <select class="form-select inline-select" onchange="inlineUpdatePaymentMethod(${p.id}, this.value)">
                                            <option value="CASH_SAUDI" ${isCash ? 'selected' : ''}>CASH SAUDI</option>
                                            <option value="BANK_TRANSFER" ${!isCash ? 'selected' : ''}>BANK TRANSFER</option>
                                        </select>
                                    </td>
                                    <td class="text-end fw-bold ${isCash ? 'text-success' : 'text-primary'}">
                                        ${Number(p.amount_sar).toLocaleString(undefined, {minimumFractionDigits: 2})} SAR
                                    </td>
                                    <td><small>${p.payment_reference || '-'}</small></td>
                                    <td><small class="text-muted">${p.remarks || '-'}</small></td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-info btn-action" title="Detail Bukti Kas" onclick="viewPaymentDetail(${p.id})">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-action" title="Hapus Kas (Wajib Alasan)" onclick="deletePaymentWithReason(${p.id})">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('');
                    } else {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">Belum ada mutasi kas untuk vendor ini.</td></tr>';
                    }
                });
        }

        function openAddAllocationForVendor() {
            if (currentVendorId) {
                document.getElementById('add-alloc-supplier-id').value = currentVendorId;
            }
            new bootstrap.Modal(document.getElementById('modalAddAllocation')).show();
        }

        function openAddPaymentModal() {
            if (currentVendorId) {
                document.getElementById('pay-supplier-id').value = currentVendorId;
            }
            document.getElementById('payment-items-tbody').innerHTML = '';
            document.getElementById('pay-amount-sar').value = '';
            new bootstrap.Modal(document.getElementById('modalAddPayment')).show();
        }

        function addPaymentItemRow(hotelName = '', resNo = '', payType = 'Pelunasan', amount = '') {
            const tbody = document.getElementById('payment-items-tbody');
            const rowId = 'pay-item-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
            const tr = document.createElement('tr');
            tr.id = rowId;
            tr.innerHTML = `
                <td>
                    <input type="text" class="form-control form-control-sm item-hotel" placeholder="Contoh: Hotel A" value="${hotelName}">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm item-res" placeholder="No. Res 1234" value="${resNo}">
                </td>
                <td>
                    <select class="form-select form-select-sm item-type">
                        <option value="Deposit" ${payType === 'Deposit' ? 'selected' : ''}>Deposit</option>
                        <option value="Pelunasan" ${payType === 'Pelunasan' ? 'selected' : ''}>Pelunasan</option>
                        <option value="DP" ${payType === 'DP' ? 'selected' : ''}>DP</option>
                        <option value="Cicilan" ${payType === 'Cicilan' ? 'selected' : ''}>Cicilan</option>
                        <option value="Lainnya" ${payType === 'Lainnya' ? 'selected' : ''}>Lainnya</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="0.01" class="form-control form-control-sm text-end fw-bold item-amount" placeholder="0.00" value="${amount}" oninput="recalcPaymentTotalFromItems()">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removePaymentItemRow('${rowId}')">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        }

        function removePaymentItemRow(rowId) {
            const el = document.getElementById(rowId);
            if (el) el.remove();
            recalcPaymentTotalFromItems();
        }

        function recalcPaymentTotalFromItems() {
            const amounts = document.querySelectorAll('#payment-items-tbody .item-amount');
            let sum = 0;
            let hasItem = false;
            amounts.forEach(input => {
                const v = parseFloat(input.value);
                if (!isNaN(v) && v > 0) {
                    sum += v;
                    hasItem = true;
                }
            });
            if (hasItem) {
                document.getElementById('pay-amount-sar').value = sum.toFixed(2);
            }
        }

        function inlineUpdateMeals(id, mealsPlan) {
            fetch(`/api/v1/namiroh-hotel/allocations/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ meals_plan: mealsPlan })
            }).then(r => r.json()).then(res => {
                if (res.status) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Meals plan disimpan!', showConfirmButton: false, timer: 1500 });
                }
            });
        }

        function inlineUpdatePaymentMethod(id, method) {
            fetch(`/api/v1/namiroh-hotel/finance/payments/${id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ payment_method: method })
            }).then(r => r.json()).then(res => {
                if (res.status) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Metode diperbarui!', showConfirmButton: false, timer: 1500 });
                    loadVendorRecap();
                }
            });
        }

        // =========================================================================
        // 3. SUBMIT FORMS & REPORT GENERATION
        // =========================================================================
        function setReportSource(src) {
            currentReportSource = src;
            document.querySelectorAll('.sub-tab-btn').forEach(b => b.classList.remove('active', 'btn-primary'));
            document.querySelectorAll('.sub-tab-btn').forEach(b => b.classList.add('btn-outline-primary'));

            if (!src) {
                document.getElementById('btn-subtab-all').classList.add('active', 'btn-primary');
            } else if (src === 'KANTOR') {
                document.getElementById('btn-subtab-kantor').classList.add('active', 'btn-primary');
            } else if (src === 'AGEN') {
                document.getElementById('btn-subtab-agen').classList.add('active', 'btn-primary');
            }
            generateReport();
        }

        function generateReport() {
            const date = document.getElementById('report-date').value;
            const city = document.getElementById('report-city').value;
            const box = document.getElementById('report-content');
            box.innerText = 'Menghasilkan laporan...';

            let url = `/api/v1/namiroh-hotel/report/daily-wa?date=${encodeURIComponent(date)}`;
            if (city) url += `&city=${encodeURIComponent(city)}`;
            if (currentReportSource) url += `&source=${encodeURIComponent(currentReportSource)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json()).then(res => {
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

        function renderPaginationLinks(current, totalPages) {
            const container = document.getElementById('pagination-links');
            if (totalPages <= 1) { container.innerHTML = ''; return; }
            let html = `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadGroupCentricAllocations(${current - 1})">Prev</button></li>`;
            let start = Math.max(1, current - 2);
            let end = Math.min(totalPages, current + 2);
            for (let i = start; i <= end; i++) {
                html += `<li class="page-item ${i === current ? 'active' : ''}"><button class="page-link" onclick="loadGroupCentricAllocations(${i})">${i}</button></li>`;
            }
            html += `<li class="page-item ${current === totalPages ? 'disabled' : ''}"><button class="page-link" onclick="loadGroupCentricAllocations(${current + 1})">Next</button></li>`;
            container.innerHTML = html;
        }

        function viewDetail(id) {
            const modalBody = document.getElementById('detail-modal-body');
            modalBody.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat detail...</div>';
            new bootstrap.Modal(document.getElementById('modalDetailAllocation')).show();

            fetch(`/api/v1/namiroh-hotel/allocations/${id}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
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
                                        <div><b>Check-In:</b> ${a.check_in ? a.check_in.substring(0, 10) : '-'}</div>
                                        <div><b>Check-Out:</b> ${a.check_out ? a.check_out.substring(0, 10) : '-'} (${a.total_nights} Malam)</div>
                                        <div><b>Meals:</b> <span class="badge bg-info text-dark">${a.meals_plan}</span></div>
                                        <div><b>Voucher:</b> ${a.voucher_number || '-'}</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6 class="fw-bold text-dark mt-2"><i class="fa-solid fa-door-open me-1"></i> Rincian Kamar</h6>
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-light"><tr><th>Tipe Kamar</th><th>Kuantitas</th><th>Durasi</th><th>Subtotal Biaya</th></tr></thead>
                                        <tbody>${roomRows || '<tr><td colspan="4" class="text-center text-muted">Belum ada rincian kamar.</td></tr>'}</tbody>
                                    </table>
                                </div>
                            </div>
                        `;
                    }
                });
        }

        function viewPaymentDetail(id) {
            const modalBody = document.getElementById('detail-payment-body');
            modalBody.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat detail...</div>';
            new bootstrap.Modal(document.getElementById('modalDetailPayment')).show();

            fetch(`/api/v1/namiroh-hotel/finance/payments/${id}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    if (res.status && res.data) {
                        const p = res.data;
                        const sup = p.supplier ? p.supplier.name : `Vendor #${p.supplier_id}`;
                        const grp = p.allocation?.group?.group_name || p.allocation?.hotel_name_raw || '-';

                        let itemsHtml = '';
                        if (p.items && p.items.length > 0) {
                            itemsHtml = `
                                <div class="mt-3">
                                    <h6 class="fw-bold text-dark"><i class="fa-solid fa-list-check me-1"></i> Rincian Multi-Reservasi (Email #303)</h6>
                                    <table class="table table-sm table-bordered mt-2 bg-white">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Nama Hotel</th>
                                                <th>No. Reservasi</th>
                                                <th>Tipe</th>
                                                <th class="text-end">Nominal (SAR)</th>
                                                <th>Catatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${p.items.map(it => `
                                                <tr>
                                                    <td><b>${it.hotel_name || '-'}</b></td>
                                                    <td><span class="badge bg-light text-dark border">${it.reservation_number || '-'}</span></td>
                                                    <td><span class="badge bg-info text-dark">${it.payment_type || 'Pelunasan'}</span></td>
                                                    <td class="text-end fw-bold text-success">${Number(it.amount_sar).toLocaleString(undefined, {minimumFractionDigits: 2})} SAR</td>
                                                    <td><small class="text-muted">${it.notes || '-'}</small></td>
                                                </tr>
                                            `).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            `;
                        }

                        modalBody.innerHTML = `
                            <div class="p-3 bg-light rounded">
                                <div><b>Vendor Muassasah:</b> <span class="text-primary fw-bold">${sup}</span></div>
                                <div><b>Tanggal:</b> ${p.payment_date}</div>
                                <div><b>Metode:</b> <span class="badge ${p.payment_method === 'CASH_SAUDI' ? 'bg-success' : 'bg-primary'}">${p.payment_method}</span></div>
                                <div><b>Nominal SAR:</b> <span class="fs-5 fw-bold text-success">${Number(p.amount_sar).toLocaleString(undefined, {minimumFractionDigits: 2})} SAR</span></div>
                                <div><b>No. Referensi:</b> ${p.payment_reference || '-'}</div>
                                <div><b>Terkait Rombongan:</b> ${grp}</div>
                                <div><b>Catatan:</b> ${p.remarks || '-'}</div>
                            </div>
                            ${itemsHtml}
                        `;
                    }
                });
        }

        // SUBMIT ADD PAYMENT (DENGAN MULTI-RESERVASI EMAIL #303)
        document.getElementById('formAddPayment').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const btn = document.getElementById('btn-save-payment');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';

            const itemRows = document.querySelectorAll('#payment-items-tbody tr');
            const items = [];
            itemRows.forEach(tr => {
                const hName = tr.querySelector('.item-hotel')?.value.trim();
                const rNo = tr.querySelector('.item-res')?.value.trim();
                const pType = tr.querySelector('.item-type')?.value;
                const amt = parseFloat(tr.querySelector('.item-amount')?.value);
                if (!isNaN(amt) && amt > 0) {
                    items.push({
                        hotel_name: hName || 'Hotel',
                        reservation_number: rNo || null,
                        payment_type: pType || 'Pelunasan',
                        amount_sar: amt
                    });
                }
            });

            const payload = {
                supplier_id: parseInt(form.supplier_id.value),
                payment_date: form.payment_date.value,
                payment_method: form.payment_method.value,
                amount_sar: parseFloat(form.amount_sar.value),
                payment_reference: form.payment_reference.value,
                remarks: form.remarks.value,
                items: items
            };

            fetch('/api/v1/namiroh-hotel/finance/payments', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Simpan Pembayaran';

                if (res.status) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Pembayaran kas berhasil dicatat.', timer: 2000, showConfirmButton: false });
                    bootstrap.Modal.getInstance(document.getElementById('modalAddPayment')).hide();
                    form.reset();
                    loadVendorRecap();
                    loadOverallStats();
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan', 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Simpan Pembayaran';
                Swal.fire('Error', err.message, 'error');
            });
        });

        // SUBMIT ADD ALLOCATION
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
                supplier_id: form.supplier_id.value ? parseInt(form.supplier_id.value) : null,
                hotel_name_raw: form.hotel_name_raw.value,
                check_in: form.check_in.value,
                check_out: form.check_out.value,
                meals_plan: form.meals_plan.value,
                reservation_hotel_status: form.reservation_hotel_status.value,
                voucher_number: form.voucher_number.value,
                duration_days: form.duration_days.value,
                flight_route: form.flight_route.value,
                guide_name: form.guide_name.value,
                rooms: rooms
            };

            fetch('/api/v1/namiroh-hotel/allocations', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Simpan Alokasi';
                if (res.status) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Alokasi hotel berhasil disimpan.', timer: 2000, showConfirmButton: false });
                    bootstrap.Modal.getInstance(document.getElementById('modalAddAllocation')).hide();
                    form.reset();
                    loadGroupCentricAllocations(1);
                    loadVendorAllocations10Col();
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

        function loadVendorRecap() {
            fetch('/api/v1/namiroh-hotel/finance/vendor-recap', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    allVendorRecapList = res.data || [];
                    selectVendorById(currentVendorId);
                });
        }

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

        // IMPORT HANDLERS
        document.getElementById('form-import-schedule').addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('file-schedule');
            if (!fileInput.files || fileInput.files.length === 0) return;
            const btn = document.getElementById('btn-submit-schedule');
            const resDiv = document.getElementById('schedule-import-res');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sedang Memproses...';
            resDiv.innerHTML = '<div class="alert alert-info py-2"><i class="fa-solid fa-spinner fa-spin me-2"></i>Mengunggah alokasi...</div>';

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            fetch('/api/v1/namiroh-hotel/import/schedule', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            })
            .then(res => res.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Alokasi';
                if (res.status && res.data) {
                    const d = res.data;
                    const successMsg = `Berhasil mengimpor: <b>${d.total_groups || 0} Grup</b>, <b>${d.total_allocations || 0} Alokasi Hotel</b>, dan <b>${d.total_rooms || 0} Unit Kamar</b>.`;
                    resDiv.innerHTML = `<div class="alert alert-success py-2">${successMsg}</div>`;
                    Swal.fire({ icon: 'success', title: 'Import Sukses!', html: successMsg });
                    loadOverallStats();
                    loadGroupCentricAllocations(1);
                    loadVendorAllocations10Col();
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
            resDiv.innerHTML = '<div class="alert alert-info py-2"><i class="fa-solid fa-spinner fa-spin me-2"></i>Mengunggah keuangan...</div>';

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);

            fetch('/api/v1/namiroh-hotel/import/finance', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            })
            .then(res => res.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Keuangan';
                if (res.status && res.data) {
                    const d = res.data;
                    const successMsg = `Berhasil mengimpor: <b>${d.total_suppliers || 0} Akun Vendor Muassasah</b> dan <b>${d.total_payments || 0} Mutasi Pembayaran Kas SAR</b>.`;
                    resDiv.innerHTML = `<div class="alert alert-success py-2">${successMsg}</div>`;
                    Swal.fire({ icon: 'success', title: 'Import Sukses!', html: successMsg });
                    loadOverallStats();
                    loadSuppliersAndTabs();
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

        // AUDIT TRAIL LOGS (EMAIL #304)
        function loadAuditLogs(page = 1) {
            const tbody = document.getElementById('audit-logs-tbody');
            if (!tbody) return;
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat jejak riwayat...</td></tr>';

            const searchInput = document.getElementById('filter-audit-search');
            const search = searchInput ? searchInput.value.trim() : '';
            let url = `/api/v1/namiroh-hotel/audit-logs?page=${page}&per_page=20`;
            if (search) url += `&search=${encodeURIComponent(search)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    if (res.status && res.data) {
                        const items = res.data.data || res.data;
                        if (items.length > 0) {
                            tbody.innerHTML = items.map((l, idx) => {
                                const num = ((res.data.current_page || 1) - 1) * (res.data.per_page || 20) + idx + 1;
                                const user = l.creator ? `${l.creator.name || 'User'} (${l.creator.email || '-'})` : (l.user_id ? `User #${l.user_id}` : 'Sistem / Operator');
                                const time = l.created_at ? l.created_at.replace('T', ' ').substring(0, 19) : '-';
                                let badgeColor = 'bg-secondary';
                                if (l.action && l.action.includes('DELETE')) badgeColor = 'bg-danger';
                                else if (l.action && (l.action.includes('PEMBAYARAN') || l.action.includes('KAS'))) badgeColor = 'bg-success';
                                else if (l.action && l.action.includes('UPDATE')) badgeColor = 'bg-warning text-dark';
                                else if (l.action && l.action.includes('TAMBAH')) badgeColor = 'bg-primary';

                                return `
                                    <tr>
                                        <td class="text-center fw-bold">${num}</td>
                                        <td><i class="fa-regular fa-clock me-1 text-muted"></i>${time}</td>
                                        <td><span class="fw-bold text-dark">${user}</span></td>
                                        <td><span class="badge ${badgeColor} me-1">${l.action ? l.action.split(' ')[0] : 'LOG'}</span> ${l.action || '-'}</td>
                                        <td><small class="text-muted"><i class="fa-solid fa-network-wired me-1"></i>${l.ip_address || '127.0.0.1'}</small></td>
                                    </tr>
                                `;
                            }).join('');

                            const pagEl = document.getElementById('audit-pagination');
                            if (pagEl && res.data.last_page > 1) {
                                pagEl.innerHTML = `
                                    <div class="small text-muted">Halaman ${res.data.current_page} dari ${res.data.last_page} (${res.data.total} total log)</div>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-secondary" ${res.data.current_page <= 1 ? 'disabled' : ''} onclick="loadAuditLogs(${res.data.current_page - 1})">Prev</button>
                                        <button class="btn btn-outline-secondary" ${res.data.current_page >= res.data.last_page ? 'disabled' : ''} onclick="loadAuditLogs(${res.data.current_page + 1})">Next</button>
                                    </div>
                                `;
                            } else if (pagEl) {
                                pagEl.innerHTML = `<div class="small text-muted">Total: ${res.data.total || items.length} log riwayat</div>`;
                            }
                        } else {
                            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat aktivitas.</td></tr>';
                        }
                    } else {
                        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-danger">Gagal memuat log riwayat.</td></tr>';
                    }
                })
                .catch(err => {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-danger">Error: ${err.message}</td></tr>`;
                });
        }

        // INIT LOAD ON DOM READY
        document.addEventListener('DOMContentLoaded', () => {
            loadOverallStats();
            loadGroupCentricAllocations(1);
            loadSuppliersAndTabs();
            loadVendorRecap();
            generateReport();
        });
    </script>
</body>
</html>
