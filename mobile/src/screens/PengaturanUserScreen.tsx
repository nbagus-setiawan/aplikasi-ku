import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Platform,
  ScrollView,
  StyleSheet,
  Switch,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import * as Updates from 'expo-updates';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  Bell,
  ChevronRight,
  Database,
  Edit3,
  Fingerprint,
  HelpCircle,
  Info,
  LogOut,
  RefreshCw,
  Settings,
  Shield,
  User as UserIcon,
  Users,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import {
  fetchVersiNativeStatus,
  getFormattedAppVersion,
  getInstalledAppVersion,
  getReleaseStage,
  refreshUpdateBadgeStatus,
  setNativeUpdateStatus,
  setOtaUpdateAvailable,
  tampilkanDialogVersiNative,
  useUpdateBadgeState,
} from '../hooks/useCekVersiNative';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { User } from '../types/api';

export function PengaturanUserScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user, setUser, logout, unreadBantuan } = useAuth();
  const updateBadge = useUpdateBadgeState();
  const [togglingPopup, setTogglingPopup] = useState(false);
  const [checkingUpdate, setCheckingUpdate] = useState(false);

  const isAdminSuper = user?.role === 'admin_super';
  const appVersion = getInstalledAppVersion();
  const releaseStage = getReleaseStage();
  const formattedVersion = getFormattedAppVersion(true);

  useFocusEffect(
    useCallback(() => {
      void refreshUpdateBadgeStatus();
    }, [])
  );

  const handleCheckUpdate = async () => {
    if (checkingUpdate) return;
    setCheckingUpdate(true);
    try {
      const status = await fetchVersiNativeStatus();
      if (status?.adaUpdate) {
        setNativeUpdateStatus(status);
        tampilkanDialogVersiNative(status);
        return;
      }
      setNativeUpdateStatus(null);

      if (!__DEV__ && Updates.isEnabled) {
        try {
          const otaRes = await Updates.checkForUpdateAsync();
          if (otaRes.isAvailable) {
            setOtaUpdateAvailable(true);
            Alert.alert(
              'Pembaruan Ringan Tersedia',
              'Tersedia pembaruan tampilan/fitur terbaru. Unduh dan terapkan sekarang?',
              [
                { text: 'Nanti', style: 'cancel' },
                {
                  text: 'Perbarui Sekarang',
                  onPress: () => {
                    void (async () => {
                      try {
                        await Updates.fetchUpdateAsync();
                        setOtaUpdateAvailable(false);
                        await Updates.reloadAsync();
                      } catch {
                        Alert.alert('Gagal', 'Gagal mengunduh pembaruan aplikasi.');
                      }
                    })();
                  },
                },
              ]
            );
            return;
          }
          setOtaUpdateAvailable(false);
        } catch {
          // Abaikan error cek OTA dan lanjutkan info versi terbaru
        }
      }

      Alert.alert(
        'Sudah Versi Terbaru',
        `Aplikasi SAP Anda sudah menggunakan versi terbaru (${formattedVersion}).`
      );
    } catch {
      Alert.alert(
        'Gagal Memeriksa',
        'Tidak dapat terhubung ke server untuk memeriksa pembaruan. Periksa koneksi internet Anda.'
      );
    } finally {
      setCheckingUpdate(false);
    }
  };

  const handleTogglePopup = async (val: boolean) => {
    if (!user) return;
    setTogglingPopup(true);
    try {
      const res = await apiRequest<{ user: User }>('/auth/profile', {
        method: 'PUT',
        body: {
          name: user.name,
          email: user.email,
          jabatan_tampil: user.jabatan_tampil,
          notifikasi_popup: val,
        },
      });
      setUser(res.user);
    } catch (err: any) {
      Alert.alert(
        'Gagal',
        err?.message || 'Tidak dapat mengubah preferensi notifikasi.'
      );
    } finally {
      setTogglingPopup(false);
    }
  };

  const handleLogout = () => {
    Alert.alert('Keluar Aplikasi', 'Yakin ingin keluar dari sesi akun Anda?', [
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

  const openBantuan = () => {
    navigation.navigate('BantuanAdminThreads');
  };

  return (
    <View style={styles.container}>
      {/* Header Gradien Zamrud */}
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[
          styles.headerGradient,
          { paddingTop: Math.max(insets.top + 8, 36) },
        ]}
      >
        <View style={styles.decorCircle1} />
        <View style={styles.decorCircle2} />

        <View style={styles.headerTopRow}>
          <View style={styles.headerBadge}>
            <Settings size={19} color={COLORS.emas400} strokeWidth={2.2} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.headerTitle}>Pengaturan</Text>
            <Text style={styles.headerSub}>
              Profil akun, keamanan, notifikasi & pusat bantuan
            </Text>
          </View>
        </View>
      </LinearGradient>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        {/* Kartu Profil Melayang */}
        <View style={styles.overlapWrap}>
          <TouchableOpacity
            style={styles.profileCard}
            onPress={() => navigation.navigate('Profil')}
            activeOpacity={0.85}
          >
            {user?.foto_url ? (
              <Image source={{ uri: user.foto_url }} style={styles.avatarImg} />
            ) : (
              <View style={styles.avatarCircle}>
                <UserIcon size={26} color={COLORS.hijau800} strokeWidth={2} />
              </View>
            )}

            <View style={{ flex: 1 }}>
              <Text style={styles.userName} numberOfLines={1}>
                {user?.name || 'Pengguna SAP'}
              </Text>
              <Text style={styles.userEmail} numberOfLines={1}>
                {user?.email || '-'}
              </Text>
              {user?.jabatan_tampil ? (
                <View style={styles.jabatanPill}>
                  <Text style={styles.jabatanText} numberOfLines={1}>
                    {user.jabatan_tampil}
                  </Text>
                </View>
              ) : null}
            </View>

            <View style={styles.editPillBtn}>
              <Edit3 size={13} color={COLORS.hijau800} strokeWidth={2.2} />
              <Text style={styles.editPillText}>Edit</Text>
            </View>
          </TouchableOpacity>
        </View>

        {/* Grup Akun & Keamanan */}
        <Text style={styles.sectionLabel}>AKUN & KEAMANAN</Text>
        <View style={styles.menuCard}>
          <TouchableOpacity
            style={styles.menuRow}
            onPress={() => navigation.navigate('Profil')}
            activeOpacity={0.75}
          >
            <View style={[styles.menuIconBox, { backgroundColor: COLORS.hijau100 }]}>
              <UserIcon size={17} color={COLORS.hijau800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuTitle}>Profil Pengguna</Text>
              <Text style={styles.menuSub}>
                Ubah nama, email, jabatan & foto profil
              </Text>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>

          <View style={styles.divider} />

          <TouchableOpacity
            style={styles.menuRow}
            onPress={() => navigation.navigate('Keamanan')}
            activeOpacity={0.75}
          >
            <View style={[styles.menuIconBox, { backgroundColor: COLORS.emas100 }]}>
              <Fingerprint size={17} color={COLORS.emas800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuTitle}>Keamanan & Sidik Jari</Text>
              <Text style={styles.menuSub}>
                Login sidik jari, ubah kata sandi & sesi aktif
              </Text>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>
        </View>

        {/* Grup Notifikasi & Bantuan */}
        <Text style={styles.sectionLabel}>NOTIFIKASI & BANTUAN</Text>
        <View style={styles.menuCard}>
          <View style={styles.menuRow}>
            <View style={[styles.menuIconBox, { backgroundColor: '#e3effa' }]}>
              <Bell size={17} color="#1d4ed8" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuTitle}>Notifikasi Pop-Up</Text>
              <Text style={styles.menuSub}>
                Pop-up pesan masuk, laporan & pengingat H-1
              </Text>
            </View>
            <Switch
              value={user?.notifikasi_popup !== false}
              onValueChange={(v) => void handleTogglePopup(v)}
              disabled={togglingPopup}
              trackColor={{ false: COLORS.garis, true: COLORS.hijau700 }}
              thumbColor={COLORS.putih}
            />
          </View>

          <View style={styles.divider} />

          <TouchableOpacity
            style={styles.menuRow}
            onPress={openBantuan}
            activeOpacity={0.75}
          >
            <View style={[styles.menuIconBox, { backgroundColor: COLORS.emas100 }]}>
              <HelpCircle size={17} color={COLORS.emas800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuTitle}>Butuh Bantuan</Text>
              <Text style={styles.menuSub}>
                {isAdminSuper
                  ? 'Kotak pesan masuk dari pengguna'
                  : 'Kirim pesan ke Sekretariat Pesantren'}
              </Text>
            </View>
            {unreadBantuan > 0 ? (
              <View style={styles.badge}>
                <Text style={styles.badgeText}>{unreadBantuan}</Text>
              </View>
            ) : null}
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>
        </View>

        {/* Pintasan Sistem (Khusus Admin Super) */}
        {isAdminSuper ? (
          <>
            <Text style={styles.sectionLabel}>ADMINISTRASI SISTEM</Text>
            <View style={styles.menuCard}>
              <TouchableOpacity
                style={styles.menuRow}
                onPress={() => navigation.navigate('KelolaPengguna')}
                activeOpacity={0.75}
              >
                <View style={[styles.menuIconBox, { backgroundColor: '#ede9fe' }]}>
                  <Users size={17} color="#6d28d9" />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.menuTitle}>Kelola Pengguna (7 Peran)</Text>
                  <Text style={styles.menuSub}>
                    Tambah akun, atur peran & aktivasi pengguna
                  </Text>
                </View>
                <ChevronRight size={17} color={COLORS.tintaLembut} />
              </TouchableOpacity>

              <View style={styles.divider} />

              <TouchableOpacity
                style={styles.menuRow}
                onPress={() => navigation.navigate('BackupDatabase')}
                activeOpacity={0.75}
              >
                <View style={[styles.menuIconBox, { backgroundColor: '#f1f5f9' }]}>
                  <Database size={17} color="#334155" />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.menuTitle}>Cadangan Database (.SQL)</Text>
                  <Text style={styles.menuSub}>
                    Unduh salinan data lengkap untuk arsip aman
                  </Text>
                </View>
                <ChevronRight size={17} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>
          </>
        ) : null}

        {/* Grup Informasi */}
        <Text style={styles.sectionLabel}>INFORMASI & PRIVASI</Text>
        <View style={styles.menuCard}>
          <TouchableOpacity
            style={styles.menuRow}
            onPress={() => navigation.navigate('KebijakanPrivasi')}
            activeOpacity={0.75}
          >
            <View style={[styles.menuIconBox, { backgroundColor: COLORS.hijau100 }]}>
              <Shield size={17} color={COLORS.hijau800} />
            </View>
            <Text style={[styles.menuTitle, { flex: 1 }]}>Kebijakan Privasi</Text>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>

          <View style={styles.divider} />

          <TouchableOpacity
            style={styles.menuRow}
            onPress={() => navigation.navigate('TentangApp')}
            activeOpacity={0.75}
          >
            <View style={[styles.menuIconBox, { backgroundColor: COLORS.hijau100 }]}>
              <Info size={17} color={COLORS.hijau800} />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuTitle}>Tentang SAP</Text>
              <View style={styles.inlineVersionRow}>
                <Text style={styles.menuSub}>Versi {appVersion}</Text>
                {releaseStage ? (
                  <View style={styles.betaPill}>
                    <Text style={styles.betaPillText}>{releaseStage}</Text>
                  </View>
                ) : null}
              </View>
            </View>
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>

          <View style={styles.divider} />

          <TouchableOpacity
            style={styles.menuRow}
            onPress={() => void handleCheckUpdate()}
            disabled={checkingUpdate}
            activeOpacity={0.75}
          >
            <View style={[styles.menuIconBox, { backgroundColor: '#e0f2fe' }]}>
              {checkingUpdate ? (
                <ActivityIndicator size="small" color="#0284c7" />
              ) : (
                <RefreshCw size={17} color="#0284c7" />
              )}
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.menuTitle}>Pembaruan Aplikasi</Text>
              <Text style={styles.menuSub}>
                {checkingUpdate
                  ? 'Sedang memeriksa pembaruan...'
                  : updateBadge.hasNativeUpdate && updateBadge.nativeStatus
                    ? `Tersedia v${updateBadge.nativeStatus.data.versiTerbaru}${updateBadge.nativeStatus.data.versiTerbaru.startsWith('0.') ? ' BETA' : ''} • Ketuk untuk perbarui`
                    : updateBadge.hasOtaUpdate
                      ? 'Pembaruan ringan tersedia • Ketuk untuk terapkan'
                      : `Versi terpasang: ${formattedVersion} • Ketuk untuk cek update`}
              </Text>
            </View>
            {updateBadge.hasUpdateAvailable && !checkingUpdate ? (
              <View style={styles.badge}>
                <Text style={styles.badgeText}>Baru</Text>
              </View>
            ) : null}
            <ChevronRight size={17} color={COLORS.tintaLembut} />
          </TouchableOpacity>
        </View>

        <TouchableOpacity
          style={styles.logoutBtn}
          onPress={handleLogout}
          activeOpacity={0.85}
        >
          <LogOut size={17} color={COLORS.bahaya} />
          <Text style={styles.logoutText}>Keluar dari Akun</Text>
        </TouchableOpacity>

        <View style={styles.footerVersionWrap}>
          <Text style={styles.versionText}>SAP • v{appVersion}</Text>
          {releaseStage ? (
            <View style={styles.betaPill}>
              <Text style={styles.betaPillText}>{releaseStage}</Text>
            </View>
          ) : null}
        </View>
      </ScrollView>
    </View>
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
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  headerGradient: {
    paddingHorizontal: SPACING.lg,
    paddingBottom: 18,
    borderBottomLeftRadius: 22,
    borderBottomRightRadius: 22,
    overflow: 'hidden',
    position: 'relative',
  },
  decorCircle1: {
    position: 'absolute',
    right: -30,
    top: -30,
    width: 140,
    height: 140,
    borderRadius: 70,
    backgroundColor: 'rgba(255,255,255,0.06)',
  },
  decorCircle2: {
    position: 'absolute',
    left: -35,
    bottom: -45,
    width: 120,
    height: 120,
    borderRadius: 60,
    backgroundColor: 'rgba(242,193,78,0.08)',
  },
  headerTopRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 11,
  },
  headerBadge: {
    width: 42,
    height: 42,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(242,193,78,0.45)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  headerTitle: { color: COLORS.putih, fontSize: 19, fontWeight: '800' },
  headerSub: { color: COLORS.hijau100, fontSize: 11.5, marginTop: 2 },
  scrollContent: {
    paddingHorizontal: SPACING.lg,
    paddingBottom: 32,
  },
  overlapWrap: {
    marginTop: 12,
    marginBottom: 4,
  },
  profileCard: {
    backgroundColor: COLORS.putih,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    ...cardShadow,
  },
  avatarImg: {
    width: 58,
    height: 58,
    borderRadius: 20,
    backgroundColor: COLORS.hijau100,
    borderWidth: 2,
    borderColor: COLORS.emas400,
  },
  avatarCircle: {
    width: 58,
    height: 58,
    borderRadius: 20,
    backgroundColor: COLORS.hijau100,
    borderWidth: 2,
    borderColor: COLORS.emas400,
    alignItems: 'center',
    justifyContent: 'center',
  },
  userName: { fontSize: 15, fontWeight: '800', color: COLORS.tinta },
  userEmail: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 1 },
  jabatanPill: {
    alignSelf: 'flex-start',
    marginTop: 6,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 9,
    paddingVertical: 2.5,
    borderRadius: RADIUS.full,
  },
  jabatanText: { fontSize: 10, fontWeight: '700', color: COLORS.hijau800 },
  editPillBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
  },
  editPillText: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  sectionLabel: {
    fontSize: 10.5,
    fontWeight: '800',
    color: COLORS.tintaLembut,
    letterSpacing: 0.7,
    marginTop: 18,
    marginBottom: 8,
    marginLeft: 4,
  },
  menuCard: {
    backgroundColor: COLORS.putih,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: COLORS.garis,
    overflow: 'hidden',
    ...cardShadow,
  },
  menuRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: 14,
    paddingVertical: 13,
  },
  menuIconBox: {
    width: 36,
    height: 36,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
  },
  menuTitle: { fontSize: 13, fontWeight: '700', color: COLORS.tinta },
  menuSub: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 1 },
  divider: { height: 1, backgroundColor: COLORS.hijau50, marginLeft: 62 },
  badge: {
    backgroundColor: COLORS.bahaya,
    minWidth: 21,
    height: 21,
    borderRadius: 10.5,
    paddingHorizontal: 6,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badgeText: { color: COLORS.putih, fontSize: 10, fontWeight: '800' },
  logoutBtn: {
    marginTop: 20,
    height: 46,
    borderRadius: 14,
    backgroundColor: COLORS.bahaya100,
    borderWidth: 1,
    borderColor: '#f3c1c1',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  logoutText: { color: COLORS.bahaya, fontSize: 13.5, fontWeight: '800' },
  inlineVersionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
    marginTop: 2,
  },
  footerVersionWrap: {
    marginTop: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
  },
  betaPill: {
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: '#e7c864',
    paddingHorizontal: 7,
    paddingVertical: 1.5,
    borderRadius: 999,
  },
  betaPillText: {
    fontSize: 9.5,
    fontWeight: '800',
    color: COLORS.emas800,
    letterSpacing: 0.8,
  },
  versionText: {
    textAlign: 'center',
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    fontWeight: '700',
    letterSpacing: 0.3,
  },
});
