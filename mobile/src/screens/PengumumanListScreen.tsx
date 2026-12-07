import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import {
  ArrowLeft,
  ChevronRight,
  Megaphone,
  Pin,
  Plus,
  Search,
  X,
} from 'lucide-react-native';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { PengumumanItem, PengumumanListResponse } from '../types/api';

const STATUS_FILTERS: { key: '' | 'terbit' | 'draft'; label: string }[] = [
  { key: '', label: 'Semua' },
  { key: 'terbit', label: 'Terbit' },
  { key: 'draft', label: 'Draf' },
];

export function PengumumanListScreen() {
  const navigation = useNavigation<any>();
  const [items, setItems] = useState<PengumumanItem[]>([]);
  const [stats, setStats] = useState({ total: 0, terbit: 0, draft: 0, disematkan: 0 });
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<'' | 'terbit' | 'draft'>('');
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

        const res = await apiRequest<PengumumanListResponse>(
          `/pengumuman?${params.toString()}`
        );
        setItems((prev) =>
          targetPage === 1 ? res.pengumumans : [...prev, ...res.pengumumans]
        );
        setStats(res.statistik);
        setPage(res.meta.current_page);
        setLastPage(res.meta.last_page);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat daftar pengumuman.');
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
      <View style={styles.appbar}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Warta Pengumuman</Text>
          <Text style={styles.appbarSub}>
            {stats.total} pengumuman • {stats.terbit} terbit • {stats.disematkan} disematkan
          </Text>
        </View>
      </View>

      <View style={styles.filterSection}>
        <View style={styles.searchBox}>
          <Search size={18} color={COLORS.tintaLembut} />
          <TextInput
            style={styles.searchInput}
            value={search}
            onChangeText={setSearch}
            placeholder="Cari judul atau isi pengumuman..."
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
                <Megaphone size={28} color={COLORS.hijau800} />
              </View>
              <Text style={styles.emptyTitle}>Belum Ada Pengumuman</Text>
              <Text style={styles.emptyDesc}>
                Ketuk tombol + di kanan bawah untuk membuat warta pengumuman baru.
              </Text>
            </View>
          }
          renderItem={({ item }) => {
            const isTerbit = item.status === 'terbit';
            return (
              <TouchableOpacity
                style={styles.card}
                onPress={() => navigation.navigate('PengumumanForm', { id: item.id })}
                activeOpacity={0.75}
              >
                {item.gambar_url ? (
                  <Image source={{ uri: item.gambar_url }} style={styles.thumb} />
                ) : (
                  <View style={styles.thumbPlaceholder}>
                    <Megaphone size={20} color={COLORS.hijau800} />
                  </View>
                )}

                <View style={{ flex: 1, gap: 4 }}>
                  <View style={styles.badgesRow}>
                    <View
                      style={[
                        styles.badge,
                        { backgroundColor: isTerbit ? COLORS.hijau100 : COLORS.emas100 },
                      ]}
                    >
                      <Text
                        style={[
                          styles.badgeText,
                          { color: isTerbit ? COLORS.hijau800 : COLORS.emas800 },
                        ]}
                      >
                        {isTerbit ? 'Terbit' : 'Draf'}
                      </Text>
                    </View>
                    {item.is_pinned ? (
                      <View style={styles.pinBadge}>
                        <Pin size={11} color={COLORS.emas800} />
                        <Text style={styles.pinText}>Disematkan</Text>
                      </View>
                    ) : null}
                  </View>

                  <Text style={styles.cardTitle} numberOfLines={2}>
                    {item.judul}
                  </Text>
                  <Text style={styles.cardSub} numberOfLines={1}>
                    {item.kategori} • Tayang {item.tgl_tayang_formatted}
                  </Text>
                </View>

                <ChevronRight size={18} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            );
          }}
        />
      )}

      <TouchableOpacity
        style={styles.fab}
        onPress={() => navigation.navigate('PengumumanForm')}
        activeOpacity={0.85}
      >
        <Plus size={24} color={COLORS.putih} strokeWidth={2.3} />
      </TouchableOpacity>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingTop: 50,
    paddingBottom: SPACING.md,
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
  appbarTitle: { color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11.5, marginTop: 2 },
  filterSection: {
    backgroundColor: COLORS.putih,
    paddingHorizontal: SPACING.md,
    paddingTop: SPACING.sm,
    paddingBottom: SPACING.xs,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 12,
    height: 44,
  },
  searchInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  chipsRow: { gap: 8, paddingVertical: 10 },
  chip: {
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  listContent: { padding: SPACING.md, paddingBottom: 96, gap: 10 },
  emptyContainer: { flexGrow: 1, padding: SPACING.md, justifyContent: 'center' },
  emptyBox: { alignItems: 'center', padding: SPACING.md },
  emptyIcon: {
    width: 60,
    height: 60,
    borderRadius: 30,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
  },
  emptyTitle: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta },
  emptyDesc: {
    fontSize: 12.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginTop: 6,
  },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.sm,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  thumb: { width: 56, height: 56, borderRadius: RADIUS.md, backgroundColor: COLORS.hijau100 },
  thumbPlaceholder: {
    width: 56,
    height: 56,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badgesRow: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  badge: { paddingHorizontal: 9, paddingVertical: 3, borderRadius: RADIUS.full },
  badgeText: { fontSize: 11, fontWeight: '800' },
  pinBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 3,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.emas100,
  },
  pinText: { fontSize: 11, fontWeight: '800', color: COLORS.emas800 },
  cardTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta, lineHeight: 20 },
  cardSub: { fontSize: 11.5, color: COLORS.tintaLembut },
  fab: {
    position: 'absolute',
    right: 20,
    bottom: 24,
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: COLORS.hijau800,
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 5,
    shadowColor: '#000',
    shadowOpacity: 0.22,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 },
  },
});
