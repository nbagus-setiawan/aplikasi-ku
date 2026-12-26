import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Notifications from 'expo-notifications';
import { AppState } from 'react-native';
import {
  ApiError,
  apiRequest,
  setUnauthorizedHandler,
} from '../services/apiClient';
import {
  setupNotificationChannelAndToken,
  showHeadUpPopupNotification,
} from '../services/notifications';
import {
  APP_LOCK_TIMEOUT_MS,
  clearBiometricCredentials,
  clearPinLockState,
  getAuthToken,
  getBiometricCredentials,
  getHasSeenOnboarding,
  hasAppLockEnabled,
  isBiometricEnabled,
  removeAuthToken,
  saveBiometricCredentials,
  setAuthToken,
  setHasSeenOnboarding,
  setRememberedEmail,
} from '../services/storage';
import { AuthResponse, UnreadCountResponse, User } from '../types/api';

interface AuthContextValue {
  booting: boolean;
  hasSeenOnboarding: boolean;
  user: User | null;
  isLocked: boolean;
  unreadBantuan: number;
  unreadNotifikasi: number;
  unlockApp: () => void;
  setAuthenticatingBiometric: (active: boolean) => void;
  completeOnboarding: () => Promise<void>;
  replayOnboarding: () => Promise<void>;
  login: (email: string, password: string, rememberEmail: boolean) => Promise<void>;
  logout: () => Promise<void>;
  refreshProfile: () => Promise<void>;
  refreshUnreadCounts: () => Promise<void>;
  setUser: React.Dispatch<React.SetStateAction<User | null>>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

async function clearLocalSessionArtifacts(): Promise<void> {
  await removeAuthToken();
  await clearPinLockState();
  try {
    await Notifications.cancelAllScheduledNotificationsAsync();
  } catch {
    // Abaikan jika modul notifikasi tidak tersedia
  }
  try {
    await AsyncStorage.multiRemove([
      '@sap_agenda_h1_scheduled_v1',
      '@sap_agenda_h1_popped_v1',
    ]);
  } catch {
    // Abaikan kegagalan pembersihan cache agenda
  }
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [booting, setBooting] = useState(true);
  const [hasSeenOnboarding, setHasSeenOnboardingState] = useState(false);
  const [user, setUser] = useState<User | null>(null);
  const [isLocked, setIsLocked] = useState(false);
  const [unreadBantuan, setUnreadBantuan] = useState(0);
  const [unreadNotifikasi, setUnreadNotifikasi] = useState(0);
  const lastPopupMsgIdRef = useRef<number | null>(null);
  const backgroundAtRef = useRef<number | null>(null);
  const appStateRef = useRef<string>(AppState.currentState ?? 'active');
  const authenticatingBioRef = useRef(false);

  const unlockApp = useCallback(() => {
    backgroundAtRef.current = null;
    setIsLocked(false);
  }, []);

  const setAuthenticatingBiometric = useCallback((active: boolean) => {
    authenticatingBioRef.current = active;
  }, []);

  const forceSignOut = useCallback(async () => {
    await clearLocalSessionArtifacts();
    backgroundAtRef.current = null;
    setIsLocked(false);
    setUser(null);
    setUnreadBantuan(0);
    setUnreadNotifikasi(0);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(() => {
      void forceSignOut();
    });
    return () => setUnauthorizedHandler(null);
  }, [forceSignOut]);

  useEffect(() => {
    let active = true;

    async function bootstrap() {
      const startTime = Date.now();
      try {
        const [seen, token] = await Promise.all([
          getHasSeenOnboarding(),
          getAuthToken(),
        ]);

        if (active) {
          setHasSeenOnboardingState(seen);
        }

        if (token) {
          try {
            const res = await apiRequest<{ success: boolean; user: User }>('/auth/me');
            if (active && res.user) {
              const lockOn = await hasAppLockEnabled(res.user.has_app_pin);
              if (active) {
                setUser(res.user);
                setIsLocked(lockOn);
              }
            }
          } catch (err) {
            if (err instanceof ApiError && (err.status === 401 || err.status === 403)) {
              await removeAuthToken();
              if (active) {
                setUser(null);
                setIsLocked(false);
              }
            }
          }
        }
      } finally {
        const elapsed = Date.now() - startTime;
        const minSplashMs = 1700;
        if (elapsed < minSplashMs) {
          await new Promise((resolve) => setTimeout(resolve, minSplashMs - elapsed));
        }
        if (active) {
          setBooting(false);
        }
      }
    }

    void bootstrap();

    return () => {
      active = false;
    };
  }, []);

  useEffect(() => {
    const sub = AppState.addEventListener('change', (nextState) => {
      const prevState = appStateRef.current;
      appStateRef.current = nextState;

      if (!user) {
        backgroundAtRef.current = null;
        return;
      }

      if (
        (nextState === 'background' || nextState === 'inactive') &&
        prevState === 'active' &&
        !authenticatingBioRef.current
      ) {
        if (backgroundAtRef.current === null) {
          backgroundAtRef.current = Date.now();
        }
        return;
      }

      if (nextState === 'active' && backgroundAtRef.current !== null) {
        const elapsed = Date.now() - backgroundAtRef.current;
        backgroundAtRef.current = null;
        if (elapsed >= APP_LOCK_TIMEOUT_MS) {
          void hasAppLockEnabled(user.has_app_pin).then((lockOn) => {
            if (lockOn) {
              setIsLocked(true);
            }
          });
        }
      }
    });

    return () => sub.remove();
  }, [user]);

  const refreshUnreadCounts = useCallback(async () => {
    if (!user) return;
    try {
      const res = await apiRequest<UnreadCountResponse>('/bantuan/unread-count');
      setUnreadBantuan(res.unread_bantuan);
      setUnreadNotifikasi(res.unread_notifikasi);

      if (
        user.notifikasi_popup !== false &&
        res.latest_unread_bantuan &&
        res.latest_unread_bantuan.id !== lastPopupMsgIdRef.current
      ) {
        lastPopupMsgIdRef.current = res.latest_unread_bantuan.id;
        await showHeadUpPopupNotification(
          res.latest_unread_bantuan.title,
          res.latest_unread_bantuan.body
        );
      }
    } catch {
      // Abaikan gangguan jaringan sesaat saat polling ringan
    }
  }, [user]);

  useEffect(() => {
    if (!user) return;

    void setupNotificationChannelAndToken();
    void refreshUnreadCounts();

    const interval = setInterval(() => {
      void refreshUnreadCounts();
    }, 12000);

    return () => clearInterval(interval);
  }, [user, refreshUnreadCounts]);

  const completeOnboarding = useCallback(async () => {
    await setHasSeenOnboarding(true);
    setHasSeenOnboardingState(true);
  }, []);

  const replayOnboarding = useCallback(async () => {
    await setHasSeenOnboarding(false);
    setHasSeenOnboardingState(false);
  }, []);

  const login = useCallback(
    async (email: string, password: string, rememberEmail: boolean) => {
      const normalizedEmail = email.trim();
      const res = await apiRequest<AuthResponse>('/auth/login', {
        method: 'POST',
        skipAuth: true,
        body: {
          email: normalizedEmail,
          password,
          device_name: 'SAP Android Mobile',
        },
      });

      await setAuthToken(res.token);
      await setRememberedEmail(rememberEmail ? normalizedEmail : '');

      const existingCreds = await getBiometricCredentials();
      if (
        existingCreds &&
        existingCreds.email.trim().toLowerCase() !== normalizedEmail.toLowerCase()
      ) {
        await clearBiometricCredentials();
      } else if (await isBiometricEnabled()) {
        await saveBiometricCredentials(normalizedEmail, password);
      }

      backgroundAtRef.current = null;
      setIsLocked(false);
      setUser(res.user);
    },
    []
  );

  const logout = useCallback(async () => {
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
    } catch {
      // Tetap bersihkan token lokal meskipun sesi server sudah berakhir
    } finally {
      await clearLocalSessionArtifacts();
      backgroundAtRef.current = null;
      setIsLocked(false);
      setUser(null);
      setUnreadBantuan(0);
      setUnreadNotifikasi(0);
    }
  }, []);

  const refreshProfile = useCallback(async () => {
    const res = await apiRequest<{ success: boolean; user: User }>('/auth/me');
    setUser(res.user);
  }, []);

  const contextValue = useMemo<AuthContextValue>(
    () => ({
      booting,
      hasSeenOnboarding,
      user,
      isLocked,
      unreadBantuan,
      unreadNotifikasi,
      unlockApp,
      setAuthenticatingBiometric,
      completeOnboarding,
      replayOnboarding,
      login,
      logout,
      refreshProfile,
      refreshUnreadCounts,
      setUser,
    }),
    [
      booting,
      hasSeenOnboarding,
      user,
      isLocked,
      unreadBantuan,
      unreadNotifikasi,
      unlockApp,
      setAuthenticatingBiometric,
      completeOnboarding,
      replayOnboarding,
      login,
      logout,
      refreshProfile,
      refreshUnreadCounts,
    ]
  );

  return (
    <AuthContext.Provider value={contextValue}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth harus digunakan di dalam AuthProvider.');
  }
  return ctx;
}
