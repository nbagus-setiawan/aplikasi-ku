import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  BackHandler,
  Image,
  Modal,
  StyleSheet,
  TouchableOpacity,
  View,
  useWindowDimensions,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import * as LocalAuthentication from 'expo-local-authentication';
import { Delete, Fingerprint, Lock, LogOut } from 'lucide-react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import {
  clearPinLockState,
  getPinLockState,
  isBiometricEnabled,
  savePinLockState,
} from '../services/storage';
import { COLORS, RADIUS } from '../theme/tokens';

const KEYPAD_ROWS = [
  ['1', '2', '3'],
  ['4', '5', '6'],
  ['7', '8', '9'],
];

export function AppLockScreen() {
  const insets = useSafeAreaInsets();
  const { width: screenWidth, height: screenHeight } = useWindowDimensions();
  const { user, setUser, unlockApp, logout, setAuthenticatingBiometric } = useAuth();

  const keypadButtonSize = Math.min(screenWidth * 0.167, 76);
  const keypadColumnGap = Math.min(screenWidth * 0.118, 54);
  const headerOffset = Math.min(screenHeight * 0.018, 16);
  const pinPromptOffset = Math.min(screenHeight * 0.018, 16);

  const [loadingConfig, setLoadingConfig] = useState(true);
  const pinActive = Boolean(user?.has_app_pin);
  const [bioActive, setBioActive] = useState(false);
  const [pin, setPin] = useState('');
  const [errorMsg, setErrorMsg] = useState('');
  const [verifyingBio, setVerifyingBio] = useState(false);
  const [verifyingPin, setVerifyingPin] = useState(false);
  const [failedPinAttempts, setFailedPinAttempts] = useState(0);
  const [lockUntil, setLockUntil] = useState<number | null>(null);
  const [lockClock, setLockClock] = useState(Date.now());
  const [recoveryVisible, setRecoveryVisible] = useState(false);
  const [recoveryPassword, setRecoveryPassword] = useState('');
  const [newPin, setNewPin] = useState('');
  const [confirmNewPin, setConfirmNewPin] = useState('');
  const [recoveryError, setRecoveryError] = useState('');
  const [savingNewPin, setSavingNewPin] = useState(false);
  const lockSeconds = lockUntil
    ? Math.max(0, Math.ceil((lockUntil - lockClock) / 1000))
    : 0;
  const keypadDisabled = verifyingPin || lockSeconds > 0;

  const triggerBiometric = useCallback(async () => {
    if (verifyingBio || verifyingPin) return;
    setVerifyingBio(true);
    setAuthenticatingBiometric(true);
    setErrorMsg('');
    try {
      const authRes = await LocalAuthentication.authenticateAsync({
        promptMessage: 'Buka Kunci SAP',
        promptSubtitle: 'Verifikasi sidik jari untuk melanjutkan',
        cancelLabel: 'Batal',
        fallbackLabel: 'Gunakan PIN/Pola HP',
      });
      if (authRes.success) {
        unlockApp();
      } else if (!pinActive) {
        setErrorMsg('Verifikasi sidik jari dibatalkan. Ketuk tombol di bawah untuk coba lagi.');
      }
    } catch {
      setErrorMsg('Gagal membaca sensor sidik jari. Silakan coba lagi.');
    } finally {
      setAuthenticatingBiometric(false);
      setVerifyingBio(false);
    }
  }, [pinActive, setAuthenticatingBiometric, unlockApp, verifyingBio, verifyingPin]);

  useEffect(() => {
    const sub = BackHandler.addEventListener('hardwareBackPress', () => true);
    return () => sub.remove();
  }, []);

  useEffect(() => {
    if (lockUntil === null) return;

    const updateCountdown = () => {
      const remaining = Math.max(
        0,
        Math.ceil((lockUntil - Date.now()) / 1000)
      );
      setLockClock(Date.now());
      if (remaining === 0) {
        setLockUntil(null);
        setErrorMsg('');
        void savePinLockState(failedPinAttempts, null);
      }
    };

    updateCountdown();
    const timer = setInterval(updateCountdown, 1000);
    return () => clearInterval(timer);
  }, [lockUntil, failedPinAttempts]);

  useEffect(() => {
    let active = true;
    void (async () => {
      try {
        const [bioOn, hasHw, enrolled, pinState] = await Promise.all([
          isBiometricEnabled(),
          LocalAuthentication.hasHardwareAsync(),
          LocalAuthentication.isEnrolledAsync(),
          getPinLockState(),
        ]);
        const canBio = bioOn && hasHw && enrolled;
        if (!active) return;

        setBioActive(canBio);
        if (pinState.failedAttempts > 0) {
          setFailedPinAttempts(pinState.failedAttempts);
        }
        if (pinState.lockUntil && pinState.lockUntil > Date.now()) {
          setLockUntil(pinState.lockUntil);
          setLockClock(Date.now());
          setErrorMsg('Terlalu banyak percobaan PIN. Silakan tunggu sebelum mencoba lagi.');
        }

        // Jika tidak ada kunci yang aktif, langsung buka
        if (!pinActive && !canBio) {
          unlockApp();
          return;
        }

        setLoadingConfig(false);

        if (canBio) {
          setTimeout(() => {
            if (active) {
              void triggerBiometric();
            }
          }, 250);
        }
      } catch {
        if (active) {
          setLoadingConfig(false);
        }
      }
    })();

    return () => {
      active = false;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const handleDigitPress = (digit: string) => {
    if (keypadDisabled || pin.length >= 6) return;
    const next = pin + digit;
    setPin(next);
    setErrorMsg('');

    if (next.length === 6) {
      setVerifyingPin(true);
      void (async () => {
        try {
          await apiRequest('/auth/verify-pin', {
            method: 'POST',
            body: { pin: next },
          });
          setFailedPinAttempts(0);
          setLockUntil(null);
          void clearPinLockState();
          unlockApp();
        } catch (err) {
          const incorrectPin =
            err instanceof ApiError &&
            err.status === 422 &&
            err.errors?.pin?.some((message) => message === 'PIN tidak sesuai.');
          const rateLimited = err instanceof ApiError && err.status === 429;

          if (incorrectPin || rateLimited) {
            const attempts = Math.max(failedPinAttempts + 1, rateLimited ? 3 : 0);
            setFailedPinAttempts(attempts);
            setErrorMsg(
              rateLimited
                ? 'Terlalu banyak percobaan PIN. Silakan tunggu beberapa saat.'
                : err.message
            );
            let nextLockUntil = lockUntil;
            if (attempts >= 3) {
              const lockDurationSeconds = 60 + (attempts - 3) * 15;
              nextLockUntil = Date.now() + lockDurationSeconds * 1000;
              setLockUntil(nextLockUntil);
              setLockClock(Date.now());
            }
            void savePinLockState(attempts, nextLockUntil);
          } else {
            setErrorMsg(
              err instanceof ApiError
                ? err.message
                : 'Gagal memeriksa PIN ke server. Periksa koneksi internet Anda.'
            );
          }
          setPin('');
        } finally {
          setVerifyingPin(false);
        }
      })();
    }
  };

  const handleBackspace = () => {
    if (keypadDisabled) return;
    setErrorMsg('');
    setPin((prev) => prev.slice(0, -1));
  };

  const handleLogoutConfirm = () => {
    Alert.alert(
      'Ganti Akun?',
      'Sesi akun saat ini akan diakhiri dan Anda akan kembali ke halaman masuk.',
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ganti Akun',
          style: 'destructive',
          onPress: () => {
            void clearPinLockState();
            void logout();
          },
        },
      ]
    );
  };

  const openPinRecovery = () => {
    setRecoveryPassword('');
    setNewPin('');
    setConfirmNewPin('');
    setRecoveryError('');
    setRecoveryVisible(true);
  };

  const closePinRecovery = () => {
    if (savingNewPin) return;
    setRecoveryVisible(false);
    setRecoveryPassword('');
    setNewPin('');
    setConfirmNewPin('');
    setRecoveryError('');
  };

  const handleRecoverPin = async () => {
    if (!recoveryPassword) {
      setRecoveryError('Masukkan kata sandi akun untuk melanjutkan.');
      return;
    }
    if (!/^\d{6}$/.test(newPin)) {
      setRecoveryError('PIN baru harus terdiri dari tepat 6 angka.');
      return;
    }
    if (newPin !== confirmNewPin) {
      setRecoveryError('Konfirmasi PIN baru tidak sama.');
      return;
    }

    setSavingNewPin(true);
    setRecoveryError('');
    try {
      await apiRequest('/auth/verify-password', {
        method: 'POST',
        body: { password: recoveryPassword },
      });

      const res = await apiRequest<{ message: string; user: NonNullable<typeof user> }>(
        '/auth/pin',
        {
          method: 'PUT',
          body: {
            pin: newPin,
            pin_confirmation: confirmNewPin,
          },
        }
      );

      setUser(res.user);
      setRecoveryVisible(false);
      setRecoveryPassword('');
      setNewPin('');
      setConfirmNewPin('');
      setFailedPinAttempts(0);
      setLockUntil(null);
      void clearPinLockState();
      unlockApp();
      Alert.alert('PIN Berhasil Diperbarui', 'PIN baru Anda sudah aktif.');
    } catch (err) {
      setRecoveryError(
        err instanceof ApiError
          ? err.message
          : 'PIN belum dapat diperbarui. Periksa koneksi internet lalu coba lagi.'
      );
    } finally {
      setSavingNewPin(false);
    }
  };

  return (
    <LinearGradient
      colors={[COLORS.hijau900, COLORS.hijau800, COLORS.hijau700]}
      style={[
        styles.container,
        {
          paddingTop: Math.max(insets.top + 38, 54) + headerOffset,
          paddingBottom: Math.max(insets.bottom + 16, 24),
        },
      ]}
    >
      <View style={styles.ringTopRight} pointerEvents="none" />
      <View style={styles.ringBottomLeft} pointerEvents="none" />
      <View style={styles.headerBlock}>
        <View style={styles.logoWrap}>
          <Image
            source={require('../../assets/logo-pesantren.png')}
            style={styles.logoImg}
            resizeMode="contain"
          />
        </View>
        <View style={styles.lockBadge}>
          <Lock size={13} color={COLORS.emas400} />
          <Text style={styles.lockBadgeText}>Kunci Keamanan Aplikasi</Text>
        </View>
        <Text style={styles.welcomeText}>Selamat datang kembali,</Text>
        <Text style={styles.userName} numberOfLines={1}>
          {user?.name?.trim() || 'Pengguna SAP'}
        </Text>
        {user?.jabatan_tampil ? (
          <View style={styles.userRolePill}>
            <Text style={styles.userRole} numberOfLines={1}>
              {user.jabatan_tampil}
            </Text>
          </View>
        ) : null}
      </View>

      {loadingConfig ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.emas400} />
        </View>
      ) : (
        <View style={[styles.bodyBlock, !pinActive && styles.bioBodyBlock]}>
          {pinActive ? (
            <View
              style={[
                styles.pinSection,
                { paddingTop: 22 + pinPromptOffset },
              ]}
            >
              <View style={styles.pinPromptGroup}>
                <View style={styles.dotsRow}>
                  {[0, 1, 2, 3, 4, 5].map((idx) => {
                    const filled = idx < pin.length;
                    return (
                      <View
                        key={idx}
                        style={[styles.dot, filled && styles.dotFilled]}
                      />
                    );
                  })}
                </View>
                <Text style={styles.promptText}>Masukkan PIN 6 Digit</Text>

                {lockSeconds > 0 ? (
                  <Text style={styles.errorText}>
                    Terlalu banyak percobaan. Coba lagi dalam{' '}
                    {`${Math.floor(lockSeconds / 60)
                      .toString()
                      .padStart(2, '0')}:${(lockSeconds % 60)
                      .toString()
                      .padStart(2, '0')}`}
                    .
                  </Text>
                ) : verifyingPin ? (
                  <Text style={[styles.errorText, { color: COLORS.emas400 }]}>
                    Memverifikasi PIN...
                  </Text>
                ) : errorMsg ? (
                  <Text style={styles.errorText}>{errorMsg}</Text>
                ) : (
                  <View style={{ height: 18 }} />
                )}
              </View>

              <View style={styles.keypadActionsGroup}>
                <View style={styles.keypad}>
                  {KEYPAD_ROWS.map((row, rIdx) => (
                    <View
                      key={rIdx}
                      style={[styles.keyRow, { gap: keypadColumnGap }]}
                    >
                      {row.map((digit) => (
                        <TouchableOpacity
                          key={digit}
                          style={[
                            styles.keyBtn,
                            {
                              width: keypadButtonSize,
                              height: keypadButtonSize,
                              borderRadius: keypadButtonSize / 2,
                            },
                            keypadDisabled && styles.keyBtnDisabled,
                          ]}
                          activeOpacity={0.7}
                          onPress={() => handleDigitPress(digit)}
                          disabled={keypadDisabled}
                        >
                          <Text style={styles.keyText}>{digit}</Text>
                        </TouchableOpacity>
                      ))}
                    </View>
                  ))}
                  <View
                    style={[styles.keyRow, { gap: keypadColumnGap }]}
                  >
                    {bioActive ? (
                      <TouchableOpacity
                        style={[
                          styles.keyBtn,
                          styles.keyBtnBio,
                          {
                            width: keypadButtonSize,
                            height: keypadButtonSize,
                            borderRadius: keypadButtonSize / 2,
                          },
                        ]}
                        activeOpacity={0.7}
                        onPress={() => void triggerBiometric()}
                        disabled={verifyingBio}
                      >
                        <Fingerprint size={26} color={COLORS.emas400} />
                      </TouchableOpacity>
                    ) : (
                      <View
                        style={[
                          styles.keySpacer,
                          {
                            width: keypadButtonSize,
                            height: keypadButtonSize,
                          },
                        ]}
                      />
                    )}

                    <TouchableOpacity
                      style={[
                        styles.keyBtn,
                        {
                          width: keypadButtonSize,
                          height: keypadButtonSize,
                          borderRadius: keypadButtonSize / 2,
                        },
                        keypadDisabled && styles.keyBtnDisabled,
                      ]}
                      activeOpacity={0.7}
                      onPress={() => handleDigitPress('0')}
                      disabled={keypadDisabled}
                    >
                      <Text style={styles.keyText}>0</Text>
                    </TouchableOpacity>

                    <TouchableOpacity
                      style={[
                        styles.keyBtn,
                        styles.keyBtnGhost,
                        {
                          width: keypadButtonSize,
                          height: keypadButtonSize,
                          borderRadius: keypadButtonSize / 2,
                        },
                        keypadDisabled && styles.keyBtnDisabled,
                      ]}
                      activeOpacity={0.7}
                      onPress={handleBackspace}
                      disabled={keypadDisabled}
                    >
                      <Delete size={22} color={COLORS.putih} />
                    </TouchableOpacity>
                  </View>
                </View>

                <View style={styles.accountActions}>
                  <TouchableOpacity
                    style={styles.accountAction}
                    onPress={handleLogoutConfirm}
                    activeOpacity={0.75}
                    accessibilityRole="button"
                  >
                    <LogOut size={15} color={COLORS.emas400} />
                    <Text style={styles.accountActionText}>Ganti Akun</Text>
                  </TouchableOpacity>
                  <View style={styles.actionDivider} />
                  <TouchableOpacity
                    style={styles.accountAction}
                    onPress={openPinRecovery}
                    activeOpacity={0.75}
                    accessibilityRole="button"
                  >
                    <Lock size={15} color={COLORS.emas400} />
                    <Text style={styles.accountActionText}>Lupa PIN?</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </View>
          ) : (
            <View style={styles.bioOnlySection}>
              <TouchableOpacity
                style={styles.bioBigBtn}
                activeOpacity={0.85}
                onPress={() => void triggerBiometric()}
                disabled={verifyingBio}
              >
                {verifyingBio ? (
                  <ActivityIndicator size="large" color={COLORS.hijau900} />
                ) : (
                  <Fingerprint size={42} color={COLORS.hijau900} />
                )}
              </TouchableOpacity>
              <Text style={styles.promptText}>
                Tempelkan Sidik Jari untuk Membuka
              </Text>
              {errorMsg ? (
                <Text style={styles.errorText}>{errorMsg}</Text>
              ) : null}
              <TouchableOpacity
                style={styles.retryBioBtn}
                onPress={() => void triggerBiometric()}
                disabled={verifyingBio}
              >
                <Text style={styles.retryBioText}>
                  {verifyingBio ? 'Memindai...' : 'Buka dengan Sidik Jari'}
                </Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={{
                  flexDirection: 'row',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: 7,
                  paddingVertical: 10,
                  paddingHorizontal: 16,
                  marginTop: 4,
                }}
                onPress={handleLogoutConfirm}
                activeOpacity={0.75}
                accessibilityRole="button"
              >
                <LogOut size={15} color="rgba(255,255,255,0.88)" />
                <Text style={styles.accountActionText}>Ganti Akun</Text>
              </TouchableOpacity>
            </View>
          )}
        </View>
      )}

      <Modal
        visible={recoveryVisible}
        transparent
        animationType="fade"
        onRequestClose={closePinRecovery}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.recoveryCard}>
            <Text style={styles.recoveryTitle}>Pulihkan PIN</Text>
            <Text style={styles.recoveryDescription}>
              Verifikasi kata sandi akun, lalu buat PIN baru.
            </Text>

            <TextInput
              style={styles.recoveryInput}
              value={recoveryPassword}
              onChangeText={setRecoveryPassword}
              placeholder="Kata sandi akun"
              placeholderTextColor={COLORS.tintaLembut}
              secureTextEntry
              autoCapitalize="none"
              autoCorrect={false}
              textContentType="password"
              editable={!savingNewPin}
            />
            <TextInput
              style={styles.recoveryInput}
              value={newPin}
              onChangeText={(value) => {
                setNewPin(value.replace(/\D/g, '').slice(0, 6));
                setRecoveryError('');
              }}
              placeholder="PIN baru (6 angka)"
              placeholderTextColor={COLORS.tintaLembut}
              keyboardType="number-pad"
              secureTextEntry
              maxLength={6}
              editable={!savingNewPin}
            />
            <TextInput
              style={styles.recoveryInput}
              value={confirmNewPin}
              onChangeText={(value) => {
                setConfirmNewPin(value.replace(/\D/g, '').slice(0, 6));
                setRecoveryError('');
              }}
              placeholder="Konfirmasi PIN baru"
              placeholderTextColor={COLORS.tintaLembut}
              keyboardType="number-pad"
              secureTextEntry
              maxLength={6}
              editable={!savingNewPin}
            />

            {recoveryError ? (
              <Text style={styles.recoveryError}>{recoveryError}</Text>
            ) : null}

            <TouchableOpacity
              style={[styles.savePinButton, savingNewPin && styles.disabledButton]}
              onPress={() => void handleRecoverPin()}
              disabled={savingNewPin}
              activeOpacity={0.85}
            >
              {savingNewPin ? (
                <View style={styles.savePinLoadingRow}>
                  <ActivityIndicator size="small" color={COLORS.putih} />
                  <Text style={styles.savePinButtonText}>Menyimpan PIN...</Text>
                </View>
              ) : (
                <Text style={styles.savePinButtonText}>Simpan PIN Baru</Text>
              )}
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.cancelRecoveryButton}
              onPress={closePinRecovery}
              disabled={savingNewPin}
              activeOpacity={0.75}
            >
              <Text style={styles.cancelRecoveryText}>Batal</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 20,
    overflow: 'hidden',
  },
  ringTopRight: {
    position: 'absolute',
    top: -80,
    right: -80,
    width: 240,
    height: 240,
    borderRadius: 120,
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.16)',
  },
  ringBottomLeft: {
    position: 'absolute',
    bottom: -100,
    left: -90,
    width: 260,
    height: 260,
    borderRadius: 130,
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.16)',
  },
  headerBlock: {
    alignItems: 'center',
    width: '100%',
    gap: 5,
  },
  logoWrap: {
    width: 72,
    height: 72,
    borderRadius: 36,
    backgroundColor: 'rgba(255, 255, 255, 0.14)',
    borderWidth: 2,
    borderColor: COLORS.emas400,
    padding: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 3,
  },
  logoImg: {
    width: '100%',
    height: '100%',
  },
  lockBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 5,
    borderRadius: 999,
    backgroundColor: 'rgba(0, 0, 0, 0.24)',
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.28)',
    marginBottom: 2,
  },
  lockBadgeText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.emas400,
  },
  userName: {
    fontSize: 18,
    fontWeight: '800',
    color: COLORS.putih,
    textAlign: 'center',
  },
  welcomeText: {
    fontSize: 13,
    fontWeight: '600',
    color: 'rgba(255,255,255,0.82)',
    textAlign: 'center',
    marginTop: 1,
  },
  userRolePill: {
    backgroundColor: 'rgba(255, 255, 255, 0.10)',
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.24)',
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
    marginTop: 2,
  },
  userRole: {
    fontSize: 12.5,
    fontWeight: '600',
    color: COLORS.emas100,
    textAlign: 'center',
  },
  centerBox: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  bodyBlock: {
    flex: 1,
    width: '100%',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 0,
  },
  bioBodyBlock: {
    justifyContent: 'center',
  },
  pinSection: {
    flex: 1,
    width: '100%',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 22,
  },
  pinPromptGroup: {
    alignItems: 'center',
    gap: 12,
  },
  keypadActionsGroup: {
    alignItems: 'center',
  },
  accountActions: {
    width: '100%',
    minHeight: 48,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 2,
  },
  accountAction: {
    minHeight: 44,
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    paddingHorizontal: 8,
  },
  accountActionText: {
    color: COLORS.putih,
    fontSize: 13,
    fontWeight: '700',
  },
  actionDivider: {
    width: 1,
    height: 22,
    backgroundColor: 'rgba(255,255,255,0.24)',
  },
  promptText: {
    fontSize: 14,
    fontWeight: '700',
    color: 'rgba(255,255,255,0.88)',
    textAlign: 'center',
    marginBottom: 0,
  },
  dotsRow: {
    flexDirection: 'row',
    gap: 17,
  },
  dot: {
    width: 15,
    height: 15,
    borderRadius: 8,
    borderWidth: 2,
    borderColor: 'rgba(255,255,255,0.65)',
    backgroundColor: 'transparent',
  },
  dotFilled: {
    backgroundColor: COLORS.emas400,
    borderColor: COLORS.emas400,
  },
  errorText: {
    fontSize: 12.5,
    fontWeight: '700',
    color: '#fecaca',
    textAlign: 'center',
    marginBottom: 0,
    minHeight: 18,
  },
  keypad: {
    marginTop: 0,
    marginBottom: 28,
    gap: 16,
  },
  keyRow: {
    flexDirection: 'row',
    gap: 28,
    justifyContent: 'center',
  },
  keyBtn: {
    width: 60,
    height: 60,
    borderRadius: 30,
    backgroundColor: 'rgba(255, 255, 255, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.20)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  keyBtnBio: {
    backgroundColor: 'rgba(242, 193, 78, 0.16)',
    borderColor: 'rgba(242, 193, 78, 0.45)',
  },
  keyBtnGhost: {
    backgroundColor: 'transparent',
    borderColor: 'transparent',
  },
  keyBtnDisabled: {
    opacity: 0.45,
  },
  keySpacer: {
    width: 60,
    height: 60,
  },
  keyText: {
    fontSize: 22,
    fontWeight: '700',
    color: COLORS.putih,
  },
  bioOnlySection: {
    alignItems: 'center',
    gap: 12,
    paddingVertical: 10,
  },
  bioBigBtn: {
    width: 78,
    height: 78,
    borderRadius: 39,
    backgroundColor: COLORS.emas400,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 4,
  },
  retryBioBtn: {
    paddingHorizontal: 22,
    paddingVertical: 12,
    borderRadius: RADIUS.lg,
    backgroundColor: 'rgba(255,255,255,0.16)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.28)',
  },
  retryBioText: {
    fontSize: 14,
    fontWeight: '700',
    color: COLORS.putih,
  },
  modalOverlay: {
    flex: 1,
    justifyContent: 'center',
    padding: 20,
    backgroundColor: 'rgba(0,0,0,0.48)',
  },
  recoveryCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.xl,
    padding: 20,
    gap: 12,
  },
  recoveryTitle: {
    color: COLORS.hijau900,
    fontSize: 18,
    fontWeight: '800',
  },
  recoveryDescription: {
    color: COLORS.tintaLembut,
    fontSize: 12.5,
    lineHeight: 18,
    marginTop: -7,
    marginBottom: 2,
  },
  recoveryInput: {
    height: 48,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    color: COLORS.tinta,
    fontSize: 14,
  },
  recoveryError: {
    color: COLORS.bahaya,
    fontSize: 12,
    lineHeight: 17,
  },
  savePinButton: {
    minHeight: 48,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    marginTop: 2,
  },
  savePinLoadingRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  disabledButton: {
    opacity: 0.65,
  },
  savePinButtonText: {
    color: COLORS.putih,
    fontSize: 13.5,
    fontWeight: '800',
  },
  cancelRecoveryButton: {
    minHeight: 40,
    alignItems: 'center',
    justifyContent: 'center',
  },
  cancelRecoveryText: {
    color: COLORS.tintaLembut,
    fontSize: 13,
    fontWeight: '700',
  },
});
