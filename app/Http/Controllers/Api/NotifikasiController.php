<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotifikasiController extends Controller
{
    /**
     * Ambil daftar notifikasi dengan pagination dan jumlah belum dibaca.
     */
    public function index(Request $request): JsonResponse
    {
        if (! $request->user()?->isAdminSuper()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
                'notifikasis' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'total' => 0,
                ],
            ]);
        }

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 50);
        $status = (string) $request->query('status', '');

        $unreadCount = Notifikasi::belumDibaca()->count();

        $query = Notifikasi::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($status === 'belum_dibaca') {
            $query->where('is_dibaca', false);
        } elseif ($status === 'dibaca') {
            $query->where('is_dibaca', true);
        }

        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Notifikasi $notif) => [
            'id' => $notif->id,
            'judul' => $notif->judul,
            'pesan' => $notif->pesan,
            'pesan_singkat' => Str::limit($notif->pesan, 80),
            'tipe' => $notif->tipe,
            'link' => $notif->link,
            'data_tambahan' => $notif->data_tambahan,
            'is_dibaca' => $notif->is_dibaca,
            'waktu' => $notif->created_at?->diffForHumans() ?? '-',
            'waktu_lengkap' => $notif->created_at ? $notif->created_at->format('d-m-Y H:i') . ' WIB' : '-',
        ])->values();

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
            'notifikasis' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(Request $request, Notifikasi $notifikasi): JsonResponse
    {
        if ($denied = $this->denyIfNotAdminSuper($request)) {
            return $denied;
        }

        if (! $notifikasi->is_dibaca) {
            $notifikasi->tandaiDibaca();
        }

        return response()->json([
            'success' => true,
            'unread_count' => Notifikasi::belumDibaca()->count(),
            'message' => 'Notifikasi ditandai sudah dibaca.',
        ]);
    }

    /**
     * Tandai seluruh notifikasi sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        if ($denied = $this->denyIfNotAdminSuper($request)) {
            return $denied;
        }

        Notifikasi::belumDibaca()->update([
            'is_dibaca' => true,
            'dibaca_pada' => now(),
        ]);

        return response()->json([
            'success' => true,
            'unread_count' => 0,
            'message' => 'Semua notifikasi telah ditandai sebagai dibaca.',
        ]);
    }

    /**
     * Hapus satu notifikasi.
     */
    public function destroy(Request $request, Notifikasi $notifikasi): JsonResponse
    {
        if ($denied = $this->denyIfNotAdminSuper($request)) {
            return $denied;
        }

        $notifikasi->delete();

        return response()->json([
            'success' => true,
            'unread_count' => Notifikasi::belumDibaca()->count(),
            'message' => 'Notifikasi berhasil dihapus.',
        ]);
    }

    /**
     * Hapus banyak notifikasi sekaligus.
     */
    public function destroyBatch(Request $request): JsonResponse
    {
        if ($denied = $this->denyIfNotAdminSuper($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:notifikasis,id'],
        ], [
            'ids.required' => 'Pilih minimal satu notifikasi untuk dihapus.',
        ]);

        Notifikasi::whereIn('id', $validated['ids'])->delete();

        return response()->json([
            'success' => true,
            'unread_count' => Notifikasi::belumDibaca()->count(),
            'message' => count($validated['ids']) . ' notifikasi berhasil dihapus.',
        ]);
    }

    /**
     * Bersihkan seluruh notifikasi.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        if ($denied = $this->denyIfNotAdminSuper($request)) {
            return $denied;
        }

        Notifikasi::query()->delete();

        return response()->json([
            'success' => true,
            'unread_count' => 0,
            'message' => 'Semua notifikasi berhasil dibersihkan.',
        ]);
    }

    private function denyIfNotAdminSuper(Request $request): ?JsonResponse
    {
        if (! $request->user()?->isAdminSuper()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin mengelola notifikasi ini.',
            ], 403);
        }

        return null;
    }
}
