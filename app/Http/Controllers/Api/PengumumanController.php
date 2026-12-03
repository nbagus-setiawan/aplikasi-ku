<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PengumumanController extends Controller
{
    /**
     * Daftar pengumuman admin dengan pencarian, filter, dan statistik.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);
        $query = Pengumuman::with('user:id,name');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($sq) use ($search) {
                $sq->where('judul', 'like', "%{$search}%")
                    ->orWhere('isi', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($kategori = $request->input('kategori')) {
            $query->where('kategori', $kategori);
        }

        $paginator = $query->orderByDesc('is_pinned')
            ->orderByDesc('tgl_tayang')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'pengumumans' => collect($paginator->items())->map(
                fn (Pengumuman $p) => $this->formatPengumuman($p)
            )->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'statistik' => [
                'total' => Pengumuman::count(),
                'terbit' => Pengumuman::where('status', 'terbit')->count(),
                'draft' => Pengumuman::where('status', 'draft')->count(),
                'disematkan' => Pengumuman::where('is_pinned', true)->count(),
            ],
            'kategori_list' => Pengumuman::distinct()->whereNotNull('kategori')->pluck('kategori')->values(),
        ]);
    }

    /**
     * Detail pengumuman.
     */
    public function show(Pengumuman $pengumuman): JsonResponse
    {
        $pengumuman->load('user:id,name');

        return response()->json([
            'success' => true,
            'pengumuman' => $this->formatPengumuman($pengumuman),
        ]);
    }

    /**
     * Simpan pengumuman baru.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePengumuman($request);
        $data['slug'] = $this->generateUniqueSlug($request->input('slug') ?: $data['judul']);
        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['user_id'] = Auth::id();

        if ($request->hasFile('gambar') && $request->file('gambar')->isValid()) {
            Storage::disk('public')->makeDirectory('pengumuman');
            $ext = strtolower($request->file('gambar')->getClientOriginalExtension()) ?: 'jpg';
            $fileName = Str::random(40) . '.' . $ext;
            $data['gambar'] = $request->file('gambar')->storeAs('pengumuman', $fileName, 'public');
        }

        $pengumuman = Pengumuman::create($data);
        $pengumuman->load('user:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman baru berhasil disimpan.',
            'pengumuman' => $this->formatPengumuman($pengumuman),
        ], 201);
    }

    /**
     * Perbarui pengumuman.
     */
    public function update(Request $request, Pengumuman $pengumuman): JsonResponse
    {
        $data = $this->validatePengumuman($request, $pengumuman->id);

        if ($request->filled('slug') && $request->input('slug') !== $pengumuman->slug) {
            $data['slug'] = $this->generateUniqueSlug((string) $request->input('slug'), $pengumuman->id);
        }

        $data['is_pinned'] = $request->boolean('is_pinned');

        if ($request->boolean('hapus_gambar')) {
            if ($pengumuman->gambar && Storage::disk('public')->exists($pengumuman->gambar)) {
                Storage::disk('public')->delete($pengumuman->gambar);
            }
            $data['gambar'] = null;
        } elseif ($request->hasFile('gambar') && $request->file('gambar')->isValid()) {
            if ($pengumuman->gambar && Storage::disk('public')->exists($pengumuman->gambar)) {
                Storage::disk('public')->delete($pengumuman->gambar);
            }
            Storage::disk('public')->makeDirectory('pengumuman');
            $ext = strtolower($request->file('gambar')->getClientOriginalExtension()) ?: 'jpg';
            $fileName = Str::random(40) . '.' . $ext;
            $data['gambar'] = $request->file('gambar')->storeAs('pengumuman', $fileName, 'public');
        }

        $pengumuman->update($data);
        $pengumuman->load('user:id,name');

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil diperbarui.',
            'pengumuman' => $this->formatPengumuman($pengumuman),
        ]);
    }

    /**
     * Hapus pengumuman beserta gambarnya.
     */
    public function destroy(Pengumuman $pengumuman): JsonResponse
    {
        $judul = $pengumuman->judul;
        if ($pengumuman->gambar && Storage::disk('public')->exists($pengumuman->gambar)) {
            Storage::disk('public')->delete($pengumuman->gambar);
        }

        $pengumuman->forceDelete();

        return response()->json([
            'success' => true,
            'message' => "Pengumuman ({$judul}) berhasil dihapus.",
        ]);
    }

    private function validatePengumuman(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('pengumumans', 'slug')->ignore($ignoreId)],
            'kategori' => ['required', 'string', 'max:50'],
            'isi' => ['required', 'string'],
            'gambar' => ['nullable', 'file', 'extensions:jpeg,png,jpg,webp', 'max:5120'],
            'posisi_gambar' => ['nullable', 'string', 'max:50'],
            'tgl_tayang' => ['required', 'date'],
            'tgl_kedaluwarsa' => ['nullable', 'date', 'after_or_equal:tgl_tayang'],
            'is_pinned' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,terbit'],
        ], [
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'kategori.required' => 'Kategori pengumuman wajib dipilih.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
            'gambar.extensions' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'tgl_tayang.required' => 'Tanggal tayang wajib diisi.',
            'tgl_kedaluwarsa.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sebelum tanggal tayang.',
            'status.required' => 'Status publikasi wajib dipilih.',
        ]);
    }

    private function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($source);
        if ($baseSlug === '') {
            $baseSlug = 'pengumuman-' . Str::lower(Str::random(6));
        }

        $slug = $baseSlug;
        $counter = 1;
        while (
            Pengumuman::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function formatPengumuman(Pengumuman $p): array
    {
        return [
            'id' => $p->id,
            'judul' => $p->judul,
            'slug' => $p->slug,
            'kategori' => $p->kategori,
            'isi' => $p->isi,
            'gambar' => $p->gambar,
            'gambar_url' => $p->gambar ? asset('storage/' . $p->gambar) : null,
            'posisi_gambar' => $p->posisi_gambar,
            'tgl_tayang' => $p->tgl_tayang?->toDateString(),
            'tgl_tayang_formatted' => $p->formatted_tgl_tayang,
            'tgl_kedaluwarsa' => $p->tgl_kedaluwarsa?->toDateString(),
            'tgl_kedaluwarsa_formatted' => $p->tgl_kedaluwarsa ? $p->formatted_tgl_kedaluwarsa : null,
            'is_pinned' => (bool) $p->is_pinned,
            'status' => $p->status,
            'pembuat' => $p->user?->name,
        ];
    }
}
