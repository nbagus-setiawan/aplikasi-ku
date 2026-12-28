<?php

namespace App\Http\Controllers;

use App\Http\Requests\PsbPeriodeRequest;
use App\Models\Pengaturan;
use App\Models\PsbPendaftaran;
use App\Models\PsbPeriode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PsbAdminController extends Controller
{
    /**
     * Tampilkan panel pengelolaan PSB Online (Tab Periode, Verifikasi, dan Calon Santri).
     */
    public function index(Request $request): Response
    {
        $tab = in_array($request->query('tab'), ['periode', 'verifikasi', 'calon_santri'], true)
            ? $request->query('tab')
            : 'verifikasi';

        $periodes = PsbPeriode::withCount([
            'pendaftarans as menunggu_count' => fn (Builder $q) => $q->where('status', PsbPendaftaran::STATUS_MENUNGGU),
            'pendaftarans as diterima_count' => fn (Builder $q) => $q->where('status', PsbPendaftaran::STATUS_DITERIMA),
            'pendaftarans as ditolak_count' => fn (Builder $q) => $q->where('status', PsbPendaftaran::STATUS_DITOLAK),
        ])->latest('id')->get();

        $periodeAktif = PsbPeriode::aktifBerjalan()->latest('id')->first();

        $totalMenunggu = PsbPendaftaran::where('status', PsbPendaftaran::STATUS_MENUNGGU)->count();
        $totalDiterima = PsbPendaftaran::where('status', PsbPendaftaran::STATUS_DITERIMA)->count();
        $totalDitolak = PsbPendaftaran::where('status', PsbPendaftaran::STATUS_DITOLAK)->count();

        // Tab Verifikasi: antrean pendaftar berstatus menunggu
        $verifikasiQuery = PsbPendaftaran::with('periode')
            ->where('status', PsbPendaftaran::STATUS_MENUNGGU);

        if ($tab === 'verifikasi') {
            $this->terapkanFilterUmum($verifikasiQuery, $request);
        }

        $antreanVerifikasi = $verifikasiQuery
            ->latest()
            ->paginate(15, ['*'], 'verifikasi_page')
            ->withQueryString();

        // Tab Calon Santri: hasil verifikasi (default diterima, atau ditolak/semua)
        $statusCalon = $this->resolveStatusCalonFilter(
            $tab === 'calon_santri' ? $request->input('status') : null
        );
        $calonQuery = $this->buildCalonSantriQuery($request, $statusCalon, $tab === 'calon_santri');

        $calonSantris = $calonQuery
            ->latest()
            ->paginate(15, ['*'], 'calon_page')
            ->withQueryString();

        $jenjangOptions = PsbPendaftaran::JENJANG_OPTIONS;
        $jenisKelaminOptions = PsbPendaftaran::JENIS_KELAMIN_OPTIONS;

        return response()
            ->view('psb.index', compact(
                'tab',
                'periodes',
                'periodeAktif',
                'totalMenunggu',
                'totalDiterima',
                'totalDitolak',
                'antreanVerifikasi',
                'calonSantris',
                'statusCalon',
                'jenjangOptions',
                'jenisKelaminOptions'
            ))
            ->withHeaders([
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
    }

    /**
     * Simpan periode pendaftaran PSB baru.
     */
    public function storePeriode(PsbPeriodeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = auth()->id();

        DB::transaction(function () use ($data) {
            if (! empty($data['is_aktif'])) {
                PsbPeriode::where('is_aktif', true)->update(['is_aktif' => false]);
            }

            PsbPeriode::create($data);
        });

        return redirect()
            ->route('admin.psb.index', ['tab' => 'periode'])
            ->with('success', 'Periode PSB berhasil ditambahkan.');
    }

    /**
     * Perbarui data periode pendaftaran PSB.
     */
    public function updatePeriode(PsbPeriodeRequest $request, PsbPeriode $psbPeriode): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($psbPeriode, $data) {
            if (! empty($data['is_aktif'])) {
                PsbPeriode::where('id', '!=', $psbPeriode->id)
                    ->where('is_aktif', true)
                    ->update(['is_aktif' => false]);
            }

            $psbPeriode->update($data);
        });

        return redirect()
            ->route('admin.psb.index', ['tab' => 'periode'])
            ->with('success', 'Periode PSB berhasil diperbarui.');
    }

    /**
     * Aktifkan atau nonaktifkan periode PSB (hanya 1 periode utama aktif sekaligus).
     */
    public function togglePeriode(PsbPeriode $psbPeriode): RedirectResponse
    {
        $aktifBaru = DB::transaction(function () use ($psbPeriode) {
            $willActivate = ! $psbPeriode->is_aktif;

            if ($willActivate) {
                PsbPeriode::where('id', '!=', $psbPeriode->id)
                    ->where('is_aktif', true)
                    ->update(['is_aktif' => false]);
            }

            $psbPeriode->update(['is_aktif' => $willActivate]);

            return $willActivate;
        });

        $pesan = $aktifBaru
            ? "Periode \"{$psbPeriode->nama_periode}\" berhasil diaktifkan."
            : "Periode \"{$psbPeriode->nama_periode}\" berhasil dinonaktifkan.";

        return redirect()
            ->route('admin.psb.index', ['tab' => 'periode'])
            ->with('success', $pesan);
    }

    /**
     * Hapus periode PSB bila belum memiliki data pendaftar.
     */
    public function destroyPeriode(PsbPeriode $psbPeriode): RedirectResponse
    {
        $jumlahPendaftar = $psbPeriode->pendaftarans()->withTrashed()->count();
        if ($jumlahPendaftar > 0) {
            return redirect()
                ->route('admin.psb.index', ['tab' => 'periode'])
                ->with('error', "Periode PSB tidak dapat dihapus karena masih memiliki {$jumlahPendaftar} data pendaftar (termasuk riwayat terhapus).");
        }

        $nama = $psbPeriode->nama_periode;
        $psbPeriode->delete();

        return redirect()
            ->route('admin.psb.index', ['tab' => 'periode'])
            ->with('success', "Periode \"{$nama}\" berhasil dihapus.");
    }

    /**
     * Verifikasi pendaftar PSB (terima atau tolak).
     */
    public function verifikasi(Request $request, PsbPendaftaran $psbPendaftaran): RedirectResponse
    {
        $validated = $request->validate([
            'aksi' => ['required', 'string', 'in:terima,tolak'],
            'catatan_verifikasi' => ['required_if:aksi,tolak', 'nullable', 'string', 'max:500'],
        ], [
            'aksi.required' => 'Aksi verifikasi wajib dipilih.',
            'aksi.in' => 'Aksi verifikasi tidak valid.',
            'catatan_verifikasi.required_if' => 'Catatan alasan penolakan wajib diisi saat menolak pendaftaran.',
            'catatan_verifikasi.max' => 'Catatan verifikasi maksimal 500 karakter.',
        ]);

        $statusBaru = $validated['aksi'] === 'terima'
            ? PsbPendaftaran::STATUS_DITERIMA
            : PsbPendaftaran::STATUS_DITOLAK;

        $hasil = DB::transaction(function () use ($psbPendaftaran, $statusBaru, $validated) {
            $locked = PsbPendaftaran::whereKey($psbPendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PsbPendaftaran::STATUS_MENUNGGU) {
                return null;
            }

            $locked->status = $statusBaru;
            $locked->catatan_verifikasi = filled($validated['catatan_verifikasi'] ?? null)
                ? trim((string) $validated['catatan_verifikasi'])
                : null;
            $locked->diverifikasi_oleh = auth()->id();
            $locked->diverifikasi_at = now();
            $locked->save();

            return $locked;
        });

        if (! $hasil) {
            return redirect()
                ->route('admin.psb.index', ['tab' => 'verifikasi'])
                ->with('error', 'Pendaftaran ini sudah diverifikasi sebelumnya.');
        }

        Cache::forget('sidebar_badges_counts');

        $label = $validated['aksi'] === 'terima' ? 'diterima' : 'ditolak';

        return redirect()
            ->route('admin.psb.index', ['tab' => 'verifikasi'])
            ->with('success', "Pendaftaran {$hasil->nama_lengkap} ({$hasil->kode_pendaftaran}) berhasil {$label}.");
    }

    /**
     * Soft delete data pendaftaran PSB.
     */
    public function destroyPendaftaran(Request $request, PsbPendaftaran $psbPendaftaran): RedirectResponse|JsonResponse
    {
        $nama = $psbPendaftaran->nama_lengkap;
        $psbPendaftaran->delete();

        Cache::forget('sidebar_badges_counts');

        $message = "Data pendaftaran {$nama} berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        $tab = $request->input('tab');
        if (in_array($tab, ['periode', 'verifikasi', 'calon_santri'], true)) {
            return redirect()
                ->route('admin.psb.index', ['tab' => $tab])
                ->with('success', $message);
        }

        return redirect()
            ->back(fallback: route('admin.psb.index', ['tab' => 'verifikasi']))
            ->with('success', $message);
    }

    /**
     * Sajikan dokumen persyaratan pendaftar dari penyimpanan private disk 'local'.
     */
    public function dokumen(Request $request, PsbPendaftaran $psbPendaftaran, string $jenis): BinaryFileResponse
    {
        $kolom = match ($jenis) {
            'nik_kk' => 'file_nik_kk',
            'akta_kelahiran' => 'file_akta_kelahiran',
            'identitas_ortu' => 'file_identitas_ortu',
            default => null,
        };

        if (! $kolom) {
            abort(404, 'Jenis dokumen tidak dikenali.');
        }

        $normalizedPath = str_replace('\\', '/', (string) $psbPendaftaran->{$kolom});

        if (
            $normalizedPath === ''
            || ! str_starts_with($normalizedPath, 'psb/')
            || str_contains($normalizedPath, '..')
            || str_contains($normalizedPath, "\0")
        ) {
            abort(404, 'Lokasi berkas dokumen tidak valid.');
        }

        if (! Storage::disk('local')->exists($normalizedPath)) {
            abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan.');
        }

        $fullPath = Storage::disk('local')->path($normalizedPath);
        $baseDir = Storage::disk('local')->path('psb');
        $realFullPath = realpath($fullPath);
        $realBaseDir = realpath($baseDir);

        if ($realFullPath === false || $realBaseDir === false || ! str_starts_with($realFullPath, $realBaseDir . DIRECTORY_SEPARATOR)) {
            abort(404, 'Akses berkas dokumen ditolak.');
        }

        $ext = strtolower((string) pathinfo($normalizedPath, PATHINFO_EXTENSION));
        $mimeType = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            default => null,
        };

        if (! $mimeType) {
            abort(403, 'Tipe berkas dokumen tidak diizinkan.');
        }

        $downloadName = Str::slug("{$psbPendaftaran->kode_pendaftaran}-{$jenis}-{$psbPendaftaran->nama_lengkap}") . '.' . $ext;
        $forceDownload = $request->boolean('download');
        $disposition = $forceDownload ? 'attachment' : 'inline';
        $csp = ($mimeType === 'application/pdf' && ! $forceDownload)
            ? "default-src 'none'; object-src 'self'; frame-ancestors 'self'"
            : "default-src 'none'; sandbox";

        return response()->file($realFullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$disposition}; filename=\"{$downloadName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Security-Policy' => $csp,
        ]);
    }

    /**
     * Cetak daftar calon santri PSB ke format PDF sesuai filter Tab Calon Santri.
     */
    public function cetakCalonSantri(Request $request): Response
    {
        $statusCalon = $this->resolveStatusCalonFilter($request->input('status'));
        $calonSantris = $this->buildCalonSantriQuery($request, $statusCalon)
            ->orderBy('nama_lengkap')
            ->get();

        $pengaturans = Pengaturan::getAllKeyValues();
        $periode = $request->filled('psb_periode_id')
            ? PsbPeriode::find($request->input('psb_periode_id'))
            : null;
        $jenjangFilter = trim((string) $request->input('jenjang', ''));
        $jenisKelaminFilter = trim((string) $request->input('jenis_kelamin', ''));
        $kopGambar = $this->resolveKopGambarDataUri($pengaturans);

        $viewData = [
            'calonSantris' => $calonSantris,
            'pengaturans' => $pengaturans,
            'periode' => $periode,
            'statusCalon' => $statusCalon,
            'jenjangFilter' => $jenjangFilter,
            'jenisKelaminFilter' => $jenisKelaminFilter,
            'kopGambar' => $kopGambar,
            'isHtmlPrint' => false,
        ];

        $headersNoCache = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ];

        try {
            if (class_exists(\DOMImplementation::class)) {
                $pdf = Pdf::loadView('psb.pdf-calon-santri', $viewData)
                    ->setPaper('a4', 'landscape');

                $filename = 'daftar-calon-santri-psb-' . date('Ymd-His') . '.pdf';

                return response($pdf->output(), 200, array_merge([
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => "inline; filename=\"{$filename}\"",
                ], $headersNoCache));
            }

            $viewData['isHtmlPrint'] = true;

            return response()->view('psb.pdf-calon-santri', $viewData, 200, $headersNoCache);
        } catch (\Throwable $e) {
            Log::warning('Fallback cetak web Calon Santri PSB: ' . $e->getMessage());

            $viewData['isHtmlPrint'] = true;

            return response()->view('psb.pdf-calon-santri', $viewData, 200, $headersNoCache);
        }
    }

    /**
     * Konversi gambar kop dari pengaturan ke Data URI base64 secara aman untuk DomPDF.
     */
    protected function resolveKopGambarDataUri(array $pengaturans): ?string
    {
        if (($pengaturans['kop_tipe'] ?? 'teks') !== 'gambar' || empty($pengaturans['kop_gambar'])) {
            return null;
        }

        $rel = ltrim(str_replace('\\', '/', trim((string) $pengaturans['kop_gambar'])), '/');
        if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0")) {
            return null;
        }

        $candidates = [
            storage_path('app/public/' . $rel),
            public_path('storage/' . $rel),
        ];

        $fullPath = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                $fullPath = $candidate;
                break;
            }
        }

        if ($fullPath === null) {
            return null;
        }

        $size = @filesize($fullPath);
        if ($size === false || $size <= 0 || $size > 5 * 1024 * 1024) {
            return null;
        }

        $ext = strtolower((string) pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => extension_loaded('gd') ? 'image/png' : null,
            'webp' => (extension_loaded('gd') && function_exists('imagecreatefromwebp')) ? 'image/webp' : null,
            default => null,
        };

        if ($mime === null) {
            return null;
        }

        $contents = @file_get_contents($fullPath);
        if ($contents === false || $contents === '') {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }

    /**
     * Tentukan filter status valid untuk tab Calon Santri.
     */
    protected function resolveStatusCalonFilter(mixed $status): string
    {
        if ($status === 'semua') {
            return 'semua';
        }

        if (in_array($status, [
            PsbPendaftaran::STATUS_DITERIMA,
            PsbPendaftaran::STATUS_DITOLAK,
            PsbPendaftaran::STATUS_MENUNGGU,
        ], true)) {
            return (string) $status;
        }

        return PsbPendaftaran::STATUS_DITERIMA;
    }

    /**
     * Bangun query daftar calon santri sesuai filter tab & cetak PDF.
     */
    protected function buildCalonSantriQuery(Request $request, string $statusCalon, bool $applyFilters = true): Builder
    {
        $query = PsbPendaftaran::with(['periode', 'verifikator']);

        if ($statusCalon === 'semua') {
            $query->whereIn('status', [
                PsbPendaftaran::STATUS_DITERIMA,
                PsbPendaftaran::STATUS_DITOLAK,
            ]);
        } else {
            $query->where('status', $statusCalon);
        }

        if ($applyFilters) {
            if ($request->filled('jenis_kelamin')) {
                $query->where('jenis_kelamin', $request->input('jenis_kelamin'));
            }

            $this->terapkanFilterUmum($query, $request);
        }

        return $query;
    }

    /**
     * Terapkan filter pencarian q, jenjang, dan psb_periode_id.
     */
    protected function terapkanFilterUmum(Builder $query, Request $request): void
    {
        if ($request->filled('jenjang')) {
            $query->where('jenjang', $request->input('jenjang'));
        }

        if ($request->filled('psb_periode_id')) {
            $query->where('psb_periode_id', $request->input('psb_periode_id'));
        }

        if ($request->filled('q')) {
            $q = addcslashes(trim((string) $request->input('q')), '%_\\');
            $query->where(function (Builder $sub) use ($q) {
                $sub->where('kode_pendaftaran', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "%{$q}%")
                    ->orWhere('nama_ayah', 'like', "%{$q}%")
                    ->orWhere('nama_ibu', 'like', "%{$q}%")
                    ->orWhere('no_hp_ortu', 'like', "%{$q}%");
            });
        }
    }
}
