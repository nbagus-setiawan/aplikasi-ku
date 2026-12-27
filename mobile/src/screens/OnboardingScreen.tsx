import { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Animated,
  Easing,
  FlatList,
  Image,
  ImageSourcePropType,
  NativeScrollEvent,
  NativeSyntheticEvent,
  StyleSheet,
  TouchableOpacity,
  View,
  useWindowDimensions,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { StatusBar } from 'expo-status-bar';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, {
  Circle,
  Defs,
  G,
  Path,
  Polygon,
  RadialGradient,
  Rect,
  Stop,
} from 'react-native-svg';
import {
  ArrowRight,
  Calendar,
  Camera,
  ChevronLeft,
  Database,
  Lock,
  Mail,
  ShieldCheck,
} from 'lucide-react-native';
import { Text } from '../components/Typography';
import { useAuth } from '../context/AuthContext';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';

type ChipIconName =
  | 'database'
  | 'mail'
  | 'lock'
  | 'camera'
  | 'calendar'
  | 'shield';

interface FloatingChipConfig {
  label: string;
  icon: ChipIconName;
  position: 'topLeft' | 'topRight' | 'bottomLeft' | 'bottomRight';
  direction: 'up' | 'down';
}

interface SlideMeta {
  id: string;
  badge: string;
  isGoldAccent: boolean;
  title: string;
  description: string;
  image: ImageSourcePropType;
  chips: [FloatingChipConfig, FloatingChipConfig];
}

const SLIDES: SlideMeta[] = [
  {
    id: '1',
    badge: '01 \u2022 BASIS DATA & PERSURATAN',
    isGoldAccent: false,
    title: 'Pusat Data Santri, Pengurus, Surat & Arsip Terpadu',
    description:
      'Himpun seluruh data induk santri, penempatan asrama, struktur kepengurusan, serta arsip persuratan pondok secara terpusat agar pencarian informasi dan pembaruan administrasi dapat dilakukan dengan cepat dan akurat.',
    image: require('../../assets/onboarding-1.png'),
    chips: [
      {
        label: 'Data Terpadu',
        icon: 'database',
        position: 'topLeft',
        direction: 'up',
      },
      {
        label: 'Arsip Surat',
        icon: 'mail',
        position: 'bottomRight',
        direction: 'down',
      },
    ],
  },
  {
    id: '2',
    badge: '02 \u2022 MANAJEMEN KEUANGAN',
    isGoldAccent: false,
    title: 'Tata Kelola Keuangan Pondok Putra yang Transparan',
    description:
      'Kelola pembukuan kas pondok dan kas UKS secara tertib serta akuntabel oleh bendahara, lengkap dengan dokumentasi kwitansi digital, penguncian periode buku, hingga penyusunan laporan keuangan yang rapi.',
    image: require('../../assets/onboarding-2.png'),
    chips: [
      {
        label: 'Kunci Periode',
        icon: 'lock',
        position: 'topRight',
        direction: 'up',
      },
      {
        label: 'Kwitansi Digital',
        icon: 'camera',
        position: 'bottomLeft',
        direction: 'down',
      },
    ],
  },
  {
    id: '3',
    badge: '03 \u2022 EFISIENSI SEKRETARIAT',
    isGoldAccent: true,
    title: 'Kemudahan Menjalankan Seluruh Tugas Sekretariat',
    description:
      'Optimalkan seluruh aktivitas administrasi harian sekretariat Pondok Pesantren Al Falah Putra, mulai dari pengelolaan agenda kegiatan, pemantauan absensi, hingga penyampaian laporan dalam satu aplikasi yang aman.',
    image: require('../../assets/onboarding-3.png'),
    chips: [
      {
        label: 'Agenda H-1',
        icon: 'calendar',
        position: 'topLeft',
        direction: 'up',
      },
      {
        label: 'PIN & Biometrik',
        icon: 'shield',
        position: 'bottomRight',
        direction: 'down',
      },
    ],
  },
];

function IslamicCornerLattice({ flip = false }: { flip?: boolean }) {
  return (
    <Svg
      width={152}
      height={152}
      viewBox="0 0 152 152"
      style={[
        styles.cornerLattice,
        flip ? styles.cornerLatticeRight : styles.cornerLatticeLeft,
      ]}
      pointerEvents="none"
    >
      <G
        transform={flip ? 'translate(152, 0) scale(-1, 1)' : undefined}
        stroke={COLORS.emas400}
        strokeWidth={1.1}
        fill="none"
        opacity={0.16}
      >
        <Circle cx={18} cy={18} r={40} />
        <Circle cx={18} cy={18} r={62} strokeDasharray="4 4" />
        <Circle cx={18} cy={18} r={86} />
        <Circle cx={18} cy={18} r={112} strokeDasharray="5 5" />
        <Polygon points="38,8 46,30 68,38 46,46 38,68 30,46 8,38 30,30" />
        <Rect
          x={20}
          y={20}
          width={36}
          height={36}
          transform="rotate(45 38 38)"
        />
        <Path d="M0 72 L72 0 M0 108 L108 0 M0 140 L140 0" />
      </G>
    </Svg>
  );
}

function renderChipIcon(icon: ChipIconName, color: string) {
  const size = 13;
  const strokeWidth = 2.2;
  switch (icon) {
    case 'database':
      return <Database size={size} color={color} strokeWidth={strokeWidth} />;
    case 'mail':
      return <Mail size={size} color={color} strokeWidth={strokeWidth} />;
    case 'lock':
      return <Lock size={size} color={color} strokeWidth={strokeWidth} />;
    case 'camera':
      return <Camera size={size} color={color} strokeWidth={strokeWidth} />;
    case 'calendar':
      return <Calendar size={size} color={color} strokeWidth={strokeWidth} />;
    case 'shield':
      return (
        <ShieldCheck size={size} color={color} strokeWidth={strokeWidth} />
      );
  }
}

interface OrbitalStageProps {
  slide: SlideMeta;
  stageSize: number;
  pulseScale: Animated.AnimatedInterpolation<number>;
  orbitSpin: Animated.AnimatedInterpolation<string>;
  floatUp: Animated.AnimatedInterpolation<number>;
  floatDown: Animated.AnimatedInterpolation<number>;
}

function OrbitalStage({
  slide,
  stageSize,
  pulseScale,
  orbitSpin,
  floatUp,
  floatDown,
}: OrbitalStageProps) {
  const gradientId = `ambientHalo-${slide.id}`;
  const isGold = slide.isGoldAccent;
  const isWarmFinance = slide.id === '2';

  return (
    <View
      style={[
        styles.stageContainer,
        { width: stageSize, height: stageSize },
      ]}
    >
      {/* Ambient Radial Halo */}
      <Animated.View
        pointerEvents="none"
        style={[
          styles.centeredOverlay,
          { transform: [{ scale: pulseScale }] },
        ]}
      >
        <Svg width={stageSize} height={stageSize} viewBox="0 0 300 300">
          <Defs>
            <RadialGradient id={gradientId} cx="50%" cy="50%" r="50%">
              <Stop
                offset="0%"
                stopColor={isWarmFinance ? COLORS.emas100 : COLORS.hijau100}
                stopOpacity={isWarmFinance ? 0.92 : 0.85}
              />
              <Stop
                offset="52%"
                stopColor={COLORS.emas100}
                stopOpacity={isWarmFinance ? 0.55 : 0.45}
              />
              <Stop offset="82%" stopColor={COLORS.hijau100} stopOpacity={0.25} />
              <Stop offset="100%" stopColor={COLORS.putih} stopOpacity={0} />
            </RadialGradient>
          </Defs>
          <Circle cx={150} cy={150} r={144} fill={`url(#${gradientId})`} />
        </Svg>
      </Animated.View>

      {/* Concentric Orbital Rings with 3 orbiting node dots */}
      <Animated.View
        pointerEvents="none"
        style={[
          styles.centeredOverlay,
          { transform: [{ rotate: orbitSpin }] },
        ]}
      >
        <Svg width={stageSize} height={stageSize} viewBox="0 0 300 300">
          <Circle
            cx={150}
            cy={150}
            r={138}
            stroke={COLORS.garis}
            strokeWidth={1.3}
            fill="none"
          />
          <Circle
            cx={150}
            cy={150}
            r={118}
            stroke={COLORS.emas400}
            strokeWidth={1.6}
            strokeDasharray="6 6"
            opacity={0.65}
            fill="none"
          />
          <Circle cx={74} cy={60} r={3.8} fill={COLORS.emas400} />
          <Circle cx={286} cy={174} r={4} fill={COLORS.emas400} />
          <Circle cx={65} cy={259} r={3.8} fill={COLORS.hijau300} />
        </Svg>
      </Animated.View>

      {/* Ilustrasi utama tanpa card atau bingkai */}
      <Image
        source={slide.image}
        style={{
          width: stageSize * 0.94,
          height: stageSize * 0.72,
        }}
        resizeMode="contain"
      />

      {/* 2 Floating Micro-Chips */}
      {slide.chips.map((chip) => {
        const translateY = chip.direction === 'up' ? floatUp : floatDown;
        const chipPositionStyle =
          chip.position === 'topLeft'
            ? styles.chipTopLeft
            : chip.position === 'topRight'
            ? styles.chipTopRight
            : chip.position === 'bottomLeft'
            ? styles.chipBottomLeft
            : styles.chipBottomRight;
        const chipColor = isGold ? COLORS.emas800 : COLORS.hijau800;

        return (
          <Animated.View
            key={chip.label}
            pointerEvents="none"
            style={[
              styles.microChip,
              isGold ? styles.microChipGold : styles.microChipEmerald,
              chipPositionStyle,
              { transform: [{ translateY }] },
            ]}
          >
            {renderChipIcon(chip.icon, chipColor)}
            <Text
              style={[
                styles.microChipText,
                isGold ? styles.microChipTextGold : styles.microChipTextEmerald,
              ]}
            >
              {chip.label}
            </Text>
          </Animated.View>
        );
      })}
    </View>
  );
}

export function OnboardingScreen() {
  const { completeOnboarding } = useAuth();
  const insets = useSafeAreaInsets();
  const { width: windowWidth, height: windowHeight } = useWindowDimensions();

  const listRef = useRef<FlatList<SlideMeta>>(null);
  const activeIndexRef = useRef(0);
  const [activeIndex, setActiveIndex] = useState(0);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [stageZoneHeight, setStageZoneHeight] = useState<number | null>(null);

  // scrollX memakai JS driver (useNativeDriver: false) untuk interpolasi lebar dots & warna
  const scrollX = useRef(new Animated.Value(0)).current;
  // pulseAnim, floatAnim, dan orbitRotateAnim memakai native driver
  const pulseAnim = useRef(new Animated.Value(0)).current;
  const floatAnim = useRef(new Animated.Value(0)).current;
  const orbitRotateAnim = useRef(new Animated.Value(0)).current;

  const isCompactHeight = windowHeight < 700;
  const fallbackStageSize = isCompactHeight
    ? Math.min(windowWidth - 44, 242)
    : Math.min(windowWidth - 28, 316);
  const stageSize = stageZoneHeight
    ? Math.min(windowWidth - 28, Math.max(188, stageZoneHeight - 10), 316)
    : fallbackStageSize;

  useEffect(() => {
    const pulseLoop = Animated.loop(
      Animated.sequence([
        Animated.timing(pulseAnim, {
          toValue: 1,
          duration: 2400,
          easing: Easing.inOut(Easing.sin),
          useNativeDriver: true,
        }),
        Animated.timing(pulseAnim, {
          toValue: 0,
          duration: 2400,
          easing: Easing.inOut(Easing.sin),
          useNativeDriver: true,
        }),
      ])
    );

    const floatLoop = Animated.loop(
      Animated.sequence([
        Animated.timing(floatAnim, {
          toValue: 1,
          duration: 2100,
          easing: Easing.inOut(Easing.sin),
          useNativeDriver: true,
        }),
        Animated.timing(floatAnim, {
          toValue: 0,
          duration: 2100,
          easing: Easing.inOut(Easing.sin),
          useNativeDriver: true,
        }),
      ])
    );

    const orbitLoop = Animated.loop(
      Animated.timing(orbitRotateAnim, {
        toValue: 1,
        duration: 28000,
        easing: Easing.linear,
        useNativeDriver: true,
      })
    );

    pulseLoop.start();
    floatLoop.start();
    orbitLoop.start();

    return () => {
      pulseLoop.stop();
      floatLoop.stop();
      orbitLoop.stop();
    };
  }, [pulseAnim, floatAnim, orbitRotateAnim]);

  const pulseScale = pulseAnim.interpolate({
    inputRange: [0, 1],
    outputRange: [0.96, 1.04],
  });

  const floatUp = floatAnim.interpolate({
    inputRange: [0, 1],
    outputRange: [-4, 4],
  });

  const floatDown = floatAnim.interpolate({
    inputRange: [0, 1],
    outputRange: [4, -4],
  });

  const orbitSpin = orbitRotateAnim.interpolate({
    inputRange: [0, 1],
    outputRange: ['0deg', '360deg'],
  });

  const handleFinish = useCallback(async () => {
    if (isSubmitting) return;
    setErrorMessage(null);
    setIsSubmitting(true);
    try {
      await completeOnboarding();
    } catch {
      setErrorMessage('Gagal menyimpan status pengenalan. Silakan coba lagi.');
      setIsSubmitting(false);
    }
  }, [completeOnboarding, isSubmitting]);

  const goToIndex = useCallback((index: number) => {
    const clamped = Math.max(0, Math.min(SLIDES.length - 1, index));
    listRef.current?.scrollToIndex({ index: clamped, animated: true });
    activeIndexRef.current = clamped;
    setActiveIndex(clamped);
  }, []);

  const handleNext = useCallback(() => {
    if (isSubmitting) return;
    if (activeIndex < SLIDES.length - 1) {
      goToIndex(activeIndex + 1);
    } else {
      void handleFinish();
    }
  }, [activeIndex, goToIndex, handleFinish, isSubmitting]);

  const handleMomentumEnd = useCallback(
    (e: NativeSyntheticEvent<NativeScrollEvent>) => {
      const idx = Math.round(e.nativeEvent.contentOffset.x / windowWidth);
      const clamped = Math.max(0, Math.min(SLIDES.length - 1, idx));
      if (clamped !== activeIndexRef.current) {
        activeIndexRef.current = clamped;
        setActiveIndex(clamped);
      }
    },
    [windowWidth]
  );

  const onScroll = Animated.event(
    [{ nativeEvent: { contentOffset: { x: scrollX } } }],
    {
      useNativeDriver: false,
      listener: (event: NativeSyntheticEvent<NativeScrollEvent>) => {
        const x = event.nativeEvent.contentOffset.x;
        const idx = Math.round(x / windowWidth);
        const clamped = Math.max(0, Math.min(SLIDES.length - 1, idx));
        if (clamped !== activeIndexRef.current) {
          activeIndexRef.current = clamped;
          setActiveIndex(clamped);
        }
      },
    }
  );

  const currentSlide = SLIDES[activeIndex] ?? SLIDES[0];
  const isLast = activeIndex === SLIDES.length - 1;

  const renderSlide = ({ item }: { item: SlideMeta }) => {
    return (
      <View style={[styles.slidePage, { width: windowWidth }]}>
        <OrbitalStage
          slide={item}
          stageSize={stageSize}
          pulseScale={pulseScale}
          orbitSpin={orbitSpin}
          floatUp={floatUp}
          floatDown={floatDown}
        />
      </View>
    );
  };

  return (
    <View style={styles.root}>
      <StatusBar style="light" />

      {/* Zona A: Curved Emerald Hero Band */}
      <LinearGradient
        colors={[COLORS.hijau900, COLORS.hijau800, COLORS.hijau700]}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.heroBand}
      >
        <IslamicCornerLattice />
        <IslamicCornerLattice flip />

        <View
          style={[
            styles.topBar,
            { paddingTop: Math.max(insets.top, 16) + 8 },
          ]}
        >
          <View style={styles.brandRow}>
            <View style={styles.logoShadowWrap}>
              <Image
                source={require('../../assets/logo-pesantren.png')}
                style={styles.brandLogo}
                resizeMode="contain"
              />
            </View>
            <View>
              <Text style={styles.topBrand}>SAP Digital</Text>
              <Text style={styles.topSubtitle}>Sekretariat Al Falah Putra</Text>
            </View>
          </View>

          {!isLast ? (
            <TouchableOpacity
              style={[styles.skipPill, isSubmitting && styles.btnDisabled]}
              onPress={() => void handleFinish()}
              disabled={isSubmitting}
              hitSlop={10}
              activeOpacity={0.8}
              accessibilityRole="button"
              accessibilityLabel="Lewati pengenalan aplikasi"
            >
              {isSubmitting ? (
                <ActivityIndicator size="small" color={COLORS.putih} />
              ) : (
                <Text style={styles.skipText}>Lewati</Text>
              )}
            </TouchableOpacity>
          ) : (
            <View style={styles.skipPlaceholder} />
          )}
        </View>

        {/* Batas Bawah Header Arch Melengkung + Garis Emas + Pill Emas */}
        <View style={styles.archWrap} pointerEvents="none">
          <Svg
            width={windowWidth}
            height={28}
            viewBox="0 0 360 28"
            preserveAspectRatio="none"
          >
            <Path
              d="M 0 28 L 0 24 Q 180 -6 360 24 L 360 28 Z"
              fill={COLORS.putih}
            />
            <Path
              d="M 0 24 Q 180 -6 360 24"
              fill="none"
              stroke={COLORS.emas400}
              strokeWidth={2.5}
            />
          </Svg>
          <View style={styles.archGoldPill} />
        </View>
      </LinearGradient>

      {/* Zona B: Seamless Orbital White Stage */}
      <View
        style={styles.stageZone}
        onLayout={(e) => {
          const h = Math.round(e.nativeEvent.layout.height);
          if (h > 0 && h !== stageZoneHeight) {
            setStageZoneHeight(h);
          }
        }}
      >
        <Animated.FlatList
          ref={listRef}
          data={SLIDES}
          keyExtractor={(item) => item.id}
          renderItem={renderSlide}
          horizontal
          pagingEnabled
          bounces={false}
          showsHorizontalScrollIndicator={false}
          scrollEventThrottle={16}
          onScroll={onScroll}
          onMomentumScrollEnd={handleMomentumEnd}
          getItemLayout={(_, index) => ({
            length: windowWidth,
            offset: windowWidth * index,
            index,
          })}
        />
      </View>

      {/* Zona C: Editorial Copy & Action Zone */}
      <LinearGradient
        colors={[COLORS.putih, COLORS.hijau50]}
        style={[
          styles.copyActionZone,
          isCompactHeight && styles.copyActionZoneCompact,
          { paddingBottom: Math.max(insets.bottom, 16) },
        ]}
      >
        <View
          style={[
            styles.categoryPill,
            currentSlide.isGoldAccent
              ? styles.categoryPillGold
              : styles.categoryPillEmerald,
            isCompactHeight && styles.categoryPillCompact,
          ]}
        >
          <Text
            style={[
              styles.categoryPillText,
              currentSlide.isGoldAccent
                ? styles.categoryPillTextGold
                : styles.categoryPillTextEmerald,
            ]}
          >
            {currentSlide.badge}
          </Text>
        </View>

        <Text
          style={[
            styles.editorialTitle,
            isCompactHeight && styles.editorialTitleCompact,
          ]}
        >
          {currentSlide.title}
        </Text>
        <Text
          style={[
            styles.editorialDesc,
            isCompactHeight && styles.editorialDescCompact,
          ]}
        >
          {currentSlide.description}
        </Text>

        {/* Indikator Progres Animatif (3 dots) */}
        <View
          style={[styles.dotsRow, isCompactHeight && styles.dotsRowCompact]}
        >
          {SLIDES.map((slide, idx) => {
            const inputRange = [
              (idx - 1) * windowWidth,
              idx * windowWidth,
              (idx + 1) * windowWidth,
            ];

            const dotWidth = scrollX.interpolate({
              inputRange,
              outputRange: [8, 28, 8],
              extrapolate: 'clamp',
            });

            const dotColor = scrollX.interpolate({
              inputRange,
              outputRange: [
                COLORS.garis,
                slide.isGoldAccent ? COLORS.emas400 : COLORS.hijau800,
                COLORS.garis,
              ],
              extrapolate: 'clamp',
            });

            return (
              <TouchableOpacity
                key={slide.id}
                onPress={() => goToIndex(idx)}
                disabled={isSubmitting}
                hitSlop={8}
                activeOpacity={0.8}
                accessibilityRole="button"
                accessibilityLabel={`Halaman ${idx + 1}`}
              >
                <Animated.View
                  style={[
                    styles.dot,
                    {
                      width: dotWidth,
                      backgroundColor: dotColor,
                    },
                  ]}
                />
              </TouchableOpacity>
            );
          })}
        </View>

        {errorMessage ? (
          <View style={styles.errorBanner}>
            <Text style={styles.errorBannerText}>{errorMessage}</Text>
          </View>
        ) : null}

        {/* Baris Tombol Bawah */}
        <View style={styles.actionsRow}>
          {activeIndex > 0 ? (
            <TouchableOpacity
              style={[
                styles.backBtn,
                isCompactHeight && styles.btnCompact,
                isSubmitting && styles.btnDisabled,
              ]}
              onPress={() => goToIndex(activeIndex - 1)}
              disabled={isSubmitting}
              activeOpacity={0.8}
              accessibilityRole="button"
            >
              <ChevronLeft
                size={18}
                color={COLORS.tintaLembut}
                strokeWidth={2.2}
              />
              <Text style={styles.backBtnText}>Kembali</Text>
            </TouchableOpacity>
          ) : null}

          <TouchableOpacity
            style={[
              styles.primaryBtn,
              isCompactHeight && styles.btnCompact,
              isLast && styles.startBtnGold,
              activeIndex > 0 && styles.primaryBtnFlex,
              isSubmitting && styles.btnDisabled,
            ]}
            onPress={handleNext}
            disabled={isSubmitting}
            activeOpacity={0.85}
            accessibilityRole="button"
          >
            {isSubmitting && isLast ? (
              <>
                <ActivityIndicator size="small" color={COLORS.tinta} />
                <Text
                  style={[styles.primaryBtnText, styles.startBtnGoldText]}
                >
                  Memulai...
                </Text>
              </>
            ) : (
              <>
                <Text
                  style={[
                    styles.primaryBtnText,
                    isLast && styles.startBtnGoldText,
                  ]}
                >
                  {isLast ? 'Mulai Sekarang' : 'Lanjut'}
                </Text>
                <ArrowRight
                  size={18}
                  color={isLast ? COLORS.tinta : COLORS.putih}
                  strokeWidth={2.3}
                />
              </>
            )}
          </TouchableOpacity>
        </View>
      </LinearGradient>
    </View>
  );
}

