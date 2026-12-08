import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { AnimatedNumber, formatRupiah } from '../components/AnimatedNumber';
import { useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Check,
  ChevronDown,
  FileDown,
  Scale,
  TrendingUp,
} from 'lucide-react-native';
import { apiRequest, downloadAndSharePdf } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { LabaRugiData, NeracaData } from '../types/api';

const PERIODE_OPTIONS: { key: 'bulan' | 'tahun' | 'semua'; label: string }[] = [
  { key: 'bulan', label: 'Per Bulan' },
  { key: 'tahun', label: 'Per Tahun' },
  { key: 'semua', label: 'Semua Periode' },
];

function formatRp(val: number): string {
  const neg = val < 0;
  const formatted = Math.abs(Math.round(val))
    .toString()
    .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  return `${neg ? '-' : ''}Rp ${formatted}`;
}

export function LaporanKeuanganScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [tab, setTab] = useState<'laba-rugi' | 'neraca'>('laba-rugi');
  const [filterTipe, setFilterTipe] = useState<'bulan' | 'tahun' | 'semua'>('bulan');
  const [filterBulan, setFilterBulan] = useState('');
  const [filterTahun, setFilterTahun] = useState('');
  const [openDrop, setOpenDrop] = useState<'periode' | 'sub' | null>(null);

  const [lr, setLr] = useState<LabaRugiData | null>(null);
  const [neraca, setNeraca] = useState<NeracaData | null>(null);
  const [loading, setLoading] = useState(true);
  const [downloading, setDownloading] = useState<'lr' | 'neraca' | null>(null);

  const buildQuery = useCallback(() => {
    const params = new URLSearchParams();
    params.set('filter_tipe', filterTipe);
    if (filterTipe === 'bulan' && filterBulan) params.set('filter_bulan', filterBulan);
    if (filterTipe === 'tahun' && filterTahun) params.set('filter_tahun', filterTahun);
    return params.toString();
  }, [filterBulan, filterTahun, filterTipe]);

  const loadReports = useCallback(async () => {
    setLoading(true);
    try {
      const qs = buildQuery();
      const [lrRes, nrRes] = await Promise.all([
        apiRequest<{ data: LabaRugiData }>(`/bendahara/laba-rugi?${qs}`),
        apiRequest<{ data: NeracaData }>(`/bendahara/neraca?${qs}`),
      ]);
      setLr(lrRes.data);
      setNeraca(nrRes.data);
      if (filterTipe === 'bulan' && !filterBulan && lrRes.data.filter_bulan) {
        setFilterBulan(lrRes.data.filter_bulan);
      }
      if (filterTipe === 'tahun' && !filterTahun && lrRes.data.filter_tahun) {
        setFilterTahun(lrRes.data.filter_tahun);
      }
    } catch (err: any) {
      Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat laporan keuangan.');
    } finally {
      setLoading(false);
    }
  }, [buildQuery, filterBulan, filterTahun, filterTipe]);

  useEffect(() => {
    void loadReports();
  }, [loadReports]);

  const handleDownloadPdf = async (kind: 'lr' | 'neraca') => {
    setDownloading(kind);
    try {
      const qs = buildQuery();
      if (kind === 'lr') {
        await downloadAndSharePdf(`/bendahara/laba-rugi/cetak?${qs}`, 'laporan-laba-rugi.pdf');
      } else {
        await downloadAndSharePdf(`/bendahara/neraca/cetak?${qs}`, 'laporan-neraca.pdf');
      }
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh PDF', err?.message || 'PDF gagal diunduh.');
    } finally {
      setDownloading(null);
    }
  };

  const activeData = tab === 'laba-rugi' ? lr : neraca;
  const activePeriodeLabel =
    PERIODE_OPTIONS.find((p) => p.key === filterTipe)?.label || 'Per Bulan';
  const activeSubLabel =
    filterTipe === 'bulan'
      ? activeData?.bulan_tersedia.find(
          (b) => b.ym === (activeData.filter_bulan || filterBulan)
        )?.nama_bulan ||
        activeData?.filter_bulan ||
        'Bulan'
      : activeData?.filter_tahun || filterTahun || 'Tahun';

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Laporan Keuangan</Text>
          <Text style={styles.appbarSub} numberOfLines={1}>
            {activeData?.label_periode || 'Memuat...'}
          </Text>
        </View>
      </View>

      <View style={styles.filterSection}>
        <View style={styles.segmentRow}>
          <TouchableOpacity
            style={[styles.segmentBtn, tab === 'laba-rugi' && styles.segmentBtnActive]}
            onPress={() => setTab('laba-rugi')}
          >
            <TrendingUp
              size={15}
              color={tab === 'laba-rugi' ? COLORS.putih : COLORS.tintaLembut}
            />
            <Text style={[styles.segmentText, tab === 'laba-rugi' && styles.segmentTextActive]}>
              Laba Rugi
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.segmentBtn, tab === 'neraca' && styles.segmentBtnActive]}
            onPress={() => setTab('neraca')}
          >
            <Scale
              size={15}
              color={tab === 'neraca' ? COLORS.putih : COLORS.tintaLembut}
            />
            <Text style={[styles.segmentText, tab === 'neraca' && styles.segmentTextActive]}>
              Neraca
            </Text>
          </TouchableOpacity>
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
      </View>

      {openDrop ? (
        <View style={styles.dropMenu}>
          <ScrollView style={{ maxHeight: 220 }} nestedScrollEnabled>
            {openDrop === 'periode'
              ? PERIODE_OPTIONS.map((f) => (
                  <TouchableOpacity
                    key={f.key}
                    style={[styles.dropItem, filterTipe === f.key && styles.dropItemActive]}
                    onPress={() => {
                      setFilterTipe(f.key);
                      setOpenDrop(null);
                    }}
                  >
                    <Text style={styles.dropItemText}>{f.label}</Text>
                    {filterTipe === f.key ? <Check size={16} color={COLORS.hijau800} /> : null}
                  </TouchableOpacity>
                ))
              : filterTipe === 'bulan'
                ? (activeData?.bulan_tersedia ?? []).map((b) => {
                    const selected = (activeData?.filter_bulan || filterBulan) === b.ym;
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
                : (activeData?.tahun_tersedia ?? []).map((th) => {
                    const selected = (activeData?.filter_tahun || filterTahun) === th.tahun;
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

      {loading || !lr || !neraca ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <ScrollView
          contentContainerStyle={[
            styles.content,
            { paddingBottom: Math.max(insets.bottom + 24, 36) },
          ]}
        >
          {tab === 'laba-rugi' ? (
            <>
              <View style={styles.heroCard}>
                <View style={styles.heroTopRow}>
                  <Text style={styles.heroLabel}>
                    {lr.is_surplus ? 'Surplus' : 'Defisit'}
                  </Text>
                  <View
                    style={[
                      styles.heroPill,
                      {
                        backgroundColor: lr.is_surplus ? '#d1fae5' : '#fee2e2',
                      },
                    ]}
                  >
                    <Text
                      style={{
                        fontSize: 11,
                        fontWeight: '800',
                        color: lr.is_surplus ? COLORS.hijau800 : COLORS.bahaya,
                      }}
                    >
                      {lr.margin_surplus_defisit}%
                    </Text>
                  </View>
                </View>
                <AnimatedNumber
                  value={lr.surplus_defisit ?? 0}
                  duration={1000}
                  format={formatRupiah}
                  style={styles.heroValue}
                  numberOfLines={1}
                  adjustsFontSizeToFit
                />
                <View style={styles.heroGrid}>
                  <View style={styles.heroBox}>
                    <Text style={styles.heroBoxLabel}>Pendapatan</Text>
                    <AnimatedNumber
                      value={lr.total_pendapatan ?? 0}
                      duration={950}
                      format={formatRupiah}
                      style={[styles.heroBoxVal, { color: '#a7f3d0' }]}
                      numberOfLines={1}
                      adjustsFontSizeToFit
                    />
                  </View>
                  <View style={styles.heroBox}>
                    <Text style={styles.heroBoxLabel}>Pengeluaran</Text>
                    <AnimatedNumber
                      value={lr.total_beban ?? 0}
                      duration={950}
                      format={formatRupiah}
                      style={[styles.heroBoxVal, { color: '#fecaca' }]}
                      numberOfLines={1}
                      adjustsFontSizeToFit
                    />
                  </View>
                </View>
              </View>

              <View style={styles.card}>
                <View style={styles.sectionHead}>
                  <Text style={styles.sectionTitle}>Pendapatan</Text>
                  <AnimatedNumber
                    value={lr.total_pendapatan ?? 0}
                    duration={900}
                    format={formatRupiah}
                    style={[styles.sectionTotal, { color: COLORS.hijau800 }]}
                  />
                </View>
                <View
                  style={[
                    styles.rowItem,
                    lr.pendapatans.length === 0 && styles.rowItemLast,
                  ]}
                >
                  <Text style={styles.rowName}>{lr.label_saldo_awal}</Text>
                  <AnimatedNumber
                    value={lr.saldo_awal ?? 0}
                    duration={900}
                    format={formatRupiah}
                    style={styles.rowVal}
                  />
                </View>
                {lr.pendapatans.map((p, idx) => (
                  <View
                    key={p.kategori}
                    style={[
                      styles.rowItem,
                      idx === lr.pendapatans.length - 1 && styles.rowItemLast,
                    ]}
                  >
                    <View style={{ flex: 1 }}>
                      <Text style={styles.rowName}>{p.kategori}</Text>
                      <Text style={styles.rowSub}>
                        {p.jumlah_transaksi} transaksi • {p.persentase}%
                      </Text>
                    </View>
                    <Text style={[styles.rowVal, { color: COLORS.hijau800 }]}>
                      {formatRp(p.total)}
                    </Text>
                  </View>
                ))}
              </View>

              <View style={styles.card}>
                <View style={styles.sectionHead}>
                  <Text style={styles.sectionTitle}>Pengeluaran</Text>
                  <AnimatedNumber
                    value={lr.total_beban ?? 0}
                    duration={900}
                    format={formatRupiah}
                    style={[styles.sectionTotal, { color: COLORS.bahaya }]}
                  />
                </View>
                {lr.bebans.length === 0 ? (
                  <Text style={styles.emptySub}>Belum ada pengeluaran.</Text>
                ) : (
                  lr.bebans.map((b, idx) => (
                    <View
                      key={b.kategori}
                      style={[
                        styles.rowItem,
                        idx === lr.bebans.length - 1 && styles.rowItemLast,
                      ]}
                    >
                      <View style={{ flex: 1 }}>
                        <Text style={styles.rowName}>{b.kategori}</Text>
                        <Text style={styles.rowSub}>
                          {b.jumlah_transaksi} transaksi • {b.persentase}%
                        </Text>
                      </View>
                      <Text style={[styles.rowVal, { color: COLORS.bahaya }]}>
                        {formatRp(b.total)}
                      </Text>
                    </View>
                  ))
                )}
              </View>
            </>
          ) : (
            <>
              <View style={styles.heroCard}>
                <View style={styles.heroTopRow}>
                  <Text style={styles.heroLabel}>Saldo Kas</Text>
                  <View
                    style={[
                      styles.heroPill,
                      {
                        backgroundColor: neraca.is_balance ? '#d1fae5' : '#fee2e2',
                      },
                    ]}
                  >
                    <Text
                      style={{
                        fontSize: 11,
                        fontWeight: '800',
                        color: neraca.is_balance ? COLORS.hijau800 : COLORS.bahaya,
                      }}
                    >
                      {neraca.is_balance ? 'Seimbang' : 'Selisih'}
                    </Text>
                  </View>
                </View>
                <AnimatedNumber
                  value={neraca.total_aset ?? 0}
                  duration={1000}
                  format={formatRupiah}
                  style={styles.heroValue}
                  numberOfLines={1}
                  adjustsFontSizeToFit
                />
                <View style={styles.heroGrid}>
                  <View style={styles.heroBox}>
                    <Text style={styles.heroBoxLabel}>Aktiva</Text>
                    <AnimatedNumber
                      value={neraca.total_aset ?? 0}
                      duration={950}
                      format={formatRupiah}
                      style={[styles.heroBoxVal, { color: '#a7f3d0' }]}
                      numberOfLines={1}
                      adjustsFontSizeToFit
                    />
                  </View>
                  <View style={styles.heroBox}>
                    <Text style={styles.heroBoxLabel}>Pasiva</Text>
                    <AnimatedNumber
                      value={neraca.total_pasiva ?? 0}
                      duration={950}
                      format={formatRupiah}
                      style={[styles.heroBoxVal, { color: COLORS.putih }]}
                      numberOfLines={1}
                      adjustsFontSizeToFit
                    />
                  </View>
                </View>
              </View>

              <View style={styles.card}>
                <View style={styles.sectionHead}>
                  <Text style={styles.sectionTitle}>Aktiva</Text>
                  <AnimatedNumber
                    value={neraca.total_aset ?? 0}
                    duration={900}
                    format={formatRupiah}
                    style={[styles.sectionTotal, { color: COLORS.hijau800 }]}
                  />
                </View>
                {neraca.aset_lancar.map((a, idx) => (
                  <View
                    key={a.nama}
                    style={[
                      styles.rowItem,
                      idx === neraca.aset_lancar.length - 1 && styles.rowItemLast,
                    ]}
                  >
                    <Text style={styles.rowName}>{a.nama}</Text>
                    <Text style={styles.rowVal}>{formatRp(a.nominal)}</Text>
                  </View>
                ))}
              </View>

              <View style={styles.card}>
                <View style={styles.sectionHead}>
                  <Text style={styles.sectionTitle}>Pasiva</Text>
                  <AnimatedNumber
                    value={neraca.total_pasiva ?? 0}
                    duration={900}
                    format={formatRupiah}
                    style={styles.sectionTotal}
                  />
                </View>
                {neraca.ekuitas.map((e, idx) => (
                  <View
                    key={e.nama}
                    style={[
                      styles.rowItem,
                      idx === neraca.ekuitas.length - 1 && styles.rowItemLast,
                    ]}
                  >
                    <Text style={styles.rowName}>{e.nama}</Text>
                    <Text style={styles.rowVal}>{formatRp(e.nominal)}</Text>
                  </View>
                ))}
              </View>
            </>
          )}

          <TouchableOpacity
            style={styles.pdfBtn}
            onPress={() =>
              void handleDownloadPdf(tab === 'laba-rugi' ? 'lr' : 'neraca')
            }
            disabled={downloading !== null}
          >
            {downloading !== null ? (
              <ActivityIndicator color={COLORS.putih} />
            ) : (
              <>
                <FileDown size={18} color={COLORS.putih} />
                <Text style={styles.pdfBtnText}>
                  Unduh PDF {tab === 'laba-rugi' ? 'Laba Rugi' : 'Neraca'}
                </Text>
              </>
            )}
          </TouchableOpacity>
        </ScrollView>
      )}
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
  segmentRow: {
    flexDirection: 'row',
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    padding: 3,
    gap: 4,
  },
  segmentBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    height: 36,
    borderRadius: RADIUS.sm,
  },
  segmentBtnActive: { backgroundColor: COLORS.hijau800 },
  segmentText: { fontSize: 12, fontWeight: '800', color: COLORS.tintaLembut },
  segmentTextActive: { color: COLORS.putih },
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
    gap: 6,
  },
  filterDropText: { flex: 1, fontSize: 12, fontWeight: '700', color: COLORS.tinta },
  dropMenu: {
    marginHorizontal: SPACING.md,
    marginTop: 4,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    elevation: 4,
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
  dropItemText: { fontSize: 12.5, fontWeight: '600', color: COLORS.tinta },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: SPACING.md, gap: 12 },
  heroCard: {
    backgroundColor: COLORS.hijau800,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 6,
  },
  heroTopRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  heroLabel: { fontSize: 11.5, fontWeight: '600', color: COLORS.hijau100 },
  heroPill: { paddingHorizontal: 9, paddingVertical: 3, borderRadius: RADIUS.full },
  heroValue: { fontSize: 24, fontWeight: '800', color: COLORS.putih },
  heroGrid: { flexDirection: 'row', gap: 10, marginTop: 4 },
  heroBox: {
    flex: 1,
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderRadius: RADIUS.md,
    padding: 10,
  },
  heroBoxLabel: { fontSize: 11, color: COLORS.hijau100 },
  heroBoxVal: { fontSize: 12.5, fontWeight: '800', marginTop: 2 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
  },
  sectionHead: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingBottom: 10,
    marginBottom: 4,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  sectionTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  sectionTotal: { fontSize: 13, fontWeight: '800', color: COLORS.tinta },
  rowItem: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  rowItemLast: { borderBottomWidth: 0, paddingBottom: 2 },
  rowName: { flex: 1, fontSize: 12.5, fontWeight: '600', color: COLORS.tinta },
  rowSub: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 2 },
  rowVal: { fontSize: 12.5, fontWeight: '800', color: COLORS.tinta },
  emptySub: { fontSize: 12, color: COLORS.tintaLembut, paddingVertical: 8 },
  pdfBtn: {
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  pdfBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '800' },
});
