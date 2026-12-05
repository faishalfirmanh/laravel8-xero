# API_TEST_AGENT.md — Unit Test Lokal + Smoke Test Prod (API Publik)

> Prompt untuk AI agent di terminal (Ubuntu). Project: **Laravel 8 / PHP 7.4**.
> Jalankan dari **root project** (folder yang berisi file `artisan`).

## Cara pakai (untuk manusia)

```bash
cd /path/ke/project
export API_PUBLIC_KEY='isi-key-dari-dokumen-api'   # jangan di-commit, jangan ditulis ke file
# jalankan agent (mis. pi atau OpenCode), lalu ketik:
# "Baca API_TEST_AGENT.md lalu kerjakan semua fase sampai FINAL STATUS."
```

---

## 0. Tujuan

Kerjakan berurutan:

1. **Inventaris**: cek route API publik → temukan controller-nya.
2. **Unit test**: buat unit test per endpoint dari controller, jalankan di local sampai hijau.
3. **Smoke test prod**: *hanya jika* local hijau, panggil API prod langsung (read-only).
4. **Hasil akhir**: satu baris `FINAL STATUS: OK` atau `FINAL STATUS: NOT OK`, plus laporan `api_test_report.md`.

Sumber kebenaran: **kode controller**. Dokumen API (bagian 3.2) dipakai untuk cross-check; selisih dokumen vs kode dicatat sebagai *warning*, bukan kegagalan (kecuali invarian keamanan di 4.2).

---

## 1. Aturan keras (jangan dilanggar)

1. **Area tulis** hanya: `tests/Unit/PublicApi/**`, `tests/ProdSmoke/**`, dan `api_test_report.md`.
   Jangan ubah `app/`, `routes/`, `config/`, `database/`, `.env*`, `phpunit.xml`, `composer.json`, `composer.lock`.
   Bug aplikasi yang ditemukan → **catat di laporan, jangan diperbaiki**.
2. **Jangan sentuh database** (local maupun prod):
   - Dilarang trait `RefreshDatabase`, `DatabaseMigrations`, `DatabaseTransactions`, `LazilyRefreshDatabase`.
   - Dilarang `migrate`, `migrate:fresh`, `db:seed`, `tinker` yang query.
   - Selalu jalankan artisan/phpunit dengan **prefix guard** (bagian 5).
3. **Tidak ada HTTP keluar dari test lokal** (Xero, Halal Go, dsb). Pakai `Http::fake()` bila perlu.
4. **Prod: hanya `GET`**, hanya host `an.alhidayah.id`, hanya path yang ada di `endpoints.json`, maksimal 1 request per detik. Berhenti jika 3 respons berturut-turut 5xx/timeout.
5. **Rahasia**:
   - Key hanya dari env `API_PUBLIC_KEY`. Jangan tulis ke file mana pun (test, script, laporan, log), jangan cetak ke stdout. Saat mencatat URL tulis `key=***`.
   - **Jangan simpan body respons prod.** Endpoint `cs/jamaah` memuat data pribadi (no_ktp/nik, nama, alamat, no hp). Simpan hanya metadata: status HTTP, waktu, validitas JSON, daftar nama key.
6. Dilarang: `sudo`, `composer update`, `git commit/push`. `composer install` hanya bila folder `vendor/` tidak ada.
7. **Jangan berhenti untuk bertanya.** Jika ambigu, putuskan dari kode dan catat di bagian "Asumsi" laporan. Berhenti hanya jika: `API_PUBLIC_KEY` kosong, atau `artisan` tidak ditemukan.
8. **Sintaks PHP 7.4 saja** pada semua file PHP yang dibuat. Dilarang: `match`, named arguments, constructor property promotion, union types, nullsafe `?->`, `str_contains/str_starts_with/str_ends_with`, attributes `#[...]`, tipe `mixed`.
9. **Jangan membaca atau mencetak file rahasia**: `.env*`, isi `storage/`, dump `*.sql`, dan file kredensial lain. Model yang dipakai bisa model gratis milik pihak ketiga, jadi apa pun yang dibaca agent bisa terkirim ke penyedianya. Cukup baca kode (`app/`, `routes/`, `tests/`, `phpunit.xml`).

