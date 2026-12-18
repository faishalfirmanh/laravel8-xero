/* Namiroh Hotel Operational Enhancements v2 (Email #359 & #361) */

// =========================================================================
// 1. LAPORAN HARIAN WA TERPISAH (KANTOR / AGENT / BELI HOTEL x MADINAH / MAKKAH)
// =========================================================================
function setReportSource(src) {
    currentReportSource = src || 'KANTOR';
    const btnK = document.getElementById('btn-subtab-kantor');
    const btnA = document.getElementById('btn-subtab-agen');
    const btnB = document.getElementById('btn-subtab-beli');
    if (btnK) btnK.className = 'btn sub-tab-btn ' + (currentReportSource === 'KANTOR' ? 'btn-primary active' : 'btn-outline-primary');
    if (btnA) btnA.className = 'btn sub-tab-btn ' + (currentReportSource === 'AGENT' ? 'btn-primary active' : 'btn-outline-primary');
    if (btnB) btnB.className = 'btn sub-tab-btn ' + (currentReportSource === 'BELI_HOTEL' ? 'btn-success active' : 'btn-outline-success');
    generateReport();
}

function renderWaPanel(cityKey, dataObj, fallbackLabel) {
    const titleEl = document.getElementById(`wa-title-${cityKey}`);
    const visEl = document.getElementById(`report-visual-${cityKey}`);
    const boxEl = document.getElementById(`report-content-${cityKey}`);
    if (!boxEl) return;
    if (!dataObj) {
        boxEl.innerText = `Gagal memuat laporan ${fallbackLabel}.`;
        if (visEl) visEl.innerHTML = '';
        return;
    }
    if (titleEl && dataObj.header) {
        const icon = cityKey === 'madinah' ? 'fa-mosque' : 'fa-kaaba';
        titleEl.innerHTML = `<i class="fa-solid ${icon} me-1"></i> ${escHtml(dataObj.header)}`;
    }
    boxEl.innerText = dataObj.report || '';
    const meta = dataObj.groups_meta || [];
    if (!visEl) return;
    if (meta.length === 0) {
        visEl.innerHTML = '<div class="small text-muted fst-italic">0 grup check-in pada tanggal ini.</div>';
        return;
    }
    const cards = meta.map(m => {
        const b = m.brand_meta;
        const isBeli = m.source_category === 'BELI_HOTEL';
        const accent = isBeli
            ? 'border-left:5px solid #0f766e;background:#f0fdfa;'
            : (b ? `border-left:5px solid ${b.color};background:${b.bg};` : 'border-left:4px solid #cbd5e1;background:#f8fafc;');
        const bBadge = isBeli
            ? '<span class="badge brand-badge-BELI_HOTEL me-1">BELI HOTEL</span>'
            : (b ? `<span class="badge me-1" style="background:${b.color};color:#fff;">${escHtml(b.label)}</span>` : '<span class="badge brand-badge-AGEN me-1">AGENT</span>');
        const hotels = (m.allocations || []).map(a => `<b>${escHtml(a.hotel)}</b> <small class="text-muted">(${escHtml(a.rooms)})</small>`).join(' &bull; ');
        const paxTag = (isBeli && !(m.total_pax > 0)) ? '' : ` &mdash; <span class="badge bg-dark">${m.total_pax || 0} PAX</span>`;
        return `<div class="p-2 rounded mb-1 small" style="${accent}">${bBadge}<b>${escHtml(m.group_name)}</b> ${m.duration_days ? '(' + escHtml(m.duration_days) + ')' : ''}${paxTag}<div class="mt-1">${hotels}</div></div>`;
    }).join('');
    visEl.innerHTML = `<div class="small fw-bold text-muted mb-1">${dataObj.total_groups || meta.length} Grup / ${dataObj.total_allocations || 0} Hotel:</div>${cards}`;
}

