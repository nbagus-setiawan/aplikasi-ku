<?php

namespace Tests\Feature;

use App\Models\KategoriSurat;
use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratUks;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TandaTanganDanVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected KategoriSurat $kategori;
    protected SuratKeluar $suratKeluar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();

        Pengaturan::set('pola_nomor_surat', '{urut}/{jenis}/{lembaga}/{bulan}/{tahun}');
        Pengaturan::set('kode_lembaga', 'AF-PA');

        $this->kategori = KategoriSurat::create([
            'nama' => 'Surat Pemberitahuan',
            'kode' => 'SPb.01',
        ]);

        $this->suratKeluar = SuratKeluar::create([
            'no_surat' => '001/SPb.01/AF-PA/X/2026',
            'tgl_surat' => '2026-10-12',
            'tujuan' => 'Wali Santri Pondok Pesantren Al Falah Putra',
            'perihal' => 'Pemberitahuan Kegiatan Wisuda Santri',
            'kategori_id' => $this->kategori->id,
            'status' => 'final',
            'kode_verifikasi' => 'VERIFY88',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_rute_fitur_tanda_tangan_sudah_dihapus_pada_web_dan_publik(): void
    {
        $this->get('/tanda-tangan/ANY_TOKEN')->assertStatus(404);
        $this->post('/tanda-tangan/ANY_TOKEN')->assertStatus(404);

        $this->actingAs($this->user)
            ->post("/admin/surat-keluar/{$this->suratKeluar->id}/tautan-ttd")
            ->assertStatus(404);

        $this->actingAs($this->user)
            ->post("/admin/surat-keluar/{$this->suratKeluar->id}/ttd-digital")
            ->assertStatus(404);

        $this->actingAs($this->user)
            ->post("/admin/surat-keluar/{$this->suratKeluar->id}/ttd-basah")
            ->assertStatus(404);
    }

    public function test_halaman_verifikasi_publik_menampilkan_keabsahan_surat_keluar_tanpa_unduhan(): void
    {
        $response = $this->get(route('publik.verifikasi', $this->suratKeluar->kode_verifikasi));

        $response->assertStatus(200);
        $response->assertSee('DOKUMEN RESMI TERVERIFIKASI SAH');
        $response->assertSee($this->suratKeluar->no_surat);
        $response->assertSee($this->suratKeluar->perihal);
        $response->assertSee('VERIFY88');
        $response->assertSee('Untuk menjaga kerahasiaan arsip pondok');
        $response->assertDontSee('Unduh Dokumen Asli');
        $response->assertDontSee('verifikasi/unduh');
    }

    public function test_halaman_verifikasi_publik_menampilkan_keabsahan_surat_masuk(): void
    {
        $suratMasuk = SuratMasuk::create([
            'no_agenda' => '001',
            'kode_verifikasi' => 'MASUK123',
            'no_surat' => '099/UND/EXT/2026',
            'tgl_surat' => '2026-10-15',
            'tgl_diterima' => '2026-10-16',
            'pengirim' => 'Kemenag Muara Enim',
            'perihal' => 'Undangan Koordinasi Pendidikan',
            'status_disposisi' => 'baru',
            'user_id' => $this->user->id,
        ]);

        $response = $this->get(route('publik.verifikasi', $suratMasuk->kode_verifikasi));

        $response->assertStatus(200);
        $response->assertSee('Surat Masuk Terarsip Sah');
        $response->assertSee('099/UND/EXT/2026');
        $response->assertSee('Kemenag Muara Enim');
        $response->assertSee('MASUK123');
        $response->assertDontSee('Unduh Dokumen Asli');
    }

    public function test_halaman_verifikasi_publik_menampilkan_keabsahan_surat_uks(): void
    {
        $suratUks = SuratUks::create([
            'nomor_surat' => '001/UKS/AF-PA/X/2026',
            'kode_verifikasi' => 'UKS77889',
            'jenis' => 'pulang',
            'nama_santri' => 'Ahmad Fulan',
            'kelas' => 'XI A',
            'asrama' => 'Barokah 2',
            'tanggal_cetak' => '2026-10-15',
            'harga' => 5000,
            'status' => 'terjual',
            'status_pembayaran' => 'lunas',
            'user_id' => $this->user->id,
        ]);

        $response = $this->get(route('publik.verifikasi', $suratUks->kode_verifikasi));

        $response->assertStatus(200);
        $response->assertSee('DOKUMEN RESMI TERVERIFIKASI SAH');
        $response->assertSee('4 Digit Resmi');
        $response->assertSee('Ahmad Fulan');
        $response->assertSee('UKS77889');
        $response->assertDontSee('Unduh Dokumen Asli');
    }

    public function test_halaman_verifikasi_publik_menolak_kode_tidak_valid(): void
    {
        $response = $this->get(route('publik.verifikasi', 'KODE_PALSU_TIDAK_ADA'));

        $response->assertStatus(200);
        $response->assertSee('Dokumen Tidak Ditemukan');
    }

    public function test_publik_tidak_diizinkan_mengunduh_dokumen_dari_halaman_verifikasi(): void
    {
        $this->get('/verifikasi/' . $this->suratKeluar->kode_verifikasi . '/unduh')->assertStatus(404);
        $this->get('/verifikasi/' . $this->suratKeluar->kode_verifikasi . '/unduh?format=pdf')->assertStatus(404);
    }
}
