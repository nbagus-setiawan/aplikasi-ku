<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    /**
     * Kirim notifikasi ke panel DB dan dorong pop-up push notification ke perangkat (Expo Push / FCM gratis).
     */
    public function notifyUser(
        User $recipient,
        string $judul,
        string $pesan,
        string $tipe = 'info',
        ?string $link = null,
        array $data = []
    ): void {
        // 1. Simpan ke riwayat Notifikasi DB (selalu aman & tersedia offline)
        if ($recipient->isAdminSuper()) {
            Notifikasi::create([
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => $tipe,
                'link' => $link,
                'is_dibaca' => false,
            ]);
        }

        // 2. Kirim Expo Push Notification jika user mengaktifkan pop-up dan memiliki token valid
        $this->sendPushOnly($recipient, $judul, $pesan, $tipe, $link, $data);
    }

    /**
     * Kirim push notification langsung ke perangkat tanpa membuat baris DB tambahan.
     */
    public function sendPushOnly(
        User $recipient,
        string $judul,
        string $pesan,
        string $tipe = 'info',
        ?string $link = null,
        array $data = []
    ): void {
        $token = trim((string) $recipient->push_token);
        if (! $recipient->notifikasi_popup || $token === '' || ! str_starts_with($token, 'ExponentPushToken[')) {
            return;
        }

        if (app()->environment('testing')) {
            return;
        }

        try {
            Http::timeout(4)->post('https://exp.host/--/api/v2/push/send', [
                'to' => $token,
                'sound' => 'default',
                'priority' => 'high',
                'channelId' => 'sap-notif',
                'title' => $judul,
                'body' => $pesan,
                'data' => array_merge(['link' => $link, 'tipe' => $tipe], $data),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim push notification: ' . $e->getMessage());
        }
    }
}
