import * as ImagePicker from 'expo-image-picker';
import { Platform } from 'react-native';
import { SweetAlert as Alert } from '../components/SweetAlert';

export interface PickedPhoto {
  uri: string;
  name: string;
  type: string;
}

const MAX_BYTES = 5 * 1024 * 1024; // 5 MB sesuai AGENTS.md

function toPickedPhoto(asset: ImagePicker.ImagePickerAsset): PickedPhoto | null {
  if (asset.fileSize && asset.fileSize > MAX_BYTES) {
    Alert.alert('Ukuran Terlalu Besar', 'Ukuran foto maksimal 5 MB.');
    return null;
  }

  const rawSource = asset.fileName || asset.uri || '';
  const mimeLower = (asset.mimeType || '').toLowerCase();

  let ext = 'jpg';
  let mime = 'image/jpeg';

  if (mimeLower === 'image/png' || /\.png(\?|$)/i.test(rawSource)) {
    ext = 'png';
    mime = 'image/png';
  } else if (mimeLower === 'image/webp' || /\.webp(\?|$)/i.test(rawSource)) {
    ext = 'webp';
    mime = 'image/webp';
  }

  return {
    uri: asset.uri,
    name: `foto-${Date.now()}.${ext}`,
    type: mime,
  };
}

async function pickFromGallery(onPicked: (photo: PickedPhoto) => void): Promise<void> {
  try {
    if (Platform.OS !== 'web') {
      const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!perm.granted) {
        Alert.alert('Izin Ditolak', 'Izin akses galeri diperlukan untuk memilih foto.');
        return;
      }
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: Platform.OS !== 'web',
      aspect: [1, 1],
      quality: 0.55,
    });

    if (!result.canceled && result.assets?.[0]) {
      const photo = toPickedPhoto(result.assets[0]);
      if (photo) {
        onPicked(photo);
      }
    }
  } catch (err: any) {
    Alert.alert('Gagal Membuka Galeri', err?.message || 'Tidak dapat memilih foto dari galeri.');
  }
}

async function pickFromCamera(onPicked: (photo: PickedPhoto) => void): Promise<void> {
  try {
    const perm = await ImagePicker.requestCameraPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Izin Ditolak', 'Izin kamera diperlukan untuk mengambil foto.');
      return;
    }

    const result = await ImagePicker.launchCameraAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.55,
    });

    if (!result.canceled && result.assets?.[0]) {
      const photo = toPickedPhoto(result.assets[0]);
      if (photo) {
        onPicked(photo);
      }
    }
  } catch (err: any) {
    Alert.alert('Gagal Membuka Kamera', err?.message || 'Tidak dapat mengambil foto dari kamera.');
  }
}

export function promptPickPhoto(onPicked: (photo: PickedPhoto) => void): void {
  if (Platform.OS === 'web') {
    void pickFromGallery(onPicked);
    return;
  }

  Alert.alert('Pilih Foto', 'Ambil foto langsung dari kamera atau pilih dari galeri.', [
    { text: 'Batal', style: 'cancel' },
    {
      text: 'Galeri',
      onPress: () => {
        void pickFromGallery(onPicked);
      },
    },
    {
      text: 'Kamera',
      onPress: () => {
        void pickFromCamera(onPicked);
      },
    },
  ]);
}
