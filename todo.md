# TODO — Pengembangan Aplikasi Android (React Native + API Laravel)

**Proyek:** SAP | SEKRETARIS AL-FALAH PUTRA  
**Arsitektur:** Laravel 13 REST API (`routes/api.php` + Laravel Sanctum) + React Native / Expo (`mobile/`)

## Aturan & Kesepakatan Kerja
- [x] Folder `mobile/` dimasukkan ke `.gitignore` (**tidak** di-upload ke GitHub, hanya tersimpan lokal).
- [ ] Perubahan backend Laravel (`routes/api.php`, controller API, migration, test, `.gitignore`, `todo.md`) di-test dengan `php artisan test`, lalu di-commit dan push ke repositori setelah fase selesai.
- [x] Dilarang menjalankan `php artisan migrate:fresh` atau perintah reset database apa pun.
- [ ] Dikerjakan **satu fase per permintaan**; centang `[x]` setiap item yang selesai dan lulus uji.
- [x] Format tanggal tampil `dd-mm-yyyy`, antarmuka & pesan galat berbahasa Indonesia, batas unggah berkas maksimal 5 MB.

---

## Fase A — Fondasi API Laravel (Sanctum) & Setup React Native (`mobile/`)
### Backend Laravel (`/api/v1`)
- [x] Tambahkan `/mobile/` ke `.gitignore`.
- [x] Pasang `laravel/sanctum` dan aktifkan `api: __DIR__.'/../routes/api.php'` di `bootstrap/app.php`.
- [x] Jalankan migrasi tabel `personal_access_tokens` (tanpa reset database).
- [x] Tambahkan trait `HasApiTokens` di model `User`.
- [x] Buat `Api\AuthController`: `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`, `GET /api/v1/auth/me`, `PUT /api/v1/auth/profile`, `PUT /api/v1/auth/password`.
- [x] Buat `Api\DashboardController`: `GET /api/v1/dashboard` (ringkasan statistik santri, surat masuk/keluar, agenda terdekat & H-1, arsip, tren 6 bulan, hunian kamar).
- [x] Buat `Api\NotifikasiController`: daftar notifikasi, tandai baca, tandai semua baca, hapus satuan/batch/semua.
- [x] Buat Feature Test API: penolakan tamu (`401`), login/logout/profil, dashboard, dan notifikasi.
- [x] Jalankan `php artisan test` dan pastikan semua lulus.

### Aplikasi Android React Native (`mobile/`)
- [x] Inisialisasi proyek React Native (Expo) di subfolder `mobile/`.
- [x] Setup navigasi (`@react-navigation` / `expo-router`), klien HTTP (`axios` / `fetch` + Bearer token), dan penyimpanan token aman (`expo-secure-store`).
- [x] Buat konfigurasi URL server API (mendukung lokal/staging/produksi).
- [x] Buat **Animasi Pembuka (Splash Animation)** saat aplikasi dibuka (logo & nama SAP dengan transisi halus).
- [x] Buat layar **Onboarding 3 Halaman** yang hanya tampil saat pertama kali aplikasi dibuka (disimpan di penyimpanan lokal agar pembukaan berikutnya langsung ke Login/Dashboard).
- [x] Buat layar **Login Sekretaris**.
- [x] Buat layar **Dashboard** (ringkasan angka, pengingat agenda H-1, daftar surat & agenda terbaru) + **Semua Menu** (13 modul termasuk Editor Beranda).
- [x] Buat layar **Notifikasi** & **Profil Sekretaris** (ubah profil/password & logout).

---

## Fase B — Modul Santri & Pengurus
### Backend Laravel (`/api/v1`)
- [x] Buat `Api\SantriController`: list (pencarian, filter status/kelas/kamar, pagination), detail, tambah, ubah, hapus (soft delete), unggah foto, dan endpoint unduh PDF daftar/biodata santri.
- [x] Buat `Api\PengurusController`: list (pencarian, filter periode/status aktif, pagination), detail, tambah, ubah, hapus.
- [x] Buat Feature Test API untuk CRUD Santri & Pengurus serta validasi unggah foto.
- [x] Jalankan `php artisan test` dan pastikan semua lulus.

### Aplikasi Android React Native (`mobile/`)
- [x] Layar daftar **Santri** (pencarian, filter, *infinite scroll* / pagination).
- [x] Layar detail **Santri** + pratinjau/unduh PDF biodata & daftar santri.
- [x] Layar tambah/edit **Santri** + pilih/ambil foto dari galeri/kamera HP.
- [x] Layar daftar, detail, dan form tambah/edit **Pengurus**.

---

