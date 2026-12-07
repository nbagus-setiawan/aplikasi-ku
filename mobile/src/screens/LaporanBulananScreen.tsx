import React, { useCallback, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  KeyboardAvoidingView,
  Linking,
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
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Check,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Download,
  Eye,
  FileText,
  Paperclip,
  Plus,
  RotateCcw,
  Send,
  Trash2,
  X,
  ZoomIn,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import {
  ApiError,
  apiRequest,
  downloadAndShareFile,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  LaporanBulananItem,
  LaporanBulananListResponse,
  LaporanBulananStatus,
} from '../types/api';
import { pickDocumentFile, PickedDocument } from '../utils/documentPicker';

const BULAN_OPTIONS = [
  { val: 1, label: 'Januari' },
  { val: 2, label: 'Februari' },
  { val: 3, label: 'Maret' },
  { val: 4, label: 'April' },
  { val: 5, label: 'Mei' },
  { val: 6, label: 'Juni' },
  { val: 7, label: 'Juli' },
  { val: 8, label: 'Agustus' },
  { val: 9, label: 'September' },
  { val: 10, label: 'Oktober' },
  { val: 11, label: 'November' },
  { val: 12, label: 'Desember' },
];

function getBulanLabel(val: number): string {
  return BULAN_OPTIONS.find((b) => b.val === val)?.label ?? String(val);
}

function statusStyle(status: LaporanBulananStatus) {
  switch (status) {
    case 'disetujui':
      return { bg: COLORS.hijau100, text: COLORS.hijau800, label: 'Disetujui' };
    case 'terkirim':
      return { bg: '#e3effa', text: '#1d4ed8', label: 'Menunggu Tinjauan' };
    case 'revisi':
      return { bg: COLORS.bahaya100, text: COLORS.bahaya, label: 'Perlu Revisi' };
    default:
      return { bg: COLORS.emas100, text: COLORS.emas800, label: 'Draf' };
  }
}

const KETUA_1_BIDANG = [
  'Sie. Ubudiyah',
  'Sie. Pendidikan',
  'Sie. Khitobiah',
  'Sie. Berjanzi & Manaqib',
] as const;

const KETUA_2_BIDANG = [
  'Sie. Jamaah',
  'Sie. Keamanan',
  'Sie. Kebersihan',
] as const;

const KETUA_3_BIDANG = [
  'Sie. Olahraga',
  'Sie. Rois Khos',
  'Sie. Sarpras',
  'Sie. Kesehatan',
] as const;

const UKS_BIDANG = ['Sie. Kesehatan'] as const;

export function LaporanBulananScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();
  const isAdminSuper =
    user?.role === 'admin_super' ||
    Boolean(user?.permissions?.tinjau_laporan_bulanan);
  const canReviewUks =
    user?.role === 'ketua_3' || user?.role === 'admin_super';
  const isKetua1 = user?.role === 'ketua_1';
  const isKetua2 = user?.role === 'ketua_2';
  const isKetua3 = user?.role === 'ketua_3';
  const isPetugasUks = user?.role === 'petugas_uks';
  const bidangOptions: readonly string[] = isKetua1
    ? KETUA_1_BIDANG
    : isKetua2
      ? KETUA_2_BIDANG
      : isKetua3
        ? KETUA_3_BIDANG
        : isPetugasUks
          ? UKS_BIDANG
          : [];

  const now = new Date();
  const currentYear = now.getFullYear();

  const [scope, setScope] = useState<'saya' | 'semua' | 'uks'>('saya');
  const [filterBulan, setFilterBulan] = useState<number | null>(now.getMonth() + 1);
  const [filterTahun, setFilterTahun] = useState<number | null>(currentYear);
  const [openFilterDrop, setOpenFilterDrop] = useState<'bulan' | 'tahun' | null>(null);

  const [items, setItems] = useState<LaporanBulananItem[]>([]);
  const [stats, setStats] = useState({
    saya_total: 0,
    semua_menunggu: 0,
    semua_disetujui: 0,
  });
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // Modal Tambah/Edit Laporan
  const [formVisible, setFormVisible] = useState(false);
  const [editingItem, setEditingItem] = useState<LaporanBulananItem | null>(null);
  const [bidang, setBidang] = useState('');
  const [bulan, setBulan] = useState<number>(now.getMonth() + 1);
  const [tahun, setTahun] = useState<number>(currentYear);
  const [openFormDrop, setOpenFormDrop] = useState<'bulan' | 'tahun' | 'bidang' | null>(null);
  const [judul, setJudul] = useState('');
  const [ringkasan, setRingkasan] = useState('');
  const [kendala, setKendala] = useState('');
  const [rencana, setRencana] = useState('');
  const [pickedFile, setPickedFile] = useState<PickedDocument | null>(null);
  const [saving, setSaving] = useState(false);

  // Modal Tinjau / Detail Laporan & Preview Lampiran Langsung
  const [detailItem, setDetailItem] = useState<LaporanBulananItem | null>(null);
  const [reviewCatatan, setReviewCatatan] = useState('');
  const [reviewing, setReviewing] = useState(false);

  // Modal Pratinjau Lampiran Cepat / Zoom Fullscreen
  const [lampiranModalItem, setLampiranModalItem] = useState<LaporanBulananItem | null>(null);
  const [zoomImageUrl, setZoomImageUrl] = useState<string | null>(null);
  const [selectedGroupKey, setSelectedGroupKey] = useState<string | null>(null);

  const groupedRows = useMemo(() => {
    const map = new Map<
      string,
      {
        key: string;
        pelapor_nama: string;
        pelapor_role_label: string;
        periode_label: string;
        items: LaporanBulananItem[];
      }
    >();
    for (const item of items) {
      const key = `${item.user_id}-${item.tahun}-${item.bulan}`;
      const existing = map.get(key);
      if (existing) {
        existing.items.push(item);
      } else {
        map.set(key, {
          key,
          pelapor_nama: item.pelapor_nama,
          pelapor_role_label: item.pelapor_role_label,
          periode_label: item.periode_label,
          items: [item],
        });
      }
    }
    return Array.from(map.values());
  }, [items]);

  const selectedGroup = useMemo(
    () => groupedRows.find((g) => g.key === selectedGroupKey) ?? null,
    [groupedRows, selectedGroupKey]
  );

  const yearOptions = useMemo(() => {
    const base = [
      currentYear - 2,
      currentYear - 1,
      currentYear,
      currentYear + 1,
      currentYear + 2,
    ];
    if (editingItem?.tahun && !base.includes(editingItem.tahun)) {
      base.push(editingItem.tahun);
    }
    return [...new Set(base)].sort((a, b) => b - a);
  }, [currentYear, editingItem?.tahun]);

  const loadData = useCallback(
    async (isRefresh = false) => {
      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      try {
        const params = new URLSearchParams();
        params.set('scope', scope);
        params.set('per_page', '30');
        if (filterBulan) params.set('bulan', String(filterBulan));
        if (filterTahun) params.set('tahun', String(filterTahun));

        const res = await apiRequest<LaporanBulananListResponse>(
          `/laporan-bulanan?${params.toString()}`
        );
        setItems(res.laporans);
        setStats(res.statistik);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat laporan bulanan.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [filterBulan, filterTahun, scope]
  );

  useFocusEffect(
    useCallback(() => {
      void loadData(false);
    }, [loadData])
  );

  const openForm = (item?: LaporanBulananItem) => {
    setOpenFormDrop(null);
    if (item) {
      setEditingItem(item);
      setBidang(item.bidang ?? (bidangOptions[0] ?? ''));
      setBulan(item.bulan);
      setTahun(item.tahun);
      setJudul(item.judul);
      setRingkasan(item.ringkasan_kegiatan);
      setKendala(item.kendala ?? '');
      setRencana(item.rencana_bulan_depan ?? '');
      setPickedFile(null);
    } else {
      setEditingItem(null);
      setBidang(bidangOptions[0] ?? '');
      setBulan(now.getMonth() + 1);
      setTahun(currentYear);
      setJudul('');
      setRingkasan('');
      setKendala('');
      setRencana('');
      setPickedFile(null);
    }
    setFormVisible(true);
  };

  const openReviewOrDetail = (item: LaporanBulananItem) => {
    setDetailItem(item);
    setReviewCatatan(item.catatan_admin ?? '');
  };

  const handleSave = async (targetStatus: 'draft' | 'terkirim') => {
    if (!judul.trim() || !ringkasan.trim() || !kendala.trim()) {
      Alert.alert(
        'Data Belum Lengkap',
        'Judul, ringkasan kegiatan, dan kendala / evaluasi wajib diisi.'
      );
      return;
    }

    setSaving(true);
    try {
      const fd = new FormData();
      if (editingItem) fd.append('_method', 'PUT');
      if (bidang.trim()) fd.append('bidang', bidang.trim());
      fd.append('bulan', String(bulan));
      fd.append('tahun', String(tahun));
      fd.append('judul', judul.trim());
      fd.append('ringkasan_kegiatan', ringkasan.trim());
      fd.append('kendala', kendala.trim());
      if (rencana.trim()) fd.append('rencana_bulan_depan', rencana.trim());
      fd.append('status', targetStatus);
      if (pickedFile) {
        fd.append('lampiran', {
          uri: pickedFile.uri,
          name: pickedFile.name,
          type: pickedFile.type,
        } as any);
      }

      const res = await apiRequest<{ message: string }>(
        editingItem ? `/laporan-bulanan/${editingItem.id}` : '/laporan-bulanan',
        { method: 'POST', body: fd }
      );
      Alert.alert('Berhasil', res.message);
      setFormVisible(false);
      void loadData(true);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal menyimpan laporan bulanan.'
      );
    } finally {
      setSaving(false);
    }
  };

  const handleReview = async (decision: 'disetujui' | 'revisi') => {
    if (!detailItem) return;
    if (decision === 'revisi' && !reviewCatatan.trim()) {
      Alert.alert(
        'Catatan Diperlukan',
        'Isi catatan peninjauan terlebih dahulu agar pelapor tahu bagian yang harus direvisi.'
      );
      return;
    }

    setReviewing(true);
    try {
      const res = await apiRequest<{ message: string }>(
        `/laporan-bulanan/${detailItem.id}/tinjau`,
        {
          method: 'POST',
          body: { status: decision, catatan_admin: reviewCatatan.trim() || null },
        }
      );
      Alert.alert('Berhasil', res.message);
      setDetailItem(null);
      setReviewCatatan('');
      void loadData(true);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal meninjau laporan.'
      );
    } finally {
      setReviewing(false);
    }
  };

  const canDeleteItem = (item: LaporanBulananItem) =>
    isAdminSuper || (item.user_id === user?.id && item.status !== 'disetujui');

  const handleDeleteLaporan = (item: LaporanBulananItem) => {
    Alert.alert(
      'Hapus Laporan Bulanan?',
      `Laporan "${item.judul}" (${item.periode_label}) akan dihapus permanen. Lanjutkan?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Hapus',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              setReviewing(true);
              try {
                const res = await apiRequest<{ message: string }>(
                  `/laporan-bulanan/${item.id}`,
                  { method: 'DELETE' }
                );
                if (detailItem?.id === item.id) {
                  setDetailItem(null);
                  setReviewCatatan('');
                }
                if (
                  selectedGroup &&
                  selectedGroup.items.length <= 1 &&
                  selectedGroup.items[0]?.id === item.id
                ) {
                  setSelectedGroupKey(null);
                }
                Alert.alert('Berhasil', res.message || 'Laporan bulanan berhasil dihapus.');
                await loadData(true);
              } catch (err) {
                Alert.alert(
                  'Gagal Menghapus',
                  err instanceof ApiError
                    ? err.message
                    : 'Gagal menghapus laporan bulanan.'
                );
              } finally {
                setReviewing(false);
              }
            })();
          },
        },
      ]
    );
  };

  const renderInlineLampiran = (item: LaporanBulananItem) => {
    if (!item.has_lampiran) return null;
    const previews = item.lampiran_preview_urls ?? [];

    return (
      <View style={styles.lampiranPreviewWrap}>
        <View style={styles.lampiranHeader}>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, flex: 1 }}>
            <Paperclip size={15} color={COLORS.hijau800} />
            <Text style={styles.sectionLabel}>Lampiran Laporan</Text>
          </View>
          {item.lampiran_ext ? (
            <View style={styles.extBadge}>
              <Text style={styles.extBadgeText}>{item.lampiran_ext.toUpperCase()}</Text>
            </View>
          ) : null}
        </View>

        {previews.length > 0 ? (
          <View style={styles.previewList}>
            {previews.map((uri, idx) => (
              <TouchableOpacity
                key={`${uri}-${idx}`}
                style={styles.previewPageCard}
                onPress={() => setZoomImageUrl(uri)}
                activeOpacity={0.85}
              >
                <Image
                  source={{ uri }}
                  style={styles.previewPageImg}
                  resizeMode="contain"
                />
                <View style={styles.previewPageFoot}>
                  <Text style={styles.previewPageNum}>
                    Halaman {idx + 1} / {previews.length}
                  </Text>
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
                    <ZoomIn size={13} color={COLORS.hijau800} />
                    <Text style={styles.zoomHint}>Perbesar</Text>
                  </View>
                </View>
              </TouchableOpacity>
            ))}
          </View>
        ) : (
          <View style={styles.previewFallbackBox}>
            <Text style={styles.previewFallbackText}>
              Pratinjau langsung tidak tersedia untuk berkas ini.
            </Text>
            {item.lampiran_url ? (
              <TouchableOpacity
                style={styles.fallbackBtn}
                onPress={() => void Linking.openURL(item.lampiran_url!)}
              >
                <Eye size={14} color={COLORS.hijau800} />
                <Text style={styles.fallbackBtnText}>Buka di Browser</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        )}

        <TouchableOpacity
          style={styles.secondarySaveLink}
          onPress={() =>
            void downloadAndShareFile(
              `/laporan-bulanan/${item.id}/lampiran`,
              item.lampiran_nama || `laporan-bulanan-${item.id}.${item.lampiran_ext || 'pdf'}`
            )
          }
        >
          <Download size={13} color={COLORS.tintaLembut} />
          <Text style={styles.secondarySaveText}>Simpan / Bagikan Berkas Asli</Text>
        </TouchableOpacity>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Laporan Bulanan Wajib</Text>
          <Text style={styles.appbarSub}>
            {isAdminSuper
              ? `${stats.saya_total} laporan saya • ${stats.semua_menunggu} menunggu tinjauan`
              : `${stats.saya_total} laporan bulanan`}
          </Text>
        </View>
      </View>

      {(isAdminSuper || canReviewUks) ? (
        <View style={styles.tabBar}>
          <TouchableOpacity
            style={[styles.tabBtn, scope === 'saya' && styles.tabBtnActive]}
            onPress={() => setScope('saya')}
          >
            <Text style={[styles.tabText, scope === 'saya' && styles.tabTextActive]}>
              Laporan Saya
            </Text>
          </TouchableOpacity>
          {isAdminSuper ? (
            <TouchableOpacity
              style={[styles.tabBtn, scope === 'semua' && styles.tabBtnActive]}
              onPress={() => setScope('semua')}
            >
              <Text style={[styles.tabText, scope === 'semua' && styles.tabTextActive]}>
                Tinjau Semua ({stats.semua_menunggu})
              </Text>
            </TouchableOpacity>
          ) : null}
          {canReviewUks ? (
            <TouchableOpacity
              style={[styles.tabBtn, scope === 'uks' && styles.tabBtnActive]}
              onPress={() => setScope('uks')}
            >
              <Text style={[styles.tabText, scope === 'uks' && styles.tabTextActive]}>
                Laporan UKS
              </Text>
            </TouchableOpacity>
          ) : null}
        </View>
      ) : null}

      {/* Filter Periode Bulan & Tahun Dropdown */}
      <View style={styles.filterBar}>
        <TouchableOpacity
          style={styles.filterDropdown}
          onPress={() =>
            setOpenFilterDrop((prev) => (prev === 'bulan' ? null : 'bulan'))
          }
        >
          <Text style={styles.filterDropText} numberOfLines={1}>
            {filterBulan ? getBulanLabel(filterBulan) : 'Semua Bulan'}
          </Text>
          <ChevronDown size={16} color={COLORS.hijau800} />
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.filterDropdown}
          onPress={() =>
            setOpenFilterDrop((prev) => (prev === 'tahun' ? null : 'tahun'))
          }
        >
          <Text style={styles.filterDropText} numberOfLines={1}>
            {filterTahun ? String(filterTahun) : 'Semua Tahun'}
          </Text>
          <ChevronDown size={16} color={COLORS.hijau800} />
        </TouchableOpacity>
      </View>

      {openFilterDrop ? (
        <View style={styles.filterDropMenu}>
          <ScrollView style={{ maxHeight: 220 }} nestedScrollEnabled>
            {openFilterDrop === 'bulan' ? (
              <>
                <TouchableOpacity
                  style={[styles.dropdownItem, filterBulan === null && styles.dropdownItemActive]}
                  onPress={() => {
                    setFilterBulan(null);
                    setOpenFilterDrop(null);
                  }}
                >
                  <Text style={styles.dropdownItemText}>Semua Bulan</Text>
                  {filterBulan === null ? <Check size={16} color={COLORS.hijau800} /> : null}
                </TouchableOpacity>
                {BULAN_OPTIONS.map((b) => (
                  <TouchableOpacity
                    key={b.val}
                    style={[styles.dropdownItem, filterBulan === b.val && styles.dropdownItemActive]}
                    onPress={() => {
                      setFilterBulan(b.val);
                      setOpenFilterDrop(null);
                    }}
                  >
                    <Text style={styles.dropdownItemText}>{b.label}</Text>
                    {filterBulan === b.val ? <Check size={16} color={COLORS.hijau800} /> : null}
                  </TouchableOpacity>
                ))}
              </>
            ) : (
              <>
                <TouchableOpacity
                  style={[styles.dropdownItem, filterTahun === null && styles.dropdownItemActive]}
                  onPress={() => {
                    setFilterTahun(null);
                    setOpenFilterDrop(null);
                  }}
                >
                  <Text style={styles.dropdownItemText}>Semua Tahun</Text>
                  {filterTahun === null ? <Check size={16} color={COLORS.hijau800} /> : null}
                </TouchableOpacity>
                {yearOptions.map((yr) => (
                  <TouchableOpacity
                    key={yr}
                    style={[styles.dropdownItem, filterTahun === yr && styles.dropdownItemActive]}
                    onPress={() => {
                      setFilterTahun(yr);
                      setOpenFilterDrop(null);
                    }}
                  >
                    <Text style={styles.dropdownItemText}>{yr}</Text>
                    {filterTahun === yr ? <Check size={16} color={COLORS.hijau800} /> : null}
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
      ) : scope === 'semua' ? (
        <FlatList
          data={groupedRows}
          keyExtractor={(group) => group.key}
          contentContainerStyle={
            groupedRows.length === 0 ? styles.emptyContainer : styles.listContent
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadData(true)}
              colors={[COLORS.hijau800]}
            />
          }
          ListEmptyComponent={
            <View style={styles.emptyBox}>
              <FileText size={32} color={COLORS.hijau800} />
              <Text style={styles.emptyTitle}>Belum Ada Laporan Bulanan</Text>
              <Text style={styles.emptyDesc}>
                Belum ada laporan bulanan yang dikirim pada periode ini.
              </Text>
            </View>
          }
          renderItem={({ item: group }) => {
            const single = group.items.length === 1 ? group.items[0] : null;
            const menungguCount = group.items.filter((x) => x.status === 'terkirim').length;
            const disetujuiCount = group.items.filter((x) => x.status === 'disetujui').length;
            const revisiCount = group.items.filter((x) => x.status === 'revisi').length;
            const st = single
              ? statusStyle(single.status)
              : menungguCount > 0
                ? { bg: '#e3effa', text: '#1d4ed8', label: `${menungguCount} Menunggu` }
                : revisiCount > 0
                  ? { bg: COLORS.bahaya100, text: COLORS.bahaya, label: `${revisiCount} Revisi` }
                  : disetujuiCount === group.items.length
                    ? { bg: COLORS.hijau100, text: COLORS.hijau800, label: 'Semua Disetujui' }
                    : { bg: COLORS.emas100, text: COLORS.emas800, label: `${group.items.length} Bidang` };
            const bidangSummary = group.items
              .map((x) => x.bidang)
              .filter(Boolean)
              .join(' • ');

            return (
              <TouchableOpacity
                style={styles.card}
                onPress={() => {
                  if (single) {
                    openReviewOrDetail(single);
                  } else {
                    setSelectedGroupKey(group.key);
                  }
                }}
                activeOpacity={0.78}
              >
                <View style={styles.cardTop}>
                  <View style={styles.periodeBadge}>
                    <Text style={styles.periodeText}>{group.periode_label}</Text>
                  </View>
                  <View style={[styles.statusBadge, { backgroundColor: st.bg }]}>
                    <Text style={[styles.statusText, { color: st.text }]}>{st.label}</Text>
                  </View>
                </View>

                <Text style={styles.title} numberOfLines={2}>
                  {single ? single.judul : `Laporan ${group.pelapor_role_label}`}
                </Text>
                <Text style={styles.pelapor}>
                  {group.pelapor_nama} • {group.pelapor_role_label}
                  {!single ? ` (${group.items.length} Bidang)` : ''}
                </Text>
                {!single && bidangSummary ? (
                  <Text style={[styles.pelapor, { color: COLORS.hijau800 }]} numberOfLines={2}>
                    {bidangSummary}
                  </Text>
                ) : null}

                <View style={styles.cardActionRow}>
                  <View style={{ flex: 1 }} />
                  {single && canDeleteItem(single) ? (
                    <TouchableOpacity
                      style={styles.deleteChipBtn}
                      onPress={() => handleDeleteLaporan(single)}
                    >
                      <Trash2 size={13} color={COLORS.bahaya} />
                      <Text style={styles.deleteChipText}>Hapus</Text>
                    </TouchableOpacity>
                  ) : null}
                  <TouchableOpacity
                    style={styles.reviewActionBtn}
                    onPress={() => {
                      if (single) {
                        openReviewOrDetail(single);
                      } else {
                        setSelectedGroupKey(group.key);
                      }
                    }}
                  >
                    <CheckCircle2 size={14} color={COLORS.putih} />
                    <Text style={styles.reviewActionText}>
                      {single
                        ? single.status === 'terkirim'
                          ? 'Tinjau Laporan'
                          : 'Detail / Keputusan'
                        : 'Lihat Detail'}
                    </Text>
                  </TouchableOpacity>
                </View>
              </TouchableOpacity>
            );
          }}
        />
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
              onRefresh={() => void loadData(true)}
              colors={[COLORS.hijau800]}
            />
          }
          ListEmptyComponent={
            <View style={styles.emptyBox}>
              <FileText size={32} color={COLORS.hijau800} />
              <Text style={styles.emptyTitle}>Belum Ada Laporan Bulanan</Text>
              <Text style={styles.emptyDesc}>
                Ketuk tombol + untuk menyusun laporan bulanan.
              </Text>
            </View>
          }
          renderItem={({ item }) => {
            const st = statusStyle(item.status);
            const canEditOwn = item.status === 'draft' || item.status === 'revisi';
            return (
              <TouchableOpacity
                style={styles.card}
                onPress={() => {
                  if (canEditOwn) {
                    openForm(item);
                  } else {
                    openReviewOrDetail(item);
                  }
                }}
                activeOpacity={0.78}
              >
                <View style={styles.cardTop}>
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, flexShrink: 1 }}>
                    <View style={styles.periodeBadge}>
                      <Text style={styles.periodeText}>{item.periode_label}</Text>
                    </View>
                    {item.bidang ? (
                      <View style={[styles.periodeBadge, { backgroundColor: COLORS.emas100 }]}>
                        <Text style={[styles.periodeText, { color: COLORS.emas800 }]} numberOfLines={1}>
                          {item.bidang}
                        </Text>
                      </View>
                    ) : null}
                  </View>
                  <View style={[styles.statusBadge, { backgroundColor: st.bg }]}>
                    <Text style={[styles.statusText, { color: st.text }]}>{st.label}</Text>
                  </View>
                </View>

                <Text style={styles.title} numberOfLines={2}>{item.judul}</Text>

                <View style={styles.cardActionRow}>
                  <View style={{ flex: 1 }} />
                  {canDeleteItem(item) ? (
                    <TouchableOpacity
                      style={styles.deleteChipBtn}
                      onPress={() => handleDeleteLaporan(item)}
                    >
                      <Trash2 size={13} color={COLORS.bahaya} />
                      <Text style={styles.deleteChipText}>Hapus</Text>
                    </TouchableOpacity>
                  ) : null}
                  {scope === 'uks' && item.status === 'terkirim' ? (
                    <TouchableOpacity
                      style={[styles.detailChipBtn, { backgroundColor: COLORS.hijau800 }]}
                      onPress={() => {
                        Alert.alert(
                          'Setujui & Teruskan Laporan UKS',
                          `Setujui "${item.judul}" dan langsung teruskan ke Ketua Umum / Sekretaris tanpa membuat ulang?`,
                          [
                            { text: 'Batal', style: 'cancel' },
                            {
                              text: 'Setujui & Teruskan',
                              onPress: () => {
                                void (async () => {
                                  try {
                                    const res = await apiRequest<{ message: string }>(
                                      `/laporan-bulanan/${item.id}/teruskan-uks`,
                                      {
                                        method: 'POST',
                                        body: { status: 'disetujui' },
                                      }
                                    );
                                    Alert.alert('Berhasil', res.message);
                                    await loadData(true);
                                  } catch (err: any) {
                                    Alert.alert('Gagal', err?.message || 'Tidak dapat meneruskan laporan.');
                                  }
                                })();
                              },
                            },
                          ]
                        );
                      }}
                    >
                      <Text style={[styles.detailChipText, { color: COLORS.putih }]}>
                        Setujui &amp; Teruskan
                      </Text>
                    </TouchableOpacity>
                  ) : null}
                  <TouchableOpacity
                    style={styles.detailChipBtn}
                    onPress={() =>
                      canEditOwn ? openForm(item) : openReviewOrDetail(item)
                    }
                  >
                    <Text style={styles.detailChipText}>
                      {canEditOwn ? 'Lanjutkan / Kirim' : 'Lihat Detail'}
                    </Text>
                  </TouchableOpacity>
                </View>
              </TouchableOpacity>
            );
          }}
        />
      )}

      {scope === 'saya' ? (
        <TouchableOpacity
          style={[styles.fab, { bottom: Math.max(insets.bottom + 16, 24) }]}
          onPress={() => openForm()}
          activeOpacity={0.85}
        >
          <Plus size={24} color={COLORS.putih} strokeWidth={2.3} />
        </TouchableOpacity>
      ) : null}

      {/* Modal Form Laporan Bulanan */}
      <Modal
        visible={formVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setFormVisible(false)}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <ScrollView
            contentContainerStyle={styles.modalScrollCenter}
            keyboardShouldPersistTaps="handled"
          >
            <View style={styles.modalCard}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>
                  {editingItem ? 'Ubah Laporan Bulanan' : 'Buat Laporan Bulanan'}
                </Text>
                <TouchableOpacity onPress={() => setFormVisible(false)}>
                  <X size={20} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              </View>

              {/* Dropdown Bulan & Dropdown Tahun */}
              <View style={styles.rowTwo}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Periode Bulan *</Text>
                  <TouchableOpacity
                    style={styles.dropdownTrigger}
                    onPress={() =>
                      setOpenFormDrop((p) => (p === 'bulan' ? null : 'bulan'))
                    }
                  >
                    <Text style={styles.dropdownTriggerText}>{getBulanLabel(bulan)}</Text>
                    {openFormDrop === 'bulan' ? (
                      <ChevronUp size={18} color={COLORS.hijau800} />
                    ) : (
                      <ChevronDown size={18} color={COLORS.hijau800} />
                    )}
                  </TouchableOpacity>
                </View>

                <View style={{ width: 120 }}>
                  <Text style={styles.label}>Tahun *</Text>
                  <TouchableOpacity
                    style={styles.dropdownTrigger}
                    onPress={() =>
                      setOpenFormDrop((p) => (p === 'tahun' ? null : 'tahun'))
                    }
                  >
                    <Text style={styles.dropdownTriggerText}>{tahun}</Text>
                    {openFormDrop === 'tahun' ? (
                      <ChevronUp size={18} color={COLORS.hijau800} />
                    ) : (
                      <ChevronDown size={18} color={COLORS.hijau800} />
                    )}
                  </TouchableOpacity>
                </View>
              </View>

              {openFormDrop === 'bulan' || openFormDrop === 'tahun' ? (
                <View style={styles.formDropdownBox}>
                  <ScrollView style={{ maxHeight: 190 }} nestedScrollEnabled>
                    {openFormDrop === 'bulan'
                      ? BULAN_OPTIONS.map((b) => {
                          const selected = bulan === b.val;
                          return (
                            <TouchableOpacity
                              key={b.val}
                              style={[styles.dropdownItem, selected && styles.dropdownItemActive]}
                              onPress={() => {
                                setBulan(b.val);
                                setOpenFormDrop(null);
                              }}
                            >
                              <Text style={styles.dropdownItemText}>{b.label}</Text>
                              {selected ? <Check size={16} color={COLORS.hijau800} /> : null}
                            </TouchableOpacity>
                          );
                        })
                      : yearOptions.map((yr) => {
                          const selected = tahun === yr;
                          return (
                            <TouchableOpacity
                              key={yr}
                              style={[styles.dropdownItem, selected && styles.dropdownItemActive]}
                              onPress={() => {
                                setTahun(yr);
                                setOpenFormDrop(null);
                              }}
                            >
                              <Text style={styles.dropdownItemText}>{yr}</Text>
                              {selected ? <Check size={16} color={COLORS.hijau800} /> : null}
                            </TouchableOpacity>
                          );
                        })}
                  </ScrollView>
                </View>
              ) : null}

              {bidangOptions.length > 0 ? (
                <View style={{ marginBottom: 4 }}>
                  <Text style={styles.label}>Bidang Naungan *</Text>
                  <TouchableOpacity
                    style={styles.dropdownTrigger}
                    onPress={() =>
                      setOpenFormDrop((p) => (p === 'bidang' ? null : 'bidang'))
                    }
                  >
                    <Text style={styles.dropdownTriggerText}>
                      {bidang || bidangOptions[0]}
                    </Text>
                    {openFormDrop === 'bidang' ? (
                      <ChevronUp size={18} color={COLORS.hijau800} />
                    ) : (
                      <ChevronDown size={18} color={COLORS.hijau800} />
                    )}
                  </TouchableOpacity>

                  {openFormDrop === 'bidang' ? (
                    <View style={styles.formDropdownBox}>
                      {bidangOptions.map((b) => {
                        const selected = bidang === b;
                        return (
                          <TouchableOpacity
                            key={b}
                            style={[
                              styles.dropdownItem,
                              selected && styles.dropdownItemActive,
                            ]}
                            onPress={() => {
                              setBidang(b);
                              setOpenFormDrop(null);
                            }}
                          >
                            <Text style={styles.dropdownItemText}>{b}</Text>
                            {selected ? (
                              <Check size={16} color={COLORS.hijau800} />
                            ) : null}
                          </TouchableOpacity>
                        );
                      })}
                    </View>
                  ) : null}
                </View>
              ) : null}

              <Text style={styles.label}>Judul Laporan *</Text>
              <TextInput
                style={styles.input}
                value={judul}
                onChangeText={setJudul}
                placeholder="Contoh: Laporan Bulanan Bendahara Desember 2026"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Ringkasan Kegiatan &amp; Capaian *</Text>
              <TextInput
                style={[styles.input, { height: 90, paddingTop: 10 }]}
                multiline
                textAlignVertical="top"
                value={ringkasan}
                onChangeText={setRingkasan}
                placeholder="Uraikan kegiatan yang telah dilaksanakan..."
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Kendala / Evaluasi *</Text>
              <TextInput
                style={[styles.input, { height: 66, paddingTop: 10 }]}
                multiline
                textAlignVertical="top"
                value={kendala}
                onChangeText={setKendala}
                placeholder="Uraikan kendala atau evaluasi kegiatan..."
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Rencana Bulan Depan</Text>
              <TextInput
                style={[styles.input, { height: 66, paddingTop: 10 }]}
                multiline
                textAlignVertical="top"
                value={rencana}
                onChangeText={setRencana}
                placeholder="Opsional"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Lampiran Berkas (PDF / Dokumen / Foto, maks 5 MB)</Text>
              <TouchableOpacity
                style={styles.pickBtn}
                onPress={() =>
                  void (async () => {
                    const p = await pickDocumentFile();
                    if (p) setPickedFile(p);
                  })()
                }
              >
                <Paperclip size={16} color={COLORS.hijau800} />
                <Text style={styles.pickBtnText} numberOfLines={1}>
                  {pickedFile
                    ? pickedFile.name
                    : editingItem?.has_lampiran
                      ? 'Ganti Lampiran (Opsional)'
                      : 'Pilih PDF / Dokumen / Foto'}
                </Text>
              </TouchableOpacity>

              <View style={styles.actionRow}>
                <TouchableOpacity
                  style={styles.draftBtn}
                  onPress={() => void handleSave('draft')}
                  disabled={saving}
                >
                  <Text style={styles.draftBtnText}>Simpan Draf</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  style={styles.sendBtn}
                  onPress={() => void handleSave('terkirim')}
                  disabled={saving}
                >
                  {saving ? (
                    <ActivityIndicator color={COLORS.putih} />
                  ) : (
                    <>
                      <Send size={16} color={COLORS.putih} />
                      <Text style={styles.sendBtnText}>Kirim</Text>
                    </>
                  )}
                </TouchableOpacity>
              </View>
            </View>
          </ScrollView>
        </KeyboardAvoidingView>
      </Modal>

      {/* Modal Daftar Bidang dalam Kelompok Laporan */}
      <Modal
        visible={Boolean(selectedGroup) && !detailItem}
        transparent
        animationType="slide"
        onRequestClose={() => setSelectedGroupKey(null)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.reviewModalCard}>
            <View style={styles.modalHeader}>
              <View style={{ flex: 1 }}>
                <Text style={styles.modalTitle}>
                  {selectedGroup
                    ? `Laporan ${selectedGroup.pelapor_role_label}`
                    : 'Detail Laporan'}
                </Text>
                {selectedGroup ? (
                  <Text style={styles.pelapor}>
                    {selectedGroup.pelapor_nama} • {selectedGroup.periode_label}
                  </Text>
                ) : null}
              </View>
              <TouchableOpacity onPress={() => setSelectedGroupKey(null)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <ScrollView
              showsVerticalScrollIndicator={false}
              contentContainerStyle={{ gap: 10, paddingBottom: 8 }}
            >
              {(selectedGroup?.items ?? []).map((sub) => {
                const subSt = statusStyle(sub.status);
                return (
                  <TouchableOpacity
                    key={sub.id}
                    style={[styles.card, { marginBottom: 0 }]}
                    onPress={() => openReviewOrDetail(sub)}
                    activeOpacity={0.8}
                  >
                    <View style={styles.cardTop}>
                      <View style={[styles.periodeBadge, { backgroundColor: COLORS.emas100 }]}>
                        <Text style={[styles.periodeText, { color: COLORS.emas800 }]}>
                          {sub.bidang || 'Laporan'}
                        </Text>
                      </View>
                      <View style={[styles.statusBadge, { backgroundColor: subSt.bg }]}>
                        <Text style={[styles.statusText, { color: subSt.text }]}>
                          {subSt.label}
                        </Text>
                      </View>
                    </View>

                    <Text style={styles.title} numberOfLines={2}>
                      {sub.judul}
                    </Text>

                    <View style={styles.cardActionRow}>
                      <View style={{ flex: 1 }} />
                      {canDeleteItem(sub) ? (
                        <TouchableOpacity
                          style={styles.deleteChipBtn}
                          onPress={() => handleDeleteLaporan(sub)}
                        >
                          <Trash2 size={13} color={COLORS.bahaya} />
                          <Text style={styles.deleteChipText}>Hapus</Text>
                        </TouchableOpacity>
                      ) : null}
                      <TouchableOpacity
                        style={styles.reviewActionBtn}
                        onPress={() => openReviewOrDetail(sub)}
                      >
                        <CheckCircle2 size={14} color={COLORS.putih} />
                        <Text style={styles.reviewActionText}>
                          {sub.status === 'terkirim' ? 'Tinjau Laporan' : 'Detail / Keputusan'}
                        </Text>
                      </TouchableOpacity>
                    </View>
                  </TouchableOpacity>
                );
              })}
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Modal Tinjau & Detail Laporan (Lengkap + Lampiran Langsung) */}
      <Modal
        visible={Boolean(detailItem)}
        transparent
        animationType="slide"
        onRequestClose={() => setDetailItem(null)}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.reviewModalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>
                {isAdminSuper && scope === 'semua'
                  ? 'Tinjau Laporan Bulanan'
                  : 'Detail Laporan Bulanan'}
              </Text>
              <TouchableOpacity onPress={() => setDetailItem(null)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            {detailItem ? (
              <ScrollView
                showsVerticalScrollIndicator={false}
                keyboardShouldPersistTaps="handled"
                contentContainerStyle={{ gap: 12, paddingBottom: 8 }}
              >
                <View style={styles.reviewMetaBox}>
                  <View style={styles.cardTop}>
                    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, flexShrink: 1 }}>
                      <View style={styles.periodeBadge}>
                        <Text style={styles.periodeText}>{detailItem.periode_label}</Text>
                      </View>
                      {detailItem.bidang ? (
                        <View style={[styles.periodeBadge, { backgroundColor: COLORS.emas100 }]}>
                          <Text style={[styles.periodeText, { color: COLORS.emas800 }]}>
                            {detailItem.bidang}
                          </Text>
                        </View>
                      ) : null}
                    </View>
                    <View
                      style={[
                        styles.statusBadge,
                        { backgroundColor: statusStyle(detailItem.status).bg },
                      ]}
                    >
                      <Text
                        style={[
                          styles.statusText,
                          { color: statusStyle(detailItem.status).text },
                        ]}
                      >
                        {statusStyle(detailItem.status).label}
                      </Text>
                    </View>
                  </View>

                  <Text style={styles.reviewJudul}>{detailItem.judul}</Text>
                  <Text style={styles.pelapor}>
                    Pelapor: {detailItem.pelapor_nama} ({detailItem.pelapor_role_label})
                  </Text>
                  {detailItem.dikirim_at_formatted ? (
                    <Text style={styles.metaDate}>
                      Dikirim pada {detailItem.dikirim_at_formatted}
                    </Text>
                  ) : null}
                </View>

                <View style={styles.sectionBox}>
                  <Text style={styles.sectionLabel}>Ringkasan Kegiatan &amp; Capaian</Text>
                  <Text style={styles.sectionText}>{detailItem.ringkasan_kegiatan}</Text>
                </View>

                {detailItem.kendala ? (
                  <View style={styles.sectionBox}>
                    <Text style={styles.sectionLabel}>Kendala / Evaluasi</Text>
                    <Text style={styles.sectionText}>{detailItem.kendala}</Text>
                  </View>
                ) : null}

                {detailItem.rencana_bulan_depan ? (
                  <View style={styles.sectionBox}>
                    <Text style={styles.sectionLabel}>Rencana Bulan Depan</Text>
                    <Text style={styles.sectionText}>{detailItem.rencana_bulan_depan}</Text>
                  </View>
                ) : null}

                {renderInlineLampiran(detailItem)}

                {detailItem.ditinjau_at_formatted && detailItem.peninjau_nama ? (
                  <View style={styles.reviewHistoryBox}>
                    <Text style={styles.sectionLabel}>Riwayat Peninjauan</Text>
                    <Text style={styles.metaDate}>
                      Oleh {detailItem.peninjau_nama} • {detailItem.ditinjau_at_formatted}
                    </Text>
                    {detailItem.catatan_admin ? (
                      <Text style={styles.sectionText}>{detailItem.catatan_admin}</Text>
                    ) : null}
                  </View>
                ) : null}

                {isAdminSuper && scope === 'semua' ? (
                  <View style={styles.decisionPanel}>
                    <Text style={styles.sectionLabel}>Keputusan Peninjauan</Text>
                    <TextInput
                      style={[styles.input, { height: 80, paddingTop: 10, backgroundColor: COLORS.putih }]}
                      multiline
                      textAlignVertical="top"
                      value={reviewCatatan}
                      onChangeText={setReviewCatatan}
                      placeholder="Catatan persetujuan (opsional) atau alasan revisi (wajib jika revisi)..."
                      placeholderTextColor={COLORS.tintaLembut}
                    />

                    <View style={styles.actionRow}>
                      <TouchableOpacity
                        style={styles.revisiBtn}
                        onPress={() => void handleReview('revisi')}
                        disabled={reviewing}
                      >
                        <RotateCcw size={15} color={COLORS.bahaya} />
                        <Text style={styles.revisiBtnText}>Minta Revisi</Text>
                      </TouchableOpacity>
                      <TouchableOpacity
                        style={styles.sendBtn}
                        onPress={() => void handleReview('disetujui')}
                        disabled={reviewing}
                      >
                        {reviewing ? (
                          <ActivityIndicator color={COLORS.putih} />
                        ) : (
                          <>
                            <CheckCircle2 size={16} color={COLORS.putih} />
                            <Text style={styles.sendBtnText}>Setujui</Text>
                          </>
                        )}
                      </TouchableOpacity>
                    </View>
                  </View>
                ) : null}

                {canDeleteItem(detailItem) ? (
                  <TouchableOpacity
                    style={styles.deleteModalBtn}
                    onPress={() => handleDeleteLaporan(detailItem)}
                    disabled={reviewing}
                  >
                    <Trash2 size={15} color={COLORS.bahaya} />
                    <Text style={styles.revisiBtnText}>Hapus Laporan</Text>
                  </TouchableOpacity>
                ) : null}
              </ScrollView>
            ) : null}
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Modal Pratinjau Lampiran Cepat Tanpa Mengunduh */}
      <Modal
        visible={Boolean(lampiranModalItem)}
        transparent
        animationType="fade"
        onRequestClose={() => setLampiranModalItem(null)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.reviewModalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle} numberOfLines={1}>
                Pratinjau Lampiran
              </Text>
              <TouchableOpacity onPress={() => setLampiranModalItem(null)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>
            {lampiranModalItem ? (
              <ScrollView showsVerticalScrollIndicator={false}>
                {renderInlineLampiran(lampiranModalItem)}
              </ScrollView>
            ) : null}
          </View>
        </View>
      </Modal>

      {/* Modal Zoom Gambar Fullscreen */}
      <Modal
        visible={Boolean(zoomImageUrl)}
        transparent
        animationType="fade"
        onRequestClose={() => setZoomImageUrl(null)}
      >
        <View style={styles.zoomBackdrop}>
          <TouchableOpacity
            style={[styles.zoomCloseBtn, { top: Math.max(insets.top + 12, 24) }]}
            onPress={() => setZoomImageUrl(null)}
          >
            <X size={24} color={COLORS.putih} />
          </TouchableOpacity>
          {zoomImageUrl ? (
            <ScrollView
              maximumZoomScale={4}
              minimumZoomScale={1}
              contentContainerStyle={styles.zoomContent}
            >
              <Image
                source={{ uri: zoomImageUrl }}
                style={styles.zoomImg}
                resizeMode="contain"
              />
            </ScrollView>
          ) : null}
        </View>
      </Modal>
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
  tabBar: {
    flexDirection: 'row',
    backgroundColor: COLORS.putih,
    padding: 8,
    gap: 8,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  tabBtn: {
    flex: 1,
    height: 38,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
  },
  tabBtnActive: { backgroundColor: COLORS.hijau800 },
  tabText: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  tabTextActive: { color: COLORS.putih },
  filterBar: {
    flexDirection: 'row',
    gap: 8,
    paddingHorizontal: SPACING.md,
    paddingVertical: 10,
    backgroundColor: COLORS.putih,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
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
  filterDropText: { fontSize: 12, fontWeight: '700', color: COLORS.tinta },
  filterDropMenu: {
    marginHorizontal: SPACING.md,
    marginTop: 4,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    elevation: 4,
  },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  listContent: { padding: SPACING.md, paddingBottom: 96, gap: 10 },
  emptyContainer: { flexGrow: 1, justifyContent: 'center', padding: SPACING.xl },
  emptyBox: { alignItems: 'center', gap: 8 },
  emptyTitle: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta },
  emptyDesc: { fontSize: 12.5, color: COLORS.tintaLembut, textAlign: 'center' },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 6,
  },
  cardTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 },
  periodeBadge: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: RADIUS.sm,
  },
  periodeText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  statusBadge: { paddingHorizontal: 10, paddingVertical: 3, borderRadius: RADIUS.full },
  statusText: { fontSize: 11, fontWeight: '800' },
  title: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  pelapor: { fontSize: 11.5, fontWeight: '700', color: COLORS.hijau800 },
  summary: { fontSize: 12, color: COLORS.tintaLembut, lineHeight: 19 },
  noteAdmin: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.emas800,
    backgroundColor: COLORS.emas100,
    padding: 8,
    borderRadius: RADIUS.sm,
  },
  cardActionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginTop: 6,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: '#edf3ee',
  },
  previewChipBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
  },
  previewChipText: { fontSize: 11.5, fontWeight: '800', color: COLORS.hijau800 },
  reviewActionBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
  },
  reviewActionText: { fontSize: 11.5, fontWeight: '800', color: COLORS.putih },
  detailChipBtn: {
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
  },
  detailChipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta },
  deleteChipBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.bahaya100,
    borderWidth: 1,
    borderColor: COLORS.bahaya,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
  },
  deleteChipText: { fontSize: 11.5, fontWeight: '800', color: COLORS.bahaya },
  deleteModalBtn: {
    height: 44,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.bahaya100,
    borderWidth: 1,
    borderColor: COLORS.bahaya,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    marginTop: 4,
  },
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
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(15, 61, 33, 0.45)',
    justifyContent: 'center',
    padding: SPACING.md,
  },
  modalScrollCenter: { flexGrow: 1, justifyContent: 'center' },
  modalCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 8,
  },
  reviewModalCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 10,
    maxHeight: '90%',
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 4,
  },
  modalTitle: { fontSize: 15, fontWeight: '800', color: COLORS.tinta, flex: 1 },
  rowTwo: { flexDirection: 'row', gap: 10 },
  label: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta, marginTop: 4 },
  dropdownTrigger: {
    height: 44,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  dropdownTriggerText: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta },
  formDropdownBox: {
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.putih,
    overflow: 'hidden',
  },
  dropdownItem: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f1f5f2',
  },
  dropdownItemActive: { backgroundColor: COLORS.hijau50 },
  dropdownItemText: { fontSize: 12.5, fontWeight: '600', color: COLORS.tinta },
  input: {
    height: 44,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    fontSize: 12.5,
    color: COLORS.tinta,
  },
  pickBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    height: 44,
    paddingHorizontal: 12,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderStyle: 'dashed',
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.hijau50,
  },
  pickBtnText: { flex: 1, fontSize: 11.5, fontWeight: '700', color: COLORS.hijau800 },
  actionRow: { flexDirection: 'row', gap: 10, marginTop: 6 },
  draftBtn: {
    flex: 1,
    height: 46,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: COLORS.hijau700,
    alignItems: 'center',
    justifyContent: 'center',
  },
  draftBtnText: { fontSize: 12.5, fontWeight: '800', color: COLORS.hijau800 },
  revisiBtn: {
    flex: 1,
    height: 46,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.bahaya100,
    borderWidth: 1,
    borderColor: COLORS.bahaya,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  revisiBtnText: { fontSize: 12.5, fontWeight: '800', color: COLORS.bahaya },
  sendBtn: {
    flex: 1,
    height: 46,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  sendBtnText: { fontSize: 12.5, fontWeight: '800', color: COLORS.putih },
  reviewMetaBox: {
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
    padding: 12,
    gap: 4,
  },
  reviewJudul: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta, marginTop: 4 },
  metaDate: { fontSize: 11, color: COLORS.tintaLembut },
  sectionBox: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
    padding: 12,
    gap: 4,
  },
  sectionLabel: { fontSize: 11.5, fontWeight: '800', color: COLORS.hijau800, textTransform: 'uppercase' },
  sectionText: { fontSize: 12.5, color: COLORS.tinta, lineHeight: 20 },
  lampiranPreviewWrap: {
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
    padding: 12,
    gap: 8,
  },
  lampiranHeader: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  extBadge: {
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  extBadgeText: { fontSize: 10, fontWeight: '800', color: COLORS.putih },
  previewList: { gap: 8 },
  previewPageCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
    overflow: 'hidden',
  },
  previewPageImg: { width: '100%', height: 260, backgroundColor: '#f8faf8' },
  previewPageFoot: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 10,
    paddingVertical: 6,
    backgroundColor: COLORS.hijau50,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  previewPageNum: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  zoomHint: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  previewFallbackBox: {
    backgroundColor: COLORS.putih,
    padding: 12,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    gap: 8,
    alignItems: 'flex-start',
  },
  previewFallbackText: { fontSize: 11.5, color: COLORS.tintaLembut },
  fallbackBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
  },
  fallbackBtnText: { fontSize: 11.5, fontWeight: '800', color: COLORS.hijau800 },
  secondarySaveLink: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    paddingVertical: 4,
  },
  secondarySaveText: { fontSize: 11, fontWeight: '600', color: COLORS.tintaLembut },
  reviewHistoryBox: {
    backgroundColor: COLORS.emas100,
    borderRadius: RADIUS.md,
    padding: 12,
    gap: 4,
  },
  decisionPanel: {
    backgroundColor: COLORS.hijau50,
    borderWidth: 1.5,
    borderColor: '#b7dec7',
    borderRadius: RADIUS.md,
    padding: 12,
    gap: 8,
  },
  zoomBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.92)',
    justifyContent: 'center',
  },
  zoomCloseBtn: {
    position: 'absolute',
    right: 20,
    zIndex: 10,
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: 'rgba(255,255,255,0.18)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  zoomContent: { flexGrow: 1, justifyContent: 'center', alignItems: 'center', padding: 12 },
  zoomImg: { width: '100%', height: 560 },
});
