/**
 * Main
 */

'use strict';





(function (global) {
  const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
    'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  // Return { date: Date, hasTime: boolean } atau null jika kosong/tidak valid
  function parseDateInput(value) {
    if (value instanceof Date) {
      return isNaN(value.getTime()) ? null : { date: value, hasTime: true };
    }
    if (value === null || value === undefined) return null;

    const str = String(value).trim();
    if (!str) return null;

    // "YYYY-MM-DD" (tanpa jam) → parse sebagai tanggal LOKAL, bukan UTC,
    // supaya tanggal tidak bergeser karena timezone
    const m = str.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (m) {
      return { date: new Date(+m[1], +m[2] - 1, +m[3]), hasTime: false };
    }

    // "YYYY-MM-DD HH:mm:ss" (format MySQL) → ganti spasi dengan "T" agar aman di Safari
    const normalized = /^\d{4}-\d{2}-\d{2} \d/.test(str) ? str.replace(' ', 'T') : str;

    const d = new Date(normalized);
    return isNaN(d.getTime()) ? null : { date: d, hasTime: true };
  }

  // "2026-12-25" atau "2026-12-25T00:00:00Z" => "25-12-2026" (tanpa new Date, supaya tidak geser timezone)

  function formatIdDate(date, withTime) {
    const base = `${DAYS[date.getDay()]}, ${date.getDate()} ${MONTHS[date.getMonth()]} ${date.getFullYear()}`;
    if (!withTime) return base;

    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${base} ${hours}.${minutes}`;
  }

  // Otomatis: ada jam → tampil jam, hanya tanggal → tanpa jam
  global.convertStringDateNew = function (dateStr) {
    const p = parseDateInput(dateStr);
    return p ? formatIdDate(p.date, p.hasTime) : '-';
  };

  // Selalu tanpa jam, walau inputnya datetime
  global.convertStringDateOnly = function (dateStr) {
    const p = parseDateInput(dateStr);
    return p ? formatIdDate(p.date, false) : '-';
  };
})(window);


function convertStringDate(dateStr) {

  const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  // Create a new Date object from the string
  const date = new Date(dateStr);

  // Extract the day, date, month, year, and time
  const dayName = days[date.getDay()];
  const day = date.getDate();
  const month = months[date.getMonth()];
  const year = date.getFullYear();
  const hours = date.getHours().toString().padStart(2, '0');
  const minutes = date.getMinutes().toString().padStart(2, '0');



  // Construct the formatted string
  const formattedDate = `${dayName}, ${day} ${month} ${year} ${hours}.${minutes}`;
  return formattedDate
}


const escapeHtml = (str) => {
  if (str === null || str === undefined) return '-';
  return String(str)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
};

function forCur(amount) {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }).format(amount);
}

function formatCurrency(value, currency = 'IDR', decimals = 0) {
  let number = 0;
  if (value !== null && value !== undefined && value !== '') {
    number = Number(value);
    if (isNaN(number)) number = 0;
  }
  let locale = 'id-ID'; // Default Indonesia

  switch (currency) {
    case 'USD':
      locale = 'en-US'; // Format Amerika (1,000.00)
      break;
    case 'SAR':
      locale = 'id-ID'; //'ar-SA';
      break;
    case 'SAR-INV':
      locale = 'id-ID'; //'ar-SA';
      break;
    case 'SAR-BILL':
      locale = 'id-ID'; //'ar-SA';
      break;
    default:
      locale = 'id-ID'; // Default Rupiah (1.000,00)
      break;
  }

  // 3. Format
  return number.toLocaleString(locale, {
    style: 'currency',
    currency: currency == 'SAR-BILL' || currency == 'SAR-INV' ? 'SAR' : currency,
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals
  });
}

function setModalSelect2(selector, id, text) {
  const $el = $(selector);
  $el.find('option').remove();
  if (id && text) {
    $el.append(new Option(text, id, true, true)).trigger('change');
  } else {
    $el.val(null).trigger('change');
  }
}


function cathError(err) {
  const errData = err?.error ?? err;
  const rawMessage = errData?.message ?? err?.message ?? 'Terjadi kesalahan.';

  let displayMessage = rawMessage;

  // 2. Deteksi apakah message adalah JSON string (Laravel validation)
  try {
    const parsed = JSON.parse(rawMessage);
    if (parsed && typeof parsed === 'object') {
      // Gabungkan semua pesan validasi: { field: ["msg1","msg2"] }
      displayMessage = Object.entries(parsed)
        .map(([field, messages]) =>
          `<b>${field}:</b> ${[].concat(messages).join(', ')}`
        )
        .join('<br>');
    }
  } catch (_) {
    // Bukan JSON string → tampilkan apa adanya
    displayMessage = rawMessage;
  }

  Swal.fire({
    icon: 'error',
    title: 'Gagal!',
    html: displayMessage,
    confirmButtonText: 'OK',
  });
}

function formatTgl(v) {
  if (!v) return '-';
  const [y, m, d] = String(v).substring(0, 10).split('-');
  return (y && m && d) ? `${d}-${m}-${y}` : '-';
}

function initGlobalDataTable(selector, url, columns, extraParams = {}) {
  return $(selector).DataTable({
    processing: true,
    serverSide: true,
    destroy: true, // Reset tabel jika dipanggil ulang
    ajax: function (data, callback, settings) {
      // Logic hitung halaman (Page Number)
      var page = Math.ceil(settings._iDisplayStart / settings._iDisplayLength) + 1;
      var keyword = data.search.value;

      // Menggabungkan parameter default + parameter tambahan
      let param_send = Object.assign({
        "limit": settings._iDisplayLength,
        "page": page,
        "keyword": keyword
      }, extraParams);

      $.ajax({
        url: url,
        type: 'GET',
        data: param_send,
        // beforeSend: function (request) {
        //   request.setRequestHeader("Authorization", 'Bearer ' + localStorage.getItem("token"));
        // },
        success: function (response) {
          callback({
            draw: settings.iDraw,
            recordsTotal: response.data.total,
            recordsFiltered: response.data.total,
            data: response.data.data
          });
        },
        error: function (data) {
          console.log('Error Load Data:', data);

          // Handle Error dari Backend
          let pesan = "Terjadi kesalahan pada server";
          if (data.responseJSON && (data.responseJSON.msg || data.responseJSON.message)) {
            pesan = data.responseJSON.msg || data.responseJSON.message;
          }

          Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: pesan,
          }).then((result) => {
            // Redirect jika 401 (Unauthorized) atau user klik OK
            // if (data.status === 401 || result.isConfirmed) {
            //   window.location.href = '/login';
            // }
          });
        }
      });
    },
    columns: columns
  });
}

function initGlobalDataTableTokenSelected(selector, url, columns, extraParams = {}, dtOptions = {}) {

  // Konfigurasi dasar bawaan fungsi Anda
  let baseConfig = {
    processing: true,
    serverSide: true,
    destroy: true, // Reset tabel jika dipanggil ulang
    searchDelay: 700,
    lengthMenu: [[10, 25, 50, 100, 1000], [10, 25, 50, 100, 1000]],
    ajax: function (data, callback, settings) {
      var page = Math.ceil(settings._iDisplayStart / settings._iDisplayLength) + 1;
      var keyword = data.search.value;

      let param_send = Object.assign({
        "limit": settings._iDisplayLength,
        "page": page,
        "keyword": keyword
      }, extraParams);

      $.ajax({
        url: url,
        type: 'GET',
        data: param_send,
        beforeSend: function (request) {
          request.setRequestHeader("Authorization", 'Bearer ' + localStorage.getItem("token"));
        },
        success: function (response) {
          callback({
            draw: settings.iDraw,
            recordsTotal: response.data.total,
            recordsFiltered: response.data.total,
            data: response.data.data
          });
        },
        error: function (data, error, thrown) {
          console.log('Error main:', data);
          $(selector + '_processing').hide();
          $(".dt-empty").addClass("d-none");
          let pesan = "Terjadi kesalahan pada server";
          if (data.responseJSON && (data.responseJSON.msg || data.responseJSON.message)) {
            pesan = data.responseJSON.msg || data.responseJSON.message;
          }

          Swal.fire({
            icon: 'error',
            title: 'Oops... auth gagal',
            text: pesan,
          });
        }
      });
    },
    columns: columns
  };

  // Gabungkan konfigurasi dasar dengan opsi tambahan (jika ada)
  let finalConfig = Object.assign({}, baseConfig, dtOptions);

  return $(selector).DataTable(finalConfig);
}


function initGlobalDataTableToken(selector, url, columns, extraParams = {}) {
  return $(selector).DataTable({
    processing: true,
    serverSide: true,
    destroy: true, // Reset tabel jika dipanggil ulang
    ajax: function (data, callback, settings) {
      // Logic hitung halaman (Page Number)
      var page = Math.ceil(settings._iDisplayStart / settings._iDisplayLength) + 1;
      var keyword = data.search.value;

      // Menggabungkan parameter default + parameter tambahan
      let param_send = Object.assign({
        "limit": settings._iDisplayLength,
        "page": page,
        "keyword": keyword
      }, extraParams);

      $.ajax({
        url: url,
        type: 'GET',
        data: param_send,
        beforeSend: function (request) {
          request.setRequestHeader("Authorization", 'Bearer ' + localStorage.getItem("token"));
        },
        success: function (response) {
          callback({
            draw: settings.iDraw,
            recordsTotal: response.data.total,
            recordsFiltered: response.data.total,
            data: response.data.data
          });

        },
        error: function (data, error, thrown) {
          console.log('Error main:', data);
          $(selector + '_processing').hide();
          $(".dt-empty").addClass("d-none");
          let pesan = "Terjadi kesalahan pada server";
          if (data.responseJSON && (data.responseJSON.msg || data.responseJSON.message)) {
            pesan = data.responseJSON.msg || data.responseJSON.message;
          }

          Swal.fire({
            icon: 'error',
            title: 'Oops... auth gagal',
            text: pesan,
          }).then((result) => {
            // Redirect jika 401 (Unauthorized) atau user klik OK
            // if (data.status === 401 || result.isConfirmed) {
            //   window.location.href = '/login';
            // }
          });
        }
      });
    },
    columns: columns
  });
}

//helper function ajax
async function ajaxRequest(url, method = 'GET', data = null, token = null) {
  try {
    const options = {
      method: method, // GET, POST, PUT, DELETE, etc.
      headers: {
        'Content-Type': 'application/json', //sebelum image
        'Accept': 'application/json',
      },
    };

    if (token) {
      options.headers['Authorization'] = `Bearer ${token}`;
    }

    if (data && (method === 'POST' || method === 'PUT' || method === 'DELETE')) {
      if (data instanceof FormData) {
        options.body = data; // No need to stringify, FormData handles this
        delete options.headers['Content-Type'];//tambahaan 20-10-2026
      } else if (data) {
        options.headers['Content-Type'] = 'application/json'; // For JSON payloads
        options.body = JSON.stringify(data);
      }
    } else if (data) {
      const queryParams = new URLSearchParams(data).toString();
      url += `?${queryParams}`;
    }

    const response = await fetch(url, options);

    if (!response.ok) {
      //throw new Error(`Error: ${response.status} - ${response.statusText}`);
      const errorData = await response.json(); // Extract error body as JSON
      //console.log('error if',errorData)
      throw { status: response.status, statusText: response.statusText, error: errorData };
    }
    //before
    //return await response.json();
    //after
    return {
      status: response.status,
      data: await response.json(),
    };
  } catch (error) {
    console.error('AJAX Request Failed', error);
    throw error;
  }
}
////helper function ajax

function getImageGloabalUrl(image_variable) {
  const baseUrl = window.location.origin;
  if (image_variable !== '') {
    return `${baseUrl}${image_variable}`;
  } else {
    return `${baseUrl}/frontend/img/no_img.jpg`;
  }
}

