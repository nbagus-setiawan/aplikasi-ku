<?php

use App\Http\Controllers\Admin\NotifikasiController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ArsipController;
use App\Http\Controllers\BendaharaController;
use App\Http\Controllers\DaftarUlangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenLampiranController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\KategoriSuratController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PengurusController;
use App\Http\Controllers\PengurusImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PsbAdminController;
use App\Http\Controllers\PsbPublikController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\SantriImportController;
use App\Http\Controllers\SuratKeluarController;
use App\Http\Controllers\AbsensiSholatAdminController;
use App\Http\Controllers\AbsensiSholatPublikController;
use App\Http\Controllers\SuratMasukController;
use App\Http\Controllers\SuratUksController;
use App\Http\Controllers\VerifikasiPublikController;
use Illuminate\Support\Facades\Route;

// Halaman Publik (Fase 5)
Route::get('/', [PublicController::class, 'beranda'])->name('home');
Route::get('/pengumuman', [PublicController::class, 'pengumumanIndex'])->name('publik.pengumuman.index');
Route::get('/pengumuman/{slug}', [PublicController::class, 'pengumumanShow'])->name('publik.pengumuman.show');
Route::get('/p/{identifier}', [PublicController::class, 'pengumumanShortShow'])->name('publik.pengumuman.short');
Route::post('/pengumuman/{slug}/like', [PublicController::class, 'likePengumuman'])->middleware('throttle:30,1')->name('publik.pengumuman.like');
Route::post('/pengumuman/{slug}/komentar', [PublicController::class, 'komentarPengumuman'])->middleware('throttle:15,1')->name('publik.pengumuman.komentar');
Route::post('/pengumuman/{slug}/share', [PublicController::class, 'sharePengumuman'])->middleware('throttle:30,1')->name('publik.pengumuman.share');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('publik.sitemap');
Route::get('/sitemap', [PublicController::class, 'sitemap']);
Route::get('/sitemap_index.xml', [PublicController::class, 'sitemap']);

// Halaman Informasi Publik untuk SEO (PRD 6.12)
Route::get('/profil', [PublicController::class, 'profil'])->name('publik.profil');
Route::get('/program-pendidikan', [PublicController::class, 'programPendidikan'])->name('publik.program');
Route::get('/pendaftaran-santri', [PublicController::class, 'pendaftaranSantri'])->name('publik.pendaftaran');
Route::get('/kontak', [PublicController::class, 'kontak'])->name('publik.kontak');

// Rute Publik: Layanan Konsultasi & Verifikasi Surat (Hanya Info Keabsahan, Tanpa Unduh)
Route::get('/konsultasi', [PublicController::class, 'konsultasi'])->name('publik.konsultasi');
Route::get('/verifikasi', [VerifikasiPublikController::class, 'index'])->name('publik.verifikasi.index');
Route::get('/verifikasi/{kode}', [VerifikasiPublikController::class, 'show'])->middleware('throttle:60,1')->name('publik.verifikasi');

// Rute Publik Langsung: Form Presensi Korlap Sholat Jamaah (Tanpa Login, diakses via tautan koordinator)
Route::get('/absensi-sholat', [AbsensiSholatPublikController::class, 'index'])->name('absensi-sholat.index');
Route::post('/absensi-sholat', [AbsensiSholatPublikController::class, 'store'])->middleware('throttle:15,1')->name('absensi-sholat.store');

// Rute Publik: Formulir Daftar Ulang Santri
Route::get('/daftar-ulang', [DaftarUlangController::class, 'publicForm'])->name('publik.daftar-ulang');
Route::post('/daftar-ulang', [DaftarUlangController::class, 'publicStore'])->middleware('throttle:15,1')->name('publik.daftar-ulang.store');

