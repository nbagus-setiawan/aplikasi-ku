import AsyncStorage from '@react-native-async-storage/async-storage';
import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Platform,
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import {
  AnimatedNumber,
  formatRupiah,
  useChartRevealProgress,
} from '../components/AnimatedNumber';
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Rect, Text as SvgText } from 'react-native-svg';
import {
  Archive,
  ArrowDownLeft,
  ArrowUpRight,
  Bell,
  Calendar,
  CheckSquare,
  ChevronRight,
  ClipboardList,
  Clock,
  Eye,
  EyeOff,
  FilePlus2,
  LayoutGrid,
  Mail,
  MapPin,
  Megaphone,
  MessageCircle,
  PenTool,
  Send,
  User,
  UserCheck,
  Users,
  Wallet,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { AktivitasItem, DashboardData } from '../types/api';

const HIDE_SALDO_KEY = '@sap_hide_saldo';

const HARI_ID = [
  'Minggu',
  'Senin',
  'Selasa',
  'Rabu',
  'Kamis',
  'Jumat',
  'Sabtu',
];

const BULAN_ID = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
];

function formatTanggalSekarang(): string {
  const d = new Date();
  const hari = HARI_ID[d.getDay()];
  const tgl = String(d.getDate()).padStart(2, '0');
  const bln = BULAN_ID[d.getMonth()];
  return `${hari}, ${tgl} ${bln} ${d.getFullYear()}`;
}

function getSalamWaktu(): string {
  const jam = new Date().getHours();
  if (jam >= 4 && jam < 11) return 'Selamat Pagi';
  if (jam >= 11 && jam < 15) return 'Selamat Siang';
  if (jam >= 15 && jam < 18) return 'Selamat Sore';
  return 'Selamat Malam';
}

type AktivitasFilter = 'semua' | 'laporan' | 'surat' | 'lainnya';

