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
        body { background-color: #f4f6f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .card { border-radius: 12px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .nav-tabs .nav-link { font-weight: 600; color: #495057; border-radius: 8px 8px 0 0; }
        .nav-tabs .nav-link.active { background-color: #ffffff; color: #0d6efd; border-bottom-color: #ffffff; }
        .badge-madinah { background-color: #198754; color: white; }
        .badge-makkah { background-color: #0d6efd; color: white; }
        .report-box { background-color: #212529; color: #00ff66; font-family: monospace; padding: 15px; border-radius: 8px; white-space: pre-wrap; font-size: 13px; max-height: 420px; overflow-y: auto; }
        .stat-card { border-left: 5px solid #0d6efd; padding: 15px; }
        .btn-wa { background-color: #25D366; color: white; }
        .btn-wa:hover { background-color: #1ebe57; color: white; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3">
        <a class="navbar-brand fw-bold" href="#"><i class="fa-solid fa-hotel me-2"></i>Namiroh Hotel Command Center</a>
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
                    <h3 class="fw-bold mb-0" id="stat-groups">...</h3>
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
                    <div class="text-muted small">Total Pembayaran Kas Saudi</div>
                    <h3 class="fw-bold mb-0 text-danger" id="stat-payments">...</h3>
                </div>
            </div>
        </div>

        <!-- NAVIGATION TABS -->
        <ul class="nav nav-tabs" id="hotelTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-wa-btn" data-bs-toggle="tab" data-bs-target="#tab-wa" type="button"><i class="fa-brands fa-whatsapp me-1 text-success"></i> Laporan Harian WA</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-alloc-btn" data-bs-toggle="tab" data-bs-target="#tab-alloc" type="button"><i class="fa-solid fa-calendar-days me-1 text-primary"></i> Alokasi Hotel</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-finance-btn" data-bs-toggle="tab" data-bs-target="#tab-finance" type="button"><i class="fa-solid fa-money-bill-wave me-1 text-warning"></i> Kas Saudi & Vendor</button>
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

            <!-- TAB 2: ALOKASI HOTEL -->
            <div class="tab-pane fade" id="tab-alloc" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-bed text-primary me-2"></i>Daftar Alokasi Menginap Rombongan</h5>
                    <div>
                        <button class="btn btn-sm btn-outline-primary" onclick="loadAllocations()"><i class="fa-solid fa-rotate me-1"></i> Refresh Data</button>
                    </div>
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
                            <tr><td colspan="10" class="text-center text-muted py-3">Memuat data alokasi hotel...</td></tr>
                        </tbody>
                    </table>
                </div>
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
                                <th class="text-end">Kas Saudi (SAR)</th>
                                <th class="text-end">Total Terbayar (SAR)</th>
                                <th class="text-end">Sisa Hutang (SAR)</th>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 1. GENERATE LAPORAN WHATSAPP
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
                .catch(err => {
                    box.innerText = 'Error: ' + err.message;
                });
        }

        function copyReport() {
            const text = document.getElementById('report-content').innerText;
            if (!text || text.startsWith('Pilih tanggal') || text.startsWith('Menghasilkan')) {
                Swal.fire('Info', 'Silakan klik Tampilkan terlebih dahulu sebelum menyalin.', 'info');
                return;
            }
            navigator.clipboard.writeText(text).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Disalin!',
                    text: 'Laporan telah disalin ke clipboard. Silakan tempel (paste) langsung ke grup WhatsApp.',
                    timer: 2500,
                    showConfirmButton: false
                });
            });
        }

        // 2. LOAD DAFTAR ALOKASI HOTEL
        function loadAllocations() {
            const tbody = document.getElementById('alloc-table-body');
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-3 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat alokasi...</td></tr>';

            fetch('/api/v1/namiroh-hotel/allocations?per_page=30', { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(res => {
                    const items = res.data?.data || res.data || [];
                    if (items.length > 0) {
                        tbody.innerHTML = items.map(a => {
                            const grp = a.group?.group_name || a.group?.group_code || '-';
                            const cityBadge = a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah';
                            return `
                                <tr>
                                    <td class="fw-bold">${grp}</td>
                                    <td><span class="badge ${cityBadge}">${a.city}</span></td>
                                    <td>${a.hotel_name_raw}</td>
                                    <td>${a.check_in}</td>
                                    <td>${a.check_out}</td>
                                    <td class="text-center">${a.total_nights}N</td>
                                    <td><span class="small">${a.room_summary_text || '-'}</span></td>
                                    <td><span class="badge bg-secondary">${a.meals_plan}</span></td>
                                    <td><span class="badge bg-info text-dark">${a.reservation_hotel_status}</span></td>
                                    <td><small class="text-muted">${a.voucher_number || '-'}</small></td>
                                </tr>
                            `;
                        }).join('');
                    } else {
                        tbody.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-3">Belum ada alokasi kamar. Silakan import berkas alokasi.</td></tr>';
                    }
                })
                .catch(err => {
                    tbody.innerHTML = `<tr><td colspan="10" class="text-center text-danger py-3">Gagal memuat data: ${err.message}</td></tr>`;
                });
        }

        // 3. LOAD REKAPITULASI VENDOR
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
                .catch(err => {
                    tbody.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-3">Gagal memuat vendor: ${err.message}</td></tr>`;
                });
        }

        // 4. LOAD STATISTIK RINGKASAN KARTU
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

        // 5. EVENT SUBMIT FORM IMPORT 1 (ALOKASI)
        document.getElementById('form-import-schedule').addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('file-schedule');
            if (!fileInput.files || fileInput.files.length === 0) {
                Swal.fire('Peringatan', 'Silakan pilih berkas Excel alokasi terlebih dahulu.', 'warning');
                return;
            }

            const btn = document.getElementById('btn-submit-schedule');
            const resDiv = document.getElementById('schedule-import-res');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sedang Memproses Parsing Excel...';
            resDiv.innerHTML = '<div class="alert alert-info py-2"><i class="fa-solid fa-spinner fa-spin me-2"></i>Mengunggah dan mengimpor alokasi... Mohon tunggu.</div>';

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
                    resDiv.innerHTML = `<div class="alert alert-success py-2"><i class="fa-solid fa-check-circle me-1"></i> ${successMsg}</div>`;

                    Swal.fire({
                        icon: 'success',
                        title: 'Import Sukses!',
                        html: successMsg,
                        confirmButtonText: 'OK'
                    });

                    // Refresh data tabel dan kartu statistik
                    loadOverallStats();
                    loadAllocations();
                    generateReport();
                } else {
                    const errMsg = res.message || 'Gagal memproses berkas Excel.';
                    resDiv.innerHTML = `<div class="alert alert-danger py-2"><i class="fa-solid fa-triangle-exclamation me-1"></i> ${errMsg}</div>`;
                    Swal.fire('Gagal Import', errMsg, 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Alokasi';
                resDiv.innerHTML = `<div class="alert alert-danger py-2">Error: ${err.message}</div>`;
                Swal.fire('Error', err.message, 'error');
            });
        });

        // 6. EVENT SUBMIT FORM IMPORT 2 (KEUANGAN VENDOR)
        document.getElementById('form-import-finance').addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('file-finance');
            if (!fileInput.files || fileInput.files.length === 0) {
                Swal.fire('Peringatan', 'Silakan pilih berkas Excel keuangan terlebih dahulu.', 'warning');
                return;
            }

            const btn = document.getElementById('btn-submit-finance');
            const resDiv = document.getElementById('finance-import-res');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sedang Memproses Parsing Buku Besar...';
            resDiv.innerHTML = '<div class="alert alert-info py-2"><i class="fa-solid fa-spinner fa-spin me-2"></i>Mengunggah dan mengimpor keuangan... Mohon tunggu.</div>';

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
                    resDiv.innerHTML = `<div class="alert alert-success py-2"><i class="fa-solid fa-check-circle me-1"></i> ${successMsg}</div>`;

                    Swal.fire({
                        icon: 'success',
                        title: 'Import Sukses!',
                        html: successMsg,
                        confirmButtonText: 'OK'
                    });

                    // Refresh data tabel dan kartu statistik
                    loadOverallStats();
                    loadVendorRecap();
                } else {
                    const errMsg = res.message || 'Gagal memproses berkas Excel keuangan.';
                    resDiv.innerHTML = `<div class="alert alert-danger py-2"><i class="fa-solid fa-triangle-exclamation me-1"></i> ${errMsg}</div>`;
                    Swal.fire('Gagal Import', errMsg, 'error');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-upload me-1"></i> Proses Import Keuangan';
                resDiv.innerHTML = `<div class="alert alert-danger py-2">Error: ${err.message}</div>`;
                Swal.fire('Error', err.message, 'error');
            });
        });

        // INIT LOAD PADA SAAT HALAMAN DIBUKA
        document.addEventListener('DOMContentLoaded', () => {
            loadOverallStats();
            generateReport();
            loadAllocations();
            loadVendorRecap();
        });
    </script>
</body>
</html>
