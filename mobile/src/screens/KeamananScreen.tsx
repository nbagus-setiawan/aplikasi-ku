import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Modal,
  Platform,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import * as LocalAuthentication from 'expo-local-authentication';
import { useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Eye,
  EyeOff,
  Fingerprint,
  KeyRound,
  Lock,
  LogOut,
  ShieldCheck,
  Smartphone,
  Trash2,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import {
  clearBiometricCredentials,
  isBiometricEnabled,
  saveBiometricCredentials,
  setBiometricEnabled,
} from '../services/storage';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { User, UserSessionItem } from '../types/api';

function PasswordInputRow({
  value,
  onChangeText,
  placeholder,
  visible,
  onToggleVisible,
}: {
  value: string;
  onChangeText: (v: string) => void;
  placeholder: string;
  visible: boolean;
  onToggleVisible: () => void;
}) {
  return (
    <View style={styles.inputWrap}>
      <TextInput
        style={styles.inputField}
        value={value}
        onChangeText={onChangeText}
        secureTextEntry={!visible}
        placeholder={placeholder}
        placeholderTextColor={COLORS.tintaLembut}
        autoCapitalize="none"
        autoCorrect={false}
      />
      <TouchableOpacity
        style={styles.eyeBtn}
        onPress={onToggleVisible}
        hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}
      >
        {visible ? (
          <EyeOff size={18} color={COLORS.tintaLembut} />
        ) : (
          <Eye size={18} color={COLORS.tintaLembut} />
        )}
      </TouchableOpacity>
    </View>
  );
}

