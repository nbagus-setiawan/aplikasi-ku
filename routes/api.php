<?php

use App\Http\Controllers\Api\AbsensiSholatController;
use App\Http\Controllers\Api\AgendaController;
use App\Http\Controllers\Api\ArsipController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BantuanChatController;
use App\Http\Controllers\Api\BendaharaController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DokumenLampiranController;
use App\Http\Controllers\Api\HalamanController;
use App\Http\Controllers\Api\KategoriSuratController;
use App\Http\Controllers\Api\LaporanBulananController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\PengaturanController;
use App\Http\Controllers\Api\PengumumanController;
use App\Http\Controllers\Api\PengurusController;
use App\Http\Controllers\Api\SantriController;
use App\Http\Controllers\Api\SuratKeluarController;
use App\Http\Controllers\Api\SuratMasukController;
use App\Http\Controllers\Api\SuratUksController;
use App\Http\Controllers\Api\UksKeuanganController;
use App\Http\Controllers\Api\UserManagementController;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Info dasar aplikasi (publik non-sensitif)
    Route::get('/app-info', function () {
        $pengaturans = Pengaturan::getAllKeyValues();

        return response()->json([
            'success' => true,
            'nama_situs' => $pengaturans['nama_situs'] ?? 'SAP | SEKRETARIS AL-FALAH PUTRA',
            'kode_lembaga' => $pengaturans['kode_lembaga'] ?? 'AF-PA',
            'api_version' => 'v1',
        ]);
    })->name('api.v1.app-info');

    // Autentikasi Pengguna (Pendaftaran publik dinonaktifkan)
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('api.v1.auth.login');

    // Rute terproteksi Laravel Sanctum + status aktif pengguna
    Route::middleware(['auth:sanctum', 'role'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
        Route::match(['put', 'patch', 'post'], '/auth/profile', [AuthController::class, 'updateProfile'])->name('api.v1.auth.profile');
        Route::put('/auth/password', [AuthController::class, 'updatePassword'])->name('api.v1.auth.password');
        Route::post('/auth/verify-password', [AuthController::class, 'verifyPassword'])->name('api.v1.auth.verify-password');
        Route::put('/auth/pin', [AuthController::class, 'setPin'])->name('api.v1.auth.pin.set');
        Route::post('/auth/verify-pin', [AuthController::class, 'verifyPin'])
            ->middleware('throttle:15,1')
            ->name('api.v1.auth.pin.verify');
        Route::delete('/auth/pin', [AuthController::class, 'deletePin'])->name('api.v1.auth.pin.delete');
        Route::post('/auth/push-token', [AuthController::class, 'updatePushToken'])->name('api.v1.auth.push-token');
        Route::get('/auth/sessions', [AuthController::class, 'sessions'])->name('api.v1.auth.sessions');
        Route::delete('/auth/sessions', [AuthController::class, 'revokeOtherSessions'])->name('api.v1.auth.sessions.revoke-others');
        Route::delete('/auth/sessions/{tokenId}', [AuthController::class, 'revokeSession'])->name('api.v1.auth.sessions.revoke');

        // Notifikasi
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('api.v1.notifikasi.index');
        Route::patch('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'markAsRead'])->name('api.v1.notifikasi.baca');
        Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'markAllRead'])->name('api.v1.notifikasi.baca-semua');
        Route::delete('/notifikasi/{notifikasi}', [NotifikasiController::class, 'destroy'])->name('api.v1.notifikasi.destroy');
        Route::post('/notifikasi/hapus-banyak', [NotifikasiController::class, 'destroyBatch'])->name('api.v1.notifikasi.hapus-banyak');
        Route::post('/notifikasi/hapus-semua', [NotifikasiController::class, 'destroyAll'])->name('api.v1.notifikasi.hapus-semua');

        // Laporan Bulanan Wajib Setiap Pengguna (Fase G)
        Route::get('/laporan-bulanan', [LaporanBulananController::class, 'index'])->name('api.v1.laporan-bulanan.index');
        Route::post('/laporan-bulanan', [LaporanBulananController::class, 'store'])->name('api.v1.laporan-bulanan.store');
        Route::get('/laporan-bulanan/{laporanBulanan}', [LaporanBulananController::class, 'show'])->name('api.v1.laporan-bulanan.show');
        Route::get('/laporan-bulanan/{laporanBulanan}/lampiran', [LaporanBulananController::class, 'unduhLampiran'])->name('api.v1.laporan-bulanan.lampiran');
        Route::match(['put', 'patch', 'post'], '/laporan-bulanan/{laporanBulanan}', [LaporanBulananController::class, 'update'])->name('api.v1.laporan-bulanan.update');
        Route::post('/laporan-bulanan/{laporanBulanan}/kirim', [LaporanBulananController::class, 'kirim'])->name('api.v1.laporan-bulanan.kirim');
        Route::delete('/laporan-bulanan/{laporanBulanan}', [LaporanBulananController::class, 'destroy'])->name('api.v1.laporan-bulanan.destroy');

        // Butuh Bantuan / In-App Chat Pengguna <-> Admin Super (Fase G)
        Route::get('/bantuan/unread-count', [BantuanChatController::class, 'unreadCount'])->name('api.v1.bantuan.unread');
        Route::get('/bantuan', [BantuanChatController::class, 'myMessages'])->name('api.v1.bantuan.index');
        Route::post('/bantuan', [BantuanChatController::class, 'sendMyMessage'])->name('api.v1.bantuan.send');
        Route::post('/bantuan/typing', [BantuanChatController::class, 'setTyping'])->name('api.v1.bantuan.typing');
        Route::delete('/bantuan/{bantuanPesan}', [BantuanChatController::class, 'destroyMessage'])->name('api.v1.bantuan.destroy');

        // Pesan Langsung Antar-Pengguna (untuk semua akun aktif)
        Route::get('/pesan/kontak', [BantuanChatController::class, 'contacts'])->name('api.v1.pesan.kontak');
        Route::get('/pesan/chat/{peer}', [BantuanChatController::class, 'directMessages'])->name('api.v1.pesan.chat.show');
        Route::post('/pesan/chat/{peer}', [BantuanChatController::class, 'sendDirectMessage'])->name('api.v1.pesan.chat.send');
        Route::post('/pesan/chat/{peer}/typing', [BantuanChatController::class, 'setDirectTyping'])->name('api.v1.pesan.chat.typing');

        // Dashboard & Ringkasan Modul (data disesuaikan dengan peran)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('api.v1.dashboard');

        // Akses Baca Bersama: Admin Super, Bendahara, Ketua Umum, Ketua 1 & Ketua 2 (Agenda)
        Route::middleware('role:admin_super,bendahara,ketua_umum,ketua_1,ketua_2,ketua_3')->group(function () {
            Route::get('/agenda', [AgendaController::class, 'index'])->name('api.v1.agenda.index');
            Route::get('/agenda/{agenda}', [AgendaController::class, 'show'])->whereNumber('agenda')->name('api.v1.agenda.show');
        });

        // Akses Baca Bersama: Admin Super, Bendahara & Ketua Umum (Keuangan baca-saja)
        Route::middleware('role:admin_super,bendahara,ketua_umum')->group(function () {
            Route::get('/bendahara/cetak', [BendaharaController::class, 'cetak'])->name('api.v1.bendahara.cetak');
            Route::get('/bendahara/laba-rugi', [BendaharaController::class, 'labaRugi'])->name('api.v1.bendahara.laba-rugi');
            Route::get('/bendahara/laba-rugi/cetak', [BendaharaController::class, 'cetakLabaRugi'])->name('api.v1.bendahara.laba-rugi.cetak');
            Route::get('/bendahara/neraca', [BendaharaController::class, 'neraca'])->name('api.v1.bendahara.neraca');
            Route::get('/bendahara/neraca/cetak', [BendaharaController::class, 'cetakNeraca'])->name('api.v1.bendahara.neraca.cetak');
            Route::get('/bendahara', [BendaharaController::class, 'index'])->name('api.v1.bendahara.index');
            Route::get('/bendahara/{bendahara}', [BendaharaController::class, 'show'])->whereNumber('bendahara')->name('api.v1.bendahara.show');
            Route::get('/bendahara/{bendahara}/lampiran', [BendaharaController::class, 'unduhLampiran'])->whereNumber('bendahara')->name('api.v1.bendahara.lampiran');
        });

        // Akses Tulis Keuangan: Admin Super & Bendahara
        Route::middleware('role:admin_super,bendahara')->group(function () {
            Route::post('/bendahara/tutup-buku', [BendaharaController::class, 'tutupBuku'])->name('api.v1.bendahara.tutup-buku');
            Route::post('/bendahara/buka-kunci', [BendaharaController::class, 'bukaKunci'])->name('api.v1.bendahara.buka-kunci');
            Route::post('/bendahara', [BendaharaController::class, 'store'])->name('api.v1.bendahara.store');
            Route::match(['put', 'patch', 'post'], '/bendahara/{bendahara}', [BendaharaController::class, 'update'])->whereNumber('bendahara')->name('api.v1.bendahara.update');
            Route::delete('/bendahara/{bendahara}', [BendaharaController::class, 'destroy'])->whereNumber('bendahara')->name('api.v1.bendahara.destroy');
        });

        // Akses Baca Santri: Admin Super, Ketua Umum, Ketua 1, Ketua 2, Ketua 3 & Petugas UKS
        Route::middleware('role:admin_super,ketua_umum,ketua_1,ketua_2,ketua_3,petugas_uks')->group(function () {
            Route::get('/santri', [SantriController::class, 'index'])->name('api.v1.santri.index');
            Route::get('/santri/{santri}', [SantriController::class, 'show'])->whereNumber('santri')->name('api.v1.santri.show');
        });

        // Akses Baca Pengurus: Admin Super, Ketua Umum, Ketua 1, Ketua 2 & Ketua 3
        Route::middleware('role:admin_super,ketua_umum,ketua_1,ketua_2,ketua_3')->group(function () {
            Route::get('/pengurus', [PengurusController::class, 'index'])->name('api.v1.pengurus.index');
            Route::get('/pengurus/{pengurus}', [PengurusController::class, 'show'])->whereNumber('pengurus')->name('api.v1.pengurus.show');
        });

        // Akses Ketua 1, Ketua 2, Ketua 3 & Admin Super: Kelola Agenda, Baca Absensi Sholat & Arsip Foto
        Route::middleware('role:admin_super,ketua_1,ketua_2,ketua_3')->group(function () {
            Route::post('/agenda', [AgendaController::class, 'store'])->name('api.v1.agenda.store');
            Route::put('/agenda/{agenda}', [AgendaController::class, 'update'])->whereNumber('agenda')->name('api.v1.agenda.update');
            Route::delete('/agenda/{agenda}', [AgendaController::class, 'destroy'])->whereNumber('agenda')->name('api.v1.agenda.destroy');

            Route::get('/arsip/options', [ArsipController::class, 'options'])->name('api.v1.arsip.options');
            Route::get('/arsip', [ArsipController::class, 'index'])->name('api.v1.arsip.index');
            Route::post('/arsip', [ArsipController::class, 'store'])->name('api.v1.arsip.store');
            Route::get('/arsip/{arsip}', [ArsipController::class, 'show'])->whereNumber('arsip')->name('api.v1.arsip.show');
            Route::get('/arsip/{arsip}/unduh', [ArsipController::class, 'unduh'])->whereNumber('arsip')->name('api.v1.arsip.unduh');
            Route::match(['put', 'patch', 'post'], '/arsip/{arsip}', [ArsipController::class, 'update'])->whereNumber('arsip')->name('api.v1.arsip.update');
            Route::delete('/arsip/{arsip}', [ArsipController::class, 'destroy'])->whereNumber('arsip')->name('api.v1.arsip.destroy');
        });

        // Akses Baca Absensi Sholat: Admin/Sekretaris dan para ketua.
        Route::middleware('role:admin_super,ketua_umum,ketua_1,ketua_2,ketua_3')->group(function () {
            Route::get('/absensi-sholat', [AbsensiSholatController::class, 'index'])->name('api.v1.absensi-sholat.index');
            Route::get('/absensi-sholat/cetak-harian', [AbsensiSholatController::class, 'cetakHarianPdf'])->name('api.v1.absensi-sholat.cetak-harian');
            Route::get('/absensi-sholat/cetak-rekap', [AbsensiSholatController::class, 'cetakRekapPdf'])->name('api.v1.absensi-sholat.cetak-rekap');
        });

        // Hanya Admin/Sekretaris, Ketua Umum, dan Ketua II yang dapat mengisi atau mengelola absensi.
        Route::middleware('role:admin_super,ketua_umum,ketua_2')->group(function () {
            Route::get('/absensi-sholat/korlap', [AbsensiSholatController::class, 'korlapForm'])->name('api.v1.absensi-sholat.korlap.form');
            Route::post('/absensi-sholat/korlap', [AbsensiSholatController::class, 'korlapStore'])->name('api.v1.absensi-sholat.korlap.store');
            Route::put('/absensi-sholat/jadwal', [AbsensiSholatController::class, 'updateJadwal'])->name('api.v1.absensi-sholat.jadwal');
            Route::post('/absensi-sholat/petugas', [AbsensiSholatController::class, 'storePetugas'])->name('api.v1.absensi-sholat.petugas.store');
            Route::put('/absensi-sholat/petugas/{petuga}', [AbsensiSholatController::class, 'updatePetugas'])->name('api.v1.absensi-sholat.petugas.update');
            Route::delete('/absensi-sholat/petugas/{petuga}', [AbsensiSholatController::class, 'destroyPetugas'])->name('api.v1.absensi-sholat.petugas.destroy');
            Route::post('/absensi-sholat/log', [AbsensiSholatController::class, 'storeLog'])->name('api.v1.absensi-sholat.log.store');
            Route::put('/absensi-sholat/log/{absensi}', [AbsensiSholatController::class, 'updateStatusLog'])->name('api.v1.absensi-sholat.log.update');
            Route::delete('/absensi-sholat/log/{absensi}', [AbsensiSholatController::class, 'destroyLog'])->name('api.v1.absensi-sholat.log.destroy');
        });

        // Akses Baca Surat UKS: Admin Super, Ketua Umum, Ketua 3 & Petugas UKS
        Route::middleware('role:admin_super,ketua_umum,ketua_3,petugas_uks')->group(function () {
            Route::get('/surat-uks/stats', [SuratUksController::class, 'stats'])->name('api.v1.surat-uks.stats');
            Route::get('/surat-uks', [SuratUksController::class, 'index'])->name('api.v1.surat-uks.index');
            Route::get('/surat-uks/{suratUk}', [SuratUksController::class, 'show'])->whereNumber('suratUk')->name('api.v1.surat-uks.show');
            Route::get('/surat-uks/{suratUk}/cetak', [SuratUksController::class, 'cetakPdf'])->whereNumber('suratUk')->name('api.v1.surat-uks.cetak');
        });

        // Akses Tulis Surat UKS & Keuangan UKS: Admin Super & Petugas UKS
        Route::middleware('role:admin_super,petugas_uks')->group(function () {
            Route::get('/surat-uks/cek-kode', [SuratUksController::class, 'cekKode'])->name('api.v1.surat-uks.cek-kode');
            Route::post('/surat-uks/generate-blangko', [SuratUksController::class, 'generateBlangko'])->name('api.v1.surat-uks.generate-blangko');
            Route::post('/surat-uks/catat-terjual-kode', [SuratUksController::class, 'catatTerjualKode'])->name('api.v1.surat-uks.catat-terjual-kode');
            Route::post('/surat-uks', [SuratUksController::class, 'store'])->name('api.v1.surat-uks.store');
            Route::match(['put', 'patch', 'post'], '/surat-uks/{suratUk}', [SuratUksController::class, 'update'])->name('api.v1.surat-uks.update');
            Route::post('/surat-uks/{suratUk}/kembali', [SuratUksController::class, 'tandaiKembali'])->name('api.v1.surat-uks.kembali');
            Route::post('/surat-uks/{suratUk}/lunasi', [SuratUksController::class, 'lunasi'])->name('api.v1.surat-uks.lunasi');
            Route::delete('/surat-uks/{suratUk}', [SuratUksController::class, 'destroy'])->name('api.v1.surat-uks.destroy');

            Route::post('/uks-keuangan/kuota', [UksKeuanganController::class, 'storeKuota'])->name('api.v1.uks-keuangan.kuota');
            Route::post('/uks-keuangan/jual-surat', [UksKeuanganController::class, 'jualSurat'])->name('api.v1.uks-keuangan.jual-surat');
            Route::post('/uks-keuangan/transaksi', [UksKeuanganController::class, 'storeTransaksi'])->name('api.v1.uks-keuangan.transaksi.store');
            Route::delete('/uks-keuangan/transaksi/{transaksi}', [UksKeuanganController::class, 'destroyTransaksi'])->whereNumber('transaksi')->name('api.v1.uks-keuangan.transaksi.destroy');
            Route::post('/uks-keuangan/ajukan', [UksKeuanganController::class, 'ajukanLaporan'])->name('api.v1.uks-keuangan.ajukan');
        });

        // Akses Baca Keuangan UKS: Admin Super, Ketua Umum, Bendahara & Petugas UKS
        Route::middleware('role:admin_super,ketua_umum,bendahara,petugas_uks')->group(function () {
            Route::get('/uks-keuangan', [UksKeuanganController::class, 'index'])->name('api.v1.uks-keuangan.index');
        });

        // Akses Setujui/Tolak Laporan Keuangan UKS: Admin Super, Ketua Umum & Bendahara
        Route::middleware('role:admin_super,ketua_umum,bendahara')->group(function () {
            Route::post('/uks-keuangan/laporan/{laporan}/tinjau', [UksKeuanganController::class, 'tinjauLaporan'])->whereNumber('laporan')->name('api.v1.uks-keuangan.tinjau');
        });

        // Akses Ketua 3 & Admin Super: Tinjau & Teruskan Laporan Kegiatan UKS tanpa buat ulang
        Route::middleware('role:admin_super,ketua_3')->group(function () {
            Route::post('/laporan-bulanan/{laporanBulanan}/teruskan-uks', [LaporanBulananController::class, 'teruskanUks'])->whereNumber('laporanBulanan')->name('api.v1.laporan-bulanan.teruskan-uks');
        });

        // Akses Ketua Umum & Admin Super (Tinjau Laporan Bulanan + Baca Persuratan/Laporan)
        Route::middleware('role:admin_super,ketua_umum')->group(function () {
            Route::post('/laporan-bulanan/{laporanBulanan}/tinjau', [LaporanBulananController::class, 'tinjau'])->name('api.v1.laporan-bulanan.tinjau');

            Route::get('/surat-masuk', [SuratMasukController::class, 'index'])->name('api.v1.surat-masuk.index');
            Route::get('/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'show'])->whereNumber('suratMasuk')->name('api.v1.surat-masuk.show');

            Route::get('/surat-keluar/options', [SuratKeluarController::class, 'options'])->name('api.v1.surat-keluar.options');
            Route::get('/surat-keluar', [SuratKeluarController::class, 'index'])->name('api.v1.surat-keluar.index');
            Route::get('/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'show'])->whereNumber('suratKeluar')->name('api.v1.surat-keluar.show');
            Route::get('/surat-keluar/{suratKeluar}/cetak', [SuratKeluarController::class, 'cetak'])->whereNumber('suratKeluar')->name('api.v1.surat-keluar.cetak');

            Route::get('/laporan', [LaporanController::class, 'index'])->name('api.v1.laporan.index');
            Route::get('/laporan/surat-masuk/cetak', [LaporanController::class, 'cetakSuratMasuk'])->name('api.v1.laporan.surat-masuk');
            Route::get('/laporan/surat-keluar/cetak', [LaporanController::class, 'cetakSuratKeluar'])->name('api.v1.laporan.surat-keluar');
            Route::get('/laporan/santri/cetak', [LaporanController::class, 'cetakSantri'])->name('api.v1.laporan.santri');
            Route::get('/laporan/agenda/cetak', [LaporanController::class, 'cetakAgenda'])->name('api.v1.laporan.agenda');
        });

        // Rute khusus Admin Super (Sekretaris) — peran lain dibuka bertahap pada Fase H & I
        Route::middleware('role:admin_super')->group(function () {
            // Kelola Pengguna & 7 Peran (Fase G)
            Route::get('/users', [UserManagementController::class, 'index'])->name('api.v1.users.index');
            Route::post('/users', [UserManagementController::class, 'store'])->name('api.v1.users.store');
            Route::get('/users/{managedUser}', [UserManagementController::class, 'show'])->name('api.v1.users.show');
            Route::put('/users/{managedUser}', [UserManagementController::class, 'update'])->name('api.v1.users.update');
            Route::post('/users/{managedUser}/reset-password', [UserManagementController::class, 'resetPassword'])->name('api.v1.users.reset-password');
            Route::patch('/users/{managedUser}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('api.v1.users.toggle-active');
            Route::delete('/users/{managedUser}', [UserManagementController::class, 'destroy'])->name('api.v1.users.destroy');

            // Kotak Bantuan Admin Super (Fase G)
            Route::get('/bantuan/threads', [BantuanChatController::class, 'threads'])->name('api.v1.bantuan.threads');
            Route::get('/bantuan/threads/{targetUser}', [BantuanChatController::class, 'threadMessages'])->name('api.v1.bantuan.threads.show');
            Route::post('/bantuan/threads/{targetUser}', [BantuanChatController::class, 'replyThread'])->name('api.v1.bantuan.threads.reply');
            Route::post('/bantuan/threads/{targetUser}/typing', [BantuanChatController::class, 'setAdminTyping'])->name('api.v1.bantuan.threads.typing');

        // Modul Santri (tulis & cetak penuh khusus Admin Super)
        Route::get('/santri/cetak', [SantriController::class, 'cetakDaftar'])->name('api.v1.santri.cetak');
        Route::post('/santri', [SantriController::class, 'store'])->name('api.v1.santri.store');
        Route::get('/santri/{santri}/cetak', [SantriController::class, 'cetakBiodata'])->name('api.v1.santri.biodata');
        Route::match(['put', 'patch', 'post'], '/santri/{santri}', [SantriController::class, 'update'])->name('api.v1.santri.update');
        Route::delete('/santri/{santri}', [SantriController::class, 'destroy'])->name('api.v1.santri.destroy');

        // Modul Pengurus (tulis khusus Admin Super)
        Route::post('/pengurus', [PengurusController::class, 'store'])->name('api.v1.pengurus.store');
        Route::match(['put', 'patch', 'post'], '/pengurus/{pengurus}', [PengurusController::class, 'update'])->name('api.v1.pengurus.update');
        Route::delete('/pengurus/{pengurus}', [PengurusController::class, 'destroy'])->name('api.v1.pengurus.destroy');

        // Modul Surat Masuk (tulis khusus Admin Super)
        Route::post('/surat-masuk', [SuratMasukController::class, 'store'])->name('api.v1.surat-masuk.store');
        Route::match(['put', 'patch', 'post'], '/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'update'])->name('api.v1.surat-masuk.update');
        Route::patch('/surat-masuk/{suratMasuk}/disposisi', [SuratMasukController::class, 'updateDisposisi'])->name('api.v1.surat-masuk.disposisi');
        Route::delete('/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'destroy'])->name('api.v1.surat-masuk.destroy');

        // Modul Surat Keluar (tulis khusus Admin Super)
        Route::post('/surat-keluar', [SuratKeluarController::class, 'store'])->name('api.v1.surat-keluar.store');
        Route::match(['put', 'patch', 'post'], '/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'update'])->name('api.v1.surat-keluar.update');
        Route::patch('/surat-keluar/{suratKeluar}/status', [SuratKeluarController::class, 'updateStatus'])->name('api.v1.surat-keluar.status');
        Route::delete('/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'destroy'])->name('api.v1.surat-keluar.destroy');

        // Sinkronisasi kas Surat UKS lama (khusus Admin Super)
        Route::post('/surat-uks/sync-kas', [SuratUksController::class, 'syncKas'])->name('api.v1.surat-uks.sync-kas');

        // Modul Pengumuman Admin (Fase F)
        Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('api.v1.pengumuman.index');
        Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('api.v1.pengumuman.store');
        Route::get('/pengumuman/{pengumuman}', [PengumumanController::class, 'show'])->name('api.v1.pengumuman.show');
        Route::match(['put', 'patch', 'post'], '/pengumuman/{pengumuman}', [PengumumanController::class, 'update'])->name('api.v1.pengumuman.update');
        Route::delete('/pengumuman/{pengumuman}', [PengumumanController::class, 'destroy'])->name('api.v1.pengumuman.destroy');

        // Modul Editor Beranda (Fase F)
        Route::get('/halaman/beranda', [HalamanController::class, 'beranda'])->name('api.v1.halaman.beranda');
        Route::post('/halaman/beranda', [HalamanController::class, 'updateBeranda'])->name('api.v1.halaman.beranda.update');
        Route::post('/halaman/{halaman}/revisi/{revisi}/pulihkan', [HalamanController::class, 'restoreRevisi'])->name('api.v1.halaman.revisi.restore');

        // Modul Pengaturan & Kategori Surat (Fase F)
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('api.v1.pengaturan.index');
        Route::match(['put', 'patch', 'post'], '/pengaturan', [PengaturanController::class, 'update'])->name('api.v1.pengaturan.update');
        Route::post('/pengaturan/backup', [PengaturanController::class, 'backupNow'])->name('api.v1.pengaturan.backup');
        Route::get('/pengaturan/backup/unduh', [PengaturanController::class, 'downloadBackup'])->name('api.v1.pengaturan.backup.download');

        Route::get('/kategori-surat', [KategoriSuratController::class, 'index'])->name('api.v1.kategori-surat.index');
        Route::post('/kategori-surat', [KategoriSuratController::class, 'store'])->name('api.v1.kategori-surat.store');
        Route::put('/kategori-surat/{kategoriSurat}', [KategoriSuratController::class, 'update'])->name('api.v1.kategori-surat.update');
        Route::delete('/kategori-surat/{kategoriSurat}', [KategoriSuratController::class, 'destroy'])->name('api.v1.kategori-surat.destroy');
        });

        // Lampiran Multi-File (otorisasi per modul di DokumenLampiranController)
        Route::get('/dokumen-lampiran/file/{lampiran}/unduh', [DokumenLampiranController::class, 'unduh'])->name('api.v1.dokumen-lampiran.unduh');
        Route::delete('/dokumen-lampiran/{lampiran}', [DokumenLampiranController::class, 'destroy'])->name('api.v1.dokumen-lampiran.destroy');
        Route::get('/dokumen-lampiran/{type}/{id}', [DokumenLampiranController::class, 'index'])->name('api.v1.dokumen-lampiran.index');
        Route::post('/dokumen-lampiran/{type}/{id}', [DokumenLampiranController::class, 'store'])->name('api.v1.dokumen-lampiran.store');
    });
});
