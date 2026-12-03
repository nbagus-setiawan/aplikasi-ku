<?php

namespace Tests\Feature\Api;

use App\Models\Arsip;
use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\SuratUks;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseLRoleKetua3Test extends TestCase
{
    use RefreshDatabase;

    public function test_ketua_3_permissions_via_auth_me_and_dashboard(): void
    {
        $ketua3 = User::factory()->create([
            'role' => User::ROLE_KETUA_3,
            'is_active' => true,
        ]);
        $token = $ketua3->createToken('ketua3-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role', 'ketua_3')
            ->assertJsonPath('user.permissions.absensi_sholat', false)
            ->assertJsonPath('user.permissions.absensi_sholat_read', true)
            ->assertJsonPath('user.permissions.surat_uks', false)
            ->assertJsonPath('user.permissions.surat_uks_read', true)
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

    public function test_ketua_3_hanya_melihat_pengurus_di_bawah_naungannya(): void
    {
        $ketua3 = User::factory()->create([
            'role' => User::ROLE_KETUA_3,
            'is_active' => true,
        ]);

        $olahraga = Pengurus::create([
            'nama' => 'Iqbal Olahraga',
            'jabatan' => 'Koordinator',
            'divisi' => 'Sie. Olahraga',
            'is_aktif' => true,
        ]);
        $roisKhos = Pengurus::create([
            'nama' => 'Joko Rois Khos',
            'jabatan' => 'Koordinator',
            'divisi' => 'Sie. Rois Khos',
            'is_aktif' => true,
        ]);
        $sarpras = Pengurus::create([
            'nama' => 'Kamil Sarpras',
            'jabatan' => 'Anggota',
            'divisi' => 'Sie. Sarpras',
            'is_aktif' => true,
        ]);
        $kesehatan = Pengurus::create([
            'nama' => 'Lutfi Kesehatan',
            'jabatan' => 'Koordinator',
            'divisi' => 'Sie. Kesehatan',
            'is_aktif' => true,
        ]);
        $luarScope = Pengurus::create([
            'nama' => 'Fauzan Jamaah',
            'jabatan' => 'Koordinator',
            'divisi' => 'Sie. Jamaah',
            'is_aktif' => true,
        ]);

        $token = $ketua3->createToken('ketua3-test')->plainTextToken;

        $res = $this->withToken($token)->getJson('/api/v1/pengurus')->assertOk();
        $ids = collect($res->json('penguruses'))->pluck('id')->all();

        $this->assertContains($olahraga->id, $ids);
        $this->assertContains($roisKhos->id, $ids);
        $this->assertContains($sarpras->id, $ids);
        $this->assertContains($kesehatan->id, $ids);
        $this->assertNotContains($luarScope->id, $ids);
        $this->assertSame(4, $res->json('ringkasan.total_semua'));

        $this->withToken($token)->getJson("/api/v1/pengurus/{$kesehatan->id}")->assertOk();
        $this->withToken($token)->getJson("/api/v1/pengurus/{$luarScope->id}")->assertForbidden();

        // Pengurus write diblokir
        $this->withToken($token)->postJson('/api/v1/pengurus', ['nama' => 'X'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/pengurus/{$kesehatan->id}")->assertForbidden();
    }

    public function test_ketua_3_baca_uks_dan_absensi_sholat_kelola_agenda_santri_minimal_dan_laporan_per_bidang(): void
    {
        $ketua3 = User::factory()->create([
            'role' => User::ROLE_KETUA_3,
            'is_active' => true,
        ]);
        $santri = Santri::create([
            'nis' => '2026301',
            'nama' => 'Naufal Santri',
            'alamat' => 'Rahasia',
            'nama_wali' => 'Wali Naufal',
            'kelas' => 'X C',
            'kamar' => 'Al-Ikhlas 03',
            'status' => 'aktif',
        ]);
        $uks = SuratUks::create([
            'nomor_surat' => 'UKS-2026-0001',
            'kode_verifikasi' => 'VERIF-UKS-001',
            'jenis' => 'sakit',
            'tanggal_cetak' => now()->toDateString(),
            'tanggal_pembelian' => now()->toDateString(),
            'santri_id' => $santri->id,
            'nama_santri' => $santri->nama,
            'kelas' => $santri->kelas,
            'asrama' => $santri->kamar,
            'diagnosa' => 'Demam ringan',
            'status' => 'terjual',
            'status_pembayaran' => 'lunas',
            'harga' => 5000,
        ]);

        $token = $ketua3->createToken('ketua3-test')->plainTextToken;

        // Santri minimal (Nama, NIS, Status, Kelas, Kamar)
        $this->withToken($token)->getJson('/api/v1/santri?per_page=200')
            ->assertOk()
            ->assertJsonPath('santris.0.nis', '2026301')
            ->assertJsonPath('santris.0.kelas', 'X C')
            ->assertJsonPath('santris.0.kamar', 'Al-Ikhlas 03')
            ->assertJsonPath('santris.0.alamat', null)
            ->assertJsonPath('santris.0.nama_wali', null);
        $this->withToken($token)->postJson('/api/v1/santri', ['nis' => '999', 'nama' => 'X'])->assertForbidden();

        // Surat UKS baca saja (GET & PDF ok, write 403)
        $this->withToken($token)->getJson('/api/v1/surat-uks')->assertOk();
        $this->withToken($token)->getJson('/api/v1/surat-uks/stats')->assertOk();
        $this->withToken($token)->getJson("/api/v1/surat-uks/{$uks->id}")->assertOk();
        $this->withToken($token)->get("/api/v1/surat-uks/{$uks->id}/cetak")->assertOk();
        $this->withToken($token)->postJson('/api/v1/surat-uks', ['nama_santri' => 'X'])->assertForbidden();

        // Absensi Sholat baca saja (GET & PDF ok, write 403)
        $this->withToken($token)->getJson('/api/v1/absensi-sholat')->assertOk();
        $this->withToken($token)->get('/api/v1/absensi-sholat/cetak-harian')->assertOk();
        $this->withToken($token)->putJson('/api/v1/absensi-sholat/jadwal', [])->assertForbidden();

        // Kelola Agenda
        $createAgenda = $this->withToken($token)->postJson('/api/v1/agenda', [
            'judul' => 'Turnamen Futsal Antar Kamar',
            'mulai' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDays(3)->addHour()->format('Y-m-d H:i:s'),
            'lokasi' => 'Lapangan Pondok',
            'status' => 'rencana',
        ])->assertCreated();
        $agendaId = $createAgenda->json('agenda.id');
        $this->withToken($token)->putJson("/api/v1/agenda/{$agendaId}", [
            'judul' => 'Turnamen Futsal & Pemeriksaan UKS',
            'mulai' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'selesai' => now()->addDays(3)->addHour()->format('Y-m-d H:i:s'),
            'lokasi' => 'Lapangan Pondok',
            'status' => 'rencana',
        ])->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/agenda/{$agendaId}")->assertOk();

        // Laporan Bulanan per bidang atas nama Ketua 3 pada bulan & tahun sama (kendala wajib)
        $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Olahraga',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Tanpa Kendala',
            'ringkasan_kegiatan' => 'Test validasi kendala.',
        ])->assertStatus(422);

        $lap1 = $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Olahraga',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Bidang Sie. Olahraga',
            'ringkasan_kegiatan' => 'Latihan rutin futsal dan senam pagi.',
            'kendala' => 'Bola futsal perlu penggantian 2 unit.',
            'status' => 'terkirim',
        ])->assertCreated()
            ->assertJsonPath('laporan.bidang', 'Sie. Olahraga');

        $this->withToken($token)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Kesehatan',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Bidang Sie. Kesehatan',
            'ringkasan_kegiatan' => 'Pemeriksaan kesehatan santri berkala.',
            'kendala' => 'Stok obat demam menipis.',
            'status' => 'terkirim',
        ])->assertCreated()
            ->assertJsonPath('laporan.bidang', 'Sie. Kesehatan');

        // Ketua 3 tidak boleh meninjau laporan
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

    public function test_ketua_3_arsip_khusus_foto_dokumentasi(): void
    {
        Storage::fake('public');

        $ketua3 = User::factory()->create([
            'role' => User::ROLE_KETUA_3,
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

        $token = $ketua3->createToken('ketua3-test')->plainTextToken;

        $this->withToken($token)->post('/api/v1/arsip', [
            'judul' => 'Dokumen PDF',
            'kategori' => 'Sie. Sarpras',
            'tahun' => 2026,
            'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $created = $this->withToken($token)->post('/api/v1/arsip', [
            'judul' => 'Foto Perbaikan Sarpras',
            'kategori' => 'Sie. Sarpras',
            'tahun' => 2026,
            'file' => UploadedFile::fake()->image('sarpras.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $arsipKetua3Id = $created->json('arsip.id');
        $this->assertNotNull($arsipKetua3Id);

        $this->withToken($token)->getJson('/api/v1/arsip')->assertOk();
        $this->withToken($token)->deleteJson("/api/v1/arsip/{$arsipAdmin->id}")->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/arsip/{$arsipKetua3Id}")->assertOk();
    }
}
