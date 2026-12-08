import React, { useCallback, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  Platform,
  RefreshControl,
  ScrollView,
  SectionList,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { AnimatedNumber } from '../components/AnimatedNumber';
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Circle, Path, Rect } from 'react-native-svg';
import {
  Activity,
  Archive,
  ArrowDownLeft,
  ArrowUpRight,
  Bell,
  Calendar,
  ChevronRight,
  ClipboardList,
  Clock,
  FilePlus2,
  Megaphone,
  MessageCircle,
  RefreshCw,
  Search,
  Sparkles,
  Wallet,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { AktivitasItem, DashboardData } from '../types/api';

type FilterTab = 'semua' | 'pending' | 'laporan' | 'surat' | 'kas' | 'lainnya';

const BULAN_SHORT = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'Mei',
  'Jun',
  'Jul',
  'Agu',
  'Sep',
  'Okt',
  'Nov',
  'Des',
];

function isPendingStatus(status: string): boolean {
  return (
    status === 'baru' ||
    status === 'terkirim' ||
    status === 'revisi' ||
    status === 'draft'
  );
}

function toDdMmYyyy(d: Date): string {
  const dd = String(d.getDate()).padStart(2, '0');
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  return `${dd}-${mm}-${d.getFullYear()}`;
}

function parseWaktuParts(waktu: string): {
  dateKey: string;
  sectionLabel: string;
  timeOnly: string;
} {
  const match = waktu.match(/^(\d{2})-(\d{2})-(\d{4})\s+(\d{2}:\d{2})$/);
  if (!match) {
    return {
      dateKey: 'lainnya',
      sectionLabel: 'Aktivitas Lainnya',
      timeOnly: waktu && waktu !== '-' ? waktu : '--:--',
    };
  }

  const [, dd, mm, yyyy, hhmm] = match;
  const dateKey = `${dd}-${mm}-${yyyy}`;
  const now = new Date();
  const todayKey = toDdMmYyyy(now);
  const yesterday = new Date(now);
  yesterday.setDate(now.getDate() - 1);
  const yesterdayKey = toDdMmYyyy(yesterday);

  let sectionLabel = `${Number(dd)} ${BULAN_SHORT[Math.max(0, Number(mm) - 1)] ?? mm} ${yyyy}`;
  if (dateKey === todayKey) {
    sectionLabel = 'Hari Ini';
  } else if (dateKey === yesterdayKey) {
    sectionLabel = 'Kemarin';
  }

  return {
    dateKey,
    sectionLabel,
    timeOnly: hhmm,
  };
}

function EmptyAktivitasSvg() {
  return (
    <Svg width={118} height={96} viewBox="0 0 118 96">
      <Circle cx={59} cy={48} r={42} fill="#e6f0e8" />
      <Rect
        x={31}
        y={22}
        width={56}
        height={52}
        rx={12}
        fill="#ffffff"
        stroke="#c9d8cd"
        strokeWidth={2}
      />
      <Rect x={41} y={33} width={28} height={6} rx={3} fill="#14532d" opacity={0.25} />
      <Rect x={41} y={44} width={36} height={5} rx={2.5} fill="#c9d8cd" />
      <Rect x={41} y={54} width={22} height={5} rx={2.5} fill="#c9d8cd" />
      <Circle cx={83} cy={66} r={14} fill="#fdf1cc" stroke="#f2c14e" strokeWidth={2} />
      <Path
        d="M78 66 L82 70 L89 62"
        stroke="#7a5200"
        strokeWidth={2.4}
        strokeLinecap="round"
        strokeLinejoin="round"
        fill="none"
      />
    </Svg>
  );
}

