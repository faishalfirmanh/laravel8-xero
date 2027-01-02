<?php

namespace App\Http\Controllers\GoHalal;

use App\Http\Controllers\Controller;


use App\Http\Repository\MasterData\PaketUmrohRepo;
use App\Http\Repository\MasterData\TrackingRepo;
use App\Models\GoHalal\PaketUmroh;
use App\Models\ItemsPaketAllFromXero;
use App\Models\MasterData\Coa;
use App\Models\MasterData\Hotel;
use App\Models\MasterData\TravelName;
use App\Services\GlobalService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Validator as Validator2;
use Intervention\Image\Facades\Image;
use App\Services\HalalGoService;
use Carbon\Carbon;

class PaketUmrohController extends Controller
{
    use ApiResponse;

    protected $global, $repo_tracking, $repo;
    public function __construct(
        GlobalService $global,
        TrackingRepo $repo_tracking,
        PaketUmrohRepo $repo
    ) {
        $this->global = $global;
        $this->repo_tracking = $repo_tracking;
        $this->repo = $repo;
    }

    const TIPE = ['Umroh', 'Haji', 'Umroh Plus'];

    const ITINERARY_MIMES = 'pdf,doc,docx,xls,xlsx';
    const ITINERARY_MAX_KB = 1536;          // 1,5 MB
    const IMAGE_INPUT_MAX_KB = 1024;        // input gambar maks 1 MB
    const IMAGE_OUTPUT_MAX_BYTES = 300 * 1024;
    const UPLOAD_DIR = 'uploads/paket-umroh';
    // Ganti dengan nama kolom nama hotel di tabel 'hotels'
    const HOTEL_NAME_COLUMN = 'name';

    private array $newFiles = [];
    private array $oldFiles = [];

    // ================================================================
    // VIEW
    // ================================================================

    private const TRAVEL_COA_MAP = [
        'namiroh' => 4600,
        'rihlah' => 4610,
        'taj' => 4620,   // cocok untuk "tajali" maupun "tajalli"
        'antrav' => 4630,
        'el quba' => 6033
    ];
    public function view()
    {
        return view('admin.master.paket_umroh');
    }


    /** Uppercase hanya field teks. URL file harus tetap persis seperti nama file di disk. */
    private function upperText(array $data): array
    {
        $skip = ['imgpaketumroh', 'itinerary'];

        foreach ($data as $key => $value) {
            if (in_array($key, $skip, true) || !is_string($value)) {
                continue; // URL file, angka, boolean, null dibiarkan
            }
            $data[$key] = mb_strtoupper($value);
        }

        return $data;
    }


    private function hitungKedatangan($tglBerangkat, $jumlahHari): string
    {
        return Carbon::parse($tglBerangkat)
            ->addDays((int) $jumlahHari)
            ->toDateString(); // Y-m-d
    }

    private function uppercaseTextFields(array $data): array
    {
        // sesuaikan dengan nama kolom gambar/file di payload() Anda
        $skip = ['gambar', 'image', 'foto', 'brosur', 'thumbnail', 'file', 'url', 'path'];

        foreach ($data as $key => $value) {
            if (!is_string($value)) {
                continue; // angka, null, array, boolean dibiarkan
            }
            $isFileKey = collect($skip)->contains(fn($s) => str_contains(strtolower($key), $s));
            if (!$isFileKey) {
                $data[$key] = strtoupper($value);
            }
        }
        return $data;
    }

    private function cariCoaByTravel($travelId): Coa
    {
        $travel = TravelName::find($travelId);   // sesuaikan nama model tabel travel_names
        if (!$travel) {
            throw new \Exception("Travel dengan id {$travelId} tidak ditemukan.");
        }

        $nama = mb_strtolower(trim($travel->name));
        $kode = null;

        foreach (self::TRAVEL_COA_MAP as $keyword => $code) {
            if (str_contains($nama, $keyword)) {
                $kode = $code;
                break;
            }
        }

        if (!$kode) {
            throw new \Exception("COA untuk travel '{$travel->name}' belum dipetakan.");
        }

        $coa = Coa::where('code', $kode)->first();
        if (!$coa) {
            throw new \Exception("COA dengan kode {$kode} tidak ditemukan.");
        }

        return $coa;
    }
    // ================================================================
    // API
    // ================================================================

