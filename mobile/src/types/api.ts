export type UserRole =
  | 'admin_super'
  | 'bendahara'
  | 'petugas_uks'
  | 'ketua_umum'
  | 'ketua_1'
  | 'ketua_2'
  | 'ketua_3';

export interface User {
  id: number;
  name: string;
  email: string;
  role: UserRole;
  role_label: string;
  jabatan_tampil: string;
  foto_url: string | null;
  is_active: boolean;
  notifikasi_popup: boolean;
  has_app_pin?: boolean;
  permissions: Record<string, boolean>;
  updated_at?: string | null;
}

export interface AuthResponse {
  success: boolean;
  message: string;
  token: string;
  user: User;
}

export interface AgendaItem {
  id: number;
  judul: string;
  lokasi: string | null;
  mulai: string;
  selesai: string;
  status: string;
  penanggung_jawab: string | null;
}

export interface SuratRingkasItem {
  id: number;
  jenis: 'masuk' | 'keluar';
  nomor: string;
  perihal: string;
  pihak: string;
  tanggal: string;
  status: string;
  status_ttd?: string | null;
  kategori?: string | null;
}

export interface TrenPresensiKorlapItem {
  label: string;
  hari: string;
  hadir: number;
  izin_sakit: number;
  alfa: number;
}

export interface AktivitasItem {
  uid: string;
  target_id: number;
  tipe:
    | 'laporan_bulanan'
    | 'bantuan'
    | 'surat_masuk'
    | 'surat_keluar'
    | 'kas'
    | 'surat_uks'
    | 'agenda'
    | 'arsip'
    | 'pengumuman';
  label_tipe: string;
  judul: string;
  subjudul: string;
  waktu: string;
  status: string;
}

export interface DashboardData {
  success: boolean;
  lembaga: {
    nama_situs: string;
    kode_lembaga: string;
  };
  ringkasan: {
    santri_aktif: number;
    pengurus_aktif: number;
    surat_masuk_bulan_ini: number;
    surat_keluar_bulan_ini: number;
    surat_masuk_belum_disposisi: number;
    agenda_mendatang: number;
    total_arsip: number;
    total_kategori_surat: number;
    saldo_kas: number;
    saldo_kas_formatted: string;
    kas_debit_bulan_ini?: number;
    kas_debit_bulan_ini_formatted?: string;
    kas_kredit_bulan_ini?: number;
    kas_kredit_bulan_ini_formatted?: string;
    laporan_bulanan_saya?: number;
  };
  badges: {
    notifikasi_belum_dibaca: number;
    surat_masuk_baru: number;
    surat_uks_aktif: number;
    agenda_mendatang: number;
  };
  agendas_besok: AgendaItem[];
  agendas_terdekat: AgendaItem[];
  surat_masuk_terbaru: SuratRingkasItem[];
  surat_keluar_terbaru: SuratRingkasItem[];
  tren_persuratan?: {
    label: string;
    surat_masuk: number;
    surat_keluar: number;
  }[];
  tren_presensi_korlap?: TrenPresensiKorlapItem[];
  aktivitas_terbaru?: AktivitasItem[];
}

export interface NotifikasiItem {
  id: number;
  judul: string;
  pesan: string;
  pesan_singkat: string;
  tipe: string;
  link: string | null;
  data_tambahan?: Record<string, any> | null;
  is_dibaca: boolean;
  waktu: string;
  waktu_lengkap: string;
}

export interface NotifikasiListResponse {
  success: boolean;
  unread_count: number;
  notifikasis: NotifikasiItem[];
  meta: {
    current_page: number;
    last_page: number;
    total: number;
  };
}

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export type SantriStatus = 'aktif' | 'lulus' | 'keluar' | 'pindah';

export interface SantriItem {
  id: number;
  nis: string;
  nama: string;
  tempat_lahir: string | null;
  tanggal_lahir: string | null;
  tanggal_lahir_formatted: string | null;
  alamat: string | null;
  nama_wali: string | null;
  hp_wali: string | null;
  kamar: string | null;
  kelas: string | null;
  tahun_masuk: string | number | null;
  status: SantriStatus;
  foto: string | null;
  foto_url: string | null;
  updated_at?: string | null;
}

