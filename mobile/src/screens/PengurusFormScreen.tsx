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
  Briefcase,
  Camera,
  Save,
  User as UserIcon,
} from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { PengurusItem } from '../types/api';
import { PickedPhoto, promptPickPhoto } from '../utils/photoPicker';

const STATUS_OPTIONS: { value: boolean; label: string }[] = [
  { value: true, label: 'Aktif' },
  { value: false, label: 'Nonaktif' },
];

export function PengurusFormScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const existing: PengurusItem | undefined = route.params?.pengurus;
  const isEdit = Boolean(existing);

  const [nama, setNama] = useState(existing?.nama ?? '');
  const [jabatan, setJabatan] = useState(existing?.jabatan ?? '');
  const [divisi, setDivisi] = useState(existing?.divisi ?? '');
  const [noHp, setNoHp] = useState(existing?.no_hp ?? '');
  const [periodeMulai, setPeriodeMulai] = useState(
    existing?.periode_mulai ?? ''
  );
  const [periodeSelesai, setPeriodeSelesai] = useState(
    existing?.periode_selesai ?? ''
  );
  const [isAktif, setIsAktif] = useState(existing?.is_aktif ?? true);
  const [photo, setPhoto] = useState<PickedPhoto | null>(null);
  const [saving, setSaving] = useState(false);

  const handleSave = async () => {
    if (!nama.trim() || !jabatan.trim()) {
      Alert.alert('Periksa Isian', 'Nama dan jabatan pengurus wajib diisi.');
      return;
    }

    const form = new FormData();
    if (isEdit) {
      form.append('_method', 'PUT');
    }
    form.append('nama', nama.trim());
    form.append('jabatan', jabatan.trim());
    form.append('divisi', divisi.trim());
    form.append('no_hp', noHp.trim());
    form.append('periode_mulai', periodeMulai.trim());
    form.append('periode_selesai', periodeSelesai.trim());
    form.append('is_aktif', isAktif ? '1' : '0');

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
        isEdit ? `/pengurus/${existing!.id}` : '/pengurus',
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
            {isEdit ? 'Ubah Pengurus' : 'Tambah Pengurus'}
          </Text>
          <Text style={styles.appbarSub}>
            Lengkapi identitas dan jabatan pengurus
          </Text>
        </View>
      </LinearGradient>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={[
          styles.scrollBody,
          { paddingBottom: Math.max(insets.bottom, 0) + SPACING.xxl },
        ]}
        keyboardShouldPersistTaps="handled"
      >
        {/* Kartu 1: Foto & Identitas */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <UserIcon size={16} color={COLORS.hijau800} strokeWidth={2.2} />
            <Text style={styles.cardTitle}>Foto & Identitas</Text>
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
                  {previewUri ? 'Ganti Foto' : 'Pilih Foto'}
                </Text>
              </TouchableOpacity>
              <Text style={styles.photoHint}>
                Format JPG, PNG, WEBP (maks. 5 MB)
              </Text>
            </View>
          </View>

          <Text style={styles.label}>Nama Lengkap *</Text>
          <TextInput
            style={styles.input}
            value={nama}
            onChangeText={setNama}
            placeholder="Nama lengkap pengurus"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>No. HP</Text>
          <TextInput
            style={styles.input}
            value={noHp}
            onChangeText={setNoHp}
            placeholder="08xxxxxxxxxx"
            placeholderTextColor={COLORS.tintaLembut}
            keyboardType="phone-pad"
          />
        </View>

        {/* Kartu 2: Kepengurusan */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <Briefcase size={16} color={COLORS.emas800} strokeWidth={2.2} />
            <Text style={styles.cardTitle}>Kepengurusan</Text>
          </View>

          <Text style={styles.label}>Jabatan *</Text>
          <TextInput
            style={styles.input}
            value={jabatan}
            onChangeText={setJabatan}
            placeholder="Contoh: Sekretaris Umum"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <Text style={styles.label}>Divisi</Text>
          <TextInput
            style={styles.input}
            value={divisi}
            onChangeText={setDivisi}
            placeholder="Contoh: Kesekretariatan"
            placeholderTextColor={COLORS.tintaLembut}
          />

          <View style={styles.rowTwo}>
            <View style={styles.halfCol}>
              <Text style={styles.label}>Periode Mulai</Text>
              <TextInput
                style={styles.input}
                value={periodeMulai}
                onChangeText={setPeriodeMulai}
                placeholder="2025"
                placeholderTextColor={COLORS.tintaLembut}
                keyboardType="numeric"
              />
            </View>
            <View style={styles.halfCol}>
              <Text style={styles.label}>Periode Selesai</Text>
              <TextInput
                style={styles.input}
                value={periodeSelesai}
                onChangeText={setPeriodeSelesai}
                placeholder="2027"
                placeholderTextColor={COLORS.tintaLembut}
                keyboardType="numeric"
              />
            </View>
          </View>

          <Text style={styles.label}>Status *</Text>
          <View style={styles.statusRow}>
            {STATUS_OPTIONS.map((opt) => {
              const active = isAktif === opt.value;
              return (
                <TouchableOpacity
                  key={opt.label}
                  style={[styles.statusChip, active && styles.statusChipActive]}
                  onPress={() => setIsAktif(opt.value)}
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
                {isEdit ? 'Simpan Perubahan' : 'Simpan Pengurus'}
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
  scrollBody: { padding: SPACING.md, gap: 12 },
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
  cardTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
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
  rowTwo: { flexDirection: 'row', gap: 10 },
  halfCol: { flex: 1 },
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
  statusRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 2 },
  statusChip: {
    paddingHorizontal: 15,
    paddingVertical: 8,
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
