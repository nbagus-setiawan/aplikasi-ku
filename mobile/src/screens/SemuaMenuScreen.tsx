import React, { useCallback, useState } from 'react';
import {
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text } from '../components/Typography';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import {
  Archive,
  Bell,
  Calendar,
  CheckSquare,
  ChevronRight,
  ClipboardList,
  Database,
  FilePlus2,
  FileText,
  LayoutTemplate,
  Mail,
  Megaphone,
  MessageCircle,
  Send,
  Settings,
  UserCheck,
  Users,
  Wallet,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { DashboardData } from '../types/api';

interface MenuEntry {
  key: string;
  label: string;
  phase: string;
  perm?: string | string[];
  badge?: number;
  badgeTone?: 'gold' | 'green';
  icon: React.ReactNode;
  onPress?: () => void;
}

export function SemuaMenuScreen() {
  const navigation = useNavigation<any>();
  const { user, unreadBantuan } = useAuth();
  const [badges, setBadges] = useState({
    surat_masuk_baru: 0,
    surat_uks_aktif: 0,
    agenda_mendatang: 0,
    notifikasi_belum_dibaca: 0,
  });

  useFocusEffect(
    useCallback(() => {
      let active = true;
      void (async () => {
        try {
          const res = await apiRequest<DashboardData>('/dashboard');
          if (active && res.badges) {
            setBadges(res.badges);
          }
        } catch {
          // Abaikan error ringkas badge saat offline
        }
      })();
      return () => {
        active = false;
      };
    }, [])
  );

  const openModuleInfo = (label: string, phase: string) => {
    Alert.alert(
      label,
      `Modul ${label} sudah disiapkan pada daftar menu dan akan diimplementasikan penuh di ${phase}.`
    );
  };

  const isAdminSuper = user?.role === 'admin_super';
  const perms = user?.permissions ?? {};

  const canAccess = (perm?: string | string[]) => {
    if (isAdminSuper || !perm) return true;
    const list = Array.isArray(perm) ? perm : [perm];
    return list.some((p) => Boolean(perms[p]));
  };

  const groups: { title: string; items: MenuEntry[] }[] = [
    {
      title: 'MASTER DATA',
      items: [
        {
          key: 'santri',
          label: 'Data Santri',
          phase: 'Fase B',
          perm: ['santri', 'santri_read'],
          icon: <Users size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('SantriList'),
        },
        {
          key: 'pengurus',
          label: 'Data Pengurus',
          phase: 'Fase B',
          perm: ['pengurus', 'pengurus_read'],
          icon: <UserCheck size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('PengurusList'),
        },
      ],
    },
    {
      title: 'ADMINISTRASI SURAT',
      items: [
        {
          key: 'surat-masuk',
          label: 'Surat Masuk',
          phase: 'Fase C',
          perm: ['surat_masuk', 'surat_masuk_read'],
          badge: badges.surat_masuk_baru,
          badgeTone: 'gold',
          icon: <Mail size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('SuratMasukList'),
        },
        {
          key: 'surat-keluar',
          label: 'Surat Keluar & TTD Digital',
          phase: 'Fase C',
          perm: ['surat_keluar', 'surat_keluar_read'],
          icon: <Send size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('SuratKeluarList'),
        },
        {
          key: 'surat-uks',
          label: 'Surat Izin UKS',
          phase: 'Fase C',
          perm: ['surat_uks', 'surat_uks_read'],
          badge: badges.surat_uks_aktif,
          badgeTone: 'green',
          icon: <FilePlus2 size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('SuratUks'),
        },
        {
          key: 'uks-keuangan',
          label:
            user?.role === 'bendahara' || user?.role === 'ketua_umum'
              ? 'Persetujuan Keuangan UKS'
              : 'Keuangan & Stok UKS',
          phase: 'Fase M',
          perm: ['uks_keuangan', 'uks_keuangan_read', 'uks_keuangan_tinjau'],
          icon: <Wallet size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('UksKeuangan'),
        },
      ],
    },
    {
      title: 'AGENDA, ARSIP & KEGIATAN',
      items: [
        {
          key: 'agenda',
          label: 'Agenda Kegiatan',
          phase: 'Fase D',
          perm: ['agenda', 'agenda_read'],
          badge: badges.agenda_mendatang,
          badgeTone: 'gold',
          icon: <Calendar size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('Agenda'),
        },
        {
          key: 'arsip',
          label:
            user?.role === 'ketua_1' ||
            user?.role === 'ketua_2' ||
            user?.role === 'ketua_3'
              ? 'Arsip Foto Dokumentasi'
              : 'Arsip Dokumen & Lampiran',
          phase: 'Fase D',
          perm: 'arsip',
          icon: <Archive size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('ArsipList'),
        },
        {
          key: 'absensi-sholat',
          label: 'Absensi Korlap Sholat',
          phase: 'Fase E',
          perm: ['absensi_sholat', 'absensi_sholat_read'],
          icon: <CheckSquare size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('AbsensiSholatAdmin'),
        },
      ],
    },
    {
      title: 'KEUANGAN & PUBLIKASI',
      items: [
        {
          key: 'bendahara',
          label: 'Buku Kas',
          phase: 'Fase E',
          perm: ['bendahara', 'bendahara_read'],
          icon: <Wallet size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('BendaharaList'),
        },
        {
          key: 'laporan-keuangan',
          label: 'Laporan Keuangan (Laba Rugi & Neraca)',
          phase: 'Fase E',
          perm: ['bendahara', 'bendahara_read'],
          icon: <FileText size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('LaporanKeuangan'),
        },
        {
          key: 'editor-beranda',
          label: 'Editor Beranda',
          phase: 'Fase F',
          perm: 'editor_beranda',
          icon: <LayoutTemplate size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('EditorBeranda'),
        },
        {
          key: 'pengumuman',
          label: 'Warta Pengumuman',
          phase: 'Fase F',
          perm: 'pengumuman',
          icon: <Megaphone size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('PengumumanList'),
        },
      ],
    },
    {
      title: 'LAPORAN & ADMINISTRASI SISTEM',
      items: [
        {
          key: 'laporan-bulanan',
          label:
            user?.role === 'petugas_uks'
              ? 'Laporan Kegiatan UKS'
              : 'Laporan Bulanan (Wajib)',
          phase: 'Fase G',
          icon: <ClipboardList size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('LaporanBulanan'),
        },
        {
          key: 'laporan',
          label: 'Rekap Laporan (PDF)',
          phase: 'Fase F',
          perm: 'laporan_rekap',
          icon: <FileText size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('Laporan'),
        },
        ...(isAdminSuper
          ? [
              {
                key: 'kelola-pengguna',
                label: 'Kelola Pengguna (7 Peran)',
                phase: 'Fase G',
                icon: <Users size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
                onPress: () => navigation.navigate('KelolaPengguna'),
              },
              {
                key: 'bantuan-admin',
                label: 'Kotak Bantuan Masuk',
                phase: 'Fase G',
                badge: unreadBantuan,
                badgeTone: 'gold' as const,
                icon: <MessageCircle size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
                onPress: () => navigation.navigate('BantuanAdminThreads'),
              },
              {
                key: 'backup-db',
                label: 'Cadangan Database (.SQL)',
                phase: 'Fase G',
                icon: <Database size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
                onPress: () => navigation.navigate('BackupDatabase'),
              },
              {
                key: 'notifikasi',
                label: 'Notifikasi Panel',
                phase: 'Fase G',
                badge: badges.notifikasi_belum_dibaca,
                badgeTone: 'gold' as const,
                icon: <Bell size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
                onPress: () => navigation.navigate('Notifikasi'),
              },
            ]
          : [
              {
                key: 'bantuan-chat',
                label: 'Kotak Pesan',
                phase: 'Fase G',
                badge: unreadBantuan,
                badgeTone: 'gold' as const,
                icon: <MessageCircle size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
                onPress: () => navigation.navigate('BantuanAdminThreads'),
              },
            ]),
        {
          key: 'pengaturan-akun',
          label: 'Pengaturan Akun & Keamanan',
          phase: 'Fase G',
          icon: <Settings size={18} color={COLORS.hijau800} strokeWidth={1.8} />,
          onPress: () => navigation.navigate('Main', { screen: 'Pengaturan' }),
        },
      ],
    },
  ];

  const visibleGroups = groups
    .map((g) => ({ ...g, items: g.items.filter((item) => canAccess(item.perm)) }))
    .filter((g) => g.items.length > 0);

  const initialLetter = (user?.name?.trim()[0] || 'S').toUpperCase();

  return (
    <View style={styles.container}>
      <View style={styles.appbar}>
        <View style={styles.appbarRow}>
          <View>
            <Text style={styles.appbarTitle}>Semua Menu Aplikasi</Text>
            <Text style={styles.appbarSub}>
              {isAdminSuper
                ? 'Lengkap sesuai modul panel sekretariat'
                : 'Menu sesuai hak akses akun Anda'}
            </Text>
          </View>
          <TouchableOpacity
            style={styles.profileChip}
            onPress={() => navigation.navigate('Profil')}
            activeOpacity={0.8}
          >
            <View style={styles.avatar}>
              <Text style={styles.avatarText}>{initialLetter}</Text>
            </View>
            <Text style={styles.profileChipText}>Profil</Text>
          </TouchableOpacity>
        </View>
      </View>

      <ScrollView contentContainerStyle={styles.scrollBody}>
        {visibleGroups.map((group) => (
          <View key={group.title} style={styles.groupWrap}>
            <Text style={styles.groupLabel}>{group.title}</Text>
            <View style={styles.groupCard}>
              {group.items.map((item, idx) => (
                <TouchableOpacity
                  key={item.key}
                  style={[
                    styles.row,
                    idx === group.items.length - 1 && styles.rowLast,
                  ]}
                  onPress={() =>
                    item.onPress
                      ? item.onPress()
                      : openModuleInfo(item.label, item.phase)
                  }
                  activeOpacity={0.7}
                >
                  <View style={styles.rowLeft}>
                    <View style={styles.iconBox}>{item.icon}</View>
                    <Text style={styles.rowLabel}>{item.label}</Text>
                  </View>
                  <View style={styles.rowRight}>
                    {item.badge && item.badge > 0 ? (
                      <View
                        style={
                          item.badgeTone === 'gold'
                            ? styles.badgeGold
                            : styles.badgeGreen
                        }
                      >
                        <Text
                          style={
                            item.badgeTone === 'gold'
                              ? styles.badgeGoldText
                              : styles.badgeGreenText
                          }
                        >
                          {item.badge}
                        </Text>
                      </View>
                    ) : null}
                    <ChevronRight
                      size={18}
                      color={COLORS.tintaLembut}
                      strokeWidth={2}
                    />
                  </View>
                </TouchableOpacity>
              ))}
            </View>
          </View>
        ))}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
  },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingTop: 48,
    paddingBottom: 18,
    paddingHorizontal: SPACING.lg,
  },
  appbarRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  appbarTitle: {
    fontSize: 16.5,
    fontWeight: '800',
    color: COLORS.putih,
  },
  appbarSub: {
    fontSize: 11.5,
    color: COLORS.hijau100,
    marginTop: 2,
  },
  profileChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.25)',
    paddingVertical: 5,
    paddingLeft: 6,
    paddingRight: 12,
    borderRadius: RADIUS.full,
  },
  avatar: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: COLORS.emas400,
    justifyContent: 'center',
    alignItems: 'center',
  },
  avatarText: {
    color: COLORS.tinta,
    fontWeight: '800',
    fontSize: 11.5,
  },
  profileChipText: {
    color: COLORS.putih,
    fontSize: 11.5,
    fontWeight: '700',
  },
  scrollBody: {
    padding: SPACING.md,
    paddingBottom: SPACING.xxl,
  },
  groupWrap: {
    marginBottom: 18,
  },
  groupLabel: {
    fontSize: 10.5,
    fontWeight: '800',
    letterSpacing: 0.6,
    color: COLORS.tintaLembut,
    marginLeft: 4,
    marginBottom: 7,
  },
  groupCard: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: 16,
    paddingHorizontal: 14,
  },
  row: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#ebf1ec',
  },
  rowLast: {
    borderBottomWidth: 0,
  },
  rowLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    flex: 1,
    paddingRight: 8,
  },
  iconBox: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'center',
    alignItems: 'center',
  },
  rowLabel: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.tinta,
    flexShrink: 1,
  },
  rowRight: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  badgeGold: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  badgeGoldText: {
    color: COLORS.emas800,
    fontSize: 11,
    fontWeight: '800',
  },
  badgeGreen: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  badgeGreenText: {
    color: COLORS.hijau800,
    fontSize: 11,
    fontWeight: '800',
  },
});
