import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Modal,
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  CheckCircle2,
  ChevronDown,
  Clock,
  Send,
  X,
  XCircle,
} from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  AbsensiKorlapResponse,
  AbsensiStatusKey,
  WaktuSholatKey,
} from '../types/api';

const SHOLAT_TABS: { key: WaktuSholatKey; label: string }[] = [
  { key: 'subuh', label: 'Subuh' },
  { key: 'dzuhur', label: 'Dzuhur' },
  { key: 'ashar', label: 'Ashar' },
  { key: 'maghrib', label: 'Maghrib' },
  { key: 'isya', label: 'Isya' },
];

const STATUS_PILLS: { key: AbsensiStatusKey; label: string }[] = [
  { key: 'hadir', label: 'Hadir' },
  { key: 'sakit', label: 'Sakit' },
  { key: 'izin', label: 'Izin' },
  { key: 'alfa', label: 'Alfa' },
];

function CountdownBanner({
  targetEpochMs,
  fase,
}: {
  targetEpochMs: number;
  fase: string;
}) {
  const [clockNow, setClockNow] = useState(Date.now());

  useEffect(() => {
    const timer = setInterval(() => setClockNow(Date.now()), 1000);
    return () => clearInterval(timer);
  }, []);

  const secondsRemaining = Math.max(
    0,
    Math.floor((targetEpochMs - clockNow) / 1000)
  );
  const countdownLabel = `${String(Math.floor(secondsRemaining / 3600)).padStart(2, '0')}:${String(
    Math.floor((secondsRemaining % 3600) / 60)
  ).padStart(2, '0')}:${String(secondsRemaining % 60).padStart(2, '0')}`;
  const countdownTitle =
    fase === 'tepat'
      ? 'Batas tepat waktu'
      : fase === 'telat'
        ? 'Presensi ditutup dalam'
        : 'Presensi dibuka dalam';

  return (
    <View style={styles.countdownRow}>
      <View style={styles.clockIcon}>
        <Clock size={18} color={COLORS.hijau800} />
      </View>
      <View style={{ flex: 1 }}>
        <Text style={styles.countdownCaption}>{countdownTitle}</Text>
        <Text style={styles.countdownValue}>{countdownLabel}</Text>
      </View>
      <Text style={styles.phaseBadge}>
        {fase === 'tepat'
          ? 'TEPAT WAKTU'
          : fase === 'telat'
            ? 'TERLAMBAT'
            : 'DITUTUP'}
      </Text>
    </View>
  );
}

