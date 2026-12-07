import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  RefreshControl,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  AlertTriangle,
  ArrowLeft,
  BellOff,
  CalendarClock,
  Check,
  CheckCheck,
  CheckSquare,
  FileText,
  Info,
  MessageSquare,
  Trash2,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { NotifikasiItem, NotifikasiListResponse } from '../types/api';

type FilterStatus = 'semua' | 'belum_dibaca' | 'dibaca';

const FILTER_OPTIONS: { key: FilterStatus; label: string }[] = [
  { key: 'semua', label: 'Semua' },
  { key: 'belum_dibaca', label: 'Belum Dibaca' },
  { key: 'dibaca', label: 'Sudah Dibaca' },
];

function getNotifVisual(tipe: string) {
  switch (tipe) {
    case 'agenda':
    case 'agenda_h1':
      return {
        bg: '#dcfce7',
        fg: COLORS.hijau800,
        label: 'Agenda',
        Icon: CalendarClock,
      };
    case 'laporan_bulanan':
      return {
        bg: '#fef3c7',
        fg: COLORS.emas800,
        label: 'Laporan',
        Icon: FileText,
      };
    case 'bantuan':
      return {
        bg: '#e0f2fe',
        fg: '#0369a1',
        label: 'Bantuan',
        Icon: MessageSquare,
      };
    case 'peringatan':
      return {
        bg: COLORS.bahaya100,
        fg: COLORS.bahaya,
        label: 'Peringatan',
        Icon: AlertTriangle,
      };
    default:
      return {
        bg: COLORS.hijau100,
        fg: COLORS.hijau800,
        label: 'Info',
        Icon: Info,
      };
  }
}

