<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.6/css/dataTables.dataTables.css" />
    <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css" />
    <style>
        /* Styling tambahan agar dropzone menyatu dengan desain Xero Anda */
        #buktiDropzone {
            border: 2px dashed #1ab394;
            border-radius: 5px;
            background: #f4fdf9;
            min-height: 120px;
            padding: 10px;
            cursor: pointer;
        }
        #buktiDropzone .dz-message {
            color: #1ab394;
            font-weight: 600;
            font-size: 14px;
            margin: 2em 0;
        }
    </style>
    <style>
    #toast-tagihan-container {
        position: fixed;
        top: 18px;
        right: 18px;
        z-index: 9999;
        min-width: 340px;
        max-width: 420px;
    }

    .toast-tagihan {
        background: #c0392b;
        color: #fff;
        border-radius: 8px;
        padding: 14px 16px;
        box-shadow: 0 4px 18px rgba(0,0,0,0.25);
        display: flex;
        animation: slideInToast 0.35s ease;
        font-size: 13px;
        line-height: 1.5;
        width: 100%;
    }

    @keyframes slideInToast {
        from { opacity: 0; transform: translateX(60px); }
        to   { opacity: 1; transform: translateX(0); }
    }

    .toast-icon {
        font-size: 18px;
        background: rgba(255,255,255,0.18);
        border-radius: 50%;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .toast-close {
        background: none;
        border: none;
        color: rgba(255,255,255,0.8);
        font-size: 18px;
        cursor: pointer;
        padding: 0;
        line-height: 1;
    }
    .toast-close:hover { color: #fff; }

    /* Section per grup (hari ini / 3 hari) */
    .toast-section-label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
        font-size: 12.5px;
    }

    .toast-badge {
        background: rgba(255,255,255,0.25);
        border-radius: 20px;
        padding: 1px 8px;
        font-size: 11px;
        font-weight: 700;
    }

    .toast-toggle-btn {
        margin-left: auto;
        background: rgba(255,255,255,0.2);
        border: 1px solid rgba(255,255,255,0.45);
        color: #fff;
        border-radius: 4px;
        padding: 2px 9px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }
    .toast-toggle-btn:hover { background: rgba(255,255,255,0.35); }

    /* List invoice expand */
    .toast-inv-list {
        display: none;
        margin: 6px 0 0 0;
        padding: 6px 0 0 0;
        border-top: 1px solid rgba(255,255,255,0.2);
        font-size: 11.5px;
        max-height: 150px;
        overflow-y: auto;
        list-style: none;
    }
    .toast-inv-list.open { display: block; }
    .toast-inv-list li {
        padding: 3px 0;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        opacity: 0.92;
    }
    .toast-inv-list li:last-child { border-bottom: none; }
   
    </style>
</head>
<body>

    <div class="d-flex" id="wrapper">
        @include('layouts.navbar')

        <div id="page-content-wrapper" class="w-100">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <span class="navbar-brand mb-0 h1">Admin Panel</span>
            </nav>

            <div class="container-fluid mt-4">
                @yield('content')
            </div>
        </div>
    </div>

    <div id="toast-tagihan-container"></div>
    <!-- Modal Login -->
    <div class="modal fade" id="loginModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Login Admin</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <form id="loginForm">
                        @csrf

                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            Login
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>


    @include('layouts.footer')

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.js"></script>
     <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
   <script src="{{ asset('assets/js/main.js') }}?v={{ filemtime(public_path('assets/js/main.js')) }}"></script>
    <script>
        $("#loginForm").on("submit", function(e){
                e.preventDefault();
                const param_send = {
                    email: $('input[name="email"]').val(),
                    password: $('input[name="password"]').val()
                };
                //console.log('login--',$(this).serialize())
            ajaxRequest( `{{ route('login') }}`,'POST',param_send, null)
                .then(response =>{
                    //console.log('sss',response)
                    if(response.status == 200){
                        //console.log(response.access_token)
                        localStorage.setItem('token', response.data.access_token);
                        localStorage.setItem('user_menu', JSON.stringify(response.data.menu));
                        Swal.fire({
                            title: "Login sukses",
                            text: "Berhasil Login",
                            icon: "success"
                        });
                        window.location.reload();
                    }else{
                        const msg = (response && response.data && response.data.message) ? response.data.message : (response.statusText || 'Terjadi kesalahan.');
                        Swal.fire('Gagal!', msg, 'error');
                    }
                    $("#loginModal").modal("hide")
                })
                .catch((err)=>{
                    const msg = (err && err.error && err.error.message) ? err.error.message : (err && err.message ? err.message : 'Email atau Password salah.');
                    Swal.fire('Gagal!', msg, 'error');
                    //console.log('error select2 invoice',err);
                    $("#loginModal").modal("hide")
                })
        })

        $("#logout_btn").on("click", function(e){
            $.ajax({
                url: `{{ route('logout') }}`,
                type: 'post',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('token')}`,
                    'Accept': 'application/json'
                },
                success: function (response) {
                    //console.log(response);
                    if(response.status == "success"){
                        localStorage.removeItem("token");
                        localStorage.removeItem("user_menu");
                        Swal.fire({
                            title: "Logout sukses",
                            text: "Berhasil logout",
                            icon: "success"
                        });
                    }
                },
                error: function (xhr) {
                    console.error(xhr.responseText);
                }
            });
                        //    ajaxRequest( `{{ route('login') }}`,'POST',localStorage.getItem('token'), null)
            //     .then(response =>{
                    // if(response.status == 200){

                    //     Swal.fire({
                    //         title: "Login sukses",
                    //         text: "Berhasil Login",
                    //         icon: "success"
                    //     });
                    // }
            //     })
            //     .catch((err)=>{
            //         Swal.fire('Gagal!', err.message || 'Terjadi kesalahan.', 'error');
            //     })
        })

      function renderToastGabungan(countNow, count3, listNow, list3Days) {
        // Hindari duplikat — hapus toast lama jika ada
        const existing = document.getElementById('toast-tagihan-main');
        if (existing) existing.remove();
        // Build section "Hari Ini"
        let sectionHariIni = '';
        if (countNow > 0) {
            let liHariIni = listNow.map(function (inv) {
                const noInv = inv.invoice_number || inv.InvoiceNumber || inv.invoice_id || inv.id || '-';
                const nama  = inv.contact_name   || inv.ContactName   || inv.name       || '';
                return '<li>📄 <strong>' + noInv + '</strong>' + (nama ? ' &mdash; ' + nama : '') + '</li>';
            }).join('');

            sectionHariIni = `
            <div class="toast-section">
                <div class="toast-section-label">
                    🔴 Jatuh Tempo Hari Ini
                    <span class="toast-badge">${countNow}</span>
                    <button class="toast-toggle-btn" onclick="toggleSection('inv-now-list', this)">Detail</button>
                </div>
                <ul class="toast-inv-list" id="inv-now-list">${liHariIni}</ul>
            </div>`;
        }

        // Build section "3 Hari ke Depan"
        let section3Hari = '';
        if (count3 > 0) {
            let li3Hari = list3Days.map(function (inv) {
                const noInv = inv.invoice_number || inv.InvoiceNumber || inv.invoice_id || inv.id || '-';
                const nama  = inv.contact_name   || inv.ContactName   || inv.name       || '';
                return '<li>📄 <strong>' + noInv + '</strong>' + (nama ? ' &mdash; ' + nama : '') + '</li>';
            }).join('');

            section3Hari = `
            <div class="toast-section" ${countNow > 0 ? 'style="margin-top:10px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.25)"' : ''}>
                <div class="toast-section-label">
                    🟡 3 Hari ke Depan
                    <span class="toast-badge">${count3}</span>
                    <button class="toast-toggle-btn" onclick="toggleSection('inv-3days-list', this)">Detail</button>
                </div>
                <ul class="toast-inv-list" id="inv-3days-list">${li3Hari}</ul>
            </div>`;
        }

        const html = `
        <div class="toast-tagihan" id="toast-tagihan-main">
            <div style="width:100%">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                    <div style="display:flex;align-items:center;gap:8px">
                        <div class="toast-icon">⚠️</div>
                        <strong style="font-size:13px">Notifikasi Tagihan</strong>
                    </div>
                    <button class="toast-close" onclick="closeToastMain()" title="Tutup">&times;</button>
                </div>
                ${sectionHariIni}
                ${section3Hari}
            </div>
        </div>`;

        document.getElementById('toast-tagihan-container').insertAdjacentHTML('beforeend', html);
    }

    // ── Toggle list invoice per section ─────────────────────────
    window.toggleSection = function (listId, btn) {
        const el = document.getElementById(listId);
        if (!el) return;
        const isOpen = el.classList.toggle('open');
        btn.textContent = isOpen ? 'Tutup' : 'Detail';
    };

    // ── Close toast utama ────────────────────────────────────────
    window.closeToastMain = function () {
        const el = document.getElementById('toast-tagihan-main');
        if (!el) return;
        el.style.transition = 'opacity 0.3s';
        el.style.opacity    = '0';
        setTimeout(function () { el.remove(); }, 320);
    };

    // ── Panggil API — guard agar hanya 1x ───────────────────────
    var _cekTagihanDone = false;
    var CEK_TAGIHAN_KEY = 'cek_tagihan_last_run';
    var CEK_TAGIHAN_INTERVAL = 3 * 60 * 60 * 1000; // 3 jam (ms)

    function cekTagihan() {
        if (_cekTagihanDone) return;
        _cekTagihanDone = true;

        const token = localStorage.getItem('token');
        if (!token) return;

        // Batasi: maksimal 1x per 3 jam
        const now  = Date.now();
        const last = parseInt(localStorage.getItem(CEK_TAGIHAN_KEY), 10) || 0;
        if (last && now >= last && (now - last) < CEK_TAGIHAN_INTERVAL) return;

        // Kunci langsung supaya halaman/tab lain yang terbuka bersamaan tidak ikut memanggil
        localStorage.setItem(CEK_TAGIHAN_KEY, String(now));

        ajaxRequest(
            `{{ route('cek_tagihan') }}`,
            'GET',
            {'key':'TubrukGajah2019'},
            token
        )
        .then(function (res) {
            if (res.status !== 200 || !res.data) {
                localStorage.removeItem(CEK_TAGIHAN_KEY); // gagal -> boleh dicoba lagi di load berikutnya
                return;
            }

            const d         = res.data.data || res.data;
            const countNow  = d.count_now  || 0;
            const count3    = d.count_3    || 0;
            const listNow   = d.list_now   || [];
            const list3Days = d.list_3days || [];

            // Hanya tampilkan jika minimal salah satu ada data
            if (countNow > 0 || count3 > 0) {
                renderToastGabungan(countNow, count3, listNow, list3Days);
            }
        })
        .catch(function (err) {
            localStorage.removeItem(CEK_TAGIHAN_KEY); // error jaringan/server -> jangan kunci 3 jam
            console.warn('[cekTagihan] gagal:', err);
        });
    }

    // ── Jalankan sekali saat load ────────────────────────────────
    window.addEventListener('load', function () {
        setTimeout(cekTagihan, 1000);
    });

        
    </script>

    @stack('scripts')
</body>
</html>