export function AbsensiKorlapScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [selectedSholat, setSelectedSholat] = useState<WaktuSholatKey | null>(null);
  const [formData, setFormData] = useState<AbsensiKorlapResponse | null>(null);
  const [koordinatorId, setKoordinatorId] = useState<number | null>(null);
  const [koordinatorModalVisible, setKoordinatorModalVisible] = useState(false);
  const [presensi, setPresensi] = useState<
    Record<string, { status: AbsensiStatusKey; keterangan: string }>
  >({});

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const loadForm = useCallback(
    async (sholatOverride?: WaktuSholatKey | null, isRefresh = false) => {
      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      try {
        const target = sholatOverride !== undefined ? sholatOverride : selectedSholat;
        const qs = target ? `?sholat=${target}` : '';
        const res = await apiRequest<AbsensiKorlapResponse>(
          `/absensi-sholat/korlap${qs}`
        );
        setFormData(res);
        setSelectedSholat(res.nama_sholat);
        setKoordinatorId(
          res.koordinator_terpilih_user_id ?? res.koordinator_accounts[0]?.id ?? null
        );

        const initialMap: Record<
          string,
          { status: AbsensiStatusKey; keterangan: string }
        > = {};
        for (const p of res.anggotas) {
          const hist = res.riwayat_hari_ini?.[String(p.id)];
          initialMap[String(p.id)] = {
            status: hist?.status ?? 'hadir',
            keterangan: hist?.keterangan ?? '',
          };
        }
        setPresensi(initialMap);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat form presensi korlap.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [selectedSholat]
  );

  useEffect(() => {
    void loadForm(null, false);
  }, []);

  const handleSelectSholat = (s: WaktuSholatKey) => {
    setSelectedSholat(s);
    void loadForm(s, false);
  };

  const handleSubmit = async () => {
    if (!formData) return;
    if (!formData.is_bisa_absen) {
      Alert.alert('Presensi Ditutup', formData.pesan_status);
      return;
    }
    if (!koordinatorId) {
      Alert.alert('Koordinator Wajib', 'Pilih nama Koordinator terlebih dahulu.');
      return;
    }
    if (formData.anggotas.length === 0) {
      Alert.alert('Daftar Kosong', 'Belum ada petugas aktif untuk waktu sholat ini.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await apiRequest<{ message: string }>('/absensi-sholat/korlap', {
        method: 'POST',
        body: {
          waktu_sholat: formData.nama_sholat,
          koordinator_user_id: koordinatorId,
          presensi,
        },
      });
      Alert.alert('Berhasil', res.message);
      void loadForm(formData.nama_sholat, true);
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Gagal mengirim presensi korlap.'
      );
    } finally {
      setSubmitting(false);
    }
  };

  const selectedKoordinator = formData?.koordinator_accounts.find(
    (account) => account.id === koordinatorId
  );
  const selectedSchedule = formData?.jadwals.find(
    (schedule) => schedule.nama_sholat === formData.nama_sholat
  );

  return (
    <View style={styles.container}>
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.appbar, { paddingTop: Math.max(insets.top + 12, 46) }]}
      >
        <View style={styles.appbarRow}>
          <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
            <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={styles.appbarTitle}>Presensi Korlap Sholat</Text>
            <Text style={styles.appbarSub}>
              {formData?.today_formatted || 'Input cepat kehadiran jamaah'}
            </Text>
          </View>
        </View>
      </LinearGradient>

      {loading && !formData ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : formData ? (
        <ScrollView
          contentContainerStyle={styles.content}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadForm(formData.nama_sholat, true)}
              colors={[COLORS.hijau800]}
            />
          }
        >
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.sholatBar}
          >
            {SHOLAT_TABS.map((s) => {
              const active = (selectedSholat ?? formData?.nama_sholat) === s.key;
              return (
                <TouchableOpacity
                  key={s.key}
                  style={[styles.sholatPill, active && styles.sholatPillActive]}
                  onPress={() => handleSelectSholat(s.key)}
                >
                  <Text
                    style={[styles.sholatPillText, active && styles.sholatPillTextActive]}
                  >
                    {s.label}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </ScrollView>

          <View
            style={[
              styles.statusCard,
              formData.is_bisa_absen ? styles.statusOpen : styles.statusClosed,
            ]}
          >
            {formData.is_bisa_absen ? (
              <CheckCircle2 size={22} color={COLORS.hijau800} />
            ) : (
              <XCircle size={22} color={COLORS.bahaya} />
            )}
            <View style={{ flex: 1 }}>
              <Text
                style={[
                  styles.statusTitle,
                  { color: formData.is_bisa_absen ? COLORS.hijau800 : COLORS.bahaya },
                ]}
              >
                Sholat {formData.nama_sholat_label} •{' '}
                {formData.is_bisa_absen ? 'Presensi Dibuka' : 'Presensi Ditutup'}
              </Text>
              <Text style={styles.statusDesc}>{formData.pesan_status}</Text>
              {formData.sudah_diabsen ? (
                <View style={styles.recordedBadge}>
                  <Clock size={12} color={COLORS.emas800} />
                  <Text style={styles.recordedText}>
                    Sudah tersimpan hari ini (kirim ulang untuk memperbarui)
                  </Text>
                </View>
              ) : null}
            </View>
          </View>

          <View style={styles.scheduleCard}>
            <CountdownBanner
              targetEpochMs={formData.target_epoch_ms}
              fase={formData.fase}
            />
            <View style={styles.scheduleTimes}>
              {[
                { label: 'Buka', value: selectedSchedule?.jam_buka },
                { label: 'Tepat', value: selectedSchedule?.jam_tepat },
                { label: 'Tutup', value: selectedSchedule?.jam_tutup },
              ].map((time) => (
                <View key={time.label} style={styles.scheduleTime}>
                  <Text style={styles.scheduleTimeLabel}>{time.label}</Text>
                  <Text style={styles.scheduleTimeValue}>{time.value ?? '--:--'}</Text>
                </View>
              ))}
            </View>
          </View>

          <View style={styles.card}>
            <Text style={styles.sectionTitle}>1. Pilih Koordinator Bertugas</Text>
            <TouchableOpacity
              style={styles.coordinatorSelect}
              onPress={() => setKoordinatorModalVisible(true)}
            >
              <View style={{ flex: 1 }}>
                <Text style={styles.coordinatorName}>
                  {selectedKoordinator?.nama ?? 'Pilih akun koordinator'}
                </Text>
                <Text style={styles.coordinatorRole}>
                  {selectedKoordinator?.role_label ?? 'Admin, Ketua Umum, atau Ketua II'}
                </Text>
              </View>
              <ChevronDown size={18} color={COLORS.hijau800} />
            </TouchableOpacity>
          </View>

          <View style={styles.card}>
            <Text style={styles.sectionTitle}>
              2. Daftar Petugas Sholat {formData.nama_sholat_label} (
              {formData.anggotas.length})
            </Text>

            {formData.anggotas.length === 0 ? (
              <Text style={styles.emptyText}>
                Belum ada petugas aktif untuk waktu sholat ini.
              </Text>
            ) : (
              formData.anggotas.map((p) => {
                const entry = presensi[String(p.id)] ?? {
                  status: 'hadir' as AbsensiStatusKey,
                  keterangan: '',
                };
                return (
                  <View key={p.id} style={styles.petugasRow}>
                    <View style={styles.petugasHeader}>
                      <Text style={styles.petugasName}>{p.nama}</Text>
                      <Text style={styles.petugasBagian}>
                        {p.bagian === 'koordinator' ? 'Koordinator' : 'Anggota'}
                      </Text>
                    </View>

                    <View style={styles.statusRow}>
                      {STATUS_PILLS.map((st) => {
                        const active = entry.status === st.key;
                        return (
                          <TouchableOpacity
                            key={st.key}
                            style={[
                              styles.stPill,
                              active && styles.stPillActive,
                              active && st.key === 'alfa' && { backgroundColor: COLORS.bahaya, borderColor: COLORS.bahaya },
                              active && (st.key === 'sakit' || st.key === 'izin') && { backgroundColor: COLORS.emas800, borderColor: COLORS.emas800 },
                            ]}
                            onPress={() =>
                              setPresensi((prev) => ({
                                ...prev,
                                [String(p.id)]: { ...entry, status: st.key },
                              }))
                            }
                          >
                            <Text
                              style={[
                                styles.stPillText,
                                active && styles.stPillTextActive,
                              ]}
                            >
                              {st.label}
                            </Text>
                          </TouchableOpacity>
                        );
                      })}
                    </View>

                    {entry.status !== 'hadir' ? (
                      <TextInput
                        style={styles.ketInput}
                        value={entry.keterangan}
                        onChangeText={(txt) =>
                          setPresensi((prev) => ({
                            ...prev,
                            [String(p.id)]: { ...entry, keterangan: txt },
                          }))
                        }
                        placeholder="Alasan / keterangan (opsional)"
                        placeholderTextColor={COLORS.tintaLembut}
                      />
                    ) : null}
                  </View>
                );
              })
            )}
          </View>

          <TouchableOpacity
            style={[
              styles.submitBtn,
              !formData.is_bisa_absen && styles.submitBtnDisabled,
            ]}
            onPress={() => void handleSubmit()}
            disabled={submitting}
          >
            {submitting ? (
              <ActivityIndicator color={COLORS.putih} />
            ) : (
              <>
                <Send size={18} color={COLORS.putih} />
                <Text style={styles.submitBtnText}>
                  Kirim Presensi {formData.nama_sholat_label}
                </Text>
              </>
            )}
          </TouchableOpacity>
        </ScrollView>
      ) : null}

      <Modal
        transparent
        animationType="fade"
        visible={koordinatorModalVisible}
        onRequestClose={() => setKoordinatorModalVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <View style={styles.modalHeader}>
              <View style={{ flex: 1 }}>
                <Text style={styles.modalTitle}>Pilih Koordinator</Text>
                <Text style={styles.modalSubtitle}>Akun dengan akses presensi sholat</Text>
              </View>
              <TouchableOpacity
                style={styles.modalClose}
                onPress={() => setKoordinatorModalVisible(false)}
              >
                <X size={18} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>
            <ScrollView style={styles.accountList}>
              {formData?.koordinator_accounts.map((account) => {
                const active = account.id === koordinatorId;
                return (
                  <TouchableOpacity
                    key={account.id}
                    style={[styles.accountOption, active && styles.accountOptionActive]}
                    onPress={() => {
                      setKoordinatorId(account.id);
                      setKoordinatorModalVisible(false);
                    }}
                  >
                    <View style={{ flex: 1 }}>
                      <Text style={styles.accountName}>{account.nama}</Text>
                      <Text style={styles.accountRole}>{account.role_label}</Text>
                    </View>
                    {active ? <CheckCircle2 size={18} color={COLORS.hijau800} /> : null}
                  </TouchableOpacity>
                );
              })}
            </ScrollView>
            {!formData?.koordinator_accounts.length ? (
              <Text style={styles.emptyText}>Belum ada akun aktif untuk peran tersebut.</Text>
            ) : null}
          </View>
        </View>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    paddingHorizontal: SPACING.md,
    paddingBottom: 16,
    borderBottomLeftRadius: 24,
    borderBottomRightRadius: 24,
    gap: 12,
  },
  appbarRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  iconBtn: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.16)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  appbarTitle: { color: COLORS.putih, fontSize: 17, fontWeight: '800' },
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11.5, marginTop: 2 },
  sholatBar: { alignItems: 'center', gap: 8, paddingVertical: 2 },
  sholatPill: {
    paddingHorizontal: 15,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  sholatPillActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  sholatPillText: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  sholatPillTextActive: { color: COLORS.putih },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: SPACING.md, gap: 12, paddingBottom: 40 },
  scheduleCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 12,
  },
  countdownRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  clockIcon: {
    width: 38,
    height: 38,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: COLORS.hijau100,
  },
  countdownCaption: { fontSize: 11.5, color: COLORS.tintaLembut, fontWeight: '700' },
  countdownValue: { fontSize: 20, color: COLORS.hijau900, fontWeight: '900', marginTop: 2 },
  phaseBadge: {
    overflow: 'hidden',
    color: COLORS.hijau800,
    backgroundColor: COLORS.hijau100,
    borderRadius: RADIUS.full,
    paddingHorizontal: 8,
    paddingVertical: 5,
    fontSize: 9.5,
    fontWeight: '900',
  },
  scheduleTimes: { flexDirection: 'row', gap: 8 },
  scheduleTime: {
    flex: 1,
    alignItems: 'center',
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.sm,
    paddingVertical: 8,
  },
  scheduleTimeLabel: { fontSize: 10.5, color: COLORS.tintaLembut, fontWeight: '700' },
  scheduleTimeValue: { fontSize: 13, color: COLORS.tinta, fontWeight: '800', marginTop: 2 },
  statusCard: {
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    padding: SPACING.md,
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
  },
  statusOpen: { backgroundColor: COLORS.hijau100, borderColor: COLORS.hijau300 },
  statusClosed: { backgroundColor: COLORS.bahaya100, borderColor: '#f5b8b8' },
  statusTitle: { fontSize: 13.5, fontWeight: '800' },
  statusDesc: { fontSize: 11.5, color: COLORS.tinta, marginTop: 3, lineHeight: 18 },
  recordedBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    marginTop: 6,
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: RADIUS.sm,
    alignSelf: 'flex-start',
  },
  recordedText: { fontSize: 11, fontWeight: '700', color: COLORS.emas800 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 10,
  },
  sectionTitle: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  coordinatorSelect: {
    minHeight: 54,
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    paddingVertical: 8,
    gap: 8,
  },
  coordinatorName: { fontSize: 13, fontWeight: '800', color: COLORS.tinta },
  coordinatorRole: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 2 },
  emptyText: { fontSize: 12, color: COLORS.tintaLembut },
  petugasRow: {
    paddingVertical: 10,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
    gap: 8,
  },
  petugasHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  petugasName: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  petugasBagian: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  statusRow: { flexDirection: 'row', gap: 6 },
  stPill: {
    flex: 1,
    height: 36,
    borderRadius: RADIUS.sm,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
  },
  stPillActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  stPillText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  stPillTextActive: { color: COLORS.putih },
  ketInput: {
    height: 40,
    borderRadius: RADIUS.sm,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 10,
    fontSize: 12,
    color: COLORS.tinta,
  },
  submitBtn: {
    height: 50,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  submitBtnDisabled: { backgroundColor: COLORS.tintaLembut, opacity: 0.7 },
  submitBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '800' },
  modalOverlay: {
    flex: 1,
    justifyContent: 'center',
    padding: SPACING.md,
    backgroundColor: 'rgba(0,0,0,0.45)',
  },
  modalBox: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 8,
  },
  modalHeader: { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 4 },
  modalTitle: { fontSize: 16, fontWeight: '800', color: COLORS.tinta },
  modalSubtitle: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 3 },
  accountList: { maxHeight: 360 },
  modalClose: {
    width: 34,
    height: 34,
    borderRadius: RADIUS.full,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: COLORS.hijau50,
  },
  accountOption: {
    minHeight: 52,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingHorizontal: 10,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.md,
  },
  accountOptionActive: { borderColor: COLORS.hijau700, backgroundColor: COLORS.hijau50 },
  accountName: { fontSize: 13, fontWeight: '800', color: COLORS.tinta },
  accountRole: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 2 },
});
