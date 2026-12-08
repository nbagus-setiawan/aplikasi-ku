import React, { useEffect, useRef, useState } from 'react';
import { StyleProp, TextStyle } from 'react-native';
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
}

/**
 * Komponen teks angka dengan animasi hitung naik/turun halus (ease-out cubic).
 */
export function AnimatedNumber({
  value,
  duration = 800,
  format = formatAngka,
  style,
  numberOfLines,
  adjustsFontSizeToFit,
}: AnimatedNumberProps) {
  const target = Number.isFinite(value) ? value : 0;
  const [displayValue, setDisplayValue] = useState<number>(0);
  const currentRef = useRef<number>(0);
  const rafRef = useRef<number | null>(null);

  useEffect(() => {
    const startVal = currentRef.current;
    if (startVal === target) {
      return;
    }

    if (rafRef.current !== null) {
      cancelAnimationFrame(rafRef.current);
      rafRef.current = null;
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
      // Ease-out cubic: cepat di awal lalu melambat halus mendekati nilai akhir
      const eased = 1 - Math.pow(1 - progress, 3);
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
  }, [target, duration]);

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
