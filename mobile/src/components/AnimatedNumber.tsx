import { NavigationContext } from '@react-navigation/native';
import React, { useContext, useEffect, useRef, useState } from 'react';
import { StyleProp, TextStyle } from 'react-native';
import { useAuth } from '../context/AuthContext';
import { Text } from './Typography';

export function formatRupiah(value: number): string {
  const rounded = Math.round(Number.isFinite(value) ? value : 0);
  const abs = Math.abs(rounded);
  const formatted = abs.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  return rounded < 0 ? `Rp -${formatted}` : `Rp ${formatted}`;
}

export function formatAngka(value: number): string {
  const rounded = Math.round(Number.isFinite(value) ? value : 0);
  return rounded.toString();
}

interface AnimatedNumberProps {
  value: number;
  duration?: number;
  format?: (val: number) => string;
  style?: StyleProp<TextStyle>;
  numberOfLines?: number;
  adjustsFontSizeToFit?: boolean;
  replayOnFocus?: boolean;
}

/**
 * Komponen teks angka dengan animasi hitung naik/turun halus (ease-out quartic).
 * Menunggu AppLock terbuka dan otomatis memutar ulang hitung naik saat layar difokuskan.
 */
export function AnimatedNumber({
  value,
  duration = 900,
  format = formatAngka,
  style,
  numberOfLines,
  adjustsFontSizeToFit,
  replayOnFocus = true,
}: AnimatedNumberProps) {
  const { isLocked } = useAuth();
  const navigation = useContext(NavigationContext);
  const target = Number.isFinite(value) ? value : 0;
  const [displayValue, setDisplayValue] = useState<number>(0);
  const [focusNonce, setFocusNonce] = useState<number>(0);

  const currentRef = useRef<number>(0);
  const rafRef = useRef<number | null>(null);
  const prevLockedRef = useRef<boolean>(isLocked);
  const prevFocusNonceRef = useRef<number>(0);

  useEffect(() => {
    if (!replayOnFocus || !navigation || typeof navigation.addListener !== 'function') {
      return;
    }
    const unsub = navigation.addListener('focus', () => {
      setFocusNonce((n) => n + 1);
    });
    return unsub;
  }, [navigation, replayOnFocus]);

  useEffect(() => {
    if (rafRef.current !== null) {
      cancelAnimationFrame(rafRef.current);
      rafRef.current = null;
    }

    if (isLocked) {
      prevLockedRef.current = true;
      currentRef.current = 0;
      setDisplayValue(0);
      return;
    }

    const justUnlocked = prevLockedRef.current && !isLocked;
    prevLockedRef.current = false;

    const focusChanged = prevFocusNonceRef.current !== focusNonce;
    prevFocusNonceRef.current = focusNonce;

    const shouldResetToZero = justUnlocked || focusChanged;
    const startVal = shouldResetToZero ? 0 : currentRef.current;

    if (shouldResetToZero) {
      currentRef.current = 0;
      setDisplayValue(0);
    }

    if (startVal === target) {
      return;
    }

    if (duration <= 0) {
      currentRef.current = target;
      setDisplayValue(target);
      return;
    }

    const startTime = Date.now();
    const diff = target - startVal;

    const tick = () => {
      const elapsed = Date.now() - startTime;
      const progress = Math.min(1, elapsed / duration);
      // Ease-out quart: bergerak cepat di awal lalu melambat halus mendekati nilai akhir
      const eased = 1 - Math.pow(1 - progress, 4);
      const nextVal = progress >= 1 ? target : startVal + diff * eased;

      currentRef.current = nextVal;
      setDisplayValue(nextVal);

      if (progress < 1) {
        rafRef.current = requestAnimationFrame(tick);
      } else {
        rafRef.current = null;
      }
    };

    rafRef.current = requestAnimationFrame(tick);

    return () => {
      if (rafRef.current !== null) {
        cancelAnimationFrame(rafRef.current);
        rafRef.current = null;
      }
    };
  }, [target, duration, isLocked, focusNonce]);

  return (
    <Text
      style={[{ fontVariant: ['tabular-nums'] }, style]}
      numberOfLines={numberOfLines}
      adjustsFontSizeToFit={adjustsFontSizeToFit}
    >
      {format(displayValue)}
    </Text>
  );
}

/**
 * Hook progres animasi 0 -> 1 untuk grafik batang SVG.
 * Menunggu AppLock terbuka dan memutar ulang saat layar difokuskan atau kunci data berubah.
 */
export function useChartRevealProgress(
  triggerKey: string | number,
  duration = 900
): number {
  const { isLocked } = useAuth();
  const navigation = useContext(NavigationContext);
  const [progress, setProgress] = useState<number>(0);
  const [focusNonce, setFocusNonce] = useState<number>(0);
  const rafRef = useRef<number | null>(null);

  useEffect(() => {
    if (!navigation || typeof navigation.addListener !== 'function') {
      return;
    }
    const unsub = navigation.addListener('focus', () => {
      setFocusNonce((n) => n + 1);
    });
    return unsub;
  }, [navigation]);

  useEffect(() => {
    if (rafRef.current !== null) {
      cancelAnimationFrame(rafRef.current);
      rafRef.current = null;
    }

    if (isLocked) {
      setProgress(0);
      return;
    }

    setProgress(0);

    if (duration <= 0) {
      setProgress(1);
      return;
    }

    const startTime = Date.now();
    const tick = () => {
      const elapsed = Date.now() - startTime;
      const raw = Math.min(1, elapsed / duration);
      const eased = 1 - Math.pow(1 - raw, 4);
      setProgress(raw >= 1 ? 1 : eased);

      if (raw < 1) {
        rafRef.current = requestAnimationFrame(tick);
      } else {
        rafRef.current = null;
      }
    };

    rafRef.current = requestAnimationFrame(tick);

    return () => {
      if (rafRef.current !== null) {
        cancelAnimationFrame(rafRef.current);
        rafRef.current = null;
      }
    };
  }, [triggerKey, duration, isLocked, focusNonce]);

  return progress;
}
