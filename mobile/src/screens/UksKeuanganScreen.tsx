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
  ArrowDownLeft,
  ArrowLeft,
  ArrowUpRight,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  FileText,
  Pill,
  Plus,
  Search,
  Send,
  Trash2,
  Wallet,
  X,
  XCircle,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { SantriItem, SantriListResponse } from '../types/api';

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

interface UksKuotaItem {
  id: number;
  bulan: number;
  tahun: number;
  jenis_surat: 'sakit' | 'pulang';
  jumlah_awal: number;
  terjual: number;
  satuan: string;
  harga_satuan: number;
}

interface UksTransaksiItem {
  id: number;
  tanggal: string;
  tanggal_formatted: string;
  jenis: 'masuk' | 'keluar';
  sumber: 'obat' | 'surat' | 'lainnya';
  nama_item: string;
  jumlah: number;
  satuan: string;
  harga_satuan: number;
  total: number;
  keterangan?: string | null;
  laporan_keuangan_id?: number | null;
}

interface UksPengajuanItem {
  id: number;
  bulan: number;
  tahun: number;
  judul: string;
  total_pemasukan: number;
  total_pengeluaran: number;
  saldo_bersih: number;
  catatan?: string | null;
  status: 'menunggu' | 'disetujui' | 'ditolak';
  catatan_penyetuju?: string | null;
  pengaju_nama?: string | null;
  penyetuju_nama?: string | null;
  disetujui_at?: string | null;
  created_at?: string | null;
}

interface UksKeuanganResponse {
  periode: { bulan: number; tahun: number };
  ringkasan: {
    belum_diajukan_masuk: number;
    belum_diajukan_keluar: number;
    belum_diajukan_saldo: number;
    belum_diajukan_count: number;
    bulan_masuk: number;
    bulan_keluar: number;
    bulan_saldo: number;
  };
  kuotas: UksKuotaItem[];
  transaksis: UksTransaksiItem[];
  pengajuans: UksPengajuanItem[];
}

function formatRp(n: number): string {
  const neg = n < 0;
  const abs = Math.abs(Math.round(n));
  return `${neg ? '-Rp ' : 'Rp '}${abs.toLocaleString('id-ID')}`;
}

function formatRibuanInput(raw: string): string {
  const digits = raw.replace(/\D/g, '');
  if (!digits) return '';
  return parseInt(digits, 10).toLocaleString('id-ID');
}

function parseRibuan(val: string): number {
  const digits = val.replace(/\D/g, '');
  return digits ? parseInt(digits, 10) : 0;
}

