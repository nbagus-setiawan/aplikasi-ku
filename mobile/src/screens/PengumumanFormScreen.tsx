import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Image,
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
import { ArrowLeft, Image as ImageIcon, Save, Trash2 } from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { PengumumanItem } from '../types/api';
import { PickedPhoto, promptPickPhoto } from '../utils/photoPicker';

const KATEGORI_LIST = ['Umum', 'Akademik', 'Kesiswaan', 'Kegiatan', 'Wali Santri'];

function todayIndo(): string {
  const d = new Date();
  return `${String(d.getDate()).padStart(2, '0')}-${String(d.getMonth() + 1).padStart(2, '0')}-${d.getFullYear()}`;
}

function toDbDate(val: string): string | null {
  const t = val.trim();
  if (!t) return null;
  const indo = t.match(/^(\d{2})-(\d{2})-(\d{4})$/);
  if (indo) return `${indo[3]}-${indo[2]}-${indo[1]}`;
  if (/^\d{4}-\d{2}-\d{2}$/.test(t)) return t;
  return null;
}

export function PengumumanFormScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const editId: number | undefined = route.params?.id;
  const isEdit = Boolean(editId);

  const [judul, setJudul] = useState('');
  const [kategori, setKategori] = useState('Umum');
  const [isi, setIsi] = useState('');
  const [tglTayang, setTglTayang] = useState(todayIndo);
  const [tglKedaluwarsa, setTglKedaluwarsa] = useState('');
  const [status, setStatus] = useState<'draft' | 'terbit'>('terbit');
  const [isPinned, setIsPinned] = useState(false);

  const [existingImageUrl, setExistingImageUrl] = useState<string | null>(null);
  const [pickedPhoto, setPickedPhoto] = useState<PickedPhoto | null>(null);
  const [hapusGambar, setHapusGambar] = useState(false);

  const [loading, setLoading] = useState(isEdit);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (!editId) return;
    void (async () => {
      try {
        const res = await apiRequest<{ pengumuman: PengumumanItem }>(
          `/pengumuman/${editId}`
        );
        const p = res.pengumuman;
        setJudul(p.judul);
        setKategori(p.kategori);
        setIsi(p.isi);
        setTglTayang(p.tgl_tayang_formatted || todayIndo());
        setTglKedaluwarsa(p.tgl_kedaluwarsa_formatted || '');
        setStatus(p.status);
        setIsPinned(p.is_pinned);
        setExistingImageUrl(p.gambar_url);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat pengumuman.');
        navigation.goBack();
      } finally {
        setLoading(false);
      }
    })();
  }, [editId, navigation]);

  const handleDelete = () => {
    if (!editId) return;
    Alert.alert('Hapus Pengumuman', `Yakin ingin menghapus "${judul}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ message: string }>(
                `/pengumuman/${editId}`,
                { method: 'DELETE' }
              );
              Alert.alert('Berhasil', res.message);
              navigation.goBack();
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Gagal menghapus pengumuman.'
              );
            }
          })();
        },
      },
    ]);
  };

  const handleSave = async () => {
    const dbTayang = toDbDate(tglTayang);
    const dbKedaluwarsa = tglKedaluwarsa.trim() ? toDbDate(tglKedaluwarsa) : null;

    if (!judul.trim() || !kategori.trim() || !isi.trim()) {
      Alert.alert('Data Belum Lengkap', 'Judul, kategori, dan isi wajib diisi.');
      return;
    }
    if (!dbTayang || (tglKedaluwarsa.trim() && !dbKedaluwarsa)) {
      Alert.alert('Format Tanggal Salah', 'Gunakan format dd-mm-yyyy.');
      return;
    }

    setSaving(true);
    try {
      const form = new FormData();
      if (isEdit) form.append('_method', 'PUT');
      form.append('judul', judul.trim());
      form.append('kategori', kategori.trim());
      form.append('isi', isi.trim());
      form.append('tgl_tayang', dbTayang);
      if (dbKedaluwarsa) form.append('tgl_kedaluwarsa', dbKedaluwarsa);
      form.append('status', status);
      form.append('is_pinned', isPinned ? '1' : '0');
      if (hapusGambar) form.append('hapus_gambar', '1');
      if (pickedPhoto) {
        form.append('gambar', {
          uri: pickedPhoto.uri,
          name: pickedPhoto.name,
          type: pickedPhoto.type,
        } as any);
      }

      const res = await apiRequest<{ message: string }>(
        isEdit ? `/pengumuman/${editId}` : '/pengumuman',
        { method: 'POST', body: form }
      );
      Alert.alert('Berhasil', res.message);
      navigation.goBack();
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Gagal menyimpan pengumuman.'
      );
    } finally {
      setSaving(false);
    }
  };

  const previewUri = pickedPhoto?.uri || (!hapusGambar ? existingImageUrl : null);

  return (
    <View style={styles.container}>
      <View style={styles.appbar}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <Text style={styles.appbarTitle}>
          {isEdit ? 'Ubah Pengumuman' : 'Buat Pengumuman Baru'}
        </Text>
        {isEdit ? (
          <TouchableOpacity style={styles.iconBtn} onPress={handleDelete}>
            <Trash2 size={18} color="#ffd0d0" strokeWidth={2} />
          </TouchableOpacity>
        ) : null}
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
          <ScrollView contentContainerStyle={styles.formContent}>
            <View style={styles.card}>
              <Text style={styles.label}>Judul Pengumuman *</Text>
              <TextInput
                style={styles.input}
                value={judul}
                onChangeText={setJudul}
                placeholder="Judul warta atau maklumat resmi..."
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Kategori *</Text>
              <TextInput
                style={styles.input}
                value={kategori}
                onChangeText={setKategori}
                placeholder="Umum, Akademik, Kesiswaan..."
                placeholderTextColor={COLORS.tintaLembut}
              />
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.chipsRow}
              >
                {KATEGORI_LIST.map((kat) => {
                  const active = kategori === kat;
                  return (
                    <TouchableOpacity
                      key={kat}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setKategori(kat)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {kat}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </ScrollView>

              <Text style={styles.label}>Tanggal Tayang (dd-mm-yyyy) *</Text>
              <TextInput
                style={styles.input}
                value={tglTayang}
                onChangeText={setTglTayang}
                placeholder="03-12-2026"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Tanggal Kedaluwarsa (opsional)</Text>
              <TextInput
                style={styles.input}
                value={tglKedaluwarsa}
                onChangeText={setTglKedaluwarsa}
                placeholder="Kosongkan jika tampil seterusnya"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Status Publikasi</Text>
              <View style={styles.chipsRow}>
                {(
                  [
                    { key: 'terbit', label: 'Terbitkan' },
                    { key: 'draft', label: 'Simpan Draf' },
                  ] as const
                ).map((st) => {
                  const active = status === st.key;
                  return (
                    <TouchableOpacity
                      key={st.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setStatus(st.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {st.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>

              <View style={styles.switchRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.label}>Sematkan di Atas (Pin)</Text>
                  <Text style={styles.helperText}>
                    Pengumuman penting akan diprioritaskan paling atas.
                  </Text>
                </View>
                <Switch
                  value={isPinned}
                  onValueChange={setIsPinned}
                  trackColor={{ false: COLORS.garis, true: COLORS.hijau700 }}
                  thumbColor={COLORS.putih}
                />
              </View>

              <Text style={styles.label}>Isi Pengumuman *</Text>
              <TextInput
                style={[styles.input, styles.textArea]}
                value={isi}
                onChangeText={setIsi}
                placeholder="Tulis pengumuman lengkap di sini..."
                placeholderTextColor={COLORS.tintaLembut}
                multiline
                textAlignVertical="top"
              />

              <Text style={styles.label}>Foto / Poster Pendukung (maks. 5 MB)</Text>
              {previewUri ? (
                <View style={styles.previewWrap}>
                  <Image source={{ uri: previewUri }} style={styles.previewImg} />
                  <TouchableOpacity
                    style={styles.removeImgBtn}
                    onPress={() => {
                      setPickedPhoto(null);
                      setHapusGambar(true);
                    }}
                  >
                    <Text style={styles.removeImgText}>Hapus Gambar</Text>
                  </TouchableOpacity>
                </View>
              ) : null}

              <TouchableOpacity
                style={styles.pickBtn}
                onPress={() =>
                  promptPickPhoto((p) => {
                    setPickedPhoto(p);
                    setHapusGambar(false);
                  })
                }
              >
                <ImageIcon size={18} color={COLORS.hijau800} />
                <Text style={styles.pickBtnText}>
                  {previewUri ? 'Ganti Gambar' : 'Pilih Gambar dari Kamera / Galeri'}
                </Text>
              </TouchableOpacity>
            </View>

            <TouchableOpacity
              style={styles.saveBtn}
              onPress={() => void handleSave()}
              disabled={saving}
            >
              {saving ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Save size={18} color={COLORS.putih} />
                  <Text style={styles.saveBtnText}>
                    {isEdit ? 'Simpan Perubahan' : 'Simpan Pengumuman'}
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
  appbarTitle: { flex: 1, color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  formContent: { padding: SPACING.md, gap: 14, paddingBottom: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 10,
  },
  label: { fontSize: 12, fontWeight: '700', color: COLORS.tinta, marginTop: 2 },
  helperText: { fontSize: 11, color: COLORS.tintaLembut },
  input: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    fontSize: 13,
    color: COLORS.tinta,
  },
  textArea: { height: 140, paddingTop: 10 },
  chipsRow: { flexDirection: 'row', gap: 8, paddingVertical: 4 },
  chip: {
    paddingHorizontal: 13,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  switchRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 4,
  },
  previewWrap: { gap: 8 },
  previewImg: {
    width: '100%',
    height: 170,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
  },
  removeImgBtn: {
    alignSelf: 'flex-start',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.bahaya100,
  },
  removeImgText: { fontSize: 11.5, fontWeight: '800', color: COLORS.bahaya },
  pickBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    height: 46,
    paddingHorizontal: 14,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderStyle: 'dashed',
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.hijau50,
  },
  pickBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.hijau800 },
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