## Fase C — Modul Surat Masuk, Surat Keluar, Tanda Tangan Digital & Surat UKS
### Backend Laravel (`/api/v1`)
- [x] Buat `Api\SuratMasukController`: list, detail, tambah, ubah, hapus, update disposisi, unduh/unggah berkas.
- [x] Buat `Api\SuratKeluarController`: list, detail, tambah, ubah (terkunci jika final), hapus, list kategori & template surat, unduh PDF, buat tautan TTD 30 menit, finalisasi TTD digital (data kanvas), finalisasi TTD basah (unggah pindaian), update status.
- [x] Buat `Api\SuratUksController`: list, detail, tambah, ubah, hapus, stats, cek kode, generate blangko, catat terjual, tandai kembali, lunasi, sync kas, unduh PDF/Word.
- [x] Buat Feature Test API Surat Masuk, Surat Keluar (termasuk kunci surat final & nomor tidak ganda), dan Surat UKS.
- [x] Jalankan `php artisan test` dan pastikan semua lulus.

### Aplikasi Android React Native (`mobile/`)
- [x] Layar **Surat Masuk** (daftar, filter, detail, form disposisi, unggah lampiran foto/PDF).
- [x] Layar **Surat Keluar** (daftar, detail, form buat/edit, bagikan tautan TTD 30 menit, unduh PDF).
- [x] Komponen/layar **Kanvas Tanda Tangan Digital** (gambar tanda tangan langsung dengan jari di layar HP) + unggah pindaian untuk TTD basah.
- [x] Layar **Surat UKS** (daftar, statistik, cek/catat blangko, tandai kembali, lunasi, cetak/buka PDF).

---

## Fase D — Modul Agenda Kegiatan, Arsip Dokumen & Lampiran Multi-File
### Backend Laravel (`/api/v1`)
- [x] Buat `Api\AgendaController`: list (filter bulan/status), detail, tambah, ubah, hapus.
- [x] Buat `Api\ArsipController`: list (pencarian, filter kategori/tahun), detail, tambah, ubah, hapus, unduh berkas.
- [x] Buat `Api\DokumenLampiranController`: daftar, unggah multi-file, hapus, unduh satuan/semua (untuk Surat Masuk, Surat Keluar, dan Arsip).
- [x] Buat Feature Test API Agenda, Arsip, dan Dokumen Lampiran.
- [x] Jalankan `php artisan test` dan pastikan semua lulus.

### Aplikasi Android React Native (`mobile/`)
- [x] Layar **Agenda Kegiatan** (tampilan daftar & kalender bulanan, detail, form tambah/edit).
- [x] Layar **Arsip Dokumen** (pencarian, filter tahun/kategori, unggah dokumen dari HP, pratinjau/unduh).
- [x] Komponen **Lampiran Multi-File** yang terhubung di detail Surat Masuk, Surat Keluar, dan Arsip.

---

## Fase E — Modul Bendahara (Buku Kas) & Absensi Sholat Jamaah
### Backend Laravel (`/api/v1`)
- [x] Buat `Api\BendaharaController`: list transaksi (filter periode/jenis), tambah/ubah/hapus transaksi, tutup buku, buka kunci, data Laba-Rugi & Neraca (JSON + unduh PDF).
- [x] Buat `Api\AbsensiSholatController`:
  - Admin: ringkasan/log harian, ubah jadwal, CRUD petugas, ubah status log, unduh rekap/harian PDF.
  - Publik/Korlap: ambil form jadwal & santri aktif, kirim presensi korlap.
- [x] Buat Feature Test API Bendahara & Absensi Sholat.
- [x] Jalankan `php artisan test` dan pastikan semua lulus.

### Aplikasi Android React Native (`mobile/`)
- [x] Layar **Bendahara / Buku Kas** (ringkasan saldo, daftar transaksi debit/kredit, tambah/edit, tutup buku).
- [x] Layar **Laporan Keuangan** (Laba-Rugi, Neraca, unduh PDF).
- [x] Layar **Absensi Sholat (Admin)** (kelola jadwal, petugas, log harian, unduh PDF).
- [x] Layar **Presensi Korlap Sholat** (input cepat langsung dari HP).

---

## Fase F — Modul Pengumuman, Editor Beranda, Pengaturan & Laporan
### Backend Laravel (`/api/v1`)
- [x] Buat `Api\PengumumanController` (admin CRUD pengumuman, sematkan, tanggal tayang/kedaluwarsa).
- [x] Buat `Api\HalamanController` (ambil blok beranda, simpan draft/terbit dengan sanitasi HTML, riwayat & pulihkan revisi).
- [x] Buat `Api\LaporanController` (data ringkasan JSON + endpoint unduh PDF rekap surat masuk, surat keluar, santri, agenda).
- [x] Buat `Api\PengaturanController` & `Api\KategoriSuratController` (lihat & ubah pengaturan situs/kop/pola nomor, CRUD kategori surat, backup/unduh backup).
- [x] Buat Feature Test API Pengumuman, Editor Beranda, Laporan, Pengaturan, dan Kategori Surat.
- [x] Jalankan `php artisan test` dan pastikan semua lulus.

