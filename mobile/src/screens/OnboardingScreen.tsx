import React, { useRef, useState } from 'react';
import {
  Dimensions,
  FlatList,
  Image,
  NativeScrollEvent,
  NativeSyntheticEvent,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { Text } from '../components/Typography';
import { SafeAreaView } from 'react-native-safe-area-context';
import Svg, {
  Circle,
  Defs,
  G,
  Line,
  LinearGradient as SvgLinearGradient,
  Path,
  Polygon,
  Rect,
  Stop,
} from 'react-native-svg';
import { ArrowRight } from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';

const { width: SCREEN_WIDTH } = Dimensions.get('window');

interface OnboardingSlide {
  id: string;
  title: string;
  description: string;
  renderIllustration: () => React.ReactNode;
}

const SLIDES: OnboardingSlide[] = [
  {
    id: '1',
    title: 'Kelola Administrasi Lebih Rapi & Cepat',
    description:
      'Catat data santri, pengurus, arsip dokumen, dan informasi sekretariat pondok langsung dari genggaman.',
    renderIllustration: () => (
      <View style={styles.illustrationInner}>
        <Svg width={270} height={225} viewBox="0 0 270 225">
          <Defs>
            <SvgLinearGradient id="gradCard1" x1="0" y1="0" x2="1" y2="1">
              <Stop offset="0%" stopColor="#ffffff" />
              <Stop offset="100%" stopColor="#f5f8f4" />
            </SvgLinearGradient>
            <SvgLinearGradient id="gradGold1" x1="0" y1="0" x2="1" y2="1">
              <Stop offset="0%" stopColor="#f7d373" />
              <Stop offset="100%" stopColor="#eab332" />
            </SvgLinearGradient>
          </Defs>

          {/* Latar lingkaran dekoratif */}
          <Circle cx={132} cy={112} r={88} fill="#d8e9dc" opacity={0.75} />
          <Circle cx={50} cy={46} r={10} fill={COLORS.emas400} opacity={0.45} />
          <Circle cx={224} cy={176} r={14} fill={COLORS.hijau300} opacity={0.35} />
          <Path
            d="M38 158 L42 150 L46 158 L54 162 L46 166 L42 174 L38 166 L30 162 Z"
            fill={COLORS.emas400}
            opacity={0.7}
          />

          {/* Kartu belakang miring */}
          <G transform="rotate(-7 125 110)">
            <Rect
              x={54}
              y={34}
              width={140}
              height={152}
              rx={18}
              fill={COLORS.hijau700}
              opacity={0.9}
            />
          </G>

          {/* Kartu profil data santri utama */}
          <Rect
            x={50}
            y={30}
            width={150}
            height={158}
            rx={18}
            fill="url(#gradCard1)"
            stroke={COLORS.hijau800}
            strokeWidth={2.6}
          />

          {/* Header kartu: avatar & badge */}
          <Circle cx={80} cy={62} r={16} fill={COLORS.hijau100} stroke={COLORS.hijau800} strokeWidth={2} />
          <Circle cx={80} cy={57} r={5.5} fill={COLORS.hijau800} />
          <Path
            d="M70 72 C71 66, 89 66, 90 72"
            stroke={COLORS.hijau800}
            strokeWidth={2.4}
            strokeLinecap="round"
            fill="none"
          />
          <Rect x={105} y={50} width={76} height={9} rx={4.5} fill={COLORS.hijau800} />
          <Rect x={105} y={65} width={52} height={7} rx={3.5} fill={COLORS.hijau300} />

          {/* Baris data arsip/administrasi */}
          <Rect x={66} y={92} width={118} height={24} rx={8} fill={COLORS.hijau50} stroke={COLORS.garis} strokeWidth={1.2} />
          <Circle cx={79} cy={104} r={4.5} fill={COLORS.hijau700} />
          <Rect x={90} y={100} width={78} height={7} rx={3.5} fill="#b7cabd" />

          <Rect x={66} y={124} width={118} height={24} rx={8} fill={COLORS.hijau50} stroke={COLORS.garis} strokeWidth={1.2} />
          <Circle cx={79} cy={136} r={4.5} fill={COLORS.emas400} />
          <Rect x={90} y={132} width={64} height={7} rx={3.5} fill="#b7cabd" />

          {/* Folder Arsip Emas di kanan bawah */}
          <Path
            d="M140 120 H168 L175 129 H224 C230 129 234 133 234 139 V186 C234 192 230 196 224 196 H140 C134 196 130 192 130 186 V130 C130 124 134 120 140 120 Z"
            fill="url(#gradGold1)"
            stroke={COLORS.hijau900}
            strokeWidth={2.4}
          />
          <Rect x={142} y={142} width={44} height={6} rx={3} fill="#ffffff" opacity={0.75} />

          {/* Lencana centang terverifikasi */}
          <Circle cx={210} cy={166} r={16} fill={COLORS.hijau800} stroke={COLORS.putih} strokeWidth={2.5} />
          <Path
            d="M203 166 l5 5 10-10"
            stroke={COLORS.putih}
            strokeWidth={2.8}
            strokeLinecap="round"
            strokeLinejoin="round"
            fill="none"
          />
        </Svg>

        <Image
          source={require('../../assets/logo-pesantren.png')}
          style={styles.cornerEmblem}
          resizeMode="contain"
        />
      </View>
    ),
  },
  {
    id: '2',
    title: 'Nomor Surat Otomatis & Tanda Tangan Digital',
    description:
      'Penomoran surat keluar otomatis tanpa nomor ganda, dilengkapi kanvas tanda tangan jari, tautan 30 menit, serta surat UKS.',
    renderIllustration: () => (
      <View style={styles.illustrationInner}>
        <Svg width={270} height={225} viewBox="0 0 270 225">
          <Defs>
            <SvgLinearGradient id="gradDoc2" x1="0" y1="0" x2="0" y2="1">
              <Stop offset="0%" stopColor="#ffffff" />
              <Stop offset="100%" stopColor="#f7faf7" />
            </SvgLinearGradient>
          </Defs>

          {/* Latar lingkaran */}
          <Circle cx={135} cy={112} r={88} fill="#d8e9dc" opacity={0.75} />
          <Circle cx={44} cy={168} r={11} fill={COLORS.emas400} opacity={0.5} />
          <Path
            d="M216 40 L220 32 L224 40 L232 44 L224 48 L220 56 L216 48 L208 44 Z"
            fill={COLORS.emas400}
            opacity={0.85}
          />

          {/* Kertas Surat Resmi Berkop */}
          <Rect
            x={52}
            y={22}
            width={150}
            height={180}
            rx={16}
            fill="url(#gradDoc2)"
            stroke={COLORS.hijau800}
            strokeWidth={2.6}
          />

          {/* Kop Surat */}
          <Rect x={52} y={22} width={150} height={30} rx={16} fill={COLORS.hijau800} />
          <Rect x={52} y={40} width={150} height={12} fill={COLORS.hijau800} />
          <Rect x={72} y={33} width={76} height={7} rx={3.5} fill={COLORS.putih} />
          <Line x1={64} y1={56} x2={190} y2={56} stroke={COLORS.emas400} strokeWidth={2.5} />

          {/* Badge Nomor Surat */}
          <Rect x={68} y={66} width={96} height={14} rx={7} fill={COLORS.emas100} stroke={COLORS.emas400} strokeWidth={1.2} />
          <Rect x={76} y={71} width={78} height={4} rx={2} fill={COLORS.emas800} />

          {/* Baris isi surat */}
          <Rect x={68} y={90} width={118} height={7} rx={3.5} fill={COLORS.garis} />
          <Rect x={68} y={103} width={104} height={7} rx={3.5} fill={COLORS.garis} />
          <Rect x={68} y={116} width={112} height={7} rx={3.5} fill={COLORS.garis} />

          {/* Mini QR Verifikasi di kiri bawah surat */}
          <Rect x={68} y={136} width={34} height={34} rx={6} fill={COLORS.hijau50} stroke={COLORS.hijau800} strokeWidth={1.6} />
          <Rect x={74} y={142} width={8} height={8} rx={1.5} fill={COLORS.hijau800} />
          <Rect x={88} y={142} width={8} height={8} rx={1.5} fill={COLORS.hijau800} />
          <Rect x={74} y={156} width={8} height={8} rx={1.5} fill={COLORS.hijau800} />
          <Rect x={86} y={154} width={4} height={4} fill={COLORS.hijau700} />
          <Rect x={92} y={160} width={4} height={4} fill={COLORS.hijau700} />

          {/* Area kanvas TTD Digital */}
          <Rect
            x={110}
            y={136}
            width={78}
            height={44}
            rx={10}
            fill={COLORS.hijau50}
            stroke={COLORS.hijau300}
            strokeWidth={1.6}
            strokeDasharray="4 3"
          />
          <Path
            d="M118 164 C126 146, 134 170, 144 152 C152 142, 160 166, 176 154"
            stroke={COLORS.hijau800}
            strokeWidth={2.8}
            strokeLinecap="round"
            fill="none"
          />

          {/* Pena / Stylus miring */}
          <G transform="translate(184, 72) rotate(32)">
            <Rect x={0} y={0} width={14} height={58} rx={5} fill={COLORS.emas400} stroke={COLORS.hijau900} strokeWidth={2} />
            <Polygon points="0,58 14,58 7,72" fill={COLORS.hijau800} />
            <Rect x={0} y={8} width={14} height={8} fill={COLORS.hijau800} />
          </G>

          {/* Segel Emas Terverifikasi */}
          <Circle cx={206} cy={164} r={26} fill={COLORS.emas100} stroke={COLORS.emas400} strokeWidth={3} />
          <Circle cx={206} cy={164} r={19} fill={COLORS.hijau800} />
          <Path
            d="M197 164 l6 6 12-13"
            stroke={COLORS.emas400}
            strokeWidth={3.2}
            strokeLinecap="round"
            strokeLinejoin="round"
            fill="none"
          />
        </Svg>
      </View>
    ),
  },
  {
    id: '3',
    title: 'Agenda, Kas Bendahara & Absensi Sholat Terpadu',
    description:
      'Pantau pengingat agenda H-1, arsip dokumen, laporan kas umum, pengumuman pondok, dan absensi sholat dalam satu aplikasi.',
    renderIllustration: () => (
      <View style={styles.illustrationInner}>
        <Svg width={270} height={225} viewBox="0 0 270 225">
          {/* Latar lingkaran */}
          <Circle cx={135} cy={112} r={88} fill="#d8e9dc" opacity={0.75} />
          <Circle cx={222} cy={46} r={9} fill={COLORS.emas400} opacity={0.5} />

          {/* Kartu Kalender Agenda (kiri) */}
          <Rect
            x={36}
            y={38}
            width={132}
            height={138}
            rx={18}
            fill={COLORS.putih}
            stroke={COLORS.hijau800}
            strokeWidth={2.5}
          />
          <Rect x={36} y={38} width={132} height={36} rx={18} fill={COLORS.hijau800} />
          <Rect x={36} y={58} width={132} height={16} fill={COLORS.hijau800} />
          <Rect x={62} y={29} width={10} height={18} rx={5} fill={COLORS.emas400} stroke={COLORS.hijau900} strokeWidth={1.6} />
          <Rect x={130} y={29} width={10} height={18} rx={5} fill={COLORS.emas400} stroke={COLORS.hijau900} strokeWidth={1.6} />

          {/* Grid Tanggal */}
          <Rect x={52} y={88} width={22} height={20} rx={6} fill={COLORS.hijau100} />
          <Rect x={88} y={88} width={22} height={20} rx={6} fill={COLORS.emas100} stroke={COLORS.emas400} strokeWidth={1.8} />
          <Rect x={124} y={88} width={22} height={20} rx={6} fill={COLORS.hijau100} />
          <Rect x={52} y={118} width={22} height={20} rx={6} fill={COLORS.hijau100} />
          <Rect x={88} y={118} width={22} height={20} rx={6} fill={COLORS.hijau800} />
          <Rect x={124} y={118} width={22} height={20} rx={6} fill={COLORS.hijau100} />
          <Path d="M95 128 l4 4 7-7" stroke={COLORS.putih} strokeWidth={2} strokeLinecap="round" fill="none" />

          {/* Lencana Bulan Sabit / Absensi Sholat (kanan atas) */}
          <Circle cx={204} cy={66} r={30} fill={COLORS.hijau800} stroke={COLORS.emas400} strokeWidth={2.6} />
          <Path
            d="M210 52 A14 14 0 1 0 218 76 A11 11 0 1 1 210 52 Z"
            fill={COLORS.emas400}
          />
          <Circle cx={216} cy={58} r={2.5} fill={COLORS.putih} />

          {/* Kartu Grafik & Kas Bendahara (kanan bawah) */}
          <Rect
            x={118}
            y={106}
            width={118}
            height={92}
            rx={18}
            fill={COLORS.putih}
            stroke={COLORS.emas400}
            strokeWidth={2.8}
          />
          {/* Grafik Batang Kas */}
          <Rect x={136} y={156} width={14} height={26} rx={4} fill={COLORS.hijau100} />
          <Rect x={158} y={142} width={14} height={40} rx={4} fill={COLORS.hijau300} />
          <Rect x={180} y={128} width={14} height={54} rx={4} fill={COLORS.hijau800} />
          <Path
            d="M136 146 L160 132 L186 118"
            stroke={COLORS.emas400}
            strokeWidth={2.6}
            strokeLinecap="round"
            fill="none"
          />
          <Circle cx={212} cy={136} r={14} fill={COLORS.emas100} stroke={COLORS.emas400} strokeWidth={2} />
          <Circle cx={212} cy={136} r={5} fill={COLORS.emas800} />
        </Svg>
      </View>
    ),
  },
];

export function OnboardingScreen() {
  const { completeOnboarding } = useAuth();
  const listRef = useRef<FlatList<OnboardingSlide>>(null);
  const [activeIndex, setActiveIndex] = useState(0);

  const handleMomentumEnd = (e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const idx = Math.round(e.nativeEvent.contentOffset.x / SCREEN_WIDTH);
    setActiveIndex(idx);
  };

  const goToPage = (index: number) => {
    listRef.current?.scrollToIndex({ index, animated: true });
    setActiveIndex(index);
  };

  const handleNext = () => {
    if (activeIndex < SLIDES.length - 1) {
      goToPage(activeIndex + 1);
    } else {
      void completeOnboarding();
    }
  };

  const isLast = activeIndex === SLIDES.length - 1;

  return (
    <SafeAreaView style={styles.safeArea}>
      <View style={styles.topRow}>
        <View style={styles.brandRow}>
          <View style={styles.brandCrest}>
            <Image
              source={require('../../assets/logo-pesantren.png')}
              style={styles.brandLogo}
              resizeMode="contain"
            />
          </View>
          <Text style={styles.topBrand}>SAP</Text>
        </View>
        {!isLast ? (
          <TouchableOpacity
            style={styles.skipPill}
            onPress={() => void completeOnboarding()}
            hitSlop={10}
            accessibilityRole="button"
          >
            <Text style={styles.skipText}>Lewati</Text>
          </TouchableOpacity>
        ) : (
          <View />
        )}
      </View>

      <FlatList
        ref={listRef}
        data={SLIDES}
        keyExtractor={(item) => item.id}
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        onMomentumScrollEnd={handleMomentumEnd}
        renderItem={({ item }) => (
          <View style={styles.slide}>
            <View style={styles.illustrationBox}>{item.renderIllustration()}</View>
            <View style={styles.copyBox}>
              <Text style={styles.title}>{item.title}</Text>
              <Text style={styles.description}>{item.description}</Text>
            </View>
          </View>
        )}
      />

      <View style={styles.dotsRow}>
        {SLIDES.map((s, idx) => (
          <View
            key={s.id}
            style={[
              styles.dot,
              idx === activeIndex && styles.dotActive,
              idx === activeIndex && isLast && styles.dotActiveGold,
            ]}
          />
        ))}
      </View>

      <View style={styles.actionsRow}>
        {activeIndex > 0 ? (
          <TouchableOpacity
            style={styles.backBtn}
            onPress={() => goToPage(activeIndex - 1)}
            activeOpacity={0.8}
          >
            <Text style={styles.backBtnText}>Kembali</Text>
          </TouchableOpacity>
        ) : null}

        <TouchableOpacity
          style={[
            styles.primaryBtn,
            isLast && styles.startBtnGold,
            activeIndex > 0 && styles.flexGrowBtn,
          ]}
          onPress={handleNext}
          activeOpacity={0.85}
        >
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
            strokeWidth={2.2}
          />
        </TouchableOpacity>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
  },
  topRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: SPACING.xl,
    paddingTop: SPACING.md,
    paddingBottom: SPACING.xs,
    minHeight: 46,
  },
  brandRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  brandCrest: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: COLORS.hijau800,
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    alignItems: 'center',
    justifyContent: 'center',
  },
  brandLogo: {
    width: 18,
    height: 18,
  },
  topBrand: {
    fontSize: 12,
    fontWeight: '800',
    color: COLORS.hijau800,
    letterSpacing: 0.3,
  },
  skipPill: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
  },
  skipText: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.hijau800,
  },
  slide: {
    width: SCREEN_WIDTH,
    paddingHorizontal: SPACING.xl,
    justifyContent: 'center',
  },
  illustrationBox: {
    height: 292,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.xl,
    padding: 12,
    marginBottom: SPACING.xl,
    shadowColor: COLORS.hijau900,
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.08,
    shadowRadius: 16,
    elevation: 3,
  },
  illustrationInner: {
    width: '100%',
    height: '100%',
    backgroundColor: COLORS.hijau100,
    borderRadius: RADIUS.lg,
    justifyContent: 'center',
    alignItems: 'center',
    position: 'relative',
    overflow: 'hidden',
  },
  cornerEmblem: {
    position: 'absolute',
    top: 18,
    right: 20,
    width: 48,
    height: 48,
  },
  copyBox: {
    alignItems: 'center',
    paddingHorizontal: SPACING.xs,
  },
  title: {
    fontSize: 24,
    fontWeight: '800',
    color: COLORS.tinta,
    textAlign: 'center',
    lineHeight: 31,
    marginBottom: SPACING.sm,
  },
  description: {
    fontSize: 13.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    lineHeight: 23,
  },
  dotsRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
    marginVertical: SPACING.xl,
  },
  dot: {
    width: 10,
    height: 10,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.garis,
  },
  dotActive: {
    width: 28,
    backgroundColor: COLORS.hijau800,
  },
  dotActiveGold: {
    backgroundColor: COLORS.emas400,
  },
  actionsRow: {
    flexDirection: 'row',
    paddingHorizontal: SPACING.xl,
    paddingBottom: SPACING.xl,
    gap: SPACING.sm,
  },
  backBtn: {
    flex: 1,
    height: 52,
    borderRadius: RADIUS.md,
    borderWidth: 1.5,
    borderColor: COLORS.garis,
    backgroundColor: COLORS.putih,
    justifyContent: 'center',
    alignItems: 'center',
  },
  backBtnText: {
    fontSize: 13.5,
    fontWeight: '700',
    color: COLORS.tintaLembut,
  },
  primaryBtn: {
    flex: 1,
    height: 52,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 8,
  },
  flexGrowBtn: {
    flex: 1.6,
  },
  startBtnGold: {
    backgroundColor: COLORS.emas400,
  },
  primaryBtnText: {
    fontSize: 13.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  startBtnGoldText: {
    color: COLORS.tinta,
  },
});
