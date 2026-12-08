import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  KeyboardAvoidingView,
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
import { AnimatedNumber, formatRupiah } from '../components/AnimatedNumber';
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  FileText,
  Plus,
  Search,
  Trash2,
  X,
} from 'lucide-react-native';
import {
  ApiError,
  apiRequest,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { useAuth } from '../context/AuthContext';
import {
  SantriItem,
  SantriListResponse,
  SuratUksItem,
  SuratUksListResponse,
  SuratUksStats,
} from '../types/api';

const STATUS_OPTIONS = [
  { k: 'tersedia', l: 'Stok Tersedia' },
  { k: 'terjual', l: 'Sedang Izin' },
  { k: 'kembali', l: 'Sudah Kembali' },
  { k: '', l: 'Semua' },
];

export function SuratUksScreen() {
  const { user } = useAuth();
  const canManageSuratUks =
    user?.role === 'admin_super' || Boolean(user?.permissions?.surat_uks);
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [items, setItems] = useState<SuratUksItem[]>([]);
  const [stats, setStats] = useState<SuratUksStats | null>(null);
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<string>('tersedia');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [showAddModal, setShowAddModal] = useState(false);
  const [showBlangkoModal, setShowBlangkoModal] = useState(false);
  const [selectedKodeTersedia, setSelectedKodeTersedia] = useState<string | null>(null);

  const [namaSantri, setNamaSantri] = useState('');
  const [selectedSantriId, setSelectedSantriId] = useState<number | null>(null);
  const [santriMatches, setSantriMatches] = useState<SantriItem[]>([]);
  const [santriDropdownOpen, setSantriDropdownOpen] = useState(false);
  const [kelas, setKelas] = useState('');
  const [asrama, setAsrama] = useState('');
  const [jenis, setJenis] = useState<'pulang' | 'sakit'>('pulang');
  const [statusBayar, setStatusBayar] = useState<'lunas' | 'bon'>('lunas');
  const [openDrop, setOpenDrop] = useState<'jenis' | 'bayar' | null>(null);
  const [blangkoJumlah, setBlangkoJumlah] = useState('5');
  const [submitting, setSubmitting] = useState(false);

  const loadData = useCallback(
    async (isRefresh = false) => {
      if (isRefresh) setRefreshing(true);
      else setLoading(true);

      try {
        const params = new URLSearchParams();
        params.set('per_page', '30');
        if (appliedSearch) params.set('q', appliedSearch);
        if (statusFilter) params.set('status', statusFilter);

        const res = await apiRequest<SuratUksListResponse>(
          `/surat-uks?${params.toString()}`
        );
        setItems(res.surat_uks ?? []);
        setStats(res.stats);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat Surat UKS.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [appliedSearch, statusFilter]
  );

  useFocusEffect(
    useCallback(() => {
      void loadData(false);
    }, [loadData])
  );

  useEffect(() => {
    const t = setTimeout(() => setAppliedSearch(search.trim()), 150);
    return () => clearTimeout(t);
  }, [search]);

  const visibleItems = useMemo(() => {
    const q = search.trim().toLowerCase();
    return items.filter((item) => {
      if (statusFilter && item.status !== statusFilter) return false;
      if (!q) return true;
      return (
        (item.nama_santri ?? '').toLowerCase().includes(q) ||
        (item.kelas ?? '').toLowerCase().includes(q) ||
        (item.asrama ?? '').toLowerCase().includes(q) ||
        (item.kode_verifikasi ?? '').toLowerCase().includes(q)
      );
    });
  }, [items, search, statusFilter]);

  // Pencarian santri otomatis untuk ketik + dropdown
  useEffect(() => {
    if (!showAddModal) return;
    const q = namaSantri.trim();
    const timer = setTimeout(() => {
      void (async () => {
        try {
          const qs = q ? `q=${encodeURIComponent(q)}&per_page=10` : 'per_page=10';
          const res = await apiRequest<SantriListResponse>(`/santri?${qs}`);
          const list = res.santris ?? [];
          setSantriMatches(list);
          // Jika ketikan persis sama dengan 1 nama santri, isi kelas & asrama otomatis
          if (q && !selectedSantriId) {
            const exact = list.find(
              (s) => s.nama.trim().toLowerCase() === q.toLowerCase()
            );
            if (exact) {
              setSelectedSantriId(exact.id);
              setKelas(exact.kelas || '');
              setAsrama(exact.kamar || '');
            }
          }
        } catch {
          setSantriMatches([]);
        }
      })();
    }, 250);
    return () => clearTimeout(timer);
  }, [namaSantri, selectedSantriId, showAddModal]);

  const handleSelectSantri = (s: SantriItem) => {
    setSelectedSantriId(s.id);
    setNamaSantri(s.nama);
    setKelas(s.kelas || '');
    setAsrama(s.kamar || '');
    setSantriDropdownOpen(false);
  };

  const handleSaveManualOrKode = async () => {
    if (!namaSantri.trim() || !kelas.trim() || !asrama.trim()) {
      Alert.alert('Periksa Isian', 'Nama santri, kelas, dan asrama wajib diisi.');
      return;
    }

    setSubmitting(true);
    try {
      const res = selectedKodeTersedia
        ? await apiRequest<{ message: string }>('/surat-uks/catat-terjual-kode', {
            method: 'POST',
            body: {
              kode_verifikasi: selectedKodeTersedia,
              santri_id: selectedSantriId,
              nama_santri: namaSantri.trim(),
              kelas: kelas.trim(),
              asrama: asrama.trim(),
              status_pembayaran: statusBayar,
            },
          })
        : await apiRequest<{ message: string }>('/surat-uks', {
            method: 'POST',
            body: {
              santri_id: selectedSantriId,
              nama_santri: namaSantri.trim(),
              kelas: kelas.trim(),
              asrama: asrama.trim(),
              jenis,
              status_pembayaran: statusBayar,
            },
          });
      Alert.alert('Berhasil', res.message);

      setShowAddModal(false);
      setSelectedKodeTersedia(null);
      setSelectedSantriId(null);
      setNamaSantri('');
      setKelas('');
      setAsrama('');
      setSantriDropdownOpen(false);
      setOpenDrop(null);
      void loadData(false);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal menyimpan surat UKS.'
      );
    } finally {
      setSubmitting(false);
    }
  };

  const handleGenerateBlangko = async () => {
    const jumlahNum = parseInt(blangkoJumlah, 10);
    if (!jumlahNum || jumlahNum < 1) {
      Alert.alert('Periksa Isian', 'Masukkan jumlah lembar minimal 1.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await apiRequest<{ message: string }>(
        '/surat-uks/generate-blangko',
        {
          method: 'POST',
          body: { jenis, jumlah: jumlahNum },
        }
      );
      Alert.alert('Berhasil', res.message);
      setShowBlangkoModal(false);
      void loadData(false);
    } catch (err: any) {
      Alert.alert('Gagal', err?.message || 'Gagal menerbitkan blangko.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleAction = async (
    item: SuratUksItem,
    action: 'lunasi' | 'kembali'
  ) => {
    try {
      const res = await apiRequest<{ message: string }>(
        `/surat-uks/${item.id}/${action}`,
        { method: 'POST' }
      );
      Alert.alert('Berhasil', res.message);
      void loadData(false);
    } catch (err: any) {
      Alert.alert('Gagal', err?.message || 'Gagal memproses aksi.');
    }
  };

  const handleDelete = (item: SuratUksItem) => {
    Alert.alert(
      'Hapus Surat UKS',
      `Hapus data surat ${item.kode_verifikasi}?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Hapus',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              try {
                await apiRequest(`/surat-uks/${item.id}`, { method: 'DELETE' });
                void loadData(false);
              } catch (err: any) {
                Alert.alert('Gagal', err?.message || 'Gagal menghapus surat UKS.');
              }
            })();
          },
        },
      ]
    );
  };

  return (
    <View style={styles.container}>
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.headerGradient, { paddingTop: Math.max(insets.top + 10, 42) }]}
      >
        <View style={styles.headerRow}>
          <TouchableOpacity
            style={styles.iconBtn}
            onPress={() => navigation.goBack()}
          >
            <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={styles.appbarTitle}>Surat Izin UKS</Text>
            <Text style={styles.appbarSub}>
              Kelola stok blangko, izin sakit &amp; izin pulang santri
            </Text>
          </View>
          <View style={styles.headerBadge}>
            <FileText size={18} color={COLORS.emas400} strokeWidth={2.1} />
          </View>
        </View>
      </LinearGradient>

      <View style={styles.topOverlap}>
        <View style={styles.summaryBar}>
          <View style={styles.summaryCell}>
            <AnimatedNumber
              value={stats?.total_sisa_stok ?? 0}
              duration={800}
              style={[styles.summaryNum, { color: COLORS.hijau800 }]}
            />
            <Text style={styles.summaryLabel}>Stok Tersedia</Text>
          </View>
          <View style={styles.summaryDivider} />
          <View style={styles.summaryCell}>
            <AnimatedNumber
              value={(stats as any)?.total_terjual ?? items.filter((i) => i.status === 'terjual').length}
              duration={800}
              style={[styles.summaryNum, { color: COLORS.emas800 }]}
            />
            <Text style={styles.summaryLabel}>Sedang Izin</Text>
          </View>
          <View style={styles.summaryDivider} />
          <View style={styles.summaryCell}>
            <AnimatedNumber
              value={stats?.total_kas_lunas ?? 0}
              duration={950}
              format={formatRupiah}
              style={[styles.summaryNum, { fontSize: 13.5, color: COLORS.tinta }]}
              numberOfLines={1}
              adjustsFontSizeToFit
            />
            <Text style={styles.summaryLabel}>Total Lunas</Text>
          </View>
        </View>

        <View style={styles.searchBox}>
          <Search size={17} color={COLORS.tintaLembut} />
          <TextInput
            style={styles.searchInput}
            value={search}
            onChangeText={setSearch}
            placeholder="Cari nama santri, kelas, atau kode..."
            placeholderTextColor={COLORS.tintaLembut}
          />
          {search ? (
            <TouchableOpacity onPress={() => setSearch('')}>
              <X size={17} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          ) : null}
        </View>
      </View>

      <View>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.chipsRow}
        >
          {STATUS_OPTIONS.map((opt) => {
            const active = statusFilter === opt.k;
            return (
              <TouchableOpacity
                key={opt.k || 'all'}
                style={[styles.chip, active && styles.chipActive]}
                onPress={() => setStatusFilter(opt.k)}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {opt.l}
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
          data={visibleItems}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={{ padding: SPACING.md, gap: 11, paddingBottom: 100 }}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadData(true)}
              colors={[COLORS.hijau800]}
            />
          }
          ListEmptyComponent={
            <Text style={styles.emptyText}>Belum ada data surat UKS.</Text>
          }
          renderItem={({ item }) => {
            const isTersedia = item.status === 'tersedia';
            const isSedangIzin = item.status === 'terjual';
            const accentColor = isTersedia
              ? '#16a34a'
              : isSedangIzin
                ? '#d97706'
                : '#0f766e';
            const statusLabel = isTersedia
              ? 'TERSEDIA'
              : isSedangIzin
                ? 'SEDANG IZIN'
                : 'SUDAH KEMBALI';

            return (
              <View style={styles.card}>
                <View style={[styles.cardAccent, { backgroundColor: accentColor }]} />

                <View style={styles.cardTop}>
                  <View style={styles.jenisPill}>
                    <Text style={styles.kodeText}>
                      {item.jenis === 'sakit' ? 'Izin Sakit' : 'Izin Pulang'} •{' '}
                      {item.kode_verifikasi}
                    </Text>
                  </View>

                  <View style={styles.badgesWrap}>
                    {!isTersedia ? (
                      <View
                        style={
                          item.status_pembayaran === 'bon'
                            ? styles.badgeGold
                            : styles.badgeGreenSoft
                        }
                      >
                        <Text
                          style={
                            item.status_pembayaran === 'bon'
                              ? styles.badgeGoldText
                              : styles.badgeGreenText
                          }
                        >
                          {item.status_pembayaran === 'bon' ? 'BELUM LUNAS' : 'LUNAS'}
                        </Text>
                      </View>
                    ) : null}
                    <View
                      style={[
                        styles.badgeStatus,
                        {
                          backgroundColor: isTersedia
                            ? '#dcfce7'
                            : isSedangIzin
                              ? '#fef3c7'
                              : '#ccfbf1',
                        },
                      ]}
                    >
                      <Text style={[styles.badgeStatusText, { color: accentColor }]}>
                        {statusLabel}
                      </Text>
                    </View>
                  </View>
                </View>

                <Text style={styles.cardName}>
                  {item.nama_santri || 'Blangko Surat Kosong'}
                </Text>

                {item.kelas || item.asrama ? (
                  <Text style={styles.cardSub}>
                    Kelas {item.kelas || '-'} • Asrama {item.asrama || '-'} •{' '}
                    {item.tanggal_pembelian_formatted}
                  </Text>
                ) : (
                  <Text style={styles.cardSub}>
                    Diterbitkan {item.tanggal_cetak_formatted} • Siap dicatat untuk santri
                  </Text>
                )}

                {canManageSuratUks ? (
                  <View style={styles.rowActions}>
                    {isTersedia ? (
                      <TouchableOpacity
                        style={styles.actionBtnPrimary}
                        onPress={() => {
                          setSelectedKodeTersedia(item.kode_verifikasi);
                          setJenis(item.jenis);
                          setSelectedSantriId(null);
                          setNamaSantri('');
                          setKelas('');
                          setAsrama('');
                          setOpenDrop(null);
                          setShowAddModal(true);
                        }}
                      >
                        <CheckCircle2 size={15} color={COLORS.putih} />
                        <Text style={styles.actionBtnPrimaryText}>
                          Catat Surat Izin
                        </Text>
                      </TouchableOpacity>
                    ) : null}

                    {isSedangIzin ? (
                      <>
                        <TouchableOpacity
                          style={styles.actionBtnPrimary}
                          onPress={() => void handleAction(item, 'kembali')}
                        >
                          <CheckCircle2 size={15} color={COLORS.putih} />
                          <Text style={styles.actionBtnPrimaryText}>
                            Tandai Kembali
                          </Text>
                        </TouchableOpacity>
                        {item.status_pembayaran === 'bon' ? (
                          <TouchableOpacity
                            style={styles.actionBtnGold}
                            onPress={() => void handleAction(item, 'lunasi')}
                          >
                            <Text style={styles.actionBtnGoldText}>Lunasi</Text>
                          </TouchableOpacity>
                        ) : null}
                      </>
                    ) : null}

                    {!isTersedia && !isSedangIzin ? (
                      <Text style={styles.doneHint}>Izin selesai</Text>
                    ) : null}

                    <TouchableOpacity
                      style={styles.smallBtnTrash}
                      onPress={() => handleDelete(item)}
                    >
                      <Trash2 size={15} color={COLORS.bahaya} />
                    </TouchableOpacity>
                  </View>
                ) : null}
              </View>
            );
          }}
        />
      )}

      {canManageSuratUks ? (
        <TouchableOpacity
          style={[styles.fab, { bottom: Math.max(insets.bottom + 16, 24) }]}
          onPress={() => setShowBlangkoModal(true)}
          activeOpacity={0.85}
        >
          <LinearGradient
            colors={[COLORS.hijau700, COLORS.hijau900]}
            style={styles.fabGradient}
          >
            <Plus size={24} color={COLORS.putih} strokeWidth={2.5} />
          </LinearGradient>
        </TouchableOpacity>
      ) : null}

      <Modal visible={showAddModal} transparent animationType="slide">
        <KeyboardAvoidingView
          style={styles.modalBackdrop}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Catat Surat Izin UKS</Text>

            <ScrollView keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
              <Text style={styles.label}>Nama Santri *</Text>
              <View style={styles.comboInputWrap}>
                <TextInput
                  style={styles.comboInput}
                  value={namaSantri}
                  onChangeText={(v) => {
                    setNamaSantri(v);
                    setSelectedSantriId(null);
                    setSantriDropdownOpen(true);
                  }}
                  onFocus={() => setSantriDropdownOpen(true)}
                  placeholder="Ketik atau pilih nama santri..."
                />
                <TouchableOpacity
                  style={styles.comboDropBtn}
                  onPress={() => setSantriDropdownOpen((p) => !p)}
                >
                  {santriDropdownOpen ? (
                    <ChevronUp size={18} color={COLORS.hijau800} />
                  ) : (
                    <ChevronDown size={18} color={COLORS.hijau800} />
                  )}
                </TouchableOpacity>
              </View>

              {santriDropdownOpen && santriMatches.length > 0 ? (
                <View style={styles.dropdownBox}>
                  {santriMatches.map((s) => (
                    <TouchableOpacity
                      key={s.id}
                      style={[
                        styles.dropdownItem,
                        selectedSantriId === s.id && styles.dropdownItemActive,
                      ]}
                      onPress={() => handleSelectSantri(s)}
                    >
                      <Text style={styles.dropdownItemTitle}>{s.nama}</Text>
                      <Text style={styles.dropdownItemSub}>
                        NIS {s.nis} • Kelas {s.kelas || '-'} • Asrama {s.kamar || '-'}
                      </Text>
                    </TouchableOpacity>
                  ))}
                </View>
              ) : null}

              <View style={{ flexDirection: 'row', gap: 10 }}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Kelas *</Text>
                  <TextInput
                    style={styles.input}
                    value={kelas}
                    onChangeText={setKelas}
                    placeholder="Otomatis / isi manual"
                  />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Asrama *</Text>
                  <TextInput
                    style={styles.input}
                    value={asrama}
                    onChangeText={setAsrama}
                    placeholder="Otomatis / isi manual"
                  />
                </View>
              </View>

              <Text style={styles.label}>Jenis Surat *</Text>
              <TouchableOpacity
                style={styles.dropdownTrigger}
                onPress={() => setOpenDrop((p) => (p === 'jenis' ? null : 'jenis'))}
              >
                <Text style={styles.dropdownTriggerText}>
                  {jenis === 'pulang' ? 'Izin Pulang' : 'Izin Sakit'}
                </Text>
                {openDrop === 'jenis' ? (
                  <ChevronUp size={18} color={COLORS.hijau800} />
                ) : (
                  <ChevronDown size={18} color={COLORS.hijau800} />
                )}
              </TouchableOpacity>
              {openDrop === 'jenis' ? (
                <View style={styles.dropdownBox}>
                  {([
                    { k: 'pulang', l: 'Izin Pulang' },
                    { k: 'sakit', l: 'Izin Sakit' },
                  ] as const).map((opt) => (
                    <TouchableOpacity
                      key={opt.k}
                      style={[
                        styles.dropdownItem,
                        jenis === opt.k && styles.dropdownItemActive,
                      ]}
                      onPress={() => {
                        setJenis(opt.k);
                        setOpenDrop(null);
                      }}
                    >
                      <Text style={styles.dropdownItemTitle}>{opt.l}</Text>
                    </TouchableOpacity>
                  ))}
                </View>
              ) : null}

              <Text style={styles.label}>Pembayaran *</Text>
              <TouchableOpacity
                style={styles.dropdownTrigger}
                onPress={() => setOpenDrop((p) => (p === 'bayar' ? null : 'bayar'))}
              >
                <Text style={styles.dropdownTriggerText}>
                  {statusBayar === 'lunas' ? 'Lunas' : 'Bon (Belum Lunas)'}
                </Text>
                {openDrop === 'bayar' ? (
                  <ChevronUp size={18} color={COLORS.hijau800} />
                ) : (
                  <ChevronDown size={18} color={COLORS.hijau800} />
                )}
              </TouchableOpacity>
              {openDrop === 'bayar' ? (
                <View style={styles.dropdownBox}>
                  {([
                    { k: 'lunas', l: 'Lunas' },
                    { k: 'bon', l: 'Bon (Belum Lunas)' },
                  ] as const).map((opt) => (
                    <TouchableOpacity
                      key={opt.k}
                      style={[
                        styles.dropdownItem,
                        statusBayar === opt.k && styles.dropdownItemActive,
                      ]}
                      onPress={() => {
                        setStatusBayar(opt.k);
                        setOpenDrop(null);
                      }}
                    >
                      <Text style={styles.dropdownItemTitle}>{opt.l}</Text>
                    </TouchableOpacity>
                  ))}
                </View>
              ) : null}

              <View style={styles.modalActions}>
                <TouchableOpacity
                  style={styles.modalCancel}
                  onPress={() => setShowAddModal(false)}
                >
                  <Text style={styles.modalCancelText}>Batal</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  style={styles.modalSave}
                  onPress={() => void handleSaveManualOrKode()}
                  disabled={submitting}
                >
                  <Text style={styles.modalSaveText}>Simpan</Text>
                </TouchableOpacity>
              </View>
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      <Modal visible={showBlangkoModal} transparent animationType="fade">
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Terbitkan Blangko UKS</Text>
            <Text style={styles.label}>Jenis Blangko</Text>
            <View style={{ flexDirection: 'row', gap: 8 }}>
              {(['pulang', 'sakit'] as const).map((j) => (
                <TouchableOpacity
                  key={j}
                  style={[styles.chip, jenis === j && styles.chipActive]}
                  onPress={() => setJenis(j)}
                >
                  <Text
                    style={[styles.chipText, jenis === j && styles.chipTextActive]}
                  >
                    Izin {j === 'pulang' ? 'Pulang' : 'Sakit'}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>
            <Text style={styles.label}>Jumlah Lembar</Text>
            <TextInput
              style={styles.input}
              value={blangkoJumlah}
              onChangeText={setBlangkoJumlah}
              keyboardType="numeric"
            />
            <View style={styles.modalActions}>
              <TouchableOpacity
                style={styles.modalCancel}
                onPress={() => setShowBlangkoModal(false)}
              >
                <Text style={styles.modalCancelText}>Batal</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.modalSave}
                onPress={() => void handleGenerateBlangko()}
                disabled={submitting}
              >
                <Text style={styles.modalSaveText}>Terbitkan</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  headerGradient: {
    paddingHorizontal: SPACING.md,
    paddingBottom: 38,
    borderBottomLeftRadius: 26,
    borderBottomRightRadius: 26,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  iconBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.16)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  headerBadge: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.16)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTitle: { fontSize: 17, fontWeight: '800', color: COLORS.putih },
  appbarSub: { fontSize: 11.5, color: 'rgba(255,255,255,0.82)', marginTop: 2 },
  topOverlap: {
    paddingHorizontal: SPACING.md,
    marginTop: -24,
    gap: 10,
    marginBottom: 8,
  },
  summaryBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.putih,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingVertical: 12,
    paddingHorizontal: 10,
    shadowColor: '#0f3d21',
    shadowOpacity: 0.06,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 },
    elevation: 2,
  },
  summaryCell: { flex: 1, alignItems: 'center', paddingHorizontal: 4 },
  summaryNum: { fontSize: 16, fontWeight: '900', color: COLORS.tinta },
  summaryLabel: { fontSize: 10.5, fontWeight: '700', color: COLORS.tintaLembut, marginTop: 2 },
  summaryDivider: { width: 1, height: 26, backgroundColor: COLORS.garis },
  searchBox: {
    height: 44,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 14,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.putih,
  },
  searchInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  chipsRow: {
    paddingHorizontal: SPACING.md,
    paddingBottom: 6,
    gap: 8,
  },
  chip: {
    paddingHorizontal: 13,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  centerBox: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  emptyText: { textAlign: 'center', color: COLORS.tintaLembut, marginTop: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 18,
    padding: 14,
    paddingLeft: 17,
    overflow: 'hidden',
    shadowColor: '#0f3d21',
    shadowOpacity: 0.05,
    shadowRadius: 6,
    shadowOffset: { width: 0, height: 2 },
    elevation: 2,
  },
  cardAccent: {
    position: 'absolute',
    left: 0,
    top: 0,
    bottom: 0,
    width: 4.5,
  },
  cardTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 },
  jenisPill: {
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: '#cde3d3',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  kodeText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  badgesWrap: { flexDirection: 'row', gap: 6, alignItems: 'center' },
  badgeGold: { backgroundColor: COLORS.emas100, paddingHorizontal: 8, paddingVertical: 3, borderRadius: RADIUS.full },
  badgeGoldText: { color: COLORS.emas800, fontSize: 10, fontWeight: '800' },
  badgeGreenSoft: { backgroundColor: COLORS.hijau100, paddingHorizontal: 8, paddingVertical: 3, borderRadius: RADIUS.full },
  badgeGreenText: { color: COLORS.hijau800, fontSize: 10, fontWeight: '800' },
  badgeStatus: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: RADIUS.full },
  badgeStatusText: { fontSize: 10, fontWeight: '800' },
  cardName: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta, marginTop: 8 },
  cardSub: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 3 },
  rowActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginTop: 12,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: '#eef2ef',
  },
  actionBtnPrimary: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderRadius: 11,
  },
  actionBtnPrimaryText: { fontSize: 12, fontWeight: '800', color: COLORS.putih },
  actionBtnGold: {
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: '#f5d782',
    paddingHorizontal: 13,
    paddingVertical: 9,
    borderRadius: 11,
    justifyContent: 'center',
    alignItems: 'center',
  },
  actionBtnGoldText: { fontSize: 12, fontWeight: '800', color: COLORS.emas800 },
  doneHint: { flex: 1, fontSize: 11.5, fontWeight: '700', color: '#0f766e' },
  smallBtnTrash: {
    backgroundColor: COLORS.bahaya100,
    width: 36,
    height: 36,
    borderRadius: 11,
    justifyContent: 'center',
    alignItems: 'center',
  },
  fab: {
    position: 'absolute',
    right: 20,
    borderRadius: 18,
    elevation: 6,
    shadowColor: '#0f3d21',
    shadowOpacity: 0.25,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 4 },
  },
  fabGradient: {
    width: 56,
    height: 56,
    borderRadius: 18,
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 61, 33, 0.45)',
    justifyContent: 'center',
    padding: SPACING.md,
  },
  modalCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    maxHeight: '85%',
  },
  modalTitle: { fontSize: 15.5, fontWeight: '800', color: COLORS.tinta, marginBottom: 8 },
  label: { fontSize: 12, fontWeight: '700', color: COLORS.tinta, marginTop: 10, marginBottom: 5 },
  input: {
    height: 46,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    paddingHorizontal: 12,
    fontSize: 13,
    color: COLORS.tinta,
  },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 18 },
  modalCancel: {
    flex: 1,
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.garis,
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalCancelText: { fontWeight: '700', color: COLORS.tintaLembut },
  modalSave: {
    flex: 1,
    height: 46,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalSaveText: { fontWeight: '800', color: COLORS.putih },
  comboInputWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    height: 46,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    paddingLeft: 12,
    paddingRight: 6,
  },
  comboInput: {
    flex: 1,
    fontSize: 13,
    color: COLORS.tinta,
    paddingVertical: 0,
  },
  comboDropBtn: {
    padding: 6,
  },
  dropdownTrigger: {
    height: 46,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: COLORS.putih,
  },
  dropdownTriggerText: {
    fontSize: 13,
    fontWeight: '600',
    color: COLORS.tinta,
  },
  dropdownBox: {
    marginTop: 4,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    maxHeight: 170,
    overflow: 'hidden',
  },
  dropdownItem: {
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  dropdownItemActive: {
    backgroundColor: '#dff0e3',
  },
  dropdownItemTitle: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  dropdownItemSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
});
