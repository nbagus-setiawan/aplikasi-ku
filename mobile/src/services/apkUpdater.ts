import * as IntentLauncher from 'expo-intent-launcher';
import {
  cacheDirectory,
  createDownloadResumable,
  deleteAsync,
  getContentUriAsync,
  getInfoAsync,
  type DownloadResumable,
} from 'expo-file-system/legacy';
import { Linking, Platform } from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';

const UPDATE_APK_FILENAME = 'sap-update.apk';
const ANDROID_PACKAGE_NAME = 'id.alfalahputra.sap';
const FLAG_GRANT_READ_URI_PERMISSION = 1;
const FLAG_ACTIVITY_NEW_TASK = 268435456;

export interface ApkUpdateState {
  visible: boolean;
  progress: number;
  writtenBytes: number;
  totalBytes: number;
  stage: 'downloading' | 'installing';
  wajib: boolean;
}

type StateListener = (state: ApkUpdateState) => void;

const listeners = new Set<StateListener>();
let activeDownload: DownloadResumable | null = null;
let activeRun = false;

let currentState: ApkUpdateState = {
  visible: false,
  progress: 0,
  writtenBytes: 0,
  totalBytes: 0,
  stage: 'downloading',
  wajib: false,
};

function emitState(partial: Partial<ApkUpdateState>): void {
  currentState = { ...currentState, ...partial };
  listeners.forEach((fn) => fn(currentState));
}

export function subscribeApkUpdateState(listener: StateListener): () => void {
  listeners.add(listener);
  listener(currentState);
  return () => {
    listeners.delete(listener);
  };
}

function getCachedApkUri(): string | null {
  if (!cacheDirectory) return null;
  return `${cacheDirectory}${UPDATE_APK_FILENAME}`;
}

export async function cleanupCachedUpdateApk(): Promise<void> {
  if (Platform.OS === 'web') return;
  const apkUri = getCachedApkUri();
  if (!apkUri) return;
  try {
    const info = await getInfoAsync(apkUri);
    if (info.exists) {
      await deleteAsync(apkUri, { idempotent: true });
    }
  } catch {
    // Abaikan jika gagal membersihkan cache lama
  }
}

export async function cancelInAppApkUpdate(): Promise<void> {
  const task = activeDownload;
  activeDownload = null;
  activeRun = false;
  if (task) {
    try {
      await task.cancelAsync();
    } catch {
      // Abaikan error pembatalan download
    }
  }
  await cleanupCachedUpdateApk();
  emitState({
    visible: false,
    progress: 0,
    writtenBytes: 0,
    totalBytes: 0,
    stage: 'downloading',
  });
}

async function openInstallUnknownAppsSettings(): Promise<void> {
  try {
    await IntentLauncher.startActivityAsync(
      'android.settings.MANAGE_UNKNOWN_APP_SOURCES',
      { data: `package:${ANDROID_PACKAGE_NAME}` }
    );
  } catch {
    await Linking.openSettings().catch(() => undefined);
  }
}

export async function startInAppApkUpdate(
  downloadUrl: string,
  options?: { wajib?: boolean; onSettled?: () => void }
): Promise<void> {
  const wajib = Boolean(options?.wajib);

  if (Platform.OS !== 'android') {
    await Linking.openURL(downloadUrl).catch(() => undefined);
    options?.onSettled?.();
    return;
  }

  const apkUri = getCachedApkUri();
  if (!apkUri) {
    await Linking.openURL(downloadUrl).catch(() => undefined);
    options?.onSettled?.();
    return;
  }

  if (activeRun) return;
  activeRun = true;

  emitState({
    visible: true,
    progress: 0,
    writtenBytes: 0,
    totalBytes: 0,
    stage: 'downloading',
    wajib,
  });

  try {
    // Hapus file APK cache sebelumnya agar hanya ada 1 file sementara di cache internal
    await cleanupCachedUpdateApk();

    const task = createDownloadResumable(
      downloadUrl,
      apkUri,
      {},
      (data) => {
        const total = data.totalBytesExpectedToWrite;
        const written = data.totalBytesWritten;
        const progress =
          total > 0 ? Math.min(1, Math.max(0, written / total)) : 0;
        emitState({
          writtenBytes: written,
          totalBytes: total > 0 ? total : 0,
          progress,
        });
      }
    );
    activeDownload = task;

    const result = await task.downloadAsync();
    activeDownload = null;

    if (!activeRun) {
      // Dibatalkan oleh pengguna
      return;
    }

    if (!result || result.status < 200 || result.status >= 300) {
      throw new Error(`HTTP ${result?.status ?? 'error'}`);
    }

    emitState({ progress: 1, stage: 'installing' });
    const contentUri = await getContentUriAsync(result.uri);

    emitState({ visible: false });
    await IntentLauncher.startActivityAsync('android.intent.action.VIEW', {
      data: contentUri,
      flags: FLAG_GRANT_READ_URI_PERMISSION | FLAG_ACTIVITY_NEW_TASK,
      type: 'application/vnd.android.package-archive',
    });
  } catch (err: any) {
    activeDownload = null;
    emitState({ visible: false });
    await cleanupCachedUpdateApk();

    const msg = String(err?.message ?? '');
    const maybePermissionError =
      msg.toLowerCase().includes('permission') ||
      msg.toLowerCase().includes('security') ||
      msg.toLowerCase().includes('activity');

    if (maybePermissionError) {
      Alert.alert(
        'Izin Pemasangan Diperlukan',
        'Aktifkan izin "Izinkan dari sumber ini" untuk SAP agar pembaruan dapat dipasang langsung tanpa membuka browser.',
        [
          {
            text: 'Buka Pengaturan',
            onPress: () => {
              void openInstallUnknownAppsSettings();
            },
          },
          {
            text: 'Unduh via Browser',
            onPress: () => {
              void Linking.openURL(downloadUrl).catch(() => undefined);
            },
          },
          ...(wajib ? [] : [{ text: 'Tutup', style: 'cancel' as const }]),
        ],
        { cancelable: !wajib }
      );
    } else {
      Alert.alert(
        'Gagal Mengunduh Pembaruan',
        'Unduhan dalam aplikasi gagal atau terputus. Coba lagi atau unduh melalui browser.',
        [
          {
            text: 'Coba Lagi',
            onPress: () => {
              void startInAppApkUpdate(downloadUrl, options);
            },
          },
          {
            text: 'Via Browser',
            onPress: () => {
              void Linking.openURL(downloadUrl).catch(() => undefined);
            },
          },
          ...(wajib ? [] : [{ text: 'Tutup', style: 'cancel' as const }]),
        ],
        { cancelable: !wajib }
      );
    }
  } finally {
    activeRun = false;
    activeDownload = null;
    options?.onSettled?.();
  }
}
