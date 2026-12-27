import React, { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Modal,
  StyleSheet,
  TouchableOpacity,
  View,
} from 'react-native';
import {
  CameraType,
  CameraView,
  FlashMode,
  useCameraPermissions,
} from 'expo-camera';
import { File } from 'expo-file-system';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  Camera,
  Check,
  RefreshCw,
  RotateCcw,
  X,
  Zap,
  ZapOff,
} from 'lucide-react-native';
import { SweetAlert as Alert } from './SweetAlert';
import { Text } from './Typography';
import { COLORS, RADIUS, SPACING } from '../theme/tokens';
import { PickedDocument } from '../utils/documentPicker';

export interface InAppCameraModalProps {
  visible: boolean;
  onClose: () => void;
  onCapture: (file: PickedDocument) => void;
}

export function InAppCameraModal({
  visible,
  onClose,
  onCapture,
}: InAppCameraModalProps) {
  const insets = useSafeAreaInsets();
  const cameraRef = useRef<CameraView>(null);
  const [permission, requestPermission] = useCameraPermissions();

  const [facing, setFacing] = useState<CameraType>('back');
  const [flash, setFlash] = useState<FlashMode>('off');
  const [cameraReady, setCameraReady] = useState(false);
  const [capturing, setCapturing] = useState(false);
  const [capturedUri, setCapturedUri] = useState<string | null>(null);

  useEffect(() => {
    if (!visible) {
      setCapturedUri(null);
      setCapturing(false);
      setCameraReady(false);
    }
  }, [visible]);

  const handleClose = () => {
    if (capturing) return;
    setCapturedUri(null);
    onClose();
  };

  const handleToggleFlash = () => {
    setFlash((prev) => (prev === 'off' ? 'on' : 'off'));
  };

  const handleToggleFacing = () => {
    setFacing((prev) => (prev === 'back' ? 'front' : 'back'));
  };

  const handleTakePicture = async () => {
    if (!cameraRef.current || !cameraReady || capturing) return;
    setCapturing(true);
    try {
      const photo = await cameraRef.current.takePictureAsync({
        quality: 0.85,
      });
      if (photo?.uri) {
        setCapturedUri(photo.uri);
      }
    } catch (err: any) {
      Alert.alert(
        'Gagal Mengambil Foto',
        err?.message || 'Tidak dapat mengambil foto dari kamera.'
      );
    } finally {
      setCapturing(false);
    }
  };

  const handleRetake = () => {
    setCapturedUri(null);
  };

  const handleUsePhoto = () => {
    if (!capturedUri) return;
    let size: number | undefined;
    try {
      const file = new File(capturedUri);
      if (typeof file.size === 'number') {
        size = file.size;
      }
    } catch {
      // Abaikan jika ukuran berkas tidak dapat dibaca
    }

    onCapture({
      uri: capturedUri,
      name: `kwitansi-${Date.now()}.jpg`,
      type: 'image/jpeg',
      size,
    });
    setCapturedUri(null);
    onClose();
  };

  const renderPermissionView = () => (
    <View
      style={[
        styles.permissionContainer,
        {
          paddingTop: Math.max(insets.top + 16, 32),
          paddingBottom: Math.max(insets.bottom + 24, 32),
        },
      ]}
    >
      <View style={styles.permissionCard}>
        <View style={styles.permissionIconWrap}>
          <Camera size={32} color={COLORS.hijau800} strokeWidth={1.8} />
        </View>
        <Text style={styles.permissionTitle}>Izin Kamera Diperlukan</Text>
        <Text style={styles.permissionBody}>
          SAP membutuhkan akses kamera agar Anda dapat memfoto kwitansi dan
          dokumen langsung di dalam aplikasi.
        </Text>

        <TouchableOpacity
          style={styles.permissionPrimaryBtn}
          onPress={() => void requestPermission()}
          activeOpacity={0.85}
        >
          <Camera size={18} color={COLORS.putih} strokeWidth={2} />
          <Text style={styles.permissionPrimaryText}>Izinkan Kamera</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.permissionSecondaryBtn}
          onPress={handleClose}
          activeOpacity={0.8}
        >
          <Text style={styles.permissionSecondaryText}>Tutup</Text>
        </TouchableOpacity>
      </View>
    </View>
  );

  const renderPreviewView = () => (
    <View style={styles.fullBlack}>
      <Image
        source={{ uri: capturedUri! }}
        style={styles.previewImage}
        resizeMode="contain"
      />

      <View
        style={[
          styles.previewBottomBar,
          { paddingBottom: Math.max(insets.bottom + 16, 28) },
        ]}
      >
        <TouchableOpacity
          style={styles.previewRetakeBtn}
          onPress={handleRetake}
          activeOpacity={0.85}
        >
          <RotateCcw size={18} color={COLORS.putih} strokeWidth={2} />
          <Text style={styles.previewBtnText}>Ulangi</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.previewUseBtn}
          onPress={handleUsePhoto}
          activeOpacity={0.85}
        >
          <Check size={18} color={COLORS.putih} strokeWidth={2.2} />
          <Text style={styles.previewBtnText}>Gunakan Foto</Text>
        </TouchableOpacity>
      </View>
    </View>
  );

  const renderCameraView = () => (
    <View style={styles.fullBlack}>
      <CameraView
        ref={cameraRef}
        style={styles.camera}
        facing={facing}
        flash={flash}
        onCameraReady={() => setCameraReady(true)}
      >
        <View
          style={[
            styles.topBar,
            { paddingTop: Math.max(insets.top + 10, 20) },
          ]}
        >
          <TouchableOpacity
            style={styles.iconBtn}
            onPress={handleClose}
            activeOpacity={0.8}
            accessibilityLabel="Tutup kamera"
          >
            <X size={22} color={COLORS.putih} strokeWidth={2.2} />
          </TouchableOpacity>

          <View style={styles.topRightGroup}>
            <TouchableOpacity
              style={[styles.iconBtn, flash === 'on' && styles.iconBtnActive]}
              onPress={handleToggleFlash}
              activeOpacity={0.8}
              accessibilityLabel="Ubah mode lampu kilat"
            >
              {flash === 'on' ? (
                <Zap size={20} color={COLORS.emas400} strokeWidth={2.2} />
              ) : (
                <ZapOff size={20} color={COLORS.putih} strokeWidth={2} />
              )}
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.iconBtn}
              onPress={handleToggleFacing}
              activeOpacity={0.8}
              accessibilityLabel="Putar kamera"
            >
              <RefreshCw size={20} color={COLORS.putih} strokeWidth={2} />
            </TouchableOpacity>
          </View>
        </View>

        <View
          style={[
            styles.bottomBar,
            { paddingBottom: Math.max(insets.bottom + 20, 32) },
          ]}
        >
          <TouchableOpacity
            style={[
              styles.shutterOuter,
              (!cameraReady || capturing) && styles.shutterDisabled,
            ]}
            onPress={() => void handleTakePicture()}
            disabled={!cameraReady || capturing}
            activeOpacity={0.75}
            accessibilityLabel="Ambil foto"
          >
            <View style={styles.shutterInner}>
              {capturing ? (
                <ActivityIndicator color={COLORS.hijau800} size="small" />
              ) : null}
            </View>
          </TouchableOpacity>
        </View>
      </CameraView>
    </View>
  );

  return (
    <Modal
      visible={visible}
      animationType="slide"
      presentationStyle="fullScreen"
      onRequestClose={handleClose}
    >
      {!permission ? (
        <View style={styles.loadingWrap}>
          <ActivityIndicator color={COLORS.putih} size="large" />
        </View>
      ) : !permission.granted ? (
        renderPermissionView()
      ) : capturedUri ? (
        renderPreviewView()
      ) : (
        renderCameraView()
      )}
    </Modal>
  );
}