---

## 2. Fase 0 — Preflight

```bash
test -f artisan || { echo "Bukan root Laravel"; exit 1; }
test -n "$API_PUBLIC_KEY" || { echo "API_PUBLIC_KEY belum di-export"; exit 1; }
php -v | head -1
test -d vendor || composer install --no-interaction
vendor/bin/phpunit --version
php artisan --version
```

- Catat versi PHP, Laravel, PHPUnit ke laporan. PHP bukan 7.4.x → lanjut, tapi catat *warning*.
- Baca `phpunit.xml`. Jika ada `<env>`/`<server>` yang mengarah ke DB atau layanan nyata (bukan sqlite `:memory:`), **jangan ubah file itu**; guard di bagian 4.3 akan menggagalkan test, laporkan sebagai finding `GUARD`.
- Jika gagal di sini → `FINAL STATUS: NOT OK` dengan reason `PREFLIGHT_FAIL`.

---

## 3. Fase 1 — Inventaris route → controller

### 3.1 Temukan route

```bash
GUARD="DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_DRIVER=array SESSION_DRIVER=array QUEUE_CONNECTION=sync MAIL_MAILER=array APP_ENV=testing"
env $GUARD php artisan route:list --path=api/public --json
```

Fallback jika gagal: baca `routes/api.php` dan prefix di `app/Providers/RouteServiceProvider.php`.

### 3.2 Endpoint dari dokumen

Base URL prod: `https://an.alhidayah.id/api/public` (bisa dioverride env `API_BASE_URL`). Semua endpoint wajib parameter `key`.

| # | Nama | Method | Path (relatif ke Base URL) | Parameter selain `key` |
|---|------|--------|----------------------------|------------------------|
| 1 | Paket header | **belum dicantumkan** — cek route | `/getV3` | `month`, `year` (angka atau `"all"`), `limit`, `page` |
| 2 | Tiket — summary | GET | `/rep-payment-coa/coa-trans-summary-tiket` | `filter_waktu`, `date_from`, `date_to`, `include_overdue`, `laba_bersih` |
| 3 | Tiket — list | GET | `/rep-payment-coa/coa-trans-summary` | param #2 + `page`, `limit`, `status`, `keyword` |
| 4 | Hotel — summary | GET | `/rep-payment-coa/coa-trans-summary/4112` | sama dengan #2 |
| 5 | Hotel — list | GET | `/rep-payment-coa/coa-trans-list/4112` | sama dengan #3 |
| 6 | Cash — summary | GET | `/cash/summary` | `filter_waktu`, `date_from`, `date_to` |
| 7 | Cash — list pengeluaran | GET | `/cash/list-out` | param #6 + `page`, `limit`, `keyword` |
| 8 | Cash — list belum lunas | GET | `/cash/list-bill` | param #6 + `page`, `limit`, `keyword` |
| 9 | Online — summary | GET | `/online/summary` | `filter_waktu` (tgl_bayar / tgl_faktur / tgl_berangkat), `date_from`, `date_to` |
| 10 | Online — list | GET | `/online/list` | param #9 + `page`, `limit`, `keyword` |
| 11 | Agen — summary | GET | `/agen/summary` | sama dengan #9 |
| 12 | Agen — list | GET | `/agen/list` | sama dengan #10 |
| 13 | Kloter (beban COA) | GET | `/kloter/list` | `uuid_tracking_category` (opsional) |
| 14 | CS — jamaah | GET | `/cs/jamaah` | `page`, `limit`, `keyword`, `nik` |
| 15 | CS — paket & seat | GET | `/cs/paket` | `page`, `limit`, `keyword` |

**Nilai & default menurut dokumen**

