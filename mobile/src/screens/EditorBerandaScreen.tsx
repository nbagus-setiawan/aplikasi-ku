import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Modal,
  RefreshControl,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';
import { Text, TextInput } from '../components/Typography';
import { useNavigation } from '@react-navigation/native';
import {
  ArrowDown,
  ArrowLeft,
  ArrowUp,
  Edit3,
  Globe,
  History,
  RotateCcw,
  Save,
  X,
} from 'lucide-react-native';
import { ApiError, apiRequest } from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import {
  HalamanBerandaResponse,
  HalamanBlock,
  HalamanBlockType,
  HalamanRevisiItem,
} from '../types/api';

const BLOCK_LABELS: Record<HalamanBlockType, string> = {
  hero: 'Hero Banner Utama',
  profil: 'Profil & Visi Misi',
  statistik: 'Statistik Pondok',
  program: 'Program Pendidikan',
  pengumuman: 'Warta Pengumuman',
  kontak: 'Kontak & Lokasi',
};

const FIELD_LABELS: Record<string, string> = {
  badge: 'Lencana / Badge',
  judul: 'Judul Blok',
  subjudul: 'Subjudul / Deskripsi Singkat',
  cta_text: 'Teks Tombol Utama',
  cta_url: 'Tautan Tombol Utama',
  cta_secondary_text: 'Teks Tombol Kedua',
  cta_secondary_url: 'Tautan Tombol Kedua',
  kutipan: 'Kutipan Masyayikh',
  deskripsi: 'Deskripsi Lengkap',
  visi: 'Visi',
  misi: 'Misi',
  limit: 'Jumlah Pengumuman Tampil',
  item_1_judul: 'Program 1 - Judul',
  item_1_desk: 'Program 1 - Keterangan',
  item_2_judul: 'Program 2 - Judul',
  item_2_desk: 'Program 2 - Keterangan',
  item_3_judul: 'Program 3 - Judul',
  item_3_desk: 'Program 3 - Keterangan',
  alamat: 'Alamat Pondok',
  telepon: 'Telepon / WA',
  email: 'Email',
  jam_layanan: 'Jam Layanan',
};

