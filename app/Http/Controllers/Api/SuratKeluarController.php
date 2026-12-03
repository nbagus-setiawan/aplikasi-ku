<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuratKeluarRequest;
use App\Models\DokumenLampiran;
use App\Models\KategoriSurat;
use App\Models\SuratKeluar;
use App\Models\TemplateSurat;
use App\Services\DocxSuratParserService;
use App\Services\NomorSuratService;
use App\Services\TandaTanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuratKeluarController extends Controller
{
    public function __construct(
        protected NomorSuratService $nomorSuratService,
        protected TandaTanganService $tandaTanganService,
        protected DocxSuratParserService $docxParserService
    ) {}

    /**
     * Tampilkan daftar surat keluar dengan pencarian, filter status, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);
        $query = SuratKeluar::with(['kategori:id,nama,kode'])->latest('id');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('no_surat', 'like', "%{$search}%")
                    ->orWhere('tujuan', 'like', "%{$search}%")
                    ->orWhere('perihal', 'like', "%{$search}%")
                    ->orWhere('kode_verifikasi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->integer('kategori_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'surat_keluars' => collect($paginator->items())->map(fn (SuratKeluar $s) => $this->formatSurat($s))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'kategori_list' => KategoriSurat::orderBy('nama')->get(['id', 'nama', 'kode']),
            'statistik' => [
                'total' => SuratKeluar::count(),
                'draft' => SuratKeluar::where('status', 'draft')->count(),
                'final' => SuratKeluar::where('status', 'final')->count(),
                'terkirim' => SuratKeluar::where('status', 'terkirim')->count(),
            ],
        ]);
    }

    /**
     * Ambil daftar kategori & template surat untuk form tambah/ubah.
     */
    public function options(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'kategori_list' => KategoriSurat::orderBy('nama')->get(['id', 'nama', 'kode']),
            'template_list' => TemplateSurat::where('is_aktif', true)->orderBy('id')->get([
                'id',
                'nama',
                'kategori_id',
                'kode_jenis_surat',
                'tujuan_default',
                'perihal_default',
                'isi_template',
            ]),
        ]);
    }

    /**
     * Unggah / simpan surat keluar baru dengan penomoran otomatis atomik & kode verifikasi QR footer.
     */
    public function store(SuratKeluarRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $tglSurat = $validated['tgl_surat'] ?? date('Y-m-d');
        $kategori = $this->resolveKategori($request, $validated);

        $rawNoSurat = trim((string) ($validated['no_surat_manual'] ?? ''));
        if ($rawNoSurat !== '') {
            if (preg_match('/^\d+$/', $rawNoSurat)) {
                $noSurat = $this->nomorSuratService->formatNomorSurat((int) $rawNoSurat, $kategori->kode, $tglSurat);
            } else {
                $noSurat = $rawNoSurat;
            }

            if (SuratKeluar::where('no_surat', $noSurat)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => "Nomor surat '{$noSurat}' sudah digunakan oleh surat lain.",
                    'errors' => [
                        'no_surat_manual' => ["Nomor surat '{$noSurat}' sudah digunakan."],
                    ],
                ], 422);
            }
        } else {
            $noSurat = $this->nomorSuratService->generateNomorSuratKeluar($kategori->kode, $tglSurat);
        }

        $kodeVerifikasi = ! empty($validated['kode_verifikasi'])
            ? strtoupper(trim($validated['kode_verifikasi']))
            : null;

        if (! $kodeVerifikasi) {
            do {
                $kodeVerifikasi = strtoupper(Str::random(8));
            } while (SuratKeluar::where('kode_verifikasi', $kodeVerifikasi)->exists());
        }

        [$mainFile, $extraFromMain] = $this->extractUploadedMainAndExtra($request);
        $filePath = null;
        $originalNameFallback = null;
        if ($mainFile && $mainFile->isValid()) {
            $originalNameFallback = pathinfo($mainFile->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($mainFile->getClientOriginalExtension()) ?: 'pdf';
            $filePath = $mainFile->storeAs('surat-keluar', Str::random(40) . '.' . $ext, 'public');
        }

        $perihal = trim((string) ($validated['perihal'] ?? '')) ?: ($originalNameFallback ?: 'Surat Keluar');
        $tujuan = trim((string) ($validated['tujuan'] ?? '')) ?: '-';
        $isi = trim((string) ($validated['isi'] ?? '')) ?: '<p>' . e($perihal) . '</p>';

        $fileFinalPath = null;
        if ($filePath) {
            $fileFinalPath = $this->docxParserService->stampUploadedDocumentFooter(
                $filePath,
                $kodeVerifikasi,
                'surat-keluar-final'
            );
        }

        $statusAwal = $validated['status'] ?? ($filePath ? 'final' : 'draft');

        $suratKeluar = SuratKeluar::create([
            'no_surat' => $noSurat,
            'tgl_surat' => $tglSurat,
            'tempat_surat' => trim((string) ($validated['tempat_surat'] ?? 'Putak')) ?: 'Putak',
            'tujuan' => $tujuan,
            'perihal' => $perihal,
            'lampiran_teks' => $this->resolveLampiranTeks($request, $validated),
            'kategori_id' => $kategori->id,
            'isi' => $isi,
            'nama_penandatangan' => trim((string) ($validated['nama_penandatangan'] ?? '-')) ?: '-',
            'jabatan_penandatangan' => trim((string) ($validated['jabatan_penandatangan'] ?? '-')) ?: '-',
            'ukuran_kertas' => $validated['ukuran_kertas'] ?? 'a4',
            'jumlah_penandatangan' => 1,
            'file' => $filePath,
            'file_surat_asli' => ($filePath && str_ends_with(strtolower($filePath), '.docx')) ? $filePath : null,
            'file_final' => $fileFinalPath,
            'status' => $statusAwal,
            'metode_ttd' => null,
            'status_ttd' => $statusAwal === 'draft' ? 'belum' : 'sudah',
            'kode_verifikasi' => $kodeVerifikasi,
            'user_id' => $request->user()->id,
        ]);

        $this->storeLampiranFiles($request, $suratKeluar, $extraFromMain);

        $suratKeluar->load(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => "Surat keluar berhasil diterbitkan ({$noSurat}) dengan Kode Verifikasi {$kodeVerifikasi}.",
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ], 201);
    }

    /**
     * Tampilkan detail surat keluar beserta kode verifikasi QR dan lampiran.
     */
    public function show(SuratKeluar $suratKeluar): JsonResponse
    {
        $suratKeluar->loadMissing(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ]);
    }

    /**
     * Perbarui surat keluar (terkunci jika sudah final).
     */
    public function update(SuratKeluarRequest $request, SuratKeluar $suratKeluar): JsonResponse
    {
        if ($suratKeluar->isFinal()) {
            return response()->json([
                'success' => false,
                'message' => 'Surat yang sudah berstatus final terkunci dan tidak dapat diubah isinya.',
            ], 422);
        }

        $validated = $request->validated();

        [$mainFile, $extraFromMain] = $this->extractUploadedMainAndExtra($request);
        if ($mainFile && $mainFile->isValid()) {
            if ($suratKeluar->file && Storage::disk('public')->exists($suratKeluar->file)) {
                Storage::disk('public')->delete($suratKeluar->file);
            }
            if ($suratKeluar->file_final && Storage::disk('public')->exists($suratKeluar->file_final)) {
                Storage::disk('public')->delete($suratKeluar->file_final);
            }
            $ext = strtolower($mainFile->getClientOriginalExtension()) ?: 'pdf';
            $newPath = $mainFile->storeAs('surat-keluar', Str::random(40) . '.' . $ext, 'public');
            $validated['file'] = $newPath;
            $validated['file_surat_asli'] = str_ends_with($ext, 'docx') ? $newPath : null;
            $validated['file_final'] = $this->docxParserService->stampUploadedDocumentFooter(
                $newPath,
                $suratKeluar->kode_verifikasi,
                'surat-keluar-final'
            );
        }

        if (! empty($validated['jenis_surat'])) {
            $kat = KategoriSurat::resolveOrCreate((string) $validated['jenis_surat']);
            $validated['kategori_id'] = $kat?->id;
        } elseif (! empty($validated['kode_jenis_surat'])) {
            $kat = KategoriSurat::resolveOrCreate((string) $validated['kode_jenis_surat']);
            $validated['kategori_id'] = $kat?->id;
        }

        $validated['lampiran_teks'] = $this->resolveLampiranTeks($request, $validated, $suratKeluar->lampiran_teks);
        unset($validated['status'], $validated['no_surat_manual'], $validated['ada_lampiran']);

        $suratKeluar->update($validated);
        $this->storeLampiranFiles($request, $suratKeluar, $extraFromMain);

        $suratKeluar->load(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => 'Data surat keluar berhasil diperbarui.',
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ]);
    }

    /**
     * Unduh dokumen surat keluar (berstempel QR footer jika tersedia).
     */
    public function cetak(SuratKeluar $suratKeluar): Response
    {
        $suratKeluar->loadMissing(['kategori']);
        $cleanNo = trim(str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', (string) $suratKeluar->no_surat));
        $jenisNama = trim((string) ($suratKeluar->kategori?->nama ?: 'Surat'));

        $candidate = null;
        if (! empty($suratKeluar->file_final) && Storage::disk('public')->exists($suratKeluar->file_final)) {
            $candidate = $suratKeluar->file_final;
        } elseif (! empty($suratKeluar->file) && Storage::disk('public')->exists($suratKeluar->file)) {
            $candidate = $suratKeluar->file;
        }

        if ($candidate) {
            $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) ?: 'pdf';
            $mime = Storage::disk('public')->mimeType($candidate) ?: 'application/octet-stream';
            $binary = Storage::disk('public')->get($candidate);
            return response($binary, 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'attachment; filename="' . $cleanNo . ' - ' . $jenisNama . '.' . $ext . '"',
            ]);
        }

        $pdf = $this->tandaTanganService->renderPdf($suratKeluar);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $cleanNo . ' - ' . $jenisNama . '.pdf"',
        ]);
    }

    /**
     * Perbarui status surat keluar (misal: draft -> final -> terkirim).
     */
    public function updateStatus(Request $request, SuratKeluar $suratKeluar): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,final,terkirim'],
        ], [
            'status.required' => 'Status surat wajib dipilih.',
            'status.in' => 'Status surat harus Draft, Final, atau Terkirim.',
        ]);

        $suratKeluar->update(['status' => $validated['status']]);
        $suratKeluar->load(['kategori:id,nama,kode', 'user:id,name', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => 'Status surat keluar berhasil diperbarui.',
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ]);
    }

    /**
     * Hapus lunak (soft delete) surat keluar.
     */
    public function destroy(SuratKeluar $suratKeluar): JsonResponse
    {
        $perihal = $suratKeluar->perihal;
        $suratKeluar->delete();

        return response()->json([
            'success' => true,
            'message' => "Surat keluar ({$perihal}) berhasil dihapus.",
        ]);
    }

    private function resolveKategori(Request $request, array $validated): KategoriSurat
    {
        $kategori = null;
        $jenisSuratInput = trim((string) ($validated['jenis_surat'] ?? ''));
        $kodeJenisInput = trim((string) ($validated['kode_jenis_surat'] ?? ''));

        if ($jenisSuratInput !== '') {
            $kategori = KategoriSurat::resolveOrCreate($jenisSuratInput);
        } elseif ($kodeJenisInput !== '') {
            $kategori = KategoriSurat::resolveOrCreate($kodeJenisInput);
        } elseif (! empty($validated['kategori_id'])) {
            $kategori = KategoriSurat::find($validated['kategori_id']);
        }

        if (! $kategori) {
            $kategori = KategoriSurat::firstOrCreate(
                ['kode' => 'SPm.01'],
                ['nama' => 'Surat Permohonan']
            );
        }

        return $kategori;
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

    private function resolveLampiranTeks(Request $request, array $validated, ?string $fallback = '-'): string
    {
        if ($request->has('ada_lampiran') && ! $request->boolean('ada_lampiran')) {
            return '-';
        }

        $teks = trim((string) ($validated['lampiran_teks'] ?? ''));
        if ($teks !== '') {
            return $teks;
        }

        if ($request->boolean('ada_lampiran')) {
            return 'Terlampir';
        }

        return $fallback ?: '-';
    }

    /**
     * @param UploadedFile[] $extraFiles
     */
    private function storeLampiranFiles(Request $request, SuratKeluar $suratKeluar, array $extraFiles = []): void
    {
        $files = $extraFiles;
        if ($request->hasFile('file_lampiran')) {
            $files[] = $request->file('file_lampiran');
        }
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
            $suratKeluar->lampiranBerkas()->create([
                'nama_berkas' => $f->getClientOriginalName() ?: ('Lampiran.' . $ext),
                'path_berkas' => $path,
                'mime_type' => $f->getMimeType(),
                'ukuran_byte' => $f->getSize() ?: 0,
            ]);
        }
    }

    private function formatSurat(SuratKeluar $surat, bool $withDetail = false): array
    {
        $surat->loadMissing(['lampiranBerkas']);

        $adaLampiran = $surat->lampiranBerkas->isNotEmpty()
            || ($surat->lampiran_teks && ! in_array(strtolower(trim($surat->lampiran_teks)), ['-', '0', 'nihil', 'tidak ada'], true));

        $data = [
            'id' => $surat->id,
            'no_surat' => $surat->no_surat,
            'tgl_surat' => $surat->tgl_surat?->format('Y-m-d'),
            'tgl_surat_formatted' => $surat->tgl_surat?->format('d-m-Y') ?? '-',
            'tempat_surat' => $surat->tempat_surat,
            'tujuan' => $surat->tujuan,
            'perihal' => $surat->perihal,
            'lampiran_teks' => $surat->lampiran_teks,
            'ada_lampiran' => $adaLampiran,
            'kategori_id' => $surat->kategori_id,
            'kategori' => $surat->kategori ? [
                'id' => $surat->kategori->id,
                'nama' => $surat->kategori->nama,
                'kode' => $surat->kategori->kode,
            ] : null,
            'nama_penandatangan' => $surat->nama_penandatangan,
            'jabatan_penandatangan' => $surat->jabatan_penandatangan,
            'ukuran_kertas' => $surat->ukuran_kertas ?? 'a4',
            'status' => $surat->status,
            'is_locked' => $surat->isFinal(),
            'kode_verifikasi' => $surat->kode_verifikasi,
            'verifikasi_url' => $surat->kode_verifikasi ? url('/verifikasi/' . $surat->kode_verifikasi) : null,
            'file_url' => $surat->file ? asset('storage/' . $surat->file) : null,
            'file_final_url' => $surat->file_final ? asset('storage/' . $surat->file_final) : null,
        ];

        if ($withDetail) {
            $data['isi'] = $surat->isi;
            $data['pembuat'] = $surat->user?->name;
            $data['lampiran_berkas'] = $surat->lampiranBerkas->map(fn (DokumenLampiran $l) => [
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
