(function () {
    const BOOT = window.VISA_ADMIN_BOOT || { apiBase: '/api/v1/admin/visa-bot', picName: 'Raiza' };
    const LS_OPEN = 'an_visa_admin_open_cols_v1';
    const LS_WIDTH = 'an_visa_admin_col_width_v1';
    const LS_TOKEN = 'an_visa_admin_token_v1';

    let authToken = localStorage.getItem(LS_TOKEN) || localStorage.getItem('token') || '';
    let currentUser = null;
    let pollTimer = null;
    let queueItems = [];
    const openColumns = new Map(); // token -> { lastMsgId, inquiry, el }

    const $deck = document.getElementById('chatColumnsDeck');
    const $emptyDeck = document.getElementById('emptyDeckBox');
    const $queueList = document.getElementById('queueList');
    const $badgeOpen = document.getElementById('openColumnsBadge');
    const $loginGate = document.getElementById('visaLoginGate');
    const $loginErr = document.getElementById('loginErrorBox');

    function getAdminDisplayName() {
        return (currentUser && currentUser.name) ? currentUser.name : BOOT.picName;
    }

    function showLoginError(msg) {
        if (!msg) { $loginErr.classList.add('d-none'); $loginErr.textContent = ''; return; }
        $loginErr.textContent = msg;
        $loginErr.classList.remove('d-none');
    }

    function lockToLoginGate(reason) {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        authToken = '';
        currentUser = null;
        localStorage.removeItem(LS_TOKEN);
        openColumns.forEach(function (st) { st.el.remove(); });
        openColumns.clear();
        queueItems = [];
        updateDeckMeta();
        document.getElementById('authUserPill').classList.add('d-none');
        document.getElementById('btnAdminLogout').classList.add('d-none');
        $loginGate.classList.remove('hidden');
        if (reason) showLoginError(reason);
    }

    async function authFetch(url, options) {
        const opts = options ? Object.assign({}, options) : {};
        const headers = Object.assign({ 'Accept': 'application/json' }, opts.headers || {});
        if (authToken) headers['Authorization'] = 'Bearer ' + authToken;
        opts.headers = headers;
        const res = await fetch(url, opts);
        if (res.status === 401 || res.status === 403) {
            let msg = 'Sesi login berakhir atau tidak memiliki akses. Silakan login kembali.';
            try { const errD = await res.clone().json(); if (errD && errD.message) msg = errD.message; } catch (e) {}
            lockToLoginGate(msg);
            throw new Error(msg);
        }
        return res;
    }

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmtWa(raw) {
        return esc(raw).replace(/\*([^*]+)\*/g, '<strong>$1</strong>').replace(/_([^_]+)_/g, '<em>$1</em>');
    }
    function saveOpenTokens() {
        try { localStorage.setItem(LS_OPEN, JSON.stringify(Array.from(openColumns.keys()))); } catch (e) {}
    }
    function updateDeckMeta() {
        const count = openColumns.size;
        $badgeOpen.textContent = count + ' Chat Terbuka';
        if ($emptyDeck) $emptyDeck.style.display = count === 0 ? 'block' : 'none';
        document.querySelectorAll('.queue-item').forEach(function (el) {
            el.classList.toggle('is-open', openColumns.has(el.getAttribute('data-token')));
        });
    }

    function statusBadge(st) {
        const map = {
            new: ['bg-secondary', 'Baru'], quoted: ['bg-info text-dark', 'Quoted'],
            negotiating: ['bg-warning text-dark', 'Nego'], handed_off: ['bg-danger', 'Butuh Admin'],
            confirmed: ['bg-success', 'Confirmed'], cancelled: ['bg-dark', 'Batal']
        };
        const m = map[st] || ['bg-secondary', st || 'Baru'];
        return '<span class="badge ' + m[0] + '">' + m[1] + '</span>';
    }

    async function fetchQueue() {
        const st = document.getElementById('filterStatus').value;
        const md = document.getElementById('filterMode').value;
        const kw = document.getElementById('queueSearch').value.trim();
        const url = BOOT.apiBase + '/sessions?status=' + encodeURIComponent(st) + '&mode=' + encodeURIComponent(md) + '&search=' + encodeURIComponent(kw);
        const res = await authFetch(url);
        const data = await res.json();
        if (!data.status) return;
        queueItems = data.sessions || [];
        document.getElementById('statTotal').textContent = (data.stats && data.stats.total) || queueItems.length;
        renderQueue();
    }

    function renderQueue() {
        if (!queueItems.length) {
            $queueList.innerHTML = '<div class="p-3 text-center text-muted small">Belum ada percakapan.<br>Klik <b>+ Simulasi</b> atau buka Web Chat Publik.</div>';
            return;
        }
        $queueList.innerHTML = queueItems.map(function (it) {
            const openCls = openColumns.has(it.session_token) ? ' is-open' : '';
            const chIcon = it.channel_source === 'whatsapp' ? '<i class="fa-brands fa-whatsapp text-success"></i>' : '<i class="fa-solid fa-globe text-primary"></i>';
            const modeTag = it.human_takeover ? '<span class="badge bg-primary">Admin</span>' : '<span class="badge bg-light text-dark border">Bot</span>';
            const unread = it.unread_admin_count > 0 ? '<span class="badge rounded-pill bg-danger">' + it.unread_admin_count + '</span>' : '';
            const qInfo = it.quoted_total_usd > 0 ? ('<div class="small text-success fw-semibold">$' + it.quoted_total_usd + (it.quoted_total_sar > 0 ? ' + ' + it.quoted_total_sar + ' SAR' : '') + ' · ' + it.pax_count + ' pax</div>') : '';
            return '<div class="queue-item' + openCls + '" data-token="' + esc(it.session_token) + '">'
                + '<div class="d-flex justify-content-between align-items-center mb-1">'
                + '<div class="fw-bold text-truncate">' + chIcon + ' ' + esc(it.customer_name) + '</div>'
                + '<div class="d-flex gap-1 align-items-center">' + unread + '<small class="text-muted">' + esc(it.last_message_at) + '</small></div>'
                + '</div>'
                + '<div class="d-flex gap-1 mb-1">' + statusBadge(it.status) + modeTag + '</div>'
                + qInfo
                + '<div class="queue-preview">' + esc(it.last_message_preview || '') + '</div>'
                + '</div>';
        }).join('');

        $queueList.querySelectorAll('.queue-item').forEach(function (el) {
            el.addEventListener('click', function () {
                openChatColumn(el.getAttribute('data-token'), true);
            });
        });
    }

    // Column manager & settings/broadcast appended below
    function buildColumnElement(token, inq) {
        const col = document.createElement('div');
        col.className = 'chat-column';
        col.setAttribute('data-col-token', token);
        const name = (inq && inq.customer_name) || 'Tamu Visa';
        const phone = (inq && inq.customer_phone) || '';
        const chBadge = (inq && inq.channel_source === 'whatsapp')
            ? '<span class="badge bg-success"><i class="fa-brands fa-whatsapp"></i> WA</span>'
            : '<span class="badge bg-info text-dark"><i class="fa-solid fa-globe"></i> Web</span>';
        const waHref = phone ? ('https://wa.me/' + phone.replace(/[^0-9]/g, '')) : '';

        col.innerHTML = ''
            + '<div class="chat-col-header">'
            + '  <div class="d-flex justify-content-between align-items-start gap-1">'
            + '    <div class="text-truncate">'
            + '      <div class="fw-bold text-truncate col-cust-name">' + esc(name) + '</div>'
            + '      <div style="font-size:11px;opacity:.85;" class="d-flex align-items-center gap-1">' + chBadge + ' <span class="col-cust-phone">' + esc(phone || token.slice(0, 14)) + '</span></div>'
            + '    </div>'
            + '    <div class="d-flex align-items-center gap-1">'
            + (waHref ? '<a href="' + esc(waHref) + '" target="_blank" class="btn btn-xs btn-success py-0 px-1" title="Buka WA"><i class="fa-brands fa-whatsapp"></i></a>' : '')
            + '      <button class="btn btn-xs btn-outline-light py-0 px-1 btn-col-close" title="Tutup Kolom"><i class="fa-solid fa-xmark"></i></button>'
            + '    </div>'
            + '  </div>'
            + '</div>'
            + '<div class="chat-col-subbar">'
            + '  <select class="form-select form-select-sm col-status-sel" style="width:125px;font-size:11px;padding:2px 6px;">'
            + '    <option value="new">Baru</option><option value="quoted">Sudah Quote</option>'
            + '    <option value="negotiating">Negosiasi</option><option value="handed_off">Butuh Admin</option>'
            + '    <option value="confirmed">Confirmed</option><option value="cancelled">Batal</option>'
            + '  </select>'
            + '  <div class="form-check form-switch mb-0 d-flex align-items-center gap-1">'
            + '    <input class="form-check-input col-takeover-chk" type="checkbox" style="cursor:pointer;">'
            + '    <label class="form-check-label small fw-semibold col-mode-lbl">Bot Auto</label>'
            + '  </div>'
            + '</div>'
            + '<div class="chat-col-quote-strip col-quote-strip d-none"></div>'
            + '<div class="chat-col-messages col-msg-list"></div>'
            + '<div class="chat-col-footer">'
            + '  <div class="quick-chip-bar">'
            + '    <button type="button" class="quick-chip" data-tpl="Wa\'alaikumussalam 🙏 Untuk Visa Only 130 USD/pax, boleh dibantu info berapa pax nggih?">Buka 130 USD</button>'
            + '    <button type="button" class="quick-chip" data-tpl="Khusus untuk Bapak/Ibu kami bantu harga terbaik Visa Only 123 USD/pax ya 🙏">Floor 123 USD</button>'
            + '    <button type="button" class="quick-chip" data-tpl="Persyaratan Visa Umroh: 1) Scan Passport JPEG, 2) Tiket PP, 3) Hotel Resmi Nusuk (BRN), 4) Manifest + Paket Info, 5) Full Payment.">Syarat Visa</button>'
            + '    <button type="button" class="quick-chip" data-tpl="Baik siap kami proses, mohon kirimkan scan paspor & tiket PP agar segera kami buatkan invoice-nya ya 🙏">Proses Order</button>'
            + '  </div>'
            + '  <div class="input-group input-group-sm">'
            + '    <textarea class="form-control col-reply-input" rows="2" placeholder="Ketik balasan Admin (Enter kirim, Shift+Enter baris baru)..."></textarea>'
            + '    <button class="btn btn-success col-reply-send" type="button"><i class="fa-solid fa-paper-plane"></i></button>'
            + '  </div>'
            + '</div>';
        return col;
    }

    window.__VISA_ADMIN_BUILD_COL = buildColumnElement;

    function renderColumnMessages(state, messages, forceScroll) {
        const box = state.el.querySelector('.col-msg-list');
        const wasNearBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 80;
        let appended = 0;

        (messages || []).forEach(function (m) {
            if (!m || !m.id || box.querySelector('[data-mid="' + m.id + '"]')) return;
            state.lastMsgId = Math.max(state.lastMsgId, Number(m.id));
            const row = document.createElement('div');
            row.className = 'msg-row ' + (m.sender === 'user' ? 'from-user' : (m.sender === 'admin' ? 'from-admin' : 'from-bot'));
            row.setAttribute('data-mid', m.id);
            const who = m.sender === 'user' ? 'Customer' : (m.sender === 'admin' ? ('👤 ' + ((m.payload && m.payload.admin_name) || BOOT.picName)) : '🤖 Bot Visa');
            row.innerHTML = '<div class="msg-bubble">' + fmtWa(m.message_text) + '</div><div class="msg-meta"><span>' + esc(who) + '</span><span>' + esc(m.created_at || '') + '</span></div>';
            box.appendChild(row);
            appended++;
        });
        if (appended > 0 && (forceScroll || wasNearBottom)) {
            box.scrollTop = box.scrollHeight;
        }
    }

    function updateColumnMeta(state, inq) {
        if (!inq) return;
        state.inquiry = inq;
        state.el.querySelector('.col-cust-name').textContent = inq.customer_name || 'Tamu Visa';
        const sel = state.el.querySelector('.col-status-sel');
        if (sel && inq.status) sel.value = inq.status;
        const chk = state.el.querySelector('.col-takeover-chk');
        const lbl = state.el.querySelector('.col-mode-lbl');
        const isTk = Boolean(inq.human_takeover);
        if (chk) chk.checked = isTk;
        if (lbl) {
            lbl.textContent = isTk ? 'Manual Admin' : 'Bot Auto';
            lbl.className = 'form-check-label small fw-semibold col-mode-lbl ' + (isTk ? 'text-primary' : 'text-success');
        }
        const strip = state.el.querySelector('.col-quote-strip');
        if (inq.quoted_total_usd > 0) {
            strip.classList.remove('d-none');
            strip.innerHTML = '<i class="fa-solid fa-receipt me-1"></i><b>' + esc(inq.service_type || 'visa') + '</b> · ' + inq.pax_count + ' pax · <b>$' + inq.quoted_total_usd + '</b>'
                + (inq.quoted_total_sar > 0 ? (' + <b>' + inq.quoted_total_sar + ' SAR</b>') : '')
                + ' (≈ Rp ' + Number(inq.quoted_total_idr || 0).toLocaleString('id-ID') + ')';
        }
    }

    async function refreshColumn(token, incremental) {
        const state = openColumns.get(token);
        if (!state) return;
        const after = incremental ? state.lastMsgId : 0;
        const res = await authFetch(BOOT.apiBase + '/sessions/' + encodeURIComponent(token) + '/messages?after_id=' + after + '&mark_read=' + (incremental ? '0' : '1'));
        const d = await res.json();
        if (!d.status) return;
        updateColumnMeta(state, d.inquiry);
        renderColumnMessages(state, d.messages, !incremental);
    }

    async function openChatColumn(token, scrollToIt) {
        if (!token) return;
        if (openColumns.has(token)) {
            const ex = openColumns.get(token).el;
            if (scrollToIt) {
                ex.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                ex.classList.add('highlight-pulse');
                setTimeout(function () { ex.classList.remove('highlight-pulse'); }, 1200);
            }
            return;
        }
        const qItem = queueItems.find(function (x) { return x.session_token === token; });
        const colEl = buildColumnElement(token, qItem);
        const state = { token: token, lastMsgId: 0, inquiry: qItem || null, el: colEl };
        openColumns.set(token, state);
        $deck.appendChild(colEl);
        bindColumnEvents(state);
        saveOpenTokens();
        updateDeckMeta();
        if (scrollToIt) colEl.scrollIntoView({ behavior: 'smooth', inline: 'end', block: 'nearest' });
        await refreshColumn(token, false);
        fetchQueue();
    }

    function bindColumnEvents(state) {
        const col = state.el;
        col.querySelector('.btn-col-close').addEventListener('click', function () {
            openColumns.delete(state.token);
            col.remove();
            saveOpenTokens();
            updateDeckMeta();
        });
        col.querySelector('.col-status-sel').addEventListener('change', async function (e) {
            await authFetch(BOOT.apiBase + '/sessions/' + encodeURIComponent(state.token) + '/status', {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ status: e.target.value })
            });
            fetchQueue();
        });
        col.querySelector('.col-takeover-chk').addEventListener('change', async function (e) {
            const res = await authFetch(BOOT.apiBase + '/sessions/' + encodeURIComponent(state.token) + '/takeover', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ human_takeover: e.target.checked, admin_name: getAdminDisplayName() })
            });
            const d = await res.json();
            if (d.status) { updateColumnMeta(state, d.inquiry); fetchQueue(); }
        });
        col.querySelectorAll('.quick-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                const inp = col.querySelector('.col-reply-input');
                inp.value = chip.getAttribute('data-tpl');
                inp.focus();
            });
        });
        const sendReply = async function () {
            const inp = col.querySelector('.col-reply-input');
            const text = inp.value.trim();
            if (!text) return;
            inp.value = '';
            const res = await authFetch(BOOT.apiBase + '/sessions/' + encodeURIComponent(state.token) + '/reply', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text, admin_name: getAdminDisplayName() })
            });
            const d = await res.json();
            if (d.status) {
                updateColumnMeta(state, d.inquiry);
                renderColumnMessages(state, [d.message], true);
                fetchQueue();
            }
        };
        col.querySelector('.col-reply-send').addEventListener('click', sendReply);
        col.querySelector('.col-reply-input').addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendReply(); }
        });
    }

    async function createDemoChat() {
        const samples = [
            { name: 'Ust. Ahmad Effendi', msg: 'Assalamualaikum, tarif visa only 2 pax berapa ustadz?' },
            { name: 'Bu Ira Travel', msg: 'Cek harga Visa + Bus 35 pax dong' },
            { name: 'PT Safar Berkah', msg: 'Visa + BRN 25 pax Makkah 4 hari Madinah 3 hari' },
            { name: 'H. Ridwan Agen', msg: 'Visa + BRN Makkah saja 5 hari untuk 10 pax' },
            { name: 'Travel Al-Mabrur', msg: 'Visa + Bus 45 pax bisa kurang?' }
        ];
        const pick = samples[Math.floor(Math.random() * samples.length)];
        const res = await authFetch(BOOT.apiBase + '/demo-session', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ customer_name: pick.name + ' #' + Math.floor(Math.random() * 90 + 10), message: pick.msg })
        });
        const d = await res.json();
        if (d.status && d.session_token) {
            await fetchQueue();
            await openChatColumn(d.session_token, true);
        }
    }

    async function openAllActive() {
        await fetchQueue();
        for (let i = 0; i < queueItems.length; i++) {
            await openChatColumn(queueItems[i].session_token, false);
        }
    }

    async function loadSettings() {
        const res = await authFetch(BOOT.apiBase + '/settings');
        const d = await res.json();
        if (!d.status) return;
        const $cfg = document.getElementById('configFieldsContainer');
        $cfg.innerHTML = (d.configs || []).map(function (c) {
            const isNum = ['USD', 'SAR', 'SAR/pax/hari', 'IDR', 'FLAG', 'MENIT'].indexOf(c.unit) !== -1;
            let inputHtml = '';
            if (c.config_key === 'visa_only_promo_active') {
                const v = Number(c.numeric_value || 0) >= 1 ? '1' : '0';
                inputHtml = '<select class="form-select form-select-sm cfg-inp" data-key="' + esc(c.config_key) + '" data-type="num">'
                    + '<option value="0"' + (v === '0' ? ' selected' : '') + '>0 - Reguler (Buka 130 USD, Nego s.d 123 USD)</option>'
                    + '<option value="1"' + (v === '1' ? ' selected' : '') + '>1 - Promo Langsung (123 USD)</option></select>';
            } else if (c.config_key === 'bus_pricing_mode') {
                const v = c.value_text || 'regular';
                inputHtml = '<select class="form-select form-select-sm cfg-inp" data-key="' + esc(c.config_key) + '" data-type="text">'
                    + '<option value="regular"' + (v === 'regular' ? ' selected' : '') + '>Reguler (Tabel VISA UPDATE 3 DES 26)</option>'
                    + '<option value="promo"' + (v === 'promo' ? ' selected' : '') + '>Promo Poster (35/40/45 = 130/129/128 USD)</option></select>';
            } else if (c.unit === 'JSON') {
                inputHtml = '<textarea rows="3" class="form-control form-control-sm font-monospace cfg-inp" data-key="' + esc(c.config_key) + '" data-type="text">' + esc(c.value_text || '') + '</textarea>';
            } else if (isNum) {
                inputHtml = '<input type="number" step="0.01" class="form-control form-control-sm cfg-inp" data-key="' + esc(c.config_key) + '" data-type="num" value="' + esc(c.numeric_value) + '">';
            } else {
                inputHtml = '<input type="text" class="form-control form-control-sm cfg-inp" data-key="' + esc(c.config_key) + '" data-type="text" value="' + esc(c.value_text || '') + '">';
            }
            return '<div class="mb-2"><label class="form-label small fw-bold mb-0">' + esc(c.label) + ' <span class="text-muted">(' + esc(c.unit) + ')</span></label>' + inputHtml + '<div class="text-muted" style="font-size:10.5px;">' + esc(c.notes || '') + '</div></div>';
        }).join('');

        const $tb = document.getElementById('busTiersTbody');
        $tb.innerHTML = '';
        (d.bus_tiers || []).forEach(addTierRow);
        document.getElementById('broadcastTextarea').value = d.broadcast_text || '';
    }

    function addTierRow(t) {
        const tr = document.createElement('tr');
        tr.setAttribute('data-tier-id', (t && t.id) || '');
        const sc = (t && t.rate_scheme) || 'regular';
        tr.innerHTML = '<td><select class="form-select form-select-sm t-scheme"><option value="regular"' + (sc === 'regular' ? ' selected' : '') + '>regular</option><option value="promo"' + (sc === 'promo' ? ' selected' : '') + '>promo</option></select></td>'
            + '<td><input type="number" class="form-control form-control-sm t-min" style="width:65px;" value="' + esc((t && t.min_pax) || 15) + '"></td>'
            + '<td><input type="number" class="form-control form-control-sm t-max" style="width:65px;" value="' + esc((t && t.max_pax) || 15) + '"></td>'
            + '<td><input type="number" step="0.5" class="form-control form-control-sm t-usd" style="width:80px;" value="' + esc((t && t.price_usd_per_pax) || 130) + '"></td>'
            + '<td><input type="text" class="form-control form-control-sm t-lbl" value="' + esc((t && t.effective_label) || 'VISA UPDATE 3 DES 26') + '"></td>'
            + '<td class="text-center"><input type="checkbox" class="form-check-input t-act"' + (!t || t.is_active ? ' checked' : '') + '></td>'
            + '<td><button type="button" class="btn btn-xs btn-outline-danger py-0 px-1 t-del"><i class="fa-solid fa-trash"></i></button></td>';
        tr.querySelector('.t-del').addEventListener('click', async function () {
            const id = tr.getAttribute('data-tier-id');
            if (id) await authFetch(BOOT.apiBase + '/bus-tiers/' + id, { method: 'DELETE' });
            tr.remove();
        });
        document.getElementById('busTiersTbody').appendChild(tr);
    }

    async function saveSettings() {
        const configs = [];
        document.querySelectorAll('.cfg-inp').forEach(function (el) {
            const k = el.getAttribute('data-key');
            const tp = el.getAttribute('data-type');
            configs.push(tp === 'num' ? { config_key: k, numeric_value: Number(el.value || 0), value_text: String(el.value) } : { config_key: k, value_text: el.value });
        });
        const bus_tiers = [];
        document.querySelectorAll('#busTiersTbody tr').forEach(function (tr) {
            bus_tiers.push({
                id: tr.getAttribute('data-tier-id') || null,
                rate_scheme: tr.querySelector('.t-scheme').value,
                min_pax: Number(tr.querySelector('.t-min').value),
                max_pax: Number(tr.querySelector('.t-max').value),
                price_usd_per_pax: Number(tr.querySelector('.t-usd').value),
                effective_label: tr.querySelector('.t-lbl').value,
                is_active: tr.querySelector('.t-act').checked
            });
        });
        const res = await authFetch(BOOT.apiBase + '/settings', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ configs: configs, bus_tiers: bus_tiers })
        });
        const d = await res.json();
        if (d.status) {
            if (d.broadcast_text) document.getElementById('broadcastTextarea').value = d.broadcast_text;
            Swal.fire({ icon: 'success', title: 'Tersimpan!', text: d.message, timer: 1600, showConfirmButton: false });
            loadSettings();
        }
    }

    document.querySelectorAll('[data-pane]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-pane');
            document.querySelectorAll('[data-pane]').forEach(function (b) { b.classList.toggle('active', b === btn); });
            document.querySelectorAll('.main-pane').forEach(function (p) { p.classList.toggle('active', p.id === target); });
            if (target === 'pane-settings' || target === 'pane-broadcast') loadSettings();
        });
    });

    document.getElementById('btnToggleSidebar').addEventListener('click', function () { document.getElementById('queueSidebar').classList.toggle('collapsed'); });
    document.getElementById('btnNewDemo').addEventListener('click', createDemoChat);
    document.getElementById('btnEmptyNewDemo').addEventListener('click', createDemoChat);
    document.getElementById('btnOpenAll').addEventListener('click', openAllActive);
    document.getElementById('btnEmptyOpenAll').addEventListener('click', openAllActive);
    document.getElementById('btnRefreshQueue').addEventListener('click', fetchQueue);
    document.getElementById('filterStatus').addEventListener('change', fetchQueue);
    document.getElementById('filterMode').addEventListener('change', fetchQueue);
    document.getElementById('queueSearch').addEventListener('input', fetchQueue);
    document.getElementById('btnScrollLeft').addEventListener('click', function () { $deck.scrollBy({ left: -390, behavior: 'smooth' }); });
    document.getElementById('btnScrollRight').addEventListener('click', function () { $deck.scrollBy({ left: 390, behavior: 'smooth' }); });
    $deck.addEventListener('wheel', function (e) {
        if (e.shiftKey && Math.abs(e.deltaY) > 0) {
            e.preventDefault();
            $deck.scrollLeft += e.deltaY;
        }
    }, { passive: false });
    document.getElementById('btnCloseAllCols').addEventListener('click', function () {
        openColumns.forEach(function (st) { st.el.remove(); });
        openColumns.clear(); saveOpenTokens(); updateDeckMeta();
    });
    const $wRange = document.getElementById('colWidthRange');
    const savedW = localStorage.getItem(LS_WIDTH);
    if (savedW) { $wRange.value = savedW; $deck.style.setProperty('--col-width', savedW + 'px'); }
    $wRange.addEventListener('input', function () {
        $deck.style.setProperty('--col-width', $wRange.value + 'px');
        localStorage.setItem(LS_WIDTH, $wRange.value);
    });
    document.getElementById('btnAddTierRow').addEventListener('click', function () { addTierRow(null); });
    document.getElementById('btnSaveSettings').addEventListener('click', saveSettings);
    document.getElementById('btnRefreshBroadcast').addEventListener('click', loadSettings);
    document.getElementById('btnCopyBroadcast').addEventListener('click', function () {
        navigator.clipboard.writeText(document.getElementById('broadcastTextarea').value);
        Swal.fire({ icon: 'success', title: 'Disalin!', text: 'Teks broadcast siap tempel ke grup WA.', timer: 1400, showConfirmButton: false });
    });

    async function enterWorkspace(user) {
        currentUser = user;
        showLoginError('');
        $loginGate.classList.add('hidden');
        document.getElementById('authUserName').textContent = (user && user.name) ? user.name : 'Admin';
        document.getElementById('authUserPill').classList.remove('d-none');
        document.getElementById('btnAdminLogout').classList.remove('d-none');

        await fetchQueue();
        try {
            const saved = JSON.parse(localStorage.getItem(LS_OPEN) || '[]');
            for (let i = 0; i < saved.length; i++) {
                if (queueItems.some(function (q) { return q.session_token === saved[i]; })) {
                    await openChatColumn(saved[i], false);
                }
            }
        } catch (e) {}

        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(function () {
            if (!authToken) return;
            fetchQueue().catch(function () {});
            openColumns.forEach(function (_, tok) { refreshColumn(tok, true).catch(function () {}); });
        }, 4500);
    }

    document.getElementById('btnTogglePw').addEventListener('click', function () {
        const pw = document.getElementById('loginPassword');
        const icon = this.querySelector('i');
        const show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        icon.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });

    document.getElementById('visaLoginForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        showLoginError('');
        const btn = document.getElementById('btnLoginSubmit');
        const email = document.getElementById('loginEmail').value.trim();
        const password = document.getElementById('loginPassword').value;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Memverifikasi...';
        try {
            const res = await fetch(BOOT.apiBase + '/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ email: email, password: password })
            });
            const d = await res.json();
            if (!res.ok || !d.status || !d.access_token) {
                showLoginError((d && d.message) || 'Email atau password salah.');
                return;
            }
            authToken = d.access_token;
            localStorage.setItem(LS_TOKEN, authToken);
            document.getElementById('loginPassword').value = '';
            await enterWorkspace(d.user);
        } catch (err) {
            showLoginError('Gagal menghubungi server login. Coba lagi.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-right-to-bracket me-1"></i>Masuk ke Multi-Chat Workspace';
        }
    });

    document.getElementById('btnAdminLogout').addEventListener('click', async function () {
        try {
            if (authToken) {
                await fetch(BOOT.apiBase + '/logout', {
                    method: 'POST',
                    headers: { 'Authorization': 'Bearer ' + authToken, 'Accept': 'application/json' }
                });
            }
        } catch (e) {}
        lockToLoginGate('');
    });

    (async function boot() {
        if (!authToken) {
            $loginGate.classList.remove('hidden');
            return;
        }
        try {
            const res = await fetch(BOOT.apiBase + '/me', {
                headers: { 'Authorization': 'Bearer ' + authToken, 'Accept': 'application/json' }
            });
            const d = await res.json();
            if (res.ok && d.status && d.user) {
                await enterWorkspace(d.user);
            } else {
                lockToLoginGate('');
            }
        } catch (e) {
            lockToLoginGate('');
        }
    })();
})();
