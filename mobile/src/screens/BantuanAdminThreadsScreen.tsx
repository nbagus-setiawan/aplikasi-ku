import React, { useCallback, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  RefreshControl,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  ArrowLeft,
  ChevronRight,
  MessageCircle,
  Search,
  User as UserIcon,
  X,
} from 'lucide-react-native';
import { apiRequest } from '../services/apiClient';
import { COLORS, SPACING } from '../theme/tokens';
import { BantuanThreadItem } from '../types/api';

type ContactItem = BantuanThreadItem & { is_online?: boolean };

export function BantuanAdminThreadsScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const [threads, setThreads] = useState<ContactItem[]>([]);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const loadThreads = useCallback(async (isRefresh = false) => {
    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    try {
      const res = await apiRequest<{ threads: ContactItem[] }>('/pesan/kontak');
      setThreads(res.threads);
    } catch (err: any) {
      Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat daftar kontak.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      void loadThreads(false);
    }, [loadThreads])
  );

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return threads;
    return threads.filter(
      (t) =>
        t.name.toLowerCase().includes(q) ||
        t.role_label.toLowerCase().includes(q)
    );
  }, [search, threads]);

  return (
    <View style={styles.container}>
      <View
        style={[
          styles.appbar,
          { paddingTop: Math.max(insets.top + 10, 44) },
        ]}
      >
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Kotak Pesan</Text>
          <Text style={styles.appbarSub}>
            Pilih pengguna untuk langsung berkirim pesan
          </Text>
        </View>
      </View>

      <View style={styles.searchWrap}>
        <View style={styles.searchBox}>
          <Search size={15} color={COLORS.tintaLembut} strokeWidth={2} />
          <TextInput
            style={styles.searchInput}
            value={search}
            onChangeText={setSearch}
            placeholder="Cari nama atau jabatan..."
            placeholderTextColor={COLORS.tintaLembut}
          />
          {search ? (
            <TouchableOpacity onPress={() => setSearch('')} style={styles.clearBtn}>
              <X size={13} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          ) : null}
        </View>
      </View>

      {loading && threads.length === 0 ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <FlatList
          data={filtered}
          keyExtractor={(item) => String(item.user_id)}
          contentContainerStyle={
            filtered.length === 0 ? styles.emptyContainer : styles.listContent
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadThreads(true)}
              colors={[COLORS.hijau800]}
            />
          }
          ListEmptyComponent={
            <View style={styles.emptyBox}>
              <MessageCircle size={32} color={COLORS.hijau800} />
              <Text style={styles.emptyTitle}>Pengguna Tidak Ditemukan</Text>
              <Text style={styles.emptyDesc}>
                Belum ada pengguna aktif lain yang tersedia untuk dihubungi.
              </Text>
            </View>
          }
          renderItem={({ item }) => (
            <TouchableOpacity
              style={styles.card}
              onPress={() =>
                navigation.navigate('BantuanChat', {
                  peerUserId: item.user_id,
                  targetName: item.name,
                  targetRole: item.role_label,
                })
              }
              activeOpacity={0.75}
            >
              <View style={styles.avatarWrap}>
                {item.foto_url ? (
                  <Image source={{ uri: item.foto_url }} style={styles.avatarImg} />
                ) : (
                  <View style={styles.avatarBox}>
                    <UserIcon size={20} color={COLORS.hijau800} />
                  </View>
                )}
                {item.is_online ? <View style={styles.onlineDot} /> : null}
              </View>

              <View style={{ flex: 1, gap: 2 }}>
                <View style={styles.topRow}>
                  <Text style={styles.name} numberOfLines={1}>
                    {item.name}
                  </Text>
                  {item.last_time_formatted ? (
                    <Text style={styles.time}>{item.last_time_formatted}</Text>
                  ) : null}
                </View>
                <Text style={styles.role}>{item.role_label}</Text>
                <Text style={styles.lastMsg} numberOfLines={1}>
                  {item.last_message || 'Ketuk untuk mulai berkirim pesan'}
                </Text>
              </View>

              {item.unread_count > 0 ? (
                <View style={styles.badge}>
                  <Text style={styles.badgeText}>{item.unread_count}</Text>
                </View>
              ) : null}
              <ChevronRight size={17} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          )}
        />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingBottom: 16,
    paddingHorizontal: SPACING.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  iconBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(255,255,255,0.14)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  appbarTitle: { color: COLORS.putih, fontSize: 16.5, fontWeight: '800' },
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11, marginTop: 2 },
  searchWrap: {
    paddingHorizontal: SPACING.md,
    paddingTop: 12,
    paddingBottom: 4,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    height: 42,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 14,
    paddingHorizontal: 12,
  },
  searchInput: { flex: 1, fontSize: 13, color: COLORS.tinta },
  clearBtn: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
  },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  listContent: { padding: SPACING.md, gap: 10, paddingBottom: 32 },
  emptyContainer: { flexGrow: 1, justifyContent: 'center', padding: SPACING.xl },
  emptyBox: { alignItems: 'center', gap: 8 },
  emptyTitle: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta },
  emptyDesc: {
    fontSize: 12,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    lineHeight: 18,
  },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 16,
    padding: 13,
  },
  avatarWrap: { position: 'relative' },
  avatarImg: {
    width: 46,
    height: 46,
    borderRadius: 23,
    borderWidth: 1.5,
    borderColor: COLORS.emas400,
    backgroundColor: COLORS.hijau100,
  },
  avatarBox: {
    width: 46,
    height: 46,
    borderRadius: 23,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  onlineDot: {
    position: 'absolute',
    right: 0,
    bottom: 0,
    width: 12,
    height: 12,
    borderRadius: 6,
    backgroundColor: '#16a34a',
    borderWidth: 2,
    borderColor: COLORS.putih,
  },
  topRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 6 },
  name: { flex: 1, fontSize: 14, fontWeight: '800', color: COLORS.tinta },
  time: { fontSize: 10.5, color: COLORS.tintaLembut },
  role: { fontSize: 11, fontWeight: '700', color: COLORS.hijau800 },
  lastMsg: { fontSize: 12, color: COLORS.tintaLembut },
  badge: {
    backgroundColor: COLORS.bahaya,
    minWidth: 22,
    height: 22,
    borderRadius: 11,
    paddingHorizontal: 6,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badgeText: { color: COLORS.putih, fontSize: 10.5, fontWeight: '800' },
});
