<?php

namespace Tests\Feature\Api;

use App\Models\Agenda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseHRoleBendaharaTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_permissions_and_allowed_modules(): void
    {
        $bendahara = User::factory()->create([
            'role' => User::ROLE_BENDAHARA,
            'is_active' => true,
        ]);
        $token = $bendahara->createToken('bendahara-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role', 'bendahara')
            ->assertJsonPath('user.permissions.bendahara', true)
            ->assertJsonPath('user.permissions.agenda_read', true)
            ->assertJsonPath('user.permissions.agenda', false)
            ->assertJsonPath('user.permissions.santri', false)
            ->assertJsonPath('user.permissions.surat_masuk', false)
            ->assertJsonPath('user.permissions.kelola_pengguna', false);

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true);

        // Bendahara dapat membaca dan mencatat kas
        $this->withToken($token)->postJson('/api/v1/bendahara', [
            'tanggal' => now()->format('Y-m-d'),
            'jenis' => 'debit',
            'kategori' => 'Iuran Bulanan',
            'nominal' => 250000,
            'keterangan' => 'Setoran kas bendahara',
        ])->assertCreated()
            ->assertJsonPath('transaksi.jenis', 'debit');

        $this->withToken($token)->getJson('/api/v1/bendahara')
            ->assertOk();
        $this->withToken($token)->getJson('/api/v1/bendahara/laba-rugi')
            ->assertOk();
        $this->withToken($token)->getJson('/api/v1/bendahara/neraca')
            ->assertOk();
    }

    public function test_bendahara_has_read_only_agenda_and_is_blocked_from_admin_modules(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_SUPER,
            'is_active' => true,
        ]);
        $bendahara = User::factory()->create([
            'role' => User::ROLE_BENDAHARA,
            'is_active' => true,
        ]);

        $agenda = Agenda::create([
            'judul' => 'Rapat Bulanan Pengurus',
            'deskripsi' => 'Evaluasi bulanan',
            'mulai' => now()->addDay(),
            'selesai' => now()->addDay()->addHours(2),
            'lokasi' => 'Aula Pondok',
            'status' => 'draft',
            'user_id' => $admin->id,
        ]);

        $token = $bendahara->createToken('bendahara-test')->plainTextToken;

        // Read-only agenda diizinkan
        $this->withToken($token)->getJson('/api/v1/agenda')
            ->assertOk();
        $this->withToken($token)->getJson("/api/v1/agenda/{$agenda->id}")
            ->assertOk()
            ->assertJsonPath('agenda.judul', 'Rapat Bulanan Pengurus');

        // Tulis/ubah/hapus agenda ditolak 403
        $this->withToken($token)->postJson('/api/v1/agenda', [
            'judul' => 'Agenda Ilegal',
            'mulai' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ])->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');

        $this->withToken($token)->putJson("/api/v1/agenda/{$agenda->id}", [
            'judul' => 'Diubah Bendahara',
            'mulai' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');

        $this->withToken($token)->deleteJson("/api/v1/agenda/{$agenda->id}")
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');

        // Modul admin_super lainnya tetap ditolak 403
        $this->withToken($token)->getJson('/api/v1/santri')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/pengurus')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/surat-masuk')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/users')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/pengaturan')->assertStatus(403);

        // Kirim pesan bantuan oleh Bendahara: notifikasi hanya masuk ke Admin Super, bukan ke pengirim sendiri
        $this->withToken($token)->postJson('/api/v1/bantuan', [
            'pesan' => 'Halo Admin, mohon dicek.',
        ])->assertCreated();

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('badges.notifikasi_belum_dibaca', 0);

        $this->withToken($token)->getJson('/api/v1/notifikasi')
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonCount(0, 'notifikasis');
    }

    public function test_bantuan_chat_presence_typing_and_read_receipts(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_SUPER,
            'is_active' => true,
        ]);
        $bendahara = User::factory()->create([
            'role' => User::ROLE_BENDAHARA,
            'is_active' => true,
        ]);

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $bendaharaToken = $bendahara->createToken('bendahara')->plainTextToken;

        // Bendahara mengirim pesan saat admin belum aktif membuka app
        $this->withToken($bendaharaToken)->postJson('/api/v1/bantuan', [
            'pesan' => 'Permisi admin',
        ])->assertCreated();

        $this->withToken($bendaharaToken)->getJson('/api/v1/bantuan')
            ->assertOk()
            ->assertJsonPath('peer_online', false)
            ->assertJsonPath('peer_typing', false)
            ->assertJsonPath('messages.0.is_read', false);

        // Admin membuka app & mulai mengetik
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->postJson("/api/v1/bantuan/threads/{$bendahara->id}/typing", [
            'is_typing' => true,
        ])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($bendaharaToken)->getJson('/api/v1/bantuan')
            ->assertOk()
            ->assertJsonPath('peer_online', true)
            ->assertJsonPath('peer_typing', true);

        // Admin membuka thread -> pesan bendahara ditandai sudah dibaca (centang biru)
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->getJson("/api/v1/bantuan/threads/{$bendahara->id}")
            ->assertOk()
            ->assertJsonPath('peer_online', true);

        $this->app['auth']->forgetGuards();
        $this->withToken($bendaharaToken)->getJson('/api/v1/bantuan')
            ->assertOk()
            ->assertJsonPath('messages.0.is_read', true);
    }

    public function test_bantuan_chat_voice_note_reply_and_delete(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_SUPER,
            'is_active' => true,
        ]);
        $bendahara = User::factory()->create([
            'role' => User::ROLE_BENDAHARA,
            'is_active' => true,
        ]);

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $bendaharaToken = $bendahara->createToken('bendahara')->plainTextToken;

        // Bendahara kirim VN
        $vnFile = UploadedFile::fake()->create('rekaman.m4a', 128, 'audio/mp4');
        $vnResp = $this->withToken($bendaharaToken)->post('/api/v1/bantuan', [
            'audio' => $vnFile,
            'audio_durasi' => 9,
        ])->assertCreated()
            ->assertJsonPath('data.audio_durasi', 9);

        $vnId = $vnResp->json('data.id');
        $this->assertNotNull($vnResp->json('data.audio_url'));

        // Admin membalas VN dengan reply_to_id
        $this->app['auth']->forgetGuards();
        $replyResp = $this->withToken($adminToken)->postJson("/api/v1/bantuan/threads/{$bendahara->id}", [
            'pesan' => 'Baik, sudah saya dengarkan.',
            'reply_to_id' => $vnId,
        ])->assertCreated()
            ->assertJsonPath('data.reply_to.id', $vnId)
            ->assertJsonPath('data.reply_to.has_audio', true);

        $replyId = $replyResp->json('data.id');

        // Bendahara tidak boleh menghapus pesan milik Admin
        $this->app['auth']->forgetGuards();
        $this->withToken($bendaharaToken)->deleteJson("/api/v1/bantuan/{$replyId}")
            ->assertStatus(403);

        // Bendahara boleh menghapus VN miliknya sendiri
        $this->withToken($bendaharaToken)->deleteJson("/api/v1/bantuan/{$vnId}")
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_direct_user_to_user_messaging_and_privacy(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_SUPER,
            'is_active' => true,
        ]);
        $bendahara = User::factory()->create([
            'role' => User::ROLE_BENDAHARA,
            'is_active' => true,
        ]);
        $ketua = User::factory()->create([
            'role' => User::ROLE_KETUA_UMUM,
            'is_active' => true,
        ]);

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $bendaharaToken = $bendahara->createToken('bendahara')->plainTextToken;
        $ketuaToken = $ketua->createToken('ketua')->plainTextToken;

        // Bendahara melihat daftar kontak aktif lain
        $this->withToken($bendaharaToken)->getJson('/api/v1/pesan/kontak')
            ->assertOk()
            ->assertJsonCount(2, 'threads');

        // Bendahara kirim pesan langsung ke Ketua Umum
        $sent = $this->withToken($bendaharaToken)->postJson("/api/v1/pesan/chat/{$ketua->id}", [
            'pesan' => 'Assalamualaikum Ketua, laporan kas siap.',
        ])->assertCreated()
            ->assertJsonPath('data.pesan', 'Assalamualaikum Ketua, laporan kas siap.');

        $msgId = $sent->json('data.id');

        // Ketua Umum membaca pesan & terhitung di unread_count sebelumnya
        $this->app['auth']->forgetGuards();
        $this->withToken($ketuaToken)->getJson('/api/v1/bantuan/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_bantuan', 1);

        $this->withToken($ketuaToken)->getJson("/api/v1/pesan/chat/{$bendahara->id}")
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.pesan', 'Assalamualaikum Ketua, laporan kas siap.');

        // Privasi: Admin Super tidak melihat isi pesan pribadi Bendahara <-> Ketua Umum
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->getJson("/api/v1/pesan/chat/{$ketua->id}")
            ->assertOk()
            ->assertJsonCount(0, 'messages');
        $this->withToken($adminToken)->getJson("/api/v1/bantuan/threads/{$bendahara->id}")
            ->assertOk()
            ->assertJsonCount(0, 'messages');

        // Admin Super tidak berhak menghapus pesan pribadi antar pengguna lain
        $this->withToken($adminToken)->deleteJson("/api/v1/bantuan/{$msgId}")
            ->assertStatus(403);
    }
}