function generateReport() {
    const dateInput = document.getElementById('report-date');
    if (dateInput && !dateInput.value) dateInput.value = getWibDateStr(0);
    const date = dateInput ? dateInput.value : getWibDateStr(0);
    const city = document.getElementById('report-city').value;
    const colMad = document.getElementById('wa-col-madinah');
    const colMak = document.getElementById('wa-col-makkah');

    if (city === 'MADINAH') { colMad.className = 'col-12'; colMak.classList.add('d-none'); }
    else if (city === 'MAKKAH') { colMak.className = 'col-12'; colMad.classList.add('d-none'); }
    else { colMad.className = 'col-lg-6'; colMak.className = 'col-lg-6'; }

    const boxMad = document.getElementById('report-content-madinah');
    const boxMak = document.getElementById('report-content-makkah');
    if (boxMad) boxMad.innerText = 'Menghasilkan laporan Madinah...';
    if (boxMak) boxMak.innerText = 'Menghasilkan laporan Makkah...';

    let url = `/api/v1/namiroh-hotel/report/daily-wa?date=${encodeURIComponent(date)}&source=${encodeURIComponent(currentReportSource || 'KANTOR')}`;
    url += city ? `&city=${encodeURIComponent(city)}` : '&split_city=1';

    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json()).then(res => {
            if (res.status && res.data) {
                if (res.data.split_city) {
                    renderWaPanel('madinah', res.data.madinah, 'Madinah');
                    renderWaPanel('makkah', res.data.makkah, 'Makkah');
                } else if (city === 'MADINAH') renderWaPanel('madinah', res.data, 'Madinah');
                else if (city === 'MAKKAH') renderWaPanel('makkah', res.data, 'Makkah');
            } else {
                if (boxMad) boxMad.innerText = res.message || 'Gagal memuat laporan.';
                if (boxMak) boxMak.innerText = res.message || 'Gagal memuat laporan.';
            }
        })
        .catch(err => {
            if (boxMad) boxMad.innerText = 'Error: ' + err.message;
            if (boxMak) boxMak.innerText = 'Error: ' + err.message;
        });
}

function copyReportBox(elId, label) {
    const el = document.getElementById(elId);
    const text = el ? el.innerText : '';
    if (!text || text.startsWith('Menghasilkan')) {
        Swal.fire('Info', 'Silakan klik Tampilkan terlebih dahulu.', 'info');
        return;
    }
    navigator.clipboard.writeText(text).then(() => {
        Swal.fire({ icon: 'success', title: `Laporan ${label} Disalin!`, text: 'Siap ditempel ke WhatsApp.', timer: 1800, showConfirmButton: false });
    });
}

// =========================================================================
// 2. TAB KHUSUS BELI HOTEL (EMAIL #359 & #361)
// =========================================================================
function initBeliHotelTab() {
    if (!beliHotelInitialized) {
        beliHotelInitialized = true;
        loadBeliHotelMonths(true);
    } else {
        loadBeliHotelAllocations(bhCurrentPage);
    }
}

function loadBeliHotelMonths(autoSelectReal = false) {
    fetch('/api/v1/namiroh-hotel/groups-months?source_category=BELI_HOTEL', { headers: { 'Accept': 'application/json' } })
        .then(r => r.json()).then(res => {
            const d = res.data || {};
            bhMonthsList = d.months || [];
            const realYm = getBrowserCurrentYM() || d.current_month || '';
            if (autoSelectReal) {
                const exact = bhMonthsList.find(x => x.ym === realYm);
                bhCurrentMonth = exact ? exact.ym : '';
            }
            renderBeliHotelMonthPills(d.total_all || 0);
            if (autoSelectReal) loadBeliHotelAllocations(1);
        }).catch(() => { if (autoSelectReal) loadBeliHotelAllocations(1); });
}

function renderBeliHotelMonthPills(totalAll = null) {
    const box = document.getElementById('bh-month-pills');
    const lbl = document.getElementById('bh-active-month-label');
    if (!box) return;
    const allCnt = totalAll !== null ? totalAll : bhMonthsList.reduce((a, b) => a + (parseInt(b.total_groups) || 0), 0);
    let html = `<button type="button" class="month-pill ${bhCurrentMonth === '' ? 'active' : ''}" onclick="selectBeliHotelMonth('')">Semua Bulan <span class="month-count">${allCnt}</span></button>`;
    bhMonthsList.forEach(item => {
        const isAct = bhCurrentMonth === item.ym;
        html += `<button type="button" class="month-pill ${isAct ? 'active' : ''}" onclick="selectBeliHotelMonth('${item.ym}')">${formatMonthLabelID(item.ym)} <span class="month-count">${item.total_groups}</span></button>`;
    });
    box.innerHTML = html;
    if (lbl) lbl.innerHTML = bhCurrentMonth ? `Aktif: ${formatMonthLabelID(bhCurrentMonth)}` : 'Aktif: Semua Bulan';
}

