import { useEffect, useRef } from 'react';
import { Alert, AppState, Platform } from 'react-native';
import Constants from 'expo-constants';
import { URL_VERSI } from '../config';
import { startInAppApkUpdate } from '../services/apkUpdater';

export interface VersiServerPayload {
  versiTerbaru: string;
  versiMinimum?: string;
  linkUnduh: string;
  catatan?: string;
}

export interface StatusVersiNative {
  versiSekarang: string;
  data: VersiServerPayload;
  adaUpdate: boolean;
  wajib: boolean;
}

/**
 * Ambil versi aplikasi saat ini dari app.json (Constants.expoConfig.version).
 */
export function getInstalledAppVersion(): string {
  return Constants.expoConfig?.version?.trim() || '0.0.1';
}

export function getReleaseStage(): string | null {
  const extra = Constants.expoConfig?.extra as Record<string, unknown> | undefined;
  const rawChannel =
    typeof extra?.releaseChannel === 'string' ? extra.releaseChannel.trim() : '';
  if (rawChannel) {
    return rawChannel.toUpperCase();
  }
  return getInstalledAppVersion().startsWith('0.') ? 'BETA' : null;
}

export function getFormattedAppVersion(includeV = true): string {
  const version = getInstalledAppVersion();
  const stage = getReleaseStage();
  const prefix = includeV ? 'v' : '';
  return stage ? `${prefix}${version} ${stage}` : `${prefix}${version}`;
}

/**
 * Bandingkan dua versi semantik (mayor.minor.patch).
 * Mengembalikan -1 jika a < b, 0 jika sama, dan 1 jika a > b.
 */
export function compareSemver(a: string, b: string): number {
  const parse = (v: string): [number, number, number] => {
    const clean = v.trim().replace(/^v/i, '').split('-')[0];
    const parts = clean.split('.').map((n) => {
      const parsed = parseInt(n, 10);
      return Number.isFinite(parsed) && parsed >= 0 ? parsed : 0;
    });
    return [parts[0] ?? 0, parts[1] ?? 0, parts[2] ?? 0];
  };

  const [aMaj, aMin, aPatch] = parse(a);
  const [bMaj, bMin, bPatch] = parse(b);

  if (aMaj !== bMaj) return aMaj < bMaj ? -1 : 1;
  if (aMin !== bMin) return aMin < bMin ? -1 : 1;
  if (aPatch !== bPatch) return aPatch < bPatch ? -1 : 1;
  return 0;
}

/**
 * Ambil dan bandingkan versi terpasang dengan file versi.json di server.
 */
export async function fetchVersiNativeStatus(): Promise<StatusVersiNative | null> {
  const versiSekarang = Constants.expoConfig?.version?.trim();
  if (!versiSekarang) return null;

  const controller = new AbortController();
  const timeoutId = setTimeout(() => controller.abort(), 8000);

  let res: Response;
  try {
    res = await fetch(`${URL_VERSI}?t=${Date.now()}`, {
      method: 'GET',
      headers: {
        Accept: 'application/json',
        'Cache-Control': 'no-cache',
      },
      signal: controller.signal,
    });
  } finally {
    clearTimeout(timeoutId);
  }

  if (!res.ok) {
    throw new Error(`HTTP ${res.status}`);
  }

  const json = (await res.json()) as Partial<VersiServerPayload> | null;
  if (
    !json ||
    typeof json.versiTerbaru !== 'string' ||
    typeof json.linkUnduh !== 'string' ||
    !json.versiTerbaru.trim() ||
    !json.linkUnduh.trim()
  ) {
    return null;
  }

  const data: VersiServerPayload = {
    versiTerbaru: json.versiTerbaru.trim(),
    versiMinimum:
      typeof json.versiMinimum === 'string' && json.versiMinimum.trim()
        ? json.versiMinimum.trim()
        : undefined,
    linkUnduh: json.linkUnduh.trim(),
    catatan: typeof json.catatan === 'string' ? json.catatan : undefined,
  };

  const adaUpdate = compareSemver(versiSekarang, data.versiTerbaru) < 0;
  const wajib = Boolean(
    adaUpdate &&
      data.versiMinimum &&
      compareSemver(versiSekarang, data.versiMinimum) < 0
  );

  return {
    versiSekarang,
    data,
    adaUpdate,
    wajib,
  };
}

export function tampilkanDialogVersiNative(
  status: StatusVersiNative,
  onPressUpdate?: () => void
): void {
  const { data, wajib } = status;
  const pesanCatatan = data.catatan?.trim()
    ? `${data.catatan.trim()}\n\n`
    : '';
  const terpasangLabel = getFormattedAppVersion(true);
  const terbaruLabel = data.versiTerbaru.startsWith('0.')
    ? `v${data.versiTerbaru} BETA`
    : `v${data.versiTerbaru}`;
  const pesan = `${pesanCatatan}Versi terpasang: ${terpasangLabel}\nVersi terbaru: ${terbaruLabel}`;

  if (wajib) {
    Alert.alert(
      'Versi baru tersedia',
      pesan,
      [
        {
          text: 'Update sekarang',
          onPress: () => {
            void startInAppApkUpdate(data.linkUnduh, {
              wajib: true,
              onSettled: onPressUpdate,
            });
          },
        },
      ],
      { cancelable: false }
    );
    return;
  }

  Alert.alert(
    'Versi baru tersedia',
    pesan,
    [
      { text: 'Nanti', style: 'cancel' },
      {
        text: 'Update sekarang',
        onPress: () => {
          void startInAppApkUpdate(data.linkUnduh, {
            wajib: false,
            onSettled: onPressUpdate,
          });
        },
      },
    ],
    { cancelable: true }
  );
}

export function useCekVersiNative(): void {
  const sudahDitampilkanRef = useRef(false);
  const wajibStatusRef = useRef<StatusVersiNative | null>(null);
  const dialogWajibTerbukaRef = useRef(false);

  useEffect(() => {
    if (__DEV__ || Platform.OS === 'web') {
      return;
    }

    let aktif = true;

    const tampilkan = (status: StatusVersiNative) => {
      if (status.wajib) {
        if (dialogWajibTerbukaRef.current) return;
        dialogWajibTerbukaRef.current = true;
        tampilkanDialogVersiNative(status, () => {
          dialogWajibTerbukaRef.current = false;
        });
        return;
      }

      if (sudahDitampilkanRef.current) return;
      sudahDitampilkanRef.current = true;
      tampilkanDialogVersiNative(status);
    };

    const cekVersi = async () => {
      try {
        const status = await fetchVersiNativeStatus();
        if (!aktif || !status || !status.adaUpdate) return;

        if (status.wajib) {
          wajibStatusRef.current = status;
        }
        tampilkan(status);
      } catch {
        // Abaikan jika offline, timeout, atau server mengembalikan respons tidak valid
      }
    };

    void cekVersi();

    const sub = AppState.addEventListener('change', (nextState) => {
      if (nextState === 'active' && wajibStatusRef.current) {
        tampilkan(wajibStatusRef.current);
      }
    });

    return () => {
      aktif = false;
      sub.remove();
    };
  }, []);
}
