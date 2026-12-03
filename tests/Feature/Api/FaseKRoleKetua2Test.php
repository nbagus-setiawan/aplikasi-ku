<?php

namespace Tests\Feature\Api;

use App\Models\Arsip;
use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseKRoleKetua2Test extends TestCase
{
    use RefreshDatabase;

    public function test_ketua_2_permissions_via_auth_me_and_dashboard(): void
    {
        $ketua2 = User::factory()->create([
            'role' => User::ROLE_KETUA_2,
            'is_active' => true,
        ]);
        $token = $ketua2->createToken('ketua2-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role', 'ketua_2')
            ->assertJsonPath('user.permissions.absensi_sholat', true)
            ->assertJsonPath('user.permissions.absensi_sholat_read', true)
            ->assertJsonPath('user.permissions.agenda', true)
            ->assertJsonPath('user.permissions.agenda_read', true)
            ->assertJsonPath('user.permissions.arsip', true)
            ->assertJsonPath('user.permissions.santri_read', true)
            ->assertJsonPath('user.permissions.santri', false)
            ->assertJsonPath('user.permissions.pengurus_read', true)
            ->assertJsonPath('user.permissions.pengurus', false)
            ->assertJsonPath('user.permissions.tinjau_laporan_bulanan', false)
            ->assertJsonPath('user.permissions.bendahara', false)
            ->assertJsonPath('user.permissions.bendahara_read', false)
            ->assertJsonPath('user.permissions.surat_masuk_read', false)
            ->assertJsonPath('user.permissions.kelola_pengguna', false);

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['tren_presensi_korlap']);
    }

    public function test_ketua_2_hanya_melihat_pengurus_di_bawah_naungannya(): void
    {
        $ketua2 = User::factory()->create([
            'role' => User::ROLE_KETUA_2,
            'is_active' => true,
        ]);

        $jamaah = Pengurus::create([
            'nama' => 'Fauzan Jamaah',
            'jabatan' => 'Koordinator',
            'divisi' => 'Sie. Jamaah',
            'is_aktif' => true,
        ]);
        $keamanan = Pengurus::create([
            'nama' => 'Gilang Keamanan',
            'jabatan' => 'Anggota',
            'divisi' => 'Sie. Keamanan',
            'is_aktif' => true,
        ]);
        $kebersihan = Pengurus::create([
            'nama' => 'Hasan Kebersihan',
            'jabatan' => 'Koordinator',
            'divisi' => 'Kebersihan',
            'is_aktif' => true,
        ]);
        $luarScope = Pengurus::create([
            'nama' => 'Ahmad Ubudiyah',
            'jabatan' => 'Koordinator',
            'divisi' => 'Sie. Ubudiyah',
            'is_aktif' => true,
        ]);

        $token = $ketua2->createToken('ketua2-test')->plainTextToken;

        $res = $this->withToken($token)->getJson('/api/v1/pengurus')->assertOk();
        $ids = collect($res->json('penguruses'))->pluck('id')->all();

        $this->assertContains($jamaah->id, $ids);
        $this->assertContains($keamanan->id, $ids);
        $this->assertContains($kebersihan->id, $ids);
        $this->assertNotContains($luarScope->id, $ids);
        $this->assertSame(3, $res->json('ringkasan.total_semua'));

        $this->withToken($token)->getJson("/api/v1/pengurus/{$jamaah->id}")->assertOk();
        $this->withToken($token)->getJson("/api/v1/pengurus/{$luarScope->id}")->assertForbidden();

        // Pengurus write diblokir
        $this->withToken($token)->postJson('/api/v1/pengurus', ['nama' => 'X'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/pengurus/{$jamaah->id}")->assertForbidden();
    }

    public function test_ketua_2_kelola_absensi_sholat_agenda_santri_minimal_dan_laporan_per_bidang(): void
    {
        $ketua2 = User::factory()->create([
            'role' => User::ROLE_KETUA_2,
            'is_active' => true,
        ]);
        Santri::create([
            'nis' => '2026201',
            'nama' => 'Rafi Santri',
            'alamat' => 'Rahasia',
            'nama_wali' => 'Wali Rafi',
            'kelas' => 'XI B',
            'kamar' => 'Al-Kautsar 01',
            'status' => 'aktif',
        ]);

        $token = $ketua2->createToken('ketua2-test')->plainTextToken;

        // Santri minimal (Nama, NIS, Status, Kelas, Kamar)
        $this->withToken($token)->getJson('/api/v1/santri')
            ->assertOk()
            ->assertJsonPath('santris.0.nis', '2026201')
            ->assertJsonPath('santris.0.kelas', 'XI B')
            ->assertJsonPath('santris.0.kamar', 'Al-Kautsar 01')
            ->assertJsonPath('santris.0.alamat', null)
            ->assertJsonPath('santris.0.nama_wali', null);
        $this->withToken($token)->postJson('/api/v1/santri', ['nis' => '999', 'nama' => 'X'])->assertForbidden();

        // Kelola Agenda
        $createAgenda = $this->withToken($token)->postJson('/api/v1/agenda', [
            'judul' => 'Kerja Bakti Jumat Bersih',
            'mulai' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDays(2)->addHour()->format('Y-m-d H:i:s'),
            'lokasi' => 'Halaman Pondok',
            'status' => 'rencana',
        ])->assertCreated();
        $agendaId = $createAgenda->json('agenda.id');
        $this->withToken($token)->putJson("/api/v1/agenda/{$agendaId}", [
            'judul' => 'Kerja Bakti & Penertiban Kamar',
            'mulai' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDays(2)->addHour()->format('Y-m-d H:i:s'),
            'lokasi' => 'Halaman Pondok',
            'status' => 'rencana',
        ])->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/agenda/{$agendaId}")->assertOk();

        // Kelola Penuh Absensi Sholat (GET, PDF, dan write petugas)
        $this->withToken($token)->getJson('/api/v1/absensi-sholat')->assertOk();
        $this->withToken($token)->get('/api/v1/absensi-sholat/cetak-harian')->assertOk();
        $this->withToken($token)->postJson('/api/v1/absensi-sholat/petugas', [
            'nama' => 'Ust. Korlap Baru',
            'bagian' => 'koordinator',
            'status' => 'aktif',
            'jadwal_sholat' => ['subuh', 'maghrib'],
        ])->assertCreated();

        // Laporan Bulanan per bidang atas nama Ketua 2 pada bulan & tahun sama (kendala wajib)
        $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Jamaah',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Tanpa Kendala',
            'ringkasan_kegiatan' => 'Test validasi kendala.',
        ])->assertStatus(422);

        $lap1 = $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Jamaah',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Bidang Sie. Jamaah',
            'ringkasan_kegiatan' => 'Absensi jamaah 5 waktu berjalan tertib.',
            'kendala' => 'Beberapa korlap perlu pergantian jadwal piket.',
            'status' => 'terkirim',
        ])->assertCreated()
            ->assertJsonPath('laporan.bidang', 'Sie. Jamaah');

        $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Kebersihan',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Bidang Sie. Kebersihan',
            'ringkasan_kegiatan' => 'Kebersihan asrama dan masjid terjaga.',
            'kendala' => 'Perlu tambahan tempat sampah di lantai 2.',
            'status' => 'terkirim',
        ])->assertCreated()
            ->assertJsonPath('laporan.bidang', 'Sie. Kebersihan');

        // Ketua 2 tidak boleh meninjau laporan
        $lap1Id = $lap1->json('laporan.id');
        $this->withToken($token)->postJson("/api/v1/laporan-bulanan/{$lap1Id}/tinjau", [
            'status' => 'disetujui',
        ])->assertForbidden();

        // Modul di luar wewenang tetap 403
        $this->withToken($token)->getJson('/api/v1/bendahara')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/surat-masuk')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/surat-keluar')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/laporan')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/users')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/pengaturan')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/pengumuman')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/halaman/beranda')->assertForbidden();
    }

    public function test_ketua_2_arsip_khusus_foto_dokumentasi(): void
    {
        Storage::fake('public');

        $ketua2 = User::factory()->create([
            'role' => User::ROLE_KETUA_2,
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_SUPER,
            'is_active' => true,
        ]);

        $arsipAdmin = Arsip::create([
            'judul' => 'SK Admin',
            'kategori' => 'SK',
            'file' => 'arsip/sk-admin.pdf',
            'tahun' => 2026,
            'user_id' => $admin->id,
        ]);

        $token = $ketua2->createToken('ketua2-test')->plainTextToken;

        // Upload PDF ditolak (422), harus foto
        $this->withToken($token)->post('/api/v1/arsip', [
            'judul' => 'Dokumen PDF',
            'kategori' => 'Kebersihan',
            'tahun' => 2026,
            'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Upload foto berhasil
        $created = $this->withToken($token)->post('/api/v1/arsip', [
            'judul' => 'Foto Ro\'an Akbar',
            'kategori' => 'Kebersihan',
            'tahun' => 2026,
            'file' => UploadedFile::fake()->image('roan.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $arsipKetua2Id = $created->json('arsip.id');
        $this->assertNotNull($arsipKetua2Id);

        // Ketua 2 hanya boleh ubah/hapus arsip miliknya sendiri (arsip admin ditolak 403 saat hapus)
        $this->withToken($token)->getJson('/api/v1/arsip')->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/arsip/{$arsipAdmin->id}")->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/arsip/{$arsipKetua2Id}")->assertOk();
    }
}
