import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Animated,
  Easing,
  FlatList,
  Image,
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
  LinearGradient as SvgLinearGradient,
  Path,
  Polygon,
  Rect,
  Stop,
} from 'react-native-svg';
import {
  ArrowRight,
  BadgeCheck,
  Building2,
  Calendar,
  Camera,
  Check,
  ChevronLeft,
  ClipboardCheck,
  FileText,
  Fingerprint,
  Lock,
  Mail,
  ShieldCheck,
  User,
} from 'lucide-react-native';
import { Text } from '../components/Typography';
import { useAuth } from '../context/AuthContext';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';

interface SlideMeta {
  id: string;
  badge: string;
  isGoldAccent: boolean;
  title: string;
  description: string;
}

const SLIDES: SlideMeta[] = [
  {
    id: '1',
    badge: '01 \u2022 KESANTRIAN & KEPENGURUSAN',
    isGoldAccent: false,
    title: 'Akses Data Santri, Asrama & Pengurus secara Digital',
    description:
      'Kelola dan pantau biodata santri, penempatan asrama, serta struktur kepengurusan pondok secara cepat, rapi, dan terpadu dari genggaman.',
  },
  {
    id: '2',
    badge: '02 \u2022 KEUANGAN & BENDAHARA',
    isGoldAccent: false,
    title: 'Keuangan Pondok Dikelola Langsung oleh Bendahara',
    description:
      'Catat setiap transaksi kas masuk dan keluar dengan foto kwitansi langsung, penguncian periode buku kas, serta ekspor laporan keuangan PDF yang transparan.',
  },
  {
    id: '3',
    badge: '03 \u2022 KEMUDAHAN SEKRETARIAT',
    isGoldAccent: true,
    title: 'Memudahkan Seluruh Tugas Administrasi Sekretariat',
    description:
      'Kelola persuratan, arsip dokumen, pengingat agenda H-1, absensi sholat, hingga warta pondok dalam satu aplikasi aman ber-PIN dan sidik jari.',
  },
];

function IslamicCornerLattice({ flip = false }: { flip?: boolean }) {
  return (
    <Svg
      width={156}
      height={156}
      viewBox="0 0 156 156"
      style={[
        styles.cornerLattice,
        flip ? styles.cornerLatticeRight : styles.cornerLatticeLeft,
      ]}
      pointerEvents="none"
    >
      <G
        transform={flip ? 'translate(156, 0) scale(-1, 1)' : undefined}
        stroke={COLORS.emas400}
        strokeWidth={1.1}
        fill="none"
        opacity={0.14}
      >
        <Circle cx={18} cy={18} r={42} />
        <Circle cx={18} cy={18} r={68} />
        <Circle cx={18} cy={18} r={96} />
        <Circle cx={18} cy={18} r={126} />
        {/* Bintang segi delapan Islami */}
        <Polygon points="44,12 53,35 76,44 53,53 44,76 35,53 12,44 35,35" />
        <Rect
          x={24}
          y={24}
          width={40}
          height={40}
          transform="rotate(45 44 44)"
        />
        <Path d="M0 78 L78 0 M0 114 L114 0 M0 148 L148 0" />
        <Path d="M98 16 L112 30 L98 44 L84 30 Z" />
        <Path d="M30 84 L44 98 L30 112 L16 98 Z" />
      </G>
    </Svg>
  );
}

interface StageProps {
  pulseScale: Animated.AnimatedInterpolation<number>;
  floatUp: Animated.AnimatedInterpolation<number>;
  floatDown: Animated.AnimatedInterpolation<number>;
  compact: boolean;
}

