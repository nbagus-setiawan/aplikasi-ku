import React, { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Linking,
  Modal,
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import * as Clipboard from 'expo-clipboard';
import { LinearGradient } from 'expo-linear-gradient';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { AnimatedNumber } from '../components/AnimatedNumber';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  Check,
  CheckSquare,
  ChevronLeft,
  ChevronRight,
  Clock,
  Copy,
  Edit3,
  ExternalLink,
  FileDown,
  Plus,
  Save,
  Send,
  Share2,
  Trash2,
  UserPlus,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import {
  ApiError,
  apiRequest,
  downloadAndSharePdf,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  AbsensiAdminResponse,
  AbsensiJadwalItem,
  AbsensiLogItem,
  AbsensiPetugasItem,
  AbsensiRekapItem,
  AbsensiStatusKey,
  WaktuSholatKey,
} from '../types/api';

type AdminTab = 'monitoring' | 'log' | 'rekap' | 'petugas' | 'jadwal';

const SHOLAT_OPTIONS: { key: WaktuSholatKey; label: string }[] = [
  { key: 'subuh', label: 'Subuh' },
  { key: 'dzuhur', label: 'Dzuhur' },
  { key: 'ashar', label: 'Ashar' },
  { key: 'maghrib', label: 'Maghrib' },
  { key: 'isya', label: 'Isya' },
];

const STATUS_OPTIONS: { key: AbsensiStatusKey; label: string }[] = [
  { key: 'hadir', label: 'Hadir' },
  { key: 'sakit', label: 'Sakit' },
  { key: 'izin', label: 'Izin' },
  { key: 'alfa', label: 'Alfa' },
];

function shiftDate(ymd: string, deltaDays: number): string {
  const parts = ymd.split('-').map(Number);
  const d = new Date(parts[0], parts[1] - 1, parts[2] + deltaDays);
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
}

function logBadgeColors(status: AbsensiStatusKey) {
  switch (status) {
    case 'hadir':
      return { bg: COLORS.hijau100, text: COLORS.hijau800, label: 'Hadir' };
    case 'sakit':
      return { bg: COLORS.emas100, text: COLORS.emas800, label: 'Sakit' };
    case 'izin':
      return { bg: '#e3effa', text: '#1d4ed8', label: 'Izin' };
    default:
      return { bg: COLORS.bahaya100, text: COLORS.bahaya, label: 'Alfa' };
  }
}

function getEmptySholatNotice(
  waktuSholat: WaktuSholatKey,
  tanggalTerpilih: string,
  jadwals: AbsensiJadwalItem[]
): string {
  const now = new Date();
  const todayYmd = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  if (tanggalTerpilih > todayYmd) {
    return '⏳ Belum dimulai (Mendatang)';
  }
  if (tanggalTerpilih === todayYmd) {
    const jadwal = jadwals.find((j) => j.nama_sholat === waktuSholat);
    if (jadwal?.is_buka_manual === 'buka') {
      return 'Sedang dibuka — belum ada presensi masuk';
    }
    if (jadwal?.is_buka_manual === 'tutup') {
      return '⏳ Belum dimulai';
    }
    const nowHm = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    const jamBuka = (jadwal?.jam_buka || '00:00').slice(0, 5);
    const jamTutup = (jadwal?.jam_tutup || '23:59').slice(0, 5);
    if (nowHm < jamBuka) {
      return '⏳ Belum dimulai';
    }
    if (nowHm >= jamBuka && nowHm <= jamTutup) {
      return 'Sedang dibuka — belum ada presensi masuk';
    }
    return 'Belum diabsen';
  }
  return 'Belum diabsen';
}

export function AbsensiSholatAdminScreen() {
  const { user } = useAuth();
  const canManageAbsensi =
    user?.role === 'admin_super' || Boolean(user?.permissions?.absensi_sholat);
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const now = new Date();
  const initialDate = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  const initialMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;

  const [tab, setTab] = useState<AdminTab>('monitoring');
  const [tanggal, setTanggal] = useState(initialDate);
  const [bulan, setBulan] = useState(initialMonth);
  const [filterSholat, setFilterSholat] = useState<'' | WaktuSholatKey>('');
  const [filterStatus, setFilterStatus] = useState<'' | AbsensiStatusKey>('');

  const [data, setData] = useState<AbsensiAdminResponse | null>(null);
  const [jadwalEdits, setJadwalEdits] = useState<Record<string, AbsensiJadwalItem>>({});
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [savingJadwal, setSavingJadwal] = useState(false);
  const [downloadingPdf, setDownloadingPdf] = useState(false);

  // Modal bagikan ke WhatsApp
  const [waModalVisible, setWaModalVisible] = useState(false);
  const [waText, setWaText] = useState('');
  const [waCopied, setWaCopied] = useState(false);
  const [linkCopied, setLinkCopied] = useState(false);

  // Modal koreksi log
  const [editingLog, setEditingLog] = useState<AbsensiLogItem | null>(null);
  const [logTanggal, setLogTanggal] = useState(initialDate);
  const [logSholat, setLogSholat] = useState<WaktuSholatKey>('subuh');
  const [logJam, setLogJam] = useState('04:30');
  const [logStatus, setLogStatus] = useState<AbsensiStatusKey>('hadir');
  const [logKatWaktu, setLogKatWaktu] = useState<'tepat_waktu' | 'terlambat'>('tepat_waktu');
  const [logKet, setLogKet] = useState('');
  const [savingLog, setSavingLog] = useState(false);

  // Modal tambah log presensi manual
  const [addLogModalVisible, setAddLogModalVisible] = useState(false);
  const [addLogPetugasId, setAddLogPetugasId] = useState<number | null>(null);
  const [addLogTanggal, setAddLogTanggal] = useState(initialDate);
  const [addLogSholat, setAddLogSholat] = useState<WaktuSholatKey>('subuh');
  const [addLogJam, setAddLogJam] = useState('04:30');
  const [addLogStatus, setAddLogStatus] = useState<AbsensiStatusKey>('hadir');
  const [addLogKatWaktu, setAddLogKatWaktu] = useState<'tepat_waktu' | 'terlambat'>('tepat_waktu');
  const [addLogKet, setAddLogKet] = useState('');
  const [savingAddLog, setSavingAddLog] = useState(false);

  // Modal tambah/edit petugas
  const [petugasModalVisible, setPetugasModalVisible] = useState(false);
  const [editingPetugas, setEditingPetugas] = useState<AbsensiPetugasItem | null>(null);
  const [sumberNama, setSumberNama] = useState<'manual' | 'pengurus'>('manual');
  const [selectedPengurusId, setSelectedPengurusId] = useState<number | null>(null);
  const [petugasNama, setPetugasNama] = useState('');
  const [petugasBagian, setPetugasBagian] = useState<'koordinator' | 'anggota'>('anggota');
  const [petugasStatus, setPetugasStatus] = useState<'aktif' | 'nonaktif'>('aktif');
  const [petugasJadwals, setPetugasJadwals] = useState<WaktuSholatKey[]>([
    'subuh',
    'dzuhur',
    'ashar',
    'maghrib',
    'isya',
  ]);
  const [petugasKet, setPetugasKet] = useState('');
  const [savingPetugas, setSavingPetugas] = useState(false);

  const loadData = useCallback(
    async (isRefresh = false) => {
      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      try {
        const params = new URLSearchParams();
        params.set('tanggal', tanggal);
        params.set('bulan', bulan);
        params.set('per_page', '40');
        if (filterSholat) params.set('filter_sholat', filterSholat);
        if (filterStatus) params.set('filter_status', filterStatus);

        const res = await apiRequest<AbsensiAdminResponse>(
          `/absensi-sholat?${params.toString()}`
        );
        setData(res);
        const jMap: Record<string, AbsensiJadwalItem> = {};
        for (const j of res.jadwals) {
          jMap[j.nama_sholat] = { ...j };
        }
        setJadwalEdits(jMap);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat absensi sholat.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [bulan, filterSholat, filterStatus, tanggal]
  );

  useFocusEffect(
    useCallback(() => {
      void loadData(false);
    }, [loadData])
  );

  const handleSaveJadwal = async () => {
    setSavingJadwal(true);
    try {
      const payload: Record<string, any> = {};
      for (const [k, v] of Object.entries(jadwalEdits)) {
        payload[k] = {
          jam_buka: v.jam_buka,
          jam_tepat: v.jam_tepat,
          jam_tutup: v.jam_tutup,
          is_buka_manual: v.is_buka_manual,
        };
      }
      const res = await apiRequest<{ message: string }>('/absensi-sholat/jadwal', {
        method: 'PUT',
        body: { jadwals: payload },
      });
      Alert.alert('Berhasil', res.message);
      void loadData(true);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal menyimpan jadwal sholat.'
      );
    } finally {
      setSavingJadwal(false);
    }
  };

  const openLogModal = (log: AbsensiLogItem) => {
    setEditingLog(log);
    setLogTanggal(log.tanggal || tanggal);
    setLogSholat(log.waktu_sholat);
    setLogJam((log.jam_absen || '04:30').slice(0, 5));
    setLogStatus(log.status);
    setLogKatWaktu(log.kategori_waktu ?? 'tepat_waktu');
    setLogKet(log.keterangan ?? '');
  };

  const handleSaveLog = async () => {
    if (!editingLog) return;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(logTanggal.trim())) {
      Alert.alert('Perhatian', 'Format tanggal harus YYYY-MM-DD (contoh: 2026-12-04).');
      return;
    }
    if (logJam.trim() && !/^\d{2}:\d{2}$/.test(logJam.trim())) {
      Alert.alert('Perhatian', 'Format jam harus HH:MM (contoh: 04:45).');
      return;
    }
    setSavingLog(true);
    try {
      const res = await apiRequest<{ message: string }>(
        `/absensi-sholat/log/${editingLog.id}`,
        {
          method: 'PUT',
          body: {
            tanggal: logTanggal.trim(),
            waktu_sholat: logSholat,
            jam_absen: logJam.trim() || null,
            status: logStatus,
            kategori_waktu: logStatus === 'hadir' ? logKatWaktu : null,
            keterangan: logKet.trim() || null,
          },
        }
      );
      Alert.alert('Berhasil', res.message);
      setEditingLog(null);
      void loadData(true);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal memperbarui log presensi.'
      );
    } finally {
      setSavingLog(false);
    }
  };

  const openAddLogModal = () => {
    const firstActive = data?.petugas_list.find((p) => p.status === 'aktif') ?? data?.petugas_list[0];
    const nowTime = new Date();
    const hhmm = `${String(nowTime.getHours()).padStart(2, '0')}:${String(nowTime.getMinutes()).padStart(2, '0')}`;
    setAddLogPetugasId(firstActive ? firstActive.id : null);
    setAddLogTanggal(tanggal);
    setAddLogSholat(filterSholat || 'subuh');
    setAddLogJam(hhmm);
    setAddLogStatus('hadir');
    setAddLogKatWaktu('tepat_waktu');
    setAddLogKet('');
    setAddLogModalVisible(true);
  };

  const handleAddLog = async () => {
    if (!addLogPetugasId) {
      Alert.alert('Perhatian', 'Pilih petugas sholat terlebih dahulu.');
      return;
    }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(addLogTanggal.trim())) {
      Alert.alert('Perhatian', 'Format tanggal harus YYYY-MM-DD (contoh: 2026-12-04).');
      return;
    }
    if (addLogJam.trim() && !/^\d{2}:\d{2}$/.test(addLogJam.trim())) {
      Alert.alert('Perhatian', 'Format jam harus HH:MM (contoh: 04:45).');
      return;
    }
    setSavingAddLog(true);
    try {
      const res = await apiRequest<{ message: string }>('/absensi-sholat/log', {
        method: 'POST',
        body: {
          petugas_id: addLogPetugasId,
          tanggal: addLogTanggal.trim(),
          waktu_sholat: addLogSholat,
          jam_absen: addLogJam.trim() || null,
          status: addLogStatus,
          kategori_waktu: addLogStatus === 'hadir' ? addLogKatWaktu : null,
          keterangan: addLogKet.trim() || null,
        },
      });
      Alert.alert('Berhasil', res.message);
      setAddLogModalVisible(false);
      void loadData(true);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal mencatat presensi.'
      );
    } finally {
      setSavingAddLog(false);
    }
  };

  const handleDeleteLog = (log: AbsensiLogItem) => {
    Alert.alert(
      'Hapus Log Presensi',
      `Hapus catatan ${log.waktu_sholat_label} milik "${log.petugas_nama}" (${log.tanggal_formatted})?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Hapus',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              try {
                const res = await apiRequest<{ message: string }>(
                  `/absensi-sholat/log/${log.id}`,
                  { method: 'DELETE' }
                );
                Alert.alert('Berhasil', res.message);
                void loadData(true);
              } catch (err) {
                Alert.alert(
                  'Gagal',
                  err instanceof ApiError ? err.message : 'Gagal menghapus log presensi.'
                );
              }
            })();
          },
        },
      ]
    );
  };

  const openPetugasModal = (p?: AbsensiPetugasItem) => {
    if (p) {
      setEditingPetugas(p);
      setSumberNama('manual');
      setSelectedPengurusId(p.pengurus_id);
      setPetugasNama(p.nama);
      setPetugasBagian(p.bagian);
      setPetugasStatus(p.status);
      setPetugasJadwals(
        p.jadwal_sholat.length > 0
          ? p.jadwal_sholat
          : ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya']
      );
      setPetugasKet(p.keterangan ?? '');
    } else {
      setEditingPetugas(null);
      setSumberNama('manual');
      setSelectedPengurusId(null);
      setPetugasNama('');
      setPetugasBagian('anggota');
      setPetugasStatus('aktif');
      setPetugasJadwals(['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya']);
      setPetugasKet('');
    }
    setPetugasModalVisible(true);
  };

  const togglePetugasSholat = (s: WaktuSholatKey) => {
    setPetugasJadwals((prev) =>
      prev.includes(s) ? prev.filter((x) => x !== s) : [...prev, s]
    );
  };

  const handleSavePetugas = async () => {
    if (!editingPetugas && sumberNama === 'pengurus' && !selectedPengurusId) {
      Alert.alert('Pilih Pengurus', 'Silakan pilih nama pengurus terlebih dahulu.');
      return;
    }
    if ((editingPetugas || sumberNama === 'manual') && !petugasNama.trim()) {
      Alert.alert('Nama Wajib', 'Nama petugas wajib diisi.');
      return;
    }

    setSavingPetugas(true);
    try {
      const body = editingPetugas
        ? {
            nama: petugasNama.trim(),
            bagian: petugasBagian,
            status: petugasStatus,
            jadwal_sholat: petugasJadwals,
            keterangan: petugasKet.trim() || null,
          }
        : sumberNama === 'pengurus'
          ? {
              sumber_nama: 'pengurus',
              pengurus_id: selectedPengurusId,
              bagian: petugasBagian,
              status: petugasStatus,
              jadwal_sholat: petugasJadwals,
              keterangan: petugasKet.trim() || null,
            }
          : {
              sumber_nama: 'manual',
              nama: petugasNama.trim(),
              bagian: petugasBagian,
              status: petugasStatus,
              jadwal_sholat: petugasJadwals,
              keterangan: petugasKet.trim() || null,
            };

      const res = await apiRequest<{ message: string }>(
        editingPetugas
          ? `/absensi-sholat/petugas/${editingPetugas.id}`
          : '/absensi-sholat/petugas',
        {
          method: editingPetugas ? 'PUT' : 'POST',
          body,
        }
      );
      Alert.alert('Berhasil', res.message);
      setPetugasModalVisible(false);
      void loadData(true);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal menyimpan petugas.'
      );
    } finally {
      setSavingPetugas(false);
    }
  };

  const handleDeletePetugas = (p: AbsensiPetugasItem) => {
    Alert.alert('Hapus Petugas', `Yakin ingin menghapus "${p.nama}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ message: string }>(
                `/absensi-sholat/petugas/${p.id}`,
                { method: 'DELETE' }
              );
              Alert.alert('Berhasil', res.message);
              void loadData(true);
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Gagal menghapus petugas.'
              );
            }
          })();
        },
      },
    ]);
  };

  const handleDownloadPdf = async (kind: 'harian' | 'rekap') => {
    setDownloadingPdf(true);
    try {
      if (kind === 'harian') {
        await downloadAndSharePdf(
          `/absensi-sholat/cetak-harian?tanggal=${tanggal}&unduh=1`,
          `presensi-harian-${tanggal}.pdf`
        );
      } else {
        await downloadAndSharePdf(
          `/absensi-sholat/cetak-rekap?bulan=${bulan}&unduh=1`,
          `rekap-absensi-${bulan}.pdf`
        );
      }
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh PDF', err?.message || 'PDF gagal diunduh.');
    } finally {
      setDownloadingPdf(false);
    }
  };

  const totalHadir =
    data?.ringkasan_per_sholat.reduce((a, r) => a + r.hadir_tepat + r.hadir_telat, 0) ?? 0;
  const totalAlfa =
    data?.ringkasan_per_sholat.reduce((a, r) => a + r.alfa, 0) ?? 0;

  const buildFallbackPesanWa = (res: AbsensiAdminResponse): string => {
    const garis = '━'.repeat(32);
    const tidakHadirLogs = res.logs.filter(
      (l) =>
        l.tanggal === res.tanggal_terpilih &&
        (l.status === 'sakit' || l.status === 'izin' || l.status === 'alfa')
    );

    const tidakHadirLines: string[] = [];
    if (tidakHadirLogs.length > 0) {
      tidakHadirLogs.forEach((th) => {
        const ket = (th.keterangan || '').trim();
        let ketTampil = '';
        if (/Otomatis Alfa|Tidak mengisi presensi/i.test(ket)) {
          ketTampil = ' (Tidak absen)';
        } else if (ket !== '') {
          ketTampil = ` (${ket})`;
        }
        const statusLabel =
          th.status.charAt(0).toUpperCase() + th.status.slice(1);
        tidakHadirLines.push(
          `• *${th.petugas_nama}* [${th.waktu_sholat_label}] ➔ ${statusLabel}${ketTampil}`
        );
      });
    } else {
      res.ringkasan_per_sholat.forEach((item) => {
        if (item.total > 0 && item.tidak_hadir_nama.length > 0) {
          item.tidak_hadir_nama.forEach((nama) => {
            tidakHadirLines.push(
              `• *${nama}* [${item.nama}] ➔ Tidak hadir`
            );
          });
        }
      });
    }

    const lines = [
      '🕌 *LAPORAN PRESENSI SHOLAT JAMAAH*',
      '*PONDOK PESANTREN AL-FALAH PUTRA*',
      garis,
      `📅 *Hari, Tanggal :* ${res.tanggal_terpilih_formatted}`,
      `👥 *Total Petugas :* ${res.stats.total_petugas} Orang`,
      '',
      '📊 *REKAP KEHADIRAN 5 WAKTU:*',
      ...res.ringkasan_per_sholat.map((item) => {
        if (item.total === 0) {
          return `• *${item.nama}* : ⏳ _Belum dimulai_`;
        }
        const hadir = item.hadir_tepat + item.hadir_telat;
        const parts = [
          `${hadir} Hadir${item.hadir_telat > 0 ? ` (Tepat: ${item.hadir_tepat}, Telat: ${item.hadir_telat})` : ''}`,
        ];
        const absen: string[] = [];
        if (item.sakit > 0) absen.push(`${item.sakit} Sakit`);
        if (item.izin > 0) absen.push(`${item.izin} Izin`);
        if (item.alfa > 0) absen.push(`${item.alfa} Alfa`);
        if (absen.length) parts.push(absen.join(', '));
        return `• *${item.nama}* : ${parts.join(' | ')}`;
      }),
      '',
      garis,
      '⚠️ *CATATAN PETUGAS TIDAK HADIR:*',
      ...(tidakHadirLines.length > 0
        ? tidakHadirLines
        : ['✅ _Alhamdulillah seluruh petugas terjadwal hadir._']),
      '',
      '🔗 *Tautan Presensi Online:*',
      res.public_url || 'https://ponpesalfalahputak.my.id/absensi-sholat',
      garis,
      '_Sistem Administrasi Pondok (SAP) Al-Falah Putra_',
    ];
    return lines.join('\n');
  };

  const handleShareWhatsApp = () => {
    if (!data) return;
    setWaText(data.pesan_wa || buildFallbackPesanWa(data));
    setWaCopied(false);
    setWaModalVisible(true);
  };

  const handleCopyWa = async () => {
    try {
      await Clipboard.setStringAsync(waText);
      setWaCopied(true);
      setTimeout(() => setWaCopied(false), 2500);
    } catch {
      Alert.alert('Gagal Menyalin', 'Teks tidak dapat disalin ke clipboard.');
    }
  };

  const handleSendWa = async () => {
    const encoded = encodeURIComponent(waText);
    try {
      await Linking.openURL(`whatsapp://send?text=${encoded}`);
    } catch {
      try {
        await Linking.openURL(`https://api.whatsapp.com/send?text=${encoded}`);
      } catch {
        Alert.alert('WhatsApp Tidak Tersedia', 'WhatsApp tidak dapat dibuka di perangkat ini.');
      }
    }
  };

  const publicPresensiUrl =
    data?.public_url || 'https://ponpesalfalahputak.my.id/absensi-sholat';

  const handleCopyPublicLink = async () => {
    try {
      await Clipboard.setStringAsync(publicPresensiUrl);
      setLinkCopied(true);
      setTimeout(() => setLinkCopied(false), 2500);
    } catch {
      Alert.alert('Gagal Menyalin', 'Tautan presensi tidak dapat disalin.');
    }
  };

  const handleOpenPublicLink = async () => {
    try {
      await Linking.openURL(publicPresensiUrl);
    } catch {
      Alert.alert('Gagal Membuka Tautan', 'Browser tidak dapat membuka tautan presensi.');
    }
  };

  const tabBarElement = (
    <ScrollView
      horizontal
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={styles.tabBar}
    >
      {(
        [
          { key: 'monitoring', label: 'Monitoring' },
          { key: 'log', label: 'Log Harian' },
          { key: 'rekap', label: 'Rekap Bulan' },
          { key: 'petugas', label: 'Petugas' },
          { key: 'jadwal', label: 'Jadwal' },
        ] as { key: AdminTab; label: string }[]
      ).map((t) => {
        const active = tab === t.key;
        return (
          <TouchableOpacity
            key={t.key}
            style={[styles.tabPill, active && styles.tabPillActive]}
            onPress={() => setTab(t.key)}
          >
            <Text style={[styles.tabPillText, active && styles.tabPillTextActive]}>
              {t.label}
            </Text>
          </TouchableOpacity>
        );
      })}
    </ScrollView>
  );

  const refreshControlElement = (
    <RefreshControl
      refreshing={refreshing}
      onRefresh={() => void loadData(true)}
      colors={[COLORS.hijau800]}
    />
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
            <Text style={styles.appbarTitle}>Absensi Korlap Sholat</Text>
            <Text style={styles.appbarSub}>
              {data ? `${data.stats.petugas_aktif} petugas aktif • ${data.tanggal_terpilih_formatted}` : 'Memuat data...'}
            </Text>
          </View>
          {canManageAbsensi ? (
            <TouchableOpacity
              style={styles.korlapQuickBtn}
              onPress={() => navigation.navigate('AbsensiKorlap')}
            >
              <CheckSquare size={14} color={COLORS.hijau900} />
              <Text style={styles.korlapQuickText}>Isi Presensi</Text>
            </TouchableOpacity>
          ) : null}
        </View>

      </LinearGradient>

      {data ? (
        <View style={styles.topOverlap}>
          <View style={styles.summaryBar}>
            <View style={styles.summaryCell}>
              <AnimatedNumber
                value={data.stats.petugas_aktif}
                duration={800}
                style={[styles.summaryNum, { color: COLORS.hijau800 }]}
              />
              <Text style={styles.summaryLabel}>Petugas Aktif</Text>
            </View>
            <View style={styles.summaryDivider} />
            <View style={styles.summaryCell}>
              <AnimatedNumber
                value={totalHadir}
                duration={800}
                style={[styles.summaryNum, { color: '#16a34a' }]}
              />
              <Text style={styles.summaryLabel}>Total Hadir</Text>
            </View>
            <View style={styles.summaryDivider} />
            <View style={styles.summaryCell}>
              <AnimatedNumber
                value={totalAlfa}
                duration={800}
                style={[styles.summaryNum, { color: COLORS.bahaya }]}
              />
              <Text style={styles.summaryLabel}>Total Alfa</Text>
            </View>
          </View>
        </View>
      ) : null}

      {loading && !data ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : tab === 'log' && data ? (
        <FlatList<AbsensiLogItem>
          key="absensi-log-list"
          data={data.logs}
          keyExtractor={(log) => String(log.id)}
          contentContainerStyle={styles.content}
          refreshControl={refreshControlElement}
          ListHeaderComponent={
            <View style={{ gap: 10 }}>
              {tabBarElement}
              {canManageAbsensi ? (
                <TouchableOpacity style={styles.pdfBtn} onPress={openAddLogModal}>
                  <Plus size={18} color={COLORS.putih} />
                  <Text style={styles.pdfBtnText}>Catat Presensi Manual</Text>
                </TouchableOpacity>
              ) : null}

              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.filterRow}
              >
                <TouchableOpacity
                  style={[styles.chip, !filterSholat && styles.chipActive]}
                  onPress={() => setFilterSholat('')}
                >
                  <Text style={[styles.chipText, !filterSholat && styles.chipTextActive]}>
                    Semua Sholat
                  </Text>
                </TouchableOpacity>
                {SHOLAT_OPTIONS.map((s) => {
                  const active = filterSholat === s.key;
                  return (
                    <TouchableOpacity
                      key={s.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setFilterSholat(active ? '' : s.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {s.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </ScrollView>

              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.filterRow}
              >
                <TouchableOpacity
                  style={[styles.chip, !filterStatus && styles.chipActive]}
                  onPress={() => setFilterStatus('')}
                >
                  <Text style={[styles.chipText, !filterStatus && styles.chipTextActive]}>
                    Semua Status
                  </Text>
                </TouchableOpacity>
                {STATUS_OPTIONS.map((st) => {
                  const active = filterStatus === st.key;
                  return (
                    <TouchableOpacity
                      key={st.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setFilterStatus(active ? '' : st.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {st.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </ScrollView>
            </View>
          }
          ListEmptyComponent={
            <View style={styles.card}>
              <Text style={styles.emptyText}>Belum ada catatan presensi.</Text>
            </View>
          }
          renderItem={({ item: log }) => {
            const b = logBadgeColors(log.status);
            return (
              <View style={styles.card}>
                <View style={styles.cardRowTop}>
                  <Text style={styles.logName}>{log.petugas_nama}</Text>
                  <View style={[styles.badge, { backgroundColor: b.bg }]}>
                    <Text style={[styles.badgeText, { color: b.text }]}>
                      {b.label}
                    </Text>
                  </View>
                </View>
                <Text style={styles.logSub}>
                  {log.waktu_sholat_label} • {log.tanggal_formatted} pukul{' '}
                  {log.jam_absen} WIB
                </Text>
                {log.keterangan ? (
                  <Text style={styles.logKet} numberOfLines={2}>
                    Ket: {log.keterangan}
                  </Text>
                ) : null}
                {canManageAbsensi ? (
                  <View style={styles.logActionsRow}>
                    <TouchableOpacity
                      style={styles.logEditBtn}
                      onPress={() => openLogModal(log)}
                    >
                      <Edit3 size={13} color={COLORS.hijau800} />
                      <Text style={styles.logEditText}>Koreksi</Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                      style={styles.logDelBtn}
                      onPress={() => handleDeleteLog(log)}
                    >
                      <Trash2 size={13} color={COLORS.bahaya} />
                      <Text style={styles.logDelText}>Hapus</Text>
                    </TouchableOpacity>
                  </View>
                ) : null}
              </View>
            );
          }}
        />
      ) : tab === 'rekap' && data ? (
        <FlatList<AbsensiRekapItem>
          key="absensi-rekap-list"
          data={data.rekap_bulanan}
          keyExtractor={(r) => String(r.petugas_id)}
          contentContainerStyle={styles.content}
          refreshControl={refreshControlElement}
          ListHeaderComponent={
            <View style={{ gap: 10 }}>
              {tabBarElement}
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.filterRow}
              >
                {data.bulan_options.map((b) => {
                  const active = bulan === b.val;
                  return (
                    <TouchableOpacity
                      key={b.val}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setBulan(b.val)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {b.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </ScrollView>
            </View>
          }
          renderItem={({ item: r }) => (
            <View style={styles.card}>
              <View style={styles.cardRowTop}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.logName}>{r.nama}</Text>
                  <Text style={styles.logSub}>
                    {r.bagian === 'koordinator' ? 'Koordinator' : 'Anggota'} •{' '}
                    {r.total_sesi} sesi
                  </Text>
                </View>
                <View style={[styles.badge, { backgroundColor: COLORS.hijau100 }]}>
                  <Text style={[styles.badgeText, { color: COLORS.hijau800 }]}>
                    {r.persentase_hadir}%
                  </Text>
                </View>
              </View>
              <Text style={styles.logSub}>
                Hadir {r.hadir_total} (Tepat {r.hadir_tepat}, Telat {r.hadir_telat}) •
                Sakit {r.sakit} • Izin {r.izin} • Alfa {r.alfa}
              </Text>
            </View>
          )}
          ListFooterComponent={
            <TouchableOpacity
              style={styles.pdfBtn}
              onPress={() => void handleDownloadPdf('rekap')}
              disabled={downloadingPdf}
            >
              {downloadingPdf ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <FileDown size={18} color={COLORS.putih} />
                  <Text style={styles.pdfBtnText}>
                    Unduh Rekap Bulanan {data.bulan_label} (PDF)
                  </Text>
                </>
              )}
            </TouchableOpacity>
          }
        />
      ) : (
        <ScrollView
          contentContainerStyle={styles.content}
          refreshControl={refreshControlElement}
        >
          {tabBarElement}

          {tab === 'monitoring' && data ? (
            <>
              <View style={styles.dateBar}>
                <TouchableOpacity
                  style={styles.dateNavBtn}
                  onPress={() => setTanggal((prev) => shiftDate(prev, -1))}
                >
                  <ChevronLeft size={19} color={COLORS.hijau800} />
                </TouchableOpacity>
                <Text style={styles.dateTitle}>
                  Tanggal: {data.tanggal_terpilih_formatted}
                </Text>
                <TouchableOpacity
                  style={styles.dateNavBtn}
                  onPress={() => setTanggal((prev) => shiftDate(prev, 1))}
                >
                  <ChevronRight size={19} color={COLORS.hijau800} />
                </TouchableOpacity>
              </View>

              <View style={styles.linkActionRow}>
                <TouchableOpacity
                  style={styles.copyLinkBtn}
                  onPress={() => void handleCopyPublicLink()}
                >
                  {linkCopied ? (
                    <Check size={15} color={COLORS.putih} />
                  ) : (
                    <Copy size={15} color={COLORS.putih} />
                  )}
                  <Text style={styles.copyLinkBtnText}>
                    {linkCopied ? 'Tautan Disalin!' : 'Salin Link Presensi'}
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.openLinkBtn}
                  onPress={() => void handleOpenPublicLink()}
                >
                  <ExternalLink size={15} color={COLORS.tinta} />
                  <Text style={styles.openLinkBtnText}>Buka Link</Text>
                </TouchableOpacity>
              </View>

              <TouchableOpacity
                style={styles.waTopShareBtn}
                onPress={() => handleShareWhatsApp()}
              >
                <Share2 size={16} color={COLORS.putih} />
                <Text style={styles.waTopShareBtnText}>Bagikan ke WA</Text>
              </TouchableOpacity>

              {data.ringkasan_per_sholat.map((r) => (
                <View key={r.waktu_sholat} style={styles.card}>
                  <View style={styles.cardRowTop}>
                    <Text style={styles.sholatName}>{r.nama}</Text>
                    <Text style={styles.koorName}>Koordinator: {r.koordinator}</Text>
                  </View>
                  <View style={styles.statGrid}>
                    <View style={[styles.statPill, { backgroundColor: COLORS.hijau100 }]}>
                      <Text style={[styles.statPillText, { color: COLORS.hijau800 }]}>
                        Tepat: {r.hadir_tepat}
                      </Text>
                    </View>
                    <View style={[styles.statPill, { backgroundColor: COLORS.emas100 }]}>
                      <Text style={[styles.statPillText, { color: COLORS.emas800 }]}>
                        Telat: {r.hadir_telat}
                      </Text>
                    </View>
                    <View style={[styles.statPill, { backgroundColor: '#e3effa' }]}>
                      <Text style={[styles.statPillText, { color: '#1d4ed8' }]}>
                        Sakit/Izin: {r.sakit + r.izin}
                      </Text>
                    </View>
                    <View style={[styles.statPill, { backgroundColor: COLORS.bahaya100 }]}>
                      <Text style={[styles.statPillText, { color: COLORS.bahaya }]}>
                        Alfa: {r.alfa}
                      </Text>
                    </View>
                  </View>

                  {r.total === 0 ? (
                    <View style={styles.belumMulaiBox}>
                      <Text style={styles.belumMulaiText}>
                        {getEmptySholatNotice(r.waktu_sholat, data.tanggal_terpilih, data.jadwals)}
                      </Text>
                    </View>
                  ) : r.tidak_hadir_nama.length > 0 ? (
                    <View style={styles.tidakHadirBox}>
                      <Text style={styles.tidakHadirLabel}>Tidak hadir / Alfa:</Text>
                      <Text style={styles.tidakHadirNames}>
                        {r.tidak_hadir_nama.join(', ')}
                      </Text>
                    </View>
                  ) : null}
                </View>
              ))}

              <TouchableOpacity
                style={styles.pdfBtn}
                onPress={() => void handleDownloadPdf('harian')}
                disabled={downloadingPdf}
              >
                {downloadingPdf ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <>
                    <FileDown size={18} color={COLORS.putih} />
                    <Text style={styles.pdfBtnText}>Unduh Laporan Harian (PDF)</Text>
                  </>
                )}
              </TouchableOpacity>
            </>
          ) : null}


          {tab === 'petugas' && data ? (
            <>
              {canManageAbsensi ? (
                <TouchableOpacity
                  style={styles.addPetugasBtn}
                  onPress={() => openPetugasModal()}
                >
                  <UserPlus size={18} color={COLORS.putih} />
                  <Text style={styles.pdfBtnText}>Tambah Petugas Korlap</Text>
                </TouchableOpacity>
              ) : null}

              {data.petugas_list.map((p) => (
                <View key={p.id} style={styles.card}>
                  <View style={styles.cardRowTop}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.logName}>{p.nama}</Text>
                      <Text style={styles.logSub}>
                        {p.bagian === 'koordinator' ? 'Koordinator' : 'Anggota'} •{' '}
                        {p.status === 'aktif' ? 'Aktif' : 'Nonaktif'}
                      </Text>
                    </View>
                    {canManageAbsensi ? (
                      <View style={{ flexDirection: 'row', gap: 6 }}>
                        <TouchableOpacity
                          style={styles.smallActionBtn}
                          onPress={() => openPetugasModal(p)}
                        >
                          <Edit3 size={15} color={COLORS.hijau800} />
                        </TouchableOpacity>
                        <TouchableOpacity
                          style={[
                            styles.smallActionBtn,
                            { backgroundColor: COLORS.bahaya100 },
                          ]}
                          onPress={() => handleDeletePetugas(p)}
                        >
                          <Trash2 size={15} color={COLORS.bahaya} />
                        </TouchableOpacity>
                      </View>
                    ) : null}
                  </View>
                  <Text style={styles.logSub}>
                    Sholat:{' '}
                    {p.jadwal_sholat.length > 0
                      ? p.jadwal_sholat.join(', ')
                      : 'Belum diatur'}
                  </Text>
                </View>
              ))}
            </>
          ) : null}

          {tab === 'jadwal' ? (
            <>
              {SHOLAT_OPTIONS.map((opt) => {
                const j = jadwalEdits[opt.key];
                if (!j) return null;
                return (
                  <View key={opt.key} style={styles.card}>
                    <View style={styles.cardRowTop}>
                      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                        <Clock size={16} color={COLORS.hijau800} />
                        <Text style={styles.sholatName}>{opt.label}</Text>
                      </View>
                      <View style={styles.manualRow}>
                        {(['otomatis', 'buka', 'tutup'] as const).map((m) => {
                          const active = j.is_buka_manual === m;
                          return (
                            <TouchableOpacity
                              key={m}
                              style={[styles.miniChip, active && styles.miniChipActive]}
                              onPress={() =>
                                setJadwalEdits((prev) => ({
                                  ...prev,
                                  [opt.key]: { ...j, is_buka_manual: m },
                                }))
                              }
                            >
                              <Text
                                style={[
                                  styles.miniChipText,
                                  active && styles.miniChipTextActive,
                                ]}
                              >
                                {m}
                              </Text>
                            </TouchableOpacity>
                          );
                        })}
                      </View>
                    </View>

                    <View style={styles.timeRow}>
                      <View style={{ flex: 1 }}>
                        <Text style={styles.timeLabel}>Buka</Text>
                        <TextInput
                          style={styles.timeInput}
                          value={j.jam_buka}
                          onChangeText={(val) =>
                            setJadwalEdits((prev) => ({
                              ...prev,
                              [opt.key]: { ...j, jam_buka: val },
                            }))
                          }
                          placeholder="04:30"
                        />
                      </View>
                      <View style={{ flex: 1 }}>
                        <Text style={styles.timeLabel}>Batas Tepat</Text>
                        <TextInput
                          style={styles.timeInput}
                          value={j.jam_tepat}
                          onChangeText={(val) =>
                            setJadwalEdits((prev) => ({
                              ...prev,
                              [opt.key]: { ...j, jam_tepat: val },
                            }))
                          }
                          placeholder="05:00"
                        />
                      </View>
                      <View style={{ flex: 1 }}>
                        <Text style={styles.timeLabel}>Tutup</Text>
                        <TextInput
                          style={styles.timeInput}
                          value={j.jam_tutup}
                          onChangeText={(val) =>
                            setJadwalEdits((prev) => ({
                              ...prev,
                              [opt.key]: { ...j, jam_tutup: val },
                            }))
                          }
                          placeholder="05:30"
                        />
                      </View>
                    </View>
                  </View>
                );
              })}

              {canManageAbsensi ? (
                <TouchableOpacity
                  style={styles.pdfBtn}
                  onPress={() => void handleSaveJadwal()}
                  disabled={savingJadwal}
                >
                  {savingJadwal ? (
                    <ActivityIndicator color={COLORS.putih} />
                  ) : (
                    <>
                      <Save size={18} color={COLORS.putih} />
                      <Text style={styles.pdfBtnText}>Simpan Jadwal 5 Waktu</Text>
                    </>
                  )}
                </TouchableOpacity>
              ) : null}
            </>
          ) : null}
        </ScrollView>
      )}

      {/* Modal Koreksi Status Log */}
      <Modal
        visible={Boolean(editingLog)}
        transparent
        animationType="fade"
        onRequestClose={() => setEditingLog(null)}
      >
        <View style={styles.modalOverlay}>
          <ScrollView contentContainerStyle={styles.modalScrollCenter}>
            <View style={styles.modalBox}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>
                  Koreksi: {editingLog?.petugas_nama}
                </Text>
                <TouchableOpacity onPress={() => setEditingLog(null)}>
                  <X size={20} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              </View>

              <View style={styles.timeRow}>
                <View style={{ flex: 1.3 }}>
                  <Text style={styles.timeLabel}>Tanggal (YYYY-MM-DD)</Text>
                  <TextInput
                    style={styles.modalInput}
                    value={logTanggal}
                    onChangeText={setLogTanggal}
                    placeholder="2026-12-04"
                    placeholderTextColor={COLORS.tintaLembut}
                  />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.timeLabel}>Jam Log (HH:MM)</Text>
                  <TextInput
                    style={styles.modalInput}
                    value={logJam}
                    onChangeText={setLogJam}
                    placeholder="04:45"
                    placeholderTextColor={COLORS.tintaLembut}
                  />
                </View>
              </View>

              <Text style={styles.timeLabel}>Waktu Sholat</Text>
              <View style={styles.filterRow}>
                {SHOLAT_OPTIONS.map((s) => {
                  const active = logSholat === s.key;
                  return (
                    <TouchableOpacity
                      key={s.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setLogSholat(s.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {s.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>

              <Text style={styles.timeLabel}>Status Kehadiran</Text>
              <View style={styles.filterRow}>
                {STATUS_OPTIONS.map((st) => {
                  const active = logStatus === st.key;
                  return (
                    <TouchableOpacity
                      key={st.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setLogStatus(st.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {st.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>

              {logStatus === 'hadir' ? (
                <View style={styles.filterRow}>
                  {(
                    [
                      { key: 'tepat_waktu', label: 'Tepat Waktu' },
                      { key: 'terlambat', label: 'Terlambat' },
                    ] as const
                  ).map((k) => {
                    const active = logKatWaktu === k.key;
                    return (
                      <TouchableOpacity
                        key={k.key}
                        style={[styles.chip, active && styles.chipActive]}
                        onPress={() => setLogKatWaktu(k.key)}
                      >
                        <Text style={[styles.chipText, active && styles.chipTextActive]}>
                          {k.label}
                        </Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>
              ) : null}

              <TextInput
                style={styles.modalInput}
                value={logKet}
                onChangeText={setLogKet}
                placeholder="Catatan / keterangan koreksi (opsional)"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <TouchableOpacity
                style={styles.pdfBtn}
                onPress={() => void handleSaveLog()}
                disabled={savingLog}
              >
                {savingLog ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <Text style={styles.pdfBtnText}>Simpan Koreksi Log</Text>
                )}
              </TouchableOpacity>
            </View>
          </ScrollView>
        </View>
      </Modal>

      {/* Modal Tambah Log Presensi Manual */}
      <Modal
        visible={addLogModalVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setAddLogModalVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <ScrollView contentContainerStyle={styles.modalScrollCenter}>
            <View style={styles.modalBox}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>Catat Presensi Manual</Text>
                <TouchableOpacity onPress={() => setAddLogModalVisible(false)}>
                  <X size={20} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              </View>

              <View style={styles.timeRow}>
                <View style={{ flex: 1.3 }}>
                  <Text style={styles.timeLabel}>Tanggal (YYYY-MM-DD)</Text>
                  <TextInput
                    style={styles.modalInput}
                    value={addLogTanggal}
                    onChangeText={setAddLogTanggal}
                    placeholder="2026-12-04"
                    placeholderTextColor={COLORS.tintaLembut}
                  />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.timeLabel}>Jam Log (HH:MM)</Text>
                  <TextInput
                    style={styles.modalInput}
                    value={addLogJam}
                    onChangeText={setAddLogJam}
                    placeholder="04:45"
                    placeholderTextColor={COLORS.tintaLembut}
                  />
                </View>
              </View>

              <Text style={styles.timeLabel}>Pilih Petugas</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                <View style={styles.filterRow}>
                  {(data?.petugas_list ?? []).map((p) => {
                    const active = addLogPetugasId === p.id;
                    return (
                      <TouchableOpacity
                        key={p.id}
                        style={[styles.chip, active && styles.chipActive]}
                        onPress={() => setAddLogPetugasId(p.id)}
                      >
                        <Text style={[styles.chipText, active && styles.chipTextActive]}>
                          {p.nama}
                        </Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>
              </ScrollView>

              <Text style={styles.timeLabel}>Waktu Sholat</Text>
              <View style={styles.filterRow}>
                {SHOLAT_OPTIONS.map((s) => {
                  const active = addLogSholat === s.key;
                  return (
                    <TouchableOpacity
                      key={s.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setAddLogSholat(s.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {s.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>

              <Text style={styles.timeLabel}>Status Kehadiran</Text>
              <View style={styles.filterRow}>
                {STATUS_OPTIONS.map((st) => {
                  const active = addLogStatus === st.key;
                  return (
                    <TouchableOpacity
                      key={st.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => setAddLogStatus(st.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {st.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>

              {addLogStatus === 'hadir' ? (
                <View style={styles.filterRow}>
                  {(['tepat_waktu', 'terlambat'] as const).map((kw) => {
                    const active = addLogKatWaktu === kw;
                    return (
                      <TouchableOpacity
                        key={kw}
                        style={[styles.chip, active && styles.chipActive]}
                        onPress={() => setAddLogKatWaktu(kw)}
                      >
                        <Text style={[styles.chipText, active && styles.chipTextActive]}>
                          {kw === 'tepat_waktu' ? 'Tepat Waktu' : 'Terlambat'}
                        </Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>
              ) : null}

              <TextInput
                style={styles.modalInput}
                value={addLogKet}
                onChangeText={setAddLogKet}
                placeholder="Keterangan (opsional)"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <TouchableOpacity
                style={styles.pdfBtn}
                onPress={() => void handleAddLog()}
                disabled={savingAddLog}
              >
                {savingAddLog ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <Text style={styles.pdfBtnText}>Simpan Presensi</Text>
                )}
              </TouchableOpacity>
            </View>
          </ScrollView>
        </View>
      </Modal>

      {/* Modal Tambah / Edit Petugas */}
      <Modal
        visible={petugasModalVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setPetugasModalVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <ScrollView contentContainerStyle={styles.modalScrollCenter}>
            <View style={styles.modalBox}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>
                  {editingPetugas ? 'Ubah Petugas Korlap' : 'Tambah Petugas Korlap'}
                </Text>
                <TouchableOpacity onPress={() => setPetugasModalVisible(false)}>
                  <X size={20} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              </View>

              {!editingPetugas ? (
                <View style={styles.filterRow}>
                  <TouchableOpacity
                    style={[styles.chip, sumberNama === 'manual' && styles.chipActive]}
                    onPress={() => setSumberNama('manual')}
                  >
                    <Text
                      style={[
                        styles.chipText,
                        sumberNama === 'manual' && styles.chipTextActive,
                      ]}
                    >
                      Input Manual
                    </Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={[
                      styles.chip,
                      sumberNama === 'pengurus' && styles.chipActive,
                    ]}
                    onPress={() => setSumberNama('pengurus')}
                  >
                    <Text
                      style={[
                        styles.chipText,
                        sumberNama === 'pengurus' && styles.chipTextActive,
                      ]}
                    >
                      Ambil dari Pengurus
                    </Text>
                  </TouchableOpacity>
                </View>
              ) : null}

              {!editingPetugas && sumberNama === 'pengurus' ? (
                <ScrollView
                  horizontal
                  showsHorizontalScrollIndicator={false}
                  contentContainerStyle={styles.filterRow}
                >
                  {data?.pengurus_list.map((pg) => {
                    const active = selectedPengurusId === pg.id;
                    return (
                      <TouchableOpacity
                        key={pg.id}
                        style={[styles.chip, active && styles.chipActive]}
                        onPress={() => setSelectedPengurusId(pg.id)}
                      >
                        <Text style={[styles.chipText, active && styles.chipTextActive]}>
                          {pg.nama}
                        </Text>
                      </TouchableOpacity>
                    );
                  })}
                </ScrollView>
              ) : (
                <TextInput
                  style={styles.modalInput}
                  value={petugasNama}
                  onChangeText={setPetugasNama}
                  placeholder="Nama Lengkap Petugas *"
                  placeholderTextColor={COLORS.tintaLembut}
                />
              )}

              <Text style={styles.timeLabel}>Bagian & Status</Text>
              <View style={styles.filterRow}>
                {(['koordinator', 'anggota'] as const).map((b) => (
                  <TouchableOpacity
                    key={b}
                    style={[styles.chip, petugasBagian === b && styles.chipActive]}
                    onPress={() => setPetugasBagian(b)}
                  >
                    <Text
                      style={[
                        styles.chipText,
                        petugasBagian === b && styles.chipTextActive,
                      ]}
                    >
                      {b === 'koordinator' ? 'Koordinator' : 'Anggota'}
                    </Text>
                  </TouchableOpacity>
                ))}
                {(['aktif', 'nonaktif'] as const).map((st) => (
                  <TouchableOpacity
                    key={st}
                    style={[styles.chip, petugasStatus === st && styles.chipActive]}
                    onPress={() => setPetugasStatus(st)}
                  >
                    <Text
                      style={[
                        styles.chipText,
                        petugasStatus === st && styles.chipTextActive,
                      ]}
                    >
                      {st === 'aktif' ? 'Aktif' : 'Nonaktif'}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={styles.timeLabel}>Jadwal Sholat Bertugas</Text>
              <View style={styles.filterRow}>
                {SHOLAT_OPTIONS.map((s) => {
                  const active = petugasJadwals.includes(s.key);
                  return (
                    <TouchableOpacity
                      key={s.key}
                      style={[styles.chip, active && styles.chipActive]}
                      onPress={() => togglePetugasSholat(s.key)}
                    >
                      <Text style={[styles.chipText, active && styles.chipTextActive]}>
                        {s.label}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>

              <TextInput
                style={styles.modalInput}
                value={petugasKet}
                onChangeText={setPetugasKet}
                placeholder="Keterangan tugas (opsional)"
                placeholderTextColor={COLORS.tintaLembut}
              />

              <TouchableOpacity
                style={styles.pdfBtn}
                onPress={() => void handleSavePetugas()}
                disabled={savingPetugas}
              >
                {savingPetugas ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <Text style={styles.pdfBtnText}>Simpan Data Petugas</Text>
                )}
              </TouchableOpacity>
            </View>
          </ScrollView>
        </View>
      </Modal>

      {/* Modal Bagikan Ringkasan ke WhatsApp */}
      <Modal
        visible={waModalVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setWaModalVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <ScrollView contentContainerStyle={styles.modalScrollCenter}>
            <View style={styles.modalBox}>
              <View style={styles.modalHeader}>
                <View style={{ flex: 1, paddingRight: 8 }}>
                  <Text style={styles.modalTitle}>Bagikan Ringkasan ke WhatsApp</Text>
                  <Text style={styles.waSubtitle}>
                    Pratinjau pesan untuk grup pengurus / korlap pondok
                  </Text>
                </View>
                <TouchableOpacity onPress={() => setWaModalVisible(false)}>
                  <X size={20} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              </View>

              <View style={styles.waLabelRow}>
                <Text style={styles.waLabel}>Teks Pesan WhatsApp (Dapat Diedit):</Text>
                <View style={styles.waReadyBadge}>
                  <View style={styles.waReadyDot} />
                  <Text style={styles.waReadyText}>Siap Dikirim</Text>
                </View>
              </View>

              <View style={styles.waBox}>
                <TextInput
                  style={styles.waTextArea}
                  value={waText}
                  onChangeText={setWaText}
                  multiline
                  textAlignVertical="top"
                  placeholder="Ketik atau edit isi pesan..."
                  placeholderTextColor={COLORS.tintaLembut}
                />
              </View>

              <Text style={styles.waHint}>
                * Anda dapat menambahkan salam atau info tambahan langsung pada kotak teks di atas sebelum dikirim atau disalin.
              </Text>

              <View style={styles.waActionsRow}>
                <TouchableOpacity
                  style={styles.waCloseBtn}
                  onPress={() => setWaModalVisible(false)}
                >
                  <Text style={styles.waCloseBtnText}>Tutup</Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.waCopyBtn}
                  onPress={() => void handleCopyWa()}
                >
                  {waCopied ? (
                    <Check size={15} color={COLORS.hijau700} />
                  ) : (
                    <Copy size={15} color={COLORS.tinta} />
                  )}
                  <Text style={styles.waCopyBtnText}>
                    {waCopied ? 'Tersalin!' : 'Salin Teks'}
                  </Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.waSendBtn}
                  onPress={() => void handleSendWa()}
                >
                  <Send size={15} color={COLORS.putih} />
                  <Text style={styles.waSendBtnText}>Kirim ke WA</Text>
                </TouchableOpacity>
              </View>
            </View>
          </ScrollView>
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
  korlapQuickBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: COLORS.emas400,
    paddingHorizontal: 11,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
  },
  korlapQuickText: { fontSize: 11.5, fontWeight: '800', color: COLORS.hijau900 },
  tabBar: { alignItems: 'center', gap: 8, paddingVertical: 2 },
  tabPill: {
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  tabPillActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  tabPillText: { fontSize: 12, fontWeight: '700', color: COLORS.tintaLembut },
  tabPillTextActive: { color: COLORS.putih },
  topOverlap: { paddingHorizontal: SPACING.md, marginTop: 12, marginBottom: 2 },
  sharePreview: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 8,
  },
  sharePreviewHeading: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  sharePreviewTitle: { fontSize: 13, fontWeight: '800', color: COLORS.tinta },
  sharePreviewDate: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 2 },
  shareButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 8,
    backgroundColor: '#168a4a',
    borderRadius: RADIUS.full,
  },
  shareButtonText: { color: COLORS.putih, fontSize: 11.5, fontWeight: '800' },
  sharePreviewRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
    paddingTop: 7,
  },
  sharePreviewPrayer: { width: 58, fontSize: 11.5, fontWeight: '800', color: COLORS.tinta },
  sharePreviewNames: { flex: 1, fontSize: 11, color: COLORS.tintaLembut, lineHeight: 16 },
  summaryBar: {
    backgroundColor: COLORS.putih,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.garis,
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 11,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.06,
    shadowRadius: 10,
    elevation: 3,
  },
  summaryCell: { flex: 1, alignItems: 'center', gap: 2 },
  summaryNum: { fontSize: 16, fontWeight: '900' },
  summaryLabel: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  summaryDivider: { width: 1, height: 26, backgroundColor: COLORS.garis },
  logActionsRow: {
    flexDirection: 'row',
    gap: 8,
    marginTop: 4,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.garis,
  },
  logEditBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    paddingVertical: 7,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  logEditText: { fontSize: 12, fontWeight: '700', color: COLORS.hijau800 },
  logDelBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.bahaya100,
  },
  logDelText: { fontSize: 12, fontWeight: '700', color: COLORS.bahaya },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: SPACING.md, gap: 10, paddingBottom: 40 },
  dateBar: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: 10,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  dateNavBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
  },
  dateTitle: { fontSize: 13, fontWeight: '800', color: COLORS.tinta },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 8,
  },
  cardRowTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },
  sholatName: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  koorName: { fontSize: 11.5, color: COLORS.tintaLembut, fontWeight: '600' },
  statGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  statPill: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: RADIUS.full },
  statPillText: { fontSize: 11.5, fontWeight: '800' },
  filterRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 7 },
  chip: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  logName: { flex: 1, fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  logSub: { fontSize: 11.5, color: COLORS.tintaLembut },
  logKet: { fontSize: 11.5, color: COLORS.tinta },
  tapHint: { fontSize: 11, color: COLORS.hijau800, fontWeight: '700' },
  badge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: RADIUS.full },
  badgeText: { fontSize: 11, fontWeight: '800' },
  emptyText: { textAlign: 'center', color: COLORS.tintaLembut, fontSize: 12.5 },
  addPetugasBtn: {
    height: 46,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau700,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  smallActionBtn: {
    width: 32,
    height: 32,
    borderRadius: 8,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  manualRow: { flexDirection: 'row', gap: 4 },
  miniChip: {
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  miniChipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  miniChipText: { fontSize: 11, fontWeight: '700', color: COLORS.tintaLembut },
  miniChipTextActive: { color: COLORS.putih },
  timeRow: { flexDirection: 'row', gap: 8 },
  timeLabel: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut, marginBottom: 4 },
  timeInput: {
    height: 40,
    borderRadius: RADIUS.sm,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    textAlign: 'center',
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  pdfBtn: {
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  pdfBtnText: { color: COLORS.putih, fontSize: 13, fontWeight: '800' },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.45)',
    justifyContent: 'center',
    padding: SPACING.md,
  },
  modalScrollCenter: { flexGrow: 1, justifyContent: 'center' },
  modalBox: {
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
  modalInput: {
    height: 44,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    fontSize: 13,
    color: COLORS.tinta,
  },
  waSubtitle: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 2,
  },
  waLabelRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
  },
  waLabel: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tinta,
    flexShrink: 1,
  },
  waReadyBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
  },
  waReadyDot: {
    width: 7,
    height: 7,
    borderRadius: 999,
    backgroundColor: '#10b981',
  },
  waReadyText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.hijau700,
  },
  waBox: {
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: '#a7f3d0',
    backgroundColor: '#ecfdf5',
    padding: 8,
  },
  waTextArea: {
    minHeight: 220,
    maxHeight: 280,
    borderRadius: RADIUS.sm,
    borderWidth: 1,
    borderColor: '#6ee7b7',
    backgroundColor: COLORS.putih,
    padding: 10,
    fontSize: 12,
    lineHeight: 18,
    color: COLORS.tinta,
  },
  waHint: {
    fontSize: 11,
    fontStyle: 'italic',
    color: COLORS.tintaLembut,
    lineHeight: 15,
  },
  waActionsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingTop: 4,
  },
  waCloseBtn: {
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
  },
  waCloseBtnText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  waCopyBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.putih,
  },
  waCopyBtnText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  waSendBtn: {
    flex: 1.15,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    backgroundColor: '#16a34a',
  },
  waSendBtnText: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.putih,
  },
  waTopShareBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: '#16a34a',
    borderRadius: RADIUS.lg,
    paddingVertical: 11,
    paddingHorizontal: 14,
  },
  waTopShareBtnText: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.putih,
  },
  tidakHadirBox: {
    marginTop: 6,
    padding: 10,
    borderRadius: RADIUS.md,
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
    gap: 3,
  },
  tidakHadirLabel: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.bahaya,
  },
  tidakHadirNames: {
    fontSize: 12,
    lineHeight: 17,
    color: COLORS.tinta,
  },
  linkActionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  copyLinkBtn: {
    flex: 1.4,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
    backgroundColor: COLORS.hijau800,
    borderRadius: RADIUS.lg,
    paddingVertical: 10,
    paddingHorizontal: 12,
  },
  copyLinkBtnText: {
    fontSize: 12.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  openLinkBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    borderRadius: RADIUS.lg,
    paddingVertical: 10,
    paddingHorizontal: 12,
  },
  openLinkBtnText: {
    fontSize: 12.5,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  belumMulaiBox: {
    marginTop: 6,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: RADIUS.md,
    backgroundColor: '#fffbeb',
    borderWidth: 1,
    borderColor: '#fde68a',
  },
  belumMulaiText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.emas800,
  },
});
