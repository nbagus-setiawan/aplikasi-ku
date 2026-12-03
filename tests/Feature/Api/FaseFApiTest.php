<?php

namespace Tests\Feature\Api;

use App\Models\Agenda;
use App\Models\KategoriSurat;
use App\Models\Santri;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseFApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_rejected_from_fase_f_api_endpoints(): void
    {
        $this->getJson('/api/v1/pengumuman')->assertStatus(401);
        $this->getJson('/api/v1/halaman/beranda')->assertStatus(401);
        $this->getJson('/api/v1/laporan')->assertStatus(401);
        $this->getJson('/api/v1/pengaturan')->assertStatus(401);
        $this->getJson('/api/v1/kategori-surat')->assertStatus(401);
    }

    public function test_pengumuman_admin_crud_and_image_upload(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $createRes = $this->withToken($token)->post('/api/v1/pengumuman', [
            'judul' => 'Libur Awal Ramadhan 1448 H',
            'kategori' => 'Akademik',
            'isi' => 'Santri diperkenankan pulang mulai tanggal 10.',
            'tgl_tayang' => Carbon::today()->toDateString(),
            'status' => 'terbit',
            'is_pinned' => '1',
            'gambar' => UploadedFile::fake()->image('banner.jpg', 400, 300),
        ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201)
            ->assertJsonPath('pengumuman.is_pinned', true)
            ->assertJsonPath('pengumuman.status', 'terbit');

        $id = $createRes->json('pengumuman.id');

        $this->withToken($token)->getJson('/api/v1/pengumuman?status=terbit')
            ->assertOk()
            ->assertJsonPath('statistik.disematkan', 1);

        $this->withToken($token)->post("/api/v1/pengumuman/{$id}", [
            '_method' => 'PUT',
            'judul' => 'Libur Awal Ramadhan (Revisi)',
            'kategori' => 'Akademik',
            'isi' => 'Diperbarui menjadi tanggal 11.',
            'tgl_tayang' => Carbon::today()->toDateString(),
            'status' => 'draft',
            'is_pinned' => '0',
            'hapus_gambar' => '1',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('pengumuman.status', 'draft')
            ->assertJsonPath('pengumuman.gambar', null);

        $this->withToken($token)->deleteJson("/api/v1/pengumuman/{$id}")
            ->assertOk();
    }

    public function test_halaman_beranda_editor_sanitizes_html_and_restores_revision(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $getRes = $this->withToken($token)->getJson('/api/v1/halaman/beranda')
            ->assertOk()
            ->assertJsonPath('halaman.slug', 'beranda');

        $halamanId = $getRes->json('halaman.id');

        $updateRes = $this->withToken($token)->postJson('/api/v1/halaman/beranda', [
            'judul' => 'Beranda <script>alert(1)</script> Al-Falah',
            'status' => 'terbit',
            'catatan_revisi' => 'Pembaruan Hero dari HP',
            'blocks' => [
                [
                    'id' => 'hero_1',
                    'type' => 'hero',
                    'data' => [
                        'judul' => 'Selamat Datang <script>xss()</script> Santri',
                        'subjudul' => 'Pondok Pesantren Putra',
                    ],
                ],
                [
                    'id' => 'invalid_99',
                    'type' => 'custom_script',
                    'data' => ['code' => '<script>bad()</script>'],
                ],
            ],
        ]);

        $updateRes->assertOk()
            ->assertJsonCount(1, 'halaman.blocks');

        $savedJudul = $updateRes->json('halaman.judul');
        $savedBlockJudul = $updateRes->json('halaman.blocks.0.data.judul');
        $this->assertStringNotContainsString('<script>', $savedJudul);
        $this->assertStringNotContainsString('<script>', $savedBlockJudul);

        $revisiId = $updateRes->json('revisis.0.id');
        $this->assertNotNull($revisiId);

        $this->withToken($token)
            ->postJson("/api/v1/halaman/{$halamanId}/revisi/{$revisiId}/pulihkan")
            ->assertOk();
    }

    public function test_laporan_summary_and_pdfs_and_pengaturan_kategori(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $kat = KategoriSurat::create([
            'nama' => 'Surat Permohonan',
            'kode' => 'SPm.01',
            'keterangan' => 'Permohonan resmi',
        ]);

        SuratMasuk::create([
            'no_agenda' => 'SM-001',
            'no_surat' => '01/EXT/2026',
            'tgl_surat' => Carbon::today()->toDateString(),
            'tgl_diterima' => Carbon::today()->toDateString(),
            'pengirim' => 'Kemenag',
            'perihal' => 'Undangan Rakor',
            'status_disposisi' => 'baru',
            'user_id' => $user->id,
        ]);

        SuratKeluar::create([
            'no_surat' => '001/SPm.01/AF-PA/XII/2026',
            'kode_verifikasi' => 'VERIF-TEST-001',
            'kategori_id' => $kat->id,
            'tgl_surat' => Carbon::today()->toDateString(),
            'tujuan' => 'Camat',
            'perihal' => 'Pemberitahuan Acara',
            'isi' => 'Dengan hormat...',
            'nama_penandatangan' => 'Ketua Yayasan',
            'jabatan_penandatangan' => 'Pimpinan',
            'status' => 'draft',
            'user_id' => $user->id,
        ]);

        Santri::create([
            'nis' => '2026001',
            'nama' => 'Ahmad Fulan',
            'tempat_lahir' => 'Palembang',
            'tanggal_lahir' => '2010-05-01',
            'alamat' => 'Putak',
            'nama_wali' => 'Bapak Fulan',
            'hp_wali' => '081234567890',
            'kamar' => 'A1',
            'kelas' => '1 Ula',
            'tahun_masuk' => 2026,
            'status' => 'aktif',
        ]);

        Agenda::create([
            'judul' => 'Pengajian Bulanan',
            'mulai' => Carbon::now(),
            'selesai' => Carbon::now()->addHours(2),
            'lokasi' => 'Masjid',
            'status' => 'rencana',
            'user_id' => $user->id,
        ]);

        // Cek ringkasan JSON laporan
        $this->withToken($token)->getJson('/api/v1/laporan?tab=surat-masuk')
            ->assertOk()
            ->assertJsonPath('total', 1);

        // Cek 4 PDF laporan
        foreach (['surat-masuk', 'surat-keluar', 'santri', 'agenda'] as $jenisLaporan) {
            $pdfRes = $this->withToken($token)->get("/api/v1/laporan/{$jenisLaporan}/cetak");
            $pdfRes->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        }

        // Pengaturan & Kategori Surat CRUD
        $this->withToken($token)->getJson('/api/v1/pengaturan')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->withToken($token)->post('/api/v1/pengaturan', [
            '_method' => 'PUT',
            'nama_situs' => 'SAP Al-Falah Mobile',
            'nama_lembaga' => 'Pondok Pesantren Al Falah Putra',
            'kode_lembaga' => 'AF-PA',
            'pola_nomor_surat' => '{urut}/{kode}/{lembaga}/{bulan_romawi}/{tahun}',
            'email' => 'sekretaris@alfalah.test',
        ], ['Accept' => 'application/json'])
            ->assertOk();

        // Kategori surat sedang dipakai surat keluar -> ditolak hapus (422)
        $this->withToken($token)->deleteJson("/api/v1/kategori-surat/{$kat->id}")
            ->assertStatus(422);

        // Tambah & hapus kategori baru yang belum dipakai
        $katBaru = $this->withToken($token)->postJson('/api/v1/kategori-surat', [
            'nama' => 'Surat Tugas',
            'kode' => 'ST.01',
            'keterangan' => 'Penugasan pengurus',
        ])->assertStatus(201);

        $katBaruId = $katBaru->json('kategori_surat.id');
        $this->withToken($token)->putJson("/api/v1/kategori-surat/{$katBaruId}", [
            'nama' => 'Surat Tugas Revisi',
            'kode' => 'ST.02',
        ])->assertOk();

        $this->withToken($token)->deleteJson("/api/v1/kategori-surat/{$katBaruId}")
            ->assertOk();
    }
}
