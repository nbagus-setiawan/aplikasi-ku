import React, { useMemo, useState } from 'react';
import {
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { Text, TextInput } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import { useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Building2,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Database,
  FileCheck2,
  Fingerprint,
  HelpCircle,
  Lock,
  MessageCircle,
  Search,
  ShieldCheck,
  Smartphone,
  Users,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';

interface PrivacySection {
  id: string;
  number: string;
  title: string;
  summary: string;
  body: string;
  bullets: string[];
  Icon: React.ComponentType<{ size?: number; color?: string; strokeWidth?: number }>;
  iconBg: string;
  iconColor: string;
}

const PRIVACY_SECTIONS: PrivacySection[] = [
  {
    id: 'ruang-lingkup',
    number: 'Pasal 1',
    title: 'Ruang Lingkup & Pengelola Resmi Data',
    summary: 'Identitas pengelola aplikasi serta cakupan pengguna internal pondok.',
    body: 'Aplikasi SAP (Sekretariat Al-Falah Putra) adalah sistem administrasi resmi internal yang dikelola oleh Sekretariat Pondok Pesantren Salafiyah Al-Falah Putra (Putak, Kec. Gelumbang, Kab. Muara Enim, Sumatera Selatan).',
    bullets: [
      'Diperuntukkan khusus bagi pengurus dan petugas resmi pondok yang memiliki akun aktif.',
      'Tidak tersedia untuk pendaftaran publik maupun penggunaan di luar lingkungan administrasi pesantren.',
      'Pengaturan organisasi, kop surat, dan kendali sistem berada di bawah tanggung jawab Admin Super (Sekretaris).',
    ],
    Icon: Building2,
    iconBg: COLORS.hijau100,
    iconColor: COLORS.hijau800,
  },
  {
    id: 'data-dikumpulkan',
    number: 'Pasal 2',
    title: 'Data yang Dikumpulkan & Diproses',
    summary: 'Data akun pengurus, administrasi santri, persuratan, dan audit verifikasi.',
    body: 'Aplikasi hanya memproses data yang diperlukan untuk menyelenggarakan tata usaha dan pelaporan pesantren secara akurat:',
    bullets: [
      'Identitas Akun: nama lengkap, alamat email login, jabatan tampil, foto profil, serta riwayat sesi perangkat aktif.',
      'Data Kesantrian & Pengurus: biodata santri, data wali, nomor kontak wali, kamar, kelas, foto identitas, dan struktur pengurus.',
      'Persuratan & Keabsahan Dokumen: nomor surat otomatis, berkas dokumen unggahan, lampiran wajib saat diaktifkan, serta kode QR verifikasi pada footer dokumen.',
      'Keuangan, UKS, Agenda & Pelaporan: transaksi buku kas, rekap izin UKS, jadwal kegiatan H-1, laporan bulanan, serta riwayat percakapan Butuh Bantuan.',
    ],
    Icon: Database,
    iconBg: '#e0f2fe',
    iconColor: '#0369a1',
  },
  {
    id: 'tujuan-larangan',
    number: 'Pasal 3',
    title: 'Tujuan Pemrosesan & Larangan Komersial',
    summary: 'Penggunaan data murni untuk tata kelola pondok tanpa iklan pihak ketiga.',
    body: 'Seluruh data yang tersimpan diproses semata-mata untuk kepentingan operasional pesantren dan pelayanan wali santri.',
    bullets: [
      'Menjamin keabsahan dokumen resmi pondok melalui kode QR verifikasi dan pencatatan penandatangan.',
      'Mendukung koordinasi sekretariat, bendahara, petugas UKS, serta pimpinan melalui laporan dan notifikasi.',
      'Data tidak pernah dijual, disewakan, atau dibagikan kepada pihak pengiklan maupun analitik komersial eksternal.',
    ],
    Icon: FileCheck2,
    iconBg: COLORS.emas100,
    iconColor: COLORS.emas800,
  },
  {
    id: 'keamanan-biometrik',
    number: 'Pasal 4',
    title: 'Enkripsi Perangkat & Sidik Jari Android',
    summary: 'Token sesi & aktivasi sidik jari disimpan aman secara lokal di perangkat.',
    body: 'Kami menerapkan penyimpanan kredensial berstandar keamanan sistem operasi Android agar akses tetap praktis namun terlindungi.',
    bullets: [
      'Token sesi autentikasi dan aktivasi login Sidik Jari disimpan terenkripsi menggunakan Android Keystore / SecureStore.',
      'Data biometrik sidik jari Anda diproses sepenuhnya oleh perangkat keras HP dan tidak pernah dikirim maupun disimpan di server pesantren.',
      'Pengguna wajib memasukkan kata sandi akun satu kali saat mengaktifkan fitur Sidik Jari untuk memastikan pemilik sah akun.',
    ],
    Icon: Fingerprint,
    iconBg: '#dcfce7',
    iconColor: COLORS.hijau800,
  },
  {
    id: 'izin-perangkat',
    number: 'Pasal 5',
    title: 'Penggunaan Izin Perangkat Android',
    summary: 'Kamera, galeri, penyimpanan berkas, dan notifikasi hanya sesuai kebutuhan.',
    body: 'Aplikasi hanya meminta izin perangkat saat Anda menggunakan fitur terkait dan dapat dicabut kapan saja melalui Setelan HP Android:',
    bullets: [
      'Kamera & Galeri: digunakan untuk mengunggah foto profil, foto santri, foto pengurus, pindaian surat, dan lampiran arsip.',
      'Notifikasi Pop-Up: digunakan untuk mengirim pengingat agenda H-1, pembaruan laporan bulanan, dan balasan Butuh Bantuan.',
      'Penyimpanan & Bagikan Berkas: digunakan saat mengunduh atau membagikan PDF surat keluar, rekap santri, maupun laporan keuangan.',
    ],
    Icon: Smartphone,
    iconBg: '#ede9fe',
    iconColor: '#6d28d9',
  },
  {
    id: 'hak-akses-sesi',
    number: 'Pasal 6',
    title: 'Pembatasan Akses Multi-Peran & Sesi',
    summary: 'Setiap peran hanya melihat modul sesuai kewenangan masing-masing.',
    body: 'Sistem menerapkan pemisahan kewenangan antarperan untuk menjaga kerahasiaan data sensitif lembaga:',
    bullets: [
      'Akses penuh tata usaha dan manajemen pengguna hanya dimiliki Admin Super (Sekretaris).',
      'Peran Bendahara, Petugas UKS, Ketua Umum, dan Ketua 1–3 memperoleh akses terbatas sesuai tugasnya.',
      'Pengguna dapat memantau serta memutus sesi perangkat lain yang masih masuk melalui menu Keamanan & Sidik Jari.',
    ],
    Icon: Users,
    iconBg: COLORS.hijau100,
    iconColor: COLORS.hijau900,
  },
  {
    id: 'retensi-backup',
    number: 'Pasal 7',
    title: 'Retensi, Arsip & Pencadangan Data',
    summary: 'Dokumen resmi & arsip pondok dijaga integritasnya dengan soft delete.',
    body: 'Sebagai sistem tata usaha lembaga pendidikan, rekam surat dan arsip penting dipertahankan untuk kebutuhan historis dan akuntabilitas.',
    bullets: [
      'Surat yang telah berstatus final terkunci dari penyuntingan langsung untuk menjaga keutuhan dokumen.',
      'Penghapusan data penting seperti santri, surat, dan arsip menggunakan mekanisme pengamanan (soft delete) agar jejak audit tidak hilang mendadak.',
      'Pencadangan basis data (backup) dilakukan oleh Admin Super sebagai mitigasi kehilangan data.',
    ],
    Icon: Lock,
    iconBg: '#fee2e2',
    iconColor: COLORS.bahaya,
  },
  {
    id: 'hak-pembaruan',
    number: 'Pasal 8',
    title: 'Hak Pengguna & Pembaruan Kebijakan',
    summary: 'Prosedur koreksi data profil serta saluran komunikasi resmi dengan Admin.',
    body: 'Anda berhak mengetahui, memperbarui informasi profil akun Anda, dan menonaktifkan login biometrik maupun pop-up notifikasi kapan saja.',
    bullets: [
      'Pembaruan nama tampil, email, foto profil, dan kata sandi dapat dilakukan mandiri melalui menu Pengaturan.',
      'Untuk koreksi data administratif lembaga, pencabutan akun, atau pertanyaan privasi, hubungi Admin Super lewat fitur Butuh Bantuan.',
      'Kebijakan Privasi ini dapat diperbarui sewaktu-waktu menyesuaikan peraturan internal Pondok Pesantren Al-Falah Putra.',
    ],
    Icon: HelpCircle,
    iconBg: COLORS.emas100,
    iconColor: COLORS.emas800,
  },
];

export function KebijakanPrivasiScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();

  const [search, setSearch] = useState('');
  const [expandedIds, setExpandedIds] = useState<string[]>([
    'ruang-lingkup',
    'keamanan-biometrik',
  ]);

  const filteredSections = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return PRIVACY_SECTIONS;
    return PRIVACY_SECTIONS.filter(
      (sec) =>
        sec.title.toLowerCase().includes(q) ||
        sec.summary.toLowerCase().includes(q) ||
        sec.body.toLowerCase().includes(q) ||
        sec.bullets.some((b) => b.toLowerCase().includes(q))
    );
  }, [search]);

  const allExpanded =
    filteredSections.length > 0 &&
    filteredSections.every((s) => expandedIds.includes(s.id));

  const toggleSection = (id: string) => {
    setExpandedIds((prev) =>
      prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id]
    );
  };

  const handleToggleAll = () => {
    if (allExpanded) {
      setExpandedIds([]);
    } else {
      setExpandedIds(filteredSections.map((s) => s.id));
    }
  };

  const openBantuan = () => {
    navigation.navigate(
      user?.role === 'admin_super' ? 'BantuanAdminThreads' : 'BantuanChat'
    );
  };

  return (
    <View style={styles.container}>
      {/* Compact Safe-Area Appbar */}
      <View
        style={[
          styles.appbar,
          { paddingTop: Math.max(insets.top + 8, 22) },
        ]}
      >
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Kebijakan Privasi</Text>
          <Text style={styles.appbarSub}>Tata kelola & perlindungan data pondok</Text>
        </View>
        <TouchableOpacity
          style={styles.toggleAllBtn}
          onPress={handleToggleAll}
          activeOpacity={0.8}
        >
          <Text style={styles.toggleAllText}>
            {allExpanded ? 'Ringkas' : 'Buka Semua'}
          </Text>
        </TouchableOpacity>
      </View>

      <ScrollView
        contentContainerStyle={styles.content}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        {/* Executive Hero Banner */}
        <LinearGradient
          colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={styles.heroBanner}
        >
          <View style={styles.heroTopRow}>
            <View style={styles.heroIconWrap}>
              <ShieldCheck size={24} color={COLORS.hijau800} />
            </View>
            <View style={{ flex: 1 }}>
              <View style={styles.docBadge}>
                <Text style={styles.docBadgeText}>
                  DOKUMEN RESMI • VERSI 1.0
                </Text>
              </View>
              <Text style={styles.heroTitle}>
                Perlindungan Data & Privasi Pengguna
              </Text>
            </View>
          </View>

          <Text style={styles.heroSub}>
            Pedoman resmi pemrosesan, enkripsi perangkat, dan pengendalian akses
            data pada sistem administrasi Pondok Pesantren Salafiyah Al-Falah Putra.
          </Text>

          <View style={styles.trustGrid}>
            <View style={styles.trustPill}>
              <CheckCircle2 size={13} color={COLORS.emas400} />
              <Text style={styles.trustText}>Enkripsi Lokal</Text>
            </View>
            <View style={styles.trustPill}>
              <CheckCircle2 size={13} color={COLORS.emas400} />
              <Text style={styles.trustText}>Tanpa Iklan</Text>
            </View>
            <View style={styles.trustPill}>
              <CheckCircle2 size={13} color={COLORS.emas400} />
              <Text style={styles.trustText}>Audit Terkontrol</Text>
            </View>
          </View>

          <Text style={styles.effectiveDate}>
            Berlaku efektif: Desember 2026 • Lingkungan Internal Pengurus
          </Text>
        </LinearGradient>

        {/* Quick Topic Search */}
        <View style={styles.searchWrap}>
          <Search size={16} color={COLORS.tintaLembut} />
          <TextInput
            style={styles.searchInput}
            value={search}
            onChangeText={setSearch}
            placeholder="Cari topik privasi (mis. sidik jari, kamera, arsip)..."
            placeholderTextColor={COLORS.tintaLembut}
          />
          {search ? (
            <TouchableOpacity onPress={() => setSearch('')}>
              <X size={16} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          ) : null}
        </View>

        {/* Accordion Pasal Kebijakan */}
        {filteredSections.length === 0 ? (
          <View style={styles.emptyCard}>
            <Text style={styles.emptyTitle}>Topik Tidak Ditemukan</Text>
            <Text style={styles.emptyDesc}>
              Tidak ada pasal yang cocok dengan kata kunci &ldquo;{search}&rdquo;.
            </Text>
          </View>
        ) : (
          filteredSections.map((sec) => {
            const isOpen =
              search.trim().length > 0 || expandedIds.includes(sec.id);
            const SectionIcon = sec.Icon;

            return (
              <View key={sec.id} style={styles.card}>
                <TouchableOpacity
                  style={styles.cardHeader}
                  onPress={() => toggleSection(sec.id)}
                  activeOpacity={0.8}
                >
                  <View
                    style={[styles.secIconBox, { backgroundColor: sec.iconBg }]}
                  >
                    <SectionIcon size={18} color={sec.iconColor} />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.secNumber}>{sec.number}</Text>
                    <Text style={styles.secTitle}>{sec.title}</Text>
                    {!isOpen ? (
                      <Text style={styles.secSummary} numberOfLines={2}>
                        {sec.summary}
                      </Text>
                    ) : null}
                  </View>
                  <View style={styles.chevronCircle}>
                    {isOpen ? (
                      <ChevronUp size={16} color={COLORS.hijau800} />
                    ) : (
                      <ChevronDown size={16} color={COLORS.tintaLembut} />
                    )}
                  </View>
                </TouchableOpacity>

                {isOpen ? (
                  <View style={styles.cardBodyWrap}>
                    <Text style={styles.secBody}>{sec.body}</Text>
                    <View style={styles.bulletsList}>
                      {sec.bullets.map((b, idx) => (
                        <View key={idx} style={styles.bulletRow}>
                          <View style={styles.bulletDot} />
                          <Text style={styles.bulletText}>{b}</Text>
                        </View>
                      ))}
                    </View>
                  </View>
                ) : null}
              </View>
            );
          })
        )}

        {/* Footer Bantuan & Kontrol Keamanan */}
        <View style={styles.footerCard}>
          <Text style={styles.footerTitle}>Butuh Penjelasan Lebih Lanjut?</Text>
          <Text style={styles.footerDesc}>
            Anda dapat mengatur sidik jari, sandi, dan sesi perangkat kapan saja,
            atau menghubungi Sekretariat untuk pertanyaan terkait perlindungan data.
          </Text>
          <View style={styles.footerBtnsRow}>
            <TouchableOpacity
              style={styles.footerBtnOutline}
              onPress={() => navigation.navigate('Keamanan')}
              activeOpacity={0.8}
            >
              <Fingerprint size={15} color={COLORS.hijau800} />
              <Text style={styles.footerBtnOutlineText}>Keamanan Akun</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.footerBtnSolid}
              onPress={openBantuan}
              activeOpacity={0.85}
            >
              <MessageCircle size={15} color={COLORS.putih} />
              <Text style={styles.footerBtnSolidText}>Tanya Admin</Text>
            </TouchableOpacity>
          </View>
        </View>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingBottom: 16,
    paddingHorizontal: SPACING.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  iconBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.14)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  appbarTitle: { color: COLORS.putih, fontSize: 16, fontWeight: '800' },
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11.5, marginTop: 1 },
  toggleAllBtn: {
    backgroundColor: 'rgba(255,255,255,0.16)',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.22)',
  },
  toggleAllText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.putih,
  },
  content: { padding: SPACING.md, gap: 12, paddingBottom: 40 },
  heroBanner: {
    borderRadius: RADIUS.xl,
    padding: SPACING.md + 2,
    gap: 10,
  },
  heroTopRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  heroIconWrap: {
    width: 46,
    height: 46,
    borderRadius: 15,
    backgroundColor: COLORS.putih,
    alignItems: 'center',
    justifyContent: 'center',
  },
  docBadge: {
    alignSelf: 'flex-start',
    backgroundColor: 'rgba(242,193,78,0.2)',
    borderWidth: 1,
    borderColor: 'rgba(242,193,78,0.45)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
    marginBottom: 4,
  },
  docBadgeText: {
    fontSize: 9.5,
    fontWeight: '800',
    letterSpacing: 0.6,
    color: COLORS.emas400,
  },
  heroTitle: {
    fontSize: 14.5,
    fontWeight: '800',
    color: COLORS.putih,
    lineHeight: 21,
  },
  heroSub: {
    fontSize: 11.5,
    color: 'rgba(255,255,255,0.88)',
    lineHeight: 18,
  },
  trustGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
  },
  trustPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: 'rgba(255,255,255,0.12)',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  trustText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.putih,
  },
  effectiveDate: {
    fontSize: 11,
    color: 'rgba(255,255,255,0.72)',
    fontWeight: '600',
    marginTop: 2,
  },
  searchWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 12,
    height: 44,
  },
  searchInput: {
    flex: 1,
    fontSize: 12.5,
    color: COLORS.tinta,
  },
  emptyCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.xl,
    alignItems: 'center',
    gap: 4,
  },
  emptyTitle: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  emptyDesc: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
  },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
  },
  cardHeader: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
  },
  secIconBox: {
    width: 36,
    height: 36,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 2,
  },
  secNumber: {
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.emas800,
    letterSpacing: 0.4,
    textTransform: 'uppercase',
  },
  secTitle: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.tinta,
    marginTop: 1,
  },
  secSummary: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    marginTop: 3,
    lineHeight: 17,
  },
  chevronCircle: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 4,
  },
  cardBodyWrap: {
    marginTop: 12,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
    gap: 10,
  },
  secBody: {
    fontSize: 12,
    color: COLORS.tinta,
    lineHeight: 19.5,
  },
  bulletsList: {
    gap: 7,
  },
  bulletRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 8,
  },
  bulletDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: COLORS.hijau700,
    marginTop: 7,
  },
  bulletText: {
    flex: 1,
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    lineHeight: 18.5,
  },
  footerCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.hijau300,
    padding: SPACING.md,
    gap: 8,
    marginTop: 4,
  },
  footerTitle: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.hijau900,
  },
  footerDesc: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    lineHeight: 18,
  },
  footerBtnsRow: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 4,
  },
  footerBtnOutline: {
    flex: 1,
    height: 42,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.hijau800,
    backgroundColor: COLORS.hijau50,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  footerBtnOutlineText: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  footerBtnSolid: {
    flex: 1,
    height: 42,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  footerBtnSolidText: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.putih,
  },
});
