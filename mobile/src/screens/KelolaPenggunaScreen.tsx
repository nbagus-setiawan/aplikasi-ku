import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  KeyboardAvoidingView,
  Modal,
  Platform,
  RefreshControl,
  ScrollView,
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
  Check,
  ChevronDown,
  ChevronUp,
  Edit3,
  Eye,
  EyeOff,
  KeyRound,
  Plus,
  Power,
  Search,
  ShieldCheck,
  Trash2,
  UserCheck,
  Users,
  X,
} from 'lucide-react-native';
import { useAuth } from '../context/AuthContext';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  ManagedUsersResponse,
  PengurusOption,
  User,
  UserRole,
} from '../types/api';
import { Forbidden403View } from './Forbidden403Screen';

function inferRoleFromJabatan(
  jabatan: string,
  fallback: UserRole = 'ketua_1'
): UserRole {
  const j = jabatan.toLowerCase();
  if (j.includes('sekretaris') || j.includes('sekretariat') || j.includes('admin super')) {
    return 'admin_super';
  }
  if (j.includes('bendahara') || j.includes('keuangan')) {
    return 'bendahara';
  }
  if (j.includes('uks') || j.includes('kesehatan')) {
    return 'petugas_uks';
  }
  if (j.includes('ketua umum') || j.includes('pimpinan')) {
    return 'ketua_umum';
  }
  if (j.includes('ketua 1') || j.includes('ketua i')) {
    return 'ketua_1';
  }
  if (j.includes('ketua 2') || j.includes('ketua ii')) {
    return 'ketua_2';
  }
  if (j.includes('ketua 3') || j.includes('ketua iii')) {
    return 'ketua_3';
  }
  return fallback;
}

