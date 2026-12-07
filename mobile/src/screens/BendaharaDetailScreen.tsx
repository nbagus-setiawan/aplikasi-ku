import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Modal,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { useFocusEffect, useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowDownLeft,
  ArrowLeft,
  ArrowUpRight,
  Download,
  Lock,
  Pencil,
  Trash2,
  X,
  ZoomIn,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest, downloadAndShareFile } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { KasTransaksiItem } from '../types/api';

export function BendaharaDetailScreen() {
  const { user } = useAuth();
  const canManageBendahara =
    user?.role === 'admin_super' || Boolean(user?.permissions?.bendahara);
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const id: number = route.params?.id;

  const [data, setData] = useState<KasTransaksiItem | null>(null);
  const [loading, setLoading] = useState(true);
  const [zoomUrl, setZoomUrl] = useState<string | null>(null);

  useFocusEffect(
    useCallback(() => {
      let active = true;
      void (async () => {
        setLoading(true);
        try {
          const res = await apiRequest<{ transaksi: KasTransaksiItem }>(`/bendahara/${id}`);
          if (active) setData(res.transaksi);
        } catch (err: any) {
          Alert.alert('Gagal Memuat', err?.message || 'Transaksi tidak ditemukan.');
          navigation.goBack();
        } finally {
          if (active) setLoading(false);
        }
      })();
      return () => {
        active = false;
      };
    }, [id, navigation])
  );

  const handleDelete = () => {
    if (!data || data.is_locked) return;
    Alert.alert('Hapus Transaksi', `Hapus transaksi ${data.kode_transaksi}?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ message: string }>(`/bendahara/${data.id}`, {
                method: 'DELETE',
              });
              Alert.alert('Berhasil', res.message);
              navigation.goBack();
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Gagal menghapus transaksi.'
              );
            }
          })();
        },
      },
    ]);
  };

  const handleDownload = async () => {
    if (!data) return;
    try {
      await downloadAndShareFile(
        `/bendahara/${data.id}/lampiran`,
        `${data.kode_transaksi}.${data.lampiran_ext || 'pdf'}`
      );
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh', err?.message || 'Lampiran gagal diunduh.');
    }
  };

  const isDebit = data?.jenis === 'debit';
  const previews = data?.lampiran_preview_urls ?? [];

  const rows: { label: string; value: string }[] = data
    ? [
        { label: 'Tanggal', value: data.tanggal_formatted || '-' },
        { label: 'Pos Akun', value: data.kategori },
        { label: isDebit ? 'Penyetor' : 'Penerima', value: data.nama_pihak || '-' },
        { label: 'Keterangan', value: data.keterangan || '-' },
        { label: 'Dicatat oleh', value: data.pembuat || '-' },
      ]
    : [];

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle} numberOfLines={1}>
          Detail Transaksi
        </Text>
      </View>

      {loading || !data ? (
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
          <View style={styles.heroCard}>
            <View
              style={[
                styles.heroIcon,
                { backgroundColor: isDebit ? COLORS.hijau100 : COLORS.bahaya100 },
              ]}
            >
              {isDebit ? (
                <ArrowDownLeft size={22} color={COLORS.hijau800} />
              ) : (
                <ArrowUpRight size={22} color={COLORS.bahaya} />
              )}
            </View>
            <Text style={styles.heroKode}>{data.kode_transaksi}</Text>
            <Text
              style={[styles.heroNominal, { color: isDebit ? COLORS.hijau800 : COLORS.bahaya }]}
            >
              {isDebit ? '+' : '-'} {data.nominal_formatted}
            </Text>
            <View style={styles.pillRow}>
              <View
                style={[
                  styles.pill,
                  { backgroundColor: isDebit ? COLORS.hijau100 : COLORS.bahaya100 },
                ]}
              >
                <Text
                  style={[styles.pillText, { color: isDebit ? COLORS.hijau800 : COLORS.bahaya }]}
                >
                  {isDebit ? 'Debit' : 'Kredit'}
                </Text>
              </View>
              {data.is_locked ? (
                <View style={[styles.pill, { backgroundColor: COLORS.emas100 }]}>
                  <Lock size={11} color={COLORS.emas800} />
                  <Text style={[styles.pillText, { color: COLORS.emas800 }]}>Terkunci</Text>
                </View>
              ) : null}
            </View>
          </View>

          <View style={styles.card}>
            {rows.map((r, idx) => (
              <View
                key={r.label}
                style={[styles.row, idx === rows.length - 1 && styles.rowLast]}
              >
                <Text style={styles.rowLabel}>{r.label}</Text>
                <Text style={styles.rowValue}>{r.value}</Text>
              </View>
            ))}
          </View>

          {data.has_lampiran ? (
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>Lampiran</Text>
              {previews.map((uri, idx) => (
                <TouchableOpacity
                  key={`${uri}-${idx}`}
                  style={styles.previewCard}
                  onPress={() => setZoomUrl(uri)}
                  activeOpacity={0.85}
                >
                  <Image source={{ uri }} style={styles.previewImg} resizeMode="contain" />
                  <View style={styles.previewFoot}>
                    <Text style={styles.previewFootText}>
                      Halaman {idx + 1} dari {previews.length}
                    </Text>
                    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
                      <ZoomIn size={13} color={COLORS.hijau800} />
                      <Text style={styles.zoomText}>Perbesar</Text>
                    </View>
                  </View>
                </TouchableOpacity>
              ))}
              <TouchableOpacity style={styles.downloadBtn} onPress={() => void handleDownload()}>
                <Download size={15} color={COLORS.hijau800} />
                <Text style={styles.downloadBtnText}>Unduh Lampiran</Text>
              </TouchableOpacity>
            </View>
          ) : null}

          {data.is_locked ? (
            <View style={styles.lockedBanner}>
              <Lock size={16} color={COLORS.emas800} />
              <Text style={styles.lockedText}>Periode terkunci. Buka kunci di Buku Kas.</Text>
            </View>
          ) : canManageBendahara ? (
            <View style={styles.actionRow}>
              <TouchableOpacity style={styles.deleteBtn} onPress={handleDelete}>
                <Trash2 size={17} color={COLORS.bahaya} />
                <Text style={styles.deleteBtnText}>Hapus</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.editBtn}
                onPress={() => navigation.navigate('BendaharaForm', { id: data.id })}
              >
                <Pencil size={17} color={COLORS.putih} />
                <Text style={styles.editBtnText}>Ubah</Text>
              </TouchableOpacity>
            </View>
          ) : null}
        </ScrollView>
      )}

      <Modal
        visible={Boolean(zoomUrl)}
        transparent
        animationType="fade"
        onRequestClose={() => setZoomUrl(null)}
      >
        <View style={styles.zoomBackdrop}>
          <TouchableOpacity
            style={[styles.zoomCloseBtn, { top: Math.max(insets.top + 12, 24) }]}
            onPress={() => setZoomUrl(null)}
          >
            <X size={24} color={COLORS.putih} />
          </TouchableOpacity>
          {zoomUrl ? (
            <ScrollView
              maximumZoomScale={4}
              minimumZoomScale={1}
              contentContainerStyle={styles.zoomContent}
            >
              <Image source={{ uri: zoomUrl }} style={styles.zoomImg} resizeMode="contain" />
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
  appbarTitle: { flex: 1, color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: SPACING.md, gap: 12 },
  heroCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    alignItems: 'center',
    gap: 6,
  },
  heroIcon: {
    width: 48,
    height: 48,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 4,
  },
  heroKode: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  heroNominal: { fontSize: 26, fontWeight: '800' },
  pillRow: { flexDirection: 'row', gap: 6, marginTop: 2 },
  pill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  pillText: { fontSize: 11, fontWeight: '800' },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: SPACING.md,
    paddingVertical: 6,
    gap: 8,
  },
  row: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    gap: 12,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  rowLast: { borderBottomWidth: 0 },
  rowLabel: { fontSize: 12, color: COLORS.tintaLembut, fontWeight: '600' },
  rowValue: {
    flex: 1,
    fontSize: 12.5,
    color: COLORS.tinta,
    fontWeight: '700',
    textAlign: 'right',
  },
  sectionTitle: { fontSize: 13, fontWeight: '800', color: COLORS.tinta, paddingTop: 6 },
  previewCard: {
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
    overflow: 'hidden',
  },
  previewImg: { width: '100%', height: 220, backgroundColor: '#f8faf8' },
  previewFoot: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 10,
    paddingVertical: 7,
    backgroundColor: COLORS.hijau50,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  previewFootText: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  zoomText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  downloadBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    height: 42,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    marginBottom: 8,
  },
  downloadBtnText: { fontSize: 12, fontWeight: '800', color: COLORS.hijau800 },
  lockedBanner: {
    backgroundColor: COLORS.emas100,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: '#e7cf85',
    paddingHorizontal: 14,
    paddingVertical: 11,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  lockedText: { flex: 1, fontSize: 11.5, fontWeight: '700', color: COLORS.emas800 },
  actionRow: { flexDirection: 'row', gap: 10 },
  deleteBtn: {
    flex: 1,
    height: 48,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.bahaya,
    backgroundColor: COLORS.putih,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
  },
  deleteBtnText: { fontSize: 13, fontWeight: '800', color: COLORS.bahaya },
  editBtn: {
    flex: 2,
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
  },
  editBtnText: { fontSize: 13, fontWeight: '800', color: COLORS.putih },
  zoomBackdrop: { flex: 1, backgroundColor: 'rgba(0,0,0,0.92)', justifyContent: 'center' },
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
