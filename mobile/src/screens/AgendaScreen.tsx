import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Platform,
  RefreshControl,
  ScrollView,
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
import Svg, { Circle, Rect } from 'react-native-svg';
import {
  BellRing,
  Calendar as CalendarIcon,
  ChevronLeft,
  ChevronRight,
  Clock,
  List,
  Plus,
  Search,
  X,
} from 'lucide-react-native';
import { apiRequest } from '../services/apiClient';
import { syncAgendaH1Reminders } from '../services/notifications';
import { useAuth } from '../context/AuthContext';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  AgendaFullItem,
  AgendaListResponse,
  AgendaStatus,
} from '../types/api';

const NAMA_BULAN = [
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

const BULAN_SHORT = [
  'JAN',
  'FEB',
  'MAR',
  'APR',
  'MEI',
  'JUN',
  'JUL',
  'AGU',
  'SEP',
  'OKT',
  'NOV',
  'DES',
];

const HARI_SINGKAT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

const STATUS_FILTERS: { key: '' | AgendaStatus; label: string }[] = [
  { key: 'berjalan', label: 'Berjalan' },
  { key: '', label: 'Lihat Semua' },
  { key: 'draft', label: 'Draft' },
  { key: 'selesai', label: 'Selesai' },
  { key: 'batal', label: 'Batal' },
];

export function statusBadgeStyle(status: AgendaStatus) {
  switch (status) {
    case 'berjalan':
      return {
        bg: COLORS.hijau100,
        text: COLORS.hijau800,
        accent: COLORS.hijau700,
        label: 'Berjalan',
      };
    case 'draft':
      return {
        bg: COLORS.emas100,
        text: COLORS.emas800,
        accent: COLORS.emas400,
        label: 'Draft',
      };
    case 'selesai':
      return {
        bg: '#e3ece6',
        text: '#245236',
        accent: '#64748b',
        label: 'Selesai',
      };
    case 'batal':
      return {
        bg: COLORS.bahaya100,
        text: COLORS.bahaya,
        accent: COLORS.bahaya,
        label: 'Batal',
      };
    default:
      return {
        bg: COLORS.emas100,
        text: COLORS.emas800,
        accent: COLORS.emas400,
        label: 'Draft',
      };
  }
}

function getDateBadge(item: AgendaFullItem): { day: string; month: string } {
  if (item.mulai_date) {
    const parts = item.mulai_date.split('-');
    if (parts.length === 3) {
      const mIdx = Math.max(0, Number(parts[1]) - 1);
      return {
        day: parts[2],
        month: BULAN_SHORT[mIdx] ?? 'AGD',
      };
    }
  }
  const match = item.mulai_formatted?.match(/^(\d{2})-(\d{2})-/);
  if (match) {
    const mIdx = Math.max(0, Number(match[2]) - 1);
    return {
      day: match[1],
      month: BULAN_SHORT[mIdx] ?? 'AGD',
    };
  }
  return { day: '--', month: 'AGD' };
}

function EmptyAgendaSvg() {
  return (
    <Svg width={118} height={96} viewBox="0 0 118 96">
      <Circle cx={59} cy={48} r={42} fill="#e6f0e8" />
      <Rect
        x={29}
        y={23}
        width={60}
        height={52}
        rx={12}
        fill="#ffffff"
        stroke="#c9d8cd"
        strokeWidth={2}
      />
      <Rect x={29} y={23} width={60} height={15} rx={10} fill="#14532d" opacity={0.18} />
      <Rect x={41} y={17} width={6} height={11} rx={3} fill="#14532d" />
      <Rect x={71} y={17} width={6} height={11} rx={3} fill="#14532d" />
      <Circle cx={45} cy={52} r={4} fill="#c9d8cd" />
      <Circle cx={59} cy={52} r={4} fill="#c9d8cd" />
      <Circle cx={73} cy={52} r={4} fill="#f2c14e" />
      <Circle cx={45} cy={64} r={4} fill="#c9d8cd" />
      <Circle cx={59} cy={64} r={4} fill="#14532d" opacity={0.35} />
    </Svg>
  );
}

export function AgendaScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();
  const canEditAgenda =
    user?.role === 'admin_super' || Boolean(user?.permissions?.agenda);
  const now = new Date();

  const [viewMode, setViewMode] = useState<'daftar' | 'kalender'>('daftar');
  const [bulan, setBulan] = useState(now.getMonth() + 1);
  const [tahun, setTahun] = useState(now.getFullYear());
  const [selectedDate, setSelectedDate] = useState<string | null>(null);

  const [items, setItems] = useState<AgendaFullItem[]>([]);
  const [agendasBulan, setAgendasBulan] = useState<AgendaFullItem[]>([]);
  const [agendasBesok, setAgendasBesok] = useState<AgendaFullItem[]>([]);
  const [stats, setStats] = useState({ total: 0, draft: 0, rencana: 0, berjalan: 0, selesai: 0 });

  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<'' | AgendaStatus>('berjalan');
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [refreshing, setRefreshing] = useState(false);

  const loadData = useCallback(
    async (targetPage: number, mode: 'initial' | 'refresh' | 'more') => {
      if (mode === 'more') setLoadingMore(true);
      else if (mode === 'refresh') setRefreshing(true);
      else setLoading(true);

      try {
        const params = new URLSearchParams();
        params.set('page', String(targetPage));
        params.set('per_page', '15');
        params.set('bulan', String(bulan));
        params.set('tahun', String(tahun));
        if (appliedSearch) params.set('q', appliedSearch);
        if (statusFilter) params.set('status', statusFilter);

        const res = await apiRequest<AgendaListResponse>(`/agenda?${params.toString()}`);
        setItems((prev) => (targetPage === 1 ? res.agendas : [...prev, ...res.agendas]));
        setAgendasBulan(res.agendas_bulan);
        setAgendasBesok(res.agendas_besok);
        setPage(res.meta.current_page);
        setLastPage(res.meta.last_page);
        setStats({
          ...res.statistik,
          draft: res.statistik.draft ?? 0,
        });
        if (targetPage === 1) {
          void syncAgendaH1Reminders([
            ...res.agendas_bulan,
            ...res.agendas_besok,
          ]);
        }
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat daftar agenda.');
      } finally {
        setLoading(false);
        setRefreshing(false);
        setLoadingMore(false);
      }
    },
    [appliedSearch, statusFilter, bulan, tahun]
  );

  useFocusEffect(
    useCallback(() => {
      void loadData(1, 'initial');
    }, [loadData])
  );

  useEffect(() => {
    const t = setTimeout(() => setAppliedSearch(search.trim()), 350);
    return () => clearTimeout(t);
  }, [search]);

  const changeMonth = (delta: number) => {
    let nextMonth = bulan + delta;
    let nextYear = tahun;
    if (nextMonth < 1) {
      nextMonth = 12;
      nextYear -= 1;
    } else if (nextMonth > 12) {
      nextMonth = 1;
      nextYear += 1;
    }
    setBulan(nextMonth);
    setTahun(nextYear);
    setSelectedDate(null);
  };

  const todayStr = useMemo(() => {
    const d = new Date();
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }, []);

  const jumpToToday = () => {
    const d = new Date();
    setBulan(d.getMonth() + 1);
    setTahun(d.getFullYear());
    setSelectedDate(todayStr);
  };

  const eventsByDate = useMemo(() => {
    const map: Record<string, AgendaFullItem[]> = {};
    for (const ag of agendasBulan) {
      if (!ag.mulai_date) continue;
      if (!map[ag.mulai_date]) map[ag.mulai_date] = [];
      map[ag.mulai_date].push(ag);
    }
    return map;
  }, [agendasBulan]);

  const calendarCells = useMemo(() => {
    const firstDay = new Date(tahun, bulan - 1, 1).getDay();
    const daysInMonth = new Date(tahun, bulan, 0).getDate();
    const cells: { day: number | null; dateStr: string | null }[] = [];

    for (let i = 0; i < firstDay; i += 1) {
      cells.push({ day: null, dateStr: null });
    }
    for (let d = 1; d <= daysInMonth; d += 1) {
      const mm = String(bulan).padStart(2, '0');
      const dd = String(d).padStart(2, '0');
      cells.push({ day: d, dateStr: `${tahun}-${mm}-${dd}` });
    }
    while (cells.length % 7 !== 0) {
      cells.push({ day: null, dateStr: null });
    }
    return cells;
  }, [bulan, tahun]);

  const calendarDisplayItems = useMemo(() => {
    if (selectedDate) {
      return eventsByDate[selectedDate] ?? [];
    }
    return agendasBulan;
  }, [agendasBulan, eventsByDate, selectedDate]);

  const renderAgendaCard = (item: AgendaFullItem) => {
    const badge = statusBadgeStyle(item.status);
    const dateBox = getDateBadge(item);
    return (
      <TouchableOpacity
        key={item.id}
        style={styles.card}
        onPress={() => navigation.navigate('AgendaDetail', { id: item.id })}
        activeOpacity={0.78}
      >
        {/* Event Date Block */}
        <View style={[styles.dateBox, { borderLeftColor: badge.accent }]}>
          <Text style={styles.dateBoxDay}>{dateBox.day}</Text>
          <Text style={styles.dateBoxMonth}>{dateBox.month}</Text>
        </View>

        <View style={styles.cardContent}>
          <View style={styles.cardTop}>
            <Text style={styles.cardTitle} numberOfLines={1}>
              {item.judul}
            </Text>
            <View style={[styles.badge, { backgroundColor: badge.bg }]}>
              <Text style={[styles.badgeText, { color: badge.text }]}>
                {badge.label}
              </Text>
            </View>
          </View>

          <View style={styles.metaRow}>
            <Clock size={12} color={COLORS.tintaLembut} strokeWidth={1.9} />
            <Text style={styles.metaText} numberOfLines={1}>
              {item.mulai_formatted}
              {item.lokasi ? ` • ${item.lokasi}` : ''}
            </Text>
          </View>
        </View>

        <ChevronRight size={16} color={COLORS.tintaLembut} />
      </TouchableOpacity>
    );
  };

  return (
    <View style={styles.container}>
      {/* Header Gradien Zamrud */}
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[
          styles.headerGradient,
          { paddingTop: Math.max(insets.top + 12, 46) },
        ]}
      >
        <View style={styles.decorCircle1} />
        <View style={styles.decorCircle2} />

        <View style={styles.headerTopRow}>
          <View style={styles.headerBadge}>
            <CalendarIcon size={19} color={COLORS.emas400} strokeWidth={2.2} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.headerTitle}>Agenda Kegiatan</Text>
            <Text style={styles.headerSub}>
              {NAMA_BULAN[bulan - 1]} {tahun}
            </Text>
          </View>

          <View style={styles.modeToggle}>
            <TouchableOpacity
              style={[styles.modeBtn, viewMode === 'daftar' && styles.modeBtnActive]}
              onPress={() => setViewMode('daftar')}
              activeOpacity={0.85}
            >
              <List
                size={14}
                color={viewMode === 'daftar' ? COLORS.hijau800 : COLORS.putih}
                strokeWidth={2.2}
              />
              <Text
                style={[
                  styles.modeBtnText,
                  viewMode === 'daftar' && styles.modeBtnTextActive,
                ]}
              >
                Daftar
              </Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.modeBtn, viewMode === 'kalender' && styles.modeBtnActive]}
              onPress={() => setViewMode('kalender')}
              activeOpacity={0.85}
            >
              <CalendarIcon
                size={14}
                color={viewMode === 'kalender' ? COLORS.hijau800 : COLORS.putih}
                strokeWidth={2.2}
              />
              <Text
                style={[
                  styles.modeBtnText,
                  viewMode === 'kalender' && styles.modeBtnTextActive,
                ]}
              >
                Kalender
              </Text>
            </TouchableOpacity>
          </View>
        </View>
      </LinearGradient>

      {/* Kartu Ringkasan 3 Metrik */}
      <View style={styles.topOverlap}>
        <View style={styles.summaryBar}>
          <TouchableOpacity
            style={[
              styles.summaryCell,
              statusFilter === '' && styles.summaryCellActive,
            ]}
            onPress={() => setStatusFilter('')}
            activeOpacity={0.75}
          >
            <AnimatedNumber
              value={stats.total}
              duration={800}
              style={styles.summaryNum}
            />
            <Text style={styles.summaryLabel}>Total Agenda</Text>
          </TouchableOpacity>

          <View style={styles.summaryDivider} />

          <TouchableOpacity
            style={[
              styles.summaryCell,
              statusFilter === 'berjalan' && styles.summaryCellActive,
            ]}
            onPress={() =>
              setStatusFilter((prev) => (prev === 'berjalan' ? '' : 'berjalan'))
            }
            activeOpacity={0.75}
          >
            <AnimatedNumber
              value={stats.berjalan}
              duration={800}
              style={[styles.summaryNum, { color: COLORS.hijau800 }]}
            />
            <Text style={styles.summaryLabel}>Berjalan</Text>
          </TouchableOpacity>

          <View style={styles.summaryDivider} />

          <TouchableOpacity
            style={[
              styles.summaryCell,
              statusFilter === 'draft' && styles.summaryCellGold,
            ]}
            onPress={() =>
              setStatusFilter((prev) => (prev === 'draft' ? '' : 'draft'))
            }
            activeOpacity={0.75}
          >
            <AnimatedNumber
              value={stats.draft}
              duration={800}
              style={[styles.summaryNum, { color: COLORS.emas800 }]}
            />
            <Text style={styles.summaryLabel}>Draft</Text>
          </TouchableOpacity>
        </View>

        {agendasBesok.length > 0 ? (
          <TouchableOpacity
            style={styles.h1Banner}
            onPress={() =>
              navigation.navigate('AgendaDetail', { id: agendasBesok[0].id })
            }
            activeOpacity={0.82}
          >
            <View style={styles.h1IconBox}>
              <BellRing size={16} color={COLORS.emas800} strokeWidth={2.2} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.h1Title}>
                Pengingat H-1: {agendasBesok.length} Agenda Besok
              </Text>
              <Text style={styles.h1Desc} numberOfLines={1}>
                {agendasBesok[0].judul} ({agendasBesok[0].mulai_formatted})
              </Text>
            </View>
            <ChevronRight size={17} color={COLORS.emas800} />
          </TouchableOpacity>
        ) : null}
      </View>

      {viewMode === 'daftar' ? (
        <>
          <View style={styles.filterSection}>
            <View style={styles.searchBox}>
              <Search size={16} color={COLORS.tintaLembut} strokeWidth={2} />
              <TextInput
                style={styles.searchInput}
                value={search}
                onChangeText={setSearch}
                placeholder="Cari judul atau lokasi agenda..."
                placeholderTextColor={COLORS.tintaLembut}
                returnKeyType="search"
              />
              {search ? (
                <TouchableOpacity
                  onPress={() => setSearch('')}
                  style={styles.clearBtn}
                >
                  <X size={14} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              ) : null}
            </View>

            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={styles.chipsRow}
            >
              {STATUS_FILTERS.map((opt) => {
                const active = statusFilter === opt.key;
                return (
                  <TouchableOpacity
                    key={opt.key || 'all'}
                    style={[styles.chip, active && styles.chipActive]}
                    onPress={() => setStatusFilter(opt.key)}
                    activeOpacity={0.8}
                  >
                    <Text style={[styles.chipText, active && styles.chipTextActive]}>
                      {opt.label}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </ScrollView>
          </View>

          {loading && items.length === 0 ? (
            <View style={styles.centerBox}>
              <ActivityIndicator size="large" color={COLORS.hijau800} />
              <Text style={styles.loadingText}>Memuat daftar agenda...</Text>
            </View>
          ) : (
            <FlatList
              data={items}
              keyExtractor={(item) => String(item.id)}
              contentContainerStyle={
                items.length === 0 ? styles.emptyContainer : styles.listContent
              }
              refreshControl={
                <RefreshControl
                  refreshing={refreshing}
                  onRefresh={() => void loadData(1, 'refresh')}
                  colors={[COLORS.hijau800]}
                  tintColor={COLORS.hijau800}
                />
              }
              onEndReached={() => {
                if (!loadingMore && page < lastPage) {
                  void loadData(page + 1, 'more');
                }
              }}
              onEndReachedThreshold={0.3}
              ListFooterComponent={
                loadingMore ? (
                  <ActivityIndicator
                    style={{ marginVertical: 14 }}
                    color={COLORS.hijau800}
                  />
                ) : undefined
              }
              ListEmptyComponent={
                <View style={styles.emptyBox}>
                  <EmptyAgendaSvg />
                  <Text style={styles.emptyTitle}>Belum Ada Agenda</Text>
                  <Text style={styles.emptyDesc}>
                    {appliedSearch || statusFilter
                      ? 'Tidak ditemukan agenda yang sesuai pencarian atau filter saat ini.'
                      : 'Ketuk tombol + di kanan bawah untuk menambahkan jadwal kegiatan baru.'}
                  </Text>
                  {appliedSearch || statusFilter ? (
                    <TouchableOpacity
                      style={styles.resetEmptyBtn}
                      onPress={() => {
                        setSearch('');
                        setAppliedSearch('');
                        setStatusFilter('');
                      }}
                    >
                      <Text style={styles.resetEmptyText}>Reset Filter</Text>
                    </TouchableOpacity>
                  ) : null}
                </View>
              }
              renderItem={({ item }) => renderAgendaCard(item)}
            />
          )}
        </>
      ) : (
        <ScrollView
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.calendarScroll}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadData(1, 'refresh')}
              colors={[COLORS.hijau800]}
              tintColor={COLORS.hijau800}
            />
          }
        >
          <View style={styles.calendarCard}>
            <View style={styles.calHeader}>
              <TouchableOpacity
                style={styles.calNavBtn}
                onPress={() => changeMonth(-1)}
              >
                <ChevronLeft size={19} color={COLORS.hijau800} />
              </TouchableOpacity>

              <View style={styles.calTitleCenter}>
                <Text style={styles.calMonthTitle}>
                  {NAMA_BULAN[bulan - 1]} {tahun}
                </Text>
                <TouchableOpacity onPress={jumpToToday} style={styles.todayPill}>
                  <Text style={styles.todayPillText}>Hari Ini</Text>
                </TouchableOpacity>
              </View>

              <TouchableOpacity
                style={styles.calNavBtn}
                onPress={() => changeMonth(1)}
              >
                <ChevronRight size={19} color={COLORS.hijau800} />
              </TouchableOpacity>
            </View>

            <View style={styles.weekRow}>
              {HARI_SINGKAT.map((h) => (
                <Text key={h} style={styles.weekText}>
                  {h}
                </Text>
              ))}
            </View>

            <View style={styles.daysGrid}>
              {calendarCells.map((cell, idx) => {
                if (!cell.day || !cell.dateStr) {
                  return <View key={`empty-${idx}`} style={styles.dayCell} />;
                }
                const dayEvents = eventsByDate[cell.dateStr] ?? [];
                const isSelected = selectedDate === cell.dateStr;
                const isToday = cell.dateStr === todayStr;

                return (
                  <TouchableOpacity
                    key={cell.dateStr}
                    style={[
                      styles.dayCell,
                      isToday && !isSelected && styles.dayCellToday,
                      isSelected && styles.dayCellSelected,
                    ]}
                    onPress={() =>
                      setSelectedDate((prev) =>
                        prev === cell.dateStr ? null : cell.dateStr
                      )
                    }
                    activeOpacity={0.75}
                  >
                    <Text
                      style={[
                        styles.dayNum,
                        isToday && !isSelected && styles.dayNumToday,
                        isSelected && styles.dayNumSelected,
                      ]}
                    >
                      {cell.day}
                    </Text>
                    {dayEvents.length > 0 ? (
                      <View style={styles.dotsRow}>
                        {dayEvents.slice(0, 3).map((ev) => (
                          <View
                            key={ev.id}
                            style={[
                              styles.eventDot,
                              {
                                backgroundColor: isSelected
                                  ? COLORS.emas400
                                  : statusBadgeStyle(ev.status).accent,
                              },
                            ]}
                          />
                        ))}
                      </View>
                    ) : null}
                  </TouchableOpacity>
                );
              })}
            </View>
          </View>

          <View style={styles.calListHeader}>
            <Text style={styles.calListTitle}>
              {selectedDate
                ? `Agenda ${selectedDate.split('-').reverse().join('-')}`
                : `Semua Agenda ${NAMA_BULAN[bulan - 1]}`}
            </Text>
            {selectedDate ? (
              <TouchableOpacity
                style={styles.resetDatePill}
                onPress={() => setSelectedDate(null)}
              >
                <Text style={styles.resetFilter}>Tampilkan Sebulan</Text>
              </TouchableOpacity>
            ) : null}
          </View>

          {calendarDisplayItems.length === 0 ? (
            <View style={styles.emptyCalCard}>
              <Text style={styles.emptyCalText}>
                Tidak ada jadwal kegiatan pada tanggal ini.
              </Text>
            </View>
          ) : (
            <View style={styles.calItemsWrap}>
              {calendarDisplayItems.map((item) => renderAgendaCard(item))}
            </View>
          )}
        </ScrollView>
      )}

      {/* Floating Action Button Tambah Agenda */}
      {canEditAgenda ? (
        <TouchableOpacity
          style={styles.fabWrap}
          onPress={() => navigation.navigate('AgendaForm')}
          activeOpacity={0.88}
        >
          <LinearGradient
            colors={[COLORS.hijau700, COLORS.hijau900]}
            style={styles.fabGradient}
          >
            <Plus size={24} color={COLORS.putih} strokeWidth={2.5} />
          </LinearGradient>
        </TouchableOpacity>
      ) : null}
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
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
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
    gap: 10,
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
  headerTitle: { color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  headerSub: { color: COLORS.hijau100, fontSize: 11, marginTop: 1 },
  modeToggle: {
    flexDirection: 'row',
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderRadius: 12,
    padding: 3,
    gap: 2,
  },
  modeBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 9,
    paddingVertical: 6,
    borderRadius: 9,
  },
  modeBtnActive: { backgroundColor: COLORS.putih },
  modeBtnText: { color: COLORS.putih, fontSize: 11, fontWeight: '700' },
  modeBtnTextActive: { color: COLORS.hijau800, fontWeight: '800' },
  topOverlap: {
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
    paddingVertical: 10,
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
    backgroundColor: COLORS.hijau50,
  },
  summaryCellGold: {
    backgroundColor: COLORS.emas100,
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
  h1Banner: {
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: '#f1d483',
    borderLeftWidth: 4,
    borderLeftColor: COLORS.emas400,
    borderRadius: 15,
    padding: 11,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  h1IconBox: {
    width: 34,
    height: 34,
    borderRadius: 11,
    backgroundColor: COLORS.putih,
    alignItems: 'center',
    justifyContent: 'center',
  },
  h1Title: { fontSize: 11.5, fontWeight: '800', color: COLORS.emas800 },
  h1Desc: { fontSize: 11, color: '#6b4c00', marginTop: 1 },
  filterSection: {
    paddingHorizontal: SPACING.md,
    paddingTop: 10,
    gap: 10,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.putih,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 12,
    height: 44,
    gap: 8,
    ...cardShadow,
  },
  searchInput: { flex: 1, fontSize: 12.5, color: COLORS.tinta },
  clearBtn: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: COLORS.hijau50,
    justifyContent: 'center',
    alignItems: 'center',
  },
  chipsRow: { gap: 8, paddingBottom: 4 },
  chip: {
    paddingHorizontal: 13,
    paddingVertical: 6.5,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 10 },
  loadingText: {
    color: COLORS.tintaLembut,
    fontSize: 12.5,
    fontWeight: '600',
  },
  listContent: {
    paddingHorizontal: SPACING.md,
    paddingTop: 10,
    paddingBottom: 92,
    gap: 10,
  },
  emptyContainer: {
    flexGrow: 1,
    justifyContent: 'center',
    paddingHorizontal: SPACING.xl,
  },
  emptyBox: { alignItems: 'center', gap: 8 },
  emptyTitle: {
    fontSize: 14,
    fontWeight: '800',
    color: COLORS.tinta,
    marginTop: 8,
  },
  emptyDesc: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    lineHeight: 19,
  },
  resetEmptyBtn: {
    marginTop: 8,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderRadius: RADIUS.full,
  },
  resetEmptyText: {
    color: COLORS.putih,
    fontSize: 11.5,
    fontWeight: '800',
  },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 11,
    ...cardShadow,
  },
  dateBox: {
    width: 50,
    paddingVertical: 9,
    borderRadius: 13,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderLeftWidth: 3.5,
    alignItems: 'center',
    justifyContent: 'center',
  },
  dateBoxDay: {
    fontSize: 16.5,
    fontWeight: '800',
    color: COLORS.tinta,
    lineHeight: 21,
  },
  dateBoxMonth: {
    fontSize: 10,
    fontWeight: '800',
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  cardContent: { flex: 1, gap: 5 },
  cardTop: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: 8,
  },
  cardTitle: {
    flex: 1,
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.tinta,
    lineHeight: 19,
  },
  badge: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  badgeText: { fontSize: 10, fontWeight: '800' },
  metaRow: { flexDirection: 'row', alignItems: 'center', gap: 5 },
  metaFooterRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
  },
  metaChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    maxWidth: '48%',
  },
  metaText: { fontSize: 11, color: COLORS.tintaLembut, fontWeight: '600', flexShrink: 1 },
  calendarScroll: {
    paddingHorizontal: SPACING.md,
    paddingTop: 12,
    paddingBottom: 92,
    gap: 14,
  },
  calendarCard: {
    backgroundColor: COLORS.putih,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    ...cardShadow,
  },
  calHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 12,
  },
  calNavBtn: {
    width: 36,
    height: 36,
    borderRadius: 11,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    alignItems: 'center',
    justifyContent: 'center',
  },
  calTitleCenter: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  calMonthTitle: { fontSize: 14, fontWeight: '800', color: COLORS.tinta },
  todayPill: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  todayPillText: {
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  weekRow: { flexDirection: 'row', marginBottom: 6 },
  weekText: {
    flex: 1,
    textAlign: 'center',
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  daysGrid: { flexDirection: 'row', flexWrap: 'wrap' },
  dayCell: {
    width: `${100 / 7}%`,
    aspectRatio: 1,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: 12,
  },
  dayCellToday: {
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: COLORS.emas400,
  },
  dayCellSelected: { backgroundColor: COLORS.hijau800 },
  dayNum: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta },
  dayNumToday: { color: COLORS.emas800, fontWeight: '800' },
  dayNumSelected: { color: COLORS.putih, fontWeight: '800' },
  dotsRow: {
    flexDirection: 'row',
    gap: 2.5,
    marginTop: 2,
  },
  eventDot: {
    width: 5,
    height: 5,
    borderRadius: 2.5,
  },
  calListHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  calListTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  resetDatePill: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  resetFilter: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  emptyCalCard: {
    backgroundColor: COLORS.putih,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    alignItems: 'center',
  },
  emptyCalText: { fontSize: 12, color: COLORS.tintaLembut },
  calItemsWrap: { gap: 10 },
  fabWrap: {
    position: 'absolute',
    right: 18,
    bottom: 20,
    width: 56,
    height: 56,
    borderRadius: 18,
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.25,
    shadowRadius: 10,
    elevation: 7,
    overflow: 'hidden',
  },
  fabGradient: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
});
