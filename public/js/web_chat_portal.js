(function () {
    'use strict';

    var cfg = window.WEB_CHAT_CONFIG || { channel: 'b2b', apiBase: '/api/chat', isInternal: false, meta: {} };
    var storageKey = 'an_webchat_session_' + cfg.channel;
    var sessionToken = localStorage.getItem(storageKey) || '';
    var lastMsgId = 0;
    var renderedMsgIds = {};

    var elMessages = document.getElementById('chatMessages');
    var elForm = document.getElementById('chatForm');
    var elInput = document.getElementById('chatInput');
    var elBtnSend = document.getElementById('btnSend');
    var elName = document.getElementById('visitorName');
    var elPhone = document.getElementById('visitorPhone');
    var elStatusSub = document.getElementById('statusSub');
    var elToast = document.getElementById('toastBox');

    function closeCalcModal() {
        var mEl = document.getElementById('calcModal');
        if (mEl && window.bootstrap && window.bootstrap.Modal) {
            var inst = window.bootstrap.Modal.getInstance(mEl);
            if (inst) inst.hide();
        }
    }

    if (elName) {
        elName.value = localStorage.getItem('an_webchat_name') || '';
        elName.addEventListener('change', function () { localStorage.setItem('an_webchat_name', elName.value.trim()); });
    }
    if (elPhone) {
        elPhone.value = localStorage.getItem('an_webchat_phone') || '';
        elPhone.addEventListener('change', function () { localStorage.setItem('an_webchat_phone', elPhone.value.trim()); });
    }
    var btnSaveId = document.getElementById('btnSaveIdentity');
    if (btnSaveId) {
        btnSaveId.addEventListener('click', function () {
            if (elName) localStorage.setItem('an_webchat_name', elName.value.trim());
            if (elPhone) localStorage.setItem('an_webchat_phone', elPhone.value.trim());
            showToast('Identitas tersimpan!');
        });
    }

    function showToast(msg) {
        if (!elToast) return;
        elToast.textContent = msg;
        elToast.classList.add('show');
        setTimeout(function () { elToast.classList.remove('show'); }, 2200);
    }

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function rp(n) {
        var num = Number(n || 0);
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function sar(n) {
        var num = Number(n || 0);
        return 'SAR ' + num.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    function copyText(txt) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(txt).then(function () { showToast('Berhasil disalin ke clipboard (siap tempel WA)!'); });
        } else {
            var ta = document.createElement('textarea');
            ta.value = txt;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            showToast('Berhasil disalin ke clipboard!');
        }
    }

    function scrollBottom() {
        if (elMessages) {
            elMessages.scrollTop = elMessages.scrollHeight;
        }
    }

    function appendMessage(sender, text, payload, timeStr, msgId) {
        if (msgId) {
            if (renderedMsgIds[msgId]) return;
            renderedMsgIds[msgId] = true;
            if (Number(msgId) > lastMsgId) lastMsgId = Number(msgId);
        }
        var row = document.createElement('div');
        row.className = 'bubble-wrap ' + (sender === 'user' ? 'user' : (sender === 'admin' ? 'admin' : 'bot'));

        var bubble = document.createElement('div');
        bubble.className = 'bubble';
        if (sender === 'admin') {
            var admName = (payload && payload.admin_name) ? payload.admin_name : (cfg.picName || 'Admin');
            var hdr = document.createElement('div');
            hdr.style.cssText = 'font-size:11px;font-weight:700;color:#1d4ed8;margin-bottom:3px;';
            hdr.textContent = '👨‍💼 ' + admName + ' (CS Live)';
            bubble.appendChild(hdr);
            var bodySpan = document.createElement('div');
            bodySpan.textContent = text || '';
            bubble.appendChild(bodySpan);
        } else {
            bubble.textContent = text || '';
        }
        row.appendChild(bubble);

        if (sender !== 'user' && sender !== 'admin' && payload) {
            var card = renderPayloadCard(payload);
            if (card) row.appendChild(card);
        }

        var tm = document.createElement('div');
        tm.className = 'bubble-meta';
        tm.textContent = timeStr || new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        row.appendChild(tm);

        elMessages.appendChild(row);
        scrollBottom();
    }

    function sendChatMessage(text) {
        var msg = (text || '').trim();
        if (!msg) return;
        appendMessage('user', msg, null);
        if (elInput) elInput.value = '';
        if (elBtnSend) elBtnSend.disabled = true;

        var typing = document.createElement('div');
        typing.className = 'bubble-wrap bot';
        typing.innerHTML = '<div class="bubble" style="color:#64748b;font-style:italic;">Sedang memproses data live...</div>';
        elMessages.appendChild(typing);
        scrollBottom();

        fetch(cfg.apiBase + '/' + cfg.channel + '/send', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({
                session_token: sessionToken,
                visitor_name: elName ? elName.value.trim() : '',
                visitor_phone: elPhone ? elPhone.value.trim() : '',
                message: msg
            })
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            typing.remove();
            if (res && res.status && res.data) {
                if (res.data.session_token) {
                    sessionToken = res.data.session_token;
                    localStorage.setItem(storageKey, sessionToken);
                }
                var rep = res.data.reply || {};
                if (rep.user_message_id) {
                    renderedMsgIds[rep.user_message_id] = true;
                    if (Number(rep.user_message_id) > lastMsgId) lastMsgId = Number(rep.user_message_id);
                }
                if (rep.text) {
                    appendMessage('bot', rep.text, rep.payload || null, rep.created_at, rep.message_id);
                } else if (rep.bot_paused) {
                    showToast('Pesan diterima — Admin sedang menangani chat Anda secara langsung.');
                }
            } else {
                appendMessage('bot', (res && res.message) ? res.message : 'Terjadi kendala saat memproses pesan.', null);
            }
        })
        .catch(function () {
            typing.remove();
            appendMessage('bot', 'Koneksi ke server an.alhidayah.id gagal. Silakan coba lagi.', null);
        })
        .finally(function () {
            if (elBtnSend) elBtnSend.disabled = false;
            if (elInput) elInput.focus();
        });
    }

    function statusBadge(st) {
        var up = String(st || '-').toUpperCase();
        var cls = 'st-info';
        if (up.indexOf('CONFIRM') >= 0 || up.indexOf('LUNAS') >= 0 || up.indexOf('CHECK IN') >= 0 || up.indexOf('PAID') >= 0) cls = 'st-ok';
        else if (up.indexOf('AMEND') >= 0 || up.indexOf('PENDING') >= 0 || up.indexOf('DP') >= 0 || up.indexOf('BELUM') >= 0) cls = 'st-warn';
        else if (up.indexOf('CANCEL') >= 0 || up.indexOf('VOID') >= 0) cls = 'st-bad';
        return '<span class="status-tag ' + cls + '">' + esc(up) + '</span>';
    }

    function renderPayloadCard(p) {
        if (!p || !p.type) return null;
        var box = document.createElement('div');
        box.className = 'rich-card';

        if (p.type === 'b2b_quotation' && p.quotation) {
            var q = p.quotation;
            var freeTxt = (q.free_pax > 0) ? (q.free_pax + ' FREE') : 'Tanpa FREE';
            box.innerHTML =
                '<div class="rich-header"><div class="rich-title">📋 Estimasi Paket B2B — ' + esc(q.agent_name) + '</div><span class="status-tag st-ok">SAR ' + esc(Number(q.kurs_sar).toLocaleString('id-ID')) + '</span></div>' +
                '<div class="price-hero"><div><div style="font-size:11px;opacity:.9;">HARGA PAKET QUAD / PAX</div><div class="val">' + rp(q.price_quad_idr) + '</div></div>' +
                '<div style="font-size:11.5px;text-align:right;">Triple: +' + rp(q.upgrade_triple_idr) + '<br>Double: +' + rp(q.upgrade_double_idr) + '</div></div>' +
                '<div class="mini-grid">' +
                '<div class="mini-box"><div class="lbl">Pax / Free</div><div class="v">' + esc(q.pax_per_bus) + ' pax (' + esc(freeTxt) + ')</div></div>' +
                '<div class="mini-box"><div class="lbl">Maskapai & Hari</div><div class="v">' + esc(q.airline_route) + ' (' + esc(q.duration_days) + 'H)</div></div>' +
                '<div class="mini-box"><div class="lbl">Hotel ' + esc(q.first_city) + '</div><div class="v">' + esc(q.hotel_1_nights) + 'N ' + esc(q.hotel_1_name) + '</div></div>' +
                '<div class="mini-box"><div class="lbl">Hotel ' + esc(q.second_city) + '</div><div class="v">' + esc(q.hotel_2_nights) + 'N ' + esc(q.hotel_2_name) + '</div></div></div>' +
                '<div style="font-size:11.5px;color:#475569;margin-top:6px;">Koper: <b>' + (q.include_koper ? 'Include' : 'Exclude') + '</b> • Album: <b>' + (q.include_album ? 'Include' : 'Exclude') + '</b> • Tambahan: <b>' + esc(q.extra_notes || '-') + '</b></div>' +
                '<div class="card-actions"><button type="button" class="btn-outline" data-act="copy-wa">📋 Salin Format WA</button>' +
                '<button type="button" class="btn-outline" data-act="gen-itin">🗓️ Buat Itinerary</button>' +
                '<button type="button" class="btn-outline" data-act="save-req">💾 Simpan Request</button></div>';
            box.querySelector('[data-act="copy-wa"]').addEventListener('click', function () { copyText(q.wa_quotation_text || ''); });
            box.querySelector('[data-act="gen-itin"]').addEventListener('click', function () { sendChatMessage('Buatkan itinerary untuk paket terakhir'); });
            box.querySelector('[data-act="save-req"]').addEventListener('click', function () { saveLastB2bRequest(); });
            return box;
        }

        if (p.type === 'upgrade_room' && p.upgrade) {
            var u = p.upgrade;
            box.innerHTML = '<div class="rich-header"><div class="rich-title">🛏️ Estimasi Upgrade Kamar</div><span class="status-tag st-info">SAR ' + esc(Number(u.kurs_sar).toLocaleString('id-ID')) + '</span></div>' +
                '<div class="mini-grid"><div class="mini-box"><div class="lbl">Tambahan TRIPLE / pax</div><div class="v" style="color:#0f766e;">+' + rp(u.upgrade_triple_idr) + '</div></div>' +
                '<div class="mini-box"><div class="lbl">Tambahan DOUBLE / pax</div><div class="v" style="color:#0f766e;">+' + rp(u.upgrade_double_idr) + '</div></div></div>' +
                '<div class="card-actions"><button type="button" class="btn-outline" data-act="copy-upg">📋 Salin Format WA</button></div>';
            box.querySelector('[data-act="copy-upg"]').addEventListener('click', function () { copyText(u.wa_text || ''); });
            return box;
        }

        if (p.type === 'itinerary' && p.itinerary) {
            var it = p.itinerary;
            var rowsHtml = (it.schedule || []).map(function (s) {
                return '<tr><td><b>' + esc(s.label) + '</b><br><span style="color:#64748b;">' + esc(s.city) + '</span></td><td>' + esc(s.activity) + '</td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">🗓️ Draf Program Perjalanan Group</div><button type="button" class="btn-outline" data-act="copy-it">📋 Salin WA</button></div>' +
                '<table class="data-table"><thead><tr><th style="width:32%;">Hari / Kota</th><th>Agenda Kegiatan</th></tr></thead><tbody>' + rowsHtml + '</tbody></table>';
            box.querySelector('[data-act="copy-it"]').addEventListener('click', function () { copyText(it.wa_text || ''); });
            return box;
        }

        return renderMoreCards(p, box);
    }

    function renderMoreCards(p, box) {
        if (p.type === 'b2b_history' && p.items) {
            var tr = p.items.map(function (r) {
                return '<tr><td><b>' + esc(r.agent_name) + '</b><br><span style="color:#64748b;">' + esc(r.departure_label) + '</span></td>' +
                    '<td>' + esc(r.pax_per_bus) + 'p/' + esc(r.duration_days) + 'H<br>' + esc(r.airline_route) + '</td>' +
                    '<td>' + esc(r.hotel_1_name) + ' (' + esc(r.hotel_1_nights) + 'N)<br>' + esc(r.hotel_2_name) + ' (' + esc(r.hotel_2_nights) + 'N)</td>' +
                    '<td><b>' + rp(r.price_quad_idr) + '</b></td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">📚 Referensi Paket B2B 1448H</div></div>' +
                '<table class="data-table"><thead><tr><th>Agen / Tgl</th><th>Pax / Flight</th><th>Hotel</th><th>QUAD</th></tr></thead><tbody>' + tr + '</tbody></table>';
            return box;
        }

        if (p.type === 'hotel_groups' && p.groups && p.groups.length) {
            var html = '<div class="rich-header"><div class="rich-title">🏨 Alokasi Grup & 3 Pilar (Namiroh Hotel)</div></div>';
            p.groups.forEach(function (g) {
                html += '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:8px;margin-bottom:8px;">' +
                    '<div style="font-weight:700;color:#0f172a;">' + esc(g.group_name) + ' <span style="font-weight:400;color:#64748b;">(' + esc(g.departure_date || '-') + ' • ' + esc(g.total_pax) + ' pax • ' + esc(g.duration_days || '-') + ')</span></div>';
                if (g.allocations && g.allocations.length) {
                    html += '<table class="data-table"><thead><tr><th>Kota / Hotel</th><th>Check In-Out</th><th>Kamar / Meals</th><th>3 Pilar (H/K/B)</th></tr></thead><tbody>';
                    g.allocations.forEach(function (a) {
                        html += '<tr><td><b>[' + esc(a.city) + ']</b> ' + esc(a.hotel_name) + '</td>' +
                            '<td>' + esc(a.check_in || '-') + ' s/d ' + esc(a.check_out || '-') + ' (' + esc(a.total_nights) + 'N)</td>' +
                            '<td>' + esc(a.rooms_summary) + ' • ' + esc(a.meals_plan || '-') + '</td>' +
                            '<td>' + statusBadge(a.hotel_status) + ' ' + statusBadge(a.catering_status) + ' ' + statusBadge(a.bus_status) + '</td></tr>';
                    });
                    html += '</tbody></table>';
                }
                html += '</div>';
            });
            box.innerHTML = html;
            return box;
        }

        if (p.type === 'hotel_sales_quote' && p.quote) {
            var q = p.quote;
            var dt = q.check_in_label ? ('IN ' + esc(q.check_in_label) + ' - ' + esc(q.check_out_label) + ' (' + esc(q.nights) + 'N)') : (esc(q.nights) + ' Malam');
            box.innerHTML =
                '<div class="rich-header"><div class="rich-title">🏨 ' + esc(q.hotel_name) + '</div><span class="status-tag st-ok">' + esc(q.city) + (q.area_zone && q.area_zone !== '-' ? (' · ' + esc(q.area_zone)) : '') + '</span></div>' +
                '<div class="price-hero"><div><div style="font-size:10.5px;opacity:.9;">RATE PER KAMAR / MALAM</div><div class="val">' + sar(q.final_rate_sar || q.rate_per_night_sar) + '</div></div>' +
                '<div style="font-size:11px;text-align:right;">Total: <b>' + sar(q.total_sar) + '</b><br>Est: ' + rp(q.total_idr) + '</div></div>' +
                '<div class="mini-grid"><div class="mini-box"><div class="lbl">Jadwal / Durasi</div><div class="v">' + dt + '</div></div>' +
                '<div class="mini-box"><div class="lbl">Kamar & Meal</div><div class="v">' + esc(q.rooms_qty) + ' ' + esc(q.room_type) + ' ' + esc(q.meal_plan) + '</div></div></div>' +
                '<div class="card-actions">' +
                '<button type="button" class="btn-outline" data-act="deal">✅ Saya Ambil</button>' +
                '<button type="button" class="btn-outline" data-act="nego">💬 Nego / Less</button>' +
                '<button type="button" class="btn-outline" data-act="upg">🛏️ Upgrade Double</button>' +
                '<button type="button" class="btn-outline" data-act="cpwa">📋 Salin WA</button></div>';
            box.querySelector('[data-act="deal"]').addEventListener('click', function () { sendChatMessage('Ok saya ambil, tolong buatkan invoicenya'); });
            box.querySelector('[data-act="nego"]').addEventListener('click', function () { sendChatMessage('Bisa kurang / less sedikit mbak?'); });
            box.querySelector('[data-act="upg"]').addEventListener('click', function () { sendChatMessage('Upgrade kamar ' + q.hotel_name + ' ' + q.nights + ' malam ke double berapa?'); });
            box.querySelector('[data-act="cpwa"]').addEventListener('click', function () { copyText(q.wa_text || ''); });
            return box;
        }

        if (p.type === 'hotel_upgrade' && p.upgrade) {
            var u = p.upgrade;
            var rm = u.room_rates;
            var rmHtml = rm ? ('<div class="mini-grid"><div class="mini-box"><div class="lbl">1 Kamar DOUBLE FB</div><div class="v">' + sar(rm.rate_dbl_sar) + '/mlm</div></div><div class="mini-box"><div class="lbl">Total ' + esc(u.hotel_1_nights) + 'N Double</div><div class="v">' + sar(rm.dbl_total_sar) + '</div></div></div>') : '';
            box.innerHTML =
                '<div class="rich-header"><div class="rich-title">🛏️ Upgrade Kamar — ' + esc(u.hotel_1_name) + ' (' + esc(u.hotel_1_nights) + 'N)</div></div>' +
                '<div class="mini-grid"><div class="mini-box"><div class="lbl">Upgrade Quad→Triple / pax</div><div class="v" style="color:#075e54;">+' + rp(u.upgrade_triple_idr) + '</div></div>' +
                '<div class="mini-box"><div class="lbl">Upgrade Quad→Double / pax</div><div class="v" style="color:#075e54;">+' + rp(u.upgrade_double_idr) + '</div></div></div>' + rmHtml +
                '<div class="card-actions"><button type="button" class="btn-outline" data-act="deal-u">✅ Pesan Upgrade Ini</button><button type="button" class="btn-outline" data-act="cp-u">📋 Salin WA</button></div>';
            box.querySelector('[data-act="deal-u"]').addEventListener('click', function () { sendChatMessage('Ok saya ambil upgrade kamar ini, tolong proses'); });
            box.querySelector('[data-act="cp-u"]').addEventListener('click', function () { copyText(u.wa_text || ''); });
            return box;
        }

        if (p.type === 'hotel_ramadhan_list' && p.items && p.items.length) {
            var rRows = p.items.map(function (it) {
                return '<tr><td><b>' + esc(it.hotel_name) + '</b><br><span style="color:#64748b;">' + esc(it.area_zone) + ' · ' + esc(it.season_period) + '</span></td>' +
                    '<td><b>' + sar(it.rate_quad_sar) + '</b>' + (it.is_package_rate ? ' <span class="status-tag st-warn">Paket</span>' : '/mlm') + '<br><span style="color:#64748b;">' + rp(it.est_quad_idr) + '</span></td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">🌙 ' + esc(p.title || 'Tarif Hotel Ramadhan') + '</div></div>' +
                '<table class="data-table"><thead><tr><th>Hotel / Zona / Periode</th><th>Quad (Iftar & Sahour)</th></tr></thead><tbody>' + rRows + '</tbody></table>';
            return box;
        }

        if (p.type === 'hotel_addons' && p.addons && p.addons.length) {
            var aRows = p.addons.map(function (a) {
                return '<tr><td><b>' + esc(a.name) + '</b><br><span style="color:#64748b;">' + esc(a.note) + '</span></td><td><b>' + esc(a.price) + '</b>' + (a.est_idr > 0 ? ('<br><span style="color:#64748b;">' + rp(a.est_idr) + '</span>') : '') + '</td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">✨ Layanan Tambahan Hotel & Saudi</div></div>' +
                '<table class="data-table"><thead><tr><th>Layanan</th><th>Tarif</th></tr></thead><tbody>' + aRows + '</tbody></table>' +
                '<div class="card-actions"><button type="button" class="btn-outline" data-act="ask-adm">💬 Pesan via Admin Hotel</button></div>';
            box.querySelector('[data-act="ask-adm"]').addEventListener('click', function () { sendChatMessage('Hubungi admin untuk pesan layanan tambahan'); });
            return box;
        }

        if (p.type === 'hotel_order_confirmed' && p.order) {
            var o = p.order;
            box.innerHTML = '<div class="rich-header"><div class="rich-title">✅ Pesanan Tercatat #ORD-' + esc(o.id) + '</div><span class="status-tag st-warn">Menunggu Invoice</span></div>' +
                '<div class="mini-grid"><div class="mini-box"><div class="lbl">Hotel</div><div class="v">' + esc(o.hotel_name) + ' (' + esc(o.city) + ')</div></div>' +
                '<div class="mini-box"><div class="lbl">Total</div><div class="v">' + sar(o.total_sar) + ' (' + rp(o.total_idr) + ')</div></div></div>';
            return box;
        }

        if (p.type === 'hotel_format_template' && p.template) {
            box.innerHTML = '<div class="rich-header"><div class="rich-title">📋 Format Request Hotel</div><button type="button" class="btn-outline" data-act="cp-fmt">📋 Salin Format</button></div><div class="wa-pre">' + esc(p.template) + '</div>';
            box.querySelector('[data-act="cp-fmt"]').addEventListener('click', function () { copyText(p.template); });
            return box;
        }
        if (p.type === 'hotel_rates' && p.rates && p.rates.items && p.rates.items.length) {
            var rt = p.rates;
            var rows = rt.items.map(function (it) {
                return '<tr><td><b>' + esc(it.hotel_name) + '</b><br><span style="color:#64748b;">' + esc(it.city) + '</span></td>' +
                    '<td>Q:' + esc(it.rate_quad_sar) + ' / T:' + esc(it.rate_trpl_sar) + ' / D:' + esc(it.rate_dbl_sar) + '</td>' +
                    '<td><b>' + sar(it.estimate_sar) + '</b><br>' + rp(it.estimate_idr) + '</td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">💰 Tarif Kamar Hotel (' + esc(rt.rooms) + ' kmr ' + esc(rt.room_type) + ' × ' + esc(rt.nights) + 'N)</div><span class="status-tag st-ok">SAR ' + esc(Number(rt.kurs_sar).toLocaleString('id-ID')) + '</span></div>' +
                '<table class="data-table"><thead><tr><th>Hotel / Kota</th><th>Rate / Malam (SAR)</th><th>Estimasi Total</th></tr></thead><tbody>' + rows + '</tbody></table>';
            return box;
        }

        if (p.type === 'hotel_daily_wa' && p.report) {
            box.innerHTML = '<div class="rich-header"><div class="rich-title">📋 Laporan Check-In WA (' + esc(p.date) + ')</div><button type="button" class="btn-outline" data-act="copy-rep">📋 Salin WA</button></div>' +
                '<div class="wa-pre">' + esc(p.report) + '</div>';
            box.querySelector('[data-act="copy-rep"]').addEventListener('click', function () { copyText(p.report); });
            return box;
        }

        if (p.type === 'hotel_ziarah' && p.items && p.items.length) {
            var zRows = p.items.map(function (z) {
                return '<tr><td>' + esc(z.ziarah_date || '-') + '</td><td><b>' + esc(z.group_name) + '</b></td><td>' + esc(z.destination_name) + '</td><td>' + esc(z.pax_count) + ' pax</td><td>' + statusBadge(z.status) + '</td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">🕌 Jadwal Ziarah Tambahan</div></div><table class="data-table"><thead><tr><th>Tgl</th><th>Grup</th><th>Tujuan</th><th>Pax</th><th>Status</th></tr></thead><tbody>' + zRows + '</tbody></table>';
            return box;
        }

        return renderTicketCards(p, box);
    }

    function renderTicketCards(p, box) {
        if (p.type === 'ticket_rates' && p.rates && p.rates.length) {
            var pax = Number(p.pax || 1);
            var rows = p.rates.map(function (r) {
                var unit = Number(r.sell_price_idr || 0);
                var totCell = pax > 1 ? ('<br><span style="color:#0f766e;">×' + pax + ' = ' + rp(unit * pax) + '</span>') : '';
                return '<tr><td><b>' + esc(r.airline_name) + '</b><br><span style="color:#64748b;">' + esc(r.origin_airport || '-') + ' ' + esc(r.route_pattern || '') + '</span></td>' +
                    '<td>' + esc(r.period_label || '-') + '<br><span style="color:#64748b;">' + esc(r.duration_label || '-') + '</span></td>' +
                    '<td><b>' + (unit > 0 ? rp(unit) : '-') + '</b>' + totCell + '</td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">✈️ Referensi Tarif Ticket Only 1448H' + (pax > 1 ? (' (' + pax + ' Pax)') : '') + '</div></div>' +
                '<table class="data-table"><thead><tr><th>Maskapai / Rute</th><th>Periode / Durasi</th><th>Estimasi Harga</th></tr></thead><tbody>' + rows + '</tbody></table>';
            return box;
        }

        if (p.type === 'ticket_flights' && p.flights && p.flights.length) {
            var fRows = p.flights.map(function (f) {
                var stCls = f.available_slot > 5 ? 'st-ok' : (f.available_slot > 0 ? 'st-warn' : 'st-bad');
                return '<tr><td><b>' + esc(f.tgl_berangkat || '-') + '</b><br>' + esc(f.jumlah_hari) + 'H</td>' +
                    '<td><b>' + esc(f.maskapai || '-') + '</b> (' + esc(f.kodeflight || '-') + ')<br>' + esc(f.keberangkatan) + ' → ' + esc(f.landing) + '</td>' +
                    '<td><span class="status-tag ' + stCls + '">Sisa ' + esc(f.available_slot) + ' / ' + esc(f.max_slot) + '</span></td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">🪑 Ketersediaan Seat Penerbangan (an.alhidayah.id)</div></div>' +
                '<table class="data-table"><thead><tr><th>Tgl</th><th>Maskapai / Rute</th><th>Seat</th></tr></thead><tbody>' + fRows + '</tbody></table>';
            return box;
        }

        if (p.type === 'ticket_invoices' && p.invoices && p.invoices.length) {
            var iRows = p.invoices.map(function (inv) {
                return '<tr><td><b>' + esc(inv.invoice_number) + '</b><br>' + esc(inv.contact_name) + '</td>' +
                    '<td>' + statusBadge(inv.status_label) + '<br><span style="color:#64748b;">JT: ' + esc(inv.due_date || '-') + '</span></td>' +
                    '<td>Total: ' + rp(inv.invoice_total) + '<br>Bayar: ' + rp(inv.paid_amount) + '<br><b>Sisa: ' + rp(inv.remaining_due) + '</b></td></tr>';
            }).join('');
            box.innerHTML = '<div class="rich-header"><div class="rich-title">🧾 Status Invoice Ticket Only (COA 4100)</div></div>' +
                '<table class="data-table"><thead><tr><th>Invoice / Pemesan</th><th>Status</th><th>Nominal</th></tr></thead><tbody>' + iRows + '</tbody></table>';
            return box;
        }

        if (p.type === 'quick_hints' && p.hints && p.hints.length) {
            box.innerHTML = '<div style="font-weight:700;margin-bottom:6px;color:#115e59;">💡 Klik contoh cepat:</div>' +
                '<div class="card-actions">' + p.hints.map(function (h) {
                    return '<button type="button" class="btn-outline" data-hint="' + esc(h) + '">' + esc(h) + '</button>';
                }).join('') + '</div>';
            box.querySelectorAll('[data-hint]').forEach(function (btn) {
                btn.addEventListener('click', function () { sendChatMessage(btn.getAttribute('data-hint')); });
            });
            return box;
        }

        return null;
    }

    function saveLastB2bRequest() {
        fetch(cfg.apiBase + '/b2b/save-request', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({
                session_token: sessionToken,
                agent_name: elName ? elName.value.trim() : '',
                agent_phone: elPhone ? elPhone.value.trim() : ''
            })
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            showToast((res && res.message) ? res.message : 'Selesai diproses.');
        })
        .catch(function () { showToast('Gagal menghubungi server.'); });
    }

    if (elForm) {
        elForm.addEventListener('submit', function (e) {
            e.preventDefault();
            sendChatMessage(elInput ? elInput.value : '');
        });
    }

    document.querySelectorAll('.q-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            sendChatMessage(chip.getAttribute('data-prompt'));
        });
    });

    var b2bForm = document.getElementById('b2bCalcForm');
    if (b2bForm) {
        b2bForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(b2bForm);
            var payload = {
                session_token: sessionToken,
                visitor_name: elName ? elName.value.trim() : '',
                visitor_phone: elPhone ? elPhone.value.trim() : '',
                agent_name: elName ? elName.value.trim() : '',
                pax_per_bus: Number(fd.get('pax_per_bus') || 35),
                free_pax: Number(fd.get('free_pax') || 0),
                duration_days: Number(fd.get('duration_days') || 12),
                first_city: fd.get('first_city') || 'MADINAH',
                airline_route: fd.get('airline_route') || 'Lion Air SUB-JED',
                departure_label: fd.get('departure_label') || 'Sesuai Request',
                hotel_1_name: fd.get('hotel_1_name') || '',
                hotel_1_nights: Number(fd.get('hotel_1_nights') || 4),
                hotel_2_name: fd.get('hotel_2_name') || '',
                hotel_2_nights: fd.get('hotel_2_nights') ? Number(fd.get('hotel_2_nights')) : null,
                include_koper: fd.get('include_koper') === '1',
                include_album: fd.get('include_album') === '1',
                extras: fd.getAll('extras[]')
            };
            closeCalcModal();
            appendMessage('user', 'Hitung Kalkulator B2B: ' + payload.pax_per_bus + ' pax (free ' + payload.free_pax + '), ' + payload.airline_route + ' ' + payload.duration_days + 'H', null);
            fetch(cfg.apiBase + '/b2b/calculate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.status && res.data) {
                    if (res.data.session_token) { sessionToken = res.data.session_token; localStorage.setItem(storageKey, sessionToken); }
                    var rep = res.data.reply || {};
                    appendMessage('bot', rep.text || 'Selesai.', rep.payload || null, rep.created_at, rep.message_id);
                } else {
                    appendMessage('bot', (res && res.message) || 'Gagal menghitung kalkulator.', null);
                }
            })
            .catch(function () { appendMessage('bot', 'Gagal menghitung ke server.', null); });
        });
    }

    var btnHEst = document.getElementById('btnHotelEstimate');
    if (btnHEst) {
        btnHEst.addEventListener('click', function () {
            var nm = ((document.getElementById('hotelEstName') || {}).value || '').trim();
            var dtIn = ((document.getElementById('hotelEstIn') || {}).value || '').trim();
            var dtOut = ((document.getElementById('hotelEstOut') || {}).value || '').trim();
            var rm = (document.getElementById('hotelEstRooms') || {}).value || '2';
            var nt = (document.getElementById('hotelEstNights') || {}).value || '4';
            var tp = (document.getElementById('hotelEstType') || {}).value || 'QUAD';
            var ml = (document.getElementById('hotelEstMeal') || {}).value || 'FB';
            var datePart = (dtIn && dtOut) ? ('in ' + dtIn + ' - ' + dtOut) : (nt + ' malam');
            closeCalcModal();
            sendChatMessage((nm || 'Hotel Makkah') + ' ' + datePart + ' ' + rm + ' kamar ' + tp + ' ' + ml);
        });
    }
    var btnHUpg = document.getElementById('btnHotelUpgrade');
    if (btnHUpg) {
        btnHUpg.addEventListener('click', function () {
            var nm = ((document.getElementById('hotelEstName') || {}).value || '').trim() || 'Matheer Jiwar';
            var nt = (document.getElementById('hotelEstNights') || {}).value || '5';
            closeCalcModal();
            sendChatMessage('Upgrade kamar ' + nm + ' ' + nt + ' malam ke double');
        });
    }
    var btnHRam = document.getElementById('btnHotelRamadhan');
    if (btnHRam) {
        btnHRam.addEventListener('click', function () {
            closeCalcModal();
            sendChatMessage('Tarif Ramadhan Ajyad 10 hari terakhir');
        });
    }
    var btnHAdd = document.getElementById('btnHotelAddons');
    if (btnHAdd) {
        btnHAdd.addEventListener('click', function () {
            closeCalcModal();
            sendChatMessage('Layanan tambahan hotel (RO ke FB, Extra Bed, Ziarah)');
        });
    }

    var btnTkt = document.getElementById('btnTktSearch');
    if (btnTkt) {
        btnTkt.addEventListener('click', function () {
            var air = (document.getElementById('tktAirline') || {}).value || '';
            var org = (document.getElementById('tktOrigin') || {}).value || '';
            var pax = (document.getElementById('tktPax') || {}).value || '1';
            closeCalcModal();
            sendChatMessage(('Harga tiket ' + air + ' ' + org + ' ' + pax + ' pax').replace(/\s+/g, ' ').trim());
        });
    }
    var btnTSlot = document.getElementById('btnTktSlots');
    if (btnTSlot) {
        btnTSlot.addEventListener('click', function () {
            var air = (document.getElementById('tktAirline') || {}).value || '';
            var org = (document.getElementById('tktOrigin') || {}).value || '';
            closeCalcModal();
            sendChatMessage(('Cek seat tersedia ' + air + ' ' + org).replace(/\s+/g, ' ').trim());
        });
    }
    var btnTInv = document.getElementById('btnTktInvoice');
    if (btnTInv) {
        btnTInv.addEventListener('click', function () {
            var inv = (document.getElementById('tktInvoiceNo') || {}).value || '';
            closeCalcModal();
            sendChatMessage(inv.trim() ? ('Cek invoice ' + inv.trim()) : 'Cek invoice INV-3519');
        });
    }

    function pollAdminReplies() {
        if (!sessionToken) return;
        fetch(cfg.apiBase + '/' + cfg.channel + '/poll?session_token=' + encodeURIComponent(sessionToken) + '&after_id=' + lastMsgId)
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.status && res.data) {
                    if (elStatusSub) {
                        var kursTxt = 'Kurs SAR Rp ' + Math.round(Number(cfg.kursSar || 4900)).toLocaleString('id-ID');
                        elStatusSub.textContent = res.data.human_takeover
                            ? ('Admin Live · ' + (cfg.picName || 'Admin') + ' sedang menangani chat Anda')
                            : ('Online · Otomatis + ' + (cfg.picName || 'Admin') + ' · ' + kursTxt);
                    }
                    if (res.data.messages && res.data.messages.length) {
                        res.data.messages.forEach(function (m) {
                            if (m.sender !== 'user') {
                                appendMessage(m.sender, m.text, m.payload, m.created_at, m.id);
                            } else {
                                renderedMsgIds[m.id] = true;
                                if (Number(m.id) > lastMsgId) lastMsgId = Number(m.id);
                            }
                        });
                    }
                }
            })
            .catch(function () {});
    }

    function initChat() {
        if (sessionToken) {
            fetch(cfg.apiBase + '/' + cfg.channel + '/history?session_token=' + encodeURIComponent(sessionToken))
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.status && res.data && res.data.messages && res.data.messages.length) {
                        res.data.messages.forEach(function (m) { appendMessage(m.sender, m.text, m.payload, m.created_at, m.id); });
                        return;
                    }
                    sendChatMessage('halo');
                })
                .catch(function () { sendChatMessage('halo'); });
        } else {
            sendChatMessage('halo');
        }
        setInterval(pollAdminReplies, 4000);
    }

    initChat();
})();
