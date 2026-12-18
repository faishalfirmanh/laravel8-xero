<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $meta['title'] }} — PT An Namiroh Travelindo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="{{ asset('css/visa_chat.css') }}?v=20261217" rel="stylesheet">
</head>
<body class="visa-admin-body">
    <div class="topbar">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-light" id="btnToggleSidebar"><i class="fa-solid fa-bars"></i></button>
            <div>
                <div class="fw-bold" style="font-size:14.5px;"><i class="fa-solid {{ $meta['icon'] }} me-1 text-warning"></i> {{ $meta['title'] }}</div>
                <div style="font-size:11px;opacity:.85;">an.alhidayah.id | Kurs SAR: Rp {{ number_format($kursSar, 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="topbar-nav d-flex align-items-center gap-2">
            <button class="btn btn-outline-light active" data-pane="pane-workspace"><i class="fa-solid fa-table-columns me-1"></i>Multi-Chat</button>
            <button class="btn btn-outline-light" data-pane="pane-manage"><i class="fa-solid fa-sliders me-1"></i>{{ $meta['manage_tab'] }}</button>
            <a href="{{ $meta['extra_link']['url'] }}" target="_blank" class="btn btn-info btn-sm fw-bold text-dark"><i class="fa-solid fa-database me-1"></i>{{ $meta['extra_link']['label'] }}</a>
            <a href="{{ $meta['public_url'] }}" target="_blank" class="btn btn-warning btn-sm fw-bold text-dark"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Web Chat</a>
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
                    <button class="btn btn-outline-secondary btn-sm flex-fill" style="font-size:11px;" id="btnCloseAll"><i class="fa-solid fa-xmark me-1"></i>Tutup Semua</button>
                </div>
            </div>
            <div class="queue-list" id="queueList"><div class="p-3 text-center text-muted small">Memuat daftar percakapan...</div></div>
        </aside>

        <section class="multi-chat-stage">
            <div class="deck-toolbar">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success" id="openColumnsBadge">0 Chat Terbuka</span>
                    <span class="small text-muted d-none d-md-inline">Multi-Chat Horizontal • Auto-sync 4 detik • Mode Takeover menjeda bot</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="small text-muted mb-0 d-none d-sm-inline">Lebar:</label>
                    <input type="range" id="colWidthRange" min="320" max="500" value="370" style="width:90px;">
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" id="btnRefreshNow"><i class="fa-solid fa-rotate"></i></button>
                </div>
            </div>
            <div class="chat-columns-deck" id="chatColumnsDeck">
                <div class="empty-deck-box" id="emptyDeckBox">
                    <i class="fa-solid fa-comments fa-3x text-success mb-3"></i>
                    <h5 class="fw-bold">Workspace Multi-Chat {{ strtoupper($channel) }}</h5>
                    <p class="text-muted mb-3">Klik percakapan di panel kiri untuk membuka kolom chat baru. Anda bisa membuka <strong>banyak chat sekaligus secara tidak terbatas</strong> (scroll horizontal ke kanan), dan tiap chat scroll vertikal ke bawah.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button class="btn btn-success btn-sm" id="btnEmptyOpenAll"><i class="fa-solid fa-layer-group me-1"></i>Buka Semua Chat Aktif</button>
                        <button class="btn btn-outline-primary btn-sm" id="btnEmptyNewDemo"><i class="fa-solid fa-flask me-1"></i>Buat Chat Simulasi</button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="main-pane" id="pane-manage">
        <div class="scroll-pane"><div class="container-fluid" style="max-width:1280px;" id="managePaneContainer"><div class="p-4 text-center text-muted">Memuat panel manajemen...</div></div></div>
    </div>
    <script>
        window.CHANNEL_ADMIN_BOOT = {
            channel: @json($channel),
            apiBase: @json(url('/api/v1/admin/chat/' . $channel)),
            picName: @json($meta['pic_name']),
            kursSar: @json((float) $kursSar)
        };
    </script>
    <script src="{{ asset('js/channel_chat_admin.js') }}?v=20261217d"></script>
</body>
</html>
