import React, { useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  KeyboardAvoidingView,
  Modal,
  Platform,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import { useNavigation, useRoute } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Calendar,
  Check,
  ChevronDown,
  Clock,
  FileText,
  MapPin,
  Save,
  Search,
  User,
  X,
} from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { syncAgendaH1Reminders } from '../services/notifications';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  AgendaFullItem,
  AgendaListResponse,
  AgendaStatus,
} from '../types/api';

const STATUS_OPTIONS: { key: AgendaStatus; label: string }[] = [
  { key: 'berjalan', label: 'Berjalan' },
  { key: 'draft', label: 'Draft' },
];

function formatDateInput(
  isoOrDb: string | null | undefined,
  fallbackHour = '08:00',
  offsetDays = 0
): string {
  if (!isoOrDb) {
    const d = new Date();
    if (offsetDays !== 0) d.setDate(d.getDate() + offsetDays);
    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const yyyy = d.getFullYear();
    return `${dd}-${mm}-${yyyy} ${fallbackHour}`;
  }
  const match = isoOrDb.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
  if (match) {
    return `${match[3]}-${match[2]}-${match[1]} ${match[4]}:${match[5]}`;
  }
  return isoOrDb;
}

function toBackendDateTime(val: string): string | null {
  const trimmed = val.trim();
  const indo = trimmed.match(/^(\d{2})-(\d{2})-(\d{4})\s+(\d{2}):(\d{2})$/);
  if (indo) {
    return `${indo[3]}-${indo[2]}-${indo[1]} ${indo[4]}:${indo[5]}`;
  }
  const iso = trimmed.match(/^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}):(\d{2})$/);
  if (iso) {
    return trimmed;
  }
  return null;
}