export interface SantriListResponse {
  success: boolean;
  santris: SantriItem[];
  meta: PaginationMeta;
  filters: {
    list_kelas: string[];
    list_kamar: string[];
  };
  ringkasan: {
    total_aktif: number;
    total_semua: number;
  };
}

export interface PengurusItem {
  id: number;
  nama: string;
  jabatan: string;
  divisi: string | null;
  no_hp: string | null;
  periode_mulai: string | null;
  periode_selesai: string | null;
  periode_teks: string;
  is_aktif: boolean;
  foto: string | null;
  foto_url: string | null;
  updated_at?: string | null;
}

export interface PengurusListResponse {
  success: boolean;
  penguruses: PengurusItem[];
  meta: PaginationMeta;
  filters: {
    list_periode: string[];
  };
  ringkasan: {
    total_aktif: number;
    total_semua: number;
  };
}

export interface KategoriSuratItem {
  id: number;
  nama: string;
  kode: string;
  keterangan?: string | null;
}

export interface TemplateSuratItem {
  id: number;
  nama: string;
  kategori_id: number | null;
  kode_jenis_surat: string | null;
  tujuan_default: string | null;
  perihal_default: string | null;
  isi_template: string;
}

export type DisposisiStatus = 'baru' | 'diproses' | 'selesai';

export interface LampiranBerkasRingkas {
  id: number;
  nama_berkas: string;
  mime_type: string | null;
  ukuran_byte: number | null;
  url: string | null;
}

export interface SuratMasukItem {
  id: number;
  no_agenda: string;
  kode_verifikasi: string | null;
  verifikasi_url: string | null;
  no_surat: string;
  tgl_surat: string | null;
  tgl_surat_formatted: string;
  tgl_diterima: string | null;
  tgl_diterima_formatted: string;
  tempat_surat: string | null;
  pengirim: string;
  perihal: string;
  lampiran_teks: string | null;
  ada_lampiran: boolean;
  kategori_id: number | null;
  kategori: KategoriSuratItem | null;
  disposisi: string | null;
  status_disposisi: DisposisiStatus;
  file: string | null;
  file_url: string | null;
  file_final_url: string | null;
  file_lampiran_url: string | null;
  pembuat?: string | null;
  lampiran_berkas?: LampiranBerkasRingkas[];
}

export interface SuratMasukListResponse {
  success: boolean;
  surat_masuks: SuratMasukItem[];
  meta: PaginationMeta;
  kategori_list: KategoriSuratItem[];
  statistik: {
    total: number;
    baru: number;
    diproses: number;
    selesai: number;
  };
}

export type SuratKeluarStatus = 'draft' | 'final' | 'terkirim';

export interface SuratKeluarItem {
  id: number;
  no_surat: string;
  tgl_surat: string | null;
  tgl_surat_formatted: string;
  tempat_surat: string | null;
  tujuan: string;
  perihal: string;
  lampiran_teks: string | null;
  ada_lampiran: boolean;
  kategori_id: number | null;
  kategori: KategoriSuratItem | null;
  nama_penandatangan?: string | null;
  jabatan_penandatangan?: string | null;
  ukuran_kertas?: string | null;
  status: SuratKeluarStatus;
  is_locked: boolean;
  kode_verifikasi: string | null;
  verifikasi_url: string | null;
  file_url: string | null;
  file_final_url: string | null;
  isi?: string | null;
  pembuat?: string | null;
  lampiran_berkas?: LampiranBerkasRingkas[];
}

export interface SuratKeluarListResponse {
  success: boolean;
  surat_keluars: SuratKeluarItem[];
  meta: PaginationMeta;
  kategori_list: KategoriSuratItem[];
  statistik: {
    total: number;
    draft: number;
    final: number;
    terkirim: number;
  };
}