export function DashboardScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user, unreadBantuan, unreadNotifikasi } = useAuth();
  const [data, setData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [hideSaldo, setHideSaldo] = useState(false);
  const [aktivitasFilter, setAktivitasFilter] = useState<AktivitasFilter>('semua');

  useEffect(() => {
    void (async () => {
      try {
        const stored = await AsyncStorage.getItem(HIDE_SALDO_KEY);
        if (stored === '1') {
          setHideSaldo(true);
        }
      } catch {
        // Abaikan jika penyimpanan lokal belum siap
      }
    })();
  }, []);

  const toggleHideSaldo = async () => {
    const next = !hideSaldo;
    setHideSaldo(next);
    try {
      await AsyncStorage.setItem(HIDE_SALDO_KEY, next ? '1' : '0');
    } catch {
      // Abaikan error storage
    }
  };

  const loadDashboard = useCallback(async (isRefresh = false) => {
    if (isRefresh) {
      setRefreshing(true);
    } else {
      setLoading(true);
    }
    try {
      const res = await apiRequest<DashboardData>('/dashboard');
      setData(res);
    } catch (err: any) {
      Alert.alert(
        'Gagal Memuat',
        err?.message || 'Tidak dapat memuat ringkasan Home.'
      );
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void loadDashboard(false);
    }, [loadDashboard])
  );

  useEffect(() => {
    void loadDashboard(false);
  }, [loadDashboard]);

  const unreadCount = Math.max(
    data?.badges.notifikasi_belum_dibaca ?? 0,
    unreadNotifikasi
  );
  const agendasBesok = data?.agendas_besok ?? [];
  const agendasTerdekat = data?.agendas_terdekat ?? [];
  const trenPersuratan = data?.tren_persuratan ?? [];
  const trenKorlap = data?.tren_presensi_korlap ?? [];
  const aktivitasAll = data?.aktivitas_terbaru ?? [];

  const filteredAktivitas = useMemo(() => {
    if (aktivitasFilter === 'semua') return aktivitasAll.slice(0, 5);
    if (aktivitasFilter === 'laporan') {
      return aktivitasAll
        .filter((i) => i.tipe === 'laporan_bulanan' || i.tipe === 'bantuan')
        .slice(0, 5);
    }
    if (aktivitasFilter === 'surat') {
      return aktivitasAll
        .filter(
          (i) =>
            i.tipe === 'surat_masuk' ||
            i.tipe === 'surat_keluar' ||
            i.tipe === 'surat_uks'
        )
        .slice(0, 5);
    }
    return aktivitasAll
      .filter(
        (i) =>
          i.tipe === 'kas' ||
          i.tipe === 'agenda' ||
          i.tipe === 'arsip' ||
          i.tipe === 'pengumuman'
      )
      .slice(0, 5);
  }, [aktivitasAll, aktivitasFilter]);

  const maxTrenVal = useMemo(() => {
    let m = 1;
    for (const item of trenPersuratan) {
      if (item.surat_masuk > m) m = item.surat_masuk;
      if (item.surat_keluar > m) m = item.surat_keluar;
    }
    return m;
  }, [trenPersuratan]);

  const maxKorlapVal = useMemo(() => {
    let m = 1;
    for (const item of trenKorlap) {
      const total = item.hadir + item.izin_sakit + item.alfa;
      if (total > m) m = total;
    }
    return m;
  }, [trenKorlap]);

  const chartProgress = useChartRevealProgress(
    `${trenPersuratan.length}-${maxTrenVal}-${trenKorlap.length}-${maxKorlapVal}`,
    950
  );

  const firstName = useMemo(() => {
    return user?.name?.trim() || 'Sekretaris';
  }, [user?.name]);

  const isAdminSuper = user?.role === 'admin_super';
  const isKetuaUmum = user?.role === 'ketua_umum';
  const isKetua1 = user?.role === 'ketua_1';
  const isKetua2 = user?.role === 'ketua_2';
  const isKetua3 = user?.role === 'ketua_3';
  const isPetugasUks = user?.role === 'petugas_uks';
  const isKetuaBidang = isKetua1 || isKetua2 || isKetua3;
  const canReadBendahara =
    isAdminSuper ||
    user?.role === 'bendahara' ||
    Boolean(user?.permissions?.bendahara_read);
  const topPad = Math.max(insets.top + 12, 46);

  const openAktivitasItem = (item: AktivitasItem) => {
    switch (item.tipe) {
      case 'laporan_bulanan':
        navigation.navigate('LaporanBulanan');
        break;
      case 'bantuan':
        navigation.navigate(isAdminSuper ? 'BantuanAdminThreads' : 'BantuanChat');
        break;
      case 'surat_masuk':
        navigation.navigate('SuratMasukDetail', { id: item.target_id });
        break;
      case 'surat_keluar':
        navigation.navigate('SuratKeluarDetail', { id: item.target_id });
        break;
      case 'kas':
        navigation.navigate('BendaharaList');
        break;
      case 'surat_uks':
        navigation.navigate('SuratUks');
        break;
      case 'agenda':
        navigation.navigate('AgendaDetail', { id: item.target_id });
        break;
      case 'arsip':
        navigation.navigate('ArsipDetail', { id: item.target_id });
        break;
      case 'pengumuman':
        navigation.navigate('PengumumanList');
        break;
      default:
        navigation.navigate('Notifikasi');
    }
  };

  const renderAktivitasMeta = (item: AktivitasItem) => {
    switch (item.tipe) {
      case 'laporan_bulanan':
        return {
          bg: '#e6f0e8',
          icon: <ClipboardList size={16} color={COLORS.hijau800} />,
        };
      case 'bantuan':
        return {
          bg: '#fdf1cc',
          icon: <MessageCircle size={16} color={COLORS.emas800} />,
        };
      case 'surat_masuk':
        return {
          bg: '#e3effa',
          icon: <ArrowDownLeft size={16} color="#1d4ed8" />,
        };
      case 'surat_keluar':
        return {
          bg: '#e6f0e8',
          icon: <ArrowUpRight size={16} color={COLORS.hijau800} />,
        };
      case 'kas':
        return {
          bg: '#ecfdf5',
          icon: <Wallet size={16} color="#047857" />,
        };
      case 'surat_uks':
        return {
          bg: '#fff7ed',
          icon: <FilePlus2 size={16} color="#c2410c" />,
        };
      case 'agenda':
        return {
          bg: '#ede9fe',
          icon: <Calendar size={16} color="#6d28d9" />,
        };
      case 'arsip':
        return {
          bg: '#f1f5f9',
          icon: <Archive size={16} color="#334155" />,
        };
      case 'pengumuman':
        return {
          bg: '#fef3c7',
          icon: <Megaphone size={16} color="#b45309" />,
        };
      default:
        return {
          bg: COLORS.hijau100,
          icon: <Bell size={16} color={COLORS.hijau800} />,
        };
    }
  };

  return (
    <View style={styles.container}>
      {loading && !data ? (
        <>
          <LinearGradient
            colors={['#175e34', COLORS.hijau900]}
            style={[styles.headerCompact, { paddingTop: topPad }]}
          >
            <View style={styles.headerRow}>
              <View style={styles.brandRow}>
                <View style={styles.miniLogoGlass}>
                  <Image
                    source={require('../../assets/logo-pesantren.png')}
                    style={styles.miniLogoImg}
                    resizeMode="contain"
                  />
                </View>
                <View>
                  <Text style={styles.brandSub}>Pondok Pesantren</Text>
                  <Text style={styles.brandTitle}>AL-FALAH PUTRA</Text>
                </View>
              </View>
            </View>
          </LinearGradient>
          <View style={styles.centerLoad}>
            <ActivityIndicator size="large" color={COLORS.hijau800} />
            <Text style={styles.loadingText}>Memuat ringkasan Home...</Text>
          </View>
        </>
      ) : (
        <ScrollView
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.scrollContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadDashboard(true)}
              colors={[COLORS.hijau800]}
              tintColor={COLORS.hijau800}
            />
          }
        >
          {/* Header Emerald Berlengkungan */}
          <LinearGradient
            colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={[styles.heroHeader, { paddingTop: topPad }]}
          >
            <View style={styles.headerDecorCircle1} />
            <View style={styles.headerDecorCircle2} />
            <View style={styles.headerDecorRing} />

            <View style={styles.headerRow}>
              <View style={styles.brandRow}>
                <View style={styles.miniLogoGlass}>
                  <Image
                    source={require('../../assets/logo-pesantren.png')}
                    style={styles.miniLogoImg}
                    resizeMode="contain"
                  />
                </View>
                <View>
                  <Text style={styles.brandSub}>Pondok Pesantren</Text>
                  <Text style={styles.brandTitle}>AL-FALAH PUTRA</Text>
                </View>
              </View>

              <View style={styles.headerActions}>
                <TouchableOpacity
                  style={styles.headerIconBtn}
                  onPress={() => navigation.navigate('BantuanAdminThreads')}
                  activeOpacity={0.8}
                >
                  <MessageCircle size={18} color={COLORS.putih} strokeWidth={2} />
                  {unreadBantuan > 0 ? (
                    <View style={styles.bellBadge}>
                      <Text style={styles.bellBadgeText}>
                        {unreadBantuan > 99 ? '99+' : unreadBantuan}
                      </Text>
                    </View>
                  ) : null}
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.headerIconBtn}
                  onPress={() => navigation.navigate('Notifikasi')}
                  activeOpacity={0.8}
                >
                  <Bell size={18} color={COLORS.putih} strokeWidth={2} />
                  {unreadCount > 0 ? (
                    <View style={styles.bellBadge}>
                      <Text style={styles.bellBadgeText}>
                        {unreadCount > 99 ? '99+' : unreadCount}
                      </Text>
                    </View>
                  ) : null}
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.avatarHeaderBtn}
                  onPress={() => navigation.navigate('Profil')}
                  activeOpacity={0.85}
                >
                  {user?.foto_url ? (
                    <Image
                      source={{ uri: user.foto_url }}
                      style={styles.avatarHeaderImg}
                    />
                  ) : (
                    <User size={18} color={COLORS.emas400} strokeWidth={2.2} />
                  )}
                </TouchableOpacity>
              </View>
            </View>

            <View style={styles.greetingBlock}>
              <Text style={styles.greetingDate}>
                {getSalamWaktu()} • {formatTanggalSekarang()}
              </Text>
              <Text style={styles.greetingText} numberOfLines={2}>
                Assalamu'alaikum, {firstName}
              </Text>
            </View>
          </LinearGradient>

          <View style={styles.bodyPad}>
            {/* Floating Hero Card & Micro Stats */}
            <View style={styles.financeHeroCard}>
              {canReadBendahara ? (
                <View style={styles.financeTop}>
                  <View style={{ flex: 1 }}>
                    <View style={styles.saldoLabelRow}>
                      <Text style={styles.financeLabel}>Saldo Kas Bendahara</Text>
                      <TouchableOpacity
                        style={styles.eyeToggleBtn}
                        onPress={() => void toggleHideSaldo()}
                        activeOpacity={0.7}
                        accessibilityLabel={
                          hideSaldo ? 'Tampilkan saldo kas' : 'Sembunyikan saldo kas'
                        }
                      >
                        {hideSaldo ? (
                          <EyeOff size={15} color={COLORS.tintaLembut} strokeWidth={2.1} />
                        ) : (
                          <Eye size={15} color={COLORS.hijau800} strokeWidth={2.1} />
                        )}
                      </TouchableOpacity>
                    </View>
                    {hideSaldo ? (
                      <Text style={styles.financeValue} numberOfLines={1}>
                        Rp ••••••••
                      </Text>
                    ) : (
                      <AnimatedNumber
                        value={data?.ringkasan.saldo_kas ?? 0}
                        duration={950}
                        format={formatRupiah}
                        style={styles.financeValue}
                        numberOfLines={1}
                        adjustsFontSizeToFit
                      />
                    )}
                  </View>
                </View>
              ) : (
                <View style={styles.financeTop}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.financeLabel}>
                      {isPetugasUks
                        ? 'Unit Kesehatan Santri'
                        : isKetua3
                          ? 'Koordinator Bidang III'
                          : isKetua2
                            ? 'Koordinator Bidang II'
                            : 'Koordinator Bidang I'}
                    </Text>
                    <Text
                      style={[styles.financeValue, { fontSize: 16, marginTop: 2 }]}
                      numberOfLines={1}
                    >
                      {isPetugasUks
                        ? 'Petugas UKS'
                        : isKetua3
                          ? 'Ketua 3'
                          : isKetua2
                            ? 'Ketua 2'
                            : isKetua1
                              ? 'Ketua 1'
                              : user?.role_label || 'Ringkasan'}
                    </Text>
                  </View>
                  <View style={styles.pillGreen}>
                    <Text style={styles.pillGreenText}>Aktif</Text>
                  </View>
                </View>
              )}

              {isAdminSuper || isKetuaUmum ? (
                <View style={styles.microStatsRow}>
                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() => navigation.navigate('SuratMasukList')}
                  >
                    <AnimatedNumber
                      value={data?.ringkasan.surat_masuk_belum_disposisi ?? 0}
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>Disposisi</Text>
                  </TouchableOpacity>

                  <View style={styles.microDivider} />

                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() => navigation.navigate('Agenda')}
                  >
                    <AnimatedNumber
                      value={data?.ringkasan.agenda_mendatang ?? 0}
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>Agenda</Text>
                  </TouchableOpacity>

                  <View style={styles.microDivider} />

                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() => navigation.navigate('SuratUks')}
                  >
                    <AnimatedNumber
                      value={data?.badges.surat_uks_aktif ?? 0}
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>UKS Aktif</Text>
                  </TouchableOpacity>

                  <View style={styles.microDivider} />

                  {isAdminSuper ? (
                    <TouchableOpacity
                      style={styles.microStat}
                      onPress={() => navigation.navigate('ArsipList')}
                    >
                      <AnimatedNumber
                        value={data?.ringkasan.total_arsip ?? 0}
                        duration={750}
                        style={styles.microStatNum}
                      />
                      <Text style={styles.microStatLabel}>Arsip</Text>
                    </TouchableOpacity>
                  ) : (
                    <TouchableOpacity
                      style={styles.microStat}
                      onPress={() => navigation.navigate('LaporanBulanan')}
                    >
                      <AnimatedNumber
                        value={
                          data?.aktivitas_terbaru?.filter((a) => a.tipe === 'laporan_bulanan')
                            .length ?? 0
                        }
                        duration={750}
                        style={styles.microStatNum}
                      />
                      <Text style={styles.microStatLabel}>Laporan Bln</Text>
                    </TouchableOpacity>
                  )}
                </View>
              ) : (isKetuaBidang || isPetugasUks) ? (
                <View style={styles.microStatsRow}>
                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() => navigation.navigate('SantriList')}
                  >
                    <AnimatedNumber
                      value={data?.ringkasan.santri_aktif ?? 0}
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>Santri Aktif</Text>
                  </TouchableOpacity>

                  <View style={styles.microDivider} />

                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() =>
                      navigation.navigate(isPetugasUks ? 'SuratUks' : 'Agenda')
                    }
                  >
                    <AnimatedNumber
                      value={
                        isPetugasUks
                          ? ((data?.ringkasan as any)?.surat_uks_aktif ?? 0)
                          : (data?.ringkasan.agenda_mendatang ?? 0)
                      }
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>
                      {isPetugasUks ? 'Surat UKS' : 'Agenda'}
                    </Text>
                  </TouchableOpacity>

                  <View style={styles.microDivider} />

                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() => navigation.navigate('LaporanBulanan')}
                  >
                    <AnimatedNumber
                      value={data?.ringkasan.laporan_bulanan_saya ?? 0}
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>Laporan Bln</Text>
                  </TouchableOpacity>
                </View>
              ) : (
                <View style={styles.microStatsRow}>
                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() => navigation.navigate('Agenda')}
                  >
                    <AnimatedNumber
                      value={data?.ringkasan.agenda_mendatang ?? 0}
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>Agenda</Text>
                  </TouchableOpacity>

                  <View style={styles.microDivider} />

                  <TouchableOpacity
                    style={styles.microStat}
                    onPress={() => navigation.navigate('LaporanBulanan')}
                  >
                    <AnimatedNumber
                      value={
                        data?.aktivitas_terbaru?.filter((a) => a.tipe === 'laporan_bulanan').length ?? 0
                      }
                      duration={750}
                      style={styles.microStatNum}
                    />
                    <Text style={styles.microStatLabel}>Laporan Bln</Text>
                  </TouchableOpacity>
                </View>
              )}
            </View>

            {/* Aksi Cepat Minimalis (3 Pill Seimbang) */}
            {isAdminSuper ? (
              <View style={styles.quickBar}>
                <TouchableOpacity
                  style={styles.quickActionPrimary}
                  onPress={() => navigation.navigate('SuratKeluarForm')}
                  activeOpacity={0.85}
                >
                  <PenTool size={14} color={COLORS.putih} />
                  <Text style={styles.quickActionPrimaryText} numberOfLines={1}>
                    Buat Surat
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionSecondary}
                  onPress={() => navigation.navigate('AbsensiKorlap')}
                  activeOpacity={0.85}
                >
                  <CheckSquare size={14} color={COLORS.hijau800} />
                  <Text style={styles.quickActionSecondaryText} numberOfLines={1}>
                    Presensi
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionGold}
                  onPress={() => navigation.navigate('KelolaPengguna')}
                  activeOpacity={0.85}
                >
                  <Users size={14} color={COLORS.emas800} />
                  <Text style={styles.quickActionGoldText} numberOfLines={1}>
                    Pengguna
                  </Text>
                </TouchableOpacity>
              </View>
            ) : isKetuaUmum ? (
              <View style={styles.quickBar}>
                <TouchableOpacity
                  style={styles.quickActionPrimary}
                  onPress={() => navigation.navigate('Persuratan')}
                  activeOpacity={0.85}
                >
                  <Mail size={14} color={COLORS.putih} />
                  <Text style={styles.quickActionPrimaryText} numberOfLines={1}>
                    Persuratan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionSecondary}
                  onPress={() => navigation.navigate('LaporanKeuangan')}
                  activeOpacity={0.85}
                >
                  <Wallet size={14} color={COLORS.hijau800} />
                  <Text style={styles.quickActionSecondaryText} numberOfLines={1}>
                    Keuangan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionGold}
                  onPress={() => navigation.navigate('LaporanBulanan')}
                  activeOpacity={0.85}
                >
                  <ClipboardList size={14} color={COLORS.emas800} />
                  <Text style={styles.quickActionGoldText} numberOfLines={1}>
                    Laporan Bln
                  </Text>
                </TouchableOpacity>
              </View>
            ) : (isKetuaBidang || isPetugasUks) ? null : isKetuaUmum ? (
              <View style={styles.quickBar}>
                <TouchableOpacity
                  style={styles.quickActionPrimary}
                  onPress={() => navigation.navigate('LaporanBulanan')}
                  activeOpacity={0.85}
                >
                  <ClipboardList size={14} color={COLORS.putih} />
                  <Text style={styles.quickActionPrimaryText} numberOfLines={1}>
                    Tinjau Laporan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionSecondary}
                  onPress={() => navigation.navigate('UksKeuangan')}
                  activeOpacity={0.85}
                >
                  <Wallet size={14} color={COLORS.hijau800} />
                  <Text style={styles.quickActionSecondaryText} numberOfLines={1}>
                    Keuangan UKS
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionGold}
                  onPress={() => navigation.navigate('Agenda')}
                  activeOpacity={0.85}
                >
                  <Calendar size={14} color={COLORS.emas800} />
                  <Text style={styles.quickActionGoldText} numberOfLines={1}>
                    Agenda
                  </Text>
                </TouchableOpacity>
              </View>
            ) : (
              <View style={styles.quickBar}>
                <TouchableOpacity
                  style={styles.quickActionPrimary}
                  onPress={() => navigation.navigate('BendaharaForm', {})}
                  activeOpacity={0.85}
                >
                  <FilePlus2 size={14} color={COLORS.putih} />
                  <Text style={styles.quickActionPrimaryText} numberOfLines={1}>
                    Catat Kas
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionSecondary}
                  onPress={() => navigation.navigate('UksKeuangan')}
                  activeOpacity={0.85}
                >
                  <Wallet size={14} color={COLORS.hijau800} />
                  <Text style={styles.quickActionSecondaryText} numberOfLines={1}>
                    Keuangan UKS
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.quickActionGold}
                  onPress={() => navigation.navigate('LaporanBulanan')}
                  activeOpacity={0.85}
                >
                  <ClipboardList size={14} color={COLORS.emas800} />
                  <Text style={styles.quickActionGoldText} numberOfLines={1}>
                    Laporan Bln
                  </Text>
                </TouchableOpacity>
              </View>
            )}

            {/* Menu Cepat Minimalis */}
            <View style={styles.secHeader}>
              <Text style={styles.secTitle}>Menu Cepat</Text>
              {(isKetuaBidang || isPetugasUks) ? (
                <TouchableOpacity onPress={() => navigation.navigate('SemuaMenu')}>
                  <Text style={styles.secLink}>Semua Menu &gt;</Text>
                </TouchableOpacity>
              ) : null}
            </View>

            {isAdminSuper ? (
              <View style={styles.menuGrid4}>
                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('Persuratan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e3effa' }]}>
                    <Mail size={16} color="#1d4ed8" strokeWidth={2} />
                  </View>
                  {(data?.badges.surat_masuk_baru ?? 0) +
                    (data?.badges.surat_uks_aktif ?? 0) >
                  0 ? (
                    <View style={styles.tileBadge}>
                      <Text style={styles.tileBadgeText}>
                        {(data?.badges.surat_masuk_baru ?? 0) +
                          (data?.badges.surat_uks_aktif ?? 0)}
                      </Text>
                    </View>
                  ) : null}
                  <Text style={styles.menuText} numberOfLines={1}>
                    Persuratan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('LaporanBulanan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e6f0e8' }]}>
                    <ClipboardList size={16} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Laporan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('ArsipList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#ede9fe' }]}>
                    <Archive size={16} color="#6d28d9" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Arsip
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={[styles.menuTile4, styles.menuTileHighlight]}
                  onPress={() => navigation.navigate('SemuaMenu')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, styles.menuIconHighlight]}>
                    <LayoutGrid size={16} color={COLORS.emas800} strokeWidth={2.1} />
                  </View>
                  <Text
                    style={[styles.menuText, styles.menuTextHighlight]}
                    numberOfLines={1}
                  >
                    Semua Menu
                  </Text>
                </TouchableOpacity>
              </View>
            ) : isKetuaUmum ? (
              <View style={styles.menuGrid4}>
                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('Persuratan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e3effa' }]}>
                    <Mail size={16} color="#1d4ed8" strokeWidth={2} />
                  </View>
                  {(data?.badges.surat_masuk_baru ?? 0) +
                    (data?.badges.surat_uks_aktif ?? 0) >
                  0 ? (
                    <View style={styles.tileBadge}>
                      <Text style={styles.tileBadgeText}>
                        {(data?.badges.surat_masuk_baru ?? 0) +
                          (data?.badges.surat_uks_aktif ?? 0)}
                      </Text>
                    </View>
                  ) : null}
                  <Text style={styles.menuText} numberOfLines={1}>
                    Persuratan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('BendaharaList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e6f0e8' }]}>
                    <Wallet size={16} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Buku Kas
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('LaporanBulanan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#ede9fe' }]}>
                    <ClipboardList size={16} color="#6d28d9" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Laporan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={[styles.menuTile4, styles.menuTileHighlight]}
                  onPress={() => navigation.navigate('SemuaMenu')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, styles.menuIconHighlight]}>
                    <LayoutGrid size={16} color={COLORS.emas800} strokeWidth={2.1} />
                  </View>
                  <Text
                    style={[styles.menuText, styles.menuTextHighlight]}
                    numberOfLines={1}
                  >
                    Semua Menu
                  </Text>
                </TouchableOpacity>
              </View>
            ) : isPetugasUks ? (
              <View style={styles.menuGrid4}>
                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('UksKeuangan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e6f0e8' }]}>
                    <Wallet size={16} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Keuangan UKS
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('SuratUks')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#ede9fe' }]}>
                    <FilePlus2 size={16} color="#6d28d9" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Surat UKS
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('SantriList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e3effa' }]}>
                    <Users size={16} color="#1d4ed8" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Data Santri
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('LaporanBulanan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: COLORS.emas100 }]}>
                    <ClipboardList size={16} color={COLORS.emas800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Laporan UKS
                  </Text>
                </TouchableOpacity>
              </View>
            ) : (isKetuaBidang || isPetugasUks) ? (
              <View style={styles.menuGrid4}>
                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('AbsensiSholatAdmin')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e6f0e8' }]}>
                    <CheckSquare size={16} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Presensi
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('Agenda')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#ede9fe' }]}>
                    <Calendar size={16} color="#6d28d9" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Agenda
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('SantriList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e3effa' }]}>
                    <Users size={16} color="#1d4ed8" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Data Santri
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('ArsipList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: COLORS.emas100 }]}>
                    <Archive size={16} color={COLORS.emas800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Arsip Foto
                  </Text>
                </TouchableOpacity>
              </View>
            ) : isKetuaUmum ? (
              <View style={styles.menuGrid4}>
                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('BendaharaList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e6f0e8' }]}>
                    <Wallet size={16} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Buku Kas
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('Persuratan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#ede9fe' }]}>
                    <Mail size={16} color="#6d28d9" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Persuratan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('SantriList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e3effa' }]}>
                    <Users size={16} color="#1d4ed8" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Data Santri
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={[styles.menuTile4, styles.menuTileHighlight]}
                  onPress={() => navigation.navigate('SemuaMenu')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, styles.menuIconHighlight]}>
                    <LayoutGrid size={16} color={COLORS.emas800} strokeWidth={2.1} />
                  </View>
                  <Text
                    style={[styles.menuText, styles.menuTextHighlight]}
                    numberOfLines={1}
                  >
                    Semua Menu
                  </Text>
                </TouchableOpacity>
              </View>
            ) : (
              <View style={styles.menuGrid4}>
                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('BendaharaList')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e6f0e8' }]}>
                    <Wallet size={16} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Buku Kas
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('LaporanKeuangan')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#e3effa' }]}>
                    <ClipboardList size={16} color="#1d4ed8" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Keuangan
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.menuTile4}
                  onPress={() => navigation.navigate('Agenda')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, { backgroundColor: '#ede9fe' }]}>
                    <Calendar size={16} color="#6d28d9" strokeWidth={2} />
                  </View>
                  <Text style={styles.menuText} numberOfLines={1}>
                    Agenda
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={[styles.menuTile4, styles.menuTileHighlight]}
                  onPress={() => navigation.navigate('SemuaMenu')}
                  activeOpacity={0.8}
                >
                  <View style={[styles.menuIcon, styles.menuIconHighlight]}>
                    <LayoutGrid size={16} color={COLORS.emas800} strokeWidth={2.1} />
                  </View>
                  <Text
                    style={[styles.menuText, styles.menuTextHighlight]}
                    numberOfLines={1}
                  >
                    Semua Menu
                  </Text>
                </TouchableOpacity>
              </View>
            )}

            {/* Pengingat Ringkas H-1 Agenda & Laporan Bulanan */}
            {agendasBesok.length > 0 ? (
              <TouchableOpacity
                style={styles.alertH1}
                onPress={() =>
                  navigation.navigate('AgendaDetail', { id: agendasBesok[0].id })
                }
                activeOpacity={0.85}
              >
                <View style={styles.alertIconBox}>
                  <Calendar size={17} color={COLORS.emas800} strokeWidth={2} />
                </View>
                <View style={styles.flexOne}>
                  <Text style={styles.alertTitle}>
                    Pengingat Agenda Besok ({agendasBesok.length})
                  </Text>
                  <Text style={styles.alertBody} numberOfLines={1}>
                    {agendasBesok.map((a) => a.judul).slice(0, 2).join(', ')}
                  </Text>
                </View>
                <ChevronRight size={17} color={COLORS.emas800} />
              </TouchableOpacity>
            ) : null}

            {/* Pesan Bantuan Masuk (jika ada belum dibaca) */}
            {unreadBantuan > 0 ? (
              <TouchableOpacity
                style={styles.bantuanBanner}
                onPress={() => navigation.navigate('BantuanAdminThreads')}
                activeOpacity={0.85}
              >
                <View style={styles.bantuanIconCircle}>
                  <MessageCircle size={16} color={COLORS.putih} />
                </View>
                <View style={styles.flexOne}>
                  <Text style={styles.bantuanTitle}>
                    {unreadBantuan} Pesan Belum Dibaca
                  </Text>
                  <Text style={styles.bantuanSub} numberOfLines={1}>
                    Ketuk untuk membalas percakapan pengguna
                  </Text>
                </View>
                <ChevronRight size={17} color={COLORS.hijau800} />
              </TouchableOpacity>
            ) : null}

            {/* Grid Statistik 2x2 Minimalis (Admin Super & Ketua Umum) */}
            {isAdminSuper || isKetuaUmum ? (
              <>
                <View style={styles.statsGrid}>
              <TouchableOpacity
                style={styles.statCard}
                onPress={() => navigation.navigate('SantriList')}
                activeOpacity={0.82}
              >
                <View style={styles.statTop}>
                  <View style={[styles.statIconBox, { backgroundColor: COLORS.hijau100 }]}>
                    <Users size={17} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <View style={styles.pillGreen}>
                    <Text style={styles.pillGreenText}>Aktif</Text>
                  </View>
                </View>
                <AnimatedNumber
                  value={data?.ringkasan.santri_aktif ?? 0}
                  duration={800}
                  style={styles.statNum}
                />
                <Text style={styles.statLabel}>Santri Aktif</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.statCard}
                onPress={() => navigation.navigate('PengurusList')}
                activeOpacity={0.82}
              >
                <View style={styles.statTop}>
                  <View style={[styles.statIconBox, { backgroundColor: COLORS.emas100 }]}>
                    <UserCheck size={17} color={COLORS.emas800} strokeWidth={2} />
                  </View>
                  <View style={styles.pillGold}>
                    <Text style={styles.pillGoldText}>Pengurus</Text>
                  </View>
                </View>
                <AnimatedNumber
                  value={data?.ringkasan.pengurus_aktif ?? 0}
                  duration={800}
                  style={styles.statNum}
                />
                <Text style={styles.statLabel}>Pengurus Aktif</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.statCard}
                onPress={() => navigation.navigate('SuratMasukList')}
                activeOpacity={0.82}
              >
                <View style={styles.statTop}>
                  <View style={[styles.statIconBox, { backgroundColor: '#e3effa' }]}>
                    <Mail size={17} color="#1d4ed8" strokeWidth={2} />
                  </View>
                  <View style={styles.pillGold}>
                    <Text style={styles.pillGoldText}>
                      {data?.ringkasan.surat_masuk_belum_disposisi ?? 0} Baru
                    </Text>
                  </View>
                </View>
                <AnimatedNumber
                  value={data?.ringkasan.surat_masuk_bulan_ini ?? 0}
                  duration={800}
                  style={styles.statNum}
                />
                <Text style={styles.statLabel}>Surat Masuk Bln Ini</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.statCard}
                onPress={() => navigation.navigate('SuratKeluarList')}
                activeOpacity={0.82}
              >
                <View style={styles.statTop}>
                  <View style={[styles.statIconBox, { backgroundColor: COLORS.hijau100 }]}>
                    <Send size={17} color={COLORS.hijau800} strokeWidth={2} />
                  </View>
                  <View style={styles.pillGreen}>
                    <Text style={styles.pillGreenText}>Tercatat</Text>
                  </View>
                </View>
                <AnimatedNumber
                  value={data?.ringkasan.surat_keluar_bulan_ini ?? 0}
                  duration={800}
                  style={styles.statNum}
                />
                <Text style={styles.statLabel}>Surat Keluar Bln Ini</Text>
              </TouchableOpacity>
            </View>

            {/* Grafik Tren Persuratan (6 Bulan) */}
            {trenPersuratan.length > 0 ? (
              <View style={styles.chartCard}>
                <View style={styles.chartHeader}>
                  <View>
                    <Text style={styles.secTitle}>Tren Persuratan</Text>
                    <Text style={styles.chartSub}>6 bulan terakhir</Text>
                  </View>
                  <View style={styles.legendRow}>
                    <View style={styles.legendItem}>
                      <View
                        style={[styles.legendDot, { backgroundColor: COLORS.hijau800 }]}
                      />
                      <Text style={styles.legendText}>Masuk</Text>
                    </View>
                    <View style={styles.legendItem}>
                      <View
                        style={[styles.legendDot, { backgroundColor: COLORS.emas400 }]}
                      />
                      <Text style={styles.legendText}>Keluar</Text>
                    </View>
                  </View>
                </View>

                <Svg width="100%" height={126} viewBox="0 0 320 126">
                  {trenPersuratan.map((item, idx) => {
                    const groupX = 16 + idx * 50;
                    const maxH = 68;
                    const barP = Math.max(
                      0,
                      Math.min(1, chartProgress * 1.32 - idx * 0.05)
                    );
                    const labelOpacity = Math.max(
                      0,
                      Math.min(1, (barP - 0.4) / 0.6)
                    );
                    const hIn = Math.max(
                      4,
                      Math.round((item.surat_masuk / maxTrenVal) * maxH)
                    );
                    const hOut = Math.max(
                      4,
                      Math.round((item.surat_keluar / maxTrenVal) * maxH)
                    );
                    const hInAnim = Math.max(2, Math.round(hIn * barP));
                    const hOutAnim = Math.max(2, Math.round(hOut * barP));
                    const baseY = 96;

                    return (
                      <React.Fragment key={item.label}>
                        <Rect
                          x={groupX}
                          y={baseY - hInAnim}
                          width={13}
                          height={hInAnim}
                          rx={4}
                          fill={COLORS.hijau800}
                        />
                        <Rect
                          x={groupX + 16}
                          y={baseY - hOutAnim}
                          width={13}
                          height={hOutAnim}
                          rx={4}
                          fill={COLORS.emas400}
                        />
                        {item.surat_masuk > 0 ? (
                          <SvgText
                            x={groupX + 6.5}
                            y={baseY - hInAnim - 4}
                            fontSize="9"
                            fontWeight="700"
                            fill={COLORS.hijau800}
                            opacity={labelOpacity}
                            textAnchor="middle"
                          >
                            {Math.round(item.surat_masuk * barP)}
                          </SvgText>
                        ) : null}
                        {item.surat_keluar > 0 ? (
                          <SvgText
                            x={groupX + 22.5}
                            y={baseY - hOutAnim - 4}
                            fontSize="9"
                            fontWeight="700"
                            fill={COLORS.emas800}
                            opacity={labelOpacity}
                            textAnchor="middle"
                          >
                            {Math.round(item.surat_keluar * barP)}
                          </SvgText>
                        ) : null}
                        <SvgText
                          x={groupX + 14.5}
                          y={114}
                          fontSize="10"
                          fontWeight="700"
                          fill={COLORS.tintaLembut}
                          textAnchor="middle"
                        >
                          {item.label}
                        </SvgText>
                      </React.Fragment>
                    );
                  })}
                </Svg>
              </View>
            ) : null}
              </>
            ) : (isKetuaBidang || isPetugasUks) ? null : (
              <View style={styles.statsGrid}>
                <TouchableOpacity
                  style={styles.statCard}
                  onPress={() => navigation.navigate('BendaharaList')}
                  activeOpacity={0.82}
                >
                  <View style={styles.statTop}>
                    <View style={[styles.statIconBox, { backgroundColor: COLORS.hijau100 }]}>
                      <ArrowDownLeft size={17} color={COLORS.hijau800} strokeWidth={2} />
                    </View>
                    <View style={styles.pillGreen}>
                      <Text style={styles.pillGreenText}>Debit</Text>
                    </View>
                  </View>
                  <AnimatedNumber
                    value={data?.ringkasan.kas_debit_bulan_ini ?? 0}
                    duration={900}
                    format={formatRupiah}
                    style={[styles.statNum, { fontSize: 15.5 }]}
                    numberOfLines={1}
                    adjustsFontSizeToFit
                  />
                  <Text style={styles.statLabel}>Debit Bln Ini</Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.statCard}
                  onPress={() => navigation.navigate('BendaharaList')}
                  activeOpacity={0.82}
                >
                  <View style={styles.statTop}>
                    <View style={[styles.statIconBox, { backgroundColor: COLORS.bahaya100 }]}>
                      <ArrowUpRight size={17} color={COLORS.bahaya} strokeWidth={2} />
                    </View>
                    <View style={styles.pillGold}>
                      <Text style={styles.pillGoldText}>Kredit</Text>
                    </View>
                  </View>
                  <AnimatedNumber
                    value={data?.ringkasan.kas_kredit_bulan_ini ?? 0}
                    duration={900}
                    format={formatRupiah}
                    style={[styles.statNum, { fontSize: 15.5 }]}
                    numberOfLines={1}
                    adjustsFontSizeToFit
                  />
                  <Text style={styles.statLabel}>Kredit Bln Ini</Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.statCard}
                  onPress={() => navigation.navigate('Agenda')}
                  activeOpacity={0.82}
                >
                  <View style={styles.statTop}>
                    <View style={[styles.statIconBox, { backgroundColor: '#ede9fe' }]}>
                      <Calendar size={17} color="#6d28d9" strokeWidth={2} />
                    </View>
                    <View style={styles.pillGold}>
                      <Text style={styles.pillGoldText}>Baca Saja</Text>
                    </View>
                  </View>
                  <AnimatedNumber
                    value={data?.ringkasan.agenda_mendatang ?? 0}
                    duration={800}
                    style={styles.statNum}
                  />
                  <Text style={styles.statLabel}>Agenda Mendatang</Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.statCard}
                  onPress={() => navigation.navigate('LaporanBulanan')}
                  activeOpacity={0.82}
                >
                  <View style={styles.statTop}>
                    <View style={[styles.statIconBox, { backgroundColor: '#e3effa' }]}>
                      <ClipboardList size={17} color="#1d4ed8" strokeWidth={2} />
                    </View>
                    <View style={styles.pillGreen}>
                      <Text style={styles.pillGreenText}>Wajib</Text>
                    </View>
                  </View>
                  <AnimatedNumber
                    value={data?.ringkasan.laporan_bulanan_saya ?? 0}
                    duration={800}
                    style={styles.statNum}
                  />
                  <Text style={styles.statLabel}>Laporan Bulanan</Text>
                </TouchableOpacity>
              </View>
            )}

            {/* Grafik Tren Presensi Korlap Sholat (7 Hari) */}
            {(isAdminSuper || isKetuaBidang) && trenKorlap.length > 0 ? (
              <TouchableOpacity
                style={styles.chartCard}
                onPress={() => navigation.navigate('AbsensiSholatAdmin')}
                activeOpacity={0.9}
              >
                <View style={styles.chartHeader}>
                  <View>
                    <Text style={styles.secTitle}>Tren Presensi Korlap</Text>
                    <Text style={styles.chartSub}>7 hari terakhir</Text>
                  </View>
                  <View style={styles.legendRow}>
                    <View style={styles.legendItem}>
                      <View
                        style={[styles.legendDot, { backgroundColor: COLORS.hijau800 }]}
                      />
                      <Text style={styles.legendText}>Hadir</Text>
                    </View>
                    <View style={styles.legendItem}>
                      <View
                        style={[styles.legendDot, { backgroundColor: COLORS.emas400 }]}
                      />
                      <Text style={styles.legendText}>Izin/Skt</Text>
                    </View>
                    <View style={styles.legendItem}>
                      <View
                        style={[styles.legendDot, { backgroundColor: '#dc2626' }]}
                      />
                      <Text style={styles.legendText}>Alfa</Text>
                    </View>
                  </View>
                </View>

                <Svg width="100%" height={126} viewBox="0 0 320 126">
                  {trenKorlap.map((item, idx) => {
                    const colW = 320 / 7;
                    const xCenter = colW * idx + colW / 2;
                    const maxH = 68;
                    const baseY = 94;
                    const barP = Math.max(
                      0,
                      Math.min(1, chartProgress * 1.32 - idx * 0.045)
                    );
                    const labelOpacity = Math.max(
                      0,
                      Math.min(1, (barP - 0.4) / 0.6)
                    );

                    const total = item.hadir + item.izin_sakit + item.alfa;
                    const hHadir =
                      item.hadir > 0
                        ? Math.max(4, Math.round((item.hadir / maxKorlapVal) * maxH))
                        : 0;
                    const hIzin =
                      item.izin_sakit > 0
                        ? Math.max(4, Math.round((item.izin_sakit / maxKorlapVal) * maxH))
                        : 0;
                    const hAlfa =
                      item.alfa > 0
                        ? Math.max(4, Math.round((item.alfa / maxKorlapVal) * maxH))
                        : 0;

                    const hAlfaAnim =
                      item.alfa > 0 ? Math.max(2, Math.round(hAlfa * barP)) : 0;
                    const hIzinAnim =
                      item.izin_sakit > 0 ? Math.max(2, Math.round(hIzin * barP)) : 0;
                    const hHadirAnim =
                      item.hadir > 0 ? Math.max(2, Math.round(hHadir * barP)) : 0;

                    const yAlfa = baseY - hAlfaAnim;
                    const yIzin = yAlfa - hIzinAnim;
                    const yHadir = yIzin - hHadirAnim;

                    return (
                      <React.Fragment key={item.label}>
                        {total === 0 ? (
                          <Rect
                            x={xCenter - 9}
                            y={baseY - 4}
                            width={18}
                            height={4}
                            rx={2}
                            fill={COLORS.garis}
                          />
                        ) : (
                          <>
                            {hHadirAnim > 0 ? (
                              <Rect
                                x={xCenter - 9}
                                y={yHadir}
                                width={18}
                                height={hHadirAnim}
                                rx={3}
                                fill={COLORS.hijau800}
                              />
                            ) : null}
                            {hIzinAnim > 0 ? (
                              <Rect
                                x={xCenter - 9}
                                y={yIzin}
                                width={18}
                                height={hIzinAnim}
                                rx={2}
                                fill={COLORS.emas400}
                              />
                            ) : null}
                            {hAlfaAnim > 0 ? (
                              <Rect
                                x={xCenter - 9}
                                y={yAlfa}
                                width={18}
                                height={hAlfaAnim}
                                rx={2}
                                fill="#dc2626"
                              />
                            ) : null}
                            <SvgText
                              x={xCenter}
                              y={Math.min(yHadir, yIzin, yAlfa) - 4}
                              fontSize="8.5"
                              fontWeight="700"
                              fill={COLORS.tintaLembut}
                              opacity={labelOpacity}
                              textAnchor="middle"
                            >
                              {Math.round(item.hadir * barP)}/{total}
                            </SvgText>
                          </>
                        )}

                        <SvgText
                          x={xCenter}
                          y={111}
                          fontSize="9.5"
                          fontWeight="700"
                          fill={COLORS.tinta}
                          textAnchor="middle"
                        >
                          {item.hari}
                        </SvgText>
                        <SvgText
                          x={xCenter}
                          y={122}
                          fontSize="8.5"
                          fontWeight="600"
                          fill={COLORS.tintaLembut}
                          textAnchor="middle"
                        >
                          {item.label}
                        </SvgText>
                      </React.Fragment>
                    );
                  })}
                </Svg>
              </TouchableOpacity>
            ) : null}

            {/* Agenda Mendatang */}
            <View style={[styles.secHeader, { marginTop: SPACING.md }]}>
              <Text style={styles.secTitle}>Agenda Mendatang</Text>
              <TouchableOpacity
                style={styles.secLinkBtn}
                onPress={() => navigation.navigate('Agenda')}
              >
                <Text style={styles.secLink}>Kalender</Text>
                <ChevronRight size={14} color={COLORS.hijau800} strokeWidth={2.4} />
              </TouchableOpacity>
            </View>

            <View style={styles.listCard}>
              {agendasTerdekat.length === 0 ? (
                <Text style={styles.emptyText}>
                  Belum ada agenda mendatang yang dijadwalkan.
                </Text>
              ) : (
                agendasTerdekat.slice(0, 3).map((ag, idx) => (
                  <TouchableOpacity
                    key={ag.id}
                    style={[
                      styles.listRow,
                      idx === Math.min(agendasTerdekat.length, 3) - 1 &&
                        styles.listRowLast,
                    ]}
                    onPress={() => navigation.navigate('AgendaDetail', { id: ag.id })}
                    activeOpacity={0.7}
                  >
                    <View style={styles.agendaIconBox}>
                      <Calendar size={16} color={COLORS.hijau800} />
                    </View>
                    <View style={styles.flexOne}>
                      <Text style={styles.rowTitle} numberOfLines={1}>
                        {ag.judul}
                      </Text>
                      <View style={styles.agendaMetaRow}>
                        <Clock size={11.5} color={COLORS.tintaLembut} />
                        <Text style={styles.rowSub}>{ag.mulai}</Text>
                        {ag.lokasi ? (
                          <>
                            <MapPin size={11.5} color={COLORS.tintaLembut} />
                            <Text style={styles.rowSub} numberOfLines={1}>
                              {ag.lokasi}
                            </Text>
                          </>
                        ) : null}
                      </View>
                    </View>
                    <ChevronRight size={16} color={COLORS.tintaLembut} />
                  </TouchableOpacity>
                ))
              )}
            </View>

            {/* Aktivitas Terbaru Lintas Semua Modul (Maks. 5) */}
            <View style={[styles.secHeader, { marginTop: SPACING.lg }]}>
              <Text style={styles.secTitle}>Aktivitas Terbaru</Text>
              <TouchableOpacity
                style={styles.secLinkBtn}
                onPress={() => navigation.navigate('Aktivitas')}
              >
                <Text style={styles.secLink}>Lihat Semua</Text>
                <ChevronRight size={14} color={COLORS.hijau800} strokeWidth={2.4} />
              </TouchableOpacity>
            </View>

            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={styles.filterChipsRow}
            >
              {(
                isAdminSuper || isKetuaUmum
                  ? ([
                      { key: 'semua', label: 'Semua' },
                      { key: 'laporan', label: 'Laporan & Pesan' },
                      { key: 'surat', label: 'Persuratan' },
                      { key: 'lainnya', label: 'Kas, Agenda & Lainnya' },
                    ] as const)
                  : ([
                      { key: 'semua', label: 'Semua' },
                      { key: 'laporan', label: 'Laporan & Pesan' },
                      { key: 'lainnya', label: 'Kas & Agenda' },
                    ] as const)
              ).map((tab) => {
                const active = aktivitasFilter === tab.key;
                return (
                  <TouchableOpacity
                    key={tab.key}
                    style={[styles.filterChip, active && styles.filterChipActive]}
                    onPress={() => setAktivitasFilter(tab.key)}
                    activeOpacity={0.8}
                  >
                    <Text
                      style={[
                        styles.filterChipText,
                        active && styles.filterChipTextActive,
                      ]}
                    >
                      {tab.label}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </ScrollView>

            <View style={styles.listCard}>
              {filteredAktivitas.length === 0 ? (
                <Text style={styles.emptyText}>
                  Belum ada aktivitas terbaru pada kategori ini.
                </Text>
              ) : (
                filteredAktivitas.map((item, idx) => {
                  const meta = renderAktivitasMeta(item);
                  const isHighlight =
                    item.status === 'baru' ||
                    item.status === 'terkirim' ||
                    item.status === 'revisi' ||
                    item.status === 'draft';
                  return (
                    <TouchableOpacity
                      key={item.uid}
                      style={[
                        styles.listRow,
                        idx === filteredAktivitas.length - 1 && styles.listRowLast,
                      ]}
                      onPress={() => openAktivitasItem(item)}
                      activeOpacity={0.75}
                    >
                      <View
                        style={[
                          styles.suratDirIcon,
                          { backgroundColor: meta.bg },
                        ]}
                      >
                        {meta.icon}
                      </View>
                      <View style={styles.flexOne}>
                        <View style={styles.aktivitasTopLine}>
                          <Text style={styles.aktivitasTipeText}>
                            {item.label_tipe}
                          </Text>
                          <Text style={styles.aktivitasTimeText}>{item.waktu}</Text>
                        </View>
                        <Text style={styles.rowTitle} numberOfLines={1}>
                          {item.judul}
                        </Text>
                        <Text style={styles.rowSub} numberOfLines={1}>
                          {item.subjudul}
                        </Text>
                      </View>
                      <View
                        style={
                          isHighlight ? styles.badgeGold : styles.badgeGreenSoft
                        }
                      >
                        <Text
                          style={
                            isHighlight
                              ? styles.badgeGoldText
                              : styles.badgeGreenSoftText
                          }
                        >
                          {item.status.toUpperCase()}
                        </Text>
                      </View>
                    </TouchableOpacity>
                  );
                })
              )}
            </View>
          </View>
        </ScrollView>
      )}
    </View>
  );
}

