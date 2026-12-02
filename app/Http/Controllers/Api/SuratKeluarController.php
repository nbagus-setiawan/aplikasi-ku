<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuratKeluarRequest;
use App\Models\KategoriSurat;
use App\Models\SuratKeluar;
use App\Models\TandaTangan;
use App\Models\TemplateSurat;
use App\Services\NomorSuratService;
use App\Services\TandaTanganService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SuratKeluarController extends Controller
{
    public function __construct(
        protected NomorSuratService $nomorSuratService,
        protected TandaTanganService $tandaTanganService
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

        if ($request->filled('status_ttd')) {
            $query->where('status_ttd', $request->input('status_ttd'));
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
     * Buat surat keluar baru dengan penomoran otomatis atomik via NomorSuratService.
     */
    public function store(SuratKeluarRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $tglSurat = $validated['tgl_surat'] ?? date('Y-m-d');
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

        $filePath = null;
        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            $ext = strtolower($request->file('file')->getClientOriginalExtension()) ?: 'pdf';
            $filePath = $request->file('file')->storeAs('surat-keluar', Str::random(40) . '.' . $ext, 'public');
        }

        $jmlPenandatangan = max(1, min(3, (int) ($validated['jumlah_penandatangan'] ?? 1)));

        $suratKeluar = SuratKeluar::create([
            'no_surat' => $noSurat,
            'tgl_surat' => $tglSurat,
            'tempat_surat' => trim((string) ($validated['tempat_surat'] ?? 'Putak')) ?: 'Putak',
            'tujuan' => $validated['tujuan'],
            'perihal' => $validated['perihal'],
            'lampiran_teks' => trim((string) ($validated['lampiran_teks'] ?? '-')) ?: '-',
            'kategori_id' => $kategori->id,
            'isi' => $validated['isi'],
            'nama_penandatangan' => $validated['nama_penandatangan'],
            'jabatan_penandatangan' => $validated['jabatan_penandatangan'],
            'ukuran_kertas' => $validated['ukuran_kertas'] ?? 'a4',
            'jumlah_penandatangan' => $jmlPenandatangan,
            'file' => $filePath,
            'status' => 'draft',
            'metode_ttd' => ($validated['metode_ttd_pilihan'] ?? null) === 'basah' ? 'basah' : 'digital',
            'status_ttd' => 'belum',
            'kode_verifikasi' => $kodeVerifikasi,
            'user_id' => $request->user()->id,
        ]);

        if (! empty($validated['data_ttd_langsung'])) {
            $suratKeluar = $this->tandaTanganService->prosesTtdDigital(
                $suratKeluar,
                $validated['data_ttd_langsung'],
                (string) $request->ip()
            );
        }

        $suratKeluar->load(['kategori:id,nama,kode', 'tandaTangans']);

        return response()->json([
            'success' => true,
            'message' => "Surat keluar berhasil dibuat dengan No. Surat {$noSurat}.",
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ], 201);
    }

    /**
     * Tampilkan detail surat keluar beserta status tanda tangan dan QR verifikasi.
     */
    public function show(SuratKeluar $suratKeluar): JsonResponse
    {
        $suratKeluar->loadMissing(['kategori:id,nama,kode', 'user:id,name', 'tandaTangans', 'lampiranBerkas']);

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

        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            if ($suratKeluar->file && Storage::disk('public')->exists($suratKeluar->file)) {
                Storage::disk('public')->delete($suratKeluar->file);
            }
            $ext = strtolower($request->file('file')->getClientOriginalExtension()) ?: 'pdf';
            $validated['file'] = $request->file('file')->storeAs('surat-keluar', Str::random(40) . '.' . $ext, 'public');
        }

        if (! empty($validated['kode_jenis_surat'])) {
            $kat = KategoriSurat::resolveOrCreate($validated['kode_jenis_surat']);
            $validated['kategori_id'] = $kat?->id;
        }

        unset($validated['status'], $validated['no_surat_manual']);

        $suratKeluar->update($validated);
        $suratKeluar->load(['kategori:id,nama,kode', 'user:id,name', 'tandaTangans', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => 'Data surat keluar berhasil diperbarui.',
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ]);
    }

    /**
     * Unduh PDF surat keluar ber-kop pesantren.
     */
    public function cetak(SuratKeluar $suratKeluar): Response
    {
        $suratKeluar->loadMissing(['kategori', 'tandaTangans']);
        $cleanNo = trim(str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', (string) $suratKeluar->no_surat));
        $jenisNama = trim((string) ($suratKeluar->kategori?->nama ?: 'Surat'));
        $filename = "{$cleanNo} - {$jenisNama}.pdf";

        if (! empty($suratKeluar->file_final) && str_ends_with(strtolower($suratKeluar->file_final), '.pdf') && Storage::disk('public')->exists($suratKeluar->file_final)) {
            $binary = Storage::disk('public')->get($suratKeluar->file_final);
            return response($binary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }

        $pdf = $this->tandaTanganService->renderPdf($suratKeluar);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Buat tautan sekali pakai tanda tangan jarak jauh (berlaku 30 menit).
     */
    public function buatTautanTtd(Request $request, SuratKeluar $suratKeluar): JsonResponse
    {
        if ($suratKeluar->isFinal()) {
            return response()->json([
                'success' => false,
                'message' => 'Surat sudah final dan tidak memerlukan tautan tanda tangan lagi.',
            ], 422);
        }

        $urutan = max(1, min(3, (int) $request->input('urutan', 1)));
        $tandaTangan = $this->tandaTanganService->createTautanSekaliPakai($suratKeluar, $urutan);

        return response()->json([
            'success' => true,
            'message' => "Tautan tanda tangan sekali pakai berhasil dibuat (berlaku 30 menit).",
            'tautan_ttd' => url('/tanda-tangan/' . $tandaTangan->token_sekali_pakai),
            'urutan' => $urutan,
            'expires_at' => $tandaTangan->expires_at?->format('d-m-Y H:i'),
        ]);
    }

    /**
     * Finalisasi tanda tangan digital dari kanvas sentuh aplikasi mobile.
     */
    public function finalisasiDigital(Request $request, SuratKeluar $suratKeluar): JsonResponse
    {
        if ($suratKeluar->isFinal()) {
            return response()->json([
                'success' => false,
                'message' => 'Surat yang sudah final terkunci dan tidak dapat ditandatangani ulang.',
            ], 422);
        }

        $request->validate([
            'data_ttd' => ['required', 'string', 'regex:/^data:image\/(png|jpeg|jpg);base64,/'],
            'urutan' => ['nullable', 'integer', 'between:1,3'],
        ], [
            'data_ttd.required' => 'Goresan tanda tangan pada kanvas wajib dibuat.',
            'data_ttd.regex' => 'Format gambar tanda tangan kanvas tidak valid.',
        ]);

        $urutan = max(1, min(3, (int) $request->input('urutan', 1)));
        $tandaTangan = TandaTangan::firstOrNew([
            'surat_keluar_id' => $suratKeluar->id,
            'urutan' => $urutan,
        ]);

        $suratKeluar = $this->tandaTanganService->prosesTtdDigital(
            $suratKeluar,
            $request->input('data_ttd'),
            (string) $request->ip(),
            $tandaTangan
        );

        $suratKeluar->load(['kategori:id,nama,kode', 'user:id,name', 'tandaTangans', 'lampiranBerkas']);

        $pesan = $suratKeluar->isFinal()
            ? 'Surat resmi berhasil difinalisasi secara digital dan QR verifikasi ditempel.'
            : "Penandatangan ke-{$urutan} berhasil membubuhkan tanda tangan.";

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ]);
    }

    /**
     * Finalisasi tanda tangan basah (manual atau unggah hasil pindaian).
     */
    public function finalisasiBasah(Request $request, SuratKeluar $suratKeluar): JsonResponse
    {
        if ($suratKeluar->isFinal()) {
            return response()->json([
                'success' => false,
                'message' => 'Surat yang sudah final terkunci.',
            ], 422);
        }

        $request->validate([
            'file_final' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file_final.extensions' => 'Berkas pindaian harus berformat PDF, JPG, atau PNG.',
            'file_final.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $filePath = null;
        if ($request->hasFile('file_final') && $request->file('file_final')->isValid()) {
            $filePath = $request->file('file_final')->store('surat-keluar-final', 'public');
        }

        $suratKeluar = $this->tandaTanganService->prosesTtdBasah($suratKeluar, $filePath);
        $suratKeluar->load(['kategori:id,nama,kode', 'user:id,name', 'tandaTangans', 'lampiranBerkas']);

        return response()->json([
            'success' => true,
            'message' => 'Surat berhasil difinalisasi dengan metode tanda tangan basah.',
            'surat_keluar' => $this->formatSurat($suratKeluar, true),
        ]);
    }

    /**
     * Perbarui status pengiriman surat keluar (misal: final -> terkirim).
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
        $suratKeluar->load(['kategori:id,nama,kode', 'user:id,name', 'tandaTangans', 'lampiranBerkas']);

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

    private function formatSurat(SuratKeluar $surat, bool $withDetail = false): array
    {
        $data = [
            'id' => $surat->id,
            'no_surat' => $surat->no_surat,
            'tgl_surat' => $surat->tgl_surat?->format('Y-m-d'),
            'tgl_surat_formatted' => $surat->tgl_surat?->format('d-m-Y') ?? '-',
            'tempat_surat' => $surat->tempat_surat,
            'tujuan' => $surat->tujuan,
            'perihal' => $surat->perihal,
            'lampiran_teks' => $surat->lampiran_teks,
            'kategori_id' => $surat->kategori_id,
            'kategori' => $surat->kategori ? [
                'id' => $surat->kategori->id,
                'nama' => $surat->kategori->nama,
                'kode' => $surat->kategori->kode,
            ] : null,
            'nama_penandatangan' => $surat->nama_penandatangan,
            'jabatan_penandatangan' => $surat->jabatan_penandatangan,
            'ukuran_kertas' => $surat->ukuran_kertas ?? 'a4',
            'jumlah_penandatangan' => (int) ($surat->jumlah_penandatangan ?? 1),
            'status' => $surat->status,
            'metode_ttd' => $surat->metode_ttd,
            'status_ttd' => $surat->status_ttd,
            'is_locked' => $surat->isFinal(),
            'kode_verifikasi' => $surat->kode_verifikasi,
            'verifikasi_url' => $surat->kode_verifikasi ? url('/verifikasi/' . $surat->kode_verifikasi) : null,
            'file_final_url' => $surat->file_final ? asset('storage/' . $surat->file_final) : null,
        ];

        if ($withDetail) {
            $data['isi'] = $surat->isi;
            $data['pembuat'] = $surat->user?->name;
            $data['tanda_tangans'] = $surat->tandaTangans->map(fn (TandaTangan $t) => [
                'id' => $t->id,
                'urutan' => $t->urutan ?? 1,
                'nama_penandatangan' => $t->nama_penandatangan,
                'jabatan_penandatangan' => $t->jabatan_penandatangan,
                'sudah_ttd' => ! empty($t->data_ttd),
                'waktu_ttd' => $t->waktu_ttd ? Carbon::parse($t->waktu_ttd)->format('d-m-Y H:i') : null,
                'ip_address' => $t->ip_address,
            ])->values();
        }

        return $data;
    }
}
