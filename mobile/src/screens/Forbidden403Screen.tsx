import React from 'react';
import {
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { Text } from '../components/Typography';
import { useNavigation, useRoute } from '@react-navigation/native';
import Svg, { Circle, Path, Rect } from 'react-native-svg';
import { Home } from 'lucide-react-native';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';

interface Props {
  message?: string;
}

export function Forbidden403View({ message }: Props) {
  const navigation = useNavigation<any>();

  return (
    <View style={styles.container}>
      <View style={styles.card}>
        <Svg width={180} height={160} viewBox="0 0 180 160">
          <Circle cx={90} cy={80} r={68} fill={COLORS.hijau100} />
          <Circle cx={34} cy={34} r={7} fill={COLORS.emas400} opacity={0.75} />
          <Circle cx={148} cy={124} r={9} fill={COLORS.hijau300} opacity={0.45} />
          <Path
            d="M90 18 L142 38 V78 C142 112 118 136 90 146 C62 136 38 112 38 78 V38 L90 18 Z"
            fill={COLORS.hijau800}
            stroke={COLORS.emas400}
            strokeWidth={3.5}
          />
          <Path
            d="M90 30 L130 45 V76 C130 102 112 122 90 130 C68 122 50 102 50 76 V45 L90 30 Z"
            fill={COLORS.hijau700}
          />
          <Path
            d="M74 74 V64 C74 55.16 81.16 48 90 48 C98.84 48 106 55.16 106 64 V74"
            stroke={COLORS.emas100}
            strokeWidth={6}
            strokeLinecap="round"
            fill="none"
          />
          <Rect
            x={65}
            y={72}
            width={50}
            height={38}
            rx={10}
            fill={COLORS.emas400}
            stroke={COLORS.putih}
            strokeWidth={2.5}
          />
          <Circle cx={90} cy={88} r={4.5} fill={COLORS.hijau900} />
          <Path
            d="M90 92 V100"
            stroke={COLORS.hijau900}
            strokeWidth={3.5}
            strokeLinecap="round"
          />
        </Svg>

        <View style={styles.badge}>
          <Text style={styles.badgeText}>KODE 403 • AKSES TERBATAS</Text>
        </View>

        <Text style={styles.title}>Halaman Tidak Diizinkan</Text>
        <Text style={styles.desc}>
          {message ||
            'Maaf, peran akun Anda tidak memiliki hak akses untuk membuka halaman atau fitur ini. Silakan hubungi Admin Super (Sekretaris) jika membutuhkan penyesuaian akses.'}
        </Text>

        <TouchableOpacity
          style={styles.homeBtn}
          onPress={() => navigation.navigate('Main', { screen: 'Home' })}
          activeOpacity={0.85}
        >
          <Home size={18} color={COLORS.putih} />
          <Text style={styles.homeBtnText}>Kembali ke Home</Text>
        </TouchableOpacity>
      </View>
    </View>
  );
}

export function Forbidden403Screen() {
  const route = useRoute<any>();
  return <Forbidden403View message={route.params?.message} />;
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
    justifyContent: 'center',
    padding: SPACING.md,
  },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.xl,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.xl,
    alignItems: 'center',
    shadowColor: '#0f3d21',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.08,
    shadowRadius: 16,
    elevation: 4,
  },
  badge: {
    backgroundColor: COLORS.emas100,
    borderWidth: 1,
    borderColor: COLORS.emas400,
    paddingHorizontal: 14,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    marginTop: SPACING.md,
  },
  badgeText: {
    fontSize: 11,
    fontWeight: '800',
    color: COLORS.emas800,
    letterSpacing: 0.6,
  },
  title: {
    fontSize: 19.5,
    fontWeight: '800',
    color: COLORS.hijau900,
    marginTop: 14,
    textAlign: 'center',
  },
  desc: {
    fontSize: 13,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    lineHeight: 21,
    marginTop: 10,
  },
  homeBtn: {
    marginTop: SPACING.xl,
    height: 48,
    paddingHorizontal: 24,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    width: '100%',
  },
  homeBtnText: {
    color: COLORS.putih,
    fontSize: 13.5,
    fontWeight: '800',
  },
});
