import React, { useState } from 'react';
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
import { DisposisiStatus, SuratMasukItem } from '../types/api';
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
  const dd = String(d.getDate()).padStart(2, '0');
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  return `${dd}-${mm}-${d.getFullYear()}`;
}

export function SuratMasukFormScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const existing: SuratMasukItem | undefined = route.params?.surat;
  const isEdit = Boolean(existing);

  const [noSurat, setNoSurat] = useState(existing?.no_surat ?? '');
  const [tglSurat, setTglSurat] = useState(existing?.tgl_surat_formatted ?? todayDmy());
  const [tglDiterima, setTglDiterima] = useState(existing?.tgl_diterima_formatted ?? todayDmy());
  const [pengirim, setPengirim] = useState(existing?.pengirim ?? '');
  const [perihal, setPerihal] = useState(existing?.perihal ?? '');
  const [jenisSurat, setJenisSurat] = useState(existing?.kategori?.nama ?? '');
  const [disposisi, setDisposisi] = useState(existing?.disposisi ?? '');
  const [statusDisposisi, setStatusDisposisi] = useState<DisposisiStatus>(
    existing?.status_disposisi ?? 'baru'
  );
  const [pickedFile, setPickedFile] = useState<PickedDocument | null>(null);

  const initialHasAttachment = Boolean(
    existing?.ada_lampiran ||
      (existing?.lampiran_berkas && existing.lampiran_berkas.length > 0) ||
      (existing?.lampiran_teks &&
        !['', '-', 'tidak ada'].includes(existing.lampiran_teks.trim().toLowerCase()))
  );
  const [adaLampiran, setAdaLampiran] = useState<boolean>(initialHasAttachment);
  const [lampiranTeks, setLampiranTeks] = useState(
    existing?.lampiran_teks && existing.lampiran_teks !== '-' ? existing.lampiran_teks : ''
  );
  const [lampiranFiles, setLampiranFiles] = useState<PickedDocument[]>([]);
  const [saving, setSaving] = useState(false);

  const handlePickFile = async () => {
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
    if (!noSurat.trim() || !pengirim.trim() || !perihal.trim()) {
      Alert.alert('Periksa Isian', 'Nomor surat, pengirim, dan perihal wajib diisi.');
      return;
    }

    const existingLampiranCount = existing?.lampiran_berkas?.length ?? 0;
    if (
      adaLampiran &&
      lampiranFiles.length === 0 &&
      existingLampiranCount === 0 &&
      !existing?.file_lampiran_url
    ) {
      Alert.alert(
        'Lampiran Wajib Diupload',
        'Karena lampiran diaktifkan, Anda wajib mengupload minimal 1 berkas lampiran.'
      );
      return;
    }

    const form = new FormData();
    if (isEdit) form.append('_method', 'PUT');
    form.append('no_surat', noSurat.trim());
    form.append('tgl_surat', toApiDate(tglSurat));
    form.append('tgl_diterima', toApiDate(tglDiterima));
    form.append('pengirim', pengirim.trim());
    form.append('perihal', perihal.trim());
    if (jenisSurat.trim()) form.append('jenis_surat', jenisSurat.trim());
    form.append('disposisi', disposisi.trim());
    form.append('status_disposisi', statusDisposisi);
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
      const res = await apiRequest<{ message: string }>(
        isEdit ? `/surat-masuk/${existing!.id}` : '/surat-masuk',
        { method: 'POST', body: form }
      );
      Alert.alert('Berhasil', res.message);
      navigation.goBack();
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Tidak dapat menyimpan surat masuk.'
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
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle}>
          {isEdit ? 'Ubah Surat Masuk' : 'Upload Surat Masuk'}
        </Text>
      </View>

      <ScrollView contentContainerStyle={styles.scrollBody} keyboardShouldPersistTaps="handled">
        <View style={styles.card}>
          <Text style={styles.label}>Berkas Surat Utama (PDF / Gambar / Word, maks 5 MB)</Text>
          <TouchableOpacity style={styles.uploadBtn} onPress={() => void handlePickFile()}>
            <FileUp size={18} color={COLORS.hijau800} strokeWidth={2} />
            <Text style={styles.uploadBtnText} numberOfLines={1}>
              {pickedFile
                ? pickedFile.name
                : isEdit
                  ? 'Pilih Berkas Baru (Opsional)'
                  : 'Pilih Berkas dari HP'}
            </Text>
          </TouchableOpacity>

          <Text style={styles.label}>Nomor Surat Asal *</Text>
          <TextInput
            style={styles.input}
            value={noSurat}
            onChangeText={setNoSurat}
            placeholder="Contoh: 012/UND/2026"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>Pengirim / Instansi *</Text>
          <TextInput
            style={styles.input}
            value={pengirim}
            onChangeText={setPengirim}
            placeholder="Nama lembaga / pengirim"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>Perihal *</Text>
          <TextInput
            style={styles.input}
            value={perihal}
            onChangeText={setPerihal}
            placeholder="Ringkasan isi surat"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <View style={styles.rowTwo}>
            <View style={{ flex: 1 }}>
              <Text style={styles.label}>Tgl. Surat (dd-mm-yyyy)</Text>
              <TextInput
                style={styles.input}
                value={tglSurat}
                onChangeText={setTglSurat}
                placeholder="03-12-2026"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.label}>Tgl. Diterima</Text>
              <TextInput
                style={styles.input}
                value={tglDiterima}
                onChangeText={setTglDiterima}
                placeholder="03-12-2026"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
          </View>

          <Text style={styles.label}>Kategori / Jenis Surat</Text>
          <TextInput
            style={styles.input}
            value={jenisSurat}
            onChangeText={setJenisSurat}
            placeholder="Contoh: Surat Undangan"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>Status Disposisi</Text>
          <View style={styles.statusRow}>
            {(['baru', 'diproses', 'selesai'] as DisposisiStatus[]).map((st) => {
              const active = statusDisposisi === st;
              return (
                <TouchableOpacity
                  key={st}
                  style={[styles.chip, active && styles.chipActive]}
                  onPress={() => setStatusDisposisi(st)}
                >
                  <Text style={[styles.chipText, active && styles.chipTextActive]}>
                    {st.toUpperCase()}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </View>

          <Text style={styles.label}>Catatan Disposisi</Text>
          <TextInput
            style={[styles.input, styles.textArea]}
            value={disposisi}
            onChangeText={setDisposisi}
            placeholder="Opsional"
            placeholderTextColor={COLORS.tintaLembut}
            multiline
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
                placeholder="Contoh: 1 Berkas Lampiran"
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
                  {isEdit ? 'Simpan Perubahan' : 'Simpan & Buat Kode Verifikasi'}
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
  textArea: { height: 84, paddingTop: 12, textAlignVertical: 'top' },
  rowTwo: { flexDirection: 'row', gap: 10 },
  statusRow: { flexDirection: 'row', gap: 8 },
  chip: {
    flex: 1,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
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
    marginTop: 20,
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
