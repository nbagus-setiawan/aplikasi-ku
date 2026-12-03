<?php

namespace Tests\Feature\Api;

use App\Models\KategoriSurat;
use App\Models\Pengurus;
use App\Models\SuratMasuk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseDApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_rejected_from_agenda_arsip_and_lampiran_api(): void
    {
        $this->getJson('/api/v1/agenda')->assertStatus(401);
        $this->getJson('/api/v1/arsip')->assertStatus(401);
        $this->getJson('/api/v1/dokumen-lampiran/arsip/1')->assertStatus(401);
    }

    public function test_agenda_api_crud_calendar_month_and_h_minus_one(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $pj = Pengurus::create([
            'nama' => 'Ustadz Faisal',
            'jabatan' => 'Ketua Acara',
            'is_aktif' => true,
        ]);

        $tomorrowStart = Carbon::tomorrow()->setTime(9, 0);
        $tomorrowEnd = Carbon::tomorrow()->setTime(11, 0);

        $createRes = $this->withToken($token)->postJson('/api/v1/agenda', [
            'judul' => 'Musyawarah Bulanan',
            'deskripsi' => 'Evaluasi kegiatan pondok',
            'mulai' => $tomorrowStart->format('Y-m-d H:i'),
            'selesai' => $tomorrowEnd->format('Y-m-d H:i'),
            'lokasi' => 'Aula Utama',
            'pj_id' => $pj->id,
            'status' => 'rencana',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('agenda.judul', 'Musyawarah Bulanan')
            ->assertJsonPath('agenda.penanggung_jawab', 'Ustadz Faisal');

        $id = $createRes->json('agenda.id');

        // Kalender bulanan & H-1
        $this->withToken($token)
            ->getJson("/api/v1/agenda?bulan={$tomorrowStart->month}&tahun={$tomorrowStart->year}")
            ->assertOk()
            ->assertJsonCount(1, 'agendas')
            ->assertJsonCount(1, 'agendas_bulan')
            ->assertJsonCount(1, 'agendas_besok')
            ->assertJsonPath('statistik.rencana', 1);

        // Update & Soft delete
        $this->withToken($token)
            ->putJson("/api/v1/agenda/{$id}", [
                'judul' => 'Musyawarah Bulanan Revisi',
                'mulai' => $tomorrowStart->format('Y-m-d H:i'),
                'selesai' => $tomorrowEnd->format('Y-m-d H:i'),
                'lokasi' => 'Masjid Pondok',
                'pj_id' => $pj->id,
                'status' => 'berjalan',
            ])
            ->assertOk()
            ->assertJsonPath('agenda.status', 'berjalan');

        $this->withToken($token)
            ->deleteJson("/api/v1/agenda/{$id}")
            ->assertOk();

        $this->assertSoftDeleted('agendas', ['id' => $id]);

        // Uji agenda status draft vs berjalan & pengingat otomatis H-1
        $draftRes = $this->withToken($token)->postJson('/api/v1/agenda', [
            'judul' => 'Agenda Draft Besok',
            'mulai' => $tomorrowStart->format('Y-m-d H:i'),
            'selesai' => $tomorrowEnd->format('Y-m-d H:i'),
            'lokasi' => 'Ruang Rapat',
            'status' => 'draft',
        ])->assertStatus(201)
            ->assertJsonPath('agenda.status', 'draft');

        $draftId = $draftRes->json('agenda.id');

        // Status draft tidak memicu pengingat H-1
        $this->assertDatabaseMissing('notifikasis', [
            'tipe' => 'agenda_h1',
            'link' => '/admin/agenda/' . $draftId,
        ]);

        // Ubah menjadi berjalan -> otomatis memicu notifikasi pengingat H-1
        $this->withToken($token)->putJson("/api/v1/agenda/{$draftId}", [
            'judul' => 'Agenda Berjalan Besok',
            'mulai' => $tomorrowStart->format('Y-m-d H:i'),
            'selesai' => $tomorrowEnd->format('Y-m-d H:i'),
            'lokasi' => 'Ruang Rapat',
            'status' => 'berjalan',
        ])->assertOk()
            ->assertJsonPath('agenda.status', 'berjalan');

        $this->assertDatabaseHas('notifikasis', [
            'tipe' => 'agenda_h1',
            'link' => '/admin/agenda/' . $draftId,
        ]);

        // Pastikan panggilan kedua tidak membuat notifikasi ganda pada hari yang sama
        app(\App\Services\AgendaReminderService::class)->kirimPengingatHMinusSatu();
        $this->assertSame(
            1,
            \App\Models\Notifikasi::where('tipe', 'agenda_h1')
                ->where('link', '/admin/agenda/' . $draftId)
                ->count()
        );
    }

    public function test_arsip_and_multi_file_lampiran_api_flow(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;
        $kategori = KategoriSurat::create(['nama' => 'Surat Keputusan', 'kode' => 'SK.01']);

        $suratMasuk = SuratMasuk::create([
            'no_agenda' => '001',
            'no_surat' => '001/SK/2026',
            'tgl_surat' => Carbon::today(),
            'tgl_diterima' => Carbon::today(),
            'pengirim' => 'Yayasan',
            'perihal' => 'SK Pengurus Baru',
            'kategori_id' => $kategori->id,
            'status_disposisi' => 'selesai',
            'user_id' => $user->id,
        ]);

        $arsipFile = UploadedFile::fake()->create('sk-pengurus.pdf', 200, 'application/pdf');

        $createArsip = $this->withToken($token)->post('/api/v1/arsip', [
            'judul' => 'Arsip SK Pengurus 2026',
            'kategori' => 'Surat Keputusan',
            'tahun' => 2026,
            'keterangan' => 'Dokumen resmi yayasan',
            'surat_masuk_id' => $suratMasuk->id,
            'file' => $arsipFile,
        ], ['Accept' => 'application/json']);

        $createArsip->assertStatus(201)
            ->assertJsonPath('arsip.judul', 'Arsip SK Pengurus 2026')
            ->assertJsonPath('arsip.surat_masuk.id', $suratMasuk->id);

        $arsipId = $createArsip->json('arsip.id');
        Storage::disk('public')->assertExists($createArsip->json('arsip.file'));

        // Pencarian & Filter
        $this->withToken($token)
            ->getJson('/api/v1/arsip?q=Pengurus&tahun=2026')
            ->assertOk()
            ->assertJsonCount(1, 'arsips')
            ->assertJsonPath('statistik.tertaut', 1);

        // Unduh arsip
        $this->withToken($token)
            ->get("/api/v1/arsip/{$arsipId}/unduh")
            ->assertOk();

        // Multi-file lampiran pada arsip
        $lamp1 = UploadedFile::fake()->image('lampiran-1.jpg', 200, 200);
        $lamp2 = UploadedFile::fake()->create('lampiran-2.pdf', 150, 'application/pdf');

        $uploadLamp = $this->withToken($token)->post("/api/v1/dokumen-lampiran/arsip/{$arsipId}", [
            'lampiran_berkas' => [$lamp1, $lamp2],
        ], ['Accept' => 'application/json']);

        $uploadLamp->assertStatus(201)
            ->assertJsonCount(2, 'lampirans');

        $lampId = $uploadLamp->json('lampirans.0.id');

        $this->withToken($token)
            ->getJson("/api/v1/dokumen-lampiran/arsip/{$arsipId}")
            ->assertOk()
            ->assertJsonCount(2, 'lampirans');

        $this->withToken($token)
            ->get("/api/v1/dokumen-lampiran/file/{$lampId}/unduh")
            ->assertOk();

        $this->withToken($token)
            ->deleteJson("/api/v1/dokumen-lampiran/{$lampId}")
            ->assertOk();

        $this->assertDatabaseMissing('dokumen_lampirans', ['id' => $lampId]);

        // Soft delete arsip
        $this->withToken($token)
            ->deleteJson("/api/v1/arsip/{$arsipId}")
            ->assertOk();

        $this->assertSoftDeleted('arsips', ['id' => $arsipId]);
    }
}
