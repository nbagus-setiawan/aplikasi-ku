import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useNavigation } from '@react-navigation/native';
import { ArrowLeft, FileDown, RefreshCw } from 'lucide-react-native';
import { apiRequest, downloadAndSharePdf } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { LaporanResponse, LaporanTabKey } from '../types/api';

const TABS: { key: LaporanTabKey; label: string }[] = [
  { key: 'surat-masuk', label: 'Surat Masuk' },
  { key: 'surat-keluar', label: 'Surat Keluar' },
  { key: 'santri', label: 'Data Santri' },
  { key: 'agenda', label: 'Agenda' },
];

function startOfMonthIndo(): string {
  const d = new Date();
  return `01-${String(d.getMonth() + 1).padStart(2, '0')}-${d.getFullYear()}`;
}

function endOfMonthIndo(): string {
  const now = new Date();
  const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
  return `${String(last.getDate()).padStart(2, '0')}-${String(last.getMonth() + 1).padStart(2, '0')}-${last.getFullYear()}`;
}

function toDbDate(val: string): string | null {
  const t = val.trim();
  const indo = t.match(/^(\d{2})-(\d{2})-(\d{4})$/);
  if (indo) return `${indo[3]}-${indo[2]}-${indo[1]}`;
  if (/^\d{4}-\d{2}-\d{2}$/.test(t)) return t;
  return null;
}

