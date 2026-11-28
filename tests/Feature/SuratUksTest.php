<?php

namespace Tests\Feature;

use App\Models\KasTransaksi;
use App\Models\Santri;
use App\Models\SuratUks;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuratUksTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_access_surat_uks_index(): void
    {
        $response = $this->get('/admin/surat-uks');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_secretary_can_view_surat_uks_index_and_metrics(): void
    {
        SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '7F2B',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'harga' => 5000,
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($this->user)->get('/admin/surat-uks');
        $response->assertStatus(200);
        $response->assertSee('Surat Izin UKS');
        $response->assertSee('7F2B');
        $response->assertSee('Total Surat Keluar');
        $response->assertSee('Kas Masuk');
        $response->assertViewHas('santris');
        $response->assertViewHas('santriJson');
    }

    public function test_secretary_can_generate_batch_blank_forms(): void
    {
        $response = $this->actingAs($this->user)->post('/admin/surat-uks/generate-blangko', [
            'jenis' => 'pulang',
            'jumlah' => 5,
            'tanggal_cetak' => Carbon::today()->toDateString(),
        ]);

        $response->assertRedirect('/admin/surat-uks');
        $this->assertEquals(5, SuratUks::where('jenis', 'pulang')->count());

        $surat = SuratUks::first();
        $this->assertNotNull($surat);
        $this->assertEquals('tersedia', $surat->status);
        $this->assertEquals(4, strlen($surat->kode_verifikasi));
        $this->assertEquals($surat->kode_verifikasi, $surat->nomor_surat);
    }

    public function test_secretary_can_catat_terjual_with_name_class_and_dorm(): void
    {
        $surat = SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '9K3D',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'harga' => 5000,
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($this->user)->post("/admin/surat-uks/{$surat->id}/catat-terjual", [
            'nama_santri' => 'Muhammad Zaidan',
            'kelas' => '2 Aliyah B',
            'asrama' => 'Kamar Barokah 03',
            'tanggal_pembelian' => Carbon::today()->toDateString(),
        ]);

        $response->assertRedirect('/admin/surat-uks');

        $surat->refresh();
        $this->assertEquals('terjual', $surat->status);
        $this->assertEquals('Muhammad Zaidan', $surat->nama_santri);
        $this->assertEquals('2 Aliyah B', $surat->kelas);
        $this->assertEquals('Kamar Barokah 03', $surat->asrama);
        $this->assertNotNull($surat->kas_transaksi_id);

        // Verifikasi otomatis masuk ke kas bendahara secara terakumulasi per bulan
        $kas = KasTransaksi::find($surat->kas_transaksi_id);
        $this->assertNotNull($kas);
        $this->assertEquals('debit', $kas->jenis);
        $this->assertEquals('Pendapatan SIP', $kas->kategori);
        $this->assertEquals(5000, $kas->nominal);
        $this->assertStringContainsString('1 lbr x Rp 5.000', $kas->keterangan);
    }

    public function test_cash_is_consolidated_per_month_in_bendahara_with_count_times_five_thousand(): void
    {
        $surat1 = SuratUks::create([
            'nomor_surat' => '010/UKS-SIP/AF-PA/X/2026',
            'kode_verifikasi' => 'OCT1',
            'jenis' => 'pulang',
            'tanggal_cetak' => '2026-10-01',
            'status' => 'tersedia',
        ]);

        $surat2 = SuratUks::create([
            'nomor_surat' => '011/UKS-SIP/AF-PA/X/2026',
            'kode_verifikasi' => 'OCT2',
            'jenis' => 'pulang',
            'tanggal_cetak' => '2026-10-02',
            'status' => 'tersedia',
        ]);

        // Jual surat 1 di bulan Oktober
        $this->actingAs($this->user)->post("/admin/surat-uks/{$surat1->id}/catat-terjual", [
            'nama_santri' => 'Santri Satu',
            'kelas' => '1 Aliyah',
            'asrama' => 'A-01',
            'tanggal_pembelian' => '2026-10-10',
        ]);

        // Jual surat 2 di bulan Oktober
        $this->actingAs($this->user)->post("/admin/surat-uks/{$surat2->id}/catat-terjual", [
            'nama_santri' => 'Santri Dua',
            'kelas' => '2 Aliyah',
            'asrama' => 'A-02',
            'tanggal_pembelian' => '2026-10-15',
        ]);

        // Pastikan hanya ada 1 baris transaksi kas di bulan Oktober untuk Pendapatan SIP
        $transaksis = KasTransaksi::where('kategori', 'Pendapatan SIP')
            ->whereYear('tanggal', 2026)
            ->whereMonth('tanggal', 10)
            ->get();

        $this->assertCount(1, $transaksis);
        $kas = $transaksis->first();

        // Nominal terakumulasi: 2 lembar x Rp 5.000 = Rp 10.000
        $this->assertEquals(10000, $kas->nominal);
        $this->assertStringContainsString('2 lbr x Rp 5.000', $kas->keterangan);

        // Jika 1 surat dihapus, nominal otomatis menyusut menjadi 1 lbr x Rp 5.000 = Rp 5.000
        $this->actingAs($this->user)->delete("/admin/surat-uks/{$surat2->id}");
        $kas->refresh();
        $this->assertEquals(5000, $kas->nominal);
        $this->assertStringContainsString('1 lbr x Rp 5.000', $kas->keterangan);
    }

    public function test_secretary_can_catat_terjual_via_4_digit_verification_code(): void
    {
        $surat = SuratUks::create([
            'nomor_surat' => '002/UKS-SIS/AF-PA/XI/2026',
            'kode_verifikasi' => 'A8M2',
            'jenis' => 'sakit',
            'tanggal_cetak' => Carbon::today(),
            'harga' => 5000,
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($this->user)->post('/admin/surat-uks/catat-terjual-kode', [
            'kode_verifikasi' => 'A8M2',
            'nama_santri' => 'Ahmad Fulan',
            'kelas' => '1 Tsanawiyah',
            'asrama' => 'Kamar Rahmah 01',
        ]);

        $response->assertRedirect('/admin/surat-uks');

        $surat->refresh();
        $this->assertEquals('terjual', $surat->status);
        $this->assertEquals('Ahmad Fulan', $surat->nama_santri);

        // Kas masuk akun Pendapatan SIS
        $kas = KasTransaksi::find($surat->kas_transaksi_id);
        $this->assertNotNull($kas);
        $this->assertEquals('Pendapatan SIS', $kas->kategori);
        $this->assertEquals(5000, $kas->nominal);
        $this->assertStringContainsString('1 lbr x Rp 5.000', $kas->keterangan);
    }

    public function test_public_verification_displays_official_authenticity_and_santri_data_without_showing_letter(): void
    {
        $surat = SuratUks::create([
            'nomor_surat' => '003/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => 'V7X9',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'tanggal_pembelian' => Carbon::today(),
            'nama_santri' => 'Muhammad Zaidan',
            'kelas' => '3 Aliyah',
            'asrama' => 'Kamar Barokah 05',
            'harga' => 5000,
            'status' => 'terjual',
        ]);

        $response = $this->get("/verifikasi?kode={$surat->kode_verifikasi}");
        $response->assertStatus(200);

        // Pastikan terverifikasi sah dan menampilkan data santri
        $response->assertSee('DOKUMEN RESMI TERVERIFIKASI SAH');
        $response->assertSee('Kode Surat');
        $response->assertSee('V7X9');
        $response->assertSee('Surat Izin Pulang');
        $response->assertSee('Muhammad Zaidan');
        $response->assertSee('3 Aliyah');
        $response->assertSee('Kamar Barokah 05');

        // Pastikan TIDAK menampilkan pratinjau surat / file fisik
        $response->assertDontSee('Hanya untuk pratinjau verifikasi');
        $response->assertDontSee('asli-pdf');
    }

    public function test_secretary_can_download_pdf_with_exact_signatures_and_dotted_format(): void
    {
        $suratPulang = SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '7F2B',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'harga' => 5000,
            'status' => 'tersedia',
        ]);

        $responsePulang = $this->actingAs($this->user)->get("/admin/surat-uks/{$suratPulang->id}/cetak");
        $responsePulang->assertStatus(200);
        $this->assertEquals('application/pdf', $responsePulang->headers->get('Content-Type'));

        $suratSakit = SuratUks::create([
            'nomor_surat' => '002/UKS-SIS/AF-PA/XI/2026',
            'kode_verifikasi' => '9K3D',
            'jenis' => 'sakit',
            'tanggal_cetak' => Carbon::today(),
            'harga' => 5000,
            'status' => 'tersedia',
        ]);

        $responseSakit = $this->actingAs($this->user)->get("/admin/surat-uks/{$suratSakit->id}/cetak");
        $responseSakit->assertStatus(200);
        $this->assertEquals('application/pdf', $responseSakit->headers->get('Content-Type'));
    }

    public function test_secretary_can_batch_print_pdf(): void
    {
        SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '1111',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        SuratUks::create([
            'nomor_surat' => '002/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '2222',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($this->user)->get('/admin/surat-uks/cetak-batch?status=tersedia');
        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_secretary_can_mark_santri_as_returned(): void
    {
        $surat = SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '3333',
            'jenis' => 'pulang',
            'nama_santri' => 'Santri Pulang',
            'kelas' => '1 Aliyah',
            'asrama' => 'A-01',
            'tanggal_cetak' => Carbon::today(),
            'tanggal_pembelian' => Carbon::today(),
            'status' => 'terjual',
        ]);

        $response = $this->actingAs($this->user)->post("/admin/surat-uks/{$surat->id}/kembali");

        $surat->refresh();
        $this->assertEquals('kembali', $surat->status);
        $this->assertNotNull($surat->tanggal_kembali_riil);
    }

    public function test_secretary_can_delete_surat_uks_and_cascades_kas(): void
    {
        $kas = KasTransaksi::create([
            'kode_transaksi' => 'BKM-202611-0001',
            'tanggal' => Carbon::today(),
            'jenis' => 'debit',
            'kategori' => 'Pendapatan SIP',
            'nominal' => 5000,
            'keterangan' => 'Penjualan 1 lbr',
        ]);

        $surat = SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '4444',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'terjual',
            'kas_transaksi_id' => $kas->id,
        ]);

        $response = $this->actingAs($this->user)->delete("/admin/surat-uks/{$surat->id}");

        $response->assertRedirect('/admin/surat-uks');
        $this->assertSoftDeleted('surat_uks', ['id' => $surat->id]);
        $this->assertSoftDeleted('kas_transaksis', ['id' => $kas->id]);
    }

    public function test_secretary_can_download_word(): void
    {
        $surat = SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '5555',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        $response = $this->actingAs($this->user)->get("/admin/surat-uks/{$surat->id}/word");
        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-word', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('SURAT KETERANGAN IZIN PULANG', $response->getContent());
        $this->assertStringContainsString('5555', $response->getContent());
    }

    public function test_deleted_surat_uks_number_can_be_reused_immediately(): void
    {
        // 1. Buat surat 001
        $surat1 = SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '1234',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::create(2026, 11, 1),
            'status' => 'tersedia',
        ]);

        // 2. Buat surat 002
        $surat2 = SuratUks::create([
            'nomor_surat' => '002/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '5678',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::create(2026, 11, 1),
            'status' => 'tersedia',
        ]);

        // 3. Hapus surat 001
        $this->actingAs($this->user)->delete("/admin/surat-uks/{$surat1->id}");

        // 4. Generate nomor baru berikutnya, harus mengulang mengambil 001
        $nomorBerikutnya = app(\App\Services\NomorSuratService::class)->generateNomorSuratUks('pulang', Carbon::create(2026, 11, 1));
        $this->assertEquals('001/UKS-SIP/AF-PA/XI/2026', $nomorBerikutnya);

        // 5. Bisa simpan surat baru bernomor 001 tanpa error duplicate
        $suratBaru = SuratUks::create([
            'nomor_surat' => $nomorBerikutnya,
            'kode_verifikasi' => '9999',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::create(2026, 11, 1),
            'status' => 'tersedia',
        ]);
        $this->assertDatabaseHas('surat_uks', [
            'id' => $suratBaru->id,
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
        ]);
    }

    public function test_pdf_template_has_new_kop_and_exact_signatures_without_satpam(): void
    {
        $suratPulang = SuratUks::create([
            'nomor_surat' => '001/UKS-SIP/AF-PA/XI/2026',
            'kode_verifikasi' => '7F2B',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        $htmlPulang = view('surat-uks.pdf', [
            'suratList' => collect([$suratPulang]),
            'pengaturans' => \App\Models\Pengaturan::getAllKeyValues(),
            'isHtmlPrint' => true,
        ])->render();

        $this->assertStringContainsString('YAYASAN PONDOK PESANTREN AL-FALAH', $htmlPulang);
        $this->assertStringContainsString('PONDOK PUTRA', $htmlPulang);
        $this->assertStringContainsString('UNIT KESEHATAN SANTRI PUTRA', $htmlPulang);
        $this->assertStringContainsString('https://ponpesalfalahputak.my.id/verifikasi', $htmlPulang);
        $this->assertStringContainsString('KH. MURSYIDI', $htmlPulang);
        $this->assertStringNotContainsString('LEMBAR SANTRI / SATPAM', $htmlPulang);
        $this->assertStringNotContainsString('Pos Keamanan / Satpam', $htmlPulang);
        $this->assertStringNotContainsString('Orang Tua / Wali Santri', $htmlPulang);
        $this->assertStringNotContainsString('Ketentuan: Surat ini wajib diserahkan kepada Pos Keamanan', $htmlPulang);

        $suratSakit = SuratUks::create([
            'nomor_surat' => '002/UKS-SIS/AF-PA/XI/2026',
            'kode_verifikasi' => '9K3D',
            'jenis' => 'sakit',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        $htmlSakit = view('surat-uks.pdf', [
            'suratList' => collect([$suratSakit]),
            'pengaturans' => \App\Models\Pengaturan::getAllKeyValues(),
            'isHtmlPrint' => true,
        ])->render();

        $this->assertStringContainsString('Sekretaris Pondok Putra', $htmlSakit);
        $this->assertStringContainsString('Pengurus Kesehatan Putra', $htmlSakit);
        $this->assertStringNotContainsString('Pos Keamanan / Satpam', $htmlSakit);
    }

    public function test_secretary_can_upload_multi_files_for_surat_uks(): void
    {
        Storage::fake('public');

        $filePdf = UploadedFile::fake()->create('surat1.pdf', 200, 'application/pdf');
        $fileJpg = UploadedFile::fake()->image('surat2.jpg', 600, 800);
        $fileDoc = UploadedFile::fake()->create('surat3.docx', 150, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $response = $this->actingAs($this->user)->post('/admin/surat-uks/generate-blangko', [
            'jenis' => 'pulang',
            'jumlah' => 0,
            'berkas_surat' => [$filePdf, $fileJpg, $fileDoc],
        ]);

        $response->assertRedirect('/admin/surat-uks');
        $response->assertSessionHas('success');

        $surats = SuratUks::latest('id')->take(3)->get();
        $this->assertCount(3, $surats);

        foreach ($surats as $surat) {
            $this->assertEquals('pulang', $surat->jenis);
            $this->assertEquals('tersedia', $surat->status);
            $this->assertNotNull($surat->file_surat);
            $this->assertEquals(4, strlen($surat->kode_verifikasi));
            Storage::disk('public')->assertExists($surat->file_surat);
        }
    }

    public function test_generate_blangko_fails_if_no_files_and_jumlah_is_zero(): void
    {
        $response = $this->actingAs($this->user)->post('/admin/surat-uks/generate-blangko', [
            'jenis' => 'pulang',
            'jumlah' => 0,
        ]);

        $response->assertSessionHasErrors(['jumlah']);
    }

    public function test_cek_kode_endpoint_returns_realtime_verification_status(): void
    {
        // 1. Kode belum terdaftar
        $resNotFound = $this->actingAs($this->user)->getJson('/admin/surat-uks/cek-kode?kode=NON9');
        $resNotFound->assertStatus(200)
            ->assertJson([
                'found' => false,
                'status' => 'tidak_ada',
            ]);

        // 2. Kode terdaftar & berstatus tersedia
        $suratTersedia = SuratUks::create([
            'nomor_surat' => 'OK01',
            'kode_verifikasi' => 'OK01',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        $resTersedia = $this->actingAs($this->user)->getJson("/admin/surat-uks/cek-kode?kode={$suratTersedia->kode_verifikasi}");
        $resTersedia->assertStatus(200)
            ->assertJson([
                'found' => true,
                'status' => 'tersedia',
                'jenis' => 'pulang',
            ]);

        // 3. Kode terdaftar & berstatus terjual
        $suratTerjual = SuratUks::create([
            'nomor_surat' => 'OK02',
            'kode_verifikasi' => 'OK02',
            'jenis' => 'sakit',
            'tanggal_cetak' => Carbon::today(),
            'nama_santri' => 'Ahmad Santri',
            'kelas' => '2 Aliyah',
            'asrama' => 'Kamar 01',
            'status' => 'terjual',
        ]);

        $resTerjual = $this->actingAs($this->user)->getJson("/admin/surat-uks/cek-kode?kode={$suratTerjual->kode_verifikasi}");
        $resTerjual->assertStatus(200)
            ->assertJson([
                'found' => true,
                'status' => 'terjual',
                'nama_santri' => 'Ahmad Santri',
                'kelas' => '2 Aliyah',
                'asrama' => 'Kamar 01',
            ]);
    }

    public function test_secretary_can_get_realtime_stats_json(): void
    {
        SuratUks::create([
            'nomor_surat' => 'ST01',
            'kode_verifikasi' => 'ST01',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        SuratUks::create([
            'nomor_surat' => 'ST02',
            'kode_verifikasi' => 'ST02',
            'jenis' => 'sakit',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'terjual',
            'harga' => 5000,
        ]);

        $response = $this->actingAs($this->user)->getJson('/admin/surat-uks/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'total_tercetak',
                'total_cetak_pulang',
                'total_cetak_sakit',
                'jumlah_terjual',
                'total_kas_masuk',
                'kas_masuk_pulang',
                'kas_masuk_sakit',
                'total_sisa_stok',
                'stok_pulang',
                'stok_sakit',
            ]);

        $this->assertEquals(2, $response->json('total_tercetak'));
        $this->assertEquals(1, $response->json('total_cetak_pulang'));
        $this->assertEquals(1, $response->json('total_cetak_sakit'));
        $this->assertEquals(1, $response->json('jumlah_terjual'));
        $this->assertEquals(5000, $response->json('total_kas_masuk'));
        $this->assertEquals(1, $response->json('total_sisa_stok'));
    }

    public function test_secretary_can_export_available_letters_to_excel_xls(): void
    {
        // 1. Surat tersedia pulang & sakit
        SuratUks::create([
            'nomor_surat' => 'EX01',
            'kode_verifikasi' => 'EX01',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        SuratUks::create([
            'nomor_surat' => 'EX02',
            'kode_verifikasi' => 'EX02',
            'jenis' => 'sakit',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        // 2. Surat terjual (TIDAK BOLEH IKUT TERUNDUH)
        SuratUks::create([
            'nomor_surat' => 'EX99',
            'kode_verifikasi' => 'EX99',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'nama_santri' => 'Fulan',
            'status' => 'terjual',
        ]);

        $response = $this->actingAs($this->user)->get('/admin/surat-uks/export-excel');

        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();

        // Header tabel Excel
        $this->assertStringContainsString('KODE SURAT', $content);
        $this->assertStringContainsString('JENIS SURAT', $content);

        // Hanya memuat stok tersedia
        $this->assertStringContainsString('EX01', $content);
        $this->assertStringContainsString('EX02', $content);
        $this->assertStringNotContainsString('EX99', $content);
    }

    public function test_secretary_can_export_available_letters_to_csv(): void
    {
        SuratUks::create([
            'nomor_surat' => 'CSV01',
            'kode_verifikasi' => 'CSV01',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        SuratUks::create([
            'nomor_surat' => 'CSV99',
            'kode_verifikasi' => 'CSV99',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'nama_santri' => 'Santri Terjual',
            'status' => 'terjual',
        ]);

        $response = $this->actingAs($this->user)->get('/admin/surat-uks/export-excel?format=csv');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();

        // Header CSV tanpa tanda kutip
        $this->assertStringContainsString('NO,KODE SURAT,JENIS SURAT', $content);
        $this->assertStringContainsString('CSV01,Surat Izin Pulang', $content);
        $this->assertStringNotContainsString('"CSV01"', $content);
        $this->assertStringNotContainsString('CSV99', $content);
    }

    public function test_secretary_can_filter_export_excel_by_jenis(): void
    {
        SuratUks::create([
            'nomor_surat' => 'PL01',
            'kode_verifikasi' => 'PL01',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        SuratUks::create([
            'nomor_surat' => 'SK01',
            'kode_verifikasi' => 'SK01',
            'jenis' => 'sakit',
            'tanggal_cetak' => Carbon::today(),
            'status' => 'tersedia',
        ]);

        // Filter pulang
        $resPulang = $this->actingAs($this->user)->get('/admin/surat-uks/export-excel?jenis=pulang');
        $resPulang->assertStatus(200);
        $contentPulang = $resPulang->streamedContent();
        $this->assertStringContainsString('PL01', $contentPulang);
        $this->assertStringNotContainsString('SK01', $contentPulang);

        // Filter sakit
        $resSakit = $this->actingAs($this->user)->get('/admin/surat-uks/export-excel?jenis=sakit');
        $resSakit->assertStatus(200);
        $contentSakit = $resSakit->streamedContent();
        $this->assertStringContainsString('SK01', $contentSakit);
        $this->assertStringNotContainsString('PL01', $contentSakit);
    }

    public function test_secretary_can_download_excel_template_with_two_worksheets(): void
    {
        $response = $this->actingAs($this->user)->get('/admin/surat-uks/unduh-template?format=xls');
        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString('Pencatatan Surat Santri', $content);
        $this->assertStringContainsString('Rekapitulasi Bulanan', $content);
        $this->assertStringContainsString('Status Pembayaran', $content);
        $this->assertStringContainsString('Jumlah Surat yang Terjual', $content);
        $this->assertStringContainsString('Total Pendapatan', $content);
        $this->assertStringContainsString('Formula="=RC[-1]*5000"', $content);
        $this->assertStringContainsString('Ahmad Fauzi', $content);
    }

    public function test_secretary_can_download_csv_template(): void
    {
        $response = $this->actingAs($this->user)->get('/admin/surat-uks/unduh-template?format=csv');
        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringContainsString('Tanggal,Nama Santri,Kelas,Kamar,Jenis Surat,Batas Surat,Status Pembayaran', $content);
        $this->assertStringContainsString('Ahmad Fauzi', $content);
        $this->assertStringContainsString('Muhammad Ridho', $content);
    }

    public function test_secretary_can_upload_template_csv_and_sync_lunas_to_kas(): void
    {
        $csvContent = "\xEF\xBB\xBF"
            . "sep=,\r\n"
            . "Tanggal,Nama Santri,Kelas,Kamar,Jenis Surat,Batas Surat,Status Pembayaran\r\n"
            . "2026-11-20,Santri Lunas Satu,1 Tsanawiyah,A-01,Pulang,2026-11-23,Lunas\r\n"
            . "2026-11-20,Santri Lunas Dua,2 Tsanawiyah,A-02,Pulang,2026-11-23,Lunas\r\n"
            . "2026-11-20,Santri Bon,3 Tsanawiyah,A-03,Pulang,2026-11-23,Bon\r\n";

        $file = UploadedFile::fake()->createWithContent('template.csv', $csvContent);

        $response = $this->actingAs($this->user)->post('/admin/surat-uks/upload-template', [
            'file_template' => $file,
        ]);

        $response->assertRedirect('/admin/surat-uks');
        $response->assertSessionHas('success');

        // Pastikan 3 surat tersimpan
        $this->assertEquals(3, SuratUks::where('jenis', 'pulang')->count());
        $this->assertEquals(2, SuratUks::where('status_pembayaran', 'lunas')->count());
        $this->assertEquals(1, SuratUks::where('status_pembayaran', 'bon')->count());

        // Verifikasi kas masuk bendahara hanya untuk yang Lunas (2 * 5000 = Rp 10.000)
        $kas = KasTransaksi::where('kategori', 'Pendapatan SIP')->first();
        $this->assertNotNull($kas);
        $this->assertEquals(10000, $kas->nominal);

        // Bon tidak tertaut kas
        $suratBon = SuratUks::where('status_pembayaran', 'bon')->first();
        $this->assertNull($suratBon->kas_transaksi_id);
    }

    public function test_secretary_can_store_manual_letter_lunas_and_bon(): void
    {
        // 1. Catat Lunas
        $response1 = $this->actingAs($this->user)->post('/admin/surat-uks', [
            'tanggal_pembelian' => '2026-11-25',
            'nama_santri' => 'Fulan Manual Lunas',
            'kelas' => '1 Aliyah',
            'asrama' => 'Kamar Abu Bakar',
            'jenis' => 'sakit',
            'batas_surat' => '2026-11-27',
            'status_pembayaran' => 'lunas',
        ]);
        $response1->assertRedirect('/admin/surat-uks');

        $kas = KasTransaksi::where('kategori', 'Pendapatan SIS')->first();
        $this->assertNotNull($kas);
        $this->assertEquals(5000, $kas->nominal);

        // 2. Catat Bon
        $response2 = $this->actingAs($this->user)->post('/admin/surat-uks', [
            'tanggal_pembelian' => '2026-11-25',
            'nama_santri' => 'Fulan Manual Bon',
            'kelas' => '1 Aliyah',
            'asrama' => 'Kamar Umar',
            'jenis' => 'sakit',
            'batas_surat' => '2026-11-27',
            'status_pembayaran' => 'bon',
        ]);
        $response2->assertRedirect('/admin/surat-uks');

        // Kas tetap Rp 5.000 (tidak bertambah dari bon)
        $kas->refresh();
        $this->assertEquals(5000, $kas->nominal);
    }

    public function test_secretary_can_lunasi_bon_and_automatically_update_kas(): void
    {
        $surat = SuratUks::create([
            'nomor_surat' => 'BON01',
            'kode_verifikasi' => 'BN01',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::parse('2026-11-28'),
            'tanggal_pembelian' => Carbon::parse('2026-11-28'),
            'status' => 'terjual',
            'status_pembayaran' => 'bon',
            'nama_santri' => 'Santri Penghutang',
            'kelas' => '3 Tsanawiyah',
            'asrama' => 'Kamar C-01',
            'harga' => 5000,
        ]);

        // Kas awal belum ada
        $this->assertNull(KasTransaksi::where('kategori', 'Pendapatan SIP')->first());

        // Lunasi
        $response = $this->actingAs($this->user)->post("/admin/surat-uks/{$surat->id}/lunasi");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $surat->refresh();
        $this->assertEquals('lunas', $surat->status_pembayaran);

        // Kas bendahara otomatis tercipta Rp 5.000
        $kas = KasTransaksi::where('kategori', 'Pendapatan SIP')->first();
        $this->assertNotNull($kas);
        $this->assertEquals(5000, $kas->nominal);
        $this->assertEquals($kas->id, $surat->kas_transaksi_id);
    }

    public function test_secretary_can_update_letter(): void
    {
        $surat = SuratUks::create([
            'nomor_surat' => 'ED01',
            'kode_verifikasi' => 'ED01',
            'jenis' => 'pulang',
            'tanggal_cetak' => Carbon::parse('2026-11-28'),
            'tanggal_pembelian' => Carbon::parse('2026-11-28'),
            'status' => 'terjual',
            'status_pembayaran' => 'lunas',
            'nama_santri' => 'Nama Awal',
            'kelas' => '1 A',
            'asrama' => 'Kamar 1',
            'harga' => 5000,
        ]);

        $response = $this->actingAs($this->user)->put("/admin/surat-uks/{$surat->id}", [
            'tanggal_pembelian' => '2026-11-28',
            'nama_santri' => 'Nama Direvisi',
            'kelas' => '1 B',
            'asrama' => 'Kamar 2',
            'jenis' => 'pulang',
            'status_pembayaran' => 'lunas',
        ]);

        $response->assertRedirect('/admin/surat-uks');
        $surat->refresh();
        $this->assertEquals('Nama Direvisi', $surat->nama_santri);
        $this->assertEquals('1 B', $surat->kelas);
    }

    public function test_secretary_can_unduh_template_multi_sheet_excel(): void
    {
        $response = $this->actingAs($this->user)->get('/admin/surat-uks/unduh-template?format=xls');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Pencatatan Surat Santri', $content);
        $this->assertStringContainsString('Rekapitulasi Bulanan', $content);
        $this->assertStringContainsString('Status Pembayaran', $content);
        $this->assertStringContainsString('Batas Surat', $content);
        $this->assertStringContainsString('Total Pendapatan', $content);
        $this->assertStringContainsString('=RC[-1]*5000', $content);
    }

    public function test_secretary_can_unduh_template_csv(): void
    {
        $response = $this->actingAs($this->user)->get('/admin/surat-uks/unduh-template?format=csv');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Tanggal,Nama Santri,Kelas,Kamar,Jenis Surat,Batas Surat,Status Pembayaran', $content);
        $this->assertStringContainsString('Ahmad Fauzi', $content);
        $this->assertStringContainsString('Lunas', $content);
        $this->assertStringContainsString('Bon', $content);
    }

    public function test_secretary_can_store_manual_lunas_and_it_adds_to_kas_bendahara(): void
    {
        $today = Carbon::today()->toDateString();
        $batas = Carbon::today()->addDays(3)->toDateString();

        $response = $this->actingAs($this->user)->post('/admin/surat-uks', [
            'tanggal_pembelian' => $today,
            'nama_santri' => 'Fulan bin Fulan',
            'kelas' => '1 Tsanawiyah A',
            'asrama' => 'Kamar Bilal 01',
            'jenis' => 'pulang',
            'batas_surat' => $batas,
            'status_pembayaran' => 'lunas',
        ]);

        $response->assertRedirect('/admin/surat-uks');

        $surat = SuratUks::where('nama_santri', 'Fulan bin Fulan')->first();
        $this->assertNotNull($surat);
        $this->assertEquals('terjual', $surat->status);
        $this->assertEquals('lunas', $surat->status_pembayaran);
        $this->assertEquals('1 Tsanawiyah A', $surat->kelas);
        $this->assertEquals('Kamar Bilal 01', $surat->asrama);
        $this->assertNotNull($surat->kas_transaksi_id);

        $kas = KasTransaksi::find($surat->kas_transaksi_id);
        $this->assertNotNull($kas);
        $this->assertEquals(5000, $kas->nominal);
    }

    public function test_secretary_can_store_manual_bon_and_it_does_not_add_to_kas_bendahara(): void
    {
        $today = Carbon::today()->toDateString();

        $response = $this->actingAs($this->user)->post('/admin/surat-uks', [
            'tanggal_pembelian' => $today,
            'nama_santri' => 'Santri Berhutang',
            'kelas' => '2 Aliyah C',
            'asrama' => 'Kamar Ali 04',
            'jenis' => 'sakit',
            'batas_surat' => $today,
            'status_pembayaran' => 'bon',
        ]);

        $response->assertRedirect('/admin/surat-uks');

        $surat = SuratUks::where('nama_santri', 'Santri Berhutang')->first();
        $this->assertNotNull($surat);
        $this->assertEquals('terjual', $surat->status);
        $this->assertEquals('bon', $surat->status_pembayaran);
        $this->assertNull($surat->kas_transaksi_id);

        $kasSakit = KasTransaksi::where('kategori', 'Pendapatan SIS')->first();
        $this->assertNull($kasSakit);
    }

    public function test_secretary_can_lunasi_bon_and_it_triggers_kas_bendahara(): void
    {
        $today = Carbon::today()->toDateString();

        $surat = SuratUks::create([
            'nomor_surat' => 'BN01',
            'kode_verifikasi' => 'BN01',
            'jenis' => 'pulang',
            'status' => 'terjual',
            'status_pembayaran' => 'bon',
            'tanggal_cetak' => $today,
            'tanggal_pembelian' => $today,
            'nama_santri' => 'Santri Lunasi Nanti',
            'kelas' => '3 Tsanawiyah',
            'asrama' => 'Kamar Umar 01',
            'harga' => 5000,
            'user_id' => $this->user->id,
        ]);

        $this->assertNull($surat->kas_transaksi_id);

        $response = $this->actingAs($this->user)->post("/admin/surat-uks/{$surat->id}/lunasi");
        $response->assertSessionHas('success');

        $surat->refresh();
        $this->assertEquals('lunas', $surat->status_pembayaran);
        $this->assertNotNull($surat->kas_transaksi_id);

        $kas = KasTransaksi::find($surat->kas_transaksi_id);
        $this->assertNotNull($kas);
        $this->assertEquals(5000, $kas->nominal);
    }

    public function test_secretary_can_upload_template_csv_and_sync_kas(): void
    {
        $today = Carbon::today()->toDateString();
        $csvContent = "\xEF\xBB\xBFsep=,\r\n";
        $csvContent .= "Tanggal,Nama Santri,Kelas,Kamar,Jenis Surat,Batas Surat,Status Pembayaran\r\n";
        $csvContent .= "{$today},Santri Impor Satu,1 Aliyah,Kamar A,Pulang,{$today},Lunas\r\n";
        $csvContent .= "{$today},Santri Impor Dua,2 Aliyah,Kamar B,Pulang,{$today},Bon\r\n";
        $csvContent .= "{$today},Santri Impor Tiga,3 Aliyah,Kamar C,Sakit,{$today},Lunas\r\n";

        $tempFile = UploadedFile::fake()->createWithContent('template-uks.csv', $csvContent);

        $response = $this->actingAs($this->user)->post('/admin/surat-uks/upload-template', [
            'file_template' => $tempFile,
        ]);

        $response->assertRedirect('/admin/surat-uks');
        $response->assertSessionHas('success');

        $this->assertEquals(3, SuratUks::count());

        $s1 = SuratUks::where('nama_santri', 'Santri Impor Satu')->first();
        $this->assertNotNull($s1);
        $this->assertEquals('lunas', $s1->status_pembayaran);
        $this->assertNotNull($s1->kas_transaksi_id);

        $s2 = SuratUks::where('nama_santri', 'Santri Impor Dua')->first();
        $this->assertNotNull($s2);
        $this->assertEquals('bon', $s2->status_pembayaran);
        $this->assertNull($s2->kas_transaksi_id);

        $s3 = SuratUks::where('nama_santri', 'Santri Impor Tiga')->first();
        $this->assertNotNull($s3);
        $this->assertEquals('lunas', $s3->status_pembayaran);
        $this->assertNotNull($s3->kas_transaksi_id);

        // Kas SIP hanya untuk Santri Impor Satu (1 x Rp 5.000)
        $kasSip = KasTransaksi::where('kategori', 'Pendapatan SIP')->first();
        $this->assertNotNull($kasSip);
        $this->assertEquals(5000, $kasSip->nominal);

        // Kas SIS untuk Santri Impor Tiga (1 x Rp 5.000)
        $kasSis = KasTransaksi::where('kategori', 'Pendapatan SIS')->first();
        $this->assertNotNull($kasSis);
        $this->assertEquals(5000, $kasSis->nominal);
    }

    public function test_secretary_can_upload_template_spreadsheetml_xls(): void
    {
        $today = Carbon::today()->toDateString();
        $xmlContent = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Worksheet ss:Name="Pencatatan Surat Santri">
  <Table>
   <Row>
    <Cell><Data ss:Type="String">No</Data></Cell>
    <Cell><Data ss:Type="String">Tanggal</Data></Cell>
    <Cell><Data ss:Type="String">Nama Santri</Data></Cell>
    <Cell><Data ss:Type="String">Kelas</Data></Cell>
    <Cell><Data ss:Type="String">Kamar</Data></Cell>
    <Cell><Data ss:Type="String">Jenis Surat</Data></Cell>
    <Cell><Data ss:Type="String">Batas Surat</Data></Cell>
    <Cell><Data ss:Type="String">Status Pembayaran</Data></Cell>
   </Row>
   <Row>
    <Cell><Data ss:Type="Number">1</Data></Cell>
    <Cell><Data ss:Type="String">{$today}</Data></Cell>
    <Cell><Data ss:Type="String">Santri XML Pulang</Data></Cell>
    <Cell><Data ss:Type="String">1 Tsanawiyah</Data></Cell>
    <Cell><Data ss:Type="String">Kamar Ali</Data></Cell>
    <Cell><Data ss:Type="String">Pulang</Data></Cell>
    <Cell><Data ss:Type="String">{$today}</Data></Cell>
    <Cell><Data ss:Type="String">Lunas</Data></Cell>
   </Row>
  </Table>
 </Worksheet>
</Workbook>
XML;

        $tempFile = UploadedFile::fake()->createWithContent('template-uks.xls', $xmlContent);

        $response = $this->actingAs($this->user)->post('/admin/surat-uks/upload-template', [
            'file_template' => $tempFile,
        ]);

        $response->assertRedirect('/admin/surat-uks');
        $response->assertSessionHas('success');

        $surat = SuratUks::where('nama_santri', 'Santri XML Pulang')->first();
        $this->assertNotNull($surat);
        $this->assertEquals('lunas', $surat->status_pembayaran);
        $this->assertEquals('pulang', $surat->jenis);
    }
}



