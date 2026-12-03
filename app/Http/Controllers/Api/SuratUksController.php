<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuratUksController as WebSuratUksController;
use App\Models\KasTransaksi;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\SuratUks;
use App\Models\UksTransaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SuratUksController extends Controller
{
    /**
     * Tampilkan daftar surat UKS, statistik real-time, dan daftar ringkas santri aktif.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 50);
        $query = SuratUks::query()->latest('id');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($search) {
                $sub->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('kode_verifikasi', 'like', "%{$search}%")
                    ->orWhere('nama_santri', 'like', "%{$search}%")
                    ->orWhere('kelas', 'like', "%{$search}%")
                    ->orWhere('asrama', 'like', "%{$search}%");
            });
        }

        if ($jenis = $request->input('jenis')) {
            $query->where('jenis', $jenis);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $hasStatusPembayaran = Schema::hasColumn('surat_uks', 'status_pembayaran');
        if ($hasStatusPembayaran && ($statusPembayaran = $request->input('status_pembayaran'))) {
            $query->where('status_pembayaran', $statusPembayaran);
        }

        if ($bulan = $request->input('bulan')) {
            $parts = explode('-', $bulan);
            if (count($parts) === 2) {
                $start = Carbon::createFromDate((int) $parts[0], (int) $parts[1], 1)->startOfMonth()->toDateString();
                $end = Carbon::createFromDate((int) $parts[0], (int) $parts[1], 1)->endOfMonth()->toDateString();
                $query->whereBetween('tanggal_pembelian', [$start, $end]);
            }
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'surat_uks' => collect($paginator->items())->map(fn (SuratUks $s) => $this->formatItem($s))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'stats' => $this->buildStats(),
            'santri_aktif' => Santri::where('status', 'aktif')
                ->orderBy('nama')
                ->get(['id', 'nama', 'kelas', 'kamar'])
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'nama' => $s->nama,
                    'kelas' => $s->kelas ?? '',
                    'asrama' => $s->kamar ?? '',
                ])->values(),
        ]);
    }

    /**
     * Ambil ringkasan statistik real-time Surat UKS.
     */
    public function stats(): JsonResponse
    {
        return response()->json(array_merge(
            ['success' => true],
            $this->buildStats()
        ));
    }

    /**
     * Catat manual pengeluaran surat UKS (terjual) baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_pembelian' => ['nullable', 'date'],
            'nama_santri' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'asrama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:pulang,sakit'],
            'batas_surat' => ['nullable', 'date'],
            'status_pembayaran' => ['required', 'in:lunas,bon'],
            'file_surat' => ['nullable', 'file', 'extensions:pdf,doc,docx,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'nama_santri.required' => 'Nama santri wajib diisi.',
            'kelas.required' => 'Kelas santri wajib diisi.',
            'asrama.required' => 'Kamar / asrama santri wajib diisi.',
            'jenis.required' => 'Pilih jenis surat izin (pulang atau sakit).',
            'status_pembayaran.required' => 'Pilih status pembayaran (Lunas atau Bon).',
            'file_surat.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $tanggal = ! empty($validated['tanggal_pembelian']) ? Carbon::parse($validated['tanggal_pembelian']) : Carbon::today();
        $batasSurat = ! empty($validated['batas_surat']) ? Carbon::parse($validated['batas_surat']) : null;
        $filePath = null;

        if ($request->hasFile('file_surat') && $request->file('file_surat')->isValid()) {
            $filePath = $request->file('file_surat')->store('surat-uks', 'public');
        }

        $kode = SuratUks::generateKodeVerifikasi();
        $userId = $request->user()->id;

        $surat = DB::transaction(function () use ($validated, $tanggal, $batasSurat, $filePath, $kode, $userId) {
            $item = SuratUks::create([
                'nomor_surat' => $kode,
                'kode_verifikasi' => $kode,
                'jenis' => $validated['jenis'],
                'tanggal_cetak' => $tanggal,
                'tanggal_pembelian' => $tanggal,
                'batas_surat' => $batasSurat,
                'nama_santri' => $validated['nama_santri'],
                'kelas' => $validated['kelas'],
                'asrama' => $validated['asrama'],
                'status' => 'terjual',
                'status_pembayaran' => $validated['status_pembayaran'],
                'harga' => 5000,
                'file_surat' => $filePath,
                'user_id' => $userId,
            ]);

            $this->catatKeKasUks($item, $userId);

            return $item;
        });

        $pesanKas = ($validated['status_pembayaran'] === 'lunas')
            ? ' Tercatat di Kas UKS (menunggu pengajuan ke Bendahara).'
            : ' Berstatus BON.';

        return response()->json([
            'success' => true,
            'message' => "Surat izin {$kode} a.n {$validated['nama_santri']} berhasil dicatat.{$pesanKas}",
            'surat_uk' => $this->formatItem($surat),
        ], 201);
    }

    /**
     * Tampilkan detail surat UKS.
     */
    public function show(SuratUks $suratUk): JsonResponse
    {
        return response()->json([
            'success' => true,
            'surat_uk' => $this->formatItem($suratUk),
        ]);
    }

    /**
     * Perbarui data surat UKS.
     */
    public function update(Request $request, SuratUks $suratUk): JsonResponse
    {
        $validated = $request->validate([
            'tanggal_pembelian' => ['nullable', 'date'],
            'nama_santri' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'asrama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:pulang,sakit'],
            'batas_surat' => ['nullable', 'date'],
            'status_pembayaran' => ['required', 'in:lunas,bon'],
            'file_surat' => ['nullable', 'file', 'extensions:pdf,doc,docx,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $tanggalLama = $suratUk->tanggal_pembelian;
        $jenisLama = $suratUk->jenis;
        $tanggalBaru = ! empty($validated['tanggal_pembelian']) ? Carbon::parse($validated['tanggal_pembelian']) : ($tanggalLama ?? Carbon::today());
        $batasSurat = ! empty($validated['batas_surat']) ? Carbon::parse($validated['batas_surat']) : null;

        $dataUpdate = [
            'nama_santri' => $validated['nama_santri'],
            'kelas' => $validated['kelas'],
            'asrama' => $validated['asrama'],
            'jenis' => $validated['jenis'],
            'tanggal_pembelian' => $tanggalBaru,
            'batas_surat' => $batasSurat,
            'status_pembayaran' => $validated['status_pembayaran'],
            'status' => $suratUk->status === 'kembali' ? 'kembali' : 'terjual',
        ];

        if ($request->hasFile('file_surat') && $request->file('file_surat')->isValid()) {
            $dataUpdate['file_surat'] = $request->file('file_surat')->store('surat-uks', 'public');
        }

        DB::transaction(function () use ($request, $suratUk, $dataUpdate) {
            $suratUk->update($dataUpdate);
            $this->catatKeKasUks($suratUk->fresh(), $request->user()?->id);
        });

        return response()->json([
            'success' => true,
            'message' => "Data surat UKS {$suratUk->nomor_surat} berhasil diperbarui.",
            'surat_uk' => $this->formatItem($suratUk->fresh()),
        ]);
    }

    /**
     * Terbitkan stok blangko surat UKS kosong (kode 4-digit).
     */
    public function generateBlangko(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:pulang,sakit'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'tanggal_cetak' => ['nullable', 'date'],
        ], [
            'jumlah.required' => 'Jumlah blangko wajib diisi.',
            'jumlah.min' => 'Jumlah blangko minimal 1 lembar.',
        ]);

        $tanggalCetak = ! empty($validated['tanggal_cetak']) ? Carbon::parse($validated['tanggal_cetak']) : Carbon::today();
        $userId = $request->user()->id;
        $created = [];

        DB::transaction(function () use ($validated, $tanggalCetak, $userId, &$created) {
            for ($i = 0; $i < (int) $validated['jumlah']; $i++) {
                $kode = SuratUks::generateKodeVerifikasi();
                $created[] = SuratUks::create([
                    'nomor_surat' => $kode,
                    'kode_verifikasi' => $kode,
                    'jenis' => $validated['jenis'],
                    'tanggal_cetak' => $tanggalCetak,
                    'harga' => 5000,
                    'status' => 'tersedia',
                    'user_id' => $userId,
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($created) . ' lembar blangko surat UKS berhasil diterbitkan.',
            'jumlah_dibuat' => count($created),
        ], 201);
    }

    /**
     * Cek kode verifikasi 4-digit secara real-time.
     */
    public function cekKode(Request $request): JsonResponse
    {
        $kode = strtoupper(trim((string) $request->input('kode', '')));
        if (strlen($kode) < 4) {
            return response()->json(['found' => false, 'pesan' => 'Masukkan 4 karakter kode surat.']);
        }

        $surat = SuratUks::where('kode_verifikasi', $kode)->first();
        if (! $surat) {
            return response()->json([
                'found' => false,
                'status' => 'tidak_ada',
                'pesan' => 'Kode Tidak Terdaftar',
            ]);
        }

        return response()->json([
            'found' => true,
            'surat_uk' => $this->formatItem($surat),
            'is_tersedia' => $surat->status === 'tersedia',
            'pesan' => $surat->status === 'tersedia'
                ? "Tersedia ({$surat->jenis_label})"
                : "Terpakai a.n {$surat->nama_santri}",
        ]);
    }

    /**
     * Catat penjualan blangko menggunakan kode 4-digit.
     */
    public function catatTerjualKode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_verifikasi' => ['required', 'string', 'size:4'],
            'nama_santri' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'asrama' => ['required', 'string', 'max:100'],
            'tanggal_pembelian' => ['nullable', 'date'],
            'batas_surat' => ['nullable', 'date'],
            'status_pembayaran' => ['nullable', 'in:lunas,bon'],
        ], [
            'kode_verifikasi.required' => 'Kode verifikasi 4-digit wajib diisi.',
            'kode_verifikasi.size' => 'Kode verifikasi harus tepat 4 karakter.',
            'nama_santri.required' => 'Nama santri wajib diisi.',
            'kelas.required' => 'Kelas santri wajib diisi.',
            'asrama.required' => 'Asrama santri wajib diisi.',
        ]);

        $kode = strtoupper(trim($validated['kode_verifikasi']));
        $suratUk = SuratUks::where('kode_verifikasi', $kode)->first();

        if (! $suratUk) {
            return response()->json([
                'success' => false,
                'message' => "Kode {$kode} tidak ditemukan dalam daftar blangko surat UKS.",
            ], 404);
        }

        if ($suratUk->status !== 'tersedia') {
            return response()->json([
                'success' => false,
                'message' => "Surat dengan kode {$kode} sudah pernah dipakai oleh {$suratUk->nama_santri}.",
            ], 422);
        }

        $tanggalPembelian = ! empty($validated['tanggal_pembelian']) ? Carbon::parse($validated['tanggal_pembelian']) : Carbon::today();
        $batasSurat = ! empty($validated['batas_surat']) ? Carbon::parse($validated['batas_surat']) : null;
        $statusPembayaran = $validated['status_pembayaran'] ?? 'lunas';

        DB::transaction(function () use ($suratUk, $validated, $tanggalPembelian, $batasSurat, $statusPembayaran) {
            $suratUk->update([
                'status' => 'terjual',
                'status_pembayaran' => $statusPembayaran,
                'nama_santri' => $validated['nama_santri'],
                'kelas' => $validated['kelas'],
                'asrama' => $validated['asrama'],
                'tanggal_pembelian' => $tanggalPembelian,
                'batas_surat' => $batasSurat,
            ]);

            $this->catatKeKasUks($suratUk->fresh(), auth()->id());
        });

        return response()->json([
            'success' => true,
            'message' => "Surat {$kode} a.n {$validated['nama_santri']} berhasil dicatat terjual.",
            'surat_uk' => $this->formatItem($suratUk->fresh()),
        ]);
    }

    /**
     * Tandai santri telah kembali ke pondok.
     */
    public function tandaiKembali(SuratUks $suratUk): JsonResponse
    {
        $suratUk->update([
            'status' => 'kembali',
            'tanggal_kembali_riil' => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Santri {$suratUk->nama_santri} ditandai sudah kembali ke pondok.",
            'surat_uk' => $this->formatItem($suratUk->fresh()),
        ]);
    }

    /**
     * Lunasi surat UKS berstatus Bon.
     */
    public function lunasi(SuratUks $suratUk): JsonResponse
    {
        if ($suratUk->status_pembayaran === 'lunas') {
            return response()->json([
                'success' => true,
                'message' => "Surat a.n {$suratUk->nama_santri} sudah berstatus Lunas.",
                'surat_uk' => $this->formatItem($suratUk),
            ]);
        }

        DB::transaction(function () use ($suratUk) {
            $suratUk->update(['status_pembayaran' => 'lunas']);
            $this->catatKeKasUks($suratUk->fresh(), auth()->id());
        });

        return response()->json([
            'success' => true,
            'message' => "Pembayaran surat a.n {$suratUk->nama_santri} berhasil dilunasi.",
            'surat_uk' => $this->formatItem($suratUk->fresh()),
        ]);
    }

    /**
     * Sinkronkan seluruh kas penjualan UKS ke Bendahara.
     */
    public function syncKas(): JsonResponse
    {
        if (Schema::hasTable('kas_transaksis')) {
            $suratList = SuratUks::whereIn('status', ['terjual', 'kembali'])
                ->whereNotNull('tanggal_pembelian')
                ->get(['jenis', 'tanggal_pembelian']);

            $periods = [];
            foreach ($suratList as $s) {
                $y = (int) $s->tanggal_pembelian->format('Y');
                $m = (int) $s->tanggal_pembelian->format('m');
                $periods["{$s->jenis}_{$y}_{$m}"] = [$s->jenis, $y, $m];
            }

            foreach ($periods as [$jenis, $y, $m]) {
                WebSuratUksController::syncKasBulanan($jenis, $y, $m);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Seluruh data kas surat UKS berhasil disinkronkan ke Bendahara.',
        ]);
    }

    /**
     * Unduh PDF surat UKS.
     */
    public function cetakPdf(SuratUks $suratUk): Response
    {
        $pengaturans = Pengaturan::getAllKeyValues();
        $suratList = collect([$suratUk]);

        $pdf = Pdf::loadView('surat-uks.pdf', compact('suratList', 'pengaturans'))
            ->setPaper([0, 0, 198.43, 841.89], 'portrait');

        $slug = Str::slug($suratUk->nomor_surat);
        $filename = "surat-uks-{$suratUk->kode_verifikasi}-{$slug}.pdf";

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Hapus surat UKS (soft delete) dan sinkronkan kas.
     */
    public function destroy(SuratUks $suratUk): JsonResponse
    {
        $nomor = $suratUk->nomor_surat;

        DB::transaction(function () use ($suratUk, $nomor) {
            $tgl = $suratUk->tanggal_pembelian;
            $jenis = $suratUk->jenis;
            $kasId = $suratUk->kas_transaksi_id;

            $suratUk->nomor_surat = $nomor . '-BATAL-' . $suratUk->id;
            $suratUk->saveQuietly();
            $suratUk->delete();

            if (Schema::hasTable('uks_transaksis')) {
                UksTransaksi::where('surat_uks_id', $suratUk->id)
                    ->whereNull('laporan_keuangan_id')
                    ->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Data surat UKS {$nomor} berhasil dihapus.",
        ]);
    }

    private function buildStats(): array
    {
        $hasStatusPembayaran = Schema::hasColumn('surat_uks', 'status_pembayaran');

        $totalLunas = $hasStatusPembayaran
            ? SuratUks::whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'lunas')->count()
            : SuratUks::whereIn('status', ['terjual', 'kembali'])->count();

        $totalBon = $hasStatusPembayaran
            ? SuratUks::whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'bon')->count()
            : 0;

        return [
            'total_tercetak' => SuratUks::count(),
            'jumlah_terjual' => SuratUks::whereIn('status', ['terjual', 'kembali'])->count(),
            'total_lunas' => $totalLunas,
            'total_bon' => $totalBon,
            'total_kas_lunas' => $totalLunas * 5000,
            'total_kas_bon' => $totalBon * 5000,
            'total_sisa_stok' => SuratUks::tersedia()->count(),
            'badge_aktif' => SuratUks::where('status', 'terjual')->count(),
        ];
    }

    private function formatItem(SuratUks $s): array
    {
        return [
            'id' => $s->id,
            'nomor_surat' => $s->nomor_surat,
            'kode_verifikasi' => $s->kode_verifikasi,
            'jenis' => $s->jenis,
            'jenis_label' => $s->jenis_label,
            'tanggal_cetak' => $s->tanggal_cetak?->format('Y-m-d'),
            'tanggal_cetak_formatted' => $s->tanggal_cetak?->format('d-m-Y') ?? '-',
            'tanggal_pembelian' => $s->tanggal_pembelian?->format('Y-m-d'),
            'tanggal_pembelian_formatted' => $s->tanggal_pembelian?->format('d-m-Y') ?? '-',
            'batas_surat' => $s->batas_surat?->format('Y-m-d'),
            'batas_surat_formatted' => $s->batas_surat?->format('d-m-Y'),
            'nama_santri' => $s->nama_santri,
            'kelas' => $s->kelas,
            'asrama' => $s->asrama,
            'harga' => (float) ($s->harga ?? 5000),
            'formatted_harga' => $s->formatted_harga,
            'status' => $s->status,
            'status_pembayaran' => $s->status_pembayaran ?? 'lunas',
            'tanggal_kembali_riil_formatted' => $s->tanggal_kembali_riil?->format('d-m-Y H:i'),
            'file_url' => $s->file_url,
            'file_bukti_url' => $s->file_bukti_url,
        ];
    }

    private function catatKeKasUks(?SuratUks $surat, ?int $userId): void
    {
        if (! $surat || ! Schema::hasTable('uks_transaksis')) {
            return;
        }
        if (! in_array($surat->status, ['terjual', 'kembali'], true)) {
            return;
        }
        if (($surat->status_pembayaran ?? 'lunas') !== 'lunas') {
            return;
        }
        if (UksTransaksi::where('surat_uks_id', $surat->id)->exists()) {
            return;
        }

        $harga = (int) ($surat->harga ?? 5000);
        $jenisLabel = $surat->jenis === 'pulang' ? 'Surat Izin Pulang UKS' : 'Surat Sakit UKS';
        $nama = $surat->nama_santri ?: 'Santri';

        UksTransaksi::create([
            'user_id' => $userId ?? $surat->user_id,
            'surat_uks_id' => $surat->id,
            'santri_id' => $surat->santri_id,
            'tanggal' => ($surat->tanggal_pembelian ?? Carbon::today())->toDateString(),
            'jenis' => 'masuk',
            'sumber' => 'surat',
            'nama_item' => "{$jenisLabel} ({$nama})",
            'jumlah' => 1,
            'satuan' => 'pcs',
            'harga_satuan' => $harga,
            'total' => $harga,
            'keterangan' => "Kode {$surat->kode_verifikasi} • Kelas " . ($surat->kelas ?: '-') . ' • Asrama ' . ($surat->asrama ?: '-'),
        ]);
    }
}