// Rute Publik: PSB Online (Penerimaan Santri Baru)
Route::get('/psb', [PsbPublikController::class, 'index'])->name('publik.psb');
Route::post('/psb', [PsbPublikController::class, 'store'])->middleware('throttle:10,1')->name('publik.psb.store');
Route::post('/psb/cek-status', [PsbPublikController::class, 'cekStatus'])->middleware('throttle:8,1')->name('publik.psb.cek');

// Rute Pengalihan 301 (Pencegahan & Validasi Bersih Google Search Console)
Route::redirect('/cetak', '/', 301);
Route::redirect('/template', '/', 301);
Route::redirect('/backup', '/', 301);
Route::redirect('/pdf', '/', 301);
Route::redirect('/unduh', '/', 301);
Route::redirect('/export', '/', 301);
Route::redirect('/download', '/', 301);

// Rute Admin dengan Middleware auth + role (cek is_active) dan Awalan /admin
Route::middleware(['auth', 'role'])->prefix('admin')->group(function () {
    // Dashboard Utama
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Modul Santri (Fase 2)
    Route::get('/santri/cetak', [SantriController::class, 'cetakDaftar'])->name('admin.santri.cetak');
    Route::get('/santri/{santri}/cetak', [SantriController::class, 'cetakBiodata'])->name('admin.santri.biodata');
    Route::get('/santri-ekspor', [SantriImportController::class, 'export'])->name('admin.santri.export');
    Route::get('/santri-impor/template', [SantriImportController::class, 'template'])->name('admin.santri.template');
    Route::post('/santri-impor', [SantriImportController::class, 'import'])->name('admin.santri.impor');
    Route::resource('santri', SantriController::class)->names('admin.santri');

    // Modul Daftar Ulang Santri (Kesantrian)
    Route::get('/daftar-ulang', [DaftarUlangController::class, 'index'])->name('admin.daftar-ulang.index');
    Route::get('/daftar-ulang/cari-santri', [DaftarUlangController::class, 'cariSantri'])->name('admin.daftar-ulang.cari-santri');
    Route::post('/daftar-ulang/{daftarUlang}/terapkan', [DaftarUlangController::class, 'terapkan'])->name('admin.daftar-ulang.terapkan');
    Route::delete('/daftar-ulang/{daftarUlang}', [DaftarUlangController::class, 'destroy'])->name('admin.daftar-ulang.destroy');

    // Modul Pengurus (Fase 2)
    Route::get('/pengurus-ekspor', [PengurusImportController::class, 'export'])->name('admin.pengurus.export');
    Route::get('/pengurus-impor/template', [PengurusImportController::class, 'template'])->name('admin.pengurus.template');
    Route::post('/pengurus-impor', [PengurusImportController::class, 'import'])->name('admin.pengurus.impor');
    Route::resource('pengurus', PengurusController::class)
        ->parameters(['pengurus' => 'pengurus'])
        ->names('admin.pengurus');

    // Modul Surat Masuk (Fase 3)
    Route::get('/surat-masuk-ekspor', [SuratMasukController::class, 'exportCsv'])->name('admin.surat-masuk.export');
    Route::post('/surat-masuk/parse-docx', [SuratMasukController::class, 'parseDocx'])->name('admin.surat-masuk.parse-docx');
    Route::patch('/surat-masuk/{suratMasuk}/disposisi', [SuratMasukController::class, 'updateDisposisi'])->name('admin.surat-masuk.disposisi');
    Route::resource('surat-masuk', SuratMasukController::class)->names('admin.surat-masuk');

    // Modul Surat Keluar (Fase 3)
    Route::get('/surat-keluar-ekspor', [SuratKeluarController::class, 'exportCsv'])->name('admin.surat-keluar.export');
    Route::post('/surat-keluar/parse-docx', [SuratKeluarController::class, 'parseDocx'])->name('admin.surat-keluar.parse-docx');
    Route::post('/surat-keluar/template', [SuratKeluarController::class, 'storeTemplate'])->name('admin.surat-keluar.template.store');
    Route::delete('/surat-keluar/template/{templateSurat}', [SuratKeluarController::class, 'destroyTemplate'])->name('admin.surat-keluar.template.destroy');
    Route::get('/surat-keluar/{suratKeluar}/cetak', [SuratKeluarController::class, 'cetak'])->name('admin.surat-keluar.cetak');
    Route::patch('/surat-keluar/{suratKeluar}/status', [SuratKeluarController::class, 'updateStatus'])->name('admin.surat-keluar.status');
    Route::resource('surat-keluar', SuratKeluarController::class)->names('admin.surat-keluar');

    // Modul Surat UKS (Izin Pulang & Izin Sakit)
    Route::get('/surat-uks/unduh-template', [SuratUksController::class, 'unduhTemplate'])->name('admin.surat-uks.unduh-template');
    Route::post('/surat-uks/upload-template', [SuratUksController::class, 'uploadTemplate'])->name('admin.surat-uks.upload-template');
    Route::post('/surat-uks/{suratUk}/lunasi', [SuratUksController::class, 'lunasi'])->name('admin.surat-uks.lunasi');
    Route::get('/surat-uks/stats', [SuratUksController::class, 'stats'])->name('admin.surat-uks.stats');
    Route::get('/surat-uks/export-excel', [SuratUksController::class, 'exportExcel'])->name('admin.surat-uks.export-excel');
    Route::get('/surat-uks/cek-kode', [SuratUksController::class, 'cekKode'])->name('admin.surat-uks.cek-kode');
    Route::post('/surat-uks/generate-blangko', [SuratUksController::class, 'generateBlangko'])->name('admin.surat-uks.generate-blangko');
    Route::post('/surat-uks/sync-kas', [SuratUksController::class, 'syncSemuaKas'])->name('admin.surat-uks.sync-kas');
    Route::post('/surat-uks/catat-terjual-kode', [SuratUksController::class, 'catatTerjualKode'])->name('admin.surat-uks.catat-terjual-kode');
    Route::get('/surat-uks/cetak-batch', [SuratUksController::class, 'cetakBatch'])->name('admin.surat-uks.cetak-batch');
    Route::post('/surat-uks/{suratUk}/catat-terjual', [SuratUksController::class, 'catatTerjual'])->name('admin.surat-uks.catat-terjual');
    Route::post('/surat-uks/{suratUk}/kembali', [SuratUksController::class, 'tandaiKembali'])->name('admin.surat-uks.kembali');
    Route::get('/surat-uks/{suratUk}/cetak', [SuratUksController::class, 'cetakPdf'])->name('admin.surat-uks.cetak');
    Route::get('/surat-uks/{suratUk}/word', [SuratUksController::class, 'exportWord'])->name('admin.surat-uks.word');
    Route::resource('surat-uks', SuratUksController::class)
        ->parameters(['surat-uks' => 'suratUk'])
        ->names('admin.surat-uks');

    // Modul Agenda Kegiatan (Fase 4)
    Route::resource('agenda', AgendaController::class)->names('admin.agenda');

    // Modul Arsip Dokumen (Fase 4)
    Route::get('/arsip/{arsip}/unduh', [ArsipController::class, 'unduh'])->name('admin.arsip.unduh');
    Route::resource('arsip', ArsipController::class)->names('admin.arsip');

    // Lampiran Dokumen Multi-File (Surat Masuk, Surat Keluar, Arsip)
    Route::post('/dokumen-lampiran/{type}/{id}', [DokumenLampiranController::class, 'store'])->name('admin.dokumen-lampiran.store');
    Route::delete('/dokumen-lampiran/{lampiran}', [DokumenLampiranController::class, 'destroy'])->name('admin.dokumen-lampiran.destroy');
    Route::get('/dokumen-lampiran/{lampiran}/unduh', [DokumenLampiranController::class, 'unduh'])->name('admin.dokumen-lampiran.unduh');
    Route::get('/dokumen-lampiran/{type}/{id}/unduh-semua', [DokumenLampiranController::class, 'unduhSemua'])->name('admin.dokumen-lampiran.unduh-semua');

    // Modul Bendahara / Buku Kas Umum (Debit & Kredit) & Laporan Keuangan
    Route::get('/bendahara/laba-rugi', [BendaharaController::class, 'labaRugi'])->name('admin.bendahara.laba-rugi');
    Route::get('/bendahara/laba-rugi/cetak', [BendaharaController::class, 'cetakLabaRugi'])->name('admin.bendahara.laba-rugi.cetak');
    Route::get('/bendahara/neraca', [BendaharaController::class, 'neraca'])->name('admin.bendahara.neraca');
    Route::get('/bendahara/neraca/cetak', [BendaharaController::class, 'cetakNeraca'])->name('admin.bendahara.neraca.cetak');
    Route::get('/bendahara/cetak', [BendaharaController::class, 'cetak'])->name('admin.bendahara.cetak');
    Route::get('/bendahara/export-word', [BendaharaController::class, 'exportWord'])->name('admin.bendahara.word');
    Route::post('/bendahara/tutup-buku', [BendaharaController::class, 'tutupBuku'])->name('admin.bendahara.tutup-buku');
    Route::post('/bendahara/buka-kunci', [BendaharaController::class, 'bukaKunci'])->name('admin.bendahara.buka-kunci');
    Route::resource('bendahara', BendaharaController::class)
        ->parameters(['bendahara' => 'bendahara'])
        ->names('admin.bendahara');

    // Modul Absensi Korlap Sholat Jamaah
    Route::get('/absensi-sholat', [AbsensiSholatAdminController::class, 'index'])->name('admin.absensi-sholat.index');
    Route::put('/absensi-sholat/jadwal', [AbsensiSholatAdminController::class, 'updateJadwal'])->name('admin.absensi-sholat.update-jadwal');
    Route::post('/absensi-sholat/petugas', [AbsensiSholatAdminController::class, 'storePetugas'])->name('admin.absensi-sholat.petugas.store');
    Route::put('/absensi-sholat/petugas/{petuga}', [AbsensiSholatAdminController::class, 'updatePetugas'])->name('admin.absensi-sholat.petugas.update');
    Route::delete('/absensi-sholat/petugas/{petuga}', [AbsensiSholatAdminController::class, 'destroyPetugas'])->name('admin.absensi-sholat.petugas.destroy');
    Route::put('/absensi-sholat/log/{absensi}', [AbsensiSholatAdminController::class, 'updateStatusLog'])->name('admin.absensi-sholat.log.update');
    Route::get('/absensi-sholat/cetak-rekap', [AbsensiSholatAdminController::class, 'cetakRekapPdf'])->name('admin.absensi-sholat.cetak-rekap');
    Route::get('/absensi-sholat/cetak-harian', [AbsensiSholatAdminController::class, 'cetakHarianPdf'])->name('admin.absensi-sholat.cetak-harian');


    // Modul Editor Beranda & Halaman (Fase 5)
    Route::get('/halaman/beranda', [HalamanController::class, 'editBeranda'])->name('admin.halaman.beranda');
    Route::post('/halaman/beranda', [HalamanController::class, 'updateBeranda'])->name('admin.halaman.beranda.update');
    Route::post('/halaman/{halaman}/revisi/{revisi}/restore', [HalamanController::class, 'restoreRevisi'])->name('admin.halaman.revisi.restore');

    // Modul Warta Pengumuman (Fase 5)
    Route::resource('pengumuman', PengumumanController::class)->names('admin.pengumuman');

    // Modul Rekapitulasi & Laporan (Fase 6)
    Route::get('/laporan', [\App\Http\Controllers\LaporanController::class, 'index'])->name('admin.laporan.index');
    Route::get('/laporan/cetak/surat-masuk', [\App\Http\Controllers\LaporanController::class, 'cetakSuratMasuk'])->name('admin.laporan.cetak.surat-masuk');
    Route::get('/laporan/cetak/surat-keluar', [\App\Http\Controllers\LaporanController::class, 'cetakSuratKeluar'])->name('admin.laporan.cetak.surat-keluar');
    Route::get('/laporan/cetak/santri', [\App\Http\Controllers\LaporanController::class, 'cetakSantri'])->name('admin.laporan.cetak.santri');
    Route::get('/laporan/cetak/agenda', [\App\Http\Controllers\LaporanController::class, 'cetakAgenda'])->name('admin.laporan.cetak.agenda');

    // Pengaturan Situs, Backup/Restore, Kategori Surat & PSB Online (Khusus Admin Super)
    Route::middleware('role:admin_super')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('admin.pengaturan.index');
        Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('admin.pengaturan.update');
        Route::post('/pengaturan/backup', [PengaturanController::class, 'backupNow'])->name('admin.pengaturan.backup');
        Route::get('/pengaturan/backup/download', [PengaturanController::class, 'downloadBackup'])->name('admin.pengaturan.backup.download');
        Route::post('/pengaturan/restore', [PengaturanController::class, 'restoreBackup'])->name('admin.pengaturan.restore');

        Route::post('/kategori-surat', [KategoriSuratController::class, 'store'])->name('admin.kategori-surat.store');
        Route::put('/kategori-surat/{kategoriSurat}', [KategoriSuratController::class, 'update'])->name('admin.kategori-surat.update');
        Route::delete('/kategori-surat/{kategoriSurat}', [KategoriSuratController::class, 'destroy'])->name('admin.kategori-surat.destroy');

        // Modul PSB Online (Penerimaan Santri Baru - Terpisah dari Data Santri)
        Route::get('/psb', [PsbAdminController::class, 'index'])->name('admin.psb.index');
        Route::post('/psb/periode', [PsbAdminController::class, 'storePeriode'])->name('admin.psb.periode.store');
        Route::put('/psb/periode/{psbPeriode}', [PsbAdminController::class, 'updatePeriode'])->name('admin.psb.periode.update');
        Route::patch('/psb/periode/{psbPeriode}/toggle', [PsbAdminController::class, 'togglePeriode'])->name('admin.psb.periode.toggle');
        Route::delete('/psb/periode/{psbPeriode}', [PsbAdminController::class, 'destroyPeriode'])->name('admin.psb.periode.destroy');
        Route::post('/psb/pendaftar/{psbPendaftaran}/verifikasi', [PsbAdminController::class, 'verifikasi'])->name('admin.psb.pendaftar.verifikasi');
        Route::delete('/psb/pendaftar/{psbPendaftaran}', [PsbAdminController::class, 'destroyPendaftaran'])->name('admin.psb.pendaftar.destroy');
        Route::get('/psb/pendaftar/{psbPendaftaran}/dokumen/{jenis}', [PsbAdminController::class, 'dokumen'])->name('admin.psb.pendaftar.dokumen');
        Route::get('/psb/calon-santri/cetak', [PsbAdminController::class, 'cetakCalonSantri'])->name('admin.psb.calon-santri.cetak');
    });

    // Notifikasi Panel Sekretaris (Lonceng Navbar Admin)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('admin.notifikasi.index');
    Route::patch('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'markAsRead'])->name('admin.notifikasi.baca');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'markAllRead'])->name('admin.notifikasi.baca-semua');
    Route::delete('/notifikasi/{notifikasi}', [NotifikasiController::class, 'destroy'])->name('admin.notifikasi.destroy');
    Route::post('/notifikasi/hapus-banyak', [NotifikasiController::class, 'destroyBatch'])->name('admin.notifikasi.hapus-banyak');
    Route::post('/notifikasi/hapus-semua', [NotifikasiController::class, 'destroyAll'])->name('admin.notifikasi.hapus-semua');
});

// Rute Profil & Dashboard Legacy Redirect
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