const cardShadow = Platform.select({
  ios: {
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
  },
  android: {
    elevation: 2,
  },
});

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
  },
  flexOne: {
    flex: 1,
    paddingRight: SPACING.xs,
  },
  headerCompact: {
    paddingBottom: 22,
    paddingHorizontal: SPACING.lg,
    borderBottomLeftRadius: 28,
    borderBottomRightRadius: 28,
  },
  heroHeader: {
    paddingBottom: 50,
    paddingHorizontal: SPACING.md,
    borderBottomLeftRadius: 28,
    borderBottomRightRadius: 28,
    overflow: 'hidden',
    position: 'relative',
  },
  headerDecorCircle1: {
    position: 'absolute',
    right: -35,
    top: -30,
    width: 160,
    height: 160,
    borderRadius: 80,
    backgroundColor: 'rgba(255,255,255,0.06)',
  },
  headerDecorCircle2: {
    position: 'absolute',
    left: -45,
    bottom: -55,
    width: 140,
    height: 140,
    borderRadius: 70,
    backgroundColor: 'rgba(242,193,78,0.08)',
  },
  headerDecorRing: {
    position: 'absolute',
    right: 26,
    top: 20,
    width: 92,
    height: 92,
    borderRadius: 46,
    borderWidth: 1,
    borderColor: 'rgba(242,193,78,0.14)',
  },
  headerRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  brandRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  miniLogoGlass: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    padding: 5,
    justifyContent: 'center',
    alignItems: 'center',
  },
  miniLogoImg: {
    width: '100%',
    height: '100%',
  },
  brandSub: {
    fontSize: 10.5,
    color: COLORS.hijau100,
    fontWeight: '600',
  },
  brandTitle: {
    fontSize: 14,
    color: COLORS.putih,
    fontWeight: '800',
    letterSpacing: 0.3,
  },
  headerActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  headerIconBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
    position: 'relative',
  },
  avatarHeaderBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.18)',
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    justifyContent: 'center',
    alignItems: 'center',
    overflow: 'hidden',
  },
  avatarHeaderImg: {
    width: '100%',
    height: '100%',
  },
  bellBadge: {
    position: 'absolute',
    top: -3,
    right: -3,
    minWidth: 17,
    height: 17,
    borderRadius: 8.5,
    paddingHorizontal: 3,
    backgroundColor: COLORS.emas400,
    borderWidth: 1.5,
    borderColor: COLORS.hijau800,
    justifyContent: 'center',
    alignItems: 'center',
  },
  bellBadgeText: {
    color: COLORS.tinta,
    fontSize: 9,
    fontWeight: '800',
  },
  greetingBlock: {
    marginTop: 14,
  },
  greetingDate: {
    fontSize: 11,
    color: COLORS.emas400,
    fontWeight: '700',
  },
  greetingText: {
    fontSize: 17.5,
    color: COLORS.putih,
    fontWeight: '800',
    marginTop: 2,
  },
  centerLoad: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    gap: SPACING.sm,
  },
  loadingText: {
    color: COLORS.tintaLembut,
    fontSize: 13,
    fontWeight: '600',
  },
  scrollContent: {
    paddingBottom: 28,
  },
  bodyPad: {
    paddingHorizontal: SPACING.md,
    marginTop: -32,
  },
  financeHeroCard: {
    backgroundColor: COLORS.putih,
    borderRadius: 22,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 17,
    marginBottom: 20,
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.08,
    shadowRadius: 14,
    elevation: 4,
    gap: 15,
  },
  financeTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
  },
  saldoLabelRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  eyeToggleBtn: {
    padding: 4,
    borderRadius: 8,
    backgroundColor: COLORS.hijau50,
  },
  financeLabel: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  financeValue: {
    fontSize: 19,
    fontWeight: '800',
    color: COLORS.hijau800,
    marginTop: 4,
    letterSpacing: 0.2,
  },
  financeBtns: {
    flexDirection: 'row',
    gap: 7,
  },
  financeBtnPrimary: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderRadius: RADIUS.full,
  },
  financeBtnPrimaryText: {
    fontSize: 11.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  financeBtnGhost: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 11,
    paddingVertical: 9,
    borderRadius: RADIUS.full,
  },
  financeBtnGhostText: {
    fontSize: 11.5,
    fontWeight: '800',
    color: COLORS.emas800,
  },
  microStatsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.hijau50,
    borderRadius: 15,
    paddingVertical: 11,
    paddingHorizontal: 8,
  },
  microStat: {
    flex: 1,
    alignItems: 'center',
  },
  microStatNum: {
    fontSize: 15,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  microStatLabel: {
    fontSize: 10.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
    marginTop: 2,
  },
  microDivider: {
    width: 1,
    height: 24,
    backgroundColor: COLORS.garis,
  },
  quickBar: {
    flexDirection: 'row',
    gap: 10,
    marginBottom: 20,
  },
  quickActionPrimary: {
    flex: 1,
    height: 44,
    borderRadius: 14,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    ...cardShadow,
  },
  quickActionPrimaryText: {
    color: COLORS.putih,
    fontSize: 11.5,
    fontWeight: '800',
  },
  quickActionSecondary: {
    flex: 1,
    height: 44,
    borderRadius: 14,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.hijau300,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    ...cardShadow,
  },
  quickActionSecondaryText: {
    color: COLORS.hijau800,
    fontSize: 12,
    fontWeight: '800',
  },
  quickActionGold: {
    flex: 1,
    height: 44,
    borderRadius: 14,
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: '#eed58d',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    ...cardShadow,
  },
  quickActionGoldText: {
    color: COLORS.emas800,
    fontSize: 12,
    fontWeight: '800',
  },
  alertH1: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: '#f3d892',
    borderLeftWidth: 4,
    borderLeftColor: COLORS.emas400,
    borderRadius: 15,
    padding: 12,
    gap: 10,
    marginBottom: 16,
  },
  alertIconBox: {
    width: 36,
    height: 36,
    borderRadius: 11,
    backgroundColor: COLORS.putih,
    justifyContent: 'center',
    alignItems: 'center',
  },
  alertTitle: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.emas800,
  },
  alertBody: {
    fontSize: 11,
    color: '#6b4c00',
    marginTop: 2,
  },
  bantuanBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: COLORS.hijau300,
    borderRadius: 15,
    padding: 12,
    gap: 10,
    marginBottom: 16,
  },
  bantuanIconCircle: {
    width: 36,
    height: 36,
    borderRadius: 11,
    backgroundColor: COLORS.hijau800,
    justifyContent: 'center',
    alignItems: 'center',
  },
  bantuanTitle: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.hijau900,
  },
  bantuanSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  secHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  secTitle: {
    fontSize: 14,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  secLinkBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  secLink: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  menuGrid4: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    gap: 10,
    marginBottom: 20,
  },
  menuTile4: {
    flex: 1,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 16,
    paddingVertical: 12,
    paddingHorizontal: 5,
    alignItems: 'center',
    gap: 7,
    position: 'relative',
    ...cardShadow,
  },
  menuTileHighlight: {
    backgroundColor: COLORS.emas100,
    borderColor: '#edd79a',
  },
  menuIcon: {
    width: 38,
    height: 38,
    borderRadius: 12,
    justifyContent: 'center',
    alignItems: 'center',
  },
  menuIconHighlight: {
    backgroundColor: COLORS.putih,
  },
  tileBadge: {
    position: 'absolute',
    top: 4,
    right: 4,
    minWidth: 16,
    height: 16,
    borderRadius: 8,
    paddingHorizontal: 3,
    backgroundColor: COLORS.emas400,
    alignItems: 'center',
    justifyContent: 'center',
  },
  tileBadgeText: {
    fontSize: 9,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  menuText: {
    fontSize: 10.5,
    fontWeight: '700',
    color: COLORS.tinta,
    textAlign: 'center',
    letterSpacing: -0.1,
  },
  menuTextHighlight: {
    color: COLORS.emas800,
    fontWeight: '800',
  },
  statsGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    gap: 12,
    marginBottom: 20,
  },
  statCard: {
    width: '48%',
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 18,
    padding: 15,
    ...cardShadow,
  },
  statTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  statIconBox: {
    width: 34,
    height: 34,
    borderRadius: 11,
    justifyContent: 'center',
    alignItems: 'center',
  },
  pillGreen: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  pillGreenText: {
    fontSize: 10,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  pillGold: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  pillGoldText: {
    fontSize: 10,
    fontWeight: '800',
    color: COLORS.emas800,
  },
  statNum: {
    fontSize: 20,
    fontWeight: '800',
    color: COLORS.tinta,
    marginTop: 8,
  },
  statLabel: {
    fontSize: 11.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
    marginTop: 2,
  },
  chartCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 18,
    padding: 15,
    marginBottom: 16,
    ...cardShadow,
  },
  chartHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginBottom: 8,
  },
  chartSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  legendRow: {
    flexDirection: 'row',
    gap: 8,
  },
  legendItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  legendDot: {
    width: 7,
    height: 7,
    borderRadius: 3.5,
  },
  legendText: {
    fontSize: 10.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  filterChipsRow: {
    gap: 8,
    paddingBottom: 12,
  },
  filterChip: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  filterChipActive: {
    backgroundColor: COLORS.hijau800,
    borderColor: COLORS.hijau800,
  },
  filterChipText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  filterChipTextActive: {
    color: COLORS.putih,
  },
  listCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 18,
    overflow: 'hidden',
    marginBottom: 16,
    ...cardShadow,
  },
  listRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 12,
    paddingHorizontal: 15,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
    gap: 11,
  },
  listRowLast: {
    borderBottomWidth: 0,
  },
  agendaIconBox: {
    width: 36,
    height: 36,
    borderRadius: 11,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  agendaMetaRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    marginTop: 2,
  },
  suratDirIcon: {
    width: 36,
    height: 36,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  aktivitasTopLine: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 1,
  },
  aktivitasTipeText: {
    fontSize: 10,
    fontWeight: '800',
    color: COLORS.hijau800,
    textTransform: 'uppercase',
    letterSpacing: 0.3,
  },
  aktivitasTimeText: {
    fontSize: 10,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  rowTitle: {
    fontSize: 12.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  rowSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  badgeGold: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeGoldText: {
    fontSize: 9.5,
    fontWeight: '800',
    color: COLORS.emas800,
  },
  badgeGreenSoft: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeGreenSoftText: {
    fontSize: 9.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  emptyText: {
    padding: SPACING.md,
    fontSize: 12.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
  },
});
