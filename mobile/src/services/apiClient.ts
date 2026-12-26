import { File, Paths } from 'expo-file-system';
import { FileSystemUploadType, uploadAsync } from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import { Platform } from 'react-native';
import { API_BASE_URL } from '../config/api';
import { getAuthToken } from './storage';

export class ApiError extends Error {
  status: number;
  errors?: Record<string, string[]>;

  constructor(
    message: string,
    status: number,
    errors?: Record<string, string[]>
  ) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

let unauthorizedHandler: (() => void) | null = null;

export function setUnauthorizedHandler(handler: (() => void) | null): void {
  unauthorizedHandler = handler;
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: unknown;
  skipAuth?: boolean;
}

function buildNetworkError(detail?: string): ApiError {
  const extra = detail ? ` [${detail}]` : '';
  return new ApiError(
    `Tidak dapat terhubung ke server (${API_BASE_URL}). Pastikan HP dan server berada pada jaringan Wi-Fi yang sama dan server aktif.${extra}`,
    0
  );
}

function parseApiResponse<T>(
  status: number,
  rawText: string,
  skipAuth: boolean
): T {
  let data: any = null;
  if (rawText) {
    try {
      data = JSON.parse(rawText);
    } catch {
      data = null;
    }
  }

  if (status === 401 && !skipAuth) {
    unauthorizedHandler?.();
  }

  if (status < 200 || status >= 300) {
    const firstFieldError =
      data?.errors && typeof data.errors === 'object'
        ? (Object.values(data.errors).flat()[0] as string | undefined)
        : undefined;

    throw new ApiError(
      firstFieldError ||
        data?.message ||
        'Terjadi kesalahan saat memproses permintaan.',
      status,
      data?.errors
    );
  }

  return data as T;
}

type RnFilePart = { uri: string; name?: string; type?: string };

function isRnFilePart(val: unknown): val is RnFilePart {
  return (
    Boolean(val) &&
    typeof val === 'object' &&
    typeof (val as RnFilePart).uri === 'string' &&
    (val as RnFilePart).uri.length > 0
  );
}

function normalizeMimeType(mime?: string): string {
  const trimmed = (mime || '').trim();
  if (trimmed.includes('/')) {
    return trimmed;
  }
  return 'application/octet-stream';
}

function buildJsonFromParts(parts: [string, unknown][]): Record<string, unknown> {
  const payload: Record<string, unknown> = {};
  for (const [key, value] of parts) {
    if (value === undefined || value === null || isRnFilePart(value)) {
      continue;
    }
    if (key.endsWith('[]')) {
      const cleanKey = key.slice(0, -2);
      const arr = Array.isArray(payload[cleanKey])
        ? (payload[cleanKey] as string[])
        : [];
      arr.push(String(value));
      payload[cleanKey] = arr;
    } else {
      payload[key] = String(value);
    }
  }
  return payload;
}

function buildNormalizedFormData(parts: [string, unknown][]): FormData {
  const cleanForm = new FormData();
  for (const [key, value] of parts) {
    if (isRnFilePart(value)) {
      cleanForm.append(key, {
        uri: value.uri,
        name: value.name?.trim() || `berkas-${Date.now()}.bin`,
        type: normalizeMimeType(value.type),
      } as any);
    } else if (value !== undefined && value !== null) {
      cleanForm.append(key, String(value));
    }
  }
  return cleanForm;
}

async function uploadFormDataWithXhr<T>(
  url: string,
  method: string,
  headers: Record<string, string>,
  formData: FormData,
  skipAuth: boolean
): Promise<T> {
  return new Promise<T>((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url);
    xhr.timeout = 90000;
    Object.entries(headers).forEach(([k, v]) => {
      if (k.toLowerCase() !== 'content-type') {
        xhr.setRequestHeader(k, v);
      }
    });
    xhr.onload = () => {
      try {
        resolve(parseApiResponse<T>(xhr.status, xhr.responseText || '', skipAuth));
      } catch (err) {
        reject(err);
      }
    };
    xhr.onerror = (ev: any) => {
      const msg =
        (xhr as any)._response && typeof (xhr as any)._response === 'string'
          ? (xhr as any)._response
          : ev?.message || 'XHR network error';
      reject(buildNetworkError(msg));
    };
    xhr.ontimeout = () =>
      reject(
        new ApiError(
          'Waktu unggah ke server habis (timeout). Coba perkecil ukuran berkas atau periksa koneksi Wi-Fi.',
          0
        )
      );
    xhr.send(formData as any);
  });
}

