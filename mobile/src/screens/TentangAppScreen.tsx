import React, { useEffect, useState } from 'react';
import {
  Image,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import * as Clipboard from 'expo-clipboard';
import { LinearGradient } from 'expo-linear-gradient';
import { useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  BookOpen,
  Building2,
  CalendarCheck2,
  ChevronRight,
  Copy,
  FileSignature,
  MapPin,
  MessageCircle,
  Shield,
  ShieldCheck,
  Sparkles,
  Users,
  Wallet,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import {
  getInstalledAppVersion,
  getReleaseStage,
} from '../hooks/useCekVersiNative';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';

interface PillarItem {
  title: string;
  desc: string;
  Icon: React.ComponentType<{ size?: number; color?: string; strokeWidth?: number }>;
  iconBg: string;
  iconColor: string;
}

const PILLARS: PillarItem[] = [
  {
    title: 'Dashboard & Notifikasi',
    desc: 'Pantau ringkasan aktivitas, agenda terdekat, surat terbaru, pengingat kegiatan, dan notifikasi sesuai hak akses akun.',
    Icon: Sparkles,
    iconBg: COLORS.hijau100,
    iconColor: COLORS.hijau800,
  },
  {
    title: 'Data Santri & Kepengurusan',
    desc: 'Kelola data santri dan pengurus, lihat informasi penting, serta telusuri data berdasarkan kebutuhan administrasi.',
    Icon: Users,
    iconBg: COLORS.hijau100,
    iconColor: COLORS.hijau800,
  },
  {
    title: 'Persuratan & Verifikasi Digital',
    desc: 'Kelola surat masuk dan keluar, penomoran surat, tanda tangan digital, dokumen PDF, serta verifikasi keaslian melalui QR.',
    Icon: FileSignature,
    iconBg: COLORS.emas100,
    iconColor: COLORS.emas800,
  },
  {
    title: 'Agenda, Arsip & Presensi Sholat',
    desc: 'Atur agenda kegiatan dan pengingat, cari arsip dokumen, serta pantau dan isi presensi sholat berdasarkan kewenangan.',
    Icon: CalendarCheck2,
    iconBg: '#ede9fe',
    iconColor: '#6d28d9',
  },
  {
    title: 'Keuangan & Layanan UKS',
    desc: 'Pantau buku kas, transaksi dan laporan keuangan, serta kelola surat izin dan layanan UKS sesuai hak akses.',
    Icon: Wallet,
    iconBg: '#e0f2fe',
    iconColor: '#0369a1',
  },
  {
    title: 'Beranda & Pengumuman',
    desc: 'Kelola konten beranda melalui editor, susun informasi publik, dan terbitkan pengumuman untuk warga pesantren.',
    Icon: BookOpen,
    iconBg: COLORS.emas100,
    iconColor: COLORS.emas800,
  },
  {
    title: 'Laporan & Dokumen',
    desc: 'Tinjau laporan kegiatan dan rekap administrasi, serta akses dokumen dan keluaran PDF yang tersedia di aplikasi.',
    Icon: ShieldCheck,
    iconBg: '#dcfce7',
    iconColor: COLORS.hijau900,
  },
  {
    title: 'Akun, Keamanan & Bantuan',
    desc: 'Atur profil dan keamanan akun, gunakan PIN atau biometrik, terima notifikasi, dan hubungi bantuan. Fitur pengelolaan pengguna serta cadangan tersedia bagi Admin Super.',
    Icon: ShieldCheck,
    iconBg: '#dcfce7',
    iconColor: COLORS.hijau900,
  },
];

const ALAMAT_PONDOK =
  'Pondok Pesantren Salafiyah Al-Falah Putra, Desa Putak, Kec. Gelumbang, Kab. Muara Enim, Sumatera Selatan';

export function TentangAppScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user, replayOnboarding } = useAuth();

  const [kodeLembaga, setKodeLembaga] = useState('AF-PA');

  useEffect(() => {
    void (async () => {
      try {
        const res = await apiRequest<{
          kode_lembaga?: string;
        }>('/app-info', { skipAuth: true });
        if (res.kode_lembaga) {
          setKodeLembaga(res.kode_lembaga);
        }
      } catch {
        // Tetap tampilkan identitas bawaan bila offline
      }
    })();
  }, []);

  const handleCopyAddress = async () => {
    await Clipboard.setStringAsync(ALAMAT_PONDOK);
    Alert.alert('Berhasil Disalin', 'Alamat pondok pesantren telah disalin ke papan klip.');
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
          <Text style={styles.appbarTitle}>Tentang SAP</Text>
          <Text style={styles.appbarSub}>Informasi aplikasi dan layanan</Text>
        </View>
      </View>

      <ScrollView
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
      >
        {/* Executive Brand Hero Card */}
        <LinearGradient
          colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={styles.brandCard}
        >
          <View style={styles.decorCircle1} />
          <View style={styles.decorCircle2} />

          <View style={styles.logoRing}>
            <Image
              source={require('../../assets/logo-pesantren.png')}
              style={styles.logoImg}
              resizeMode="contain"
            />
          </View>

          <Text style={styles.brandTitle}>SAP</Text>
          <Text style={styles.brandSub}>Sekretariat Al-Falah Putra</Text>

          <View style={styles.versionPill}>
            <Text style={styles.versionText}>v{getInstalledAppVersion()}</Text>
            {getReleaseStage() ? (
              <View style={styles.betaBadge}>
                <Text style={styles.betaBadgeText}>{getReleaseStage()}</Text>
              </View>
            ) : null}
          </View>

          <View style={styles.trustRow}>
            <View style={styles.trustItem}>
              <Sparkles size={12} color={COLORS.emas400} />
              <Text style={styles.trustText}>Tertib Tata Usaha</Text>
            </View>
            <View style={styles.trustDot} />
            <View style={styles.trustItem}>
              <ShieldCheck size={12} color={COLORS.emas400} />
              <Text style={styles.trustText}>Terverifikasi QR</Text>
            </View>
            <View style={styles.trustDot} />
            <View style={styles.trustItem}>
              <Building2 size={12} color={COLORS.emas400} />
              <Text style={styles.trustText}>Kode: {kodeLembaga}</Text>
            </View>
          </View>
        </LinearGradient>

        <View style={styles.card}>
          <Text style={styles.secTitle}>Pengembang Aplikasi</Text>
          <Text style={styles.developerName}>Jakastra Official</Text>
          <Text style={styles.secBody}>
            Mengembangkan SAP untuk mendukung layanan digital Sekretariat Al-Falah Putra.
          </Text>
        </View>

        <View style={styles.card}>
          <Text style={styles.secTitle}>Profil & Tujuan Sistem</Text>
          <Text style={styles.secBody}>
            SAP (Sekretariat Al-Falah Putra) merupakan aplikasi administrasi yang dirancang
            khusus untuk mendukung Sekretariat, Bendahara, Unit Kesehatan Sekolah, serta
            Kepengurusan Pondok Pesantren Salafiyah Al-Falah Putra dalam mewujudkan
            tata kelola kelembagaan yang tertib, cepat, akuntabel, dan terdokumentasi
            secara berkesinambungan.
          </Text>
        </View>

        <View style={styles.card}>
          <Text style={styles.secTitle}>Fitur & Keunggulan SAP</Text>
          <View style={styles.pillarsList}>
            {PILLARS.map((item) => {
              const PillarIcon = item.Icon;
              return (
                <View key={item.title} style={styles.pillarRow}>
                  <View
                    style={[styles.pillarIconBox, { backgroundColor: item.iconBg }]}
                  >
                    <PillarIcon size={18} color={item.iconColor} />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.pillarTitle}>{item.title}</Text>
                    <Text style={styles.pillarDesc}>{item.desc}</Text>
                  </View>
                </View>
              );
            })}
          </View>
        </View>

        {/* Identitas Resmi Lembaga */}
        <View style={styles.card}>
          <Text style={styles.secTitle}>Identitas Lembaga</Text>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>Lembaga</Text>
            <Text style={styles.infoValue}>
              Pondok Pesantren Salafiyah Al-Falah Putra
            </Text>
          </View>
          <View style={styles.infoDivider} />

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>Pengelola</Text>
            <Text style={styles.infoValue}>Sekretariat & Tata Usaha Pondok</Text>
          </View>
          <View style={styles.infoDivider} />

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>Kode Lembaga</Text>
            <Text style={styles.infoValue}>{kodeLembaga}</Text>
          </View>
          <View style={styles.infoDivider} />

          <View style={styles.addressBox}>
            <MapPin size={16} color={COLORS.hijau800} style={{ marginTop: 2 }} />
            <Text style={styles.addressText}>{ALAMAT_PONDOK}</Text>
          </View>

          <TouchableOpacity
            style={styles.copyBtn}
            onPress={() => void handleCopyAddress()}
            activeOpacity={0.8}
          >
            <Copy size={14} color={COLORS.hijau800} />
            <Text style={styles.copyBtnText}>Salin Alamat Pondok</Text>
          </TouchableOpacity>
        </View>

        {/* Tautan Pendukung */}
        <View style={styles.linksCard}>
          <TouchableOpacity
            style={styles.linkRow}
            onPress={() => navigation.navigate('KebijakanPrivasi')}
            activeOpacity={0.75}
          >
            <View style={[styles.linkIconBox, { backgroundColor: COLORS.hijau100 }]}>
              <Shield size={16} color={COLORS.hijau800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.linkTitle}>Kebijakan Privasi</Text>
              <Text style={styles.linkSub}>Tata kelola & perlindungan data pondok</Text>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>

          <View style={styles.linkDivider} />

          <TouchableOpacity
            style={styles.linkRow}
            onPress={() => void replayOnboarding()}
            activeOpacity={0.75}
          >
            <View style={[styles.linkIconBox, { backgroundColor: COLORS.emas100 }]}>
              <BookOpen size={16} color={COLORS.emas800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.linkTitle}>Putar Ulang Panduan Aplikasi</Text>
              <Text style={styles.linkSub}>Tampilkan kembali pengenalan awal aplikasi</Text>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>

          <View style={styles.linkDivider} />

          <TouchableOpacity
            style={styles.linkRow}
            onPress={openBantuan}
            activeOpacity={0.75}
          >
            <View style={[styles.linkIconBox, { backgroundColor: '#e0f2fe' }]}>
              <MessageCircle size={16} color="#0369a1" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.linkTitle}>Hubungi Sekretariat (Butuh Bantuan)</Text>
              <Text style={styles.linkSub}>Sampaikan pertanyaan atau kendala penggunaan</Text>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>
        </View>

        <Text style={styles.copyright}>
          © {new Date().getFullYear()} Pondok Pesantren Salafiyah Al-Falah Putra.{'\n'}
          Seluruh Hak Dilindungi • Administrasi Resmi Internal Pondok.
        </Text>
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
  content: { padding: SPACING.md, gap: 14, paddingBottom: 42 },
  brandCard: {
    borderRadius: RADIUS.xl,
    paddingVertical: SPACING.xl,
    paddingHorizontal: SPACING.md,
    alignItems: 'center',
    gap: 6,
    overflow: 'hidden',
    position: 'relative',
  },
  decorCircle1: {
    position: 'absolute',
    width: 170,
    height: 170,
    borderRadius: 85,
    backgroundColor: 'rgba(255,255,255,0.06)',
    top: -60,
    right: -50,
  },
  decorCircle2: {
    position: 'absolute',
    width: 130,
    height: 130,
    borderRadius: 65,
    backgroundColor: 'rgba(242,193,78,0.08)',
    bottom: -45,
    left: -40,
  },
  logoRing: {
    width: 88,
    height: 88,
    borderRadius: 44,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 2,
    borderColor: COLORS.emas400,
    padding: 10,
    marginBottom: 4,
  },
  logoImg: { width: '100%', height: '100%' },
  brandTitle: {
    fontSize: 17,
    fontWeight: '800',
    color: COLORS.putih,
    textAlign: 'center',
  },
  brandSub: {
    fontSize: 11.5,
    color: COLORS.hijau100,
    textAlign: 'center',
  },
  versionPill: {
    marginTop: 8,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: 'rgba(255, 255, 255, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.5)',
    paddingLeft: 13,
    paddingRight: 5,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  versionText: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.putih,
    letterSpacing: 0.4,
  },
  betaBadge: {
    backgroundColor: COLORS.emas400,
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  betaBadgeText: {
    fontSize: 10,
    fontWeight: '900',
    color: COLORS.hijau900,
    letterSpacing: 1.1,
  },
  trustRow: {
    marginTop: 10,
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    justifyContent: 'center',
    gap: 8,
  },
  trustItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  trustText: {
    fontSize: 11,
    fontWeight: '700',
    color: 'rgba(255,255,255,0.88)',
  },
  trustDot: {
    width: 3,
    height: 3,
    borderRadius: 1.5,
    backgroundColor: 'rgba(255,255,255,0.45)',
  },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 10,
  },
  secTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.hijau800 },
  secBody: { fontSize: 12.5, color: COLORS.tinta, lineHeight: 21 },
  developerName: { fontSize: 15, fontWeight: '800', color: COLORS.tinta },
  pillarsList: {
    gap: 12,
    marginTop: 2,
  },
  pillarRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
  },
  pillarIconBox: {
    width: 36,
    height: 36,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 2,
  },
  pillarTitle: {
    fontSize: 12.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  pillarDesc: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    lineHeight: 18,
    marginTop: 2,
  },
  infoRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    gap: 12,
  },
  infoLabel: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    fontWeight: '600',
  },
  infoValue: {
    flex: 1,
    fontSize: 12,
    color: COLORS.tinta,
    fontWeight: '700',
    textAlign: 'right',
  },
  infoDivider: {
    height: 1,
    backgroundColor: COLORS.hijau50,
  },
  addressBox: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 8,
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    padding: 10,
  },
  addressText: {
    flex: 1,
    fontSize: 11.5,
    color: COLORS.tinta,
    lineHeight: 18,
  },
  copyBtn: {
    height: 38,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.hijau300,
    backgroundColor: COLORS.hijau50,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  copyBtnText: {
    fontSize: 11.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  linksCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    overflow: 'hidden',
  },
  linkRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: SPACING.md,
    paddingVertical: 13,
  },
  linkIconBox: {
    width: 34,
    height: 34,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  linkTitle: {
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  linkSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  linkDivider: {
    height: 1,
    backgroundColor: COLORS.hijau50,
    marginHorizontal: SPACING.md,
  },
  copyright: {
    textAlign: 'center',
    fontSize: 11,
    color: COLORS.tintaLembut,
    lineHeight: 18,
    marginTop: 4,
  },
});
