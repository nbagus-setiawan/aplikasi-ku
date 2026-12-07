import React, { useEffect, useRef } from 'react';
import {
  Animated,
  Easing,
  Image,
  StyleSheet,
  View,
} from 'react-native';
import { Text } from '../components/Typography';
import { LinearGradient } from 'expo-linear-gradient';
import { getFormattedAppVersion } from '../hooks/useCekVersiNative';
import { COLORS, RADIUS } from '../theme/tokens';

export function SplashAnimatedScreen() {
  const logoScale = useRef(new Animated.Value(0.76)).current;
  const logoOpacity = useRef(new Animated.Value(0)).current;
  const textTranslate = useRef(new Animated.Value(18)).current;
  const textOpacity = useRef(new Animated.Value(0)).current;
  const progressWidth = useRef(new Animated.Value(0)).current;
  const ringPulse = useRef(new Animated.Value(1)).current;

  useEffect(() => {
    Animated.parallel([
      Animated.spring(logoScale, {
        toValue: 1,
        friction: 6,
        tension: 48,
        useNativeDriver: true,
      }),
      Animated.timing(logoOpacity, {
        toValue: 1,
        duration: 550,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.timing(textOpacity, {
        toValue: 1,
        duration: 600,
        delay: 220,
        useNativeDriver: true,
      }),
      Animated.timing(textTranslate, {
        toValue: 0,
        duration: 600,
        delay: 220,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.timing(progressWidth, {
        toValue: 1,
        duration: 1450,
        easing: Easing.inOut(Easing.ease),
        useNativeDriver: false,
      }),
    ]).start();

    const pulseLoop = Animated.loop(
      Animated.sequence([
        Animated.timing(ringPulse, {
          toValue: 1.07,
          duration: 950,
          easing: Easing.inOut(Easing.ease),
          useNativeDriver: true,
        }),
        Animated.timing(ringPulse, {
          toValue: 1,
          duration: 950,
          easing: Easing.inOut(Easing.ease),
          useNativeDriver: true,
        }),
      ])
    );
    pulseLoop.start();

    return () => {
      pulseLoop.stop();
    };
  }, [logoOpacity, logoScale, progressWidth, ringPulse, textOpacity, textTranslate]);

  const barWidthInterpolate = progressWidth.interpolate({
    inputRange: [0, 1],
    outputRange: ['12%', '100%'],
  });

  return (
    <LinearGradient
      colors={[COLORS.hijau800, COLORS.hijau900]}
      style={styles.container}
    >
      <View style={styles.centerBlock}>
        <Animated.View
          style={[
            styles.glowRing,
            {
              opacity: logoOpacity,
              transform: [{ scale: Animated.multiply(logoScale, ringPulse) }],
            },
          ]}
        >
          <View style={styles.logoCard}>
            <Image
              source={require('../../assets/logo-pesantren.png')}
              style={styles.logoImage}
              resizeMode="contain"
            />
          </View>
        </Animated.View>

        <Animated.View
          style={[
            styles.titleBlock,
            {
              opacity: textOpacity,
              transform: [{ translateY: textTranslate }],
            },
          ]}
        >
          <Text style={styles.brandCode}>SAP</Text>
          <Text style={styles.brandTitle}>SEKRETARIAT</Text>
          <Text style={styles.brandTitle}>AL-FALAH PUTRA</Text>
          <View style={styles.subtitlePill}>
            <Text style={styles.subtitlePillText}>
              Layanan Digital Sekretariat
            </Text>
          </View>
        </Animated.View>
      </View>

      <View style={styles.bottomArea}>
        <View style={styles.progressTrack}>
          <Animated.View
            style={[styles.progressFill, { width: barWidthInterpolate }]}
          />
        </View>
        <Text style={styles.footerText}>Pondok Pesantren Al Falah Putra</Text>
        <Text
          style={{
            marginTop: 6,
            color: 'rgba(242, 193, 78, 0.82)',
            fontSize: 10.5,
            fontWeight: '700',
            letterSpacing: 1.2,
          }}
        >
          {getFormattedAppVersion(true).toUpperCase()}
        </Text>
      </View>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 28,
    paddingTop: 72,
    paddingBottom: 44,
  },
  centerBlock: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  glowRing: {
    width: 176,
    height: 176,
    borderRadius: 88,
    backgroundColor: 'rgba(255, 255, 255, 0.14)',
    borderWidth: 2,
    borderColor: COLORS.emas400,
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: COLORS.emas400,
    shadowOffset: { width: 0, height: 0 },
    shadowOpacity: 0.35,
    shadowRadius: 18,
    elevation: 8,
  },
  logoCard: {
    width: 146,
    height: 146,
    borderRadius: 73,
    backgroundColor: 'rgba(255, 255, 255, 0.12)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 14,
  },
  logoImage: {
    width: '100%',
    height: '100%',
  },
  titleBlock: {
    marginTop: 28,
    alignItems: 'center',
  },
  brandCode: {
    fontSize: 44,
    fontWeight: '800',
    color: COLORS.putih,
    letterSpacing: 2,
  },
  brandTitle: {
    fontSize: 19.5,
    fontWeight: '800',
    color: COLORS.putih,
    letterSpacing: 1,
    lineHeight: 28,
    textAlign: 'center',
  },
  subtitlePill: {
    marginTop: 14,
    backgroundColor: 'rgba(242, 193, 78, 0.2)',
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.55)',
    paddingHorizontal: 16,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
  },
  subtitlePillText: {
    color: COLORS.emas100,
    fontSize: 12,
    fontWeight: '700',
  },
  bottomArea: {
    width: '100%',
    alignItems: 'center',
  },
  progressTrack: {
    width: 160,
    height: 8,
    borderRadius: RADIUS.full,
    backgroundColor: 'rgba(242, 193, 78, 0.25)',
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.6)',
    overflow: 'hidden',
    marginBottom: 18,
  },
  progressFill: {
    height: '100%',
    backgroundColor: COLORS.emas400,
    borderRadius: RADIUS.full,
  },
  footerText: {
    color: 'rgba(230, 240, 232, 0.78)',
    fontSize: 12,
    fontWeight: '600',
  },
});
