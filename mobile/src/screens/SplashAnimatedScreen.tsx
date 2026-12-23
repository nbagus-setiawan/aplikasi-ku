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
import { COLORS } from '../theme/tokens';

export function SplashAnimatedScreen() {
  const logoScale = useRef(new Animated.Value(0.84)).current;
  const logoOpacity = useRef(new Animated.Value(0)).current;
  const textTranslate = useRef(new Animated.Value(16)).current;
  const textOpacity = useRef(new Animated.Value(0)).current;
  const progressTranslateX = useRef(new Animated.Value(-140)).current;
  const haloScale = useRef(new Animated.Value(1)).current;
  const haloOpacity = useRef(new Animated.Value(0.45)).current;

  useEffect(() => {
    Animated.parallel([
      Animated.spring(logoScale, {
        toValue: 1,
        friction: 7,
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
        delay: 200,
        useNativeDriver: true,
      }),
      Animated.timing(textTranslate, {
        toValue: 0,
        duration: 600,
        delay: 200,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.timing(progressTranslateX, {
        toValue: 0,
        duration: 1450,
        easing: Easing.inOut(Easing.cubic),
        useNativeDriver: true,
      }),
    ]).start();

    const haloLoop = Animated.loop(
      Animated.sequence([
        Animated.parallel([
          Animated.timing(haloScale, {
            toValue: 1.045,
            duration: 1300,
            easing: Easing.inOut(Easing.ease),
            useNativeDriver: true,
          }),
          Animated.timing(haloOpacity, {
            toValue: 0.85,
            duration: 1300,
            easing: Easing.inOut(Easing.ease),
            useNativeDriver: true,
          }),
        ]),
        Animated.parallel([
          Animated.timing(haloScale, {
            toValue: 1,
            duration: 1300,
            easing: Easing.inOut(Easing.ease),
            useNativeDriver: true,
          }),
          Animated.timing(haloOpacity, {
            toValue: 0.45,
            duration: 1300,
            easing: Easing.inOut(Easing.ease),
            useNativeDriver: true,
          }),
        ]),
      ])
    );
    haloLoop.start();

    return () => {
      haloLoop.stop();
    };
  }, [
    haloOpacity,
    haloScale,
    logoOpacity,
    logoScale,
    progressTranslateX,
    textOpacity,
    textTranslate,
  ]);

  return (
    <LinearGradient
      colors={[COLORS.hijau900, COLORS.hijau800, COLORS.hijau700]}
      style={styles.container}
    >
      <View style={styles.ringTopRight} pointerEvents="none" />
      <View style={styles.ringBottomLeft} pointerEvents="none" />

      <View style={styles.centerBlock}>
        <Animated.View
          style={[
            styles.crestWrapper,
            {
              opacity: logoOpacity,
              transform: [{ scale: logoScale }],
            },
          ]}
        >
          <Animated.View
            style={[
              styles.haloRing,
              {
                opacity: haloOpacity,
                transform: [{ scale: haloScale }],
              },
            ]}
            pointerEvents="none"
          />
          <View style={styles.crestBadge}>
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
          <View style={styles.goldDivider} />
          <Text style={styles.subtitleText}>Layanan Digital Sekretariat</Text>
        </Animated.View>
      </View>

      <View style={styles.bottomArea}>
        <View style={styles.progressTrack}>
          <Animated.View
            style={[
              styles.progressFill,
              { transform: [{ translateX: progressTranslateX }] },
            ]}
          />
        </View>
        <Text style={styles.footerText}>Pondok Pesantren Al Falah Putra</Text>
        <Text style={styles.versionText}>
          {getFormattedAppVersion(true).toUpperCase()}
        </Text>
      </View>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    position: 'relative',
    overflow: 'hidden',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 28,
    paddingTop: 72,
    paddingBottom: 44,
  },
  ringTopRight: {
    position: 'absolute',
    top: -68,
    right: -58,
    width: 220,
    height: 220,
    borderRadius: 110,
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.14)',
  },
  ringBottomLeft: {
    position: 'absolute',
    bottom: -76,
    left: -62,
    width: 196,
    height: 196,
    borderRadius: 98,
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.14)',
  },
  centerBlock: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  crestWrapper: {
    width: 158,
    height: 158,
    justifyContent: 'center',
    alignItems: 'center',
  },
  haloRing: {
    position: 'absolute',
    width: 158,
    height: 158,
    borderRadius: 79,
    borderWidth: 1,
    borderColor: 'rgba(242, 193, 78, 0.20)',
  },
  crestBadge: {
    width: 128,
    height: 128,
    borderRadius: 64,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderWidth: 1.5,
    borderColor: 'rgba(242, 193, 78, 0.72)',
    padding: 16,
    justifyContent: 'center',
    alignItems: 'center',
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
    fontSize: 40,
    fontWeight: '800',
    color: COLORS.putih,
    letterSpacing: 4,
  },
  brandTitle: {
    fontSize: 17,
    fontWeight: '700',
    color: COLORS.putih,
    letterSpacing: 2,
    lineHeight: 24,
    textAlign: 'center',
  },
  goldDivider: {
    width: 36,
    height: 1.5,
    borderRadius: 1,
    backgroundColor: COLORS.emas400,
    opacity: 0.85,
    marginVertical: 14,
  },
  subtitleText: {
    fontSize: 13,
    fontWeight: '500',
    color: COLORS.emas100,
    letterSpacing: 0.5,
    textAlign: 'center',
  },
  bottomArea: {
    width: '100%',
    alignItems: 'center',
  },
  progressTrack: {
    width: 140,
    height: 3,
    borderRadius: 999,
    backgroundColor: 'rgba(255, 255, 255, 0.14)',
    overflow: 'hidden',
    marginBottom: 18,
  },
  progressFill: {
    width: 140,
    height: '100%',
    backgroundColor: COLORS.emas400,
    borderRadius: 999,
  },
  footerText: {
    color: 'rgba(230, 240, 232, 0.68)',
    fontSize: 12,
    fontWeight: '500',
    letterSpacing: 0.2,
  },
  versionText: {
    marginTop: 6,
    color: 'rgba(242, 193, 78, 0.68)',
    fontSize: 10.5,
    fontWeight: '700',
    letterSpacing: 1.2,
  },
});
