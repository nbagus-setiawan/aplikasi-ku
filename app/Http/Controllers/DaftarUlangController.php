<?php

namespace App\Http\Controllers;

use App\Models\DaftarUlang;
use App\Models\Pengaturan;
use App\Models\Santri;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DaftarUlangController extends Controller
{
    /**
     * Tampilkan formulir publik daftar ulang santri.
     */
    public function publicForm(): View
    {
        $pengaturans = Pengaturan::getAllKeyValues();
        $listKamar = Santri::whereNotNull('kamar')
            ->where('kamar', '!=', '')
            ->distinct()
            ->pluck('kamar')
            ->sort()
            ->values();

        return view('daftar-ulang.publik', compact('pengaturans', 'listKamar'));
    }

    /**
     * Simpan kiriman formulir daftar ulang dari santri/wali.
     */
    public function publicStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['nullable', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'hp_wali' => ['nullable', 'string', 'max:30'],
            'kamar' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:100'],
            'tahun_masuk' => ['nullable', 'string', 'max:10'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'nama.required' => 'Nama lengkap santri wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'foto.image' => 'Foto santri harus berupa gambar yang valid.',
            'foto.mimes' => 'Foto santri harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto santri maksimal 2 MB.',
        ]);

        $validated['nama'] = mb_strtoupper(trim($validated['nama']), 'UTF-8');

        if (filled($validated['nama_wali'] ?? null)) {
            $validated['nama_wali'] = mb_strtoupper(trim($validated['nama_wali']), 'UTF-8');
        }

        if (filled($validated['tempat_lahir'] ?? null)) {
            $validated['tempat_lahir'] = mb_convert_case(trim($validated['tempat_lahir']), MB_CASE_TITLE, 'UTF-8');
        }

        if (filled($validated['alamat'] ?? null)) {
            $validated['alamat'] = mb_convert_case(trim($validated['alamat']), MB_CASE_TITLE, 'UTF-8');
        }

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $ext = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
            $filename = Str::uuid() . '.' . $ext;
            $validated['foto'] = $file->storeAs('daftar-ulang', $filename, 'public');
        }

        $validated['ip_address'] = $request->ip();

        $daftarUlang = DaftarUlang::create($validated);

        return redirect()
            ->route('publik.daftar-ulang')
            ->with('daftar_ulang_sukses', [
                'nama' => $daftarUlang->nama,
                'waktu' => now()->format('d-m-Y H:i'),
            ]);
    }

    /**
     * Tampilkan daftar antrean daftar ulang di Web Admin.
     */
    public function index(Request $request): View
    {
        $query = DaftarUlang::query()->latest();

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('nis', 'like', "%{$q}%")
                    ->orWhere('nama_wali', 'like', "%{$q}%")
                    ->orWhere('hp_wali', 'like', "%{$q}%")
                    ->orWhere('kelas', 'like', "%{$q}%")
                    ->orWhere('kamar', 'like', "%{$q}%");
            });
        }

        $daftarUlangs = $query->paginate(15)->withQueryString();
        $totalMenunggu = DaftarUlang::count();
        $masukHariIni = DaftarUlang::whereDate('created_at', today())->count();

        return view('daftar-ulang.index', compact('daftarUlangs', 'totalMenunggu', 'masukHariIni'));
    }

    /**
     * Cari data santri untuk modal "Perbarui Data Santri".
     */
    public function cariSantri(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $nis = trim((string) $request->input('nis', ''));

        $query = Santri::query();

        if ($nis !== '' || $q !== '') {
            $query->where(function ($sub) use ($q, $nis) {
                if ($nis !== '') {
                    $sub->orWhere('nis', $nis)
                        ->orWhere('nis', 'like', "%{$nis}%");
                }
                if ($q !== '') {
                    $sub->orWhere('nama', 'like', "%{$q}%")
                        ->orWhere('nis', 'like', "%{$q}%");
                }
            });
        }

        if ($nis !== '') {
            $query->orderByRaw('CASE WHEN nis = ? THEN 0 ELSE 1 END', [$nis]);
        }

        $santris = $query->orderBy('nama')->limit(15)->get()->map(function (Santri $s) use ($nis) {
            return [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->nama,
                'tempat_lahir' => $s->tempat_lahir,
                'tanggal_lahir' => $s->tanggal_lahir ? $s->tanggal_lahir->format('Y-m-d') : null,
                'tanggal_lahir_label' => $s->tanggal_lahir ? $s->tanggal_lahir->format('d-m-Y') : null,
                'alamat' => $s->alamat,
                'nama_wali' => $s->nama_wali,
                'hp_wali' => $s->hp_wali,
                'kamar' => $s->kamar,
                'kelas' => $s->kelas,
                'tahun_masuk' => $s->tahun_masuk,
                'status' => $s->status,
                'foto_url' => $s->foto ? asset('storage/' . $s->foto) : null,
                'cocok_nis' => $nis !== '' && strcasecmp((string) $s->nis, $nis) === 0,
            ];
        });

        return response()->json(['data' => $santris]);
    }

    /**
     * Terapkan data daftar ulang ke santri terpilih, lalu hapus pengajuan dari antrean.
     */
    public function terapkan(Request $request, DaftarUlang $daftarUlang): RedirectResponse
    {
        $validated = $request->validate([
            'santri_id' => ['required', 'integer', 'exists:santris,id'],
        ], [
            'santri_id.required' => 'Pilih data santri yang akan diperbarui.',
            'santri_id.exists' => 'Data santri tidak ditemukan di database.',
        ]);

        $santri = Santri::findOrFail($validated['santri_id']);

        if (filled($daftarUlang->nis)) {
            $nisDipakaiLain = Santri::where('nis', $daftarUlang->nis)
                ->where('id', '!=', $santri->id)
                ->exists();

            if ($nisDipakaiLain) {
                return redirect()
                    ->route('admin.daftar-ulang.index')
                    ->with('error', "NIS {$daftarUlang->nis} sudah digunakan oleh santri lain di database. Periksa kembali santri yang dipilih.");
            }
        }

        DB::transaction(function () use ($daftarUlang, $santri) {
            $fields = [
                'nis',
                'nama',
                'tempat_lahir',
                'tanggal_lahir',
                'alamat',
                'nama_wali',
                'hp_wali',
                'kamar',
                'kelas',
                'tahun_masuk',
            ];

            foreach ($fields as $field) {
                $val = $daftarUlang->{$field};
                if (filled($val)) {
                    $santri->{$field} = $val;
                }
            }

            if (filled($daftarUlang->foto) && Storage::disk('public')->exists($daftarUlang->foto)) {
                $ext = pathinfo($daftarUlang->foto, PATHINFO_EXTENSION) ?: 'jpg';
                $newPath = 'foto-santri/' . Str::uuid() . '.' . $ext;
                Storage::disk('public')->move($daftarUlang->foto, $newPath);

                if (filled($santri->foto) && Storage::disk('public')->exists($santri->foto)) {
                    Storage::disk('public')->delete($santri->foto);
                }
                $santri->foto = $newPath;
            }

            $santri->save();
            $daftarUlang->delete();
        });

        return redirect()
            ->route('admin.daftar-ulang.index')
            ->with('success', "Data santri {$santri->nama} berhasil diperbarui dan dihapus dari antrean daftar ulang.");
    }

    /**
     * Hapus pengajuan daftar ulang dari antrean.
     */
    public function destroy(DaftarUlang $daftarUlang): RedirectResponse
    {
        if (filled($daftarUlang->foto) && Storage::disk('public')->exists($daftarUlang->foto)) {
            Storage::disk('public')->delete($daftarUlang->foto);
        }

        $nama = $daftarUlang->nama;
        $daftarUlang->delete();

        return redirect()
            ->route('admin.daftar-ulang.index')
            ->with('success', "Pengajuan daftar ulang atas nama {$nama} berhasil dihapus.");
    }
}
