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
  Briefcase,
  CalendarDays,
  Copy,
  Edit3,
  Phone,
  ShieldCheck,
  Trash2,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { PengurusItem } from '../types/api';

export function PengurusDetailScreen() {
  const { user } = useAuth();
  const canManagePengurus =
    user?.role === 'admin_super' || Boolean(user?.permissions?.pengurus);
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const pengurusId: number = route.params?.pengurusId;

  const [pengurus, setPengurus] = useState<PengurusItem | null>(null);
  const [loading, setLoading] = useState(true);

  const loadDetail = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<{ pengurus: PengurusItem }>(
        `/pengurus/${pengurusId}`
      );
      setPengurus(res.pengurus);
    } catch (err: any) {
      Alert.alert(
        'Gagal Memuat',
        err?.message || 'Tidak dapat memuat detail pengurus.'
      );
      navigation.goBack();
    } finally {
      setLoading(false);
    }
  }, [navigation, pengurusId]);

  useFocusEffect(
    useCallback(() => {
      void loadDetail();
    }, [loadDetail])
  );

  const handleDelete = () => {
    if (!pengurus) return;
    Alert.alert(
      'Hapus Pengurus',
      `Yakin ingin menghapus "${pengurus.nama}"?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Hapus',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              try {
                await apiRequest(`/pengurus/${pengurus.id}`, {
                  method: 'DELETE',
                });
                Alert.alert('Berhasil', 'Data pengurus dihapus.');
                navigation.goBack();
              } catch (err: any) {
                Alert.alert(
                  'Gagal',
                  err?.message || 'Tidak dapat menghapus data pengurus.'
                );
              }
            })();
          },
        },
      ]
    );
  };

  const handleCall = async (phone: string) => {
    const clean = phone.replace(/[^\d+]/g, '');
    if (!clean) return;
    const url = `tel:${clean}`;
    const can = await Linking.canOpenURL(url);
    if (can) {
      await Linking.openURL(url);
    } else {
      Alert.alert('Tidak Didukung', `Nomor HP: ${phone}`);
    }
  };

  const handleCopyPhone = async (phone: string) => {
    await Clipboard.setStringAsync(phone);
    Alert.alert('Disalin', `Nomor ${phone} disalin.`);
  };

  const goEdit = () => navigation.navigate('PengurusForm', { pengurus });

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
          <Text style={styles.appbarTitle}>Detail Pengurus</Text>
          {pengurus && canManagePengurus ? (
            <View style={styles.actionsRight}>
              <TouchableOpacity style={styles.iconBtn} onPress={goEdit}>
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

      {loading || !pengurus ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
          <Text style={styles.loadingText}>Memuat data pengurus...</Text>
        </View>
      ) : (
        <ScrollView
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.scrollBody}
        >
          {/* Kartu Profil */}
          <View style={styles.profileCard}>
            {pengurus.foto_url ? (
              <Image source={{ uri: pengurus.foto_url }} style={styles.photo} />
            ) : (
              <View style={styles.photoFallback}>
                <Text style={styles.photoFallbackText}>
                  {(pengurus.nama?.trim()[0] || 'P').toUpperCase()}
                </Text>
              </View>
            )}

            <Text style={styles.name}>{pengurus.nama}</Text>

            <View style={styles.badgesRow}>
              <View style={styles.jabatanPill}>
                <Text style={styles.jabatanPillText} numberOfLines={1}>
                  {pengurus.jabatan || '-'}
                </Text>
              </View>
              <View
                style={[
                  styles.statusPill,
                  pengurus.is_aktif ? styles.statusAktif : styles.statusOther,
                ]}
              >
                <Text
                  style={[
                    styles.statusText,
                    pengurus.is_aktif
                      ? styles.statusTextAktif
                      : styles.statusTextOther,
                  ]}
                >
                  {pengurus.is_aktif ? 'AKTIF' : 'NONAKTIF'}
                </Text>
              </View>
            </View>

            <View style={styles.quickMetricsRow}>
              <View style={styles.metricCell}>
                <Briefcase size={16} color={COLORS.hijau800} />
                <Text style={styles.metricVal} numberOfLines={1}>
                  {pengurus.divisi || '-'}
                </Text>
                <Text style={styles.metricLabel}>Divisi</Text>
              </View>

              <View style={styles.metricDivider} />

              <View style={styles.metricCell}>
                <CalendarDays size={16} color={COLORS.emas800} />
                <Text style={styles.metricVal} numberOfLines={1}>
                  {pengurus.periode_teks || '-'}
                </Text>
                <Text style={styles.metricLabel}>Periode</Text>
              </View>
            </View>
          </View>

          {/* Kartu Kepengurusan */}
          <View style={styles.sectionCard}>
            <View style={styles.cardHeader}>
              <ShieldCheck size={16} color={COLORS.hijau800} strokeWidth={2.2} />
              <Text style={styles.cardTitle}>Kepengurusan</Text>
            </View>

            <View style={styles.infoRow}>
              <Text style={styles.infoLabel}>Jabatan</Text>
              <Text style={styles.infoValue}>{pengurus.jabatan || '-'}</Text>
            </View>
            <View style={styles.infoRow}>
              <Text style={styles.infoLabel}>Divisi</Text>
              <Text style={styles.infoValue}>{pengurus.divisi || '-'}</Text>
            </View>
            <View style={[styles.infoRow, styles.infoRowLast]}>
              <Text style={styles.infoLabel}>Periode</Text>
              <Text style={styles.infoValue}>{pengurus.periode_teks || '-'}</Text>
            </View>
          </View>

          {/* Kartu Kontak */}
          <View style={styles.sectionCard}>
            <View style={styles.cardHeader}>
              <Phone size={16} color={COLORS.emas800} strokeWidth={2.2} />
              <Text style={styles.cardTitle}>Kontak</Text>
            </View>

            <View style={[styles.infoRow, styles.infoRowLast]}>
              <Text style={styles.infoLabel}>No. HP</Text>
              <View style={styles.phoneRow}>
                <Text style={[styles.infoValue, { flex: 1 }]}>
                  {pengurus.no_hp || '-'}
                </Text>
                {pengurus.no_hp ? (
                  <View style={styles.phoneActions}>
                    <TouchableOpacity
                      style={styles.phoneChip}
                      onPress={() => void handleCall(pengurus.no_hp!)}
                    >
                      <Phone size={13} color={COLORS.putih} />
                      <Text style={styles.phoneChipText}>Telepon</Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                      style={styles.copyChip}
                      onPress={() => void handleCopyPhone(pengurus.no_hp!)}
                    >
                      <Copy size={13} color={COLORS.hijau800} />
                      <Text style={styles.copyChipText}>Salin</Text>
                    </TouchableOpacity>
                  </View>
                ) : null}
              </View>
            </View>
          </View>

          {/* Tombol Aksi */}
          {canManagePengurus ? (
            <View style={styles.ctaRow}>
              <TouchableOpacity
                style={styles.deleteBtn}
                onPress={handleDelete}
                activeOpacity={0.85}
              >
                <Trash2 size={17} color="#b91c1c" strokeWidth={2.2} />
                <Text style={styles.deleteBtnText}>Hapus</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.editBtn}
                onPress={goEdit}
                activeOpacity={0.85}
              >
                <Edit3 size={17} color={COLORS.putih} strokeWidth={2.2} />
                <Text style={styles.editBtnText}>Ubah Data</Text>
              </TouchableOpacity>
            </View>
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
  appbarRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  iconBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  appbarTitle: { flex: 1, fontSize: 16.5, fontWeight: '800', color: COLORS.putih },
  actionsRight: { flexDirection: 'row', gap: 8 },
  centerBox: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 10 },
  loadingText: { fontSize: 12.5, fontWeight: '600', color: COLORS.tintaLembut },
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
  photoFallbackText: { fontSize: 34, fontWeight: '800', color: COLORS.hijau800 },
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
    maxWidth: '100%',
  },
  jabatanPill: {
    flexShrink: 1,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  jabatanPillText: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  statusPill: { paddingHorizontal: 12, paddingVertical: 4, borderRadius: RADIUS.full },
  statusAktif: { backgroundColor: COLORS.hijau100 },
  statusOther: { backgroundColor: '#f1f5f9' },
  statusText: { fontSize: 11, fontWeight: '800' },
  statusTextAktif: { color: COLORS.hijau800 },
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
  metricCell: { flex: 1, alignItems: 'center', gap: 3, paddingHorizontal: 4 },
  metricVal: { fontSize: 12.5, fontWeight: '800', color: COLORS.tinta },
  metricLabel: { fontSize: 10.5, fontWeight: '600', color: COLORS.tintaLembut },
  metricDivider: { width: 1, height: 30, backgroundColor: COLORS.garis },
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
  cardTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  infoRow: {
    paddingVertical: 11,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
    gap: 3,
  },
  infoRowLast: { borderBottomWidth: 0, paddingBottom: 2 },
  infoLabel: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  infoValue: { fontSize: 13, fontWeight: '700', color: COLORS.tinta },
  phoneRow: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 2 },
  phoneActions: { flexDirection: 'row', gap: 6 },
  phoneChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
  },
  phoneChipText: { fontSize: 11, fontWeight: '800', color: COLORS.putih },
  copyChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
  },
  copyChipText: { fontSize: 11, fontWeight: '800', color: COLORS.hijau800 },
  ctaRow: { flexDirection: 'row', gap: 10, marginTop: 4 },
  deleteBtn: {
    flex: 1,
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.putih,
    borderWidth: 1.5,
    borderColor: '#fecaca',
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 7,
  },
  deleteBtnText: { color: '#b91c1c', fontSize: 13, fontWeight: '800' },
  editBtn: {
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
  editBtnText: { color: COLORS.putih, fontSize: 13, fontWeight: '800' },
});