function Slide1Stage({ pulseScale, floatUp, floatDown, compact }: StageProps) {
  const rows = [
    { name: 'Ahmad Fauzi', role: 'Santri Aktif', tone: COLORS.hijau100 },
    { name: 'M. Rizky Pratama', role: 'Pengurus Inti', tone: COLORS.emas100 },
    { name: 'Hasan Al-Banna', role: 'Sekretariat', tone: COLORS.hijau100 },
    { name: 'Zainal Abidin', role: 'Asrama Putra', tone: COLORS.emas100 },
  ];

  return (
    <View style={[styles.stageBox, compact && styles.stageBoxCompact]}>
      {/* Halo pulse lembut */}
      <Animated.View
        pointerEvents="none"
        style={[
          styles.haloCircle,
          { transform: [{ scale: pulseScale }] },
        ]}
      />
      <Animated.View
        pointerEvents="none"
        style={[
          styles.haloRing,
          { transform: [{ scale: pulseScale }] },
        ]}
      />

      {/* Lapisan kaca belakang */}
      <View style={styles.glassBackPlate} />

      {/* Kartu utama putih-kaca */}
      <View style={styles.mainGlassCard}>
        <View style={styles.cardTopHeader}>
          <View style={styles.cardTitleGroup}>
            <View style={styles.emeraldDotIndicator} />
            <Text style={styles.mainCardTitle} numberOfLines={1}>
              Data Santri & Pengurus
            </Text>
          </View>
          <View style={styles.miniCountPill}>
            <Text style={styles.miniCountText}>4 Aktif</Text>
          </View>
        </View>

        <View style={styles.santriList}>
          {rows.map((row) => (
            <View key={row.name} style={styles.santriRow}>
              <View style={[styles.avatarCircle, { backgroundColor: row.tone }]}>
                <User size={13} color={COLORS.hijau800} strokeWidth={2.2} />
              </View>
              <View style={styles.santriMeta}>
                <Text style={styles.santriName} numberOfLines={1}>
                  {row.name}
                </Text>
                <Text style={styles.santriRole} numberOfLines={1}>
                  {row.role}
                </Text>
              </View>
              <View style={styles.emeraldCheckBadge}>
                <Check size={11} color={COLORS.putih} strokeWidth={3} />
              </View>
            </View>
          ))}
        </View>
      </View>

      {/* Kartu melayang: Data Asrama (kiri atas) */}
      <Animated.View
        style={[
          styles.floatingCard,
          styles.floatTopLeft,
          { transform: [{ translateY: floatUp }] },
        ]}
      >
        <View style={[styles.floatIconWrap, styles.floatIconEmerald]}>
          <Building2 size={14} color={COLORS.hijau800} strokeWidth={2.2} />
        </View>
        <View>
          <Text style={styles.floatTitle}>Data Asrama</Text>
          <Text style={styles.floatSub}>Kamar & Rayon</Text>
        </View>
      </Animated.View>

      {/* Kartu melayang: Daftar Ulang (kanan tengah) */}
      <Animated.View
        style={[
          styles.floatingCard,
          styles.floatMidRight,
          { transform: [{ translateY: floatDown }] },
        ]}
      >
        <View style={[styles.floatIconWrap, styles.floatIconGold]}>
          <ClipboardCheck size={14} color={COLORS.hijau900} strokeWidth={2.2} />
        </View>
        <View>
          <Text style={styles.floatTitle}>Daftar Ulang</Text>
          <Text style={styles.floatSub}>Status Berkala</Text>
        </View>
      </Animated.View>

      {/* Kartu melayang: Terverifikasi (kanan bawah) */}
      <Animated.View
        style={[
          styles.floatingCard,
          styles.floatingCardFrosted,
          styles.floatBottomRight,
          { transform: [{ translateY: floatUp }] },
        ]}
      >
        <View style={[styles.floatIconWrap, styles.floatIconGold]}>
          <BadgeCheck size={14} color={COLORS.hijau900} strokeWidth={2.3} />
        </View>
        <View>
          <Text style={styles.floatFrostedTitle}>Terverifikasi</Text>
          <Text style={styles.floatFrostedSub}>Data Terpadu</Text>
        </View>
      </Animated.View>
    </View>
  );
}

