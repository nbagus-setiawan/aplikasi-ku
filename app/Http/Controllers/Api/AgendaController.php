<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AgendaRequest;
use App\Models\Agenda;
use App\Models\Pengurus;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgendaController extends Controller
{
    /**
     * Tampilkan daftar agenda, data kalender bulanan, dan peringatan H-1.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 50);

        $bulan = max(1, min(12, (int) $request->integer('bulan', Carbon::now()->month)));
        $tahun = max(2000, min(2100, (int) $request->integer('tahun', Carbon::now()->year)));

        $agendasBulan = Agenda::with('pj:id,nama,jabatan')
            ->where(function ($q) use ($bulan, $tahun) {
                $q->where(function ($sub) use ($bulan, $tahun) {
                    $sub->whereMonth('mulai', $bulan)->whereYear('mulai', $tahun);
                })->orWhere(function ($sub) use ($bulan, $tahun) {
                    $sub->whereMonth('selesai', $bulan)->whereYear('selesai', $tahun);
                });
            })
            ->orderBy('mulai', 'asc')
            ->get()
            ->map(fn (Agenda $a) => $this->formatAgenda($a))
            ->values();

        $query = Agenda::with(['pj:id,nama,jabatan'])->orderBy('mulai', 'desc');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('judul', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($tglMulai = $request->input('tgl_mulai')) {
            $query->whereDate('mulai', '>=', $tglMulai);
        }

        if ($tglSelesai = $request->input('tgl_selesai')) {
            $query->whereDate('mulai', '<=', $tglSelesai);
        }

        $paginator = $query->paginate($perPage);

        $agendasBesok = Agenda::hMinusSatu()
            ->with('pj:id,nama,jabatan')
            ->get()
            ->map(fn (Agenda $a) => $this->formatAgenda($a))
            ->values();

        if ($agendasBesok->isNotEmpty()) {
            app(\App\Services\AgendaReminderService::class)->kirimPengingatHMinusSatu();
        }

        return response()->json([
            'success' => true,
            'agendas' => collect($paginator->items())->map(fn (Agenda $a) => $this->formatAgenda($a))->values(),
            'agendas_bulan' => $agendasBulan,
            'agendas_besok' => $agendasBesok,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'statistik' => [
                'total' => Agenda::count(),
                'draft' => Agenda::where('status', 'draft')->count(),
                'rencana' => Agenda::where('status', 'rencana')->count(),
                'berjalan' => Agenda::where('status', 'berjalan')->count(),
                'selesai' => Agenda::where('status', 'selesai')->count(),
            ],
            'pengurus_list' => Pengurus::where('is_aktif', true)
                ->orderBy('nama')
                ->get(['id', 'nama', 'jabatan']),
        ]);
    }

    /**
     * Simpan agenda kegiatan baru.
     */
    public function store(AgendaRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = $request->user()->id;

        $agenda = Agenda::create($validated);
        $agenda->load('pj:id,nama,jabatan');

        app(\App\Services\AgendaReminderService::class)->kirimPengingatHMinusSatu();

        return response()->json([
            'success' => true,
            'message' => 'Agenda kegiatan berhasil ditambahkan.',
            'agenda' => $this->formatAgenda($agenda),
        ], 201);
    }

    /**
     * Tampilkan detail agenda kegiatan.
     */
    public function show(Agenda $agenda): JsonResponse
    {
        $agenda->loadMissing(['pj:id,nama,jabatan', 'user:id,name']);

        return response()->json([
            'success' => true,
            'agenda' => $this->formatAgenda($agenda, true),
        ]);
    }

    /**
     * Perbarui data agenda kegiatan.
     */
    public function update(AgendaRequest $request, Agenda $agenda): JsonResponse
    {
        $agenda->update($request->validated());
        $agenda->load(['pj:id,nama,jabatan', 'user:id,name']);

        app(\App\Services\AgendaReminderService::class)->kirimPengingatHMinusSatu();

        return response()->json([
            'success' => true,
            'message' => 'Agenda kegiatan berhasil diperbarui.',
            'agenda' => $this->formatAgenda($agenda, true),
        ]);
    }

    /**
     * Hapus lunak (soft delete) agenda kegiatan.
     */
    public function destroy(Agenda $agenda): JsonResponse
    {
        $judul = $agenda->judul;
        $agenda->delete();

        return response()->json([
            'success' => true,
            'message' => "Agenda ({$judul}) berhasil dihapus.",
        ]);
    }

    private function formatAgenda(Agenda $agenda, bool $withDetail = false): array
    {
        $data = [
            'id' => $agenda->id,
            'judul' => $agenda->judul,
            'deskripsi' => $agenda->deskripsi,
            'mulai' => $agenda->mulai?->format('Y-m-d H:i'),
            'mulai_date' => $agenda->mulai?->format('Y-m-d'),
            'mulai_formatted' => $agenda->mulai?->format('d-m-Y H:i') ?? '-',
            'selesai' => $agenda->selesai?->format('Y-m-d H:i'),
            'selesai_formatted' => $agenda->selesai?->format('d-m-Y H:i') ?? '-',
            'lokasi' => $agenda->lokasi,
            'pj_id' => $agenda->pj_id,
            'penanggung_jawab' => $agenda->pj?->nama,
            'status' => $agenda->status,
        ];

        if ($withDetail) {
            $data['pembuat'] = $agenda->user?->name;
        }

        return $data;
    }
}