export function EditorBerandaScreen() {
  const navigation = useNavigation<any>();
  const [halamanId, setHalamanId] = useState<number | null>(null);
  const [judul, setJudul] = useState('Beranda Utama');
  const [status, setStatus] = useState<'draft' | 'terbit'>('terbit');
  const [publishedAt, setPublishedAt] = useState<string | null>(null);
  const [blocks, setBlocks] = useState<HalamanBlock[]>([]);
  const [revisis, setRevisis] = useState<HalamanRevisiItem[]>([]);
  const [catatanRevisi, setCatatanRevisi] = useState('');

  const [editingIndex, setEditingIndex] = useState<number | null>(null);
  const [draftBlockData, setDraftBlockData] = useState<Record<string, string>>({});

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [saving, setSaving] = useState(false);

  const loadBeranda = useCallback(async (isRefresh = false) => {
    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    try {
      const res = await apiRequest<HalamanBerandaResponse>('/halaman/beranda');
      setHalamanId(res.halaman.id);
      setJudul(res.halaman.judul);
      setStatus(res.halaman.status);
      setPublishedAt(res.halaman.published_at_formatted);
      setBlocks(res.halaman.blocks);
      setRevisis(res.revisis);
    } catch (err: any) {
      Alert.alert('Gagal Memuat', err?.message || 'Gagal memuat editor beranda.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    void loadBeranda(false);
  }, [loadBeranda]);

  const moveBlock = (index: number, delta: -1 | 1) => {
    const target = index + delta;
    if (target < 0 || target >= blocks.length) return;
    setBlocks((prev) => {
      const next = [...prev];
      const temp = next[index];
      next[index] = next[target];
      next[target] = temp;
      return next;
    });
  };

  const openBlockModal = (index: number) => {
    setEditingIndex(index);
    setDraftBlockData({ ...blocks[index].data });
  };

  const applyBlockEdit = () => {
    if (editingIndex === null) return;
    setBlocks((prev) =>
      prev.map((b, idx) => (idx === editingIndex ? { ...b, data: draftBlockData } : b))
    );
    setEditingIndex(null);
  };

  const handleSave = async (targetStatus: 'draft' | 'terbit') => {
    if (!judul.trim() || blocks.length === 0) {
      Alert.alert('Data Belum Lengkap', 'Judul beranda dan minimal 1 blok wajib ada.');
      return;
    }

    setSaving(true);
    try {
      const res = await apiRequest<{
        message: string;
        halaman: HalamanBerandaResponse['halaman'];
        revisis: HalamanRevisiItem[];
      }>('/halaman/beranda', {
        method: 'POST',
        body: {
          judul: judul.trim(),
          status: targetStatus,
          blocks,
          catatan_revisi: catatanRevisi.trim() || undefined,
        },
      });
      setStatus(res.halaman.status);
      setPublishedAt(res.halaman.published_at_formatted);
      setBlocks(res.halaman.blocks);
      setRevisis(res.revisis);
      setCatatanRevisi('');
      Alert.alert('Berhasil', res.message);
    } catch (err) {
      Alert.alert(
        'Gagal Menyimpan',
        err instanceof ApiError ? err.message : 'Gagal menyimpan beranda.'
      );
    } finally {
      setSaving(false);
    }
  };

  const handleRestoreRevisi = (rev: HalamanRevisiItem) => {
    if (!halamanId) return;
    Alert.alert(
      'Pulihkan Revisi?',
      `Pulihkan susunan blok dari revisi tanggal ${rev.created_at_formatted} (${rev.catatan})?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Ya, Pulihkan',
          onPress: () => {
            void (async () => {
              setSaving(true);
              try {
                const res = await apiRequest<{
                  message: string;
                  halaman: HalamanBerandaResponse['halaman'];
                  revisis: HalamanRevisiItem[];
                }>(`/halaman/${halamanId}/revisi/${rev.id}/pulihkan`, {
                  method: 'POST',
                });
                setBlocks(res.halaman.blocks);
                setRevisis(res.revisis);
                Alert.alert('Berhasil', res.message);
              } catch (err) {
                Alert.alert(
                  'Gagal',
                  err instanceof ApiError ? err.message : 'Gagal memulihkan revisi.'
                );
              } finally {
                setSaving(false);
              }
            })();
          },
        },
      ]
    );
  };

  return (
    <View style={styles.container}>
      <View style={styles.appbar}>
        <TouchableOpacity style={styles.iconBtn} onPress={() => navigation.goBack()}>
          <ArrowLeft size={20} color={COLORS.putih} strokeWidth={2} />
        </TouchableOpacity>
        <View style={{ flex: 1 }}>
          <Text style={styles.appbarTitle}>Editor Beranda</Text>
          <Text style={styles.appbarSub}>
            Status: {status === 'terbit' ? 'Terbit Publik' : 'Draf'}
            {publishedAt ? ` • ${publishedAt}` : ''}
          </Text>
        </View>
      </View>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={COLORS.hijau800} />
        </View>
      ) : (
        <ScrollView
          contentContainerStyle={styles.content}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => void loadBeranda(true)}
              colors={[COLORS.hijau800]}
            />
          }
        >
          <View style={styles.card}>
            <Text style={styles.label}>Judul Halaman</Text>
            <TextInput
              style={styles.input}
              value={judul}
              onChangeText={setJudul}
              placeholder="Beranda Utama"
            />
            <Text style={styles.label}>Catatan Perubahan (opsional)</Text>
            <TextInput
              style={styles.input}
              value={catatanRevisi}
              onChangeText={setCatatanRevisi}
              placeholder="Contoh: Pembaruan teks sambutan..."
            />
          </View>

          <Text style={styles.sectionHeading}>
            Susunan Blok Beranda ({blocks.length})
          </Text>

          {blocks.map((block, index) => (
            <View key={block.id || index} style={styles.blockCard}>
              <View style={styles.blockTop}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.blockType}>
                    {index + 1}. {BLOCK_LABELS[block.type] || block.type}
                  </Text>
                  <Text style={styles.blockPreview} numberOfLines={2}>
                    {block.data?.judul || block.data?.subjudul || 'Ketuk ubah untuk mengisi konten blok'}
                  </Text>
                </View>

                <View style={styles.blockActions}>
                  <TouchableOpacity
                    style={[styles.orderBtn, index === 0 && styles.orderBtnDisabled]}
                    disabled={index === 0}
                    onPress={() => moveBlock(index, -1)}
                  >
                    <ArrowUp size={15} color={COLORS.hijau800} />
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={[
                      styles.orderBtn,
                      index === blocks.length - 1 && styles.orderBtnDisabled,
                    ]}
                    disabled={index === blocks.length - 1}
                    onPress={() => moveBlock(index, 1)}
                  >
                    <ArrowDown size={15} color={COLORS.hijau800} />
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={styles.editBlockBtn}
                    onPress={() => openBlockModal(index)}
                  >
                    <Edit3 size={15} color={COLORS.putih} />
                    <Text style={styles.editBlockText}>Ubah</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </View>
          ))}

          <View style={styles.actionRow}>
            <TouchableOpacity
              style={styles.draftBtn}
              onPress={() => void handleSave('draft')}
              disabled={saving}
            >
              <Save size={17} color={COLORS.hijau800} />
              <Text style={styles.draftBtnText}>Simpan Draf</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.publishBtn}
              onPress={() => void handleSave('terbit')}
              disabled={saving}
            >
              {saving ? (
                <ActivityIndicator color={COLORS.putih} />
              ) : (
                <>
                  <Globe size={17} color={COLORS.putih} />
                  <Text style={styles.publishBtnText}>Terbitkan</Text>
                </>
              )}
            </TouchableOpacity>
          </View>

          <View style={styles.card}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
              <History size={17} color={COLORS.hijau800} />
              <Text style={styles.sectionHeading}>Riwayat Revisi ({revisis.length})</Text>
            </View>

            {revisis.length === 0 ? (
              <Text style={styles.emptyRev}>Belum ada riwayat revisi tersimpan.</Text>
            ) : (
              revisis.map((rev) => (
                <View key={rev.id} style={styles.revRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.revTitle}>{rev.catatan}</Text>
                    <Text style={styles.revSub}>
                      {rev.created_at_formatted} • {rev.user_name} ({rev.jumlah_blok} blok)
                    </Text>
                  </View>
                  <TouchableOpacity
                    style={styles.restoreBtn}
                    onPress={() => handleRestoreRevisi(rev)}
                    disabled={saving}
                  >
                    <RotateCcw size={14} color={COLORS.emas800} />
                    <Text style={styles.restoreText}>Pulihkan</Text>
                  </TouchableOpacity>
                </View>
              ))
            )}
          </View>
        </ScrollView>
      )}

      <Modal
        visible={editingIndex !== null}
        transparent
        animationType="slide"
        onRequestClose={() => setEditingIndex(null)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalCard}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>
                {editingIndex !== null
                  ? BLOCK_LABELS[blocks[editingIndex]?.type] || 'Ubah Blok'
                  : ''}
              </Text>
              <TouchableOpacity onPress={() => setEditingIndex(null)}>
                <X size={20} color={COLORS.tintaLembut} />
              </TouchableOpacity>
            </View>

            <ScrollView style={{ maxHeight: 420 }} contentContainerStyle={{ gap: 10 }}>
              {Object.entries(draftBlockData).map(([key, value]) => (
                <View key={key} style={{ gap: 4 }}>
                  <Text style={styles.label}>
                    {FIELD_LABELS[key] || key.replace(/_/g, ' ')}
                  </Text>
                  <TextInput
                    style={[
                      styles.input,
                      value.length > 60 && { height: 84, paddingTop: 10 },
                    ]}
                    value={String(value)}
                    multiline={value.length > 60}
                    textAlignVertical={value.length > 60 ? 'top' : 'center'}
                    onChangeText={(txt) =>
                      setDraftBlockData((prev) => ({ ...prev, [key]: txt }))
                    }
                  />
                </View>
              ))}
            </ScrollView>

            <TouchableOpacity style={styles.publishBtn} onPress={applyBlockEdit}>
              <Text style={styles.publishBtnText}>Terapkan Perubahan Blok</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.hijau50 },
  appbar: {
    backgroundColor: COLORS.hijau800,
    paddingTop: 50,
    paddingBottom: SPACING.md,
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
  appbarSub: { color: 'rgba(255,255,255,0.82)', fontSize: 11.5, marginTop: 2 },
  centerBox: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: SPACING.md, gap: 12, paddingBottom: 40 },
  card: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.md,
    gap: 8,
  },
  label: { fontSize: 11.5, fontWeight: '700', color: COLORS.tinta },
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
  sectionHeading: { fontSize: 13.5, fontWeight: '800', color: COLORS.tinta },
  blockCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.garis,
    padding: SPACING.sm,
  },
  blockTop: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  blockType: { fontSize: 12.5, fontWeight: '800', color: COLORS.hijau800 },
  blockPreview: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
  blockActions: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  orderBtn: {
    width: 32,
    height: 32,
    borderRadius: 8,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
  },
  orderBtnDisabled: { opacity: 0.4 },
  editBlockBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 10,
    height: 32,
    borderRadius: 8,
  },
  editBlockText: { color: COLORS.putih, fontSize: 11.5, fontWeight: '800' },
  actionRow: { flexDirection: 'row', gap: 10 },
  draftBtn: {
    flex: 1,
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau100,
    borderWidth: 1,
    borderColor: COLORS.hijau700,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
  },
  draftBtnText: { fontSize: 13, fontWeight: '800', color: COLORS.hijau800 },
  publishBtn: {
    flex: 1,
    height: 48,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 7,
  },
  publishBtnText: { fontSize: 13, fontWeight: '800', color: COLORS.putih },
  emptyRev: { fontSize: 12, color: COLORS.tintaLembut },
  revRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingVertical: 8,
    borderTopWidth: 1,
    borderTopColor: COLORS.hijau50,
  },
  revTitle: { fontSize: 12, fontWeight: '700', color: COLORS.tinta },
  revSub: { fontSize: 11, color: COLORS.tintaLembut, marginTop: 2 },
  restoreBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.emas100,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
  },
  restoreText: { fontSize: 11.5, fontWeight: '800', color: COLORS.emas800 },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.45)',
    justifyContent: 'center',
    padding: SPACING.md,
  },
  modalCard: {
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: 12,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  modalTitle: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta },
});
