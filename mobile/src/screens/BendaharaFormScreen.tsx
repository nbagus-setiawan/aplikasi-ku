import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Modal,
  Platform,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import * as ImagePicker from 'expo-image-picker';
import {
  ArrowDownLeft,
  ArrowLeft,
  ArrowUpRight,
  Calendar,
  Camera,
  Check,
  ChevronDown,
  ChevronUp,
  Download,
  FolderOpen,
  Lock,
  Save,
  X,
  ZoomIn,
} from 'lucide-react-native';
import {
  ApiError,
  apiRequest,
  downloadAndShareFile,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  BendaharaListResponse,
  KasJenis,
  KasTransaksiItem,
} from '../types/api';
import { pickDocumentFile, PickedDocument } from '../utils/documentPicker';

function todayIndo(): string {
  const d = new Date();
  const dd = String(d.getDate()).padStart(2, '0');
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  return `${dd}-${mm}-${d.getFullYear()}`;
}

function toDbDate(val: string): string | null {
  const t = val.trim();
  const indo = t.match(/^(\d{2})-(\d{2})-(\d{4})$/);
  if (indo) return `${indo[3]}-${indo[2]}-${indo[1]}`;
  if (/^\d{4}-\d{2}-\d{2}$/.test(t)) return t;
  return null;
}

