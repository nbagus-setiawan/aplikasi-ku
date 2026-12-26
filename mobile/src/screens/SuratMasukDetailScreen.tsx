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
import { Text, TextInput } from '../components/Typography';
import * as Clipboard from 'expo-clipboard';
import { useFocusEffect, useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Copy,
  Edit3,
  ExternalLink,
  Save,
  ShieldCheck,
  Trash2,
} from 'lucide-react-native';
import { LampiranSection } from '../components/LampiranSection';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { DisposisiStatus, SuratMasukItem } from '../types/api';

const DISPOSISI_LIST: { key: DisposisiStatus; label: string }[] = [
  { key: 'baru', label: 'Baru' },
  { key: 'diproses', label: 'Diproses' },
  { key: 'selesai', label: 'Selesai' },
];

export function SuratMasukDetailScreen() {
  const { user } = useAuth();
  const canManageSuratMasuk =
    user?.role === 'admin_super' || Boolean(user?.permissions?.surat_masuk);
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const id: number = route.params?.id;

  const [surat, setSurat] = useState<SuratMasukItem | null>(null);
  const [disposisi, setDisposisi] = useState('');
  const [statusDisposisi, setStatusDisposisi] = useState<DisposisiStatus>('baru');
  const [loading, setLoading] = useState(true);
  const [savingDisposisi, setSavingDisposisi] = useState(false);

  const loadDetail = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<{ surat_masuk: SuratMasukItem }>(`/surat-masuk/${id}`);
      setSurat(res.surat_masuk);
      setDisposisi(res.surat_masuk.disposisi ?? '');
      setStatusDisposisi(res.surat_masuk.status_disposisi);
    } catch (err: any) {
      Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat detail surat masuk.');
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

  const handleSaveDisposisi = async () => {
    if (!surat) return;
    setSavingDisposisi(true);
    try {
      const res = await apiRequest<{ message: string; surat_masuk: SuratMasukItem }>(
        `/surat-masuk/${surat.id}/disposisi`,
        {
          method: 'PATCH',
          body: {
            disposisi: disposisi.trim(),
            status_disposisi: statusDisposisi,
          },
        }
      );
      setSurat(res.surat_masuk);
      Alert.alert('Berhasil', res.message);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal memperbarui disposisi.'
      );
    } finally {
      setSavingDisposisi(false);
    }
  };

  const handleDelete = () => {
    if (!surat) return;
    Alert.alert('Hapus Surat Masuk', `Yakin ingin menghapus surat "${surat.perihal}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              await apiRequest(`/surat-masuk/${surat.id}`, { method: 'DELETE' });
              Alert.alert('Berhasil', 'Surat masuk berhasil dihapus.');
              navigation.goBack();
            } catch (err: any) {
              Alert.alert('Gagal', err?.message || 'Tidak dapat menghapus surat.');
            }
          })();
        },
      },
    ]);
  };

  const docUrl = surat?.file_final_url || surat?.file_url;

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle}>Detail Surat Masuk</Text>
        {surat && canManageSuratMasuk ? (
          <View style={{ flexDirection: 'row', gap: 8 }}>
            <TouchableOpacity
              style={styles.iconBtn}
              onPress={() => navigation.navigate('SuratMasukForm', { surat })}
            >
              <Edit3 size={18} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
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
        <ScrollView contentContainerStyle={styles.scrollBody} keyboardShouldPersistTaps="handled">
          <View style={styles.card}>
            <Text style={styles.metaLabel}>No. Agenda</Text>
            <Text style={styles.agendaNum}>#{surat.no_agenda}</Text>
            <View style={styles.divider} />
            <Text style={styles.metaLabel}>Perihal</Text>
            <Text style={styles.perihalText}>{surat.perihal}</Text>

            <View style={styles.gridTwo}>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>No. Surat Asal</Text>
                <Text style={styles.metaVal}>{surat.no_surat}</Text>
              </View>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>Pengirim</Text>
                <Text style={styles.metaVal}>{surat.pengirim}</Text>
              </View>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>Tgl. Surat</Text>
                <Text style={styles.metaVal}>{surat.tgl_surat_formatted}</Text>
              </View>
              <View style={styles.gridCol}>
                <Text style={styles.metaLabel}>Tgl. Diterima</Text>
                <Text style={styles.metaVal}>{surat.tgl_diterima_formatted}</Text>
              </View>
            </View>

            {docUrl ? (
              <TouchableOpacity
                style={styles.fileBtn}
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
                <ExternalLink size={16} color={COLORS.hijau800} strokeWidth={2} />
                <Text style={styles.fileBtnText}>
                  {surat.file_final_url
                    ? 'Buka Dokumen Surat Masuk (Ber-QR Footer)'
                    : 'Buka Berkas Surat Masuk'}
                </Text>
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
            <Text style={styles.sectionTitle}>Disposisi &amp; Tindak Lanjut</Text>
            {canManageSuratMasuk ? (
              <>
                <View style={styles.statusRow}>
                  {DISPOSISI_LIST.map((opt) => {
                    const active = statusDisposisi === opt.key;
                    return (
                      <TouchableOpacity
                        key={opt.key}
                        style={[styles.statusChip, active && styles.statusChipActive]}
                        onPress={() => setStatusDisposisi(opt.key)}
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

                <Text style={styles.label}>Catatan Disposisi</Text>
                <TextInput
                  style={styles.textArea}
                  value={disposisi}
                  onChangeText={setDisposisi}
                  placeholder="Contoh: Diteruskan ke Bidang Pendidikan..."
                  placeholderTextColor={COLORS.tintaLembut}
                  multiline
                />

                <TouchableOpacity
                  style={styles.saveBtn}
                  onPress={() => void handleSaveDisposisi()}
                  disabled={savingDisposisi}
                >
                  {savingDisposisi ? (
                    <ActivityIndicator color={COLORS.putih} />
                  ) : (
                    <>
                      <Save size={17} color={COLORS.putih} strokeWidth={2} />
                      <Text style={styles.saveBtnText}>Simpan Disposisi</Text>
                    </>
                  )}
                </TouchableOpacity>
              </>
            ) : (
              <>
                <Text style={styles.label}>
                  Status: {DISPOSISI_LIST.find((d) => d.key === statusDisposisi)?.label ?? statusDisposisi}
                </Text>
                <Text style={styles.metaVal}>
                  {disposisi.trim() ? disposisi : 'Belum ada catatan disposisi.'}
                </Text>
              </>
            )}
          </View>

          <LampiranSection
            type="surat-masuk"
            parentId={surat.id}
            readOnly={!canManageSuratMasuk}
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
  metaLabel: { fontSize: 11.5, fontWeight: '600', color: COLORS.tintaLembut },
  agendaNum: { fontSize: 16.5, fontWeight: '800', color: COLORS.hijau800, marginTop: 2 },
  divider: { height: 1, backgroundColor: '#ebf1ec', marginVertical: 12 },
  perihalText: { fontSize: 14, fontWeight: '800', color: COLORS.tinta, marginTop: 3 },
  gridTwo: { flexDirection: 'row', flexWrap: 'wrap', gap: 12, marginTop: 14 },
  gridCol: { width: '47%' },
  metaVal: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta, marginTop: 2 },
  fileBtn: {
    marginTop: 16,
    height: 44,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  fileBtnText: { fontSize: 12.5, fontWeight: '700', color: COLORS.hijau800 },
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
  sectionTitle: { fontSize: 14, fontWeight: '800', color: COLORS.tinta, marginBottom: 12 },
  statusRow: { flexDirection: 'row', gap: 8, marginBottom: 12 },
  statusChip: {
    flex: 1,
    paddingVertical: 9,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
  },
  statusChipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  statusChipText: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  statusChipTextActive: { color: COLORS.putih },
  label: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta, marginBottom: 6 },
  textArea: {
    height: 92,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    padding: 12,
    fontSize: 13,
    color: COLORS.tinta,
    textAlignVertical: 'top',
  },
  saveBtn: {
    marginTop: 14,
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  saveBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '700' },
});