export function LaporanScreen() {
  const navigation = useNavigation<any>();
  const [tab, setTab] = useState<LaporanTabKey>('surat-masuk');
  const [dari, setDari] = useState(startOfMonthIndo);
  const [sampai, setSampai] = useState(endOfMonthIndo);

  const [data, setData] = useState<LaporanResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [downloading, setDownloading] = useState(false);

  const loadData = useCallback(
    async (isRefresh = false) => {
      const dbDari = toDbDate(dari);
      const dbSampai = toDbDate(sampai);
      if (!dbDari || !dbSampai) {
        Alert.alert('Format Tanggal Salah', 'Gunakan format dd-mm-yyyy.');
        return;
      }

      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      try {
        const params = new URLSearchParams();
        params.set('tab', tab);
        params.set('dari_tanggal', dbDari);
        params.set('sampai_tanggal', dbSampai);
        const res = await apiRequest<LaporanResponse>(`/laporan?${params.toString()}`);
        setData(res);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat rekapitulasi laporan.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [dari, sampai, tab]
  );

  useEffect(() => {
    void loadData(false);
  }, [tab]);

  const handleDownloadPdf = async () => {
    const dbDari = toDbDate(dari);
    const dbSampai = toDbDate(sampai);
    if (!dbDari || !dbSampai) {
      Alert.alert('Format Tanggal Salah', 'Gunakan format dd-mm-yyyy.');
      return;
    }

    setDownloading(true);
    try {
      const params = new URLSearchParams();
      params.set('dari_tanggal', dbDari);
      params.set('sampai_tanggal', dbSampai);
      await downloadAndSharePdf(
        `/laporan/${tab}/cetak?${params.toString()}`,
        `rekap-${tab}.pdf`
      );
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh PDF', err?.message || 'PDF gagal diunduh.');
    } finally {
      setDownloading(false);
    }
  };

  return (
    <View style={styles.container}>
      <View style={styles.appbar}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Rekapitulasi & Laporan</Text>
          <Text style={styles.appbarSub}>Pratinjau data dan unduh rekap PDF</Text>
        </View>
      </View>

      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={styles.tabBarScroll}
        contentContainerStyle={styles.tabBar}
      >
        {TABS.map((t) => {
          const active = tab === t.key;
          return (
            <TouchableOpacity
              key={t.key}
              style={[styles.tabPill, active && styles.tabPillActive]}
              onPress={() => setTab(t.key)}
            >
              <Text style={[styles.tabPillText, active && styles.tabPillTextActive]}>
                {t.label}
              </Text>
            </TouchableOpacity>
          );
        })}
      </ScrollView>

      <ScrollView
        contentContainerStyle={styles.content}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => void loadData(true)}
            colors={[COLORS.hijau800]}
          />
        }
      >
        {data ? (
          <View style={styles.statsRow}>
            <View style={styles.statBox}>
              <Text style={styles.statVal}>{data.statistik.total_surat_masuk}</Text>
              <Text style={styles.statLbl}>Surat Masuk</Text>
            </View>
            <View style={styles.statBox}>
              <Text style={styles.statVal}>{data.statistik.total_surat_keluar}</Text>
              <Text style={styles.statLbl}>Surat Keluar</Text>
            </View>
            <View style={styles.statBox}>
              <Text style={styles.statVal}>{data.statistik.santri_aktif}</Text>
              <Text style={styles.statLbl}>Santri Aktif</Text>
            </View>
            <View style={styles.statBox}>
              <Text style={styles.statVal}>{data.statistik.agenda_bulan_ini}</Text>
              <Text style={styles.statLbl}>Agenda Bln Ini</Text>
            </View>
          </View>
        ) : null}

        {tab !== 'santri' ? (
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Periode Rekapitulasi (dd-mm-yyyy)</Text>
            <View style={styles.dateRow}>
              <View style={{ flex: 1 }}>
                <Text style={styles.label}>Dari Tanggal</Text>
                <TextInput
                  style={styles.input}
                  value={dari}
                  onChangeText={setDari}
                  placeholder="01-12-2026"
                />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.label}>Sampai Tanggal</Text>
                <TextInput
                  style={styles.input}
                  value={sampai}
                  onChangeText={setSampai}
                  placeholder="31-12-2026"
                />
              </View>
            </View>
            <TouchableOpacity
              style={styles.applyBtn}
              onPress={() => void loadData(false)}
            >
              <RefreshCw size={15} color={COLORS.hijau800} />
              <Text style={styles.applyBtnText}>Tampilkan Data Periode</Text>
            </TouchableOpacity>
          </View>
        ) : null}

        <TouchableOpacity
          style={styles.pdfBtn}
          onPress={() => void handleDownloadPdf()}
          disabled={downloading}
        >
          {downloading ? (
            <ActivityIndicator color={COLORS.putih} />
          ) : (
            <>
              <FileDown size={18} color={COLORS.putih} />
              <Text style={styles.pdfBtnText}>
                Unduh Rekap {TABS.find((t) => t.key === tab)?.label} (PDF)
              </Text>
            </>
          )}
        </TouchableOpacity>

        <View style={styles.card}>
          <Text style={styles.sectionTitle}>
            Hasil Pratinjau ({data?.total ?? 0} data)
          </Text>
          {loading ? (
            <ActivityIndicator style={{ marginVertical: 20 }} color={COLORS.hijau800} />
          ) : !data || data.items.length === 0 ? (
            <Text style={styles.emptyText}>
              Tidak ada data ditemukan pada filter ini.
            </Text>
          ) : (
            data.items.map((item) => (
              <View key={`${tab}-${item.id}`} style={styles.itemRow}>
                <View style={{ flex: 1, gap: 2 }}>
                  <Text style={styles.itemCode}>{item.kode}</Text>
                  <Text style={styles.itemTitle} numberOfLines={2}>
                    {item.judul}
                  </Text>
                  <Text style={styles.itemSub} numberOfLines={1}>
                    {item.subjudul}
                  </Text>
                </View>
                <View style={{ alignItems: 'flex-end', gap: 4 }}>
                  <View style={styles.badge}>
                    <Text style={styles.badgeText}>{item.status}</Text>
                  </View>
                  <Text style={styles.itemDate}>{item.tanggal}</Text>
                </View>
              </View>
            ))
          )}
        </View>
      </ScrollView>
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
  tabBarScroll: {
    maxHeight: 54,
    backgroundColor: COLORS.putih,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  tabBar: { paddingHorizontal: SPACING.md, alignItems: 'center', gap: 8, paddingVertical: 8 },
  tabPill: {
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
  },
  tabPillActive: { backgroundColor: COLORS.hijau800 },
  tabPillText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  tabPillTextActive: { color: COLORS.putih },
  content: { padding: SPACING.md, gap: 12, paddingBottom: 40 },
  statsRow: { flexDirection: 'row', gap: 8 },
  statBox: {
    flex: 1,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingVertical: 10,
    paddingHorizontal: 6,
    alignItems: 'center',
  },
  statVal: { fontSize: 14.5, fontWeight: '800', color: COLORS.hijau800 },
  statLbl: { fontSize: 10.5, fontWeight: '700', color: COLORS.tintaLembut, marginTop: 2, textAlign: 'center' },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 10,
  },
  sectionTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  dateRow: { flexDirection: 'row', gap: 10 },
  label: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut, marginBottom: 4 },
  input: {
    height: 42,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 10,
    fontSize: 12.5,
    color: COLORS.tinta,
  },
  applyBtn: {
    height: 40,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  applyBtnText: { fontSize: 12, fontWeight: '800', color: COLORS.hijau800 },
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
  emptyText: { textAlign: 'center', color: COLORS.tintaLembut, paddingVertical: 12 },
  itemRow: {
    flexDirection: 'row',
    gap: 10,
    paddingVertical: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
  },
  itemCode: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  itemTitle: { fontSize: 12.5, fontWeight: '800', color: COLORS.tinta },
  itemSub: { fontSize: 11.5, color: COLORS.tintaLembut },
  badge: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau100,
  },
  badgeText: { fontSize: 10.5, fontWeight: '800', color: COLORS.hijau800 },
  itemDate: { fontSize: 11, color: COLORS.tintaLembut },
});
