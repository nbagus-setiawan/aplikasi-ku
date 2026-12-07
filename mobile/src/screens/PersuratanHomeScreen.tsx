import React, { useCallback, useState } from 'react';
import {
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { Text } from '../components/Typography';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ChevronRight, FilePlus2, Mail, Send } from 'lucide-react-native';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { DashboardData } from '../types/api';

export function PersuratanHomeScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [badges, setBadges] = useState({
    surat_masuk_baru: 0,
    surat_uks_aktif: 0,
  });
  const [ringkasan, setRingkasan] = useState({
    surat_masuk_bulan_ini: 0,
    surat_keluar_bulan_ini: 0,
  });
  const [refreshing, setRefreshing] = useState(false);

  const loadStats = useCallback(async (isRefresh = false) => {
    if (isRefresh) setRefreshing(true);
    try {
      const res = await apiRequest<DashboardData>('/dashboard');
      setBadges({
        surat_masuk_baru: res.badges.surat_masuk_baru ?? 0,
        surat_uks_aktif: res.badges.surat_uks_aktif ?? 0,
      });
      setRingkasan({
        surat_masuk_bulan_ini: res.ringkasan.surat_masuk_bulan_ini ?? 0,
        surat_keluar_bulan_ini: res.ringkasan.surat_keluar_bulan_ini ?? 0,
      });
    } catch {
      // Abaikan jika offline
    } finally {
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void loadStats(false);
    }, [loadStats])
  );

  return (
    <View style={styles.container}>
      <View style={[styles.appbar, { paddingTop: Math.max(insets.top + 8, 18) }]}>
        <Text style={styles.appbarTitle}>Administrasi Persuratan</Text>
        <Text style={styles.appbarSub}>
          Surat Masuk, Surat Keluar &amp; Surat Izin UKS
        </Text>
      </View>

      <ScrollView
        contentContainerStyle={styles.body}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => void loadStats(true)}
            colors={[COLORS.hijau800]}
          />
        }
      >
        <TouchableOpacity
          style={styles.moduleCard}
          onPress={() => navigation.navigate('SuratMasukList')}
          activeOpacity={0.8}
        >
          <View style={styles.iconBox}>
            <Mail size={24} color={COLORS.hijau800} strokeWidth={1.8} />
          </View>
          <View style={styles.cardBody}>
            <View style={styles.titleRow}>
              <Text style={styles.cardTitle}>Surat Masuk</Text>
              {badges.surat_masuk_baru > 0 ? (
                <View style={styles.badgeGold}>
                  <Text style={styles.badgeGoldText}>
                    {badges.surat_masuk_baru} Baru
                  </Text>
                </View>
              ) : null}
            </View>
            <Text style={styles.cardDesc}>
              Upload dokumen, disposisi &amp; kode verifikasi QR.
            </Text>
            <Text style={styles.cardMeta}>
              {ringkasan.surat_masuk_bulan_ini} surat bulan ini
            </Text>
          </View>
          <ChevronRight size={20} color={COLORS.tintaLembut} />
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.moduleCard}
          onPress={() => navigation.navigate('SuratKeluarList')}
          activeOpacity={0.8}
        >
          <View style={styles.iconBox}>
            <Send size={24} color={COLORS.hijau800} strokeWidth={1.8} />
          </View>
          <View style={styles.cardBody}>
            <Text style={styles.cardTitle}>Surat Keluar</Text>
            <Text style={styles.cardDesc}>
              Upload dokumen, nomor otomatis &amp; QR verifikasi footer.
            </Text>
            <Text style={styles.cardMeta}>
              {ringkasan.surat_keluar_bulan_ini} surat bulan ini
            </Text>
          </View>
          <ChevronRight size={20} color={COLORS.tintaLembut} />
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.moduleCard}
          onPress={() => navigation.navigate('SuratUks')}
          activeOpacity={0.8}
        >
          <View style={styles.iconBox}>
            <FilePlus2 size={24} color={COLORS.hijau800} strokeWidth={1.8} />
          </View>
          <View style={styles.cardBody}>
            <View style={styles.titleRow}>
              <Text style={styles.cardTitle}>Surat Izin UKS</Text>
              {badges.surat_uks_aktif > 0 ? (
                <View style={styles.badgeGreen}>
                  <Text style={styles.badgeGreenText}>
                    {badges.surat_uks_aktif} Izin
                  </Text>
                </View>
              ) : null}
            </View>
            <Text style={styles.cardDesc}>
              Stok blangko 4-digit, izin santri &amp; sinkron kas.
            </Text>
          </View>
          <ChevronRight size={20} color={COLORS.tintaLembut} />
        </TouchableOpacity>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingBottom: 16,
    paddingHorizontal: SPACING.md,
  },
  appbarTitle: { fontSize: 16.5, fontWeight: '800', color: COLORS.putih },
  appbarSub: { fontSize: 11.5, color: COLORS.hijau100, marginTop: 2 },
  body: { padding: SPACING.md, gap: SPACING.md },
  moduleCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 14,
  },
  iconBox: {
    width: 50,
    height: 50,
    borderRadius: 14,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'center',
    alignItems: 'center',
  },
  cardBody: { flex: 1 },
  titleRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  cardTitle: { fontSize: 14, fontWeight: '800', color: COLORS.tinta },
  cardDesc: {
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    marginTop: 3,
    lineHeight: 17,
  },
  cardMeta: {
    fontSize: 11.5,
    fontWeight: '700',
    color: COLORS.hijau800,
    marginTop: 5,
  },
  badgeGold: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  badgeGoldText: { color: COLORS.emas800, fontSize: 11, fontWeight: '800' },
  badgeGreen: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  badgeGreenText: { color: COLORS.hijau800, fontSize: 11, fontWeight: '800' },
});
