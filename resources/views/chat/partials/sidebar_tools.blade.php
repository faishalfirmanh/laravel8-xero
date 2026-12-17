@if($channel === 'b2b')
<div class="side-card">
    <h3>🧮 Kalkulator Paket Request B2B</h3>
    <form id="b2bCalcForm">
        <div class="form-grid">
            <div class="form-group"><label>Pax / Bis</label><input type="number" name="pax_per_bus" class="form-control" value="35" min="1" max="200"></div>
            <div class="form-group"><label>Free Pax</label><input type="number" name="free_pax" class="form-control" value="1" min="0" max="20"></div>
            <div class="form-group"><label>Durasi (Hari)</label><input type="number" name="duration_days" class="form-control" value="12" min="5" max="30"></div>
            <div class="form-group"><label>Rute Awal</label>
                <select name="first_city" class="form-control"><option value="MADINAH" selected>Madinah Dulu</option><option value="MAKKAH">Makkah Dulu</option></select>
            </div>
            <div class="form-group full"><label>Maskapai & Rute</label><input type="text" name="airline_route" class="form-control" value="Lion Air SUB-JED" placeholder="Lion SUB-JED / Garuda CGK-JED"></div>
            <div class="form-group full"><label>Bulan / Tgl Keberangkatan</label><input type="text" name="departure_label" class="form-control" value="Januari 2027" placeholder="Syawal / 15 Jan 2027"></div>
            <div class="form-group"><label>Hotel Kota 1</label><input type="text" name="hotel_1_name" class="form-control" value="Amjad Assalam"></div>
            <div class="form-group"><label>Malam 1</label><input type="number" name="hotel_1_nights" class="form-control" value="4" min="1" max="20"></div>
            <div class="form-group"><label>Hotel Kota 2</label><input type="text" name="hotel_2_name" class="form-control" value="Matheer Jiwar"></div>
            <div class="form-group"><label>Malam 2 (Auto)</label><input type="number" name="hotel_2_nights" class="form-control" placeholder="Otomatis"></div>
        </div>
        <div class="form-group">
            <label>Fasilitas & Request Tambahan</label>
            <div class="check-grid">
                <label class="check-chip"><input type="checkbox" name="include_koper" value="1"> Koper</label>
                <label class="check-chip"><input type="checkbox" name="include_album" value="1"> Album</label>
                <label class="check-chip"><input type="checkbox" name="extras[]" value="thaif"> Thaif</label>
                <label class="check-chip"><input type="checkbox" name="extras[]" value="raudhah"> Raudhah</label>
                <label class="check-chip"><input type="checkbox" name="extras[]" value="kereta"> Kereta</label>
                <label class="check-chip"><input type="checkbox" name="extras[]" value="jabal_magnet"> Jabal Magnet</label>
            </div>
        </div>
        <button type="submit" class="btn-primary" style="margin-top:8px;">⚡ Hitung Estimasi Harga B2B</button>
    </form>
</div>
@elseif($channel === 'hotel')
<div class="side-card">
    <h3>🏨 Pencarian Cepat Sistem Hotel</h3>
    <div class="form-group"><label>Cari Grup / Hotel</label><input type="text" id="hotelQuickSearch" class="form-control" placeholder="Nama grup / brand / hotel"></div>
    <button type="button" class="btn-primary" id="btnHotelSearchGroup">🔍 Cek Alokasi 3 Pilar</button>
    <hr style="margin:10px 0;border:0;border-top:1px solid #e2e8f0;">
    <div class="form-grid">
        <div class="form-group full"><label>Estimasi Hotel Only</label><input type="text" id="hotelEstName" class="form-control" placeholder="Amjad / Matheer Jiwar"></div>
        <div class="form-group"><label>Kamar</label><input type="number" id="hotelEstRooms" class="form-control" value="10" min="1"></div>
        <div class="form-group"><label>Malam</label><input type="number" id="hotelEstNights" class="form-control" value="4" min="1"></div>
        <div class="form-group full"><label>Tipe Kamar</label>
            <select id="hotelEstType" class="form-control"><option value="QUAD" selected>QUAD (4 Bed)</option><option value="TRIPLE">TRIPLE (3 Bed)</option><option value="DOUBLE">DOUBLE (2 Bed)</option><option value="QUINT">QUINT (5 Bed)</option></select>
        </div>
    </div>
    <button type="button" class="btn-outline" style="width:100%;margin-top:4px;" id="btnHotelEstimate">💰 Hitung Estimasi Hotel Only</button>
    <button type="button" class="btn-outline" style="width:100%;margin-top:6px;" id="btnHotelDailyWa">📋 Laporan Check-In Hari Ini</button>
</div>
@else
<div class="side-card">
    <h3>✈️ Cek Cepat Ticket Only</h3>
    <div class="form-grid">
        <div class="form-group full"><label>Maskapai</label>
            <select id="tktAirline" class="form-control"><option value="">Semua Maskapai</option><option value="Lion Air">Lion Air</option><option value="Garuda">Garuda Indonesia</option><option value="Saudia">Saudia Airlines (SV)</option><option value="Malindo">Malindo / Batik Air</option></select>
        </div>
        <div class="form-group"><label>Bandara</label>
            <select id="tktOrigin" class="form-control"><option value="">Semua</option><option value="SUB">SUB (Surabaya)</option><option value="CGK">CGK (Jakarta)</option><option value="KNO">KNO (Medan)</option><option value="YIA">YIA (Jogja)</option></select>
        </div>
        <div class="form-group"><label>Jumlah Pax</label><input type="number" id="tktPax" class="form-control" value="35" min="1"></div>
    </div>
    <button type="button" class="btn-primary" id="btnTktSearch">🔍 Cek Tarif & Estimasi Tiket</button>
    <button type="button" class="btn-outline" style="width:100%;margin-top:6px;" id="btnTktSlots">🪑 Cek Seat Penerbangan Aktif</button>
    <hr style="margin:10px 0;border:0;border-top:1px solid #e2e8f0;">
    <div class="form-group"><label>Cek Status Invoice Tiket (COA 4100)</label><input type="text" id="tktInvoiceNo" class="form-control" placeholder="Contoh: INV-3519"></div>
    <button type="button" class="btn-outline" style="width:100%;" id="btnTktInvoice">🧾 Cek Status Invoice</button>
</div>
@endif

<div class="side-card" style="font-size:11.5px;color:#475569;">
    <h3>ℹ️ Data Terhubung Live</h3>
    @if($channel === 'b2b')
        <div>• Paket Fix 1448H: <b>{{ $channelMeta['stats']['fix_count'] ?? 0 }}</b> | Simulasi: <b>{{ $channelMeta['stats']['hitung_count'] ?? 0 }}</b> | Chat: <b>{{ $channelMeta['stats']['chat_saved_count'] ?? 0 }}</b></div>
    @elseif($channel === 'hotel')
        <div>• Grup Aktif: <b>{{ $channelMeta['stats']['active_groups'] ?? 0 }}</b> | Alokasi: <b>{{ $channelMeta['stats']['active_allocations'] ?? 0 }}</b> | Tarif: <b>{{ $channelMeta['stats']['hotel_rates_count'] ?? 0 }}</b></div>
    @else
        <div>• Tarif Maskapai: <b>{{ $channelMeta['stats']['ticket_rates_count'] ?? 0 }}</b> | Flight Aktif: <b>{{ $channelMeta['stats']['upcoming_flights'] ?? 0 }}</b> | COA 4100 Live</div>
    @endif
</div>