function formatNominalInput(raw: string): string {
  const digits = raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
  if (!digits) return '';
  return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

export function BendaharaFormScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const editId: number | undefined = route.params?.id;
  const isEdit = Boolean(editId);

  const [tanggal, setTanggal] = useState(todayIndo);
  const [jenis, setJenis] = useState<KasJenis>('debit');
  const [kategori, setKategori] = useState('Pendapatan SIP');
  const [showKategoriDrop, setShowKategoriDrop] = useState(false);
  const [nominal, setNominal] = useState('');
  const [namaPihak, setNamaPihak] = useState('');
  const [keterangan, setKeterangan] = useState('');
  const [pickedFile, setPickedFile] = useState<PickedDocument | null>(null);
  const [zoomUrl, setZoomUrl] = useState<string | null>(null);
  const [focusedField, setFocusedField] = useState<
    'tanggal' | 'nominal' | 'kategori' | 'pihak' | 'keterangan' | null
  >(null);

  const [detail, setDetail] = useState<KasTransaksiItem | null>(null);
  const [kategoriDebit, setKategoriDebit] = useState<string[]>([
    'Pendapatan SIP',
    'Pendapatan SIS',
    'Lain-lain (Penerimaan)',
  ]);
  const [kategoriKredit, setKategoriKredit] = useState<string[]>([
    'Lain-lain (Pengeluaran)',
  ]);

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    void (async () => {
      try {
        const listRes = await apiRequest<BendaharaListResponse>('/bendahara?per_page=1');
        setKategoriDebit(listRes.options.kategori_debit);
        setKategoriKredit(listRes.options.kategori_kredit);

        if (editId) {
          const res = await apiRequest<{ transaksi: KasTransaksiItem }>(
            `/bendahara/${editId}`
          );
          const t = res.transaksi;
          setDetail(t);
          setTanggal(t.tanggal_formatted || todayIndo());
          setJenis(t.jenis);
          setKategori(t.kategori);
          setNominal(formatNominalInput(String(Math.round(t.nominal))));
          setNamaPihak(t.nama_pihak ?? '');
          setKeterangan(t.keterangan ?? '');
        }
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat form transaksi.');
        navigation.goBack();
      } finally {
        setLoading(false);
      }
    })();
  }, [editId, navigation]);

  const isLocked = Boolean(detail?.is_locked);
  const kategoriSuggestions = jenis === 'debit' ? kategoriDebit : kategoriKredit;
  const previews = detail?.lampiran_preview_urls ?? [];
  const pickedIsImage = Boolean(pickedFile?.type?.startsWith('image/'));

  const handlePickCamera = async () => {
    try {
      const perm = await ImagePicker.requestCameraPermissionsAsync();
      if (!perm.granted) {
        Alert.alert('Izin Ditolak', 'Izin kamera diperlukan untuk mengambil foto kwitansi.');
        return;
      }

      const result = await ImagePicker.launchCameraAsync({
        mediaTypes: ['images'],
        quality: 0.85,
      });

      if (!result.canceled && result.assets?.[0]) {
        const asset = result.assets[0];
        if (asset.fileSize && asset.fileSize > 5 * 1024 * 1024) {
          Alert.alert('Ukuran Terlalu Besar', 'Ukuran foto kwitansi maksimal 5 MB.');
          return;
        }
        setPickedFile({
          uri: asset.uri,
          name: asset.fileName || `kwitansi-${Date.now()}.jpg`,
          type: 'image/jpeg',
          size: asset.fileSize,
        });
      }
    } catch (err: any) {
      Alert.alert(
        'Gagal Membuka Kamera',
        err?.message || 'Tidak dapat mengambil foto kwitansi dari kamera.'
      );
    }
  };

  const handlePickFile = async () => {
    try {
      const picked = await pickDocumentFile(['application/pdf', 'image/*']);
      if (picked) setPickedFile(picked);
    } catch (err: any) {
      Alert.alert('Berkas Ditolak', err?.message || 'Gagal memilih kwitansi.');
    }
  };

  const handleDownloadLampiran = async () => {
    if (!detail) return;
    try {
      const ext = detail.lampiran_ext || 'pdf';
      await downloadAndShareFile(
        `/bendahara/${detail.id}/lampiran`,
        `${detail.kode_transaksi}.${ext}`
      );
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh', err?.message || 'Kwitansi gagal diunduh.');
    }
  };

  const handleSave = async () => {
    if (isLocked) return;
    const dbDate = toDbDate(tanggal);
    const numNominal = Number(nominal.replace(/\D/g, ''));

    if (!dbDate) {
      Alert.alert('Tanggal Salah', 'Gunakan format dd-mm-yyyy.');
      return;
    }
    if (!kategori.trim() || !numNominal || numNominal < 1) {
      Alert.alert('Data Belum Lengkap', 'Pos akun dan nominal wajib diisi.');
      return;
    }

    setSaving(true);
    try {
      const form = new FormData();
      if (isEdit) form.append('_method', 'PUT');
      form.append('tanggal', dbDate);
      form.append('jenis', jenis);
      form.append('kategori', kategori.trim());
      form.append('nominal', String(numNominal));
      if (namaPihak.trim()) form.append('nama_pihak', namaPihak.trim());
      if (keterangan.trim()) form.append('keterangan', keterangan.trim());
      if (pickedFile) {
        form.append('lampiran', {
          uri: pickedFile.uri,
          name: pickedFile.name,
          type: pickedFile.type,
        } as any);
      }

      const res = await apiRequest<{ message: string }>(
        isEdit ? `/bendahara/${editId}` : '/bendahara',
        { method: 'POST', body: form }
      );
      Alert.alert('Berhasil', res.message);
      navigation.goBack();
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Gagal menyimpan transaksi.'
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <View style={styles.container}>
      <LinearGradient
        colors={[COLORS.hijau900, COLORS.hijau800]}
        style={[styles.appbar, { paddingTop: insets.top + 12 }]}
      >
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={styles.appbarTitleWrap}>
          <Text style={styles.appbarTitle} numberOfLines={1}>
            {isEdit ? 'Ubah Transaksi' : 'Tambah Transaksi'}
          </Text>
          <Text style={styles.appbarSubtitle} numberOfLines={1}>
            {isEdit && detail?.kode_transaksi ? detail.kode_transaksi : 'Buku Kas Bendahara'}
          </Text>
        </View>
      </LinearGradient>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <KeyboardAvoidingView
          style={{ flex: 1 }}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <ScrollView
            contentContainerStyle={[
              styles.formContent,
              { paddingBottom: Math.max(insets.bottom + 24, 36) },
            ]}
            keyboardShouldPersistTaps="handled"
          >
            {isLocked ? (
              <View style={styles.lockedBanner}>
                <Lock size={17} color={COLORS.emas800} />
                <Text style={styles.lockedText}>
                  Periode terkunci. Buka kunci di Buku Kas.
                </Text>
              </View>
            ) : null}

            <View style={styles.card}>
              <View style={styles.fieldGroup}>
                <Text style={styles.label}>Jenis *</Text>
                <View style={styles.jenisRow}>
                  <TouchableOpacity
                    style={[
                      styles.jenisBtn,
                      jenis === 'debit' && styles.jenisDebitActive,
                    ]}
                    disabled={isLocked}
                    onPress={() => {
                      setJenis('debit');
                      if (!isEdit && kategoriKredit.includes(kategori)) {
                        setKategori(kategoriDebit[0] || 'Pendapatan SIP');
                      }
                    }}
                  >
                    <ArrowDownLeft
                      size={16}
                      color={jenis === 'debit' ? COLORS.putih : COLORS.tintaLembut}
                      strokeWidth={2.2}
                    />
                    <Text
                      style={[
                        styles.jenisText,
                        jenis === 'debit' && styles.jenisTextActive,
                      ]}
                    >
                      Debit
                    </Text>
                  </TouchableOpacity>

                  <TouchableOpacity
                    style={[
                      styles.jenisBtn,
                      jenis === 'kredit' && styles.jenisKreditActive,
                    ]}
                    disabled={isLocked}
                    onPress={() => {
                      setJenis('kredit');
                      if (!isEdit && kategoriDebit.includes(kategori)) {
                        setKategori(kategoriKredit[0] || 'Lain-lain (Pengeluaran)');
                      }
                    }}
                  >
                    <ArrowUpRight
                      size={16}
                      color={jenis === 'kredit' ? COLORS.putih : COLORS.tintaLembut}
                      strokeWidth={2.2}
                    />
                    <Text
                      style={[
                        styles.jenisText,
                        jenis === 'kredit' && styles.jenisTextActive,
                      ]}
                    >
                      Kredit
                    </Text>
                  </TouchableOpacity>
                </View>
              </View>

              <View style={styles.rowTwo}>
                <View style={[styles.fieldGroup, { width: 142 }]}>
                  <Text style={styles.label}>Tanggal *</Text>
                  <View
                    style={[
                      styles.dateBox,
                      !isLocked && focusedField === 'tanggal' && styles.inputFocused,
                      isLocked && styles.inputLocked,
                    ]}
                  >
                    <Calendar
                      size={15}
                      color={isLocked ? COLORS.tintaLembut : COLORS.hijau800}
                    />
                    <TextInput
                      style={[styles.dateInput, isLocked && { color: COLORS.tintaLembut }]}
                      editable={!isLocked}
                      value={tanggal}
                      onChangeText={setTanggal}
                      onFocus={() => setFocusedField('tanggal')}
                      onBlur={() => setFocusedField((prev) => (prev === 'tanggal' ? null : prev))}
                      placeholder="dd-mm-yyyy"
                      placeholderTextColor={COLORS.tintaLembut}
                    />
                  </View>
                </View>

                <View style={[styles.fieldGroup, { flex: 1 }]}>
                  <Text style={styles.label}>Nominal *</Text>
                  <View
                    style={[
                      styles.nominalBox,
                      !isLocked && focusedField === 'nominal' && styles.inputFocused,
                      isLocked && styles.inputLocked,
                    ]}
                  >
                    <Text style={[styles.nominalPrefix, isLocked && { color: COLORS.tintaLembut }]}>
                      Rp
                    </Text>
                    <TextInput
                      style={[styles.nominalInput, isLocked && { color: COLORS.tintaLembut }]}
                      editable={!isLocked}
                      value={nominal}
                      onChangeText={(val) => setNominal(formatNominalInput(val))}
                      onFocus={() => setFocusedField('nominal')}
                      onBlur={() => setFocusedField((prev) => (prev === 'nominal' ? null : prev))}
                      keyboardType="numeric"
                      placeholder="50.000"
                      placeholderTextColor={COLORS.tintaLembut}
                    />
                  </View>
                </View>
              </View>

              <View style={styles.fieldGroup}>
                <Text style={styles.label}>Pos Akun *</Text>
                <View
                  style={[
                    styles.comboBox,
                    !isLocked && focusedField === 'kategori' && styles.inputFocused,
                    isLocked && styles.inputLocked,
                  ]}
                >
                  <TextInput
                    style={[styles.comboInput, isLocked && { color: COLORS.tintaLembut }]}
                    editable={!isLocked}
                    value={kategori}
                    onChangeText={setKategori}
                    onFocus={() => setFocusedField('kategori')}
                    onBlur={() => setFocusedField((prev) => (prev === 'kategori' ? null : prev))}
                    placeholder="Ketik atau pilih pos..."
                    placeholderTextColor={COLORS.tintaLembut}
                  />
                  {!isLocked ? (
                    <TouchableOpacity
                      style={styles.comboArrow}
                      onPress={() => setShowKategoriDrop((v) => !v)}
                    >
                      {showKategoriDrop ? (
                        <ChevronUp size={18} color={COLORS.hijau800} />
                      ) : (
                        <ChevronDown size={18} color={COLORS.hijau800} />
                      )}
                    </TouchableOpacity>
                  ) : null}
                </View>

                {showKategoriDrop && !isLocked ? (
                  <View style={styles.dropdownBox}>
                    <ScrollView style={{ maxHeight: 190 }} nestedScrollEnabled>
                      {kategoriSuggestions.map((kat) => {
                        const selected = kategori === kat;
                        return (
                          <TouchableOpacity
                            key={kat}
                            style={[styles.dropdownItem, selected && styles.dropdownItemActive]}
                            onPress={() => {
                              setKategori(kat);
                              setShowKategoriDrop(false);
                            }}
                          >
                            <Text style={styles.dropdownItemText}>{kat}</Text>
                            {selected ? <Check size={16} color={COLORS.hijau800} /> : null}
                          </TouchableOpacity>
                        );
                      })}
                    </ScrollView>
                  </View>
                ) : null}
              </View>

              <View style={styles.fieldGroup}>
                <Text style={styles.label}>
                  {jenis === 'debit' ? 'Penyetor' : 'Penerima'}
                </Text>
                <TextInput
                  style={[
                    styles.input,
                    !isLocked && focusedField === 'pihak' && styles.inputFocused,
                    isLocked && styles.inputLocked,
                  ]}
                  editable={!isLocked}
                  value={namaPihak}
                  onChangeText={setNamaPihak}
                  onFocus={() => setFocusedField('pihak')}
                  onBlur={() => setFocusedField((prev) => (prev === 'pihak' ? null : prev))}
                  placeholder="Opsional"
                  placeholderTextColor={COLORS.tintaLembut}
                />
              </View>

              <View style={styles.fieldGroup}>
                <Text style={styles.label}>Keterangan</Text>
                <TextInput
                  style={[
                    styles.input,
                    styles.textArea,
                    !isLocked && focusedField === 'keterangan' && styles.inputFocused,
                    isLocked && styles.inputLocked,
                  ]}
                  editable={!isLocked}
                  value={keterangan}
                  onChangeText={setKeterangan}
                  onFocus={() => setFocusedField('keterangan')}
                  onBlur={() => setFocusedField((prev) => (prev === 'keterangan' ? null : prev))}
                  placeholder="Keterangan..."
                  placeholderTextColor={COLORS.tintaLembut}
                  multiline
                  textAlignVertical="top"
                />
              </View>

              <View style={styles.fieldGroup}>
                <View style={styles.kwitansiHeader}>
                  <Text style={styles.label}>Kwitansi</Text>
                  <Text style={styles.kwitansiHint}>Foto atau berkas PDF</Text>
                </View>

                {!isLocked ? (
                  <View style={styles.pickRow}>
                    <TouchableOpacity
                      style={styles.pickBtn}
                      onPress={() => void handlePickCamera()}
                    >
                      <Camera size={17} color={COLORS.hijau800} />
                      <Text style={styles.pickBtnText} numberOfLines={1}>
                        Kamera
                      </Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                      style={styles.pickBtn}
                      onPress={() => void handlePickFile()}
                    >
                      <FolderOpen size={17} color={COLORS.hijau800} />
                      <Text style={styles.pickBtnText} numberOfLines={1}>
                        Galeri / Berkas
                      </Text>
                    </TouchableOpacity>
                  </View>
                ) : null}

                {pickedFile ? (
                  <View style={styles.pickedChip}>
                    <Text style={styles.pickedChipText} numberOfLines={1}>
                      {pickedFile.name}
                    </Text>
                    {!isLocked ? (
                      <TouchableOpacity
                        style={styles.clearPickBtn}
                        onPress={() => setPickedFile(null)}
                      >
                        <X size={16} color={COLORS.bahaya} />
                      </TouchableOpacity>
                    ) : null}
                  </View>
                ) : null}

                {pickedFile && pickedIsImage ? (
                  <TouchableOpacity
                    style={styles.previewCard}
                    onPress={() => setZoomUrl(pickedFile.uri)}
                    activeOpacity={0.85}
                  >
                    <Image
                      source={{ uri: pickedFile.uri }}
                      style={styles.previewImg}
                      resizeMode="contain"
                    />
                    <View style={styles.previewFoot}>
                      <Text style={styles.previewFootText}>Pratinjau Kwitansi</Text>
                      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
                        <ZoomIn size={13} color={COLORS.hijau800} />
                        <Text style={styles.zoomText}>Perbesar</Text>
                      </View>
                    </View>
                  </TouchableOpacity>
                ) : null}

                {detail?.has_lampiran ? (
                  <View style={styles.previewWrap}>
                    {previews.length > 0 ? (
                      <View style={{ gap: 8 }}>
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
                                Halaman {idx + 1} dari {previews.length}
                              </Text>
                              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
                                <ZoomIn size={13} color={COLORS.hijau800} />
                                <Text style={styles.zoomText}>Perbesar</Text>
                              </View>
                            </View>
                          </TouchableOpacity>
                        ))}
                      </View>
                    ) : null}

                    <TouchableOpacity
                      style={styles.downloadBtn}
                      onPress={() => void handleDownloadLampiran()}
                    >
                      <Download size={15} color={COLORS.hijau800} />
                      <Text style={styles.downloadBtnText}>Unduh Kwitansi</Text>
                    </TouchableOpacity>
                  </View>
                ) : null}
              </View>
            </View>

            {!isLocked ? (
              <TouchableOpacity
                style={styles.saveBtn}
                onPress={() => void handleSave()}
                disabled={saving}
              >
                {saving ? (
                  <View style={styles.savingRow}>
                    <ActivityIndicator color={COLORS.putih} size="small" />
                    <Text style={styles.saveBtnText}>Menyimpan...</Text>
                  </View>
                ) : (
                  <>
                    <Save size={18} color={COLORS.putih} strokeWidth={2} />
                    <Text style={styles.saveBtnText}>Simpan</Text>
                  </>
                )}
              </TouchableOpacity>
            ) : null}
          </ScrollView>
        </KeyboardAvoidingView>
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
  appbarTitleWrap: { flex: 1, gap: 2 },
  appbarTitle: { color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  appbarSubtitle: { color: COLORS.hijau100, fontSize: 12, fontWeight: '600' },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  formContent: { padding: SPACING.md, gap: 14 },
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
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.xl,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderTopWidth: 3,
    borderTopColor: COLORS.hijau800,
    padding: SPACING.lg,
    gap: SPACING.md,
  },
  fieldGroup: { gap: 6 },
  rowTwo: { flexDirection: 'row', gap: 10 },
  label: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta },
  jenisRow: { flexDirection: 'row', gap: 10 },
  jenisBtn: {
    flex: 1,
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: '#f8faf8',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  jenisDebitActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  jenisKreditActive: { backgroundColor: COLORS.bahaya, borderColor: COLORS.bahaya },
  jenisText: { fontSize: 12.5, fontWeight: '800', color: COLORS.tintaLembut },
  jenisTextActive: { color: COLORS.putih },
  input: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: '#f8faf8',
    paddingHorizontal: 12,
    fontSize: 13,
    color: COLORS.tinta,
  },
  inputFocused: {
    backgroundColor: COLORS.putih,
    borderColor: COLORS.hijau700,
  },
  inputLocked: {
    backgroundColor: '#f1f5f2',
    color: COLORS.tintaLembut,
  },
  dateBox: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: '#f8faf8',
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 10,
    gap: 6,
  },
  dateInput: { flex: 1, fontSize: 13, color: COLORS.tinta, paddingVertical: 0 },
  nominalBox: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: '#f8faf8',
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 12,
    gap: 6,
  },
  nominalPrefix: { fontSize: 13, fontWeight: '700', color: COLORS.hijau800 },
  nominalInput: { flex: 1, fontSize: 13, fontWeight: '700', color: COLORS.tinta, paddingVertical: 0 },
  comboBox: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: '#f8faf8',
    flexDirection: 'row',
    alignItems: 'center',
    paddingLeft: 12,
    paddingRight: 6,
  },
  comboInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  comboArrow: { padding: 6 },
  dropdownBox: {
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
  textArea: { height: undefined, minHeight: 84, paddingTop: 12, paddingBottom: 12 },
  kwitansiHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  kwitansiHint: { fontSize: 11, fontWeight: '600', color: COLORS.tintaLembut },
  pickRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  pickBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    height: 46,
    paddingHorizontal: 12,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderStyle: 'dashed',
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.hijau50,
  },
  pickBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.hijau800 },
  pickedChip: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingLeft: 12,
    paddingRight: 6,
    height: 40,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: '#f8faf8',
    gap: 8,
  },
  pickedChipText: { flex: 1, fontSize: 12, fontWeight: '600', color: COLORS.tinta },
  clearPickBtn: {
    width: 32,
    height: 32,
    borderRadius: RADIUS.sm,
    alignItems: 'center',
    justifyContent: 'center',
  },
  previewWrap: { gap: 8, marginTop: 2 },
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
  },
  downloadBtnText: { fontSize: 12, fontWeight: '800', color: COLORS.hijau800 },
  saveBtn: {
    height: 50,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  savingRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  saveBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '800' },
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
