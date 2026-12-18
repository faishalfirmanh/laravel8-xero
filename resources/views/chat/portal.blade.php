<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $chConfig = [
            'hotel' => [
                'page_title'  => 'CS Hotel An Namiroh — PT. An Namiroh Travelindo',
                'header_name' => 'CS Hotel — PT. An Namiroh Travelindo',
                'icon'        => 'fa-hotel',
                'pic'         => 'Admin Hotel',
                'placeholder' => 'Ketik pesan, misal: Harga hotel Makkah atau Cek grup...',
                'modal_title' => 'Cek Cepat & Estimasi Hotel Only',
            ],
            'ticketonly' => [
                'page_title'  => 'CS Ticket Only — PT. An Namiroh Travelindo',
                'header_name' => 'CS Ticket Only — PT. An Namiroh Travelindo',
                'icon'        => 'fa-plane-departure',
                'pic'         => 'Admin Tiket',
                'placeholder' => 'Ketik pesan, misal: Harga tiket Lion SUB 35 pax...',
                'modal_title' => 'Cek Cepat Tarif & Seat Ticket Only',
            ],
            'b2b' => [
                'page_title'  => 'CS B2B Paket Umroh — PT. An Namiroh Travelindo',
                'header_name' => 'CS B2B Paket Umroh — PT. An Namiroh Travelindo',
                'icon'        => 'fa-handshake',
                'pic'         => 'Admin B2B',
                'placeholder' => 'Ketik pesan, misal: Hitung 35 pax Lion SUB 12 hari...',
                'modal_title' => 'Kalkulator Cepat Paket Request B2B 1448 H',
            ],
        ][$channel] ?? [
            'page_title'  => 'CS An Namiroh',
            'header_name' => 'CS An Namiroh',
            'icon'        => 'fa-comments',
            'pic'         => 'Admin',
            'placeholder' => 'Ketik pesan Anda...',
            'modal_title' => 'Kalkulator Cepat',
        ];
    @endphp
    <title>{{ $chConfig['page_title'] }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/visa_chat.css') }}?v=20261217" rel="stylesheet">
    <link href="{{ asset('css/web_chat_cards.css') }}?v=20261217" rel="stylesheet">
</head>
<body class="visa-public-body">
    <div class="chat-app-wrap">
        <div class="chat-header">
            <div class="d-flex align-items-center gap-2">
                <div class="chat-avatar"><i class="fa-solid {{ $chConfig['icon'] }}"></i></div>
                <div>
                    <div class="fw-bold" style="font-size:14px;">{{ $chConfig['header_name'] }}</div>
                    <div id="statusSub" style="font-size:11.5px; opacity:0.9;">Online · Otomatis + {{ $chConfig['pic'] }} · Kurs SAR Rp {{ number_format((float)($channelMeta['kurs_sar'] ?? 4900), 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#calcModal" title="{{ $chConfig['modal_title'] }}"><i class="fa-solid fa-calculator"></i></button>
                <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#identityModal" title="Isi Nama & No. WA"><i class="fa-solid fa-user-pen"></i></button>
            </div>
        </div>

        <div class="chat-messages" id="chatMessages"></div>

        <div class="quick-replies-bar" id="quickChipsBar">
            @foreach(($channelMeta['quick_chips'] ?? []) as $chip)
                <button type="button" class="qr-btn q-chip" data-prompt="{{ $chip }}">{{ $chip }}</button>
            @endforeach
        </div>

        <form class="chat-composer" id="chatForm">
            <input type="text" id="chatInput" class="form-control" placeholder="{{ $chConfig['placeholder'] }}" autocomplete="off">
            <button type="submit" class="send-btn" id="btnSend"><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    </div>

    @include('chat.partials.modal_tools', ['chConfig' => $chConfig])

    <div class="toast-pop" id="toastBox">Disalin!</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.WEB_CHAT_CONFIG = {
            channel: @json($channel),
            apiBase: @json(url('/api/chat')),
            isInternal: @json((bool) $isInternal),
            picName: @json($chConfig['pic']),
            kursSar: @json((float) ($channelMeta['kurs_sar'] ?? 4900)),
            meta: @json($channelMeta)
        };
    </script>
    <script src="{{ asset('js/web_chat_portal.js') }}?v=20261217d"></script>
</body>
</html>
