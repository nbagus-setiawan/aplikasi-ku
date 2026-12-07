<?php

namespace Tests\Feature\Api;

use App\Models\Pengurus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseGApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_super_gets_403_on_admin_super_endpoints(): void
    {
        $bendahara = User::factory()->create([
            'role' => User::ROLE_BENDAHARA,
            'is_active' => true,
        ]);
        $token = $bendahara->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/users')
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');

        $this->withToken($token)->getJson('/api/v1/santri')
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');

        $this->withToken($token)->getJson('/api/v1/bantuan/threads')
            ->assertStatus(403);

        $this->withToken($token)->getJson('/api/v1/laporan-bulanan?scope=semua')
            ->assertStatus(403);
    }

    public function test_inactive_user_rejected_on_login_and_api_requests(): void
    {
        $uks = User::factory()->create([
            'email' => 'uks@alfalah.test',
            'password' => bcrypt('rahasia123'),
            'role' => User::ROLE_PETUGAS_UKS,
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'uks@alfalah.test',
            'password' => 'rahasia123',
        ])->assertStatus(403)
            ->assertJsonPath('code', 'ACCOUNT_INACTIVE');

        $token = $uks->createToken('old')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('code', 'ACCOUNT_INACTIVE');
    }

    public function test_admin_super_user_management_7_roles_and_security(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_SUPER,
        ]);
        $token = $admin->createToken('admin')->plainTextToken;

        $createRes = $this->withToken($token)->postJson('/api/v1/users', [
            'name' => 'Ketua Satu',
            'email' => 'ketua1@alfalah.test',
            'role' => User::ROLE_KETUA_1,
            'jabatan_tampil' => 'Ketua I Bidang Pendidikan',
            'password' => 'PasswordKuat123!',
        ]);
        $createRes->assertStatus(201)
            ->assertJsonPath('user.role', 'ketua_1');

        $newId = $createRes->json('user.id');

        $this->withToken($token)->putJson("/api/v1/users/{$newId}", [
            'name' => 'Ketua Satu Diubah',
            'email' => 'ketua1@alfalah.test',
            'role' => User::ROLE_KETUA_2,
            'is_active' => true,
        ])->assertOk()->assertJsonPath('user.role', 'ketua_2');

        $this->withToken($token)->postJson("/api/v1/users/{$newId}/reset-password", [
            'password' => 'BaruPassword123!',
            'password_confirmation' => 'BaruPassword123!',
        ])->assertOk();

        $this->withToken($token)->patchJson("/api/v1/users/{$newId}/toggle-active")
            ->assertOk()
            ->assertJsonPath('user.is_active', false);

        Pengurus::create([
            'nama' => 'Ustadz Fauzan',
            'jabatan' => 'Kepala Sekretariat & Tata Usaha',
            'divisi' => 'Sekretariat',
            'is_aktif' => true,
        ]);

        $this->withToken($token)->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonPath('pengurus_options.0.nama', 'Ustadz Fauzan')
            ->assertJsonPath('jabatan_options.0', 'Kepala Sekretariat & Tata Usaha');

        // Tidak boleh hapus diri sendiri
        $this->withToken($token)->deleteJson("/api/v1/users/{$admin->id}")
            ->assertStatus(422);

        $this->withToken($token)->deleteJson("/api/v1/users/{$newId}")
            ->assertOk();
    }

    private function asToken(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_laporan_bulanan_submit_and_admin_review(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER]);
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $ketua = User::factory()->create(['role' => User::ROLE_KETUA_UMUM]);
        $ketuaToken = $ketua->createToken('ketua')->plainTextToken;

        $createRes = $this->asToken($ketuaToken)->post('/api/v1/laporan-bulanan', [
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Evaluasi Bulanan Ketua Umum',
            'ringkasan_kegiatan' => 'Monitoring rapat pengurus berjalan baik.',
            'kendala' => 'Jadwal bentrok menjelang ujian.',
            'status' => 'draft',
            'lampiran' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201)->assertJsonPath('laporan.status', 'draft');
        $id = $createRes->json('laporan.id');

        $this->asToken($ketuaToken)->postJson("/api/v1/laporan-bulanan/{$id}/kirim")
            ->assertOk()
            ->assertJsonPath('laporan.status', 'terkirim');

        // Ketua Umum tidak boleh meninjau laporan sendiri (403)
        $this->asToken($ketuaToken)->postJson("/api/v1/laporan-bulanan/{$id}/tinjau", [
            'status' => 'disetujui',
        ])->assertStatus(403);

        // Admin Super melihat semua laporan dengan filter bulan & tahun serta menyetujui
        $this->asToken($adminToken)->getJson('/api/v1/laporan-bulanan?scope=semua&bulan=12&tahun=2026')
            ->assertOk()
            ->assertJsonPath('laporans.0.id', $id)
            ->assertJsonPath('laporans.0.lampiran_ext', 'pdf')
            ->assertJsonStructure(['laporans' => [['lampiran_nama', 'lampiran_ext', 'lampiran_preview_urls']]]);

        // Unggah lampiran gambar harus langsung menyediakan URL pratinjau inline
        $imgCreate = $this->asToken($ketuaToken)->post('/api/v1/laporan-bulanan', [
            'bulan' => 11,
            'tahun' => 2026,
            'judul' => 'Laporan Foto Kegiatan',
            'ringkasan_kegiatan' => 'Dokumentasi kegiatan santri.',
            'kendala' => 'Cuaca mendung saat kegiatan berlangsung.',
            'status' => 'terkirim',
            'lampiran' => UploadedFile::fake()->image('kegiatan.png', 600, 400),
        ], ['Accept' => 'application/json']);
        $imgCreate->assertStatus(201)
            ->assertJsonPath('laporan.lampiran_ext', 'png')
            ->assertJsonCount(1, 'laporan.lampiran_preview_urls');

        $this->asToken($adminToken)->postJson("/api/v1/laporan-bulanan/{$id}/tinjau", [
            'status' => 'disetujui',
            'catatan_admin' => 'Lengkap dan diterima.',
        ])->assertOk()->assertJsonPath('laporan.status', 'disetujui');

        $this->asToken($ketuaToken)->get("/api/v1/laporan-bulanan/{$id}/lampiran")
            ->assertOk();

        // Sekretaris (admin_super) dapat menghapus laporan meskipun sudah disetujui
        $this->asToken($adminToken)->deleteJson("/api/v1/laporan-bulanan/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_bantuan_chat_and_custom_403_svg_view(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER]);
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS_UKS]);
        $petugasToken = $petugas->createToken('uks')->plainTextToken;

        // Pengguna kirim pesan bantuan
        $this->asToken($petugasToken)->postJson('/api/v1/bantuan', [
            'pesan' => 'Halo Sekretaris, stok kertas UKS menipis.',
        ])->assertStatus(201);

        // Admin cek unread count -> 1
        $this->asToken($adminToken)->getJson('/api/v1/bantuan/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_bantuan', 1);

        // Admin buka thread & balas
        $this->asToken($adminToken)->getJson("/api/v1/bantuan/threads/{$petugas->id}")
            ->assertOk()
            ->assertJsonCount(1, 'messages');

        $this->asToken($adminToken)->postJson("/api/v1/bantuan/threads/{$petugas->id}", [
            'pesan' => 'Siap, segera kami cetak 100 lembar baru.',
        ])->assertStatus(201);

        // Pengguna cek unread -> 1
        $this->asToken($petugasToken)->getJson('/api/v1/bantuan/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_bantuan', 1);

        // Verifikasi view errors.403 custom ber-SVG
        $viewHtml = view('errors.403', ['exception' => null])->render();
        $this->assertStringContainsString('<svg', $viewHtml);
        $this->assertStringContainsString('KODE 403', $viewHtml);
    }

    public function test_dashboard_memuat_aktivitas_lintas_modul_dan_tren_presensi_korlap(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER]);
        $bendahara = User::factory()->create([
            'name' => 'Bendahara Pondok',
            'role' => User::ROLE_BENDAHARA,
        ]);

        $bendaharaToken = $bendahara->createToken('bendahara')->plainTextToken;
        $adminToken = $admin->createToken('admin')->plainTextToken;

        // Bendahara kirim laporan bulanan dan pesan bantuan
        $this->asToken($bendaharaToken)->postJson('/api/v1/laporan-bulanan', [
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Kas Desember 2026',
            'ringkasan_kegiatan' => 'Rekap pemasukan dan pengeluaran kas Desember.',
            'kendala' => 'Ada beberapa kwitansi menyusul.',
            'status' => 'terkirim',
        ])->assertStatus(201);

        $this->asToken($bendaharaToken)->postJson('/api/v1/bantuan', [
            'pesan' => 'Mohon cek laporan Desember.',
        ])->assertStatus(201);

        // Buat catatan presensi korlap hari ini
        $petugas = \App\Models\AbsensiPetugas::create([
            'nama' => 'Korlap Uji',
            'jabatan' => 'Koordinator Sholat',
            'aktif' => true,
        ]);
        \App\Models\AbsensiSholat::create([
            'tanggal' => now()->toDateString(),
            'waktu_sholat' => 'subuh',
            'petugas_id' => $petugas->id,
            'jam_absen' => '04:45:00',
            'status' => 'hadir',
            'kategori_waktu' => 'tepat_waktu',
        ]);

        $res = $this->asToken($adminToken)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'tren_presensi_korlap' => [
                    '*' => ['label', 'hari', 'hadir', 'izin_sakit', 'alfa'],
                ],
                'aktivitas_terbaru' => [
                    '*' => ['uid', 'target_id', 'tipe', 'label_tipe', 'judul', 'subjudul', 'waktu', 'status'],
                ],
            ]);

        $korlapTrend = $res->json('tren_presensi_korlap');
        $this->assertCount(7, $korlapTrend);
        $this->assertSame(1, $korlapTrend[6]['hadir']);

        $aktivitas = collect($res->json('aktivitas_terbaru'));
        $this->assertTrue($aktivitas->contains('tipe', 'laporan_bulanan'));
        $this->assertFalse($aktivitas->contains('tipe', 'bantuan'));

        $this->asToken($adminToken)->getJson('/api/v1/dashboard?limit_aktivitas=30')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_pengguna_dapat_unggah_dan_hapus_foto_profil(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER]);
        $token = $user->createToken('mobile')->plainTextToken;

        $foto = UploadedFile::fake()->image('profil.jpg', 300, 300);

        $uploadRes = $this->asToken($token)->post('/api/v1/auth/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'foto' => $foto,
        ], ['Accept' => 'application/json']);

        $uploadRes->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($uploadRes->json('user.foto_url'));
        $savedPath = $user->fresh()->foto;
        $this->assertNotNull($savedPath);
        Storage::disk('public')->assertExists($savedPath);

        $deleteRes = $this->asToken($token)->putJson('/api/v1/auth/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'hapus_foto' => true,
        ]);

        $deleteRes->assertOk()
            ->assertJsonPath('user.foto_url', null);
        Storage::disk('public')->assertMissing($savedPath);
    }
}
