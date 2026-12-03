<?php

namespace Tests\Feature\Api;

use App\Models\KategoriSurat;
use App\Models\SuratUks;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseCApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_rejected_from_persuratan_and_uks_api(): void
    {
        $this->getJson('/api/v1/surat-masuk')->assertStatus(401);
        $this->getJson('/api/v1/surat-keluar')->assertStatus(401);
        $this->getJson('/api/v1/surat-uks')->assertStatus(401);
    }

    public function test_surat_masuk_api_crud_and_disposisi(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;
        $kategori = KategoriSurat::create(['nama' => 'Undangan', 'kode' => 'UND.01']);

        $file = UploadedFile::fake()->create('surat.pdf', 120, 'application/pdf');

        $createRes = $this->withToken($token)->post('/api/v1/surat-masuk', [
            'no_surat' => '100/UND/2026',
            'tgl_surat' => '2026-12-01',
            'tgl_diterima' => '2026-12-02',
            'pengirim' => 'Kemenag Kab',
            'perihal' => 'Rapat Koordinasi Pondok',
            'kategori_id' => $kategori->id,
            'status_disposisi' => 'baru',
            'file' => $file,
        ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201)
            ->assertJsonPath('surat_masuk.no_agenda', '001')
            ->assertJsonPath('surat_masuk.status_disposisi', 'baru');

        $id = $createRes->json('surat_masuk.id');
        Storage::disk('public')->assertExists($createRes->json('surat_masuk.file'));

        // List & Filter
        $this->withToken($token)
            ->getJson('/api/v1/surat-masuk?q=Kemenag&status_disposisi=baru')
            ->assertOk()
            ->assertJsonCount(1, 'surat_masuks')
            ->assertJsonPath('statistik.baru', 1);

        // Update Disposisi
        $this->withToken($token)
            ->patchJson("/api/v1/surat-masuk/{$id}/disposisi", [
                'disposisi' => 'Teruskan ke Wakil Pengasuh',
                'status_disposisi' => 'diproses',
            ])
            ->assertOk()
            ->assertJsonPath('surat_masuk.status_disposisi', 'diproses')
            ->assertJsonPath('surat_masuk.disposisi', 'Teruskan ke Wakil Pengasuh');

        // Soft delete
        $this->withToken($token)
            ->deleteJson("/api/v1/surat-masuk/{$id}")
            ->assertOk();

        $this->assertSoftDeleted('surat_masuks', ['id' => $id]);
    }

    public function test_surat_keluar_api_upload_auto_number_footer_qr_and_status(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;
        $kategori = KategoriSurat::create(['nama' => 'Surat Permohonan', 'kode' => 'SPm.01']);

        // Pastikan fitur TTD sudah dihapus di API
        $this->withToken($token)->postJson('/api/v1/surat-keluar/1/tautan-ttd')->assertStatus(404);
        $this->withToken($token)->postJson('/api/v1/surat-keluar/1/ttd-digital')->assertStatus(404);
        $this->withToken($token)->postJson('/api/v1/surat-keluar/1/ttd-basah')->assertStatus(404);

        // Upload gambar surat resmi untuk menguji stempel footer GD QR + Kode Verifikasi
        $imgSurat = UploadedFile::fake()->image('surat-keluar-1.png', 900, 1200);

        $res1 = $this->withToken($token)->post('/api/v1/surat-keluar', [
            'tgl_surat' => '2026-12-02',
            'tujuan' => 'Camat Gelumbang',
            'perihal' => 'Permohonan Izin Kegiatan',
            'kategori_id' => $kategori->id,
            'file' => $imgSurat,
            'ada_lampiran' => '0',
            'status' => 'draft',
        ], ['Accept' => 'application/json']);

        $res1->assertStatus(201)
            ->assertJsonPath('surat_keluar.status', 'draft')
            ->assertJsonPath('surat_keluar.is_locked', false)
            ->assertJsonPath('surat_keluar.ada_lampiran', false);

        $no1 = $res1->json('surat_keluar.no_surat');
        $id1 = $res1->json('surat_keluar.id');
        $this->assertNotEmpty($res1->json('surat_keluar.kode_verifikasi'));
        $this->assertNotEmpty($res1->json('surat_keluar.file_final_url'));

        // Uji wajib upload lampiran jika ada_lampiran = 1
        $this->withToken($token)->postJson('/api/v1/surat-keluar', [
            'tgl_surat' => '2026-12-02',
            'tujuan' => 'Kades Putak',
            'perihal' => 'Pemberitahuan Acara',
            'kategori_id' => $kategori->id,
            'ada_lampiran' => true,
            'lampiran_teks' => '1 Berkas Jadwal',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('lampiran_berkas');

        // Berhasil jika berkas lampiran diupload & nomor urut tidak ganda
        $imgSurat2 = UploadedFile::fake()->image('surat-keluar-2.jpg', 800, 1100);
        $lampiranPdf = UploadedFile::fake()->create('jadwal.pdf', 120, 'application/pdf');
        $res2 = $this->withToken($token)->post('/api/v1/surat-keluar', [
            'tgl_surat' => '2026-12-02',
            'tujuan' => 'Kades Putak',
            'perihal' => 'Pemberitahuan Acara',
            'kategori_id' => $kategori->id,
            'file' => $imgSurat2,
            'ada_lampiran' => '1',
            'lampiran_teks' => '1 Berkas Jadwal',
            'lampiran_berkas' => [$lampiranPdf],
        ], ['Accept' => 'application/json']);

        $res2->assertStatus(201)
            ->assertJsonPath('surat_keluar.ada_lampiran', true);
        $this->assertNotEquals($no1, $res2->json('surat_keluar.no_surat'));

        // Ubah status surat pertama menjadi Final -> terkunci
        $this->withToken($token)->patchJson("/api/v1/surat-keluar/{$id1}/status", [
            'status' => 'final',
        ])->assertOk()
            ->assertJsonPath('surat_keluar.status', 'final')
            ->assertJsonPath('surat_keluar.is_locked', true);

        // Surat final harus terkunci saat coba di-update
        $this->withToken($token)->putJson("/api/v1/surat-keluar/{$id1}", [
            'tgl_surat' => '2026-12-02',
            'tujuan' => 'Diubah Paksa',
            'perihal' => 'Diubah Paksa',
        ])->assertStatus(422);

        // Unduh dokumen surat keluar ber-QR footer
        $dlRes = $this->withToken($token)->get("/api/v1/surat-keluar/{$id1}/cetak");
        $dlRes->assertOk();
    }

    public function test_surat_uks_api_blangko_manual_lunasi_kembali_and_kas_sync(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        // Terbitkan blangko
        $this->withToken($token)->postJson('/api/v1/surat-uks/generate-blangko', [
            'jenis' => 'pulang',
            'jumlah' => 2,
        ])->assertStatus(201)
            ->assertJsonPath('jumlah_dibuat', 2);

        $blangko = SuratUks::where('status', 'tersedia')->firstOrFail();

        // Cek kode
        $this->withToken($token)
            ->getJson('/api/v1/surat-uks/cek-kode?kode=' . $blangko->kode_verifikasi)
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('is_tersedia', true);

        // Catat terjual lewat kode (status BON)
        $this->withToken($token)->postJson('/api/v1/surat-uks/catat-terjual-kode', [
            'kode_verifikasi' => $blangko->kode_verifikasi,
            'nama_santri' => 'Fulan Santri',
            'kelas' => 'VIII',
            'asrama' => 'BAROKAH 1',
            'status_pembayaran' => 'bon',
        ])->assertOk()
            ->assertJsonPath('surat_uk.status', 'terjual')
            ->assertJsonPath('surat_uk.status_pembayaran', 'bon');

        // Lunasi & Tandai kembali
        $this->withToken($token)
            ->postJson("/api/v1/surat-uks/{$blangko->id}/lunasi")
            ->assertOk()
            ->assertJsonPath('surat_uk.status_pembayaran', 'lunas');

        $this->withToken($token)
            ->postJson("/api/v1/surat-uks/{$blangko->id}/kembali")
            ->assertOk()
            ->assertJsonPath('surat_uk.status', 'kembali');

        // Catat manual
        $manualRes = $this->withToken($token)->postJson('/api/v1/surat-uks', [
            'nama_santri' => 'Ahmad Sakit',
            'kelas' => 'X',
            'asrama' => 'BAROKAH 3',
            'jenis' => 'sakit',
            'status_pembayaran' => 'lunas',
        ]);
        $manualRes->assertStatus(201);

        // Stats & PDF
        $this->withToken($token)
            ->getJson('/api/v1/surat-uks/stats')
            ->assertOk()
            ->assertJsonPath('total_lunas', 2)
            ->assertJsonPath('total_sisa_stok', 1);

        $pdfRes = $this->withToken($token)->get("/api/v1/surat-uks/{$blangko->id}/cetak");
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }
}
