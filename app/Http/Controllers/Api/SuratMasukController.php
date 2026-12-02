<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuratMasukRequest;
use App\Models\KategoriSurat;
use App\Models\SuratMasuk;
use App\Services\NomorSuratService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuratMasukController extends Controller
{
    public function __construct(
        protected NomorSuratService $nomorSuratService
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
     * Simpan surat masuk baru dengan nomor agenda otomatis.
     */
    public function store(SuratMasukRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $filePath = null;
        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension()) ?: 'pdf';
            $filePath = $file->storeAs('surat-masuk', Str::uuid() . '.' . $ext, 'public');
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

        $suratMasuk = SuratMasuk::create([
            'no_agenda' => $noAgenda,
            'no_surat' => trim((string) ($validated['no_surat'] ?? '-')) ?: '-',
            'tgl_surat' => $validated['tgl_surat'] ?? $tglDiterima,
            'tgl_diterima' => $tglDiterima,
            'tempat_surat' => trim((string) ($validated['tempat_surat'] ?? 'Putak')) ?: 'Putak',
            'pengirim' => trim((string) ($validated['pengirim'] ?? '-')) ?: '-',
            'perihal' => trim((string) ($validated['perihal'] ?? 'Surat Masuk')) ?: 'Surat Masuk',
            'lampiran_teks' => trim((string) ($validated['lampiran_teks'] ?? '-')) ?: '-',
            'kategori_id' => $kategoriId,
            'file' => $filePath,
            'file_surat_asli' => $filePath,
            'file_lampiran' => $fileLampiranPath,
            'disposisi' => $validated['disposisi'] ?? null,
            'status_disposisi' => $validated['status_disposisi'] ?? 'baru',
            'user_id' => $request->user()->id,
        ]);

        $suratMasuk->load(['kategori:id,nama,kode']);

        return response()->json([
            'success' => true,
            'message' => "Surat masuk berhasil dicatat dengan No. Agenda {$noAgenda}.",
            'surat_masuk' => $this->formatSurat($suratMasuk),
        ], 201);
    }

    /**
     * Tampilkan detail surat masuk beserta daftar lampiran.
     */
    public function show(SuratMasuk $suratMasuk): JsonResponse
    {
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

        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            if ($suratMasuk->file && Storage::disk('public')->exists($suratMasuk->file)) {
                Storage::disk('public')->delete($suratMasuk->file);
            }
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension()) ?: 'pdf';
            $path = $file->storeAs('surat-masuk', Str::uuid() . '.' . $ext, 'public');
            $validated['file'] = $path;
            $validated['file_surat_asli'] = $path;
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

        $suratMasuk->update($validated);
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

    private function formatSurat(SuratMasuk $surat, bool $withDetail = false): array
    {
        $data = [
            'id' => $surat->id,
            'no_agenda' => $surat->no_agenda,
            'no_surat' => $surat->no_surat,
            'tgl_surat' => $surat->tgl_surat?->format('Y-m-d'),
            'tgl_surat_formatted' => $surat->tgl_surat?->format('d-m-Y') ?? '-',
            'tgl_diterima' => $surat->tgl_diterima?->format('Y-m-d'),
            'tgl_diterima_formatted' => $surat->tgl_diterima?->format('d-m-Y') ?? '-',
            'tempat_surat' => $surat->tempat_surat,
            'pengirim' => $surat->pengirim,
            'perihal' => $surat->perihal,
            'lampiran_teks' => $surat->lampiran_teks,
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