export function NotifikasiScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user, refreshUnreadCounts } = useAuth();

  const [items, setItems] = useState<NotifikasiItem[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [filterStatus, setFilterStatus] = useState<FilterStatus>('semua');
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);

  const [selectionMode, setSelectionMode] = useState(false);
  const [selectedIds, setSelectedIds] = useState<number[]>([]);
  const [deletingBatch, setDeletingBatch] = useState(false);

  const buildUrl = useCallback((targetPage: number, status: FilterStatus) => {
    const params = [`page=${targetPage}`, 'per_page=20'];
    if (status !== 'semua') {
      params.push(`status=${status}`);
    }
    return `/notifikasi?${params.join('&')}`;
  }, []);

  const loadData = useCallback(
    async (
      mode: 'initial' | 'refresh' | 'more' = 'initial',
      statusOverride?: FilterStatus
    ) => {
      const activeStatus = statusOverride ?? filterStatus;
      const targetPage = mode === 'more' ? page + 1 : 1;

      if (mode === 'refresh') {
        setRefreshing(true);
      } else if (mode === 'more') {
        setLoadingMore(true);
      } else {
        setLoading(true);
      }

      try {
        const res = await apiRequest<NotifikasiListResponse>(
          buildUrl(targetPage, activeStatus)
        );
        const rows = res.notifikasis ?? [];
        setUnreadCount(res.unread_count ?? 0);
        setPage(res.meta?.current_page ?? targetPage);
        setLastPage(res.meta?.last_page ?? 1);
        setItems((prev) => (mode === 'more' ? [...prev, ...rows] : rows));
      } catch (err: any) {
        Alert.alert(
          'Gagal Memuat',
          err?.message || 'Tidak dapat memuat daftar notifikasi.'
        );
      } finally {
        setLoading(false);
        setRefreshing(false);
        setLoadingMore(false);
      }
    },
    [buildUrl, filterStatus, page]
  );

  useEffect(() => {
    void loadData('initial', filterStatus);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [filterStatus]);

  const toggleSelectId = (id: number) => {
    setSelectedIds((prev) =>
      prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]
    );
  };

  const exitSelectionMode = () => {
    setSelectionMode(false);
    setSelectedIds([]);
  };

  const handleSelectAllVisible = () => {
    if (selectedIds.length === items.length) {
      setSelectedIds([]);
    } else {
      setSelectedIds(items.map((item) => item.id));
    }
  };

  const handleDeleteSelected = () => {
    if (selectedIds.length === 0) return;

    Alert.alert(
      'Hapus Notifikasi Terpilih',
      `Yakin ingin menghapus ${selectedIds.length} notifikasi terpilih?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Hapus',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              setDeletingBatch(true);
              try {
                const res = await apiRequest<{ unread_count: number; message: string }>(
                  '/notifikasi/hapus-banyak',
                  {
                    method: 'POST',
                    body: { ids: selectedIds },
                  }
                );
                const deletedSet = new Set(selectedIds);
                setItems((prev) => prev.filter((item) => !deletedSet.has(item.id)));
                setUnreadCount(res.unread_count);
                exitSelectionMode();
                void refreshUnreadCounts();
              } catch (err: any) {
                Alert.alert(
                  'Gagal',
                  err instanceof ApiError
                    ? err.message
                    : 'Gagal menghapus notifikasi terpilih.'
                );
              } finally {
                setDeletingBatch(false);
              }
            })();
          },
        },
      ]
    );
  };

  const navigateFromNotification = (notif: NotifikasiItem) => {
    const extra = notif.data_tambahan;
    if (extra?.agenda_id) {
      navigation.navigate('AgendaDetail', { id: Number(extra.agenda_id) });
      return;
    }
    if (notif.tipe === 'laporan_bulanan') {
      navigation.navigate('LaporanBulanan');
      return;
    }
    if (notif.tipe === 'bantuan') {
      navigation.navigate(
        user?.role === 'admin_super' ? 'BantuanAdminThreads' : 'BantuanChat'
      );
    }
  };

  const handlePressItem = async (notif: NotifikasiItem) => {
    if (selectionMode) {
      toggleSelectId(notif.id);
      return;
    }

    if (!notif.is_dibaca) {
      try {
        const res = await apiRequest<{ unread_count: number }>(
          `/notifikasi/${notif.id}/baca`,
          { method: 'PATCH' }
        );
        setUnreadCount(res.unread_count);
        setItems((prev) =>
          filterStatus === 'belum_dibaca'
            ? prev.filter((item) => item.id !== notif.id)
            : prev.map((item) =>
                item.id === notif.id ? { ...item, is_dibaca: true } : item
              )
        );
        void refreshUnreadCounts();
      } catch {
        // Abaikan jika gagal singkat
      }
    }

    navigateFromNotification(notif);
  };

  const handleMarkAllRead = async () => {
    try {
      await apiRequest('/notifikasi/baca-semua', { method: 'POST' });
      setUnreadCount(0);
      setItems((prev) =>
        filterStatus === 'belum_dibaca'
          ? []
          : prev.map((item) => ({ ...item, is_dibaca: true }))
      );
      void refreshUnreadCounts();
    } catch (err: any) {
      Alert.alert('Gagal', err?.message || 'Gagal menandai semua notifikasi.');
    }
  };

  const handleDeleteOne = (notif: NotifikasiItem) => {
    Alert.alert('Hapus Notifikasi', 'Yakin ingin menghapus notifikasi ini?', [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ unread_count: number }>(
                `/notifikasi/${notif.id}`,
                { method: 'DELETE' }
              );
              setUnreadCount(res.unread_count);
              setItems((prev) => prev.filter((item) => item.id !== notif.id));
              void refreshUnreadCounts();
            } catch (err: any) {
              Alert.alert('Gagal', err?.message || 'Gagal menghapus notifikasi.');
            }
          })();
        },
      },
    ]);
  };

  const handleClearAll = () => {
    Alert.alert(
      'Bersihkan Semua Notifikasi',
      'Semua notifikasi akan dihapus permanen. Lanjutkan?',
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Bersihkan',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              try {
                await apiRequest('/notifikasi/hapus-semua', { method: 'POST' });
                setUnreadCount(0);
                setItems([]);
                exitSelectionMode();
                void refreshUnreadCounts();
              } catch (err: any) {
                Alert.alert(
                  'Gagal',
                  err?.message || 'Gagal membersihkan notifikasi.'
                );
              }
            })();
          },
        },
      ]
    );
  };

  const renderTopControls = () => (
    <View style={styles.topControls}>
      {/* Filter Status Chips */}
      <View style={styles.filterRow}>
        {FILTER_OPTIONS.map((opt) => {
          const active = filterStatus === opt.key;
          return (
            <TouchableOpacity
              key={opt.key}
              style={[styles.filterChip, active && styles.filterChipActive]}
              onPress={() => {
                exitSelectionMode();
                setFilterStatus(opt.key);
              }}
              activeOpacity={0.8}
            >
              <Text
                style={[styles.filterChipText, active && styles.filterChipTextActive]}
              >
                {opt.label}
                {opt.key === 'belum_dibaca' && unreadCount > 0
                  ? ` (${unreadCount})`
                  : ''}
              </Text>
            </TouchableOpacity>
          );
        })}
      </View>

      {/* Toolbar Seleksi Massal */}
      {selectionMode ? (
        <View style={styles.selectionBar}>
          <TouchableOpacity
            style={styles.selectAllBtn}
            onPress={handleSelectAllVisible}
          >
            <Text style={styles.selectAllText}>
              {selectedIds.length === items.length ? 'Batal Pilih Semua' : 'Pilih Semua'}
            </Text>
          </TouchableOpacity>
          <Text style={styles.selectionCount}>{selectedIds.length} dipilih</Text>
          <TouchableOpacity
            style={[
              styles.deleteSelectedBtn,
              (selectedIds.length === 0 || deletingBatch) && styles.btnDisabled,
            ]}
            onPress={handleDeleteSelected}
            disabled={selectedIds.length === 0 || deletingBatch}
          >
            {deletingBatch ? (
              <ActivityIndicator size="small" color={COLORS.putih} />
            ) : (
              <>
                <Trash2 size={13} color={COLORS.putih} />
                <Text style={styles.deleteSelectedText}>Hapus</Text>
              </>
            )}
          </TouchableOpacity>
        </View>
      ) : null}
    </View>
  );

  return (
    <View style={styles.container}>
      <View
        style={[
          styles.appbar,
          { paddingTop: Math.max(insets.top + 8, 22) },
        ]}
      >
        <TouchableOpacity
          style={styles.backBtn}
          onPress={selectionMode ? exitSelectionMode : () => navigation.goBack()}
        >
          {selectionMode ? (
            <X size={20} color={COLORS.putih} strokeWidth={2} />
          ) : (
            <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
          )}
        </TouchableOpacity>
        <View style={styles.appbarTextWrap}>
          <Text style={styles.appbarTitle}>
            {selectionMode ? `${selectedIds.length} Dipilih` : 'Kelola Notifikasi'}
          </Text>
          <Text style={styles.appbarSub}>
            {unreadCount > 0
              ? `${unreadCount} notifikasi belum dibaca`
              : 'Semua notifikasi sudah dibaca'}
          </Text>
        </View>
        {!selectionMode && items.length > 0 ? (
          <View style={styles.appbarActions}>
            <TouchableOpacity
              style={styles.iconActionBtn}
              onPress={() => {
                setSelectionMode(true);
                setSelectedIds([]);
              }}
            >
              <CheckSquare size={17} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
            {unreadCount > 0 ? (
              <TouchableOpacity
                style={styles.iconActionBtn}
                onPress={() => void handleMarkAllRead()}
              >
                <CheckCheck size={17} color={COLORS.putih} strokeWidth={2} />
              </TouchableOpacity>
            ) : null}
            <TouchableOpacity
              style={styles.iconActionBtn}
              onPress={handleClearAll}
            >
              <Trash2 size={17} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
          </View>
        ) : null}
      </View>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <FlatList
          data={items}
          keyExtractor={(item) => String(item.id)}
          ListHeaderComponent={renderTopControls}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadData('refresh')}
              colors={[COLORS.hijau800]}
            />
          }
          ListEmptyComponent={
            <View style={styles.emptyBox}>
              <View style={styles.emptyIcon}>
                <BellOff size={28} color={COLORS.hijau800} strokeWidth={1.8} />
              </View>
              <Text style={styles.emptyTitle}>
                {filterStatus === 'belum_dibaca'
                  ? 'Tidak Ada yang Belum Dibaca'
                  : filterStatus === 'dibaca'
                    ? 'Belum Ada Notifikasi Dibaca'
                    : 'Belum Ada Notifikasi'}
              </Text>
              <Text style={styles.emptyDesc}>
                Pemberitahuan surat, agenda H-1, laporan, dan pesan pondok akan tampil di sini.
              </Text>
            </View>
          }
          ListFooterComponent={
            page < lastPage ? (
              <TouchableOpacity
                style={styles.loadMoreBtn}
                onPress={() => void loadData('more')}
                disabled={loadingMore}
              >
                {loadingMore ? (
                  <ActivityIndicator size="small" color={COLORS.hijau800} />
                ) : (
                  <Text style={styles.loadMoreText}>Muat Lebih Banyak</Text>
                )}
              </TouchableOpacity>
            ) : undefined
          }
          renderItem={({ item }) => {
            const visual = getNotifVisual(item.tipe);
            const TypeIcon = visual.Icon;
            const isSelected = selectedIds.includes(item.id);

            return (
              <TouchableOpacity
                style={[
                  styles.card,
                  !item.is_dibaca && styles.cardUnread,
                  isSelected && styles.cardSelected,
                ]}
                onPress={() => void handlePressItem(item)}
                onLongPress={() => {
                  if (!selectionMode) {
                    setSelectionMode(true);
                    setSelectedIds([item.id]);
                  }
                }}
                activeOpacity={0.8}
              >
                <View style={styles.cardTop}>
                  {selectionMode ? (
                    <View
                      style={[
                        styles.checkbox,
                        isSelected && styles.checkboxChecked,
                      ]}
                    >
                      {isSelected ? (
                        <Check size={13} color={COLORS.putih} strokeWidth={3} />
                      ) : null}
                    </View>
                  ) : (
                    <View style={[styles.typeIconBox, { backgroundColor: visual.bg }]}>
                      <TypeIcon size={16} color={visual.fg} />
                    </View>
                  )}

                  <View style={{ flex: 1 }}>
                    <View style={styles.metaBadgeRow}>
                      <View style={[styles.typeTag, { backgroundColor: visual.bg }]}>
                        <Text style={[styles.typeTagText, { color: visual.fg }]}>
                          {visual.label}
                        </Text>
                      </View>
                      {!item.is_dibaca ? <View style={styles.unreadDot} /> : null}
                    </View>
                    <Text style={styles.cardTitle} numberOfLines={2}>
                      {item.judul}
                    </Text>
                  </View>

                  {!selectionMode ? (
                    <TouchableOpacity
                      onPress={() => handleDeleteOne(item)}
                      hitSlop={10}
                    >
                      <Trash2 size={16} color={COLORS.tintaLembut} strokeWidth={1.8} />
                    </TouchableOpacity>
                  ) : null}
                </View>
                <Text style={styles.cardBody}>{item.pesan}</Text>
                <Text style={styles.cardTime}>{item.waktu_lengkap}</Text>
              </TouchableOpacity>
            );
          }}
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
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingBottom: 16,
    paddingHorizontal: SPACING.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  backBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTextWrap: {
    flex: 1,
  },
  appbarTitle: {
    fontSize: 16,
    fontWeight: '800',
    color: COLORS.putih,
  },
  appbarSub: {
    fontSize: 11.5,
    color: COLORS.hijau100,
    marginTop: 1,
  },
  appbarActions: {
    flexDirection: 'row',
    gap: 6,
  },
  iconActionBtn: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  centerBox: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  listContent: {
    padding: SPACING.md,
    gap: SPACING.sm,
    paddingBottom: SPACING.xxl,
  },
  topControls: {
    gap: 10,
    marginBottom: 4,
  },
  prefCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 10,
  },
  prefRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  prefIconBox: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  prefTitle: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  prefSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 2,
    lineHeight: 16,
  },
  prefFooter: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
    gap: 8,
  },
  testPopupBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
  },
  testPopupText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  prefHint: {
    fontSize: 11,
    color: COLORS.tintaLembut,
  },
  filterRow: {
    flexDirection: 'row',
    gap: 8,
  },
  filterChip: {
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.putih,
  },
  filterChipActive: {
    backgroundColor: COLORS.hijau800,
    borderColor: COLORS.hijau800,
  },
  filterChipText: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  filterChipTextActive: {
    color: COLORS.putih,
  },
  selectionBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#fefce8',
    borderWidth: 1,
    borderColor: COLORS.emas400,
    borderRadius: RADIUS.md,
    paddingHorizontal: 12,
    paddingVertical: 8,
    gap: 10,
  },
  selectAllBtn: {
    paddingVertical: 4,
  },
  selectAllText: {
    fontSize: 11.5,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  selectionCount: {
    flex: 1,
    fontSize: 11.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
    textAlign: 'center',
  },
  deleteSelectedBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: COLORS.bahaya,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
  },
  deleteSelectedText: {
    fontSize: 11.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  btnDisabled: {
    opacity: 0.5,
  },
  emptyBox: {
    alignItems: 'center',
    gap: SPACING.sm,
    paddingVertical: 40,
    paddingHorizontal: SPACING.md,
  },
  emptyIcon: {
    width: 64,
    height: 64,
    borderRadius: 20,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 4,
  },
  emptyTitle: {
    fontSize: 15,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  emptyDesc: {
    fontSize: 12,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    lineHeight: 19,
  },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
  },
  cardUnread: {
    borderColor: COLORS.emas400,
    backgroundColor: '#fffdf7',
  },
  cardSelected: {
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.hijau50,
  },
  cardTop: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
  },
  typeIconBox: {
    width: 34,
    height: 34,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  checkbox: {
    width: 22,
    height: 22,
    borderRadius: 6,
    borderWidth: 2,
    borderColor: COLORS.hijau700,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 4,
  },
  checkboxChecked: {
    backgroundColor: COLORS.hijau800,
  },
  metaBadgeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    marginBottom: 3,
  },
  typeTag: {
    paddingHorizontal: 7,
    paddingVertical: 1.5,
    borderRadius: RADIUS.full,
  },
  typeTagText: {
    fontSize: 10,
    fontWeight: '800',
  },
  unreadDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: COLORS.emas400,
  },
  cardTitle: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  cardBody: {
    fontSize: 12,
    color: COLORS.tintaLembut,
    marginTop: 8,
    lineHeight: 18.5,
  },
  cardTime: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 8,
    fontWeight: '600',
  },
  loadMoreBtn: {
    marginTop: 6,
    height: 44,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.putih,
    alignItems: 'center',
    justifyContent: 'center',
  },
  loadMoreText: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
});
