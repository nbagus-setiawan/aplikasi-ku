<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Notifikasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class AgendaReminderService
{
    public function __construct(private readonly PushNotificationService $push)
    {
    }

    /**
     * Periksa agenda aktif H-1 (mulai besok) dan kirim pengingat sekali per hari per agenda.
     */
    public function kirimPengingatHMinusSatu(): int
    {
        if (! Schema::hasTable('agendas') || ! Schema::hasTable('notifikasis')) {
            return 0;
        }

        $agendasBesok = Agenda::hMinusSatu()->with('pj:id,nama,jabatan')->get();
        if ($agendasBesok->isEmpty()) {
            return 0;
        }

        $today = Carbon::today();
        $terkirim = 0;

        $penerima = User::where('is_active', true)->get();

        foreach ($agendasBesok as $agenda) {
            $link = '/admin/agenda/' . $agenda->id;

            $sudahAda = Notifikasi::where('tipe', 'agenda_h1')
                ->where('link', $link)
                ->whereDate('created_at', $today)
                ->exists();

            if ($sudahAda) {
                continue;
            }

            $waktu = $agenda->mulai ? $agenda->mulai->format('d-m-Y H:i') : 'Besok';
            $pjText = $agenda->pj?->nama ? " • PJ: {$agenda->pj->nama}" : '';
            $judul = "Pengingat Agenda Besok: {$agenda->judul}";
            $pesan = "Jadwal besok ({$waktu}) di {$agenda->lokasi}{$pjText}.";

            Notifikasi::create([
                'judul' => $judul,
                'pesan' => $pesan,
                'tipe' => 'agenda_h1',
                'link' => $link,
                'data_tambahan' => [
                    'agenda_id' => $agenda->id,
                    'mulai' => $waktu,
                    'lokasi' => $agenda->lokasi,
                ],
                'is_dibaca' => false,
            ]);

            foreach ($penerima as $user) {
                $this->push->sendPushOnly(
                    $user,
                    $judul,
                    $pesan,
                    'agenda_h1',
                    $link,
                    ['agenda_id' => $agenda->id]
                );
            }

            $terkirim++;
        }

        return $terkirim;
    }
}
