<?php

namespace Tests\Feature\Api;

use App\Models\KasTransaksi;
use App\Models\LaporanBulanan;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaseMRolePetugasUksTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_uks_permissions_and_403_restrictions(): void
    {
        $uks = User::factory()->create([
            'role' => User::ROLE_PETUGAS_UKS,
            'is_active' => true,
        ]);
        $token = $uks->createToken('uks-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role', 'petugas_uks')
            ->assertJsonPath('user.permissions.surat_uks', true)
            ->assertJsonPath('user.permissions.surat_uks_read', true)
            ->assertJsonPath('user.permissions.uks_keuangan', true)
            ->assertJsonPath('user.permissions.uks_keuangan_read', true)
            ->assertJsonPath('user.permissions.uks_keuangan_tinjau', false)
            ->assertJsonPath('user.permissions.santri_read', true)
            ->assertJsonPath('user.permissions.santri', false)
            ->assertJsonPath('user.permissions.bendahara', false)
            ->assertJsonPath('user.permissions.pengurus_read', false);

        // Di luar wewenang tetap 403
        $this->withToken($token)->getJson('/api/v1/bendahara')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/pengurus')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/surat-masuk')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/surat-keluar')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/absensi-sholat')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/users')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/pengaturan')->assertForbidden();
    }

    public function test_alur_kuota_jual_surat_maks_2_obat_pengeluaran_dan_persetujuan_masuk_kas_bendahara(): void
    {
        $petugasUks = User::factory()->create(['role' => User::ROLE_PETUGAS_UKS, 'is_active' => true]);
        $bendahara = User::factory()->create(['role' => User::ROLE_BENDAHARA, 'is_active' => true]);
        $santri = Santri::create([
            'nis' => '2026401',
            'nama' => 'Hasan Santri UKS',
            'kelas' => 'XI A',
            'kamar' => 'Al-Faruq 04',
            'status' => 'aktif',
        ]);

        $uksToken = $petugasUks->createToken('uks')->plainTextToken;
        $bendaharaToken = $bendahara->createToken('bendahara')->plainTextToken;

        // 1. Atur kuota bulanan surat sakit
        $this->withToken($uksToken)->postJson('/api/v1/uks-keuangan/kuota', [
            'bulan' => now()->month,
            'tahun' => now()->year,
            'jenis_surat' => 'sakit',
            'jumlah_awal' => 40,
            'satuan' => 'pcs',
            'harga_satuan' => 5000,
        ])->assertOk();

        // 2. Jual surat cepat (maksimal 2 dalam 1 waktu -> 2 berhasil, tambah 1 lagi 422)
        $this->withToken($uksToken)->postJson('/api/v1/uks-keuangan/jual-surat', [
            'santri_id' => $santri->id,
            'jenis' => 'sakit',
            'jumlah' => 2,
        ])->assertCreated();

        $this->withToken($uksToken)->postJson('/api/v1/uks-keuangan/jual-surat', [
            'santri_id' => $santri->id,
            'jenis' => 'sakit',
            'jumlah' => 1,
        ])->assertStatus(422);

        // 3. Catat pendapatan penjualan obat (lusin) & pengeluaran pembelian obat (dus)
        $this->withToken($uksToken)->postJson('/api/v1/uks-keuangan/transaksi', [
            'tanggal' => now()->toDateString(),
            'jenis' => 'masuk',
            'sumber' => 'obat',
            'nama_item' => 'Tolak Angin',
            'jumlah' => 2,
            'satuan' => 'lusin',
            'harga_satuan' => 25000,
        ])->assertCreated(); // +50.000

        $this->withToken($uksToken)->postJson('/api/v1/uks-keuangan/transaksi', [
            'tanggal' => now()->toDateString(),
            'jenis' => 'keluar',
            'sumber' => 'obat',
            'nama_item' => 'Stok Paracetamol',
            'jumlah' => 1,
            'satuan' => 'dus',
            'harga_satuan' => 20000,
        ])->assertCreated(); // -20.000

        // Saldo bersih = 10.000 + 50.000 - 20.000 = 40.000; belum masuk KasTransaksi Bendahara!
        $this->assertSame(0, KasTransaksi::count());

        // 4. Ajukan laporan keuangan UKS
        $ajukan = $this->withToken($uksToken)->postJson('/api/v1/uks-keuangan/ajukan', [
            'bulan' => now()->month,
            'tahun' => now()->year,
        ])->assertCreated()
            ->assertJsonPath('laporan.total_pemasukan', 60000)
            ->assertJsonPath('laporan.total_pengeluaran', 20000)
            ->assertJsonPath('laporan.saldo_bersih', 40000)
            ->assertJsonPath('laporan.status', 'menunggu');

        $laporanId = $ajukan->json('laporan.id');

        // Petugas UKS tidak boleh menyetujui sendiri
        $this->withToken($uksToken)->postJson("/api/v1/uks-keuangan/laporan/{$laporanId}/tinjau", [
            'status' => 'disetujui',
        ])->assertForbidden();

        // 5. Bendahara menyetujui -> otomatis masuk ke Kas Bendahara
        $this->app['auth']->forgetGuards();
        $this->withToken($bendaharaToken)->postJson("/api/v1/uks-keuangan/laporan/{$laporanId}/tinjau", [
            'status' => 'disetujui',
        ])->assertOk()
            ->assertJsonPath('laporan.status', 'disetujui');

        $this->assertSame(1, KasTransaksi::count());
        $kas = KasTransaksi::first();
        $this->assertSame('debit', $kas->jenis);
        $this->assertSame('Pendapatan UKS', $kas->kategori);
        $this->assertSame(40000, (int) $kas->nominal);
    }

    public function test_laporan_kegiatan_uks_diteruskan_ketua_3_tanpa_buat_ulang(): void
    {
        $petugasUks = User::factory()->create(['role' => User::ROLE_PETUGAS_UKS, 'is_active' => true]);
        $ketua3 = User::factory()->create(['role' => User::ROLE_KETUA_3, 'is_active' => true]);

        $adminSuper = User::factory()->create(['role' => User::ROLE_ADMIN_SUPER, 'is_active' => true]);
        $uksToken = $petugasUks->createToken('uks')->plainTextToken;
        $ketua3Token = $ketua3->createToken('ketua3')->plainTextToken;
        $adminToken = $adminSuper->createToken('admin')->plainTextToken;

        $lap = $this->withToken($uksToken)->postJson('/api/v1/laporan-bulanan', [
            'bidang' => 'Sie. Kesehatan',
            'bulan' => 12,
            'tahun' => 2026,
            'judul' => 'Laporan Kegiatan Kesehatan UKS Des 2026',
            'ringkasan_kegiatan' => 'Penanganan santri sakit dan pemeriksaan kebersihan kamar.',
            'kendala' => 'Stok vitamin menipis.',
            'status' => 'terkirim',
        ])->assertCreated()
            ->assertJsonPath('message', 'Laporan kegiatan UKS berhasil dikirim ke Ketua 3.');

        $lapId = $lap->json('laporan.id');

        // Admin Super / Sekretaris BELUM boleh melihat laporan mentah dari Petugas UKS sebelum disetujui Ketua 3
        $this->app['auth']->forgetGuards();
        $adminListBefore = $this->withToken($adminToken)->getJson('/api/v1/laporan-bulanan?scope=semua')
            ->assertOk();
        $idsBefore = collect($adminListBefore->json('laporans'))->pluck('id')->all();
        $this->assertNotContains($lapId, $idsBefore);

        // Ketua 3 melihat laporan UKS
        $this->app['auth']->forgetGuards();
        $this->withToken($ketua3Token)->getJson('/api/v1/laporan-bulanan?scope=uks')
            ->assertOk()
            ->assertJsonPath('laporans.0.id', $lapId);

        // Ketua 3 Setujui & Teruskan tanpa membuat ulang
        $res = $this->withToken($ketua3Token)->postJson("/api/v1/laporan-bulanan/{$lapId}/teruskan-uks", [
            'status' => 'disetujui',
        ])->assertOk()
            ->assertJsonPath('laporan.status', 'disetujui')
            ->assertJsonPath('forwarded_laporan.bidang', 'Sie. Kesehatan')
            ->assertJsonPath('forwarded_laporan.status', 'terkirim');

        $forwardedId = $res->json('forwarded_laporan.id');
        $forwarded = LaporanBulanan::findOrFail($forwardedId);
        $this->assertSame($ketua3->id, $forwarded->user_id);
        $this->assertSame($lapId, $forwarded->asal_laporan_id);

        // Setelah diteruskan oleh Ketua 3, barulah masuk ke daftar Admin Super / Sekretaris
        $this->app['auth']->forgetGuards();
        $adminListAfter = $this->withToken($adminToken)->getJson('/api/v1/laporan-bulanan?scope=semua')
            ->assertOk();
        $idsAfter = collect($adminListAfter->json('laporans'))->pluck('id')->all();
        $this->assertContains($forwardedId, $idsAfter);
        $this->assertNotContains($lapId, $idsAfter);
    }

    public function test_surat_uks_api_tidak_langsung_masuk_buku_kas_bendahara(): void
    {
        $petugasUks = User::factory()->create(['role' => User::ROLE_PETUGAS_UKS, 'is_active' => true]);
        $token = $petugasUks->createToken('uks')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/surat-uks', [
            'nama_santri' => 'Santri Uji',
            'kelas' => 'X A',
            'asrama' => 'Al-Faruq 01',
            'jenis' => 'sakit',
            'status_pembayaran' => 'lunas',
        ])->assertCreated();

        // Tidak boleh langsung masuk ke buku kas Bendahara sebelum diajukan & disetujui
        $this->assertSame(0, KasTransaksi::count());
        $this->assertDatabaseHas('uks_transaksis', [
            'sumber' => 'surat',
            'jenis' => 'masuk',
            'laporan_keuangan_id' => null,
        ]);
    }
}
