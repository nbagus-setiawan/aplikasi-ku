<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BantuanPesan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BantuanChatController extends Controller
{
    /**
     * Ambil riwayat chat "Butuh Bantuan" untuk akun yang sedang login (pengguna <-> Admin Super).
     */
    public function myMessages(Request $request): JsonResponse
    {
        $user = $request->user();

        BantuanPesan::where('user_id', $user->id)
            ->where('is_from_admin', true)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);

        $messages = BantuanPesan::with('sender:id,name,role')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (BantuanPesan $m) => $this->formatPesan($m))
            ->values();

        return response()->json([
            'success' => true,
            'messages' => $messages,
        ]);
    }

    /**
     * Kirim pesan bantuan ke Admin Super (+ push notification pop-up).
     */
    public function sendMyMessage(Request $request, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
        ], [
            'pesan.required' => 'Pesan bantuan tidak boleh kosong.',
        ]);

        $msg = BantuanPesan::create([
            'user_id' => $user->id,
            'sender_id' => $user->id,
            'pesan' => trim($validated['pesan']),
            'is_from_admin' => false,
            'is_read' => false,
        ]);

        $admins = User::where('role', User::ROLE_ADMIN_SUPER)->where('is_active', true)->get();
        foreach ($admins as $admin) {
            if ($admin->id === $user->id) {
                continue;
            }
            $push->notifyUser(
                $admin,
                "Pesan Bantuan: {$user->name}",
                mb_strimwidth($msg->pesan, 0, 110, '...'),
                'bantuan_chat',
                "/bantuan/{$user->id}",
                ['target_user_id' => $user->id, 'pesan_id' => $msg->id]
            );
        }

        $msg->load('sender:id,name,role');

        return response()->json([
            'success' => true,
            'message' => 'Pesan bantuan terkirim.',
            'data' => $this->formatPesan($msg),
        ], 201);
    }

    /**
     * Daftar percakapan bantuan dari seluruh pengguna (khusus Admin Super).
     */
    public function threads(Request $request): JsonResponse
    {
        $users = User::where('id', '!=', $request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'jabatan_tampil', 'foto', 'is_active']);

        $threads = $users->map(function (User $u) {
            $last = BantuanPesan::where('user_id', $u->id)->latest('id')->first();
            $unread = BantuanPesan::where('user_id', $u->id)
                ->where('is_from_admin', false)
                ->where('is_read', false)
                ->count();

            return [
                'user_id' => $u->id,
                'name' => $u->name,
                'role' => $u->resolvedRole(),
                'role_label' => $u->roleLabel(),
                'foto_url' => $u->foto ? asset('storage/' . $u->foto) : null,
                'unread_count' => $unread,
                'last_message' => $last?->pesan,
                'last_time_formatted' => $last?->created_at?->format('d-m-Y H:i'),
                'last_sort' => $last?->id ?? 0,
            ];
        })->sortByDesc('last_sort')->values();

        return response()->json([
            'success' => true,
            'threads' => $threads,
        ]);
    }

    /**
     * Ambil pesan bantuan dari pengguna tertentu (khusus Admin Super).
     */
    public function threadMessages(User $targetUser): JsonResponse
    {
        BantuanPesan::where('user_id', $targetUser->id)
            ->where('is_from_admin', false)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);

        $messages = BantuanPesan::with('sender:id,name,role')
            ->where('user_id', $targetUser->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (BantuanPesan $m) => $this->formatPesan($m))
            ->values();

        return response()->json([
            'success' => true,
            'target_user' => AuthController::formatUserData($targetUser),
            'messages' => $messages,
        ]);
    }

    /**
     * Admin Super membalas pesan bantuan pengguna (+ push notification pop-up ala WA).
     */
    public function replyThread(Request $request, User $targetUser, PushNotificationService $push): JsonResponse
    {
        $admin = $request->user();
        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
        ], [
            'pesan.required' => 'Balasan pesan tidak boleh kosong.',
        ]);

        $msg = BantuanPesan::create([
            'user_id' => $targetUser->id,
            'sender_id' => $admin->id,
            'pesan' => trim($validated['pesan']),
            'is_from_admin' => true,
            'is_read' => false,
        ]);

        $push->notifyUser(
            $targetUser,
            'Balasan Admin SAP Al-Falah',
            mb_strimwidth($msg->pesan, 0, 110, '...'),
            'bantuan_chat',
            '/bantuan',
            ['pesan_id' => $msg->id]
        );

        $msg->load('sender:id,name,role');

        return response()->json([
            'success' => true,
            'message' => 'Balasan terkirim.',
            'data' => $this->formatPesan($msg),
        ], 201);
    }

    /**
     * Hitung pesan bantuan & notifikasi belum dibaca untuk pop-up real-time di app.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdminSuper()) {
            $unreadBantuan = BantuanPesan::where('is_from_admin', false)
                ->where('is_read', false)
                ->count();
            $latest = BantuanPesan::with('user:id,name')
                ->where('is_from_admin', false)
                ->where('is_read', false)
                ->latest('id')
                ->first();
            $latestPayload = $latest ? [
                'id' => $latest->id,
                'title' => 'Butuh Bantuan: ' . ($latest->user?->name ?? 'Pengguna'),
                'body' => mb_strimwidth($latest->pesan, 0, 100, '...'),
                'user_id' => $latest->user_id,
            ] : null;
        } else {
            $unreadBantuan = BantuanPesan::where('user_id', $user->id)
                ->where('is_from_admin', true)
                ->where('is_read', false)
                ->count();
            $latest = BantuanPesan::where('user_id', $user->id)
                ->where('is_from_admin', true)
                ->where('is_read', false)
                ->latest('id')
                ->first();
            $latestPayload = $latest ? [
                'id' => $latest->id,
                'title' => 'Balasan Admin SAP Al-Falah',
                'body' => mb_strimwidth($latest->pesan, 0, 100, '...'),
                'user_id' => $user->id,
            ] : null;
        }

        $unreadNotif = $user->isAdminSuper() ? Notifikasi::belumDibaca()->count() : 0;

        return response()->json([
            'success' => true,
            'unread_bantuan' => $unreadBantuan,
            'unread_notifikasi' => $unreadNotif,
            'latest_unread_bantuan' => $latestPayload,
        ]);
    }

    private function formatPesan(BantuanPesan $m): array
    {
        return [
            'id' => $m->id,
            'user_id' => $m->user_id,
            'sender_id' => $m->sender_id,
            'sender_name' => $m->sender?->name ?? '-',
            'is_from_admin' => (bool) $m->is_from_admin,
            'is_read' => (bool) $m->is_read,
            'pesan' => $m->pesan,
            'waktu_formatted' => $m->created_at?->format('d-m-Y H:i') ?? '-',
            'jam' => $m->created_at?->format('H:i') ?? '-',
        ];
    }
}
