<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SantriRequest;
use App\Models\Pengaturan;
use App\Models\Santri;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SantriController extends Controller
{
    /**
     * Tampilkan daftar santri dengan pencarian, filter, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);
        $minimalOnly = ! ($request->user()?->permissions()['santri'] ?? false);

        $query = $this->applyFilters(Santri::query(), $request);
        $paginator = $query->orderBy('nama', 'asc')->orderBy('id', 'asc')->paginate($perPage);

        $listKelas = $minimalOnly
            ? collect()
            : Santri::whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->distinct()
                ->pluck('kelas')
                ->sort()
                ->values();

        $listKamar = $minimalOnly
            ? collect()
            : Santri::whereNotNull('kamar')
                ->where('kamar', '!=', '')
                ->distinct()
                ->pluck('kamar')
                ->sort()
                ->values();

        return response()->json([
            'success' => true,
            'santris' => collect($paginator->items())->map(fn (Santri $santri) => $this->formatSantri($santri, $minimalOnly))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'list_kelas' => $listKelas,
                'list_kamar' => $listKamar,
            ],
            'ringkasan' => [
                'total_aktif' => Santri::where('status', 'aktif')->count(),
                'total_semua' => Santri::count(),
            ],
        ]);
    }

    /**
     * Simpan data santri baru.
     */
    public function store(SantriRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->storePhoto($request->file('foto'));
        }

        $santri = Santri::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Data santri berhasil ditambahkan.',
            'santri' => $this->formatSantri($santri),
        ], 201);
    }

    /**
     * Tampilkan detail biodata santri.
     */
    public function show(Request $request, Santri $santri): JsonResponse
    {
        $minimalOnly = ! ($request->user()?->permissions()['santri'] ?? false);

        return response()->json([
            'success' => true,
            'santri' => $this->formatSantri($santri, $minimalOnly),
        ]);
    }

    /**
     * Perbarui data santri.
     */
    public function update(SantriRequest $request, Santri $santri): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            if ($santri->foto && Storage::disk('public')->exists($santri->foto)) {
                Storage::disk('public')->delete($santri->foto);
            }
            $data['foto'] = $this->storePhoto($request->file('foto'));
        }

        $santri->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data santri berhasil diperbarui.',
            'santri' => $this->formatSantri($santri->fresh()),
        ]);
    }

    /**
     * Hapus data santri secara lunak (soft delete).
     */
    public function destroy(Santri $santri): JsonResponse
    {
        $nama = $santri->nama;
        $santri->delete();

        return response()->json([
            'success' => true,
            'message' => "Data santri {$nama} berhasil dihapus.",
        ]);
    }

    /**
     * Unduh daftar rekap santri dalam format PDF.
     */
    public function cetakDaftar(Request $request): Response
    {
        $santris = $this->applyFilters(Santri::query(), $request)
            ->orderBy('nama', 'asc')
            ->get();

        $pengaturans = Pengaturan::getAllKeyValues();

        $pdf = Pdf::loadView('santri.pdf-daftar', compact('santris', 'pengaturans'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('daftar-santri-' . date('Ymd-His') . '.pdf');
    }

    /**
     * Unduh kartu biodata perorangan santri dalam format PDF.
     */
    public function cetakBiodata(Santri $santri): Response
    {
        $pengaturans = Pengaturan::getAllKeyValues();

        $pdf = Pdf::loadView('santri.pdf-biodata', compact('santri', 'pengaturans'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("biodata-santri-{$santri->nis}.pdf");
    }

    private function applyFilters(Builder $query, Request $request): Builder
    {
        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($kelas = $request->input('kelas')) {
            $query->where('kelas', $kelas);
        }

        if ($kamar = $request->input('kamar')) {
            $query->where('kamar', $kamar);
        }

        return $query;
    }

    private function storePhoto($foto): string
    {
        $ext = strtolower($foto->getClientOriginalExtension()) ?: 'jpg';
        $filename = Str::uuid() . '.' . $ext;

        return $foto->storeAs('foto-santri', $filename, 'public');
    }

    private function formatSantri(Santri $santri, bool $minimalOnly = false): array
    {
        if ($minimalOnly) {
            return [
                'id' => $santri->id,
                'nis' => $santri->nis,
                'nama' => $santri->nama,
                'tempat_lahir' => null,
                'tanggal_lahir' => null,
                'tanggal_lahir_formatted' => null,
                'alamat' => null,
                'nama_wali' => null,
                'hp_wali' => null,
                'kamar' => null,
                'kelas' => null,
                'tahun_masuk' => null,
                'status' => $santri->status,
                'foto' => null,
                'foto_url' => null,
                'updated_at' => null,
                'is_minimal' => true,
            ];
        }

        return [
            'id' => $santri->id,
            'nis' => $santri->nis,
            'nama' => $santri->nama,
            'tempat_lahir' => $santri->tempat_lahir,
            'tanggal_lahir' => $santri->tanggal_lahir?->format('Y-m-d'),
            'tanggal_lahir_formatted' => $santri->tanggal_lahir?->format('d-m-Y'),
            'alamat' => $santri->alamat,
            'nama_wali' => $santri->nama_wali,
            'hp_wali' => $santri->hp_wali,
            'kamar' => $santri->kamar,
            'kelas' => $santri->kelas,
            'tahun_masuk' => $santri->tahun_masuk,
            'status' => $santri->status,
            'foto' => $santri->foto,
            'foto_url' => $santri->foto ? asset('storage/' . $santri->foto) : null,
            'updated_at' => $santri->updated_at?->format('d-m-Y H:i'),
        ];
    }
}
