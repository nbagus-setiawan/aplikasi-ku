<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KategoriSurat;
use App\Models\Pengaturan;
use App\Services\BackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PengaturanController extends Controller
{
    /**
     * Ambil seluruh pengaturan sistem, daftar kategori surat, dan status backup harian.
     */
    public function index(BackupService $backupService): JsonResponse
    {
        $pengaturans = Pengaturan::getAllKeyValues();
        $backupInfo = $backupService->ensureDailyBackup();

        return response()->json([
            'success' => true,
            'pengaturans' => [
                'nama_situs' => $pengaturans['nama_situs'] ?? '',
                'nama_lembaga' => $pengaturans['nama_lembaga'] ?? '',
                'kode_lembaga' => $pengaturans['kode_lembaga'] ?? '',
                'pola_nomor_surat' => $pengaturans['pola_nomor_surat'] ?? '{urut}/{kode}/{lembaga}/{bulan_romawi}/{tahun}',
                'kop_tipe' => $pengaturans['kop_tipe'] ?? 'teks',
                'kop_yayasan' => $pengaturans['kop_yayasan'] ?? '',
                'kop_nama' => $pengaturans['kop_nama'] ?? '',
                'kop_alamat' => $pengaturans['kop_alamat'] ?? '',
                'kop_kontak' => $pengaturans['kop_kontak'] ?? '',
                'footer_teks' => $pengaturans['footer_teks'] ?? '',
                'warna_tema' => $pengaturans['warna_tema'] ?? '#14532d',
                'telepon' => $pengaturans['telepon'] ?? '',
                'email' => $pengaturans['email'] ?? '',
                'alamat' => $pengaturans['alamat'] ?? '',
                'ukuran_kertas' => $pengaturans['ukuran_kertas'] ?? 'a4',
                'orientasi_kertas' => $pengaturans['orientasi_kertas'] ?? 'portrait',
                'margin_kertas' => $pengaturans['margin_kertas'] ?? '',
                'logo_url' => ! empty($pengaturans['logo']) ? asset('storage/' . $pengaturans['logo']) : null,
                'kop_gambar_url' => ! empty($pengaturans['kop_gambar']) ? asset('storage/' . $pengaturans['kop_gambar']) : null,
            ],
            'kategori_surats' => KategoriSurat::orderBy('kode')->get(['id', 'nama', 'kode', 'keterangan']),
            'backup_info' => [
                'exists' => (bool) ($backupInfo['exists'] ?? false),
                'filename' => $backupInfo['filename'] ?? '-',
                'size_formatted' => $backupInfo['size_formatted'] ?? '0 B',
                'updated_at' => $backupInfo['updated_at'] ?? '-',
            ],
        ]);
    }

    /**
     * Perbarui pengaturan situs, lembaga, kop surat, dan logo.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_situs' => ['required', 'string', 'max:255'],
            'nama_lembaga' => ['required', 'string', 'max:255'],
            'kode_lembaga' => ['required', 'string', 'max:50'],
            'pola_nomor_surat' => ['required', 'string', 'max:255'],
            'kop_tipe' => ['nullable', 'in:gambar,teks'],
            'kop_yayasan' => ['nullable', 'string', 'max:255'],
            'kop_nama' => ['nullable', 'string', 'max:255'],
            'kop_alamat' => ['nullable', 'string', 'max:500'],
            'kop_kontak' => ['nullable', 'string', 'max:255'],
            'kop_gambar' => ['nullable', 'file', 'extensions:jpeg,png,jpg,webp', 'max:5120'],
            'footer_teks' => ['nullable', 'string', 'max:500'],
            'warna_tema' => ['nullable', 'string', 'max:20'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'ukuran_kertas' => ['nullable', 'in:a4,f4'],
            'orientasi_kertas' => ['nullable', 'in:portrait'],
            'margin_kertas' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'file', 'extensions:jpeg,png,jpg,webp,svg', 'max:5120'],
        ], [
            'nama_situs.required' => 'Nama situs wajib diisi.',
            'nama_lembaga.required' => 'Nama lembaga wajib diisi.',
            'kode_lembaga.required' => 'Kode lembaga wajib diisi.',
            'pola_nomor_surat.required' => 'Pola nomor surat wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'logo.max' => 'Ukuran file logo maksimal 5 MB.',
            'kop_gambar.max' => 'Ukuran file gambar kop maksimal 5 MB.',
        ]);

        foreach ($validated as $key => $value) {
            if (in_array($key, ['logo', 'kop_gambar'], true)) {
                continue;
            }
            Pengaturan::set($key, $value);
        }

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $oldLogo = Pengaturan::get('logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            $logoFile = $request->file('logo');
            $logoExt = strtolower($logoFile->getClientOriginalExtension()) ?: 'png';
            $logoPath = $logoFile->storeAs('pengaturan', Str::uuid() . '.' . $logoExt, 'public');
            Pengaturan::set('logo', $logoPath);
        }

        if ($request->hasFile('kop_gambar') && $request->file('kop_gambar')->isValid()) {
            $oldKop = Pengaturan::get('kop_gambar');
            if ($oldKop && Storage::disk('public')->exists($oldKop)) {
                Storage::disk('public')->delete($oldKop);
            }
            $kopFile = $request->file('kop_gambar');
            $kopExt = strtolower($kopFile->getClientOriginalExtension()) ?: 'png';
            $kopPath = $kopFile->storeAs('pengaturan', Str::uuid() . '.' . $kopExt, 'public');
            Pengaturan::set('kop_gambar', $kopPath);
            Pengaturan::set('kop_tipe', 'gambar');
        } elseif ($request->boolean('hapus_kop_gambar')) {
            $oldKop = Pengaturan::get('kop_gambar');
            if ($oldKop && Storage::disk('public')->exists($oldKop)) {
                Storage::disk('public')->delete($oldKop);
            }
            Pengaturan::set('kop_gambar', null);
            Pengaturan::set('kop_tipe', 'teks');
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan sistem berhasil diperbarui.',
        ]);
    }

    /**
     * Buat ulang backup terbaru (Backupddmmyy.zip).
     */
    public function backupNow(BackupService $backupService): JsonResponse
    {
        $info = $backupService->createSingleLatestBackup();

        return response()->json([
            'success' => true,
            'message' => 'Backup terbaru (' . $info['filename'] . ') berhasil dibuat.',
            'backup_info' => [
                'exists' => (bool) ($info['exists'] ?? true),
                'filename' => $info['filename'],
                'size_formatted' => $info['size_formatted'],
                'updated_at' => $info['updated_at'],
            ],
        ]);
    }

    /**
     * Unduh file backup terbaru.
     */
    public function downloadBackup(BackupService $backupService): BinaryFileResponse
    {
        $info = $backupService->ensureDailyBackup();

        return response()->download($info['path'], $info['filename']);
    }
}