| Parameter | Nilai valid | Default |
|-----------|-------------|---------|
| `filter_waktu` | `tgl_bayar`, `tgl_faktur` (khusus online/agen juga `tgl_berangkat`) | `tgl_bayar`; **#10 dan #12: `tgl_berangkat`** |
| `date_from` / `date_to` | `YYYY-MM-DD` | awal / akhir bulan berjalan |
| `include_overdue` | `0` / `1` | `0` |
| `laba_bersih` | `0` / `1` | `1` |
| `status` | `closing`, `pelunasan`, `segera`, `all` | `all` |
| `page` / `limit` | integer | `1` / `10` |
| `month` / `year` (#1) | angka atau `"all"` | bulan / tahun berjalan |
| `uuid_tracking_category` (#13) | uuid | paket terdekat dengan keberangkatan >= hari ini |

### 3.3 Yang harus dicatat per endpoint

Untuk setiap endpoint: route → `Controller@method` → baca kodenya, lalu simpan ke `tests/ProdSmoke/endpoints.json`:

- Cara validasi `key` (middleware / controller / config / literal) dan status + bentuk respons saat key kosong atau salah.
- Parameter yang dibaca dan **cara bacanya**: `$request->query()` (hanya query string) vs `$request->input()` / `->all()` / `$request->key` (query string *dan* body JSON).
- Rules `Validator` dan kode status error (404 / 422 / dll).
- Dependency: class `*Repo` di `App\Http\Repository` (turunan `BaseRepository`), model, `DB::`, raw SQL.
- Struktur respons sukses (jika ada trait `ApiResponse` dengan `autoResponse()` / `error()`, baca isinya; jangan menebak) → isi `expect_keys`.

Skema satu entri (buat 15 entri dari tabel 3.2):

```json
{
  "id": 3,
  "name": "Tiket - list",
  "method": "GET",
  "path": "/rep-payment-coa/coa-trans-summary",
  "controller": "App\\Http\\Controllers\\...@...",
  "isolatable": true,
  "key_reject_status": 401,
  "reads_params_via": "input",
  "expect_keys": ["..."],
  "params_default": {},
  "params_example": { "date_from": "2026-11-01", "date_to": "2026-11-30", "limit": 5, "page": 1 }
}
```

### 3.4 Bisa diisolasi atau tidak?

- Jika controller menerima `*Repo` lewat konstruktor (pola Repository: controller tidak memanggil model/DB langsung) → `isolatable: true` → **mock Repo** di container.
- Jika controller memanggil Model / `DB::` / raw SQL langsung, atau membuat `new XxxRepo()` sendiri → `isolatable: false`. Tulis hanya test yang berjalan sebelum menyentuh DB (K1, K2, V1). Test lain: `markTestSkipped('butuh DB: <alasan singkat>')`. Masuk laporan sebagai `NOT_ISOLATED` (bukan kegagalan).

---

## 4. Fase 2 — Buat unit test

### 4.1 Struktur

```
tests/Unit/PublicApi/
  Concerns/PublicApiHelpers.php
  <NamaEndpoint>ApiTest.php        # satu class per endpoint
```

### 4.2 Skenario per endpoint

| Kode | Skenario | Catatan |
|------|----------|---------|
| K1 | Tanpa `key` → ditolak | **Invarian keamanan.** Pin status persis dari kode; body tidak berisi data laporan. |
| K2 | `key` salah → ditolak | Sama seperti K1. |
| P1 | Hanya `key` → sukses + struktur sesuai `expect_keys` | Repo di-mock. |
| P2 | Parameter contoh → argumen yang benar diteruskan ke Repo | Pakai `->with(...)` / `Mockery::on(...)`: `date_from`, `date_to`, `filter_waktu`, `status`, `keyword`, dst. |
| P3 | Paging: `limit` & `page` diteruskan; default `10` dan `1` | |
| V1 | Nilai tidak valid → respons validasi sesuai kode | `status` di luar whitelist, format tanggal salah, `date_from > date_to`. Jika kode tidak memvalidasi padahal dokumen menyebut whitelist → catat warning `DOC_MISMATCH`, jangan fail. |
| B1 | Boolean `include_overdue` / `laba_bersih` | Uji `0` dan `1`; cek default. Hanya endpoint yang punya param ini. |
| E1 | Repo mengembalikan kosong → sukses dengan data kosong, bukan 500 | |
| E2 | Repo melempar exception → respons error terkontrol, **tanpa stack trace** | Set `config(['app.debug' => false])`. |
| J1 | Param dikirim sebagai **body JSON pada GET** → hasil sama dengan query string | Dokumen menyatakan "format parameter ditulis sebagai objek JSON". Pakai `$this->json('GET', ...)`. |
| D1 | Default tanggal (bulan berjalan) | Bekukan waktu: `Carbon::setTestNow('2026-11-15')`. |

Tambahan spesifik:

- #4 / #5: path berisi kode COA `4112`; pastikan kode itu sampai ke Repo / query.
- #13: `uuid_tracking_category` kosong → pakai paket terdekat dengan keberangkatan >= hari ini (bekukan waktu); diisi → mencari uuid itu.
- #14: uji `keyword` dan `nik`. #15: uji `keyword`.
- Uji huruf besar-kecil nama param. Dokumen menulis `Keyword` (K besar) di beberapa tabel; input Laravel **case-sensitive**. Kirim `keyword` dan `Keyword`, catat mana yang efektif.
- Uji nama param waktu `filter_waktu` **dan** `date_type` (lihat bagian 8), catat mana yang efektif.

### 4.3 Aturan menulis test

- `extends Tests\TestCase`, pakai trait `PublicApiHelpers`. Jangan tambah `RefreshDatabase`. Class test tidak mendefinisikan `setUp()` sendiri.
- Mock Repo: `$this->mock(NamaRepo::class, function ($mock) { $mock->shouldReceive('metode')->andReturn(...); });`
  Mock hanya method yang benar-benar dipanggil controller. Pakai `->once()` hanya bila pasti.
- Jangan assert angka uang atau data yang diambil dari prod.
- Nilai key valid = `getenv('API_PUBLIC_KEY')`. Jika kode membandingkan dengan config/env/literal, sesuaikan (mis. `config([...])`) agar valid tanpa menulis key ke file.
- Data provider: method `public static`, anotasi `@dataProvider`. Hindari fitur PHPUnit 10.

**`tests/Unit/PublicApi/Concerns/PublicApiHelpers.php`**

```php
<?php

namespace Tests\Unit\PublicApi\Concerns;

trait PublicApiHelpers
{
    protected function setUp(): void
    {
        parent::setUp();

        // DB guard: test tidak boleh memakai database nyata.
        $conn = config('database.default');
        if ($conn !== 'sqlite' || config("database.connections.{$conn}.database") !== ':memory:') {
            $this->fail('DB guard: test harus memakai sqlite :memory:, bukan ' . $conn);
        }

        config(['app.debug' => false]);
    }

    protected function validKey(): string
    {
        $key = getenv('API_PUBLIC_KEY');
        if ($key === false || $key === '') {
            $this->fail('API_PUBLIC_KEY belum di-export');
        }

        return $key;
    }

    protected function params(array $extra = []): array
    {
        return array_merge(['key' => $this->validKey()], $extra);
    }

    protected function callApi(string $url, array $params = [], bool $asJsonBody = false)
    {
        if ($asJsonBody) {
            return $this->json('GET', $url, $params);
        }

        return $this->getJson($url . '?' . http_build_query($params));
    }
}
```

**Contoh class test** (ganti nama class, URL, Repo, method, status, struktur sesuai kode):

```php
<?php

namespace Tests\Unit\PublicApi;

use App\Http\Repository\ContohRepo; // ganti sesuai controller
use Illuminate\Support\Carbon;
use Tests\TestCase;
use Tests\Unit\PublicApi\Concerns\PublicApiHelpers;

class CashSummaryApiTest extends TestCase
{
    use PublicApiHelpers;

    private const URL = '/api/public/cash/summary';

    public function test_k1_tanpa_key_ditolak(): void
    {
        $this->callApi(self::URL)->assertStatus(401); // pin sesuai kode
    }

    public function test_k2_key_salah_ditolak(): void
    {
        $this->callApi(self::URL, ['key' => 'salah-' . uniqid()])->assertStatus(401);
    }

    public function test_p2_parameter_diteruskan_ke_repo(): void
    {
        $this->mock(ContohRepo::class, function ($mock) {
            $mock->shouldReceive('summary')
                ->once()
                ->with(\Mockery::on(function ($arg) {
                    return $arg['date_from'] === '2026-11-01' && $arg['date_to'] === '2026-11-30';
                }))
                ->andReturn(collect([]));
        });

        $this->callApi(self::URL, $this->params([
            'filter_waktu' => 'tgl_bayar',
            'date_from'    => '2026-11-01',
            'date_to'      => '2026-11-30',
        ]))->assertOk();
    }

    public function test_j1_param_sebagai_body_json_pada_get(): void
    {
        Carbon::setTestNow('2026-11-15');
        $this->mock(ContohRepo::class, function ($mock) {
            $mock->shouldReceive('summary')->andReturn(collect([]));
        });

        $this->callApi(self::URL, $this->params(['date_from' => '2026-11-01']), true)->assertOk();
    }
}
```

---

## 5. Fase 3 — Jalankan di local

```bash
GUARD="DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_DRIVER=array SESSION_DRIVER=array QUEUE_CONNECTION=sync MAIL_MAILER=array APP_ENV=testing"
env $GUARD php artisan test --filter=PublicApi
```

Awali **setiap** perintah artisan/phpunit dengan `env $GUARD`.

**Lulus** bila: exit code 0, 0 failures, 0 errors, 0 risky, dan skipped hanya yang berlabel `butuh DB:`.

**Jika gagal**, klasifikasikan:

- **Bug test** (salah mock, salah ekspektasi): perbaiki test, jalankan ulang. Maksimal 3 putaran per file.
- **Bug aplikasi** (500, `key` tidak divalidasi, stack trace bocor, struktur respons rusak): jangan ubah `app/`. Catat sebagai `FINDING` di laporan.

Catat angka: total test, assertions, failed, errors, skipped.

**Gerbang**: Fase 4 hanya dijalankan jika Fase 3 **lulus**. Jika tidak → `FINAL STATUS: NOT OK` (reason `LOCAL_FAIL`), lewati Fase 4, langsung ke laporan.

---

## 6. Fase 4 — Smoke test prod (read-only)

Buat `tests/ProdSmoke/prod_smoke.php` (PHP 7.4, tanpa boot Laravel, tanpa DB):

- `require 'vendor/autoload.php'`; pakai Guzzle (`GuzzleHttp\Client`). Jika Guzzle tidak ada, pakai `curl` CLI via `proc_open` dengan argumen sebagai array.
- Baca `API_PUBLIC_KEY` dan `API_BASE_URL` (default `https://an.alhidayah.id/api/public`) dari env. Jika key kosong → exit 2.
- Opsi klien: `timeout` 30 detik, `connect_timeout` 10, `http_errors=false`, `allow_redirects=false`, `verify=true`; header `Accept: application/json`, `User-Agent: api-smoke/1.0`.
- Baca `endpoints.json`; jeda 1 detik antar request.
- Parameter contoh: rentang tanggal = **awal–akhir bulan sebelumnya**, `limit=5`, `page=1`. #1: `month`/`year` = bulan/tahun sebelumnya (angka), `limit=5`.
- Method #1: ikuti route (jika menerima GET, pakai GET). Method lain tetap GET.
- Retry sekali (setelah 3 detik) untuk timeout / 502 / 503 / 504. Masih gagal → FAIL.
- Tulis `tests/ProdSmoke/result.json` berisi **metadata saja**. Exit code 0 jika semua PASS, 1 jika ada FAIL / NOT_RUN.

**Empat varian request per endpoint**

| Varian | Request | Kriteria PASS |
|--------|---------|---------------|
| A | Hanya `key` (query string) | HTTP 200, JSON valid, semua `expect_keys` ada, waktu ≤ 30 dtk |
| B | `params_example` (query string) | Sama seperti A |
| C | `key` salah (query string) | Status **sama** dengan `key_reject_status` hasil Fase 2, dan tidak ada data laporan di body |
| D | `params_example` sebagai **body JSON** pada GET (`Content-Type: application/json`) | Sama seperti A |

Tambahan: jika `ApiResponse` punya penanda sukses (mis. `success` / `status`), varian A, B, D juga harus bernilai sukses. Data kosong tetap PASS selama struktur benar. Waktu > 10 dtk → *warning* `SLOW`.

---

## 7. Fase 5 — Laporan & status akhir

Tulis `api_test_report.md` di root project:

1. **Ringkasan**: `FINAL STATUS`, reason, waktu run, versi PHP / Laravel / PHPUnit.
2. **Matriks endpoint**: Endpoint | Controller@method | Isolatable | Unit test (pass / fail / skip) | Prod A / B / C / D | Hasil.
3. **Findings**: bug aplikasi (nama file, method, bukti singkat, saran perbaikan).
4. **Warnings**: `DOC_MISMATCH`, `SLOW`, PHP bukan 7.4, dll.
5. **Asumsi** yang diambil agent.
6. **Cara mengulang**: perintah Fase 3 dan `php tests/ProdSmoke/prod_smoke.php`.

**Aturan status**

- `OK` ⇔ Fase 3 lulus **dan** semua varian Fase 4 untuk 15 endpoint PASS.
- `NOT OK` selain itu, dengan reason: `PREFLIGHT_FAIL` | `LOCAL_FAIL` | `PROD_FAIL` | `PROD_NOT_RUN`.
- Warning tidak mengubah status.

Baris terakhir yang dicetak ke terminal:

```
FINAL STATUS: OK
local: <n> passed, 0 failed, <n> skipped (butuh DB) | prod: 15/15 endpoint PASS
```

atau

```
FINAL STATUS: NOT OK (reason: <REASON>)
local: ... | prod: ...
```

---

## 8. Ketidakkonsistenan di dokumen API (verifikasi di kode, jangan ikuti buta)

1. **Nama param waktu**: tabel memakai `filter_waktu` (`tgl_bayar` / `tgl_faktur`), tetapi contoh JSON memakai `date_type` (satu contoh bernilai `payment`). Cek mana yang dibaca controller; uji keduanya.
2. **Contoh JSON tidak valid**: ada tanda kutip pintar (“ ”) dan koma di akhir objek. Test dan smoke harus mengirim JSON valid.
3. Tipe `filter_waktu` tertulis `date`, padahal nilainya string enum.
4. `Keyword` vs `keyword` (huruf besar-kecil) dan typo "Tideak" pada kolom Wajib.
5. Deskripsi `online/list` dan `agen/list` bertuliskan "list detail belum lunas cash / kasir" (salin-tempel). Ikuti kode.
6. `cs/paket`: keterangan `keyword` ("no_ktp, nama, alamat dan no hp") tampak salin dari `cs/jamaah`. Cek kolom yang benar-benar dicari.
7. `getV3`: method belum dicantumkan. Tentukan dari route.
8. `kloter/list`: tidak ada paging di dokumen. Cek apakah kode membaca `page` / `limit`.
9. Default `filter_waktu` berbeda antar endpoint (`tgl_bayar` vs `tgl_berangkat`). Cek kodenya satu per satu.
10. `status` pada list (#3, #5) disebut "hanya menerima" 4 nilai. Cek apakah kode benar-benar menolak nilai lain.
