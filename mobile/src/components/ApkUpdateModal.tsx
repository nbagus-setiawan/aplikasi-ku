import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Modal,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { DownloadCloud } from 'lucide-react-native';
import { Text } from './Typography';
import {
  ApkUpdateState,
  cancelInAppApkUpdate,
  subscribeApkUpdateState,
} from '../services/apkUpdater';
import { COLORS, RADIUS } from '../theme/tokens';

function formatMb(bytes: number): string {
  if (!bytes || bytes <= 0) return '0.0 MB';
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export function ApkUpdateModal() {
  const [state, setState] = useState<ApkUpdateState>({
    visible: false,
    progress: 0,
    writtenBytes: 0,
    totalBytes: 0,
    stage: 'downloading',
    wajib: false,
  });

  useEffect(() => {
    return subscribeApkUpdateState(setState);
  }, []);

  if (!state.visible) return null;

  const pct = Math.round(state.progress * 100);
  const isInstalling = state.stage === 'installing';

  return (
    <Modal
      visible={state.visible}
      transparent
      animationType="fade"
      statusBarTranslucent
      onRequestClose={() => {
        if (!state.wajib && !isInstalling) {
          void cancelInAppApkUpdate();
        }
      }}
    >
      <View style={styles.backdrop}>
        <View style={styles.card}>
          <View style={styles.iconRing}>
            {isInstalling ? (
              <ActivityIndicator size="small" color={COLORS.hijau800} />
            ) : (
              <DownloadCloud size={26} color={COLORS.hijau800} strokeWidth={2} />
            )}
          </View>

          <Text style={styles.title}>
            {isInstalling ? 'Menyiapkan Pemasangan' : 'Mengunduh Pembaruan'}
          </Text>
          <Text style={styles.subtitle}>
            {isInstalling
              ? 'Membuka pemasang aplikasi Android...'
              : 'Paket pembaruan diunduh ke penyimpanan sementara aplikasi (tidak menumpuk di File Manager).'}
          </Text>

          <View style={styles.progressWrap}>
            <View style={styles.progressTrack}>
              <View
                style={[
                  styles.progressFill,
                  { width: `${Math.min(100, Math.max(4, pct))}%` },
                ]}
              />
            </View>
            <View style={styles.statsRow}>
              <Text style={styles.statsText}>
                {state.totalBytes > 0
                  ? `${formatMb(state.writtenBytes)} / ${formatMb(state.totalBytes)}`
                  : state.writtenBytes > 0
                    ? formatMb(state.writtenBytes)
                    : 'Menghubungkan ke server...'}
              </Text>
              <Text style={styles.pctText}>{pct}%</Text>
            </View>
          </View>

          {!state.wajib && !isInstalling ? (
            <TouchableOpacity
              style={styles.cancelBtn}
              onPress={() => void cancelInAppApkUpdate()}
              activeOpacity={0.8}
            >
              <Text style={styles.cancelText}>Batalkan</Text>
            </TouchableOpacity>
          ) : null}
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 61, 33, 0.56)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },
  card: {
    width: '100%',
    maxWidth: 340,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    paddingHorizontal: 22,
    paddingVertical: 22,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  iconRing: {
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: '#cde4d4',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 12,
  },
  title: {
    fontSize: 16,
    fontWeight: '800',
    color: COLORS.tinta,
    textAlign: 'center',
  },
  subtitle: {
    marginTop: 6,
    fontSize: 12,
    lineHeight: 18,
    color: COLORS.tintaLembut,
    textAlign: 'center',
  },
  progressWrap: {
    width: '100%',
    marginTop: 16,
    gap: 8,
  },
  progressTrack: {
    width: '100%',
    height: 10,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau100,
    overflow: 'hidden',
  },
  progressFill: {
    height: '100%',
    backgroundColor: COLORS.hijau800,
    borderRadius: RADIUS.full,
  },
  statsRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  statsText: {
    fontSize: 11.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  pctText: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.hijau800,
  },
  cancelBtn: {
    marginTop: 16,
    width: '100%',
    height: 42,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.hijau50,
    justifyContent: 'center',
    alignItems: 'center',
  },
  cancelText: {
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
});
