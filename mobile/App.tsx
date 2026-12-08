import React, { useEffect } from 'react';
import { Text, TextInput } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import * as Updates from 'expo-updates';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider } from './src/context/AuthContext';
import {
  setOtaUpdateAvailable,
  useCekVersiNative,
} from './src/hooks/useCekVersiNative';
import { AppNavigator } from './src/navigation/AppNavigator';
import {
  SweetAlertHost,
  installGlobalSweetAlert,
} from './src/components/SweetAlert';
import { ApkUpdateModal } from './src/components/ApkUpdateModal';
import { cleanupCachedUpdateApk } from './src/services/apkUpdater';

installGlobalSweetAlert();

// Batasi skala font sistem agar tata letak kartu, tombol, dan menu tidak sesak
const textAny = Text as any;
textAny.defaultProps = { ...(textAny.defaultProps ?? {}), maxFontSizeMultiplier: 1.15 };

const textInputAny = TextInput as any;
textInputAny.defaultProps = {
  ...(textInputAny.defaultProps ?? {}),
  maxFontSizeMultiplier: 1.15,
};

export default function App() {
  useCekVersiNative();

  useEffect(() => {
    void cleanupCachedUpdateApk();
    if (__DEV__ || !Updates.isEnabled) return;
    void (async () => {
      try {
        const res = await Updates.checkForUpdateAsync();
        if (res.isAvailable) {
          setOtaUpdateAvailable(true);
          await Updates.fetchUpdateAsync();
          setOtaUpdateAvailable(false);
          await Updates.reloadAsync();
        }
      } catch {
        // Abaikan jika offline atau gagal cek update
      }
    })();
  }, []);

  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar style="light" />
        <AppNavigator />
        <SweetAlertHost />
        <ApkUpdateModal />
      </AuthProvider>
    </SafeAreaProvider>
  );
}
