<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LaporanBulanan;
use App\Models\User;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LaporanBulananController extends Controller
{
    private const BULAN_INDO = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $scope = $request->input('scope', 'saya');
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        if ($scope === 'semua' && ! $user->isAdminSuper()) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Hanya Admin Super (Sekretaris) yang berhak meninjau laporan seluruh pengguna.',
            ], 403);
        }

        $query = LaporanBulanan::with(['user:id,name,role,jabatan_tampil', 'peninjau:id,name'])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderByDesc('updated_at');

        if ($scope !== 'semua') {
            $query->where('user_id', $user->id);
        } elseif ($role = $request->input('role')) {
            $query->where('role_saat_kirim', $role);
        }

        if ($bulan = $request->integer('bulan')) {
            $query->where('bulan', $bulan);
        }
        if ($tahun = $request->integer('tahun')) {
            $query->where('tahun', $tahun);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'scope' => $scope,
            'laporans' => collect($paginator->items())->map(
                fn (LaporanBulanan $l) => $this->formatLaporan($l)
            )->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'statistik' => [
                'saya_total' => LaporanBulanan::where('user_id', $user->id)->count(),
                'semua_menunggu' => $user->isAdminSuper()
                    ? LaporanBulanan::where('status', 'terkirim')->count()
                    : 0,
                'semua_disetujui' => $user->isAdminSuper()
                    ? LaporanBulanan::where('status', 'disetujui')->count()
                    : 0,
            ],
        ]);
    }

    public function store(Request $request, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'judul' => ['required', 'string', 'max:255'],
            'ringkasan_kegiatan' => ['required', 'string'],
            'kendala' => ['nullable', 'string'],
            'rencana_bulan_depan' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,terkirim'],
            'lampiran' => ['nullable', 'file', 'extensions:pdf,doc,docx,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'bulan.required' => 'Bulan laporan wajib dipilih.',
            'tahun.required' => 'Tahun laporan wajib diisi.',
            'judul.required' => 'Judul laporan bulanan wajib diisi.',
            'ringkasan_kegiatan.required' => 'Ringkasan kegiatan wajib diisi.',
            'lampiran.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $lampiranPath = null;
        if ($request->hasFile('lampiran') && $request->file('lampiran')->isValid()) {
            Storage::disk('public')->makeDirectory('laporan-bulanan');
            $ext = strtolower($request->file('lampiran')->getClientOriginalExtension()) ?: 'pdf';
            $lampiranPath = $request->file('lampiran')->storeAs('laporan-bulanan', Str::random(36) . '.' . $ext, 'public');
        }

        $status = $validated['status'] ?? 'draft';

        $laporan = LaporanBulanan::create([
            'user_id' => $user->id,
            'role_saat_kirim' => $user->resolvedRole(),
            'bulan' => (int) $validated['bulan'],
            'tahun' => (int) $validated['tahun'],
            'judul' => trim($validated['judul']),
            'ringkasan_kegiatan' => trim($validated['ringkasan_kegiatan']),
            'kendala' => $validated['kendala'] ?? null,
            'rencana_bulan_depan' => $validated['rencana_bulan_depan'] ?? null,
            'lampiran' => $lampiranPath,
            'status' => $status,
            'dikirim_at' => $status === 'terkirim' ? Carbon::now() : null,
        ]);

        if ($status === 'terkirim') {
            $this->notifyAdminsNewReport($laporan, $user, $push);
        }

        $laporan->load(['user:id,name,role,jabatan_tampil', 'peninjau:id,name']);

        return response()->json([
            'success' => true,
            'message' => $status === 'terkirim'
                ? 'Laporan bulanan berhasil dikirim ke Admin Super.'
                : 'Draf laporan bulanan berhasil disimpan.',
            'laporan' => $this->formatLaporan($laporan),
        ], 201);
    }

    public function show(Request $request, LaporanBulanan $laporanBulanan): JsonResponse
    {
        $user = $request->user();
        if ($laporanBulanan->user_id !== $user->id && ! $user->isAdminSuper()) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Anda tidak berhak melihat laporan bulanan pengguna lain.',
            ], 403);
        }

        $laporanBulanan->load(['user:id,name,role,jabatan_tampil', 'peninjau:id,name']);

        return response()->json([
            'success' => true,
            'laporan' => $this->formatLaporan($laporanBulanan),
        ]);
    }

    public function update(Request $request, LaporanBulanan $laporanBulanan, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();
        if ($laporanBulanan->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Hanya pembuat laporan yang dapat mengubah isi laporan ini.',
            ], 403);
        }

        if ($laporanBulanan->status === 'disetujui') {
            return response()->json([
                'success' => false,
                'message' => 'Laporan yang sudah disetujui tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'judul' => ['required', 'string', 'max:255'],
            'ringkasan_kegiatan' => ['required', 'string'],
            'kendala' => ['nullable', 'string'],
            'rencana_bulan_depan' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,terkirim'],
            'lampiran' => ['nullable', 'file', 'extensions:pdf,doc,docx,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'lampiran.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $lampiranPath = $laporanBulanan->lampiran;
        if ($request->hasFile('lampiran') && $request->file('lampiran')->isValid()) {
            if ($lampiranPath && Storage::disk('public')->exists($lampiranPath)) {
                Storage::disk('public')->delete($lampiranPath);
            }
            $this->deletePreviewCache($laporanBulanan->id);
            Storage::disk('public')->makeDirectory('laporan-bulanan');
            $ext = strtolower($request->file('lampiran')->getClientOriginalExtension()) ?: 'pdf';
            $lampiranPath = $request->file('lampiran')->storeAs('laporan-bulanan', Str::random(36) . '.' . $ext, 'public');
        }

        $nextStatus = $validated['status'] ?? $laporanBulanan->status;
        if ($nextStatus === 'revisi') {
            $nextStatus = 'draft';
        }

        $laporanBulanan->update([
            'bulan' => (int) $validated['bulan'],
            'tahun' => (int) $validated['tahun'],
            'judul' => trim($validated['judul']),
            'ringkasan_kegiatan' => trim($validated['ringkasan_kegiatan']),
            'kendala' => $validated['kendala'] ?? null,
            'rencana_bulan_depan' => $validated['rencana_bulan_depan'] ?? null,
            'lampiran' => $lampiranPath,
            'status' => $nextStatus,
            'dikirim_at' => $nextStatus === 'terkirim' ? Carbon::now() : $laporanBulanan->dikirim_at,
        ]);

        if ($nextStatus === 'terkirim') {
            $this->notifyAdminsNewReport($laporanBulanan, $user, $push);
        }

        $laporanBulanan->load(['user:id,name,role,jabatan_tampil', 'peninjau:id,name']);

        return response()->json([
            'success' => true,
            'message' => $nextStatus === 'terkirim'
                ? 'Laporan bulanan berhasil diperbarui dan dikirim.'
                : 'Laporan bulanan berhasil diperbarui.',
            'laporan' => $this->formatLaporan($laporanBulanan),
        ]);
    }

    public function kirim(Request $request, LaporanBulanan $laporanBulanan, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();
        if ($laporanBulanan->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Hanya pembuat laporan yang dapat mengirim laporan ini.',
            ], 403);
        }

        if ($laporanBulanan->status === 'disetujui') {
            return response()->json([
                'success' => false,
                'message' => 'Laporan sudah disetujui sebelumnya.',
            ], 422);
        }

        $laporanBulanan->update([
            'status' => 'terkirim',
            'dikirim_at' => Carbon::now(),
        ]);

        $this->notifyAdminsNewReport($laporanBulanan, $user, $push);
        $laporanBulanan->load(['user:id,name,role,jabatan_tampil', 'peninjau:id,name']);

        return response()->json([
            'success' => true,
            'message' => 'Laporan bulanan berhasil dikirim ke Admin Super.',
            'laporan' => $this->formatLaporan($laporanBulanan),
        ]);
    }

    public function tinjau(Request $request, LaporanBulanan $laporanBulanan, PushNotificationService $push): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,revisi'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.required' => 'Keputusan peninjauan wajib dipilih.',
        ]);

        $laporanBulanan->update([
            'status' => $validated['status'],
            'catatan_admin' => $validated['catatan_admin'] ?? null,
            'ditinjau_at' => Carbon::now(),
            'peninjau_id' => $request->user()->id,
        ]);

        if ($laporanBulanan->user) {
            $statusLabel = $validated['status'] === 'disetujui' ? 'Disetujui' : 'Perlu Revisi';
            $push->notifyUser(
                $laporanBulanan->user,
                "Laporan Bulanan {$statusLabel}",
                "{$laporanBulanan->judul}: {$statusLabel}" . (! empty($validated['catatan_admin']) ? " — {$validated['catatan_admin']}" : ''),
                'laporan_bulanan',
                '/laporan-bulanan',
                ['laporan_id' => $laporanBulanan->id]
            );
        }

        $laporanBulanan->load(['user:id,name,role,jabatan_tampil', 'peninjau:id,name']);

        return response()->json([
            'success' => true,
            'message' => 'Status laporan bulanan berhasil diperbarui.',
            'laporan' => $this->formatLaporan($laporanBulanan),
        ]);
    }

    public function unduhLampiran(Request $request, LaporanBulanan $laporanBulanan): Response
    {
        $user = $request->user();
        if ($laporanBulanan->user_id !== $user->id && ! $user->isAdminSuper()) {
            abort(403, 'Anda tidak berhak mengunduh lampiran laporan ini.');
        }

        if (! $laporanBulanan->lampiran || ! Storage::disk('public')->exists($laporanBulanan->lampiran)) {
            abort(404, 'Berkas lampiran tidak ditemukan.');
        }

        $path = Storage::disk('public')->path($laporanBulanan->lampiran);
        $ext = pathinfo($laporanBulanan->lampiran, PATHINFO_EXTENSION);

        return response()->download($path, Str::slug($laporanBulanan->judul) . '.' . $ext);
    }

    public function destroy(Request $request, LaporanBulanan $laporanBulanan): JsonResponse
    {
        $user = $request->user();
        if ($laporanBulanan->user_id !== $user->id && ! $user->isAdminSuper()) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Anda tidak berhak menghapus laporan ini.',
            ], 403);
        }

        if ($laporanBulanan->status === 'disetujui' && ! $user->isAdminSuper()) {
            return response()->json([
                'success' => false,
                'message' => 'Laporan yang telah disetujui tidak dapat dihapus.',
            ], 422);
        }

        $this->deletePreviewCache($laporanBulanan->id);
        $laporanBulanan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Laporan bulanan berhasil dihapus.',
        ]);
    }

    private function notifyAdminsNewReport(LaporanBulanan $laporan, User $sender, PushNotificationService $push): void
    {
        $admins = User::where('role', User::ROLE_ADMIN_SUPER)->where('is_active', true)->get();
        foreach ($admins as $admin) {
            if ($admin->id === $sender->id) {
                continue;
            }
            $push->notifyUser(
                $admin,
                'Laporan Bulanan Baru Masuk',
                "{$sender->name} ({$sender->roleLabel()}) mengirim laporan: {$laporan->judul}",
                'laporan_bulanan',
                '/laporan-bulanan',
                ['laporan_id' => $laporan->id]
            );
        }
    }

    private function formatLaporan(LaporanBulanan $l): array
    {
        $namaBulan = self::BULAN_INDO[$l->bulan] ?? (string) $l->bulan;
        $ext = $l->lampiran ? strtolower(pathinfo($l->lampiran, PATHINFO_EXTENSION)) : null;

        return [
            'id' => $l->id,
            'user_id' => $l->user_id,
            'pelapor_nama' => $l->user?->name ?? '-',
            'pelapor_role' => $l->role_saat_kirim,
            'pelapor_role_label' => User::ROLES[$l->role_saat_kirim] ?? $l->role_saat_kirim,
            'bulan' => $l->bulan,
            'tahun' => $l->tahun,
            'periode_label' => "{$namaBulan} {$l->tahun}",
            'judul' => $l->judul,
            'ringkasan_kegiatan' => $l->ringkasan_kegiatan,
            'kendala' => $l->kendala,
            'rencana_bulan_depan' => $l->rencana_bulan_depan,
            'has_lampiran' => ! empty($l->lampiran),
            'lampiran_nama' => $l->lampiran ? basename($l->lampiran) : null,
            'lampiran_ext' => $ext,
            'lampiran_url' => $l->lampiran ? asset('storage/' . $l->lampiran) : null,
            'lampiran_preview_urls' => $this->resolvePreviewUrls($l),
            'status' => $l->status,
            'catatan_admin' => $l->catatan_admin,
            'peninjau_nama' => $l->peninjau?->name,
            'dikirim_at_formatted' => $l->dikirim_at?->format('d-m-Y H:i'),
            'ditinjau_at_formatted' => $l->ditinjau_at?->format('d-m-Y H:i'),
        ];
    }

    /**
     * Hasilkan daftar URL gambar halaman lampiran (JPG/PNG langsung, PDF/Word dirender ke PNG)
     * agar peninjau dapat melihat isi lampiran langsung tanpa mengunduh file terlebih dahulu.
     *
     * @return array<int, string>
     */
    private function resolvePreviewUrls(LaporanBulanan $l): array
    {
        if (! $l->lampiran) {
            return [];
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($l->lampiran)) {
            return [];
        }

        $ext = strtolower(pathinfo($l->lampiran, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return [asset('storage/' . $l->lampiran)];
        }

        if (! in_array($ext, ['pdf', 'doc', 'docx'], true)) {
            return [];
        }

        $hash = substr(md5($l->lampiran), 0, 10);
        $cacheDir = 'laporan-bulanan-preview/' . $l->id;
        $existing = collect($disk->exists($cacheDir) ? $disk->files($cacheDir) : [])
            ->filter(fn (string $p) => str_starts_with(basename($p), $hash . '-p') && str_ends_with($p, '.png'))
            ->sort(SORT_NATURAL)
            ->values();

        if ($existing->isNotEmpty()) {
            return $existing->map(fn (string $p) => asset('storage/' . $p))->all();
        }

        if (! function_exists('exec') || app()->runningUnitTests()) {
            return [];
        }

        $tempDir = storage_path('app/temp/lb-prev-' . $l->id . '-' . Str::random(6));
        @mkdir($tempDir, 0775, true);

        try {
            $absSource = $disk->path($l->lampiran);
            $pdfPath = null;

            if ($ext === 'pdf') {
                $pdfPath = $tempDir . '/src.pdf';
                @copy($absSource, $pdfPath);
            } else {
                $loProfile = $tempDir . '/lo-profile';
                $inputDoc = $tempDir . '/src.' . $ext;
                @copy($absSource, $inputDoc);
                $cmd = sprintf(
                    'soffice %s --headless --convert-to pdf --outdir %s %s 2>&1',
                    escapeshellarg('-env:UserInstallation=file://' . $loProfile),
                    escapeshellarg($tempDir),
                    escapeshellarg($inputDoc)
                );
                @\exec($cmd);
                if (is_file($tempDir . '/src.pdf')) {
                    $pdfPath = $tempDir . '/src.pdf';
                }
            }

            if (! $pdfPath || ! is_file($pdfPath)) {
                return [];
            }

            $outPrefix = $tempDir . '/page';
            $ppmCmd = sprintf(
                'pdftoppm -png -r 130 -l 10 %s %s 2>&1',
                escapeshellarg($pdfPath),
                escapeshellarg($outPrefix)
            );
            @\exec($ppmCmd);

            $pages = glob($tempDir . '/page*.png') ?: [];
            natsort($pages);
            if (empty($pages)) {
                return [];
            }

            $disk->makeDirectory($cacheDir);
            $urls = [];
            $idx = 1;
            foreach ($pages as $pageFile) {
                $relPath = $cacheDir . '/' . $hash . '-p' . str_pad((string) $idx, 2, '0', STR_PAD_LEFT) . '.png';
                $disk->put($relPath, file_get_contents($pageFile));
                $urls[] = asset('storage/' . $relPath);
                $idx++;
            }

            return $urls;
        } catch (\Throwable) {
            return [];
        } finally {
            $this->cleanupTempDirectory($tempDir);
        }
    }

    private function deletePreviewCache(int $laporanId): void
    {
        $cacheDir = 'laporan-bulanan-preview/' . $laporanId;
        $disk = Storage::disk('public');
        if ($disk->exists($cacheDir)) {
            $disk->deleteDirectory($cacheDir);
        }
    }

    private function cleanupTempDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = @scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $dir . '/' . $item;
            if (is_dir($full)) {
                $this->cleanupTempDirectory($full);
            } else {
                @unlink($full);
            }
        }
        @rmdir($dir);
    }
}
