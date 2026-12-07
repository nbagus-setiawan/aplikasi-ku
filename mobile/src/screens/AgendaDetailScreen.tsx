import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Platform,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import { useFocusEffect, useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Calendar,
  Clock,
  Edit3,
  FileText,
  MapPin,
  Trash2,
  User,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { AgendaFullItem } from '../types/api';
import { statusBadgeStyle } from './AgendaScreen';

export function AgendaDetailScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();
  const canEditAgenda =
    user?.role === 'admin_super' || Boolean(user?.permissions?.agenda);
  const id: number = route.params?.id;

  const [agenda, setAgenda] = useState<AgendaFullItem | null>(null);
  const [loading, setLoading] = useState(true);

  const loadDetail = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<{ agenda: AgendaFullItem }>(`/agenda/${id}`);
      setAgenda(res.agenda);
    } catch (err: any) {
      Alert.alert(
        'Gagal Memuat',
        err?.message || 'Tidak dapat memuat detail agenda.'
      );
      navigation.goBack();
    } finally {
      setLoading(false);
    }
  }, [id, navigation]);

  useFocusEffect(
    useCallback(() => {
      void loadDetail();
    }, [loadDetail])
  );

  const handleDelete = () => {
    if (!agenda) return;
    Alert.alert('Hapus Agenda', `Yakin ingin menghapus agenda "${agenda.judul}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ message: string }>(`/agenda/${agenda.id}`, {
                method: 'DELETE',
              });
              Alert.alert('Berhasil', res.message);
              navigation.goBack();
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Gagal menghapus agenda.'
              );
            }
          })();
        },
      },
    ]);
  };

  const badge = agenda ? statusBadgeStyle(agenda.status) : null;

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
          <Text style={styles.appbarTitle}>Detail Agenda</Text>
          {agenda && canEditAgenda ? (
            <View style={styles.appbarActions}>
              <TouchableOpacity
                style={styles.iconBtn}
                onPress={() => navigation.navigate('AgendaForm', { id: agenda.id })}
              >
                <Edit3 size={18} color={COLORS.putih} strokeWidth={2} />
              </TouchableOpacity>
              <TouchableOpacity style={styles.iconBtn} onPress={handleDelete}>
                <Trash2 size={18} color="#ffd0d0" strokeWidth={2} />
              </TouchableOpacity>
            </View>
          ) : (
            <View style={{ width: 38 }} />
          )}
        </View>
      </LinearGradient>

      {loading || !agenda ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
          <Text style={styles.loadingText}>Memuat detail kegiatan...</Text>
        </View>
      ) : (
        <ScrollView
          showsVerticalScrollIndicator={false}
          contentContainerStyle={styles.content}
        >
          <View style={styles.card}>
            <View style={styles.cardTopMeta}>
              {badge ? (
                <View style={[styles.badge, { backgroundColor: badge.bg }]}>
                  <Text style={[styles.badgeText, { color: badge.text }]}>
                    {badge.label.toUpperCase()}
                  </Text>
                </View>
              ) : null}
              <View style={styles.idPill}>
                <Calendar size={12} color={COLORS.tintaLembut} />
                <Text style={styles.idPillText}>Agenda #{agenda.id}</Text>
              </View>
            </View>

            <Text style={styles.title}>{agenda.judul}</Text>

            <View style={styles.infoBox}>
              <View style={styles.infoRow}>
                <View style={[styles.infoIconCircle, { backgroundColor: COLORS.hijau100 }]}>
                  <Clock size={16} color={COLORS.hijau800} strokeWidth={2} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.infoLabel}>Waktu Pelaksanaan</Text>
                  <Text style={styles.infoValue}>
                    {agenda.mulai_formatted} s/d {agenda.selesai_formatted}
                  </Text>
                </View>
              </View>

              <View style={styles.infoDivider} />

              <View style={styles.infoRow}>
                <View style={[styles.infoIconCircle, { backgroundColor: COLORS.emas100 }]}>
                  <MapPin size={16} color={COLORS.emas800} strokeWidth={2} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.infoLabel}>Lokasi Kegiatan</Text>
                  <Text style={styles.infoValue}>{agenda.lokasi}</Text>
                </View>
              </View>

              <View style={styles.infoDivider} />

              <View style={styles.infoRow}>
                <View style={[styles.infoIconCircle, { backgroundColor: '#e3effa' }]}>
                  <User size={16} color="#1d4ed8" strokeWidth={2} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.infoLabel}>Penanggung Jawab</Text>
                  <Text style={styles.infoValue}>
                    {agenda.penanggung_jawab || 'Belum ditentukan'}
                  </Text>
                </View>
              </View>
            </View>
          </View>

          <View style={styles.card}>
            <View style={styles.sectionHeaderRow}>
              <FileText size={16} color={COLORS.hijau800} strokeWidth={2.1} />
              <Text style={styles.sectionTitle}>Deskripsi & Catatan</Text>
            </View>
            <Text style={styles.descText}>
              {agenda.deskripsi?.trim() || 'Tidak ada catatan atau deskripsi tambahan.'}
            </Text>
            {agenda.pembuat ? (
              <Text style={styles.creatorText}>Dicatat oleh: {agenda.pembuat}</Text>
            ) : null}
          </View>

          {canEditAgenda ? (
            <View style={styles.ctaRow}>
              <TouchableOpacity
                style={styles.deleteBtn}
                onPress={handleDelete}
                activeOpacity={0.85}
              >
                <Trash2 size={16} color={COLORS.bahaya} strokeWidth={2.2} />
                <Text style={styles.deleteBtnText}>Hapus</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.editBtn}
                onPress={() => navigation.navigate('AgendaForm', { id: agenda.id })}
                activeOpacity={0.85}
              >
                <Edit3 size={16} color={COLORS.putih} strokeWidth={2.2} />
                <Text style={styles.editBtnText}>Ubah Agenda</Text>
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
    paddingBottom: 24,
    borderBottomLeftRadius: 26,
    borderBottomRightRadius: 26,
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
    alignItems: 'center',
    justifyContent: 'center',
  },
  appbarTitle: { flex: 1, color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  appbarActions: { flexDirection: 'row', gap: 8 },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 10 },
  loadingText: {
    fontSize: 12.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  content: { padding: SPACING.md, gap: 12, paddingBottom: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 12,
    ...cardShadow,
  },
  cardTopMeta: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  badge: {
    paddingHorizontal: 11,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeText: { fontSize: 10.5, fontWeight: '800', letterSpacing: 0.3 },
  idPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  idPillText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  title: { fontSize: 15.5, fontWeight: '800', color: COLORS.tinta, lineHeight: 22 },
  infoBox: {
    backgroundColor: COLORS.hijau50,
    borderRadius: 14,
    padding: 12,
    gap: 10,
  },
  infoRow: { flexDirection: 'row', alignItems: 'center', gap: 11 },
  infoIconCircle: {
    width: 34,
    height: 34,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
  },
  infoDivider: {
    height: 1,
    backgroundColor: COLORS.garis,
  },
  infoLabel: { fontSize: 10.5, fontWeight: '700', color: COLORS.tintaLembut },
  infoValue: { fontSize: 12.5, fontWeight: '700', color: COLORS.tinta, marginTop: 1 },
  sectionHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
    paddingBottom: 8,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  sectionTitle: { fontSize: 13, fontWeight: '800', color: COLORS.tinta },
  descText: { fontSize: 12.5, lineHeight: 21, color: COLORS.tinta },
  creatorText: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    fontWeight: '600',
    paddingTop: 6,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
  },
  ctaRow: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 4,
  },
  deleteBtn: {
    flex: 1,
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.bahaya100,
    borderWidth: 1,
    borderColor: '#f5c2c2',
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 6,
  },
  deleteBtnText: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.bahaya,
  },
  editBtn: {
    flex: 1.6,
    height: 48,
    borderRadius: 14,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 7,
    ...cardShadow,
  },
  editBtnText: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.putih,
  },
});
