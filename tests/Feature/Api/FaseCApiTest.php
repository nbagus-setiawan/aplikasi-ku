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

    public function test_surat_keluar_api_auto_number_digital_signature_lock_and_pdf(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;
        $kategori = KategoriSurat::create(['nama' => 'Surat Permohonan', 'kode' => 'SPm.01']);

        // Buat surat 1 & 2 untuk memastikan nomor otomatis urut dan tidak ganda
        $res1 = $this->withToken($token)->postJson('/api/v1/surat-keluar', [
            'tgl_surat' => '2026-12-02',
            'tujuan' => 'Camat Gelumbang',
            'perihal' => 'Permohonan Izin Kegiatan',
            'kategori_id' => $kategori->id,
            'isi' => '<p>Dengan hormat, kami mengajukan izin.</p>',
            'nama_penandatangan' => 'KH. Ahmad',
            'jabatan_penandatangan' => 'Pengasuh Pondok',
        ]);

        $res1->assertStatus(201)
            ->assertJsonPath('surat_keluar.status', 'draft')
            ->assertJsonPath('surat_keluar.is_locked', false);

        $no1 = $res1->json('surat_keluar.no_surat');
        $id1 = $res1->json('surat_keluar.id');

        $res2 = $this->withToken($token)->postJson('/api/v1/surat-keluar', [
            'tgl_surat' => '2026-12-02',
            'tujuan' => 'Kades Putak',
            'perihal' => 'Pemberitahuan Acara',
            'kategori_id' => $kategori->id,
            'isi' => '<p>Isi pemberitahuan.</p>',
            'nama_penandatangan' => 'KH. Ahmad',
            'jabatan_penandatangan' => 'Pengasuh Pondok',
        ]);

        $res2->assertStatus(201);
        $this->assertNotEquals($no1, $res2->json('surat_keluar.no_surat'));

        // Buat tautan 30 menit
        $this->withToken($token)
            ->postJson("/api/v1/surat-keluar/{$id1}/tautan-ttd", ['urutan' => 1])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['tautan_ttd', 'expires_at']);

        // Finalisasi TTD Digital dengan PNG base64 valid
        $pngBase64 = 'data:image/png;base64,' . base64_encode(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );

        $ttdRes = $this->withToken($token)->postJson("/api/v1/surat-keluar/{$id1}/ttd-digital", [
            'data_ttd' => $pngBase64,
            'urutan' => 1,
        ]);

        $ttdRes->assertOk()
            ->assertJsonPath('surat_keluar.status', 'final')
            ->assertJsonPath('surat_keluar.is_locked', true)
            ->assertJsonPath('surat_keluar.status_ttd', 'sudah');

        // Surat final harus terkunci saat coba di-update
        $this->withToken($token)->putJson("/api/v1/surat-keluar/{$id1}", [
            'tgl_surat' => '2026-12-02',
            'tujuan' => 'Diubah Paksa',
            'perihal' => 'Diubah Paksa',
            'isi' => '<p>Coba ubah</p>',
            'nama_penandatangan' => 'KH. Ahmad',
            'jabatan_penandatangan' => 'Pengasuh Pondok',
        ])->assertStatus(422);

        // Unduh PDF surat keluar
        $pdfRes = $this->withToken($token)->get("/api/v1/surat-keluar/{$id1}/cetak");
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Finalisasi TTD basah pada surat kedua
        $id2 = $res2->json('surat_keluar.id');
        $scan = UploadedFile::fake()->create('ttd-basah.pdf', 150, 'application/pdf');
        $this->withToken($token)->post("/api/v1/surat-keluar/{$id2}/ttd-basah", [
            'file_final' => $scan,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('surat_keluar.metode_ttd', 'basah')
            ->assertJsonPath('surat_keluar.status', 'final');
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
