<?php

namespace Tests\Feature;

use App\Models\DaftarUlang;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DaftarUlangTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_bisa_mengakses_admin_daftar_ulang(): void
    {
        $this->get('/admin/daftar-ulang')->assertRedirect('/login');
    }

    public function test_publik_dapat_mengakses_dan_mengirim_formulir_daftar_ulang(): void
    {
        Storage::fake('public');

        $this->get(route('publik.daftar-ulang'))
            ->assertOk()
            ->assertSee('Formulir Daftar Ulang Santri');

        $response = $this->post(route('publik.daftar-ulang.store'), [
            'nis' => '20240105',
            'nama' => 'ahmad fauzi',
            'tempat_lahir' => 'way handak',
            'tanggal_lahir' => '2009-05-12',
            'alamat' => 'ds. jaya mulya kec. martapura',
            'nama_wali' => 'bapak fauzi',
            'hp_wali' => '081234567890',
            'kamar' => 'Al-Ghazali',
            'kelas' => 'XI A',
            'tahun_masuk' => '2024',
            'foto' => UploadedFile::fake()->image('santri.jpg', 300, 300),
        ]);

        $response->assertRedirect(route('publik.daftar-ulang'));
        $response->assertSessionHas('daftar_ulang_sukses');

        $this->assertDatabaseHas('daftar_ulangs', [
            'nis' => '20240105',
            'nama' => 'AHMAD FAUZI',
            'nama_wali' => 'BAPAK FAUZI',
            'tempat_lahir' => 'Way Handak',
            'alamat' => 'Ds. Jaya Mulya Kec. Martapura',
            'kamar' => 'Al-Ghazali',
            'kelas' => 'XI A',
        ]);

        $du = DaftarUlang::first();
        $this->assertNotNull($du->foto);
        Storage::disk('public')->assertExists($du->foto);
    }

    public function test_validasi_nama_wajib_diisi_pada_formulir_publik(): void
    {
        $this->post(route('publik.daftar-ulang.store'), [
            'nis' => '20240105',
            'nama' => '',
        ])->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('daftar_ulangs', 0);
    }

    public function test_sekretaris_dapat_memperbarui_data_santri_dan_antrean_terhapus(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $santri = Santri::create([
            'nis' => '20240105',
            'nama' => 'Ahmad Fauzi',
            'tempat_lahir' => 'Muara Enim',
            'alamat' => 'Alamat Lama',
            'nama_wali' => 'Wali Lama',
            'hp_wali' => '081111111111',
            'kamar' => 'Ibnu Sina',
            'kelas' => 'X A',
            'tahun_masuk' => '2024',
            'status' => 'aktif',
        ]);

        $fotoPath = UploadedFile::fake()->image('baru.jpg')->store('daftar-ulang', 'public');
        $du = DaftarUlang::create([
            'nis' => '20240105',
            'nama' => 'Ahmad Fauzi',
            'alamat' => '', // Kosong: tidak boleh menimpa Alamat Lama
            'hp_wali' => '081398765432',
            'kamar' => 'Al-Ghazali',
            'kelas' => 'XI A',
            'foto' => $fotoPath,
        ]);

        $this->actingAs($user)
            ->get(route('admin.daftar-ulang.index'))
            ->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Bagikan Link');

        $this->actingAs($user)
            ->getJson(route('admin.daftar-ulang.cari-santri', ['q' => 'Ahmad', 'nis' => '20240105']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $santri->id)
            ->assertJsonPath('data.0.cocok_nis', true);

        $this->actingAs($user)
            ->post(route('admin.daftar-ulang.terapkan', $du), [
                'santri_id' => $santri->id,
            ])
            ->assertRedirect(route('admin.daftar-ulang.index'))
            ->assertSessionHas('success');

        $santri->refresh();
        $this->assertSame('Al-Ghazali', $santri->kamar);
        $this->assertSame('XI A', $santri->kelas);
        $this->assertSame('081398765432', $santri->hp_wali);
        $this->assertSame('Alamat Lama', $santri->alamat);
        $this->assertNotNull($santri->foto);
        $this->assertStringStartsWith('foto-santri/', $santri->foto);
        Storage::disk('public')->assertExists($santri->foto);

        // Data di antrean daftar ulang harus hilang setelah berhasil diterapkan
        $this->assertDatabaseMissing('daftar_ulangs', ['id' => $du->id]);
    }

    public function test_sekretaris_dapat_menghapus_antrean_daftar_ulang(): void
    {
        $user = User::factory()->create();
        $du = DaftarUlang::create([
            'nama' => 'Pengajuan Spam',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.daftar-ulang.destroy', $du))
            ->assertRedirect(route('admin.daftar-ulang.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('daftar_ulangs', ['id' => $du->id]);
    }
}