export interface SuratUksItem {
  id: number;
  nomor_surat: string;
  kode_verifikasi: string;
  jenis: 'pulang' | 'sakit';
  jenis_label: string;
  tanggal_cetak: string | null;
  tanggal_cetak_formatted: string;
  tanggal_pembelian: string | null;
  tanggal_pembelian_formatted: string;
  batas_surat: string | null;
  batas_surat_formatted: string | null;
  nama_santri: string | null;
  kelas: string | null;
  asrama: string | null;
  harga: number;
  formatted_harga: string;
  status: 'tersedia' | 'terjual' | 'kembali';
  status_pembayaran: 'lunas' | 'bon';
  tanggal_kembali_riil_formatted: string | null;
  file_url: string | null;
}

export interface SuratUksStats {
  total_tercetak: number;
  jumlah_terjual: number;
  total_lunas: number;
  total_bon: number;
  total_kas_lunas: number;
  total_kas_bon: number;
  total_sisa_stok: number;
  badge_aktif: number;
}

export interface SuratUksListResponse {
  success: boolean;
  surat_uks: SuratUksItem[];
  meta: PaginationMeta;
  stats: SuratUksStats;
  santri_aktif: {
    id: number;
    nama: string;
    kelas: string;
    asrama: string;
  }[];
}

export type AgendaStatus = 'berjalan' | 'draft' | 'rencana' | 'selesai' | 'batal';

export interface AgendaFullItem {
  id: number;
  judul: string;
  deskripsi: string | null;
  mulai: string | null;
  mulai_date: string | null;
  mulai_formatted: string;
  selesai: string | null;
  selesai_formatted: string;
  lokasi: string;
  pj_id: number | null;
  penanggung_jawab: string | null;
  status: AgendaStatus;
  pembuat?: string | null;
}

export interface AgendaListResponse {
  success: boolean;
  agendas: AgendaFullItem[];
  agendas_bulan: AgendaFullItem[];
  agendas_besok: AgendaFullItem[];
  meta: PaginationMeta;
  statistik: {
    total: number;
    draft?: number;
    rencana: number;
    berjalan: number;
    selesai: number;
  };
  pengurus_list: {
    id: number;
    nama: string;
    jabatan: string;
  }[];
}

export interface DokumenLampiranItem {
  id: number;
  nama_berkas: string;
  ukuran_formatted: string;
  ekstensi: string;
  badge: string;
  mime_type: string | null;
  url: string;
}

export interface ArsipItem {
  id: number;
  user_id?: number;
  judul: string;
  kategori: string;
  tahun: number;
  keterangan: string | null;
  file: string;
  file_ext: string | null;
  file_url: string | null;
  file_preview_urls?: string[];
  surat_masuk_id: number | null;
  surat_keluar_id: number | null;
  surat_masuk: {
    id: number;
    no_agenda: string;
    no_surat: string;
    perihal: string;
  } | null;
  surat_keluar: {
    id: number;
    no_surat: string;
    perihal: string;
  } | null;
  created_at_formatted: string;
  pembuat?: string | null;
  lampiran_berkas?: DokumenLampiranItem[];
}

export interface ArsipListResponse {
  success: boolean;
  arsips: ArsipItem[];
  meta: PaginationMeta;
  filters: {
    kategori_list: string[];
    tahun_list: number[];
  };
  statistik: {
    total: number;
    kategori: number;
    tahun_ini: number;
    tertaut: number;
  };
}

export type KasJenis = 'debit' | 'kredit';

export interface KasTransaksiItem {
  id: number;
  kode_transaksi: string;
  tanggal: string | null;
  tanggal_formatted: string;
  jenis: KasJenis;
  jenis_label: string;
  kategori: string;
  nominal: number;
  nominal_formatted: string;
  keterangan: string | null;
  nama_pihak: string | null;
  has_lampiran: boolean;
  lampiran_ext?: string | null;
  lampiran_url: string | null;
  lampiran_preview_urls?: string[];
  is_locked: boolean;
  pembuat?: string | null;
}

