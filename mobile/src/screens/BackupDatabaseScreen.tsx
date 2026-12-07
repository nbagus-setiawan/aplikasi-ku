import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { useNavigation } from '@react-navigation/native';
import { ArrowLeft, Database, Download, RefreshCw } from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import {
  ApiError,
  apiRequest,
  downloadAndShareFile,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { BackupInfoItem, PengaturanResponse } from '../types/api';
import { Forbidden403View } from './Forbidden403Screen';

export function BackupDatabaseScreen() {
  const navigation = useNavigation<any>();
  const { user } = useAuth();
  const [info, setInfo] = useState<BackupInfoItem | null>(null);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);

  const loadInfo = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<PengaturanResponse>('/pengaturan');
      setInfo(res.backup_info);
    } catch (err: any) {
      Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat info backup.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (user?.role === 'admin_super') {
      void loadInfo();
    }
  }, [loadInfo, user?.role]);

  if (user?.role !== 'admin_super') {
    return (
      <Forbidden403View message="Cadangan Database hanya dapat diakses oleh Admin Super (Sekretaris)." />
    );
  }

  const handleCreate = async () => {
    setBusy(true);
    try {
      const res = await apiRequest<{ message: string; backup_info: BackupInfoItem }>(
        '/pengaturan/backup',
        { method: 'POST' }
      );
      setInfo(res.backup_info);
      Alert.alert('Berhasil', res.message);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal membuat backup.'
      );
    } finally {
      setBusy(false);
    }
  };

  const handleDownload = async () => {
    if (!info) return;
    setBusy(true);
    try {
      await downloadAndShareFile(
        '/pengaturan/backup/unduh',
        info.filename || 'Backup.zip',
        'application/zip'
      );
    } catch (err: any) {
      Alert.alert('Gagal Mengunduh', err?.message || 'Berkas backup gagal diunduh.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <View style={styles.container}>
      <View style={styles.appbar}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Cadangan Database</Text>
          <Text style={styles.appbarSub}>Backup harian otomatis (.zip)</Text>
        </View>
      </View>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <ScrollView contentContainerStyle={styles.content}>
          <View style={styles.card}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
              <View style={styles.dbIcon}>
                <Database size={22} color={COLORS.hijau800} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.title}>Backup Terbaru Tersimpan</Text>
                <Text style={styles.sub}>1 berkas terbaru agar ruang server hemat</Text>
              </View>
            </View>

            <View style={styles.infoBox}>
              <Text style={styles.rowText}>
                Nama Berkas:{' '}
                <Text style={styles.bold}>{info?.filename || '-'}</Text>
              </Text>
              <Text style={styles.rowText}>
                Ukuran: <Text style={styles.bold}>{info?.size_formatted || '-'}</Text>
              </Text>
              <Text style={styles.rowText}>
                Diperbarui: <Text style={styles.bold}>{info?.updated_at || '-'}</Text>
              </Text>
            </View>

            <TouchableOpacity
              style={styles.primaryBtn}
              onPress={() => void handleCreate()}
              disabled={busy}
            >
              {busy ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <RefreshCw size={17} color={COLORS.putih} />
                  <Text style={styles.primaryBtnText}>Buat Backup Baru Sekarang</Text>
                </>
              )}
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.secondaryBtn}
              onPress={() => void handleDownload()}
              disabled={busy}
            >
              <Download size={17} color={COLORS.hijau800} />
              <Text style={styles.secondaryBtnText}>Unduh / Bagikan Backup (.zip)</Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingTop: 50,
    paddingBottom: SPACING.md,
    paddingHorizontal: SPACING.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  iconBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.14)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  appbarTitle: { color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11.5, marginTop: 2 },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: SPACING.md },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 12,
  },
  dbIcon: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: { fontSize: 14, fontWeight: '800', color: COLORS.tinta },
  sub: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
  infoBox: {
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.sm,
    gap: 4,
  },
  rowText: { fontSize: 12, color: COLORS.tintaLembut },
  bold: { fontWeight: '800', color: COLORS.tinta },
  primaryBtn: {
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  primaryBtnText: { color: COLORS.putih, fontSize: 13, fontWeight: '800' },
  secondaryBtn: {
    height: 46,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: COLORS.hijau700,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  secondaryBtnText: { color: COLORS.hijau800, fontSize: 13, fontWeight: '800' },
});
