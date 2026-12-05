import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';
import { AgendaFullItem } from '../types/api';
import { apiRequest } from './apiClient';

const AGENDA_H1_MAP_KEY = '@sap_agenda_h1_scheduled_v1';
const AGENDA_H1_POPPED_KEY = '@sap_agenda_h1_popped_v1';

Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowBanner: true,
    shouldShowList: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

export async function setupNotificationChannelAndToken(): Promise<string | null> {
  if (Platform.OS === 'web') {
    return null;
  }

  try {
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('sap-notif', {
        name: 'Notifikasi SAP',
        importance: Notifications.AndroidImportance.MAX,
        vibrationPattern: [0, 250, 200, 250],
        lightColor: '#14532d',
        sound: 'default',
        enableVibrate: true,
        showBadge: true,
      });
    }

    const { status: existingStatus } = await Notifications.getPermissionsAsync();
    let finalStatus = existingStatus;
    if (existingStatus !== 'granted') {
      const req = await Notifications.requestPermissionsAsync();
      finalStatus = req.status;
    }

    if (finalStatus !== 'granted') {
      return null;
    }

    try {
      // eslint-disable-next-line @typescript-eslint/no-require-imports
      const appConfig = require('../../app.json');
      const projectId: string | undefined = appConfig?.expo?.extra?.eas?.projectId;
      const tokenResp = await Notifications.getExpoPushTokenAsync(
        projectId ? { projectId } : undefined
      );
      const token = tokenResp?.data;
      if (token) {
        await apiRequest('/auth/push-token', {
          method: 'POST',
          body: { push_token: token },
        });
        return token;
      }
    } catch {
      // Di Expo Go tanpa projectId remote push tidak tersedia; pop-up lokal tetap berjalan
    }
  } catch {
    // Abaikan kegagalan inisialisasi izin notifikasi
  }

  return null;
}

export async function showHeadUpPopupNotification(
  title: string,
  body: string
): Promise<void> {
  if (Platform.OS === 'web') return;
  try {
    await Notifications.scheduleNotificationAsync({
      content: {
        title,
        body,
        sound: 'default',
        priority: Notifications.AndroidNotificationPriority.MAX,
        ...(Platform.OS === 'android' ? { channelId: 'sap-notif' } : {}),
      },
      trigger: null,
    });
  } catch {
    // Abaikan jika izin notifikasi tidak diberikan
  }
}

function getDateOnlyStr(d: Date): string {
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
}

/**
 * Jadwalkan pengingat lokal H-1 (sehari sebelum jatuh tanggal agenda pukul 07:00)
 * serta tampilkan pop-up langsung jika besok jatuh tempo dan belum pernah diingatkan hari ini.
 */
export async function syncAgendaH1Reminders(
  agendas: AgendaFullItem[]
): Promise<void> {
  if (Platform.OS === 'web' || !Array.isArray(agendas)) return;

  try {
    const rawMap = await AsyncStorage.getItem(AGENDA_H1_MAP_KEY);
    const scheduledMap: Record<string, string> = rawMap ? JSON.parse(rawMap) : {};

    const rawPopped = await AsyncStorage.getItem(AGENDA_H1_POPPED_KEY);
    const poppedMap: Record<string, string> = rawPopped ? JSON.parse(rawPopped) : {};

    const now = new Date();
    const todayStr = getDateOnlyStr(now);
    const tomorrow = new Date(now);
    tomorrow.setDate(now.getDate() + 1);
    const tomorrowStr = getDateOnlyStr(tomorrow);

    for (const agenda of agendas) {
      const idKey = String(agenda.id);
      const isAktif =
        agenda.status === 'berjalan' || agenda.status === 'rencana';
      const dateStr = agenda.mulai_date;

      // Batalkan pengingat lama jika status jadi draft atau tanggal berubah
      const existingNotifId = scheduledMap[idKey];
      if ((!isAktif || !dateStr) && existingNotifId) {
        await Notifications.cancelScheduledNotificationAsync(existingNotifId).catch(() => {});
        delete scheduledMap[idKey];
        continue;
      }

      if (!isAktif || !dateStr) continue;

      const [yyyy, mm, dd] = dateStr.split('-').map(Number);
      if (!yyyy || !mm || !dd) continue;

      const title = `Pengingat Agenda Besok (H-1): ${agenda.judul}`;
      const body = `Jadwal ${agenda.mulai_formatted} di ${agenda.lokasi}${
        agenda.penanggung_jawab ? ` • PJ: ${agenda.penanggung_jawab}` : ''
      }.`;

      // Kasus 1: Besok adalah tanggal mulai (hari ini = H-1) -> tampilkan pop-up 1x hari ini
      if (dateStr === tomorrowStr && poppedMap[idKey] !== todayStr) {
        await showHeadUpPopupNotification(title, body);
        poppedMap[idKey] = todayStr;
      }

      // Kasus 2: Masih >= 2 hari lagi -> jadwalkan pop-up lokal untuk H-1 jam 07:00 pagi
      const hMinus1 = new Date(yyyy, mm - 1, dd - 1, 7, 0, 0);
      if (hMinus1.getTime() > now.getTime()) {
        if (existingNotifId) {
          await Notifications.cancelScheduledNotificationAsync(existingNotifId).catch(() => {});
        }
        const notifId = await Notifications.scheduleNotificationAsync({
          content: {
            title,
            body,
            sound: 'default',
            priority: Notifications.AndroidNotificationPriority.MAX,
            data: { agenda_id: agenda.id, tipe: 'agenda_h1' },
          },
          trigger: {
            type: Notifications.SchedulableTriggerInputTypes.DATE,
            date: hMinus1,
          },
        });
        scheduledMap[idKey] = notifId;
      }
    }

    await AsyncStorage.setItem(AGENDA_H1_MAP_KEY, JSON.stringify(scheduledMap));
    await AsyncStorage.setItem(AGENDA_H1_POPPED_KEY, JSON.stringify(poppedMap));
  } catch {
    // Abaikan error izin notifikasi atau storage lokal
  }
}
