import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

const TOKEN_KEY = 'sap_auth_token';
const ONBOARDING_KEY = 'sap_has_seen_onboarding';
const REMEMBER_EMAIL_KEY = 'sap_remember_email';
const BIO_ENABLED_KEY = 'sap_biometric_enabled';
const BIO_CREDS_KEY = 'sap_biometric_creds';
const PIN_LOCK_STATE_KEY = 'sap_pin_lock_state';

export const APP_LOCK_TIMEOUT_MS = 3 * 60 * 1000;

export async function getAuthToken(): Promise<string | null> {
  if (Platform.OS === 'web') {
    return AsyncStorage.getItem(TOKEN_KEY);
  }
  return SecureStore.getItemAsync(TOKEN_KEY);
}

export async function setAuthToken(token: string): Promise<void> {
  if (Platform.OS === 'web') {
    await AsyncStorage.setItem(TOKEN_KEY, token);
    return;
  }
  await SecureStore.setItemAsync(TOKEN_KEY, token);
}

export async function removeAuthToken(): Promise<void> {
  if (Platform.OS === 'web') {
    await AsyncStorage.removeItem(TOKEN_KEY);
    return;
  }
  await SecureStore.deleteItemAsync(TOKEN_KEY);
}

export async function getHasSeenOnboarding(): Promise<boolean> {
  const val = await AsyncStorage.getItem(ONBOARDING_KEY);
  return val === 'true';
}

export async function setHasSeenOnboarding(seen = true): Promise<void> {
  await AsyncStorage.setItem(ONBOARDING_KEY, seen ? 'true' : 'false');
}

export async function getRememberedEmail(): Promise<string> {
  return (await AsyncStorage.getItem(REMEMBER_EMAIL_KEY)) ?? '';
}

export async function setRememberedEmail(email: string): Promise<void> {
  if (email.trim() === '') {
    await AsyncStorage.removeItem(REMEMBER_EMAIL_KEY);
    return;
  }
  await AsyncStorage.setItem(REMEMBER_EMAIL_KEY, email.trim());
}

export async function isBiometricEnabled(): Promise<boolean> {
  const val = await AsyncStorage.getItem(BIO_ENABLED_KEY);
  return val === 'true';
}

export async function setBiometricEnabled(enabled: boolean): Promise<void> {
  await AsyncStorage.setItem(BIO_ENABLED_KEY, enabled ? 'true' : 'false');
}

export async function saveBiometricCredentials(
  email: string,
  password: string
): Promise<void> {
  const payload = JSON.stringify({ email: email.trim(), password });
  if (Platform.OS === 'web') {
    await AsyncStorage.setItem(BIO_CREDS_KEY, payload);
    return;
  }
  await SecureStore.setItemAsync(BIO_CREDS_KEY, payload);
}

export async function getBiometricCredentials(): Promise<{
  email: string;
  password: string;
} | null> {
  const raw =
    Platform.OS === 'web'
      ? await AsyncStorage.getItem(BIO_CREDS_KEY)
      : await SecureStore.getItemAsync(BIO_CREDS_KEY);
  if (!raw) return null;
  try {
    const parsed = JSON.parse(raw);
    if (parsed?.email && parsed?.password) {
      return { email: parsed.email, password: parsed.password };
    }
    return null;
  } catch {
    return null;
  }
}

export async function clearBiometricCredentials(): Promise<void> {
  await AsyncStorage.setItem(BIO_ENABLED_KEY, 'false');
  if (Platform.OS === 'web') {
    await AsyncStorage.removeItem(BIO_CREDS_KEY);
    return;
  }
  await SecureStore.deleteItemAsync(BIO_CREDS_KEY);
}

export async function hasAppLockEnabled(userHasPin?: boolean): Promise<boolean> {
  if (userHasPin) return true;
  return isBiometricEnabled();
}

export interface PinLockState {
  failedAttempts: number;
  lockUntil: number | null;
}

export async function getPinLockState(): Promise<PinLockState> {
  try {
    const raw = await AsyncStorage.getItem(PIN_LOCK_STATE_KEY);
    if (!raw) return { failedAttempts: 0, lockUntil: null };
    const parsed = JSON.parse(raw);
    const failedAttempts =
      typeof parsed?.failedAttempts === 'number' && parsed.failedAttempts > 0
        ? parsed.failedAttempts
        : 0;
    const lockUntil =
      typeof parsed?.lockUntil === 'number' && parsed.lockUntil > Date.now()
        ? parsed.lockUntil
        : null;
    return { failedAttempts, lockUntil };
  } catch {
    return { failedAttempts: 0, lockUntil: null };
  }
}

export async function savePinLockState(
  failedAttempts: number,
  lockUntil: number | null
): Promise<void> {
  await AsyncStorage.setItem(
    PIN_LOCK_STATE_KEY,
    JSON.stringify({ failedAttempts, lockUntil })
  );
}

export async function clearPinLockState(): Promise<void> {
  await AsyncStorage.removeItem(PIN_LOCK_STATE_KEY);
}

