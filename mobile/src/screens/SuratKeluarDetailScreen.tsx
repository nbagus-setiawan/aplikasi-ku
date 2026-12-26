import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Linking,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import * as Clipboard from 'expo-clipboard';
import {
  useFocusEffect,
  useNavigation,
  useRoute,
} from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Copy,
  Edit3,
  ExternalLink,
  FileDown,
  Lock,
  ShieldCheck,
  Trash2,
} from 'lucide-react-native';
import { LampiranSection } from '../components/LampiranSection';
import { useAuth } from '../context/AuthContext';
import {
  ApiError,
  apiRequest,
  downloadAndShareFile,
  downloadAndSharePdf,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { SuratKeluarItem, SuratKeluarStatus } from '../types/api';

const STATUS_OPTIONS: { key: SuratKeluarStatus; label: string }[] = [
  { key: 'draft', label: 'Draft' },
  { key: 'final', label: 'Final' },
  { key: 'terkirim', label: 'Terkirim' },
];

export function SuratKeluarDetailScreen() {
  const { user } = useAuth();
  const canManageSuratKeluar =
    user?.role === 'admin_super' || Boolean(user?.permissions?.surat_keluar);
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const id: number = route.params?.id;

  const [surat, setSurat] = useState<SuratKeluarItem | null>(null);
  const [loading, setLoading] = useState(true);
  const [updatingStatus, setUpdatingStatus] = useState(false);
  const [downloadingDoc, setDownloadingDoc] = useState(false);

  const loadDetail = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<{ surat_keluar: SuratKeluarItem }>(
        `/surat-keluar/${id}`
      );
      setSurat(res.surat_keluar);
    } catch (err: any) {
      Alert.alert(
        'Gagal Memuat',
        err?.message || 'Tidak dapat memuat detail surat keluar.'
      );
      navigation.goBack();
    } finally {
      setLoading(false);
    }
  }, [id, navigation]);

  useFocusEffect(
    useCallback(() => {
      void loadDetail();
    }, [loadDetail])
  );

  const handleCopy = async (text: string, label: string) => {
    await Clipboard.setStringAsync(text);
    Alert.alert('Tersalin', `${label} telah disalin ke papan klip.`);
  };

  const handleChangeStatus = async (nextStatus: SuratKeluarStatus) => {
    if (!surat || surat.status === nextStatus) return;
    setUpdatingStatus(true);
    try {
      const res = await apiRequest<{
        message: string;
        surat_keluar: SuratKeluarItem;
      }>(`/surat-keluar/${surat.id}/status`, {
        method: 'PATCH',
        body: { status: nextStatus },
      });
      setSurat(res.surat_keluar);
      Alert.alert('Berhasil', res.message || 'Status surat berhasil diperbarui.');
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal memperbarui status surat.'
      );
    } finally {
      setUpdatingStatus(false);
    }
  };

  const handleDownloadStampedDoc = async () => {
    if (!surat) return;
    setDownloadingDoc(true);
    try {
      const targetUrl = surat.file_final_url || surat.file_url || '';
      const cleanUrl = targetUrl.split('?')[0].split('#')[0];
      const rawExt = cleanUrl.split('.').pop()?.toLowerCase() ?? 'pdf';
      let ext = 'pdf';
      let mime = 'application/pdf';
      if (rawExt === 'doc') {
        ext = 'doc';
        mime = 'application/msword';
      } else if (rawExt === 'docx') {
        ext = 'docx';
        mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
      } else if (rawExt === 'png') {
        ext = 'png';
        mime = 'image/png';
      } else if (rawExt === 'jpg' || rawExt === 'jpeg') {
        ext = rawExt;
        mime = 'image/jpeg';
      } else if (rawExt && rawExt !== 'pdf' && /^[a-z0-9]{1,8}$/.test(rawExt)) {
        ext = rawExt;
        mime = 'application/octet-stream';
      }

      const safeName = `Surat-${surat.no_surat.replace(/[^a-zA-Z0-9_-]/g, '_')}.${ext}`;
      if (ext === 'pdf') {
        await downloadAndSharePdf(`/surat-keluar/${surat.id}/cetak`, safeName);
      } else {
        await downloadAndShareFile(`/surat-keluar/${surat.id}/cetak`, safeName, mime);
      }
    } catch (err: any) {
      Alert.alert(
        'Gagal Mengunduh',
        err?.message || 'Dokumen surat belum tersedia.'
      );
    } finally {
      setDownloadingDoc(false);
    }
  };

  const handleDelete = () => {
    if (!surat) return;
    Alert.alert(
      'Hapus Surat Keluar',
      `Yakin ingin menghapus surat "${surat.no_surat}"?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Hapus',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              try {
                await apiRequest(`/surat-keluar/${surat.id}`, { method: 'DELETE' });
                Alert.alert('Berhasil', 'Surat keluar berhasil dihapus.');
                navigation.goBack();
              } catch (err: any) {
                Alert.alert('Gagal', err?.message || 'Tidak dapat menghapus surat.');
              }
            })();
          },
        },
      ]
    );
  };

  const docUrl = surat?.file_final_url || surat?.file_url;

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity
          style={styles.iconBtn}
          onPress={() => navigation.goBack()}
        >
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle}>Detail Surat Keluar</Text>
        {surat && canManageSuratKeluar ? (
          <View style={{ flexDirection: 'row', gap: 8 }}>
            {!surat.is_locked ? (
              <TouchableOpacity
                style={styles.iconBtn}
                onPress={() => navigation.navigate('SuratKeluarForm', { surat })}
              >
                <Edit3 size={18} color={COLORS.putih} strokeWidth={2} />
              </TouchableOpacity>
            ) : null}
            <TouchableOpacity style={styles.iconBtn} onPress={handleDelete}>
              <Trash2 size={18} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
          </View>
        ) : (
          <View style={{ width: 38 }} />
        )}
      </View>

      {loading || !surat ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <ScrollView contentContainerStyle={styles.scrollBody}>
          <View style={styles.card}>
            <View style={styles.topRow}>
              <View style={{ flex: 1 }}>
                <Text style={styles.metaLabel}>Nomor Surat</Text>
                <Text style={styles.noSurat}>{surat.no_surat}</Text>
              </View>
              <View
                style={
                  surat.status === 'draft' ? styles.badgeGold : styles.badgeGreen
                }
              >
                <Text
                  style={
                    surat.status === 'draft'
                      ? styles.badgeGoldText
                      : styles.badgeGreenText
                  }
                >
                  {surat.status.toUpperCase()}
                </Text>
              </View>
            </View>

            <View style={styles.divider} />
            <Text style={styles.metaLabel}>Perihal</Text>
            <Text style={styles.perihalText}>{surat.perihal}</Text>

            <View style={styles.gridTwo}>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>Tujuan</Text>
                <Text style={styles.metaVal}>{surat.tujuan}</Text>
              </View>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>Tanggal</Text>
                <Text style={styles.metaVal}>
                  {surat.tempat_surat ? `${surat.tempat_surat}, ` : ''}
                  {surat.tgl_surat_formatted}
                </Text>
              </View>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>Kategori</Text>
                <Text style={styles.metaVal}>
                  {surat.kategori?.nama ?? 'Umum'}
                </Text>
              </View>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>Lampiran</Text>
                <Text style={styles.metaVal}>
                  {surat.ada_lampiran
                    ? surat.lampiran_teks || 'Ada Lampiran'
                    : 'Tidak Ada (-)'}
                </Text>
              </View>
            </View>

            {docUrl ? (
              <TouchableOpacity
                style={styles.pdfBtn}
                onPress={() => void handleDownloadStampedDoc()}
                disabled={downloadingDoc}
              >
                {downloadingDoc ? (
                  <ActivityIndicator color={COLORS.hijau800} />
                ) : (
                  <>
                    <FileDown size={17} color={COLORS.hijau800} strokeWidth={2} />
                    <Text style={styles.pdfBtnText}>
                      Unduh / Bagikan Dokumen Ber-QR Footer
                    </Text>
                  </>
                )}
              </TouchableOpacity>
            ) : null}

            {docUrl ? (
              <TouchableOpacity
                style={styles.openLinkBtn}
                onPress={() => {
                  const trimmed = docUrl.trim();
                  if (!/^https?:\/\//i.test(trimmed)) {
                    Alert.alert(
                      'Tautan Tidak Valid',
                      'URL dokumen harus menggunakan protokol http atau https.'
                    );
                    return;
                  }
                  void Linking.openURL(trimmed);
                }}
              >
                <ExternalLink size={16} color={COLORS.tinta} strokeWidth={2} />
                <Text style={styles.openLinkBtnText}>Buka Dokumen di Browser</Text>
              </TouchableOpacity>
            ) : null}
          </View>

          {surat.kode_verifikasi ? (
            <View style={styles.verifyCard}>
              <View style={styles.verifyHeader}>
                <ShieldCheck size={18} color={COLORS.hijau800} strokeWidth={2.2} />
                <Text style={styles.verifyTitle}>Kode Verifikasi QR</Text>
              </View>
              <View style={styles.codePill}>
                <Text style={styles.codeLabel}>KODE VERIFIKASI</Text>
                <Text style={styles.codeValue}>{surat.kode_verifikasi}</Text>
              </View>
              <View style={styles.copyRow}>
                <TouchableOpacity
                  style={styles.copyBtn}
                  onPress={() =>
                    void handleCopy(surat.kode_verifikasi!, 'Kode Verifikasi')
                  }
                >
                  <Copy size={15} color={COLORS.hijau800} />
                  <Text style={styles.copyBtnText}>Salin Kode</Text>
                </TouchableOpacity>
                {surat.verifikasi_url ? (
                  <TouchableOpacity
                    style={styles.copyBtn}
                    onPress={() =>
                      void handleCopy(surat.verifikasi_url!, 'URL Verifikasi')
                    }
                  >
                    <Copy size={15} color={COLORS.hijau800} />
                    <Text style={styles.copyBtnText}>Salin Link QR</Text>
                  </TouchableOpacity>
                ) : null}
              </View>
            </View>
          ) : null}

          <View style={styles.card}>
            <View style={styles.statusHeader}>
              <Text style={styles.sectionTitle}>Status Surat</Text>
              {surat.is_locked ? (
                <View style={styles.lockTag}>
                  <Lock size={13} color={COLORS.hijau800} />
                  <Text style={styles.lockTagText}>Final</Text>
                </View>
              ) : null}
            </View>
            {canManageSuratKeluar ? (
              <View style={styles.statusRow}>
                {STATUS_OPTIONS.map((opt) => {
                  const active = surat.status === opt.key;
                  return (
                    <TouchableOpacity
                      key={opt.key}
                      style={[styles.statusChip, active && styles.statusChipActive]}
                      onPress={() => void handleChangeStatus(opt.key)}
                      disabled={updatingStatus || (surat.is_locked && opt.key === 'draft')}
                    >
                      <Text
                        style={[
                          styles.statusChipText,
                          active && styles.statusChipTextActive,
                        ]}
                      >
                        {opt.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>
            ) : (
              <Text style={styles.metaVal}>
                Status:{' '}
                {STATUS_OPTIONS.find((s) => s.key === surat.status)?.label ??
                  surat.status}
              </Text>
            )}
          </View>

          <LampiranSection
            type="surat-keluar"
            parentId={surat.id}
            readOnly={!canManageSuratKeluar}
          />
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
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTitle: { flex: 1, fontSize: 16.5, fontWeight: '800', color: COLORS.putih },
  centerBox: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  scrollBody: { padding: SPACING.md, gap: SPACING.md, paddingBottom: SPACING.xxl },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
  },
  topRow: { flexDirection: 'row', alignItems: 'flex-start', gap: 10 },
  metaLabel: { fontSize: 11.5, fontWeight: '600', color: COLORS.tintaLembut },
  noSurat: { fontSize: 15, fontWeight: '800', color: COLORS.hijau800, marginTop: 2 },
  badgeGold: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeGoldText: { color: COLORS.emas800, fontSize: 11, fontWeight: '800' },
  badgeGreen: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeGreenText: { color: COLORS.hijau800, fontSize: 11, fontWeight: '800' },
  divider: { height: 1, backgroundColor: '#ebf1ec', marginVertical: 12 },
  perihalText: { fontSize: 14, fontWeight: '800', color: COLORS.tinta, marginTop: 3 },
  gridTwo: { flexDirection: 'row', flexWrap: 'wrap', gap: 12, marginTop: 14 },
  gridCol: { width: '47%' },
  metaVal: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta, marginTop: 2 },
  pdfBtn: {
    marginTop: 16,
    height: 46,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  pdfBtnText: { fontSize: 12.5, fontWeight: '800', color: COLORS.hijau800 },
  openLinkBtn: {
    marginTop: 8,
    height: 42,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  openLinkBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.tinta },
  verifyCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1.5,
    borderColor: '#b7dec7',
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 10,
  },
  verifyHeader: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  verifyTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.hijau900 },
  verifyDesc: { fontSize: 11.5, color: COLORS.tintaLembut, lineHeight: 18 },
  codePill: {
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: '#cde3d5',
    borderRadius: RADIUS.md,
    paddingVertical: 10,
    paddingHorizontal: 14,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  codeLabel: { fontSize: 11, fontWeight: '800', color: COLORS.tintaLembut },
  codeValue: { fontSize: 15.5, fontWeight: '900', color: COLORS.hijau800, letterSpacing: 1.5 },
  copyRow: { flexDirection: 'row', gap: 8 },
  copyBtn: {
    flex: 1,
    height: 40,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 6,
  },
  copyBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.hijau800 },
  statusHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 },
  sectionTitle: { fontSize: 14, fontWeight: '800', color: COLORS.tinta },
  lockTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  lockTagText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  statusRow: { flexDirection: 'row', gap: 8 },
  statusChip: {
    flex: 1,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
  },
  statusChipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  statusChipText: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  statusChipTextActive: { color: COLORS.putih },
});
