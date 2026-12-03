<?php

namespace Tests\Feature\Api;

use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaseBApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_santri_or_pengurus_api(): void
    {
        $this->getJson('/api/v1/santri')->assertStatus(401);
        $this->postJson('/api/v1/santri', [])->assertStatus(401);
        $this->getJson('/api/v1/pengurus')->assertStatus(401);
        $this->postJson('/api/v1/pengurus', [])->assertStatus(401);
    }

    public function test_santri_api_crud_filter_photo_upload_soft_delete_and_pdf(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $foto = UploadedFile::fake()->image('santri.jpg', 300, 300);

        // Tambah santri dengan foto
        $createRes = $this->withToken($token)->post('/api/v1/santri', [
            'nis' => '2026001',
            'nama' => 'Muhammad Ali',
            'tempat_lahir' => 'Gelumbang',
            'tanggal_lahir' => '2011-05-14',
            'alamat' => 'Jl. Pondok No. 1',
            'nama_wali' => 'Bapak Hasan',
            'hp_wali' => '081234567890',
            'kamar' => 'BAROKAH 1',
            'kelas' => 'VIII',
            'tahun_masuk' => '2024',
            'status' => 'aktif',
            'foto' => $foto,
        ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('santri.nis', '2026001')
            ->assertJsonPath('santri.tanggal_lahir_formatted', '14-05-2011');

        $santriId = $createRes->json('santri.id');
        $fotoPath = $createRes->json('santri.foto');
        $this->assertNotEmpty($fotoPath);
        Storage::disk('public')->assertExists($fotoPath);

        // Validasi NIS unik & foto ditolak jika format salah
        $this->withToken($token)->postJson('/api/v1/santri', [
            'nis' => '2026001',
            'nama' => 'Duplikat',
            'status' => 'aktif',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['nis']);

        $badFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->withToken($token)->post('/api/v1/santri', [
            'nis' => '2026002',
            'nama' => 'Salah Foto',
            'status' => 'aktif',
            'foto' => $badFile,
        ], ['Accept' => 'application/json'])->assertStatus(422)
            ->assertJsonValidationErrors(['foto']);

        // List dengan pencarian & filter
        Santri::create([
            'nis' => '2026099',
            'nama' => 'Zaid Alumni',
            'kelas' => 'XII',
            'kamar' => 'AL-MUTTAQIN',
            'status' => 'lulus',
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/santri')
            ->assertOk()
            ->assertJsonPath('santris.0.nama', 'Muhammad Ali')
            ->assertJsonPath('santris.1.nama', 'Zaid Alumni');

        $this->withToken($token)
            ->getJson('/api/v1/santri?q=Muhammad&status=aktif')
            ->assertOk()
            ->assertJsonCount(1, 'santris')
            ->assertJsonPath('santris.0.nis', '2026001')
            ->assertJsonPath('ringkasan.total_aktif', 1)
            ->assertJsonPath('ringkasan.total_semua', 2);

        // Detail & Update (ganti foto)
        $this->withToken($token)
            ->getJson("/api/v1/santri/{$santriId}")
            ->assertOk()
            ->assertJsonPath('santri.nama', 'Muhammad Ali');

        $fotoBaru = UploadedFile::fake()->image('santri-baru.png', 300, 300);
        $updateRes = $this->withToken($token)->post("/api/v1/santri/{$santriId}", [
            '_method' => 'PUT',
            'nis' => '2026001',
            'nama' => 'Muhammad Ali Akbar',
            'status' => 'aktif',
            'kelas' => 'IX',
            'foto' => $fotoBaru,
        ], ['Accept' => 'application/json']);

        $updateRes->assertOk()
            ->assertJsonPath('santri.nama', 'Muhammad Ali Akbar');

        Storage::disk('public')->assertMissing($fotoPath);
        Storage::disk('public')->assertExists($updateRes->json('santri.foto'));

        // Unduh PDF daftar & biodata
        $pdfList = $this->withToken($token)->get('/api/v1/santri/cetak');
        $pdfList->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfList->headers->get('content-type'));

        $pdfBio = $this->withToken($token)->get("/api/v1/santri/{$santriId}/cetak");
        $pdfBio->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfBio->headers->get('content-type'));

        // Soft delete
        $this->withToken($token)
            ->deleteJson("/api/v1/santri/{$santriId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('santris', ['id' => $santriId]);
    }

    public function test_pengurus_api_crud_filter_and_photo_upload(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $token = $user->createToken('android-test')->plainTextToken;

        $foto = UploadedFile::fake()->image('pengurus.jpg', 300, 300);

        $createRes = $this->withToken($token)->post('/api/v1/pengurus', [
            'nama' => 'Ustadz Ridwan',
            'jabatan' => 'Sekretaris Umum',
            'divisi' => 'Kesekretariatan',
            'no_hp' => '081299988877',
            'periode_mulai' => '2025',
            'periode_selesai' => '2027',
            'is_aktif' => 1,
            'foto' => $foto,
        ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201)
            ->assertJsonPath('pengurus.nama', 'Ustadz Ridwan')
            ->assertJsonPath('pengurus.is_aktif', true);

        $pengurusId = $createRes->json('pengurus.id');
        $fotoPath = $createRes->json('pengurus.foto');
        Storage::disk('public')->assertExists($fotoPath);

        Pengurus::create([
            'nama' => 'Ustadz Lama',
            'jabatan' => 'Bendahara',
            'periode_mulai' => '2022',
            'periode_selesai' => '2024',
            'is_aktif' => false,
        ]);

        // Filter aktif & pencarian
        $this->withToken($token)
            ->getJson('/api/v1/pengurus?q=Ridwan&is_aktif=1')
            ->assertOk()
            ->assertJsonCount(1, 'penguruses')
            ->assertJsonPath('ringkasan.total_aktif', 1)
            ->assertJsonPath('ringkasan.total_semua', 2);

        // Detail & Update
        $this->withToken($token)
            ->getJson("/api/v1/pengurus/{$pengurusId}")
            ->assertOk()
            ->assertJsonPath('pengurus.jabatan', 'Sekretaris Umum');

        $this->withToken($token)
            ->putJson("/api/v1/pengurus/{$pengurusId}", [
                'nama' => 'Ustadz Ridwan Kamil',
                'jabatan' => 'Ketua Sekretariat',
                'divisi' => 'Kesekretariatan',
                'is_aktif' => false,
            ])
            ->assertOk()
            ->assertJsonPath('pengurus.nama', 'Ustadz Ridwan Kamil')
            ->assertJsonPath('pengurus.is_aktif', false);

        // Delete juga menghapus foto
        $this->withToken($token)
            ->deleteJson("/api/v1/pengurus/{$pengurusId}")
            ->assertOk();

        $this->assertDatabaseMissing('penguruses', ['id' => $pengurusId]);
        Storage::disk('public')->assertMissing($fotoPath);
    }
}
