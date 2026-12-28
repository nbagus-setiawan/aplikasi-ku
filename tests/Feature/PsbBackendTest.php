<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\PsbPendaftaran;
use App\Models\PsbPeriode;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PsbBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function buatPeriodeAktif(array $overrides = []): PsbPeriode
    {
        return PsbPeriode::create(array_merge([
            'nama_periode' => 'PSB Tahun Ajaran 2026/2027',
            'tanggal_buka' => now()->subDays(2)->toDateString(),
            'tanggal_tutup' => now()->addDays(10)->toDateString(),
            'kuota' => 50,
            'keterangan' => 'Gelombang 1',
            'is_aktif' => true,
        ], $overrides));
    }

    private function payloadPublik(array $overrides = []): array
    {
        return array_merge([
            'jenjang' => 'MTs',
            'jenis_kelamin' => 'Laki-laki',
            'nama_lengkap' => 'muhammad rizky pratama',
            'nik' => '1608012345670001',
            'tempat_lahir' => 'okutimur martapura',
            'tanggal_lahir' => '2012-05-14',
            'alamat' => 'desa jaya mulya kec. semendawai',
            'nama_ayah' => 'budi santoso',
            'nama_ibu' => 'siti aminah',
            'pekerjaan_ayah' => 'petani sawit',
            'pekerjaan_ibu' => 'ibu rumah tangga',
            'no_hp_ortu' => '0812-3456-7890',
            'alamat_orang_tua' => 'desa jaya mulya kec. semendawai',
            'file_nik_kk' => UploadedFile::fake()->image('kk.jpg', 300, 300),
            'file_akta_kelahiran' => UploadedFile::fake()->createWithContent(
                'akta.pdf',
                "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
            ),
            'file_identitas_ortu' => UploadedFile::fake()->image('ktp.png', 300, 300),
        ], $overrides);
    }

    public function test_tamu_tidak_dapat_mengakses_rute_admin_psb(): void
    {
        $periode = $this->buatPeriodeAktif();
        $this->post(route('publik.psb.store'), $this->payloadPublik());
        $pendaftar = PsbPendaftaran::first();

        $loginUrl = route('login');

        $this->get(route('admin.psb.index'))->assertRedirect($loginUrl);
        $this->post(route('admin.psb.periode.store'), [])->assertRedirect($loginUrl);
        $this->put(route('admin.psb.periode.update', $periode), [])->assertRedirect($loginUrl);
        $this->patch(route('admin.psb.periode.toggle', $periode))->assertRedirect($loginUrl);
        $this->delete(route('admin.psb.periode.destroy', $periode))->assertRedirect($loginUrl);
        $this->post(route('admin.psb.pendaftar.verifikasi', $pendaftar), ['aksi' => 'terima'])->assertRedirect($loginUrl);
        $this->delete(route('admin.psb.pendaftar.destroy', $pendaftar))->assertRedirect($loginUrl);
        $this->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'nik_kk']))->assertRedirect($loginUrl);
        $this->get(route('admin.psb.calon-santri.cetak'))->assertRedirect($loginUrl);
    }

    public function test_role_non_admin_super_ditolak_403_pada_semua_rute_admin_psb(): void
    {
        $sekretaris = User::factory()->create(['role' => 'sekretaris', 'is_active' => true]);
        $periode = $this->buatPeriodeAktif();

        $this->post(route('publik.psb.store'), $this->payloadPublik());
        $pendaftar = PsbPendaftaran::first();

        $this->actingAs($sekretaris)->get(route('admin.psb.index'))->assertForbidden();
        $this->actingAs($sekretaris)->post(route('admin.psb.periode.store'), [])->assertForbidden();
        $this->actingAs($sekretaris)->put(route('admin.psb.periode.update', $periode), [])->assertForbidden();
        $this->actingAs($sekretaris)->patch(route('admin.psb.periode.toggle', $periode))->assertForbidden();
        $this->actingAs($sekretaris)->delete(route('admin.psb.periode.destroy', $periode))->assertForbidden();
        $this->actingAs($sekretaris)->post(route('admin.psb.pendaftar.verifikasi', $pendaftar), ['aksi' => 'terima'])->assertForbidden();
        $this->actingAs($sekretaris)->delete(route('admin.psb.pendaftar.destroy', $pendaftar))->assertForbidden();
        $this->actingAs($sekretaris)->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'nik_kk']))->assertForbidden();
        $this->actingAs($sekretaris)->get(route('admin.psb.calon-santri.cetak'))->assertForbidden();
    }

    public function test_publik_pendaftaran_santri_menerima_periode_psb_aktif_dan_menampilkan_cta(): void
    {
        $periode = $this->buatPeriodeAktif();

        $this->get(route('publik.pendaftaran'))
            ->assertOk()
            ->assertViewHas('periodePsbAktif', fn ($p) => $p && $p->id === $periode->id)
            ->assertSee('Daftar Online Sekarang')
            ->assertSee(route('publik.psb'), false);
    }

    private function assertNoStoreSecurityHeaders(\Illuminate\Testing\TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Pragma', 'no-cache');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
    }

    public function test_halaman_publik_psb_render_saat_periode_buka_dan_tutup(): void
    {
        // Saat periode tutup (belum ada periode aktif)
        $closedResponse = $this->get(route('publik.psb'))
            ->assertOk()
            ->assertSee('Pendaftaran Calon Santri Baru Sedang Ditutup')
            ->assertSee('Cek Status Pendaftaran Calon Santri')
            ->assertDontSee('formatTitle');
        $this->assertNoStoreSecurityHeaders($closedResponse);

        // Saat periode buka: menampilkan formulir wizard 3 langkah, formatUpper/formatTitle, dan form cek status
        $this->buatPeriodeAktif();

        $openResponse = $this->get(route('publik.psb'))
            ->assertOk()
            ->assertSee('Data Calon Santri')
            ->assertSee('Data Orang Tua')
            ->assertSee('Upload Dokumen')
            ->assertSee('formatUpper', false)
            ->assertSee('formatTitle', false)
            ->assertSee('Cek Status Pendaftaran Calon Santri')
            ->assertDontSee('Pendaftaran Calon Santri Baru Sedang Ditutup');
        $this->assertNoStoreSecurityHeaders($openResponse);
    }

    public function test_publik_berhasil_mendaftar_psb_dan_file_tersimpan_di_disk_local_serta_terpisah_dari_santris(): void
    {
        $periode = $this->buatPeriodeAktif();
        \Illuminate\Support\Facades\Cache::put('sidebar_badges_counts', ['psb_menunggu' => 99], 60);

        $response = $this->post(route('publik.psb.store'), $this->payloadPublik());

        $response->assertRedirect(route('publik.psb'));
        $response->assertSessionHas('psb_sukses');
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has('sidebar_badges_counts'));

        $pendaftaran = PsbPendaftaran::first();
        $this->assertNotNull($pendaftaran);
        $this->assertSame($periode->id, $pendaftaran->psb_periode_id);
        $this->assertSame('PSB-' . now()->format('Y') . '-0001', $pendaftaran->kode_pendaftaran);
        $this->assertSame('MUHAMMAD RIZKY PRATAMA', $pendaftaran->nama_lengkap);
        $this->assertSame('BUDI SANTOSO', $pendaftaran->nama_ayah);
        $this->assertSame('SITI AMINAH', $pendaftaran->nama_ibu);
        $this->assertSame('Okutimur Martapura', $pendaftaran->tempat_lahir);
        $this->assertSame('Petani Sawit', $pendaftaran->pekerjaan_ayah);
        $this->assertSame('menunggu', $pendaftaran->status);

        // Semua berkas harus tersimpan di disk 'local' (private), bukan disk 'public'
        foreach ([$pendaftaran->file_nik_kk, $pendaftaran->file_akta_kelahiran, $pendaftaran->file_identitas_ortu] as $path) {
            $this->assertStringStartsWith("psb/{$pendaftaran->kode_pendaftaran}/", $path);
            Storage::disk('local')->assertExists($path);
            Storage::disk('public')->assertMissing($path);
        }

        // Terpisah total dari tabel santris
        $this->assertSame(0, Santri::count());
    }

    public function test_validasi_magic_bytes_menolak_pdf_palsu_dan_gambar_rusak(): void
    {
        $this->buatPeriodeAktif();

        $fakePdf = UploadedFile::fake()->createWithContent('akta.pdf', 'Bukan file PDF asli');
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'file_akta_kelahiran' => $fakePdf,
        ]))->assertSessionHasErrors('file_akta_kelahiran');

        $invalidVersionPdf = UploadedFile::fake()->createWithContent('akta.pdf', "%PDF-9.9\n%%EOF");
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'file_akta_kelahiran' => $invalidVersionPdf,
        ]))->assertSessionHasErrors('file_akta_kelahiran');

        $truncatedPdf = UploadedFile::fake()->createWithContent('akta.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj");
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'file_akta_kelahiran' => $truncatedPdf,
        ]))->assertSessionHasErrors('file_akta_kelahiran');

        $jsPdf = UploadedFile::fake()->createWithContent(
            'akta.pdf',
            "%PDF-1.4\n1 0 obj\n<< /S /JavaScript /JS (app.alert(1)) >>\nendobj\n%%EOF"
        );
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'file_akta_kelahiran' => $jsPdf,
        ]))->assertSessionHasErrors('file_akta_kelahiran');

        $launchPdf = UploadedFile::fake()->createWithContent(
            'akta.pdf',
            "%PDF-2.0\n1 0 obj\n<< /S /Launch >>\nendobj\n%%EOF"
        );
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'file_akta_kelahiran' => $launchPdf,
        ]))->assertSessionHasErrors('file_akta_kelahiran');

        // Gambar GIF (bukan JPEG/PNG/WEBP) atau gambar rusak harus ditolak
        $gifBytes = "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;";
        $gifAsJpg = UploadedFile::fake()->createWithContent('kk.jpg', $gifBytes);
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'file_nik_kk' => $gifAsJpg,
        ]))->assertSessionHasErrors('file_nik_kk');

        $this->assertDatabaseCount('psb_pendaftarans', 0);
    }

    public function test_defense_in_depth_fillable_mencegah_mass_assignment_atribut_sensitif(): void
    {
        $model = new PsbPendaftaran([
            'psb_periode_id' => 999,
            'kode_pendaftaran' => 'PSB-HACK-0001',
            'status' => PsbPendaftaran::STATUS_DITERIMA,
            'catatan_verifikasi' => 'Disetujui sendiri',
            'diverifikasi_oleh' => 1,
            'diverifikasi_at' => now(),
            'ip_address' => '1.2.3.4',
            'nama_lengkap' => 'CALON SANTRI',
        ]);

        $this->assertNull($model->psb_periode_id);
        $this->assertNull($model->kode_pendaftaran);
        $this->assertNull($model->status);
        $this->assertNull($model->catatan_verifikasi);
        $this->assertNull($model->diverifikasi_oleh);
        $this->assertNull($model->diverifikasi_at);
        $this->assertNull($model->ip_address);
        $this->assertSame('CALON SANTRI', $model->nama_lengkap);
    }

    public function test_honeypot_website_menolak_spam_tanpa_menyimpan_data(): void
    {
        $this->buatPeriodeAktif();

        $response = $this->post(route('publik.psb.store'), [
            'website' => 'https://spam.example.com',
            'nama_lengkap' => 'Bot Spam',
        ]);

        $response->assertRedirect(route('publik.psb'));
        $response->assertSessionHas('psb_sukses');
        $this->assertDatabaseCount('psb_pendaftarans', 0);
    }

    public function test_nik_duplikat_pada_periode_aktif_ditolak_kecuali_jika_sebelumnya_ditolak(): void
    {
        $periode = $this->buatPeriodeAktif();

        $this->post(route('publik.psb.store'), $this->payloadPublik())->assertRedirect(route('publik.psb'));

        // Daftar ulang dengan NIK yang sama saat status masih menunggu
        $this->post(route('publik.psb.store'), $this->payloadPublik())
            ->assertSessionHasErrors('nik');

        // Bila status sebelumnya ditolak, NIK tersebut boleh mendaftar kembali
        $first = PsbPendaftaran::first();
        $first->status = PsbPendaftaran::STATUS_DITOLAK;
        $first->save();

        $this->post(route('publik.psb.store'), $this->payloadPublik())
            ->assertRedirect(route('publik.psb'));

        $this->assertSame(2, PsbPendaftaran::where('psb_periode_id', $periode->id)->count());
        $this->assertSame('PSB-' . now()->format('Y') . '-0002', PsbPendaftaran::latest('id')->value('kode_pendaftaran'));
    }

    public function test_pendaftaran_ditolak_jika_periode_tutup_atau_kuota_penuh(): void
    {
        // Tidak ada periode aktif
        $this->post(route('publik.psb.store'), $this->payloadPublik())
            ->assertSessionHasErrors('periode');

        // Kuota 1 orang
        $periode = $this->buatPeriodeAktif(['kuota' => 1]);
        $this->post(route('publik.psb.store'), $this->payloadPublik(['nik' => '1608012345670001']))
            ->assertRedirect(route('publik.psb'));

        $this->assertFalse($periode->fresh()->isSedangBuka());

        // Pendaftar ke-2 ditolak karena kuota penuh
        $this->post(route('publik.psb.store'), $this->payloadPublik(['nik' => '1608012345670002']))
            ->assertSessionHasErrors('periode');
    }

    public function test_cek_status_publik_menolak_bypass_query_string_dan_wajib_via_post_dengan_rate_limit(): void
    {
        $this->buatPeriodeAktif();
        $this->post(route('publik.psb.store'), $this->payloadPublik());
        $pendaftar = PsbPendaftaran::first();

        // Query string GET tidak boleh memproses atau membocorkan hasil cek status
        $this->get(route('publik.psb', [
            'kode' => $pendaftar->kode_pendaftaran,
            'nik' => $pendaftar->nik,
        ]))
            ->assertOk()
            ->assertViewHas('cekStatusResult', null)
            ->assertViewHas('cekStatusError', null);

        // Validasi gagal pada POST cek-status mengarahkan ke #cek-status
        $this->post(route('publik.psb.cek'), [
            'kode_pendaftaran' => $pendaftar->kode_pendaftaran,
            'nik' => 'bukan-16-digit',
        ])
            ->assertRedirect(route('publik.psb') . '#cek-status')
            ->assertSessionHasErrors('nik');

        // Kode benar tapi NIK salah
        $this->post(route('publik.psb.cek'), [
            'kode_pendaftaran' => $pendaftar->kode_pendaftaran,
            'nik' => '1608012345679999',
        ])
            ->assertRedirect(route('publik.psb') . '#cek-status')
            ->assertSessionHas('cek_status_error');

        // Kombinasi valid (case-insensitive pada kode)
        $response = $this->post(route('publik.psb.cek'), [
            'kode_pendaftaran' => strtolower($pendaftar->kode_pendaftaran),
            'nik' => $pendaftar->nik,
        ]);

        $response->assertRedirect(route('publik.psb') . '#cek-status');
        $response->assertSessionHas('cek_status_result', function ($result) use ($pendaftar) {
            return $result['kode_pendaftaran'] === $pendaftar->kode_pendaftaran
                && $result['status'] === 'menunggu'
                && ! array_key_exists('file_nik_kk', $result)
                && ! array_key_exists('no_hp_ortu', $result);
        });
    }

    public function test_cek_status_publik_dibatasi_rate_limiter_8_per_menit(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post(route('publik.psb.cek'), [
                'kode_pendaftaran' => 'PSB-2026-9999',
                'nik' => '1608012345679999',
            ])->assertRedirect(route('publik.psb') . '#cek-status');
        }

        $this->post(route('publik.psb.cek'), [
            'kode_pendaftaran' => 'PSB-2026-9999',
            'nik' => '1608012345679999',
        ])->assertStatus(429);
    }

    public function test_admin_super_dapat_mengelola_periode_verifikasi_soft_delete_dan_akses_dokumen_private(): void
    {
        $admin = User::factory()->create(['role' => 'admin_super', 'is_active' => true]);

        // Tambah 2 periode, aktifkan yang ke-2 harus menonaktifkan yang pertama
        $this->actingAs($admin)
            ->post(route('admin.psb.periode.store'), [
                'nama_periode' => 'Gelombang 1',
                'tanggal_buka' => now()->subDays(5)->toDateString(),
                'tanggal_tutup' => now()->addDays(5)->toDateString(),
                'kuota' => 20,
                'is_aktif' => true,
            ])->assertRedirect(route('admin.psb.index', ['tab' => 'periode']));

        $this->actingAs($admin)
            ->post(route('admin.psb.periode.store'), [
                'nama_periode' => 'Gelombang 2',
                'tanggal_buka' => now()->subDays(1)->toDateString(),
                'tanggal_tutup' => now()->addDays(15)->toDateString(),
                'kuota' => 30,
                'is_aktif' => true,
            ])->assertRedirect(route('admin.psb.index', ['tab' => 'periode']));

        $p1 = PsbPeriode::where('nama_periode', 'Gelombang 1')->first();
        $p2 = PsbPeriode::where('nama_periode', 'Gelombang 2')->first();
        $this->assertFalse($p1->is_aktif);
        $this->assertTrue($p2->is_aktif);

        // Toggle periode 1 aktif -> periode 2 nonaktif
        $this->actingAs($admin)
            ->patch(route('admin.psb.periode.toggle', $p1))
            ->assertRedirect(route('admin.psb.index', ['tab' => 'periode']));
        $this->assertTrue($p1->fresh()->is_aktif);
        $this->assertFalse($p2->fresh()->is_aktif);

        // Hapus periode 2 yang belum punya pendaftar -> berhasil
        $this->actingAs($admin)
            ->delete(route('admin.psb.periode.destroy', $p2))
            ->assertRedirect(route('admin.psb.index', ['tab' => 'periode']));
        $this->assertDatabaseMissing('psb_periodes', ['id' => $p2->id]);

        // Pendaftar masuk ke periode 1
        $this->post(route('publik.psb.store'), $this->payloadPublik());
        $pendaftar = PsbPendaftaran::first();

        // Periode 1 tidak boleh dihapus karena sudah punya pendaftar (pesan menyertakan jumlah)
        $this->actingAs($admin)
            ->delete(route('admin.psb.periode.destroy', $p1))
            ->assertSessionHas('error', fn (string $msg) => str_contains($msg, '1 data pendaftar'));
        $this->assertDatabaseHas('psb_periodes', ['id' => $p1->id]);

        // Tolak tanpa catatan -> validasi gagal
        $this->actingAs($admin)
            ->post(route('admin.psb.pendaftar.verifikasi', $pendaftar), [
                'aksi' => 'tolak',
            ])->assertSessionHasErrors('catatan_verifikasi');

        // Terima pendaftar + pastikan cache sidebar badge dibersihkan
        \Illuminate\Support\Facades\Cache::put('sidebar_badges_counts', ['psb_menunggu' => 1], 60);
        $this->actingAs($admin)
            ->post(route('admin.psb.pendaftar.verifikasi', $pendaftar), [
                'aksi' => 'terima',
                'catatan_verifikasi' => 'Berkas lengkap',
            ])->assertRedirect(route('admin.psb.index', ['tab' => 'verifikasi']));
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has('sidebar_badges_counts'));

        $pendaftar->refresh();
        $this->assertSame('diterima', $pendaftar->status);
        $this->assertSame($admin->id, $pendaftar->diverifikasi_oleh);
        $this->assertNotNull($pendaftar->diverifikasi_at);

        // Verifikasi ulang pada pendaftar yang sudah diverifikasi harus ditolak
        $this->actingAs($admin)
            ->post(route('admin.psb.pendaftar.verifikasi', $pendaftar), [
                'aksi' => 'tolak',
                'catatan_verifikasi' => 'Coba ubah status',
            ])
            ->assertRedirect(route('admin.psb.index', ['tab' => 'verifikasi']))
            ->assertSessionHas('error', 'Pendaftaran ini sudah diverifikasi sebelumnya.');
        $this->assertSame('diterima', $pendaftar->fresh()->status);

        // Akses dokumen private oleh admin_super beserta header keamanan
        $inlineResponse = $this->actingAs($admin)
            ->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'nik_kk']));
        $inlineResponse->assertOk();
        $inlineResponse->assertHeader('Content-Type', 'image/jpeg');
        $inlineResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $inlineResponse->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->assertStringContainsString('inline;', (string) $inlineResponse->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $inlineResponse->headers->get('Cache-Control'));

        // Preview inline PDF wajib mengirim CSP yang mengizinkan viewer PDF bawaan browser
        $inlinePdfResponse = $this->actingAs($admin)
            ->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'akta_kelahiran']));
        $inlinePdfResponse->assertOk();
        $inlinePdfResponse->assertHeader('Content-Type', 'application/pdf');
        $inlinePdfResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $inlinePdfResponse->assertHeader('Content-Security-Policy', "default-src 'none'; object-src 'self'; frame-ancestors 'self'");
        $this->assertStringContainsString('inline;', (string) $inlinePdfResponse->headers->get('Content-Disposition'));

        // Download PDF (?download=1) tetap menggunakan CSP sandbox
        $downloadResponse = $this->actingAs($admin)
            ->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'akta_kelahiran', 'download' => 1]));
        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('Content-Type', 'application/pdf');
        $downloadResponse->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->assertStringContainsString('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));

        // Jenis dokumen tidak valid -> 404
        $this->actingAs($admin)
            ->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'sembarang']))
            ->assertNotFound();

        // Uji ekstensi non-whitelist ditolak 403
        $badPath = 'psb/PSB-TEST/payload.svg';
        Storage::disk('local')->put($badPath, '<svg></svg>');
        $pendaftar->file_identitas_ortu = $badPath;
        $pendaftar->save();
        $this->actingAs($admin)
            ->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'identitas_ortu']))
            ->assertForbidden();

        // Uji pencegahan path traversal bila path di DB dimanipulasi
        $pendaftar->file_nik_kk = '../.env';
        $pendaftar->save();
        $this->actingAs($admin)
            ->get(route('admin.psb.pendaftar.dokumen', [$pendaftar, 'nik_kk']))
            ->assertNotFound();

        // Soft delete pendaftar (mode redirect) + bersihkan cache sidebar badge
        \Illuminate\Support\Facades\Cache::put('sidebar_badges_counts', ['psb_menunggu' => 1], 60);
        $this->actingAs($admin)
            ->delete(route('admin.psb.pendaftar.destroy', $pendaftar), ['tab' => 'calon_santri'])
            ->assertRedirect(route('admin.psb.index', ['tab' => 'calon_santri']));
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has('sidebar_badges_counts'));

        $this->assertSoftDeleted('psb_pendaftarans', ['id' => $pendaftar->id]);
        $this->assertSame(0, Santri::count());

        // Soft delete pendaftar kedua dengan expectsJson() -> kembalikan JSON
        $this->post(route('publik.psb.store'), $this->payloadPublik(['nik' => '1608012345670099']));
        $pendaftar2 = PsbPendaftaran::latest('id')->first();

        $this->actingAs($admin)
            ->deleteJson(route('admin.psb.pendaftar.destroy', $pendaftar2))
            ->assertOk()
            ->assertJson([
                'success' => true,
            ]);
        $this->assertSoftDeleted('psb_pendaftarans', ['id' => $pendaftar2->id]);
    }

    public function test_isolasi_filter_tab_di_panel_admin_psb(): void
    {
        $admin = User::factory()->create(['role' => 'admin_super', 'is_active' => true]);
        $this->buatPeriodeAktif();

        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'nama_lengkap' => 'Ahmad Menunggu',
            'nik' => '1608012345670011',
        ]));
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'nama_lengkap' => 'Budi Diterima',
            'nik' => '1608012345670012',
        ]));
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'nama_lengkap' => 'Candra Ditolak',
            'nik' => '1608012345670013',
        ]));

        $budi = PsbPendaftaran::where('nik', '1608012345670012')->first();
        $budi->status = PsbPendaftaran::STATUS_DITERIMA;
        $budi->save();

        $candra = PsbPendaftaran::where('nik', '1608012345670013')->first();
        $candra->status = PsbPendaftaran::STATUS_DITOLAK;
        $candra->save();

        // Filter q=Budi pada tab=calon_santri tidak boleh memfilter antreanVerifikasi
        $this->actingAs($admin)
            ->get(route('admin.psb.index', ['tab' => 'calon_santri', 'q' => 'Budi']))
            ->assertOk()
            ->assertViewHas('antreanVerifikasi', fn ($items) => $items->total() === 1)
            ->assertViewHas('calonSantris', fn ($items) => $items->total() === 1);

        // Filter q=Ahmad pada tab=verifikasi tidak boleh memfilter calonSantris
        $this->actingAs($admin)
            ->get(route('admin.psb.index', ['tab' => 'verifikasi', 'q' => 'Ahmad']))
            ->assertOk()
            ->assertViewHas('antreanVerifikasi', fn ($items) => $items->total() === 1)
            ->assertViewHas('calonSantris', fn ($items) => $items->total() === 1);

        // Filter status=semua pada tab=calon_santri hanya menyertakan diterima & ditolak (tidak membocorkan menunggu)
        $this->actingAs($admin)
            ->get(route('admin.psb.index', ['tab' => 'calon_santri', 'status' => 'semua']))
            ->assertOk()
            ->assertViewHas('calonSantris', function ($items) {
                $statuses = $items->getCollection()->pluck('status')->all();

                return $items->total() === 2
                    && ! in_array(PsbPendaftaran::STATUS_MENUNGGU, $statuses, true);
            });

        // Escape wildcard LIKE: pencarian q='%' atau q='_' tidak boleh mengembalikan semua pendaftar
        $this->actingAs($admin)
            ->get(route('admin.psb.index', ['tab' => 'verifikasi', 'q' => '%']))
            ->assertOk()
            ->assertViewHas('antreanVerifikasi', fn ($items) => $items->total() === 0);

        $this->actingAs($admin)
            ->get(route('admin.psb.index', ['tab' => 'calon_santri', 'status' => 'semua', 'q' => '_']))
            ->assertOk()
            ->assertViewHas('calonSantris', fn ($items) => $items->total() === 0);
    }

    public function test_admin_super_render_ketiga_tab_psb_dan_sidebar_tunggal(): void
    {
        $admin = User::factory()->create(['role' => 'admin_super', 'is_active' => true]);
        $this->buatPeriodeAktif();

        $this->post(route('publik.psb.store'), $this->payloadPublik());
        $pendaftar = PsbPendaftaran::first();

        $this->actingAs($admin)
            ->post(route('admin.psb.pendaftar.verifikasi', $pendaftar), [
                'aksi' => 'terima',
                'catatan_verifikasi' => 'Lengkap',
            ])->assertRedirect(route('admin.psb.index', ['tab' => 'verifikasi']));

        // Data tetap terpisah dari tabel santris setelah diterima
        $this->assertSame(0, Santri::count());

        foreach (['periode', 'verifikasi', 'calon_santri'] as $tab) {
            $response = $this->actingAs($admin)
                ->get(route('admin.psb.index', ['tab' => $tab]));

            $response->assertOk()
                ->assertSee('Penerimaan Calon Santri Baru (PSB Online)');
            $this->assertNoStoreSecurityHeaders($response);

            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, '<span>PSB Online</span>'));

            $mainStart = strpos($html, '<main');
            $mainHtml = $mainStart !== false ? substr($html, $mainStart) : $html;
            $this->assertStringNotContainsString(route('admin.santri.create'), $mainHtml);
            $this->assertStringNotContainsString(route('admin.santri.index'), $mainHtml);
        }
    }

    public function test_cetak_calon_santri_pdf_oleh_admin_super(): void
    {
        $admin = User::factory()->create(['role' => 'admin_super', 'is_active' => true]);
        $periode = $this->buatPeriodeAktif();

        $this->post(route('publik.psb.store'), $this->payloadPublik());
        $pendaftar = PsbPendaftaran::first();
        $pendaftar->status = PsbPendaftaran::STATUS_DITERIMA;
        $pendaftar->diverifikasi_oleh = $admin->id;
        $pendaftar->diverifikasi_at = now();
        $pendaftar->save();

        // Buat juga pendaftar menunggu untuk memastikan cetak status=semua tidak menyertakannya
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'nama_lengkap' => 'Pendaftar Menunggu Rahasia',
            'nik' => '1608012345670088',
        ]));

        $captured = [];
        \Illuminate\Support\Facades\View::composer('psb.pdf-calon-santri', function ($view) use (&$captured) {
            $data = $view->getData();
            $captured = [
                'statuses' => $data['calonSantris']->pluck('status')->all(),
                'judulPeriode' => $data['judulPeriode'] ?? null,
                'logoKop' => $data['logoKop'] ?? null,
                'hasKopGambar' => array_key_exists('kopGambar', $data),
            ];
        });

        $response = $this->actingAs($admin)
            ->get(route('admin.psb.calon-santri.cetak', ['status' => 'semua']));

        $response->assertOk();
        $this->assertNoStoreSecurityHeaders($response);
        $this->assertSame([PsbPendaftaran::STATUS_DITERIMA], $captured['statuses']);
        $this->assertSame($periode->nama_periode, $captured['judulPeriode']);
        $this->assertFalse($captured['hasKopGambar']);
        if (extension_loaded('gd')) {
            $this->assertIsString($captured['logoKop']);
            $this->assertStringStartsWith('data:image/png;base64,', $captured['logoKop']);
        }
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_cetak_calon_santri_pdf_menentukan_judul_periode_dengan_dan_tanpa_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin_super', 'is_active' => true]);

        // Pastikan pengaturan kop lama tidak mengganggu cetak PDF baru
        Pengaturan::set('kop_tipe', 'gambar');
        Pengaturan::set('kop_gambar', 'kop/tidak-ada.png');

        $periodeLama = $this->buatPeriodeAktif([
            'nama_periode' => 'PSB Gelombang Lama 2025/2026',
            'is_aktif' => true,
        ]);
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'nama_lengkap' => 'Santri Periode Lama',
            'nik' => '1608012345670101',
        ]));
        $pendaftarLama = PsbPendaftaran::where('nik', '1608012345670101')->first();
        $pendaftarLama->status = PsbPendaftaran::STATUS_DITERIMA;
        $pendaftarLama->save();

        // Nonaktifkan periode lama, aktifkan periode baru (belum ada pendaftar di periode baru)
        $periodeLama->update(['is_aktif' => false]);
        $periodeBaru = $this->buatPeriodeAktif([
            'nama_periode' => 'PSB Gelombang Baru 2026/2027',
            'is_aktif' => true,
        ]);

        $captured = [];
        \Illuminate\Support\Facades\View::composer('psb.pdf-calon-santri', function ($view) use (&$captured) {
            $data = $view->getData();
            $captured = [
                'judulPeriode' => $data['judulPeriode'] ?? null,
                'count' => $data['calonSantris']->count(),
                'logoKop' => $data['logoKop'] ?? null,
            ];
        });

        // 1. Tanpa filter psb_periode_id & semua data berasal dari 1 periode unik -> pakai nama periode tsb
        $respSingle = $this->actingAs($admin)
            ->get(route('admin.psb.calon-santri.cetak'));
        $respSingle->assertOk();
        $this->assertNoStoreSecurityHeaders($respSingle);
        $this->assertSame($periodeLama->nama_periode, $captured['judulPeriode']);
        $this->assertSame(1, $captured['count']);
        $this->assertStringStartsWith('%PDF-', $respSingle->getContent());

        // 2. Tambah pendaftar diterima di periode baru -> tanpa filter ada >1 periode unik -> pakai periode aktif
        $this->post(route('publik.psb.store'), $this->payloadPublik([
            'nama_lengkap' => 'Santri Periode Baru',
            'nik' => '1608012345670102',
        ]));
        $pendaftarBaru = PsbPendaftaran::where('nik', '1608012345670102')->first();
        $pendaftarBaru->status = PsbPendaftaran::STATUS_DITERIMA;
        $pendaftarBaru->save();

        $respMulti = $this->actingAs($admin)
            ->get(route('admin.psb.calon-santri.cetak'));
        $respMulti->assertOk();
        $this->assertNoStoreSecurityHeaders($respMulti);
        $this->assertSame($periodeBaru->nama_periode, $captured['judulPeriode']);
        $this->assertSame(2, $captured['count']);
        $this->assertStringStartsWith('%PDF-', $respMulti->getContent());

        // 3. Filter eksplisit psb_periode_id => periodeLama -> judulPeriode & data mengikuti periodeLama
        $respFiltered = $this->actingAs($admin)
            ->get(route('admin.psb.calon-santri.cetak', ['psb_periode_id' => $periodeLama->id]));
        $respFiltered->assertOk();
        $this->assertNoStoreSecurityHeaders($respFiltered);
        $this->assertSame($periodeLama->nama_periode, $captured['judulPeriode']);
        $this->assertSame(1, $captured['count']);
        $this->assertStringStartsWith('%PDF-', $respFiltered->getContent());

        // 4. Data kosong & tidak ada periode aktif -> fallback 'Semua Periode'
        $periodeBaru->update(['is_aktif' => false]);
        $respEmpty = $this->actingAs($admin)
            ->get(route('admin.psb.calon-santri.cetak', ['jenjang' => 'MA']));
        $respEmpty->assertOk();
        $this->assertNoStoreSecurityHeaders($respEmpty);
        $this->assertSame('Semua Periode', $captured['judulPeriode']);
        $this->assertSame(0, $captured['count']);
        $this->assertStringStartsWith('%PDF-', $respEmpty->getContent());
    }
}
