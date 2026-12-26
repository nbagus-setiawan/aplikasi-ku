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

        $canReview = $user->canReviewLaporanBulanan();
        $canReviewUks = $user->hasRole(User::ROLE_KETUA_3, User::ROLE_ADMIN_SUPER);

        if ($scope === 'semua' && ! $canReview) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Hanya Admin Super atau Ketua Umum yang berhak meninjau laporan seluruh pengguna.',
            ], 403);
        }

        if ($scope === 'uks' && ! $canReviewUks) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Hanya Ketua 3 atau Admin Super yang berhak meninjau laporan kegiatan UKS.',
            ], 403);
        }

        $query = LaporanBulanan::with(['user:id,name,role,jabatan_tampil', 'peninjau:id,name'])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderByDesc('updated_at');

        if ($scope === 'uks') {
            $query->where('role_saat_kirim', User::ROLE_PETUGAS_UKS);
        } elseif ($scope !== 'semua') {
            $query->where('user_id', $user->id);
        } else {
            $query->where('role_saat_kirim', '!=', User::ROLE_PETUGAS_UKS);
            if ($role = $request->input('role')) {
                $query->where('role_saat_kirim', $role);
            }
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
                'semua_menunggu' => $canReview
                    ? LaporanBulanan::where('status', 'terkirim')
                        ->where('role_saat_kirim', '!=', User::ROLE_PETUGAS_UKS)
                        ->count()
                    : 0,
                'semua_disetujui' => $canReview
                    ? LaporanBulanan::where('status', 'disetujui')
                        ->where('role_saat_kirim', '!=', User::ROLE_PETUGAS_UKS)
                        ->count()
                    : 0,
            ],
        ]);
    }

    public function store(Request $request, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'bidang' => ['nullable', 'string', 'max:100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'judul' => ['required', 'string', 'max:255'],
            'ringkasan_kegiatan' => ['required', 'string'],
            'kendala' => ['required', 'string'],
            'rencana_bulan_depan' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,terkirim'],
            'lampiran' => ['nullable', 'file', 'extensions:pdf,doc,docx,jpg,jpeg,png,webp', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'bulan.required' => 'Bulan laporan wajib dipilih.',
            'tahun.required' => 'Tahun laporan wajib diisi.',
            'judul.required' => 'Judul laporan bulanan wajib diisi.',
            'ringkasan_kegiatan.required' => 'Ringkasan kegiatan wajib diisi.',
            'kendala.required' => 'Kendala atau evaluasi wajib diisi.',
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
            'bidang' => isset($validated['bidang']) && trim($validated['bidang']) !== '' ? trim($validated['bidang']) : null,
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

        $isPetugasUks = $user->resolvedRole() === User::ROLE_PETUGAS_UKS;

        return response()->json([
            'success' => true,
            'message' => $status === 'terkirim'
                ? ($isPetugasUks
                    ? 'Laporan kegiatan UKS berhasil dikirim ke Ketua 3.'
                    : 'Laporan bulanan berhasil dikirim ke Admin Super.')
                : 'Draf laporan bulanan berhasil disimpan.',
            'laporan' => $this->formatLaporan($laporan),
        ], 201);
    }

    public function show(Request $request, LaporanBulanan $laporanBulanan): JsonResponse
    {
        $user = $request->user();
        $canKetua3ViewUks = $user->hasRole(User::ROLE_KETUA_3) && $laporanBulanan->role_saat_kirim === User::ROLE_PETUGAS_UKS;
        if ($laporanBulanan->user_id !== $user->id && ! $user->canReviewLaporanBulanan() && ! $canKetua3ViewUks) {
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
            'bidang' => ['nullable', 'string', 'max:100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'judul' => ['required', 'string', 'max:255'],
            'ringkasan_kegiatan' => ['required', 'string'],
            'kendala' => ['required', 'string'],
            'rencana_bulan_depan' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,terkirim'],
            'lampiran' => ['nullable', 'file', 'extensions:pdf,doc,docx,jpg,jpeg,png,webp', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'kendala.required' => 'Kendala atau evaluasi wajib diisi.',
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
            'bidang' => array_key_exists('bidang', $validated)
                ? (trim((string) $validated['bidang']) !== '' ? trim((string) $validated['bidang']) : null)
                : $laporanBulanan->bidang,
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
            'message' => $user->resolvedRole() === User::ROLE_PETUGAS_UKS
                ? 'Laporan kegiatan UKS berhasil dikirim ke Ketua 3.'
                : 'Laporan bulanan berhasil dikirim ke Admin Super.',
            'laporan' => $this->formatLaporan($laporanBulanan),
        ]);
    }

    public function tinjau(Request $request, LaporanBulanan $laporanBulanan, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdminSuper() && $laporanBulanan->user_id === $user->id) {
            return response()->json([
                'message' => 'Anda tidak dapat meninjau laporan milik sendiri.',
            ], 403);
        }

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

    /**
     * Ketua 3 meninjau laporan kegiatan UKS & langsung meneruskannya ke Ketua Umum/Sekretaris tanpa buat ulang.
     */
    public function teruskanUks(Request $request, LaporanBulanan $laporanBulanan, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();
        if ($laporanBulanan->role_saat_kirim !== User::ROLE_PETUGAS_UKS) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya laporan kegiatan dari Petugas UKS yang dapat diteruskan melalui jalur ini.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,revisi'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        $laporanBulanan->update([
            'status' => $validated['status'],
            'catatan_admin' => $validated['catatan_admin'] ?? null,
            'ditinjau_at' => Carbon::now(),
            'peninjau_id' => $user->id,
        ]);

        $forwarded = null;
        if ($validated['status'] === 'disetujui') {
            $forwarded = LaporanBulanan::where('asal_laporan_id', $laporanBulanan->id)->first();
            if (! $forwarded) {
                $forwarded = LaporanBulanan::create([
                    'user_id' => $user->id,
                    'role_saat_kirim' => $user->resolvedRole(),
                    'bidang' => 'Sie. Kesehatan',
                    'bulan' => $laporanBulanan->bulan,
                    'tahun' => $laporanBulanan->tahun,
                    'judul' => $laporanBulanan->judul,
                    'ringkasan_kegiatan' => $laporanBulanan->ringkasan_kegiatan,
                    'kendala' => $laporanBulanan->kendala,
                    'rencana_bulan_depan' => $laporanBulanan->rencana_bulan_depan,
                    'lampiran' => $laporanBulanan->lampiran,
                    'status' => 'terkirim',
                    'dikirim_at' => Carbon::now(),
                    'asal_laporan_id' => $laporanBulanan->id,
                    'diteruskan_oleh' => $user->id,
                    'diteruskan_at' => Carbon::now(),
                ]);
            }
            $this->notifyAdminsNewReport($forwarded, $user, $push);
        }

        $laporanBulanan->load(['user:id,name,role,jabatan_tampil', 'peninjau:id,name']);

        return response()->json([
            'success' => true,
            'message' => $validated['status'] === 'disetujui'
                ? 'Laporan kegiatan UKS disetujui dan langsung diteruskan ke Ketua Umum / Sekretaris.'
                : 'Laporan kegiatan UKS dikembalikan ke Petugas UKS untuk revisi.',
            'laporan' => $this->formatLaporan($laporanBulanan),
            'forwarded_laporan' => $forwarded ? $this->formatLaporan($forwarded->load(['user:id,name,role,jabatan_tampil', 'peninjau:id,name'])) : null,
        ]);
    }

    public function unduhLampiran(Request $request, LaporanBulanan $laporanBulanan): Response
    {
        $user = $request->user();
        if ($laporanBulanan->user_id !== $user->id && ! $user->canReviewLaporanBulanan()) {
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
        if ($laporanBulanan->user_id !== $user->id && ! $user->canReviewLaporanBulanan()) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Anda tidak berhak menghapus laporan ini.',
            ], 403);
        }

        if ($laporanBulanan->status === 'disetujui' && ! $user->canReviewLaporanBulanan()) {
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
        $targetRole = $laporan->role_saat_kirim === User::ROLE_PETUGAS_UKS
            ? User::ROLE_KETUA_3
            : User::ROLE_ADMIN_SUPER;

        $recipients = User::where('role', $targetRole)->where('is_active', true)->get();
        foreach ($recipients as $recipient) {
            if ($recipient->id === $sender->id) {
                continue;
            }
            $push->notifyUser(
                $recipient,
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
            'bidang' => $l->bidang,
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

    private function resolvePreviewUrls(LaporanBulanan $l): array
    {
        return app(\App\Services\DocxSuratParserService::class)->renderDocumentPreviewUrls(
            $l->lampiran,
            'laporan-bulanan-preview/' . $l->id
        );
    }

    private function deletePreviewCache(int $laporanId): void
    {
        app(\App\Services\DocxSuratParserService::class)->deletePreviewDirectory(
            'laporan-bulanan-preview/' . $laporanId
        );
    }
}
