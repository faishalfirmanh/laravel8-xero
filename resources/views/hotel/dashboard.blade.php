<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Namiroh Hotel - Manajemen Alokasi & Keuangan Saudi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .nav-tabs .nav-link { font-weight: 600; color: #495057; border-radius: 8px 8px 0 0; }
        .nav-tabs .nav-link.active { background-color: #ffffff; color: #0d6efd; border-bottom-color: #ffffff; }
        .badge-madinah { background-color: #198754; color: white; }
        .badge-makkah { background-color: #0d6efd; color: white; }
        .report-box { background-color: #212529; color: #00ff66; font-family: monospace; padding: 15px; border-radius: 8px; white-space: pre-wrap; font-size: 13px; max-height: 400px; overflow-y: auto; }
        .stat-card { border-left: 5px solid #0d6efd; padding: 15px; }
        .btn-wa { background-color: #25D366; color: white; }
        .btn-wa:hover { background-color: #1ebe57; color: white; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3">
        <a class="navbar-brand fw-bold" href="#"><i class="fa-solid fa-hotel me-2"></i>Namiroh Hotel Command Center</a>
        <div class="ms-auto d-flex align-items-center">
            <span class="badge bg-success me-2"><i class="fa-solid fa-circle-check me-1"></i> Live Mode</span>
            <a href="/" target="_blank" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-house me-1"></i> Dashboard Utama</a>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row mb-3">
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2">
                    <div class="text-muted small">Total Grup Aktif</div>
                    <h3 class="fw-bold mb-0" id="stat-groups">-</h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2" style="border-left-color: #198754;\Application">
                    <div class="text-muted small">Alokasi Hotel</div>
                    <h3 class="fw-bold mb-0 text-success" id="stat-allocations">-</h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2" style="border-left-color: #ffc107;">
                    <div class="text-muted small">Vendor Terdaftar</div>
                    <h3 class="fw-bold mb-0 text-warning" id="stat-suppliers">-</h3>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card mb-2" style="border-left-color: #dc3545;">
                    <div class="text-muted small">Pembayaran Kas Saudi (SAR)</div>
                    <h3 class="fw-bold mb-0 text-danger" id="stat-payments">-</h3>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs" id="hotelTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-wa-btn" data-bs-toggle="tab" data-bs-target="#tab-wa" type="button"><i class="fa-brands fa-whatsapp me-1"></i> Laporan Harian WA</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-alloc-btn" data-bs-toggle="tab" data-bs-target="#tab-alloc" type="button"><i class="fa-solid fa-calendar-days me-1"></i> Alokasi Hotel</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-finance-btn" data-bs-toggle="tab" data-bs-target="#tab-finance" type="button"><i class="fa-solid fa-money-bill-wave me-1"></i> Kas Saudi & Vendor</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-import-btn" data-bs-toggle="tab" data-bs-target="#tab-import" type="button"><i class="fa-solid fa-file-excel me-1 text-success"></i> Import Excel / CSV</button>
            </li>
        </ul>

        <div class="tab-content card p-4 border-top-0 rounded-top-0">
            <!-- TAB 1: LAPORAN WA -->
            <div class="tab-pane fade show active" id="tab-wa" role="tabpanel">
                <h5 class="fw-bold mb-3"><i class="fa-brands fa-whatsapp text-success me-2"></i>Generator Laporan Check-in Harian (Format Resmi Email #293)</h5>
                <div class="row g-3 align-items-center mb-3">
                    <div class="col-auto">
                        <label class="col-form-label fw-bold">Tanggal Check-In:</label>
                    </div>
                    <div class="col-auto">
                        <input type="date" id="report-date" class="form-control" value="2026-12-03">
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
                <div class="report-box" id="report-content">Memuat preview laporan...</div>
            </div>

            <!-- TAB 2: ALOKASI HOTEL -->
            <div class="tab-pane fade" id="tab-alloc" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-bed text-primary me-2"></i>Daftar Alokasi Menginap Rombongan</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Grup / PIC</th>
                                <th>Kota</th>
                                <th>Hotel</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Malam</th>
                                <th>Kamar</th>
                                <th>Meals</th>
                                <th>Status Hotel</th>
                                <th>Voucher</th>
                            </tr>
                        </thead>
                        <tbody id="alloc-table-body">
                            <tr><td colspan="10" class="text-center text-muted">Gunakan tab Import untuk memuat data alokasi.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: KEUANGAN KAS SAUDI & VENDOR -->
            <div class="tab-pane fade" id="tab-finance" role="tabpanel">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-calculator text-warning me-2"></i>Buku Besar Vendor & Rekap Kas Saudi (SAR)</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Kode Vendor</th>
                                <th>Nama Vendor / Muassasah</th>
                                <th>Total Tagihan (SAR)</th>
                                <th>Transfer Bank (SAR)</th>
                                <th>Kas Saudi (SAR)</th>
                                <th>Total Terbayar (SAR)</th>
                                <th>Sisa Hutang (SAR)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="vendor-table-body">
                            <tr><td colspan="8" class="text-center text-muted">Memuat data keuangan vendor...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: IMPORT EXCEL -->
            <div class="tab-pane fade" id="tab-import" role="tabpanel">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-file-import text-success me-2"></i>Modul Import Data Excel / CSV (Semua Segmen)</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card p-3 border">
                            <h6 class="fw-bold text-primary"><i class="fa-solid fa-file-excel me-1"></i> 1. Import Alokasi Operasional Hotel</h6>
                            <p class="small text-muted mb-2">Format berkas: <code>DOC-20261203-WA0007.xlsx</code> (Sheet: Rihlah, Jun 26 - Mar 27, Haji, Extend).</p>
                            <form id="form-import-schedule" enctype="multipart/form-data">
                                <input type="file" name="file" class="form-control mb-2" required accept=".xlsx,.xls">
                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-upload me-1"></i> Proses Import Alokasi</button>
                            </form>
                            <div id="schedule-import-res" class="mt-2 small"></div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card p-3 border">
                            <h6 class="fw-bold text-success"><i class="fa-solid fa-file-invoice-dollar me-1"></i> 2. Import Buku Besar Vendor & Kas</h6>
                            <p class="small text-muted mb-2">Format berkas: <code>KEUANGAN HOTEL 1448H.xlsx</code> (25 Sheet Vendor, Setoran, & Total Payment).</p>
                            <form id="form-import-finance" enctype="multipart/form-data">
                                <input type="file" name="file" class="form-control mb-2" required accept=".xlsx,.xls">
                                <button type="submit" class="btn btn-success w-100"><i class="fa-solid fa-upload me-1"></i> Proses Import Keuangan</button>
                            </form>
                            <div id="finance-import-res" class="mt-2 small"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function generateReport() {
            const date = document.getElementById('report-date').value;
            const city = document.getElementById('report-city').value;
            const source = document.getElementById('report-source').value;
            const box = document.getElementById('report-content');
            box.innerText = 'Menghasilkan laporan...';

            let url = ;
            if (city) url += ;
            if (source) url += ;

            fetch(url)
                .then(res => res.json())
                .then(res => {
                    if (res.status && res.data) {
                        box.innerText = res.data.report;
                    } else {
                        box.innerText = res.message || 'Gagal memuat laporan.';
                    }
                })
                .catch(err => {
                    box.innerText = 'Error: ' + err.message;
                });
        }

        function copyReport() {
            const text = document.getElementById('report-content').innerText;
            navigator.clipboard.writeText(text).then(() => {
                alert('Laporan berhasil disalin ke clipboard! Silakan paste langsung ke WhatsApp.');
            });
        }

        function loadVendorRecap() {
            fetch('/api/v1/namiroh-hotel/finance/vendor-recap')
                .then(res => res.json())
                .then(res => {
                    const tbody = document.getElementById('vendor-table-body');
                    if (res.status && res.data && res.data.length > 0) {
                        tbody.innerHTML = res.data.map(v => ).join('');
                    } else {
                        tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Belum ada data vendor. Silakan import berkas keuangan.</td></tr>';
                    }
                });
        }

        document.addEventListener('DOMContentLoaded', () => {
            generateReport();
            loadVendorRecap();
        });
    </script>
</body>
</html>