async function sendNativeFormData<T>(
  url: string,
  method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE',
  headers: Record<string, string>,
  formData: FormData,
  skipAuth: boolean
): Promise<T> {
  const parts = (formData as unknown as { _parts?: [string, unknown][] })._parts;
  if (Array.isArray(parts)) {
    const fileParts: [string, RnFilePart][] = [];
    const parameters: Record<string, string> = {};

    for (const [key, value] of parts) {
      if (isRnFilePart(value)) {
        fileParts.push([key, value]);
      } else if (value !== undefined && value !== null) {
        parameters[key] = String(value);
      }
    }

    // Jika tidak ada file yang dilampirkan, kirim JSON standar lewat fetch (menghindari bug XHR FormData tanpa file di Android)
    if (fileParts.length === 0) {
      const jsonBody = buildJsonFromParts(parts);
      try {
        const res = await fetch(url, {
          method,
          headers: {
            ...headers,
            'Content-Type': 'application/json',
          },
          body: JSON.stringify(jsonBody),
        });
        const rawText = await res.text();
        return parseApiResponse<T>(res.status, rawText, skipAuth);
      } catch (err: any) {
        throw buildNetworkError(err?.message);
      }
    }

    // Jika tepat 1 file, utamakan uploadAsync dan fallback ke XHR bila uploadAsync gagal secara lokal
    if (fileParts.length === 1) {
      const [fieldName, file] = fileParts[0];
      const httpMethod =
        method === 'PUT' || method === 'PATCH' ? method : 'POST';

      try {
        const result = await uploadAsync(url, file.uri, {
          httpMethod,
          uploadType: FileSystemUploadType.MULTIPART,
          fieldName,
          mimeType: normalizeMimeType(file.type),
          parameters,
          headers,
        });
        return parseApiResponse<T>(result.status, result.body, skipAuth);
      } catch (err) {
        if (err instanceof ApiError) {
          throw err;
        }
        // Fallback ke XHR multipart dengan FormData ter-normalisasi
        return uploadFormDataWithXhr<T>(
          url,
          method,
          headers,
          buildNormalizedFormData(parts),
          skipAuth
        );
      }
    }

    return uploadFormDataWithXhr<T>(
      url,
      method,
      headers,
      buildNormalizedFormData(parts),
      skipAuth
    );
  }

  return uploadFormDataWithXhr<T>(url, method, headers, formData, skipAuth);
}

export async function apiRequest<T>(
  path: string,
  options: RequestOptions = {}
): Promise<T> {
  const { method = 'GET', body, skipAuth = false } = options;
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

  const headers: Record<string, string> = {
    Accept: 'application/json',
  };

  if (body !== undefined && !isFormData) {
    headers['Content-Type'] = 'application/json';
  }

  if (!skipAuth) {
    const token = await getAuthToken();
    if (token) {
      headers.Authorization = `Bearer ${token}`;
    }
  }

  const url = `${API_BASE_URL}${path}`;

  if (Platform.OS !== 'web' && isFormData) {
    return sendNativeFormData<T>(url, method, headers, body as FormData, skipAuth);
  }

  let response: Response;
  try {
    response = await fetch(url, {
      method,
      headers,
      body:
        body === undefined
          ? undefined
          : isFormData
          ? (body as FormData)
          : JSON.stringify(body),
    });
  } catch {
    throw buildNetworkError();
  }

  const rawText = await response.text();
  return parseApiResponse<T>(response.status, rawText, skipAuth);
}

function sanitizeFilename(raw: string): string {
  const base = raw.split(/[/\\]/).pop() ?? '';
  const cleaned = base
    .replace(/\.\.+/g, '.')
    .replace(/[^a-zA-Z0-9._-]/g, '_')
    .replace(/^\.+/, '');
  return cleaned || 'dokumen';
}

export async function downloadAndShareFile(
  path: string,
  filename: string,
  mimeType = 'application/octet-stream'
): Promise<void> {
  if (Platform.OS === 'web') {
    throw new ApiError(
      'Unduh dokumen langsung tersedia pada perangkat Android/iOS.',
      0
    );
  }

  const safeFilename = sanitizeFilename(filename);
  const token = await getAuthToken();
  const targetFile = new File(Paths.cache, safeFilename);

  const downloaded = await File.downloadFileAsync(
    `${API_BASE_URL}${path}`,
    targetFile,
    {
      idempotent: true,
      headers: token ? { Authorization: `Bearer ${token}` } : undefined,
    }
  );

  const canShare = await Sharing.isAvailableAsync();
  if (!canShare) {
    throw new ApiError(
      'Fitur buka/bagikan berkas tidak tersedia di perangkat ini.',
      0
    );
  }

  await Sharing.shareAsync(downloaded.uri, {
    mimeType,
    dialogTitle: safeFilename,
  });
}

export async function downloadAndSharePdf(
  path: string,
  filename: string
): Promise<void> {
  return downloadAndShareFile(path, filename, 'application/pdf');
}