export interface BendaharaListResponse {
  success: boolean;
  transaksis: KasTransaksiItem[];
  meta: PaginationMeta;
  ringkasan: {
    saldo_kas: number;
    saldo_kas_formatted: string;
    total_debit_keseluruhan: number;
    total_kredit_keseluruhan: number;
    saldo_awal: number;
    saldo_awal_formatted: string;
    total_debit: number;
    total_debit_formatted: string;
    total_kredit: number;
    total_kredit_formatted: string;
    surplus_defisit: number;
    surplus_defisit_formatted: string;
    is_surplus: boolean;
    saldo_akhir: number;
    saldo_akhir_formatted: string;
    total_count: number;
    label_periode: string;
  };
  filter: {
    filter_tipe: 'semua' | 'bulan' | 'tahun' | 'kustom';
    filter_bulan: string | null;
    filter_tahun: string | null;
    dari_tanggal: string | null;
    sampai_tanggal: string | null;
    is_tutup_buku: boolean;
    tutup_buku_data: {
      tahun_bulan: string;
      tanggal_tutup: string | null;
      saldo_awal: number;
      total_debit: number;
      total_kredit: number;
      saldo_akhir: number;
      status: string;
      catatan: string | null;
    } | null;
    tutup_bulan_list: string[];
  };
  options: {
    bulan_tersedia: { ym: string; label: string; nama_bulan: string }[];
    tahun_tersedia: { tahun: string; label: string }[];
    kategori_debit: string[];
    kategori_kredit: string[];
    kategori_list: string[];
  };
}

export interface LabaRugiData {
  filter_tipe: string;
  filter_bulan: string | null;
  filter_tahun: string | null;
  label_periode: string;
  tanggal_akhir_riil: string;
  saldo_awal: number;
  label_saldo_awal: string;
  persentase_saldo_awal: number;
  total_pendapatan_periode: number;
  total_pendapatan: number;
  total_beban: number;
  surplus_defisit: number;
  is_surplus: boolean;
  margin_surplus_defisit: number;
  saldo_akhir_kas: number;
  pendapatans: {
    kategori: string;
    total: number;
    jumlah_transaksi: number;
    persentase: number;
  }[];
  bebans: {
    kategori: string;
    total: number;
    jumlah_transaksi: number;
    persentase: number;
  }[];
  bulan_tersedia: { ym: string; label: string; nama_bulan: string }[];
  tahun_tersedia: { tahun: string; label: string }[];
}

export interface NeracaData {
  filter_tipe: string;
  filter_bulan: string | null;
  filter_tahun: string | null;
  label_periode: string;
  tanggal_akhir_riil: string;
  saldo_awal: number;
  total_debit_periode: number;
  total_kredit_periode: number;
  surplus_defisit_periode: number;
  saldo_akhir_kas: number;
  aset_lancar: { nama: string; nominal: number }[];
  total_aset_lancar: number;
  aset_tetap: { nama: string; nominal: number }[];
  total_aset_tetap: number;
  total_aset: number;
  kewajiban: { nama: string; nominal: number }[];
  total_kewajiban: number;
  ekuitas: { nama: string; nominal: number }[];
  total_ekuitas: number;
  total_pasiva: number;
  is_balance: boolean;
  bulan_tersedia: { ym: string; label: string; nama_bulan: string }[];
  tahun_tersedia: { tahun: string; label: string }[];
}

export type WaktuSholatKey = 'subuh' | 'dzuhur' | 'ashar' | 'maghrib' | 'isya';
export type AbsensiStatusKey = 'hadir' | 'sakit' | 'izin' | 'alfa';

export interface AbsensiJadwalItem {
  id: number;
  nama_sholat: WaktuSholatKey;
  label: string;
  jam_buka: string;
  jam_tepat: string;
  jam_tutup: string;
  is_buka_manual: 'otomatis' | 'buka' | 'tutup';
}

export interface AbsensiPetugasItem {
  id: number;
  nama: string;
  bagian: 'koordinator' | 'anggota';
  status: 'aktif' | 'nonaktif';
  jadwal_sholat: WaktuSholatKey[];
  pengurus_id: number | null;
  keterangan: string | null;
}

export interface AbsensiLogItem {
  id: number;
  tanggal: string | null;
  tanggal_formatted: string;
  waktu_sholat: WaktuSholatKey;
  waktu_sholat_label: string;
  jam_absen: string;
  status: AbsensiStatusKey;
  kategori_waktu: 'tepat_waktu' | 'terlambat' | null;
  keterangan: string | null;
  petugas_id: number;
  petugas_nama: string;
  petugas_bagian: string;
  koordinator_nama: string;
  pencatat_nama?: string;
}

