(function () {
    'use strict';

    var BOOT = window.CHANNEL_ADMIN_BOOT || { channel: 'b2b', apiBase: '/api/v1/admin/chat/b2b', picName: 'Admin' };
    var LS_OPEN = 'an_ch_admin_open_' + BOOT.channel;
    var LS_WIDTH = 'an_ch_admin_width_' + BOOT.channel;

    var queueItems = [];
    var openColumns = new Map();

    var $deck = document.getElementById('chatColumnsDeck');
    var $emptyDeck = document.getElementById('emptyDeckBox');
    var $queueList = document.getElementById('queueList');
    var $badgeOpen = document.getElementById('openColumnsBadge');

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function rp(n) { return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID'); }
    function fmtWa(raw) { return esc(raw).replace(/\*([^*]+)\*/g, '<strong>$1</strong>').replace(/_([^_]+)_/g, '<em>$1</em>'); }

    function saveOpenTokens() {
        try { localStorage.setItem(LS_OPEN, JSON.stringify(Array.from(openColumns.keys()))); } catch (e) {}
    }

    function updateDeckMeta() {
        var cnt = openColumns.size;
        if ($badgeOpen) $badgeOpen.textContent = cnt + ' Chat Terbuka';
        if ($emptyDeck) $emptyDeck.style.display = cnt === 0 ? 'block' : 'none';
        document.querySelectorAll('.queue-item').forEach(function (el) {
            el.classList.toggle('is-open', openColumns.has(el.getAttribute('data-token')));
        });
    }

    function statusBadge(st) {
        var map = {
            new: ['bg-secondary', 'Baru'], quoted: ['bg-info text-dark', 'Quoted'],
            negotiating: ['bg-warning text-dark', 'Nego'], handed_off: ['bg-danger', 'Butuh Admin'],
            confirmed: ['bg-success', 'Confirmed'], cancelled: ['bg-dark', 'Batal']
        };
        var m = map[st] || ['bg-secondary', st || 'Baru'];
        return '<span class="badge ' + m[0] + '">' + m[1] + '</span>';
    }

    async function fetchQueue() {
        var st = document.getElementById('filterStatus').value;
        var md = document.getElementById('filterMode').value;
        var kw = document.getElementById('queueSearch').value.trim();
        var url = BOOT.apiBase + '/sessions?status=' + encodeURIComponent(st) + '&mode=' + encodeURIComponent(md) + '&search=' + encodeURIComponent(kw);
        try {
            var res = await fetch(url);
            var data = await res.json();
            if (!data.status) return;
            queueItems = data.sessions || [];
            document.getElementById('statTotal').textContent = (data.stats && data.stats.total) || queueItems.length;
            renderQueue();
        } catch (e) {}
    }

    function renderQueue() {
        if (!queueItems.length) {
            $queueList.innerHTML = '<div class="p-3 text-center text-muted small">Belum ada percakapan.<br>Klik <b>+ Simulasi</b> atau buka Web Chat Publik.</div>';
            return;
        }
        $queueList.innerHTML = queueItems.map(function (it) {
            var openCls = openColumns.has(it.session_token) ? ' is-open' : '';
            var modeTag = it.human_takeover ? '<span class="badge bg-primary">Admin</span>' : '<span class="badge bg-light text-dark border">Bot</span>';
            var unread = it.unread_admin_count > 0 ? '<span class="badge rounded-pill bg-danger">' + it.unread_admin_count + '</span>' : '';
            return '<div class="queue-item' + openCls + '" data-token="' + esc(it.session_token) + '">'
                + '<div class="d-flex justify-content-between align-items-center mb-1">'
                + '<div class="fw-bold text-truncate"><i class="fa-solid fa-globe text-primary me-1"></i>' + esc(it.customer_name) + '</div>'
                + '<div class="d-flex gap-1 align-items-center">' + unread + '<small class="text-muted">' + esc(it.last_message_at) + '</small></div></div>'
                + '<div class="d-flex gap-1 mb-1">' + statusBadge(it.status) + modeTag + '</div>'
                + '<div class="queue-preview">' + esc(it.last_message_preview || '') + '</div></div>';
        }).join('');

        $queueList.querySelectorAll('.queue-item').forEach(function (el) {
            el.addEventListener('click', function () { openChatColumn(el.getAttribute('data-token'), true); });
        });
    }

    function buildColumnElement(token, sess) {
        var col = document.createElement('div');
        col.className = 'chat-column';
        col.setAttribute('data-col-token', token);
        var name = (sess && sess.customer_name) || 'Tamu';
        var phone = (sess && sess.customer_phone) || '';
        var waHref = phone ? ('https://wa.me/' + phone.replace(/[^0-9]/g, '').replace(/^0/, '62')) : '';

        col.innerHTML = ''
            + '<div class="chat-col-header">'
            + '  <div class="d-flex justify-content-between align-items-start gap-1">'
            + '    <div class="text-truncate">'
            + '      <div class="fw-bold text-truncate col-cust-name">' + esc(name) + '</div>'
            + '      <div style="font-size:11px;opacity:.85;"><span class="badge bg-info text-dark"><i class="fa-solid fa-globe"></i> Web</span> <span class="col-cust-phone">' + esc(phone || token.slice(0, 14)) + '</span></div>'
            + '    </div>'
            + '    <div class="d-flex align-items-center gap-1">'
            + (waHref ? '<a href="' + esc(waHref) + '" target="_blank" class="btn btn-xs btn-success py-0 px-1" title="Buka WA"><i class="fa-brands fa-whatsapp"></i></a>' : '')
            + '      <button class="btn btn-xs btn-outline-light py-0 px-1 btn-col-close" title="Tutup"><i class="fa-solid fa-xmark"></i></button>'
            + '    </div></div></div>'
            + '<div class="chat-col-subbar">'
            + '  <select class="form-select form-select-sm col-status-sel" style="width:125px;font-size:11px;padding:2px 6px;">'
            + '    <option value="new">Baru</option><option value="quoted">Sudah Quote</option>'
            + '    <option value="negotiating">Negosiasi</option><option value="handed_off">Butuh Admin</option>'
            + '    <option value="confirmed">Confirmed</option><option value="cancelled">Batal</option>'
            + '  </select>'
            + '  <div class="form-check form-switch mb-0 d-flex align-items-center gap-1">'
            + '    <input class="form-check-input col-takeover-chk" type="checkbox" style="cursor:pointer;">'
            + '    <label class="form-check-label small fw-semibold col-mode-lbl">Bot Auto</label>'
            + '  </div></div>'
            + '<div class="chat-col-messages"></div>'
            + '<div class="chat-col-footer">'
            + '  <div class="quick-chip-bar">'
            + (BOOT.channel === 'hotel'
                ? '<button type="button" class="quick-chip" data-qr="Waalaikumsalam nggih Bapak/Ibu, saya cek dulu ketersediaan & harga terbarunya ngge 🙏">Cek Ketersediaan</button><button type="button" class="quick-chip" data-qr="Alhamdulillah available nggih, berikut harga terbarunya. Pripun apakah berkenan?">Available</button><button type="button" class="quick-chip" data-qr="Baik Bapak/Ibu, saya terbitkan invoicenya dulu ngge. Dibantu pembayarannya nanti langsung kami ajukan hotelnya 🙏">Terbitkan Inv</button><button type="button" class="quick-chip" data-qr="Mohon dibantu share schedule flight & manifest jamaahnya untuk kami setorkan ke hotel ngge 🙏">Minta Manifest</button>'
                : (BOOT.channel === 'ticketonly'
                    ? '<button type="button" class="quick-chip" data-qr="Baik, kami cek dulu ketersediaan seat & PNR terbarunya ya.">Cek Seat/PNR</button><button type="button" class="quick-chip" data-qr="Seat tersedia, DP block seat Rp 3.000.000/pax untuk penguncian.">Info DP Seat</button><button type="button" class="quick-chip" data-qr="Invoice tiket sudah kami cek, silakan lanjutkan pelunasan.">Konfirmasi Inv</button>'
                    : '<button type="button" class="quick-chip" data-qr="Baik, estimasi paket sudah kami terima. Ada penyesuaian hotel/maskapai?">Follow-up Quote</button><button type="button" class="quick-chip" data-qr="Untuk lock seat & harga, DP block seat Rp 3.000.000/pax ya Bapak/Ibu.">Info DP B2B</button><button type="button" class="quick-chip" data-qr="Siap, kami bantu hitung ulang harga spesial grup Anda.">Nego Harga</button>'))
            + '  </div>'
            + '  <div class="input-group input-group-sm">'
            + '    <input type="text" class="form-control col-reply-inp" placeholder="Balas langsung sebagai Admin (auto Takeover)...">'
            + '    <button class="btn btn-success col-reply-btn"><i class="fa-solid fa-paper-plane"></i></button>'
            + '  </div>'
            + '</div>';

        col.querySelector('.btn-col-close').addEventListener('click', function () {
            openColumns.delete(token);
            col.remove();
            saveOpenTokens();
            updateDeckMeta();
        });

        col.querySelector('.col-status-sel').addEventListener('change', async function (e) {
            await fetch(BOOT.apiBase + '/sessions/' + encodeURIComponent(token) + '/status', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ status: e.target.value })
            });
            fetchQueue();
        });

        col.querySelector('.col-takeover-chk').addEventListener('change', async function (e) {
            var res = await fetch(BOOT.apiBase + '/sessions/' + encodeURIComponent(token) + '/takeover', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ human_takeover: e.target.checked, admin_name: BOOT.picName })
            });
            var data = await res.json();
            if (data.status && data.session) syncColHeader(col, data.session);
            fetchQueue();
        });

        var inp = col.querySelector('.col-reply-inp');
        var sendFn = async function () {
            var txt = inp.value.trim();
            if (!txt) return;
            inp.value = '';
            var res = await fetch(BOOT.apiBase + '/sessions/' + encodeURIComponent(token) + '/reply', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: txt, admin_name: BOOT.picName })
            });
            var data = await res.json();
            if (data.status) {
                var entry = openColumns.get(token);
                if (data.session) syncColHeader(col, data.session);
                if (data.message && entry) {
                    appendColMessages(entry, [data.message]);
                }
                fetchQueue();
            }
        };
        col.querySelector('.col-reply-btn').addEventListener('click', sendFn);
        inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); sendFn(); } });
        col.querySelectorAll('.quick-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                inp.value = chip.getAttribute('data-qr') || '';
                inp.focus();
            });
        });

        return col;
    }

    function syncColHeader(col, s) {
        if (!s) return;
        col.querySelector('.col-cust-name').textContent = s.customer_name || 'Tamu';
        var sel = col.querySelector('.col-status-sel');
        if (sel) sel.value = s.status || 'new';
        var chk = col.querySelector('.col-takeover-chk');
        var lbl = col.querySelector('.col-mode-lbl');
        if (chk) chk.checked = !!s.human_takeover;
        if (lbl) {
            lbl.textContent = s.human_takeover ? 'Admin Takeover' : 'Bot Auto';
            lbl.className = 'form-check-label small fw-semibold col-mode-lbl ' + (s.human_takeover ? 'text-primary' : 'text-success');
        }
    }

    function formatPayloadPreview(p) {
        if (!p || !p.type) return '';
        if (p.type === 'b2b_quotation' && p.quotation) {
            var q = p.quotation;
            return '<div class="mt-1 p-2 rounded bg-white border small"><b>QUAD: ' + rp(q.price_quad_idr) + '</b> · TPL +' + rp(q.upgrade_triple_idr) + ' · DBL +' + rp(q.upgrade_double_idr) + '<br>' + esc(q.pax_per_bus) + 'p/' + esc(q.duration_days) + 'H · ' + esc(q.airline_route) + '<br>' + esc(q.hotel_1_name) + ' (' + esc(q.hotel_1_nights) + 'N) + ' + esc(q.hotel_2_name) + ' (' + esc(q.hotel_2_nights) + 'N)</div>';
        }
        if (p.type === 'hotel_sales_quote' && p.quote) {
            var hq = p.quote;
            return '<div class="mt-1 p-2 rounded bg-white border small"><b>' + esc(hq.hotel_name) + '</b> (' + esc(hq.rooms_qty) + ' ' + esc(hq.room_type) + ' ' + esc(hq.meal_plan) + ' × ' + esc(hq.nights) + 'N)<br>Rate: <b>SAR ' + esc(hq.final_rate_sar || hq.rate_per_night_sar) + '</b> · Total: <b>SAR ' + esc(hq.total_sar) + '</b> (' + rp(hq.total_idr) + ')</div>';
        }
        if (p.type === 'hotel_order_confirmed' && p.order) {
            var ho = p.order;
            return '<div class="mt-1 p-2 rounded bg-warning-subtle border border-warning small"><b>✅ ORDER #ORD-' + esc(ho.id) + ' (Pending Invoice)</b><br>' + esc(ho.hotel_name) + ' · ' + esc(ho.rooms_qty) + ' ' + esc(ho.room_type) + ' ' + esc(ho.meal_plan) + ' × ' + esc(ho.nights) + 'N · Total SAR ' + esc(ho.total_sar) + '</div>';
        }
        if (p.type === 'hotel_daily_wa' && p.report) {
            return '<div class="mt-1 p-2 rounded bg-dark text-light font-monospace" style="font-size:10.5px;max-height:150px;overflow-y:auto;white-space:pre-wrap;">' + esc(p.report) + '</div>';
        }
        if (p.type === 'hotel_rates' && p.rates && p.rates.items && p.rates.items.length) {
            var hLines = p.rates.items.slice(0, 5).map(function (it) {
                return '• <b>' + esc(it.hotel_name) + '</b> (' + esc(it.city) + '): Q ' + it.rate_quad_sar + ' SAR → <b>' + rp(it.estimate_idr) + '</b>';
            }).join('<br>');
            return '<div class="mt-1 p-2 rounded bg-white border small">' + hLines + '</div>';
        }
        if (p.type === 'hotel_groups' && p.groups && p.groups.length) {
            var gLines = p.groups.slice(0, 4).map(function (g) {
                return '• <b>' + esc(g.group_name) + '</b> (' + esc(g.departure_date || '-') + ', ' + esc(g.total_pax) + 'p)';
            }).join('<br>');
            return '<div class="mt-1 p-2 rounded bg-white border small">' + gLines + '</div>';
        }
        if (p.type === 'ticket_rates' && p.rates && p.rates.length) {
            var tLines = p.rates.slice(0, 5).map(function (r) {
                return '• <b>' + esc(r.airline_name) + '</b> ' + esc(r.origin_airport || '') + ' (' + esc(r.period_label || '-') + '): <b>' + rp(r.sell_price_idr) + '</b>';
            }).join('<br>');
            return '<div class="mt-1 p-2 rounded bg-white border small">' + tLines + '</div>';
        }
        if (p.type === 'ticket_invoices' && p.invoices && p.invoices.length) {
            var iLines = p.invoices.slice(0, 4).map(function (inv) {
                return '• <b>' + esc(inv.invoice_number) + '</b> (' + esc(inv.status_label) + ') · Total ' + rp(inv.invoice_total) + ' · Sisa ' + rp(inv.remaining_due);
            }).join('<br>');
            return '<div class="mt-1 p-2 rounded bg-white border small">' + iLines + '</div>';
        }
        return '';
    }

    function appendColMessages(entry, msgs) {
        if (!msgs || !msgs.length) return;
        var box = entry.el.querySelector('.chat-col-messages');
        var nearBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 90;
        msgs.forEach(function (m) {
            if (entry.renderedIds.has(m.id)) return;
            entry.renderedIds.add(m.id);
            if (Number(m.id) > entry.lastMsgId) entry.lastMsgId = Number(m.id);

            var row = document.createElement('div');
            var cls = m.sender === 'user' ? 'from-user' : (m.sender === 'admin' ? 'from-admin' : 'from-bot');
            row.className = 'msg-row ' + cls;
            var tag = m.sender === 'admin' ? '<div class="small fw-bold text-primary mb-1"><i class="fa-solid fa-user-tie me-1"></i>' + esc((m.payload && m.payload.admin_name) || BOOT.picName) + '</div>' : '';
            var extraHtml = m.sender === 'bot' ? formatPayloadPreview(m.payload) : '';
            row.innerHTML = '<div class="msg-bubble">' + tag + fmtWa(m.message_text || '') + extraHtml + '<div class="msg-meta">' + esc(m.created_at || '') + '</div></div>';
            box.appendChild(row);
        });
        if (nearBottom) box.scrollTop = box.scrollHeight;
    }

    async function loadColumnMessages(token, isPoll) {
        var entry = openColumns.get(token);
        if (!entry) return;
        try {
            var url = BOOT.apiBase + '/sessions/' + encodeURIComponent(token) + '/messages' + (isPoll && entry.lastMsgId > 0 ? ('?after_id=' + entry.lastMsgId) : '');
            var res = await fetch(url);
            var data = await res.json();
            if (!data.status) return;
            if (data.session) {
                entry.session = data.session;
                syncColHeader(entry.el, data.session);
            }
            if (data.messages && data.messages.length) {
                appendColMessages(entry, data.messages);
            }
        } catch (e) {}
    }

    async function openChatColumn(token, focusCol) {
        if (openColumns.has(token)) {
            if (focusCol) openColumns.get(token).el.scrollIntoView({ behavior: 'smooth', inline: 'center' });
            return;
        }
        var found = queueItems.find(function (x) { return x.session_token === token; }) || null;
        var col = buildColumnElement(token, found);
        $deck.appendChild(col);
        var entry = { token: token, el: col, lastMsgId: 0, renderedIds: new Set(), session: found };
        openColumns.set(token, entry);
        syncColHeader(col, found);
        saveOpenTokens();
        updateDeckMeta();
        if (focusCol) col.scrollIntoView({ behavior: 'smooth', inline: 'end' });
        await loadColumnMessages(token, false);
        fetchQueue();
    }

    async function createDemo() {
        var res = await fetch(BOOT.apiBase + '/demo-session', { method: 'POST', headers: { 'Content-Type': 'application/json' } });
        var data = await res.json();
        if (data.status && data.session) {
            await fetchQueue();
            openChatColumn(data.session.session_token, true);
        }
    }

    // Topbar pane switcher
    document.querySelectorAll('.topbar-nav [data-pane]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.topbar-nav [data-pane]').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            var target = btn.getAttribute('data-pane');
            document.querySelectorAll('.main-pane').forEach(function (p) { p.classList.toggle('active', p.id === target); });
            if (target === 'pane-manage') loadManagePane();
        });
    });

    // Sidebar & deck controls
    document.getElementById('btnToggleSidebar').addEventListener('click', function () {
        document.getElementById('queueSidebar').classList.toggle('collapsed');
    });
    document.getElementById('filterStatus').addEventListener('change', fetchQueue);
    document.getElementById('filterMode').addEventListener('change', fetchQueue);
    document.getElementById('queueSearch').addEventListener('input', fetchQueue);
    document.getElementById('btnRefreshNow').addEventListener('click', function () {
        fetchQueue();
        openColumns.forEach(function (_, t) { loadColumnMessages(t, true); });
    });
    document.getElementById('btnNewDemo').addEventListener('click', createDemo);
    document.getElementById('btnEmptyNewDemo').addEventListener('click', createDemo);
    var openAllFn = function () { queueItems.slice(0, 12).forEach(function (it) { openChatColumn(it.session_token, false); }); };
    document.getElementById('btnOpenAll').addEventListener('click', openAllFn);
    document.getElementById('btnEmptyOpenAll').addEventListener('click', openAllFn);
    document.getElementById('btnCloseAll').addEventListener('click', function () {
        openColumns.forEach(function (e) { e.el.remove(); });
        openColumns.clear();
        saveOpenTokens();
        updateDeckMeta();
    });

    var $range = document.getElementById('colWidthRange');
    var savedW = localStorage.getItem(LS_WIDTH);
    if (savedW) { $range.value = savedW; document.documentElement.style.setProperty('--col-width', savedW + 'px'); }
    $range.addEventListener('input', function () {
        document.documentElement.style.setProperty('--col-width', $range.value + 'px');
        localStorage.setItem(LS_WIDTH, $range.value);
    });

    async function loadManagePane(searchKw) {
        var box = document.getElementById('managePaneContainer');
        if (!box) return;
        box.innerHTML = '<div class="p-4 text-center text-muted">Memuat data manajemen...</div>';
        var url = BOOT.apiBase + '/manage' + (searchKw ? ('?search=' + encodeURIComponent(searchKw)) : '');
        var res = await fetch(url);
        var data = await res.json();
        if (!data.status) { box.innerHTML = '<div class="alert alert-danger">Gagal memuat data.</div>'; return; }

        if (BOOT.channel === 'b2b') { renderB2bManagePane(box, data); return; }
        if (BOOT.channel === 'hotel') { renderHotelManagePane(box, data); return; }
        renderTicketManagePane(box, data);
    }

    function renderB2bManagePane(box, data) {
        var cfgInputs = (data.configs || []).map(function (c) {
            return '<div class="mb-2 row align-items-center"><label class="col-7 small fw-semibold">' + esc(c.label) + ' <span class="text-muted">(' + esc(c.unit) + ')</span></label>'
                + '<div class="col-5"><input type="number" step="any" class="form-control form-control-sm b2b-cfg-inp" data-key="' + esc(c.config_key) + '" value="' + esc(c.numeric_value) + '"></div></div>';
        }).join('');
        var reqRows = (data.requests || []).map(function (r) {
            return '<tr><td><span class="badge ' + (r.source_sheet === 'chat' ? 'bg-primary' : 'bg-secondary') + '">' + esc(r.source_sheet) + '</span> #' + r.id + '</td>'
                + '<td><b>' + esc(r.agent_name) + '</b><br><small class="text-muted">' + esc(r.departure_label) + '</small></td>'
                + '<td>' + r.pax_per_bus + 'p/' + r.duration_days + 'H<br>' + esc(r.airline_route) + '</td>'
                + '<td>' + esc(r.hotel_1_name) + ' (' + r.hotel_1_nights + 'N)<br>' + esc(r.hotel_2_name) + ' (' + r.hotel_2_nights + 'N)</td>'
                + '<td><b>' + rp(r.price_quad_idr) + '</b><br><small class="text-success">Laba: ' + rp(r.profit_idr) + '</small></td>'
                + '<td><select class="form-select form-select-sm req-status-sel" data-id="' + r.id + '" style="width:105px;">'
                + ['draft', 'simulated', 'fix', 'cancelled'].map(function (st) { return '<option value="' + st + '"' + (r.status === st ? ' selected' : '') + '>' + st + '</option>'; }).join('')
                + '</select></td></tr>';
        }).join('');

        box.innerHTML = '<div class="row g-3">'
            + '<div class="col-lg-4"><div class="card shadow-sm border-0"><div class="card-header bg-dark text-white d-flex justify-content-between align-items-center"><span class="fw-bold">Parameter Biaya & Margin B2B</span><button class="btn btn-sm btn-success fw-bold" id="btnSaveB2bCfg">Simpan</button></div><div class="card-body" style="max-height:72vh;overflow-y:auto;">' + cfgInputs + '</div></div></div>'
            + '<div class="col-lg-8"><div class="card shadow-sm border-0"><div class="card-header bg-dark text-white fw-bold">Daftar Request B2B Masuk & Referensi Fix</div><div class="card-body p-0" style="max-height:72vh;overflow-y:auto;"><table class="table table-sm table-striped align-middle mb-0"><thead class="table-light sticky-top"><tr><th>Sumber</th><th>Agen / Tgl</th><th>Pax / Flight</th><th>Hotel</th><th>QUAD / Laba</th><th>Status</th></tr></thead><tbody>' + reqRows + '</tbody></table></div></div></div></div>';

        document.getElementById('btnSaveB2bCfg').addEventListener('click', async function () {
            var cfgs = {};
            box.querySelectorAll('.b2b-cfg-inp').forEach(function (el) { cfgs[el.getAttribute('data-key')] = el.value; });
            var r = await fetch(BOOT.apiBase + '/manage', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ configs: cfgs }) });
            var j = await r.json();
            Swal.fire(j.status ? 'Tersimpan' : 'Gagal', j.message || '', j.status ? 'success' : 'error');
        });
        box.querySelectorAll('.req-status-sel').forEach(function (sel) {
            sel.addEventListener('change', async function () {
                await fetch(BOOT.apiBase + '/manage', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ request_id: sel.getAttribute('data-id'), request_status: sel.value }) });
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Status request diperbarui', showConfirmButton: false, timer: 1500 });
            });
        });
    }

    function buildHotelOrdersHtml(orders) {
        var oRows = (orders || []).map(function (o) {
            return '<tr><td><b>#ORD-' + o.id + '</b><br><small>' + esc(o.order_type) + '</small></td>'
                + '<td><b>' + esc(o.customer_name || '-') + '</b><br><small>' + esc(o.customer_phone || '-') + '</small></td>'
                + '<td><b>' + esc(o.hotel_name) + '</b> (' + esc(o.city) + ')<br><small>' + esc(o.rooms_qty) + ' ' + esc(o.room_type) + ' ' + esc(o.meal_plan) + ' × ' + esc(o.nights) + 'N</small></td>'
                + '<td><b>SAR ' + Number(o.total_sar || 0).toLocaleString('id-ID') + '</b><br><small>' + rp(o.total_idr) + '</small></td>'
                + '<td><select class="form-select form-select-sm h-ord-st" data-id="' + o.id + '">'
                + ['deal_pending_invoice', 'invoiced', 'paid', 'negotiating', 'cancelled'].map(function (st) { return '<option value="' + st + '"' + (o.status === st ? ' selected' : '') + '>' + st + '</option>'; }).join('')
                + '</select></td></tr>';
        }).join('') || '<tr><td colspan="5" class="text-center text-muted py-2">Belum ada order masuk dari chat.</td></tr>';
        return '<div class="card shadow-sm border-0 mb-3"><div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center"><span class="fw-bold">Order Hotel Masuk (' + (orders || []).length + ')</span><a href="/travel/admin/transaksi/sales-inv-hotel" target="_blank" class="btn btn-sm btn-dark fw-bold">+ Terbitkan Invoice</a></div>'
            + '<div class="card-body p-0" style="max-height:30vh;overflow-y:auto;"><table class="table table-sm table-striped align-middle mb-0"><thead class="table-light sticky-top"><tr><th>Order</th><th>Customer</th><th>Hotel & Kamar</th><th>Total</th><th>Status</th></tr></thead><tbody>' + oRows + '</tbody></table></div></div>';
    }

    function renderHotelManagePane(box, data) {
        var rows = (data.offers || []).map(function (o) {
            return '<tr><td><b>' + esc(o.hotel_name) + '</b><br><small class="text-muted">' + esc(o.area_zone || '-') + ' · ' + esc(o.season_category || 'REGULER') + '</small></td>'
                + '<td><span class="badge bg-info text-dark">' + esc(o.city) + '</span></td>'
                + '<td>' + esc(o.season_period) + '</td><td>' + o.rate_dbl_sar + (Number(o.rate_dbl_ro_sar) > 0 ? (' / RO:' + o.rate_dbl_ro_sar) : '') + '</td><td>' + o.rate_trpl_sar + '</td><td><b>' + o.rate_quad_sar + '</b></td>'
                + '<td><button class="btn btn-xs btn-outline-danger btn-del-item" data-id="' + o.id + '"><i class="fa-solid fa-trash"></i></button></td></tr>';
        }).join('');

        box.innerHTML = buildHotelOrdersHtml(data.orders || [])
            + '<div class="card shadow-sm border-0 mb-3"><div class="card-header bg-dark text-white fw-bold">Tambah / Update Tarif Hotel (SAR · Zona · FB/RO · Ramadhan)</div><div class="card-body">'
            + '<form id="hotelRateForm" class="row g-2 align-items-end">'
            + '<div class="col-md-2"><label class="small fw-bold">Hotel</label><input name="hotel_name" class="form-control form-control-sm" required placeholder="Al Amin Ajyad"></div>'
            + '<div class="col-md-1"><label class="small fw-bold">Kota</label><select name="city" class="form-select form-select-sm"><option value="MAKKAH">MAKKAH</option><option value="MADINAH">MADINAH</option></select></div>'
            + '<div class="col-md-2"><label class="small fw-bold">Zona</label><select name="area_zone" class="form-select form-select-sm"><option value="AJYAD">AJYAD</option><option value="MISFALAH">MISFALAH</option><option value="MARKAZIYAH">MARKAZIYAH</option></select></div>'
            + '<div class="col-md-2"><label class="small fw-bold">Musim</label><select name="season_category" class="form-select form-select-sm"><option value="REGULER">REGULER</option><option value="RAMADHAN_1_20">RAMADHAN 1-20</option><option value="RAMADHAN_LAST10">LAST 10 DAYS</option><option value="FULL_RAMADHAN">FULL RAMADHAN</option></select></div>'
            + '<div class="col-md-1"><label class="small fw-bold">QUAD</label><input name="rate_quad_sar" type="number" class="form-control form-control-sm" value="350"></div>'
            + '<div class="col-md-1"><label class="small fw-bold">DBL FB</label><input name="rate_dbl_sar" type="number" class="form-control form-control-sm" value="280"></div>'
            + '<div class="col-md-1"><label class="small fw-bold">DBL RO</label><input name="rate_dbl_ro_sar" type="number" class="form-control form-control-sm" value="0"></div>'
            + '<div class="col-md-2"><button class="btn btn-success btn-sm w-100 fw-bold">+ Simpan</button></div></form></div></div>'
            + '<div class="card shadow-sm border-0"><div class="card-header bg-dark text-white fw-bold">Daftar Tarif Hotel (' + (data.offers || []).length + ')</div><div class="card-body p-0" style="max-height:45vh;overflow-y:auto;"><table class="table table-sm table-striped align-middle mb-0"><thead class="table-light sticky-top"><tr><th>Hotel / Zona</th><th>Kota</th><th>Musim</th><th>DBL (FB/RO)</th><th>TPL</th><th>QUAD</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div></div>';

        box.querySelectorAll('.h-ord-st').forEach(function (sel) {
            sel.addEventListener('change', async function () {
                await fetch(BOOT.apiBase + '/manage', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ order_id: sel.getAttribute('data-id'), order_status: sel.value }) });
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Status order diperbarui', showConfirmButton: false, timer: 1500 });
            });
        });
        document.getElementById('hotelRateForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var fd = Object.fromEntries(new FormData(e.target).entries());
            var r = await fetch(BOOT.apiBase + '/manage', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(fd) });
            var j = await r.json();
            Swal.fire(j.status ? 'Tersimpan' : 'Gagal', j.message || '', j.status ? 'success' : 'error');
            if (j.status) loadManagePane();
        });
        box.querySelectorAll('.btn-del-item').forEach(function (b) {
            b.addEventListener('click', async function () {
                await fetch(BOOT.apiBase + '/manage/' + b.getAttribute('data-id'), { method: 'DELETE' });
                loadManagePane();
            });
        });
    }

    function renderTicketManagePane(box, data) {
        var coa = data.coa_summary || {};
        var rows = (data.rates || []).map(function (r) {
            return '<tr><td><b>' + esc(r.airline_name) + '</b><br><small class="text-muted">' + esc(r.vendor_source || '-') + '</small></td>'
                + '<td>' + esc(r.origin_airport || '-') + ' / ' + esc(r.route_pattern || '-') + '</td>'
                + '<td>' + esc(r.period_label || '-') + ' (' + esc(r.duration_label || '-') + ')</td>'
                + '<td><span class="badge bg-secondary">' + esc(r.price_type) + '</span></td>'
                + '<td>' + (r.nett_price_idr ? rp(r.nett_price_idr) : '-') + '</td>'
                + '<td><b>' + (r.publish_price_idr ? rp(r.publish_price_idr) : '-') + '</b></td>'
                + '<td><button class="btn btn-xs btn-outline-danger btn-del-item" data-id="' + r.id + '"><i class="fa-solid fa-trash"></i></button></td></tr>';
        }).join('');

        box.innerHTML = '<div class="alert alert-success py-2 mb-3 d-flex justify-content-between flex-wrap gap-2"><div><b>COA 4100 Tiket Only (' + esc(coa.date_from) + ' s/d ' + esc(coa.date_to) + '):</b> ' + (coa.total_invoices || 0) + ' Invoice (' + (coa.paid_invoices || 0) + ' Lunas)</div><div>Total: <b>' + rp(coa.total_amount) + '</b> | Sisa: <b class="text-danger">' + rp(coa.remaining_due) + '</b></div></div>'
            + '<div class="card shadow-sm border-0 mb-3"><div class="card-header bg-dark text-white fw-bold">Tambah Tarif Maskapai Ticket Only</div><div class="card-body">'
            + '<form id="tktRateForm" class="row g-2 align-items-end">'
            + '<div class="col-md-2"><label class="small fw-bold">Maskapai</label><input name="airline_name" class="form-control form-control-sm" required placeholder="LION AIR"></div>'
            + '<div class="col-md-1"><label class="small fw-bold">Asal</label><input name="origin_airport" class="form-control form-control-sm" placeholder="SUB"></div>'
            + '<div class="col-md-2"><label class="small fw-bold">Rute</label><input name="route_pattern" class="form-control form-control-sm" placeholder="SUB-JED"></div>'
            + '<div class="col-md-2"><label class="small fw-bold">Periode</label><input name="period_label" class="form-control form-control-sm" value="Syawal 1448H"></div>'
            + '<div class="col-md-1"><label class="small fw-bold">Tipe</label><select name="price_type" class="form-select form-select-sm"><option value="PUBLISH">PUBLISH</option><option value="NETT">NETT</option><option value="READY_PNR">READY_PNR</option><option value="PROMO">PROMO</option></select></div>'
            + '<div class="col-md-1"><label class="small fw-bold">Nett</label><input name="nett_price_idr" type="number" class="form-control form-control-sm" placeholder="18000000"></div>'
            + '<div class="col-md-1"><label class="small fw-bold">Publish</label><input name="publish_price_idr" type="number" class="form-control form-control-sm" placeholder="18500000"></div>'
            + '<div class="col-md-2"><button class="btn btn-success btn-sm w-100 fw-bold">+ Simpan Tarif</button></div></form></div></div>'
            + '<div class="card shadow-sm border-0"><div class="card-header bg-dark text-white fw-bold">Rate Sheet Maskapai (' + (data.rates || []).length + ')</div><div class="card-body p-0" style="max-height:55vh;overflow-y:auto;"><table class="table table-sm table-striped align-middle mb-0"><thead class="table-light sticky-top"><tr><th>Maskapai / Vendor</th><th>Asal / Rute</th><th>Periode</th><th>Tipe</th><th>Nett (Internal)</th><th>Publish</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div></div>';

        document.getElementById('tktRateForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var fd = Object.fromEntries(new FormData(e.target).entries());
            var r = await fetch(BOOT.apiBase + '/manage', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(fd) });
            var j = await r.json();
            Swal.fire(j.status ? 'Tersimpan' : 'Gagal', j.message || '', j.status ? 'success' : 'error');
            if (j.status) loadManagePane();
        });
        box.querySelectorAll('.btn-del-item').forEach(function (b) {
            b.addEventListener('click', async function () {
                await fetch(BOOT.apiBase + '/manage/' + b.getAttribute('data-id'), { method: 'DELETE' });
                loadManagePane();
            });
        });
    }

    async function boot() {
        await fetchQueue();
        try {
            var saved = JSON.parse(localStorage.getItem(LS_OPEN) || '[]');
            if (Array.isArray(saved) && saved.length) {
                saved.slice(0, 8).forEach(function (t) {
                    if (queueItems.some(function (q) { return q.session_token === t; })) openChatColumn(t, false);
                });
            }
        } catch (e) {}
        setInterval(function () {
            fetchQueue();
            openColumns.forEach(function (_, t) { loadColumnMessages(t, true); });
        }, 4000);
    }

    boot();
})();