### Aplikasi Android React Native (`mobile/`)
- [x] Layar **Pengumuman Admin** (daftar, buat/edit, unggah gambar, pin/publish).
- [x] Layar **Editor Beranda** (kelola urutan & isi blok beranda, simpan draft/terbit, riwayat revisi).
- [x] Layar **Rekapitulasi & Laporan** (pilih periode & jenis, lihat ringkasan, unduh/bagikan PDF).
- [x] Layar **Pengaturan & Kategori Surat** (ubah identitas situs/kop/pola nomor, kelola kategori surat, backup).

---

## Fase G — Multi-Peran (7 Role), Redesign Navigasi & Fitur Lengkap Admin Super (Sekretaris)
### Backend Laravel (`/api/v1` & Database)
- [x] Tambah kolom `role` (`admin_super`, `bendahara`, `petugas_uks`, `ketua_umum`, `ketua_1`, `ketua_2`, `ketua_3`), `jabatan_tampil`, `is_active`, `push_token`, `notifikasi_popup`, dan `foto` pada tabel `users` (migrasi aman tanpa reset database).
- [x] Buat middleware keamanan RBAC (`EnsureRole`) + pembatasan akses per peran pada setiap route API `/api/v1` (termasuk status `403 Forbidden` jika peran tidak berhak dan blokir akun nonaktif).
- [x] Buat halaman `403 Forbidden` kustom berilustrasi SVG (`resources/views/errors/403.blade.php`), serta hapus tampilan Identitas/Kop & Jenis Surat dari pengaturan web.
- [x] Buat `Api\UserManagementController` (khusus `admin_super`): CRUD akun pengguna, ubah peran, reset kata sandi, aktif/nonaktifkan akun.
- [x] Buat modul **Laporan Bulanan Pengguna** (`laporan_bulanans` + `Api\LaporanBulananController`): setiap pengguna wajib kirim laporan bulanan (periode, judul, ringkasan, kendala, lampiran maks. 5 MB, status draft/terkirim/disetujui/revisi); `admin_super` dapat meninjau seluruh laporan & ubah status/catatan tinjauan.
- [x] Buat modul **Butuh Bantuan (In-App Chat)** (`bantuan_pesans` + `Api\BantuanChatController` + `PushNotificationService`): percakapan dalam aplikasi antara pengguna dan `admin_super`, status terbaca, serta pengiriman **Push Notification pop-up** gratis (Expo Push / Android channel head-up) untuk pesan baru & notifikasi penting.
- [x] Perbarui `Api\AuthController` (sertakan `role`, `role_label`, `permissions`, `foto_url`, upload/hapus foto profil, `notifikasi_popup`, endpoint simpan `push_token`, dan manajemen sesi aktif).
- [x] Buat Feature Test API RBAC, Manajemen Pengguna, Laporan Bulanan, dan Chat Bantuan (`FaseGApiTest.php`), seluruh 303 test lulus (`php artisan test`).

### Aplikasi Android React Native (`mobile/`)
- [x] Redesign **Bottom Navigation Bar (5 Tab)**: `Home`, `Persuratan`, **`Data Santri`** *(menonjol di tengah agar elegan)*, `Agenda`, `Pengaturan`.
- [x] Redesign tab **`Pengaturan`** (hapus menu Identitas/Kop & Jenis Surat dari mobile; isi dengan **Profil Pengguna (CRUD + foto)**, **Notifikasi + toggle pop-up**, **Keamanan (kata sandi, login sidik jari `expo-local-authentication`, sesi perangkat)**, **Kebijakan Privasi**, **Tentang SAP AL-FALAH**, **Butuh Bantuan (In-App Chat)**, dan **Keluar / Masuk**).
- [x] Tambah layar **403 Forbidden** kustom berilustrasi SVG (`Forbidden403Screen.tsx`) & dukungan login **Sidik Jari (Biometrik)** di `LoginScreen.tsx`.
- [x] Integrasi **Notifikasi Pop-Up ala WhatsApp** (foreground banner & background/killed push notification via `expo-notifications` + Android notification channel head-up).
- [x] Tambah layar khusus **Admin Super**: **Kelola Pengguna & Peran**, **Laporan Bulanan (Kirim & Rekap Semua Peran)**, **Kotak Masuk Bantuan (Chat Pengguna)**, dan **Cadangan Database (.SQL)** (`BackupDatabaseScreen.tsx`), serta rapikan `Home` & `Semua Menu` untuk sisa modul lainnya.

---

## Fase H — Peran Bendahara & Petugas UKS *(dirinci setelah konfirmasi Admin Super)*
- [ ] Rancang & terapkan pembatasan menu, dashboard khusus, dan laporan bulanan untuk **Bendahara** & **Petugas UKS**.

---

## Fase I — Peran Ketua Umum, Ketua 1, Ketua 2 & Ketua 3 *(dirinci setelah konfirmasi Fase H)*
- [ ] Rancang & terapkan pembatasan menu, dashboard monitoring/persetujuan, dan laporan bulanan untuk **Ketua Umum, Ketua 1, Ketua 2, Ketua 3**.
