<?php

namespace Tests\Feature\Api;

use App\Models\Agenda;
use App\Models\KategoriSurat;
use App\Models\Notifikasi;
use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaseAApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_rejected_from_protected_api_endpoints(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->getJson('/api/v1/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/notifikasi')->assertStatus(401);
        $this->postJson('/api/v1/auth/logout')->assertStatus(401);
    }

    public function test_public_app_info_endpoint_returns_basic_metadata(): void
    {
        $response = $this->getJson('/api/v1/app-info');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('api_version', 'v1')
            ->assertJsonStructure(['success', 'nama_situs', 'kode_lembaga', 'api_version']);
    }

    public function test_sekretaris_can_login_view_profile_update_profile_password_and_logout(): void
    {
        $user = User::factory()->create([
            'name' => 'Sekretaris Putra',
            'email' => 'sekretaris@alfalahputra.sch.id',
            'password' => Hash::make('rahasia123'),
        ]);

        // Login gagal
        $this->postJson('/api/v1/auth/login', [
            'email' => 'sekretaris@alfalahputra.sch.id',
            'password' => 'salah',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Login berhasil
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'sekretaris@alfalahputra.sch.id',
            'password' => 'rahasia123',
            'device_name' => 'Test Android',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'sekretaris@alfalahputra.sch.id');

        $token = $loginResponse->json('token');
        $this->assertNotEmpty($token);

        // Ambil profil /me
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.name', 'Sekretaris Putra');

        // Perbarui profil
        $this->withToken($token)
            ->putJson('/api/v1/auth/profile', [
                'name' => 'Sekretaris Baru',
                'email' => 'sekretaris@alfalahputra.sch.id',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Sekretaris Baru');

        // Perbarui kata sandi
        $this->withToken($token)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'rahasia123',
                'password' => 'barusekali123',
                'password_confirmation' => 'barusekali123',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('barusekali123', $user->fresh()->password));

        // Logout & token dicabut
        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_dashboard_api_returns_summary_and_h_minus_one_reminders(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        Santri::create([
            'nis' => '101',
            'nama' => 'Ahmad Santri',
            'tempat_lahir' => 'Gelumbang',
            'tanggal_lahir' => '2010-05-01',
            'kelas' => 'VIII',
            'kamar' => 'Kamar 1',
            'tahun_masuk' => 2024,
            'status' => 'aktif',
        ]);

        $pengurus = Pengurus::create([
            'nama' => 'Ustadz Ahmad',
            'jabatan' => 'Sekretaris',
            'divisi' => 'Kesekretariatan',
            'is_aktif' => true,
        ]);

        $kategori = KategoriSurat::create([
            'nama' => 'Surat Permohonan',
            'kode' => 'SPm.01',
        ]);

        SuratMasuk::create([
            'no_agenda' => 'AGD-001',
            'no_surat' => '001/EXT/2026',
            'tgl_surat' => Carbon::today(),
            'tgl_diterima' => Carbon::today(),
            'pengirim' => 'Kemenag',
            'perihal' => 'Undangan Rapat',
            'kategori_id' => $kategori->id,
            'status_disposisi' => 'baru',
            'user_id' => $user->id,
        ]);

        SuratKeluar::create([
            'no_surat' => '001/SPm.01/AF-PA/XII/2026',
            'tgl_surat' => Carbon::today(),
            'tujuan' => 'Camat',
            'perihal' => 'Permohonan Izin',
            'kategori_id' => $kategori->id,
            'isi' => 'Isi surat',
            'nama_penandatangan' => 'Pengasuh Pondok',
            'jabatan_penandatangan' => 'Pengasuh',
            'kode_verifikasi' => 'VERIF-001',
            'status' => 'draft',
            'user_id' => $user->id,
        ]);

        Agenda::create([
            'judul' => 'Rapat Pengurus Besok',
            'mulai' => Carbon::tomorrow()->setTime(9, 0),
            'selesai' => Carbon::tomorrow()->setTime(11, 0),
            'lokasi' => 'Aula Pondok',
            'pj_id' => $pengurus->id,
            'status' => 'rencana',
            'user_id' => $user->id,
        ]);

        $response = $this->withToken($token)->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('ringkasan.santri_aktif', 1)
            ->assertJsonPath('ringkasan.surat_masuk_bulan_ini', 1)
            ->assertJsonPath('ringkasan.surat_keluar_bulan_ini', 1)
            ->assertJsonPath('ringkasan.surat_masuk_belum_disposisi', 1)
            ->assertJsonPath('ringkasan.agenda_mendatang', 1)
            ->assertJsonCount(1, 'agendas_besok')
            ->assertJsonPath('agendas_besok.0.judul', 'Rapat Pengurus Besok')
            ->assertJsonCount(6, 'tren_persuratan');
    }

    public function test_notifikasi_api_crud_and_mark_read_flow(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $n1 = Notifikasi::create([
            'judul' => 'Surat Masuk Baru',
            'pesan' => 'Ada surat masuk dari Kemenag',
            'tipe' => 'info',
            'is_dibaca' => false,
        ]);
        $n2 = Notifikasi::create([
            'judul' => 'Agenda Besok',
            'pesan' => 'Rapat pengurus pukul 09.00',
            'tipe' => 'agenda',
            'is_dibaca' => false,
        ]);
        $n3 = Notifikasi::create([
            'judul' => 'Arsip Disimpan',
            'pesan' => 'Dokumen SK telah diarsipkan',
            'tipe' => 'info',
            'is_dibaca' => false,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/notifikasi')
            ->assertOk()
            ->assertJsonPath('unread_count', 3)
            ->assertJsonCount(3, 'notifikasis');

        // Tandai 1 baca
        $this->withToken($token)
            ->patchJson("/api/v1/notifikasi/{$n1->id}/baca")
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        // Filter status belum_dibaca & dibaca
        $this->withToken($token)
            ->getJson('/api/v1/notifikasi?status=belum_dibaca')
            ->assertOk()
            ->assertJsonCount(2, 'notifikasis');

        $this->withToken($token)
            ->getJson('/api/v1/notifikasi?status=dibaca')
            ->assertOk()
            ->assertJsonCount(1, 'notifikasis')
            ->assertJsonPath('notifikasis.0.id', $n1->id);

        // Tandai semua baca
        $this->withToken($token)
            ->postJson('/api/v1/notifikasi/baca-semua')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        // Hapus satu
        $this->withToken($token)
            ->deleteJson("/api/v1/notifikasi/{$n1->id}")
            ->assertOk();

        // Hapus batch
        $this->withToken($token)
            ->postJson('/api/v1/notifikasi/hapus-banyak', [
                'ids' => [$n2->id],
            ])
            ->assertOk();

        $this->assertDatabaseCount('notifikasis', 1);

        // Hapus semua
        $this->withToken($token)
            ->postJson('/api/v1/notifikasi/hapus-semua')
            ->assertOk();

        $this->assertDatabaseCount('notifikasis', 0);
    }

    public function test_verify_password_and_revoke_other_sessions_keep_current_session(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('rahasia123'),
        ]);

        $currentToken = $user->createToken('android-saat-ini')->plainTextToken;
        $user->createToken('android-cadangan-1');
        $user->createToken('android-cadangan-2');

        $this->assertDatabaseCount('personal_access_tokens', 3);

        // Kata sandi salah -> 422
        $this->withToken($currentToken)
            ->postJson('/api/v1/auth/verify-password', ['password' => 'salah'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Kata sandi benar -> 200 tanpa membuat token tambahan
        $this->withToken($currentToken)
            ->postJson('/api/v1/auth/verify-password', ['password' => 'rahasia123'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 3);

        // Putuskan semua sesi lain -> menyisakan token saat ini
        $this->withToken($currentToken)
            ->deleteJson('/api/v1/auth/sessions')
            ->assertOk()
            ->assertJsonPath('deleted_count', 2);

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'android-saat-ini']);
    }

    public function test_user_can_set_verify_and_delete_hashed_app_pin(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android-pin')->plainTextToken;

        // Awalnya belum ada PIN & app_pin_hash tidak pernah terekspos
        $meRes = $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $meRes->assertJsonPath('user.has_app_pin', false);
        $this->assertArrayNotHasKey('app_pin_hash', $meRes->json('user'));

        // Verifikasi sebelum PIN diatur -> 422
        $this->withToken($token)
            ->postJson('/api/v1/auth/verify-pin', ['pin' => '123456'])
            ->assertStatus(422);

        // Format invalid atau konfirmasi tidak cocok -> 422
        $this->withToken($token)
            ->putJson('/api/v1/auth/pin', ['pin' => '12ab56', 'pin_confirmation' => '12ab56'])
            ->assertStatus(422);
        $this->withToken($token)
            ->putJson('/api/v1/auth/pin', ['pin' => '123456', 'pin_confirmation' => '654321'])
            ->assertStatus(422);

        // Simpan PIN 6 digit -> tersimpan ter-hash (bukan teks mentah)
        $this->withToken($token)
            ->putJson('/api/v1/auth/pin', ['pin' => '135790', 'pin_confirmation' => '135790'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.has_app_pin', true);

        $fresh = $user->fresh();
        $this->assertNotSame('135790', $fresh->app_pin_hash);
        $this->assertTrue(Hash::check('135790', (string) $fresh->app_pin_hash));

        // Verifikasi PIN salah -> 422, benar -> 200
        $this->withToken($token)
            ->postJson('/api/v1/auth/verify-pin', ['pin' => '000000'])
            ->assertStatus(422);
        $this->withToken($token)
            ->postJson('/api/v1/auth/verify-pin', ['pin' => '135790'])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Hapus / nonaktifkan PIN
        $this->withToken($token)
            ->deleteJson('/api/v1/auth/pin')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.has_app_pin', false);

        $this->assertNull($user->fresh()->app_pin_hash);
    }
}