export function AgendaFormScreen() {
  const navigation = useNavigation<any>();
  const route = useRoute<any>();
  const insets = useSafeAreaInsets();
  const editId: number | undefined = route.params?.id;
  const isEdit = Boolean(editId);

  const [judul, setJudul] = useState('');
  const [mulai, setMulai] = useState(() => formatDateInput(null, '08:00'));
  const [selesai, setSelesai] = useState(() => formatDateInput(null, '10:00'));
  const [lokasi, setLokasi] = useState('');
  const [pjId, setPjId] = useState<number | null>(null);
  const [status, setStatus] = useState<AgendaStatus>('berjalan');
  const [deskripsi, setDeskripsi] = useState('');
  const [pengurusList, setPengurusList] = useState<
    { id: number; nama: string; jabatan: string }[]
  >([]);

  const [pjModalVisible, setPjModalVisible] = useState(false);
  const [pjSearch, setPjSearch] = useState('');

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    void (async () => {
      try {
        const listRes = await apiRequest<AgendaListResponse>('/agenda?per_page=1');
        setPengurusList(listRes.pengurus_list);

        if (editId) {
          const detailRes = await apiRequest<{ agenda: AgendaFullItem }>(
            `/agenda/${editId}`
          );
          const ag = detailRes.agenda;
          setJudul(ag.judul);
          setMulai(ag.mulai_formatted || formatDateInput(ag.mulai, '08:00'));
          setSelesai(ag.selesai_formatted || formatDateInput(ag.selesai, '10:00'));
          setLokasi(ag.lokasi);
          setPjId(ag.pj_id);
          setStatus(ag.status === 'draft' ? 'draft' : 'berjalan');
          setDeskripsi(ag.deskripsi ?? '');
        }
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Tidak dapat memuat data form.');
        navigation.goBack();
      } finally {
        setLoading(false);
      }
    })();
  }, [editId, navigation]);

  const selectedPj = useMemo(
    () => pengurusList.find((p) => p.id === pjId) ?? null,
    [pengurusList, pjId]
  );

  const filteredPengurus = useMemo(() => {
    const q = pjSearch.trim().toLowerCase();
    if (!q) return pengurusList;
    return pengurusList.filter(
      (p) =>
        p.nama.toLowerCase().includes(q) ||
        p.jabatan.toLowerCase().includes(q)
    );
  }, [pengurusList, pjSearch]);

  const applyQuickSchedule = (daysOffset: number) => {
    setMulai(formatDateInput(null, '08:00', daysOffset));
    setSelesai(formatDateInput(null, '10:00', daysOffset));
  };

  const handleSave = async () => {
    if (!judul.trim() || !lokasi.trim()) {
      Alert.alert('Data Belum Lengkap', 'Judul agenda dan lokasi wajib diisi.');
      return;
    }
    const mulaiBackend = toBackendDateTime(mulai);
    const selesaiBackend = toBackendDateTime(selesai);
    if (!mulaiBackend || !selesaiBackend) {
      Alert.alert(
        'Format Waktu Salah',
        'Gunakan format dd-mm-yyyy HH:mm, misalnya 15-12-2026 08:00.'
      );
      return;
    }

    setSaving(true);
    try {
      const payload = {
        judul: judul.trim(),
        mulai: mulaiBackend,
        selesai: selesaiBackend,
        lokasi: lokasi.trim(),
        pj_id: pjId,
        status,
        deskripsi: deskripsi.trim() || null,
      };

      const res = await apiRequest<{ message: string; agenda?: AgendaFullItem }>(
        isEdit ? `/agenda/${editId}` : '/agenda',
        {
          method: isEdit ? 'PUT' : 'POST',
          body: payload,
        }
      );
      if (res.agenda) {
        void syncAgendaH1Reminders([res.agenda]);
      }
      Alert.alert('Berhasil', res.message);
      navigation.goBack();
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Gagal menyimpan agenda.'
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <View style={styles.container}>
      <LinearGradient
        colors={['#175e34', COLORS.hijau800, COLORS.hijau900]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.appbar, { paddingTop: Math.max(insets.top + 10, 44) }]}
      >
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>
            {isEdit ? 'Ubah Agenda' : 'Tambah Agenda Baru'}
          </Text>
          <Text style={styles.appbarSub}>
            Atur jadwal kegiatan dan penanggung jawab
          </Text>
        </View>
      </LinearGradient>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <KeyboardAvoidingView
          style={{ flex: 1 }}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <ScrollView
            showsVerticalScrollIndicator={false}
            contentContainerStyle={styles.formContent}
            keyboardShouldPersistTaps="handled"
          >
            {/* Kartu 1: Informasi Kegiatan */}
            <View style={styles.card}>
              <View style={styles.cardHeader}>
                <Calendar size={16} color={COLORS.hijau800} strokeWidth={2.2} />
                <Text style={styles.cardTitle}>Informasi Kegiatan</Text>
              </View>

              <Text style={styles.label}>Judul Kegiatan *</Text>
              <TextInput
                style={styles.input}
                value={judul}
                onChangeText={setJudul}
                placeholder="Contoh: Rapat Koordinasi Pengurus"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Lokasi Pelaksanaan *</Text>
              <TextInput
                style={styles.input}
                value={lokasi}
                onChangeText={setLokasi}
                placeholder="Contoh: Aula Utama Al-Falah Putra"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>

            {/* Kartu 2: Jadwal & Waktu */}
            <View style={styles.card}>
              <View style={styles.cardHeaderRow}>
                <View style={styles.cardHeaderLeft}>
                  <Clock size={16} color={COLORS.emas800} strokeWidth={2.2} />
                  <Text style={styles.cardTitle}>Waktu Pelaksanaan</Text>
                </View>
                <View style={styles.quickDateRow}>
                  <TouchableOpacity
                    style={styles.quickDatePill}
                    onPress={() => applyQuickSchedule(0)}
                  >
                    <Text style={styles.quickDateText}>Hari Ini</Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={styles.quickDatePill}
                    onPress={() => applyQuickSchedule(1)}
                  >
                    <Text style={styles.quickDateText}>Besok</Text>
                  </TouchableOpacity>
                </View>
              </View>

              <Text style={styles.label}>Waktu Mulai (dd-mm-yyyy HH:mm) *</Text>
              <TextInput
                style={styles.input}
                value={mulai}
                onChangeText={setMulai}
                placeholder="15-12-2026 08:00"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <Text style={styles.label}>Waktu Selesai (dd-mm-yyyy HH:mm) *</Text>
              <TextInput
                style={styles.input}
                value={selesai}
                onChangeText={setSelesai}
                placeholder="15-12-2026 10:00"
                placeholderTextColor={COLORS.tintaLembut}
              />
            </View>

            {/* Kartu 3: Status, PJ (Dropdown + Cari) & Catatan */}
            <View style={styles.card}>
              <View style={styles.cardHeader}>
                <MapPin size={16} color={COLORS.hijau800} strokeWidth={2.2} />
                <Text style={styles.cardTitle}>Status & Penanggung Jawab</Text>
              </View>

              <Text style={styles.label}>Status Agenda</Text>
              <View style={styles.chipsWrap}>
                {STATUS_OPTIONS.map((opt) => {
                  const active = status === opt.key;
                  return (
                    <TouchableOpacity
                      key={opt.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setStatus(opt.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {opt.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>
              <Text style={{ fontSize: 11, color: COLORS.tintaLembut, marginTop: 6 }}>
                Agenda berstatus <Text style={{ fontWeight: '800', color: COLORS.hijau800 }}>Berjalan</Text> memicu pengingat otomatis H-1 sebelum tanggal mulai.
              </Text>

              <Text style={styles.label}>Penanggung Jawab (Pengurus)</Text>
              <TouchableOpacity
                style={styles.dropdownTrigger}
                onPress={() => {
                  setPjSearch('');
                  setPjModalVisible(true);
                }}
                activeOpacity={0.8}
              >
                <User size={16} color={COLORS.hijau800} />
                <Text
                  style={[
                    styles.dropdownValue,
                    !selectedPj && { color: COLORS.tintaLembut, fontWeight: '500' },
                  ]}
                  numberOfLines={1}
                >
                  {selectedPj
                    ? `${selectedPj.nama} (${selectedPj.jabatan})`
                    : 'Ketuk untuk cari & pilih pengurus...'}
                </Text>
                {selectedPj ? (
                  <TouchableOpacity
                    onPress={() => setPjId(null)}
                    style={styles.clearInlineBtn}
                    hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}
                  >
                    <X size={14} color={COLORS.tintaLembut} />
                  </TouchableOpacity>
                ) : null}
                <ChevronDown size={18} color={COLORS.tintaLembut} />
              </TouchableOpacity>

              <View style={styles.descLabelRow}>
                <FileText size={13} color={COLORS.tintaLembut} />
                <Text style={[styles.label, { marginTop: 0, marginBottom: 0 }]}>
                  Deskripsi / Catatan
                </Text>
              </View>
              <TextInput
                style={[styles.input, styles.textArea]}
                value={deskripsi}
                onChangeText={setDeskripsi}
                placeholder="Tulis rincian agenda atau catatan persiapan..."
                placeholderTextColor={COLORS.tintaLembut}
                multiline
                textAlignVertical="top"
              />
            </View>

            <TouchableOpacity
              style={styles.saveBtn}
              onPress={() => void handleSave()}
              disabled={saving}
              activeOpacity={0.85}
            >
              {saving ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Save size={18} color={COLORS.putih} strokeWidth={2} />
                  <Text style={styles.saveBtnText}>
                    {isEdit ? 'Simpan Perubahan' : 'Simpan Agenda'}
                  </Text>
                </>
              )}
            </TouchableOpacity>
          </ScrollView>
        </KeyboardAvoidingView>
      )}

      {/* Searchable Dropdown Modal untuk Penanggung Jawab */}
      <Modal
        visible={pjModalVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setPjModalVisible(false)}
      >
        <View style={styles.modalBackdrop}>
          <KeyboardAvoidingView
            behavior={Platform.OS === 'ios' ? 'padding' : undefined}
            style={styles.modalSheet}
          >
            <View style={styles.modalHandle} />
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Pilih Penanggung Jawab</Text>
              <TouchableOpacity
                onPress={() => setPjModalVisible(false)}
                style={styles.modalClose}
              >
                <X size={18} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <View style={styles.modalSearchBox}>
              <Search size={16} color={COLORS.tintaLembut} />
              <TextInput
                style={styles.modalSearchInput}
                value={pjSearch}
                onChangeText={setPjSearch}
                placeholder="Ketik nama atau jabatan pengurus..."
                placeholderTextColor={COLORS.tintaLembut}
                autoFocus
              />
              {pjSearch ? (
                <TouchableOpacity onPress={() => setPjSearch('')}>
                  <X size={15} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              ) : null}
            </View>

            <FlatList
              data={filteredPengurus}
              keyExtractor={(item) => String(item.id)}
              keyboardShouldPersistTaps="handled"
              contentContainerStyle={{ paddingBottom: 16 }}
              ListHeaderComponent={
                !pjSearch.trim() ? (
                  <TouchableOpacity
                    style={[
                      styles.pjOptionRow,
                      pjId === null && styles.pjOptionRowActive,
                    ]}
                    onPress={() => {
                      setPjId(null);
                      setPjModalVisible(false);
                    }}
                  >
                    <View style={{ flex: 1 }}>
                      <Text style={styles.pjOptionName}>
                        Tanpa Penanggung Jawab
                      </Text>
                      <Text style={styles.pjOptionRole}>
                        Kosongkan pilihan pengurus
                      </Text>
                    </View>
                    {pjId === null ? (
                      <Check size={18} color={COLORS.hijau800} strokeWidth={2.4} />
                    ) : null}
                  </TouchableOpacity>
                ) : undefined
              }
              renderItem={({ item }) => {
                const active = pjId === item.id;
                return (
                  <TouchableOpacity
                    style={[styles.pjOptionRow, active && styles.pjOptionRowActive]}
                    onPress={() => {
                      setPjId(item.id);
                      setPjModalVisible(false);
                    }}
                  >
                    <View style={styles.pjAvatarCircle}>
                      <Text style={styles.pjAvatarText}>
                        {(item.nama.trim()[0] || 'P').toUpperCase()}
                      </Text>
                    </View>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.pjOptionName} numberOfLines={1}>
                        {item.nama}
                      </Text>
                      <Text style={styles.pjOptionRole} numberOfLines={1}>
                        {item.jabatan}
                      </Text>
                    </View>
                    {active ? (
                      <Check size={18} color={COLORS.hijau800} strokeWidth={2.4} />
                    ) : null}
                  </TouchableOpacity>
                );
              }}
              ListEmptyComponent={
                <View style={styles.modalEmpty}>
                  <Text style={styles.modalEmptyText}>
                    Tidak ditemukan pengurus dengan kata kunci "{pjSearch}".
                  </Text>
                </View>
              }
            />
          </KeyboardAvoidingView>
        </View>
      </Modal>
    </View>
  );
}

const cardShadow = Platform.select({
  ios: {
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
  },
  android: {
    elevation: 2,
  },
});

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    paddingBottom: 18,
    paddingHorizontal: SPACING.md,
    borderBottomLeftRadius: 24,
    borderBottomRightRadius: 24,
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
  appbarTitle: { color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  appbarSub: { color: COLORS.hijau100, fontSize: 11, marginTop: 1 },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  formContent: { padding: SPACING.md, gap: 12, paddingBottom: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    ...cardShadow,
  },
  cardHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
    paddingBottom: 8,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  cardHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingBottom: 8,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  cardHeaderLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
  },
  cardTitle: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  quickDateRow: {
    flexDirection: 'row',
    gap: 6,
  },
  quickDatePill: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  quickDateText: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  label: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tinta,
    marginBottom: 5,
    marginTop: 11,
  },
  descLabelRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    marginTop: 12,
    marginBottom: 5,
  },
  input: {
    height: 46,
    borderWidth: 1.2,
    borderColor: COLORS.inputBorder,
    borderRadius: 12,
    paddingHorizontal: 13,
    fontSize: 12.5,
    color: COLORS.tinta,
    backgroundColor: COLORS.putih,
  },
  textArea: {
    height: 92,
    paddingTop: 11,
  },
  chipsWrap: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginTop: 2,
  },
  chip: {
    paddingHorizontal: 13,
    paddingVertical: 7.5,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1.2,
    borderColor: COLORS.garis,
  },
  chipActive: {
    backgroundColor: COLORS.hijau800,
    borderColor: COLORS.hijau800,
  },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  dropdownTrigger: {
    height: 48,
    borderWidth: 1.2,
    borderColor: COLORS.inputBorder,
    borderRadius: 12,
    paddingHorizontal: 13,
    backgroundColor: COLORS.putih,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 9,
  },
  dropdownValue: {
    flex: 1,
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  clearInlineBtn: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: COLORS.hijau50,
    justifyContent: 'center',
    alignItems: 'center',
  },
  saveBtn: {
    marginTop: 4,
    height: 50,
    borderRadius: 14,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    ...cardShadow,
  },
  saveBtnText: { color: COLORS.putih, fontSize: 13.5, fontWeight: '800' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 61, 33, 0.45)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: COLORS.putih,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    paddingHorizontal: SPACING.md,
    paddingTop: 10,
    paddingBottom: 24,
    maxHeight: '78%',
  },
  modalHandle: {
    width: 42,
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.garis,
    alignSelf: 'center',
    marginBottom: 12,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 12,
  },
  modalTitle: {
    fontSize: 15,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  modalClose: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: COLORS.hijau50,
    justifyContent: 'center',
    alignItems: 'center',
  },
  modalSearchBox: {
    height: 44,
    borderRadius: 12,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginBottom: 10,
  },
  modalSearchInput: {
    flex: 1,
    fontSize: 12.5,
    color: COLORS.tinta,
  },
  pjOptionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 11,
    paddingVertical: 11,
    paddingHorizontal: 12,
    borderRadius: 12,
    marginBottom: 4,
  },
  pjOptionRowActive: {
    backgroundColor: COLORS.hijau100,
  },
  pjAvatarCircle: {
    width: 36,
    height: 36,
    borderRadius: 12,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    alignItems: 'center',
    justifyContent: 'center',
  },
  pjAvatarText: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  pjOptionName: {
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  pjOptionRole: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  modalEmpty: {
    paddingVertical: 28,
    alignItems: 'center',
  },
  modalEmptyText: {
    fontSize: 12,
    color: COLORS.tintaLembut,
    textAlign: 'center',
  },
});
