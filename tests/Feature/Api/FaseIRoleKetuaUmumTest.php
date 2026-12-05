<?php

namespace Tests\Feature\Api;

use App\Models\Agenda;
use App\Models\KategoriSurat;
use App\Models\KasTransaksi;
use App\Models\LaporanBulanan;
use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratUks;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaseIRoleKetuaUmumTest extends TestCase
{
    use RefreshDatabase;

    public function test_ketua_umum_permissions_via_auth_me_and_dashboard(): void
    {
        $ketua = User::factory()->create([
            'role' => User::ROLE_KETUA_UMUM,
            'is_active' => true,
        ]);
        $token = $ketua->createToken('ketua-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role', 'ketua_umum')
            ->assertJsonPath('user.permissions.santri', false)
            ->assertJsonPath('user.permissions.santri_read', true)
            ->assertJsonPath('user.permissions.pengurus', false)
            ->assertJsonPath('user.permissions.pengurus_read', true)
            ->assertJsonPath('user.permissions.surat_masuk', false)
            ->assertJsonPath('user.permissions.surat_masuk_read', true)
            ->assertJsonPath('user.permissions.surat_keluar', false)
            ->assertJsonPath('user.permissions.surat_keluar_read', true)
            ->assertJsonPath('user.permissions.surat_uks', false)
            ->assertJsonPath('user.permissions.surat_uks_read', true)
            ->assertJsonPath('user.permissions.agenda', false)
            ->assertJsonPath('user.permissions.agenda_read', true)
            ->assertJsonPath('user.permissions.bendahara', false)
            ->assertJsonPath('user.permissions.bendahara_read', true)
            ->assertJsonPath('user.permissions.laporan_rekap', true)
            ->assertJsonPath('user.permissions.tinjau_laporan_bulanan', true)
            ->assertJsonPath('user.permissions.kelola_pengguna', false)
            ->assertJsonPath('user.permissions.arsip', false)
            ->assertJsonPath('user.permissions.absensi_sholat', true);

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->withToken($token)->getJson('/api/v1/absensi-sholat')->assertOk();
    }

    public function test_ketua_umum_santri_hanya_nama_nis_status_dan_write_diblokir(): void
    {
        $ketua = User::factory()->create([
            'role' => User::ROLE_KETUA_UMUM,
            'is_active' => true,
        ]);
        $santri = Santri::create([
            'nis' => '2026001',
            'nama' => 'Ahmad Fauzi',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => '2010-05-12',
            'alamat' => 'Jl. Raya Rahasia No. 1',
            'nama_wali' => 'Bapak Hasan',
            'hp_wali' => '081234567890',
            'kamar' => 'Kamar A1',
            'kelas' => '1A',
            'tahun_masuk' => 2026,
            'status' => 'aktif',
        ]);

        $token = $ketua->createToken('ketua-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/santri')
            ->assertOk()
            ->assertJsonPath('santris.0.nis', '2026001')
            ->assertJsonPath('santris.0.nama', 'Ahmad Fauzi')
            ->assertJsonPath('santris.0.status', 'aktif')
            ->assertJsonPath('santris.0.is_minimal', true)
            ->assertJsonPath('santris.0.kelas', '1A')
            ->assertJsonPath('santris.0.kamar', 'Kamar A1')
            ->assertJsonPath('santris.0.alamat', null)
            ->assertJsonPath('santris.0.nama_wali', null)
            ->assertJsonPath('santris.0.hp_wali', null)
            ->assertJsonPath('santris.0.tempat_lahir', null)
            ->assertJsonPath('santris.0.tanggal_lahir', null)
            ->assertJsonPath('filters.list_kelas.0', '1A')
            ->assertJsonPath('filters.list_kamar.0', 'Kamar A1');

        $this->withToken($token)->getJson("/api/v1/santri/{$santri->id}")
            ->assertOk()
            ->assertJsonPath('santri.nis', '2026001')
            ->assertJsonPath('santri.nama', 'Ahmad Fauzi')
            ->assertJsonPath('santri.status', 'aktif')
            ->assertJsonPath('santri.is_minimal', true)
            ->assertJsonPath('santri.kelas', '1A')
            ->assertJsonPath('santri.kamar', 'Kamar A1')
            ->assertJsonPath('santri.alamat', null)
            ->assertJsonPath('santri.nama_wali', null);

        $this->withToken($token)->postJson('/api/v1/santri', [
            'nis' => '2026999',
            'nama' => 'Santri Baru',
        ])->assertForbidden();

        $this->withToken($token)->putJson("/api/v1/santri/{$santri->id}", [
            'nama' => 'Ubah Nama',
        ])->assertForbidden();

        $this->withToken($token)->deleteJson("/api/v1/santri/{$santri->id}")
            ->assertForbidden();

        $this->withToken($token)->get("/api/v1/santri/cetak")
            ->assertForbidden();

        $this->withToken($token)->get("/api/v1/santri/{$santri->id}/cetak")
            ->assertForbidden();
    }

    public function test_ketua_umum_read_only_pengurus_persuratan_bendahara_agenda_laporan(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN_SUPER,
            'is_active' => true,
        ]);
        $ketua = User::factory()->create([
            'role' => User::ROLE_KETUA_UMUM,
            'is_active' => true,
        ]);

        $pengurus = Pengurus::create([
            'nama' => 'Ustadz Ridwan',
            'jabatan' => 'Sekretaris',
            'divisi' => 'Kesekretariatan',
            'no_hp' => '0811111111',
            'periode_mulai' => '2025',
            'periode_selesai' => '2026',
            'is_aktif' => true,
        ]);

        $kategori = KategoriSurat::create([
            'nama' => 'Surat Keterangan',
            'kode' => 'SKet.01',
        ]);

        $suratMasuk = SuratMasuk::create([
            'no_agenda' => '001/SM/AF-PA/XII/2026',
            'kode_verifikasi' => 'SM-TEST-001',
            'no_surat' => '01/EXT/2026',
            'tgl_surat' => now()->format('Y-m-d'),
            'tgl_diterima' => now()->format('Y-m-d'),
            'pengirim' => 'Kemenag',
            'perihal' => 'Undangan Rapat',
            'kategori_id' => $kategori->id,
            'status_disposisi' => 'baru',
            'user_id' => $admin->id,
        ]);

        $suratKeluar = SuratKeluar::create([
            'no_surat' => '001/SKet.01/AF-PA/XII/2026',
            'kode_verifikasi' => 'SK-TEST-001',
            'tgl_surat' => now()->format('Y-m-d'),
            'tujuan' => 'Wali Santri',
            'perihal' => 'Pemberitahuan',
            'kategori_id' => $kategori->id,
            'isi' => '<p>Isi surat pemberitahuan</p>',
            'nama_penandatangan' => 'Pengasuh',
            'jabatan_penandatangan' => 'Pengasuh Pondok',
            'status' => 'draft',
            'user_id' => $admin->id,
        ]);

        $suratUks = SuratUks::create([
            'nomor_surat' => 'UKS-001',
            'kode_verifikasi' => 'UKS-TEST-001',
            'jenis' => 'sakit',
            'tanggal_cetak' => now()->format('Y-m-d'),
            'nama_santri' => 'Ahmad',
            'kelas' => '1A',
            'asrama' => 'A1',
            'harga' => 5000,
            'status' => 'terjual',
            'status_pembayaran' => 'bon',
            'user_id' => $admin->id,
        ]);

        $kas = KasTransaksi::create([
            'kode_transaksi' => 'KAS-TEST-001',
            'tanggal' => now()->format('Y-m-d'),
            'jenis' => 'debit',
            'kategori' => 'Infaq',
            'nominal' => 100000,
            'keterangan' => 'Infaq masuk',
            'user_id' => $admin->id,
        ]);

        $agenda = Agenda::create([
            'judul' => 'Rapat Pimpinan',
            'mulai' => now()->addDay(),
            'selesai' => now()->addDay()->addHour(),
            'lokasi' => 'Kantor Pusat',
            'status' => 'terbit',
            'user_id' => $admin->id,
        ]);

        $token = $ketua->createToken('ketua-test')->plainTextToken;

        // Read allowed
        $this->withToken($token)->getJson('/api/v1/pengurus')->assertOk();
        $this->withToken($token)->getJson("/api/v1/pengurus/{$pengurus->id}")->assertOk();

        $this->withToken($token)->getJson('/api/v1/surat-masuk')->assertOk();
        $this->withToken($token)->getJson("/api/v1/surat-masuk/{$suratMasuk->id}")->assertOk();

        $this->withToken($token)->getJson('/api/v1/surat-keluar')->assertOk();
        $this->withToken($token)->getJson("/api/v1/surat-keluar/{$suratKeluar->id}")->assertOk();
        $this->withToken($token)->get("/api/v1/surat-keluar/{$suratKeluar->id}/cetak")->assertOk();

        $this->withToken($token)->getJson('/api/v1/surat-uks')->assertOk();
        $this->withToken($token)->get("/api/v1/surat-uks/{$suratUks->id}/cetak")->assertOk();

        $this->withToken($token)->getJson('/api/v1/bendahara')->assertOk();
        $this->withToken($token)->getJson("/api/v1/bendahara/{$kas->id}")->assertOk();
        $this->withToken($token)->getJson('/api/v1/bendahara/laba-rugi')->assertOk();
        $this->withToken($token)->getJson('/api/v1/bendahara/neraca')->assertOk();
        $this->withToken($token)->get('/api/v1/bendahara/cetak')->assertOk();

        $this->withToken($token)->getJson('/api/v1/agenda')->assertOk();
        $this->withToken($token)->getJson("/api/v1/agenda/{$agenda->id}")->assertOk();

        $this->withToken($token)->getJson('/api/v1/laporan')->assertOk();
        $this->withToken($token)->get('/api/v1/laporan/surat-masuk/cetak')->assertOk();

        // Writes forbidden
        $this->withToken($token)->postJson('/api/v1/pengurus', ['nama' => 'X'])->assertForbidden();
        $this->withToken($token)->putJson("/api/v1/pengurus/{$pengurus->id}", ['nama' => 'X'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/pengurus/{$pengurus->id}")->assertForbidden();

        $this->withToken($token)->postJson('/api/v1/surat-masuk', [])->assertForbidden();
        $this->withToken($token)->patchJson("/api/v1/surat-masuk/{$suratMasuk->id}/disposisi", ['status_disposisi' => 'selesai'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/surat-masuk/{$suratMasuk->id}")->assertForbidden();

        $this->withToken($token)->postJson('/api/v1/surat-keluar', [])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/surat-keluar/{$suratKeluar->id}")->assertForbidden();

        $this->withToken($token)->postJson('/api/v1/surat-uks', [])->assertForbidden();
        $this->withToken($token)->postJson("/api/v1/surat-uks/{$suratUks->id}/lunasi")->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/surat-uks/{$suratUks->id}")->assertForbidden();

        $this->withToken($token)->postJson('/api/v1/bendahara', ['nominal' => 1000])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/bendahara/{$kas->id}")->assertForbidden();
        $this->withToken($token)->postJson('/api/v1/bendahara/tutup-buku', ['bulan' => '2026-12'])->assertForbidden();

        $this->withToken($token)->postJson('/api/v1/agenda', ['judul' => 'X'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/v1/agenda/{$agenda->id}")->assertForbidden();
    }

    public function test_ketua_umum_dapat_meninjau_laporan_bulanan_dan_diblokir_modul_admin(): void
    {
        $korlap = User::factory()->create([
            'role' => User::ROLE_KETUA_1,
            'is_active' => true,
        ]);
        $ketua = User::factory()->create([
            'role' => User::ROLE_KETUA_UMUM,
            'is_active' => true,
        ]);

        $laporan = LaporanBulanan::create([
            'user_id' => $korlap->id,
            'role_saat_kirim' => User::ROLE_KETUA_1,
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Ketua 1 Desember',
            'ringkasan_kegiatan' => 'Kegiatan berjalan lancar.',
            'status' => 'dikirim',
            'dikirim_at' => now(),
        ]);

        $token = $ketua->createToken('ketua-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/laporan-bulanan?scope=semua')
            ->assertOk()
            ->assertJsonPath('laporans.0.id', $laporan->id);

        $this->withToken($token)->postJson("/api/v1/laporan-bulanan/{$laporan->id}/tinjau", [
            'status' => 'disetujui',
            'catatan_admin' => 'Disetujui Ketua Umum',
        ])->assertOk()
            ->assertJsonPath('laporan.status', 'disetujui')
            ->assertJsonPath('laporan.catatan_admin', 'Disetujui Ketua Umum');

        // Admin-only modules remain forbidden
        $this->withToken($token)->getJson('/api/v1/users')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/pengaturan')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/arsip')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/absensi-sholat')->assertOk();
        $this->withToken($token)->getJson('/api/v1/pengumuman')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/halaman/beranda')->assertForbidden();
    }
}