export function UksKeuanganScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();

  const canManage =
    user?.role === 'petugas_uks' || user?.role === 'admin_super';
  const canApprove =
    user?.role === 'admin_super' ||
    user?.role === 'ketua_umum' ||
    user?.role === 'bendahara' ||
    Boolean(user?.permissions?.uks_keuangan_tinjau);

  const now = new Date();
  const [bulan] = useState(now.getMonth() + 1);
  const [tahun] = useState(now.getFullYear());
  const [tab, setTab] = useState<'transaksi' | 'kuota' | 'pengajuan'>(
    canManage ? 'transaksi' : 'pengajuan'
  );

  const [data, setData] = useState<UksKeuanganResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // Modal Catat Transaksi Obat/Lainnya
  const [trxModal, setTrxModal] = useState(false);
  const [trxJenis, setTrxJenis] = useState<'masuk' | 'keluar'>('keluar');
  const [trxSumber, setTrxSumber] = useState<'obat' | 'surat' | 'lainnya'>('obat');
  const [trxItem, setTrxItem] = useState('');
  const [trxJumlah, setTrxJumlah] = useState('1');
  const [trxHarga, setTrxHarga] = useState('');
  const [trxKet, setTrxKet] = useState('');
  const [savingTrx, setSavingTrx] = useState(false);

  // Modal Jual Surat Cepat (input nama terdeteksi -> jumlah max 2 -> jual)
  const [jualModal, setJualModal] = useState(false);
  const [santriQuery, setSantriQuery] = useState('');
  const [santriMatches, setSantriMatches] = useState<SantriItem[]>([]);
  const [selectedSantri, setSelectedSantri] = useState<SantriItem | null>(null);
  const [jualJenis, setJualJenis] = useState<'sakit' | 'pulang'>('sakit');
  const [jualJumlah, setJualJumlah] = useState<'1' | '2'>('1');
  const [savingJual, setSavingJual] = useState(false);

  // Modal Kuota Surat Bulanan
  const [kuotaModal, setKuotaModal] = useState(false);
  const [kuotaBulan, setKuotaBulan] = useState(String(now.getMonth() + 1));
  const [kuotaTahun, setKuotaTahun] = useState(String(now.getFullYear()));
  const [kuotaJenis, setKuotaJenis] = useState<'sakit' | 'pulang'>('sakit');
  const [kuotaDrop, setKuotaDrop] = useState<'bulan' | 'tahun' | 'jenis' | null>(null);
  const [kuotaJumlah, setKuotaJumlah] = useState('50');
  const [kuotaHarga, setKuotaHarga] = useState('5.000');
  const [savingKuota, setSavingKuota] = useState(false);

  const [submittingLaporan, setSubmittingLaporan] = useState(false);

  const fetchAll = useCallback(
    async (isRefresh = false) => {
      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      try {
        const res = await apiRequest<UksKeuanganResponse>(
          `/uks-keuangan?bulan=${bulan}&tahun=${tahun}`
        );
        setData(res);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat keuangan UKS.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [bulan, tahun]
  );

  useFocusEffect(
    useCallback(() => {
      void fetchAll(false);
    }, [fetchAll])
  );

  // Pencarian santri otomatis untuk modal Jual Surat Cepat
  useEffect(() => {
    if (!jualModal) return;
    const q = santriQuery.trim();
    if (q.length < 2) {
      setSantriMatches([]);
      return;
    }
    const timer = setTimeout(() => {
      void (async () => {
        try {
          const res = await apiRequest<SantriListResponse>(
            `/santri?q=${encodeURIComponent(q)}&per_page=8`
          );
          setSantriMatches(res.santris ?? []);
        } catch {
          setSantriMatches([]);
        }
      })();
    }, 250);
    return () => clearTimeout(timer);
  }, [jualModal, santriQuery]);

  const trxTotalPreview = useMemo(() => {
    const j = Math.max(0, parseInt(trxJumlah || '0', 10) || 0);
    const h = Math.max(0, parseRibuan(trxHarga));
    return j * h;
  }, [trxHarga, trxJumlah]);

  const handleSaveTransaksi = async () => {
    if (!trxItem.trim()) {
      Alert.alert('Perhatian', 'Nama obat / item wajib diisi.');
      return;
    }
    const jumlah = parseInt(trxJumlah || '0', 10);
    const harga = parseRibuan(trxHarga);
    if (!jumlah || jumlah < 1) {
      Alert.alert('Perhatian', 'Jumlah minimal 1.');
      return;
    }
    if (isNaN(harga) || harga < 0) {
      Alert.alert('Perhatian', 'Harga satuan tidak valid.');
      return;
    }

    setSavingTrx(true);
    try {
      const now = new Date();
      const tanggalLokal = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
      await apiRequest('/uks-keuangan/transaksi', {
        method: 'POST',
        body: {
          tanggal: tanggalLokal,
          jenis: trxJenis,
          sumber: trxSumber,
          nama_item: trxItem.trim(),
          jumlah,
          satuan: 'pcs',
          harga_satuan: harga,
          keterangan: trxKet.trim() || null,
        },
      });
      setTrxModal(false);
      setTrxItem('');
      setTrxJumlah('1');
      setTrxHarga('');
      setTrxKet('');
      await fetchAll(true);
    } catch (err: any) {
      Alert.alert('Gagal Menyimpan', err?.message || 'Tidak dapat menyimpan transaksi.');
    } finally {
      setSavingTrx(false);
    }
  };

  const handleJualSurat = async () => {
    if (!selectedSantri) {
      Alert.alert('Perhatian', 'Ketik dan pilih nama santri terlebih dahulu.');
      return;
    }
    setSavingJual(true);
    try {
      const res = await apiRequest<{ message: string }>('/uks-keuangan/jual-surat', {
        method: 'POST',
        body: {
          santri_id: selectedSantri.id,
          jenis: jualJenis,
          jumlah: parseInt(jualJumlah, 10),
        },
      });
      setJualModal(false);
      setSelectedSantri(null);
      setSantriQuery('');
      setJualJumlah('1');
      Alert.alert('Berhasil', res.message);
      await fetchAll(true);
    } catch (err: any) {
      Alert.alert('Gagal', err?.message || 'Tidak dapat mencatat penjualan surat.');
    } finally {
      setSavingJual(false);
    }
  };

  const handleSaveKuota = async () => {
    const targetBulan = parseInt(kuotaBulan || '0', 10);
    const targetTahun = parseInt(kuotaTahun || '0', 10);
    const jumlah = parseInt(kuotaJumlah || '0', 10);
    const harga = parseRibuan(kuotaHarga);
    if (!targetBulan || targetBulan < 1 || targetBulan > 12) {
      Alert.alert('Perhatian', 'Bulan harus antara 1 sampai 12.');
      return;
    }
    if (!targetTahun || targetTahun < 2020) {
      Alert.alert('Perhatian', 'Tahun tidak valid.');
      return;
    }
    if (isNaN(jumlah) || jumlah < 0 || isNaN(harga) || harga < 0) {
      Alert.alert('Perhatian', 'Jumlah dan harga satuan harus berupa angka valid.');
      return;
    }
    setSavingKuota(true);
    try {
      await apiRequest('/uks-keuangan/kuota', {
        method: 'POST',
        body: {
          bulan: targetBulan,
          tahun: targetTahun,
          jenis_surat: kuotaJenis,
          jumlah_awal: jumlah,
          satuan: 'pcs',
          harga_satuan: harga,
        },
      });
      setKuotaModal(false);
      setKuotaDrop(null);
      await fetchAll(true);
    } catch (err: any) {
      Alert.alert('Gagal', err?.message || 'Tidak dapat menyimpan kuota surat.');
    } finally {
      setSavingKuota(false);
    }
  };

  const handleAjukanLaporan = () => {
    if (!data?.ringkasan.belum_diajukan_count) {
      Alert.alert('Info', 'Belum ada transaksi baru untuk diajukan.');
      return;
    }
    Alert.alert(
      'Ajukan Laporan Keuangan UKS',
      `Ajukan ${data.ringkasan.belum_diajukan_count} transaksi dengan saldo bersih ${formatRp(data.ringkasan.belum_diajukan_saldo)} ke Sekretaris, Ketua Umum, dan Bendahara?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ajukan',
          onPress: () => {
            void (async () => {
              setSubmittingLaporan(true);
              try {
                const res = await apiRequest<{ message: string }>('/uks-keuangan/ajukan', {
                  method: 'POST',
                  body: { bulan, tahun },
                });
                Alert.alert('Terkirim', res.message);
                setTab('pengajuan');
                await fetchAll(true);
              } catch (err: any) {
                Alert.alert('Gagal', err?.message || 'Gagal mengajukan laporan.');
              } finally {
                setSubmittingLaporan(false);
              }
            })();
          },
        },
      ]
    );
  };

  const handleTinjauLaporan = (item: UksPengajuanItem, status: 'disetujui' | 'ditolak') => {
    const label = status === 'disetujui' ? 'Setujui & Masuk Kas Bendahara' : 'Tolak Pengajuan';
    Alert.alert(
      label,
      status === 'disetujui'
        ? `Setujui "${item.judul}" sebesar ${formatRp(item.saldo_bersih)}? Saldo akan otomatis masuk ke Kas Bendahara.`
        : `Tolak "${item.judul}" dan kembalikan ke Petugas UKS?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: status === 'disetujui' ? 'Setujui' : 'Tolak',
          style: status === 'ditolak' ? 'destructive' : 'default',
          onPress: () => {
            void (async () => {
              try {
                const res = await apiRequest<{ message: string }>(
                  `/uks-keuangan/laporan/${item.id}/tinjau`,
                  {
                    method: 'POST',
                    body: { status },
                  }
                );
                Alert.alert('Berhasil', res.message);
                await fetchAll(true);
              } catch (err: any) {
                Alert.alert('Gagal', err?.message || 'Tidak dapat memproses persetujuan.');
              }
            })();
          },
        },
      ]
    );
  };

  const handleDeleteTrx = (item: UksTransaksiItem) => {
    Alert.alert('Hapus Transaksi', `Hapus "${item.nama_item}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              await apiRequest(`/uks-keuangan/transaksi/${item.id}`, { method: 'DELETE' });
              await fetchAll(true);
            } catch (err: any) {
              Alert.alert('Gagal', err?.message || 'Tidak dapat menghapus transaksi.');
            }
          })();
        },
      },
    ]);
  };

  return (
    <View style={styles.container}>
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.header, { paddingTop: Math.max(insets.top + 12, 46) }]}
      >
        <View style={styles.headerRow}>
          <TouchableOpacity style={styles.backBtn} onPress={() => navigation.goBack()}>
            <ArrowLeft size={20} color={COLORS.putih} />
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={styles.headerTitle}>Keuangan & Stok UKS</Text>
            <Text style={styles.headerSub}>
              {canManage
                ? 'Obat, surat UKS & pengajuan setoran kas'
                : 'Persetujuan laporan pendapatan UKS'}
            </Text>
          </View>
          <Wallet size={22} color={COLORS.emas400} />
        </View>

        <View style={styles.tabRow}>
          {(['transaksi', 'kuota', 'pengajuan'] as const).map((t) => {
            const active = tab === t;
            const label =
              t === 'transaksi' ? 'Kas UKS' : t === 'kuota' ? 'Kuota Surat' : 'Pengajuan';
            return (
              <TouchableOpacity
                key={t}
                style={[styles.tabBtn, active && styles.tabBtnActive]}
                onPress={() => setTab(t)}
              >
                <Text style={[styles.tabText, active && styles.tabTextActive]}>
                  {label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </View>
      </LinearGradient>

      {loading && !data ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <FlatList<
          | { kind: 'transaksi'; item: UksTransaksiItem }
          | { kind: 'kuota'; item: UksKuotaItem }
          | { kind: 'pengajuan'; item: UksPengajuanItem }
        >
          data={
            tab === 'transaksi'
              ? (data?.transaksis ?? []).map((item) => ({ kind: 'transaksi' as const, item }))
              : tab === 'kuota'
                ? (data?.kuotas ?? []).map((item) => ({ kind: 'kuota' as const, item }))
                : (data?.pengajuans ?? []).map((item) => ({ kind: 'pengajuan' as const, item }))
          }
          keyExtractor={(row) => `${row.kind}-${row.item.id}`}
          contentContainerStyle={styles.body}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void fetchAll(true)}
              colors={[COLORS.hijau800]}
            />
          }
          ListHeaderComponent={
            <>
              {/* Ringkasan Saldo UKS */}
              <View style={styles.summaryCard}>
                <Text style={styles.summaryOverline}>KAS UKS BELUM DISETOR</Text>
                <AnimatedNumber
                  value={data?.ringkasan.belum_diajukan_saldo ?? 0}
                  duration={1000}
                  format={formatRupiah}
                  style={styles.summaryMain}
                  numberOfLines={1}
                  adjustsFontSizeToFit
                />
                <View style={styles.summaryRow}>
                  <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                    <Text style={styles.summarySub}>Masuk: </Text>
                    <AnimatedNumber
                      value={data?.ringkasan.belum_diajukan_masuk ?? 0}
                      duration={900}
                      format={formatRupiah}
                      style={styles.summarySub}
                    />
                  </View>
                  <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                    <Text style={styles.summarySub}>Keluar: </Text>
                    <AnimatedNumber
                      value={data?.ringkasan.belum_diajukan_keluar ?? 0}
                      duration={900}
                      format={formatRupiah}
                      style={styles.summarySub}
                    />
                  </View>
                </View>
              </View>

              {canManage && tab === 'transaksi' ? (
                <View style={styles.actionRow}>
                  <TouchableOpacity
                    style={styles.btnPrimary}
                    onPress={() => setJualModal(true)}
                  >
                    <FileText size={16} color={COLORS.putih} />
                    <Text style={styles.btnPrimaryText}>Jual Surat Cepat</Text>
                  </TouchableOpacity>

                  <TouchableOpacity
                    style={styles.btnGold}
                    onPress={() => setTrxModal(true)}
                  >
                    <Plus size={16} color={COLORS.emas800} />
                    <Text style={styles.btnGoldText}>Obat / Pengeluaran</Text>
                  </TouchableOpacity>
                </View>
              ) : null}

              {tab === 'transaksi' && canManage && (data?.ringkasan.belum_diajukan_count ?? 0) > 0 ? (
                <TouchableOpacity
                  style={styles.submitBanner}
                  onPress={handleAjukanLaporan}
                  disabled={submittingLaporan}
                >
                  <Send size={16} color={COLORS.hijau800} />
                  <Text style={styles.submitBannerText}>
                    Ajukan {data?.ringkasan.belum_diajukan_count} transaksi ke Sekretaris /
                    Ketua Umum / Bendahara
                  </Text>
                </TouchableOpacity>
              ) : null}

              {tab === 'kuota' && canManage ? (
                <TouchableOpacity
                  style={styles.btnBlock}
                  onPress={() => setKuotaModal(true)}
                >
                  <Plus size={16} color={COLORS.putih} />
                  <Text style={styles.btnPrimaryText}>Atur Kuota &amp; Harga Surat</Text>
                </TouchableOpacity>
              ) : null}

              {tab === 'pengajuan' && canManage ? (
                <TouchableOpacity
                  style={styles.btnBlock}
                  onPress={handleAjukanLaporan}
                  disabled={submittingLaporan}
                >
                  {submittingLaporan ? (
                    <ActivityIndicator color={COLORS.putih} />
                  ) : (
                    <>
                      <Send size={16} color={COLORS.putih} />
                      <Text style={styles.btnPrimaryText}>
                        Ajukan Laporan Keuangan ({data?.ringkasan.belum_diajukan_count ?? 0} Transaksi)
                      </Text>
                    </>
                  )}
                </TouchableOpacity>
              ) : null}
            </>
          }
          ListEmptyComponent={
            tab === 'transaksi' ? (
              <Text style={styles.emptyText}>Belum ada transaksi UKS bulan ini.</Text>
            ) : tab === 'kuota' ? (
              <Text style={styles.emptyText}>
                Belum ada kuota surat UKS bulan {bulan}/{tahun}.
              </Text>
            ) : (
              <Text style={styles.emptyText}>Belum ada pengajuan laporan keuangan UKS.</Text>
            )
          }
          renderItem={({ item: row }) => {
            if (row.kind === 'transaksi') {
              const t = row.item;
              return (
                <View style={styles.itemCard}>
                  <View
                    style={[
                      styles.iconCircle,
                      {
                        backgroundColor:
                          t.jenis === 'masuk' ? '#dcfce7' : '#fee2e2',
                      },
                    ]}
                  >
                    {t.jenis === 'masuk' ? (
                      <ArrowDownLeft size={17} color="#166534" />
                    ) : (
                      <ArrowUpRight size={17} color="#991b1b" />
                    )}
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.itemTitle}>{t.nama_item}</Text>
                    <Text style={styles.itemSub}>
                      {t.tanggal_formatted} • {t.jumlah} {t.satuan} ×{' '}
                      {formatRp(t.harga_satuan)} ({t.sumber.toUpperCase()})
                    </Text>
                    {t.keterangan ? (
                      <Text style={styles.itemNote}>{t.keterangan}</Text>
                    ) : null}
                  </View>
                  <View style={{ alignItems: 'flex-end', gap: 4 }}>
                    <Text
                      style={[
                        styles.itemAmount,
                        { color: t.jenis === 'masuk' ? '#166534' : '#991b1b' },
                      ]}
                    >
                      {t.jenis === 'masuk' ? '+' : '-'}
                      {formatRp(t.total)}
                    </Text>
                    {canManage && !t.laporan_keuangan_id ? (
                      <TouchableOpacity onPress={() => handleDeleteTrx(t)}>
                        <Trash2 size={14} color={COLORS.bahaya} />
                      </TouchableOpacity>
                    ) : null}
                  </View>
                </View>
              );
            }

            if (row.kind === 'kuota') {
              const k = row.item;
              return (
                <View style={styles.itemCard}>
                  <View style={[styles.iconCircle, { backgroundColor: COLORS.hijau50 }]}>
                    <FileText size={17} color={COLORS.hijau800} />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.itemTitle}>
                      {k.jenis_surat === 'pulang' ? 'Surat Izin Pulang' : 'Surat Sakit UKS'}
                    </Text>
                    <Text style={styles.itemSub}>
                      Kuota: {k.jumlah_awal} • Terjual: {k.terjual} • Sisa:{' '}
                      {Math.max(0, k.jumlah_awal - k.terjual)}
                    </Text>
                  </View>
                  <Text style={styles.itemAmount}>{formatRp(k.harga_satuan)}</Text>
                </View>
              );
            }

            const p = row.item;
            return (
              <View style={styles.pengajuanCard}>
                <View style={styles.pengajuanTop}>
                  <Text style={styles.itemTitle}>{p.judul}</Text>
                  <View
                    style={[
                      styles.statusBadge,
                      p.status === 'disetujui'
                        ? styles.bgGreen
                        : p.status === 'ditolak'
                          ? styles.bgRed
                          : styles.bgGold,
                    ]}
                  >
                    <Text style={styles.statusText}>{p.status.toUpperCase()}</Text>
                  </View>
                </View>
                <Text style={styles.itemSub}>
                  Masuk: {formatRp(p.total_pemasukan)} • Keluar:{' '}
                  {formatRp(p.total_pengeluaran)}
                </Text>
                <Text style={styles.saldoSetor}>
                  Saldo Setor: {formatRp(p.saldo_bersih)}
                </Text>
                {p.penyetuju_nama ? (
                  <Text style={styles.itemNote}>
                    Diproses oleh {p.penyetuju_nama} ({p.disetujui_at})
                  </Text>
                ) : null}

                {canApprove && p.status === 'menunggu' ? (
                  <View style={styles.approveRow}>
                    <TouchableOpacity
                      style={styles.approveBtn}
                      onPress={() => handleTinjauLaporan(p, 'disetujui')}
                    >
                      <CheckCircle2 size={15} color={COLORS.putih} />
                      <Text style={styles.approveBtnText}>Setujui & Masuk Kas</Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                      style={styles.rejectBtn}
                      onPress={() => handleTinjauLaporan(p, 'ditolak')}
                    >
                      <XCircle size={15} color={COLORS.bahaya} />
                      <Text style={styles.rejectBtnText}>Tolak</Text>
                    </TouchableOpacity>
                  </View>
                ) : null}
              </View>
            );
          }}
        />
      )}

      {/* Modal Jual Surat Cepat */}
      <Modal visible={jualModal} transparent animationType="slide">
        <KeyboardAvoidingView
          style={styles.modalBackdrop}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Jual Surat UKS Cepat</Text>
              <TouchableOpacity onPress={() => setJualModal(false)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <ScrollView
              keyboardShouldPersistTaps="handled"
              showsVerticalScrollIndicator={false}
            >
              <Text style={styles.label}>Nama Santri (Otomatis Terdeteksi)</Text>
              <View style={styles.searchBox}>
                <Search size={16} color={COLORS.tintaLembut} />
                <TextInput
                  style={styles.searchInput}
                  placeholder="Ketik minimal 2 huruf nama santri..."
                  value={santriQuery}
                  onChangeText={(v) => {
                    setSantriQuery(v);
                    setSelectedSantri(null);
                  }}
                />
                {santriQuery ? (
                  <TouchableOpacity
                    onPress={() => {
                      setSantriQuery('');
                      setSelectedSantri(null);
                      setSantriMatches([]);
                    }}
                  >
                    <X size={16} color={COLORS.tintaLembut} />
                  </TouchableOpacity>
                ) : null}
              </View>

              {selectedSantri ? (
                <View style={styles.detectedBox}>
                  <Text style={styles.detectedName}>{selectedSantri.nama}</Text>
                  <Text style={styles.detectedMeta}>
                    NIS {selectedSantri.nis} • Kelas {selectedSantri.kelas || '-'} • Asrama{' '}
                    {selectedSantri.kamar || '-'}
                  </Text>
                </View>
              ) : (
                santriMatches.map((s) => (
                  <TouchableOpacity
                    key={s.id}
                    style={styles.suggestItem}
                    onPress={() => {
                      setSelectedSantri(s);
                      setSantriQuery(s.nama);
                      setSantriMatches([]);
                    }}
                  >
                    <Text style={styles.suggestName}>{s.nama}</Text>
                    <Text style={styles.suggestSub}>
                      NIS {s.nis} • Kelas {s.kelas || '-'} • Asrama {s.kamar || '-'}
                    </Text>
                  </TouchableOpacity>
                ))
              )}

              <Text style={styles.label}>Jenis Surat</Text>
              <View style={styles.chipRow}>
                {(['sakit', 'pulang'] as const).map((j) => (
                  <TouchableOpacity
                    key={j}
                    style={[styles.chip, jualJenis === j && styles.chipActive]}
                    onPress={() => setJualJenis(j)}
                  >
                    <Text style={[styles.chipText, jualJenis === j && styles.chipTextActive]}>
                      {j === 'sakit' ? 'Surat Sakit' : 'Izin Pulang'}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.label}>Jumlah Surat (Maks. 2 dalam 1 waktu)</Text>
              <View style={styles.chipRow}>
                {(['1', '2'] as const).map((n) => (
                  <TouchableOpacity
                    key={n}
                    style={[styles.chip, jualJumlah === n && styles.chipActive]}
                    onPress={() => setJualJumlah(n)}
                  >
                    <Text style={[styles.chipText, jualJumlah === n && styles.chipTextActive]}>
                      {n} Surat
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <TouchableOpacity
                style={[styles.btnBlock, { marginTop: 18 }]}
                onPress={() => void handleJualSurat()}
                disabled={savingJual}
              >
                {savingJual ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <Text style={styles.btnPrimaryText}>Jual Surat Sekarang</Text>
                )}
              </TouchableOpacity>
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Modal Catat Transaksi Obat / Pengeluaran */}
      <Modal visible={trxModal} transparent animationType="slide">
        <KeyboardAvoidingView
          style={styles.modalBackdrop}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Catat Transaksi Obat &amp; UKS</Text>
              <TouchableOpacity onPress={() => setTrxModal(false)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <ScrollView
              keyboardShouldPersistTaps="handled"
              showsVerticalScrollIndicator={false}
            >
              <Text style={styles.label}>Jenis</Text>
              <View style={styles.chipRow}>
                {(['keluar', 'masuk'] as const).map((j) => (
                  <TouchableOpacity
                    key={j}
                    style={[styles.chip, trxJenis === j && styles.chipActive]}
                    onPress={() => setTrxJenis(j)}
                  >
                    <Text style={[styles.chipText, trxJenis === j && styles.chipTextActive]}>
                      {j === 'keluar' ? 'Pengeluaran' : 'Pendapatan'}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.label}>Kategori</Text>
              <View style={styles.chipRow}>
                {(['obat', 'lainnya'] as const).map((s) => (
                  <TouchableOpacity
                    key={s}
                    style={[styles.chip, trxSumber === s && styles.chipActive]}
                    onPress={() => setTrxSumber(s)}
                  >
                    <Text style={[styles.chipText, trxSumber === s && styles.chipTextActive]}>
                      {s === 'obat' ? 'Obat' : 'Lainnya'}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.label}>Nama Obat / Item</Text>
              <TextInput
                style={styles.input}
                placeholder="Contoh: Paracetamol 500mg"
                value={trxItem}
                onChangeText={setTrxItem}
              />

              <View style={{ flexDirection: 'row', gap: 10 }}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Jumlah</Text>
                  <TextInput
                    style={styles.input}
                    keyboardType="numeric"
                    value={trxJumlah}
                    onChangeText={setTrxJumlah}
                  />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Harga Satuan (Rp)</Text>
                  <TextInput
                    style={styles.input}
                    keyboardType="numeric"
                    placeholder="5.000"
                    value={trxHarga}
                    onChangeText={(v) => setTrxHarga(formatRibuanInput(v))}
                  />
                </View>
              </View>

              <Text style={styles.label}>Keterangan (Opsional)</Text>
              <TextInput
                style={styles.input}
                placeholder="Catatan tambahan..."
                value={trxKet}
                onChangeText={setTrxKet}
              />

              <Text style={styles.totalPreview}>
                Total: {formatRp(trxTotalPreview)}
              </Text>

              <TouchableOpacity
                style={[styles.btnBlock, { marginTop: 12 }]}
                onPress={() => void handleSaveTransaksi()}
                disabled={savingTrx}
              >
                {savingTrx ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <>
                    <Pill size={16} color={COLORS.putih} />
                    <Text style={styles.btnPrimaryText}>Simpan Transaksi</Text>
                  </>
                )}
              </TouchableOpacity>
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Modal Kuota Surat Bulanan */}
      <Modal visible={kuotaModal} transparent animationType="slide">
        <KeyboardAvoidingView
          style={styles.modalBackdrop}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Atur Kuota Surat Bulanan</Text>
              <TouchableOpacity
                onPress={() => {
                  setKuotaModal(false);
                  setKuotaDrop(null);
                }}
              >
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <ScrollView
              keyboardShouldPersistTaps="handled"
              showsVerticalScrollIndicator={false}
            >
              <View style={{ flexDirection: 'row', gap: 10 }}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Bulan *</Text>
                  <TouchableOpacity
                    style={styles.dropdownTrigger}
                    onPress={() => setKuotaDrop((p) => (p === 'bulan' ? null : 'bulan'))}
                  >
                    <Text style={styles.dropdownTriggerText} numberOfLines={1}>
                      {NAMA_BULAN[(parseInt(kuotaBulan || '1', 10) || 1) - 1] ?? 'Pilih'}
                    </Text>
                    {kuotaDrop === 'bulan' ? (
                      <ChevronUp size={17} color={COLORS.hijau800} />
                    ) : (
                      <ChevronDown size={17} color={COLORS.hijau800} />
                    )}
                  </TouchableOpacity>
                </View>

                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Tahun *</Text>
                  <TouchableOpacity
                    style={styles.dropdownTrigger}
                    onPress={() => setKuotaDrop((p) => (p === 'tahun' ? null : 'tahun'))}
                  >
                    <Text style={styles.dropdownTriggerText}>{kuotaTahun}</Text>
                    {kuotaDrop === 'tahun' ? (
                      <ChevronUp size={17} color={COLORS.hijau800} />
                    ) : (
                      <ChevronDown size={17} color={COLORS.hijau800} />
                    )}
                  </TouchableOpacity>
                </View>
              </View>

              {kuotaDrop === 'bulan' ? (
                <View style={styles.dropdownBox}>
                  {NAMA_BULAN.map((nama, idx) => {
                    const val = String(idx + 1);
                    return (
                      <TouchableOpacity
                        key={val}
                        style={[
                          styles.dropdownItem,
                          kuotaBulan === val && styles.dropdownItemActive,
                        ]}
                        onPress={() => {
                          setKuotaBulan(val);
                          setKuotaDrop(null);
                        }}
                      >
                        <Text style={styles.dropdownItemText}>
                          {idx + 1}. {nama}
                        </Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>
              ) : null}

              {kuotaDrop === 'tahun' ? (
                <View style={styles.dropdownBox}>
                  {[
                    now.getFullYear() - 1,
                    now.getFullYear(),
                    now.getFullYear() + 1,
                    now.getFullYear() + 2,
                  ].map((th) => {
                    const val = String(th);
                    return (
                      <TouchableOpacity
                        key={val}
                        style={[
                          styles.dropdownItem,
                          kuotaTahun === val && styles.dropdownItemActive,
                        ]}
                        onPress={() => {
                          setKuotaTahun(val);
                          setKuotaDrop(null);
                        }}
                      >
                        <Text style={styles.dropdownItemText}>{val}</Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>
              ) : null}

              <Text style={styles.label}>Jenis Surat *</Text>
              <TouchableOpacity
                style={styles.dropdownTrigger}
                onPress={() => setKuotaDrop((p) => (p === 'jenis' ? null : 'jenis'))}
              >
                <Text style={styles.dropdownTriggerText}>
                  {kuotaJenis === 'sakit' ? 'Surat Sakit' : 'Izin Pulang'}
                </Text>
                {kuotaDrop === 'jenis' ? (
                  <ChevronUp size={17} color={COLORS.hijau800} />
                ) : (
                  <ChevronDown size={17} color={COLORS.hijau800} />
                )}
              </TouchableOpacity>
              {kuotaDrop === 'jenis' ? (
                <View style={styles.dropdownBox}>
                  {([
                    { k: 'sakit', l: 'Surat Sakit' },
                    { k: 'pulang', l: 'Izin Pulang' },
                  ] as const).map((j) => (
                    <TouchableOpacity
                      key={j.k}
                      style={[
                        styles.dropdownItem,
                        kuotaJenis === j.k && styles.dropdownItemActive,
                      ]}
                      onPress={() => {
                        setKuotaJenis(j.k);
                        setKuotaDrop(null);
                      }}
                    >
                      <Text style={styles.dropdownItemText}>{j.l}</Text>
                    </TouchableOpacity>
                  ))}
                </View>
              ) : null}

              <View style={{ flexDirection: 'row', gap: 10 }}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Jumlah Surat</Text>
                  <TextInput
                    style={styles.input}
                    keyboardType="numeric"
                    value={kuotaJumlah}
                    onChangeText={setKuotaJumlah}
                  />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Harga Satuan (Rp)</Text>
                  <TextInput
                    style={styles.input}
                    keyboardType="numeric"
                    placeholder="5.000"
                    value={kuotaHarga}
                    onChangeText={(v) => setKuotaHarga(formatRibuanInput(v))}
                  />
                </View>
              </View>

              <TouchableOpacity
                style={[styles.btnBlock, { marginTop: 18 }]}
                onPress={() => void handleSaveKuota()}
                disabled={savingKuota}
              >
                {savingKuota ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <Text style={styles.btnPrimaryText}>Simpan Kuota</Text>
                )}
              </TouchableOpacity>
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  header: {
    paddingHorizontal: SPACING.md,
    paddingBottom: 14,
    borderBottomLeftRadius: 24,
    borderBottomRightRadius: 24,
  },
  headerRow: { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 12 },
  backBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.16)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  headerTitle: { fontSize: 17, fontWeight: '800', color: COLORS.putih },
  headerSub: { fontSize: 11.5, color: 'rgba(255,255,255,0.82)' },
  tabRow: { flexDirection: 'row', gap: 8 },
  tabBtn: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.14)',
    alignItems: 'center',
  },
  tabBtnActive: { backgroundColor: COLORS.putih },
  tabText: { fontSize: 12, fontWeight: '700', color: COLORS.putih },
  tabTextActive: { color: COLORS.hijau800 },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  body: { padding: SPACING.md, paddingBottom: 40, gap: 10 },
  summaryCard: {
    backgroundColor: COLORS.putih,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 15,
  },
  summaryOverline: {
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.tintaLembut,
    letterSpacing: 0.5,
  },
  summaryMain: { fontSize: 22, fontWeight: '900', color: COLORS.hijau800, marginTop: 4 },
  summaryRow: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 6 },
  summarySub: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  actionRow: { flexDirection: 'row', gap: 10 },
  btnPrimary: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    backgroundColor: COLORS.hijau800,
    borderRadius: 14,
    paddingVertical: 12,
    paddingHorizontal: 14,
  },
  btnBlock: {
    width: '100%',
    minHeight: 46,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    backgroundColor: COLORS.hijau800,
    borderRadius: 14,
    paddingVertical: 13,
    paddingHorizontal: 16,
  },
  btnPrimaryText: { color: COLORS.putih, fontSize: 13, fontWeight: '800' },
  btnGold: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    backgroundColor: '#fef3c7',
    borderWidth: 1,
    borderColor: '#f5d782',
    borderRadius: 14,
    paddingVertical: 12,
    paddingHorizontal: 14,
  },
  btnGoldText: { color: COLORS.emas800, fontSize: 12.5, fontWeight: '800' },
  submitBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#e6f0e8',
    borderWidth: 1,
    borderColor: '#b8d8be',
    borderRadius: 14,
    padding: 12,
  },
  submitBannerText: { flex: 1, fontSize: 12, fontWeight: '700', color: COLORS.hijau800 },
  emptyText: {
    textAlign: 'center',
    color: COLORS.tintaLembut,
    fontSize: 13,
    marginTop: 20,
  },
  itemCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: COLORS.putih,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 12,
  },
  iconCircle: {
    width: 36,
    height: 36,
    borderRadius: 11,
    justifyContent: 'center',
    alignItems: 'center',
  },
  itemTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  itemSub: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
  itemNote: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 2 },
  itemAmount: { fontSize: 13, fontWeight: '800', color: COLORS.hijau800 },
  pengajuanCard: {
    backgroundColor: COLORS.putih,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 14,
    gap: 4,
  },
  pengajuanTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  statusBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: RADIUS.full },
  bgGreen: { backgroundColor: '#dcfce7' },
  bgRed: { backgroundColor: '#fee2e2' },
  bgGold: { backgroundColor: '#fef3c7' },
  statusText: { fontSize: 10, fontWeight: '800', color: COLORS.tinta },
  saldoSetor: { fontSize: 14, fontWeight: '900', color: COLORS.hijau800, marginTop: 2 },
  approveRow: { flexDirection: 'row', gap: 8, marginTop: 8 },
  approveBtn: {
    flex: 2,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: COLORS.hijau800,
    borderRadius: 12,
    paddingVertical: 10,
  },
  approveBtnText: { color: COLORS.putih, fontSize: 12, fontWeight: '800' },
  rejectBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    backgroundColor: '#fee2e2',
    borderRadius: 12,
    paddingVertical: 10,
  },
  rejectBtnText: { color: COLORS.bahaya, fontSize: 12, fontWeight: '800' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15,61,33,0.4)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: COLORS.putih,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    padding: SPACING.md,
    paddingBottom: 28,
    maxHeight: '86%',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  modalTitle: { fontSize: 16, fontWeight: '800', color: COLORS.tinta },
  label: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.tinta,
    marginTop: 10,
    marginBottom: 6,
  },
  input: {
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 42,
    fontSize: 13,
    color: COLORS.tinta,
    backgroundColor: COLORS.hijau50,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 12,
    paddingHorizontal: 10,
    height: 42,
    gap: 8,
    backgroundColor: COLORS.hijau50,
  },
  searchInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  suggestItem: {
    paddingVertical: 8,
    paddingHorizontal: 10,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  suggestName: { fontSize: 13, fontWeight: '700', color: COLORS.tinta },
  suggestSub: { fontSize: 11, color: COLORS.tintaLembut },
  detectedBox: {
    marginTop: 8,
    padding: 10,
    borderRadius: 12,
    backgroundColor: '#e6f0e8',
    borderWidth: 1,
    borderColor: '#b8d8be',
  },
  detectedName: { fontSize: 13.5, fontWeight: '800', color: COLORS.hijau800 },
  detectedMeta: { fontSize: 11.5, fontWeight: '600', color: COLORS.tinta },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: {
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 12, fontWeight: '700', color: COLORS.tinta },
  chipTextActive: { color: COLORS.putih },
  totalPreview: {
    fontSize: 14,
    fontWeight: '900',
    color: COLORS.hijau800,
    marginTop: 10,
    textAlign: 'right',
  },
  dropdownTrigger: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 44,
    backgroundColor: COLORS.hijau50,
  },
  dropdownTriggerText: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.tinta,
    flex: 1,
  },
  dropdownBox: {
    marginTop: 6,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 12,
    backgroundColor: COLORS.putih,
    overflow: 'hidden',
  },
  dropdownItem: {
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  dropdownItemActive: {
    backgroundColor: '#e6f0e8',
  },
  dropdownItemText: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.tinta,
  },
});