function selectBeliHotelMonth(ym) {
    bhCurrentMonth = ym || '';
    renderBeliHotelMonthPills();
    loadBeliHotelAllocations(1);
}

function setBeliHotelAlertFilter(alertKey) {
    bhAlertFilter = alertKey || '';
    ['', 'checkin_today', 'checkin_tomorrow', 'checkout_today', 'checkout_tomorrow'].forEach(k => {
        const el = document.getElementById(k ? `bh-chip-${k}` : 'bh-chip-all');
        if (el) el.classList.toggle('active', bhAlertFilter === k);
    });
    loadBeliHotelAllocations(1);
}

function resetBeliHotelFilters() {
    document.getElementById('bh-filter-search').value = '';
    document.getElementById('bh-filter-city').value = '';
    document.getElementById('bh-filter-status').value = '';
    bhCurrentMonth = '';
    setBeliHotelAlertFilter('');
    renderBeliHotelMonthPills();
}

function onBeliHotelSearchInput() {
    clearTimeout(bhSearchTimeout);
    bhSearchTimeout = setTimeout(() => loadBeliHotelAllocations(1), 350);
}

function openAddBeliHotelModal() {
    openAddGroupModal('');
    const catSel = document.getElementById('grp-source-cat');
    if (catSel) catSel.value = 'BELI_HOTEL';
    const preview = document.getElementById('grp-brand-preview');
    if (preview) { preview.className = 'badge brand-badge-BELI_HOTEL'; preview.innerText = 'Beli Hotel (Hotel Only)'; }
}
function renderBeliHotelRows(groups) {
    let rows = '';
    groups.forEach(g => {
        const allocs = g.allocations || [];
        const safeName = escHtml(g.group_name || g.group_code);
        const safeJs = (g.group_name || g.group_code || '').replace(/'/g, "\\'");
        const notesHtml = g.notes ? `<div class="small text-muted fst-italic mt-1">${escHtml(g.notes)}</div>` : '';
        const paxHtml = g.total_pax > 0 ? `<span class="badge bg-secondary ms-1">${g.total_pax} PAX</span>` : '';
        const rowSpan = Math.max(1, allocs.length);
        const mergedTd = `<td rowspan="${rowSpan}" class="group-merged-cell p-2" style="border-left:5px solid #0f766e;background:#f0fdfa;">
            <div class="d-flex justify-content-between align-items-start gap-1">
                <span class="badge brand-badge-BELI_HOTEL">BELI HOTEL</span>
                <div class="d-flex gap-1">
                    <button class="btn btn-outline-primary btn-action" title="Edit Beli Hotel" onclick="openEditGroupModal(${g.id})"><i class="fa-solid fa-pen-to-square"></i></button>
                    <button class="btn btn-outline-danger btn-action" title="Hapus" onclick="deleteGroupWithReason(${g.id}, '${safeJs}')"><i class="fa-solid fa-trash"></i></button>
                </div>
            </div>
            <div class="fw-bold text-dark mt-1">${safeName}${paxHtml}</div>
            <div class="small text-muted">${g.source_sheet ? escHtml(g.source_sheet) : 'Input Manual'}</div>
            ${notesHtml}
        </td>`;
        if (allocs.length === 0) {
            rows += `<tbody class="group-block"><tr>${mergedTd}<td colspan="9" class="text-center text-muted small">Belum ada alokasi hotel.</td></tr></tbody>`;
            return;
        }
        let trs = '';
        allocs.forEach((a, idx) => {
            const alertMeta = getScheduleAlertMeta(a.check_in, a.check_out, a.reservation_hotel_status);
            const supName = a.supplier ? escHtml(a.supplier.name) : '<span class="text-muted">-</span>';
            trs += `<tr id="row-bh-alloc-${a.id}" class="${alertMeta.rowClass}">
                ${idx === 0 ? mergedTd : ''}
                <td class="text-center"><span class="badge ${a.city === 'MADINAH' ? 'badge-madinah' : 'badge-makkah'}">${a.city}</span></td>
                <td class="fw-bold">${escHtml(a.hotel_name_raw)}</td>
                <td><span class="badge bg-light text-dark border">${supName}</span></td>
                <td><small class="fw-semibold">${formatDateRangeID(a.check_in, a.check_out)} <span class="text-primary">(${a.total_nights}N)</span></small>${alertMeta.badgesHtml}</td>
                <td><small class="fw-semibold">${escHtml(a.room_summary_text || '-')}</small></td>
                <td><small class="text-muted">${escHtml(a.voucher_number || '-')}</small></td>
                <td><select class="form-select inline-select" onchange="inlineUpdateMeals(${a.id}, this.value)"><option value="FB" ${a.meals_plan==='FB'?'selected':''}>FB</option><option value="BB" ${a.meals_plan==='BB'?'selected':''}>BB</option><option value="RO" ${a.meals_plan==='RO'?'selected':''}>RO</option></select></td>
                <td><select class="form-select inline-select ${getStatusBadgeClass(a.reservation_hotel_status)}" onchange="inlineUpdateStatusWithColor(this, ${a.id})"><option value="CONFIRMED" ${a.reservation_hotel_status==='CONFIRMED'?'selected':''}>CONFIRMED</option><option value="CHECKED_IN" ${a.reservation_hotel_status==='CHECKED_IN'?'selected':''}>CHECK IN</option><option value="CHECKED_OUT" ${a.reservation_hotel_status==='CHECKED_OUT'?'selected':''}>CHECK OUT</option><option value="AMEND" ${a.reservation_hotel_status==='AMEND'?'selected':''}>AMEND</option><option value="PENDING" ${a.reservation_hotel_status==='PENDING'?'selected':''}>PENDING</option><option value="CANCELLED" ${a.reservation_hotel_status==='CANCELLED'?'selected':''}>CANCELLED</option></select></td>
                <td class="text-center"><button class="btn btn-outline-danger btn-action" title="Hapus Hotel" onclick="deleteAllocationWithReason(${a.id})"><i class="fa-solid fa-xmark"></i></button></td>
            </tr>`;
        });
        rows += `<tbody class="group-block">${trs}</tbody>`;
    });
    return rows;
}
function loadBeliHotelAllocations(page = 1) {
    bhCurrentPage = page;
    const container = document.getElementById('beli-hotel-container');
    if (!container) return;
    container.innerHTML = '<div class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat data Beli Hotel...</div>';

    const keyword = (document.getElementById('bh-filter-search')?.value || '').trim();
    const city = document.getElementById('bh-filter-city')?.value || '';
    const status = document.getElementById('bh-filter-status')?.value || '';

    let url = `/api/v1/namiroh-hotel/groups-allocations?source_category=BELI_HOTEL&page=${page}&per_page=100&sort_dir=asc`;
    if (bhCurrentMonth && !bhAlertFilter) url += `&departure_month=${encodeURIComponent(bhCurrentMonth)}`;
    if (bhAlertFilter) url += `&schedule_alert=${encodeURIComponent(bhAlertFilter)}`;
    if (keyword) url += `&search=${encodeURIComponent(keyword)}`;
    if (city) url += `&city=${encodeURIComponent(city)}`;
    if (status) url += `&status=${encodeURIComponent(status)}`;

    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json()).then(res => {
            const p = res.data || {};
            if (p.today_wib) serverTodayWib = p.today_wib;
            if (p.tomorrow_wib) serverTomorrowWib = p.tomorrow_wib;
            updateAlertCounters('bh', p.alert_counts);
            const groups = p.data || [];
            document.getElementById('bh-view-count').innerText = `Menampilkan ${p.from || 0} - ${p.to || 0} dari ${(p.total || 0).toLocaleString()} transaksi Beli Hotel`;
            document.getElementById('bh-pagination-info').innerText = `Halaman ${bhCurrentPage} dari ${p.last_page || 1} (${(p.total || 0).toLocaleString()} data)`;

            if (groups.length === 0) {
                container.innerHTML = '<div class="alert alert-light text-center py-4 border">Tidak ada data Beli Hotel yang sesuai filter.</div>';
                document.getElementById('bh-pagination-links').innerHTML = '';
                return;
            }
            const rows = renderBeliHotelRows(groups);
            container.innerHTML = `<div class="table-responsive"><table class="table table-sm table-hover align-middle dep-group-table"><thead class="table-light"><tr><th>Pembeli Hotel</th><th class="text-center">Kota</th><th>Hotel</th><th>Syarikah</th><th>Check In - Out</th><th>Kamar</th><th>No. Res</th><th>Meals</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>${rows}</table></div>`;
            const pl = document.getElementById('bh-pagination-links');
            const lp = p.last_page || 1;
            if (lp <= 1) pl.innerHTML = '';
            else {
                let ph = `<li class="page-item ${bhCurrentPage <= 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadBeliHotelAllocations(${bhCurrentPage - 1})">Prev</button></li>`;
                for (let i = Math.max(1, bhCurrentPage - 2); i <= Math.min(lp, bhCurrentPage + 2); i++) ph += `<li class="page-item ${i === bhCurrentPage ? 'active' : ''}"><button class="page-link" onclick="loadBeliHotelAllocations(${i})">${i}</button></li>`;
                ph += `<li class="page-item ${bhCurrentPage >= lp ? 'disabled' : ''}"><button class="page-link" onclick="loadBeliHotelAllocations(${bhCurrentPage + 1})">Next</button></li>`;
                pl.innerHTML = ph;
            }
        });
}
// =========================================================================
// 3. MODAL EDIT GRUP KEBERANGKATAN & BELI HOTEL (EMAIL #359)
// =========================================================================
function buildSupplierOptionsHtml(selectedId) {
    let opts = '<option value="">-- Pilih Syarikah --</option>';
    (allSuppliersList || []).forEach(s => {
        const sel = String(s.id) === String(selectedId || '') ? 'selected' : '';
        opts += `<option value="${s.id}" ${sel}>${escHtml(s.name)}</option>`;
    });
    return opts;
}

