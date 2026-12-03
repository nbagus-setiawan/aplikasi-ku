<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Halaman;
use App\Models\HalamanRevisi;
use App\Services\HalamanBlockService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HalamanController extends Controller
{
    public function __construct(protected HalamanBlockService $blockService)
    {
    }

    /**
     * Ambil data blok beranda dan riwayat revisi terbaru.
     */
    public function beranda(): JsonResponse
    {
        $halaman = $this->resolveBeranda();

        return response()->json([
            'success' => true,
            'halaman' => $this->formatHalaman($halaman),
            'revisis' => $this->getRevisiList($halaman),
            'allowed_block_types' => HalamanBlockService::ALLOWED_BLOCK_TYPES,
        ]);
    }

    /**
     * Simpan perubahan blok beranda (draft/terbit) dengan sanitasi HTML & pencatatan revisi.
     */
    public function updateBeranda(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:draft,terbit'],
            'blocks' => ['required', 'array', 'min:1'],
            'catatan_revisi' => ['nullable', 'string', 'max:255'],
        ], [
            'judul.required' => 'Judul halaman wajib diisi.',
            'status.required' => 'Status halaman wajib dipilih.',
            'blocks.required' => 'Blok konten tidak boleh kosong.',
        ]);

        $halaman = $this->resolveBeranda();
        $sanitizedBlocks = $this->blockService->sanitizeBlocks($validated['blocks']);

        if (! empty($halaman->konten)) {
            HalamanRevisi::create([
                'halaman_id' => $halaman->id,
                'konten' => $halaman->konten,
                'catatan' => $validated['catatan_revisi'] ?? ($validated['status'] === 'terbit' ? 'Publikasi Beranda' : 'Simpan Draf'),
                'user_id' => Auth::id(),
            ]);
        }

        $halaman->judul = $this->blockService->sanitizeString($validated['judul']);
        $halaman->konten = $sanitizedBlocks;
        $halaman->status = $validated['status'];
        if ($validated['status'] === 'terbit') {
            $halaman->published_at = Carbon::now();
        }
        $halaman->user_id = Auth::id();
        $halaman->save();

        $pesan = $validated['status'] === 'terbit'
            ? 'Beranda berhasil diterbitkan.'
            : 'Draf beranda berhasil disimpan.';

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'halaman' => $this->formatHalaman($halaman->fresh()),
            'revisis' => $this->getRevisiList($halaman),
        ]);
    }

    /**
     * Pulihkan konten beranda dari salah satu riwayat revisi.
     */
    public function restoreRevisi(Halaman $halaman, HalamanRevisi $revisi): JsonResponse
    {
        if ($revisi->halaman_id !== $halaman->id) {
            return response()->json([
                'success' => false,
                'message' => 'Revisi tidak valid untuk halaman ini.',
            ], 422);
        }

        HalamanRevisi::create([
            'halaman_id' => $halaman->id,
            'konten' => $halaman->konten,
            'catatan' => 'Cadangan otomatis sebelum dipulihkan ke revisi #' . $revisi->id,
            'user_id' => Auth::id(),
        ]);

        $halaman->konten = $revisi->konten;
        $halaman->user_id = Auth::id();
        $halaman->save();

        return response()->json([
            'success' => true,
            'message' => 'Konten beranda berhasil dipulihkan dari revisi ' . $revisi->created_at->format('d-m-Y H:i') . '.',
            'halaman' => $this->formatHalaman($halaman->fresh()),
            'revisis' => $this->getRevisiList($halaman),
        ]);
    }

    private function resolveBeranda(): Halaman
    {
        $halaman = Halaman::firstOrCreate(
            ['is_beranda' => true],
            [
                'slug' => 'beranda',
                'judul' => 'Beranda Utama',
                'konten' => $this->blockService->getDefaultBerandaBlocks(),
                'status' => 'terbit',
                'published_at' => Carbon::now(),
                'user_id' => Auth::id(),
            ]
        );

        if (empty($halaman->konten)) {
            $halaman->konten = $this->blockService->getDefaultBerandaBlocks();
            $halaman->save();
        }

        return $halaman;
    }

    private function formatHalaman(Halaman $h): array
    {
        return [
            'id' => $h->id,
            'judul' => $h->judul,
            'slug' => $h->slug,
            'status' => $h->status,
            'published_at_formatted' => $h->published_at?->format('d-m-Y H:i'),
            'blocks' => is_array($h->konten) ? array_values($h->konten) : [],
        ];
    }

    private function getRevisiList(Halaman $halaman): array
    {
        return $halaman->revisis()
            ->with('user:id,name')
            ->take(15)
            ->get()
            ->map(fn (HalamanRevisi $r) => [
                'id' => $r->id,
                'catatan' => $r->catatan ?: 'Perubahan Beranda',
                'created_at_formatted' => $r->created_at?->format('d-m-Y H:i') ?? '-',
                'user_name' => $r->user?->name ?? 'Sekretaris',
                'jumlah_blok' => is_array($r->konten) ? count($r->konten) : 0,
            ])
            ->values()
            ->all();
    }
}
