import * as IntentLauncher from 'expo-intent-launcher';
import { File } from 'expo-file-system';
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
import { API_BASE_URL } from '../config/api';

const UPDATE_APK_FILENAME = 'sap-update.apk';
const ANDROID_PACKAGE_NAME = 'id.alfalahputra.sap';
const FLAG_GRANT_READ_URI_PERMISSION = 1;
const FLAG_ACTIVITY_NEW_TASK = 268435456;

const SHA256_K = new Uint32Array([
  0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
  0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
  0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
  0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
  0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
  0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
  0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
  0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2,
]);

function computeSha256Hex(bytes: Uint8Array): string {
  const len = bytes.length;
  const bitLenHi = Math.floor((len * 8) / 0x100000000);
  const bitLenLo = (len * 8) >>> 0;
  const paddedLen = Math.ceil((len + 9) / 64) * 64;
  const padded = new Uint8Array(paddedLen);
  padded.set(bytes);
  padded[len] = 0x80;
  const view = new DataView(padded.buffer);
  view.setUint32(paddedLen - 8, bitLenHi, false);
  view.setUint32(paddedLen - 4, bitLenLo, false);

  let h0 = 0x6a09e667;
  let h1 = 0xbb67ae85;
  let h2 = 0x3c6ef372;
  let h3 = 0xa54ff53a;
  let h4 = 0x510e527f;
  let h5 = 0x9b05688c;
  let h6 = 0x1f83d9ab;
  let h7 = 0x5be0cd19;

  const w = new Uint32Array(64);
  for (let offset = 0; offset < paddedLen; offset += 64) {
    for (let i = 0; i < 16; i += 1) {
      w[i] = view.getUint32(offset + i * 4, false);
    }
    for (let i = 16; i < 64; i += 1) {
      const s0 =
        ((w[i - 15] >>> 7) | (w[i - 15] << 25)) ^
        ((w[i - 15] >>> 18) | (w[i - 15] << 14)) ^
        (w[i - 15] >>> 3);
      const s1 =
        ((w[i - 2] >>> 17) | (w[i - 2] << 15)) ^
        ((w[i - 2] >>> 19) | (w[i - 2] << 13)) ^
        (w[i - 2] >>> 10);
      w[i] = (w[i - 16] + s0 + w[i - 7] + s1) >>> 0;
    }

    let a = h0;
    let b = h1;
    let c = h2;
    let d = h3;
    let e = h4;
    let f = h5;
    let g = h6;
    let h = h7;

    for (let i = 0; i < 64; i += 1) {
      const S1 = ((e >>> 6) | (e << 26)) ^ ((e >>> 11) | (e << 21)) ^ ((e >>> 25) | (e << 7));
      const ch = (e & f) ^ (~e & g);
      const temp1 = (h + S1 + ch + SHA256_K[i] + w[i]) >>> 0;
      const S0 = ((a >>> 2) | (a << 30)) ^ ((a >>> 13) | (a << 19)) ^ ((a >>> 22) | (a << 10));
      const maj = (a & b) ^ (a & c) ^ (b & c);
      const temp2 = (S0 + maj) >>> 0;

      h = g;
      g = f;
      f = e;
      e = (d + temp1) >>> 0;
      d = c;
      c = b;
      b = a;
      a = (temp1 + temp2) >>> 0;
    }

    h0 = (h0 + a) >>> 0;
    h1 = (h1 + b) >>> 0;
    h2 = (h2 + c) >>> 0;
    h3 = (h3 + d) >>> 0;
    h4 = (h4 + e) >>> 0;
    h5 = (h5 + f) >>> 0;
    h6 = (h6 + g) >>> 0;
    h7 = (h7 + h) >>> 0;
  }

  return [h0, h1, h2, h3, h4, h5, h6, h7]
    .map((val) => val.toString(16).padStart(8, '0'))
    .join('');
}

function getAllowedApkHosts(): string[] {
  const hosts = ['ponpesalfalahputak.my.id'];
  try {
    const apiHost = new URL(API_BASE_URL).hostname.toLowerCase();
    if (apiHost) hosts.push(apiHost);
  } catch {
    // Abaikan jika API_BASE_URL tidak valid
  }
  return hosts;
}

function isAllowedApkDownloadUrl(rawUrl: string): boolean {
  try {
    const parsed = new URL(rawUrl.trim());
    if (parsed.protocol !== 'https:') return false;
    const host = parsed.hostname.toLowerCase();
    return getAllowedApkHosts().some(
      (allowed) => host === allowed || host.endsWith(`.${allowed}`)
    );
  } catch {
    return false;
  }
}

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
  options?: { wajib?: boolean; sha256?: string; onSettled?: () => void }
): Promise<void> {
  const wajib = Boolean(options?.wajib);

  if (!isAllowedApkDownloadUrl(downloadUrl)) {
    Alert.alert(
      'Tautan Tidak Valid',
      'Tautan unduhan pembaruan harus menggunakan HTTPS dari server resmi.'
    );
    options?.onSettled?.();
    return;
  }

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

    const expectedSha256 = options?.sha256?.trim().toLowerCase();
    if (expectedSha256) {
      const fileBytes = await new File(result.uri).bytes();
      const actualSha256 = computeSha256Hex(fileBytes).toLowerCase();
      if (actualSha256 !== expectedSha256) {
        throw new Error('Verifikasi integritas APK (SHA-256) gagal.');
      }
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
