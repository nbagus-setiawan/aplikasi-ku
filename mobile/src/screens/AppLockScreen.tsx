import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  BackHandler,
  Image,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import * as LocalAuthentication from 'expo-local-authentication';
import { Delete, Fingerprint, Lock, LogOut } from 'lucide-react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import { isBiometricEnabled } from '../services/storage';
import { COLORS, RADIUS } from '../theme/tokens';

const KEYPAD_ROWS = [
  ['1', '2', '3'],
  ['4', '5', '6'],
  ['7', '8', '9'],
];

export function AppLockScreen() {
  const insets = useSafeAreaInsets();
  const { user, unlockApp, logout, setAuthenticatingBiometric } = useAuth();

  const [loadingConfig, setLoadingConfig] = useState(true);
  const pinActive = Boolean(user?.has_app_pin);
  const [bioActive, setBioActive] = useState(false);
  const [pin, setPin] = useState('');
  const [errorMsg, setErrorMsg] = useState('');
  const [verifyingBio, setVerifyingBio] = useState(false);
  const [verifyingPin, setVerifyingPin] = useState(false);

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
    let active = true;
    void (async () => {
      try {
        const [bioOn, hasHw, enrolled] = await Promise.all([
          isBiometricEnabled(),
          LocalAuthentication.hasHardwareAsync(),
          LocalAuthentication.isEnrolledAsync(),
        ]);
        const canBio = bioOn && hasHw && enrolled;
        if (!active) return;

        setBioActive(canBio);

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
    if (verifyingPin || pin.length >= 6) return;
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
          unlockApp();
        } catch (err) {
          setErrorMsg(
            err instanceof ApiError
              ? err.message
              : 'Gagal memeriksa PIN ke server. Periksa koneksi internet Anda.'
          );
          setPin('');
        } finally {
          setVerifyingPin(false);
        }
      })();
    }
  };

  const handleBackspace = () => {
    if (verifyingPin) return;
    setErrorMsg('');
    setPin((prev) => prev.slice(0, -1));
  };

  const handleLogoutConfirm = () => {
    Alert.alert(
      'Keluar dari Akun?',
      'Anda akan keluar dari sesi saat ini dan harus masuk ulang menggunakan email dan kata sandi.',
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Keluar',
          style: 'destructive',
          onPress: () => {
            void logout();
          },
        },
      ]
    );
  };

  return (
    <LinearGradient
      colors={[COLORS.hijau800, COLORS.hijau900]}
      style={[
        styles.container,
        {
          paddingTop: Math.max(insets.top + 16, 32),
          paddingBottom: Math.max(insets.bottom + 16, 24),
        },
      ]}
    >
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
          <Text style={styles.userRole} numberOfLines={1}>
            {user.jabatan_tampil}
          </Text>
        ) : null}
      </View>

      {loadingConfig ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.emas400} />
        </View>
      ) : (
        <View style={[styles.bodyBlock, !pinActive && styles.bioBodyBlock]}>
          {pinActive ? (
            <View style={styles.pinSection}>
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

              {verifyingPin ? (
                <Text style={[styles.errorText, { color: COLORS.emas400 }]}>
                  Memverifikasi PIN...
                </Text>
              ) : errorMsg ? (
                <Text style={styles.errorText}>{errorMsg}</Text>
              ) : (
                <View style={{ height: 18 }} />
              )}

              <View style={styles.keypad}>
                {KEYPAD_ROWS.map((row, rIdx) => (
                  <View key={rIdx} style={styles.keyRow}>
                    {row.map((digit) => (
                      <TouchableOpacity
                        key={digit}
                        style={styles.keyBtn}
                        activeOpacity={0.7}
                        onPress={() => handleDigitPress(digit)}
                      >
                        <Text style={styles.keyText}>{digit}</Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                ))}
                <View style={styles.keyRow}>
                  {bioActive ? (
                    <TouchableOpacity
                      style={[styles.keyBtn, styles.keyBtnBio]}
                      activeOpacity={0.7}
                      onPress={() => void triggerBiometric()}
                      disabled={verifyingBio}
                    >
                      <Fingerprint size={26} color={COLORS.emas400} />
                    </TouchableOpacity>
                  ) : (
                    <View style={styles.keySpacer} />
                  )}

                  <TouchableOpacity
                    style={styles.keyBtn}
                    activeOpacity={0.7}
                    onPress={() => handleDigitPress('0')}
                  >
                    <Text style={styles.keyText}>0</Text>
                  </TouchableOpacity>

                  <TouchableOpacity
                    style={[styles.keyBtn, styles.keyBtnGhost]}
                    activeOpacity={0.7}
                    onPress={handleBackspace}
                  >
                    <Delete size={22} color={COLORS.putih} />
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
            </View>
          )}
        </View>
      )}

      <TouchableOpacity
        style={styles.logoutBtn}
        onPress={handleLogoutConfirm}
        activeOpacity={0.8}
      >
        <LogOut size={16} color="rgba(255,255,255,0.85)" />
        <Text style={styles.logoutText}>Keluar / Login Ulang</Text>
      </TouchableOpacity>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 20,
  },
  headerBlock: {
    alignItems: 'center',
    width: '100%',
    gap: 5,
  },
  logoWrap: {
    width: 54,
    height: 54,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.2)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 3,
  },
  logoImg: {
    width: 50,
    height: 50,
  },
  lockBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 5,
    borderRadius: 999,
    backgroundColor: 'rgba(0,0,0,0.22)',
    marginBottom: 2,
  },
  lockBadgeText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.emas400,
  },
  userName: {
    fontSize: 20,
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
  userRole: {
    fontSize: 12.5,
    fontWeight: '600',
    color: 'rgba(255,255,255,0.78)',
    marginTop: 2,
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
    paddingTop: 22,
  },
  bioBodyBlock: {
    justifyContent: 'center',
  },
  pinSection: {
    width: '100%',
    alignItems: 'center',
    gap: 12,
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
    gap: 15,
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
    marginTop: 24,
    marginBottom: 14,
    gap: 16,
  },
  keyRow: {
    flexDirection: 'row',
    gap: 24,
    justifyContent: 'center',
  },
  keyBtn: {
    width: 60,
    height: 60,
    borderRadius: 30,
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.16)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  keyBtnBio: {
    backgroundColor: 'rgba(250, 204, 21, 0.14)',
    borderColor: 'rgba(250, 204, 21, 0.4)',
  },
  keyBtnGhost: {
    backgroundColor: 'transparent',
    borderColor: 'transparent',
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
  logoutBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
  },
  logoutText: {
    fontSize: 13.5,
    fontWeight: '700',
    color: 'rgba(255,255,255,0.85)',
  },
});
