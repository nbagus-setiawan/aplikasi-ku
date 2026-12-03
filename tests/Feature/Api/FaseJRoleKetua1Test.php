<?php

namespace Tests\Feature\Api;

use App\Models\Agenda;
use App\Models\Arsip;
use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseJRoleKetua1Test extends TestCase
{
    use RefreshDatabase;

    public function test_ketua_1_permissions_via_auth_me_and_dashboard(): void
    {
        $ketua1 = User::factory()->create([
            'role' => User::ROLE_KETUA_1,
            'is_active' => true,
        ]);
        $token = $ketua1->createToken('ketua1-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role', 'ketua_1')
            ->assertJsonPath('user.permissions.absensi_sholat', false)
            ->assertJsonPath('user.permissions.absensi_sholat_read', true)
            ->assertJsonPath('user.permissions.agenda', true)
            ->assertJsonPath('user.permissions.agenda_read', true)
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
            ->assertJsonPath('success', true);
    }

    public function test_ketua_1_hanya_melihat_pengurus_di_bawah_naungannya(): void
    {
        $ketua1 = User::factory()->create([
            'role' => User::ROLE_KETUA_1,
            'is_active' => true,
        ]);

        $ubudiyah = Pengurus::create([
            'nama' => 'Ahmad Ubudiyah',
            'jabatan' => 'Koordinator',
            'divisi' => 'Sie. Ubudiyah',
            'is_aktif' => true,
        ]);
        $pendidikan = Pengurus::create([
            'nama' => 'Budi Pendidikan',
            'jabatan' => 'Anggota',
            'divisi' => 'Pendidikan',
            'is_aktif' => true,
        ]);
        $khitobiah = Pengurus::create([
            'nama' => 'Candra Khitobiah',
            'jabatan' => 'Koordinator Khitobiah',
            'divisi' => 'Dakwah',
            'is_aktif' => true,
        ]);
        $berjanzi = Pengurus::create([
            'nama' => 'Dedi Manaqib',
            'jabatan' => 'Anggota',
            'divisi' => 'Berjanzi & Manaqib',
            'is_aktif' => true,
        ]);
        $luarScope = Pengurus::create([
            'nama' => 'Eko Bendahara',
            'jabatan' => 'Bendahara Umum',
            'divisi' => 'Keuangan',
            'is_aktif' => true,
        ]);

        $token = $ketua1->createToken('ketua1-test')->plainTextToken;

        $res = $this->withToken($token)->getJson('/api/v1/pengurus')->assertOk();
        $ids = collect($res->json('penguruses'))->pluck('id')->all();

        $this->assertContains($ubudiyah->id, $ids);
        $this->assertContains($pendidikan->id, $ids);
        $this->assertContains($khitobiah->id, $ids);
        $this->assertContains($berjanzi->id, $ids);
        $this->assertNotContains($luarScope->id, $ids);
        $this->assertSame(4, $res->json('ringkasan.total_semua'));

        $this->withToken($token)->getJson("/api/v1/pengurus/{$ubudiyah->id}")->assertOk();
        $this->withToken($token)->getJson("/api/v1/pengurus/{$luarScope->id}")->assertForbidden();

        // Pengurus write diblokir
        $this->withToken($token)->postJson('/api/v1/pengurus', ['nama' => 'X'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/pengurus/{$ubudiyah->id}")->assertForbidden();
    }

    public function test_ketua_1_kelola_agenda_absensi_sholat_santri_minimal_dan_laporan_per_bidang(): void
    {
        $ketua1 = User::factory()->create([
            'role' => User::ROLE_KETUA_1,
            'is_active' => true,
        ]);
        $santri = Santri::create([
            'nis' => '2026101',
            'nama' => 'Zaki Santri',
            'alamat' => 'Rahasia',
            'nama_wali' => 'Wali Zaki',
            'kelas' => 'XII A',
            'kamar' => 'Al-Faruq 02',
            'status' => 'aktif',
        ]);

        $token = $ketua1->createToken('ketua1-test')->plainTextToken;

        // Santri minimal (Nama, NIS, Status, Kelas, Kamar)
        $this->withToken($token)->getJson('/api/v1/santri')
            ->assertOk()
            ->assertJsonPath('santris.0.nis', '2026101')
            ->assertJsonPath('santris.0.kelas', 'XII A')
            ->assertJsonPath('santris.0.kamar', 'Al-Faruq 02')
            ->assertJsonPath('santris.0.alamat', null)
            ->assertJsonPath('santris.0.nama_wali', null);
        $this->withToken($token)->postJson('/api/v1/santri', ['nis' => '999', 'nama' => 'X'])->assertForbidden();

        // Kelola Agenda
        $createAgenda = $this->withToken($token)->postJson('/api/v1/agenda', [
            'judul' => 'Latihan Khitobiah Malam Jumat',
            'mulai' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDays(2)->addHour()->format('Y-m-d H:i:s'),
            'lokasi' => 'Aula Utama',
            'status' => 'rencana',
        ])->assertCreated();
        $agendaId = $createAgenda->json('agenda.id');
        $this->withToken($token)->putJson("/api/v1/agenda/{$agendaId}", [
            'judul' => 'Latihan Khitobiah & Berjanzi',
            'mulai' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDays(2)->addHour()->format('Y-m-d H:i:s'),
            'lokasi' => 'Aula Utama',
            'status' => 'rencana',
        ])->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/agenda/{$agendaId}")->assertOk();

        // Absensi Sholat baca saja (GET & PDF ok, write 403)
        $this->withToken($token)->getJson('/api/v1/absensi-sholat')->assertOk();
        $this->withToken($token)->get('/api/v1/absensi-sholat/cetak-harian')->assertOk();
        $this->withToken($token)->putJson('/api/v1/absensi-sholat/jadwal', [])->assertForbidden();

        // Laporan Bulanan per bidang atas nama Ketua 1 pada bulan & tahun sama (kendala wajib)
        $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Ubudiyah',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Tanpa Kendala',
            'ringkasan_kegiatan' => 'Test validasi kendala.',
        ])->assertStatus(422);

        $lap1 = $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Ubudiyah',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Bidang Sie. Ubudiyah',
            'ringkasan_kegiatan' => 'Sholat berjamaah berjalan tertib.',
            'kendala' => 'Beberapa santri terlambat sholat subuh.',
            'status' => 'terkirim',
        ])->assertCreated()
            ->assertJsonPath('laporan.bidang', 'Sie. Ubudiyah');

        $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Pendidikan',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Bidang Sie. Pendidikan',
            'ringkasan_kegiatan' => 'KBM diniyah berjalan lancar.',
            'kendala' => 'Perlu tambahan papan tulis kelas 1B.',
            'status' => 'terkirim',
        ])->assertCreated()
            ->assertJsonPath('laporan.bidang', 'Sie. Pendidikan');

        // Ketua 1 tidak boleh meninjau laporan
        $lap1Id = $lap1->json('laporan.id');
        $this->withToken($token)->postJson("/api/v1/laporan-bulanan/{$lap1Id}/tinjau", [
            'status' => 'disetujui',
        ])->assertForbidden();

        // Modul di luar wewenang tetap 403
        $this->withToken($token)->getJson('/api/v1/bendahara')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/surat-masuk')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/surat-keluar')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/surat-uks')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/laporan')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/users')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/pengaturan')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/pengumuman')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/halaman/beranda')->assertForbidden();

        // Arsip foto dokumentasi kegiatan (hanya foto, tidak bisa PDF/Word, hanya ubah/hapus milik sendiri)
        Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER, 'is_active' => true]);
        $arsipAdmin = Arsip::create([
            'judul' => 'Arsip Resmi Sekretaris',
            'kategori' => 'SK & Keputusan',
            'tahun' => 2026,
            'file' => 'arsip/resmi.pdf',
            'user_id' => $admin->id,
        ]);

        $this->withToken($token)->post('/api/v1/arsip', [
            'judul' => 'Upload PDF Ditolak',
            'kategori' => 'Dokumentasi Kegiatan',
            'tahun' => 2026,
            'file' => UploadedFile::fake()->create('dokumen.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $arsipFoto = $this->withToken($token)->post('/api/v1/arsip', [
            'judul' => 'Dokumentasi Khitobiah',
            'kategori' => 'Dokumentasi Kegiatan',
            'tahun' => 2026,
            'file' => UploadedFile::fake()->image('kegiatan.jpg', 400, 300),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('arsip.file_ext', 'jpg');

        $arsipFotoId = $arsipFoto->json('arsip.id');
        $this->withToken($token)->getJson('/api/v1/arsip')->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/arsip/{$arsipFotoId}")->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/arsip/{$arsipAdmin->id}")->assertForbidden();
    }
}
