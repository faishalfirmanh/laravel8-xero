<div class="modal fade" id="calcModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-calculator me-1"></i>{{ $chConfig['modal_title'] }}</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if($channel === 'b2b')
                <form id="b2bCalcForm">
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label small fw-bold mb-1">Pax / Bis</label><input type="number" name="pax_per_bus" class="form-control form-control-sm" value="35" min="1" max="200"></div>
                        <div class="col-6"><label class="form-label small fw-bold mb-1">Free Pax</label><input type="number" name="free_pax" class="form-control form-control-sm" value="1" min="0" max="20"></div>
                        <div class="col-6"><label class="form-label small fw-bold mb-1">Durasi (Hari)</label><input type="number" name="duration_days" class="form-control form-control-sm" value="12" min="5" max="30"></div>
                        <div class="col-6"><label class="form-label small fw-bold mb-1">Rute Awal</label><select name="first_city" class="form-select form-select-sm"><option value="MADINAH" selected>Madinah Dulu</option><option value="MAKKAH">Makkah Dulu</option></select></div>
                        <div class="col-12"><label class="form-label small fw-bold mb-1">Maskapai & Rute</label><input type="text" name="airline_route" class="form-control form-control-sm" value="Lion Air SUB-JED"></div>
                        <div class="col-12"><label class="form-label small fw-bold mb-1">Keberangkatan</label><input type="text" name="departure_label" class="form-control form-control-sm" value="Januari 2027"></div>
                        <div class="col-8"><label class="form-label small fw-bold mb-1">Hotel Kota 1</label><input type="text" name="hotel_1_name" class="form-control form-control-sm" value="Amjad Assalam"></div>
                        <div class="col-4"><label class="form-label small fw-bold mb-1">Malam 1</label><input type="number" name="hotel_1_nights" class="form-control form-control-sm" value="4" min="1" max="20"></div>
                        <div class="col-8"><label class="form-label small fw-bold mb-1">Hotel Kota 2</label><input type="text" name="hotel_2_name" class="form-control form-control-sm" value="Matheer Jiwar"></div>
                        <div class="col-4"><label class="form-label small fw-bold mb-1">Malam 2</label><input type="number" name="hotel_2_nights" class="form-control form-control-sm" placeholder="Auto"></div>
                        <div class="col-12 pt-1">
                            <div class="d-flex flex-wrap gap-2 small">
                                <label><input type="checkbox" name="include_koper" value="1"> Koper</label>
                                <label><input type="checkbox" name="include_album" value="1"> Album</label>
                                <label><input type="checkbox" name="extras[]" value="thaif"> Thaif</label>
                                <label><input type="checkbox" name="extras[]" value="raudhah"> Raudhah</label>
                                <label><input type="checkbox" name="extras[]" value="kereta"> Kereta</label>
                                <label><input type="checkbox" name="extras[]" value="jabal_magnet"> Jabal Magnet</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm w-100 fw-bold mt-3"><i class="fa-solid fa-paper-plane me-1"></i>Hitung & Kirim ke Chat</button>
                </form>
                @elseif($channel === 'hotel')
                <div class="row g-2">
                    <div class="col-12"><label class="form-label small fw-bold mb-1">Nama Hotel / Kota</label><input type="text" id="hotelEstName" class="form-control form-control-sm" placeholder="Contoh: Al Amin Ajyad / Matheer Jiwar / Tara Zahaby"></div>
                    <div class="col-6"><label class="form-label small fw-bold mb-1">Check-in (Opsional)</label><input type="text" id="hotelEstIn" class="form-control form-control-sm" placeholder="Mis. 10 Jan"></div>
                    <div class="col-6"><label class="form-label small fw-bold mb-1">Check-out (Opsional)</label><input type="text" id="hotelEstOut" class="form-control form-control-sm" placeholder="Mis. 20 Jan"></div>
                    <div class="col-3"><label class="form-label small fw-bold mb-1">Kamar</label><input type="number" id="hotelEstRooms" class="form-control form-control-sm" value="2" min="1"></div>
                    <div class="col-3"><label class="form-label small fw-bold mb-1">Malam</label><input type="number" id="hotelEstNights" class="form-control form-control-sm" value="4" min="1"></div>
                    <div class="col-3"><label class="form-label small fw-bold mb-1">Tipe</label><select id="hotelEstType" class="form-select form-select-sm"><option value="QUAD" selected>QUAD</option><option value="DOUBLE">DOUBLE</option><option value="TRIPLE">TRIPLE</option><option value="QUINT">QUINT</option></select></div>
                    <div class="col-3"><label class="form-label small fw-bold mb-1">Meal</label><select id="hotelEstMeal" class="form-select form-select-sm"><option value="FB" selected>FB</option><option value="RO">RO</option></select></div>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-success btn-sm flex-fill fw-bold" id="btnHotelEstimate">🏨 Cek Harga & Pesan</button>
                    <button type="button" class="btn btn-outline-success btn-sm" id="btnHotelUpgrade">🛏️ Hitung Upgrade Double</button>
                </div>
                <hr class="my-2">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" id="btnHotelRamadhan">🌙 Tarif Ramadhan</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" id="btnHotelAddons">✨ Layanan Tambahan</button>
                </div>
                @else
                <div class="row g-2">
                    <div class="col-12"><label class="form-label small fw-bold mb-1">Maskapai</label><select id="tktAirline" class="form-select form-select-sm"><option value="">Semua Maskapai</option><option value="Lion Air">Lion Air</option><option value="Garuda">Garuda Indonesia</option><option value="Saudia">Saudia Airlines (SV)</option><option value="Malindo">Malindo / Batik Air</option></select></div>
                    <div class="col-6"><label class="form-label small fw-bold mb-1">Bandara Asal</label><select id="tktOrigin" class="form-select form-select-sm"><option value="">Semua</option><option value="SUB">SUB (Surabaya)</option><option value="CGK">CGK (Jakarta)</option><option value="KNO">KNO (Medan)</option><option value="YIA">YIA (Jogja)</option></select></div>
                    <div class="col-6"><label class="form-label small fw-bold mb-1">Jumlah Pax</label><input type="number" id="tktPax" class="form-control form-control-sm" value="35" min="1"></div>
                </div>
                <div class="d-flex gap-2 mt-2">
                    <button type="button" class="btn btn-success btn-sm flex-fill fw-bold" id="btnTktSearch">Cek Tarif & Estimasi</button>
                    <button type="button" class="btn btn-outline-success btn-sm" id="btnTktSlots">Cek Seat Aktif</button>
                </div>
                <hr class="my-2">
                <label class="form-label small fw-bold mb-1">Cek Status Invoice Tiket (COA 4100)</label>
                <div class="input-group input-group-sm">
                    <input type="text" id="tktInvoiceNo" class="form-control" placeholder="Contoh: INV-3519">
                    <button type="button" class="btn btn-outline-success" id="btnTktInvoice">Cek Invoice</button>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="identityModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-user-pen me-1"></i>Identitas Anda</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-bold mb-1">Nama / Travel / Agen</label><input type="text" id="visitorName" class="form-control form-control-sm" placeholder="Contoh: Pak Masyudi"></div>
                <div class="mb-2"><label class="form-label small fw-bold mb-1">No. WhatsApp</label><input type="text" id="visitorPhone" class="form-control form-control-sm" placeholder="08xxxxxxxxxx"></div>
                <button type="button" class="btn btn-success btn-sm w-100 fw-bold" id="btnSaveIdentity" data-bs-dismiss="modal">Simpan Identitas</button>
            </div>
        </div>
    </div>
</div>
