<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PengurusRequest;
use App\Models\Pengurus;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PengurusController extends Controller
{
    private const KETUA_1_KEYWORDS = [
        'ubudiyah',
        'pendidikan',
        'khitobiah',
        'khitobah',
        'berjanzi',
        'manaqib',
    ];

    private const KETUA_2_KEYWORDS = [
        'jamaah',
        'keamanan',
        'kebersihan',
    ];

    private const KETUA_3_KEYWORDS = [
        'olahraga',
        'rois',
        'sarpras',
        'kesehatan',
    ];

    /**
     * Tampilkan daftar pengurus dengan pencarian, filter periode/status, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);
        $scopeKeywords = $this->scopeKeywordsForUser($request->user());

        $baseQuery = Pengurus::query();
        if ($scopeKeywords !== null) {
            $this->applyRoleScope($baseQuery, $scopeKeywords);
        }

        $query = (clone $baseQuery);

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%");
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

        $listPeriode = (clone $baseQuery)->whereNotNull('periode_mulai')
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
                'total_aktif' => (clone $baseQuery)->where('is_aktif', true)->count(),
                'total_semua' => (clone $baseQuery)->count(),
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
    public function show(Request $request, Pengurus $pengurus): JsonResponse
    {
        $scopeKeywords = $this->scopeKeywordsForUser($request->user());
        if ($scopeKeywords !== null && ! $this->isUnderScope($pengurus, $scopeKeywords)) {
            return response()->json([
                'success' => false,
                'code' => 'FORBIDDEN_ROLE',
                'message' => 'Pengurus ini berada di luar bidang naungan Anda.',
            ], 403);
        }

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

    private function scopeKeywordsForUser(?User $user): ?array
    {
        return match ($user?->resolvedRole()) {
            User::ROLE_KETUA_1 => self::KETUA_1_KEYWORDS,
            User::ROLE_KETUA_2 => self::KETUA_2_KEYWORDS,
            User::ROLE_KETUA_3 => self::KETUA_3_KEYWORDS,
            default => null,
        };
    }

    private function applyRoleScope($query, array $keywords): void
    {
        $query->where(function ($outer) use ($keywords) {
            foreach ($keywords as $kw) {
                $outer->orWhereRaw('LOWER(COALESCE(divisi, \'\')) LIKE ?', ["%{$kw}%"])
                    ->orWhereRaw('LOWER(COALESCE(jabatan, \'\')) LIKE ?', ["%{$kw}%"]);
            }
        });
    }

    private function isUnderScope(Pengurus $pengurus, array $keywords): bool
    {
        $haystack = mb_strtolower(($pengurus->divisi ?? '') . ' ' . ($pengurus->jabatan ?? ''));
        foreach ($keywords as $kw) {
            if (str_contains($haystack, $kw)) {
                return true;
            }
        }

        return false;
    }
}