function calcEditAllocNights(el) {
    const card = el.closest('.edit-alloc-card');
    if (!card) return;
    const cin = card.querySelector('.ea-in').value;
    const cout = card.querySelector('.ea-out').value;
    if (cin && cout) {
        card.querySelector('.ea-nights').value = Math.max(0, Math.round((new Date(cout) - new Date(cin)) / 86400000));
    }
}

function buildEditRoomInputsHtml(a) {
    const rQty = (t) => (!a || !Array.isArray(a.rooms)) ? 0 : a.rooms.filter(r => String(r.room_type).toUpperCase() === t).reduce((s, r) => s + (parseInt(r.quantity) || 0), 0);
    const defs = [['QUAD','QUAD','ea-r-quad'], ['TRIPLE','TRPL','ea-r-triple'], ['DOUBLE','DBL','ea-r-double'], ['QUINT','QNT','ea-r-quint'], ['BED','BED','ea-r-bed'], ['ROOM_ONLY','RO','ea-r-ro']];
    return defs.map(([type, lbl, cls]) => `<div class="col-4 col-md-2"><div class="input-group input-group-sm"><span class="input-group-text">${lbl}</span><input type="number" class="form-control ${cls}" min="0" value="${rQty(type)}"></div></div>`).join('');
}

function addEditAllocRow(a = null) {
    const wrap = document.getElementById('edit-allocs-container');
    if (!wrap) return;
    const idVal = a && a.id ? a.id : '';
    const cityVal = a && a.city ? String(a.city).toUpperCase() : 'MADINAH';
    const hotelVal = a && a.hotel_name_raw ? a.hotel_name_raw : '';
    const supVal = a && a.supplier_id ? a.supplier_id : '';
    const vouchVal = a && a.voucher_number ? a.voucher_number : '';
    const inVal = a && a.check_in ? String(a.check_in).substring(0, 10) : '';
    const outVal = a && a.check_out ? String(a.check_out).substring(0, 10) : '';
    const nightsVal = a && a.total_nights != null ? a.total_nights : 0;
    const mealsVal = a && a.meals_plan ? a.meals_plan : 'FB';
    const statusVal = a && a.reservation_hotel_status ? a.reservation_hotel_status : 'CONFIRMED';

    const card = document.createElement('div');
    card.className = 'edit-alloc-card';
    card.innerHTML = `<input type="hidden" class="ea-id" value="${escHtml(idVal)}">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-secondary">Alokasi Hotel ${idVal ? '#' + idVal : '(Baru)'}</span>
            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="this.closest('.edit-alloc-card').remove()"><i class="fa-solid fa-trash me-1"></i>Hapus Baris</button>
        </div>
        <div class="row g-2">
            <div class="col-md-2"><label class="form-label small fw-bold mb-0">Kota</label><select class="form-select form-select-sm ea-city">${['MADINAH','MAKKAH','JEDDAH','TRANSIT'].map(c=>`<option value="${c}" ${cityVal===c?'selected':''}>${c}</option>`).join('')}</select></div>
            <div class="col-md-4"><label class="form-label small fw-bold mb-0">Nama Hotel *</label><input type="text" class="form-control form-control-sm ea-hotel" value="${escHtml(hotelVal)}" required></div>
            <div class="col-md-3"><label class="form-label small fw-bold mb-0">Syarikah</label><select class="form-select form-select-sm ea-supplier">${buildSupplierOptionsHtml(supVal)}</select></div>
            <div class="col-md-3"><label class="form-label small fw-bold mb-0">No. Voucher / Res</label><input type="text" class="form-control form-control-sm ea-voucher" value="${escHtml(vouchVal)}"></div>
            <div class="col-md-3"><label class="form-label small fw-bold mb-0">Check-In *</label><input type="date" class="form-control form-control-sm ea-in" value="${escHtml(inVal)}" onchange="calcEditAllocNights(this)" required></div>
            <div class="col-md-3"><label class="form-label small fw-bold mb-0">Check-Out *</label><input type="date" class="form-control form-control-sm ea-out" value="${escHtml(outVal)}" onchange="calcEditAllocNights(this)" required></div>
            <div class="col-md-2"><label class="form-label small fw-bold mb-0">Malam</label><input type="number" class="form-control form-control-sm ea-nights" value="${nightsVal}" min="0"></div>
            <div class="col-md-2"><label class="form-label small fw-bold mb-0">Meals</label><select class="form-select form-select-sm ea-meals">${['FB','BB','RO'].map(m=>`<option value="${m}" ${mealsVal===m?'selected':''}>${m}</option>`).join('')}</select></div>
            <div class="col-md-2"><label class="form-label small fw-bold mb-0">Status</label><select class="form-select form-select-sm ea-status">${['CONFIRMED','CHECKED_IN','CHECKED_OUT','AMEND','PENDING','CANCELLED'].map(s=>`<option value="${s}" ${statusVal===s?'selected':''}>${s.replace('_',' ')}</option>`).join('')}</select></div>
            <div class="col-12 mt-1"><div class="row g-1">${buildEditRoomInputsHtml(a)}</div></div>
        </div>`;
    wrap.appendChild(card);
}
function openEditGroupModal(groupId) {
    const wrap = document.getElementById('edit-allocs-container');
    if (wrap) wrap.innerHTML = '<div class="text-center py-3 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat data grup...</div>';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditGroup')).show();

    fetch(`/api/v1/namiroh-hotel/groups/${groupId}`, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json()).then(res => {
            if (!res.status || !res.data) {
                Swal.fire('Error', res.message || 'Gagal memuat detail grup.', 'error');
                return;
            }
            const g = res.data;
            document.getElementById('edit-grp-id').value = g.id;
            document.getElementById('edit-grp-name').value = g.group_name || '';
            document.getElementById('edit-grp-category').value = g.source_category || 'AGEN';
            document.getElementById('edit-grp-dep-date').value = g.departure_date ? String(g.departure_date).substring(0, 10) : '';
            document.getElementById('edit-grp-pax').value = g.total_pax || 0;
            document.getElementById('edit-grp-duration').value = g.duration_days || '';
            document.getElementById('edit-grp-flight').value = g.flight_route || '';
            document.getElementById('edit-grp-order').value = g.program_order || 'MADINAH_FIRST';
            document.getElementById('edit-grp-guide').value = g.guide_name || '';
            document.getElementById('edit-grp-notes').value = g.notes || '';
            wrap.innerHTML = '';
            const allocs = g.allocations || [];
            if (allocs.length === 0) addEditAllocRow();
            else allocs.forEach(a => addEditAllocRow(a));
        }).catch(err => Swal.fire('Error', err.message, 'error'));
}

