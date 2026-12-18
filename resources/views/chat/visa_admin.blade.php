<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Multi-Chat Visa Bot — {{ $companyName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="{{ asset('css/visa_chat.css') }}?v=20261217b" rel="stylesheet">
</head>
<body class="visa-admin-body">
    <!-- FULL-SCREEN LOGIN GATE (WAJIB LOGIN OWNER, TIM VISA, & CS UMUM) -->
    <div class="visa-login-gate" id="visaLoginGate">
        <div class="visa-login-card">
            <div class="visa-login-logo"><i class="fa-solid fa-passport"></i></div>
            <h5 class="fw-bold text-center mb-1">Login Admin Visa Bot</h5>
            <p class="text-muted text-center small mb-3">{{ $companyName }} · Khusus Owner, Tim Visa & CS</p>
            <div class="alert alert-danger py-2 px-3 small d-none" id="loginErrorBox"></div>
            <form id="visaLoginForm" autocomplete="on">
                <div class="mb-3">
                    <label class="form-label small fw-bold mb-1">Email Akun an.alhidayah.id</label>
                    <input type="email" id="loginEmail" class="form-control" placeholder="contoh: cs@mail.com / owner@..." required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold mb-1">Password</label>
                    <div class="input-group">
                        <input type="password" id="loginPassword" class="form-control" placeholder="Masukkan password akun Anda" required>
                        <button type="button" class="btn btn-outline-secondary" id="btnTogglePw" tabindex="-1"><i class="fa-regular fa-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-success w-100 fw-bold py-2" id="btnLoginSubmit">
                    <i class="fa-solid fa-right-to-bracket me-1"></i>Masuk ke Multi-Chat Workspace
                </button>
            </form>
            <div class="text-center mt-3">
                <a href="{{ url('/chat-visa') }}" class="small text-decoration-none text-muted"><i class="fa-solid fa-arrow-left me-1"></i>Kembali ke Halaman Chat Publik</a>
            </div>
        </div>
    </div>

    <div class="topbar">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-light" id="btnToggleSidebar"><i class="fa-solid fa-bars"></i></button>
            <div>
                <div class="fw-bold" style="font-size:14.5px;"><i class="fa-solid fa-passport me-1 text-warning"></i> Visa Bot Command Center — {{ $companyName }}</div>
                <div style="font-size:11px;opacity:.85;">PIC: {{ $picName }} (+{{ $picPhone }}) | Kurs: USD Rp {{ number_format($exchangeRates['usd_idr'], 0, ',', '.') }} · SAR Rp {{ number_format($exchangeRates['sar_idr'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="topbar-nav d-flex align-items-center gap-2">
            <button class="btn btn-outline-light active" data-pane="pane-workspace"><i class="fa-solid fa-table-columns me-1"></i>Multi-Chat</button>
            <button class="btn btn-outline-light" data-pane="pane-settings"><i class="fa-solid fa-sliders me-1"></i>Tarif & Pax</button>
            <button class="btn btn-outline-light" data-pane="pane-broadcast"><i class="fa-brands fa-whatsapp me-1"></i>Broadcast</button>
            <a href="{{ url('/chat-visa') }}" target="_blank" class="btn btn-warning btn-sm fw-bold text-dark"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Web Chat</a>
            <span class="auth-user-pill d-none" id="authUserPill"><i class="fa-solid fa-user-shield text-warning"></i><span id="authUserName">-</span></span>
            <button class="btn btn-danger btn-sm fw-bold d-none" id="btnAdminLogout" title="Keluar"><i class="fa-solid fa-right-from-bracket"></i></button>
        </div>
    </div>

    <div class="main-pane active" id="pane-workspace">
        <aside class="queue-sidebar" id="queueSidebar">
            <div class="queue-header">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark"><i class="fa-solid fa-inbox me-1 text-success"></i>Antrean (<span id="statTotal">0</span>)</span>
                    <button class="btn btn-sm btn-success py-0 px-2" style="font-size:11.5px;" id="btnNewDemo"><i class="fa-solid fa-plus me-1"></i>Simulasi</button>
                </div>
                <input type="text" id="queueSearch" class="form-control form-control-sm mb-2" placeholder="Cari nama, WA, pesan...">
                <div class="d-flex gap-1">
                    <select id="filterStatus" class="form-select form-select-sm" style="font-size:11.5px;">
                        <option value="all">Semua Status</option><option value="handed_off">Butuh Admin</option>
                        <option value="negotiating">Negosiasi</option><option value="quoted">Sudah Quote</option>
                        <option value="confirmed">Confirmed</option><option value="new">Baru</option>
                    </select>
                    <select id="filterMode" class="form-select form-select-sm" style="font-size:11.5px;">
                        <option value="all">Semua Mode</option><option value="takeover">Takeover</option><option value="bot">Bot Auto</option>
                    </select>
                </div>
                <div class="d-flex gap-1 mt-2">
                    <button class="btn btn-outline-success btn-sm flex-fill" style="font-size:11px;" id="btnOpenAll"><i class="fa-solid fa-layer-group me-1"></i>Buka Semua</button>
                    <button class="btn btn-outline-secondary btn-sm" style="font-size:11px;" id="btnRefreshQueue"><i class="fa-solid fa-rotate"></i></button>
                </div>
            </div>
            <div class="queue-list" id="queueList"><div class="p-3 text-center text-muted">Memuat daftar chat...</div></div>
        </aside>
        <section class="multi-chat-stage">
            <div class="deck-toolbar">
                <div class="d-flex align-items-center gap-2 text-nowrap">
                    <span class="badge bg-success" style="font-size:12px;" id="openColumnsBadge">0 Chat Terbuka</span>
                    <span class="text-muted small"><i class="fa-solid fa-arrows-left-right me-1"></i>Scroll ke kanan tanpa batas · Isi tiap chat scroll ke bawah</span>
                </div>
                <div class="d-flex align-items-center gap-2 text-nowrap">
                    <label class="small text-muted mb-0">Lebar:</label>
                    <input type="range" id="colWidthRange" min="320" max="480" value="370" style="width:85px;">
                    <button class="btn btn-sm btn-outline-dark" id="btnScrollLeft" title="Geser Kiri"><i class="fa-solid fa-chevron-left"></i></button>
                    <button class="btn btn-sm btn-outline-dark" id="btnScrollRight" title="Geser Kanan"><i class="fa-solid fa-chevron-right"></i></button>
                    <button class="btn btn-sm btn-outline-danger" id="btnCloseAllCols"><i class="fa-solid fa-xmark me-1"></i>Tutup Semua</button>
                </div>
            </div>
            <div class="chat-columns-deck" id="chatColumnsDeck">
                <div class="empty-deck-box" id="emptyDeckBox">
                    <i class="fa-solid fa-comments fa-3x text-success mb-3"></i>
                    <h5 class="fw-bold">Multi-Chat Workspace Siap Digunakan</h5>
                    <p class="text-muted mb-3">Klik percakapan di panel kiri untuk membuka kolom chat baru. Anda bisa membuka <strong>banyak chat sekaligus secara tidak terbatas</strong> (scroll horizontal ke kanan), dan tiap chat scroll vertikal ke bawah.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button class="btn btn-success btn-sm" id="btnEmptyOpenAll"><i class="fa-solid fa-layer-group me-1"></i>Buka Semua Chat Aktif</button>
                        <button class="btn btn-outline-primary btn-sm" id="btnEmptyNewDemo"><i class="fa-solid fa-flask me-1"></i>Buat Chat Simulasi</button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="main-pane" id="pane-settings">
        <div class="scroll-pane">
            <div class="container-fluid" style="max-width:1200px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-sliders me-2 text-success"></i>Pengaturan Tarif Visa, Negosiasi, BRN & Tabel Visa + Bus</h5>
                    <button class="btn btn-success fw-bold" id="btnSaveSettings"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Semua Perubahan</button>
                </div>
                <div class="row g-3">
                    <div class="col-lg-5"><div class="card shadow-sm border-0"><div class="card-header bg-dark text-white fw-bold">Konfigurasi Global & Aturan Harga</div><div class="card-body" id="configFieldsContainer">Memuat...</div></div></div>
                    <div class="col-lg-7"><div class="card shadow-sm border-0"><div class="card-header bg-dark text-white d-flex justify-content-between align-items-center"><span class="fw-bold">Tabel Tarif Visa + Bus (VISA UPDATE 3 DES 26 & Promo)</span><button class="btn btn-sm btn-warning fw-bold text-dark" id="btnAddTierRow"><i class="fa-solid fa-plus me-1"></i>Tambah Tier</button></div><div class="card-body p-0" style="max-height:70vh;overflow-y:auto;"><table class="table table-sm table-striped align-middle mb-0"><thead class="table-light sticky-top"><tr><th>Skema</th><th>Min</th><th>Max</th><th>USD</th><th>Label</th><th>Aktif</th><th></th></tr></thead><tbody id="busTiersTbody"></tbody></table></div></div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="main-pane" id="pane-broadcast">
        <div class="scroll-pane">
            <div class="container" style="max-width:780px;">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><i class="fa-brands fa-whatsapp me-2"></i>Generator Teks Broadcast Grup WA</span>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-light fw-bold" id="btnRefreshBroadcast"><i class="fa-solid fa-rotate me-1"></i>Refresh</button>
                            <button class="btn btn-sm btn-warning fw-bold text-dark" id="btnCopyBroadcast"><i class="fa-regular fa-copy me-1"></i>Salin</button>
                        </div>
                    </div>
                    <div class="card-body"><textarea id="broadcastTextarea" class="form-control font-monospace" rows="20" style="font-size:13px;"></textarea></div>
                </div>
            </div>
        </div>
    </div>
    <script>window.VISA_ADMIN_BOOT = { apiBase: "{{ url('/api/v1/admin/visa-bot') }}", picName: @json($picName), picPhone: @json($picPhone) };</script>
    <script src="{{ asset('js/visa_admin.js') }}?v=20261217b"></script>
</body>
</html>