    // GET /api/paket-umroh/options
    public function options()
    {
        $hotels = Hotel::orderBy('name')
            ->get(['id', 'name', 'type_location_hotel'])
            ->map(function ($h) {
                return [
                    'id' => $h->id,
                    'name' => $h->name,
                    'lokasi' => (int) $h->type_location_hotel === 1 ? 'Makkah' : 'Madinah',
                ];
            });

        return $this->autoResponse([
            'tipe' => self::TIPE,
            'travel' => TravelName::orderBy('name')->get(['id', 'name']),
            'hotels' => $hotels,
        ]);
    }


    private function tahunHijriah($date): ?int
    {
        if (!class_exists(\IntlDateFormatter::class)) {
            return null;
        }

        $fmt = new \IntlDateFormatter(
            'en_US@calendar=islamic-civil',
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            'UTC',
            \IntlDateFormatter::TRADITIONAL,
            'y'
        );

        $y = $fmt->format(Carbon::parse($date)->timestamp);

        return $y === false ? null : (int) $y;
    }

    public function getDataPaket(Request $request)
    {
        // type & status boleh huruf besar/kecil
        foreach (['type', 'status'] as $k) {
            if ($request->filled($k)) {
                $request->merge([$k => strtolower($request->input($k))]);
            }
        }

        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:50',
            'type' => 'required|in:umroh,haji',
            'status' => 'nullable|in:open,full,closed',
            'keyword' => 'nullable|string|max:100',
            'departure_date' => 'nullable|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $today = Carbon::today()->toDateString();

        $paginator = $this->repo->getPublicPaginate(
            $request->only(['type', 'status', 'keyword', 'departure_date']),
            (int) $request->input('limit', 5),
            (int) $request->input('page', 1)
        );

        $paginator->getCollection()->transform(fn($p) => $this->formatPaket($p, $today));

        return $this->autoResponse($paginator);
    }

    private function formatPaket($p, string $today): array
    {
        $rank = ['madinah' => 0, 'makkah' => 1];

        $hotels = $p->hotels
            ->sortBy(fn($h) => $rank[strtolower((string) $h->kota)] ?? 2)
            ->values()
            ->map(fn($h) => [
                'city' => $h->kota,
                'name' => $h->nama_hotel,
                'star' => $h->bintang !== null ? (int) $h->bintang : null,
                'nights' => (int) $h->night,
                'distance' => $h->jarak,
            ])
            ->all();

        return [
            'id' => $p->random_uuid_paket,
            'name' => $p->nama_paket,
            'departure_date' => Carbon::parse($p->tgl_berangkat)->toDateString(),
            'return_date' => Carbon::parse($p->tgl_kedatangan)->toDateString(),
            'duration_days' => $p->jumlah_hari,
            "airline" => $p->maskapai,
            'seats_total' => $p->max_slot,
            'seat_left' => $p->available_slot,
            'seat_fill' => $p->filled_slot,
            'price' => $p->hrgquad,
            'hotels' => $hotels,
            'prices' => [
                ['pax' => 4, 'price' => $this->angka($p->hrgquad)],
                ['pax' => 3, 'price' => $this->angka($p->hrgtriple)],
                ['pax' => 2, 'price' => $this->angka($p->hrgdouble)],
            ],
            'currency' => $p->currency_code ?: 'IDR',
            'down_payment' => null, // belum ada kolomnya di paket_umrohs
            'seats_left' => max(0, (int) $p->available_slot),
            'status' => $this->statusPaket($p, $today),
            'updated_at' => $p->updated_at ? $p->updated_at->toIso8601String() : null,
        ];
    }

    private function statusPaket($p, string $today): string
    {
        if (Carbon::parse($p->tgl_berangkat)->toDateString() < $today) {
            return 'closed';
        }

        return (int) $p->available_slot > 0 ? 'open' : 'full';
    }