document.addEventListener('DOMContentLoaded', () => {
    const editForm = document.getElementById('formEditGroup');
    if (!editForm) return;
    editForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const gid = document.getElementById('edit-grp-id').value;
        const btn = document.getElementById('btn-save-edit-group');
        const allocs = [];
        document.querySelectorAll('#edit-allocs-container .edit-alloc-card').forEach(card => {
            const hotel = card.querySelector('.ea-hotel').value.trim();
            const cin = card.querySelector('.ea-in').value;
            const cout = card.querySelector('.ea-out').value;
            if (!hotel || !cin || !cout) return;
            const rooms = [];
            [['QUAD','.ea-r-quad'],['TRIPLE','.ea-r-triple'],['DOUBLE','.ea-r-double'],['QUINT','.ea-r-quint'],['BED','.ea-r-bed'],['ROOM_ONLY','.ea-r-ro']].forEach(([t, sel]) => {
                const q = parseInt(card.querySelector(sel).value) || 0;
                if (q > 0) rooms.push({ room_type: t, quantity: q });
            });
            const aid = card.querySelector('.ea-id').value;
            allocs.push({
                id: aid ? parseInt(aid) : null,
                city: card.querySelector('.ea-city').value,
                hotel_name_raw: hotel,
                supplier_id: card.querySelector('.ea-supplier').value ? parseInt(card.querySelector('.ea-supplier').value) : null,
                voucher_number: card.querySelector('.ea-voucher').value.trim() || null,
                check_in: cin, check_out: cout,
                total_nights: parseInt(card.querySelector('.ea-nights').value) || 0,
                meals_plan: card.querySelector('.ea-meals').value,
                reservation_hotel_status: card.querySelector('.ea-status').value,
                rooms: rooms,
            });
        });
        const payload = {
            group_name: document.getElementById('edit-grp-name').value.trim(),
            source_category: document.getElementById('edit-grp-category').value,
            departure_date: document.getElementById('edit-grp-dep-date').value || null,
            total_pax: parseInt(document.getElementById('edit-grp-pax').value) || 0,
            duration_days: document.getElementById('edit-grp-duration').value.trim() || null,
            flight_route: document.getElementById('edit-grp-flight').value.trim() || null,
            program_order: document.getElementById('edit-grp-order').value,
            guide_name: document.getElementById('edit-grp-guide').value.trim() || null,
            notes: document.getElementById('edit-grp-notes').value.trim() || null,
            allocations: allocs,
        };
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';
        fetch(`/api/v1/namiroh-hotel/groups/${gid}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        }).then(r => r.json()).then(res => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Simpan Perubahan';
            if (res.status) {
                bootstrap.Modal.getInstance(document.getElementById('modalEditGroup')).hide();
                Swal.fire({ icon: 'success', title: 'Perubahan Disimpan!', text: res.message || 'Data grup berhasil diperbarui.', timer: 1800, showConfirmButton: false });
                loadOverallStats();
                loadDepartureMonths(false);
                reloadActiveAllocView(currentPage);
                if (beliHotelInitialized) { loadBeliHotelMonths(false); loadBeliHotelAllocations(bhCurrentPage); }
                generateReport();
            } else {
                Swal.fire('Gagal Menyimpan', res.message || 'Periksa kembali data Anda.', 'error');
            }
        }).catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Simpan Perubahan';
            Swal.fire('Error', err.message, 'error');
        });
    });
});