export interface AbsensiRekapItem {
  petugas_id: number;
  nama: string;
  bagian: string;
  status_petugas: string;
  hadir_tepat: number;
  hadir_telat: number;
  hadir_total: number;
  sakit: number;
  izin: number;
  alfa: number;
  total_sesi: number;
  persentase_hadir: number;
}

export interface AbsensiAdminResponse {
  success: boolean;
  tanggal_terpilih: string;
  tanggal_terpilih_formatted: string;
  bulan_terpilih: string;
  bulan_label: string;
  stats: {
    total_petugas: number;
    petugas_aktif: number;
  };
  ringkasan_per_sholat: {
    waktu_sholat: WaktuSholatKey;
    nama: string;
    total: number;
    hadir_tepat: number;
    hadir_telat: number;
    sakit: number;
    izin: number;
    alfa: number;
    koordinator: string;
    tidak_hadir_nama: string[];
  }[];
  pesan_wa?: string;
  public_url?: string;
  jadwals: AbsensiJadwalItem[];
  petugas_list: AbsensiPetugasItem[];
  pengurus_list: { id: number; nama: string; jabatan: string }[];
  logs: AbsensiLogItem[];
  logs_meta: PaginationMeta;
  rekap_bulanan: AbsensiRekapItem[];
  bulan_options: { val: string; label: string }[];
}

export interface AbsensiKorlapResponse {
  success: boolean;
  today: string;
  today_formatted: string;
  nama_sholat: WaktuSholatKey;
  nama_sholat_label: string;
  is_bisa_absen: boolean;
  fase: 'tepat' | 'telat' | 'tutup';
  target_epoch_ms: number;
  keterangan_fase: string;
  pesan_status: string;
  kategori_waktu_saat_ini: 'tepat_waktu' | 'terlambat';
  jadwals: AbsensiJadwalItem[];
  koordinator_accounts: {
    id: number;
    nama: string;
    role: UserRole;
    role_label: string;
  }[];
  anggotas: AbsensiPetugasItem[];
  riwayat_hari_ini: Record<
    string,
    {
      status: AbsensiStatusKey;
      keterangan: string | null;
      koordinator_id: number | null;
      koordinator_user_id: number | null;
      jam_absen: string | null;
    }
  >;
  sudah_diabsen: boolean;
  koordinator_terpilih_id: number | null;
  koordinator_terpilih_user_id: number | null;
}

export interface PengumumanItem {
  id: number;
  judul: string;
  slug: string;
  kategori: string;
  isi: string;
  gambar: string | null;
  gambar_url: string | null;
  posisi_gambar: string | null;
  tgl_tayang: string | null;
  tgl_tayang_formatted: string;
  tgl_kedaluwarsa: string | null;
  tgl_kedaluwarsa_formatted: string | null;
  is_pinned: boolean;
  status: 'draft' | 'terbit';
  pembuat?: string | null;
}

export interface PengumumanListResponse {
  success: boolean;
  pengumumans: PengumumanItem[];
  meta: PaginationMeta;
  statistik: {
    total: number;
    terbit: number;
    draft: number;
    disematkan: number;
  };
  kategori_list: string[];
}

export type HalamanBlockType =
  | 'hero'
  | 'profil'
  | 'statistik'
  | 'program'
  | 'pengumuman'
  | 'kontak';

export interface HalamanBlock {
  id: string;
  type: HalamanBlockType;
  data: Record<string, string>;
}

export interface HalamanRevisiItem {
  id: number;
  catatan: string;
  created_at_formatted: string;
  user_name: string;
  jumlah_blok: number;
}

export interface HalamanBerandaResponse {
  success: boolean;
  halaman: {
    id: number;
    judul: string;
    slug: string;
    status: 'draft' | 'terbit';
    published_at_formatted: string | null;
    blocks: HalamanBlock[];
  };
  revisis: HalamanRevisiItem[];
  allowed_block_types: HalamanBlockType[];
}

export type LaporanTabKey = 'surat-masuk' | 'surat-keluar' | 'santri' | 'agenda';

