import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  Modal,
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
import {
  useFocusEffect,
  useNavigation,
  useRoute,
} from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Circle, Path, Rect } from 'react-native-svg';
import {
  ArrowLeft,
  ChevronRight,
  Plus,
  Search,
  SlidersHorizontal,
  UserCheck,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { PengurusItem, PengurusListResponse } from '../types/api';

const AKTIF_FILTERS: { key: '' | '1' | '0'; label: string }[] = [
  { key: '', label: 'Semua' },
  { key: '1', label: 'Aktif' },
  { key: '0', label: 'Nonaktif' },
];

function EmptyPengurusSvg() {
  return (
    <Svg width={120} height={96} viewBox="0 0 120 96">
      <Circle cx={60} cy={48} r={42} fill="#e6f0e8" />
      <Rect
        x={28}
        y={22}
        width={64}
        height={52}
        rx={14}
        fill="#ffffff"
        stroke="#c9d8cd"
        strokeWidth={2}
      />
      <Circle cx={48} cy={42} r={8} fill="#14532d" opacity={0.22} />
      <Path
        d="M36 62 C36 55 60 55 60 62"
        stroke="#14532d"
        strokeWidth={2.2}
        strokeLinecap="round"
        fill="none"
        opacity={0.35}
      />
      <Rect x={66} y={37} width={18} height={5} rx={2.5} fill="#c9d8cd" />
      <Rect x={66} y={47} width={14} height={5} rx={2.5} fill="#c9d8cd" />
      <Circle cx={88} cy={66} r={13} fill="#fdf1cc" stroke="#f2c14e" strokeWidth={2} />
      <Path
        d="M84 66 L92 66 M88 62 L88 70"
        stroke="#7a5200"
        strokeWidth={2.2}
        strokeLinecap="round"
      />
    </Svg>
  );
}

export function PengurusListScreen() {
  const { user } = useAuth();
  const canManagePengurus =
    user?.role === 'admin_super' || Boolean(user?.permissions?.pengurus);
  const navigation = useNavigation<any>();
  const route = useRoute();
  const insets = useSafeAreaInsets();
  const showBackBtn = route.name === 'PengurusList' && navigation.canGoBack();

  const [items, setItems] = useState<PengurusItem[]>([]);
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [aktifFilter, setAktifFilter] = useState<'' | '1' | '0'>('');
  const [periode, setPeriode] = useState('');
  const [listPeriode, setListPeriode] = useState<string[]>([]);
  const [totalAktif, setTotalAktif] = useState(0);
  const [totalSemua, setTotalSemua] = useState(0);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [refreshing, setRefreshing] = useState(false);

  const [filterModalVisible, setFilterModalVisible] = useState(false);
  const [draftPeriode, setDraftPeriode] = useState('');

  const fetchPengurus = useCallback(
    async (targetPage: number, mode: 'initial' | 'refresh' | 'more') => {
      if (mode === 'more') setLoadingMore(true);
      else if (mode === 'refresh') setRefreshing(true);
      else setLoading(true);

      try {
        const params = new URLSearchParams();
        params.set('page', String(targetPage));
        params.set('per_page', '15');
        if (appliedSearch) params.set('q', appliedSearch);
        if (aktifFilter !== '') params.set('is_aktif', aktifFilter);
        if (periode) params.set('periode', periode);

        const res = await apiRequest<PengurusListResponse>(
          `/pengurus?${params.toString()}`
        );
        setItems((prev) =>
          targetPage === 1 ? res.penguruses : [...prev, ...res.penguruses]
        );
        setPage(res.meta.current_page);
        setLastPage(res.meta.last_page);
        setListPeriode(res.filters.list_periode ?? []);
        setTotalAktif(res.ringkasan.total_aktif ?? 0);
        setTotalSemua(res.ringkasan.total_semua ?? 0);
      } catch (err: any) {
        Alert.alert(
          'Gagal Memuat',
          err?.message || 'Tidak dapat memuat daftar pengurus.'
        );
      } finally {
        setLoading(false);
        setRefreshing(false);
        setLoadingMore(false);
      }
    },
    [aktifFilter, appliedSearch, periode]
  );

  useFocusEffect(
    useCallback(() => {
      void fetchPengurus(1, 'initial');
    }, [fetchPengurus])
  );

  useEffect(() => {
    const timer = setTimeout(() => {
      setAppliedSearch(search.trim());
    }, 350);
    return () => clearTimeout(timer);
  }, [search]);

  const activeFilterCount = periode ? 1 : 0;
  const hasAnyFilter = Boolean(appliedSearch || aktifFilter !== '' || periode);
  const totalNonaktif = Math.max(totalSemua - totalAktif, 0);

  const openFilterModal = () => {
    setDraftPeriode(periode);
    setFilterModalVisible(true);
  };

  const applyFilterModal = () => {
    setPeriode(draftPeriode);
    setFilterModalVisible(false);
  };

  const resetAllFilters = () => {
    setSearch('');
    setAppliedSearch('');
    setAktifFilter('');
    setPeriode('');
    setDraftPeriode('');
  };

  return (
    <View style={styles.container}>
      {/* Header Gradien */}
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.headerGradient, { paddingTop: Math.max(insets.top + 12, 46) }]}
      >
        <View style={styles.decorCircle1} />
        <View style={styles.decorCircle2} />

        <View style={styles.headerRow}>
          {showBackBtn ? (
            <TouchableOpacity
              style={styles.headerIconBtn}
              onPress={() => navigation.goBack()}
            >
              <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
          ) : (
            <View style={styles.headerBadge}>
              <UserCheck size={19} color={COLORS.emas400} strokeWidth={2.2} />
            </View>
          )}

          <View style={styles.headerTextWrap}>
            <Text style={styles.headerTitle}>Data Pengurus</Text>
            <Text style={styles.headerSub}>Direktori pengurus pondok</Text>
          </View>
        </View>
      </LinearGradient>

      {/* Ringkasan & Pencarian */}
      <View style={styles.topOverlap}>
        <View style={styles.summaryBar}>
          <View style={styles.summaryCell}>
            <AnimatedNumber
              value={totalAktif}
              duration={850}
              style={[styles.summaryNum, { color: COLORS.hijau800 }]}
            />
            <Text style={styles.summaryLabel}>Aktif</Text>
          </View>
          <View style={styles.summaryDivider} />
          <View style={styles.summaryCell}>
            <AnimatedNumber
              value={totalNonaktif}
              duration={850}
              style={[styles.summaryNum, { color: COLORS.tintaLembut }]}
            />
            <Text style={styles.summaryLabel}>Nonaktif</Text>
          </View>
          <View style={styles.summaryDivider} />
          <View style={styles.summaryCell}>
            <AnimatedNumber
              value={totalSemua}
              duration={850}
              style={styles.summaryNum}
            />
            <Text style={styles.summaryLabel}>Total</Text>
          </View>
        </View>

        <View style={styles.searchRow}>
          <View style={styles.searchBox}>
            <Search size={16} color={COLORS.tintaLembut} strokeWidth={2} />
            <TextInput
              style={styles.searchInput}
              value={search}
              onChangeText={setSearch}
              placeholder="Cari nama, jabatan, divisi..."
              placeholderTextColor={COLORS.tintaLembut}
              returnKeyType="search"
            />
            {search ? (
              <TouchableOpacity
                onPress={() => setSearch('')}
                style={styles.clearBtn}
              >
                <X size={14} color={COLORS.tintaLembut} strokeWidth={2} />
              </TouchableOpacity>
            ) : null}
          </View>

          <TouchableOpacity
            style={[
              styles.filterBtn,
              activeFilterCount > 0 && styles.filterBtnActive,
            ]}
            onPress={openFilterModal}
            activeOpacity={0.82}
          >
            <SlidersHorizontal
              size={17}
              color={activeFilterCount > 0 ? COLORS.putih : COLORS.hijau800}
              strokeWidth={2}
            />
            {activeFilterCount > 0 ? (
              <View style={styles.filterBadge}>
                <Text style={styles.filterBadgeText}>{activeFilterCount}</Text>
              </View>
            ) : null}
          </TouchableOpacity>
        </View>
      </View>

      {/* Chip Status */}
      <View>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.chipsRow}
        >
          {AKTIF_FILTERS.map((opt) => {
            const active = aktifFilter === opt.key;
            return (
              <TouchableOpacity
                key={opt.key || 'all'}
                style={[styles.chip, active && styles.chipActive]}
                onPress={() => setAktifFilter(opt.key)}
                activeOpacity={0.8}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {opt.label}
                </Text>
              </TouchableOpacity>
            );
          })}

          {periode ? (
            <TouchableOpacity
              style={[styles.chip, styles.chipSubActive]}
              onPress={() => setPeriode('')}
            >
              <Text style={styles.chipSubActiveText}>Periode {periode} ×</Text>
            </TouchableOpacity>
          ) : null}
        </ScrollView>
      </View>

      {loading && items.length === 0 ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
          <Text style={styles.loadingText}>Memuat data pengurus...</Text>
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
              onRefresh={() => void fetchPengurus(1, 'refresh')}
              colors={[COLORS.hijau800]}
              tintColor={COLORS.hijau800}
            />
          }
          onEndReached={() => {
            if (!loadingMore && page < lastPage) {
              void fetchPengurus(page + 1, 'more');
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
              <EmptyPengurusSvg />
              <Text style={styles.emptyTitle}>Pengurus Tidak Ditemukan</Text>
              <Text style={styles.emptyDesc}>
                {hasAnyFilter
                  ? 'Tidak ada pengurus yang sesuai pencarian atau filter.'
                  : 'Ketuk tombol + untuk menambah pengurus.'}
              </Text>
              {hasAnyFilter ? (
                <TouchableOpacity
                  style={styles.resetEmptyBtn}
                  onPress={resetAllFilters}
                >
                  <Text style={styles.resetEmptyText}>Reset Filter</Text>
                </TouchableOpacity>
              ) : null}
            </View>
          }
          renderItem={({ item }) => (
            <TouchableOpacity
              style={styles.card}
              onPress={() =>
                navigation.navigate('PengurusDetail', { pengurusId: item.id })
              }
              activeOpacity={0.78}
            >
              <View style={styles.avatarWrap}>
                {item.foto_url ? (
                  <Image source={{ uri: item.foto_url }} style={styles.avatarImg} />
                ) : (
                  <View style={styles.avatarFallback}>
                    <Text style={styles.avatarFallbackText}>
                      {(item.nama?.trim()[0] || 'P').toUpperCase()}
                    </Text>
                  </View>
                )}
                <View
                  style={[
                    styles.statusDot,
                    { backgroundColor: item.is_aktif ? '#16a34a' : '#94a3b8' },
                  ]}
                />
              </View>

              <View style={styles.cardBody}>
                <View style={styles.cardTop}>
                  <Text style={styles.cardName} numberOfLines={1}>
                    {item.nama}
                  </Text>
                  <View
                    style={[
                      styles.badge,
                      item.is_aktif ? styles.badgeAktif : styles.badgeOther,
                    ]}
                  >
                    <Text
                      style={[
                        styles.badgeText,
                        item.is_aktif ? styles.badgeTextAktif : styles.badgeTextOther,
                      ]}
                    >
                      {item.is_aktif ? 'AKTIF' : 'NONAKTIF'}
                    </Text>
                  </View>
                </View>

                <Text style={styles.jabatanText} numberOfLines={1}>
                  {item.jabatan || '-'}
                </Text>
              </View>

              <ChevronRight size={17} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          )}
        />
      )}

      {/* FAB Tambah */}
      {canManagePengurus ? (
        <TouchableOpacity
          style={[styles.fabWrap, { bottom: Math.max(insets.bottom, 0) + 20 }]}
          onPress={() => navigation.navigate('PengurusForm', {})}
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

      {/* Modal Filter Periode */}
      <Modal
        visible={filterModalVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setFilterModalVisible(false)}
      >
        <View style={styles.modalBackdrop}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHandle} />
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Filter Periode</Text>
              <TouchableOpacity
                onPress={() => setFilterModalVisible(false)}
                style={styles.modalClose}
              >
                <X size={18} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={styles.modalSectionTitle}>Tahun Mulai</Text>
              <View style={styles.modalGrid}>
                <TouchableOpacity
                  style={[
                    styles.modalChip,
                    draftPeriode === '' && styles.modalChipActive,
                  ]}
                  onPress={() => setDraftPeriode('')}
                >
                  <Text
                    style={[
                      styles.modalChipText,
                      draftPeriode === '' && styles.modalChipTextActive,
                    ]}
                  >
                    Semua
                  </Text>
                </TouchableOpacity>
                {listPeriode.map((p) => {
                  const active = draftPeriode === p;
                  return (
                    <TouchableOpacity
                      key={`mp-${p}`}
                      style={[styles.modalChip, active && styles.modalChipActive]}
                      onPress={() => setDraftPeriode(p)}
                    >
                      <Text
                        style={[
                          styles.modalChipText,
                          active && styles.modalChipTextActive,
                        ]}
                      >
                        {p}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>
              {listPeriode.length === 0 ? (
                <Text style={styles.modalEmpty}>Belum ada data periode.</Text>
              ) : null}
            </ScrollView>

            <View style={styles.modalFooter}>
              <TouchableOpacity
                style={styles.modalResetBtn}
                onPress={() => setDraftPeriode('')}
              >
                <Text style={styles.modalResetText}>Reset</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.modalApplyBtn}
                onPress={applyFilterModal}
              >
                <Text style={styles.modalApplyText}>Terapkan</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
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
  headerRow: { flexDirection: 'row', alignItems: 'center', gap: 11 },
  headerIconBtn: {
    width: 40,
    height: 40,
    borderRadius: 13,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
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
  headerTextWrap: { flex: 1 },
  headerTitle: { fontSize: 17, fontWeight: '800', color: COLORS.putih },
  headerSub: { fontSize: 11, color: COLORS.hijau100, marginTop: 2 },
  topOverlap: { paddingHorizontal: SPACING.md, marginTop: -26, gap: 10 },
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
  summaryCell: { flex: 1, alignItems: 'center' },
  summaryNum: { fontSize: 16.5, fontWeight: '800', color: COLORS.tinta },
  summaryLabel: {
    fontSize: 10.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  summaryDivider: { width: 1, height: 28, backgroundColor: COLORS.garis },
  searchRow: { flexDirection: 'row', gap: 8, alignItems: 'center' },
  searchBox: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 14,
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
  filterBtn: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    justifyContent: 'center',
    alignItems: 'center',
    position: 'relative',
    ...cardShadow,
  },
  filterBtnActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  filterBadge: {
    position: 'absolute',
    top: -4,
    right: -4,
    minWidth: 17,
    height: 17,
    borderRadius: 8.5,
    backgroundColor: COLORS.emas400,
    borderWidth: 1.5,
    borderColor: COLORS.putih,
    justifyContent: 'center',
    alignItems: 'center',
    paddingHorizontal: 3,
  },
  filterBadgeText: { fontSize: 9.5, fontWeight: '800', color: COLORS.tinta },
  chipsRow: {
    paddingHorizontal: SPACING.md,
    paddingTop: 10,
    paddingBottom: 6,
    gap: 8,
  },
  chip: {
    paddingHorizontal: 13,
    paddingVertical: 6.5,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipSubActive: { backgroundColor: COLORS.emas100, borderColor: COLORS.emas400 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih, fontWeight: '700', fontSize: 11.5 },
  chipSubActiveText: { color: COLORS.emas800, fontWeight: '800', fontSize: 11.5 },
  centerBox: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 10 },
  loadingText: { color: COLORS.tintaLembut, fontSize: 12.5, fontWeight: '600' },
  listContent: {
    paddingHorizontal: SPACING.md,
    paddingTop: 8,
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
  resetEmptyText: { color: COLORS.putih, fontSize: 11.5, fontWeight: '800' },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 16,
    padding: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    ...cardShadow,
  },
  avatarWrap: { position: 'relative' },
  avatarImg: {
    width: 50,
    height: 50,
    borderRadius: 15,
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  avatarFallback: {
    width: 50,
    height: 50,
    borderRadius: 15,
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: '#cfe0d4',
    justifyContent: 'center',
    alignItems: 'center',
  },
  avatarFallbackText: { fontSize: 17, fontWeight: '800', color: COLORS.hijau800 },
  statusDot: {
    position: 'absolute',
    bottom: -2,
    right: -2,
    width: 12,
    height: 12,
    borderRadius: 6,
    borderWidth: 2,
    borderColor: COLORS.putih,
  },
  cardBody: { flex: 1, gap: 4 },
  cardTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  cardName: { flex: 1, fontSize: 14, fontWeight: '800', color: COLORS.tinta },
  jabatanRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    marginTop: 1,
  },
  jabatanText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.hijau800,
    flexShrink: 1,
  },
  divisiText: {
    fontSize: 11.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
    flexShrink: 1,
  },
  metaPillsRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
    marginTop: 5,
  },
  metaChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#f6faf7',
    borderWidth: 1,
    borderColor: '#e1ede4',
    borderRadius: RADIUS.full,
    paddingHorizontal: 8,
    paddingVertical: 3.5,
  },
  metaChipText: { fontSize: 10.5, fontWeight: '700', color: COLORS.tinta },
  badge: { paddingHorizontal: 8, paddingVertical: 2.5, borderRadius: RADIUS.full },
  badgeAktif: { backgroundColor: COLORS.hijau100 },
  badgeOther: { backgroundColor: '#f1f5f9' },
  badgeText: { fontSize: 9.5, fontWeight: '800' },
  badgeTextAktif: { color: COLORS.hijau800 },
  badgeTextOther: { color: COLORS.tintaLembut },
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
  fabGradient: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 61, 33, 0.45)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: COLORS.putih,
    borderTopLeftRadius: 26,
    borderTopRightRadius: 26,
    paddingHorizontal: SPACING.md,
    paddingTop: 10,
    paddingBottom: 24,
    maxHeight: '78%',
  },
  modalHandle: {
    width: 42,
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.garis,
    alignSelf: 'center',
    marginBottom: 12,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 14,
  },
  modalTitle: { fontSize: 15.5, fontWeight: '800', color: COLORS.tinta },
  modalClose: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: COLORS.hijau50,
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalSectionTitle: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.tinta,
    marginBottom: 8,
  },
  modalGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  modalChip: {
    paddingHorizontal: 13,
    paddingVertical: 8,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  modalChipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  modalChipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta },
  modalChipTextActive: { color: COLORS.putih },
  modalEmpty: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 10 },
  modalFooter: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 18,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  modalResetBtn: {
    flex: 1,
    height: 46,
    borderRadius: 13,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalResetText: { fontSize: 12.5, fontWeight: '800', color: COLORS.tintaLembut },
  modalApplyBtn: {
    flex: 2,
    height: 46,
    borderRadius: 13,
    backgroundColor: COLORS.hijau800,
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalApplyText: { fontSize: 12.5, fontWeight: '800', color: COLORS.putih },
});
