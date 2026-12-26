<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\DokumenLampiran;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenLampiranController extends Controller
{
    /**
     * Daftar berkas lampiran untuk Surat Masuk, Surat Keluar, atau Arsip.
     */
    public function index(Request $request, string $type, int|string $id): JsonResponse
    {
        if ($denied = $this->denyIfUnauthorized($request, $type, false)) {
            return $denied;
        }

        $attachable = $this->resolveAttachable($type, $id);
        if (! $attachable) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen induk tidak ditemukan.',
            ], 404);
        }

        $items = $attachable->lampiranBerkas->map(fn (DokumenLampiran $l) => $this->formatLampiran($l))->values();

        return response()->json([
            'success' => true,
            'lampirans' => $items,
        ]);
    }

    /**
     * Unggah satu atau banyak berkas lampiran (maks 5 MB per berkas).
     */
    public function store(Request $request, string $type, int|string $id): JsonResponse
    {
        if ($denied = $this->denyIfUnauthorized($request, $type, true)) {
            return $denied;
        }

        $attachable = $this->resolveAttachable($type, $id);
        if (! $attachable) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen induk tidak ditemukan.',
            ], 404);
        }

        if ($attachable instanceof SuratKeluar && $attachable->isFinal()) {
            return response()->json([
                'success' => false,
                'message' => 'Surat keluar sudah final dan terkunci.',
            ], 422);
        }

        $request->validate([
            'lampiran_berkas' => ['required', 'array', 'min:1'],
            'lampiran_berkas.*' => ['file', 'extensions:pdf,docx,doc,jpg,jpeg,png,webp', 'mimes:pdf,docx,doc,jpg,jpeg,png,webp', 'max:5120'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'lampiran_berkas.required' => 'Silakan pilih minimal satu berkas lampiran.',
            'lampiran_berkas.*.extensions' => 'Format berkas harus PDF, Word (.docx/.doc), atau Gambar (JPG/PNG/WEBP).',
            'lampiran_berkas.*.max' => 'Ukuran masing-masing berkas maksimal 5 MB.',
        ]);

        $folder = $this->getStorageFolder($type);
        Storage::disk('public')->makeDirectory($folder);

        $savedList = [];
        $keteranganInput = $request->input('keterangan');

        foreach ($request->file('lampiran_berkas') as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension()) ?: 'pdf';
            $path = $file->storeAs($folder, Str::uuid() . '.' . $ext, 'public');

            $lampiran = $attachable->lampiranBerkas()->create([
                'nama_berkas' => $file->getClientOriginalName(),
                'path_berkas' => $path,
                'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'ukuran_byte' => $file->getSize() ?: 0,
                'keterangan' => $keteranganInput,
            ]);

            $savedList[] = $this->formatLampiran($lampiran);
        }

        return response()->json([
            'success' => true,
            'message' => count($savedList) . ' berkas lampiran berhasil diunggah.',
            'lampirans' => $savedList,
        ], 201);
    }

    /**
     * Unduh satu berkas lampiran.
     */
    public function unduh(Request $request, DokumenLampiran $lampiran): StreamedResponse|JsonResponse
    {
        $type = $this->resolveTypeFromModel($lampiran->attachable_type);
        if ($denied = $this->denyIfUnauthorized($request, $type, false)) {
            return $denied;
        }

        if (! $lampiran->path_berkas || ! Storage::disk('public')->exists($lampiran->path_berkas)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas lampiran tidak ditemukan di penyimpanan.',
            ], 404);
        }

        $filename = $lampiran->nama_berkas ?: basename($lampiran->path_berkas);

        return Storage::disk('public')->download($lampiran->path_berkas, $filename);
    }

    /**
     * Hapus berkas lampiran dari penyimpanan dan database.
     */
    public function destroy(Request $request, DokumenLampiran $lampiran): JsonResponse
    {
        $type = $this->resolveTypeFromModel($lampiran->attachable_type);
        if ($denied = $this->denyIfUnauthorized($request, $type, true)) {
            return $denied;
        }

        $lampiran->hapusBerkasFisik();
        $lampiran->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berkas lampiran berhasil dihapus.',
        ]);
    }

    private function resolveTypeFromModel(?string $modelClass): string
    {
        return match ($modelClass) {
            SuratMasuk::class => 'surat-masuk',
            SuratKeluar::class => 'surat-keluar',
            Arsip::class => 'arsip',
            default => '',
        };
    }

    private function denyIfUnauthorized(Request $request, string $type, bool $write): ?JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Tidak terautentikasi.'], 401);
        }
        if ($user->isAdminSuper()) {
            return null;
        }

        $perms = $user->permissions();
        $allowed = match ($type) {
            'surat-masuk' => $write ? ($perms['surat_masuk'] ?? false) : (($perms['surat_masuk'] ?? false) || ($perms['surat_masuk_read'] ?? false)),
            'surat-keluar' => $write ? ($perms['surat_keluar'] ?? false) : (($perms['surat_keluar'] ?? false) || ($perms['surat_keluar_read'] ?? false)),
            'arsip' => $perms['arsip'] ?? false,
            default => false,
        };

        if (! $allowed) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin mengakses lampiran dokumen ini.',
            ], 403);
        }

        return null;
    }

    private function resolveAttachable(string $type, int|string $id): ?Model
    {
        return match ($type) {
            'surat-masuk' => SuratMasuk::find($id),
            'surat-keluar' => SuratKeluar::find($id),
            'arsip' => Arsip::find($id),
            default => null,
        };
    }

    private function getStorageFolder(string $type): string
    {
        return match ($type) {
            'surat-masuk' => 'surat-masuk-lampiran',
            'surat-keluar' => 'surat-keluar-lampiran',
            'arsip' => 'arsip-lampiran',
            default => 'lampiran-dokumen',
        };
    }

    private function formatLampiran(DokumenLampiran $l): array
    {
        return [
            'id' => $l->id,
            'nama_berkas' => $l->nama_berkas,
            'ukuran_formatted' => $l->ukuran_formatted,
            'ekstensi' => $l->ekstensi,
            'badge' => $l->tipe_badge['label'] ?? strtoupper($l->ekstensi ?: 'BERKAS'),
            'mime_type' => $l->mime_type,
            'url' => $l->url,
        ];
    }
}
