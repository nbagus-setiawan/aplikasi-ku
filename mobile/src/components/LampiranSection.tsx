import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import { SweetAlert as Alert } from './SweetAlert';
import { Text } from './Typography';
import { FileDown, Paperclip, Plus, Trash2 } from 'lucide-react-native';
import {
  ApiError,
  apiRequest,
  downloadAndShareFile,
} from '../services/apiClient';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { DokumenLampiranItem } from '../types/api';
import { pickDocumentFile } from '../utils/documentPicker';

interface LampiranSectionProps {
  type: 'surat-masuk' | 'surat-keluar' | 'arsip';
  parentId: number;
  readOnly?: boolean;
}

export function LampiranSection({
  type,
  parentId,
  readOnly = false,
}: LampiranSectionProps) {
  const [items, setItems] = useState<DokumenLampiranItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [uploading, setUploading] = useState(false);

  const loadLampiran = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiRequest<{ lampirans: DokumenLampiranItem[] }>(
        `/dokumen-lampiran/${type}/${parentId}`
      );
      setItems(res.lampirans ?? []);
    } catch {
      // Abaikan jika gagal singkat
    } finally {
      setLoading(false);
    }
  }, [parentId, type]);

  useEffect(() => {
    void loadLampiran();
  }, [loadLampiran]);

  const handleUpload = async () => {
    const picked = await pickDocumentFile();
    if (!picked) return;

    const form = new FormData();
    form.append('lampiran_berkas[]', {
      uri: picked.uri,
      name: picked.name,
      type: picked.type,
    } as any);

    setUploading(true);
    try {
      const res = await apiRequest<{
        message: string;
        lampirans: DokumenLampiranItem[];
      }>(`/dokumen-lampiran/${type}/${parentId}`, {
        method: 'POST',
        body: form,
      });
      setItems((prev) => [...prev, ...(res.lampirans ?? [])]);
      Alert.alert('Berhasil', res.message);
    } catch (err) {
      Alert.alert(
        'Gagal Unggah',
        err instanceof ApiError ? err.message : 'Gagal mengunggah lampiran.'
      );
    } finally {
      setUploading(false);
    }
  };

  const handleDelete = (item: DokumenLampiranItem) => {
    Alert.alert('Hapus Lampiran', `Hapus berkas "${item.nama_berkas}"?`, [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Ya, Hapus',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            try {
              await apiRequest(`/dokumen-lampiran/${item.id}`, {
                method: 'DELETE',
              });
              setItems((prev) => prev.filter((l) => l.id !== item.id));
            } catch (err: any) {
              Alert.alert('Gagal', err?.message || 'Gagal menghapus lampiran.');
            }
          })();
        },
      },
    ]);
  };

  return (
    <View style={styles.card}>
      <View style={styles.headerRow}>
        <View style={styles.titleWrap}>
          <Paperclip size={18} color={COLORS.hijau800} strokeWidth={2} />
          <Text style={styles.title}>Lampiran Multi-File ({items.length})</Text>
        </View>
        {!readOnly ? (
          <TouchableOpacity
            style={styles.addBtn}
            onPress={() => void handleUpload()}
            disabled={uploading}
          >
            {uploading ? (
              <ActivityIndicator size="small" color={COLORS.putih} />
            ) : (
              <>
                <Plus size={14} color={COLORS.putih} strokeWidth={2.4} />
                <Text style={styles.addBtnText}>Tambah</Text>
              </>
            )}
          </TouchableOpacity>
        ) : null}
      </View>

      {loading ? (
        <ActivityIndicator color={COLORS.hijau800} style={{ marginVertical: 10 }} />
      ) : items.length === 0 ? (
        <Text style={styles.emptyText}>Belum ada berkas lampiran tambahan.</Text>
      ) : (
        <View style={{ gap: 8 }}>
          {items.map((item) => (
            <View key={item.id} style={styles.itemRow}>
              <View style={styles.badge}>
                <Text style={styles.badgeText}>{item.badge}</Text>
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.fileName} numberOfLines={1}>
                  {item.nama_berkas}
                </Text>
                <Text style={styles.fileMeta}>{item.ukuran_formatted}</Text>
              </View>
              <TouchableOpacity
                style={styles.actionBtn}
                onPress={() =>
                  void downloadAndShareFile(
                    `/dokumen-lampiran/file/${item.id}/unduh`,
                    item.nama_berkas,
                    item.mime_type || 'application/octet-stream'
                  ).catch((e: any) =>
                    Alert.alert('Gagal', e?.message || 'Tidak dapat mengunduh berkas.')
                  )
                }
              >
                <FileDown size={16} color={COLORS.hijau800} />
              </TouchableOpacity>
              {!readOnly ? (
                <TouchableOpacity
                  style={styles.trashBtn}
                  onPress={() => handleDelete(item)}
                >
                  <Trash2 size={15} color={COLORS.bahaya} />
                </TouchableOpacity>
              ) : null}
            </View>
          ))}
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: COLORS.putih,
    borderWidth: 1,
    borderColor: COLORS.garis,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
  },
  headerRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  titleWrap: { flexDirection: 'row', alignItems: 'center', gap: 7 },
  title: { fontSize: 14.5, fontWeight: '800', color: COLORS.tinta },
  addBtn: {
    backgroundColor: COLORS.hijau800,
    paddingHorizontal: 11,
    paddingVertical: 6,
    borderRadius: RADIUS.sm,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  addBtnText: { color: COLORS.putih, fontSize: 12, fontWeight: '700' },
  emptyText: { fontSize: 13, color: COLORS.tintaLembut, paddingVertical: 4 },
  itemRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: COLORS.hijau50,
    borderRadius: RADIUS.md,
    padding: 10,
  },
  badge: {
    backgroundColor: COLORS.hijau100,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 6,
  },
  badgeText: { fontSize: 10.5, fontWeight: '800', color: COLORS.hijau800 },
  fileName: { fontSize: 13, fontWeight: '700', color: COLORS.tinta },
  fileMeta: { fontSize: 11.5, color: COLORS.tintaLembut, marginTop: 2 },
  actionBtn: {
    width: 32,
    height: 32,
    borderRadius: 8,
    backgroundColor: COLORS.hijau100,
    justifyContent: 'center',
    alignItems: 'center',
  },
  trashBtn: {
    width: 32,
    height: 32,
    borderRadius: 8,
    backgroundColor: COLORS.bahaya100,
    justifyContent: 'center',
    alignItems: 'center',
  },
});
