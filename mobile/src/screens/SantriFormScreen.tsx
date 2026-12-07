import React, { useState } from 'react';
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import { useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Camera,
  GraduationCap,
  Phone,
  Save,
  User as UserIcon,
} from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { SantriItem, SantriStatus } from '../types/api';
import { PickedPhoto, promptPickPhoto } from '../utils/photoPicker';

const STATUS_LIST: { key: SantriStatus; label: string }[] = [
  { key: 'aktif', label: 'Aktif' },
  { key: 'lulus', label: 'Lulus' },
  { key: 'pindah', label: 'Pindah' },
  { key: 'keluar', label: 'Keluar' },
];

function parseDateInputToApi(raw: string): string | null {
  const val = raw.trim();
  if (!val) return null;
  const dmy = val.match(/^(\d{2})-(\d{2})-(\d{4})$/);
  if (dmy) {
    return `${dmy[3]}-${dmy[2]}-${dmy[1]}`;
  }
  return val;
}

export function SantriFormScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const existing: SantriItem | undefined = route.params?.santri;
  const isEdit = Boolean(existing);

  const [nis, setNis] = useState(existing?.nis ?? '');
  const [nama, setNama] = useState(existing?.nama ?? '');
  const [tempatLahir, setTempatLahir] = useState(existing?.tempat_lahir ?? '');
  const [tanggalLahir, setTanggalLahir] = useState(
    existing?.tanggal_lahir_formatted ?? ''
  );
  const [kelas, setKelas] = useState(existing?.kelas ?? '');
  const [kamar, setKamar] = useState(existing?.kamar ?? '');
  const [tahunMasuk, setTahunMasuk] = useState(
    existing?.tahun_masuk ? String(existing.tahun_masuk) : ''
  );
  const [alamat, setAlamat] = useState(existing?.alamat ?? '');
  const [namaWali, setNamaWali] = useState(existing?.nama_wali ?? '');
  const [hpWali, setHpWali] = useState(existing?.hp_wali ?? '');
  const [status, setStatus] = useState<SantriStatus>(existing?.status ?? 'aktif');
  const [photo, setPhoto] = useState<PickedPhoto | null>(null);
  const [saving, setSaving] = useState(false);

  const handleSave = async () => {
    if (!nis.trim() || !nama.trim()) {
      Alert.alert('Periksa Isian', 'NIS dan nama lengkap santri wajib diisi.');
      return;
    }

    const parsedDate = parseDateInputToApi(tanggalLahir);
    if (tanggalLahir.trim() && !/^\d{4}-\d{2}-\d{2}$/.test(parsedDate || '')) {
      Alert.alert(
        'Format Tanggal',
        'Gunakan format tanggal lahir dd-mm-yyyy (contoh: 14-05-2011).'
      );
      return;
    }

    const form = new FormData();
    if (isEdit) {
      form.append('_method', 'PUT');
    }
    form.append('nis', nis.trim());
    form.append('nama', nama.trim());
    form.append('tempat_lahir', tempatLahir.trim());
    if (parsedDate) form.append('tanggal_lahir', parsedDate);
    form.append('kelas', kelas.trim());
    form.append('kamar', kamar.trim());
    form.append('tahun_masuk', tahunMasuk.trim());
    form.append('alamat', alamat.trim());
    form.append('nama_wali', namaWali.trim());
    form.append('hp_wali', hpWali.trim());
    form.append('status', status);

    if (photo) {
      form.append('foto', {
        uri: photo.uri,
        name: photo.name,
        type: photo.type,
      } as any);
    }

    setSaving(true);
    try {
      const res = await apiRequest<{ message: string }>(
        isEdit ? `/santri/${existing!.id}` : '/santri',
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
        err instanceof ApiError ? err.message : 'Terjadi kesalahan saat menyimpan.'
      );
    } finally {
      setSaving(false);
    }
  };

  const previewUri = photo?.uri || existing?.foto_url || null;

  return (
    <KeyboardAvoidingView
      style={styles.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.appbar, { paddingTop: Math.max(insets.top + 10, 44) }]}
      >
        <TouchableOpacity
          style={styles.iconBtn}
          onPress={() => navigation.goBack()}
        >
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>
            {isEdit ? 'Ubah Data Santri' : 'Tambah Santri Baru'}
          </Text>
          <Text style={styles.appbarSub}>
            Lengkapi biodata santri & informasi wali
          </Text>
        </View>
      </LinearGradient>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollBody}
        keyboardShouldPersistTaps="handled"
      >
        {/* Kartu 1: Foto & Identitas Utama */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <UserIcon size={16} color={COLORS.hijau800} strokeWidth={2.2} />
            <Text style={styles.cardTitle}>Foto & Identitas Santri</Text>
          </View>

          <View style={styles.photoRow}>
            {previewUri ? (
              <Image source={{ uri: previewUri }} style={styles.photoPreview} />
            ) : (
              <View style={styles.photoPlaceholder}>
                <Camera size={26} color={COLORS.hijau800} strokeWidth={1.8} />
              </View>
            )}
            <View style={{ flex: 1, gap: 6 }}>
              <TouchableOpacity
                style={styles.photoBtn}
                onPress={() => promptPickPhoto(setPhoto)}
              >
                <Camera size={15} color={COLORS.hijau800} />
                <Text style={styles.photoBtnText}>
                  {previewUri ? 'Ganti Foto Santri' : 'Pilih / Ambil Foto'}
                </Text>
              </TouchableOpacity>
              <Text style={styles.photoHint}>
                Format JPG, PNG, WEBP (maks. 5 MB)
              </Text>
            </View>
          </View>

          <Text style={styles.label}>NIS *</Text>
          <TextInput
            style={styles.input}
            value={nis}
            onChangeText={setNis}
            placeholder="Contoh: 2026001"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>Nama Lengkap *</Text>
          <TextInput
            style={styles.input}
            value={nama}
            onChangeText={setNama}
            placeholder="Nama lengkap santri"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <View style={styles.rowTwo}>
            <View style={styles.halfCol}>
              <Text style={styles.label}>Tempat Lahir</Text>
              <TextInput
                style={styles.input}
                value={tempatLahir}
                onChangeText={setTempatLahir}
                placeholder="Kota lahir"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
            <View style={styles.halfCol}>
              <Text style={styles.label}>Tgl Lahir (dd-mm-yyyy)</Text>
              <TextInput
                style={styles.input}
                value={tanggalLahir}
                onChangeText={setTanggalLahir}
                placeholder="14-05-2011"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
          </View>
        </View>

        {/* Kartu 2: Kelas, Asrama & Status */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <GraduationCap size={16} color={COLORS.hijau800} strokeWidth={2.2} />
            <Text style={styles.cardTitle}>Pendidikan & Asrama</Text>
          </View>

          <View style={styles.rowTwo}>
            <View style={styles.halfCol}>
              <Text style={styles.label}>Kelas</Text>
              <TextInput
                style={styles.input}
                value={kelas}
                onChangeText={setKelas}
                placeholder="Contoh: VIII 1"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
            <View style={styles.halfCol}>
              <Text style={styles.label}>Kamar / Asrama</Text>
              <TextInput
                style={styles.input}
                value={kamar}
                onChangeText={setKamar}
                placeholder="Contoh: BAROKAH 7"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>
          </View>

          <Text style={styles.label}>Tahun Masuk</Text>
          <TextInput
            style={styles.input}
            value={tahunMasuk}
            onChangeText={setTahunMasuk}
            placeholder="Contoh: 2024"
            placeholderTextColor={COLORS.tintaLembut}
            keyboardType="numeric"
          />

          <Text style={styles.label}>Status Santri *</Text>
          <View style={styles.statusRow}>
            {STATUS_LIST.map((opt) => {
              const active = status === opt.key;
              return (
                <TouchableOpacity
                  key={opt.key}
                  style={[styles.statusChip, active && styles.statusChipActive]}
                  onPress={() => setStatus(opt.key)}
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
        </View>

        {/* Kartu 3: Data Wali & Alamat */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Phone size={16} color={COLORS.emas800} strokeWidth={2.2} />
            <Text style={styles.cardTitle}>Wali & Alamat</Text>
          </View>

          <Text style={styles.label}>Nama Orang Tua / Wali</Text>
          <TextInput
            style={styles.input}
            value={namaWali}
            onChangeText={setNamaWali}
            placeholder="Nama orang tua / wali"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>No. HP Wali</Text>
          <TextInput
            style={styles.input}
            value={hpWali}
            onChangeText={setHpWali}
            placeholder="08xxxxxxxxxx"
            placeholderTextColor={COLORS.tintaLembut}
            keyboardType="phone-pad"
          />

          <Text style={styles.label}>Alamat Lengkap</Text>
          <TextInput
            style={[styles.input, styles.textArea]}
            value={alamat}
            onChangeText={setAlamat}
            placeholder="Alamat rumah lengkap santri"
            placeholderTextColor={COLORS.tintaLembut}
            multiline
          />
        </View>

        <TouchableOpacity
          style={styles.saveBtn}
          onPress={() => void handleSave()}
          disabled={saving}
          activeOpacity={0.85}
        >
          {saving ? (
            <ActivityIndicator color={COLORS.putih} />
          ) : (
            <>
              <Save size={18} color={COLORS.putih} strokeWidth={2} />
              <Text style={styles.saveBtnText}>
                {isEdit ? 'Simpan Perubahan' : 'Simpan Santri'}
              </Text>
            </>
          )}
        </TouchableOpacity>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const cardShadow = Platform.select({
  ios: {
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
  },
  android: {
    elevation: 2,
  },
});

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    paddingBottom: 18,
    paddingHorizontal: SPACING.md,
    borderBottomLeftRadius: 24,
    borderBottomRightRadius: 24,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  iconBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTitle: { fontSize: 16.5, fontWeight: '800', color: COLORS.putih },
  appbarSub: { fontSize: 11, color: COLORS.hijau100, marginTop: 1 },
  scrollBody: { padding: SPACING.md, gap: 12, paddingBottom: SPACING.xxl },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 18,
    padding: SPACING.md,
    ...cardShadow,
  },
  cardHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
    paddingBottom: 8,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  cardTitle: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  photoRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 14,
    marginTop: 12,
  },
  photoPreview: {
    width: 74,
    height: 74,
    borderRadius: 20,
    backgroundColor: COLORS.hijau100,
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
  },
  photoPlaceholder: {
    width: 74,
    height: 74,
    borderRadius: 20,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'center',
    alignItems: 'center',
  },
  photoBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    gap: 6,
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 12,
    backgroundColor: COLORS.hijau100,
  },
  photoBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.hijau800 },
  photoHint: { fontSize: 11, color: COLORS.tintaLembut },
  rowTwo: {
    flexDirection: 'row',
    gap: 10,
  },
  halfCol: {
    flex: 1,
  },
  label: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tinta,
    marginBottom: 5,
    marginTop: 11,
  },
  input: {
    height: 46,
    borderWidth: 1.2,
    borderColor: COLORS.inputBorder,
    borderRadius: 12,
    paddingHorizontal: 13,
    fontSize: 12.5,
    color: COLORS.tinta,
    backgroundColor: COLORS.putih,
  },
  textArea: { height: 88, paddingTop: 11, textAlignVertical: 'top' },
  statusRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 2 },
  statusChip: {
    paddingHorizontal: 13,
    paddingVertical: 7.5,
    borderRadius: RADIUS.full,
    borderWidth: 1.2,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
  },
  statusChipActive: {
    backgroundColor: COLORS.hijau800,
    borderColor: COLORS.hijau800,
  },
  statusChipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  statusChipTextActive: { color: COLORS.putih },
  saveBtn: {
    marginTop: 4,
    height: 50,
    borderRadius: 14,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
    ...cardShadow,
  },
  saveBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '800' },
});
