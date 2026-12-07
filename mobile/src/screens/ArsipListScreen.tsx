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
  Archive,
  ArrowLeft,
  Check,
  ChevronDown,
  ChevronRight,
  FileText,
  Link2,
  Plus,
  Search,
  X,
} from 'lucide-react-native';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { ArsipItem, ArsipListResponse } from '../types/api';

function extBadgeStyle(ext: string | null) {
  const e = (ext || '').toLowerCase();
  if (e === 'pdf') return { bg: '#fee2e2', fg: '#b91c1c' };
  if (e === 'doc' || e === 'docx') return { bg: '#e0f2fe', fg: '#0369a1' };
  if (['jpg', 'jpeg', 'png', 'webp'].includes(e)) return { bg: COLORS.hijau100, fg: COLORS.hijau800 };
  return { bg: COLORS.hijau100, fg: COLORS.hijau800 };
}

export function ArsipListScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [items, setItems] = useState<ArsipItem[]>([]);
  const [kategoriList, setKategoriList] = useState<string[]>([]);
  const [tahunList, setTahunList] = useState<number[]>([]);
  const [stats, setStats] = useState({ total: 0, kategori: 0, tahun_ini: 0, tertaut: 0 });

  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [selectedKategori, setSelectedKategori] = useState('');
  const [selectedTahun, setSelectedTahun] = useState<number | null>(null);
  const [openDrop, setOpenDrop] = useState<'kategori' | 'tahun' | null>(null);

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
        if (selectedKategori) params.set('kategori', selectedKategori);
        if (selectedTahun) params.set('tahun', String(selectedTahun));

        const res = await apiRequest<ArsipListResponse>(`/arsip?${params.toString()}`);
        setItems((prev) => (targetPage === 1 ? res.arsips : [...prev, ...res.arsips]));
        setKategoriList(res.filters.kategori_list);
        setTahunList(res.filters.tahun_list);
        setPage(res.meta.current_page);
        setLastPage(res.meta.last_page);
        setStats(res.statistik);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat daftar arsip.');
      } finally {
        setLoading(false);
        setRefreshing(false);
        setLoadingMore(false);
      }
    },
    [appliedSearch, selectedKategori, selectedTahun]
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
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Arsip Dokumen</Text>
          <Text style={styles.appbarSub}>
            {stats.total} dokumen • {stats.tertaut} tertaut surat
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
            placeholder="Cari judul, kategori, keterangan..."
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
            onPress={() => setOpenDrop((p) => (p === 'kategori' ? null : 'kategori'))}
          >
            <Text style={styles.filterDropText} numberOfLines={1}>
              {selectedKategori || 'Semua Kategori'}
            </Text>
            <ChevronDown size={16} color={COLORS.hijau800} />
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.filterDropdown}
            onPress={() => setOpenDrop((p) => (p === 'tahun' ? null : 'tahun'))}
          >
            <Text style={styles.filterDropText} numberOfLines={1}>
              {selectedTahun ? `Tahun ${selectedTahun}` : 'Semua Tahun'}
            </Text>
            <ChevronDown size={16} color={COLORS.hijau800} />
          </TouchableOpacity>
        </View>
      </View>

      {openDrop ? (
        <View style={styles.dropMenu}>
          <ScrollView style={{ maxHeight: 220 }} nestedScrollEnabled>
            {openDrop === 'kategori' ? (
              <>
                <TouchableOpacity
                  style={[styles.dropItem, !selectedKategori && styles.dropItemActive]}
                  onPress={() => {
                    setSelectedKategori('');
                    setOpenDrop(null);
                  }}
                >
                  <Text style={styles.dropItemText}>Semua Kategori</Text>
                  {!selectedKategori ? <Check size={16} color={COLORS.hijau800} /> : null}
                </TouchableOpacity>
                {kategoriList.map((kat) => (
                  <TouchableOpacity
                    key={kat}
                    style={[styles.dropItem, selectedKategori === kat && styles.dropItemActive]}
                    onPress={() => {
                      setSelectedKategori(kat);
                      setOpenDrop(null);
                    }}
                  >
                    <Text style={styles.dropItemText}>{kat}</Text>
                    {selectedKategori === kat ? <Check size={16} color={COLORS.hijau800} /> : null}
                  </TouchableOpacity>
                ))}
              </>
            ) : (
              <>
                <TouchableOpacity
                  style={[styles.dropItem, selectedTahun === null && styles.dropItemActive]}
                  onPress={() => {
                    setSelectedTahun(null);
                    setOpenDrop(null);
                  }}
                >
                  <Text style={styles.dropItemText}>Semua Tahun</Text>
                  {selectedTahun === null ? <Check size={16} color={COLORS.hijau800} /> : null}
                </TouchableOpacity>
                {tahunList.map((th) => (
                  <TouchableOpacity
                    key={th}
                    style={[styles.dropItem, selectedTahun === th && styles.dropItemActive]}
                    onPress={() => {
                      setSelectedTahun(th);
                      setOpenDrop(null);
                    }}
                  >
                    <Text style={styles.dropItemText}>{th}</Text>
                    {selectedTahun === th ? <Check size={16} color={COLORS.hijau800} /> : null}
                  </TouchableOpacity>
                ))}
              </>
            )}
          </ScrollView>
        </View>
      ) : null}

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
                <Archive size={28} color={COLORS.hijau800} strokeWidth={1.8} />
              </View>
              <Text style={styles.emptyTitle}>Belum Ada Arsip</Text>
              <Text style={styles.emptyDesc}>Ketuk + untuk unggah arsip dokumen.</Text>
            </View>
          }
          renderItem={({ item }) => {
            const extTone = extBadgeStyle(item.file_ext);
            return (
              <TouchableOpacity
                style={styles.card}
                onPress={() => navigation.navigate('ArsipDetail', { id: item.id })}
                activeOpacity={0.75}
              >
                <View style={[styles.extBox, { backgroundColor: extTone.bg }]}>
                  <FileText size={18} color={extTone.fg} strokeWidth={2} />
                  <Text style={[styles.extText, { color: extTone.fg }]}>
                    {(item.file_ext || 'FILE').toUpperCase()}
                  </Text>
                </View>
                <View style={{ flex: 1, gap: 4 }}>
                  <Text style={styles.cardTitle} numberOfLines={2}>
                    {item.judul}
                  </Text>
                  <Text style={styles.cardSub}>
                    {item.kategori} • {item.tahun}
                  </Text>
                  {item.surat_masuk || item.surat_keluar ? (
                    <View style={styles.linkBadge}>
                      <Link2 size={12} color={COLORS.hijau800} />
                      <Text style={styles.linkBadgeText} numberOfLines={1}>
                        {item.surat_masuk
                          ? `SM ${item.surat_masuk.no_agenda}`
                          : `SK ${item.surat_keluar?.no_surat}`}
                      </Text>
                    </View>
                  ) : null}
                </View>
                <ChevronRight size={18} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            );
          }}
        />
      )}

      <TouchableOpacity
        style={[styles.fab, { bottom: Math.max(insets.bottom + 16, 24) }]}
        onPress={() => navigation.navigate('ArsipForm')}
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
  filterSection: {
    backgroundColor: COLORS.putih,
    paddingHorizontal: SPACING.md,
    paddingVertical: SPACING.sm,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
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
    height: 44,
  },
  searchInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  dropRow: { flexDirection: 'row', gap: 8 },
  filterDropdown: {
    flex: 1,
    height: 40,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  filterDropText: { fontSize: 12, fontWeight: '700', color: COLORS.tinta, flex: 1 },
  dropMenu: {
    marginHorizontal: SPACING.md,
    marginTop: 4,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    elevation: 4,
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
  dropItemText: { fontSize: 12.5, fontWeight: '600', color: COLORS.tinta },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  listContent: { padding: SPACING.md, paddingBottom: 96, gap: 10 },
  emptyContainer: { flexGrow: 1, padding: SPACING.md, justifyContent: 'center' },
  emptyBox: { alignItems: 'center', padding: SPACING.md },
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
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  extBox: {
    width: 48,
    height: 52,
    borderRadius: RADIUS.md,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 2,
  },
  extText: { fontSize: 10, fontWeight: '800' },
  cardTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta, lineHeight: 20 },
  cardSub: { fontSize: 11.5, color: COLORS.tintaLembut },
  linkBadge: {
    alignSelf: 'flex-start',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  linkBadgeText: { fontSize: 11, fontWeight: '700', color: COLORS.hijau800 },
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