    // 12000000.00 -> 12000000 (integer), desimal sungguhan tetap float
    private function angka($v)
    {
        $n = (float) $v;

        return floor($n) == $n ? (int) $n : $n;
    }

    // GET /api/paket-umroh?tipe=&travel=&keyword=&per_page=
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'nullable|integer|min:1',
            'per_page' => ['nullable', 'regex:/^(all|\d+)$/'],
            'tipe' => 'nullable|string',
            'travel' => 'nullable',
            'keyword' => 'nullable|string',
            'sort_dir' => 'nullable|in:asc,desc',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(), 404);
        }

        $data = $this->repo->getPaginateFiltered(
            $request->only(['tipe', 'travel', 'keyword', 'per_page', 'sort_dir'])
        );

        return $this->autoResponse($data);
    }

    // GET /api/paket-umroh/{id}
    public function show($id)
    {
        $paket = PaketUmroh::with(['travel:id,name', 'hotels'])->find($id);

        if (!$paket) {
            return $this->error('Paket umroh tidak ditemukan', 404);
        }

        return $this->autoResponse($paket);
    }

    // POST /api/paket-umroh/{id}/itenari   (name: update-file-itenary)
    public function updateItenari(Request $request, $id)
    {
        $paket = PaketUmroh::find($id);
        if (!$paket) {
            return $this->error('Paket umroh tidak ditemukan', 404);
        }

        $validator = Validator::make($request->all(), [
            'itinerary' => 'required|file|mimes:pdf|max:5120',
        ], [
            'itinerary.required' => 'File itinerary (PDF) wajib dipilih',
            'itinerary.uploaded' => 'File gagal diunggah, cek batas ukuran upload server',
            'itinerary.mimes' => 'File itinerary harus berformat PDF',
            'itinerary.max' => 'Ukuran file itinerary maksimal 5 MB',
        ]);
        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $file = $request->file('itinerary');
        $service = app(HalalGoService::class);

        // 1) Halal Go lebih dulu: kalau gagal, data lokal belum disentuh
        $halal = null;
        if ($service->hasKodePaket($paket)) {
            $halal = $service->uploadItinerary($paket->random_uuid_paket, $file->getRealPath());

            if (!$halal['ok']) {
                return $this->error($this->halalErrorMessage($halal) . ' (itinerary belum diubah)', 422);
            }
        }

        // 2) Simpan lokal + update kolom itinerary
        $this->newFiles = [];
        $oldUrl = $paket->itinerary;

        try {
            $url = $this->storeItinerary($file);
            $this->newFiles[] = $url;

            $paket->update(['itinerary' => $url]);
        } catch (\Throwable $e) {
            $this->deleteFiles($this->newFiles);
            Log::error('[PaketUmroh] updateItenari: ' . $e->getMessage(), [
                'paket_id' => $paket->id,
                'sudah_terkirim_ke_halal_go' => $halal !== null,
            ]);

            return $this->error(
                ($halal ? 'Itinerary sudah terkirim ke Halal Go, tetapi gagal disimpan lokal: ' : '') . $e->getMessage(),
                422
            );
        }

        // 3) File lama dihapus setelah semuanya berhasil
        $this->deleteFiles([$oldUrl]);

        return $this->success(
            ['paket' => $this->fresh($paket), 'halal_go' => $halal],
            $halal ? 'Itinerary berhasil diperbarui dan dikirim ke Halal Go' : 'Itinerary berhasil diperbarui'
        );
    }

    private function messages(): array
    {
        return [
            'imgpaketumroh.max' => 'Ukuran gambar maksimal 1 MB',
            'imgpaketumroh.image' => 'File gambar tidak valid',
            'itinerary.mimes' => 'Itinerary harus berformat PDF, DOC, DOCX, XLS, atau XLSX',
            'itinerary.max' => 'Ukuran file itinerary maksimal 1,5 MB',
            'itinerary.uploaded' => 'File gagal diunggah, cek batas ukuran upload server',
        ];
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules($request), $this->messages());
        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $this->newFiles = [];
        $this->oldFiles = [];
        $halal = null;
        $kodeRemote = null;

        DB::beginTransaction();
        try {
            //$data = array_map('strtoupper', $this->payload($request));//$this->payload($request);
            $data = $this->upperText($this->payload($request));
            $data['created_by'] = $request->user_login->id;
            $data['va_number'] = $request->va_number;
            $data['maskapai'] = strtoupper($request->maskapai);
            $data['keberangkatan'] = strtoupper($request->keberangkatan);
            $data['landing'] = strtoupper($request->landing);
            $data['random_uuid_paket'] = $this->generateUniqueRandomUuid();
            $data['is_posting'] = $request->boolean('is_posting') ? 1 : 0;
            $data['is_internal'] = $request->boolean('is_internal') ? 1 : 0;

            if ($request->id == null) {
                $this->createProductItem($data);
            }

            $paket = PaketUmroh::create($data);
            $paket->hotels()->createMany($this->hotelRows($request));

            // Kirim ke Halal Go SEBELUM commit: gagal => semua dibatalkan
            if ($request->boolean('is_posting') && !$request->boolean('is_internal')) {
                $halal = $this->sendToHalalGo($paket);
                if (!$halal['ok']) {
                    throw new \RuntimeException($this->halalErrorMessage($halal) . ' (data tidak disimpan)');
                }
                $kodeRemote = $halal['kode_paket'] ?? null;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->deleteFiles($this->newFiles);

            if ($kodeRemote) {
                // Paket sudah ada di Halal Go tapi commit lokal gagal
                Log::critical('[PaketUmroh] store: paket sudah di Halal Go tapi lokal dibatalkan', [
                    'kode_paket' => $kodeRemote,
                    'error' => $e->getMessage(),
                ]);
            }
            Log::error('[PaketUmroh] store: ' . $e->getMessage());

            return $this->error($e->getMessage(), 422);
        }

        return $this->success(
            ['paket' => $this->fresh($paket), 'halal_go' => $halal],
            'Paket umroh berhasil dibuat',
            201
        );
    }

    private function halalErrorMessage(array $halal): string
    {
        $detail = !empty($halal['errors'])
            ? implode('; ', $halal['errors'])
            : ($halal['message'] ?? 'Respon tidak dikenali');

        return 'Gagal menyimpan ke Halal Go: ' . $detail;
    }

    private function sendToHalalGo(PaketUmroh $paket): array
    {
        $service = app(HalalGoService::class);
        $paket = $this->fresh($paket);

        $res = $service->createPackage($service->buildPayload($paket));

        if (!$res['ok']) {
            return $res;
        }

        $kode = $res['kode_paket'] ?? null;
        if (!$kode) {
            Log::error('[PaketUmroh] Halal Go sukses tapi kode_paket kosong', ['paket_id' => $paket->id]);
            return $res;
        }

        // Ganti UUID lokal dengan kode_paket Halal Go.
        // ItemsPaketAllFromXero ikut diganti karena ditautkan lewat nilai yang sama.
        try {
            DB::transaction(function () use ($paket, $kode) {
                ItemsPaketAllFromXero::where('uuid_proudct_and_service', $paket->random_uuid_paket)
                    ->update(['uuid_proudct_and_service' => $kode]);

                $paket->update(['random_uuid_paket' => $kode]);
            });
        } catch (\Throwable $e) {
            // Paket sudah ada di Halal Go: kode HARUS tercatat supaya tidak terkirim dobel
            Log::critical('[PaketUmroh] kode_paket Halal Go gagal disimpan lokal', [
                'paket_id' => $paket->id,
                'kode_paket' => $kode,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'http_status' => $res['http_status'],
                'message' => "Paket sudah terkirim ke Halal Go (kode {$kode}) tetapi gagal disimpan lokal: " . $e->getMessage(),
                'errors' => [],
            ];
        }

        return $res;
    }
    // POST /api/paket-umroh
    public function storeLocal(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules($request));
        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }
        // if ($msg = $this->slotError($request)) {
        //     return $this->error($msg, 422);
        // }

        $this->newFiles = [];
        $this->oldFiles = [];

        DB::beginTransaction();
        try {
            $data = array_map('strtoupper', $this->payload($request));//$this->payload($request);
            $data['created_by'] = $request->user_login->id;
            $data['maskapai'] = strtoupper($request->maskapai);
            $data['keberangkatan'] = strtoupper($request->keberangkatan);
            $data['landing'] = strtoupper($request->landing);
            $data['random_uuid_paket'] = $this->generateUniqueRandomUuid();
            $data['va_number'] = $request->va_number;
            $item = $this->createProductItem($data);
            $paket = PaketUmroh::create($data);
            if ($item) {
                $paket->items_paket_id = $item->id;
                $paket->save();
            }
            $paket->hotels()->createMany($this->hotelRows($request));

            DB::commit();

            return $this->success($this->fresh($paket), 'Paket umroh berhasil dibuat', 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->deleteFiles($this->newFiles);
            Log::error('[PaketUmroh] store: ' . $e->getMessage());

            return $this->error($e->getMessage(), 422);
        }
    }

    // POST|PUT /api/paket-umroh/{id}
    public function update(Request $request, $id)
    {
        $paket = PaketUmroh::find($id);
        if (!$paket) {
            return $this->error('Paket umroh tidak ditemukan', 404);
        }

        $validator = Validator::make($request->all(), $this->rules($request), $this->messages());
        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $this->newFiles = [];
        $this->oldFiles = [];
        $halal = null;

        DB::beginTransaction();
        try {
            //$data = $this->payload($request, $paket);
            $data = $this->upperText($this->payload($request, $paket));
            $data['va_number'] = $request->va_number;
            $data['maskapai'] = strtoupper($request->maskapai);
            $data['keberangkatan'] = strtoupper($request->keberangkatan);
            $data['landing'] = strtoupper($request->landing);

            $paket->update($data);
            $paket->hotels()->delete();
            $paket->hotels()->createMany($this->hotelRows($request));

            if ($paket->items_paket_id) {
                $item = ItemsPaketAllFromXero::find($paket->items_paket_id);
                if ($item) {
                    $item->nama_paket = $data['nama_paket'];
                    $item->departure_date = $data['tgl_berangkat'];
                    $item->price_sales = $data['hrgquad'];
                    $item->total_hari = $data['jumlah_hari'];
                    $item->save();
                }
            }

            if ($request->boolean('is_posting') && !$request->boolean('is_internal')) {
                $halal = $this->syncToHalalGo($paket, $request->hasFile('itinerary'));
                if (!$halal['ok']) {
                    throw new \RuntimeException($this->halalErrorMessage($halal) . ' (perubahan tidak disimpan)');
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->deleteFiles($this->newFiles); // file baru dibuang, file lama tetap aman
            Log::error('[PaketUmroh] update: ' . $e->getMessage());

            return $this->error($e->getMessage(), 422);
        }

        // File lama dihapus hanya setelah commit sukses
        $this->deleteFiles($this->oldFiles);

        return $this->success(
            ['paket' => $this->fresh($paket), 'halal_go' => $halal],
            'Paket umroh berhasil diupdate'
        );
    }

    private function syncToHalalGo(PaketUmroh $paket, bool $itineraryChanged): array
    {
        $service = app(HalalGoService::class);
        $paket = $this->fresh($paket);

        // Belum pernah terkirim (masih UUID lokal, mis. baru di-posting) -> create
        if (!$service->hasKodePaket($paket)) {
            return $this->sendToHalalGo($paket);
        }

        $res = $service->updatePackage($paket->random_uuid_paket, $service->buildPayload($paket));

        if ($res['ok'] && $itineraryChanged) {
            $res = $this->pushItinerary($paket, $res);
        }

        return $res;
    }

    private function pushItinerary(PaketUmroh $paket, array $res): array
    {
        $path = $this->localPath($paket->itinerary);
        if (!$path) {
            return $res; // itinerary berupa URL luar / file lokal tidak ada
        }

        $up = app(HalalGoService::class)->uploadItinerary($paket->random_uuid_paket, $path);

        if (!$up['ok']) {
            return [
                'ok' => false,
                'http_status' => $up['http_status'],
                'message' => 'Paket terupdate, tetapi upload itinerary gagal: ' . ($up['message'] ?? ''),
                'errors' => $up['errors'] ?? [],
            ] + $res;
        }

        $res['itinerary'] = $up;
        return $res;
    }

    // URL upload lokal -> path file di server (null bila bukan file lokal)
    private function localPath(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $base = rtrim(url('/'), '/') . '/';
        $path = str_replace($base, public_path() . '/', $url);

        return (strpos($path, public_path()) === 0 && is_file($path)) ? $path : null;
    }
    // DELETE /api/paket-umroh/{id}
    public function destroy($id)
    {
        $paket = PaketUmroh::find($id);
        if (!$paket) {
            return $this->error('Paket umroh tidak ditemukan', 404);
        }

        $files = [$paket->imgpaketumroh, $paket->itinerary];

        DB::beginTransaction();
        try {
            $paket->hotels()->delete();
            $paket->jamaahs()->delete();
            $paket->delete();

            DB::commit();
            $this->deleteFiles($files);

            return $this->success(null, 'Paket umroh berhasil dihapus');

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[PaketUmroh] destroy: ' . $e->getMessage());

            return $this->error($e->getMessage(), 422);
        }
    }

    // ================================================================
    // HELPER
    // ================================================================


    private function rules(Request $request): array
    {
        return [
            'tipe' => 'required|in:' . implode(',', self::TIPE),
            'travel' => 'required|integer|exists:travel_names,id',
            'nama_paket' => 'required|string|max:255',
            'tgl_berangkat' => 'required|date',
            // 'price' => 'required|integer',
            'jumlah_hari' => 'required|integer|min:1',
            'maskapai' => 'nullable|string|max:100',
            'keberangkatan' => 'required|string|max:100',
            'landing' => 'required|string|max:100',
            'kodeflight' => 'nullable|string|max:50',
            'hrginfant' => 'nullable|numeric',
            'hrgquad' => 'required|numeric|min:0',
            'hrgtriple' => 'required|numeric|min:0',
            'hrgdouble' => 'required|numeric|min:0',
            'hrgperlengkapan' => 'nullable|numeric|min:0',
            'is_posting' => 'required|boolean',
            'is_internal' => 'required|boolean',
            'fasilitas_tambahan' => 'nullable|string',
            // Jika file dikirim -> validasi file, jika URL -> validasi URL
            'imgpaketumroh' => $request->hasFile('imgpaketumroh')
                ? 'nullable|image|mimes:jpg,jpeg,png,webp|max:' . self::IMAGE_INPUT_MAX_KB
                : 'nullable|url',
            'itinerary' => $request->hasFile('itinerary')
                ? 'nullable|file|mimes:' . self::ITINERARY_MIMES . '|max:' . self::ITINERARY_MAX_KB
                : 'nullable|url',

            'max_slot' => 'required|integer|min:1',
            'available_slot' => 'required|integer',
            'filled_slot' => 'required|integer|min:0',

            'hotels' => 'nullable|array',
            'hotels.*.idhotelmitra' => 'required|integer|exists:hotels,id',
            'hotels.*.night' => 'required|integer|min:1',
            'va_number' => 'nullable|string',
            'currency_code' => 'nullable|string|max:20',
            'nominal_currency' => 'nullable|numeric|gt:0',
        ];
    }

    /**
     * Generate UUID unik untuk paket. Dicek ke database agar tidak pernah sama.
     */
    private function generateUniqueRandomUuid(): string
    {
        do {
            $uuid = (string) Str::uuid();
        } while (
            PaketUmroh::where('random_uuid_paket', $uuid)->exists()
            || ItemsPaketAllFromXero::where('uuid_proudct_and_service', $uuid)->exists()
        );

        return $uuid;
    }
    private function slotError(Request $request): ?string
    {
        $sum = (int) $request->available_slot + (int) $request->filled_slot;

        return $sum === (int) $request->max_slot
            ? null
            : 'available_slot + filled_slot harus sama dengan max_slot';
    }


    public function createProductItem($data)
    {
        $cariCoa = $this->cariCoaByTravel($data['travel_id'] ?? $data['travel']);//Coa::where('code', 4600)->first();

        if (!$cariCoa) {
            throw new \Exception('COA dengan kode 4600 tidak ditemukan.');
        }
        $newUuid = $this->global->generateUniqueString();
        $item = ItemsPaketAllFromXero::firstOrCreate(
            [
                'uuid_proudct_and_service' => $data['random_uuid_paket'],
                'nama_paket' => $data['nama_paket'],
            ],
            [
                'code' => Str::random(5),
                'nama_paket' => $data['nama_paket'],
                'sales_AccountCode' => $cariCoa->code,
                'purchase_AccountCode' => 'from cs',
                'total_hari' => $data['jumlah_hari'],
                'va_number' => $data['va_number'],
                'jenis_item' => 1,
                'price_sales' => $data['hrgquad'],
                'account_id_salles' => $cariCoa->id,
                'is_active' => 1,
                'departure_date' => !empty($data['tgl_berangkat'])
                    ? $data['tgl_berangkat']
                    : null,
                'desc_salles' => $data['nama_paket'],
                'tax_rate_salles' => 0,
                'uuid_tracking_category' => $newUuid,
                'price_purchase' => 0,
                'tax_rate_purchase' => 0,
                'is_item_product' => 0
            ]
        );

        if ($item->wasRecentlyCreated) {
            $cari = $this->repo_tracking
                ->whereDataInsensitive(['name_parent_category' => 'Nama Paket'])
                ->first();
            if ($cari) {
                $lines = $cari->lines_category ?? [];
                $lines[] = [
                    'id_parent' => $cari->id,
                    'item_name_category' => $data['nama_paket'],
                    'item_uuid_category' => $newUuid,
                ];
                $cari->lines_category = $lines;
                $cari->save();
                Log::info('tracking di buat ' . $data['nama_paket']);
            }
        }

        return $item;
    }


    private function payload(Request $request, ?PaketUmroh $existing = null): array
    {
        $data = [
            'tipe' => $request->tipe,
            'travel_id' => $request->travel,
            'nama_paket' => $request->nama_paket,
            'tgl_berangkat' => $request->tgl_berangkat,
            'jumlah_hari' => $request->jumlah_hari,
            'maskapai' => $request->maskapai,
            'keberangkatan' => $request->keberangkatan,
            'landing' => $request->landing,
            'kodeflight' => $request->kodeflight,
            'hrginfant' => $request->hrginfant ?? 0,
            'hrgquad' => $request->hrgquad ?? 0,
            'hrgtriple' => $request->hrgtriple ?? 0,
            'hrgdouble' => $request->hrgdouble ?? 0,
            'hrgperlengkapan' => $request->hrgperlengkapan ?? 0,
            'max_slot' => $request->max_slot,
            'available_slot' => $request->available_slot,
            'filled_slot' => $request->filled_slot,
            'fasilitas_tambahan' => $request->fasilitas_tambahan,
            'is_posting' => $request->is_posting ? true : false,
            'is_internal' => $request->is_internal ? true : false,
            'tgl_kedatangan' => $this->hitungKedatangan($request->tgl_berangkat, $request->jumlah_hari),
            'currency_code' => strtoupper($request->input('currency_code') ?: ($existing->currency_code ?? 'IDR')),
            'nominal_currency' => $request->filled('nominal_currency')
                ? $request->nominal_currency
                : ($existing->nominal_currency ?? 1),
        ];

        if ($request->hasFile('imgpaketumroh')) {
            $data['imgpaketumroh'] = $this->storeImage($request->file('imgpaketumroh'));
            $this->newFiles[] = $data['imgpaketumroh'];
            if ($existing) {
                $this->oldFiles[] = $existing->imgpaketumroh;
            }
        } elseif ($request->filled('imgpaketumroh')) {
            $data['imgpaketumroh'] = $request->imgpaketumroh;
        }

        if ($request->hasFile('itinerary')) {
            $data['itinerary'] = $this->storeItinerary($request->file('itinerary'));
            $this->newFiles[] = $data['itinerary'];
            if ($existing) {
                $this->oldFiles[] = $existing->itinerary;
            }
        } elseif ($request->filled('itinerary')) {
            $data['itinerary'] = $request->itinerary;
        }

        return $data;
    }

    private function hotelRows(Request $request): array
    {
        $items = collect((array) $request->input('hotels', []));

        $ids = $items->pluck('idhotelmitra')
            ->map(fn($v) => (int) $v)
            ->unique()
            ->values()
            ->all();

        $master = Hotel::whereIn('id', $ids)->get()->keyBy('id');

        $rows = [];

        foreach ($items as $h) {
            $m = $master->get((int) $h['idhotelmitra']);

            if (!$m) {
                continue; // sudah dijamin oleh validasi exists
            }

            $rows[] = [
                'hotel_id' => $m->id,
                'kota' => (int) $m->type_location_hotel === 1 ? 'Makkah' : 'Madinah',
                'nama_hotel' => $m->name,
                'alamat' => $m->address,
                'jarak' => $m->distance,
                'bintang' => $m->star,
                'night' => (int) ($h['night'] ?? 0),
            ];
        }

        return $rows;
    }

    private function normalizeKota($kota): string
    {
        return in_array((string) $kota, ['1', 'Makkah'], true) ? 'Makkah' : 'Madinah';
    }

    private function storeImage(UploadedFile $file): string
    {
        $dir = public_path(self::UPLOAD_DIR);
        $this->ensureDir($dir);

        $maxBytes = self::IMAGE_OUTPUT_MAX_BYTES;//300 * 1024; // 300 KB

        $img = Image::make($file->getRealPath())->orientate();

        if ($img->width() > 1200) {
            $img->resize(1200, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        }

        // 1. Turunkan kualitas WebP sampai <= 300 KB
        $quality = 90;
        $encoded = (string) $img->encode('webp', $quality);

        while (strlen($encoded) > $maxBytes && $quality > 10) {
            $quality -= 10;
            $encoded = (string) $img->encode('webp', $quality);
        }

        // 2. Jika masih besar, perkecil dimensi secara bertahap
        $guard = 0;
        while (strlen($encoded) > $maxBytes && $img->width() > 300 && $guard < 10) {
            $img->resize((int) ($img->width() * 0.85), null, function ($constraint) {
                $constraint->aspectRatio();
            });
            $encoded = (string) $img->encode('webp', 60);
            $guard++;
        }

        if (strlen($encoded) > $maxBytes) {
            throw new \RuntimeException('Gambar tidak bisa dikompres hingga maksimal 300 KB.');
        }

        $name = Str::random(24) . '.webp';
        file_put_contents($dir . '/' . $name, $encoded);

        return url(self::UPLOAD_DIR . '/' . $name);
    }

    private function storeItinerary(UploadedFile $file): string
    {
        $dir = public_path(self::UPLOAD_DIR . '/itinerary');
        $this->ensureDir($dir);

        $name = Str::random(24) . '.' . $this->itineraryExt($file); // hitung SEBELUM move()
        $file->move($dir, $name);

        return url(self::UPLOAD_DIR . '/itinerary/' . $name);
    }

    private function itineraryExt(UploadedFile $file): string
    {
        $allowed = explode(',', self::ITINERARY_MIMES);

        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $allowed, true)) {
            $ext = strtolower((string) $file->guessExtension());
        }

        return in_array($ext, $allowed, true) ? $ext : 'pdf';
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    // Hanya menghapus file yang berada di folder upload lokal
    private function deleteFiles(array $urls): void
    {
        $base = rtrim(url('/'), '/') . '/';

        foreach (array_filter($urls) as $url) {
            $path = str_replace($base, public_path() . '/', $url);

            if (strpos($path, public_path()) === 0 && is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function fresh(PaketUmroh $paket): PaketUmroh
    {
        return $paket->fresh(['travel:id,name', 'hotels']);
    }
}