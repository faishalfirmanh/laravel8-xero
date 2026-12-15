@extends('layouts.app')

@section('content')

<div class="card">
    <div class="card-header">
        Konfigurasi Mata Uang
    </div>
    <div class="card-body">
        <table class="table table-bordered" id="table_currency">
            <thead>
                <tr>
                    <th style="width: 50px">No</th>
                    <th>Keterangan</th>
                    <th>Kode Mata Uang</th>
                    <th>Satu Rupiah</th>
                    <th>Nominal Currency</th>
                    <th style="width: 120px">Status</th>
                    <th style="width: 150px">Kirim ke Halal Go</th>
                    <th style="width: 160px">Aksi</th>
                </tr>
            </thead>
            <tbody id="table_currency_body">
                <tr><td colspan="8" class="text-center">Memuat data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function() {

    function renderRow(item, index) {
        let statusBadge = item.is_active == 1
            ? '<span class="badge badge-success">Aktif</span>'
            : '<span class="badge badge-secondary">Non Aktif</span>';

        return `
        <tr data-id="${item.id}">
            <td class="text-center">${index + 1}</td>
            <td>${item.ket ?? '-'}</td>
            <td>${item.code_curr ?? '-'}</td>
            <td class="col-satu-rupiah" data-value="${item.satu_rupiah ?? 0}">${item.satu_rupiah ?? 0}</td>
            <td class="col-nominal" data-value="${parseFloat(item.nominal_currency) || 0}">${Number(item.nominal_currency ?? 0)}</td>
            <td class="col-status" data-value="${item.is_active ?? 0}">${statusBadge}</td>
            <td class="col-halal text-center">${item.is_save_go_halal ? 'go halal' : '-'}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-warning btn-edit">Edit</button>
                <button type="button" class="btn btn-sm btn-success btn-save d-none">Save</button>
                <button type="button" class="btn btn-sm btn-secondary btn-cancel d-none">Cancel</button>
            </td>
        </tr>`;
    }

    function getData() {
        ajaxRequest(`{{ route('get_config_currency_all') }}`, 'GET', { page: 1, limit: 50 }, localStorage.getItem("token"))
            .then(response => {
                if (response.status == 200) {
                    // sesuaikan baris ini jika struktur pagination repo Anda berbeda
                    let list = response.data.data.data ?? response.data.data ?? [];

                    if (!list.length) {
                        $('#table_currency_body').html('<tr><td colspan="8" class="text-center">Belum ada data</td></tr>');
                        return;
                    }

                    let rows = '';
                    list.forEach((item, index) => rows += renderRow(item, index));
                    $('#table_currency_body').html(rows);
                }
            })
            .catch((err) => {
                console.log('err getData', err);
                $('#table_currency_body').html('<tr><td colspan="8" class="text-center text-danger">Gagal memuat data</td></tr>');
            });
    }

    getData();

    function toggleEditMode($tr, isEdit) {
        let nominalVal = $tr.find('.col-nominal').attr('data-value');
        let statusVal = $tr.find('.col-status').attr('data-value');

        if (isEdit) {
            //$tr.find('.col-satu-rupiah').html(`<input type="number" class="form-control form-control-sm inp-satu-rupiah" value="${satuRupiahVal}">`);
            $tr.find('.col-nominal').html(`<input type="number" step="any" min="0" class="form-control form-control-sm inp-nominal" value="${nominalVal}">`);
            $tr.find('.col-status').html(`
                <select class="form-control form-control-sm inp-status">
                    <option value="1" ${statusVal == 1 ? 'selected' : ''}>Aktif</option>
                    <option value="0" ${statusVal == 0 ? 'selected' : ''}>Non Aktif</option>
                </select>`);
            $tr.find('.col-halal').html(`
                <label class="mb-0" style="cursor:pointer;">
                    <input type="checkbox" class="inp-halal" checked> Kirim kurs
                </label>`);

            $tr.find('.btn-edit').addClass('d-none');
            $tr.find('.btn-save, .btn-cancel').removeClass('d-none');
        } else {
            $tr.find('.btn-edit').removeClass('d-none');
            $tr.find('.btn-save, .btn-cancel').addClass('d-none');
        }
    }

    function restoreRow($tr) {
        let satuRupiahVal = $tr.find('.col-satu-rupiah').attr('data-value');
        let nominalVal = $tr.find('.col-nominal').attr('data-value');
        let statusVal = $tr.find('.col-status').attr('data-value');
        let statusBadge = statusVal == 1
            ? '<span class="badge badge-success">Aktif</span>'
            : '<span class="badge badge-secondary">Non Aktif</span>';

        $tr.find('.col-satu-rupiah').text(satuRupiahVal);
        $tr.find('.col-nominal').text(Number(nominalVal));
        $tr.find('.col-status').html(statusBadge);
        $tr.find('.col-halal').text('-');
    }

    // klik Edit
    $(document).on('click', '.btn-edit', function() {
        toggleEditMode($(this).closest('tr'), true);
    });

    // klik Cancel
    $(document).on('click', '.btn-cancel', function() {
        let $tr = $(this).closest('tr');
        restoreRow($tr);
        toggleEditMode($tr, false);
    });

    // klik Save
    $(document).on('click', '.btn-save', function() {
        let $btn = $(this);
        let $tr = $btn.closest('tr');
        let id = $tr.data('id');

        let nominal_currency = $tr.find('.inp-nominal').val();
        let is_active = $tr.find('.inp-status').val();
        let is_save_go_halal = $tr.find('.inp-halal').is(':checked') ? 1 : 0;

        if (nominal_currency === '' || isNaN(nominal_currency)) {
            Swal.fire('Gagal!', 'Nominal Currency wajib diisi angka.', 'warning');
            return;
        }

        if (is_save_go_halal && Number(nominal_currency) <= 0) {
            Swal.fire('Gagal!', 'Nominal Currency harus lebih dari 0 untuk dikirim ke Halal Go.', 'warning');
            return;
        }

        // satu_rupiah tidak dikirim (input-nya dinonaktifkan); tabel dimuat ulang setelah simpan
        let payload = {
            id: id,
            nominal_currency: nominal_currency,
            is_active: is_active,
            is_save_go_halal: is_save_go_halal
        };

        $btn.prop('disabled', true);

        ajaxRequest(`{{ route('saveConfigCurrency') }}`, 'POST', payload, localStorage.getItem("token"))
            .then(response => {
                $btn.prop('disabled', false);

                if (response.status == 200) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Simpan Berhasil!',
                        html: `
                            <div style="text-align: left; font-size: 14px;">
                                <p class="mb-1">Berhasil simpan mata uang${is_save_go_halal ? ' dan kirim kurs ke Halal Go' : ''}</p>
                                <hr>
                            </div>
                        `,
                        confirmButtonText: 'Sukses'
                    });

                    // muat ulang supaya semua kolom (termasuk satu_rupiah) sesuai data di server
                    getData();
                }
            })
            .catch((err) => {
                $btn.prop('disabled', false);
                Swal.fire('Gagal!', (err && err.message) || 'Terjadi kesalahan.', 'error');
                console.log('error save currency', err);
            });
    });

});
</script>
@endpush