const styles = StyleSheet.create({
  root: {
    flex: 1,
    backgroundColor: COLORS.putih,
  },
  heroBand: {
    overflow: 'hidden',
    position: 'relative',
  },
  cornerLattice: {
    position: 'absolute',
    top: 0,
  },
  cornerLatticeLeft: {
    left: 0,
  },
  cornerLatticeRight: {
    right: 0,
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: SPACING.xl,
    paddingBottom: 14,
    zIndex: 2,
  },
  brandRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  logoShadowWrap: {
    shadowColor: '#000000',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.25,
    shadowRadius: 6,
  },
  brandLogo: {
    width: 38,
    height: 38,
  },
  topBrand: {
    fontSize: 17,
    fontWeight: '800',
    color: COLORS.putih,
    letterSpacing: 0.2,
    lineHeight: 20,
  },
  topSubtitle: {
    fontSize: 10,
    fontWeight: '600',
    color: 'rgba(253, 241, 204, 0.85)',
    letterSpacing: 0.2,
    marginTop: 1,
  },
  skipPill: {
    minWidth: 72,
    height: 32,
    paddingHorizontal: 14,
    borderRadius: RADIUS.full,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.28)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  skipPlaceholder: {
    height: 32,
  },
  skipText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.putih,
  },
  archWrap: {
    width: '100%',
    height: 28,
    position: 'relative',
    alignItems: 'center',
  },
  archGoldPill: {
    position: 'absolute',
    top: 6,
    width: 42,
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.emas400,
  },
  stageZone: {
    flex: 1,
    backgroundColor: COLORS.putih,
    justifyContent: 'center',
  },
  slidePage: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  stageContainer: {
    justifyContent: 'center',
    alignItems: 'center',
    position: 'relative',
  },
  centeredOverlay: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
    justifyContent: 'center',
    alignItems: 'center',
  },
  microChip: {
    position: 'absolute',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.full,
    borderWidth: 1,
    paddingHorizontal: 11,
    paddingVertical: 6,
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.08,
    shadowRadius: 8,
    elevation: 3,
  },
  microChipEmerald: {
    borderColor: COLORS.garis,
  },
  microChipGold: {
    borderColor: COLORS.emas400,
  },
  chipTopLeft: {
    top: 10,
    left: 2,
  },
  chipTopRight: {
    top: 10,
    right: 2,
  },
  chipBottomLeft: {
    bottom: 10,
    left: 2,
  },
  chipBottomRight: {
    bottom: 10,
    right: 2,
  },
  microChipText: {
    fontSize: 11.5,
    fontWeight: '700',
  },
  microChipTextEmerald: {
    color: COLORS.hijau800,
  },
  microChipTextGold: {
    color: COLORS.emas800,
  },
  copyActionZone: {
    paddingHorizontal: SPACING.xl,
    paddingTop: 8,
    alignItems: 'center',
  },
  copyActionZoneCompact: {
    paddingTop: 4,
  },
  categoryPill: {
    paddingHorizontal: 12,
    paddingVertical: 5,
    borderRadius: RADIUS.full,
    borderWidth: 1,
    marginBottom: 12,
  },
  categoryPillCompact: {
    paddingVertical: 4,
    marginBottom: 8,
  },
  categoryPillEmerald: {
    backgroundColor: COLORS.hijau100,
    borderColor: COLORS.inputBorder,
  },
  categoryPillGold: {
    backgroundColor: COLORS.emas100,
    borderColor: COLORS.emas400,
  },
  categoryPillText: {
    fontSize: 10.5,
    fontWeight: '800',
    letterSpacing: 0.6,
  },
  categoryPillTextEmerald: {
    color: COLORS.hijau800,
  },
  categoryPillTextGold: {
    color: COLORS.emas800,
  },
  editorialTitle: {
    fontSize: 21,
    fontWeight: '800',
    color: COLORS.tinta,
    textAlign: 'center',
    lineHeight: 27,
    marginBottom: 8,
  },
  editorialTitleCompact: {
    fontSize: 18,
    lineHeight: 24,
    marginBottom: 6,
  },
  editorialDesc: {
    fontSize: 13.5,
    lineHeight: 20,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginBottom: 16,
  },
  editorialDescCompact: {
    fontSize: 12.5,
    lineHeight: 18,
    marginBottom: 12,
  },
  dotsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginBottom: 18,
  },
  dotsRowCompact: {
    marginBottom: 12,
  },
  dot: {
    height: 8,
    borderRadius: RADIUS.full,
  },
  errorBanner: {
    width: '100%',
    backgroundColor: COLORS.bahaya100,
    borderRadius: RADIUS.sm,
    paddingHorizontal: 12,
    paddingVertical: 8,
    marginBottom: 12,
  },
  errorBannerText: {
    fontSize: 12,
    fontWeight: '600',
    color: COLORS.bahaya,
    textAlign: 'center',
  },
  actionsRow: {
    flexDirection: 'row',
    width: '100%',
    gap: SPACING.sm,
  },
  backBtn: {
    flex: 1,
    height: 50,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.putih,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 4,
  },
  backBtnText: {
    fontSize: 14,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  primaryBtn: {
    flex: 1,
    height: 50,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  btnCompact: {
    height: 46,
  },
  primaryBtnFlex: {
    flex: 2,
  },
  startBtnGold: {
    backgroundColor: COLORS.emas400,
  },
  primaryBtnText: {
    fontSize: 14.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  startBtnGoldText: {
    color: COLORS.tinta,
  },
  btnDisabled: {
    opacity: 0.6,
  },
});
