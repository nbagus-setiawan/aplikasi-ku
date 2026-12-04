<?php

namespace Tests\Feature\Api;

use App\Models\Notifikasi;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_super_ditolak_mengubah_atau_menghapus_notifikasi_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER, 'is_active' => true]);
        $petugasUks = User::factory()->create(['role' => User::ROLE_PETUGAS_UKS, 'is_active' => true]);

        $notif = Notifikasi::create([
            'judul' => 'Notifikasi Admin',
            'pesan' => 'Pesan rahasia admin',
            'tipe' => 'info',
            'is_dibaca' => false,
        ]);

        $uksToken = $petugasUks->createToken('uks')->plainTextToken;

        $this->withToken($uksToken)
            ->patchJson("/api/v1/notifikasi/{$notif->id}/baca")
            ->assertForbidden();

        $this->withToken($uksToken)
            ->postJson('/api/v1/notifikasi/baca-semua')
            ->assertForbidden();

        $this->withToken($uksToken)
            ->deleteJson("/api/v1/notifikasi/{$notif->id}")
            ->assertForbidden();

        $this->assertFalse($notif->fresh()->is_dibaca);

        // Admin Super tetap bisa mengelola notifikasi
        $this->app['auth']->forgetGuards();
        $adminToken = $admin->createToken('admin')->plainTextToken;

        $this->withToken($adminToken)
            ->patchJson("/api/v1/notifikasi/{$notif->id}/baca")
            ->assertOk();

        $this->assertTrue($notif->fresh()->is_dibaca);
    }

    public function test_lampiran_dokumen_memeriksa_izin_modul_pengguna(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER, 'is_active' => true]);
        $petugasUks = User::factory()->create(['role' => User::ROLE_PETUGAS_UKS, 'is_active' => true]);
        $ketuaUmum = User::factory()->create(['role' => User::ROLE_KETUA_UMUM, 'is_active' => true]);

        $suratMasuk = SuratMasuk::create([
            'no_agenda' => 'SM-TEST-001',
            'no_surat' => '001/EXT/2026',
            'tgl_surat' => now()->toDateString(),
            'tgl_diterima' => now()->toDateString(),
            'pengirim' => 'Instansi Uji',
            'perihal' => 'Uji Izin Lampiran',
            'user_id' => $admin->id,
        ]);

        // Petugas UKS tidak punya akses baca maupun tulis surat masuk
        $uksToken = $petugasUks->createToken('uks')->plainTextToken;
        $this->withToken($uksToken)
            ->getJson("/api/v1/dokumen-lampiran/surat-masuk/{$suratMasuk->id}")
            ->assertForbidden();

        $this->withToken($uksToken)
            ->postJson("/api/v1/dokumen-lampiran/surat-masuk/{$suratMasuk->id}", [
                'lampiran_berkas' => [UploadedFile::fake()->create('lampiran.pdf', 100, 'application/pdf')],
            ])
            ->assertForbidden();

        // Ketua Umum punya akses baca surat masuk, tetapi tidak boleh unggah lampiran
        $this->app['auth']->forgetGuards();
        $ketuaToken = $ketuaUmum->createToken('ketua')->plainTextToken;
        $this->withToken($ketuaToken)
            ->getJson("/api/v1/dokumen-lampiran/surat-masuk/{$suratMasuk->id}")
            ->assertOk();

        $this->withToken($ketuaToken)
            ->postJson("/api/v1/dokumen-lampiran/surat-masuk/{$suratMasuk->id}", [
                'lampiran_berkas' => [UploadedFile::fake()->create('lampiran.pdf', 100, 'application/pdf')],
            ])
            ->assertForbidden();

        // Admin Super boleh unggah lampiran
        $this->app['auth']->forgetGuards();
        $adminToken = $admin->createToken('admin')->plainTextToken;
        $this->withToken($adminToken)
            ->postJson("/api/v1/dokumen-lampiran/surat-masuk/{$suratMasuk->id}", [
                'lampiran_berkas' => [UploadedFile::fake()->create('lampiran.pdf', 100, 'application/pdf')],
            ])
            ->assertCreated();
    }
}
