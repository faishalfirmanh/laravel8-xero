<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Layanan Visa Umroh — {{ $companyName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/visa_chat.css') }}?v=20261217" rel="stylesheet">
</head>
<body class="visa-public-body">
    <div class="chat-app-wrap">
        <div class="chat-header">
            <div class="d-flex align-items-center gap-2">
                <div class="chat-avatar"><i class="fa-solid fa-kaaba"></i></div>
                <div>
                    <div class="fw-bold" style="font-size:14.5px;">CS Visa Umroh — {{ $companyName }}</div>
                    <div id="statusSub" style="font-size:11.5px; opacity:0.9;">Online · Otomatis + Admin {{ $picName }}</div>
                </div>
            </div>
            <div class="d-flex gap-1">
                <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#calcModal" title="Kalkulator Cepat"><i class="fa-solid fa-calculator"></i></button>
                <button class="btn btn-sm btn-outline-light" id="btnIdentity" title="Isi Nama & WA"><i class="fa-solid fa-user-pen"></i></button>
            </div>
        </div>

        <div class="chat-messages" id="chatMessages"></div>
        <div class="quick-replies-bar" id="quickRepliesBar"></div>

        <form class="chat-composer" id="chatForm">
            <input type="text" id="chatInput" class="form-control" placeholder="Ketik pesan, misal: Visa + bus 35 pax..." autocomplete="off">
            <button type="submit" class="send-btn" id="btnSend"><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    </div>

    <div class="modal fade" id="calcModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white py-2">
                    <h6 class="modal-title fw-bold"><i class="fa-solid fa-calculator me-1"></i>Kalkulator Cepat Visa Umroh 1448 H</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Jenis Layanan</label>
                        <select id="calcService" class="form-select form-select-sm">
                            <option value="visa_only">Visa Only</option>
                            <option value="visa_bus">Visa + Bus (15–50 pax)</option>
                            <option value="visa_brn">Visa + BRN (Makkah / Madinah)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Jumlah Pax</label>
                        <input type="number" id="calcPax" class="form-control form-control-sm" value="2" min="1" max="500">
                    </div>
                    <div id="calcBrnBox" class="row g-2 mb-2 d-none">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Hari BRN Makkah</label>
                            <input type="number" id="calcMakkah" class="form-control form-control-sm" value="4" min="0" max="60">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Hari BRN Madinah</label>
                            <input type="number" id="calcMadinah" class="form-control form-control-sm" value="3" min="0" max="60">
                        </div>
                        <div class="col-12 small text-muted">2 kota = 5 SAR/pax/hari per kota · 1 kota saja = 10 SAR/pax/hari</div>
                    </div>
                    <div id="calcPreview" class="alert alert-light border small mb-0 d-none"></div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-outline-success btn-sm" id="btnRunCalc">Hitung</button>
                    <button type="button" class="btn btn-success btn-sm" id="btnSendCalcToChat">Kirim ke Chat</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.VISA_PUBLIC_BOOT = {
            apiBase: "{{ url('/api/v1/chat/visa') }}",
            picName: @json($picName),
            picPhone: @json($picPhone)
        };
    </script>
    <script src="{{ asset('js/visa_public.js') }}?v=20261217"></script>
</body>
</html>