export interface LaporanItem {
  id: number;
  kode: string;
  judul: string;
  subjudul: string;
  tanggal: string;
  status: string;
}

export interface LaporanResponse {
  success: boolean;
  tab: LaporanTabKey;
  dari: string;
  sampai: string;
  total: number;
  items: LaporanItem[];
  statistik: {
    total_surat_masuk: number;
    total_surat_keluar: number;
    santri_aktif: number;
    agenda_bulan_ini: number;
  };
}

export interface PengaturanData {
  nama_situs: string;
  nama_lembaga: string;
  kode_lembaga: string;
  pola_nomor_surat: string;
  kop_tipe: 'gambar' | 'teks';
  kop_yayasan: string;
  kop_nama: string;
  kop_alamat: string;
  kop_kontak: string;
  footer_teks: string;
  warna_tema: string;
  telepon: string;
  email: string;
  alamat: string;
  ukuran_kertas: 'a4' | 'f4';
  orientasi_kertas: 'portrait';
  margin_kertas: string;
  logo_url: string | null;
  kop_gambar_url: string | null;
}

export interface BackupInfoItem {
  exists: boolean;
  filename: string;
  size_formatted: string;
  updated_at: string;
}

export interface PengaturanResponse {
  success: boolean;
  pengaturans: PengaturanData;
  kategori_surats: KategoriSuratItem[];
  backup_info: BackupInfoItem;
}

export interface UserSessionItem {
  id: number;
  name: string;
  is_current: boolean;
  last_used_at: string;
  created_at: string;
}

export interface PengurusOption {
  id: number;
  nama: string;
  jabatan: string;
  divisi: string | null;
  is_aktif: boolean;
}

export interface ManagedUsersResponse {
  success: boolean;
  users: User[];
  meta: PaginationMeta;
  statistik: {
    total: number;
    aktif: number;
    nonaktif: number;
  };
  roles_options: {
    key: UserRole;
    label: string;
  }[];
  pengurus_options?: PengurusOption[];
  jabatan_options?: string[];
}

export type LaporanBulananStatus = 'draft' | 'terkirim' | 'disetujui' | 'revisi';

export interface LaporanBulananItem {
  id: number;
  user_id: number;
  pelapor_nama: string;
  pelapor_role: UserRole;
  pelapor_role_label: string;
  bidang?: string | null;
  bulan: number;
  tahun: number;
  periode_label: string;
  judul: string;
  ringkasan_kegiatan: string;
  kendala: string | null;
  rencana_bulan_depan: string | null;
  has_lampiran: boolean;
  lampiran_nama?: string | null;
  lampiran_ext?: string | null;
  lampiran_url: string | null;
  lampiran_preview_urls?: string[];
  status: LaporanBulananStatus;
  catatan_admin: string | null;
  peninjau_nama: string | null;
  dikirim_at_formatted: string | null;
  ditinjau_at_formatted: string | null;
}

export interface LaporanBulananListResponse {
  success: boolean;
  scope: 'saya' | 'semua';
  laporans: LaporanBulananItem[];
  meta: PaginationMeta;
  statistik: {
    saya_total: number;
    semua_menunggu: number;
    semua_disetujui: number;
  };
}

export interface BantuanPesanItem {
  id: number;
  user_id: number;
  sender_id: number;
  sender_name: string;
  is_from_admin: boolean;
  is_read: boolean;
  pesan: string;
  audio_url?: string | null;
  audio_durasi?: number;
  reply_to?: {
    id: number;
    sender_name: string;
    pesan: string;
    has_audio: boolean;
  } | null;
  waktu_formatted: string;
  jam: string;
}

export interface BantuanThreadItem {
  user_id: number;
  name: string;
  role: UserRole;
  role_label: string;
  foto_url: string | null;
  unread_count: number;
  last_message: string | null;
  last_time_formatted: string | null;
}

export interface UnreadCountResponse {
  success: boolean;
  unread_bantuan: number;
  unread_notifikasi: number;
  latest_unread_bantuan: {
    id: number;
    title: string;
    body: string;
    user_id: number;
  } | null;
}