export function KelolaPenggunaScreen() {
  const navigation = useNavigation<any>();
  const insets = useSafeAreaInsets();
  const { user: currentUser } = useAuth();

  const [users, setUsers] = useState<User[]>([]);
  const [rolesOptions, setRolesOptions] = useState<{ key: UserRole; label: string }[]>([]);
  const [pengurusOptions, setPengurusOptions] = useState<PengurusOption[]>([]);
  const [jabatanOptions, setJabatanOptions] = useState<string[]>([]);

  const [stats, setStats] = useState({ total: 0, aktif: 0, nonaktif: 0 });
  const [search, setSearch] = useState('');
  const [appliedSearch, setAppliedSearch] = useState('');
  const [roleFilter, setRoleFilter] = useState<'' | UserRole>('');

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // Modal Tambah / Edit
  const [formVisible, setFormVisible] = useState(false);
  const [editingUser, setEditingUser] = useState<User | null>(null);
  const [fName, setFName] = useState('');
  const [fEmail, setFEmail] = useState('');
  const [fJabatan, setFJabatan] = useState('');
  const [fRole, setFRole] = useState<UserRole>('ketua_1');
  const [fPassword, setFPassword] = useState('');
  const [showFPassword, setShowFPassword] = useState(false);
  const [showNamaDropdown, setShowNamaDropdown] = useState(false);
  const [showJabatanDropdown, setShowJabatanDropdown] = useState(false);
  const [showRoleDropdown, setShowRoleDropdown] = useState(false);
  const [savingForm, setSavingForm] = useState(false);

  // Modal Reset Password
  const [resetTarget, setResetTarget] = useState<User | null>(null);
  const [newPass, setNewPass] = useState('');
  const [confirmPass, setConfirmPass] = useState('');
  const [showNewPass, setShowNewPass] = useState(false);
  const [showConfirmPass, setShowConfirmPass] = useState(false);
  const [savingReset, setSavingReset] = useState(false);

  const loadUsers = useCallback(
    async (isRefresh = false) => {
      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      try {
        const params = new URLSearchParams();
        params.set('per_page', '100');
        if (appliedSearch) params.set('q', appliedSearch);
        if (roleFilter) params.set('role', roleFilter);

        const res = await apiRequest<ManagedUsersResponse>(`/users?${params.toString()}`);
        setUsers(res.users);
        setStats(res.statistik);
        setRolesOptions(res.roles_options);
        setPengurusOptions(res.pengurus_options ?? []);
        setJabatanOptions(res.jabatan_options ?? []);
      } catch (err: any) {
        Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat daftar pengguna.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [appliedSearch, roleFilter]
  );

  useFocusEffect(
    useCallback(() => {
      if (currentUser?.role === 'admin_super') {
        void loadUsers(false);
      }
    }, [currentUser?.role, loadUsers])
  );

  useEffect(() => {
    const t = setTimeout(() => setAppliedSearch(search.trim()), 350);
    return () => clearTimeout(t);
  }, [search]);

  const filteredPengurus = useMemo(() => {
    const q = fName.trim().toLowerCase();
    if (!q) return pengurusOptions;
    return pengurusOptions.filter(
      (p) =>
        p.nama.toLowerCase().includes(q) ||
        p.jabatan.toLowerCase().includes(q)
    );
  }, [pengurusOptions, fName]);

  const combinedJabatanOptions = useMemo(() => {
    const set = new Set<string>(jabatanOptions);
    rolesOptions.forEach((r) => {
      if (!set.has(r.label)) {
        set.add(r.label);
      }
    });
    return Array.from(set);
  }, [jabatanOptions, rolesOptions]);

  const filteredJabatans = useMemo(() => {
    const q = fJabatan.trim().toLowerCase();
    if (!q) return combinedJabatanOptions;
    return combinedJabatanOptions.filter((j) => j.toLowerCase().includes(q));
  }, [combinedJabatanOptions, fJabatan]);

  if (currentUser?.role !== 'admin_super') {
    return (
      <Forbidden403View message="Manajemen Pengguna hanya dapat diakses oleh Admin Super (Sekretaris)." />
    );
  }

  const openForm = (u?: User) => {
    setShowNamaDropdown(false);
    setShowJabatanDropdown(false);
    setShowRoleDropdown(false);
    setShowFPassword(false);

    if (u) {
      setEditingUser(u);
      setFName(u.name);
      setFEmail(u.email);
      setFRole(u.role);
      setFJabatan(u.jabatan_tampil ?? u.role_label ?? '');
      setFPassword('');
    } else {
      const defaultJabatan = jabatanOptions[0] ?? 'Bendahara';
      setEditingUser(null);
      setFName('');
      setFEmail('');
      setFJabatan(defaultJabatan);
      setFRole(inferRoleFromJabatan(defaultJabatan, 'bendahara'));
      setFPassword('');
    }
    setFormVisible(true);
  };

  const handleSelectPengurus = (p: PengurusOption) => {
    setFName(p.nama);
    if (p.jabatan) {
      setFJabatan(p.jabatan);
      if (editingUser?.id !== currentUser.id) {
        setFRole((prev) => inferRoleFromJabatan(p.jabatan, prev));
      }
    }
    setShowNamaDropdown(false);
  };

  const handleSelectJabatan = (jabatan: string) => {
    setFJabatan(jabatan);
    if (editingUser?.id !== currentUser.id) {
      setFRole((prev) => inferRoleFromJabatan(jabatan, prev));
    }
    setShowJabatanDropdown(false);
  };

  const handleSaveForm = async () => {
    if (!fName.trim() || !fEmail.trim() || !fJabatan.trim()) {
      Alert.alert(
        'Data Belum Lengkap',
        'Nama lengkap, email, dan peran/jabatan pengurus wajib diisi.'
      );
      return;
    }
    if (!editingUser && fPassword.length < 8) {
      Alert.alert('Kata Sandi Pendek', 'Kata sandi awal minimal 8 karakter.');
      return;
    }

    setSavingForm(true);
    try {
      const res = await apiRequest<{ message: string }>(
        editingUser ? `/users/${editingUser.id}` : '/users',
        {
          method: editingUser ? 'PUT' : 'POST',
          body: editingUser
            ? {
                name: fName.trim(),
                email: fEmail.trim(),
                role: fRole,
                jabatan_tampil: fJabatan.trim() || null,
              }
            : {
                name: fName.trim(),
                email: fEmail.trim(),
                role: fRole,
                jabatan_tampil: fJabatan.trim() || null,
                password: fPassword,
              },
        }
      );
      Alert.alert('Berhasil', res.message);
      setFormVisible(false);
      void loadUsers(true);
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal menyimpan pengguna.'
      );
    } finally {
      setSavingForm(false);
    }
  };

  const handleToggleActive = (u: User) => {
    Alert.alert(
      u.is_active ? 'Nonaktifkan Akun?' : 'Aktifkan Akun?',
      `Yakin ingin ${u.is_active ? 'menonaktifkan' : 'mengaktifkan kembali'} akun ${u.name}?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Lanjutkan',
          onPress: () => {
            void (async () => {
              try {
                const res = await apiRequest<{ message: string }>(
                  `/users/${u.id}/toggle-active`,
                  { method: 'PATCH' }
                );
                Alert.alert('Berhasil', res.message);
                void loadUsers(true);
              } catch (err) {
                Alert.alert(
                  'Gagal',
                  err instanceof ApiError ? err.message : 'Operasi gagal.'
                );
              }
            })();
          },
        },
      ]
    );
  };

  const handleResetPass = async () => {
    if (!resetTarget) return;
    if (newPass.length < 8 || newPass !== confirmPass) {
      Alert.alert('Periksa Kata Sandi', 'Minimal 8 karakter dan konfirmasi harus sama.');
      return;
    }
    setSavingReset(true);
    try {
      const res = await apiRequest<{ message: string }>(
        `/users/${resetTarget.id}/reset-password`,
        {
          method: 'POST',
          body: { password: newPass, password_confirmation: confirmPass },
        }
      );
      Alert.alert('Berhasil', res.message);
      setResetTarget(null);
      setNewPass('');
      setConfirmPass('');
    } catch (err) {
      Alert.alert(
        'Gagal',
        err instanceof ApiError ? err.message : 'Gagal mereset kata sandi.'
      );
    } finally {
      setSavingReset(false);
    }
  };

  const handleDelete = (u: User) => {
    Alert.alert('Hapus Pengguna', `Yakin ingin menghapus akun ${u.name}?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              const res = await apiRequest<{ message: string }>(`/users/${u.id}`, {
                method: 'DELETE',
              });
              Alert.alert('Berhasil', res.message);
              void loadUsers(true);
            } catch (err) {
              Alert.alert(
                'Gagal',
                err instanceof ApiError ? err.message : 'Gagal menghapus pengguna.'
              );
            }
          })();
        },
      },
    ]);
  };

  return (
    <View style={styles.container}>
      <View
        style={[
          styles.appbar,
          { paddingTop: Math.max(insets.top + 8, 22) },
        ]}
      >
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Kelola Pengguna</Text>
          <Text style={styles.appbarSub}>
            {stats.total} akun • {stats.aktif} aktif • {stats.nonaktif} nonaktif
          </Text>
        </View>
      </View>

      <View style={styles.filterSection}>
        <View style={styles.searchBox}>
          <Search size={17} color={COLORS.tintaLembut} />
          <TextInput
            style={styles.searchInput}
            value={search}
            onChangeText={setSearch}
            placeholder="Cari nama, email, atau jabatan..."
            placeholderTextColor={COLORS.tintaLembut}
          />
          {search ? (
            <TouchableOpacity onPress={() => setSearch('')}>
              <X size={17} color={COLORS.tintaLembut} />
            </TouchableOpacity>
          ) : null}
        </View>

        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.chipsRow}
        >
          <TouchableOpacity
            style={[styles.chip, !roleFilter && styles.chipActive]}
            onPress={() => setRoleFilter('')}
          >
            <Text style={[styles.chipText, !roleFilter && styles.chipTextActive]}>
              Semua Akses
            </Text>
          </TouchableOpacity>
          {rolesOptions.map((r) => {
            const active = roleFilter === r.key;
            return (
              <TouchableOpacity
                key={r.key}
                style={[styles.chip, active && styles.chipActive]}
                onPress={() => setRoleFilter(active ? '' : r.key)}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {r.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {loading && users.length === 0 ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <FlatList
          data={users}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadUsers(true)}
              colors={[COLORS.hijau800]}
            />
          }
          renderItem={({ item }) => {
            const isSelf = item.id === currentUser.id;
            const peranTampil = item.jabatan_tampil || item.role_label;
            const showAksesTag =
              Boolean(item.jabatan_tampil) && item.jabatan_tampil !== item.role_label;

            return (
              <View style={styles.card}>
                <View style={styles.cardTop}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.name}>
                      {item.name} {isSelf ? '(Anda)' : ''}
                    </Text>
                    <Text style={styles.email}>{item.email}</Text>
                    <View style={styles.badgesRow}>
                      <View style={styles.rolePill}>
                        <Text style={styles.rolePillText}>{peranTampil}</Text>
                      </View>
                      {showAksesTag ? (
                        <View style={styles.accessPill}>
                          <Text style={styles.accessPillText}>
                            Akses: {item.role_label}
                          </Text>
                        </View>
                      ) : null}
                      <View
                        style={[
                          styles.statusPill,
                          {
                            backgroundColor: item.is_active
                              ? COLORS.hijau100
                              : COLORS.bahaya100,
                          },
                        ]}
                      >
                        <Text
                          style={[
                            styles.statusPillText,
                            { color: item.is_active ? COLORS.hijau800 : COLORS.bahaya },
                          ]}
                        >
                          {item.is_active ? 'Aktif' : 'Nonaktif'}
                        </Text>
                      </View>
                    </View>
                  </View>
                </View>

                <View style={styles.actionsBar}>
                  <TouchableOpacity
                    style={styles.actionBtn}
                    onPress={() => openForm(item)}
                  >
                    <Edit3 size={14} color={COLORS.hijau800} />
                    <Text style={styles.actionBtnText}>Ubah</Text>
                  </TouchableOpacity>

                  <TouchableOpacity
                    style={styles.actionBtn}
                    onPress={() => {
                      setResetTarget(item);
                      setNewPass('');
                      setConfirmPass('');
                      setShowNewPass(false);
                      setShowConfirmPass(false);
                    }}
                  >
                    <KeyRound size={14} color={COLORS.emas800} />
                    <Text style={[styles.actionBtnText, { color: COLORS.emas800 }]}>
                      Reset Sandi
                    </Text>
                  </TouchableOpacity>

                  {!isSelf ? (
                    <>
                      <TouchableOpacity
                        style={styles.actionBtn}
                        onPress={() => handleToggleActive(item)}
                      >
                        <Power size={14} color={COLORS.tintaLembut} />
                        <Text style={[styles.actionBtnText, { color: COLORS.tintaLembut }]}>
                          {item.is_active ? 'Bekukan' : 'Aktifkan'}
                        </Text>
                      </TouchableOpacity>

                      <TouchableOpacity
                        style={[styles.actionBtn, { backgroundColor: COLORS.bahaya100 }]}
                        onPress={() => handleDelete(item)}
                      >
                        <Trash2 size={14} color={COLORS.bahaya} />
                      </TouchableOpacity>
                    </>
                  ) : null}
                </View>
              </View>
            );
          }}
        />
      )}

      <TouchableOpacity
        style={styles.fab}
        onPress={() => openForm()}
        activeOpacity={0.85}
      >
        <Plus size={24} color={COLORS.putih} strokeWidth={2.3} />
      </TouchableOpacity>

      {/* Modal Tambah / Edit Pengguna */}
      <Modal
        visible={formVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setFormVisible(false)}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <ScrollView
            contentContainerStyle={styles.modalScrollCenter}
            keyboardShouldPersistTaps="handled"
          >
            <View style={styles.modalCard}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>
                  {editingUser ? 'Ubah Pengguna' : 'Tambah Pengguna Baru'}
                </Text>
                <TouchableOpacity onPress={() => setFormVisible(false)}>
                  <X size={20} color={COLORS.tintaLembut} />
                </TouchableOpacity>
              </View>

              {/* Nama Lengkap: Ketik + Dropdown Pengurus */}
              <View style={styles.labelRow}>
                <Text style={styles.label}>Nama Lengkap (Ketik atau Pilih Pengurus) *</Text>
              </View>
              <View style={styles.comboBox}>
                <Users size={16} color={COLORS.hijau800} />
                <TextInput
                  style={styles.comboInput}
                  value={fName}
                  onChangeText={(txt) => {
                    setFName(txt);
                    setShowNamaDropdown(true);
                  }}
                  onFocus={() => {
                    setShowNamaDropdown(true);
                    setShowJabatanDropdown(false);
                    setShowRoleDropdown(false);
                  }}
                  placeholder="Ketik nama atau pilih dari pengurus..."
                  placeholderTextColor={COLORS.tintaLembut}
                />
                {fName ? (
                  <TouchableOpacity
                    onPress={() => setFName('')}
                    hitSlop={{ top: 6, bottom: 6, left: 6, right: 6 }}
                  >
                    <X size={16} color={COLORS.tintaLembut} />
                  </TouchableOpacity>
                ) : null}
                <TouchableOpacity
                  style={styles.dropToggleBtn}
                  onPress={() => {
                    setShowNamaDropdown((v) => !v);
                    setShowJabatanDropdown(false);
                    setShowRoleDropdown(false);
                  }}
                >
                  {showNamaDropdown ? (
                    <ChevronUp size={18} color={COLORS.hijau800} />
                  ) : (
                    <ChevronDown size={18} color={COLORS.hijau800} />
                  )}
                </TouchableOpacity>
              </View>

              {showNamaDropdown ? (
                <View style={styles.dropdownBox}>
                  <ScrollView
                    style={styles.dropdownScroll}
                    nestedScrollEnabled
                    keyboardShouldPersistTaps="handled"
                  >
                    {filteredPengurus.length === 0 ? (
                      <Text style={styles.dropdownEmpty}>
                        Tidak ada pengurus cocok. Nama tetap bisa diketik bebas.
                      </Text>
                    ) : (
                      filteredPengurus.map((p) => {
                        const selected = fName.trim() === p.nama;
                        return (
                          <TouchableOpacity
                            key={p.id}
                            style={[
                              styles.dropdownItem,
                              selected && styles.dropdownItemActive,
                            ]}
                            onPress={() => handleSelectPengurus(p)}
                          >
                            <View style={{ flex: 1 }}>
                              <Text style={styles.dropdownItemTitle}>{p.nama}</Text>
                              <Text style={styles.dropdownItemSub}>
                                {p.jabatan}
                                {!p.is_aktif ? ' (Nonaktif)' : ''}
                              </Text>
                            </View>
                            {selected ? (
                              <Check size={16} color={COLORS.hijau800} />
                            ) : null}
                          </TouchableOpacity>
                        );
                      })
                    )}
                  </ScrollView>
                </View>
              ) : null}

              <Text style={styles.label}>Alamat Email Login *</Text>
              <TextInput
                style={styles.input}
                value={fEmail}
                onChangeText={setFEmail}
                placeholder="email@alfalahputra.com"
                placeholderTextColor={COLORS.tintaLembut}
                autoCapitalize="none"
                keyboardType="email-address"
              />

              {/* Peran dari Jabatan Pengurus (Dropdown + Ketik) */}
              <Text style={styles.label}>Peran / Jabatan Pengurus *</Text>
              <View style={styles.comboBox}>
                <TextInput
                  style={styles.comboInput}
                  value={fJabatan}
                  onChangeText={(txt) => {
                    setFJabatan(txt);
                    setShowJabatanDropdown(true);
                    setShowRoleDropdown(false);
                  }}
                  onFocus={() => {
                    setShowJabatanDropdown(true);
                    setShowNamaDropdown(false);
                    setShowRoleDropdown(false);
                  }}
                  placeholder="Pilih jabatan pengurus atau ketik peran..."
                  placeholderTextColor={COLORS.tintaLembut}
                />
                {fJabatan ? (
                  <TouchableOpacity
                    onPress={() => setFJabatan('')}
                    hitSlop={{ top: 6, bottom: 6, left: 6, right: 6 }}
                  >
                    <X size={16} color={COLORS.tintaLembut} />
                  </TouchableOpacity>
                ) : null}
                <TouchableOpacity
                  style={styles.dropToggleBtn}
                  onPress={() => {
                    setShowJabatanDropdown((v) => !v);
                    setShowNamaDropdown(false);
                    setShowRoleDropdown(false);
                  }}
                >
                  {showJabatanDropdown ? (
                    <ChevronUp size={18} color={COLORS.hijau800} />
                  ) : (
                    <ChevronDown size={18} color={COLORS.hijau800} />
                  )}
                </TouchableOpacity>
              </View>

              {showJabatanDropdown ? (
                <View style={styles.dropdownBox}>
                  <ScrollView
                    style={styles.dropdownScroll}
                    nestedScrollEnabled
                    keyboardShouldPersistTaps="handled"
                  >
                    {filteredJabatans.length === 0 ? (
                      <Text style={styles.dropdownEmpty}>
                        Jabatan tidak ditemukan di daftar Pengurus. Anda tetap bisa mengetik manual.
                      </Text>
                    ) : (
                      filteredJabatans.map((jab) => {
                        const selected = fJabatan.trim() === jab;
                        const isFromPengurus = jabatanOptions.includes(jab);
                        return (
                          <TouchableOpacity
                            key={jab}
                            style={[
                              styles.dropdownItem,
                              selected && styles.dropdownItemActive,
                            ]}
                            onPress={() => handleSelectJabatan(jab)}
                          >
                            <View style={{ flex: 1 }}>
                              <Text style={styles.dropdownItemTitle}>{jab}</Text>
                              <Text style={styles.dropdownItemSub}>
                                {isFromPengurus
                                  ? 'Diambil dari Jabatan Pengurus'
                                  : 'Jabatan Standar Sistem'}
                              </Text>
                            </View>
                            {selected ? (
                              <Check size={16} color={COLORS.hijau800} />
                            ) : null}
                          </TouchableOpacity>
                        );
                      })
                    )}
                  </ScrollView>
                </View>
              ) : null}

              {/* Tingkat Hak Akses Sistem (Dropdown) */}
              <Text style={styles.label}>Tingkat Hak Akses Menu Sistem *</Text>
              <TouchableOpacity
                style={styles.comboBox}
                activeOpacity={0.8}
                onPress={() => {
                  setShowRoleDropdown((v) => !v);
                  setShowNamaDropdown(false);
                  setShowJabatanDropdown(false);
                }}
              >
                <ShieldCheck size={16} color={COLORS.hijau800} />
                <Text style={styles.dropdownValueText} numberOfLines={1}>
                  {rolesOptions.find((r) => r.key === fRole)?.label ?? fRole}
                </Text>
                <View style={styles.dropToggleBtn}>
                  {showRoleDropdown ? (
                    <ChevronUp size={18} color={COLORS.hijau800} />
                  ) : (
                    <ChevronDown size={18} color={COLORS.hijau800} />
                  )}
                </View>
              </TouchableOpacity>

              {showRoleDropdown ? (
                <View style={styles.dropdownBox}>
                  <ScrollView
                    style={styles.dropdownScroll}
                    nestedScrollEnabled
                    keyboardShouldPersistTaps="handled"
                  >
                    {rolesOptions.map((r) => {
                      const selected = fRole === r.key;
                      return (
                        <TouchableOpacity
                          key={r.key}
                          style={[
                            styles.dropdownItem,
                            selected && styles.dropdownItemActive,
                          ]}
                          onPress={() => {
                            setFRole(r.key);
                            setShowRoleDropdown(false);
                          }}
                        >
                          <View style={{ flex: 1 }}>
                            <Text style={styles.dropdownItemTitle}>{r.label}</Text>
                            <Text style={styles.dropdownItemSub}>
                              {r.key === 'admin_super'
                                ? 'Akses penuh seluruh modul & pengaturan'
                                : 'Akses akun pengurus & laporan bulanan'}
                            </Text>
                          </View>
                          {selected ? (
                            <Check size={16} color={COLORS.hijau800} />
                          ) : null}
                        </TouchableOpacity>
                      );
                    })}
                  </ScrollView>
                </View>
              ) : null}

              {!editingUser ? (
                <>
                  <Text style={styles.label}>Kata Sandi Awal (min. 8 karakter) *</Text>
                  <View style={styles.comboBox}>
                    <TextInput
                      style={styles.comboInput}
                      value={fPassword}
                      onChangeText={setFPassword}
                      secureTextEntry={!showFPassword}
                      placeholder="Masukkan kata sandi awal"
                      placeholderTextColor={COLORS.tintaLembut}
                      autoCapitalize="none"
                    />
                    <TouchableOpacity
                      style={styles.dropToggleBtn}
                      onPress={() => setShowFPassword((v) => !v)}
                    >
                      {showFPassword ? (
                        <EyeOff size={18} color={COLORS.tintaLembut} />
                      ) : (
                        <Eye size={18} color={COLORS.tintaLembut} />
                      )}
                    </TouchableOpacity>
                  </View>
                </>
              ) : null}

              <TouchableOpacity
                style={styles.primaryBtn}
                onPress={() => void handleSaveForm()}
                disabled={savingForm}
              >
                {savingForm ? (
                  <ActivityIndicator color={COLORS.putih} />
                ) : (
                  <>
                    <UserCheck size={18} color={COLORS.putih} />
                    <Text style={styles.primaryBtnText}>Simpan Akun</Text>
                  </>
                )}
              </TouchableOpacity>
            </View>
          </ScrollView>
        </KeyboardAvoidingView>
      </Modal>

      {/* Modal Reset Password */}
      <Modal
        visible={Boolean(resetTarget)}
        transparent
        animationType="fade"
        onRequestClose={() => setResetTarget(null)}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>Reset Sandi: {resetTarget?.name}</Text>
              <TouchableOpacity onPress={() => setResetTarget(null)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <View style={styles.comboBox}>
              <TextInput
                style={styles.comboInput}
                value={newPass}
                onChangeText={setNewPass}
                secureTextEntry={!showNewPass}
                placeholder="Kata sandi baru (min. 8 karakter)"
                placeholderTextColor={COLORS.tintaLembut}
                autoCapitalize="none"
              />
              <TouchableOpacity
                style={styles.dropToggleBtn}
                onPress={() => setShowNewPass((v) => !v)}
              >
                {showNewPass ? (
                  <EyeOff size={18} color={COLORS.tintaLembut} />
                ) : (
                  <Eye size={18} color={COLORS.tintaLembut} />
                )}
              </TouchableOpacity>
            </View>

            <View style={styles.comboBox}>
              <TextInput
                style={styles.comboInput}
                value={confirmPass}
                onChangeText={setConfirmPass}
                secureTextEntry={!showConfirmPass}
                placeholder="Ulangi kata sandi baru"
                placeholderTextColor={COLORS.tintaLembut}
                autoCapitalize="none"
              />
              <TouchableOpacity
                style={styles.dropToggleBtn}
                onPress={() => setShowConfirmPass((v) => !v)}
              >
                {showConfirmPass ? (
                  <EyeOff size={18} color={COLORS.tintaLembut} />
                ) : (
                  <Eye size={18} color={COLORS.tintaLembut} />
                )}
              </TouchableOpacity>
            </View>

            <TouchableOpacity
              style={styles.primaryBtn}
              onPress={() => void handleResetPass()}
              disabled={savingReset}
            >
              {savingReset ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <Text style={styles.primaryBtnText}>Reset Kata Sandi</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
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
  appbarTitle: { color: COLORS.putih, fontSize: 16, fontWeight: '800' },
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11.5, marginTop: 2 },
  filterSection: {
    backgroundColor: COLORS.putih,
    paddingHorizontal: SPACING.md,
    paddingTop: SPACING.sm,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.garis,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.garis,
    paddingHorizontal: 10,
    height: 42,
  },
  searchInput: { flex: 1, fontSize: 12.5, color: COLORS.tinta },
  chipsRow: { gap: 8, paddingVertical: 10 },
  chip: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  chipActive: { backgroundColor: COLORS.hijau800, borderColor: COLORS.hijau800 },
  chipText: { fontSize: 11.5, fontWeight: '700', color: COLORS.tintaLembut },
  chipTextActive: { color: COLORS.putih },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  listContent: { padding: SPACING.md, paddingBottom: 96, gap: 10 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 10,
  },
  cardTop: { flexDirection: 'row', justifyContent: 'space-between', gap: 8 },
  name: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  email: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
  badgesRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginTop: 6 },
  rolePill: {
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  rolePillText: { fontSize: 11, fontWeight: '800', color: COLORS.emas800 },
  accessPill: {
    backgroundColor: '#f1f5f9',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  accessPillText: { fontSize: 10.5, fontWeight: '700', color: COLORS.tintaLembut },
  statusPill: { paddingHorizontal: 9, paddingVertical: 3, borderRadius: RADIUS.full },
  statusPillText: { fontSize: 11, fontWeight: '800' },
  actionsBar: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  actionBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.hijau50,
  },
  actionBtnText: { fontSize: 11.5, fontWeight: '700', color: COLORS.hijau800 },
  fab: {
    position: 'absolute',
    right: 20,
    bottom: 24,
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: COLORS.hijau800,
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 5,
    shadowColor: '#000',
    shadowOpacity: 0.22,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 },
  },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.45)',
    justifyContent: 'center',
    padding: SPACING.md,
  },
  modalScrollCenter: { flexGrow: 1, justifyContent: 'center' },
  modalCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 9,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  modalTitle: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta },
  labelRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  label: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta, marginTop: 2 },
  input: {
    height: 44,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingHorizontal: 12,
    fontSize: 12.5,
    color: COLORS.tinta,
  },
  comboBox: {
    height: 44,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.inputBorder,
    backgroundColor: COLORS.hijau50,
    paddingLeft: 10,
    paddingRight: 6,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  comboInput: {
    flex: 1,
    fontSize: 12.5,
    color: COLORS.tinta,
    paddingVertical: 0,
  },
  dropToggleBtn: {
    padding: 5,
    justifyContent: 'center',
    alignItems: 'center',
  },
  dropdownBox: {
    maxHeight: 175,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.hijau300,
    backgroundColor: COLORS.putih,
    overflow: 'hidden',
  },
  dropdownScroll: {
    maxHeight: 175,
  },
  dropdownItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.hijau50,
  },
  dropdownItemActive: {
    backgroundColor: COLORS.hijau50,
  },
  dropdownItemTitle: {
    fontSize: 12,
    fontWeight: '700',
    color: COLORS.tinta,
  },
  dropdownItemSub: {
    fontSize: 11,
    color: COLORS.tintaLembut,
    marginTop: 1,
  },
  dropdownEmpty: {
    padding: 12,
    fontSize: 11.5,
    color: COLORS.tintaLembut,
    textAlign: 'center',
  },
  dropdownValueText: {
    flex: 1,
    fontSize: 12.5,
    fontWeight: '600',
    color: COLORS.tinta,
  },
  primaryBtn: {
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginTop: 4,
  },
  primaryBtnText: { color: COLORS.putih, fontSize: 13, fontWeight: '800' },
});
