import React, { useEffect, useRef, useState } from 'react';
import {
  Alert as RNAlert,
  AlertButton,
  AlertOptions,
  Animated,
  Modal,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import {
  AlertTriangle,
  Check,
  HelpCircle,
  Info,
  X,
} from 'lucide-react-native';
import { Text } from './Typography';
import { COLORS, RADIUS } from '../theme/tokens';

export type SweetAlertIcon = 'success' | 'error' | 'warning' | 'question' | 'info';

export interface SweetAlertPayload {
  title: string;
  message?: string;
  icon?: SweetAlertIcon;
  buttons?: AlertButton[];
  cancelable?: boolean;
}

type Listener = (payload: SweetAlertPayload) => void;

const listeners = new Set<Listener>();

function inferIcon(title: string, buttons?: AlertButton[]): SweetAlertIcon {
  const t = title.toLowerCase();
  if (
    t.includes('berhasil') ||
    t.includes('sukses') ||
    t.includes('terkirim') ||
    t.includes('tersimpan') ||
    t.includes('selesai') ||
    t.includes('disetujui')
  ) {
    return 'success';
  }
  if (
    t.includes('gagal') ||
    t.includes('error') ||
    t.includes('ditolak') ||
    t.includes('tidak dapat') ||
    t.includes('dilarang')
  ) {
    return 'error';
  }
  if (buttons?.some((b) => b.style === 'destructive')) {
    return 'warning';
  }
  if (
    t.includes('perhatian') ||
    t.includes('periksa') ||
    t.includes('peringatan') ||
    t.includes('hapus') ||
    t.includes('keluar') ||
    t.includes('tolak')
  ) {
    return 'warning';
  }
  if (buttons && buttons.length > 1) {
    return 'question';
  }
  if (t.includes('konfirmasi') || t.includes('ajukan') || t.includes('setujui')) {
    return 'question';
  }
  return 'info';
}

function dispatch(payload: SweetAlertPayload): void {
  if (listeners.size === 0) {
    RNAlert.alert(payload.title, payload.message, payload.buttons);
    return;
  }
  listeners.forEach((fn) => fn(payload));
}

export const SweetAlert = {
  alert(
    title: string,
    message?: string,
    buttons?: AlertButton[],
    options?: AlertOptions
  ): void {
    dispatch({
      title,
      message,
      icon: inferIcon(title, buttons),
      buttons,
      cancelable: options?.cancelable,
    });
  },

  fire(payload: SweetAlertPayload): void {
    dispatch({
      ...payload,
      icon: payload.icon ?? inferIcon(payload.title, payload.buttons),
    });
  },

  success(title: string, message?: string, onOk?: () => void): void {
    dispatch({
      title,
      message,
      icon: 'success',
      buttons: [{ text: 'OK', onPress: onOk }],
    });
  },

  error(title: string, message?: string, onOk?: () => void): void {
    dispatch({
      title,
      message,
      icon: 'error',
      buttons: [{ text: 'Tutup', onPress: onOk }],
    });
  },

  warning(title: string, message?: string, buttons?: AlertButton[]): void {
    dispatch({
      title,
      message,
      icon: 'warning',
      buttons,
    });
  },

  confirm(
    title: string,
    message: string,
    onConfirm: () => void,
    confirmText = 'Ya, Lanjutkan',
    destructive = false
  ): void {
    dispatch({
      title,
      message,
      icon: destructive ? 'warning' : 'question',
      buttons: [
        { text: 'Batal', style: 'cancel' },
        {
          text: confirmText,
          style: destructive ? 'destructive' : 'default',
          onPress: onConfirm,
        },
      ],
    });
  },
};

export function installGlobalSweetAlert(): void {
  try {
    (RNAlert as any).alert = SweetAlert.alert;
  } catch {
    // Abaikan jika object Alert tidak dapat dimutasi di runtime tertentu
  }
}

const ICON_CONFIG: Record<
  SweetAlertIcon,
  { ring: string; bg: string; color: string }
> = {
  success: { ring: '#bbf7d0', bg: '#ecfdf5', color: '#16a34a' },
  error: { ring: '#fecaca', bg: '#fef2f2', color: '#dc2626' },
  warning: { ring: '#fde68a', bg: '#fffbeb', color: '#d97706' },
  question: { ring: '#a7f3d0', bg: '#ecfdf5', color: COLORS.hijau800 },
  info: { ring: '#bfdbfe', bg: '#eff6ff', color: '#2563eb' },
};

export function SweetAlertHost() {
  const [queue, setQueue] = useState<SweetAlertPayload[]>([]);
  const current = queue[0] ?? null;

  const cardScale = useRef(new Animated.Value(0.82)).current;
  const cardOpacity = useRef(new Animated.Value(0)).current;
  const iconScale = useRef(new Animated.Value(0.4)).current;

  useEffect(() => {
    const handler: Listener = (payload) => {
      setQueue((prev) => [...prev, payload]);
    };
    listeners.add(handler);
    return () => {
      listeners.delete(handler);
    };
  }, []);

  useEffect(() => {
    if (!current) return;
    cardScale.setValue(0.82);
    cardOpacity.setValue(0);
    iconScale.setValue(0.4);

    Animated.parallel([
      Animated.spring(cardScale, {
        toValue: 1,
        friction: 7,
        tension: 120,
        useNativeDriver: true,
      }),
      Animated.timing(cardOpacity, {
        toValue: 1,
        duration: 160,
        useNativeDriver: true,
      }),
      Animated.spring(iconScale, {
        toValue: 1,
        friction: 5,
        tension: 140,
        delay: 40,
        useNativeDriver: true,
      }),
    ]).start();
  }, [current, cardScale, cardOpacity, iconScale]);

  const closeCurrent = (callback?: AlertButton['onPress']) => {
    setQueue((prev) => prev.slice(1));
    if (callback) {
      setTimeout(() => callback(), 40);
    }
  };

  if (!current) return null;

  const iconType = current.icon ?? 'info';
  const cfg = ICON_CONFIG[iconType];
  const rawButtons: AlertButton[] =
    current.buttons && current.buttons.length > 0
      ? current.buttons
      : [{ text: 'OK' }];

  const renderIcon = () => {
    switch (iconType) {
      case 'success':
        return <Check size={34} color={cfg.color} strokeWidth={3} />;
      case 'error':
        return <X size={34} color={cfg.color} strokeWidth={3} />;
      case 'warning':
        return <AlertTriangle size={32} color={cfg.color} strokeWidth={2.5} />;
      case 'question':
        return <HelpCircle size={34} color={cfg.color} strokeWidth={2.5} />;
      default:
        return <Info size={32} color={cfg.color} strokeWidth={2.5} />;
    }
  };

  const isMulti = rawButtons.length > 1;

  return (
    <Modal
      visible
      transparent
      animationType="none"
      statusBarTranslucent
      onRequestClose={() => {
        if (current.cancelable !== false) {
          const cancelBtn = rawButtons.find((b) => b.style === 'cancel');
          closeCurrent(cancelBtn?.onPress);
        }
      }}
    >
      <View style={styles.backdrop}>
        <Animated.View
          style={[
            styles.card,
            {
              opacity: cardOpacity,
              transform: [{ scale: cardScale }],
            },
          ]}
        >
          <Animated.View
            style={[
              styles.iconOuter,
              {
                borderColor: cfg.ring,
                backgroundColor: cfg.bg,
                transform: [{ scale: iconScale }],
              },
            ]}
          >
            {renderIcon()}
          </Animated.View>

          <Text style={styles.title}>{current.title}</Text>

          {current.message ? (
            <Text style={styles.message}>{current.message}</Text>
          ) : null}

          <View
            style={[
              styles.btnRow,
              rawButtons.length > 2 && styles.btnCol,
            ]}
          >
            {rawButtons.map((btn, idx) => {
              const isCancel = btn.style === 'cancel';
              const isDestructive = btn.style === 'destructive';
              return (
                <TouchableOpacity
                  key={`${btn.text ?? 'btn'}-${idx}`}
                  activeOpacity={0.85}
                  style={[
                    styles.btn,
                    isMulti && rawButtons.length === 2 && styles.btnHalf,
                    isCancel
                      ? styles.btnCancel
                      : isDestructive
                        ? styles.btnDanger
                        : styles.btnConfirm,
                  ]}
                  onPress={() => closeCurrent(btn.onPress)}
                >
                  <Text
                    numberOfLines={1}
                    adjustsFontSizeToFit
                    minimumFontScale={0.8}
                    style={[
                      styles.btnText,
                      isCancel ? styles.btnCancelText : styles.btnConfirmText,
                    ]}
                  >
                    {btn.text || 'OK'}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </View>
        </Animated.View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.54)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },
  card: {
    width: '100%',
    maxWidth: 360,
    backgroundColor: COLORS.putih,
    borderRadius: 24,
    paddingHorizontal: 22,
    paddingTop: 26,
    paddingBottom: 22,
    alignItems: 'center',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.2,
    shadowRadius: 24,
    elevation: 16,
  },
  iconOuter: {
    width: 72,
    height: 72,
    borderRadius: 36,
    borderWidth: 4,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 16,
  },
  title: {
    fontSize: 18,
    fontWeight: '800',
    color: COLORS.tinta,
    textAlign: 'center',
    marginBottom: 8,
  },
  message: {
    fontSize: 13.5,
    lineHeight: 20,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginBottom: 22,
  },
  btnRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 10,
    width: '100%',
  },
  btnCol: {
    flexDirection: 'column',
  },
  btn: {
    minWidth: 112,
    minHeight: 44,
    paddingVertical: 11,
    paddingHorizontal: 14,
    borderRadius: RADIUS.full,
    alignItems: 'center',
    justifyContent: 'center',
  },
  btnHalf: {
    flex: 1,
    minWidth: 0,
  },
  btnConfirm: {
    backgroundColor: COLORS.hijau800,
  },
  btnDanger: {
    backgroundColor: COLORS.bahaya,
  },
  btnCancel: {
    backgroundColor: '#f1f5f9',
    borderWidth: 1,
    borderColor: '#cbd5e1',
  },
  btnText: {
    fontSize: 13.5,
    fontWeight: '800',
    textAlign: 'center',
  },
  btnConfirmText: {
    color: COLORS.putih,
  },
  btnCancelText: {
    color: '#334155',
  },
});
