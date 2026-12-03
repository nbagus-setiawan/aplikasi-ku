<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KategoriSurat;
use App\Models\SuratKeluar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KategoriSuratController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'kategori_surats' => KategoriSurat::orderBy('kode')->get(['id', 'nama', 'kode', 'keterangan']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:50', 'unique:kategori_surats,kode'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama jenis surat wajib diisi.',
            'kode.required' => 'Kode surat wajib diisi.',
            'kode.unique' => 'Kode surat sudah digunakan.',
        ]);

        $kategori = KategoriSurat::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Jenis surat baru berhasil ditambahkan.',
            'kategori_surat' => $kategori,
        ], 201);
    }

    public function update(Request $request, KategoriSurat $kategoriSurat): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:50', 'unique:kategori_surats,kode,' . $kategoriSurat->id],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama jenis surat wajib diisi.',
            'kode.required' => 'Kode surat wajib diisi.',
            'kode.unique' => 'Kode surat sudah digunakan.',
        ]);

        $kategoriSurat->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Jenis surat berhasil diperbarui.',
            'kategori_surat' => $kategoriSurat->fresh(),
        ]);
    }

    public function destroy(KategoriSurat $kategoriSurat): JsonResponse
    {
        if (SuratKeluar::withTrashed()->where('kategori_id', $kategoriSurat->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis surat sedang digunakan pada riwayat surat keluar dan tidak dapat dihapus.',
            ], 422);
        }

        $kategoriSurat->delete();

        return response()->json([
            'success' => true,
            'message' => 'Jenis surat berhasil dihapus.',
        ]);
    }
}
