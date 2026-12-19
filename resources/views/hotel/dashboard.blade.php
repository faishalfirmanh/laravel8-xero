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

        /* INDIKATOR WARNA KANTOR SESUAI EMAIL #346 */
        .brand-badge-NAMIROH { background-color: #fd7e14 !important; color: #fff !important; }
        .brand-badge-ANTRAV  { background-color: #0d6efd !important; color: #fff !important; }
        .brand-badge-TAJALLI { background-color: #6f42c1 !important; color: #fff !important; }
        .brand-badge-ELQUBA  { background-color: #c2410c !important; color: #fff !important; }
        .brand-badge-RIHLAH  { background-color: #d63384 !important; color: #fff !important; }
        .brand-badge-AGEN    { background-color: #e9ecef !important; color: #495057 !important; border: 1px solid #ced4da; }

        .date-section-header {
            background: linear-gradient(90deg, #1e293b 0%, #334155 100%);
            color: #fff; padding: 8px 14px; border-radius: 8px 8px 0 0;
            font-weight: 700; font-size: 13.5px; display: flex; justify-content: space-between; align-items: center;
        }
        .date-section-box {
            border: 1px solid #cbd5e1; border-radius: 10px; margin-bottom: 18px;
            background: #fff; box-shadow: 0 2px 8px rgba(15,23,42,0.06); overflow: hidden;
        }
        .dep-group-table { margin-bottom: 0; border-collapse: separate; border-spacing: 0; }
        .dep-group-table tbody.group-block { border-bottom: 3px solid #94a3b8; }
        .dep-group-table tbody.group-block:last-child { border-bottom: none; }
        .dep-group-table td.group-merged-cell {
            vertical-align: top; border-right: 2px solid #e2e8f0; min-width: 210px; max-width: 245px;
        }
        .program-order-option {
            cursor: pointer; border: 2px solid #dee2e6; border-radius: 10px; padding: 10px 14px;
            transition: all 0.2s; background: #fff;
        }
        .program-order-option.active {
            border-color: #0d6efd; background: #eff6ff; box-shadow: 0 2px 8px rgba(13,110,253,0.15);
        }
        .legend-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 4px; }

        /* FILTER BULAN KEBERANGKATAN (EMAIL #347) */
        .month-filter-bar {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;
            padding: 8px 12px; margin-bottom: 12px;
        }
        .month-pills-scroller {
            display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 6px;
            padding-bottom: 3px; scrollbar-width: thin;
        }
        .month-pill {
            cursor: pointer; white-space: nowrap; border-radius: 20px;
            font-weight: 600; font-size: 12px; padding: 5px 13px;
            border: 1px solid #cbd5e1; background: #fff; color: #334155;
            transition: all 0.18s ease; display: inline-flex; align-items: center; gap: 5px;
        }
        .month-pill:hover { background: #e2e8f0; border-color: #94a3b8; }
        .month-pill.active {
            background: #0d6efd; color: #fff; border-color: #0d6efd;
            box-shadow: 0 2px 6px rgba(13,110,253,0.35);
        }
        .month-pill .month-count {
            font-size: 10.5px; padding: 1px 6px; border-radius: 10px;
            background: rgba(15,23,42,0.08); color: inherit;
        }
        .month-pill.active .month-count { background: rgba(255,255,255,0.22); }
        .month-pill.is-real-month { border-color: #198754; }
        .month-pill.is-real-month:not(.active) { color: #146c43; background: #eefbf3; }

        /* MODAL SCROLLABLE FIX & RAPI (EMAIL #347) */
        .modal-dialog-scrollable .modal-content {
            max-height: calc(100vh - 2.5rem);
            display: flex; flex-direction: column; overflow: hidden;
        }
        .modal-dialog-scrollable .modal-body {
            overflow-y: scroll !important;
            flex: 1 1 auto;
            scrollbar-width: thin;
            scrollbar-color: #64748b #f1f5f9;
        }
        .modal-dialog-scrollable .modal-body::-webkit-scrollbar { width: 9px; }
        .modal-dialog-scrollable .modal-body::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 6px; }
        .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 6px; border: 2px solid #f1f5f9; }
        .modal-dialog-scrollable .modal-body::-webkit-scrollbar-thumb:hover { background: #475569; }
        .modal-form-section {
            border: 1px solid #dbe4f0; border-radius: 10px; background: #f8fafc;
            padding: 14px 16px; margin-bottom: 14px;
        }
        .modal-form-section-title {
            font-size: 12.5px; font-weight: 700; letter-spacing: 0.3px; text-transform: uppercase;
            padding-bottom: 8px; margin-bottom: 10px; border-bottom: 1px dashed #cbd5e1;
        }

        /* REPORT PEMBAYARAN CASH SAUDI (EMAIL #348) */
        .cs-kpi-card {
            border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px;
            background: #fff; height: 100%; box-shadow: 0 1px 4px rgba(15,23,42,0.04);
        }
        .cs-table thead th {
            background: #1e293b; color: #fff; font-size: 12px; font-weight: 600;
            vertical-align: middle; border-color: #334155;
        }
        .cs-receipt-btn {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 11.5px; font-weight: 600; border-radius: 6px; padding: 3px 9px;
        }

        /* EMAIL #359 & #361: BELI HOTEL & PENANDA OTOMATIS CHECK-IN / CHECK-OUT */
        .brand-badge-BELI_HOTEL { background-color: #0f766e !important; color: #fff !important; }
        .badge-ci-today { background-color: #16a34a !important; color: #fff !important; font-size: 10.5px; font-weight: 700; letter-spacing: 0.2px; }
        .badge-ci-tomorrow { background-color: #0284c7 !important; color: #fff !important; font-size: 10.5px; font-weight: 700; }
        .badge-co-today { background-color: #dc2626 !important; color: #fff !important; font-size: 10.5px; font-weight: 700; letter-spacing: 0.2px; }
        .badge-co-tomorrow { background-color: #d97706 !important; color: #fff !important; font-size: 10.5px; font-weight: 700; }
        tr.row-ci-today > td:not(.group-merged-cell) { background-color: #f0fdf4 !important; }
        tr.row-co-today > td:not(.group-merged-cell) { background-color: #fef2f2 !important; }
        tr.row-ci-tomorrow > td:not(.group-merged-cell) { background-color: #f0f9ff !important; }
        tr.row-co-tomorrow > td:not(.group-merged-cell) { background-color: #fffbeb !important; }
        .alert-filter-bar { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; padding: 8px 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 12px; }
        .alert-chip-btn { font-size: 12px; font-weight: 600; border-radius: 20px; padding: 4px 12px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; cursor: pointer; transition: all 0.15s; }
        .alert-chip-btn:hover { background: #e2e8f0; }
        .alert-chip-btn.active { background: #0f172a; color: #fff; border-color: #0f172a; }
        .alert-chip-btn.chip-ci-today.active { background: #16a34a; border-color: #16a34a; color: #fff; }
        .alert-chip-btn.chip-ci-tomorrow.active { background: #0284c7; border-color: #0284c7; color: #fff; }
        .alert-chip-btn.chip-co-today.active { background: #dc2626; border-color: #dc2626; color: #fff; }
        .alert-chip-btn.chip-co-tomorrow.active { background: #d97706; border-color: #d97706; color: #fff; }
        .wa-city-card { border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; background: #fff; height: 100%; display: flex; flex-direction: column; }
        .wa-city-card-header { padding: 10px 14px; font-weight: 700; display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
        .edit-alloc-card { border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; padding: 12px; margin-bottom: 10px; }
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
                    <i class="fa-solid fa-bed me-1 text-primary"></i> Alokasi Hotel (Grup Keberangkatan)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-beli-hotel-btn" data-bs-toggle="tab" data-bs-target="#tab-beli-hotel" type="button" onclick="initBeliHotelTab()">
                    <i class="fa-solid fa-bag-shopping me-1 text-success"></i> Beli Hotel
                    <span class="badge rounded-pill bg-success ms-1" id="nav-badge-beli-hotel" style="font-size:10px;">...</span>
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
                <button class="nav-link" id="tab-cash-saudi-btn" data-bs-toggle="tab" data-bs-target="#tab-cash-saudi" type="button" onclick="loadCashSaudiReport(1)">
                    <i class="fa-solid fa-money-bill-trend-up me-1 text-success"></i> Report Pembayaran Cash Saudi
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
                <!-- TOOLBAR & FILTERS (EMAIL #346) -->
                <div class="row g-2 mb-2 align-items-center">
                    <div class="col-lg-3 col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="filter-search" class="form-control" placeholder="Cari Hotel, Grup, Syarikah, Voucher..." oninput="onSearchInput()">
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <select id="filter-city" class="form-select form-select-sm" onchange="reloadActiveAllocView(1)">
                            <option value="">Semua Kota</option>
                            <option value="MADINAH">Madinah</option>
                            <option value="MAKKAH">Makkah</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <select id="filter-status" class="form-select form-select-sm" onchange="reloadActiveAllocView(1)">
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
                        <select id="filter-source" class="form-select form-select-sm" onchange="reloadActiveAllocView(1)">
                            <option value="">Kantor & Agen</option>
                            <option value="KANTOR">Khusus Kantor</option>
                            <option value="AGEN">Khusus Agen</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-9 col-12 text-end d-flex gap-2 justify-content-end">
                        <button class="btn btn-primary btn-sm fw-bold flex-fill" onclick="openAddGroupModal()">
                            <i class="fa-solid fa-plus-circle me-1"></i> Tambah Grup Keberangkatan
                        </button>
                        <button class="btn btn-outline-danger btn-sm fw-bold" onclick="deleteAllGroupsWithConfirm()" title="Hapus semua grup keberangkatan untuk reset testing">
                            <i class="fa-solid fa-trash-can me-1"></i> Hapus Semua Grup
                        </button>
                    </div>
                </div>

                <!-- FILTER BULAN KEBERANGKATAN (EMAIL #347: PER BULAN, URUT AWAL-AKHIR, OTOMATIS BULAN REAL) -->
                <div class="month-filter-bar">
                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                        <span class="small fw-bold text-dark">
                            <i class="fa-regular fa-calendar-check text-primary me-1"></i> Filter Bulan Keberangkatan
                            <span class="text-muted fw-normal">(Urut tgl awal s/d akhir &bull; Otomatis aktif bulan berjalan)</span>
                        </span>
                        <span class="small text-success fw-semibold" id="active-month-label">Memuat bulan...</span>
                    </div>
                    <div class="month-pills-scroller" id="departure-month-pills">
                        <span class="small text-muted py-1"><i class="fa-solid fa-spinner fa-spin me-1"></i>Memuat daftar bulan...</span>
                    </div>
                </div>

                <!-- PENANDA OTOMATIS CHECK-IN & CHECK-OUT HARI INI / BESOK (EMAIL #359) -->
                <div class="alert-filter-bar" id="alloc-alert-filter-bar">
                    <span class="small fw-bold text-dark me-1"><i class="fa-solid fa-bell text-warning me-1"></i>Pantau Cepat:</span>
                    <button type="button" class="alert-chip-btn active" id="alloc-chip-all" onclick="setAllocAlertFilter('')">Semua Jadwal</button>
                    <button type="button" class="alert-chip-btn chip-ci-today" id="alloc-chip-checkin_today" onclick="setAllocAlertFilter('checkin_today')">
                        <i class="fa-solid fa-right-to-bracket me-1"></i>Check-In Hari Ini <span class="badge bg-light text-dark ms-1" id="cnt-alloc-ci-today">0</span>
                    </button>
                    <button type="button" class="alert-chip-btn chip-ci-tomorrow" id="alloc-chip-checkin_tomorrow" onclick="setAllocAlertFilter('checkin_tomorrow')">
                        <i class="fa-solid fa-calendar-day me-1"></i>Check-In Besok <span class="badge bg-light text-dark ms-1" id="cnt-alloc-ci-tomorrow">0</span>
                    </button>
                    <button type="button" class="alert-chip-btn chip-co-today" id="alloc-chip-checkout_today" onclick="setAllocAlertFilter('checkout_today')">
                        <i class="fa-solid fa-right-from-bracket me-1"></i>Check-Out Hari Ini <span class="badge bg-light text-dark ms-1" id="cnt-alloc-co-today">0</span>
                    </button>
                    <button type="button" class="alert-chip-btn chip-co-tomorrow" id="alloc-chip-checkout_tomorrow" onclick="setAllocAlertFilter('checkout_tomorrow')">
                        <i class="fa-regular fa-clock me-1"></i>Check-Out Besok <span class="badge bg-light text-dark ms-1" id="cnt-alloc-co-tomorrow">0</span>
                    </button>
                </div>

                <!-- LEGENDA WARNA GRUP KANTOR & AGEN + VIEW TOGGLE -->
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2 small">
                        <span class="text-muted fw-semibold" id="group-view-count">Memuat grup keberangkatan...</span>
                        <span class="text-muted">|</span>
                        <span class="badge brand-badge-NAMIROH">Namiroh</span>
                        <span class="badge brand-badge-ANTRAV">Antrav</span>
                        <span class="badge brand-badge-TAJALLI">Tajalli</span>
                        <span class="badge brand-badge-ELQUBA">ElQuba</span>
                        <span class="badge brand-badge-RIHLAH">Rihlah</span>
                        <span class="badge brand-badge-AGEN">Agen (Netral)</span>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-primary active" id="btn-view-grouped" onclick="toggleViewMode('grouped')">
                            <i class="fa-solid fa-table-cells-large me-1"></i> Tampilan Grup Keberangkatan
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

            <!-- TAB 1.5: KHUSUS BELI HOTEL (EMAIL #359 & #361) -->
            <div class="tab-pane fade" id="tab-beli-hotel" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-0 text-success"><i class="fa-solid fa-bag-shopping me-2"></i>Data Khusus Beli Hotel (Hotel Only)</h5>
                        <small class="text-muted">Terpisah 100% dari Grup Keberangkatan Kantor &amp; Agent.</small>
                    </div>
                    <button class="btn btn-success btn-sm fw-bold" onclick="openAddBeliHotelModal()">
                        <i class="fa-solid fa-plus-circle me-1"></i> Tambah Beli Hotel
                    </button>
                </div>
                <div class="row g-2 mb-2 align-items-center">
                    <div class="col-lg-4 col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="bh-filter-search" class="form-control" placeholder="Cari Pembeli, Hotel, Syarikah, Voucher..." oninput="onBeliHotelSearchInput()">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <select id="bh-filter-city" class="form-select form-select-sm" onchange="loadBeliHotelAllocations(1)">
                            <option value="">Semua Kota</option>
                            <option value="MADINAH">Madinah</option>
                            <option value="MAKKAH">Makkah</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <select id="bh-filter-status" class="form-select form-select-sm" onchange="loadBeliHotelAllocations(1)">
                            <option value="">Semua Status</option>
                            <option value="CONFIRMED">Confirmed</option>
                            <option value="CHECKED_IN">Check In</option>
                            <option value="CHECKED_OUT">Check Out</option>
                            <option value="AMEND">Amend</option>
                            <option value="PENDING">Pending</option>
                            <option value="CANCELLED">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-12">
                        <button class="btn btn-outline-secondary btn-sm w-100" onclick="resetBeliHotelFilters()"><i class="fa-solid fa-rotate-left me-1"></i>Reset</button>
                    </div>
                </div>
                <div class="month-filter-bar">
                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                        <span class="small fw-bold text-dark"><i class="fa-regular fa-calendar-check text-success me-1"></i> Filter Bulan Check-In Beli Hotel</span>
                        <span class="small text-success fw-semibold" id="bh-active-month-label">Memuat bulan...</span>
                    </div>
                    <div class="month-pills-scroller" id="bh-month-pills"><span class="small text-muted py-1">Memuat...</span></div>
                </div>
                <div class="alert-filter-bar">
                    <span class="small fw-bold text-dark me-1"><i class="fa-solid fa-bell text-warning me-1"></i>Pantau Cepat:</span>
                    <button type="button" class="alert-chip-btn active" id="bh-chip-all" onclick="setBeliHotelAlertFilter('')">Semua Jadwal</button>
                    <button type="button" class="alert-chip-btn chip-ci-today" id="bh-chip-checkin_today" onclick="setBeliHotelAlertFilter('checkin_today')">Check-In Hari Ini <span class="badge bg-light text-dark ms-1" id="cnt-bh-ci-today">0</span></button>
                    <button type="button" class="alert-chip-btn chip-ci-tomorrow" id="bh-chip-checkin_tomorrow" onclick="setBeliHotelAlertFilter('checkin_tomorrow')">Check-In Besok <span class="badge bg-light text-dark ms-1" id="cnt-bh-ci-tomorrow">0</span></button>
                    <button type="button" class="alert-chip-btn chip-co-today" id="bh-chip-checkout_today" onclick="setBeliHotelAlertFilter('checkout_today')">Check-Out Hari Ini <span class="badge bg-light text-dark ms-1" id="cnt-bh-co-today">0</span></button>
                    <button type="button" class="alert-chip-btn chip-co-tomorrow" id="bh-chip-checkout_tomorrow" onclick="setBeliHotelAlertFilter('checkout_tomorrow')">Check-Out Besok <span class="badge bg-light text-dark ms-1" id="cnt-bh-co-tomorrow">0</span></button>
                </div>
                <div class="small text-muted fw-semibold mb-2" id="bh-view-count">Memuat data Beli Hotel...</div>
                <div id="beli-hotel-container"><div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat...</div></div>
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap">
                    <div class="text-muted small" id="bh-pagination-info"></div>
                    <nav><ul class="pagination pagination-sm mb-0" id="bh-pagination-links"></ul></nav>
                </div>
            </div>

            <!-- TAB 2: KAS SAUDI & VENDOR (PER VENDOR TABS + 10 KOLOM EMAIL #296) -->
            <div class="tab-pane fade" id="tab-finance" role="tabpanel">
                <!-- VENDOR TABS PILLS -->
                <div class="card p-3 bg-light mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <span class="small fw-bold text-muted"><i class="fa-solid fa-building me-1 text-warning"></i>PILIH TAB VENDOR MUASSASAH (<span id="lbl-vendor-count">23</span> SYARIKAH):</span>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div style="min-width: 260px;">
                                <select id="select-vendor-dropdown" class="form-select form-select-sm" onchange="selectVendorById(this.value)">
                                    <option value="">-- Tampilkan Semua Vendor --</option>
                                </select>
                            </div>
                            <button type="button" class="btn btn-warning btn-sm fw-bold text-dark" onclick="openAddSupplierModal('select-vendor-dropdown')">
                                <i class="fa-solid fa-plus-circle me-1"></i> Tambah Syarikah
                            </button>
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

            <!-- TAB 3: LAPORAN WA (EMAIL #295 & #346) -->
            <div class="tab-pane fade" id="tab-wa" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0 text-success"><i class="fa-brands fa-whatsapp me-2"></i>Laporan Harian WhatsApp Terpilah</h5>
                    <div>
                        <button class="btn btn-outline-primary btn-sm" onclick="openAddGroupModal()">
                            <i class="fa-solid fa-plus-circle me-1"></i> Tambah Grup Keberangkatan
                        </button>
                    </div>
                </div>

                <!-- SUB-TABS: PEMISAHAN TEGAS KANTOR, AGENT, & BELI HOTEL (EMAIL #361) -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-primary sub-tab-btn active" id="btn-subtab-kantor" onclick="setReportSource('KANTOR')">
                            <i class="fa-solid fa-building me-1"></i> Khusus Kantor
                        </button>
                        <button type="button" class="btn btn-outline-primary sub-tab-btn" id="btn-subtab-agen" onclick="setReportSource('AGENT')">
                            <i class="fa-solid fa-handshake me-1"></i> Khusus Agent
                        </button>
                        <button type="button" class="btn btn-outline-success sub-tab-btn" id="btn-subtab-beli" onclick="setReportSource('BELI_HOTEL')">
                            <i class="fa-solid fa-bag-shopping me-1"></i> Khusus Beli Hotel
                        </button>
                    </div>
                    <div class="d-flex flex-wrap gap-1 small">
                        <span class="badge brand-badge-NAMIROH">Namiroh - Orange</span>
                        <span class="badge brand-badge-ANTRAV">Antrav - Biru</span>
                        <span class="badge brand-badge-TAJALLI">Tajalli - Ungu</span>
                        <span class="badge brand-badge-ELQUBA">ElQuba - Orange Gelap</span>
                        <span class="badge brand-badge-RIHLAH">Rihlah - Pink</span>
                        <span class="badge brand-badge-BELI_HOTEL">Beli Hotel</span>
                    </div>
                </div>

                <div class="row g-2 align-items-center mb-3">
                    <div class="col-auto">
                        <label class="col-form-label fw-bold">Tanggal Check-In:</label>
                    </div>
                    <div class="col-auto">
                        <input type="date" id="report-date" class="form-control form-control-sm" onchange="generateReport()">
                    </div>
                    <div class="col-auto">
                        <select id="report-city" class="form-select form-select-sm" onchange="generateReport()">
                            <option value="">Tampilkan Terpisah: Madinah &amp; Makkah</option>
                            <option value="MADINAH">Hanya Madinah</option>
                            <option value="MAKKAH">Hanya Makkah</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary btn-sm" onclick="generateReport()"><i class="fa-solid fa-rotate me-1"></i> Tampilkan</button>
                    </div>
                </div>

                <!-- DUA PANEL TERPISAH: MADINAH & MAKKAH (EMAIL #361) -->
                <div class="row g-3" id="report-split-wrapper">
                    <div class="col-lg-6" id="wa-col-madinah">
                        <div class="wa-city-card">
                            <div class="wa-city-card-header bg-success text-white">
                                <span id="wa-title-madinah"><i class="fa-solid fa-mosque me-1"></i> MADINAH</span>
                                <button class="btn btn-light btn-sm fw-bold text-success py-0 px-2" onclick="copyReportBox('report-content-madinah', 'Madinah')">
                                    <i class="fa-regular fa-copy me-1"></i> Salin WA Madinah
                                </button>
                            </div>
                            <div class="p-3 flex-grow-1 d-flex flex-column">
                                <div id="report-visual-madinah" class="mb-2"></div>
                                <div class="report-box flex-grow-1" id="report-content-madinah">Memuat laporan Madinah...</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6" id="wa-col-makkah">
                        <div class="wa-city-card">
                            <div class="wa-city-card-header bg-primary text-white">
                                <span id="wa-title-makkah"><i class="fa-solid fa-kaaba me-1"></i> MAKKAH</span>
                                <button class="btn btn-light btn-sm fw-bold text-primary py-0 px-2" onclick="copyReportBox('report-content-makkah', 'Makkah')">
                                    <i class="fa-regular fa-copy me-1"></i> Salin WA Makkah
                                </button>
                            </div>
                            <div class="p-3 flex-grow-1 d-flex flex-column">
                                <div id="report-visual-makkah" class="mb-2"></div>
                                <div class="report-box flex-grow-1" id="report-content-makkah">Memuat laporan Makkah...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3.5: REPORT PEMBAYARAN CASH SAUDI (EMAIL #348) -->
            <div class="tab-pane fade" id="tab-cash-saudi" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-money-bill-trend-up text-success me-2"></i>Report Pembayaran Cash Saudi
                        </h5>
                        <small class="text-muted">Rekapitulasi pembayaran tunai Arab Saudi (SAR) beserta pembayar, penerima, dan bukti kwitansi.</small>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button class="btn btn-outline-secondary btn-sm fw-semibold" onclick="exportCashSaudiCsv()">
                            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
                        </button>
                        <button class="btn btn-outline-dark btn-sm fw-semibold" onclick="printCashSaudiReport()">
                            <i class="fa-solid fa-print me-1"></i> Cetak Laporan
                        </button>
                        <button class="btn btn-success btn-sm fw-bold px-3" onclick="openCashSaudiModal()">
                            <i class="fa-solid fa-plus-circle me-1"></i> Catat Pembayaran Cash Saudi
                        </button>
                    </div>
                </div>

                <!-- KPI SUMMARY CARDS -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4 col-sm-6">
                        <div class="cs-kpi-card" style="border-left: 4px solid #198754;">
                            <div class="small text-muted fw-semibold">Total Pembayaran Cash Saudi</div>
                            <div class="fs-4 fw-bold text-success mt-1" id="cs-kpi-total-sar">0 SAR</div>
                            <div class="small text-muted">Sesuai filter periode &amp; syarikah aktif</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <div class="cs-kpi-card" style="border-left: 4px solid #0d6efd;">
                            <div class="small text-muted fw-semibold">Jumlah Transaksi</div>
                            <div class="fs-4 fw-bold text-primary mt-1" id="cs-kpi-total-tx">0 Transaksi</div>
                            <div class="small text-muted">Tersinkron otomatis dengan Buku Kas &amp; Vendor</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-12">
                        <div class="cs-kpi-card" style="border-left: 4px solid #f59e0b;">
                            <div class="small text-muted fw-semibold">Kelengkapan Bukti Kwitansi</div>
                            <div class="d-flex align-items-baseline gap-3 mt-1">
                                <span class="fs-5 fw-bold text-success"><i class="fa-solid fa-circle-check me-1"></i><span id="cs-kpi-with-receipt">0</span> Ada</span>
                                <span class="fs-5 fw-bold text-warning"><i class="fa-solid fa-clock me-1"></i><span id="cs-kpi-without-receipt">0</span> Belum Upload</span>
                            </div>
                            <div class="small text-muted">Klik tombol kwitansi untuk pratinjau langsung</div>
                        </div>
                    </div>
                </div>
                <!-- FILTER BAR -->
                <div class="card bg-light border p-3 mb-3 shadow-none">
                    <div class="row g-2 align-items-end">
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small fw-bold mb-1">Cari Transaksi</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" id="cs-filter-search" class="form-control" placeholder="Syarikah, pembayar, penerima, no. kwitansi..." oninput="onCashSaudiSearchInput()">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small fw-bold mb-1">Syarikah / Vendor</label>
                            <select id="cs-filter-supplier" class="form-select form-select-sm" onchange="loadCashSaudiReport(1)">
                                <option value="">-- Semua Syarikah --</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-4 col-6">
                            <label class="form-label small fw-bold mb-1">Dari Tanggal</label>
                            <input type="date" id="cs-filter-date-from" class="form-control form-control-sm" onchange="loadCashSaudiReport(1)">
                        </div>
                        <div class="col-lg-2 col-md-4 col-6">
                            <label class="form-label small fw-bold mb-1">Sampai Tanggal</label>
                            <input type="date" id="cs-filter-date-to" class="form-control form-control-sm" onchange="loadCashSaudiReport(1)">
                        </div>
                        <div class="col-lg-2 col-md-4 d-flex gap-1">
                            <select id="cs-filter-receipt" class="form-select form-select-sm" onchange="loadCashSaudiReport(1)" title="Filter Status Kwitansi">
                                <option value="">Semua Kwitansi</option>
                                <option value="WITH_RECEIPT">Ada Kwitansi</option>
                                <option value="WITHOUT_RECEIPT">Belum Ada</option>
                            </select>
                            <button class="btn btn-outline-secondary btn-sm" onclick="resetCashSaudiFilter()" title="Reset Filter">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TABEL REPORT PEMBAYARAN CASH SAUDI -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle cs-table mb-2">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 4%;">No</th>
                                <th style="width: 11%;">Tgl. Note Pembayaran</th>
                                <th style="width: 11%;">Tgl. Dibayarkan</th>
                                <th style="width: 16%;">Syarikah</th>
                                <th class="text-end" style="width: 14%;">Total Pembayaran (SAR)</th>
                                <th style="width: 13%;">Yang Membayarkan</th>
                                <th style="width: 13%;">Penerima Pembayaran</th>
                                <th class="text-center" style="width: 11%;">Kwitansi</th>
                                <th class="text-center" style="width: 7%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="cash-saudi-tbody">
                            <tr><td colspan="9" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat report pembayaran Cash Saudi...</td></tr>
                        </tbody>
                        <tfoot id="cash-saudi-tfoot" class="table-light fw-bold d-none">
                            <tr>
                                <td colspan="4" class="text-end">Total Halaman Ini:</td>
                                <td class="text-end text-success fs-6" id="cs-page-subtotal">0 SAR</td>
                                <td colspan="4" class="small text-muted fw-normal" id="cs-grand-total-note"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div id="cash-saudi-pagination" class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2"></div>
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

    <!-- MODAL TAMBAH GRUP KEBERANGKATAN (EMAIL #346 & #347: SCROLL VERTIKAL KANAN + FORM RAPI) -->
    <div class="modal fade" id="modalAddGroup" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form id="formAddGroup" class="modal-content">
                <div class="modal-header bg-primary text-white py-2 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-plane-departure me-2"></i>Tambah Grup Keberangkatan</h5>
                        <small class="opacity-75">Lengkapi data grup &amp; rincian hotel Madinah/Makkah (gulir ke bawah jika layar kecil)</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="modal-form-section">
                        <div class="modal-form-section-title d-flex justify-content-between align-items-center">
                            <span class="text-primary"><i class="fa-solid fa-users me-1"></i> 1. Informasi Grup Keberangkatan</span>
                            <span id="grp-brand-preview" class="badge brand-badge-AGEN">Agen (Netral)</span>
                        </div>
                        <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">Nama Grup Keberangkatan <span class="text-danger">*</span></label>
                                    <input type="text" name="group_name" id="grp-name-input" class="form-control form-control-sm" placeholder="Contoh: NAMIROH, ANTRAV, PAK UMAM" required oninput="onGroupNameInput(this.value)">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold mb-1">Kategori</label>
                                    <select name="source_category" id="grp-source-cat" class="form-select form-select-sm">
                                        <option value="AGEN">AGENT</option>
                                        <option value="KANTOR">KANTOR</option>
                                        <option value="BELI_HOTEL">BELI HOTEL</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">Tgl Keberangkatan <span class="text-danger">*</span></label>
                                    <input type="date" name="departure_date" id="grp-dep-date" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">Jumlah Jamaah (Pax)</label>
                                    <input type="number" name="total_pax" class="form-control form-control-sm" min="0" value="40">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1">Program Berapa Hari</label>
                                    <input type="text" name="duration_days" class="form-control form-control-sm" placeholder="Contoh: 12D, 14D, 16D">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">Rute Penerbangan</label>
                                    <input type="text" name="flight_route" class="form-control form-control-sm" placeholder="Contoh: GA SUBMED / JT JEDSUB">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">Nama Pemandu / Guide</label>
                                    <input type="text" name="guide_name" class="form-control form-control-sm" placeholder="Nama Muthowwif pendamping">
                                </div>
                            </div>

                            <div class="mt-3">
                                <label class="form-label small fw-bold mb-1">Urutan Rute Program <span class="text-danger">*</span> <span class="text-muted fw-normal">(Menentukan baris hotel teratas pada kolom keberangkatan)</span></label>
                                <input type="hidden" name="program_order" id="grp-program-order" value="MADINAH_FIRST">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <div class="program-order-option active d-flex align-items-center justify-content-between" id="opt-madinah-first" onclick="setProgramOrder('MADINAH_FIRST')">
                                            <div>
                                                <div class="fw-bold text-success"><i class="fa-solid fa-mosque me-1"></i> Madinah Dulu &rarr; Makkah</div>
                                                <small class="text-muted">Hotel Madinah tampil di baris atas, dilanjutkan Makkah di bawahnya</small>
                                            </div>
                                            <span class="badge bg-success">1. MADINAH</span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="program-order-option d-flex align-items-center justify-content-between" id="opt-makkah-first" onclick="setProgramOrder('MAKKAH_FIRST')">
                                            <div>
                                                <div class="fw-bold text-primary"><i class="fa-solid fa-kaaba me-1"></i> Makkah Dulu &rarr; Madinah</div>
                                                <small class="text-muted">Hotel Makkah tampil di baris atas, dilanjutkan Madinah di bawahnya</small>
                                            </div>
                                            <span class="badge bg-primary">1. MAKKAH</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark small text-uppercase"><i class="fa-solid fa-hotel me-1 text-primary"></i> 2. Rincian Hotel Madinah &amp; Makkah</span>
                            <small class="text-muted">Isi tab Hotel #1 lalu klik tab Hotel #2 (bisa dinonaktifkan jika baru 1 kota)</small>
                        </div>
                        <ul class="nav nav-pills nav-fill gap-2 mb-3" id="hotelCityTabs" role="tablist">
                            <li class="nav-item" id="nav-item-madinah" role="presentation">
                                <button class="nav-link active border fw-bold py-2" id="btn-tab-madinah" data-bs-toggle="pill" data-bs-target="#pane-madinah" type="button">
                                    <span class="badge bg-success me-1" id="order-badge-madinah">#1 PERTAMA</span> Hotel Madinah
                                </button>
                            </li>
                            <li class="nav-item" id="nav-item-makkah" role="presentation">
                                <button class="nav-link border fw-bold py-2" id="btn-tab-makkah" data-bs-toggle="pill" data-bs-target="#pane-makkah" type="button">
                                    <span class="badge bg-secondary me-1" id="order-badge-makkah">#2 KEDUA</span> Hotel Makkah
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content border rounded p-3 bg-white">
                            <div class="tab-pane fade show active" id="pane-madinah" role="tabpanel">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="chk-enable-madinah" checked onchange="toggleCityPane('madinah')">
                                    <label class="form-check-label fw-bold text-success" for="chk-enable-madinah">Sertakan Alokasi Hotel Madinah</label>
                                </div>
                                <div id="fields-madinah" class="row g-2">
                                    <div class="col-md-5"><label class="form-label small fw-bold mb-1">Nama Hotel Madinah <span class="text-danger">*</span></label><input type="text" id="madinah-hotel" class="form-control form-control-sm" placeholder="Contoh: AMJAD ASSALAM, BURJ MAWADDAH"></div>
                                    <div class="col-md-4"><label class="form-label small fw-bold mb-1">Syarikah / Vendor</label><div class="input-group input-group-sm"><select id="madinah-supplier-id" class="form-select form-select-sm supplier-select-opt"><option value="">-- Pilih Syarikah --</option></select><button type="button" class="btn btn-outline-warning text-dark fw-bold" title="Tambah Syarikah Baru" onclick="openAddSupplierModal('madinah-supplier-id')"><i class="fa-solid fa-plus"></i></button></div></div>
                                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">No. Reservasi / Voucher</label><input type="text" id="madinah-voucher" class="form-control form-control-sm" placeholder="Contoh: 794, CONF-RAHA"></div>
                                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">Check-In <span class="text-danger">*</span></label><input type="date" id="madinah-in" class="form-control form-control-sm" onchange="calcCityNights('madinah')"></div>
                                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">Check-Out <span class="text-danger">*</span></label><input type="date" id="madinah-out" class="form-control form-control-sm" onchange="calcCityNights('madinah')"></div>
                                    <div class="col-md-2"><label class="form-label small fw-bold mb-1">Malam</label><input type="number" id="madinah-nights" class="form-control form-control-sm" readonly value="4"></div>
                                    <div class="col-md-2"><label class="form-label small fw-bold mb-1">Meals</label><select id="madinah-meals" class="form-select form-select-sm"><option value="FB">FB</option><option value="BB">BB</option><option value="RO">RO</option></select></div>
                                    <div class="col-md-2"><label class="form-label small fw-bold mb-1">Status</label><select id="madinah-status" class="form-select form-select-sm"><option value="CONFIRMED">Confirmed</option><option value="CHECKED_IN">Check In</option><option value="CHECKED_OUT">Check Out</option><option value="AMEND">Amend</option><option value="PENDING">Pending</option><option value="CANCELLED">Cancelled</option></select></div>
                                    <div class="col-12 mt-2"><label class="form-label small fw-bold mb-1">Komposisi Kamar Madinah</label>
                                        <div class="row g-2">
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">QUAD</span><input type="number" id="madinah-quad" class="form-control" value="10" min="0"></div></div>
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">TRIPLE</span><input type="number" id="madinah-triple" class="form-control" value="0" min="0"></div></div>
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">DOUBLE</span><input type="number" id="madinah-double" class="form-control" value="0" min="0"></div></div>
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">QUINT</span><input type="number" id="madinah-quint" class="form-control" value="0" min="0"></div></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="pane-makkah" role="tabpanel">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="chk-enable-makkah" checked onchange="toggleCityPane('makkah')">
                                    <label class="form-check-label fw-bold text-primary" for="chk-enable-makkah">Sertakan Alokasi Hotel Makkah</label>
                                </div>
                                <div id="fields-makkah" class="row g-2">
                                    <div class="col-md-5"><label class="form-label small fw-bold mb-1">Nama Hotel Makkah <span class="text-danger">*</span></label><input type="text" id="makkah-hotel" class="form-control form-control-sm" placeholder="Contoh: MATHER JIWAR, MANAZIL WISAM"></div>
                                    <div class="col-md-4"><label class="form-label small fw-bold mb-1">Syarikah / Vendor</label><div class="input-group input-group-sm"><select id="makkah-supplier-id" class="form-select form-select-sm supplier-select-opt"><option value="">-- Pilih Syarikah --</option></select><button type="button" class="btn btn-outline-warning text-dark fw-bold" title="Tambah Syarikah Baru" onclick="openAddSupplierModal('makkah-supplier-id')"><i class="fa-solid fa-plus"></i></button></div></div>
                                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">No. Reservasi / Voucher</label><input type="text" id="makkah-voucher" class="form-control form-control-sm" placeholder="Contoh: 244, CONF-BAKKAH"></div>
                                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">Check-In <span class="text-danger">*</span></label><input type="date" id="makkah-in" class="form-control form-control-sm" onchange="calcCityNights('makkah')"></div>
                                    <div class="col-md-3"><label class="form-label small fw-bold mb-1">Check-Out <span class="text-danger">*</span></label><input type="date" id="makkah-out" class="form-control form-control-sm" onchange="calcCityNights('makkah')"></div>
                                    <div class="col-md-2"><label class="form-label small fw-bold mb-1">Malam</label><input type="number" id="makkah-nights" class="form-control form-control-sm" readonly value="5"></div>
                                    <div class="col-md-2"><label class="form-label small fw-bold mb-1">Meals</label><select id="makkah-meals" class="form-select form-select-sm"><option value="FB">FB</option><option value="BB">BB</option><option value="RO">RO</option></select></div>
                                    <div class="col-md-2"><label class="form-label small fw-bold mb-1">Status</label><select id="makkah-status" class="form-select form-select-sm"><option value="CONFIRMED">Confirmed</option><option value="CHECKED_IN">Check In</option><option value="CHECKED_OUT">Check Out</option><option value="AMEND">Amend</option><option value="PENDING">Pending</option><option value="CANCELLED">Cancelled</option></select></div>
                                    <div class="col-12 mt-2"><label class="form-label small fw-bold mb-1">Komposisi Kamar Makkah</label>
                                        <div class="row g-2">
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">QUAD</span><input type="number" id="makkah-quad" class="form-control" value="10" min="0"></div></div>
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">TRIPLE</span><input type="number" id="makkah-triple" class="form-control" value="0" min="0"></div></div>
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">DOUBLE</span><input type="number" id="makkah-double" class="form-control" value="0" min="0"></div></div>
                                            <div class="col-3"><div class="input-group input-group-sm"><span class="input-group-text">QUINT</span><input type="number" id="makkah-quint" class="form-control" value="0" min="0"></div></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4 border-top">
                    <span class="small text-muted me-auto d-none d-md-inline"><i class="fa-solid fa-arrows-up-down me-1"></i>Gunakan scroll kanan untuk melihat seluruh form</span>
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-save-group" class="btn btn-primary btn-sm fw-bold px-4">
                        <i class="fa-solid fa-save me-1"></i> Simpan Grup Keberangkatan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT GRUP KEBERANGKATAN / BELI HOTEL (EMAIL #359) -->
    <div class="modal fade" id="modalEditGroup" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form id="formEditGroup" class="modal-content">
                <div class="modal-header bg-dark text-white py-2 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0"><i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Edit Grup &amp; Alokasi Hotel</h5>
                        <small class="opacity-75">Perbaiki data grup, kategori (Kantor/Agent/Beli Hotel), atau alokasi hotel jika salah terbaca dari Excel</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" id="edit-grp-id">
                    <div class="modal-form-section">
                        <div class="modal-form-section-title text-primary"><i class="fa-solid fa-users me-1"></i> 1. Informasi Grup / Pembeli Hotel</div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold mb-1">Nama Grup / Pembeli <span class="text-danger">*</span></label>
                                <input type="text" id="edit-grp-name" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Kategori</label>
                                <select id="edit-grp-category" class="form-select form-select-sm">
                                    <option value="AGEN">AGENT (Grup Keberangkatan)</option>
                                    <option value="KANTOR">KANTOR (Grup Keberangkatan)</option>
                                    <option value="BELI_HOTEL">BELI HOTEL (Hotel Only)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Tgl Keberangkatan / Check-In</label>
                                <input type="date" id="edit-grp-dep-date" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold mb-1">Pax</label>
                                <input type="number" id="edit-grp-pax" class="form-control form-control-sm" min="0" value="0">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold mb-1">Durasi</label>
                                <input type="text" id="edit-grp-duration" class="form-control form-control-sm" placeholder="12D">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Rute Penerbangan</label>
                                <input type="text" id="edit-grp-flight" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold mb-1">Urutan Rute</label>
                                <select id="edit-grp-order" class="form-select form-select-sm">
                                    <option value="MADINAH_FIRST">Madinah &rarr; Makkah</option>
                                    <option value="MAKKAH_FIRST">Makkah &rarr; Madinah</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold mb-1">Guide / Muthowwif</label>
                                <input type="text" id="edit-grp-guide" class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold mb-1">Catatan (Notes)</label>
                                <input type="text" id="edit-grp-notes" class="form-control form-control-sm" placeholder="Opsional...">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark small text-uppercase"><i class="fa-solid fa-hotel me-1 text-primary"></i> 2. Daftar Alokasi Hotel</span>
                        <button type="button" class="btn btn-outline-success btn-sm fw-bold py-0 px-2" onclick="addEditAllocRow()">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Baris Hotel
                        </button>
                    </div>
                    <div id="edit-allocs-container"></div>
                </div>
                <div class="modal-footer bg-light py-2 px-4 border-top">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-save-edit-group" class="btn btn-warning btn-sm fw-bold px-4">
                        <i class="fa-solid fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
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
                            <label class="form-label fw-bold">Vendor Muassasah / Syarikah <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="supplier_id" id="pay-supplier-id" class="form-select" required>
                                    <option value="">-- Pilih Vendor --</option>
                                </select>
                                <button type="button" class="btn btn-outline-success fw-bold" onclick="openAddSupplierModal('pay-supplier-id')" title="Tambah Syarikah Baru">
                                    <i class="fa-solid fa-plus me-1"></i> Syarikah Baru
                                </button>
                            </div>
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
                            <label class="form-label fw-bold d-flex align-items-center justify-content-between">
                                <span><i class="fa-solid fa-receipt text-success me-1"></i> Upload Bukti Kwitansi <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Bisa &gt; 1 File</span></span>
                                <span class="badge bg-secondary-subtle text-dark" id="pay-proof-count-badge">0 File</span>
                            </label>
                            <input type="file" id="pay-proof-file" multiple class="d-none" accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,.jfif,.pdf" onchange="onPayModalFileSelected(this)">
                            <div class="p-2 border border-success border-dashed rounded bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <small class="text-muted">Pilih 1 atau banyak file kwitansi (JPG/PNG/PDF). Bisa klik tambah berkali-kali.</small>
                                <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="document.getElementById('pay-proof-file').click()">
                                    <i class="fa-solid fa-file-circle-plus me-1"></i> + Pilih / Tambah Kwitansi
                                </button>
                            </div>
                            <div id="pay-proof-preview-list" class="d-flex flex-wrap gap-2 mt-2"></div>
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

    <!-- MODAL INPUT / EDIT PEMBAYARAN CASH SAUDI (EMAIL #348) -->
    <div class="modal fade" id="modalCashSaudi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form id="formCashSaudi" class="modal-content" enctype="multipart/form-data">
                <div class="modal-header bg-success text-white py-2 px-4">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalCashSaudiTitle"><i class="fa-solid fa-money-bill-trend-up me-2"></i>Catat Pembayaran Cash Saudi</h5>
                        <small class="opacity-75">Tersinkron ke Report Cash Saudi &amp; Buku Kas Vendor</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <input type="hidden" id="cs-edit-id" value="">
                    <input type="hidden" id="cs-remove-proof" value="0">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1">Tanggal Note Pembayaran <span class="text-danger">*</span></label><input type="date" id="cs-note-date" name="note_date" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1">Tanggal Dibayarkan <span class="text-danger">*</span></label><input type="date" id="cs-payment-date" name="payment_date" class="form-control form-control-sm" required></div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold mb-1">Syarikah / Vendor <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <select id="cs-supplier-id" name="supplier_id" class="form-select form-select-sm" required><option value="">-- Pilih Syarikah --</option></select>
                                <button type="button" class="btn btn-outline-success fw-bold" onclick="openAddSupplierModal('cs-supplier-id')" title="Tambah Syarikah Baru jika belum ada di daftar">
                                    <i class="fa-solid fa-plus me-1"></i> Baru
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1">Total Pembayaran (SAR) <span class="text-danger">*</span></label><div class="input-group input-group-sm"><span class="input-group-text fw-bold bg-success-subtle text-success">SAR</span><input type="number" step="0.01" min="0.01" id="cs-amount-sar" name="amount_sar" class="form-control fw-bold text-end text-success" placeholder="25000.00" required></div></div>
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1">Yang Membayarkan <span class="text-danger">*</span></label><input type="text" id="cs-paid-by" name="paid_by" class="form-control form-control-sm" placeholder="Contoh: Ust. Ahmad" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold mb-1">Penerima Pembayaran <span class="text-danger">*</span></label><input type="text" id="cs-received-by" name="received_by" class="form-control form-control-sm" placeholder="Contoh: Mr. Azhar" required></div>
                        <div class="col-md-12"><label class="form-label small fw-bold mb-1">Nomor Kwitansi / Ref</label><input type="text" id="cs-payment-ref" name="payment_reference" class="form-control form-control-sm" placeholder="Contoh: KW-SAU-001, KW-SAU-002 atau MENYUSUL"></div>
                        <div class="col-12" id="cs-receipt-upload-section">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label small fw-bold mb-0">
                                    <i class="fa-solid fa-receipt text-success me-1"></i> Upload Bukti Kwitansi
                                    <span class="badge bg-success ms-1">Bisa Upload Lebih Dari 1 Kwitansi</span>
                                </label>
                                <span class="badge bg-light text-dark border" id="cs-proof-top-counter">0 / 20 File</span>
                            </div>
                            <input type="file" id="cs-proof-file" name="proof_files[]" multiple class="d-none" accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,.jfif,.pdf" onchange="onCashSaudiFileSelected(this)">
                            <div id="cs-dropzone" class="p-3 rounded text-center bg-light" style="border:2px dashed #198754;cursor:pointer;transition:background .15s;" onclick="document.getElementById('cs-proof-file').click()" ondragover="event.preventDefault();this.style.background='#e8f5e9';" ondragleave="this.style.background='';" ondrop="onCashSaudiDrop(event)">
                                <div class="d-flex align-items-center justify-content-center flex-wrap gap-2">
                                    <button type="button" class="btn btn-success btn-sm fw-bold px-3" onclick="event.stopPropagation();document.getElementById('cs-proof-file').click()">
                                        <i class="fa-solid fa-file-circle-plus me-1"></i> + Pilih / Tambah File Kwitansi
                                    </button>
                                    <span class="small text-muted">atau tarik &amp; lepas file ke sini (JPG, PNG, PDF — maks. 20 file)</span>
                                </div>
                                <div class="small text-success mt-1" style="font-size:0.74rem;"><i class="fa-solid fa-circle-info me-1"></i>Klik tombol hijau berkali-kali untuk menambahkan kwitansi ke-2, ke-3, dst. tanpa menimpa file sebelumnya.</div>
                            </div>
                        </div>
                        <div class="col-12 d-none" id="cs-proof-preview-wrap">
                            <div class="p-2 border rounded bg-white">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small fw-bold text-dark" id="cs-proof-count-label"><i class="fa-solid fa-paperclip me-1 text-success"></i>0 Kwitansi Terlampir</span>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold" onclick="document.getElementById('cs-proof-file').click()"><i class="fa-solid fa-plus me-1"></i> Tambah Lagi</button>
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="clearCashSaudiProof()"><i class="fa-solid fa-trash-can me-1"></i> Hapus Semua</button>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2" id="cs-proof-preview-content"></div>
                            </div>
                        </div>
                        <div class="col-12"><label class="form-label small fw-bold mb-1">Keterangan / Peruntukan</label><textarea id="cs-remarks" name="remarks" class="form-control form-control-sm" rows="2" placeholder="Pelunasan hotel Makkah..."></textarea></div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-save-cash-saudi" class="btn btn-success btn-sm fw-bold px-4"><i class="fa-solid fa-check-circle me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PRATINJAU GALERI MULTI-KWITANSI (EMAIL #348 & #364) -->
    <div class="modal fade" id="modalPreviewReceipt" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white py-2 px-3">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="modal-title fw-bold mb-0" id="previewReceiptTitle"><i class="fa-solid fa-file-invoice me-2 text-warning"></i>Bukti Kwitansi</h6>
                        <span class="badge bg-warning text-dark d-none" id="previewReceiptCounter">1 / 1</span>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center bg-light p-3">
                    <div id="previewReceiptBody"></div>
                    <div id="previewReceiptThumbs" class="d-none mt-3 pt-2 border-top d-flex flex-wrap justify-content-center gap-2"></div>
                </div>
                <div class="modal-footer bg-white py-2 d-flex justify-content-between align-items-center">
                    <div class="btn-group btn-group-sm d-none" id="previewReceiptNav">
                        <button type="button" class="btn btn-outline-dark" id="btnPreviewPrev" onclick="stepReceiptGallery(-1)"><i class="fa-solid fa-chevron-left me-1"></i> Sebelumnya</button>
                        <button type="button" class="btn btn-outline-dark" id="btnPreviewNext" onclick="stepReceiptGallery(1)">Berikutnya <i class="fa-solid fa-chevron-right ms-1"></i></button>
                    </div>
                    <div class="ms-auto d-flex gap-2">
                        <a href="#" target="_blank" id="previewReceiptDownload" class="btn btn-primary btn-sm fw-semibold"><i class="fa-solid fa-up-right-from-square me-1"></i> Buka / Unduh Asli</a>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- MODAL TAMBAH SYARIKAH / VENDOR BARU (EMAIL #367) -->
    <div class="modal fade" id="modalAddSupplier" tabindex="-1" aria-hidden="true" style="z-index: 1085;">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formAddSupplier" class="modal-content shadow-lg border-warning">
                <div class="modal-header bg-warning text-dark py-2 px-3">
                    <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-building-circle-check me-2"></i>Tambah Syarikah / Vendor Baru</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <input type="hidden" id="add-sup-target-select" value="">
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Nama Syarikah / Vendor <span class="text-danger">*</span></label>
                        <input type="text" id="add-sup-name" class="form-control form-control-sm text-uppercase" placeholder="Contoh: JIWAR AL SAHA / AL HARAMAIN" required maxlength="150">
                        <small class="text-muted" style="font-size:0.72rem;">Otomatis tersimpan ke seluruh pilihan Syarikah di sistem hotel.</small>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold mb-1">Nama Kontak / PIC</label>
                            <input type="text" id="add-sup-contact" class="form-control form-control-sm" placeholder="Contoh: Ahmed Abdul Lathif" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold mb-1">No. WA / Telepon</label>
                            <input type="text" id="add-sup-phone" class="form-control form-control-sm" placeholder="Contoh: +966 5xx xxx xxx" maxlength="50">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Rekening Bank SAR (Opsional)</label>
                        <input type="text" id="add-sup-bank" class="form-control form-control-sm" placeholder="IBAN / Al Rajhi / SNB..." maxlength="100">
                    </div>
                    <div>
                        <label class="form-label small fw-bold mb-1">Catatan (Opsional)</label>
                        <textarea id="add-sup-notes" class="form-control form-control-sm" rows="2" placeholder="Daftar hotel atau catatan khusus syarikah ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btn-save-new-supplier" class="btn btn-warning btn-sm fw-bold text-dark px-3">
                        <i class="fa-solid fa-check-circle me-1"></i> Simpan Syarikah
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let searchTimeout = null;
        let currentPage = 1;
        let currentVendorId = '';
        let currentReportSource = 'KANTOR';
        let currentDepartureMonth = '';
        let currentAllocAlert = '';
        let realCurrentMonthYM = '';
        let availableMonthsList = [];
        let viewMode = 'grouped'; // 'grouped' (Email #297) or 'flat'
        let allSuppliersList = [];
        let allVendorRecapList = [];
        let csCurrentPage = 1;
        let csSearchTimeout = null;
        let csLastItems = [];
        let csExistingProofs = [];
        let csRemovedProofPaths = [];
        let csPendingFiles = [];
        let payPendingFiles = [];
        let csGalleryItems = [];
        let csGalleryIndex = 0;
        let csGalleryBaseTitle = 'Bukti Kwitansi';
        let beliHotelInitialized = false;
        let bhCurrentPage = 1;
        let bhCurrentMonth = '';
        let bhAlertFilter = '';
        let bhMonthsList = [];
        let bhSearchTimeout = null;
        let serverTodayWib = '';
        let serverTomorrowWib = '';

        function getWibDateStr(offsetDays = 0) {
            const now = new Date();
            const wibMs = now.getTime() + (now.getTimezoneOffset() * 60000) + (7 * 3600000) + (offsetDays * 86400000);
            const d = new Date(wibMs);
            return `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, '0')}-${String(d.getUTCDate()).padStart(2, '0')}`;
        }

        function getScheduleAlertMeta(checkIn, checkOut, status) {
            if (String(status || '').toUpperCase() === 'CANCELLED') {
                return { rowClass: '', badgesHtml: '' };
            }
            const today = serverTodayWib || getWibDateStr(0);
            const tomorrow = serverTomorrowWib || getWibDateStr(1);
            const ci = checkIn ? String(checkIn).substring(0, 10) : '';
            const co = checkOut ? String(checkOut).substring(0, 10) : '';
            const badges = [];
            let rowClass = '';
            if (ci === today) {
                badges.push('<span class="badge badge-ci-today"><i class="fa-solid fa-right-to-bracket me-1"></i>CHECK-IN HARI INI</span>');
                rowClass = 'row-ci-today';
            } else if (ci === tomorrow) {
                badges.push('<span class="badge badge-ci-tomorrow"><i class="fa-solid fa-calendar-day me-1"></i>CHECK-IN BESOK</span>');
                if (!rowClass) rowClass = 'row-ci-tomorrow';
            }
            if (co === today) {
                badges.push('<span class="badge badge-co-today"><i class="fa-solid fa-right-from-bracket me-1"></i>CHECK-OUT HARI INI</span>');
                if (!rowClass) rowClass = 'row-co-today';
            } else if (co === tomorrow) {
                badges.push('<span class="badge badge-co-tomorrow"><i class="fa-regular fa-clock me-1"></i>CHECK-OUT BESOK</span>');
                if (!rowClass) rowClass = 'row-co-tomorrow';
            }
            return {
                rowClass,
                badgesHtml: badges.length ? `<div class="d-flex flex-wrap gap-1 mt-1">${badges.join('')}</div>` : '',
            };
        }

        function updateAlertCounters(prefix, counts) {
            if (!counts) return;
            const map = {
                'ci-today': counts.checkin_today || 0,
                'ci-tomorrow': counts.checkin_tomorrow || 0,
                'co-today': counts.checkout_today || 0,
                'co-tomorrow': counts.checkout_tomorrow || 0,
            };
            Object.entries(map).forEach(([k, v]) => {
                const el = document.getElementById(`cnt-${prefix}-${k}`);
                if (el) el.innerText = v;
            });
        }

        function setAllocAlertFilter(alertKey) {
            currentAllocAlert = alertKey || '';
            ['', 'checkin_today', 'checkin_tomorrow', 'checkout_today', 'checkout_tomorrow'].forEach(k => {
                const id = k ? `alloc-chip-${k}` : 'alloc-chip-all';
                const el = document.getElementById(id);
                if (el) el.classList.toggle('active', currentAllocAlert === k);
            });
            reloadActiveAllocView(1);
        }

        const SHORT_MONTHS_ID = ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agu', 'sep', 'okt', 'nov', 'des'];
        const TITLE_MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        // HELPER TANGGAL AMAN TIMEZONE WIB (EMAIL #365)
        function extractLocalDateYmd(dateStr) {
            if (!dateStr) return '';
            const raw = String(dateStr).trim();
            if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;
            if (/^\d{4}-\d{2}-\d{2}[T\s]/.test(raw) && (raw.endsWith('Z') || /[+-]\d{2}:?\d{2}$/.test(raw))) {
                const dt = new Date(raw);
                if (!isNaN(dt.getTime())) {
                    const wib = new Date(dt.getTime() + (7 * 3600000));
                    return `${wib.getUTCFullYear()}-${String(wib.getUTCMonth() + 1).padStart(2, '0')}-${String(wib.getUTCDate()).padStart(2, '0')}`;
                }
            }
            const m = raw.match(/^(\d{4}-\d{2}-\d{2})/);
            return m ? m[1] : raw.substring(0, 10);
        }

        // FORMAT TANGGAL EMAIL #347: "6 jan 27" & "6 jan 27 s/d 10 jan 27"
        function formatShortDateID(dateStr) {
            if (!dateStr) return '-';
            const s = extractLocalDateYmd(dateStr);
            const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (!m) return s;
            const yr = m[1].substring(2, 4);
            const moIdx = parseInt(m[2], 10) - 1;
            const day = parseInt(m[3], 10);
            if (moIdx < 0 || moIdx > 11 || isNaN(day)) return s;
            return `${day} ${SHORT_MONTHS_ID[moIdx]} ${yr}`;
        }

        function formatDateRangeID(startStr, endStr) {
            const a = formatShortDateID(startStr);
            const b = formatShortDateID(endStr);
            if (a === '-' && b === '-') return '-';
            return `${a} s/d ${b}`;
        }

        function formatMonthLabelID(ym) {
            if (!ym || !/^\d{4}-\d{2}$/.test(ym)) return ym || 'Semua Bulan';
            const [y, m] = ym.split('-');
            const idx = parseInt(m, 10) - 1;
            return `${TITLE_MONTHS_ID[idx] || m} ${y.substring(2, 4)}`;
        }

        function getBrowserCurrentYM() {
            const now = new Date();
            return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
        }

        // MUAT FILTER BULAN KEBERANGKATAN (EMAIL #347)
        function loadDepartureMonths(autoSelectReal = false) {
            const box = document.getElementById('departure-month-pills');
            fetch('/api/v1/namiroh-hotel/groups-months', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => {
                    const d = res.data || {};
                    availableMonthsList = d.months || [];
                    realCurrentMonthYM = getBrowserCurrentYM() || d.current_month || '';
                    if (autoSelectReal) {
                        const exact = availableMonthsList.find(x => x.ym === realCurrentMonthYM);
                        if (exact) {
                            currentDepartureMonth = exact.ym;
                        } else {
                            const upcoming = availableMonthsList.find(x => x.ym >= realCurrentMonthYM);
                            currentDepartureMonth = upcoming ? upcoming.ym : (availableMonthsList.length ? availableMonthsList[availableMonthsList.length - 1].ym : '');
                        }
                    }
                    renderDepartureMonthPills(d.total_all || 0);
                    if (autoSelectReal) reloadActiveAllocView(1);
                })
                .catch(() => {
                    if (box) box.innerHTML = '<span class="small text-danger">Gagal memuat daftar bulan</span>';
                    if (autoSelectReal) reloadActiveAllocView(1);
                });
        }

        function renderDepartureMonthPills(totalAll = null) {
            const box = document.getElementById('departure-month-pills');
            const lbl = document.getElementById('active-month-label');
            if (!box) return;
            const allCount = totalAll !== null ? totalAll : availableMonthsList.reduce((a, b) => a + (parseInt(b.total_groups) || 0), 0);
            let html = `<button type="button" class="month-pill ${currentDepartureMonth === '' ? 'active' : ''}" onclick="selectDepartureMonth('')">Semua Bulan <span class="month-count">${allCount}</span></button>`;
            availableMonthsList.forEach(item => {
                const isActive = currentDepartureMonth === item.ym;
                const isReal = item.ym === realCurrentMonthYM;
                const dot = (isReal && !isActive) ? ' <i class="fa-solid fa-circle-dot text-success" style="font-size:8px;" title="Bulan berjalan"></i>' : '';
                html += `<button type="button" id="month-pill-${item.ym}" class="month-pill ${isActive ? 'active' : ''} ${isReal ? 'is-real-month' : ''}" onclick="selectDepartureMonth('${item.ym}')">${formatMonthLabelID(item.ym)}${dot} <span class="month-count">${item.total_groups}</span></button>`;
            });
            box.innerHTML = html;
            if (lbl) {
                lbl.innerHTML = currentDepartureMonth
                    ? `<i class="fa-solid fa-filter me-1"></i>Aktif: ${formatMonthLabelID(currentDepartureMonth)}${currentDepartureMonth === realCurrentMonthYM ? ' (Bulan Berjalan)' : ''}`
                    : `<i class="fa-solid fa-layer-group me-1"></i>Aktif: Semua Bulan`;
            }
            if (currentDepartureMonth) {
                const btn = document.getElementById(`month-pill-${currentDepartureMonth}`);
                if (btn && btn.scrollIntoView) setTimeout(() => btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' }), 80);
            }
        }

        function selectDepartureMonth(ym) {
            currentDepartureMonth = ym || '';
            renderDepartureMonthPills();
            reloadActiveAllocView(1);
        }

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

        const OFFICE_BRAND_STYLES = {
            NAMIROH: { label: 'Namiroh', colorName: 'Orange', color: '#fd7e14', bg: '#fff4e6', badge: 'brand-badge-NAMIROH' },
            ANTRAV:  { label: 'Antrav',  colorName: 'Biru', color: '#0d6efd', bg: '#e7f1ff', badge: 'brand-badge-ANTRAV' },
            TAJALLI: { label: 'Tajalli', colorName: 'Ungu', color: '#6f42c1', bg: '#f3ebff', badge: 'brand-badge-TAJALLI' },
            ELQUBA:  { label: 'ElQuba',  colorName: 'Orange Gelap', color: '#c2410c', bg: '#ffedd5', badge: 'brand-badge-ELQUBA' },
            RIHLAH:  { label: 'Rihlah',  colorName: 'Pink', color: '#d63384', bg: '#fce7f3', badge: 'brand-badge-RIHLAH' }
        };

        function detectBrandFromName(name) {
            const u = (name || '').toUpperCase();
            if (/\bEL[\s\-]?QUBA\b/.test(u)) return 'ELQUBA';
            if (/\b(AN[\s\-]?)?NAMIROH\b/.test(u)) return 'NAMIROH';
            if (/\bANTRAV\b/.test(u)) return 'ANTRAV';
            if (/\bTAJALLI\b/.test(u)) return 'TAJALLI';
            if (/\bRIHLAH\b/.test(u)) return 'RIHLAH';
            return null;
        }

        function reloadActiveAllocView(page = 1) {
            if (viewMode === 'grouped') loadGroupCentricAllocations(page);
            else loadAllocations(page);
        }

        function escHtml(s) {
            return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
        }

        // 1. GROUP-CENTRIC VIEW TAB (EMAIL #346)
        function loadGroupCentricAllocations(page = 1) {
            currentPage = page;
            const container = document.getElementById('grouped-allocations-container');
            container.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat data rombongan hotel...</div>';

            const keyword = document.getElementById('filter-search').value.trim();
            const city = document.getElementById('filter-city').value;
            const status = document.getElementById('filter-status').value;
            const source = document.getElementById('filter-source').value;

            let url = `/api/v1/namiroh-hotel/groups-allocations?page=${page}&per_page=${currentDepartureMonth ? 100 : 25}&sort_dir=asc`;
            if (currentDepartureMonth && !currentAllocAlert) url += `&departure_month=${encodeURIComponent(currentDepartureMonth)}`;
            if (currentAllocAlert) url += `&schedule_alert=${encodeURIComponent(currentAllocAlert)}`;
            if (keyword) url += `&search=${encodeURIComponent(keyword)}`;
            if (city) url += `&city=${encodeURIComponent(city)}`;
            if (status) url += `&status=${encodeURIComponent(status)}`;
            if (source) url += `&source_category=${encodeURIComponent(source)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    const paginated = res.data || {};
                    if (paginated.today_wib) serverTodayWib = paginated.today_wib;
                    if (paginated.tomorrow_wib) serverTomorrowWib = paginated.tomorrow_wib;
                    updateAlertCounters('alloc', paginated.alert_counts);
                    const groups = paginated.data || [];
                    const total = paginated.total || 0;
                    const from = paginated.from || 0;
                    const to = paginated.to || 0;
                    const lastPage = paginated.last_page || 1;

                    document.getElementById('group-view-count').innerText = `Menampilkan ${from} - ${to} dari ${total.toLocaleString()} grup keberangkatan`;
                    document.getElementById('pagination-info').innerText = `Halaman ${currentPage} dari ${lastPage} (${total.toLocaleString()} total rombongan)`;

                    if (groups.length === 0) {
                        container.innerHTML = '<div class="alert alert-light text-center py-4 border">Tidak ada data grup keberangkatan yang sesuai filter.</div>';
                        document.getElementById('pagination-links').innerHTML = '';
                        return;
                    }

                    const byDate = {};
                    const dateOrder = [];
                    groups.forEach(g => {
                        const dKey = g.departure_date ? String(g.departure_date).substring(0, 10) : 'Tanpa Tanggal';
                        if (!byDate[dKey]) { byDate[dKey] = []; dateOrder.push(dKey); }
                        byDate[dKey].push(g);
                    });

                    let html = '';
                    dateOrder.forEach(dKey => {
                        const dateGroups = byDate[dKey];
                        let tbodies = '';

                        dateGroups.forEach(g => {
                            const allocs = g.allocations || [];
                            const brandCode = g.office_brand || detectBrandFromName(g.group_name);
                            const bStyle = brandCode ? OFFICE_BRAND_STYLES[brandCode] : null;
                            const isKantor = g.source_category === 'KANTOR' || !!bStyle;
                            const progOrder = g.program_order || 'MADINAH_FIRST';
                            const routeLabel = progOrder === 'MAKKAH_FIRST'
                                ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">🕋 Makkah &rarr; Madinah</span>'
                                : '<span class="badge bg-success-subtle text-success border border-success-subtle">🕌 Madinah &rarr; Makkah</span>';

                            const cellAccent = bStyle
                                ? `border-left: 5px solid ${bStyle.color}; background-color: ${bStyle.bg};`
                                : `border-left: 4px solid #cbd5e1; background-color: #f8fafc;`;
                            const catBadge = bStyle
                                ? `<span class="badge ${bStyle.badge} mb-1">${bStyle.label} (${bStyle.colorName})</span>`
                                : (isKantor ? '<span class="badge bg-primary mb-1">KANTOR</span>' : '<span class="badge brand-badge-AGEN mb-1">AGEN</span>');

                            const safeName = escHtml(g.group_name || g.group_code);
                            const safeNameJs = (g.group_name || g.group_code || '').replace(/'/g, "\'");
                            const dur = g.duration_days ? ` <span class="badge bg-dark">${escHtml(g.duration_days)}</span>` : '';
                            const fRoute = g.flight_route ? `<div class="small text-muted mt-1"><i class="fa-solid fa-plane me-1"></i>${escHtml(g.flight_route)}</div>` : '';
                            const guideTxt = g.guide_name ? `<div class="small text-muted"><i class="fa-solid fa-user-tie me-1"></i>${escHtml(g.guide_name)}</div>` : '';
                            const notesTxt = g.notes ? `<div class="small text-danger fst-italic mt-1">${escHtml(g.notes)}</div>` : '';

                            const rowCount = Math.max(1, allocs.length);
                            const mergedGroupTd = `
                                <td rowspan="${rowCount}" class="group-merged-cell p-2" style="${cellAccent}">
                                    <div class="d-flex justify-content-between align-items-start gap-1">
                                        <div>${catBadge}</div>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-outline-primary btn-action" title="Edit Grup &amp; Hotel" onclick="openEditGroupModal(${g.id})"><i class="fa-solid fa-pen-to-square"></i></button>
                                            <button class="btn btn-outline-danger btn-action" title="Hapus Grup" onclick="deleteGroupWithReason(${g.id}, '${safeNameJs}')"><i class="fa-solid fa-trash"></i></button>
                                        </div>
                                    </div>
                                    <div class="fw-bold text-dark fs-6 mt-1">${safeName}</div>
                                    <div class="mt-1"><span class="badge bg-secondary">${g.total_pax || 0} PAX</span>${dur}</div>
                                    <div class="mt-1">${routeLabel}</div>
                                    ${fRoute}${guideTxt}${notesTxt}
                                </td>
                            `;

                            if (allocs.length > 0) {
                                let rowsHtml = '';
                                allocs.forEach((a, idx) => {
                                    const dateRangeLabel = formatDateRangeID(a.check_in, a.check_out);
                                    const cityBadge = a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah';
                                    const supName = a.supplier ? escHtml(a.supplier.name) : '-';
                                    const voucherText = a.voucher_number ? `<b>${escHtml(a.voucher_number)}</b>` : '-';
                                    const statusClass = getStatusBadgeClass(a.reservation_hotel_status);
                                    const stepTag = `<small class="text-muted d-block">#${idx + 1}</small>`;

                                    const alertMeta = getScheduleAlertMeta(a.check_in, a.check_out, a.reservation_hotel_status);
                                    rowsHtml += `
                                        <tr id="row-alloc-${a.id}" class="${alertMeta.rowClass}">
                                            ${idx === 0 ? mergedGroupTd : ''}
                                            <td class="text-center" style="width: 8%;"><span class="badge ${cityBadge}">${a.city}</span>${stepTag}</td>
                                            <td class="fw-bold" style="width: 16%;">${escHtml(a.hotel_name_raw)}</td>
                                            <td style="width: 13%;"><span class="badge bg-light text-dark border">${supName}</span></td>
                                            <td style="width: 13%;"><small class="fw-semibold">${dateRangeLabel} <span class="text-primary">(${a.total_nights}N)</span></small>${alertMeta.badgesHtml}</td>
                                            <td style="width: 13%;"><small class="fw-semibold">${escHtml(a.room_summary_text || '-')}</small></td>
                                            <td style="width: 9%;"><small class="text-muted">${voucherText}</small></td>
                                            <td style="width: 7%;">
                                                <select class="form-select inline-select" onchange="inlineUpdateMeals(${a.id}, this.value)">
                                                    <option value="FB" ${a.meals_plan === 'FB' ? 'selected' : ''}>FB</option>
                                                    <option value="BB" ${a.meals_plan === 'BB' ? 'selected' : ''}>BB</option>
                                                    <option value="RO" ${a.meals_plan === 'RO' ? 'selected' : ''}>RO</option>
                                                </select>
                                            </td>
                                            <td style="width: 11%;">
                                                <select class="form-select inline-select ${statusClass}" onchange="inlineUpdateStatusWithColor(this, ${a.id})">
                                                    <option value="CONFIRMED" ${a.reservation_hotel_status === 'CONFIRMED' ? 'selected' : ''}>CONFIRMED</option>
                                                    <option value="CHECKED_IN" ${a.reservation_hotel_status === 'CHECKED_IN' ? 'selected' : ''}>CHECK IN</option>
                                                    <option value="CHECKED_OUT" ${a.reservation_hotel_status === 'CHECKED_OUT' ? 'selected' : ''}>CHECK OUT</option>
                                                    <option value="AMEND" ${a.reservation_hotel_status === 'AMEND' ? 'selected' : ''}>AMEND</option>
                                                    <option value="PENDING" ${a.reservation_hotel_status === 'PENDING' ? 'selected' : ''}>PENDING</option>
                                                    <option value="CANCELLED" ${a.reservation_hotel_status === 'CANCELLED' ? 'selected' : ''}>CANCELLED</option>
                                                </select>
                                            </td>
                                            <td style="width: 5%;" class="text-center">
                                                <button class="btn btn-outline-danger btn-action" title="Hapus Hotel" onclick="deleteAllocationWithReason(${a.id})"><i class="fa-solid fa-xmark"></i></button>
                                            </td>
                                        </tr>
                                    `;
                                });
                                tbodies += `<tbody class="group-block">${rowsHtml}</tbody>`;
                            } else {
                                tbodies += `<tbody class="group-block"><tr>${mergedGroupTd}<td colspan="9" class="text-center text-muted small py-3">Belum ada alokasi hotel untuk grup ini.</td></tr></tbody>`;
                            }
                        });

                        const depDisplay = dKey === 'Tanpa Tanggal' ? dKey : formatShortDateID(dKey);
                        html += `
                            <div class="date-section-box">
                                <div class="date-section-header">
                                    <span><i class="fa-regular fa-calendar-days me-2 text-warning"></i>Tanggal Keberangkatan: ${escHtml(depDisplay)}</span>
                                    <span class="badge bg-warning text-dark">${dateGroups.length} Grup Keberangkatan</span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle dep-group-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Grup Keberangkatan (Makkah &amp; Madinah)</th>
                                                <th class="text-center">Kota</th>
                                                <th>Hotel</th>
                                                <th>Syarikah</th>
                                                <th>Check In - Out</th>
                                                <th>Kamar</th>
                                                <th>No. Res</th>
                                                <th>Meals</th>
                                                <th>Status</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        ${tbodies}
                                    </table>
                                </div>
                            </div>
                        `;
                    });

                    container.innerHTML = html;
                    renderPaginationLinks(currentPage, lastPage);
                });
        }

        function loadAllocations(page = 1) {
            currentPage = page;
            const tbody = document.getElementById('alloc-flat-table-body');
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat tabel datar...</td></tr>';
            const keyword = document.getElementById('filter-search').value.trim();
            const city = document.getElementById('filter-city').value;
            const status = document.getElementById('filter-status').value;
            const source = document.getElementById('filter-source').value;

            let url = `/api/v1/namiroh-hotel/allocations?operational_only=1&page=${page}&per_page=${currentDepartureMonth ? 100 : 25}&sort_dir=asc`;
            if (currentDepartureMonth && !currentAllocAlert) url += `&departure_month=${encodeURIComponent(currentDepartureMonth)}`;
            if (currentAllocAlert) url += `&schedule_alert=${encodeURIComponent(currentAllocAlert)}`;
            if (keyword) url += `&search=${encodeURIComponent(keyword)}`;
            if (city) url += `&city=${encodeURIComponent(city)}`;
            if (status) url += `&reservation_hotel_status=${encodeURIComponent(status)}`;
            if (source) url += `&source_category=${encodeURIComponent(source)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    const p = res.data || {};
                    const items = p.data || [];
                    document.getElementById('group-view-count').innerText = `Menampilkan ${p.from || 0} - ${p.to || 0} dari ${(p.total || 0).toLocaleString()} alokasi hotel`;
                    if (items.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada data alokasi.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = items.map(a => {
                        const g = a.group || {};
                        const bCode = g.office_brand || detectBrandFromName(g.group_name);
                        const bStyle = bCode ? OFFICE_BRAND_STYLES[bCode] : null;
                        const badge = bStyle ? `<span class="badge ${bStyle.badge} me-1">${bStyle.label}</span>` : '<span class="badge brand-badge-AGEN me-1">AGEN</span>';
                        const alertMeta = getScheduleAlertMeta(a.check_in, a.check_out, a.reservation_hotel_status);
                        return `<tr id="row-alloc-${a.id}" class="${alertMeta.rowClass}">
                            <td>${badge}<b>${escHtml(g.group_name || '-')}</b><br><small class="text-muted">Keb: ${formatShortDateID(g.departure_date)}</small></td>
                            <td><span class="badge ${a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah'}">${a.city}</span></td>
                            <td class="fw-bold">${escHtml(a.hotel_name_raw)}</td>
                            <td><small class="fw-semibold">${formatDateRangeID(a.check_in, a.check_out)}</small>${alertMeta.badgesHtml}</td>
                            <td class="text-center">${a.total_nights}N</td>
                            <td><small>${escHtml(a.room_summary_text || '-')}</small></td>
                            <td><small>${a.supplier ? escHtml(a.supplier.name) : '-'}<br>${a.voucher_number ? 'No: '+escHtml(a.voucher_number) : ''}</small></td>
                            <td><select class="form-select inline-select ${getStatusBadgeClass(a.reservation_hotel_status)}" onchange="inlineUpdateStatusWithColor(this, ${a.id})">
                                <option value="CONFIRMED" ${a.reservation_hotel_status==='CONFIRMED'?'selected':''}>CONFIRMED</option>
                                <option value="CHECKED_IN" ${a.reservation_hotel_status==='CHECKED_IN'?'selected':''}>CHECK IN</option>
                                <option value="CHECKED_OUT" ${a.reservation_hotel_status==='CHECKED_OUT'?'selected':''}>CHECK OUT</option>
                                <option value="AMEND" ${a.reservation_hotel_status==='AMEND'?'selected':''}>AMEND</option>
                                <option value="PENDING" ${a.reservation_hotel_status==='PENDING'?'selected':''}>PENDING</option>
                                <option value="CANCELLED" ${a.reservation_hotel_status==='CANCELLED'?'selected':''}>CANCELLED</option>
                            </select></td>
                            <td class="text-center text-nowrap">
                                <button class="btn btn-outline-primary btn-action me-1" title="Edit Grup" onclick="openEditGroupModal(${g.id})"><i class="fa-solid fa-pen-to-square"></i></button>
                                <button class="btn btn-outline-danger btn-action" title="Hapus Hotel" onclick="deleteAllocationWithReason(${a.id})"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>`;
                    }).join('');
                    renderPaginationLinks(currentPage, p.last_page || 1);
                });
        }

        function deleteAllGroupsWithConfirm() {
            Swal.fire({
                title: 'Hapus SEMUA Grup Keberangkatan?',
                html: `<div class="text-start small">
                    <p class="text-danger fw-bold mb-2">Perhatian! Tindakan ini akan menghapus seluruh grup keberangkatan &amp; alokasi hotel operasional (untuk kebutuhan reset testing). Data pembayaran kas vendor di Tab Keuangan tetap aman.</p>
                    <label class="form-label fw-bold mb-1">1. Ketik <code>HAPUS SEMUA</code> untuk konfirmasi:</label>
                    <input type="text" id="swal-del-all-confirm" class="form-control form-control-sm mb-2" placeholder="HAPUS SEMUA">
                    <label class="form-label fw-bold mb-1">2. Alasan penghapusan (wajib min. 3 karakter):</label>
                    <textarea id="swal-del-all-reason" class="form-control form-control-sm" rows="2" placeholder="Contoh: Reset data testing sebelum re-import"></textarea>
                </div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya, Hapus Semua Grup',
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    const confirmText = (document.getElementById('swal-del-all-confirm').value || '').trim().toUpperCase();
                    const reason = (document.getElementById('swal-del-all-reason').value || '').trim();
                    if (confirmText !== 'HAPUS SEMUA') {
                        Swal.showValidationMessage('Ketik persis: HAPUS SEMUA');
                        return false;
                    }
                    if (reason.length < 3) {
                        Swal.showValidationMessage('Alasan penghapusan wajib minimal 3 karakter!');
                        return false;
                    }
                    return { confirm_text: confirmText, reason: reason };
                }
            }).then(result => {
                if (!result.isConfirmed) return;
                fetch('/api/v1/namiroh-hotel/groups-all', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(result.value)
                }).then(r => r.json()).then(res => {
                    if (res.status) {
                        Swal.fire('Berhasil!', res.message || 'Semua grup berhasil dihapus.', 'success');
                        currentDepartureMonth = '';
                        loadDepartureMonths(true);
                        loadOverallStats();
                        generateReport();
                    } else {
                        Swal.fire('Gagal', res.message || 'Tidak dapat menghapus data.', 'error');
                    }
                }).catch(err => Swal.fire('Error', err.message, 'error'));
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
                            loadDepartureMonths(false);
                            loadGroupCentricAllocations(currentPage);
                            if (beliHotelInitialized) { loadBeliHotelMonths(false); loadBeliHotelAllocations(bhCurrentPage); }
                            loadOverallStats();
                            generateReport();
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
                            const bhRow = document.getElementById(`row-bh-alloc-${id}`);
                            if (bhRow) bhRow.remove();
                            loadOverallStats();
                            generateReport();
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
        function loadSuppliersAndTabs(selectSupplierId = null, targetSelectId = null) {
            return fetch('/api/v1/namiroh-hotel/finance/suppliers', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    allSuppliersList = res.data || [];
                    const lblCnt = document.getElementById('lbl-vendor-count');
                    if (lblCnt) lblCnt.innerText = allSuppliersList.length;
                    const statSup = document.getElementById('stat-suppliers');
                    if (statSup) statSup.innerText = allSuppliersList.length.toLocaleString();

                    const selectEl = document.getElementById('select-vendor-dropdown');
                    const modalPaySelect = document.getElementById('pay-supplier-id');
                    const citySupSelects = document.querySelectorAll('.supplier-select-opt');
                    const pillsBox = document.getElementById('vendor-pills-container');
                    const csFilterSup = document.getElementById('cs-filter-supplier');
                    const csModalSup = document.getElementById('cs-supplier-id');

                    const prevSelectVal = selectEl ? selectEl.value : '';
                    const prevPayVal = modalPaySelect ? modalPaySelect.value : '';
                    const prevCsFilterVal = csFilterSup ? csFilterSup.value : '';
                    const prevCsModalVal = csModalSup ? csModalSup.value : '';
                    const prevCityVals = Array.from(citySupSelects).map(s => s.value);

                    let selectHtml = '<option value="">-- Tampilkan Semua Vendor Muassasah --</option>';
                    let modalHtml = '<option value="">-- Pilih Vendor Muassasah --</option>';
                    let pillsHtml = `<button class="vendor-pill ${!currentVendorId ? 'active' : ''}" id="pill-all" onclick="selectVendorById('')">Semua Vendor</button>`;

                    allSuppliersList.forEach((s) => {
                        const safeName = escHtml(s.name);
                        selectHtml += `<option value="${s.id}">${safeName}</option>`;
                        modalHtml += `<option value="${s.id}">${safeName}</option>`;
                        pillsHtml += `<button class="vendor-pill ${String(currentVendorId) === String(s.id) ? 'active' : ''}" id="pill-${s.id}" onclick="selectVendorById(${s.id})">${safeName}</button>`;
                    });

                    if (selectEl) { selectEl.innerHTML = selectHtml; selectEl.value = prevSelectVal; }
                    if (modalPaySelect) { modalPaySelect.innerHTML = modalHtml; modalPaySelect.value = prevPayVal; }
                    citySupSelects.forEach((sel, idx) => { sel.innerHTML = modalHtml; sel.value = prevCityVals[idx] || ''; });
                    if (pillsBox) pillsBox.innerHTML = pillsHtml;

                    if (csFilterSup) {
                        csFilterSup.innerHTML = '<option value="">-- Semua Syarikah --</option>' + allSuppliersList.map(s => `<option value="${s.id}">${escHtml(s.name)}</option>`).join('');
                        csFilterSup.value = prevCsFilterVal;
                    }
                    if (csModalSup) {
                        csModalSup.innerHTML = '<option value="">-- Pilih Syarikah --</option>' + allSuppliersList.map(s => `<option value="${s.id}">${escHtml(s.name)}</option>`).join('');
                        csModalSup.value = prevCsModalVal;
                    }

                    if (selectSupplierId && targetSelectId) {
                        const targetEl = document.getElementById(targetSelectId);
                        if (targetEl) {
                            targetEl.value = String(selectSupplierId);
                            if (targetSelectId === 'select-vendor-dropdown') {
                                selectVendorById(selectSupplierId);
                            }
                        }
                    }
                });
        }

        // MODAL TAMBAH SYARIKAH BARU (EMAIL #367)
        function openAddSupplierModal(targetSelectId = '') {
            const form = document.getElementById('formAddSupplier');
            if (form) form.reset();
            document.getElementById('add-sup-target-select').value = targetSelectId || '';
            const modalEl = document.getElementById('modalAddSupplier');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            setTimeout(() => {
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) backdrops[backdrops.length - 1].style.zIndex = '1080';
                const nameInp = document.getElementById('add-sup-name');
                if (nameInp) nameInp.focus();
            }, 150);
        }

        document.getElementById('formAddSupplier').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-save-new-supplier');
            const nameVal = document.getElementById('add-sup-name').value.trim();
            const targetSelectId = document.getElementById('add-sup-target-select').value;
            if (nameVal.length < 2) {
                Swal.fire('Perhatian', 'Nama syarikah minimal 2 karakter.', 'warning');
                return;
            }
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';

            fetch('/api/v1/namiroh-hotel/finance/suppliers', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    name: nameVal,
                    contact_person: document.getElementById('add-sup-contact').value.trim() || null,
                    phone: document.getElementById('add-sup-phone').value.trim() || null,
                    bank_account_sar: document.getElementById('add-sup-bank').value.trim() || null,
                    notes: document.getElementById('add-sup-notes').value.trim() || null,
                })
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Simpan Syarikah';
                if (res.status && res.data) {
                    const newSup = res.data;
                    bootstrap.Modal.getInstance(document.getElementById('modalAddSupplier')).hide();
                    loadSuppliersAndTabs(newSup.id, targetSelectId).then(() => loadVendorRecap());
                    Swal.fire({ icon: 'success', title: 'Syarikah Ditambahkan!', text: `"${newSup.name}" siap dipilih di semua form.`, timer: 2000, showConfirmButton: false });
                } else if (res.errors && res.errors.existing_supplier) {
                    const ex = res.errors.existing_supplier;
                    Swal.fire({
                        icon: 'info',
                        title: 'Syarikah Sudah Ada',
                        text: `"${ex.name}" sudah terdaftar. Pilih syarikah ini sekarang?`,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Pilih',
                        cancelButtonText: 'Tutup'
                    }).then(r2 => {
                        if (r2.isConfirmed) {
                            bootstrap.Modal.getInstance(document.getElementById('modalAddSupplier')).hide();
                            loadSuppliersAndTabs(ex.id, targetSelectId);
                        }
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menambah syarikah.', 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Simpan Syarikah';
                Swal.fire('Error', err.message, 'error');
            });
        });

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
                            const cIn = formatShortDateID(a.check_in);
                            const cOut = formatShortDateID(a.check_out);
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
                                payBadge = '<span class="badge bg-secondary-subtle text-secondary border px-2 py-1"><i class="fa-regular fa-circle-question me-1"></i>BELUM ADA HARGA</span>';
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
                                    <td><b>${formatShortDateID(p.payment_date)}</b></td>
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
            openAddGroupModal(currentVendorId || '');
        }

        function openAddPaymentModal() {
            if (currentVendorId) {
                document.getElementById('pay-supplier-id').value = currentVendorId;
            }
            const payDateEl = document.getElementById('pay-date');
            if (payDateEl) payDateEl.value = getWibDateStr(0);
            document.getElementById('payment-items-tbody').innerHTML = '';
            document.getElementById('pay-amount-sar').value = '';
            payPendingFiles = [];
            renderPayModalProofList();
            new bootstrap.Modal(document.getElementById('modalAddPayment')).show();
        }

        async function onPayModalFileSelected(input) {
            if (!input.files || input.files.length === 0) return;
            const files = Array.from(input.files);
            input.value = '';
            for (const rawFile of files) {
                if (payPendingFiles.length >= 20) break;
                const file = await compressReceiptImageIfNeeded(rawFile);
                const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
                const entry = { file, isPdf, previewUrl: null };
                payPendingFiles.push(entry);
                if (!isPdf) {
                    const reader = new FileReader();
                    reader.onload = ev => { entry.previewUrl = ev.target.result; renderPayModalProofList(); };
                    reader.readAsDataURL(file);
                }
            }
            renderPayModalProofList();
        }

        function removePayModalProof(idx) {
            payPendingFiles.splice(idx, 1);
            renderPayModalProofList();
        }

        function renderPayModalProofList() {
            const box = document.getElementById('pay-proof-preview-list');
            const badge = document.getElementById('pay-proof-count-badge');
            if (badge) badge.innerText = `${payPendingFiles.length} File`;
            if (!box) return;
            box.innerHTML = payPendingFiles.map((entry, idx) => {
                const thumb = entry.isPdf
                    ? `<div class="d-flex align-items-center justify-content-center bg-white border rounded" style="height:40px;width:40px;"><i class="fa-solid fa-file-pdf text-danger"></i></div>`
                    : (entry.previewUrl ? `<img src="${entry.previewUrl}" style="height:40px;width:40px;object-fit:cover;border-radius:4px;border:1px solid #198754;">` : `<div class="d-flex align-items-center justify-content-center bg-white border rounded" style="height:40px;width:40px;"><i class="fa-regular fa-image text-success"></i></div>`);
                return `<div class="d-flex align-items-center gap-2 bg-success-subtle border border-success-subtle rounded p-1 pe-2" style="max-width:220px;">${thumb}<div class="overflow-hidden" style="min-width:0;"><div class="small fw-semibold text-truncate">${escHtml(entry.file.name)}</div><div class="text-success" style="font-size:0.7rem;">#${idx + 1} • ${Math.max(1, Math.round(entry.file.size / 1024))} KB</div></div><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1" onclick="removePayModalProof(${idx})"><i class="fa-solid fa-xmark"></i></button></div>`;
            }).join('');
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
                    loadCashSaudiReport(1);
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

            const visualBox = document.getElementById('report-visual-summary');
            if (visualBox) visualBox.innerHTML = '';

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json()).then(res => {
                    if (res.status && res.data) {
                        box.innerText = res.data.report;
                        const meta = res.data.groups_meta || [];
                        if (visualBox && meta.length > 0) {
                            const cards = meta.map(m => {
                                const b = m.brand_meta;
                                const accent = b ? `border-left: 5px solid ${b.color}; background: ${b.bg};` : 'border-left: 4px solid #cbd5e1; background: #f8fafc;';
                                const bBadge = b
                                    ? `<span class="badge me-1" style="background:${b.color};color:#fff;">${escHtml(b.label)} - ${escHtml(b.color_name)}</span>`
                                    : '<span class="badge brand-badge-AGEN me-1">AGEN</span>';
                                const hotels = (m.allocations || []).map(a => `<span class="badge ${a.city==='MADINAH'?'badge-madinah':'badge-makkah'} me-1">${a.city}</span><b>${escHtml(a.hotel)}</b> <small class="text-muted">(${escHtml(a.rooms)})</small>`).join(' &bull; ');
                                return `<div class="p-2 rounded mb-1 small" style="${accent}">${bBadge}<b>${escHtml(m.group_name)}</b> ${m.duration_days ? '('+escHtml(m.duration_days)+')' : ''} &mdash; <span class="badge bg-dark">${m.total_pax||0} PAX</span><div class="mt-1">${hotels}</div></div>`;
                            }).join('');
                            visualBox.innerHTML = `<div class="small fw-bold text-muted mb-1">Ringkasan Check-In (${res.data.total_groups || meta.length} Grup / ${res.data.total_allocations || 0} Alokasi Hotel — Bebas Duplikat):</div>${cards}`;
                        }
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
            let html = `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="reloadActiveAllocView(${current - 1})">Prev</button></li>`;
            let start = Math.max(1, current - 2);
            let end = Math.min(totalPages, current + 2);
            for (let i = start; i <= end; i++) {
                html += `<li class="page-item ${i === current ? 'active' : ''}"><button class="page-link" onclick="reloadActiveAllocView(${i})">${i}</button></li>`;
            }
            html += `<li class="page-item ${current === totalPages ? 'disabled' : ''}"><button class="page-link" onclick="reloadActiveAllocView(${current + 1})">Next</button></li>`;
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

                        const proofs = getPaymentProofItems(p);
                        let proofsHtml = '';
                        if (proofs.length > 0) {
                            proofsHtml = `
                                <div class="mt-3">
                                    <h6 class="fw-bold text-dark"><i class="fa-solid fa-paperclip me-1"></i> Bukti Kwitansi (${proofs.length} File)</h6>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        ${proofs.map((pf, idx) => `
                                            <button type="button" class="btn btn-outline-success btn-sm" onclick="openPaymentReceiptGallery(${p.id}, ${idx})">
                                                <i class="fa-solid ${pf.is_pdf ? 'fa-file-pdf text-danger' : 'fa-image'} me-1"></i> Kwitansi #${idx + 1}
                                            </button>
                                        `).join('')}
                                    </div>
                                </div>
                            `;
                        }

                        modalBody.innerHTML = `
                            <div class="p-3 bg-light rounded">
                                <div><b>Vendor Muassasah:</b> <span class="text-primary fw-bold">${sup}</span></div>
                                ${p.note_date ? `<div><b>Tanggal Note:</b> ${formatShortDateID(p.note_date)}</div>` : ''}
                                <div><b>Tanggal Dibayarkan:</b> ${formatShortDateID(p.payment_date)}</div>
                                <div><b>Metode:</b> <span class="badge ${p.payment_method === 'CASH_SAUDI' ? 'bg-success' : 'bg-primary'}">${p.payment_method}</span></div>
                                <div><b>Nominal SAR:</b> <span class="fs-5 fw-bold text-success">${Number(p.amount_sar).toLocaleString(undefined, {minimumFractionDigits: 2})} SAR</span></div>
                                <div><b>No. Referensi:</b> ${p.payment_reference || '-'}</div>
                                <div><b>Terkait Rombongan:</b> ${grp}</div>
                                <div><b>Catatan:</b> ${p.remarks || '-'}</div>
                            </div>
                            ${proofsHtml}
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

            const fd = new FormData();
            fd.append('supplier_id', form.supplier_id.value);
            fd.append('payment_date', form.payment_date.value);
            fd.append('payment_method', form.payment_method.value);
            fd.append('amount_sar', form.amount_sar.value);
            fd.append('payment_reference', form.payment_reference.value || '');
            fd.append('remarks', form.remarks.value || '');
            if (items.length > 0) {
                fd.append('items', JSON.stringify(items));
            }
            (payPendingFiles || []).forEach(entry => {
                if (entry && entry.file) fd.append('proof_files[]', entry.file);
            });

            fetch('/api/v1/namiroh-hotel/finance/payments', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: fd
            })
            .then(r => r.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Simpan Pembayaran';

                if (res.status) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Pembayaran kas berhasil dicatat.', timer: 2000, showConfirmButton: false });
                    bootstrap.Modal.getInstance(document.getElementById('modalAddPayment')).hide();
                    form.reset();
                    payPendingFiles = [];
                    renderPayModalProofList();
                    loadVendorRecap();
                    loadCashSaudiReport(1);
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

        // MODAL TAMBAH GRUP KEBERANGKATAN HELPERS & SUBMIT (EMAIL #346)
        function openAddGroupModal(defaultSupplierId = '') {
            const form = document.getElementById('formAddGroup');
            form.reset();
            document.getElementById('chk-enable-madinah').checked = true;
            document.getElementById('chk-enable-makkah').checked = true;
            toggleCityPane('madinah');
            toggleCityPane('makkah');
            setProgramOrder('MADINAH_FIRST');
            onGroupNameInput('');
            if (defaultSupplierId) {
                const ms = document.getElementById('madinah-supplier-id');
                const ks = document.getElementById('makkah-supplier-id');
                if (ms) ms.value = defaultSupplierId;
                if (ks) ks.value = defaultSupplierId;
            }
            new bootstrap.Modal(document.getElementById('modalAddGroup')).show();
        }

        function onGroupNameInput(val) {
            const brand = detectBrandFromName(val);
            const preview = document.getElementById('grp-brand-preview');
            const catSel = document.getElementById('grp-source-cat');
            if (brand && OFFICE_BRAND_STYLES[brand]) {
                const st = OFFICE_BRAND_STYLES[brand];
                preview.className = 'badge ' + st.badge;
                preview.innerText = `Kantor: ${st.label} (${st.colorName})`;
                if (catSel) catSel.value = 'KANTOR';
            } else {
                preview.className = 'badge brand-badge-AGEN';
                preview.innerText = 'Agen (Netral)';
            }
        }

        function setProgramOrder(order) {
            document.getElementById('grp-program-order').value = order;
            const optMad = document.getElementById('opt-madinah-first');
            const optMak = document.getElementById('opt-makkah-first');
            const tabsUl = document.getElementById('hotelCityTabs');
            const navMad = document.getElementById('nav-item-madinah');
            const navMak = document.getElementById('nav-item-makkah');
            const bMad = document.getElementById('order-badge-madinah');
            const bMak = document.getElementById('order-badge-makkah');

            if (order === 'MAKKAH_FIRST') {
                optMak.classList.add('active'); optMad.classList.remove('active');
                tabsUl.insertBefore(navMak, navMad);
                bMak.className = 'badge bg-primary me-1'; bMak.innerText = '#1 PERTAMA';
                bMad.className = 'badge bg-secondary me-1'; bMad.innerText = '#2 KEDUA';
                new bootstrap.Tab(document.getElementById('btn-tab-makkah')).show();
            } else {
                optMad.classList.add('active'); optMak.classList.remove('active');
                tabsUl.insertBefore(navMad, navMak);
                bMad.className = 'badge bg-success me-1'; bMad.innerText = '#1 PERTAMA';
                bMak.className = 'badge bg-secondary me-1'; bMak.innerText = '#2 KEDUA';
                new bootstrap.Tab(document.getElementById('btn-tab-madinah')).show();
            }
        }

        function toggleCityPane(cityKey) {
            const enabled = document.getElementById(`chk-enable-${cityKey}`).checked;
            const box = document.getElementById(`fields-${cityKey}`);
            box.style.opacity = enabled ? '1' : '0.45';
            box.querySelectorAll('input, select').forEach(el => { el.disabled = !enabled; });
        }

        function calcCityNights(cityKey) {
            const inVal = document.getElementById(`${cityKey}-in`).value;
            const outVal = document.getElementById(`${cityKey}-out`).value;
            if (inVal && outVal) {
                const diff = (new Date(outVal) - new Date(inVal)) / 86400000;
                document.getElementById(`${cityKey}-nights`).value = Math.max(0, Math.round(diff));
            }
        }

        function collectCityAllocation(cityKey, cityCode) {
            if (!document.getElementById(`chk-enable-${cityKey}`).checked) return null;
            const hotel = document.getElementById(`${cityKey}-hotel`).value.trim();
            const cin = document.getElementById(`${cityKey}-in`).value;
            const cout = document.getElementById(`${cityKey}-out`).value;
            if (!hotel || !cin || !cout) {
                throw new Error(`Lengkapi Nama Hotel, Check-In, dan Check-Out untuk Hotel ${cityCode}! (Atau matikan switch jika belum dibooking)`);
            }
            const rooms = [];
            const q = parseInt(document.getElementById(`${cityKey}-quad`).value) || 0;
            const t = parseInt(document.getElementById(`${cityKey}-triple`).value) || 0;
            const d = parseInt(document.getElementById(`${cityKey}-double`).value) || 0;
            const qn = parseInt(document.getElementById(`${cityKey}-quint`).value) || 0;
            if (q > 0) rooms.push({ room_type: 'QUAD', quantity: q });
            if (t > 0) rooms.push({ room_type: 'TRIPLE', quantity: t });
            if (d > 0) rooms.push({ room_type: 'DOUBLE', quantity: d });
            if (qn > 0) rooms.push({ room_type: 'QUINT', quantity: qn });

            const supVal = document.getElementById(`${cityKey}-supplier-id`).value;
            return {
                city: cityCode,
                hotel_name_raw: hotel,
                supplier_id: supVal ? parseInt(supVal) : null,
                check_in: cin,
                check_out: cout,
                total_nights: parseInt(document.getElementById(`${cityKey}-nights`).value) || 0,
                meals_plan: document.getElementById(`${cityKey}-meals`).value,
                reservation_hotel_status: document.getElementById(`${cityKey}-status`).value,
                voucher_number: document.getElementById(`${cityKey}-voucher`).value.trim() || null,
                rooms: rooms
            };
        }

        document.getElementById('formAddGroup').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const btn = document.getElementById('btn-save-group');
            const order = document.getElementById('grp-program-order').value || 'MADINAH_FIRST';

            let allocations = [];
            try {
                const mad = collectCityAllocation('madinah', 'MADINAH');
                const mak = collectCityAllocation('makkah', 'MAKKAH');
                if (order === 'MAKKAH_FIRST') {
                    if (mak) allocations.push(mak);
                    if (mad) allocations.push(mad);
                } else {
                    if (mad) allocations.push(mad);
                    if (mak) allocations.push(mak);
                }
                if (allocations.length === 0) {
                    throw new Error('Aktifkan minimal 1 hotel (Madinah atau Makkah)!');
                }
            } catch (valErr) {
                Swal.fire('Data Belum Lengkap', valErr.message, 'warning');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';

            const payload = {
                group_name: form.group_name.value.trim(),
                source_category: form.source_category.value,
                departure_date: form.departure_date.value,
                total_pax: parseInt(form.total_pax.value) || 0,
                duration_days: form.duration_days.value.trim() || null,
                flight_route: form.flight_route.value.trim() || null,
                program_order: order,
                guide_name: form.guide_name.value.trim() || null,
                allocations: allocations
            };

            fetch('/api/v1/namiroh-hotel/groups-with-allocations', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Simpan Grup Keberangkatan';
                if (res.status) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Grup keberangkatan beserta rincian hotel berhasil disimpan.', timer: 2000, showConfirmButton: false });
                    bootstrap.Modal.getInstance(document.getElementById('modalAddGroup')).hide();
                    loadDepartureMonths(false);
                    reloadActiveAllocView(1);
                    if (beliHotelInitialized) { loadBeliHotelMonths(false); loadBeliHotelAllocations(1); }
                    loadVendorAllocations10Col();
                    loadOverallStats();
                    generateReport();
                } else {
                    Swal.fire('Gagal Menyimpan', res.message || 'Periksa kembali data Anda.', 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Simpan Grup Keberangkatan';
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

            fetch('/api/v1/namiroh-hotel/groups?source_category=BELI_HOTEL&per_page=1', { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(d => {
                    const b = document.getElementById('nav-badge-beli-hotel');
                    if (b) b.innerText = (d.data?.total || 0).toLocaleString();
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
                    const successMsg = `Berhasil mengimpor: <b>${d.total_groups || 0} Grup Keberangkatan</b>, <b>${d.total_beli_hotel || 0} Beli Hotel</b>, <b>${d.total_allocations || 0} Alokasi Hotel</b>, dan <b>${d.total_rooms || 0} Unit Kamar</b>.`;
                    resDiv.innerHTML = `<div class="alert alert-success py-2">${successMsg}</div>`;
                    Swal.fire({ icon: 'success', title: 'Import Sukses!', html: successMsg });
                    loadOverallStats();
                    loadDepartureMonths(false);
                    loadGroupCentricAllocations(1);
                    if (beliHotelInitialized) { loadBeliHotelMonths(false); loadBeliHotelAllocations(1); }
                    loadVendorAllocations10Col();
                    generateReport();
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

        // =========================================================================
        // 5. REPORT PEMBAYARAN CASH SAUDI (EMAIL #348)
        // =========================================================================
        function onCashSaudiSearchInput() {
            clearTimeout(csSearchTimeout);
            csSearchTimeout = setTimeout(() => loadCashSaudiReport(1), 300);
        }

        function resetCashSaudiFilter() {
            ['cs-filter-search', 'cs-filter-supplier', 'cs-filter-date-from', 'cs-filter-date-to', 'cs-filter-receipt'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            loadCashSaudiReport(1);
        }

        function loadCashSaudiReport(page = 1) {
            csCurrentPage = page;
            const tbody = document.getElementById('cash-saudi-tbody');
            const tfoot = document.getElementById('cash-saudi-tfoot');
            if (!tbody) return;
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat report pembayaran Cash Saudi...</td></tr>';

            const search = (document.getElementById('cs-filter-search')?.value || '').trim();
            const supId = document.getElementById('cs-filter-supplier')?.value || '';
            const dFrom = document.getElementById('cs-filter-date-from')?.value || '';
            const dTo = document.getElementById('cs-filter-date-to')?.value || '';
            const recSt = document.getElementById('cs-filter-receipt')?.value || '';

            let url = `/api/v1/namiroh-hotel/finance/cash-saudi-report?page=${page}&per_page=25`;
            if (search) url += `&search=${encodeURIComponent(search)}`;
            if (supId) url += `&supplier_id=${encodeURIComponent(supId)}`;
            if (dFrom) url += `&date_from=${encodeURIComponent(dFrom)}`;
            if (dTo) url += `&date_to=${encodeURIComponent(dTo)}`;
            if (recSt) url += `&receipt_status=${encodeURIComponent(recSt)}`;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(res => renderCashSaudiTable(res))
                .catch(err => {
                    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-danger">Error: ${escHtml(err.message)}</td></tr>`;
                });
        }

        function getPaymentProofItems(p) {
            if (!p) return [];
            if (Array.isArray(p.proof_urls) && p.proof_urls.length > 0) {
                return p.proof_urls.map((it, idx) => ({
                    path: it.path || '',
                    url: it.url || '',
                    filename: it.filename || `Kwitansi ${idx + 1}`,
                    is_pdf: !!it.is_pdf || /\.pdf$/i.test(it.url || ''),
                })).filter(it => it.url);
            }
            if (p.proof_url) {
                return [{
                    path: p.proof_file || '',
                    url: p.proof_url,
                    filename: (p.proof_file || p.proof_url).split('/').pop() || 'Kwitansi 1',
                    is_pdf: /\.pdf$/i.test(p.proof_url),
                }];
            }
            return [];
        }

        function renderCashSaudiRow(p, rowNo) {
            const amt = parseFloat(p.amount_sar) || 0;
            const supName = p.supplier ? escHtml(p.supplier.name) : `Vendor #${p.supplier_id}`;
            const noteDt = p.note_date ? formatShortDateID(p.note_date) : '<span class="text-muted">-</span>';
            const payDt = formatShortDateID(p.payment_date);
            const paidBy = p.paid_by ? `<span class="fw-semibold text-dark">${escHtml(p.paid_by)}</span>` : '<span class="text-muted">-</span>';
            const recBy = p.received_by ? `<span class="fw-semibold text-dark">${escHtml(p.received_by)}</span>` : '<span class="text-muted">-</span>';
            const refHtml = p.payment_reference ? `<div class="small text-muted mt-1">#${escHtml(p.payment_reference)}</div>` : '';
            const remHtml = p.remarks ? `<div class="small text-muted text-truncate" style="max-width:200px;" title="${escHtml(p.remarks)}">${escHtml(p.remarks)}</div>` : '';

            const proofs = getPaymentProofItems(p);
            const quickAddBtn = `<button type="button" class="btn btn-outline-primary py-0 px-1" style="font-size:0.7rem;" title="Tambah / Kelola Multi-Kwitansi" onclick="editCashSaudiPayment(${p.id}, true)"><i class="fa-solid fa-plus"></i></button>`;
            let receiptCell = `<div class="d-flex justify-content-center align-items-center gap-1"><span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Belum Upload</span>${quickAddBtn}</div>`;
            if (proofs.length === 1) {
                receiptCell = `<div class="d-flex justify-content-center align-items-center gap-1"><button type="button" class="btn btn-outline-success cs-receipt-btn" onclick="openPaymentReceiptGallery(${p.id}, 0)"><i class="fa-solid fa-file-invoice"></i> Lihat (1)</button>${quickAddBtn}</div>${refHtml}`;
            } else if (proofs.length > 1) {
                const quickPills = proofs.slice(0, 4).map((_, idx) =>
                    `<button type="button" class="btn btn-light border py-0 px-1" style="font-size:0.7rem;" title="Lihat Kwitansi #${idx + 1}" onclick="openPaymentReceiptGallery(${p.id}, ${idx})">#${idx + 1}</button>`
                ).join('') + (proofs.length > 4 ? `<span class="small text-muted">+${proofs.length - 4}</span>` : '');
                receiptCell = `<div class="d-flex justify-content-center align-items-center gap-1"><button type="button" class="btn btn-outline-success cs-receipt-btn" onclick="openPaymentReceiptGallery(${p.id}, 0)"><i class="fa-solid fa-images"></i> ${proofs.length} Kwitansi</button>${quickAddBtn}</div><div class="d-flex justify-content-center flex-wrap gap-1 mt-1">${quickPills}</div>${refHtml}`;
            } else if (p.payment_reference) {
                receiptCell = `<div class="d-flex justify-content-center align-items-center gap-1"><span class="badge bg-info-subtle text-dark border">${escHtml(p.payment_reference)}</span>${quickAddBtn}</div><div class="small text-muted">Tanpa foto</div>`;
            }

            return `<tr id="row-cs-${p.id}">
                <td class="text-center fw-semibold text-muted">${rowNo}</td>
                <td class="text-nowrap">${noteDt}</td>
                <td class="text-nowrap fw-semibold text-dark">${payDt}</td>
                <td><span class="badge bg-light text-dark border fw-bold px-2 py-1">${supName}</span>${remHtml}</td>
                <td class="text-end fw-bold text-success text-nowrap">${amt.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} <small class="text-muted">SAR</small></td>
                <td>${paidBy}</td>
                <td>${recBy}</td>
                <td class="text-center">${receiptCell}</td>
                <td class="text-center text-nowrap">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary btn-action" title="Edit" onclick="editCashSaudiPayment(${p.id})"><i class="fa-solid fa-pen-to-square"></i></button>
                        <button type="button" class="btn btn-outline-danger btn-action" title="Hapus" onclick="deleteCashSaudiPayment(${p.id})"><i class="fa-solid fa-trash"></i></button>
                    </div>
                </td>
            </tr>`;
        }
        function renderCashSaudiTable(res) {
            const tbody = document.getElementById('cash-saudi-tbody');
            const tfoot = document.getElementById('cash-saudi-tfoot');
            if (!res || !res.status) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">Gagal memuat data Cash Saudi.</td></tr>';
                return;
            }
            const summary = res.data?.summary || {};
            const pag = res.data?.payments || {};
            const items = pag.data || [];
            csLastItems = items;

            document.getElementById('cs-kpi-total-sar').innerText = Number(summary.total_amount_sar || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' SAR';
            document.getElementById('cs-kpi-total-tx').innerText = (summary.total_transactions || 0).toLocaleString('id-ID') + ' Transaksi';
            document.getElementById('cs-kpi-with-receipt').innerText = (summary.with_receipt_count || 0).toLocaleString('id-ID');
            document.getElementById('cs-kpi-without-receipt').innerText = (summary.without_receipt_count || 0).toLocaleString('id-ID');

            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><i class="fa-regular fa-folder-open fa-lg mb-2 d-block"></i>Belum ada data pembayaran Cash Saudi yang sesuai filter. Klik <b>Catat Pembayaran Cash Saudi</b> untuk menambahkan.</td></tr>';
                if (tfoot) tfoot.classList.add('d-none');
                const pagBox = document.getElementById('cash-saudi-pagination');
                if (pagBox) pagBox.innerHTML = '';
                return;
            }

            const startNo = pag.from || 1;
            let pageSubtotal = 0;
            tbody.innerHTML = items.map((p, idx) => {
                pageSubtotal += (parseFloat(p.amount_sar) || 0);
                return renderCashSaudiRow(p, startNo + idx);
            }).join('');

            if (tfoot) {
                tfoot.classList.remove('d-none');
                document.getElementById('cs-page-subtotal').innerText = pageSubtotal.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' SAR';
                document.getElementById('cs-grand-total-note').innerText = `Grand Total Filter: ${Number(summary.total_amount_sar || 0).toLocaleString('id-ID', { minimumFractionDigits: 2 })} SAR (${summary.total_transactions || 0} transaksi)`;
            }

            const pagBox = document.getElementById('cash-saudi-pagination');
            if (pagBox) {
                const cur = pag.current_page || 1;
                const last = pag.last_page || 1;
                pagBox.innerHTML = `<div class="small text-muted">Menampilkan ${pag.from || 0} - ${pag.to || 0} dari ${(pag.total || 0).toLocaleString('id-ID')} pembayaran</div>` +
                    (last > 1 ? `<div class="btn-group btn-group-sm"><button class="btn btn-outline-secondary" ${cur <= 1 ? 'disabled' : ''} onclick="loadCashSaudiReport(${cur - 1})">Prev</button><button class="btn btn-outline-secondary" disabled>Hal ${cur}/${last}</button><button class="btn btn-outline-secondary" ${cur >= last ? 'disabled' : ''} onclick="loadCashSaudiReport(${cur + 1})">Next</button></div>` : '');
            }
        }
        function openCashSaudiModal(editItem = null, focusUpload = false) {
            const form = document.getElementById('formCashSaudi');
            form.reset();
            const todayIso = getWibDateStr(0);
            document.getElementById('cs-edit-id').value = editItem ? editItem.id : '';
            document.getElementById('cs-remove-proof').value = '0';
            document.getElementById('modalCashSaudiTitle').innerHTML = editItem
                ? '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Pembayaran Cash Saudi'
                : '<i class="fa-solid fa-money-bill-trend-up me-2"></i>Catat Pembayaran Cash Saudi';

            document.getElementById('cs-note-date').value = editItem && editItem.note_date ? extractLocalDateYmd(editItem.note_date) : todayIso;
            document.getElementById('cs-payment-date').value = editItem && editItem.payment_date ? extractLocalDateYmd(editItem.payment_date) : todayIso;
            document.getElementById('cs-supplier-id').value = editItem ? (editItem.supplier_id || '') : '';
            document.getElementById('cs-amount-sar').value = editItem ? (editItem.amount_sar || '') : '';
            document.getElementById('cs-paid-by').value = editItem ? (editItem.paid_by || '') : '';
            document.getElementById('cs-received-by').value = editItem ? (editItem.received_by || '') : '';
            document.getElementById('cs-payment-ref').value = editItem ? (editItem.payment_reference || '') : '';
            document.getElementById('cs-remarks').value = editItem ? (editItem.remarks || '') : '';

            csExistingProofs = editItem ? getPaymentProofItems(editItem) : [];
            csRemovedProofPaths = [];
            csPendingFiles = [];
            renderCashSaudiProofList();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCashSaudi')).show();
            if (focusUpload) {
                setTimeout(() => {
                    const sec = document.getElementById('cs-receipt-upload-section');
                    if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 250);
            }
        }

        function editCashSaudiPayment(id, focusUpload = false) {
            const found = csLastItems.find(x => String(x.id) === String(id));
            if (found) { openCashSaudiModal(found, focusUpload); return; }
            fetch(`/api/v1/namiroh-hotel/finance/payments/${id}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => { if (res.status && res.data) openCashSaudiModal(res.data, focusUpload); });
        }

        function compressReceiptImageIfNeeded(file) {
            return new Promise(resolve => {
                if (!file || !file.type || !file.type.startsWith('image/') || file.type === 'image/gif' || file.size <= 800 * 1024) {
                    resolve(file);
                    return;
                }
                const img = new Image();
                const objUrl = URL.createObjectURL(file);
                img.onload = () => {
                    URL.revokeObjectURL(objUrl);
                    const maxDim = 1600;
                    let w = img.width, h = img.height;
                    if (w > maxDim || h > maxDim) {
                        const scale = Math.min(maxDim / w, maxDim / h);
                        w = Math.round(w * scale);
                        h = Math.round(h * scale);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, w, h);
                    canvas.toBlob(blob => {
                        if (!blob || blob.size >= file.size) { resolve(file); return; }
                        const newName = (file.name || 'kwitansi.jpg').replace(/\.[^.]+$/, '') + '.jpg';
                        resolve(new File([blob], newName, { type: 'image/jpeg', lastModified: Date.now() }));
                    }, 'image/jpeg', 0.82);
                };
                img.onerror = () => { URL.revokeObjectURL(objUrl); resolve(file); };
                img.src = objUrl;
            });
        }

        function renderCashSaudiProofList() {
            const wrap = document.getElementById('cs-proof-preview-wrap');
            const cont = document.getElementById('cs-proof-preview-content');
            const lbl = document.getElementById('cs-proof-count-label');
            const topCnt = document.getElementById('cs-proof-top-counter');
            const total = csExistingProofs.length + csPendingFiles.length;
            if (topCnt) topCnt.innerText = `${total} / 20 File`;
            if (total === 0) {
                wrap.classList.add('d-none');
                cont.innerHTML = '';
                if (lbl) lbl.innerHTML = '<i class="fa-solid fa-paperclip me-1 text-success"></i>0 Kwitansi Terlampir';
                return;
            }
            wrap.classList.remove('d-none');
            if (lbl) lbl.innerHTML = `<i class="fa-solid fa-paperclip me-1 text-success"></i>${total} Kwitansi (${csExistingProofs.length} tersimpan, ${csPendingFiles.length} baru)`;

            const existingHtml = csExistingProofs.map((item, idx) => {
                const thumb = item.is_pdf
                    ? `<div class="d-flex align-items-center justify-content-center bg-white border rounded" style="height:44px;width:44px;"><i class="fa-solid fa-file-pdf text-danger fs-5"></i></div>`
                    : `<img src="${escHtml(item.url)}" style="height:44px;width:44px;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1;">`;
                return `<div class="d-flex align-items-center gap-2 bg-white border rounded p-1 pe-2 shadow-sm" style="max-width:230px;"><a href="${escHtml(item.url)}" target="_blank">${thumb}</a><div class="overflow-hidden" style="min-width:0;"><div class="small fw-semibold text-truncate">Kwitansi #${idx + 1}</div><a href="${escHtml(item.url)}" target="_blank" class="small text-primary" style="font-size:0.7rem;">Lihat</a></div><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 ms-1" title="Hapus kwitansi ini" onclick="removeExistingCashSaudiProof(${idx})"><i class="fa-solid fa-xmark"></i></button></div>`;
            }).join('');

            const pendingHtml = csPendingFiles.map((entry, idx) => {
                const thumb = entry.isPdf
                    ? `<div class="d-flex align-items-center justify-content-center bg-white border rounded" style="height:44px;width:44px;"><i class="fa-solid fa-file-pdf text-danger fs-5"></i></div>`
                    : (entry.previewUrl
                        ? `<img src="${entry.previewUrl}" style="height:44px;width:44px;object-fit:cover;border-radius:6px;border:1px solid #198754;">`
                        : `<div class="d-flex align-items-center justify-content-center bg-white border rounded" style="height:44px;width:44px;"><i class="fa-regular fa-image text-success fs-5"></i></div>`);
                return `<div class="d-flex align-items-center gap-2 bg-success-subtle border border-success-subtle rounded p-1 pe-2" style="max-width:230px;">${thumb}<div class="overflow-hidden" style="min-width:0;"><div class="small fw-semibold text-truncate" title="${escHtml(entry.file.name)}">Kwitansi #${csExistingProofs.length + idx + 1} • ${escHtml(entry.file.name)}</div><div class="text-success" style="font-size:0.7rem;">Baru • ${Math.max(1, Math.round(entry.file.size / 1024))} KB</div></div><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 ms-1" title="Batal unggah" onclick="removePendingCashSaudiProof(${idx})"><i class="fa-solid fa-xmark"></i></button></div>`;
            }).join('');

            cont.innerHTML = existingHtml + pendingHtml;
        }

        function onCashSaudiDrop(ev) {
            ev.preventDefault();
            const dz = document.getElementById('cs-dropzone');
            if (dz) dz.style.background = '';
            if (ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files.length > 0) {
                addFilesToCashSaudiQueue(Array.from(ev.dataTransfer.files));
            }
        }

        function onCashSaudiFileSelected(input) {
            if (!input.files || input.files.length === 0) return;
            const files = Array.from(input.files);
            input.value = '';
            addFilesToCashSaudiQueue(files);
        }

        async function addFilesToCashSaudiQueue(files) {
            document.getElementById('cs-remove-proof').value = '0';
            let skippedLimit = false;
            for (const rawFile of files) {
                if (csExistingProofs.length + csPendingFiles.length >= 20) {
                    skippedLimit = true;
                    break;
                }
                const dup = csPendingFiles.some(x => x.origName === rawFile.name && x.origSize === rawFile.size && x.origMod === rawFile.lastModified);
                if (dup) continue;
                const file = await compressReceiptImageIfNeeded(rawFile);
                const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
                const entry = { file, origName: rawFile.name, origSize: rawFile.size, origMod: rawFile.lastModified, isPdf, previewUrl: null };
                csPendingFiles.push(entry);
                if (!isPdf) {
                    const reader = new FileReader();
                    reader.onload = e => {
                        entry.previewUrl = e.target.result;
                        renderCashSaudiProofList();
                    };
                    reader.readAsDataURL(file);
                }
            }
            if (skippedLimit) {
                Swal.fire({ icon: 'info', title: 'Maksimal 20 Kwitansi', text: 'Setiap transaksi dapat melampirkan hingga 20 file kwitansi.', timer: 2200, showConfirmButton: false });
            }
            renderCashSaudiProofList();
        }

        function removeExistingCashSaudiProof(idx) {
            const removed = csExistingProofs.splice(idx, 1)[0];
            if (removed && removed.path && !csRemovedProofPaths.includes(removed.path)) {
                csRemovedProofPaths.push(removed.path);
            }
            renderCashSaudiProofList();
        }

        function removePendingCashSaudiProof(idx) {
            csPendingFiles.splice(idx, 1);
            renderCashSaudiProofList();
        }

        function clearCashSaudiProof() {
            document.getElementById('cs-proof-file').value = '';
            csExistingProofs.forEach(item => {
                if (item.path && !csRemovedProofPaths.includes(item.path)) csRemovedProofPaths.push(item.path);
            });
            csExistingProofs = [];
            csPendingFiles = [];
            document.getElementById('cs-remove-proof').value = '1';
            renderCashSaudiProofList();
        }

        document.getElementById('formCashSaudi').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-save-cash-saudi');
            const editId = document.getElementById('cs-edit-id').value;
            const fd = new FormData();
            fd.append('note_date', document.getElementById('cs-note-date').value);
            fd.append('payment_date', document.getElementById('cs-payment-date').value);
            fd.append('supplier_id', document.getElementById('cs-supplier-id').value);
            fd.append('payment_method', 'CASH_SAUDI');
            fd.append('amount_sar', document.getElementById('cs-amount-sar').value);
            fd.append('paid_by', document.getElementById('cs-paid-by').value.trim());
            fd.append('received_by', document.getElementById('cs-received-by').value.trim());
            fd.append('payment_reference', document.getElementById('cs-payment-ref').value.trim());
            fd.append('remarks', document.getElementById('cs-remarks').value.trim());
            fd.append('remove_proof_file', document.getElementById('cs-remove-proof').value);
            if (csRemovedProofPaths.length > 0) {
                fd.append('remove_proof_paths', JSON.stringify(csRemovedProofPaths));
            }
            csPendingFiles.forEach(entry => {
                if (entry && entry.file) fd.append('proof_files[]', entry.file);
            });

            const url = editId
                ? `/api/v1/namiroh-hotel/finance/payments/${editId}/update`
                : `/api/v1/namiroh-hotel/finance/payments`;

            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';

            fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd })
                .then(r => r.json())
                .then(res => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Simpan';
                    if (res.status) {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: editId ? 'Pembayaran diperbarui.' : 'Pembayaran Cash Saudi berhasil dicatat.', timer: 2000, showConfirmButton: false });
                        bootstrap.Modal.getInstance(document.getElementById('modalCashSaudi')).hide();
                        loadCashSaudiReport(editId ? csCurrentPage : 1);
                        loadVendorRecap();
                        loadOverallStats();
                    } else {
                        Swal.fire('Gagal', res.message || 'Periksa kembali isian Anda.', 'error');
                    }
                })
                .catch(err => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Simpan';
                    Swal.fire('Error', err.message, 'error');
                });
        });

        function openPaymentReceiptGallery(paymentId, startIdx = 0) {
            const p = csLastItems.find(x => String(x.id) === String(paymentId));
            if (p) {
                const proofs = getPaymentProofItems(p);
                const title = `Kwitansi - ${p.supplier?.name || ''} (${formatShortDateID(p.payment_date)})`;
                previewReceiptGallery(proofs, title, startIdx);
                return;
            }
            fetch(`/api/v1/namiroh-hotel/finance/payments/${paymentId}`, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json()).then(res => {
                    if (res.status && res.data) {
                        const proofs = getPaymentProofItems(res.data);
                        const title = `Kwitansi - ${res.data.supplier?.name || ''} (${formatShortDateID(res.data.payment_date)})`;
                        previewReceiptGallery(proofs, title, startIdx);
                    }
                });
        }

        function previewReceiptModal(url, title) {
            previewReceiptGallery([{ url, filename: 'Kwitansi', is_pdf: /\.pdf$/i.test(url) }], title, 0);
        }

        function previewReceiptGallery(items, title, startIdx = 0) {
            if (!Array.isArray(items) || items.length === 0) return;
            csGalleryItems = items;
            csGalleryBaseTitle = title || 'Bukti Kwitansi';
            csGalleryIndex = Math.max(0, Math.min(startIdx, items.length - 1));
            renderReceiptGallerySlide();
            new bootstrap.Modal(document.getElementById('modalPreviewReceipt')).show();
        }

        function stepReceiptGallery(delta) {
            if (!csGalleryItems.length) return;
            csGalleryIndex = (csGalleryIndex + delta + csGalleryItems.length) % csGalleryItems.length;
            renderReceiptGallerySlide();
        }

        function selectReceiptGallerySlide(idx) {
            if (idx < 0 || idx >= csGalleryItems.length) return;
            csGalleryIndex = idx;
            renderReceiptGallerySlide();
        }

        function renderReceiptGallerySlide() {
            const item = csGalleryItems[csGalleryIndex];
            if (!item) return;
            const total = csGalleryItems.length;
            document.getElementById('previewReceiptTitle').innerHTML = `<i class="fa-solid fa-file-invoice me-2 text-warning"></i>${escHtml(csGalleryBaseTitle)}`;
            const counter = document.getElementById('previewReceiptCounter');
            const nav = document.getElementById('previewReceiptNav');
            const thumbs = document.getElementById('previewReceiptThumbs');

            if (total > 1) {
                counter.classList.remove('d-none');
                counter.innerText = `${csGalleryIndex + 1} / ${total}`;
                nav.classList.remove('d-none');
                thumbs.classList.remove('d-none');
                thumbs.innerHTML = csGalleryItems.map((it, idx) => {
                    const activeCls = idx === csGalleryIndex ? 'border-primary border-2 shadow-sm' : 'border-secondary-subtle opacity-75';
                    const inner = it.is_pdf
                        ? `<div class="d-flex flex-column align-items-center justify-content-center bg-white" style="width:62px;height:52px;"><i class="fa-solid fa-file-pdf text-danger fs-5"></i><small style="font-size:0.65rem;">PDF #${idx + 1}</small></div>`
                        : `<img src="${escHtml(it.url)}" style="width:62px;height:52px;object-fit:cover;display:block;">`;
                    return `<button type="button" class="btn p-0 overflow-hidden rounded border ${activeCls}" onclick="selectReceiptGallerySlide(${idx})" title="Kwitansi #${idx + 1}">${inner}</button>`;
                }).join('');
            } else {
                counter.classList.add('d-none');
                nav.classList.add('d-none');
                thumbs.classList.add('d-none');
                thumbs.innerHTML = '';
            }

            document.getElementById('previewReceiptDownload').href = item.url;
            const body = document.getElementById('previewReceiptBody');
            body.innerHTML = item.is_pdf
                ? `<iframe src="${escHtml(item.url)}" style="width:100%;height:68vh;border:none;border-radius:6px;"></iframe>`
                : `<img src="${escHtml(item.url)}" class="img-fluid rounded shadow-sm" style="max-height:68vh;" alt="Bukti Kwitansi">`;
        }
        function deleteCashSaudiPayment(id) {
            Swal.fire({
                title: 'Hapus Pembayaran Cash Saudi?',
                text: 'Wajib mencantumkan alasan penghapusan untuk jejak audit:',
                icon: 'warning',
                input: 'textarea',
                inputPlaceholder: 'Tuliskan alasan penghapusan...',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                inputValidator: (v) => { if (!v || v.trim().length < 3) return 'Alasan minimal 3 karakter!'; }
            }).then(res => {
                if (res.isConfirmed) {
                    fetch(`/api/v1/namiroh-hotel/finance/payments/${id}`, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ reason: res.value.trim() })
                    }).then(r => r.json()).then(d => {
                        if (d.status) {
                            Swal.fire({ icon: 'success', title: 'Terhapus!', timer: 1800, showConfirmButton: false });
                            loadCashSaudiReport(csCurrentPage);
                            loadVendorRecap();
                            loadOverallStats();
                        } else {
                            Swal.fire('Gagal', d.message || 'Gagal menghapus.', 'error');
                        }
                    });
                }
            });
        }

        function exportCashSaudiCsv() {
            if (!csLastItems || csLastItems.length === 0) {
                Swal.fire('Info', 'Tidak ada data Cash Saudi untuk diekspor.', 'info');
                return;
            }
            const headers = ['No', 'Tgl Note Pembayaran', 'Tgl Dibayarkan', 'Syarikah', 'Total Pembayaran (SAR)', 'Yang Membayarkan', 'Penerima Pembayaran', 'No Kwitansi', 'Jumlah Kwitansi', 'Link Kwitansi', 'Keterangan'];
            const rows = csLastItems.map((p, i) => {
                const proofs = getPaymentProofItems(p);
                const links = proofs.map(pf => (pf.url.startsWith('http') ? pf.url : (window.location.origin + pf.url))).join(' | ');
                return [
                    i + 1,
                    p.note_date ? formatShortDateID(p.note_date) : '-',
                    formatShortDateID(p.payment_date),
                    p.supplier ? p.supplier.name : '',
                    parseFloat(p.amount_sar || 0).toFixed(2),
                    p.paid_by || '',
                    p.received_by || '',
                    p.payment_reference || '',
                    proofs.length,
                    links,
                    p.remarks || ''
                ].map(v => `"${String(v).replace(/"/g, '""')}"`).join(',');
            });
            const blob = new Blob(["\uFEFF" + headers.join(',') + "\n" + rows.join("\n")], { type: 'text/csv;charset=utf-8;' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = `report_pembayaran_cash_saudi_${getWibDateStr(0)}.csv`;
            a.click();
        }

        function printCashSaudiReport() {
            const win = window.open('', '_blank', 'width=1050,height=700');
            const rowsHtml = (csLastItems || []).map((p, i) => {
                const proofs = getPaymentProofItems(p);
                const kwLabel = [p.payment_reference || '', proofs.length > 0 ? `${proofs.length} file terlampir` : ''].filter(Boolean).join(' • ') || '-';
                return `<tr><td style="text-align:center;">${i + 1}</td><td>${p.note_date ? formatShortDateID(p.note_date) : '-'}</td><td>${formatShortDateID(p.payment_date)}</td><td><b>${escHtml(p.supplier?.name || '-')}</b></td><td style="text-align:right;font-weight:bold;">${Number(p.amount_sar || 0).toLocaleString('id-ID', { minimumFractionDigits: 2 })} SAR</td><td>${escHtml(p.paid_by || '-')}</td><td>${escHtml(p.received_by || '-')}</td><td>${escHtml(kwLabel)}</td></tr>`;
            }).join('');
            const totalSar = (csLastItems || []).reduce((acc, x) => acc + (parseFloat(x.amount_sar) || 0), 0);
            win.document.write(`<!DOCTYPE html><html><head><title>Report Pembayaran Cash Saudi</title><style>body{font-family:Arial,sans-serif;font-size:12px;padding:20px;}table{width:100%;border-collapse:collapse;margin-top:12px;}th,td{border:1px solid #cbd5e1;padding:6px 8px;}th{background:#1e293b;color:#fff;}</style></head><body><h3 style="margin:0;">REPORT PEMBAYARAN CASH SAUDI - NAMIROH HOTEL</h3><p style="margin:4px 0 10px;color:#475569;">Dicetak: ${new Date().toLocaleString('id-ID')}</p><table><thead><tr><th>No</th><th>Tgl Note</th><th>Tgl Dibayarkan</th><th>Syarikah</th><th>Total (SAR)</th><th>Yang Membayarkan</th><th>Penerima</th><th>Kwitansi</th></tr></thead><tbody>${rowsHtml}</tbody><tfoot><tr><td colspan="4" style="text-align:right;font-weight:bold;">TOTAL</td><td style="text-align:right;font-weight:bold;">${totalSar.toLocaleString('id-ID', { minimumFractionDigits: 2 })} SAR</td><td colspan="3"></td></tr></tfoot></table><script>window.onload=function(){window.print();}<\/script></body></html>`);
            win.document.close();
        }

        // INIT LOAD ON DOM READY
        document.addEventListener('DOMContentLoaded', () => {
            const repDate = document.getElementById('report-date');
            if (repDate && !repDate.value) repDate.value = getWibDateStr(0);
            loadOverallStats();
            loadDepartureMonths(true);
            loadSuppliersAndTabs();
            loadVendorRecap();
            loadCashSaudiReport(1);
            generateReport();
        });
    </script>
    <script src="/js/namiroh_hotel_v2.js?v=20261217b"></script>
</body>
</html>
