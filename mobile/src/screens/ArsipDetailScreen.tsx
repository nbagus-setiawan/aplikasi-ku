import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Linking,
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
  ArrowLeft,
  ChevronRight,
  Download,
  Edit3,
  Eye,
  FileText,
  Link2,
  Trash2,
  X,
  ZoomIn,
} from 'lucide-react-native';
import { LampiranSection } from '../components/LampiranSection';
import { useAuth } from '../context/AuthContext';
import {
  ApiError,
  apiRequest,
  downloadAndShareFile,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { ArsipItem } from '../types/api';

export function ArsipDetailScreen() {
  const { user } = useAuth();
  const isAdminSuper = user?.role === 'admin_super';
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const id: number = route.params?.id;

  const [arsip, setArsip] = useState<ArsipItem | null>(null);
  const [loading, setLoading] = useState(true);
  const [downloading, setDownloading] = useState(false);
  const [zoomUrl, setZoomUrl] = useState<string | null>(null);

  const loadDetail = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<{ arsip: ArsipItem }>(`/arsip/${id}`);
      setArsip(res.arsip);
    } catch (err: any) {
      Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat detail arsip.');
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

  const handleDownloadPrimary = async () => {
    if (!arsip) return;
    setDownloading(true);
    try {
      const ext = arsip.file_ext ? `.${arsip.file_ext}` : '';
      const safeName = `${arsip.judul.replace(/[^a-zA-Z0-9_-]/g, '_')}${ext}`;
      await downloadAndShareFile(`/arsip/${arsip.id}/unduh`, safeName);
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh', err?.message || 'Berkas arsip tidak dapat diunduh.');
    } finally {
      setDownloading(false);
    }
  };

  const handleDelete = () => {
    if (!arsip) return;
    Alert.alert('Hapus Arsip', `Yakin ingin menghapus arsip "${arsip.judul}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ message: string }>(`/arsip/${arsip.id}`, {
                method: 'DELETE',
              });
              Alert.alert('Berhasil', res.message);
              navigation.goBack();
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Gagal menghapus arsip.'
              );
            }
          })();
        },
      },
    ]);
  };

  const previews = arsip?.file_preview_urls ?? [];

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle}>Detail Arsip</Text>
        {arsip && (isAdminSuper || arsip.user_id === user?.id) ? (
          <View style={styles.appbarActions}>
            <TouchableOpacity
              style={styles.iconBtn}
              onPress={() => navigation.navigate('ArsipForm', { id: arsip.id })}
            >
              <Edit3 size={18} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
            <TouchableOpacity style={styles.iconBtn} onPress={handleDelete}>
              <Trash2 size={18} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
          </View>
        ) : null}
      </View>

      {loading || !arsip ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <ScrollView contentContainerStyle={styles.content}>
          <View style={styles.card}>
            <View style={styles.badge}>
              <Text style={styles.badgeText}>
                {arsip.kategori} • {arsip.tahun}
              </Text>
            </View>
            <Text style={styles.title}>{arsip.judul}</Text>
            {arsip.keterangan?.trim() ? (
              <Text style={styles.desc}>{arsip.keterangan}</Text>
            ) : null}
            <Text style={styles.meta}>
              Diarsipkan {arsip.created_at_formatted}
              {arsip.pembuat ? ` • ${arsip.pembuat}` : ''}
            </Text>
          </View>

          <View style={styles.card}>
            <View style={styles.cardHeadRow}>
              <Text style={styles.sectionTitle}>Dokumen Arsip</Text>
              <View style={styles.extBadge}>
                <Text style={styles.extBadgeText}>
                  {(arsip.file_ext || 'FILE').toUpperCase()}
                </Text>
              </View>
            </View>

            {previews.length > 0 ? (
              <View style={styles.previewList}>
                {previews.map((uri, idx) => (
                  <TouchableOpacity
                    key={`${uri}-${idx}`}
                    style={styles.previewCard}
                    onPress={() => setZoomUrl(uri)}
                    activeOpacity={0.85}
                  >
                    <Image
                      source={{ uri }}
                      style={styles.previewImg}
                      resizeMode="contain"
                    />
                    <View style={styles.previewFoot}>
                      <Text style={styles.previewFootText}>
                        Halaman {idx + 1} / {previews.length}
                      </Text>
                      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
                        <ZoomIn size={13} color={COLORS.hijau800} />
                        <Text style={styles.zoomText}>Perbesar</Text>
                      </View>
                    </View>
                  </TouchableOpacity>
                ))}
              </View>
            ) : (
              <View style={styles.fileBox}>
                <View style={styles.fileIcon}>
                  <FileText size={20} color={COLORS.hijau800} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.fileName} numberOfLines={1}>
                    {arsip.file.split('/').pop() || arsip.judul}
                  </Text>
                  <Text style={styles.fileExt}>
                    Format: {(arsip.file_ext || 'dokumen').toUpperCase()}
                  </Text>
                </View>
                {arsip.file_url ? (
                  <TouchableOpacity
                    style={styles.eyeBtn}
                    onPress={() => void Linking.openURL(arsip.file_url!)}
                  >
                    <Eye size={15} color={COLORS.hijau800} />
                  </TouchableOpacity>
                ) : null}
              </View>
            )}

            <TouchableOpacity
              style={styles.downloadBtn}
              onPress={() => void handleDownloadPrimary()}
              disabled={downloading}
            >
              {downloading ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Download size={17} color={COLORS.putih} strokeWidth={2} />
                  <Text style={styles.downloadBtnText}>Unduh / Bagikan Berkas</Text>
                </>
              )}
            </TouchableOpacity>
          </View>

          {arsip.surat_masuk || arsip.surat_keluar ? (
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>Tautan Surat</Text>
              {arsip.surat_masuk ? (
                <TouchableOpacity
                  style={styles.linkRow}
                  onPress={() =>
                    navigation.navigate('SuratMasukDetail', {
                      id: arsip.surat_masuk?.id,
                    })
                  }
                >
                  <Link2 size={17} color={COLORS.hijau800} />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.linkTitle}>
                      Surat Masuk ({arsip.surat_masuk.no_agenda})
                    </Text>
                    <Text style={styles.linkSub} numberOfLines={1}>
                      {arsip.surat_masuk.perihal}
                    </Text>
                  </View>
                  <ChevronRight size={17} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              ) : null}

              {arsip.surat_keluar ? (
                <TouchableOpacity
                  style={styles.linkRow}
                  onPress={() =>
                    navigation.navigate('SuratKeluarDetail', {
                      id: arsip.surat_keluar?.id,
                    })
                  }
                >
                  <Link2 size={17} color={COLORS.hijau800} />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.linkTitle}>
                      Surat Keluar ({arsip.surat_keluar.no_surat})
                    </Text>
                    <Text style={styles.linkSub} numberOfLines={1}>
                      {arsip.surat_keluar.perihal}
                    </Text>
                  </View>
                  <ChevronRight size={17} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              ) : null}
            </View>
          ) : null}

          <LampiranSection type="arsip" parentId={arsip.id} readOnly={!isAdminSuper} />
        </ScrollView>
      )}

      <Modal visible={Boolean(zoomUrl)} transparent animationType="fade" onRequestClose={() => setZoomUrl(null)}>
        <View style={styles.zoomBackdrop}>
          <TouchableOpacity
            style={[styles.zoomCloseBtn, { top: Math.max(insets.top + 12, 24) }]}
            onPress={() => setZoomUrl(null)}
          >
            <X size={24} color={COLORS.putih} />
          </TouchableOpacity>
          {zoomUrl ? (
            <ScrollView maximumZoomScale={4} minimumZoomScale={1} contentContainerStyle={styles.zoomContent}>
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
  appbarActions: { flexDirection: 'row', gap: 8 },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: SPACING.md, gap: 12, paddingBottom: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 10,
  },
  badge: {
    alignSelf: 'flex-start',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau100,
  },
  badgeText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  title: { fontSize: 15.5, fontWeight: '800', color: COLORS.tinta, lineHeight: 23 },
  desc: { fontSize: 12.5, color: COLORS.tinta, lineHeight: 19 },
  meta: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  cardHeadRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  sectionTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  extBadge: {
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  extBadgeText: { fontSize: 10.5, fontWeight: '800', color: COLORS.putih },
  previewList: { gap: 8 },
  previewCard: {
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
    overflow: 'hidden',
  },
  previewImg: { width: '100%', height: 260, backgroundColor: '#f8faf8' },
  previewFoot: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 10,
    paddingVertical: 6,
    backgroundColor: COLORS.hijau50,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  previewFootText: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  zoomText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  fileBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    padding: 10,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  fileIcon: {
    width: 40,
    height: 40,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  fileName: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta },
  fileExt: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
  eyeBtn: {
    width: 34,
    height: 34,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  downloadBtn: {
    height: 44,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  downloadBtnText: { color: COLORS.putih, fontSize: 13, fontWeight: '800' },
  linkRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    padding: 10,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  linkTitle: { fontSize: 12.5, fontWeight: '800', color: COLORS.tinta },
  linkSub: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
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