const styles = StyleSheet.create({
  fullBlack: {
    flex: 1,
    backgroundColor: '#000000',
  },
  loadingWrap: {
    flex: 1,
    backgroundColor: '#000000',
    alignItems: 'center',
    justifyContent: 'center',
  },
  camera: {
    flex: 1,
    justifyContent: 'space-between',
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: SPACING.md,
    paddingBottom: SPACING.sm,
  },
  topRightGroup: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: SPACING.sm,
  },
  iconBtn: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: 'rgba(0, 0, 0, 0.45)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.2)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  iconBtnActive: {
    backgroundColor: 'rgba(20, 83, 45, 0.75)',
    borderColor: COLORS.emas400,
  },
  bottomBar: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingTop: SPACING.md,
  },
  shutterOuter: {
    width: 72,
    height: 72,
    borderRadius: 36,
    borderWidth: 4,
    borderColor: COLORS.putih,
    padding: 4,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.16)',
  },
  shutterDisabled: {
    opacity: 0.55,
  },
  shutterInner: {
    width: '100%',
    height: '100%',
    borderRadius: 999,
    backgroundColor: COLORS.putih,
    alignItems: 'center',
    justifyContent: 'center',
  },
  previewImage: {
    flex: 1,
    width: '100%',
  },
  previewBottomBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: SPACING.sm,
    paddingHorizontal: SPACING.md,
    paddingTop: SPACING.md,
    backgroundColor: 'rgba(0, 0, 0, 0.85)',
  },
  previewRetakeBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: SPACING.xs,
    paddingVertical: 14,
    borderRadius: RADIUS.md,
    backgroundColor: 'rgba(255, 255, 255, 0.16)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.28)',
  },
  previewUseBtn: {
    flex: 1.3,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: SPACING.xs,
    paddingVertical: 14,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau800,
  },
  previewBtnText: {
    color: COLORS.putih,
    fontSize: 15,
    fontWeight: '700',
  },
  permissionContainer: {
    flex: 1,
    backgroundColor: COLORS.hijau50,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: SPACING.lg,
  },
  permissionCard: {
    width: '100%',
    maxWidth: 380,
    backgroundColor: COLORS.putih,
    borderRadius: RADIUS.lg,
    padding: SPACING.xl,
    borderWidth: 1,
    borderColor: COLORS.garis,
    alignItems: 'center',
  },
  permissionIconWrap: {
    width: 64,
    height: 64,
    borderRadius: 32,
    backgroundColor: COLORS.hijau100,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: SPACING.md,
  },
  permissionTitle: {
    fontSize: 18,
    fontWeight: '700',
    color: COLORS.tinta,
    textAlign: 'center',
    marginBottom: SPACING.xs,
  },
  permissionBody: {
    fontSize: 13.5,
    lineHeight: 20,
    color: COLORS.tintaLembut,
    textAlign: 'center',
    marginBottom: SPACING.lg,
  },
  permissionPrimaryBtn: {
    width: '100%',
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: SPACING.xs,
    backgroundColor: COLORS.hijau800,
    paddingVertical: 13,
    borderRadius: RADIUS.md,
    marginBottom: SPACING.sm,
  },
  permissionPrimaryText: {
    color: COLORS.putih,
    fontSize: 14.5,
    fontWeight: '700',
  },
  permissionSecondaryBtn: {
    width: '100%',
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 11,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.hijau50,
    borderWidth: 1,
    borderColor: COLORS.garis,
  },
  permissionSecondaryText: {
    color: COLORS.tinta,
    fontSize: 14,
    fontWeight: '600',
  },
});
