(function () {
    const BOOT = window.VISA_PUBLIC_BOOT || { apiBase: '/api/v1/chat/visa', picName: 'Raiza' };
    let sessionToken = localStorage.getItem('an_visa_tok') || '';
    let visitorName = localStorage.getItem('an_visa_name') || '';
    let visitorPhone = localStorage.getItem('an_visa_phone') || '';
    let lastMessageId = 0;

    const $msgs = document.getElementById('chatMessages');
    const $qrBar = document.getElementById('quickRepliesBar');
    const $input = document.getElementById('chatInput');
    const $form = document.getElementById('chatForm');
    const $statusSub = document.getElementById('statusSub');

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmtWa(raw) {
        return esc(raw).replace(/\*([^*]+)\*/g, '<strong>$1</strong>').replace(/_([^_]+)_/g, '<em>$1</em>');
    }

    function appendMessage(m) {
        if (!m || !m.id || document.querySelector('[data-msg-id="' + m.id + '"]')) return;
        lastMessageId = Math.max(lastMessageId, Number(m.id));
        const wrap = document.createElement('div');
        wrap.className = 'bubble-wrap ' + (m.sender === 'user' ? 'user' : (m.sender === 'admin' ? 'admin' : 'bot'));
        wrap.setAttribute('data-msg-id', m.id);
        const badge = m.sender === 'admin'
            ? '<div class="small fw-bold text-primary mb-1"><i class="fa-solid fa-headset me-1"></i>Admin ' + esc((m.payload && m.payload.admin_name) || BOOT.picName) + '</div>' : '';
        const waBtn = (m.payload && m.payload.wa_url)
            ? '<div><a href="' + esc(m.payload.wa_url) + '" target="_blank" rel="noopener" class="wa-cta"><i class="fa-brands fa-whatsapp me-1"></i>Lanjut via WA Admin ' + esc(BOOT.picName) + '</a></div>' : '';
        wrap.innerHTML = '<div class="bubble">' + badge + fmtWa(m.message_text) + waBtn + '</div><div class="bubble-meta">' + esc(m.created_at || '') + '</div>';
        $msgs.appendChild(wrap);
        $msgs.scrollTop = $msgs.scrollHeight;
    }

    function renderQuickReplies(items) {
        $qrBar.innerHTML = '';
        (items || []).forEach(function (q) {
            const btn = document.createElement('button');
            btn.type = 'button'; btn.className = 'qr-btn'; btn.textContent = q.label;
            btn.onclick = function () { sendUserMessage(q.text); };
            $qrBar.appendChild(btn);
        });
    }

    function updateStatus(paused) {
        $statusSub.textContent = paused ? ('Live Chat dengan Admin ' + BOOT.picName) : ('Online · Otomatis + Admin ' + BOOT.picName);
    }

    async function initSession() {
        const res = await fetch(BOOT.apiBase + '/session', {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ session_token: sessionToken || null, visitor_name: visitorName || null, visitor_phone: visitorPhone || null })
        });
        const d = await res.json();
        if (d.status) {
            sessionToken = d.session_token;
            localStorage.setItem('an_visa_tok', sessionToken);
            $msgs.innerHTML = '';
            (d.messages || []).forEach(appendMessage);
            renderQuickReplies(d.quick_replies || []);
            updateStatus(Boolean(d.human_takeover));
        }
    }

    async function sendUserMessage(text) {
        const clean = String(text || '').trim();
        if (!clean) return;
        $input.value = '';
        const res = await fetch(BOOT.apiBase + '/message', {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ session_token: sessionToken || null, message: clean, visitor_name: visitorName || null, visitor_phone: visitorPhone || null })
        });
        const d = await res.json();
        if (d.status) {
            sessionToken = d.session_token;
            localStorage.setItem('an_visa_tok', sessionToken);
            appendMessage(d.user_message);
            if (d.bot_message) appendMessage(d.bot_message);
            if (d.quick_replies && d.quick_replies.length) renderQuickReplies(d.quick_replies);
            updateStatus(Boolean(d.bot_paused));
        }
    }

    async function pollUpdates() {
        if (!sessionToken) return;
        try {
            const res = await fetch(BOOT.apiBase + '/poll?session_token=' + encodeURIComponent(sessionToken) + '&after_id=' + lastMessageId);
            const d = await res.json();
            if (d.status) { (d.messages || []).forEach(appendMessage); updateStatus(Boolean(d.human_takeover)); }
        } catch (e) {}
    }

    $form.addEventListener('submit', function (e) { e.preventDefault(); sendUserMessage($input.value); });

    document.getElementById('btnIdentity').addEventListener('click', async function () {
        const n = prompt('Nama Bapak/Ibu/Agen:', visitorName || '');
        if (n === null) return;
        const p = prompt('Nomor WhatsApp (mis. 62812xxxx):', visitorPhone || '');
        if (p === null) return;
        visitorName = n.trim();
        visitorPhone = p.trim();
        localStorage.setItem('an_visa_name', visitorName);
        localStorage.setItem('an_visa_phone', visitorPhone);
        await fetch(BOOT.apiBase + '/lead', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ session_token: sessionToken, customer_name: visitorName, customer_phone: visitorPhone })
        });
        alert('Identitas tersimpan: ' + (visitorName || 'Tamu'));
    });

    const $svc = document.getElementById('calcService');
    const $brn = document.getElementById('calcBrnBox');
    $svc.addEventListener('change', function () { $brn.classList.toggle('d-none', $svc.value !== 'visa_brn'); });

    document.getElementById('btnRunCalc').addEventListener('click', async function () {
        const res = await fetch(BOOT.apiBase + '/calculate', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                service_type: $svc.value,
                pax_count: Number(document.getElementById('calcPax').value || 1),
                makkah_days: $svc.value === 'visa_brn' ? Number(document.getElementById('calcMakkah').value || 0) : 0,
                madinah_days: $svc.value === 'visa_brn' ? Number(document.getElementById('calcMadinah').value || 0) : 0
            })
        });
        const d = await res.json();
        const q = d.quote;
        const box = document.getElementById('calcPreview');
        box.classList.remove('d-none');
        if (!q || !q.ok) {
            box.innerHTML = '<span class="text-danger">' + esc((q && q.reason) || 'Tidak tersedia') + '</span>';
            return;
        }
        box.innerHTML = '<strong>' + esc(q.service_label) + ' (' + q.pax_count + ' pax)</strong><br>'
            + 'Visa: <strong>' + q.unit_usd + ' USD × ' + q.pax_count + ' = ' + q.total_usd + ' USD</strong>'
            + (q.total_sar > 0 ? ('<br>BRN: <strong>' + q.total_sar + ' SAR</strong> (' + esc(q.brn_rule_label) + ')') : '')
            + '<br>Estimasi: <strong>Rp ' + Number(q.total_idr).toLocaleString('id-ID') + '</strong>';
    });

    document.getElementById('btnSendCalcToChat').addEventListener('click', function () {
        const pax = Number(document.getElementById('calcPax').value || 1);
        let msg = 'Visa only ' + pax + ' pax';
        if ($svc.value === 'visa_bus') msg = 'Visa + bus ' + pax + ' pax';
        if ($svc.value === 'visa_brn') {
            const mk = Number(document.getElementById('calcMakkah').value || 0);
            const md = Number(document.getElementById('calcMadinah').value || 0);
            msg = 'Visa + BRN ' + pax + ' pax' + (mk > 0 ? ' Makkah ' + mk + ' hari' : '') + (md > 0 ? ' Madinah ' + md + ' hari' : '');
        }
        const m = bootstrap.Modal.getInstance(document.getElementById('calcModal'));
        if (m) m.hide();
        sendUserMessage(msg);
    });

    initSession();
    setInterval(pollUpdates, 3500);
})();
