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
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  ChevronRight,
  Lock,
  Plus,
  Search,
  Send,
  ShieldCheck,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  SuratKeluarItem,
  SuratKeluarListResponse,
  SuratKeluarStatus,
} from '../types/api';

const STATUS_FILTERS: { key: '' | SuratKeluarStatus; label: string }[] = [
  { key: '', label: 'Semua' },
  { key: 'draft', label: 'Draft' },
  { key: 'final', label: 'Final' },
  { key: 'terkirim', label: 'Terkirim' },
];

export function SuratKeluarListScreen() {
  const { user } = useAuth();
  const canManageSuratKeluar =
    user?.role === 'admin_super' || Boolean(user?.permissions?.surat_keluar);
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [items, setItems] = useState<SuratKeluarItem[]>([]);
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<'' | SuratKeluarStatus>('');
  const [stats, setStats] = useState({ total: 0, draft: 0, final: 0, terkirim: 0 });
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
        if (appliedSearch) params.set('q', appliedSearch);
        if (statusFilter) params.set('status', statusFilter);

        const res = await apiRequest<SuratKeluarListResponse>(
          `/surat-keluar?${params.toString()}`
        );
        setItems((prev) =>
          targetPage === 1 ? res.surat_keluars : [...prev, ...res.surat_keluars]
        );
        setPage(res.meta.current_page);
        setLastPage(res.meta.last_page);
        setStats(res.statistik);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat surat keluar.');
      } finally {
        setLoading(false);
        setRefreshing(false);
        setLoadingMore(false);
      }
    },
    [appliedSearch, statusFilter]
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

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity
          style={styles.iconBtn}
          onPress={() => navigation.goBack()}
        >
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Surat Keluar</Text>
          <Text style={styles.appbarSub}>
            {stats.total} surat • {stats.draft} draft • {stats.final} final
          </Text>
        </View>
      </View>

      <View style={styles.filterSection}>
        <View style={styles.searchBox}>
          <Search size={18} color={COLORS.tintaLembut} strokeWidth={1.8} />
          <TextInput
            style={styles.searchInput}
            value={search}
            onChangeText={setSearch}
            placeholder="Cari no. surat, kode, tujuan, perihal..."
            placeholderTextColor={COLORS.tintaLembut}
          />
          {search ? (
            <TouchableOpacity onPress={() => setSearch('')}>
              <X size={18} color={COLORS.tintaLembut} />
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
              <ActivityIndicator style={{ marginVertical: 14 }} color={COLORS.hijau800} />
            ) : undefined
          }
          ListEmptyComponent={
            <View style={styles.emptyBox}>
              <View style={styles.emptyIcon}>
                <Send size={28} color={COLORS.hijau800} strokeWidth={1.8} />
              </View>
              <Text style={styles.emptyTitle}>Belum Ada Surat Keluar</Text>
              <Text style={styles.emptyDesc}>
                Ketuk tombol + untuk upload surat keluar.
              </Text>
            </View>
          }
          renderItem={({ item }) => {
            const isDraft = item.status === 'draft';
            return (
              <TouchableOpacity
                style={styles.card}
                onPress={() =>
                  navigation.navigate('SuratKeluarDetail', { id: item.id })
                }
                activeOpacity={0.75}
              >
                <View style={styles.cardBody}>
                  <View style={styles.cardTop}>
                    <View style={styles.noWrap}>
                      {item.is_locked ? (
                        <Lock size={13} color={COLORS.hijau800} strokeWidth={2.2} />
                      ) : null}
                      <Text style={styles.noSurat} numberOfLines={1}>
                        {item.no_surat}
                      </Text>
                    </View>
                    <View style={isDraft ? styles.badgeGold : styles.badgeGreen}>
                      <Text
                        style={
                          isDraft ? styles.badgeGoldText : styles.badgeGreenText
                        }
                      >
                        {item.status.toUpperCase()}
                      </Text>
                    </View>
                  </View>
                  <Text style={styles.cardTitle} numberOfLines={2}>
                    {item.perihal}
                  </Text>
                  <Text style={styles.cardSub} numberOfLines={1}>
                    {item.tujuan} • {item.tgl_surat_formatted}
                  </Text>
                  {item.kode_verifikasi ? (
                    <View style={styles.qrRow}>
                      <ShieldCheck size={12} color={COLORS.hijau800} />
                      <Text style={styles.qrText}>{item.kode_verifikasi}</Text>
                    </View>
                  ) : null}
                </View>
                <ChevronRight size={18} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            );
          }}
        />
      )}

      {canManageSuratKeluar ? (
        <TouchableOpacity
          style={[styles.fab, { bottom: Math.max(insets.bottom + 16, 24) }]}
          onPress={() => navigation.navigate('SuratKeluarForm', {})}
          activeOpacity={0.85}
        >
          <Plus size={24} color={COLORS.putih} strokeWidth={2.4} />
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
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTitle: { fontSize: 16.5, fontWeight: '800', color: COLORS.putih },
  appbarSub: { fontSize: 11.5, color: COLORS.hijau100, marginTop: 2 },
  filterSection: {
    backgroundColor: COLORS.putih,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
    paddingHorizontal: SPACING.md,
    paddingVertical: SPACING.sm,
    gap: 8,
  },
  searchBox: {
    height: 44,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.hijau50,
  },
  searchInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  chipsRow: { gap: 8, paddingVertical: 2 },
  chip: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  centerBox: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  listContent: { padding: SPACING.md, gap: 10, paddingBottom: 96 },
  emptyContainer: { flexGrow: 1, justifyContent: 'center', padding: SPACING.xl },
  emptyBox: { alignItems: 'center', gap: SPACING.sm },
  emptyIcon: {
    width: 64,
    height: 64,
    borderRadius: 20,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'center',
    alignItems: 'center',
  },
  emptyTitle: { fontSize: 15.5, fontWeight: '800', color: COLORS.tinta },
  emptyDesc: { fontSize: 12.5, color: COLORS.tintaLembut, textAlign: 'center', lineHeight: 20 },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.lg,
    padding: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  cardBody: { flex: 1 },
  cardTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 },
  noWrap: { flexDirection: 'row', alignItems: 'center', gap: 5, flex: 1 },
  noSurat: { fontSize: 11.5, fontWeight: '800', color: COLORS.hijau800, flex: 1 },
  cardTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta, marginTop: 4 },
  cardSub: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 3 },
  qrRow: { flexDirection: 'row', alignItems: 'center', gap: 4, marginTop: 5 },
  qrText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800, letterSpacing: 0.6 },
  badgeGold: { backgroundColor: COLORS.emas100, paddingHorizontal: 9, paddingVertical: 2, borderRadius: RADIUS.full },
  badgeGoldText: { color: COLORS.emas800, fontSize: 10.5, fontWeight: '800' },
  badgeGreen: { backgroundColor: COLORS.hijau800, paddingHorizontal: 9, paddingVertical: 2, borderRadius: RADIUS.full },
  badgeGreenText: { color: COLORS.putih, fontSize: 10.5, fontWeight: '800' },
  fab: {
    position: 'absolute',
    right: 20,
    width: 56,
    height: 56,
    borderRadius: 18,
    backgroundColor: COLORS.hijau800,
    justifyContent: 'center',
    alignItems: 'center',
    elevation: 6,
  },
});