export function KeamananScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user, setUser, refreshProfile, setAuthenticatingBiometric } = useAuth();

  const [bioSupported, setBioSupported] = useState(false);
  const [bioEnrolled, setBioEnrolled] = useState(false);
  const [bioActive, setBioActive] = useState(false);

  const pinActive = Boolean(user?.has_app_pin);
  const [pinModalVisible, setPinModalVisible] = useState(false);
  const [pinInput, setPinInput] = useState('');
  const [pinConfirmInput, setPinConfirmInput] = useState('');
  const [savingPin, setSavingPin] = useState(false);

  const [bioModalVisible, setBioModalVisible] = useState(false);
  const [confirmPasswordInput, setConfirmPasswordInput] = useState('');
  const [showModalPass, setShowModalPass] = useState(false);
  const [verifyingBio, setVerifyingBio] = useState(false);

  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showCurrentPass, setShowCurrentPass] = useState(false);
  const [showNewPass, setShowNewPass] = useState(false);
  const [showConfirmPass, setShowConfirmPass] = useState(false);
  const [savingPassword, setSavingPassword] = useState(false);

  const [sessions, setSessions] = useState<UserSessionItem[]>([]);
  const [loadingSessions, setLoadingSessions] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [revokingOthers, setRevokingOthers] = useState(false);

  const loadState = useCallback(async (isRefresh = false) => {
    if (isRefresh) {
      setRefreshing(true);
    } else {
      setLoadingSessions(true);
    }

    try {
      const [hasHw, enrolled, enabled] = await Promise.all([
        LocalAuthentication.hasHardwareAsync(),
        LocalAuthentication.isEnrolledAsync(),
        isBiometricEnabled(),
      ]);
      setBioSupported(hasHw);
      setBioEnrolled(enrolled);
      setBioActive(enabled && hasHw && enrolled);
    } catch {
      setBioSupported(false);
    }

    try {
      const [res] = await Promise.all([
        apiRequest<{ sessions: UserSessionItem[] }>('/auth/sessions'),
        refreshProfile().catch(() => undefined),
      ]);
      setSessions(res.sessions);
    } catch {
      // Abaikan jika sesi gagal dimuat
    } finally {
      setLoadingSessions(false);
      setRefreshing(false);
    }
  }, [refreshProfile]);

  useEffect(() => {
    void loadState();
  }, [loadState]);

  const handleTogglePin = async (nextValue: boolean) => {
    if (!nextValue) {
      setSavingPin(true);
      try {
        const res = await apiRequest<{ message: string; user: User }>('/auth/pin', {
          method: 'DELETE',
        });
        if (res.user) {
          setUser(res.user);
        }
        Alert.alert('Dinonaktifkan', res.message || 'Kunci PIN aplikasi telah dimatikan.');
      } catch (err) {
        Alert.alert(
          'Gagal',
          err instanceof ApiError
            ? err.message
            : 'Gagal menonaktifkan PIN keamanan di server.'
        );
      } finally {
        setSavingPin(false);
      }
      return;
    }

    setPinInput('');
    setPinConfirmInput('');
    setPinModalVisible(true);
  };

  const handleSavePin = async () => {
    const cleanPin = pinInput.trim();
    const cleanConfirm = pinConfirmInput.trim();
    if (!/^\d{6}$/.test(cleanPin)) {
      Alert.alert('PIN Tidak Valid', 'PIN harus terdiri dari tepat 6 angka.');
      return;
    }
    if (cleanPin !== cleanConfirm) {
      Alert.alert('PIN Tidak Cocok', 'Konfirmasi PIN 6 digit tidak sama.');
      return;
    }

    setSavingPin(true);
    try {
      const res = await apiRequest<{ message: string; user: User }>('/auth/pin', {
        method: 'PUT',
        body: {
          pin: cleanPin,
          pin_confirmation: cleanConfirm,
        },
      });
      if (res.user) {
        setUser(res.user);
      }
      setPinModalVisible(false);
      setPinInput('');
      setPinConfirmInput('');
      Alert.alert(
        'PIN Keamanan Aktif',
        'PIN ter-hash aman di database server. Aplikasi akan meminta PIN saat dibuka ulang atau ditinggal > 3 menit.'
      );
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan PIN',
        err instanceof ApiError
          ? err.message
          : 'Tidak dapat menyimpan PIN keamanan ke server.'
      );
    } finally {
      setSavingPin(false);
    }
  };

  const handleToggleBiometric = async (nextValue: boolean) => {
    if (!nextValue) {
      await clearBiometricCredentials();
      setBioActive(false);
      Alert.alert('Dinonaktifkan', 'Kunci & masuk dengan sidik jari telah dimatikan.');
      return;
    }

    if (!bioSupported) {
      Alert.alert(
        'Perangkat Tidak Mendukung',
        'Sensor sidik jari tidak tersedia di perangkat Android ini.'
      );
      return;
    }

    if (!bioEnrolled) {
      Alert.alert(
        'Sidik Jari Belum Terdaftar',
        'Silakan daftarkan sidik jari terlebih dahulu di Setelan Keamanan HP Android Anda.'
      );
      return;
    }

    setConfirmPasswordInput('');
    setShowModalPass(false);
    setBioModalVisible(true);
  };

  const handleActivateBiometric = async () => {
    if (!confirmPasswordInput) {
      Alert.alert('Kata Sandi Wajib', 'Masukkan kata sandi akun Anda untuk konfirmasi.');
      return;
    }
    if (!user?.email) return;

    setVerifyingBio(true);
    setAuthenticatingBiometric(true);
    try {
      // 1. Verifikasi kata sandi tanpa membuat sesi/token baru
      await apiRequest('/auth/verify-password', {
        method: 'POST',
        body: {
          password: confirmPasswordInput,
        },
      });

      // 2. Pindai sidik jari perangkat Android
      const authRes = await LocalAuthentication.authenticateAsync({
        promptMessage: 'Tempelkan jari pada sensor sidik jari',
        promptSubtitle: 'Aktivasi kunci & login cepat SAP',
        cancelLabel: 'Batal',
        fallbackLabel: 'Gunakan PIN/Pola HP',
      });

      if (!authRes.success) {
        Alert.alert('Dibatalkan', 'Verifikasi sidik jari tidak berhasil.');
        return;
      }

      await saveBiometricCredentials(user.email, confirmPasswordInput);
      await setBiometricEnabled(true);
      setBioActive(true);
      setBioModalVisible(false);
      setConfirmPasswordInput('');
      Alert.alert(
        'Sidik Jari Aktif',
        'Sidik jari aktif untuk login cepat dan otomatis mengunci aplikasi saat ditutup atau ditinggal > 3 menit.'
      );
    } catch (err) {
      Alert.alert(
        'Gagal Aktivasi',
        err instanceof ApiError
          ? err.message
          : 'Kata sandi salah atau verifikasi sidik jari gagal.'
      );
    } finally {
      setAuthenticatingBiometric(false);
      setVerifyingBio(false);
    }
  };

  const handleSavePassword = async () => {
    if (!currentPassword || !newPassword || !confirmPassword) {
      Alert.alert('Data Belum Lengkap', 'Semua kolom kata sandi wajib diisi.');
      return;
    }
    if (newPassword.length < 8) {
      Alert.alert('Kata Sandi Terlalu Pendek', 'Kata sandi baru minimal 8 karakter.');
      return;
    }
    if (newPassword !== confirmPassword) {
      Alert.alert('Tidak Cocok', 'Konfirmasi kata sandi baru tidak sama.');
      return;
    }

    setSavingPassword(true);
    try {
      const res = await apiRequest<{ message: string }>('/auth/password', {
        method: 'PUT',
        body: {
          current_password: currentPassword,
          password: newPassword,
          password_confirmation: confirmPassword,
        },
      });
      if (bioActive && user?.email) {
        await saveBiometricCredentials(user.email, newPassword);
      }
      setCurrentPassword('');
      setNewPassword('');
      setConfirmPassword('');
      Alert.alert('Berhasil', res.message);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal memperbarui kata sandi.'
      );
    } finally {
      setSavingPassword(false);
    }
  };

  const handleRevokeSession = (s: UserSessionItem) => {
    Alert.alert('Putuskan Sesi', `Akhiri sesi login pada "${s.name}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Putuskan',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ message: string }>(
                `/auth/sessions/${s.id}`,
                { method: 'DELETE' }
              );
              Alert.alert('Berhasil', res.message);
              void loadState(true);
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Gagal memutuskan sesi.'
              );
            }
          })();
        },
      },
    ]);
  };

  const otherSessionCount = sessions.filter((s) => !s.is_current).length;

  const handleRevokeOtherSessions = () => {
    Alert.alert(
      'Putuskan Semua Sesi Lain',
      `Akhiri ${otherSessionCount} sesi perangkat lain yang masih terhubung? Perangkat ini tetap login.`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Putuskan Semua',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              setRevokingOthers(true);
              try {
                const res = await apiRequest<{ message: string }>('/auth/sessions', {
                  method: 'DELETE',
                });
                Alert.alert('Berhasil', res.message);
                void loadState(true);
              } catch (err) {
                Alert.alert(
                  'Gagal',
                  err instanceof ApiError
                    ? err.message
                    : 'Gagal memutuskan sesi perangkat lain.'
                );
              } finally {
                setRevokingOthers(false);
              }
            })();
          },
        },
      ]
    );
  };

  const bioBadge = !bioSupported
    ? { label: 'Tidak Tersedia', bg: '#f1f5f9', fg: COLORS.tintaLembut }
    : !bioEnrolled
      ? { label: 'Belum Terdaftar', bg: COLORS.emas100, fg: COLORS.emas800 }
      : bioActive
        ? { label: 'Aktif', bg: COLORS.hijau100, fg: COLORS.hijau800 }
        : { label: 'Nonaktif', bg: '#f1f5f9', fg: COLORS.tintaLembut };

  const passwordMismatch =
    confirmPassword.length > 0 && confirmPassword !== newPassword;

  return (
    <View style={styles.container}>
      <View
        style={[
          styles.appbar,
          { paddingTop: Math.max(insets.top + 8, 22) },
        ]}
      >
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Keamanan & Sidik Jari</Text>
          <Text style={styles.appbarSub}>Sidik jari Android, sandi & sesi aktif</Text>
        </View>
        <View style={styles.appbarBadge}>
          <ShieldCheck size={16} color={COLORS.emas400} />
        </View>
      </View>

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadState(true)}
              colors={[COLORS.hijau800]}
            />
          }
        >
          {/* Sidik Jari Android */}
          <View style={styles.card}>
            <View style={styles.cardHeader}>
              <View style={styles.iconBox}>
                <Fingerprint size={20} color={COLORS.hijau800} />
              </View>
              <View style={{ flex: 1 }}>
                <View style={styles.titleRow}>
                  <Text style={styles.cardTitle}>Kunci & Masuk Sidik Jari</Text>
                  <View style={[styles.statusPill, { backgroundColor: bioBadge.bg }]}>
                    <Text style={[styles.statusPillText, { color: bioBadge.fg }]}>
                      {bioBadge.label}
                    </Text>
                  </View>
                </View>
                <Text style={styles.cardSub}>
                  {!bioSupported
                    ? 'Sensor sidik jari tidak tersedia di perangkat Android ini.'
                    : !bioEnrolled
                      ? 'Daftarkan sidik jari di Setelan Keamanan HP Android Anda terlebih dahulu.'
                      : bioActive
                        ? 'Aktif untuk login cepat & mengunci otomatis saat aplikasi ditutup atau ditinggal > 3 menit.'
                        : 'Aktifkan untuk login cepat serta mengunci aplikasi saat ditutup atau ditinggal > 3 menit.'}
                </Text>
              </View>
              <Switch
                value={bioActive}
                onValueChange={(v) => void handleToggleBiometric(v)}
                trackColor={{ false: COLORS.garis, true: COLORS.hijau700 }}
                thumbColor={COLORS.putih}
              />
            </View>
          </View>

          {/* PIN Keamanan Aplikasi 6 Digit */}
          <View style={styles.card}>
            <View style={styles.cardHeader}>
              <View style={styles.iconBox}>
                <Lock size={19} color={COLORS.hijau800} />
              </View>
              <View style={{ flex: 1 }}>
                <View style={styles.titleRow}>
                  <Text style={styles.cardTitle}>PIN Keamanan (6 Digit)</Text>
                  <View
                    style={[
                      styles.statusPill,
                      {
                        backgroundColor: pinActive ? COLORS.hijau100 : '#f1f5f9',
                      },
                    ]}
                  >
                    <Text
                      style={[
                        styles.statusPillText,
                        { color: pinActive ? COLORS.hijau800 : COLORS.tintaLembut },
                      ]}
                    >
                      {pinActive ? 'Aktif' : 'Nonaktif'}
                    </Text>
                  </View>
                </View>
                <Text style={styles.cardSub}>
                  {pinActive
                    ? 'Aplikasi terkunci dengan PIN 6 digit saat ditutup total atau ditinggal > 3 menit.'
                    : 'Aktifkan PIN 6 digit untuk mengunci aplikasi saat ditutup atau ditinggal > 3 menit.'}
                </Text>
              </View>
              <Switch
                value={pinActive}
                onValueChange={(v) => void handleTogglePin(v)}
                trackColor={{ false: COLORS.garis, true: COLORS.hijau700 }}
                thumbColor={COLORS.putih}
              />
            </View>
            {pinActive ? (
              <TouchableOpacity
                style={[styles.secondaryBtn, { marginTop: 10 }]}
                onPress={() => {
                  setPinInput('');
                  setPinConfirmInput('');
                  setPinModalVisible(true);
                }}
              >
                <Lock size={14} color={COLORS.hijau800} />
                <Text style={styles.secondaryBtnText}>Ubah PIN 6 Digit</Text>
              </TouchableOpacity>
            ) : null}
          </View>

          {/* Ubah Kata Sandi */}
          <View style={styles.card}>
            <View style={styles.cardHeader}>
              <View style={styles.iconBox}>
                <KeyRound size={19} color={COLORS.hijau800} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.cardTitle}>Ubah Kata Sandi</Text>
                <Text style={styles.cardSub}>
                  Gunakan kombinasi minimal 8 karakter agar akun tetap aman
                </Text>
              </View>
            </View>

            <Text style={styles.label}>Kata Sandi Saat Ini</Text>
            <PasswordInputRow
              value={currentPassword}
              onChangeText={setCurrentPassword}
              placeholder="Masukkan kata sandi sekarang"
              visible={showCurrentPass}
              onToggleVisible={() => setShowCurrentPass((v) => !v)}
            />

            <Text style={styles.label}>Kata Sandi Baru</Text>
            <PasswordInputRow
              value={newPassword}
              onChangeText={setNewPassword}
              placeholder="Minimal 8 karakter"
              visible={showNewPass}
              onToggleVisible={() => setShowNewPass((v) => !v)}
            />
            {newPassword.length > 0 && newPassword.length < 8 ? (
              <Text style={styles.hintError}>Kata sandi baru minimal 8 karakter.</Text>
            ) : null}

            <Text style={styles.label}>Konfirmasi Kata Sandi Baru</Text>
            <PasswordInputRow
              value={confirmPassword}
              onChangeText={setConfirmPassword}
              placeholder="Ulangi kata sandi baru"
              visible={showConfirmPass}
              onToggleVisible={() => setShowConfirmPass((v) => !v)}
            />
            {passwordMismatch ? (
              <Text style={styles.hintError}>Konfirmasi kata sandi tidak cocok.</Text>
            ) : null}

            <TouchableOpacity
              style={[styles.primaryBtn, savingPassword && styles.btnDisabled]}
              onPress={() => void handleSavePassword()}
              disabled={savingPassword}
              activeOpacity={0.85}
            >
              {savingPassword ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Lock size={17} color={COLORS.putih} />
                  <Text style={styles.primaryBtnText}>Perbarui Kata Sandi</Text>
                </>
              )}
            </TouchableOpacity>
          </View>

          {/* Daftar Sesi Login */}
          <View style={styles.card}>
            <View style={styles.cardHeader}>
              <View style={styles.iconBox}>
                <Smartphone size={19} color={COLORS.hijau800} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.cardTitle}>
                  Perangkat Terhubung ({sessions.length})
                </Text>
                <Text style={styles.cardSub}>
                  Tarik ke bawah untuk menyegarkan daftar sesi aktif
                </Text>
              </View>
              {otherSessionCount > 0 ? (
                <TouchableOpacity
                  style={styles.revokeAllBtn}
                  onPress={handleRevokeOtherSessions}
                  disabled={revokingOthers}
                >
                  {revokingOthers ? (
                    <ActivityIndicator size="small" color={COLORS.bahaya} />
                  ) : (
                    <>
                      <LogOut size={13} color={COLORS.bahaya} />
                      <Text style={styles.revokeAllText}>Putus Lain</Text>
                    </>
                  )}
                </TouchableOpacity>
              ) : null}
            </View>

            {loadingSessions ? (
              <ActivityIndicator color={COLORS.hijau800} style={{ paddingVertical: 12 }} />
            ) : sessions.length === 0 ? (
              <Text style={styles.emptySessionText}>
                Belum ada informasi sesi perangkat yang tercatat.
              </Text>
            ) : (
              sessions.map((s) => (
                <View key={s.id} style={styles.sessionRow}>
                  <View style={{ flex: 1 }}>
                    <View style={styles.sessionTitleRow}>
                      <Text style={styles.sessionName} numberOfLines={1}>
                        {s.name}
                      </Text>
                      {s.is_current ? (
                        <View style={styles.currentPill}>
                          <Text style={styles.currentPillText}>Perangkat Ini</Text>
                        </View>
                      ) : null}
                    </View>
                    <Text style={styles.sessionMeta}>
                      Dipakai: {s.last_used_at} • Masuk: {s.created_at}
                    </Text>
                  </View>
                  {!s.is_current ? (
                    <TouchableOpacity
                      style={styles.revokeBtn}
                      onPress={() => handleRevokeSession(s)}
                    >
                      <Trash2 size={15} color={COLORS.bahaya} />
                    </TouchableOpacity>
                  ) : null}
                </View>
              ))
            )}
          </View>
        </ScrollView>
      </KeyboardAvoidingView>

      {/* Modal Konfirmasi Kata Sandi untuk Aktivasi Sidik Jari */}
      <Modal
        visible={bioModalVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setBioModalVisible(false)}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Konfirmasi Aktivasi Sidik Jari</Text>
              <TouchableOpacity onPress={() => setBioModalVisible(false)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <Text style={styles.modalDesc}>
              Masukkan kata sandi akun Anda ({user?.email}) satu kali untuk mengenkripsi
              akses sidik jari di perangkat Android ini.
            </Text>

            <PasswordInputRow
              value={confirmPasswordInput}
              onChangeText={setConfirmPasswordInput}
              placeholder="Kata sandi akun Anda"
              visible={showModalPass}
              onToggleVisible={() => setShowModalPass((v) => !v)}
            />

            <TouchableOpacity
              style={[styles.primaryBtn, verifyingBio && styles.btnDisabled]}
              onPress={() => void handleActivateBiometric()}
              disabled={verifyingBio}
              activeOpacity={0.85}
            >
              {verifyingBio ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Fingerprint size={18} color={COLORS.putih} />
                  <Text style={styles.primaryBtnText}>Pindai Sidik Jari & Aktifkan</Text>
                </>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Modal Atur / Ubah PIN Keamanan 6 Digit */}
      <Modal
        visible={pinModalVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setPinModalVisible(false)}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Atur PIN Keamanan (6 Digit)</Text>
              <TouchableOpacity onPress={() => setPinModalVisible(false)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <Text style={styles.modalDesc}>
              Buat PIN 6 angka untuk mengunci aplikasi saat ditutup total atau
              ditinggal lebih dari 3 menit.
            </Text>

            <View style={styles.inputWrap}>
              <TextInput
                style={styles.inputField}
                value={pinInput}
                onChangeText={(t) => setPinInput(t.replace(/\D/g, '').slice(0, 6))}
                placeholder="Masukkan PIN 6 angka"
                placeholderTextColor={COLORS.tintaLembut}
                keyboardType="number-pad"
                secureTextEntry
                maxLength={6}
              />
            </View>

            <View style={styles.inputWrap}>
              <TextInput
                style={styles.inputField}
                value={pinConfirmInput}
                onChangeText={(t) =>
                  setPinConfirmInput(t.replace(/\D/g, '').slice(0, 6))
                }
                placeholder="Ulangi PIN 6 angka"
                placeholderTextColor={COLORS.tintaLembut}
                keyboardType="number-pad"
                secureTextEntry
                maxLength={6}
              />
            </View>

            <TouchableOpacity
              style={[styles.primaryBtn, savingPin && styles.btnDisabled]}
              onPress={() => void handleSavePin()}
              disabled={savingPin}
              activeOpacity={0.85}
            >
              {savingPin ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Lock size={18} color={COLORS.putih} />
                  <Text style={styles.primaryBtnText}>Simpan PIN Keamanan</Text>
                </>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingBottom: 16,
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
  appbarTitle: { color: COLORS.putih, fontSize: 16, fontWeight: '800' },
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11.5, marginTop: 2 },
  appbarBadge: {
    width: 34,
    height: 34,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.12)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  content: { padding: SPACING.md, gap: 14, paddingBottom: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 10,
  },
  cardHeader: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  iconBox: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  titleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 6,
  },
  cardTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  cardSub: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2, lineHeight: 17 },
  statusPill: {
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  statusPillText: { fontSize: 10.5, fontWeight: '800' },
  label: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta, marginTop: 2 },
  inputWrap: {
    height: 46,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    flexDirection: 'row',
    alignItems: 'center',
    paddingLeft: 12,
    paddingRight: 10,
  },
  inputField: {
    flex: 1,
    fontSize: 13,
    color: COLORS.tinta,
    paddingVertical: 0,
  },
  eyeBtn: {
    padding: 4,
    justifyContent: 'center',
    alignItems: 'center',
  },
  hintError: {
    fontSize: 11,
    color: COLORS.bahaya,
    fontWeight: '600',
    marginTop: -4,
  },
  primaryBtn: {
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginTop: 4,
  },
  btnDisabled: { opacity: 0.65 },
  primaryBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '800' },
  revokeAllBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.bahaya100,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
  },
  revokeAllText: { fontSize: 11, fontWeight: '700', color: COLORS.bahaya },
  emptySessionText: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    paddingVertical: 10,
  },
  sessionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
  },
  sessionTitleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  sessionName: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta, flexShrink: 1 },
  currentPill: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 7,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  currentPillText: { fontSize: 10, fontWeight: '800', color: COLORS.hijau800 },
  sessionMeta: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 2 },
  revokeBtn: {
    width: 34,
    height: 34,
    borderRadius: 8,
    backgroundColor: COLORS.bahaya100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.45)',
    justifyContent: 'center',
    padding: SPACING.md,
  },
  modalCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 12,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  modalTitle: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta },
  modalDesc: { fontSize: 12, color: COLORS.tintaLembut, lineHeight: 19 },
  secondaryBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.hijau700,
    backgroundColor: COLORS.hijau50,
  },
  secondaryBtnText: { fontSize: 12.5, fontWeight: '700', color: COLORS.hijau800 },
});
