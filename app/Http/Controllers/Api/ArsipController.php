<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArsipRequest;
use App\Models\Arsip;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArsipController extends Controller
{
    /**
     * Tampilkan daftar arsip dokumen dengan pencarian, filter kategori/tahun, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $query = Arsip::with([
            'suratMasuk:id,no_agenda,no_surat,perihal',
            'suratKeluar:id,no_surat,perihal',
        ])->latest('id');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('judul', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($kategori = $request->input('kategori')) {
            $query->where('kategori', $kategori);
        }

        if ($tahun = $request->input('tahun')) {
            $query->where('tahun', $tahun);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'arsips' => collect($paginator->items())->map(fn (Arsip $a) => $this->formatArsip($a))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'kategori_list' => Arsip::distinct()->orderBy('kategori')->pluck('kategori')->values(),
                'tahun_list' => Arsip::distinct()->orderByDesc('tahun')->pluck('tahun')->values(),
            ],
            'statistik' => [
                'total' => Arsip::count(),
                'kategori' => Arsip::distinct('kategori')->count('kategori'),
                'tahun_ini' => Arsip::where('tahun', date('Y'))->count(),
                'tertaut' => Arsip::where(function ($q) {
                    $q->whereNotNull('surat_masuk_id')->orWhereNotNull('surat_keluar_id');
                })->count(),
            ],
        ]);
    }

    /**
     * Ambil daftar surat masuk dan surat keluar terbaru untuk tautan arsip.
     */
    public function options(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'surat_masuk_list' => SuratMasuk::latest('tgl_diterima')
                ->take(50)
                ->get(['id', 'no_agenda', 'no_surat', 'perihal']),
            'surat_keluar_list' => SuratKeluar::latest('tgl_surat')
                ->take(50)
                ->get(['id', 'no_surat', 'perihal']),
        ]);
    }

    /**
     * Unggah dan simpan arsip dokumen baru.
     */
    public function store(ArsipRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $filePath = '';
        $file = $request->file('file');
        if ($file && $file->isValid()) {
            $ext = strtolower($file->getClientOriginalExtension()) ?: 'pdf';
            $filePath = $file->storeAs('arsip', Str::uuid() . '.' . $ext, 'public');
        }

        $lampiranFiles = $request->file('lampiran_berkas') ?: [];
        if ($filePath === '' && ! empty($lampiranFiles)) {
            $firstFile = $lampiranFiles[0];
            if ($firstFile && $firstFile->isValid()) {
                $ext = strtolower($firstFile->getClientOriginalExtension()) ?: 'pdf';
                $filePath = $firstFile->storeAs('arsip', Str::uuid() . '.' . $ext, 'public');
            }
        }

        $validated['file'] = $filePath;
        $validated['user_id'] = $request->user()->id;

        $arsip = Arsip::create($validated);

        foreach ($lampiranFiles as $fLamp) {
            if ($fLamp && $fLamp->isValid()) {
                $ext = strtolower($fLamp->getClientOriginalExtension()) ?: 'pdf';
                $path = $fLamp->storeAs('arsip-lampiran', Str::uuid() . '.' . $ext, 'public');
                $arsip->lampiranBerkas()->create([
                    'nama_berkas' => $fLamp->getClientOriginalName(),
                    'path_berkas' => $path,
                    'mime_type' => $fLamp->getClientMimeType() ?: $fLamp->getMimeType(),
                    'ukuran_byte' => $fLamp->getSize() ?: 0,
                ]);
            }
        }

        $arsip->load(['suratMasuk:id,no_agenda,no_surat,perihal', 'suratKeluar:id,no_surat,perihal', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => 'Dokumen arsip berhasil disimpan.',
            'arsip' => $this->formatArsip($arsip, true),
        ], 201);
    }

    /**
     * Tampilkan detail arsip beserta tautan surat dan lampiran multi-file.
     */
    public function show(Arsip $arsip): JsonResponse
    {
        $arsip->loadMissing([
            'user:id,name',
            'suratMasuk:id,no_agenda,no_surat,perihal',
            'suratKeluar:id,no_surat,perihal',
            'lampiranBerkas',
        ]);

        return response()->json([
            'success' => true,
            'arsip' => $this->formatArsip($arsip, true),
        ]);
    }

    /**
     * Perbarui data arsip dokumen.
     */
    public function update(ArsipRequest $request, Arsip $arsip): JsonResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            if ($arsip->file && Storage::disk('public')->exists($arsip->file)) {
                Storage::disk('public')->delete($arsip->file);
            }
            app(\App\Services\DocxSuratParserService::class)->deletePreviewDirectory('arsip-preview/' . $arsip->id);
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension()) ?: 'pdf';
            $validated['file'] = $file->storeAs('arsip', Str::uuid() . '.' . $ext, 'public');
        }

        $arsip->update($validated);
        $arsip->load([
            'user:id,name',
            'suratMasuk:id,no_agenda,no_surat,perihal',
            'suratKeluar:id,no_surat,perihal',
            'lampiranBerkas',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data dokumen arsip berhasil diperbarui.',
            'arsip' => $this->formatArsip($arsip, true),
        ]);
    }

    /**
     * Unduh berkas utama arsip dokumen.
     */
    public function unduh(Arsip $arsip): StreamedResponse|JsonResponse
    {
        if (! $arsip->file || ! Storage::disk('public')->exists($arsip->file)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas fisik dokumen tidak ditemukan di penyimpanan.',
            ], 404);
        }

        $extension = pathinfo($arsip->file, PATHINFO_EXTENSION) ?: 'pdf';
        $downloadName = Str::slug($arsip->judul) . '.' . $extension;

        return Storage::disk('public')->download($arsip->file, $downloadName);
    }

    /**
     * Hapus lunak (soft delete) arsip dokumen.
     */
    public function destroy(Arsip $arsip): JsonResponse
    {
        $judul = $arsip->judul;
        app(\App\Services\DocxSuratParserService::class)->deletePreviewDirectory('arsip-preview/' . $arsip->id);
        $arsip->delete();

        return response()->json([
            'success' => true,
            'message' => "Dokumen arsip ({$judul}) berhasil dihapus.",
        ]);
    }

    private function formatArsip(Arsip $arsip, bool $withDetail = false): array
    {
        $data = [
            'id' => $arsip->id,
            'judul' => $arsip->judul,
            'kategori' => $arsip->kategori,
            'tahun' => (int) $arsip->tahun,
            'keterangan' => $arsip->keterangan,
            'file' => $arsip->file,
            'file_ext' => $arsip->file ? strtolower(pathinfo($arsip->file, PATHINFO_EXTENSION)) : null,
            'file_url' => $arsip->file ? asset('storage/' . $arsip->file) : null,
            'surat_masuk_id' => $arsip->surat_masuk_id,
            'surat_keluar_id' => $arsip->surat_keluar_id,
            'surat_masuk' => $arsip->suratMasuk ? [
                'id' => $arsip->suratMasuk->id,
                'no_agenda' => $arsip->suratMasuk->no_agenda,
                'no_surat' => $arsip->suratMasuk->no_surat,
                'perihal' => $arsip->suratMasuk->perihal,
            ] : null,
            'surat_keluar' => $arsip->suratKeluar ? [
                'id' => $arsip->suratKeluar->id,
                'no_surat' => $arsip->suratKeluar->no_surat,
                'perihal' => $arsip->suratKeluar->perihal,
            ] : null,
            'created_at_formatted' => $arsip->created_at?->format('d-m-Y') ?? '-',
        ];

        if ($withDetail) {
            $data['pembuat'] = $arsip->user?->name;
            $data['file_preview_urls'] = app(\App\Services\DocxSuratParserService::class)->renderDocumentPreviewUrls(
                $arsip->file,
                'arsip-preview/' . $arsip->id
            );
            $data['lampiran_berkas'] = $arsip->lampiranBerkas->map(fn ($l) => [
                'id' => $l->id,
                'nama_berkas' => $l->nama_berkas,
                'ukuran_formatted' => $l->ukuran_formatted,
                'ekstensi' => $l->ekstensi,
                'badge' => $l->tipe_badge['label'] ?? strtoupper($l->ekstensi ?: 'BERKAS'),
                'mime_type' => $l->mime_type,
                'url' => $l->url,
            ])->values();
        }

        return $data;
    }
}
