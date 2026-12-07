import * as DocumentPicker from 'expo-document-picker';
import { SweetAlert as Alert } from '../components/SweetAlert';

export interface PickedDocument {
  uri: string;
  name: string;
  type: string;
  size?: number;
}

const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

export async function pickDocumentFile(
  allowedTypes: string[] = [
    'application/pdf',
    'image/*',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  ]
): Promise<PickedDocument | null> {
  const result = await DocumentPicker.getDocumentAsync({
    type: allowedTypes,
    copyToCacheDirectory: true,
    multiple: false,
  });

  if (result.canceled || !result.assets?.[0]) {
    return null;
  }

  const asset = result.assets[0];
  if (asset.size && asset.size > MAX_BYTES) {
    Alert.alert('Ukuran Terlalu Besar', 'Ukuran berkas maksimal 5 MB.');
    return null;
  }

  return {
    uri: asset.uri,
    name: asset.name || `berkas-${Date.now()}.pdf`,
    type: asset.mimeType || 'application/octet-stream',
    size: asset.size,
  };
}

export async function pickMultipleDocuments(
  allowedTypes: string[] = [
    'application/pdf',
    'image/*',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  ]
): Promise<PickedDocument[]> {
  const result = await DocumentPicker.getDocumentAsync({
    type: allowedTypes,
    copyToCacheDirectory: true,
    multiple: true,
  });

  if (result.canceled || !result.assets?.length) {
    return [];
  }

  const valid: PickedDocument[] = [];
  let oversized = 0;

  for (const asset of result.assets) {
    if (asset.size && asset.size > MAX_BYTES) {
      oversized += 1;
      continue;
    }
    valid.push({
      uri: asset.uri,
      name: asset.name || `lampiran-${Date.now()}-${valid.length}.pdf`,
      type: asset.mimeType || 'application/octet-stream',
      size: asset.size,
    });
  }

  if (oversized > 0) {
    Alert.alert(
      'Sebagian Berkas Melebihi Batas',
      `${oversized} berkas dilewati karena ukuran melebihi 5 MB.`
    );
  }

  return valid;
}
