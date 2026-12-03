<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuratMasukRequest;
use App\Models\KategoriSurat;
use App\Models\SuratMasuk;
use App\Services\DocxSuratParserService;
use App\Services\NomorSuratService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuratMasukController extends Controller
{
    public function __construct(
        protected NomorSuratService $nomorSuratService,
        protected DocxSuratParserService $docxParserService
    ) {}

    /**
     * Tampilkan daftar surat masuk dengan pencarian, filter, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);
        $query = SuratMasuk::with(['kategori:id,nama,kode'])->latest('id');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('no_agenda', 'like', "%{$search}%")
                    ->orWhere('kode_verifikasi', 'like', "%{$search}%")
                    ->orWhere('no_surat', 'like', "%{$search}%")
                    ->orWhere('pengirim', 'like', "%{$search}%")
                    ->orWhere('perihal', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        if ($request->filled('status_disposisi')) {
            $query->where('status_disposisi', $request->input('status_disposisi'));
        }

        if ($request->filled('tgl_mulai')) {
            $query->whereDate('tgl_diterima', '>=', $request->input('tgl_mulai'));
        }

        if ($request->filled('tgl_selesai')) {
            $query->whereDate('tgl_diterima', '<=', $request->input('tgl_selesai'));
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'surat_masuks' => collect($paginator->items())->map(fn (SuratMasuk $s) => $this->formatSurat($s))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'kategori_list' => KategoriSurat::orderBy('nama')->get(['id', 'nama', 'kode']),
            'statistik' => [
                'total' => SuratMasuk::count(),
                'baru' => SuratMasuk::where('status_disposisi', 'baru')->count(),
                'diproses' => SuratMasuk::where('status_disposisi', 'diproses')->count(),
                'selesai' => SuratMasuk::where('status_disposisi', 'selesai')->count(),
            ],
        ]);
    }

    /**
     * Simpan / unggah surat masuk baru dengan nomor agenda & kode verifikasi otomatis.
     */
    public function store(SuratMasukRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $kodeVerifikasi = SuratMasuk::generateUniqueKodeVerifikasi();

        [$mainFile, $extraFromMain] = $this->extractUploadedMainAndExtra($request);
        $filePath = null;
        $originalNameFallback = null;
        if ($mainFile && $mainFile->isValid()) {
            $originalNameFallback = pathinfo($mainFile->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($mainFile->getClientOriginalExtension()) ?: 'pdf';
            $filePath = $mainFile->storeAs('surat-masuk', Str::uuid() . '.' . $ext, 'public');
        }

        $fileFinalPath = null;
        if ($filePath) {
            $fileFinalPath = $this->docxParserService->stampUploadedDocumentFooter(
                $filePath,
                $kodeVerifikasi,
                'surat-masuk-final'
            );
        }

        $fileLampiranPath = null;
        if ($request->hasFile('file_lampiran') && $request->file('file_lampiran')->isValid()) {
            $fLamp = $request->file('file_lampiran');
            $extLamp = strtolower($fLamp->getClientOriginalExtension()) ?: 'pdf';
            $fileLampiranPath = $fLamp->storeAs('surat-masuk-lampiran', Str::uuid() . '.' . $extLamp, 'public');
        }

        $kategoriId = $validated['kategori_id'] ?? null;
        $jenisSuratInput = trim((string) ($validated['jenis_surat'] ?? ''));
        if ($jenisSuratInput !== '') {
            $kat = KategoriSurat::resolveOrCreate($jenisSuratInput);
            $kategoriId = $kat?->id;
        }

        $tglDiterima = $validated['tgl_diterima'] ?? date('Y-m-d');
        $noAgenda = $this->nomorSuratService->generateNomorAgenda($tglDiterima);

        $lampiranTeks = ($request->has('ada_lampiran') && ! $request->boolean('ada_lampiran'))
            ? '-'
            : (trim((string) ($validated['lampiran_teks'] ?? '')) ?: ($request->boolean('ada_lampiran') ? 'Terlampir' : '-'));

        $suratMasuk = SuratMasuk::create([
            'no_agenda' => $noAgenda,
            'kode_verifikasi' => $kodeVerifikasi,
            'no_surat' => trim((string) ($validated['no_surat'] ?? '-')) ?: '-',
            'tgl_surat' => $validated['tgl_surat'] ?? $tglDiterima,
            'tgl_diterima' => $tglDiterima,
            'tempat_surat' => trim((string) ($validated['tempat_surat'] ?? 'Putak')) ?: 'Putak',
            'pengirim' => trim((string) ($validated['pengirim'] ?? '-')) ?: '-',
            'perihal' => trim((string) ($validated['perihal'] ?? '')) ?: ($originalNameFallback ?: 'Surat Masuk'),
            'lampiran_teks' => $lampiranTeks,
            'kategori_id' => $kategoriId,
            'file' => $filePath,
            'file_surat_asli' => $filePath,
            'file_lampiran' => $fileLampiranPath,
            'file_final' => $fileFinalPath,
            'disposisi' => $validated['disposisi'] ?? null,
            'status_disposisi' => $validated['status_disposisi'] ?? 'baru',
            'user_id' => $request->user()->id,
        ]);

        $this->storeLampiranFiles($request, $suratMasuk, $extraFromMain);

        $suratMasuk->load(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => "Surat masuk dicatat (#{$noAgenda}) dengan Kode Verifikasi {$kodeVerifikasi}.",
            'surat_masuk' => $this->formatSurat($suratMasuk, true),
        ], 201);
    }

    /**
     * Tampilkan detail surat masuk beserta kode verifikasi dan daftar lampiran.
     */
    public function show(SuratMasuk $suratMasuk): JsonResponse
    {
        if (empty($suratMasuk->kode_verifikasi)) {
            $suratMasuk->kode_verifikasi = SuratMasuk::generateUniqueKodeVerifikasi();
            $suratMasuk->saveQuietly();
        }

        $suratMasuk->loadMissing(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'surat_masuk' => $this->formatSurat($suratMasuk, true),
        ]);
    }

    /**
     * Perbarui data surat masuk.
     */
    public function update(SuratMasukRequest $request, SuratMasuk $suratMasuk): JsonResponse
    {
        $validated = $request->validated();

        if (empty($suratMasuk->kode_verifikasi)) {
            $validated['kode_verifikasi'] = SuratMasuk::generateUniqueKodeVerifikasi();
        }
        $kodeVerif = $validated['kode_verifikasi'] ?? $suratMasuk->kode_verifikasi;

        [$mainFile, $extraFromMain] = $this->extractUploadedMainAndExtra($request);
        if ($mainFile && $mainFile->isValid()) {
            if ($suratMasuk->file && Storage::disk('public')->exists($suratMasuk->file)) {
                Storage::disk('public')->delete($suratMasuk->file);
            }
            if ($suratMasuk->file_final && Storage::disk('public')->exists($suratMasuk->file_final)) {
                Storage::disk('public')->delete($suratMasuk->file_final);
            }
            $ext = strtolower($mainFile->getClientOriginalExtension()) ?: 'pdf';
            $path = $mainFile->storeAs('surat-masuk', Str::uuid() . '.' . $ext, 'public');
            $validated['file'] = $path;
            $validated['file_surat_asli'] = $path;
            $validated['file_final'] = $this->docxParserService->stampUploadedDocumentFooter(
                $path,
                $kodeVerif,
                'surat-masuk-final'
            );
        }

        if ($request->hasFile('file_lampiran') && $request->file('file_lampiran')->isValid()) {
            if ($suratMasuk->file_lampiran && Storage::disk('public')->exists($suratMasuk->file_lampiran)) {
                Storage::disk('public')->delete($suratMasuk->file_lampiran);
            }
            $fLamp = $request->file('file_lampiran');
            $extLamp = strtolower($fLamp->getClientOriginalExtension()) ?: 'pdf';
            $validated['file_lampiran'] = $fLamp->storeAs('surat-masuk-lampiran', Str::uuid() . '.' . $extLamp, 'public');
        }

        $jenisSuratInput = trim((string) ($validated['jenis_surat'] ?? ''));
        if ($jenisSuratInput !== '') {
            $kat = KategoriSurat::resolveOrCreate($jenisSuratInput);
            $validated['kategori_id'] = $kat?->id;
        }

        if ($request->has('ada_lampiran') && ! $request->boolean('ada_lampiran')) {
            $validated['lampiran_teks'] = '-';
        }
        unset($validated['ada_lampiran']);

        $suratMasuk->update($validated);
        $this->storeLampiranFiles($request, $suratMasuk, $extraFromMain);

        $suratMasuk->load(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => 'Data surat masuk berhasil diperbarui.',
            'surat_masuk' => $this->formatSurat($suratMasuk, true),
        ]);
    }

    /**
     * Perbarui disposisi dan status disposisi surat masuk.
     */
    public function updateDisposisi(Request $request, SuratMasuk $suratMasuk): JsonResponse
    {
        $validated = $request->validate([
            'disposisi' => ['nullable', 'string'],
            'status_disposisi' => ['required', 'in:baru,diproses,selesai'],
        ], [
            'status_disposisi.required' => 'Status disposisi wajib ditentukan.',
            'status_disposisi.in' => 'Status disposisi harus Baru, Diproses, atau Selesai.',
        ]);

        $suratMasuk->update($validated);
        $suratMasuk->load(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => 'Disposisi surat masuk berhasil diperbarui.',
            'surat_masuk' => $this->formatSurat($suratMasuk, true),
        ]);
    }

    /**
     * Hapus lunak (soft delete) data surat masuk.
     */
    public function destroy(SuratMasuk $suratMasuk): JsonResponse
    {
        $perihal = $suratMasuk->perihal;
        $suratMasuk->delete();

        return response()->json([
            'success' => true,
            'message' => "Surat masuk ({$perihal}) berhasil dihapus.",
        ]);
    }

    /**
     * @return array{0: ?UploadedFile, 1: UploadedFile[]}
     */
    private function extractUploadedMainAndExtra(Request $request): array
    {
        if ($request->hasFile('file')) {
            return [$request->file('file'), []];
        }

        if ($request->hasFile('file_surat_asli')) {
            $raw = $request->file('file_surat_asli');
            if (is_array($raw)) {
                return [$raw[0] ?? null, array_slice($raw, 1)];
            }
            return [$raw, []];
        }

        return [null, []];
    }

    /**
     * @param UploadedFile[] $extraFiles
     */
    private function storeLampiranFiles(Request $request, SuratMasuk $suratMasuk, array $extraFiles = []): void
    {
        $files = $extraFiles;
        if ($request->hasFile('lampiran_berkas')) {
            $raw = $request->file('lampiran_berkas');
            foreach (is_array($raw) ? $raw : [$raw] as $f) {
                if ($f instanceof UploadedFile) {
                    $files[] = $f;
                }
            }
        }

        Storage::disk('public')->makeDirectory('lampiran-dokumen');
        foreach ($files as $f) {
            if (! $f instanceof UploadedFile || ! $f->isValid()) {
                continue;
            }
            $ext = strtolower($f->getClientOriginalExtension()) ?: 'pdf';
            $path = $f->storeAs('lampiran-dokumen', Str::random(40) . '.' . $ext, 'public');
            $suratMasuk->lampiranBerkas()->create([
                'nama_berkas' => $f->getClientOriginalName() ?: ('Lampiran.' . $ext),
                'path_berkas' => $path,
                'mime_type' => $f->getMimeType(),
                'ukuran_byte' => $f->getSize() ?: 0,
            ]);
        }
    }

    private function formatSurat(SuratMasuk $surat, bool $withDetail = false): array
    {
        $surat->loadMissing(['lampiranBerkas']);

        $adaLampiran = ! empty($surat->file_lampiran)
            || $surat->lampiranBerkas->isNotEmpty()
            || ($surat->lampiran_teks && ! in_array(strtolower(trim($surat->lampiran_teks)), ['-', '0', 'nihil', 'tidak ada'], true));

        $data = [
            'id' => $surat->id,
            'no_agenda' => $surat->no_agenda,
            'kode_verifikasi' => $surat->kode_verifikasi,
            'verifikasi_url' => $surat->kode_verifikasi ? url('/verifikasi/' . $surat->kode_verifikasi) : null,
            'no_surat' => $surat->no_surat,
            'tgl_surat' => $surat->tgl_surat?->format('Y-m-d'),
            'tgl_surat_formatted' => $surat->tgl_surat?->format('d-m-Y') ?? '-',
            'tgl_diterima' => $surat->tgl_diterima?->format('Y-m-d'),
            'tgl_diterima_formatted' => $surat->tgl_diterima?->format('d-m-Y') ?? '-',
            'tempat_surat' => $surat->tempat_surat,
            'pengirim' => $surat->pengirim,
            'perihal' => $surat->perihal,
            'lampiran_teks' => $surat->lampiran_teks,
            'ada_lampiran' => $adaLampiran,
            'kategori_id' => $surat->kategori_id,
            'kategori' => $surat->kategori ? [
                'id' => $surat->kategori->id,
                'nama' => $surat->kategori->nama,
                'kode' => $surat->kategori->kode,
            ] : null,
            'disposisi' => $surat->disposisi,
            'status_disposisi' => $surat->status_disposisi,
            'file' => $surat->file,
            'file_url' => $surat->file ? asset('storage/' . $surat->file) : null,
            'file_final_url' => $surat->file_final ? asset('storage/' . $surat->file_final) : null,
            'file_lampiran_url' => $surat->file_lampiran ? asset('storage/' . $surat->file_lampiran) : null,
        ];

        if ($withDetail) {
            $data['pembuat'] = $surat->user?->name;
            $data['lampiran_berkas'] = $surat->lampiranBerkas->map(fn ($l) => [
                'id' => $l->id,
                'nama_berkas' => $l->nama_berkas,
                'mime_type' => $l->mime_type,
                'ukuran_byte' => $l->ukuran_byte,
                'url' => asset('storage/' . $l->path_berkas),
            ])->values();
        }

        return $data;
    }
}
