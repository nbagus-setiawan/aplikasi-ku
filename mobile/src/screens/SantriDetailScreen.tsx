import * as Clipboard from 'expo-clipboard';
import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Linking,
  Platform,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import {
  useFocusEffect,
  useNavigation,
  useRoute,
} from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  BedDouble,
  Calendar,
  Copy,
  Edit3,
  FileDown,
  GraduationCap,
  MapPin,
  Phone,
  Trash2,
  User as UserIcon,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest, downloadAndSharePdf } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { SantriItem } from '../types/api';

export function SantriDetailScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();
  const canManageSantri =
    user?.role === 'admin_super' || Boolean(user?.permissions?.santri);
  const santriId: number = route.params?.santriId;

  const [santri, setSantri] = useState<SantriItem | null>(null);
  const [loading, setLoading] = useState(true);
  const [downloadingPdf, setDownloadingPdf] = useState(false);

  const loadDetail = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<{ santri: SantriItem }>(
        `/santri/${santriId}`
      );
      setSantri(res.santri);
    } catch (err: any) {
      Alert.alert(
        'Gagal Memuat',
        err?.message || 'Tidak dapat memuat detail santri.'
      );
      navigation.goBack();
    } finally {
      setLoading(false);
    }
  }, [navigation, santriId]);

  useFocusEffect(
    useCallback(() => {
      void loadDetail();
    }, [loadDetail])
  );

  const handleDelete = () => {
    if (!santri) return;
    Alert.alert(
      'Hapus Data Santri',
      `Yakin ingin menghapus data santri "${santri.nama}"?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Hapus',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              try {
                await apiRequest(`/santri/${santri.id}`, { method: 'DELETE' });
                Alert.alert('Berhasil', 'Data santri berhasil dihapus.');
                navigation.goBack();
              } catch (err: any) {
                Alert.alert(
                  'Gagal',
                  err?.message || 'Tidak dapat menghapus data santri.'
                );
              }
            })();
          },
        },
      ]
    );
  };

  const handlePdf = async () => {
    if (!santri) return;
    setDownloadingPdf(true);
    try {
      await downloadAndSharePdf(
        `/santri/${santri.id}/cetak`,
        `biodata-santri-${santri.nis}.pdf`
      );
    } catch (err: any) {
      Alert.alert(
        'Gagal Unduh PDF',
        err?.message || 'Tidak dapat mengunduh biodata santri.'
      );
    } finally {
      setDownloadingPdf(false);
    }
  };

  const handleCallWali = async (phone: string) => {
    const clean = phone.replace(/[^\d+]/g, '');
    if (!clean) return;
    const url = `tel:${clean}`;
    const can = await Linking.canOpenURL(url);
    if (can) {
      await Linking.openURL(url);
    } else {
      Alert.alert('Tidak Didukung', `Nomor wali: ${phone}`);
    }
  };

  const handleCopyPhone = async (phone: string) => {
    await Clipboard.setStringAsync(phone);
    Alert.alert('Disalin', `Nomor HP wali (${phone}) disalin ke papan klip.`);
  };

  const statusIsAktif = santri?.status === 'aktif';
  const statusIsLulus = santri?.status === 'lulus';
  const ttlValue = santri
    ? [santri.tempat_lahir, santri.tanggal_lahir_formatted]
        .filter(Boolean)
        .join(', ') || '-'
    : '-';

  return (
    <View style={styles.container}>
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[
          styles.heroHeader,
          { paddingTop: Math.max(insets.top + 10, 44) },
        ]}
      >
        <View style={styles.decorCircle} />
        <View style={styles.appbarRow}>
          <TouchableOpacity
            style={styles.iconBtn}
            onPress={() => navigation.goBack()}
          >
            <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
          </TouchableOpacity>
          <Text style={styles.appbarTitle}>Detail Santri</Text>
          {santri && canManageSantri ? (
            <View style={styles.actionsRight}>
              <TouchableOpacity
                style={styles.iconBtn}
                onPress={() => navigation.navigate('SantriForm', { santri })}
              >
                <Edit3 size={18} color={COLORS.putih} strokeWidth={2} />
              </TouchableOpacity>
              <TouchableOpacity style={styles.iconBtn} onPress={handleDelete}>
                <Trash2 size={18} color={COLORS.putih} strokeWidth={2} />
              </TouchableOpacity>
            </View>
          ) : (
            <View style={{ width: 38 }} />
          )}
        </View>
      </LinearGradient>

      {loading || !santri ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
          <Text style={styles.loadingText}>Memuat biodata santri...</Text>
        </View>
      ) : (
        <ScrollView
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.scrollBody}
        >
          {/* Hero Profile Card */}
          <View style={styles.profileCard}>
            {santri.foto_url ? (
              <Image source={{ uri: santri.foto_url }} style={styles.photo} />
            ) : (
              <View style={styles.photoFallback}>
                <Text style={styles.photoFallbackText}>
                  {(santri.nama?.trim()[0] || 'S').toUpperCase()}
                </Text>
              </View>
            )}

            <Text style={styles.name}>{santri.nama}</Text>

            <View style={styles.badgesRow}>
              <View style={styles.nisPill}>
                <Text style={styles.nisPillText}>NIS {santri.nis}</Text>
              </View>
              <View
                style={[
                  styles.statusPill,
                  statusIsAktif
                    ? styles.statusAktif
                    : statusIsLulus
                    ? styles.statusLulus
                    : styles.statusOther,
                ]}
              >
                <Text
                  style={[
                    styles.statusText,
                    statusIsAktif
                      ? styles.statusTextAktif
                      : statusIsLulus
                      ? styles.statusTextLulus
                      : styles.statusTextOther,
                  ]}
                >
                  {santri.status.toUpperCase()}
                </Text>
              </View>
            </View>

            {/* Quick Highlight Metrics */}
            <View style={styles.quickMetricsRow}>
              <View style={styles.metricCell}>
                <GraduationCap size={16} color={COLORS.hijau800} />
                <Text style={styles.metricVal} numberOfLines={1}>
                  {santri.kelas || '-'}
                </Text>
                <Text style={styles.metricLabel}>Kelas</Text>
              </View>

              <View style={styles.metricDivider} />

              <View style={styles.metricCell}>
                <BedDouble size={16} color={COLORS.emas800} />
                <Text style={styles.metricVal} numberOfLines={1}>
                  {santri.kamar || '-'}
                </Text>
                <Text style={styles.metricLabel}>Kamar</Text>
              </View>

              {canManageSantri ? (
                <>
                  <View style={styles.metricDivider} />

                  <View style={styles.metricCell}>
                    <Calendar size={16} color="#1d4ed8" />
                    <Text style={styles.metricVal} numberOfLines={1}>
                      {santri.tahun_masuk ? String(santri.tahun_masuk) : '-'}
                    </Text>
                    <Text style={styles.metricLabel}>Thn Masuk</Text>
                  </View>
                </>
              ) : null}
            </View>
          </View>

          {canManageSantri ? (
            <>
              {/* Kartu Biodata Pribadi */}
              <View style={styles.sectionCard}>
                <View style={styles.cardHeader}>
                  <UserIcon size={16} color={COLORS.hijau800} strokeWidth={2.2} />
                  <Text style={styles.cardTitle}>Biodata Pribadi</Text>
                </View>

                <View style={styles.infoRow}>
                  <Text style={styles.infoLabel}>Tempat, Tanggal Lahir</Text>
                  <Text style={styles.infoValue}>{ttlValue}</Text>
                </View>

                <View style={[styles.infoRow, styles.infoRowLast]}>
                  <View style={styles.labelWithIcon}>
                    <MapPin size={13} color={COLORS.tintaLembut} />
                    <Text style={styles.infoLabel}>Alamat Lengkap</Text>
                  </View>
                  <Text style={styles.infoValue}>{santri.alamat || '-'}</Text>
                </View>
              </View>

              {/* Kartu Kontak Wali Santri */}
              <View style={styles.sectionCard}>
                <View style={styles.cardHeader}>
                  <Phone size={16} color={COLORS.emas800} strokeWidth={2.2} />
                  <Text style={styles.cardTitle}>Wali Santri</Text>
                </View>

                <View style={styles.infoRow}>
                  <Text style={styles.infoLabel}>Nama Orang Tua / Wali</Text>
                  <Text style={styles.infoValue}>{santri.nama_wali || '-'}</Text>
                </View>

                <View style={[styles.infoRow, styles.infoRowLast]}>
                  <Text style={styles.infoLabel}>Nomor HP Wali</Text>
                  <View style={styles.phoneRow}>
                    <Text style={[styles.infoValue, { flex: 1 }]}>
                      {santri.hp_wali || '-'}
                    </Text>
                    {santri.hp_wali ? (
                      <View style={styles.phoneActions}>
                        <TouchableOpacity
                          style={styles.phoneChip}
                          onPress={() => void handleCallWali(santri.hp_wali!)}
                        >
                          <Phone size={13} color={COLORS.putih} />
                          <Text style={styles.phoneChipText}>Telepon</Text>
                        </TouchableOpacity>
                        <TouchableOpacity
                          style={styles.copyChip}
                          onPress={() => void handleCopyPhone(santri.hp_wali!)}
                        >
                          <Copy size={13} color={COLORS.hijau800} />
                          <Text style={styles.copyChipText}>Salin</Text>
                        </TouchableOpacity>
                      </View>
                    ) : null}
                  </View>
                </View>
              </View>

              {/* Action Buttons */}
              <View style={styles.ctaRow}>
                <TouchableOpacity
                  style={styles.editBtn}
                  onPress={() => navigation.navigate('SantriForm', { santri })}
                  activeOpacity={0.85}
                >
                  <Edit3 size={17} color={COLORS.hijau800} strokeWidth={2.2} />
                  <Text style={styles.editBtnText}>Ubah Data</Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.pdfBtn}
                  onPress={() => void handlePdf()}
                  disabled={downloadingPdf}
                  activeOpacity={0.85}
                >
                  {downloadingPdf ? (
                    <ActivityIndicator color={COLORS.putih} />
                  ) : (
                    <>
                      <FileDown size={17} color={COLORS.putih} strokeWidth={2.2} />
                      <Text style={styles.pdfBtnText}>Biodata PDF</Text>
                    </>
                  )}
                </TouchableOpacity>
              </View>
            </>
          ) : null}
        </ScrollView>
      )}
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
  heroHeader: {
    paddingHorizontal: SPACING.md,
    paddingBottom: 16,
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
  iconBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTitle: {
    flex: 1,
    fontSize: 16.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  actionsRight: { flexDirection: 'row', gap: 8 },
  centerBox: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 10 },
  loadingText: {
    fontSize: 12.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  scrollBody: {
    paddingHorizontal: SPACING.md,
    paddingBottom: SPACING.xxl,
    gap: 12,
  },
  profileCard: {
    marginTop: 14,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 20,
    padding: SPACING.md,
    alignItems: 'center',
    ...cardShadow,
  },
  photo: {
    width: 94,
    height: 94,
    borderRadius: 26,
    borderWidth: 2.5,
    borderColor: COLORS.emas400,
    backgroundColor: COLORS.hijau100,
  },
  photoFallback: {
    width: 94,
    height: 94,
    borderRadius: 26,
    borderWidth: 2.5,
    borderColor: COLORS.emas400,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'center',
    alignItems: 'center',
  },
  photoFallbackText: {
    fontSize: 34,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  name: {
    marginTop: 12,
    fontSize: 17,
    fontWeight: '800',
    color: COLORS.tinta,
    textAlign: 'center',
  },
  badgesRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginTop: 8,
  },
  nisPill: {
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  nisPillText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  statusPill: {
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  statusAktif: { backgroundColor: COLORS.hijau100 },
  statusLulus: { backgroundColor: COLORS.emas100 },
  statusOther: { backgroundColor: '#f1f5f9' },
  statusText: { fontSize: 11, fontWeight: '800' },
  statusTextAktif: { color: COLORS.hijau800 },
  statusTextLulus: { color: COLORS.emas800 },
  statusTextOther: { color: COLORS.tintaLembut },
  quickMetricsRow: {
    width: '100%',
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.hijau50,
    borderRadius: 14,
    paddingVertical: 11,
    paddingHorizontal: 6,
    marginTop: 16,
  },
  metricCell: {
    flex: 1,
    alignItems: 'center',
    gap: 3,
    paddingHorizontal: 4,
  },
  metricVal: {
    fontSize: 12.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  metricLabel: {
    fontSize: 10.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  metricDivider: {
    width: 1,
    height: 30,
    backgroundColor: COLORS.garis,
  },
  sectionCard: {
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
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  cardTitle: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  infoRow: {
    paddingVertical: 11,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
    gap: 3,
  },
  infoRowLast: { borderBottomWidth: 0, paddingBottom: 2 },
  labelWithIcon: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  infoLabel: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  infoValue: { fontSize: 13, fontWeight: '700', color: COLORS.tinta },
  phoneRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginTop: 2,
  },
  phoneActions: {
    flexDirection: 'row',
    gap: 6,
  },
  phoneChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
  },
  phoneChipText: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.putih,
  },
  copyChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
  },
  copyChipText: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  ctaRow: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 4,
  },
  editBtn: {
    flex: 1,
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.putih,
    borderWidth: 1.5,
    borderColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 7,
  },
  editBtnText: {
    color: COLORS.hijau800,
    fontSize: 13,
    fontWeight: '800',
  },
  pdfBtn: {
    flex: 1.3,
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 7,
    ...cardShadow,
  },
  pdfBtnText: {
    color: COLORS.putih,
    fontSize: 13,
    fontWeight: '800',
  },
});
