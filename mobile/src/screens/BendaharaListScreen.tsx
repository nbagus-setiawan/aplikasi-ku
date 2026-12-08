import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { AnimatedNumber, formatRupiah } from '../components/AnimatedNumber';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowDownLeft,
  ArrowLeft,
  ArrowUpRight,
  BarChart3,
  Check,
  ChevronDown,
  FileDown,
  Lock,
  LockOpen,
  Plus,
  Search,
  Wallet,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest, downloadAndSharePdf } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  BendaharaListResponse,
  KasJenis,
  KasTransaksiItem,
} from '../types/api';

type PeriodeTipe = 'semua' | 'bulan' | 'tahun';

const PERIODE_OPTIONS: { key: PeriodeTipe; label: string }[] = [
  { key: 'semua', label: 'Semua Periode' },
  { key: 'bulan', label: 'Per Bulan' },
  { key: 'tahun', label: 'Per Tahun' },
];

const JENIS_TABS: { key: '' | KasJenis; label: string }[] = [
  { key: '', label: 'Semua' },
  { key: 'debit', label: 'Debit' },
  { key: 'kredit', label: 'Kredit' },
];

export function BendaharaListScreen() {
  const { user } = useAuth();
  const canManageBendahara =
    user?.role === 'admin_super' || Boolean(user?.permissions?.bendahara);
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [items, setItems] = useState<KasTransaksiItem[]>([]);
  const [ringkasan, setRingkasan] = useState<BendaharaListResponse['ringkasan'] | null>(null);
  const [filterInfo, setFilterInfo] = useState<BendaharaListResponse['filter'] | null>(null);
  const [options, setOptions] = useState<BendaharaListResponse['options'] | null>(null);

  const [filterTipe, setFilterTipe] = useState<PeriodeTipe>('semua');
  const [filterBulan, setFilterBulan] = useState<string>('');
  const [filterTahun, setFilterTahun] = useState<string>('');
  const [jenisFilter, setJenisFilter] = useState<'' | KasJenis>('');
  const [openDrop, setOpenDrop] = useState<'periode' | 'sub' | null>(null);
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');

  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [togglingLock, setTogglingLock] = useState(false);
  const [downloadingPdf, setDownloadingPdf] = useState(false);

  const buildFilterParams = useCallback(() => {
    const params = new URLSearchParams();
    params.set('filter_tipe', filterTipe);
    if (filterTipe === 'bulan' && filterBulan) params.set('filter_bulan', filterBulan);
    if (filterTipe === 'tahun' && filterTahun) params.set('filter_tahun', filterTahun);
    if (jenisFilter) params.set('jenis', jenisFilter);
    if (appliedSearch) params.set('q', appliedSearch);
    return params;
  }, [appliedSearch, filterBulan, filterTahun, filterTipe, jenisFilter]);

  const loadData = useCallback(
    async (targetPage: number, mode: 'initial' | 'refresh' | 'more') => {
      if (mode === 'more') setLoadingMore(true);
      else if (mode === 'refresh') setRefreshing(true);
      else setLoading(true);

      try {
        const params = buildFilterParams();
        params.set('page', String(targetPage));
        params.set('per_page', '20');

        const res = await apiRequest<BendaharaListResponse>(
          `/bendahara?${params.toString()}`
        );
        setItems((prev) =>
          targetPage === 1 ? res.transaksis : [...prev, ...res.transaksis]
        );
        setRingkasan(res.ringkasan);
        setFilterInfo(res.filter);
        setOptions(res.options);
        setPage(res.meta.current_page);
        setLastPage(res.meta.last_page);

        if (filterTipe === 'bulan' && !filterBulan && res.filter.filter_bulan) {
          setFilterBulan(res.filter.filter_bulan);
        }
        if (filterTipe === 'tahun' && !filterTahun && res.filter.filter_tahun) {
          setFilterTahun(res.filter.filter_tahun);
        }
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat buku kas.');
      } finally {
        setLoading(false);
        setRefreshing(false);
        setLoadingMore(false);
      }
    },
    [buildFilterParams, filterBulan, filterTahun, filterTipe]
  );

  const handleDownloadPdf = async () => {
    setDownloadingPdf(true);
    try {
      const qs = buildFilterParams().toString();
      await downloadAndSharePdf(`/bendahara/cetak?${qs}`, 'buku-kas.pdf');
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh PDF', err?.message || 'PDF gagal diunduh.');
    } finally {
      setDownloadingPdf(false);
    }
  };

  useFocusEffect(
    useCallback(() => {
      void loadData(1, 'initial');
    }, [loadData])
  );

  useEffect(() => {
    const t = setTimeout(() => setAppliedSearch(search.trim()), 350);
    return () => clearTimeout(t);
  }, [search]);

  const handleToggleTutupBuku = () => {
    const targetBulan = filterInfo?.filter_bulan || filterBulan;
    if (!targetBulan) return;

    const currentlyClosed = Boolean(filterInfo?.is_tutup_buku);
    Alert.alert(
      currentlyClosed ? 'Buka Kunci?' : 'Tutup Buku?',
      currentlyClosed
        ? `Buka kunci ${targetBulan}?`
        : `Kunci transaksi ${targetBulan}?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: currentlyClosed ? 'Buka' : 'Tutup Buku',
          style: currentlyClosed ? 'default' : 'destructive',
          onPress: () => {
            void (async () => {
              setTogglingLock(true);
              try {
                const res = await apiRequest<{ message: string }>(
                  currentlyClosed ? '/bendahara/buka-kunci' : '/bendahara/tutup-buku',
                  {
                    method: 'POST',
                    body: { tahun_bulan: targetBulan },
                  }
                );
                Alert.alert('Berhasil', res.message);
                void loadData(1, 'refresh');
              } catch (err) {
                Alert.alert(
                  'Gagal',
                  err instanceof ApiError ? err.message : 'Operasi gagal.'
                );
              } finally {
                setTogglingLock(false);
              }
            })();
          },
        },
      ]
    );
  };

  const activePeriodeLabel =
    PERIODE_OPTIONS.find((p) => p.key === filterTipe)?.label || 'Semua Periode';
  const activeSubLabel =
    filterTipe === 'bulan'
      ? options?.bulan_tersedia.find(
          (b) => b.ym === (filterInfo?.filter_bulan || filterBulan)
        )?.nama_bulan ||
        filterInfo?.filter_bulan ||
        'Bulan'
      : filterInfo?.filter_tahun || filterTahun || 'Tahun';

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Buku Kas</Text>
          <Text style={styles.appbarSub} numberOfLines={1}>
            {ringkasan?.label_periode || 'Memuat...'}
          </Text>
        </View>
      </View>

      <FlatList
        data={items}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => void loadData(1, 'refresh')}
            colors={[COLORS.hijau800]}
          />
        }
        onEndReached={() => {
          if (!loadingMore && page < lastPage) {
            void loadData(page + 1, 'more');
          }
        }}
        onEndReachedThreshold={0.3}
        ListHeaderComponent={
          <View style={styles.headerBlock}>
            <View style={styles.saldoCard}>
              <Text style={styles.saldoLabel}>Saldo Kas</Text>
              <AnimatedNumber
                value={ringkasan?.saldo_kas ?? 0}
                duration={1000}
                format={formatRupiah}
                style={styles.saldoValue}
                numberOfLines={1}
                adjustsFontSizeToFit
              />
              <View style={styles.saldoGrid}>
                <View style={styles.saldoBox}>
                  <Text style={styles.saldoBoxLabel}>Debit</Text>
                  <AnimatedNumber
                    value={ringkasan?.total_debit ?? 0}
                    duration={950}
                    format={formatRupiah}
                    style={[styles.saldoBoxVal, { color: '#a7f3d0' }]}
                    numberOfLines={1}
                    adjustsFontSizeToFit
                  />
                </View>
                <View style={styles.saldoBox}>
                  <Text style={styles.saldoBoxLabel}>Kredit</Text>
                  <AnimatedNumber
                    value={ringkasan?.total_kredit ?? 0}
                    duration={950}
                    format={formatRupiah}
                    style={[styles.saldoBoxVal, { color: '#fecaca' }]}
                    numberOfLines={1}
                    adjustsFontSizeToFit
                  />
                </View>
              </View>
              {filterTipe !== 'semua' && ringkasan ? (
                <View style={styles.saldoPeriodFoot}>
                  <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                    <Text style={styles.saldoFootText}>Awal: </Text>
                    <AnimatedNumber
                      value={ringkasan.saldo_awal ?? 0}
                      duration={900}
                      format={formatRupiah}
                      style={styles.saldoFootText}
                    />
                  </View>
                  <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                    <Text style={styles.saldoFootText}>Akhir: </Text>
                    <AnimatedNumber
                      value={ringkasan.saldo_akhir ?? 0}
                      duration={900}
                      format={formatRupiah}
                      style={styles.saldoFootText}
                    />
                  </View>
                </View>
              ) : null}
            </View>

            <View style={styles.actionRow}>
              <TouchableOpacity
                style={styles.actionBtnOutline}
                onPress={() => void handleDownloadPdf()}
                disabled={downloadingPdf}
                activeOpacity={0.8}
              >
                {downloadingPdf ? (
                  <ActivityIndicator size="small" color={COLORS.hijau800} />
                ) : (
                  <>
                    <FileDown size={16} color={COLORS.hijau800} />
                    <Text style={styles.actionBtnOutlineText}>Unduh PDF</Text>
                  </>
                )}
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.actionBtnSoft}
                onPress={() => navigation.navigate('LaporanKeuangan')}
                activeOpacity={0.8}
              >
                <BarChart3 size={16} color={COLORS.hijau800} />
                <Text style={styles.actionBtnSoftText}>Laporan</Text>
              </TouchableOpacity>
            </View>

            {filterTipe === 'bulan' && filterInfo?.filter_bulan ? (
              <View
                style={[
                  styles.lockBanner,
                  filterInfo.is_tutup_buku && styles.lockBannerClosed,
                ]}
              >
                <View style={{ flex: 1 }}>
                  <Text style={styles.lockTitle}>
                    {filterInfo.is_tutup_buku
                      ? `${filterInfo.filter_bulan} Terkunci`
                      : `${filterInfo.filter_bulan} Terbuka`}
                  </Text>
                  <Text style={styles.lockDesc}>
                    {filterInfo.is_tutup_buku
                      ? 'Buka kunci untuk mengubah.'
                      : 'Kunci setelah selesai.'}
                  </Text>
                </View>
                {canManageBendahara ? (
                  <TouchableOpacity
                    style={[
                      styles.lockActionBtn,
                      filterInfo.is_tutup_buku && styles.lockActionBtnOpen,
                    ]}
                    onPress={handleToggleTutupBuku}
                    disabled={togglingLock}
                  >
                    {togglingLock ? (
                      <ActivityIndicator size="small" color={COLORS.putih} />
                    ) : filterInfo.is_tutup_buku ? (
                      <>
                        <LockOpen size={14} color={COLORS.putih} />
                        <Text style={styles.lockActionText}>Buka</Text>
                      </>
                    ) : (
                      <>
                        <Lock size={14} color={COLORS.putih} />
                        <Text style={styles.lockActionText}>Tutup Buku</Text>
                      </>
                    )}
                  </TouchableOpacity>
                ) : null}
              </View>
            ) : null}

            <View style={styles.filterCard}>
              <View style={styles.searchBox}>
                <Search size={18} color={COLORS.tintaLembut} strokeWidth={1.8} />
                <TextInput
                  style={styles.searchInput}
                  value={search}
                  onChangeText={setSearch}
                  placeholder="Cari transaksi..."
                  placeholderTextColor={COLORS.tintaLembut}
                />
                {search ? (
                  <TouchableOpacity onPress={() => setSearch('')}>
                    <X size={18} color={COLORS.tintaLembut} />
                  </TouchableOpacity>
                ) : null}
              </View>

              <View style={styles.dropRow}>
                <TouchableOpacity
                  style={styles.filterDropdown}
                  onPress={() => setOpenDrop((p) => (p === 'periode' ? null : 'periode'))}
                >
                  <Text style={styles.filterDropText} numberOfLines={1}>
                    {activePeriodeLabel}
                  </Text>
                  <ChevronDown size={16} color={COLORS.hijau800} />
                </TouchableOpacity>

                {filterTipe !== 'semua' ? (
                  <TouchableOpacity
                    style={styles.filterDropdown}
                    onPress={() => setOpenDrop((p) => (p === 'sub' ? null : 'sub'))}
                  >
                    <Text style={styles.filterDropText} numberOfLines={1}>
                      {activeSubLabel}
                    </Text>
                    <ChevronDown size={16} color={COLORS.hijau800} />
                  </TouchableOpacity>
                ) : null}
              </View>

              {openDrop ? (
                <View style={styles.dropMenu}>
                  <ScrollView style={{ maxHeight: 200 }} nestedScrollEnabled>
                    {openDrop === 'periode'
                      ? PERIODE_OPTIONS.map((p) => (
                          <TouchableOpacity
                            key={p.key}
                            style={[styles.dropItem, filterTipe === p.key && styles.dropItemActive]}
                            onPress={() => {
                              setFilterTipe(p.key);
                              setOpenDrop(null);
                            }}
                          >
                            <Text style={styles.dropItemText}>{p.label}</Text>
                            {filterTipe === p.key ? (
                              <Check size={16} color={COLORS.hijau800} />
                            ) : null}
                          </TouchableOpacity>
                        ))
                      : filterTipe === 'bulan'
                        ? (options?.bulan_tersedia ?? []).map((b) => {
                            const selected = (filterInfo?.filter_bulan || filterBulan) === b.ym;
                            return (
                              <TouchableOpacity
                                key={b.ym}
                                style={[styles.dropItem, selected && styles.dropItemActive]}
                                onPress={() => {
                                  setFilterBulan(b.ym);
                                  setOpenDrop(null);
                                }}
                              >
                                <Text style={styles.dropItemText}>{b.nama_bulan}</Text>
                                {selected ? <Check size={16} color={COLORS.hijau800} /> : null}
                              </TouchableOpacity>
                            );
                          })
                        : (options?.tahun_tersedia ?? []).map((th) => {
                            const selected = (filterInfo?.filter_tahun || filterTahun) === th.tahun;
                            return (
                              <TouchableOpacity
                                key={th.tahun}
                                style={[styles.dropItem, selected && styles.dropItemActive]}
                                onPress={() => {
                                  setFilterTahun(th.tahun);
                                  setOpenDrop(null);
                                }}
                              >
                                <Text style={styles.dropItemText}>{th.tahun}</Text>
                                {selected ? <Check size={16} color={COLORS.hijau800} /> : null}
                              </TouchableOpacity>
                            );
                          })}
                  </ScrollView>
                </View>
              ) : null}

              <View style={styles.segmentRow}>
                {JENIS_TABS.map((j) => {
                  const active = jenisFilter === j.key;
                  return (
                    <TouchableOpacity
                      key={j.key || 'all-j'}
                      style={[styles.segmentBtn, active && styles.segmentBtnActive]}
                      onPress={() => setJenisFilter(j.key)}
                    >
                      <Text style={[styles.segmentText, active && styles.segmentTextActive]}>
                        {j.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>
            </View>
          </View>
        }
        ListFooterComponent={
          loadingMore ? (
            <ActivityIndicator style={{ marginVertical: 14 }} color={COLORS.hijau800} />
          ) : undefined
        }
        ListEmptyComponent={
          loading ? (
            <ActivityIndicator style={{ marginVertical: 32 }} color={COLORS.hijau800} />
          ) : (
            <View style={styles.emptyBox}>
              <View style={styles.emptyIcon}>
                <Wallet size={28} color={COLORS.hijau800} strokeWidth={1.8} />
              </View>
              <Text style={styles.emptyTitle}>Belum Ada Transaksi</Text>
              <Text style={styles.emptyDesc}>Ketuk + untuk tambah transaksi.</Text>
            </View>
          )
        }
        renderItem={({ item }) => {
          const isDebit = item.jenis === 'debit';
          return (
            <TouchableOpacity
              style={styles.txCard}
              onPress={() => navigation.navigate('BendaharaDetail', { id: item.id })}
              activeOpacity={0.75}
            >
              <View
                style={[
                  styles.txIconBox,
                  { backgroundColor: isDebit ? COLORS.hijau100 : COLORS.bahaya100 },
                ]}
              >
                {isDebit ? (
                  <ArrowDownLeft size={18} color={COLORS.hijau800} />
                ) : (
                  <ArrowUpRight size={18} color={COLORS.bahaya} />
                )}
              </View>

              <View style={{ flex: 1, gap: 2 }}>
                <Text style={styles.txKategori} numberOfLines={1}>
                  {item.kategori}
                </Text>
                <Text style={styles.txSub} numberOfLines={1}>
                  {item.kode_transaksi}
                </Text>
              </View>

              <Text
                style={[styles.txNominal, { color: isDebit ? COLORS.hijau800 : COLORS.bahaya }]}
              >
                {isDebit ? '+' : '-'} {item.nominal_formatted}
              </Text>
            </TouchableOpacity>
          );
        }}
      />

      {canManageBendahara ? (
        <TouchableOpacity
          style={[styles.fab, { bottom: Math.max(insets.bottom + 16, 24) }]}
          onPress={() => navigation.navigate('BendaharaForm')}
          activeOpacity={0.85}
        >
          <Plus size={24} color={COLORS.putih} strokeWidth={2.3} />
        </TouchableOpacity>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingBottom: 14,
    paddingHorizontal: SPACING.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  iconBtn: {
    width: 38,
    height: 38,
    borderRadius: 10,
    backgroundColor: 'rgba(255,255,255,0.14)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  appbarTitle: { color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  appbarSub: { color: COLORS.hijau100, fontSize: 11.5, marginTop: 2 },
  listContent: { padding: SPACING.md, paddingBottom: 96, gap: 10 },
  headerBlock: { gap: 10, marginBottom: 2 },
  saldoCard: {
    backgroundColor: COLORS.hijau800,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 6,
  },
  saldoLabel: { fontSize: 11.5, color: COLORS.hijau100, fontWeight: '600' },
  saldoValue: { fontSize: 24, fontWeight: '800', color: COLORS.putih },
  saldoGrid: { flexDirection: 'row', gap: 10, marginTop: 4 },
  saldoBox: {
    flex: 1,
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderRadius: RADIUS.md,
    padding: 10,
  },
  saldoBoxLabel: { fontSize: 11, color: COLORS.hijau100 },
  saldoBoxVal: { fontSize: 13, fontWeight: '800', marginTop: 2 },
  saldoPeriodFoot: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingTop: 8,
    marginTop: 2,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255,255,255,0.16)',
  },
  saldoFootText: { fontSize: 11, color: COLORS.hijau100, fontWeight: '600' },
  actionRow: { flexDirection: 'row', gap: 10 },
  actionBtnOutline: {
    flex: 1,
    height: 42,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
  },
  actionBtnOutlineText: { fontSize: 12, fontWeight: '800', color: COLORS.hijau800 },
  actionBtnSoft: {
    flex: 1,
    height: 42,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
  },
  actionBtnSoftText: { fontSize: 12, fontWeight: '800', color: COLORS.hijau800 },
  lockBanner: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 14,
    paddingVertical: 11,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  lockBannerClosed: {
    backgroundColor: COLORS.emas100,
    borderColor: '#e7cf85',
  },
  lockTitle: { fontSize: 12, fontWeight: '800', color: COLORS.tinta },
  lockDesc: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 1 },
  lockActionBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: RADIUS.md,
  },
  lockActionBtnOpen: { backgroundColor: COLORS.emas800 },
  lockActionText: { color: COLORS.putih, fontSize: 11.5, fontWeight: '800' },
  filterCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.sm,
    gap: 8,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    paddingHorizontal: 12,
    height: 42,
  },
  searchInput: { flex: 1, fontSize: 12.5, color: COLORS.tinta },
  dropRow: { flexDirection: 'row', gap: 8 },
  filterDropdown: {
    flex: 1,
    height: 38,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 6,
  },
  filterDropText: { flex: 1, fontSize: 11.5, fontWeight: '700', color: COLORS.tinta },
  dropMenu: {
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.putih,
    overflow: 'hidden',
  },
  dropItem: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f1f5f2',
  },
  dropItemActive: { backgroundColor: COLORS.hijau50 },
  dropItemText: { fontSize: 12, fontWeight: '600', color: COLORS.tinta },
  segmentRow: {
    flexDirection: 'row',
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    padding: 3,
    gap: 4,
  },
  segmentBtn: {
    flex: 1,
    height: 34,
    borderRadius: RADIUS.sm,
    alignItems: 'center',
    justifyContent: 'center',
  },
  segmentBtnActive: { backgroundColor: COLORS.hijau800 },
  segmentText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  segmentTextActive: { color: COLORS.putih },
  emptyBox: { alignItems: 'center', padding: SPACING.xl },
  emptyIcon: {
    width: 64,
    height: 64,
    borderRadius: 20,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
  },
  emptyTitle: { fontSize: 15, fontWeight: '800', color: COLORS.tinta },
  emptyDesc: {
    fontSize: 12.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginTop: 6,
  },
  txCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  txIconBox: {
    width: 42,
    height: 42,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  txTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },
  txKategori: { flex: 1, fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  txNominal: { fontSize: 13, fontWeight: '800' },
  txMid: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  txSub: { flex: 1, fontSize: 11.5, color: COLORS.tintaLembut },
  txIcons: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  txKet: { fontSize: 11.5, color: COLORS.tinta },
  fab: {
    position: 'absolute',
    right: 20,
    width: 56,
    height: 56,
    borderRadius: 18,
    backgroundColor: COLORS.hijau800,
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 6,
  },
});