function Slide2Stage({ pulseScale, floatUp, floatDown, compact }: StageProps) {
  const bars = [
    { label: 'M1', height: 26, gold: false },
    { label: 'M2', height: 38, gold: false },
    { label: 'M3', height: 32, gold: true },
    { label: 'M4', height: 48, gold: false },
    { label: 'M5', height: 56, gold: true },
  ];

  return (
    <View style={[styles.stageBox, compact && styles.stageBoxCompact]}>
      <Animated.View
        pointerEvents="none"
        style={[
          styles.haloCircle,
          { transform: [{ scale: pulseScale }] },
        ]}
      />
      <Animated.View
        pointerEvents="none"
        style={[
          styles.haloRing,
          { transform: [{ scale: pulseScale }] },
        ]}
      />

      <View style={styles.glassBackPlate} />

      {/* Kartu utama: Buku Kas Bendahara */}
      <View style={styles.mainGlassCard}>
        <View style={styles.cardTopHeader}>
          <Text style={styles.mainCardTitle} numberOfLines={1}>
            Buku Kas Bendahara
          </Text>
          <View style={styles.goldLockBadge}>
            <Lock size={10} color={COLORS.emas800} strokeWidth={2.5} />
            <Text style={styles.goldLockBadgeText}>Kunci Periode</Text>
          </View>
        </View>

        <View style={styles.financeSummaryRow}>
          <View style={styles.financeStatBox}>
            <Text style={styles.financeStatLabel}>Kas Masuk</Text>
            <Text style={styles.financeStatValue}>Rp 14,8 jt</Text>
          </View>
          <View style={styles.financeStatDivider} />
          <View style={styles.financeStatBox}>
            <Text style={styles.financeStatLabel}>Kas Keluar</Text>
            <Text style={styles.financeStatValue}>Rp 3,2 jt</Text>
          </View>
        </View>

        {/* Grafik Batang Emerald-Emas */}
        <View style={styles.barChartFrame}>
          <View style={styles.barChartColumns}>
            {bars.map((bar) => (
              <View key={bar.label} style={styles.barCol}>
                <View style={styles.barTrack}>
                  <View
                    style={[
                      styles.barFill,
                      {
                        height: bar.height,
                        backgroundColor: bar.gold ? COLORS.emas400 : COLORS.hijau800,
                      },
                    ]}
                  />
                </View>
                <Text style={styles.barLabel}>{bar.label}</Text>
              </View>
            ))}
          </View>
        </View>
      </View>

      {/* Kartu melayang: Laporan PDF (kiri atas) */}
      <Animated.View
        style={[
          styles.floatingCard,
          styles.floatTopLeft,
          { transform: [{ translateY: floatUp }] },
        ]}
      >
        <View style={[styles.floatIconWrap, styles.floatIconGold]}>
          <FileText size={14} color={COLORS.hijau900} strokeWidth={2.2} />
        </View>
        <View>
          <Text style={styles.floatTitle}>Laporan PDF</Text>
          <Text style={styles.floatSub}>Siap Cetak</Text>
        </View>
      </Animated.View>

      {/* Kartu melayang: Viewfinder Kamera Foto Kwitansi (kanan bawah) */}
      <Animated.View
        style={[
          styles.cameraFloatCard,
          { transform: [{ translateY: floatDown }] },
        ]}
      >
        <View style={styles.cameraHeaderRow}>
          <View style={styles.cameraIconBadge}>
            <Camera size={12} color={COLORS.hijau900} strokeWidth={2.4} />
          </View>
          <Text style={styles.cameraTitle}>Foto Kwitansi</Text>
        </View>

        <View style={styles.viewfinderBox}>
          {/* Sudut viewfinder */}
          <View style={[styles.vfCorner, styles.vfTL]} />
          <View style={[styles.vfCorner, styles.vfTR]} />
          <View style={[styles.vfCorner, styles.vfBL]} />
          <View style={[styles.vfCorner, styles.vfBR]} />

          {/* Ilustrasi struk kwitansi SVG */}
          <Svg width={86} height={46} viewBox="0 0 86 46">
            <Defs>
              <SvgLinearGradient id="receiptGrad" x1="0" y1="0" x2="0" y2="1">
                <Stop offset="0%" stopColor="#ffffff" />
                <Stop offset="100%" stopColor="#f5f8f4" />
              </SvgLinearGradient>
            </Defs>
            <Path
              d="M12 4 H74 V42 L68 38 L62 42 L56 38 L50 42 L44 38 L38 42 L32 38 L26 42 L20 38 L12 42 Z"
              fill="url(#receiptGrad)"
            />
            <Rect x={20} y={10} width={28} height={4} rx={2} fill={COLORS.hijau800} />
            <Rect x={20} y={18} width={44} height={3} rx={1.5} fill={COLORS.garis} />
            <Rect x={20} y={24} width={34} height={3} rx={1.5} fill={COLORS.garis} />
            <Rect x={48} y={30} width={18} height={5} rx={2.5} fill={COLORS.emas400} />
          </Svg>
        </View>
      </Animated.View>
    </View>
  );
}

