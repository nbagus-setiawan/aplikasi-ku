<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PengurusRequest;
use App\Models\Pengurus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PengurusController extends Controller
{
    /**
     * Tampilkan daftar pengurus dengan pencarian, filter periode/status, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $query = Pengurus::query();

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhere('kelas', 'like', "%{$search}%")
                    ->orWhere('kamar', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_aktif') && $request->input('is_aktif') !== '' && $request->input('is_aktif') !== null) {
            $query->where('is_aktif', $request->boolean('is_aktif'));
        }

        if ($periode = $request->input('periode')) {
            $query->where('periode_mulai', $periode);
        }

        $paginator = $query->orderBy('is_aktif', 'desc')
            ->orderBy('id', 'asc')
            ->paginate($perPage);

        $listPeriode = Pengurus::whereNotNull('periode_mulai')
            ->where('periode_mulai', '!=', '')
            ->distinct()
            ->pluck('periode_mulai')
            ->sortDesc()
            ->values();

        return response()->json([
            'success' => true,
            'penguruses' => collect($paginator->items())->map(fn (Pengurus $pengurus) => $this->formatPengurus($pengurus))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'list_periode' => $listPeriode,
            ],
            'ringkasan' => [
                'total_aktif' => Pengurus::where('is_aktif', true)->count(),
                'total_semua' => Pengurus::count(),
            ],
        ]);
    }

    /**
     * Simpan data pengurus baru.
     */
    public function store(PengurusRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->storePhoto($request->file('foto'));
        }

        $pengurus = Pengurus::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Data pengurus berhasil ditambahkan.',
            'pengurus' => $this->formatPengurus($pengurus),
        ], 201);
    }

    /**
     * Tampilkan detail pengurus.
     */
    public function show(Pengurus $pengurus): JsonResponse
    {
        return response()->json([
            'success' => true,
            'pengurus' => $this->formatPengurus($pengurus),
        ]);
    }

    /**
     * Perbarui data pengurus.
     */
    public function update(PengurusRequest $request, Pengurus $pengurus): JsonResponse
    {
        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif', false);

        if ($request->hasFile('foto')) {
            if ($pengurus->foto && Storage::disk('public')->exists($pengurus->foto)) {
                Storage::disk('public')->delete($pengurus->foto);
            }
            $data['foto'] = $this->storePhoto($request->file('foto'));
        }

        $pengurus->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data pengurus berhasil diperbarui.',
            'pengurus' => $this->formatPengurus($pengurus->fresh()),
        ]);
    }

    /**
     * Hapus data pengurus beserta fotonya jika ada.
     */
    public function destroy(Pengurus $pengurus): JsonResponse
    {
        $nama = $pengurus->nama;

        if ($pengurus->foto && Storage::disk('public')->exists($pengurus->foto)) {
            Storage::disk('public')->delete($pengurus->foto);
        }

        $pengurus->delete();

        return response()->json([
            'success' => true,
            'message' => "Data pengurus {$nama} berhasil dihapus.",
        ]);
    }

    private function storePhoto($foto): string
    {
        $ext = strtolower($foto->getClientOriginalExtension()) ?: 'jpg';
        $filename = Str::uuid() . '.' . $ext;

        return $foto->storeAs('foto-pengurus', $filename, 'public');
    }

    private function formatPengurus(Pengurus $pengurus): array
    {
        return [
            'id' => $pengurus->id,
            'nama' => $pengurus->nama,
            'jabatan' => $pengurus->jabatan,
            'divisi' => $pengurus->divisi,
            'kelas' => $pengurus->kelas,
            'kamar' => $pengurus->kamar,
            'no_hp' => $pengurus->no_hp,
            'periode_mulai' => $pengurus->periode_mulai,
            'periode_selesai' => $pengurus->periode_selesai,
            'periode_teks' => $pengurus->periode_teks,
            'is_aktif' => (bool) $pengurus->is_aktif,
            'foto' => $pengurus->foto,
            'foto_url' => $pengurus->foto ? asset('storage/' . $pengurus->foto) : null,
            'updated_at' => $pengurus->updated_at?->format('d-m-Y H:i'),
        ];
    }
}
