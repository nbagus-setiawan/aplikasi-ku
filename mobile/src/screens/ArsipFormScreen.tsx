import React, { useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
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
import {
  ArrowLeft,
  Check,
  ChevronDown,
  ChevronUp,
  Paperclip,
  Save,
} from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { useAuth } from '../context/AuthContext';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { ArsipItem } from '../types/api';
import { pickDocumentFile, PickedDocument } from '../utils/documentPicker';
import { promptPickPhoto } from '../utils/photoPicker';

const KATEGORI_SUGGESTIONS = [
  'Dokumentasi Kegiatan',
  'Sie. Ubudiyah',
  'Sie. Pendidikan',
  'Sie. Khitobiah',
  'Sie. Berjanzi & Manaqib',
  'Sie. Jamaah',
  'Sie. Keamanan',
  'Sie. Kebersihan',
  'Sie. Olahraga',
  'Sie. Rois Khos',
  'Sie. Sarpras',
  'Sie. Kesehatan',
  'SK & Keputusan',
  'Laporan Kegiatan',
  'Notulen Rapat',
  'Dokumen Santri',
  'Proposal',
  'Lainnya',
];

interface ArsipOptionsResponse {
  surat_masuk_list: { id: number; no_agenda: string; no_surat: string; perihal: string }[];
  surat_keluar_list: { id: number; no_surat: string; perihal: string }[];
}

export function ArsipFormScreen() {
  const { user } = useAuth();
  const isPhotoOnly =
    user?.role === 'ketua_1' ||
    user?.role === 'ketua_2' ||
    user?.role === 'ketua_3';
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const editId: number | undefined = route.params?.id;
  const isEdit = Boolean(editId);

  const currentYear = new Date().getFullYear();

  const [judul, setJudul] = useState('');
  const [kategori, setKategori] = useState(isPhotoOnly && !editId ? 'Dokumentasi Kegiatan' : '');
  const [tahun, setTahun] = useState<number>(currentYear);
  const [keterangan, setKeterangan] = useState('');
  const [suratMasukId, setSuratMasukId] = useState<number | null>(null);
  const [suratKeluarId, setSuratKeluarId] = useState<number | null>(null);
  const [existingFile, setExistingFile] = useState<string | null>(null);
  const [pickedFile, setPickedFile] = useState<PickedDocument | null>(null);

  const [smOptions, setSmOptions] = useState<ArsipOptionsResponse['surat_masuk_list']>([]);
  const [skOptions, setSkOptions] = useState<ArsipOptionsResponse['surat_keluar_list']>([]);
  const [openDrop, setOpenDrop] = useState<'kategori' | 'tahun' | 'sm' | 'sk' | null>(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  const yearOptions = useMemo(() => {
    const arr: number[] = [];
    for (let y = currentYear + 1; y >= currentYear - 5; y--) {
      arr.push(y);
    }
    if (!arr.includes(tahun)) arr.push(tahun);
    return arr.sort((a, b) => b - a);
  }, [currentYear, tahun]);

  useEffect(() => {
    void (async () => {
      try {
        if (!isPhotoOnly) {
          const optRes = await apiRequest<ArsipOptionsResponse>('/arsip/options');
          setSmOptions(optRes.surat_masuk_list);
          setSkOptions(optRes.surat_keluar_list);
        }

        if (editId) {
          const detailRes = await apiRequest<{ arsip: ArsipItem }>(`/arsip/${editId}`);
          const a = detailRes.arsip;
          setJudul(a.judul);
          setKategori(a.kategori);
          setTahun(a.tahun || currentYear);
          setKeterangan(a.keterangan ?? '');
          setSuratMasukId(a.surat_masuk_id);
          setSuratKeluarId(a.surat_keluar_id);
          setExistingFile(a.file.split('/').pop() || a.file);
        }
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat form arsip.');
        navigation.goBack();
      } finally {
        setLoading(false);
      }
    })();
  }, [currentYear, editId, isPhotoOnly, navigation]);

  const handlePickFile = async () => {
    if (isPhotoOnly) {
      promptPickPhoto((photo) => {
        setPickedFile({
          uri: photo.uri,
          name: photo.name,
          type: photo.type,
          size: 0,
        });
      });
      return;
    }

    try {
      const picked = await pickDocumentFile();
      if (picked) setPickedFile(picked);
    } catch (err: any) {
      Alert.alert('Berkas Ditolak', err?.message || 'Gagal memilih berkas.');
    }
  };

  const handleSave = async () => {
    if (!judul.trim() || !kategori.trim()) {
      Alert.alert('Data Belum Lengkap', 'Judul dan kategori wajib diisi.');
      return;
    }
    if (!isEdit && !pickedFile) {
      Alert.alert('Berkas Wajib', 'Pilih berkas dokumen yang akan diarsipkan.');
      return;
    }

    setSaving(true);
    try {
      const form = new FormData();
      if (isEdit) form.append('_method', 'PUT');
      form.append('judul', judul.trim());
      form.append('kategori', kategori.trim());
      form.append('tahun', String(tahun));
      if (keterangan.trim()) form.append('keterangan', keterangan.trim());
      if (suratMasukId) form.append('surat_masuk_id', String(suratMasukId));
      if (suratKeluarId) form.append('surat_keluar_id', String(suratKeluarId));
      if (pickedFile) {
        form.append('file', {
          uri: pickedFile.uri,
          name: pickedFile.name,
          type: pickedFile.type,
        } as any);
      }

      const res = await apiRequest<{ message: string }>(
        isEdit ? `/arsip/${editId}` : '/arsip',
        {
          method: 'POST',
          body: form,
        }
      );
      Alert.alert('Berhasil', res.message);
      navigation.goBack();
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Gagal menyimpan arsip dokumen.'
      );
    } finally {
      setSaving(false);
    }
  };

  const selectedSm = smOptions.find((s) => s.id === suratMasukId);
  const selectedSk = skOptions.find((s) => s.id === suratKeluarId);

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle}>
          {isEdit ? 'Ubah Arsip Dokumen' : 'Unggah Arsip Baru'}
        </Text>
      </View>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <KeyboardAvoidingView
          style={{ flex: 1 }}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <ScrollView contentContainerStyle={styles.formContent} keyboardShouldPersistTaps="handled">
            <View style={styles.card}>
              <Text style={styles.label}>Judul Dokumen *</Text>
              <TextInput
                style={styles.input}
                value={judul}
                onChangeText={setJudul}
                placeholder="Contoh: SK Kepanitiaan Haflah 2026"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <View style={styles.rowTwo}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Kategori *</Text>
                  <View style={styles.comboBox}>
                    <TextInput
                      style={styles.comboInput}
                      value={kategori}
                      onChangeText={setKategori}
                      placeholder="Ketik atau pilih..."
                      placeholderTextColor={COLORS.tintaLembut}
                    />
                    <TouchableOpacity
                      style={styles.comboArrow}
                      onPress={() => setOpenDrop((p) => (p === 'kategori' ? null : 'kategori'))}
                    >
                      {openDrop === 'kategori' ? (
                        <ChevronUp size={18} color={COLORS.hijau800} />
                      ) : (
                        <ChevronDown size={18} color={COLORS.hijau800} />
                      )}
                    </TouchableOpacity>
                  </View>
                </View>

                <View style={{ width: 112 }}>
                  <Text style={styles.label}>Tahun *</Text>
                  <TouchableOpacity
                    style={styles.dropdownTrigger}
                    onPress={() => setOpenDrop((p) => (p === 'tahun' ? null : 'tahun'))}
                  >
                    <Text style={styles.dropdownText}>{tahun}</Text>
                    {openDrop === 'tahun' ? (
                      <ChevronUp size={18} color={COLORS.hijau800} />
                    ) : (
                      <ChevronDown size={18} color={COLORS.hijau800} />
                    )}
                  </TouchableOpacity>
                </View>
              </View>

              {openDrop === 'kategori' ? (
                <View style={styles.dropdownBox}>
                  {KATEGORI_SUGGESTIONS.map((kat) => {
                    const selected = kategori === kat;
                    return (
                      <TouchableOpacity
                        key={kat}
                        style={[styles.dropdownItem, selected && styles.dropdownItemActive]}
                        onPress={() => {
                          setKategori(kat);
                          setOpenDrop(null);
                        }}
                      >
                        <Text style={styles.dropdownItemText}>{kat}</Text>
                        {selected ? <Check size={16} color={COLORS.hijau800} /> : null}
                      </TouchableOpacity>
                    );
                  })}
                </View>
              ) : null}

              {openDrop === 'tahun' ? (
                <View style={styles.dropdownBox}>
                  <ScrollView style={{ maxHeight: 190 }} nestedScrollEnabled>
                    {yearOptions.map((yr) => {
                      const selected = tahun === yr;
                      return (
                        <TouchableOpacity
                          key={yr}
                          style={[styles.dropdownItem, selected && styles.dropdownItemActive]}
                          onPress={() => {
                            setTahun(yr);
                            setOpenDrop(null);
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

              <Text style={styles.label}>Keterangan</Text>
              <TextInput
                style={[styles.input, styles.textArea]}
                value={keterangan}
                onChangeText={setKeterangan}
                placeholder="Ringkasan isi atau lokasi penyimpanan..."
                placeholderTextColor={COLORS.tintaLembut}
                multiline
                textAlignVertical="top"
              />

              <Text style={styles.label}>
                {isPhotoOnly ? 'Foto Dokumentasi' : 'Berkas Utama'}{' '}
                {isEdit ? '(opsional)' : '*'} (maks 5 MB)
              </Text>
              <TouchableOpacity style={styles.pickBtn} onPress={() => void handlePickFile()}>
                <Paperclip size={18} color={COLORS.hijau800} />
                <Text style={styles.pickBtnText} numberOfLines={1}>
                  {pickedFile
                    ? pickedFile.name
                    : existingFile
                      ? `${existingFile} (ketuk untuk ganti)`
                      : isPhotoOnly
                        ? 'Pilih Foto dari Galeri / Kamera'
                        : 'Pilih File PDF, Gambar, atau Word'}
                </Text>
              </TouchableOpacity>
            </View>

            {!isPhotoOnly ? (
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>Tautkan Surat (Opsional)</Text>

              <Text style={styles.label}>Surat Masuk</Text>
              <TouchableOpacity
                style={styles.dropdownTrigger}
                onPress={() => setOpenDrop((p) => (p === 'sm' ? null : 'sm'))}
              >
                <Text style={styles.dropdownText} numberOfLines={1}>
                  {selectedSm
                    ? `${selectedSm.no_agenda} • ${selectedSm.perihal}`
                    : 'Tidak Ditautkan'}
                </Text>
                {openDrop === 'sm' ? (
                  <ChevronUp size={18} color={COLORS.hijau800} />
                ) : (
                  <ChevronDown size={18} color={COLORS.hijau800} />
                )}
              </TouchableOpacity>

              {openDrop === 'sm' ? (
                <View style={styles.dropdownBox}>
                  <ScrollView style={{ maxHeight: 190 }} nestedScrollEnabled>
                    <TouchableOpacity
                      style={[styles.dropdownItem, suratMasukId === null && styles.dropdownItemActive]}
                      onPress={() => {
                        setSuratMasukId(null);
                        setOpenDrop(null);
                      }}
                    >
                      <Text style={styles.dropdownItemText}>Tidak Ditautkan</Text>
                      {suratMasukId === null ? <Check size={16} color={COLORS.hijau800} /> : null}
                    </TouchableOpacity>
                    {smOptions.map((sm) => (
                      <TouchableOpacity
                        key={sm.id}
                        style={[styles.dropdownItem, suratMasukId === sm.id && styles.dropdownItemActive]}
                        onPress={() => {
                          setSuratMasukId(sm.id);
                          setOpenDrop(null);
                        }}
                      >
                        <Text style={styles.dropdownItemText} numberOfLines={1}>
                          {sm.no_agenda} • {sm.perihal}
                        </Text>
                        {suratMasukId === sm.id ? <Check size={16} color={COLORS.hijau800} /> : null}
                      </TouchableOpacity>
                    ))}
                  </ScrollView>
                </View>
              ) : null}

              <Text style={styles.label}>Surat Keluar</Text>
              <TouchableOpacity
                style={styles.dropdownTrigger}
                onPress={() => setOpenDrop((p) => (p === 'sk' ? null : 'sk'))}
              >
                <Text style={styles.dropdownText} numberOfLines={1}>
                  {selectedSk
                    ? `${selectedSk.no_surat} • ${selectedSk.perihal}`
                    : 'Tidak Ditautkan'}
                </Text>
                {openDrop === 'sk' ? (
                  <ChevronUp size={18} color={COLORS.hijau800} />
                ) : (
                  <ChevronDown size={18} color={COLORS.hijau800} />
                )}
              </TouchableOpacity>

              {openDrop === 'sk' ? (
                <View style={styles.dropdownBox}>
                  <ScrollView style={{ maxHeight: 190 }} nestedScrollEnabled>
                    <TouchableOpacity
                      style={[styles.dropdownItem, suratKeluarId === null && styles.dropdownItemActive]}
                      onPress={() => {
                        setSuratKeluarId(null);
                        setOpenDrop(null);
                      }}
                    >
                      <Text style={styles.dropdownItemText}>Tidak Ditautkan</Text>
                      {suratKeluarId === null ? <Check size={16} color={COLORS.hijau800} /> : null}
                    </TouchableOpacity>
                    {skOptions.map((sk) => (
                      <TouchableOpacity
                        key={sk.id}
                        style={[styles.dropdownItem, suratKeluarId === sk.id && styles.dropdownItemActive]}
                        onPress={() => {
                          setSuratKeluarId(sk.id);
                          setOpenDrop(null);
                        }}
                      >
                        <Text style={styles.dropdownItemText} numberOfLines={1}>
                          {sk.no_surat} • {sk.perihal}
                        </Text>
                        {suratKeluarId === sk.id ? <Check size={16} color={COLORS.hijau800} /> : null}
                      </TouchableOpacity>
                    ))}
                  </ScrollView>
                </View>
              ) : null}
            </View>
            ) : null}

            <TouchableOpacity
              style={styles.saveBtn}
              onPress={() => void handleSave()}
              disabled={saving}
            >
              {saving ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Save size={18} color={COLORS.putih} strokeWidth={2} />
                  <Text style={styles.saveBtnText}>
                    {isEdit ? 'Simpan Perubahan' : 'Simpan Arsip'}
                  </Text>
                </>
              )}
            </TouchableOpacity>
          </ScrollView>
        </KeyboardAvoidingView>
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
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  formContent: { padding: SPACING.md, gap: 14, paddingBottom: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 8,
  },
  sectionTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  label: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta, marginTop: 4 },
  rowTwo: { flexDirection: 'row', gap: 10 },
  input: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    fontSize: 13,
    color: COLORS.tinta,
  },
  comboBox: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    flexDirection: 'row',
    alignItems: 'center',
    paddingLeft: 12,
    paddingRight: 6,
  },
  comboInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  comboArrow: { padding: 6 },
  dropdownTrigger: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 6,
  },
  dropdownText: { flex: 1, fontSize: 12.5, fontWeight: '700', color: COLORS.tinta },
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
    gap: 8,
  },
  dropdownItemActive: { backgroundColor: COLORS.hijau50 },
  dropdownItemText: { flex: 1, fontSize: 12.5, fontWeight: '600', color: COLORS.tinta },
  textArea: { height: 84, paddingTop: 10 },
  pickBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    height: 48,
    paddingHorizontal: 14,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderStyle: 'dashed',
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.hijau50,
  },
  pickBtnText: { flex: 1, fontSize: 12.5, fontWeight: '700', color: COLORS.hijau800 },
  saveBtn: {
    height: 50,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  saveBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '800' },
});
