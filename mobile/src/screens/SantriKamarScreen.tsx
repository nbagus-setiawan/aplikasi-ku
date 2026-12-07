import React, { useCallback, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  RefreshControl,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import {
  useFocusEffect,
  useNavigation,
  useRoute,
} from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  BedDouble,
  ChevronRight,
  FileDown,
  GraduationCap,
  Search,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest, downloadAndSharePdf } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { SantriItem, SantriListResponse, SantriStatus } from '../types/api';

export function SantriKamarScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();
  const canManageSantri =
    user?.role === 'admin_super' || Boolean(user?.permissions?.santri);

  const kamarParam: string = route.params?.kamar || 'Belum Ada Asrama';
  const statusParam: '' | SantriStatus = route.params?.status || '';
  const kelasParam: string = route.params?.kelas || '';
  const isUnassigned = kamarParam === 'Belum Ada Asrama';

  const [items, setItems] = useState<SantriItem[]>([]);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [downloadingPdf, setDownloadingPdf] = useState(false);

  const fetchKamarSantri = useCallback(
    async (mode: 'initial' | 'refresh') => {
      if (mode === 'refresh') setRefreshing(true);
      else setLoading(true);

      try {
        const params = new URLSearchParams();
        params.set('per_page', '200');
        if (!isUnassigned) params.set('kamar', kamarParam);
        if (statusParam) params.set('status', statusParam);
        if (kelasParam) params.set('kelas', kelasParam);

        const res = await apiRequest<SantriListResponse>(
          `/santri?${params.toString()}`
        );
        const list = (res.santris ?? []).filter((s) =>
          isUnassigned ? !s.kamar?.trim() : true
        );
        list.sort((a, b) =>
          a.nama.localeCompare(b.nama, 'id', { sensitivity: 'base' })
        );
        setItems(list);
      } catch (err: any) {
        Alert.alert(
          'Gagal Memuat',
          err?.message || 'Tidak dapat memuat daftar santri di kamar ini.'
        );
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [isUnassigned, kamarParam, kelasParam, statusParam]
  );

  useFocusEffect(
    useCallback(() => {
      void fetchKamarSantri('initial');
    }, [fetchKamarSantri])
  );

  const filteredItems = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return items;
    return items.filter(
      (s) =>
        s.nama.toLowerCase().includes(q) ||
        (s.nis ?? '').toLowerCase().includes(q) ||
        (s.kelas ?? '').toLowerCase().includes(q)
    );
  }, [items, search]);

  const handlePrintPdf = async () => {
    setDownloadingPdf(true);
    try {
      const params = new URLSearchParams();
      if (!isUnassigned) params.set('kamar', kamarParam);
      if (statusParam) params.set('status', statusParam);
      if (kelasParam) params.set('kelas', kelasParam);
      const qs = params.toString();
      await downloadAndSharePdf(
        `/santri/cetak${qs ? `?${qs}` : ''}`,
        `santri-kamar-${kamarParam.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.pdf`
      );
    } catch (err: any) {
      Alert.alert(
        'Gagal Unduh PDF',
        err?.message || 'Tidak dapat mengunduh daftar santri kamar ini.'
      );
    } finally {
      setDownloadingPdf(false);
    }
  };

  const renderBadge = (st: SantriStatus) => {
    const isAktif = st === 'aktif';
    const isLulus = st === 'lulus';
    return (
      <View
        style={[
          styles.badge,
          isAktif
            ? styles.badgeAktif
            : isLulus
              ? styles.badgeLulus
              : styles.badgeOther,
        ]}
      >
        <Text
          style={[
            styles.badgeText,
            isAktif
              ? styles.badgeTextAktif
              : isLulus
                ? styles.badgeTextLulus
                : styles.badgeTextOther,
          ]}
        >
          {st.toUpperCase()}
        </Text>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.headerGradient, { paddingTop: Math.max(insets.top + 12, 46) }]}
      >
        <View style={styles.headerRow}>
          <TouchableOpacity
            style={styles.headerIconBtn}
            onPress={() => navigation.goBack()}
          >
            <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
          </TouchableOpacity>

          <View style={{ flex: 1 }}>
            <View style={styles.titleRow}>
              <BedDouble size={17} color={COLORS.emas400} strokeWidth={2.2} />
              <Text style={styles.headerTitle} numberOfLines={1}>
                {isUnassigned
                  ? 'Belum Ada Asrama'
                  : `Asrama ${kamarParam.replace(/^(kamar|asrama)\s+/i, '')}`}
              </Text>
            </View>
            <Text style={styles.headerSub}>
              {filteredItems.length} santri
              {statusParam ? ` • Status ${statusParam}` : ''}
              {kelasParam ? ` • Kelas ${kelasParam}` : ''}
            </Text>
          </View>

          <TouchableOpacity
            style={styles.headerPdfBtn}
            onPress={() => void handlePrintPdf()}
            disabled={downloadingPdf}
          >
            {downloadingPdf ? (
              <ActivityIndicator size="small" color={COLORS.putih} />
            ) : (
              <FileDown size={18} color={COLORS.putih} strokeWidth={2} />
            )}
          </TouchableOpacity>
        </View>

        <View style={styles.searchBox}>
          <Search size={17} color={COLORS.tintaLembut} />
          <TextInput
            style={styles.searchInput}
            placeholder="Cari nama, NIS, atau kelas di asrama ini..."
            placeholderTextColor={COLORS.tintaLembut}
            value={search}
            onChangeText={setSearch}
            returnKeyType="search"
          />
          {search ? (
            <TouchableOpacity onPress={() => setSearch('')}>
              <X size={16} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          ) : null}
        </View>
      </LinearGradient>

      {loading && items.length === 0 ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
          <Text style={styles.loadingText}>Memuat santri asrama...</Text>
        </View>
      ) : (
        <FlatList
          data={filteredItems}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={
            filteredItems.length === 0 ? styles.emptyContainer : styles.listContent
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void fetchKamarSantri('refresh')}
              colors={[COLORS.hijau800]}
              tintColor={COLORS.hijau800}
            />
          }
          ListEmptyComponent={
            <View style={styles.emptyBox}>
              <BedDouble size={36} color={COLORS.hijau800} />
              <Text style={styles.emptyTitle}>Tidak Ada Santri</Text>
              <Text style={styles.emptyDesc}>
                {search
                  ? 'Tidak ada santri yang cocok dengan kata kunci pencarian.'
                  : 'Belum ada santri yang terdaftar di asrama ini.'}
              </Text>
            </View>
          }
          renderItem={({ item }) => (
            <TouchableOpacity
              style={styles.card}
              onPress={() =>
                navigation.navigate('SantriDetail', { santriId: item.id })
              }
              activeOpacity={0.78}
            >
              <View style={styles.avatarWrap}>
                {item.foto_url ? (
                  <Image source={{ uri: item.foto_url }} style={styles.avatarImg} />
                ) : (
                  <View style={styles.avatarFallback}>
                    <Text style={styles.avatarFallbackText}>
                      {(item.nama?.trim()[0] || 'S').toUpperCase()}
                    </Text>
                  </View>
                )}
                <View
                  style={[
                    styles.statusDot,
                    {
                      backgroundColor:
                        item.status === 'aktif'
                          ? '#16a34a'
                          : item.status === 'lulus'
                            ? COLORS.emas400
                            : '#94a3b8',
                    },
                  ]}
                />
              </View>

              <View style={styles.cardBody}>
                <View style={styles.cardTop}>
                  <Text style={styles.cardName} numberOfLines={1}>
                    {item.nama}
                  </Text>
                  {renderBadge(item.status)}
                </View>

                <View style={styles.nisRow}>
                  <View style={styles.nisPill}>
                    <Text style={styles.nisPillText}>NIS {item.nis}</Text>
                  </View>
                  {canManageSantri && item.tahun_masuk ? (
                    <Text style={styles.angkatanText}>
                      Masuk {item.tahun_masuk}
                    </Text>
                  ) : null}
                </View>

                <View style={styles.metaPillsRow}>
                  <View style={styles.metaChip}>
                    <GraduationCap size={12} color={COLORS.hijau800} />
                    <Text style={styles.metaChipText} numberOfLines={1}>
                      {item.kelas ? `Kelas ${item.kelas}` : 'Kelas -'}
                    </Text>
                  </View>
                </View>
              </View>

              <ChevronRight size={17} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          )}
        />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
  },
  headerGradient: {
    paddingHorizontal: SPACING.md,
    paddingBottom: 16,
    borderBottomLeftRadius: 24,
    borderBottomRightRadius: 24,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginBottom: 12,
  },
  headerIconBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.16)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  headerPdfBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.16)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  titleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  headerTitle: {
    fontSize: 17,
    fontWeight: '800',
    color: COLORS.putih,
    flexShrink: 1,
  },
  headerSub: {
    fontSize: 11.5,
    fontWeight: '600',
    color: 'rgba(255,255,255,0.82)',
    marginTop: 2,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.putih,
    borderRadius: 14,
    paddingHorizontal: 12,
    height: 44,
    gap: 8,
  },
  searchInput: {
    flex: 1,
    fontSize: 13,
    color: COLORS.tinta,
    paddingVertical: 0,
  },
  centerBox: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    gap: 10,
  },
  loadingText: {
    fontSize: 12.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  listContent: {
    padding: SPACING.md,
    paddingBottom: 32,
  },
  emptyContainer: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: SPACING.lg,
  },
  emptyBox: {
    alignItems: 'center',
    gap: 8,
  },
  emptyTitle: {
    fontSize: 15,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  emptyDesc: {
    fontSize: 12.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
  },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.putih,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 12,
    marginBottom: 10,
    gap: 12,
  },
  avatarWrap: {
    position: 'relative',
  },
  avatarImg: {
    width: 48,
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.hijau50,
  },
  avatarFallback: {
    width: 48,
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: '#cde3d3',
    justifyContent: 'center',
    alignItems: 'center',
  },
  avatarFallbackText: {
    fontSize: 18,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  statusDot: {
    position: 'absolute',
    right: -2,
    bottom: -2,
    width: 12,
    height: 12,
    borderRadius: 6,
    borderWidth: 2,
    borderColor: COLORS.putih,
  },
  cardBody: {
    flex: 1,
    gap: 4,
  },
  cardTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  cardName: {
    flex: 1,
    fontSize: 14,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  badge: {
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  badgeAktif: {
    backgroundColor: '#dcfce7',
  },
  badgeLulus: {
    backgroundColor: '#fef3c7',
  },
  badgeOther: {
    backgroundColor: '#f1f5f9',
  },
  badgeText: {
    fontSize: 9.5,
    fontWeight: '800',
  },
  badgeTextAktif: {
    color: '#166534',
  },
  badgeTextLulus: {
    color: '#92400e',
  },
  badgeTextOther: {
    color: '#475569',
  },
  nisRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  nisPill: {
    backgroundColor: '#f1f5f9',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 6,
  },
  nisPillText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  angkatanText: {
    fontSize: 11,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  metaPillsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    marginTop: 2,
  },
  metaChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  metaChipText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
});
