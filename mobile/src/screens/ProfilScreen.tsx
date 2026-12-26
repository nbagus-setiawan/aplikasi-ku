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
import { useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Briefcase,
  Camera,
  ChevronRight,
  LogOut,
  Mail,
  RotateCcw,
  Save,
  ShieldCheck,
  Trash2,
  User as UserIcon,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import {
  clearBiometricCredentials,
  getBiometricCredentials,
  isBiometricEnabled,
  saveBiometricCredentials,
} from '../services/storage';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { User } from '../types/api';
import { PickedPhoto, promptPickPhoto } from '../utils/photoPicker';

export function ProfilScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user, setUser, logout, replayOnboarding } = useAuth();

  const [name, setName] = useState(user?.name ?? '');
  const [email, setEmail] = useState(user?.email ?? '');
  const [jabatanTampil, setJabatanTampil] = useState(user?.jabatan_tampil ?? '');
  const [savingProfile, setSavingProfile] = useState(false);
  const [uploadingPhoto, setUploadingPhoto] = useState(false);

  const previewUri = user?.foto_url ?? null;

  const hasChanges =
    name.trim() !== (user?.name ?? '').trim() ||
    email.trim().toLowerCase() !== (user?.email ?? '').trim().toLowerCase() ||
    jabatanTampil.trim() !== (user?.jabatan_tampil ?? '').trim();

  const uploadPhotoNow = async (photo: PickedPhoto) => {
    const safeName = name.trim() || user?.name || 'Pengguna';
    const safeEmail = email.trim() || user?.email || '';
    if (!safeEmail) {
      Alert.alert('Gagal', 'Alamat email akun belum tersedia.');
      return;
    }

    setUploadingPhoto(true);
    try {
      const fd = new FormData();
      fd.append('name', safeName);
      fd.append('email', safeEmail);
      fd.append('jabatan_tampil', jabatanTampil.trim());
      fd.append('foto', {
        uri: photo.uri,
        name: photo.name,
        type: photo.type,
      } as any);

      const res = await apiRequest<{ message: string; user: User }>('/auth/profile', {
        method: 'POST',
        body: fd,
      });
      setUser(res.user);
      Alert.alert('Berhasil', 'Foto profil berhasil diperbarui.');
    } catch (err) {
      Alert.alert(
        'Gagal Unggah Foto',
        err instanceof ApiError ? err.message : 'Gagal mengunggah foto profil.'
      );
    } finally {
      setUploadingPhoto(false);
    }
  };

  const deletePhotoNow = async () => {
    const safeName = name.trim() || user?.name || 'Pengguna';
    const safeEmail = email.trim() || user?.email || '';
    if (!safeEmail) return;

    setUploadingPhoto(true);
    try {
      const res = await apiRequest<{ message: string; user: User }>('/auth/profile', {
        method: 'PUT',
        body: {
          name: safeName,
          email: safeEmail,
          jabatan_tampil: jabatanTampil.trim() || null,
          hapus_foto: true,
        },
      });
      setUser(res.user);
      Alert.alert('Berhasil', 'Foto profil berhasil dihapus.');
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal menghapus foto profil.'
      );
    } finally {
      setUploadingPhoto(false);
    }
  };

  const handleSaveProfile = async () => {
    if (!name.trim() || !email.trim()) {
      Alert.alert('Periksa Isian', 'Nama dan alamat email wajib diisi.');
      return;
    }

    setSavingProfile(true);
    try {
      const res = await apiRequest<{ message: string; user: User }>('/auth/profile', {
        method: 'PUT',
        body: {
          name: name.trim(),
          email: email.trim(),
          jabatan_tampil: jabatanTampil.trim() || null,
        },
      });

      const prevEmail = (user?.email ?? '').trim().toLowerCase();
      const nextEmail = res.user.email.trim().toLowerCase();
      if (prevEmail !== nextEmail) {
        const existingCreds = await getBiometricCredentials();
        if (existingCreds) {
          await saveBiometricCredentials(res.user.email, existingCreds.password);
        } else if (await isBiometricEnabled()) {
          await clearBiometricCredentials();
        }
      }

      setUser(res.user);
      Alert.alert('Berhasil', res.message);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal memperbarui profil.'
      );
    } finally {
      setSavingProfile(false);
    }
  };

  const handleLogout = () => {
    Alert.alert('Keluar Aplikasi', 'Yakin ingin keluar dari akun Anda?', [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Keluar',
        style: 'destructive',
        onPress: () => {
          void logout();
        },
      },
    ]);
  };

  return (
    <KeyboardAvoidingView
      style={styles.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      {/* Header Gradien */}
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[
          styles.heroHeader,
          { paddingTop: Math.max(insets.top + 8, 36) },
        ]}
      >
        <View style={styles.decorCircle} />
        <View style={styles.appbarRow}>
          <TouchableOpacity
            style={styles.backBtn}
            onPress={() => navigation.goBack()}
          >
            <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={styles.appbarTitle}>Profil Pengguna</Text>
            <Text style={styles.appbarSub}>
              Kelola foto, nama tampilan & alamat email
            </Text>
          </View>
        </View>
      </LinearGradient>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollBody}
        keyboardShouldPersistTaps="handled"
      >
        {/* Kartu Hero Avatar Interaktif */}
        <View style={styles.avatarCard}>
          <View style={styles.avatarOuter}>
            {previewUri ? (
              <Image source={{ uri: previewUri }} style={styles.avatarLarge} />
            ) : (
              <View style={styles.avatarPlaceholder}>
                <UserIcon size={36} color={COLORS.hijau800} strokeWidth={1.8} />
              </View>
            )}
            <TouchableOpacity
              style={styles.cameraFloatBtn}
              disabled={uploadingPhoto}
              onPress={() =>
                promptPickPhoto((photo) => {
                  void uploadPhotoNow(photo);
                })
              }
              activeOpacity={0.85}
            >
              {uploadingPhoto ? (
                <ActivityIndicator size="small" color={COLORS.putih} />
              ) : (
                <Camera size={15} color={COLORS.putih} strokeWidth={2.2} />
              )}
            </TouchableOpacity>
          </View>

          <Text style={styles.heroName} numberOfLines={1}>
            {name.trim() || user?.name || 'Pengguna SAP'}
          </Text>
          <Text style={styles.heroEmail} numberOfLines={1}>
            {email.trim() || user?.email || '-'}
          </Text>

          <View style={styles.photoActionRow}>
            <TouchableOpacity
              style={styles.photoBtn}
              disabled={uploadingPhoto}
              onPress={() =>
                promptPickPhoto((photo) => {
                  void uploadPhotoNow(photo);
                })
              }
            >
              <Camera size={14} color={COLORS.hijau800} />
              <Text style={styles.photoBtnText}>
                {uploadingPhoto ? 'Mengunggah...' : 'Ubah Foto'}
              </Text>
            </TouchableOpacity>

            {previewUri ? (
              <TouchableOpacity
                style={styles.photoDelBtn}
                disabled={uploadingPhoto}
                onPress={() => void deletePhotoNow()}
              >
                <Trash2 size={14} color={COLORS.bahaya} />
                <Text style={styles.photoDelBtnText}>Hapus Foto</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        </View>

        {/* Kartu Biodata Akun */}
        <View style={styles.card}>
          <View style={styles.cardHeader}>
            <UserIcon size={16} color={COLORS.hijau800} strokeWidth={2.2} />
            <Text style={styles.cardTitle}>Informasi Akun</Text>
            {hasChanges ? (
              <View style={styles.unsavedPill}>
                <Text style={styles.unsavedPillText}>Belum disimpan</Text>
              </View>
            ) : null}
          </View>

          <Text style={styles.label}>Nama Lengkap</Text>
          <View style={styles.inputBox}>
            <UserIcon size={16} color={COLORS.tintaLembut} />
            <TextInput
              style={styles.input}
              value={name}
              onChangeText={setName}
              placeholder="Nama lengkap pengguna"
              placeholderTextColor={COLORS.tintaLembut}
            />
          </View>

          <Text style={styles.label}>Jabatan Tampil (Opsional)</Text>
          <View style={styles.inputBox}>
            <Briefcase size={16} color={COLORS.tintaLembut} />
            <TextInput
              style={styles.input}
              value={jabatanTampil}
              onChangeText={setJabatanTampil}
              placeholder="Contoh: Sekretaris Umum Pesantren"
              placeholderTextColor={COLORS.tintaLembut}
            />
          </View>

          <Text style={styles.label}>Alamat Email</Text>
          <View style={styles.inputBox}>
            <Mail size={16} color={COLORS.tintaLembut} />
            <TextInput
              style={styles.input}
              value={email}
              onChangeText={setEmail}
              placeholder="Email aktif"
              placeholderTextColor={COLORS.tintaLembut}
              keyboardType="email-address"
              autoCapitalize="none"
            />
          </View>

          <TouchableOpacity
            style={[
              styles.primaryBtn,
              !hasChanges && !savingProfile && styles.primaryBtnMuted,
            ]}
            onPress={() => void handleSaveProfile()}
            disabled={savingProfile}
            activeOpacity={0.85}
          >
            {savingProfile ? (
              <ActivityIndicator color={COLORS.putih} />
            ) : (
              <>
                <Save size={17} color={COLORS.putih} strokeWidth={2} />
                <Text style={styles.primaryBtnText}>Simpan Profil</Text>
              </>
            )}
          </TouchableOpacity>
        </View>

        {/* Pintasan Keamanan & Onboarding */}
        <View style={styles.actionsCard}>
          <TouchableOpacity
            style={styles.actionRow}
            onPress={() => navigation.navigate('Keamanan')}
            activeOpacity={0.75}
          >
            <View style={[styles.actionIconBox, { backgroundColor: COLORS.emas100 }]}>
              <ShieldCheck size={17} color={COLORS.emas800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.actionTitle}>
                Keamanan, Kata Sandi & Sidik Jari
              </Text>
              <Text style={styles.actionSub}>
                Atur login biometrik, sandi & pantau perangkat
              </Text>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>

          <View style={styles.divider} />

          <TouchableOpacity
            style={styles.actionRow}
            onPress={() => void replayOnboarding()}
            activeOpacity={0.75}
          >
            <View style={[styles.actionIconBox, { backgroundColor: COLORS.hijau100 }]}>
              <RotateCcw size={17} color={COLORS.hijau800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.actionTitle}>
                Lihat Ulang Pengenalan Aplikasi
              </Text>
              <Text style={styles.actionSub}>Putar ulang panduan awal aplikasi</Text>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>
        </View>

        <TouchableOpacity
          style={styles.logoutBtn}
          onPress={handleLogout}
          activeOpacity={0.85}
        >
          <LogOut size={17} color={COLORS.bahaya} strokeWidth={2.2} />
          <Text style={styles.logoutBtnText}>Keluar dari Aplikasi</Text>
        </TouchableOpacity>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const cardShadow = Platform.select({
  ios: {
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.06,
    shadowRadius: 8,
  },
  android: {
    elevation: 2,
  },
});

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
  },
  heroHeader: {
    paddingBottom: 16,
    paddingHorizontal: SPACING.md,
    borderBottomLeftRadius: 22,
    borderBottomRightRadius: 22,
    overflow: 'hidden',
    position: 'relative',
  },
  decorCircle: {
    position: 'absolute',
    right: -35,
    top: -30,
    width: 140,
    height: 140,
    borderRadius: 70,
    backgroundColor: 'rgba(255,255,255,0.06)',
  },
  appbarRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  backBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTitle: {
    fontSize: 16.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  appbarSub: {
    fontSize: 11,
    color: COLORS.hijau100,
    marginTop: 1,
  },
  scrollBody: {
    padding: SPACING.md,
    gap: 12,
    paddingBottom: SPACING.xxl,
  },
  avatarCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 20,
    padding: SPACING.md,
    alignItems: 'center',
    ...cardShadow,
  },
  avatarOuter: {
    position: 'relative',
    marginBottom: 10,
  },
  avatarLarge: {
    width: 92,
    height: 92,
    borderRadius: 30,
    backgroundColor: COLORS.hijau100,
    borderWidth: 2.5,
    borderColor: COLORS.emas400,
  },
  avatarPlaceholder: {
    width: 92,
    height: 92,
    borderRadius: 30,
    backgroundColor: COLORS.hijau100,
    borderWidth: 2.5,
    borderColor: COLORS.emas400,
    justifyContent: 'center',
    alignItems: 'center',
  },
  cameraFloatBtn: {
    position: 'absolute',
    right: -4,
    bottom: -4,
    width: 32,
    height: 32,
    borderRadius: 12,
    backgroundColor: COLORS.hijau800,
    borderWidth: 2,
    borderColor: COLORS.putih,
    justifyContent: 'center',
    alignItems: 'center',
  },
  heroName: {
    fontSize: 15.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  heroEmail: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    marginTop: 2,
  },
  photoActionRow: {
    flexDirection: 'row',
    gap: 8,
    marginTop: 12,
  },
  photoBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 13,
    paddingVertical: 7.5,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau100,
  },
  photoBtnText: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  photoDelBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 13,
    paddingVertical: 7.5,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.bahaya100,
  },
  photoDelBtnText: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.bahaya,
  },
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
    paddingBottom: 9,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  cardTitle: {
    flex: 1,
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  unsavedPill: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  unsavedPillText: {
    fontSize: 10,
    fontWeight: '800',
    color: COLORS.emas800,
  },
  label: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tinta,
    marginBottom: 5,
    marginTop: 11,
  },
  inputBox: {
    height: 46,
    borderWidth: 1.2,
    borderColor: COLORS.inputBorder,
    borderRadius: 12,
    paddingHorizontal: 12,
    backgroundColor: COLORS.putih,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 9,
  },
  input: {
    flex: 1,
    fontSize: 12.5,
    color: COLORS.tinta,
  },
  primaryBtn: {
    marginTop: 16,
    height: 48,
    borderRadius: 13,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  primaryBtnMuted: {
    opacity: 0.72,
  },
  primaryBtnText: {
    color: COLORS.putih,
    fontSize: 13.5,
    fontWeight: '800',
  },
  actionsCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 18,
    overflow: 'hidden',
    ...cardShadow,
  },
  actionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: 14,
    paddingVertical: 13,
  },
  actionIconBox: {
    width: 36,
    height: 36,
    borderRadius: 11,
    justifyContent: 'center',
    alignItems: 'center',
  },
  actionTitle: {
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  actionSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  divider: {
    height: 1,
    backgroundColor: COLORS.hijau50,
    marginLeft: 62,
  },
  logoutBtn: {
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.bahaya100,
    borderWidth: 1,
    borderColor: '#f3c1c1',
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  logoutBtnText: {
    color: COLORS.bahaya,
    fontSize: 13,
    fontWeight: '800',
  },
});