export function AktivitasScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();

  const [items, setItems] = useState<AktivitasItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [search, setSearch] = useState('');
  const [filterTab, setFilterTab] = useState<FilterTab>('semua');

  const isAdminSuper = user?.role === 'admin_super';
  const todayKey = useMemo(() => toDdMmYyyy(new Date()), []);

  const loadAktivitas = useCallback(async (isRefresh = false) => {
    if (isRefresh) {
      setRefreshing(true);
    } else {
      setLoading(true);
    }

    try {
      const res = await apiRequest<DashboardData>('/dashboard?limit_aktivitas=45');
      setItems(res.aktivitas_terbaru ?? []);
    } catch (err: any) {
      Alert.alert(
        'Gagal Memuat',
        err?.message || 'Tidak dapat memuat daftar aktivitas terbaru.'
      );
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void loadAktivitas(false);
    }, [loadAktivitas])
  );

  const counts = useMemo(() => {
    let pending = 0;
    let today = 0;
    let laporan = 0;
    let surat = 0;
    let kas = 0;
    let lainnya = 0;

    for (const i of items) {
      if (isPendingStatus(i.status)) pending++;
      if (i.waktu.startsWith(todayKey)) today++;
      if (i.tipe === 'laporan_bulanan') laporan++;
      else if (
        i.tipe === 'surat_masuk' ||
        i.tipe === 'surat_keluar' ||
        i.tipe === 'surat_uks'
      ) {
        surat++;
      } else if (i.tipe === 'kas') kas++;
      else lainnya++;
    }

    return {
      semua: items.length,
      pending,
      today,
      laporan,
      surat,
      kas,
      lainnya,
    };
  }, [items, todayKey]);

  const filtered = useMemo(() => {
    let list = items;
    if (filterTab === 'pending') {
      list = list.filter((i) => isPendingStatus(i.status));
    } else if (filterTab === 'laporan') {
      list = list.filter((i) => i.tipe === 'laporan_bulanan');
    } else if (filterTab === 'surat') {
      list = list.filter(
        (i) =>
          i.tipe === 'surat_masuk' ||
          i.tipe === 'surat_keluar' ||
          i.tipe === 'surat_uks'
      );
    } else if (filterTab === 'kas') {
      list = list.filter((i) => i.tipe === 'kas');
    } else if (filterTab === 'lainnya') {
      list = list.filter(
        (i) =>
          i.tipe === 'agenda' ||
          i.tipe === 'arsip' ||
          i.tipe === 'pengumuman'
      );
    }

    const q = search.trim().toLowerCase();
    if (!q) return list;
    return list.filter(
      (i) =>
        i.judul.toLowerCase().includes(q) ||
        i.subjudul.toLowerCase().includes(q) ||
        i.label_tipe.toLowerCase().includes(q) ||
        i.status.toLowerCase().includes(q)
    );
  }, [items, filterTab, search]);

  const sections = useMemo(() => {
    const map = new Map<string, { title: string; data: AktivitasItem[] }>();
    for (const item of filtered) {
      const { dateKey, sectionLabel } = parseWaktuParts(item.waktu);
      const existing = map.get(dateKey);
      if (existing) {
        existing.data.push(item);
      } else {
        map.set(dateKey, { title: sectionLabel, data: [item] });
      }
    }
    return Array.from(map.values());
  }, [filtered]);

  const openItem = (item: AktivitasItem) => {
    switch (item.tipe) {
      case 'laporan_bulanan':
        navigation.navigate('LaporanBulanan');
        break;
      case 'bantuan':
        navigation.navigate('BantuanAdminThreads');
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

  const getItemMeta = (item: AktivitasItem) => {
    switch (item.tipe) {
      case 'laporan_bulanan':
        return {
          bg: '#e6f0e8',
          pillBg: '#e6f0e8',
          pillText: COLORS.hijau800,
          icon: <ClipboardList size={17} color={COLORS.hijau800} strokeWidth={2} />,
        };
      case 'bantuan':
        return {
          bg: '#fdf1cc',
          pillBg: '#fdf1cc',
          pillText: COLORS.emas800,
          icon: <MessageCircle size={17} color={COLORS.emas800} strokeWidth={2} />,
        };
      case 'surat_masuk':
        return {
          bg: '#e3effa',
          pillBg: '#e3effa',
          pillText: '#1d4ed8',
          icon: <ArrowDownLeft size={17} color="#1d4ed8" strokeWidth={2.2} />,
        };
      case 'surat_keluar':
        return {
          bg: '#e6f0e8',
          pillBg: '#dcfce7',
          pillText: '#15803d',
          icon: <ArrowUpRight size={17} color="#15803d" strokeWidth={2.2} />,
        };
      case 'kas':
        return {
          bg: '#ecfdf5',
          pillBg: '#d1fae5',
          pillText: '#047857',
          icon: <Wallet size={17} color="#047857" strokeWidth={2} />,
        };
      case 'surat_uks':
        return {
          bg: '#fff7ed',
          pillBg: '#ffedd5',
          pillText: '#c2410c',
          icon: <FilePlus2 size={17} color="#c2410c" strokeWidth={2} />,
        };
      case 'agenda':
        return {
          bg: '#ede9fe',
          pillBg: '#ede9fe',
          pillText: '#6d28d9',
          icon: <Calendar size={17} color="#6d28d9" strokeWidth={2} />,
        };
      case 'arsip':
        return {
          bg: '#f1f5f9',
          pillBg: '#e2e8f0',
          pillText: '#334155',
          icon: <Archive size={17} color="#334155" strokeWidth={2} />,
        };
      case 'pengumuman':
        return {
          bg: '#fef3c7',
          pillBg: '#fef3c7',
          pillText: '#b45309',
          icon: <Megaphone size={17} color="#b45309" strokeWidth={2} />,
        };
      default:
        return {
          bg: COLORS.hijau100,
          pillBg: COLORS.hijau100,
          pillText: COLORS.hijau800,
          icon: <Bell size={17} color={COLORS.hijau800} strokeWidth={2} />,
        };
    }
  };

  const renderItem = ({
    item,
    index,
    section,
  }: {
    item: AktivitasItem;
    index: number;
    section: { title: string; data: AktivitasItem[] };
  }) => {
    const meta = getItemMeta(item);
    const pending = isPendingStatus(item.status);
    const { timeOnly } = parseWaktuParts(item.waktu);
    const isFirst = index === 0;
    const isLast = index === section.data.length - 1;

    return (
      <View style={styles.timelineRow}>
        {/* Timeline Connector Rail */}
        <View style={styles.railCol}>
          <View
            style={[
              styles.railLineTop,
              isFirst && styles.railLineHidden,
            ]}
          />
          <View style={[styles.iconNode, { backgroundColor: meta.bg }]}>
            {meta.icon}
            {pending ? <View style={styles.pendingDot} /> : null}
          </View>
          <View
            style={[
              styles.railLineBottom,
              isLast && styles.railLineHidden,
            ]}
          />
        </View>

        {/* Timeline Activity Card */}
        <TouchableOpacity
          style={[styles.card, pending && styles.cardPending]}
          onPress={() => openItem(item)}
          activeOpacity={0.78}
        >
          <View style={styles.cardTop}>
            <View style={[styles.typePill, { backgroundColor: meta.pillBg }]}>
              <Text style={[styles.typePillText, { color: meta.pillText }]}>
                {item.label_tipe}
              </Text>
            </View>
            <View style={styles.timeBadge}>
              <Clock size={11} color={COLORS.tintaLembut} />
              <Text style={styles.timeText}>{timeOnly}</Text>
            </View>
          </View>

          <Text style={styles.titleText} numberOfLines={2}>
            {item.judul}
          </Text>
          <Text style={styles.subText} numberOfLines={1}>
            {item.subjudul}
          </Text>

          <View style={styles.cardFooter}>
            <View style={pending ? styles.badgeGold : styles.badgeGreen}>
              <Text style={pending ? styles.badgeGoldText : styles.badgeGreenText}>
                {item.status.toUpperCase()}
              </Text>
            </View>
            <View style={styles.openHint}>
              <Text style={styles.openHintText}>Buka Detail</Text>
              <ChevronRight size={13} color={COLORS.hijau800} strokeWidth={2.3} />
            </View>
          </View>
        </TouchableOpacity>
      </View>
    );
  };

  const resetFilters = () => {
    setSearch('');
    setFilterTab('semua');
  };

  return (
    <View style={styles.container}>
      {/* Header Gradien Eksekutif */}
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.headerGradient, { paddingTop: Math.max(insets.top + 12, 46) }]}
      >
        <View style={styles.decorCircle1} />
        <View style={styles.decorCircle2} />

        <View style={styles.headerTopRow}>
          <View style={styles.headerBadge}>
            <Activity size={19} color={COLORS.emas400} strokeWidth={2.2} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.headerTitle}>Linimasa Aktivitas</Text>
            <Text style={styles.headerSub}>
              Pantauan laporan, surat, kas, agenda & arsip terbaru
            </Text>
          </View>
          <TouchableOpacity
            style={styles.refreshBtn}
            onPress={() => void loadAktivitas(true)}
            activeOpacity={0.8}
          >
            <RefreshCw size={16} color={COLORS.putih} strokeWidth={2.1} />
          </TouchableOpacity>
        </View>
      </LinearGradient>

      {/* Kartu Ringkasan 3 Metrik */}
      <View style={styles.statsWrap}>
        <View style={styles.summaryBar}>
          <TouchableOpacity
            style={styles.summaryCell}
            onPress={() => setFilterTab('semua')}
            activeOpacity={0.75}
          >
            <AnimatedNumber
              value={counts.semua}
              duration={800}
              style={styles.summaryNum}
            />
            <Text style={styles.summaryLabel}>Total Termuat</Text>
          </TouchableOpacity>

          <View style={styles.summaryDivider} />

          <TouchableOpacity
            style={[
              styles.summaryCell,
              filterTab === 'pending' && styles.summaryCellActive,
            ]}
            onPress={() =>
              setFilterTab((prev) => (prev === 'pending' ? 'semua' : 'pending'))
            }
            activeOpacity={0.75}
          >
            <View style={styles.summaryNumRow}>
              <AnimatedNumber
                value={counts.pending}
                duration={800}
                style={[
                  styles.summaryNum,
                  counts.pending > 0 && { color: COLORS.emas800 },
                ]}
              />
              {counts.pending > 0 ? <View style={styles.pulseDot} /> : null}
            </View>
            <Text style={styles.summaryLabel}>Perlu Tindakan</Text>
          </TouchableOpacity>

          <View style={styles.summaryDivider} />

          <View style={styles.summaryCell}>
            <AnimatedNumber
              value={counts.today}
              duration={800}
              style={[styles.summaryNum, { color: COLORS.hijau800 }]}
            />
            <Text style={styles.summaryLabel}>Hari Ini</Text>
          </View>
        </View>

        {/* Kolom Pencarian */}
        <View style={styles.searchBox}>
          <Search size={16} color={COLORS.tintaLembut} />
          <TextInput
            style={styles.searchInput}
            placeholder="Cari judul, pengirim, laporan, atau status..."
            placeholderTextColor={COLORS.tintaLembut}
            value={search}
            onChangeText={setSearch}
            returnKeyType="search"
          />
          {search.length > 0 ? (
            <TouchableOpacity onPress={() => setSearch('')} style={styles.clearBtn}>
              <X size={14} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          ) : null}
        </View>
      </View>

      {/* Chip Filter Berpenghitung */}
      <View>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.filterRow}
        >
          {(
            isAdminSuper
              ? ([
                  { key: 'semua', label: 'Semua', count: counts.semua },
                  { key: 'pending', label: 'Perlu Tindakan', count: counts.pending },
                  { key: 'laporan', label: 'Laporan & Pesan', count: counts.laporan },
                  { key: 'surat', label: 'Persuratan', count: counts.surat },
                  { key: 'kas', label: 'Keuangan', count: counts.kas },
                  { key: 'lainnya', label: 'Agenda & Lainnya', count: counts.lainnya },
                ] as const)
              : ([
                  { key: 'semua', label: 'Semua', count: counts.semua },
                  { key: 'pending', label: 'Perlu Tindakan', count: counts.pending },
                  { key: 'laporan', label: 'Laporan & Pesan', count: counts.laporan },
                  { key: 'kas', label: 'Keuangan', count: counts.kas },
                  { key: 'lainnya', label: 'Agenda & Lainnya', count: counts.lainnya },
                ] as const)
          ).map((tab) => {
            const active = filterTab === tab.key;
            return (
              <TouchableOpacity
                key={tab.key}
                style={[
                  styles.chip,
                  active && styles.chipActive,
                  tab.key === 'pending' && !active && tab.count > 0 && styles.chipWarn,
                ]}
                onPress={() => setFilterTab(tab.key)}
                activeOpacity={0.8}
              >
                {tab.key === 'pending' ? (
                  <Sparkles
                    size={12}
                    color={active ? COLORS.emas400 : COLORS.emas800}
                  />
                ) : null}
                <Text
                  style={[
                    styles.chipText,
                    active && styles.chipTextActive,
                    tab.key === 'pending' && !active && tab.count > 0 && { color: COLORS.emas800 },
                  ]}
                >
                  {tab.label}
                </Text>
                <View
                  style={[
                    styles.chipCountPill,
                    active && styles.chipCountPillActive,
                  ]}
                >
                  <Text
                    style={[
                      styles.chipCountText,
                      active && styles.chipCountTextActive,
                    ]}
                  >
                    {tab.count}
                  </Text>
                </View>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {loading && items.length === 0 ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
          <Text style={styles.loadingText}>Memuat linimasa aktivitas...</Text>
        </View>
      ) : (
        <SectionList
          sections={sections}
          keyExtractor={(item) => item.uid}
          renderItem={renderItem}
          stickySectionHeadersEnabled={false}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadAktivitas(true)}
              colors={[COLORS.hijau800]}
              tintColor={COLORS.hijau800}
            />
          }
          renderSectionHeader={({ section }) => (
            <View style={styles.sectionHeader}>
              <View style={styles.sectionDot} />
              <Text style={styles.sectionTitle}>{section.title}</Text>
              <View style={styles.sectionCountBadge}>
                <Text style={styles.sectionCountText}>
                  {section.data.length} aktivitas
                </Text>
              </View>
            </View>
          )}
          ListEmptyComponent={
            <View style={styles.emptyBox}>
              <EmptyAktivitasSvg />
              <Text style={styles.emptyTitle}>Tidak Ada Aktivitas</Text>
              <Text style={styles.emptySub}>
                Belum ada catatan aktivitas yang cocok dengan filter atau kata kunci pencarian saat ini.
              </Text>
              {(filterTab !== 'semua' || search.trim() !== '') ? (
                <TouchableOpacity
                  style={styles.resetBtn}
                  onPress={resetFilters}
                  activeOpacity={0.85}
                >
                  <Text style={styles.resetBtnText}>Tampilkan Semua Aktivitas</Text>
                </TouchableOpacity>
              ) : null}
            </View>
          }
        />
      )}
    </View>
  );
}

