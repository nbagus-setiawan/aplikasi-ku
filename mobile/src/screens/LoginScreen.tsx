import React, { useEffect, useState } from 'react';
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
import * as LocalAuthentication from 'expo-local-authentication';
import { ArrowRight, Check, Eye, EyeOff, Fingerprint, Lock, Mail } from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import {
  getInstalledAppVersion,
  getReleaseStage,
} from '../hooks/useCekVersiNative';
import { ApiError } from '../services/apiClient';
import {
  getBiometricCredentials,
  getRememberedEmail,
  isBiometricEnabled,
} from '../services/storage';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';

export function LoginScreen() {
  const { login } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [rememberEmail, setRememberEmail] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [biometricReady, setBiometricReady] = useState(false);
  const [biometricLoading, setBiometricLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [focusedField, setFocusedField] = useState<'email' | 'password' | null>(null);

  useEffect(() => {
    void (async () => {
      const saved = await getRememberedEmail();
      if (saved) {
        setEmail(saved);
        setRememberEmail(true);
      }

      if (Platform.OS !== 'web') {
        try {
          const [enabled, creds, hasHw, enrolled] = await Promise.all([
            isBiometricEnabled(),
            getBiometricCredentials(),
            LocalAuthentication.hasHardwareAsync(),
            LocalAuthentication.isEnrolledAsync(),
          ]);
          if (enabled && creds && hasHw && enrolled) {
            setBiometricReady(true);
          }
        } catch {
          // Biometrik tidak tersedia di perangkat/emulator ini
        }
      }
    })();
  }, []);

  const handleSubmit = async () => {
    setErrorMsg(null);
    if (!email.trim() || !password) {
      setErrorMsg('Alamat email dan kata sandi wajib diisi.');
      return;
    }

    setSubmitting(true);
    try {
      await login(email, password, rememberEmail);
    } catch (err) {
      if (err instanceof ApiError) {
        setErrorMsg(err.message);
      } else {
        setErrorMsg('Gagal masuk. Silakan coba beberapa saat lagi.');
      }
    } finally {
      setSubmitting(false);
    }
  };

  const handleBiometricLogin = async () => {
    setErrorMsg(null);
    setBiometricLoading(true);
    try {
      const authRes = await LocalAuthentication.authenticateAsync({
        promptMessage: 'Masuk dengan Sidik Jari',
        cancelLabel: 'Batal',
        fallbackLabel: 'Gunakan Kata Sandi',
        disableDeviceFallback: true,
      });
      if (!authRes.success) {
        return;
      }
      const creds = await getBiometricCredentials();
      if (!creds) {
        setBiometricReady(false);
        setErrorMsg('Kredensial sidik jari tidak ditemukan. Silakan masuk dengan kata sandi.');
        return;
      }
      await login(creds.email, creds.password, true);
    } catch (err) {
      if (err instanceof ApiError) {
        setErrorMsg(err.message);
      } else {
        setErrorMsg('Autentikasi sidik jari gagal atau akun berubah.');
      }
    } finally {
      setBiometricLoading(false);
    }
  };

  return (
    <KeyboardAvoidingView
      style={styles.flex}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView
        style={styles.flex}
        contentContainerStyle={styles.scrollContent}
        keyboardShouldPersistTaps="handled"
      >
        <LinearGradient
          colors={[COLORS.hijau900, COLORS.hijau800, COLORS.hijau700]}
          style={styles.header}
        >
          <View style={styles.ringTopRight} pointerEvents="none" />
          <View style={styles.ringBottomLeft} pointerEvents="none" />
          <View style={styles.logoBadge}>
            <Image
              source={require('../../assets/logo-pesantren.png')}
              style={styles.logoImg}
              resizeMode="contain"
            />
          </View>
          <Text style={styles.heroTitle}>Masuk Panel Sekretariat</Text>
          <Text style={styles.heroSub}>SAP | Sekretariat Al-Falah Putra</Text>
        </LinearGradient>

        <View style={styles.cardWrap}>
          <View style={styles.card}>
            <Text style={styles.cardDesc}>
              Silakan masukkan email dan kata sandi akun sekretaris.
            </Text>

            {errorMsg ? (
              <View style={styles.errorBox}>
                <Text style={styles.errorText}>{errorMsg}</Text>
              </View>
            ) : null}

            <View style={styles.field}>
              <Text style={styles.label}>Alamat Email</Text>
              <View
                style={[
                  styles.inputBox,
                  focusedField === 'email' && styles.inputBoxFocused,
                ]}
              >
                <Mail
                  size={18}
                  color={focusedField === 'email' ? COLORS.hijau800 : COLORS.tintaLembut}
                  strokeWidth={1.8}
                />
                <TextInput
                  style={styles.input}
                  value={email}
                  onChangeText={setEmail}
                  placeholder="sekretaris@alfalahputra.sch.id"
                  placeholderTextColor={COLORS.tintaLembut}
                  keyboardType="email-address"
                  autoCapitalize="none"
                  autoCorrect={false}
                  editable={!submitting && !biometricLoading}
                  onFocus={() => setFocusedField('email')}
                  onBlur={() => setFocusedField((prev) => (prev === 'email' ? null : prev))}
                />
              </View>
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>Kata Sandi</Text>
              <View
                style={[
                  styles.inputBox,
                  focusedField === 'password' && styles.inputBoxFocused,
                ]}
              >
                <Lock
                  size={18}
                  color={focusedField === 'password' ? COLORS.hijau800 : COLORS.tintaLembut}
                  strokeWidth={1.8}
                />
                <TextInput
                  style={styles.input}
                  value={password}
                  onChangeText={setPassword}
                  placeholder="Masukkan kata sandi"
                  placeholderTextColor={COLORS.tintaLembut}
                  secureTextEntry={!showPassword}
                  autoCapitalize="none"
                  editable={!submitting && !biometricLoading}
                  onFocus={() => setFocusedField('password')}
                  onBlur={() => setFocusedField((prev) => (prev === 'password' ? null : prev))}
                />
                <TouchableOpacity
                  onPress={() => setShowPassword((prev) => !prev)}
                  hitSlop={10}
                  disabled={submitting || biometricLoading}
                >
                  {showPassword ? (
                    <EyeOff size={18} color={COLORS.tintaLembut} strokeWidth={1.8} />
                  ) : (
                    <Eye size={18} color={COLORS.tintaLembut} strokeWidth={1.8} />
                  )}
                </TouchableOpacity>
              </View>
            </View>

            <View style={styles.rememberRow}>
              <TouchableOpacity
                style={styles.rememberBtn}
                onPress={() => setRememberEmail((prev) => !prev)}
                activeOpacity={0.75}
                disabled={submitting || biometricLoading}
              >
                <View
                  style={[
                    styles.checkbox,
                    rememberEmail && styles.checkboxChecked,
                  ]}
                >
                  {rememberEmail ? (
                    <Check size={13} color={COLORS.putih} strokeWidth={3} />
                  ) : null}
                </View>
                <Text style={styles.rememberLabel}>Ingat Saya</Text>
              </TouchableOpacity>

              <TouchableOpacity
                onPress={() =>
                  Alert.alert(
                    'Lupa Kata Sandi',
                    'Silakan gunakan tautan "Lupa kata sandi?" di halaman login web atau hubungi pengurus pengelola sistem pondok.'
                  )
                }
              >
                <Text style={styles.forgotText}>Lupa kata sandi?</Text>
              </TouchableOpacity>
            </View>

            <TouchableOpacity
              style={[
                styles.submitBtn,
                (submitting || biometricLoading) && styles.submitBtnDisabled,
              ]}
              onPress={() => void handleSubmit()}
              disabled={submitting || biometricLoading}
              activeOpacity={0.85}
            >
              {submitting ? (
                <>
                  <ActivityIndicator size="small" color={COLORS.putih} />
                  <Text style={styles.submitBtnText}>Memproses...</Text>
                </>
              ) : (
                <>
                  <Text style={styles.submitBtnText}>Masuk ke Panel</Text>
                  <ArrowRight size={18} color={COLORS.putih} strokeWidth={2} />
                </>
              )}
            </TouchableOpacity>

            {biometricReady ? (
              <>
                <View style={styles.dividerRow}>
                  <View style={styles.dividerLine} />
                  <Text style={styles.dividerText}>atau</Text>
                  <View style={styles.dividerLine} />
                </View>

                <TouchableOpacity
                  style={[
                    styles.bioBtn,
                    (biometricLoading || submitting) && styles.submitBtnDisabled,
                  ]}
                  onPress={() => void handleBiometricLogin()}
                  disabled={biometricLoading || submitting}
                  activeOpacity={0.85}
                >
                  {biometricLoading ? (
                    <>
                      <ActivityIndicator size="small" color={COLORS.hijau800} />
                      <Text style={styles.bioBtnText}>Memverifikasi sidik jari...</Text>
                    </>
                  ) : (
                    <>
                      <Fingerprint size={20} color={COLORS.hijau800} strokeWidth={2} />
                      <Text style={styles.bioBtnText}>Masuk dengan Sidik Jari</Text>
                    </>
                  )}
                </TouchableOpacity>
              </>
            ) : null}
          </View>

          <Text style={styles.footerNote}>
            Khusus Pengurus Resmi Pondok Pesantren Al Falah Putra.{'\n'}
            Akun dibuat oleh Admin Super (Sekretaris).
          </Text>

          <View
            style={{
              alignSelf: 'center',
              marginTop: 12,
              flexDirection: 'row',
              alignItems: 'center',
              gap: 6,
              paddingHorizontal: 11,
              paddingVertical: 4,
              borderRadius: RADIUS.full,
              backgroundColor: COLORS.putih,
              borderWidth: 1,
              borderColor: COLORS.garis,
            }}
          >
            <Text
              style={{
                fontSize: 11,
                fontWeight: '700',
                color: COLORS.tintaLembut,
                letterSpacing: 0.3,
              }}
            >
              SAP v{getInstalledAppVersion()}
            </Text>
            {getReleaseStage() ? (
              <View
                style={{
                  backgroundColor: COLORS.emas100,
                  borderWidth: 1,
                  borderColor: '#e7c864',
                  paddingHorizontal: 7,
                  paddingVertical: 1.5,
                  borderRadius: RADIUS.full,
                }}
              >
                <Text
                  style={{
                    fontSize: 9.5,
                    fontWeight: '800',
                    color: COLORS.emas800,
                    letterSpacing: 0.8,
                  }}
                >
                  {getReleaseStage()}
                </Text>
              </View>
            ) : null}
          </View>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  flex: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
  },
  scrollContent: {
    flexGrow: 1,
    paddingBottom: SPACING.xxl,
  },
  header: {
    position: 'relative',
    overflow: 'hidden',
    paddingTop: 58,
    paddingBottom: 62,
    paddingHorizontal: SPACING.md,
    borderBottomLeftRadius: 28,
    borderBottomRightRadius: 28,
    alignItems: 'center',
  },
  ringTopRight: {
    position: 'absolute',
    top: -48,
    right: -42,
    width: 164,
    height: 164,
    borderRadius: 82,
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.16)',
  },
  ringBottomLeft: {
    position: 'absolute',
    bottom: -56,
    left: -46,
    width: 148,
    height: 148,
    borderRadius: 74,
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.16)',
  },
  logoBadge: {
    width: 88,
    height: 88,
    borderRadius: 44,
    backgroundColor: 'rgba(255, 255, 255, 0.14)',
    borderWidth: 2,
    borderColor: COLORS.emas400,
    padding: 12,
    justifyContent: 'center',
    alignItems: 'center',
  },
  logoImg: {
    width: '100%',
    height: '100%',
  },
  heroTitle: {
    color: COLORS.putih,
    fontSize: 19.5,
    fontWeight: '800',
    marginTop: SPACING.md,
    textAlign: 'center',
  },
  heroSub: {
    color: COLORS.hijau100,
    fontSize: 12,
    fontWeight: '600',
    marginTop: 5,
  },
  cardWrap: {
    paddingHorizontal: SPACING.md,
    marginTop: -34,
  },
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.xl,
    padding: SPACING.xl,
    shadowColor: COLORS.hijau800,
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.08,
    shadowRadius: 18,
    elevation: 3,
  },
  cardDesc: {
    fontSize: 12.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    lineHeight: 20,
    marginBottom: SPACING.lg,
  },
  errorBox: {
    backgroundColor: COLORS.bahaya100,
    borderRadius: RADIUS.md,
    padding: SPACING.sm,
    marginBottom: SPACING.md,
  },
  errorText: {
    color: COLORS.bahaya,
    fontSize: 12,
    fontWeight: '600',
    textAlign: 'center',
  },
  field: {
    marginBottom: SPACING.lg,
  },
  label: {
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.tinta,
    marginBottom: SPACING.xs,
  },
  inputBox: {
    height: 50,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.md,
    paddingHorizontal: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: '#f8faf8',
  },
  inputBoxFocused: {
    backgroundColor: COLORS.putih,
    borderColor: COLORS.hijau700,
    borderWidth: 1.5,
  },
  input: {
    flex: 1,
    fontSize: 13,
    color: COLORS.tinta,
  },
  rememberRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: SPACING.xl,
  },
  rememberBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  checkbox: {
    width: 20,
    height: 20,
    borderRadius: 6,
    borderWidth: 1.5,
    borderColor: COLORS.inputBorder,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: COLORS.putih,
  },
  checkboxChecked: {
    backgroundColor: COLORS.hijau800,
    borderColor: COLORS.hijau800,
  },
  rememberLabel: {
    fontSize: 12,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  forgotText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  submitBtn: {
    height: 50,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  submitBtnDisabled: {
    opacity: 0.7,
  },
  submitBtnText: {
    color: COLORS.putih,
    fontSize: 13.5,
    fontWeight: '800',
  },
  dividerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: SPACING.sm,
    marginTop: SPACING.md,
    marginBottom: SPACING.sm,
  },
  dividerLine: {
    flex: 1,
    height: 1,
    backgroundColor: COLORS.garis,
  },
  dividerText: {
    fontSize: 12,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  bioBtn: {
    height: 48,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.hijau300,
    backgroundColor: COLORS.hijau50,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  bioBtnText: {
    color: COLORS.hijau800,
    fontSize: 13.5,
    fontWeight: '800',
  },
  footerNote: {
    textAlign: 'center',
    marginTop: SPACING.xl,
    fontSize: 12,
    lineHeight: 20,
    color: COLORS.tintaLembut,
  },
});
