import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  Switch,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ArrowLeft, FileUp, Paperclip, Plus, Save, Trash2 } from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { KategoriSuratItem, SuratKeluarItem } from '../types/api';
import {
  pickDocumentFile,
  PickedDocument,
  pickMultipleDocuments,
} from '../utils/documentPicker';

function toApiDate(raw: string): string {
  const val = raw.trim();
  const dmy = val.match(/^(\d{2})-(\d{2})-(\d{4})$/);
  return dmy ? `${dmy[3]}-${dmy[2]}-${dmy[1]}` : val;
}

function todayDmy(): string {
  const d = new Date();
  return `${String(d.getDate()).padStart(2, '0')}-${String(
    d.getMonth() + 1
  ).padStart(2, '0')}-${d.getFullYear()}`;
}

export function SuratKeluarFormScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const existing: SuratKeluarItem | undefined = route.params?.surat;
  const isEdit = Boolean(existing);

  const [kategoris, setKategoris] = useState<KategoriSuratItem[]>([]);
  const [kategoriId, setKategoriId] = useState<number | null>(
    existing?.kategori_id ?? null
  );
  const [noSuratManual, setNoSuratManual] = useState(existing?.no_surat ?? '');
  const [tglSurat, setTglSurat] = useState(
    existing?.tgl_surat_formatted ?? todayDmy()
  );
  const [tempatSurat, setTempatSurat] = useState(existing?.tempat_surat ?? 'Putak');
  const [tujuan, setTujuan] = useState(existing?.tujuan ?? '');
  const [perihal, setPerihal] = useState(existing?.perihal ?? '');
  const [pickedFile, setPickedFile] = useState<PickedDocument | null>(null);

  const initialHasAttachment = Boolean(
    existing?.ada_lampiran ||
      (existing?.lampiran_berkas && existing.lampiran_berkas.length > 0) ||
      (existing?.lampiran_teks &&
        !['', '-', 'tidak ada'].includes(existing.lampiran_teks.trim().toLowerCase()))
  );
  const [adaLampiran, setAdaLampiran] = useState<boolean>(initialHasAttachment);
  const [lampiranTeks, setLampiranTeks] = useState(
    existing?.lampiran_teks && existing.lampiran_teks !== '-'
      ? existing.lampiran_teks
      : ''
  );
  const [lampiranFiles, setLampiranFiles] = useState<PickedDocument[]>([]);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    void (async () => {
      try {
        const res = await apiRequest<{
          kategori_list: KategoriSuratItem[];
          tempat_surat_default?: string;
        }>('/surat-keluar/options');
        setKategoris(res.kategori_list || []);
        if (!isEdit && res.kategori_list?.length && !kategoriId) {
          setKategoriId(res.kategori_list[0].id);
        }
        if (!isEdit && res.tempat_surat_default) {
          setTempatSurat(res.tempat_surat_default);
        }
      } catch {
        // Abaikan jika gagal memuat opsi
      }
    })();
  }, [isEdit]);

  const handlePickMainFile = async () => {
    const file = await pickDocumentFile();
    if (file) setPickedFile(file);
  };

  const handlePickLampiran = async () => {
    const picked = await pickMultipleDocuments();
    if (picked.length > 0) {
      setLampiranFiles((prev) => [...prev, ...picked]);
    }
  };

  const removeLampiranFile = (index: number) => {
    setLampiranFiles((prev) => prev.filter((_, idx) => idx !== index));
  };

  const handleSave = async () => {
    if (!tujuan.trim() || !perihal.trim()) {
      Alert.alert('Periksa Isian', 'Tujuan dan perihal surat wajib diisi.');
      return;
    }

    if (!isEdit && !pickedFile) {
      Alert.alert(
        'Dokumen Wajib Diupload',
        'Silakan pilih file dokumen surat (PDF, Word, atau Foto) untuk mendapatkan kode & QR verifikasi pada footer dokumen.'
      );
      return;
    }

    const existingLampiranCount = existing?.lampiran_berkas?.length ?? 0;
    if (adaLampiran && lampiranFiles.length === 0 && existingLampiranCount === 0) {
      Alert.alert(
        'Lampiran Wajib Diupload',
        'Karena lampiran diaktifkan, Anda wajib mengupload minimal 1 berkas lampiran.'
      );
      return;
    }

    const form = new FormData();
    if (isEdit) form.append('_method', 'PUT');
    if (kategoriId) form.append('kategori_id', String(kategoriId));
    if (!isEdit && noSuratManual.trim()) {
      form.append('no_surat_manual', noSuratManual.trim());
    }
    form.append('tgl_surat', toApiDate(tglSurat));
    form.append('tempat_surat', tempatSurat.trim() || 'Putak');
    form.append('tujuan', tujuan.trim());
    form.append('perihal', perihal.trim());
    form.append('ada_lampiran', adaLampiran ? '1' : '0');
    form.append(
      'lampiran_teks',
      adaLampiran
        ? lampiranTeks.trim() || `${Math.max(lampiranFiles.length, existingLampiranCount)} Berkas`
        : '-'
    );

    if (pickedFile) {
      form.append('file', {
        uri: pickedFile.uri,
        name: pickedFile.name,
        type: pickedFile.type,
      } as any);
    }

    if (adaLampiran) {
      lampiranFiles.forEach((doc) => {
        form.append('lampiran_berkas[]', {
          uri: doc.uri,
          name: doc.name,
          type: doc.type,
        } as any);
      });
    }

    setSaving(true);
    try {
      const res = await apiRequest<{ message: string; surat_keluar?: SuratKeluarItem }>(
        isEdit ? `/surat-keluar/${existing!.id}` : '/surat-keluar',
        { method: 'POST', body: form }
      );
      Alert.alert('Berhasil', res.message);
      navigation.goBack();
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Tidak dapat menyimpan surat keluar.'
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <KeyboardAvoidingView
      style={styles.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <TouchableOpacity
          style={styles.iconBtn}
          onPress={() => navigation.goBack()}
        >
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle}>
          {isEdit ? 'Ubah Surat Keluar' : 'Upload Surat Keluar'}
        </Text>
      </View>

      <ScrollView
        contentContainerStyle={styles.scrollBody}
        keyboardShouldPersistTaps="handled"
      >
        <View style={styles.card}>
          <Text style={styles.label}>
            Dokumen Surat Utama {isEdit ? '(Opsional untuk ganti file)' : '*'}
          </Text>
          <TouchableOpacity style={styles.uploadBtn} onPress={() => void handlePickMainFile()}>
            <FileUp size={18} color={COLORS.hijau800} strokeWidth={2} />
            <Text style={styles.uploadBtnText} numberOfLines={1}>
              {pickedFile
                ? pickedFile.name
                : isEdit
                  ? 'Pilih File Baru (PDF / Word / Foto)'
                  : 'Pilih File Surat (PDF / Word / Foto, maks 5 MB)'}
            </Text>
          </TouchableOpacity>

          <Text style={styles.label}>Jenis / Kategori Surat</Text>
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.chipsRow}
          >
            {kategoris.map((kat) => {
              const active = kategoriId === kat.id;
              return (
                <TouchableOpacity
                  key={kat.id}
                  style={[styles.chip, active && styles.chipActive]}
                  onPress={() => setKategoriId(kat.id)}
                >
                  <Text
                    style={[styles.chipText, active && styles.chipTextActive]}
                  >
                    {kat.kode} — {kat.nama}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </ScrollView>

          {!isEdit ? (
            <>
              <Text style={styles.label}>
                No. Surat (Kosongkan untuk Nomor Otomatis)
              </Text>
              <TextInput
                style={styles.input}
                value={noSuratManual}
                onChangeText={setNoSuratManual}
                placeholder="Otomatis: 001/SPm.01/AF-PA/XII/2026"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </>
          ) : null}

          <View style={styles.rowTwo}>
            <View style={{ flex: 1 }}>
              <Text style={styles.label}>Tanggal (dd-mm-yyyy)</Text>
              <TextInput
                style={styles.input}
                value={tglSurat}
                onChangeText={setTglSurat}
                placeholder="03-12-2026"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.label}>Tempat</Text>
              <TextInput
                style={styles.input}
                value={tempatSurat}
                onChangeText={setTempatSurat}
                placeholder="Putak"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
          </View>

          <Text style={styles.label}>Tujuan Surat *</Text>
          <TextInput
            style={styles.input}
            value={tujuan}
            onChangeText={setTujuan}
            placeholder="Contoh: Wali Santri Kelas XII / Kepala Kemenag"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>Perihal *</Text>
          <TextInput
            style={styles.input}
            value={perihal}
            onChangeText={setPerihal}
            placeholder="Contoh: Pemberitahuan Ujian Akhir Semester"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <View style={styles.switchRow}>
            <View style={{ flex: 1 }}>
              <Text style={styles.switchTitle}>Sertakan Lampiran?</Text>
              <Text style={styles.switchSub}>
                Jika diaktifkan, wajib mengupload minimal 1 berkas lampiran.
              </Text>
            </View>
            <Switch
              value={adaLampiran}
              onValueChange={setAdaLampiran}
              trackColor={{ false: '#cfd9d2', true: COLORS.hijau700 }}
              thumbColor={COLORS.putih}
            />
          </View>

          {adaLampiran ? (
            <View style={styles.lampiranBox}>
              <Text style={styles.label}>Keterangan Lampiran</Text>
              <TextInput
                style={styles.input}
                value={lampiranTeks}
                onChangeText={setLampiranTeks}
                placeholder="Contoh: 1 Berkas Jadwal / Daftar Nama"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>
                Upload File Lampiran * ({lampiranFiles.length} dipilih
                {existing?.lampiran_berkas?.length
                  ? `, ${existing.lampiran_berkas.length} tersimpan`
                  : ''}
                )
              </Text>
              <TouchableOpacity
                style={styles.addAttachmentBtn}
                onPress={() => void handlePickLampiran()}
              >
                <Plus size={16} color={COLORS.hijau800} strokeWidth={2.2} />
                <Text style={styles.addAttachmentText}>
                  Tambah Berkas Lampiran (PDF / Word / Foto)
                </Text>
              </TouchableOpacity>

              {lampiranFiles.map((doc, idx) => (
                <View key={`${doc.uri}-${idx}`} style={styles.fileChip}>
                  <Paperclip size={14} color={COLORS.hijau800} />
                  <Text style={styles.fileChipName} numberOfLines={1}>
                    {doc.name}
                  </Text>
                  <TouchableOpacity onPress={() => removeLampiranFile(idx)}>
                    <Trash2 size={15} color={COLORS.bahaya} />
                  </TouchableOpacity>
                </View>
              ))}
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
                  {isEdit ? 'Simpan Perubahan' : 'Upload & Buat Kode Verifikasi'}
                </Text>
              </>
            )}
          </TouchableOpacity>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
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
  appbarTitle: { fontSize: 16.5, fontWeight: '800', color: COLORS.putih },
  scrollBody: { padding: SPACING.md, gap: SPACING.md, paddingBottom: SPACING.xxl },
  infoBanner: {
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: '#cde3d5',
    borderRadius: RADIUS.md,
    padding: 12,
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
  },
  infoBannerText: {
    flex: 1,
    fontSize: 11.5,
    color: COLORS.hijau900,
    lineHeight: 18,
    fontWeight: '600',
  },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
  },
  label: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.tinta,
    marginBottom: 6,
    marginTop: 12,
  },
  input: {
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    paddingHorizontal: 14,
    height: 46,
    fontSize: 13.5,
    color: COLORS.tinta,
    backgroundColor: COLORS.putih,
  },
  rowTwo: { flexDirection: 'row', gap: 10 },
  chipsRow: { gap: 8, paddingVertical: 4 },
  chip: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: RADIUS.full,
    borderWidth: 1.5,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  uploadBtn: {
    height: 50,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderStyle: 'dashed',
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.hijau50,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingHorizontal: 12,
  },
  uploadBtnText: { fontSize: 12.5, fontWeight: '700', color: COLORS.hijau800, flexShrink: 1 },
  switchRow: {
    marginTop: 16,
    paddingTop: 14,
    borderTopWidth: 1,
    borderTopColor: '#ebf1ec',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  switchTitle: { fontSize: 13, fontWeight: '800', color: COLORS.tinta },
  switchSub: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
  lampiranBox: {
    marginTop: 10,
    padding: 12,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  addAttachmentBtn: {
    height: 44,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderStyle: 'dashed',
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.putih,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingHorizontal: 10,
  },
  addAttachmentText: { fontSize: 12, fontWeight: '700', color: COLORS.hijau800 },
  fileChip: {
    marginTop: 8,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  fileChipName: { flex: 1, fontSize: 11.5, fontWeight: '600', color: COLORS.tinta },
  saveBtn: {
    marginTop: 22,
    height: 50,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  saveBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '700' },
});