function Slide3Stage({ pulseScale, floatUp, floatDown, compact }: StageProps) {
  const secretariatItems = [
    { name: 'Surat Masuk & Keluar', status: 'Terarsip' },
    { name: 'Dokumen & Surat UKS', status: 'Rapi' },
    { name: 'Warta & Informasi Pondok', status: 'Aktif' },
  ];

  return (
    <View style={[styles.stageBox, compact && styles.stageBoxCompact]}>
      <Animated.View
        pointerEvents="none"
        style={[
          styles.haloCircle,
          styles.haloCircleGold,
          { transform: [{ scale: pulseScale }] },
        ]}
      />
      <Animated.View
        pointerEvents="none"
        style={[
          styles.haloRing,
          styles.haloRingGold,
          { transform: [{ scale: pulseScale }] },
        ]}
      />

      <View style={styles.glassBackPlate} />

      {/* Kartu utama: Persuratan & Arsip */}
      <View style={styles.mainGlassCard}>
        <View style={styles.cardTopHeader}>
          <View style={styles.cardTitleGroup}>
            <View style={styles.crescentBadge}>
              <Mail size={13} color={COLORS.emas400} strokeWidth={2.2} />
            </View>
            <Text style={styles.mainCardTitle} numberOfLines={1}>
              Persuratan & Arsip
            </Text>
          </View>
        </View>

        <View style={styles.prayerList}>
          {secretariatItems.map((item) => (
            <View key={item.name} style={styles.prayerRow}>
              <View style={styles.prayerCheckCircle}>
                <Check size={11} color={COLORS.putih} strokeWidth={3} />
              </View>
              <Text style={styles.prayerName} numberOfLines={1}>
                {item.name}
              </Text>
              <View style={styles.prayerPill}>
                <Text style={styles.prayerPillText}>{item.status}</Text>
              </View>
            </View>
          ))}
        </View>
      </View>

      {/* Kartu melayang: Agenda H-1 (kiri atas) */}
      <Animated.View
        style={[
          styles.floatingCard,
          styles.floatTopLeft,
          { transform: [{ translateY: floatUp }] },
        ]}
      >
        <View style={[styles.floatIconWrap, styles.floatIconEmerald]}>
          <Calendar size={14} color={COLORS.hijau800} strokeWidth={2.2} />
        </View>
        <View>
          <Text style={styles.floatTitle}>Agenda H-1</Text>
          <Text style={styles.floatSub}>Pengingat Otomatis</Text>
        </View>
      </Animated.View>

      {/* Kartu melayang: Absensi Sholat (kiri bawah) */}
      <Animated.View
        style={[
          styles.floatingCard,
          styles.floatingCardFrosted,
          styles.floatBottomLeft,
          { transform: [{ translateY: floatDown }] },
        ]}
      >
        <View style={[styles.floatIconWrap, styles.floatIconDark]}>
          <Svg width={15} height={15} viewBox="0 0 16 16">
            <Path
              d="M10.5 2.2 A5.8 5.8 0 1 0 13.8 11.4 A4.6 4.6 0 1 1 10.5 2.2 Z"
              fill={COLORS.emas400}
            />
            <Circle cx={12.4} cy={4.6} r={1.1} fill={COLORS.emas400} />
          </Svg>
        </View>
        <View>
          <Text style={styles.floatFrostedTitle}>Absensi Sholat</Text>
          <Text style={styles.floatFrostedSub}>Korlap Jamaah</Text>
        </View>
      </Animated.View>

      {/* Kartu melayang: PIN & Sidik Jari (kanan bawah) */}
      <Animated.View
        style={[
          styles.securityFloatCard,
          { transform: [{ translateY: floatUp }] },
        ]}
      >
        <View style={styles.securityShieldBadge}>
          <ShieldCheck size={16} color={COLORS.hijau900} strokeWidth={2.3} />
        </View>
        <View style={styles.securityTextCol}>
          <Text style={styles.floatTitle}>PIN & Sidik Jari</Text>
          <Text style={styles.floatSub}>Kunci Biometrik</Text>
        </View>
        <View style={styles.fingerprintPill}>
          <Fingerprint size={16} color={COLORS.hijau800} strokeWidth={2.1} />
        </View>
      </Animated.View>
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

  // scrollX memakai JS driver (useNativeDriver: false) untuk interpolasi lebar dots
  const scrollX = useRef(new Animated.Value(0)).current;
  // pulseAnim dan floatAnim terpisah memakai native driver untuk scale & translateY
  const pulseAnim = useRef(new Animated.Value(0)).current;
  const floatAnim = useRef(new Animated.Value(0)).current;

  const isCompactHeight = windowHeight < 700;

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

    pulseLoop.start();
    floatLoop.start();

    return () => {
      pulseLoop.stop();
      floatLoop.stop();
    };
  }, [pulseAnim, floatAnim]);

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

  const goToPage = useCallback(
    (index: number) => {
      const clamped = Math.max(0, Math.min(SLIDES.length - 1, index));
      listRef.current?.scrollToIndex({ index: clamped, animated: true });
      activeIndexRef.current = clamped;
      setActiveIndex(clamped);
    },
    []
  );

  const handleNext = useCallback(() => {
    if (isSubmitting) return;
    if (activeIndex < SLIDES.length - 1) {
      goToPage(activeIndex + 1);
    } else {
      void handleFinish();
    }
  }, [activeIndex, goToPage, handleFinish, isSubmitting]);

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
        {item.id === '1' ? (
          <Slide1Stage
            pulseScale={pulseScale}
            floatUp={floatUp}
            floatDown={floatDown}
            compact={isCompactHeight}
          />
        ) : item.id === '2' ? (
          <Slide2Stage
            pulseScale={pulseScale}
            floatUp={floatUp}
            floatDown={floatDown}
            compact={isCompactHeight}
          />
        ) : (
          <Slide3Stage
            pulseScale={pulseScale}
            floatUp={floatUp}
            floatDown={floatDown}
            compact={isCompactHeight}
          />
        )}
      </View>
    );
  };

  return (
    <LinearGradient
      colors={[COLORS.hijau900, COLORS.hijau800, COLORS.hijau700]}
      style={styles.root}
    >
      <StatusBar style="light" />

      {/* Ornamen Sudut SVG kisi geometris Islami emas tipis */}
      <IslamicCornerLattice />
      <IslamicCornerLattice flip />

      {/* Top Bar */}
      <View
        style={[
          styles.topBar,
          { paddingTop: Math.max(insets.top, 12) + 6 },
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
          <Text style={styles.topBrand}>SAP Digital</Text>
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

      {/* Panggung Ilustrasi Bertingkat di Zona Emerald */}
      <View style={styles.heroStage}>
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

      {/* Bottom Editorial Sheet */}
      <View
        style={[
          styles.sheet,
          isCompactHeight && styles.sheetCompact,
          { paddingBottom: Math.max(insets.bottom, 16) },
        ]}
      >
        <View style={styles.sheetGoldAccent} />

        <View
          style={[
            styles.categoryPill,
            currentSlide.isGoldAccent
              ? styles.categoryPillGold
              : styles.categoryPillEmerald,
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

        <Text style={styles.sheetTitle}>{currentSlide.title}</Text>
        <Text style={styles.sheetDesc}>{currentSlide.description}</Text>

        {/* Indikator Progres Animatif (3 dots) */}
        <View style={styles.dotsRow}>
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
                onPress={() => goToPage(idx)}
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

        {/* Tombol Aksi */}
        <View style={styles.actionsRow}>
          {activeIndex > 0 ? (
            <TouchableOpacity
              style={[styles.backBtn, isSubmitting && styles.btnDisabled]}
              onPress={() => goToPage(activeIndex - 1)}
              disabled={isSubmitting}
              activeOpacity={0.8}
              accessibilityRole="button"
            >
              <ChevronLeft size={18} color={COLORS.tintaLembut} strokeWidth={2.2} />
              <Text style={styles.backBtnText}>Kembali</Text>
            </TouchableOpacity>
          ) : null}

          <TouchableOpacity
            style={[
              styles.primaryBtn,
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
              <ActivityIndicator size="small" color={COLORS.tinta} />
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
      </View>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  root: {
    flex: 1,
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
    paddingBottom: SPACING.xs,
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
    shadowOpacity: 0.28,
    shadowRadius: 6,
  },
  brandLogo: {
    width: 36,
    height: 36,
  },
  topBrand: {
    fontSize: 17,
    fontWeight: '800',
    color: COLORS.putih,
    letterSpacing: 0.2,
  },
  skipPill: {
    minWidth: 74,
    height: 34,
    paddingHorizontal: 14,
    borderRadius: RADIUS.full,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.28)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  skipPlaceholder: {
    height: 34,
  },
  skipText: {
    fontSize: 12.5,
    fontWeight: '700',
    color: COLORS.putih,
  },
  heroStage: {
    flex: 1,
    justifyContent: 'center',
  },
  slidePage: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    paddingHorizontal: SPACING.lg,
  },
  stageBox: {
    width: '100%',
    maxWidth: 344,
    height: 310,
    justifyContent: 'center',
    alignItems: 'center',
    position: 'relative',
  },
  stageBoxCompact: {
    height: 268,
  },
  haloCircle: {
    position: 'absolute',
    width: 248,
    height: 248,
    borderRadius: 124,
    backgroundColor: 'rgba(255,255,255,0.08)',
  },
  haloCircleGold: {
    backgroundColor: 'rgba(242,193,78,0.12)',
  },
  haloRing: {
    position: 'absolute',
    width: 282,
    height: 282,
    borderRadius: 141,
    borderWidth: 1,
    borderColor: 'rgba(242,193,78,0.22)',
  },
  haloRingGold: {
    borderColor: 'rgba(242,193,78,0.34)',
  },
  glassBackPlate: {
    position: 'absolute',
    width: '82%',
    height: 196,
    borderRadius: 22,
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.22)',
    transform: [{ rotate: '-4deg' }, { translateY: -6 }],
  },
  mainGlassCard: {
    width: '84%',
    backgroundColor: 'rgba(255,255,255,0.96)',
    borderRadius: 20,
    paddingHorizontal: 14,
    paddingVertical: 13,
    borderWidth: 1.5,
    borderColor: 'rgba(255,255,255,0.85)',
    shadowColor: '#071f10',
    shadowOffset: { width: 0, height: 14 },
    shadowOpacity: 0.28,
    shadowRadius: 20,
    elevation: 8,
  },
  cardTopHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    marginBottom: 10,
  },
  cardTitleGroup: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
    flex: 1,
  },
  emeraldDotIndicator: {
    width: 9,
    height: 9,
    borderRadius: 5,
    backgroundColor: COLORS.hijau700,
  },
  mainCardTitle: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.tinta,
    flexShrink: 1,
  },
  miniCountPill: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  miniCountText: {
    fontSize: 10,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  santriList: {
    gap: 6,
  },
  santriRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 9,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 11,
    paddingHorizontal: 9,
    paddingVertical: 6,
  },
  avatarCircle: {
    width: 24,
    height: 24,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  santriMeta: {
    flex: 1,
  },
  santriName: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  santriRole: {
    fontSize: 9.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  emeraldCheckBadge: {
    width: 19,
    height: 19,
    borderRadius: 10,
    backgroundColor: COLORS.hijau700,
    alignItems: 'center',
    justifyContent: 'center',
  },
  floatingCard: {
    position: 'absolute',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.putih,
    borderRadius: 14,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.85)',
    shadowColor: '#071f10',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.24,
    shadowRadius: 14,
    elevation: 7,
  },
  floatingCardFrosted: {
    backgroundColor: 'rgba(20,83,45,0.9)',
    borderColor: 'rgba(242,193,78,0.45)',
  },
  floatTopLeft: {
    top: 16,
    left: 4,
  },
  floatMidRight: {
    top: 44,
    right: 2,
  },
  floatBottomRight: {
    bottom: 14,
    right: 6,
  },
  floatBottomLeft: {
    bottom: 16,
    left: 4,
  },
  floatIconWrap: {
    width: 28,
    height: 28,
    borderRadius: 9,
    alignItems: 'center',
    justifyContent: 'center',
  },
  floatIconEmerald: {
    backgroundColor: COLORS.hijau100,
  },
  floatIconGold: {
    backgroundColor: COLORS.emas400,
  },
  floatIconDark: {
    backgroundColor: COLORS.hijau900,
  },
  floatTitle: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.tinta,
  },
  floatSub: {
    fontSize: 9.5,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  floatFrostedTitle: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.putih,
  },
  floatFrostedSub: {
    fontSize: 9.5,
    fontWeight: '600',
    color: COLORS.emas100,
  },
  goldLockBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: COLORS.emas400,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  goldLockBadgeText: {
    fontSize: 9.5,
    fontWeight: '800',
    color: COLORS.emas800,
  },
  financeSummaryRow: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.hijau50,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingVertical: 8,
    paddingHorizontal: 10,
    marginBottom: 10,
  },
  financeStatBox: {
    flex: 1,
  },
  financeStatDivider: {
    width: 1,
    height: 24,
    backgroundColor: COLORS.garis,
    marginHorizontal: 10,
  },
  financeStatLabel: {
    fontSize: 10,
    fontWeight: '600',
    color: COLORS.tintaLembut,
  },
  financeStatValue: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.hijau800,
    marginTop: 1,
  },
  barChartFrame: {
    backgroundColor: COLORS.hijau50,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  barChartColumns: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    justifyContent: 'space-between',
    height: 74,
  },
  barCol: {
    alignItems: 'center',
    gap: 4,
    flex: 1,
  },
  barTrack: {
    width: 18,
    height: 58,
    borderRadius: 6,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'flex-end',
    overflow: 'hidden',
  },
  barFill: {
    width: '100%',
    borderRadius: 6,
  },
  barLabel: {
    fontSize: 9.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  cameraFloatCard: {
    position: 'absolute',
    bottom: 10,
    right: 4,
    backgroundColor: COLORS.hijau900,
    borderRadius: 16,
    padding: 9,
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    shadowColor: '#000000',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.3,
    shadowRadius: 14,
    elevation: 8,
  },
  cameraHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    marginBottom: 6,
  },
  cameraIconBadge: {
    width: 22,
    height: 22,
    borderRadius: 7,
    backgroundColor: COLORS.emas400,
    alignItems: 'center',
    justifyContent: 'center',
  },
  cameraTitle: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.putih,
  },
  viewfinderBox: {
    width: 108,
    height: 58,
    borderRadius: 10,
    backgroundColor: 'rgba(255,255,255,0.08)',
    alignItems: 'center',
    justifyContent: 'center',
    position: 'relative',
  },
  vfCorner: {
    position: 'absolute',
    width: 11,
    height: 11,
    borderColor: COLORS.emas400,
  },
  vfTL: {
    top: 4,
    left: 4,
    borderTopWidth: 2,
    borderLeftWidth: 2,
    borderTopLeftRadius: 3,
  },
  vfTR: {
    top: 4,
    right: 4,
    borderTopWidth: 2,
    borderRightWidth: 2,
    borderTopRightRadius: 3,
  },
  vfBL: {
    bottom: 4,
    left: 4,
    borderBottomWidth: 2,
    borderLeftWidth: 2,
    borderBottomLeftRadius: 3,
  },
  vfBR: {
    bottom: 4,
    right: 4,
    borderBottomWidth: 2,
    borderRightWidth: 2,
    borderBottomRightRadius: 3,
  },
  crescentBadge: {
    width: 26,
    height: 26,
    borderRadius: 13,
    backgroundColor: COLORS.hijau900,
    alignItems: 'center',
    justifyContent: 'center',
  },
  prayerList: {
    gap: 7,
  },
  prayerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 11,
    paddingHorizontal: 10,
    paddingVertical: 8,
  },
  prayerCheckCircle: {
    width: 19,
    height: 19,
    borderRadius: 10,
    backgroundColor: COLORS.hijau700,
    alignItems: 'center',
    justifyContent: 'center',
  },
  prayerName: {
    flex: 1,
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  prayerPill: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 2.5,
    borderRadius: RADIUS.full,
  },
  prayerPillText: {
    fontSize: 9.5,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  securityFloatCard: {
    position: 'absolute',
    bottom: 12,
    right: 2,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.putih,
    borderRadius: 15,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    shadowColor: '#071f10',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.28,
    shadowRadius: 14,
    elevation: 8,
  },
  securityShieldBadge: {
    width: 28,
    height: 28,
    borderRadius: 9,
    backgroundColor: COLORS.emas400,
    alignItems: 'center',
    justifyContent: 'center',
  },
  securityTextCol: {
    marginRight: 2,
  },
  fingerprintPill: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  sheet: {
    backgroundColor: COLORS.putih,
    borderTopLeftRadius: 32,
    borderTopRightRadius: 32,
    paddingHorizontal: SPACING.xl,
    paddingTop: 12,
    alignItems: 'center',
    shadowColor: '#071f10',
    shadowOffset: { width: 0, height: -8 },
    shadowOpacity: 0.16,
    shadowRadius: 18,
    elevation: 12,
  },
  sheetCompact: {
    paddingTop: 10,
  },
  sheetGoldAccent: {
    width: 40,
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.emas400,
    marginBottom: 14,
  },
  categoryPill: {
    paddingHorizontal: 12,
    paddingVertical: 5,
    borderRadius: RADIUS.full,
    marginBottom: 12,
  },
  categoryPillEmerald: {
    backgroundColor: COLORS.hijau100,
  },
  categoryPillGold: {
    backgroundColor: COLORS.emas100,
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
  sheetTitle: {
    fontSize: 22,
    fontWeight: '800',
    color: COLORS.tinta,
    textAlign: 'center',
    lineHeight: 28,
    marginBottom: 8,
  },
  sheetDesc: {
    fontSize: 13.5,
    lineHeight: 20,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginBottom: 16,
  },
  dotsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginBottom: 18,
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
  primaryBtnFlex: {
    flex: 1.5,
  },
  startBtnGold: {
    backgroundColor: COLORS.emas400,
  },
  primaryBtnText: {
    fontSize: 14,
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
