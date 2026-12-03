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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class BantuanChatController extends Controller
{
    private function markOnline(User $user): void
    {
        Cache::put("user_online_{$user->id}", true, now()->addSeconds(30));
    }

    private function isUserOnline(int $userId): bool
    {
        return Cache::has("user_online_{$userId}");
    }

    private function isAnyAdminOnline(): bool
    {
        $adminIds = User::where('role', User::ROLE_ADMIN_SUPER)
            ->where('is_active', true)
            ->pluck('id');

        foreach ($adminIds as $id) {
            if ($this->isUserOnline((int) $id)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validasi dan buat pesan teks/suara (VN) beserta referensi balasan.
     */
    private function createChatMessage(
        Request $request,
        int $threadUserId,
        User $sender,
        bool $isFromAdmin,
        ?int $recipientId = null
    ): BantuanPesan {
        $validated = $request->validate([
            'pesan' => ['nullable', 'string', 'max:2000'],
            'audio' => ['nullable', 'file', 'max:5120'],
            'audio_durasi' => ['nullable', 'integer', 'min:0', 'max:600'],
            'reply_to_id' => ['nullable', 'integer', 'exists:bantuan_pesans,id'],
        ], [
            'audio.max' => 'Ukuran rekaman suara maksimal 5 MB.',
        ]);

        if ($request->hasFile('audio')) {
            $audioFile = $request->file('audio');
            $ext = strtolower((string) $audioFile->getClientOriginalExtension());
            $mime = strtolower((string) $audioFile->getMimeType());
            $allowedExt = ['m4a', 'mp3', 'aac', 'wav', 'ogg', 'mp4', '3gp', '3gpp', 'amr', 'caf', 'webm'];
            $isAudioMime = str_starts_with($mime, 'audio/')
                || in_array($mime, ['video/mp4', 'video/3gpp', 'application/octet-stream'], true);

            if (! in_array($ext, $allowedExt, true) && ! $isAudioMime) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Format audio tidak didukung.',
                ], 422));
            }
        }

        $teks = trim((string) ($validated['pesan'] ?? ''));
        $hasAudio = $request->hasFile('audio');

        if ($teks === '' && ! $hasAudio) {
            abort(response()->json([
                'success' => false,
                'message' => 'Pesan atau rekaman suara tidak boleh kosong.',
            ], 422));
        }

        $replyToId = null;
        if (! empty($validated['reply_to_id'])) {
            $replyQuery = BantuanPesan::where('id', (int) $validated['reply_to_id']);
            if ($recipientId !== null) {
                $replyQuery->where(function ($q) use ($sender, $recipientId) {
                    $q->where(function ($sub) use ($sender, $recipientId) {
                        $sub->where('sender_id', $sender->id)->where('recipient_id', $recipientId);
                    })->orWhere(function ($sub) use ($sender, $recipientId) {
                        $sub->where('sender_id', $recipientId)->where('recipient_id', $sender->id);
                    });
                });
            } else {
                $replyQuery->whereNull('recipient_id')->where('user_id', $threadUserId);
            }
            if ($replyQuery->exists()) {
                $replyToId = (int) $validated['reply_to_id'];
            }
        }

        $audioPath = null;
        if ($hasAudio) {
            $audioPath = Storage::disk('public')->putFile('pesan-vn', $request->file('audio'));
        }

        return BantuanPesan::create([
            'user_id' => $threadUserId,
            'sender_id' => $sender->id,
            'recipient_id' => $recipientId,
            'pesan' => $teks,
            'audio_path' => $audioPath,
            'audio_durasi' => $hasAudio ? (int) ($validated['audio_durasi'] ?? 0) : null,
            'reply_to_id' => $replyToId,
            'is_from_admin' => $isFromAdmin,
            'is_read' => false,
        ]);
    }

    /**
     * Ambil riwayat chat untuk akun yang sedang login (pengguna <-> Admin Super).
     */
    public function myMessages(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->markOnline($user);

        BantuanPesan::where('user_id', $user->id)
            ->whereNull('recipient_id')
            ->where('is_from_admin', true)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);

        $messages = BantuanPesan::with(['sender:id,name,role', 'replyTo.sender:id,name'])
            ->where('user_id', $user->id)
            ->whereNull('recipient_id')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (BantuanPesan $m) => $this->formatPesan($m))
            ->values();

        return response()->json([
            'success' => true,
            'messages' => $messages,
            'peer_online' => $this->isAnyAdminOnline(),
            'peer_typing' => Cache::has("bantuan_typing_admin_{$user->id}"),
        ]);
    }

    /**
     * Kirim pesan teks atau VN ke Admin Super (+ push notification).
     */
    public function sendMyMessage(Request $request, PushNotificationService $push): JsonResponse
    {
        $user = $request->user();
        $msg = $this->createChatMessage($request, $user->id, $user, false);

        $previewBody = $msg->pesan !== ''
            ? mb_strimwidth($msg->pesan, 0, 110, '...')
            : '🎤 Pesan suara';

        $admins = User::where('role', User::ROLE_ADMIN_SUPER)->where('is_active', true)->get();
        foreach ($admins as $admin) {
            if ($admin->id === $user->id) {
                continue;
            }
            $push->sendPushOnly(
                $admin,
                "Pesan Baru: {$user->name}",
                $previewBody,
                'bantuan_chat',
                "/bantuan/{$user->id}",
                ['target_user_id' => $user->id, 'pesan_id' => $msg->id]
            );
        }

        $msg->load(['sender:id,name,role', 'replyTo.sender:id,name']);
        Cache::forget("bantuan_typing_user_{$user->id}");

        return response()->json([
            'success' => true,
            'message' => 'Pesan terkirim.',
            'data' => $this->formatPesan($msg),
        ], 201);
    }

    /**
     * Daftar percakapan pesan dari seluruh pengguna (khusus Admin Super).
     */
    public function threads(Request $request): JsonResponse
    {
        $this->markOnline($request->user());

        $users = User::where('id', '!=', $request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'jabatan_tampil', 'foto', 'is_active']);

        $threads = $users->map(function (User $u) {
            $last = BantuanPesan::where('user_id', $u->id)->latest('id')->first();
            $unread = BantuanPesan::where('user_id', $u->id)
                ->where('is_from_admin', false)
                ->where('is_read', false)
                ->count();

            $lastMsg = $last?->pesan;
            if ((! $lastMsg || $lastMsg === '') && $last?->audio_path) {
                $lastMsg = '🎤 Pesan suara';
            }

            return [
                'user_id' => $u->id,
                'name' => $u->name,
                'role' => $u->resolvedRole(),
                'role_label' => $u->roleLabel(),
                'foto_url' => $u->foto ? asset('storage/' . $u->foto) : null,
                'unread_count' => $unread,
                'last_message' => $lastMsg,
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
     * Ambil pesan dari pengguna tertentu (khusus Admin Super).
     */
    public function threadMessages(Request $request, User $targetUser): JsonResponse
    {
        $this->markOnline($request->user());

        BantuanPesan::where('user_id', $targetUser->id)
            ->whereNull('recipient_id')
            ->where('is_from_admin', false)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);

        $messages = BantuanPesan::with(['sender:id,name,role', 'replyTo.sender:id,name'])
            ->where('user_id', $targetUser->id)
            ->whereNull('recipient_id')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (BantuanPesan $m) => $this->formatPesan($m))
            ->values();

        return response()->json([
            'success' => true,
            'target_user' => AuthController::formatUserData($targetUser),
            'messages' => $messages,
            'peer_online' => $this->isUserOnline($targetUser->id),
            'peer_typing' => Cache::has("bantuan_typing_user_{$targetUser->id}"),
        ]);
    }

    /**
     * Admin Super membalas pesan pengguna (+ push notification).
     */
    public function replyThread(Request $request, User $targetUser, PushNotificationService $push): JsonResponse
    {
        $admin = $request->user();
        $msg = $this->createChatMessage($request, $targetUser->id, $admin, true);

        $previewBody = $msg->pesan !== ''
            ? mb_strimwidth($msg->pesan, 0, 110, '...')
            : '🎤 Pesan suara';

        $push->sendPushOnly(
            $targetUser,
            'Pesan dari Admin',
            $previewBody,
            'bantuan_chat',
            '/bantuan',
            ['pesan_id' => $msg->id]
        );

        $msg->load(['sender:id,name,role', 'replyTo.sender:id,name']);
        Cache::forget("bantuan_typing_admin_{$targetUser->id}");

        return response()->json([
            'success' => true,
            'message' => 'Pesan terkirim.',
            'data' => $this->formatPesan($msg),
        ], 201);
    }

    /**
     * Hapus satu pesan (untuk pesan langsung antar-pengguna hanya pengirim; pesan bantuan oleh pengirim/Admin Super).
     */
    public function destroyMessage(Request $request, BantuanPesan $bantuanPesan): JsonResponse
    {
        $user = $request->user();
        $isPrivateDirect = $bantuanPesan->recipient_id !== null;
        $allowed = $isPrivateDirect
            ? $bantuanPesan->sender_id === $user->id
            : ($bantuanPesan->sender_id === $user->id || $user->isAdminSuper());

        if (! $allowed) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak menghapus pesan ini.',
            ], 403);
        }

        if ($bantuanPesan->audio_path) {
            Storage::disk('public')->delete($bantuanPesan->audio_path);
        }

        $bantuanPesan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pesan dihapus.',
        ]);
    }

    /**
     * Tandai status sedang mengetik oleh pengguna ke Admin Super.
     */
    public function setTyping(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->markOnline($user);
        $isTyping = $request->boolean('is_typing', true);

        if ($isTyping) {
            Cache::put("bantuan_typing_user_{$user->id}", true, now()->addSeconds(5));
        } else {
            Cache::forget("bantuan_typing_user_{$user->id}");
        }

        return response()->json(['success' => true]);
    }

    /**
     * Tandai status sedang mengetik oleh Admin Super ke pengguna tertentu.
     */
    public function setAdminTyping(Request $request, User $targetUser): JsonResponse
    {
        $this->markOnline($request->user());
        $isTyping = $request->boolean('is_typing', true);

        if ($isTyping) {
            Cache::put("bantuan_typing_admin_{$targetUser->id}", true, now()->addSeconds(5));
        } else {
            Cache::forget("bantuan_typing_admin_{$targetUser->id}");
        }

        return response()->json(['success' => true]);
    }

    /**
     * Daftar seluruh pengguna aktif lain untuk langsung berkirim pesan.
     */
    public function contacts(Request $request): JsonResponse
    {
        $me = $request->user();
        $this->markOnline($me);

        $users = User::where('id', '!=', $me->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'jabatan_tampil', 'foto', 'is_active']);

        $contacts = $users->map(function (User $u) use ($me) {
            $last = BantuanPesan::where(function ($q) use ($me, $u) {
                $q->where('sender_id', $me->id)->where('recipient_id', $u->id);
            })->orWhere(function ($q) use ($me, $u) {
                $q->where('sender_id', $u->id)->where('recipient_id', $me->id);
            })->latest('id')->first();

            $unread = BantuanPesan::where('sender_id', $u->id)
                ->where('recipient_id', $me->id)
                ->where('is_read', false)
                ->count();

            $lastMsg = $last?->pesan;
            if ((! $lastMsg || $lastMsg === '') && $last?->audio_path) {
                $lastMsg = '🎤 Pesan suara';
            }

            return [
                'user_id' => $u->id,
                'name' => $u->name,
                'role' => $u->resolvedRole(),
                'role_label' => $u->roleLabel(),
                'foto_url' => $u->foto ? asset('storage/' . $u->foto) : null,
                'is_online' => $this->isUserOnline($u->id),
                'unread_count' => $unread,
                'last_message' => $lastMsg,
                'last_time_formatted' => $last?->created_at?->format('d-m-Y H:i'),
                'last_sort' => $last?->id ?? 0,
            ];
        })->sortByDesc('last_sort')->values();

        return response()->json([
            'success' => true,
            'threads' => $contacts,
        ]);
    }

    /**
     * Ambil riwayat pesan pribadi antara pengguna login dan peer (tidak dapat dilihat pihak lain).
     */
    public function directMessages(Request $request, User $peer): JsonResponse
    {
        $me = $request->user();
        if ($peer->id === $me->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat membuka percakapan dengan diri sendiri.',
            ], 422);
        }

        $this->markOnline($me);

        BantuanPesan::where('sender_id', $peer->id)
            ->where('recipient_id', $me->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);

        $messages = BantuanPesan::with(['sender:id,name,role', 'replyTo.sender:id,name'])
            ->where(function ($q) use ($me, $peer) {
                $q->where('sender_id', $me->id)->where('recipient_id', $peer->id);
            })->orWhere(function ($q) use ($me, $peer) {
                $q->where('sender_id', $peer->id)->where('recipient_id', $me->id);
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (BantuanPesan $m) => $this->formatPesan($m))
            ->values();

        return response()->json([
            'success' => true,
            'peer' => AuthController::formatUserData($peer),
            'messages' => $messages,
            'peer_online' => $this->isUserOnline($peer->id),
            'peer_typing' => Cache::has("pesan_typing_{$peer->id}_{$me->id}"),
        ]);
    }

    /**
     * Kirim pesan teks atau VN langsung ke pengguna lain.
     */
    public function sendDirectMessage(Request $request, User $peer, PushNotificationService $push): JsonResponse
    {
        $me = $request->user();
        if ($peer->id === $me->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengirim pesan ke diri sendiri.',
            ], 422);
        }

        $msg = $this->createChatMessage($request, $me->id, $me, $me->isAdminSuper(), $peer->id);

        $previewBody = $msg->pesan !== ''
            ? mb_strimwidth($msg->pesan, 0, 110, '...')
            : '🎤 Pesan suara';

        $push->sendPushOnly(
            $peer,
            "Pesan Baru: {$me->name}",
            $previewBody,
            'bantuan_chat',
            '/bantuan',
            ['peer_user_id' => $me->id, 'pesan_id' => $msg->id]
        );

        $msg->load(['sender:id,name,role', 'replyTo.sender:id,name']);
        Cache::forget("pesan_typing_{$me->id}_{$peer->id}");

        return response()->json([
            'success' => true,
            'message' => 'Pesan terkirim.',
            'data' => $this->formatPesan($msg),
        ], 201);
    }

    /**
     * Status sedang mengetik untuk percakapan langsung antar-pengguna.
     */
    public function setDirectTyping(Request $request, User $peer): JsonResponse
    {
        $me = $request->user();
        $this->markOnline($me);
        $isTyping = $request->boolean('is_typing', true);

        if ($isTyping) {
            Cache::put("pesan_typing_{$me->id}_{$peer->id}", true, now()->addSeconds(5));
        } else {
            Cache::forget("pesan_typing_{$me->id}_{$peer->id}");
        }

        return response()->json(['success' => true]);
    }

    /**
     * Hitung pesan & notifikasi belum dibaca untuk pop-up real-time di app.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->markOnline($user);

        $directUnread = BantuanPesan::where('recipient_id', $user->id)
            ->where('is_read', false)
            ->count();
        $latestDirect = BantuanPesan::with('sender:id,name')
            ->where('recipient_id', $user->id)
            ->where('is_read', false)
            ->latest('id')
            ->first();

        if ($user->isAdminSuper()) {
            $legacyUnread = BantuanPesan::whereNull('recipient_id')
                ->where('is_from_admin', false)
                ->where('is_read', false)
                ->count();
            $latestLegacy = BantuanPesan::with('user:id,name')
                ->whereNull('recipient_id')
                ->where('is_from_admin', false)
                ->where('is_read', false)
                ->latest('id')
                ->first();
        } else {
            $legacyUnread = BantuanPesan::whereNull('recipient_id')
                ->where('user_id', $user->id)
                ->where('is_from_admin', true)
                ->where('is_read', false)
                ->count();
            $latestLegacy = BantuanPesan::whereNull('recipient_id')
                ->where('user_id', $user->id)
                ->where('is_from_admin', true)
                ->where('is_read', false)
                ->latest('id')
                ->first();
        }

        $unreadBantuan = $directUnread + $legacyUnread;

        $latestPayload = null;
        if ($latestDirect && (! $latestLegacy || $latestDirect->id >= $latestLegacy->id)) {
            $latestPayload = [
                'id' => $latestDirect->id,
                'title' => 'Pesan: ' . ($latestDirect->sender?->name ?? 'Pengguna'),
                'body' => $latestDirect->pesan !== '' ? mb_strimwidth($latestDirect->pesan, 0, 100, '...') : '🎤 Pesan suara',
                'user_id' => $latestDirect->sender_id,
                'peer_user_id' => $latestDirect->sender_id,
            ];
        } elseif ($latestLegacy) {
            $latestPayload = [
                'id' => $latestLegacy->id,
                'title' => $user->isAdminSuper()
                    ? 'Pesan: ' . ($latestLegacy->user?->name ?? 'Pengguna')
                    : 'Pesan dari Admin',
                'body' => $latestLegacy->pesan !== '' ? mb_strimwidth($latestLegacy->pesan, 0, 100, '...') : '🎤 Pesan suara',
                'user_id' => $latestLegacy->user_id,
            ];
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
        $reply = $m->replyTo;

        return [
            'id' => $m->id,
            'user_id' => $m->user_id,
            'sender_id' => $m->sender_id,
            'sender_name' => $m->sender?->name ?? '-',
            'is_from_admin' => (bool) $m->is_from_admin,
            'is_read' => (bool) $m->is_read,
            'pesan' => $m->pesan ?? '',
            'audio_url' => $m->audio_path ? asset('storage/' . $m->audio_path) : null,
            'audio_durasi' => (int) ($m->audio_durasi ?? 0),
            'reply_to' => $reply ? [
                'id' => $reply->id,
                'sender_name' => $reply->sender?->name ?? '-',
                'pesan' => $reply->pesan ?? '',
                'has_audio' => (bool) $reply->audio_path,
            ] : null,
            'waktu_formatted' => $m->created_at?->format('d-m-Y H:i') ?? '-',
            'jam' => $m->created_at?->format('H:i') ?? '-',
        ];
    }
}