const cardShadow = Platform.select({
  ios: {
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.06,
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
  headerGradient: {
    paddingHorizontal: SPACING.md,
    paddingBottom: 42,
    borderBottomLeftRadius: 28,
    borderBottomRightRadius: 28,
    overflow: 'hidden',
    position: 'relative',
  },
  decorCircle1: {
    position: 'absolute',
    right: -30,
    top: -30,
    width: 140,
    height: 140,
    borderRadius: 70,
    backgroundColor: 'rgba(255,255,255,0.06)',
  },
  decorCircle2: {
    position: 'absolute',
    left: -35,
    bottom: -45,
    width: 120,
    height: 120,
    borderRadius: 60,
    backgroundColor: 'rgba(242,193,78,0.08)',
  },
  headerTopRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 11,
  },
  headerBadge: {
    width: 42,
    height: 42,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(242,193,78,0.45)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  headerTitle: {
    fontSize: 17,
    fontWeight: '800',
    color: COLORS.putih,
  },
  headerSub: {
    fontSize: 11,
    color: COLORS.hijau100,
    marginTop: 2,
  },
  refreshBtn: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  statsWrap: {
    paddingHorizontal: SPACING.md,
    marginTop: -26,
    gap: 10,
  },
  summaryBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.putih,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingVertical: 11,
    paddingHorizontal: 8,
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.08,
    shadowRadius: 12,
    elevation: 4,
  },
  summaryCell: {
    flex: 1,
    alignItems: 'center',
    paddingVertical: 3,
    borderRadius: 12,
  },
  summaryCellActive: {
    backgroundColor: COLORS.emas100,
  },
  summaryNumRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  pulseDot: {
    width: 7,
    height: 7,
    borderRadius: 3.5,
    backgroundColor: COLORS.emas400,
  },
  summaryNum: {
    fontSize: 16.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  summaryLabel: {
    fontSize: 10.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  summaryDivider: {
    width: 1,
    height: 28,
    backgroundColor: COLORS.garis,
  },
  searchBox: {
    height: 44,
    borderRadius: 14,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 13,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 9,
    ...cardShadow,
  },
  searchInput: {
    flex: 1,
    fontSize: 12.5,
    color: COLORS.tinta,
  },
  clearBtn: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: COLORS.hijau50,
    justifyContent: 'center',
    alignItems: 'center',
  },
  filterRow: {
    paddingHorizontal: SPACING.md,
    paddingTop: 11,
    paddingBottom: 6,
    gap: 8,
  },
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingLeft: 12,
    paddingRight: 8,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: {
    backgroundColor: COLORS.hijau800,
    borderColor: COLORS.hijau800,
  },
  chipWarn: {
    backgroundColor: COLORS.emas100,
    borderColor: '#eed58d',
  },
  chipText: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  chipTextActive: {
    color: COLORS.putih,
  },
  chipCountPill: {
    minWidth: 20,
    height: 20,
    borderRadius: 10,
    paddingHorizontal: 5,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
  },
  chipCountPillActive: {
    backgroundColor: 'rgba(255,255,255,0.2)',
  },
  chipCountText: {
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  chipCountTextActive: {
    color: COLORS.putih,
  },
  listContent: {
    paddingHorizontal: SPACING.md,
    paddingTop: 6,
    paddingBottom: 24,
  },
  sectionHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginTop: 14,
    marginBottom: 8,
  },
  sectionDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: COLORS.hijau800,
  },
  sectionTitle: {
    fontSize: 12.5,
    fontWeight: '800',
    color: COLORS.tinta,
    flex: 1,
  },
  sectionCountBadge: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  sectionCountText: {
    fontSize: 10.5,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  timelineRow: {
    flexDirection: 'row',
    alignItems: 'stretch',
  },
  railCol: {
    width: 44,
    alignItems: 'center',
  },
  railLineTop: {
    width: 2,
    height: 12,
    backgroundColor: COLORS.garis,
  },
  railLineBottom: {
    width: 2,
    flex: 1,
    minHeight: 16,
    backgroundColor: COLORS.garis,
  },
  railLineHidden: {
    backgroundColor: 'transparent',
  },
  iconNode: {
    width: 38,
    height: 38,
    borderRadius: 13,
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 2,
    borderColor: COLORS.putih,
    position: 'relative',
    ...cardShadow,
  },
  pendingDot: {
    position: 'absolute',
    top: -2,
    right: -2,
    width: 10,
    height: 10,
    borderRadius: 5,
    backgroundColor: COLORS.emas400,
    borderWidth: 1.5,
    borderColor: COLORS.putih,
  },
  card: {
    flex: 1,
    marginLeft: 8,
    marginBottom: 10,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 16,
    padding: 12,
    ...cardShadow,
  },
  cardPending: {
    borderColor: '#f1d483',
    borderLeftWidth: 3.5,
    borderLeftColor: COLORS.emas400,
  },
  cardTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 6,
  },
  typePill: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  typePillText: {
    fontSize: 10,
    fontWeight: '800',
    textTransform: 'uppercase',
    letterSpacing: 0.3,
  },
  timeBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  timeText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  titleText: {
    fontSize: 12.5,
    fontWeight: '800',
    color: COLORS.tinta,
    lineHeight: 18.5,
  },
  subText: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 3,
  },
  cardFooter: {
    marginTop: 9,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  badgeGold: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  badgeGoldText: {
    fontSize: 9.5,
    fontWeight: '800',
    color: COLORS.emas800,
  },
  badgeGreen: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  badgeGreenText: {
    fontSize: 9.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  openHint: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
  },
  openHintText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    gap: 10,
  },
  loadingText: {
    color: COLORS.tintaLembut,
    fontSize: 12.5,
    fontWeight: '600',
  },
  emptyBox: {
    marginTop: 32,
    alignItems: 'center',
    paddingHorizontal: 24,
  },
  emptyTitle: {
    fontSize: 14,
    fontWeight: '800',
    color: COLORS.tinta,
    marginTop: 12,
  },
  emptySub: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginTop: 5,
    lineHeight: 18,
  },
  resetBtn: {
    marginTop: 14,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderRadius: RADIUS.full,
  },
  resetBtnText: {
    fontSize: 11.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
});
