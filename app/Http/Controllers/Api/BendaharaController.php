<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BendaharaController as WebBendaharaController;
use App\Models\KasTransaksi;
use App\Models\KasTutupBuku;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class BendaharaController extends WebBendaharaController
{
    /**
     * Daftar transaksi buku kas, filter periode, saldo lifetime, dan status tutup buku.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $bulanTersedia = $this->getBulanTersedia();
        $tahunTersedia = $this->getTahunTersedia();

        $filterTipe = $request->input('filter_tipe');
        $filterBulan = $request->input('filter_bulan');
        $filterTahun = $request->input('filter_tahun');

        $dari = $request->input('dari_tanggal');
        $sampai = $request->input('sampai_tanggal');
        $jenis = $request->input('jenis');
        $kategori = $request->input('kategori');
        $q = trim((string) $request->input('q', ''));

        if (! $filterTipe) {
            if ($dari || $sampai) {
                $filterTipe = 'kustom';
            } else {
                $filterTipe = 'semua';
            }
        }

        $isFiltered = false;
        if ($filterTipe === 'bulan') {
            if (! $filterBulan) {
                $filterBulan = $bulanTersedia->first()['ym'] ?? Carbon::now()->format('Y-m');
            }
            $dari = Carbon::createFromFormat('Y-m', $filterBulan)->startOfMonth()->toDateString();
            $sampai = Carbon::createFromFormat('Y-m', $filterBulan)->endOfMonth()->toDateString();
            $isFiltered = true;
        } elseif ($filterTipe === 'tahun') {
            if (! $filterTahun) {
                $filterTahun = $tahunTersedia->first()['tahun'] ?? Carbon::now()->format('Y');
            }
            $dari = Carbon::createFromFormat('Y', $filterTahun)->startOfYear()->toDateString();
            $sampai = Carbon::createFromFormat('Y', $filterTahun)->endOfYear()->toDateString();
            $isFiltered = true;
        } elseif ($filterTipe === 'kustom' && ($dari || $sampai)) {
            $isFiltered = true;
        } else {
            $filterTipe = 'semua';
            $dari = null;
            $sampai = null;
        }

        $query = KasTransaksi::with('user:id,name');
        if (! $isFiltered && empty($jenis) && empty($kategori) && $q === '') {
            $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc');
        } else {
            $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc');
        }

        $this->applyFilters($query, $dari, $sampai, $jenis, $kategori, $q);

        $paginator = $query->paginate($perPage);

        // Saldo Kas Riil Keseluruhan
        $totalDebitKeseluruhan = (float) KasTransaksi::debit()->sum('nominal');
        $totalKreditKeseluruhan = (float) KasTransaksi::kredit()->sum('nominal');
        $saldoKasKeseluruhan = $totalDebitKeseluruhan - $totalKreditKeseluruhan;

        // Ringkasan sesuai filter
        $filterSumQuery = KasTransaksi::query();
        $this->applyFilters($filterSumQuery, $dari, $sampai, $jenis, $kategori, $q);

        $totalDebitFiltered = (float) (clone $filterSumQuery)->debit()->sum('nominal');
        $totalKreditFiltered = (float) (clone $filterSumQuery)->kredit()->sum('nominal');
        $surplusDefisitFiltered = $totalDebitFiltered - $totalKreditFiltered;
        $totalCountFiltered = (clone $filterSumQuery)->count();

        $saldoAwal = 0.0;
        if ($dari) {
            $debitSebelumnya = (float) KasTransaksi::debit()->whereDate('tanggal', '<', $dari)->sum('nominal');
            $kreditSebelumnya = (float) KasTransaksi::kredit()->whereDate('tanggal', '<', $dari)->sum('nominal');
            $saldoAwal = $debitSebelumnya - $kreditSebelumnya;
        }
        $saldoAkhirFiltered = $saldoAwal + $surplusDefisitFiltered;

        // Status Tutup Buku
        $tutupBulanList = KasTutupBuku::where('status', 'tutup')->pluck('tahun_bulan')->toArray();
        $tutupBukuData = null;
        $isTutupBuku = false;
        if ($filterBulan) {
            $tutupBukuData = KasTutupBuku::getBulan($filterBulan);
            $isTutupBuku = ($tutupBukuData && $tutupBukuData->status === 'tutup');
        }

        $labelPeriode = $this->resolvePeriodeLabel($paginator->items(), $filterTipe);

        return response()->json([
            'success' => true,
            'transaksis' => collect($paginator->items())->map(
                fn (KasTransaksi $t) => $this->formatTransaksi($t, $tutupBulanList)
            )->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'ringkasan' => [
                'saldo_kas' => $saldoKasKeseluruhan,
                'saldo_kas_formatted' => $this->formatRupiah($saldoKasKeseluruhan),
                'total_debit_keseluruhan' => $totalDebitKeseluruhan,
                'total_kredit_keseluruhan' => $totalKreditKeseluruhan,
                'saldo_awal' => $saldoAwal,
                'saldo_awal_formatted' => $this->formatRupiah($saldoAwal),
                'total_debit' => $totalDebitFiltered,
                'total_debit_formatted' => $this->formatRupiah($totalDebitFiltered),
                'total_kredit' => $totalKreditFiltered,
                'total_kredit_formatted' => $this->formatRupiah($totalKreditFiltered),
                'surplus_defisit' => $surplusDefisitFiltered,
                'surplus_defisit_formatted' => ($surplusDefisitFiltered >= 0 ? '+' : '-') . $this->formatRupiah(abs($surplusDefisitFiltered)),
                'is_surplus' => $surplusDefisitFiltered >= 0,
                'saldo_akhir' => $saldoAkhirFiltered,
                'saldo_akhir_formatted' => $this->formatRupiah($saldoAkhirFiltered),
                'total_count' => $totalCountFiltered,
                'label_periode' => $labelPeriode,
            ],
            'filter' => [
                'filter_tipe' => $filterTipe,
                'filter_bulan' => $filterBulan,
                'filter_tahun' => $filterTahun,
                'dari_tanggal' => $dari,
                'sampai_tanggal' => $sampai,
                'is_tutup_buku' => $isTutupBuku,
                'tutup_buku_data' => $tutupBukuData ? [
                    'tahun_bulan' => $tutupBukuData->tahun_bulan,
                    'tanggal_tutup' => $tutupBukuData->tanggal_tutup?->format('d-m-Y'),
                    'saldo_awal' => (float) $tutupBukuData->saldo_awal,
                    'total_debit' => (float) $tutupBukuData->total_debit,
                    'total_kredit' => (float) $tutupBukuData->total_kredit,
                    'saldo_akhir' => (float) $tutupBukuData->saldo_akhir,
                    'status' => $tutupBukuData->status,
                    'catatan' => $tutupBukuData->catatan,
                ] : null,
                'tutup_bulan_list' => $tutupBulanList,
            ],
            'options' => [
                'bulan_tersedia' => $bulanTersedia->values(),
                'tahun_tersedia' => $tahunTersedia->values(),
                'kategori_debit' => $this->kategoriDebit,
                'kategori_kredit' => $this->kategoriKredit,
                'kategori_list' => KasTransaksi::distinct()->pluck('kategori')->filter()->values(),
            ],
        ]);
    }

    /**
     * Detail 1 transaksi kas.
     */
    public function show(KasTransaksi $bendahara): JsonResponse
    {
        $bendahara->load('user:id,name');
        $tutupBulanList = KasTutupBuku::where('status', 'tutup')->pluck('tahun_bulan')->toArray();

        return response()->json([
            'success' => true,
            'transaksi' => $this->formatTransaksi($bendahara, $tutupBulanList, true),
        ]);
    }

    /**
     * Tambah transaksi kas baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:debit,kredit'],
            'kategori' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'nama_pihak' => ['nullable', 'string', 'max:150'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'kategori.required' => 'Pos akun wajib diisi.',
            'nominal.required' => 'Nominal transaksi wajib diisi.',
            'nominal.min' => 'Nominal minimal Rp 1.',
            'lampiran.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $tahunBulan = Carbon::parse($validated['tanggal'])->format('Y-m');
        if (KasTutupBuku::isTutup($tahunBulan)) {
            $namaBulan = Carbon::parse($validated['tanggal'])->locale('id')->translatedFormat('F Y');
            $pesan = "Pembukuan kas bulan {$namaBulan} telah DITUTUP BUKU (Terkunci). Transaksi baru tidak dapat ditambahkan kecuali kunci buku dibuka terlebih dahulu.";

            return response()->json([
                'success' => false,
                'message' => $pesan,
                'errors' => ['tanggal' => [$pesan]],
            ], 422);
        }

        $lampiranPath = null;
        if ($request->hasFile('lampiran') && $request->file('lampiran')->isValid()) {
            $lampiranPath = $request->file('lampiran')->store('kas-bukti', 'public');
        }

        $kodeTransaksi = KasTransaksi::generateKode($validated['jenis'], $validated['tanggal']);

        $transaksi = KasTransaksi::create([
            'kode_transaksi' => $kodeTransaksi,
            'tanggal' => $validated['tanggal'],
            'jenis' => $validated['jenis'],
            'kategori' => $validated['kategori'],
            'nominal' => $validated['nominal'],
            'keterangan' => $validated['keterangan'] ?? null,
            'nama_pihak' => $validated['nama_pihak'] ?? null,
            'lampiran' => $lampiranPath,
            'user_id' => Auth::id(),
        ]);

        $transaksi->load('user:id,name');
        $tutupBulanList = KasTutupBuku::where('status', 'tutup')->pluck('tahun_bulan')->toArray();

        return response()->json([
            'success' => true,
            'message' => "Transaksi berhasil disimpan ({$kodeTransaksi}).",
            'transaksi' => $this->formatTransaksi($transaksi, $tutupBulanList),
        ], 201);
    }

    /**
     * Perbarui transaksi kas.
     */
    public function update(Request $request, KasTransaksi $bendahara): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:debit,kredit'],
            'kategori' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'nama_pihak' => ['nullable', 'string', 'max:150'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'kategori.required' => 'Pos akun wajib diisi.',
            'nominal.required' => 'Nominal transaksi wajib diisi.',
            'lampiran.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $oldBulan = Carbon::parse($bendahara->tanggal)->format('Y-m');
        $newBulan = Carbon::parse($validated['tanggal'])->format('Y-m');
        if (KasTutupBuku::isTutup($oldBulan) || KasTutupBuku::isTutup($newBulan)) {
            $pesan = 'Transaksi kas pada periode bulan yang telah DITUTUP BUKU tidak dapat diedit.';

            return response()->json([
                'success' => false,
                'message' => $pesan,
                'errors' => ['tanggal' => [$pesan]],
            ], 422);
        }

        $lampiranPath = $bendahara->lampiran;
        if ($request->hasFile('lampiran') && $request->file('lampiran')->isValid()) {
            if ($lampiranPath && Storage::disk('public')->exists($lampiranPath)) {
                Storage::disk('public')->delete($lampiranPath);
            }
            app(\App\Services\DocxSuratParserService::class)->deletePreviewDirectory('bendahara-preview/' . $bendahara->id);
            $lampiranPath = $request->file('lampiran')->store('kas-bukti', 'public');
        }

        $bendahara->update([
            'tanggal' => $validated['tanggal'],
            'jenis' => $validated['jenis'],
            'kategori' => $validated['kategori'],
            'nominal' => $validated['nominal'],
            'keterangan' => $validated['keterangan'] ?? null,
            'nama_pihak' => $validated['nama_pihak'] ?? null,
            'lampiran' => $lampiranPath,
        ]);

        $bendahara->load('user:id,name');
        $tutupBulanList = KasTutupBuku::where('status', 'tutup')->pluck('tahun_bulan')->toArray();

        return response()->json([
            'success' => true,
            'message' => "Data transaksi {$bendahara->kode_transaksi} berhasil diperbarui.",
            'transaksi' => $this->formatTransaksi($bendahara, $tutupBulanList, true),
        ]);
    }

    /**
     * Hapus transaksi kas (bila periode belum ditutup buku).
     */
    public function destroy(Request $request, KasTransaksi $bendahara): JsonResponse
    {
        $bulan = Carbon::parse($bendahara->tanggal)->format('Y-m');
        if (KasTutupBuku::isTutup($bulan)) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi kas pada periode bulan yang telah DITUTUP BUKU tidak dapat dihapus.',
            ], 422);
        }

        $kode = $bendahara->kode_transaksi;
        if ($bendahara->lampiran && Storage::disk('public')->exists($bendahara->lampiran)) {
            Storage::disk('public')->delete($bendahara->lampiran);
        }
        app(\App\Services\DocxSuratParserService::class)->deletePreviewDirectory('bendahara-preview/' . $bendahara->id);

        $bendahara->forceDelete();

        return response()->json([
            'success' => true,
            'message' => "Transaksi kas {$kode} berhasil dihapus dari pembukuan.",
        ]);
    }

    /**
     * Unduh bukti transaksi kas.
     */
    public function unduhLampiran(KasTransaksi $bendahara): Response
    {
        if (! $bendahara->lampiran || ! Storage::disk('public')->exists($bendahara->lampiran)) {
            abort(404, 'Berkas bukti transaksi tidak ditemukan.');
        }

        $path = Storage::disk('public')->path($bendahara->lampiran);
        $ext = pathinfo($bendahara->lampiran, PATHINFO_EXTENSION);
        $filename = $bendahara->kode_transaksi . ($ext ? '.' . $ext : '');

        return response()->download($path, $filename);
    }

    /**
     * Tutup Buku Bulanan.
     */
    public function tutupBuku(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun_bulan' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $tahunBulan = $validated['tahun_bulan'];
        $dari = Carbon::createFromFormat('Y-m', $tahunBulan)->startOfMonth()->toDateString();
        $sampai = Carbon::createFromFormat('Y-m', $tahunBulan)->endOfMonth()->toDateString();

        $debitSebelumnya = (float) KasTransaksi::debit()->whereDate('tanggal', '<', $dari)->sum('nominal');
        $kreditSebelumnya = (float) KasTransaksi::kredit()->whereDate('tanggal', '<', $dari)->sum('nominal');
        $saldoAwal = $debitSebelumnya - $kreditSebelumnya;

        $totalDebit = (float) KasTransaksi::debit()->whereBetween('tanggal', [$dari, $sampai])->sum('nominal');
        $totalKredit = (float) KasTransaksi::kredit()->whereBetween('tanggal', [$dari, $sampai])->sum('nominal');
        $saldoAkhir = $saldoAwal + $totalDebit - $totalKredit;

        $tutupBuku = KasTutupBuku::updateOrCreate(
            ['tahun_bulan' => $tahunBulan],
            [
                'tanggal_tutup' => Carbon::now()->toDateString(),
                'saldo_awal' => $saldoAwal,
                'total_debit' => $totalDebit,
                'total_kredit' => $totalKredit,
                'saldo_akhir' => $saldoAkhir,
                'status' => 'tutup',
                'catatan' => $validated['catatan'] ?? null,
                'user_id' => Auth::id(),
            ]
        );

        $namaBulan = Carbon::createFromFormat('Y-m', $tahunBulan)->locale('id')->translatedFormat('F Y');
        $saldoAkhirFmt = $this->formatRupiah($saldoAkhir);

        return response()->json([
            'success' => true,
            'message' => "Pembukuan kas bulan {$namaBulan} resmi DITUTUP BUKU dengan saldo akhir {$saldoAkhirFmt}.",
            'data' => $tutupBuku,
        ]);
    }

    /**
     * Buka Kunci Buku Kas Bulanan.
     */
    public function bukaKunci(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun_bulan' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $tahunBulan = $validated['tahun_bulan'];
        $tutupBuku = KasTutupBuku::where('tahun_bulan', $tahunBulan)->first();
        if ($tutupBuku) {
            $tutupBuku->update(['status' => 'buka']);
        }

        $namaBulan = Carbon::createFromFormat('Y-m', $tahunBulan)->locale('id')->translatedFormat('F Y');

        return response()->json([
            'success' => true,
            'message' => "Kunci pembukuan kas bulan {$namaBulan} berhasil DIBUKA KEMBALI.",
        ]);
    }

    /**
     * Cetak PDF Buku Kas Umum.
     */
    public function cetak(Request $request): Response
    {
        $viewData = $this->prepareReportData($request);
        $pdf = Pdf::loadView('bendahara.cetak', $viewData)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('buku-kas-umum-' . date('Ymd-His') . '.pdf');
    }

    /**
     * Data JSON Laporan Laba-Rugi.
     */
    public function labaRugi(Request $request): JsonResponse
    {
        $data = $this->prepareLabaRugiData($request);
        $shortSaldoAwal = $this->formatShortSaldoAwalLabel($data['filterTipe']);

        return response()->json([
            'success' => true,
            'data' => [
                'filter_tipe' => $data['filterTipe'],
                'filter_bulan' => $data['filterBulan'],
                'filter_tahun' => $data['filterTahun'],
                'label_periode' => $data['labelPeriode'],
                'tanggal_akhir_riil' => $data['tanggalAkhirRiil'],
                'saldo_awal' => (float) $data['saldoAwal'],
                'label_saldo_awal' => $shortSaldoAwal,
                'persentase_saldo_awal' => $data['persentaseSaldoAwal'],
                'total_pendapatan_periode' => (float) $data['totalPendapatanPeriode'],
                'total_pendapatan' => (float) $data['totalPendapatan'],
                'total_beban' => (float) $data['totalBeban'],
                'surplus_defisit' => (float) $data['surplusDefisit'],
                'is_surplus' => (bool) $data['isSurplus'],
                'margin_surplus_defisit' => $data['marginSurplusDefisit'],
                'saldo_akhir_kas' => (float) $data['saldoAkhirKas'],
                'pendapatans' => $data['pendapatans']->map(fn ($r) => [
                    'kategori' => $r->kategori,
                    'total' => (float) $r->total,
                    'jumlah_transaksi' => (int) $r->jumlah_transaksi,
                    'persentase' => $r->persentase,
                ])->values(),
                'bebans' => $data['bebans']->map(fn ($r) => [
                    'kategori' => $r->kategori,
                    'total' => (float) $r->total,
                    'jumlah_transaksi' => (int) $r->jumlah_transaksi,
                    'persentase' => $r->persentase,
                ])->values(),
                'bulan_tersedia' => $data['bulanTersedia']->values(),
                'tahun_tersedia' => $data['tahunTersedia']->values(),
            ],
        ]);
    }

    /**
     * Cetak PDF Laporan Laba-Rugi.
     */
    public function cetakLabaRugi(Request $request): Response
    {
        $viewData = $this->prepareLabaRugiData($request);
        $pdf = Pdf::loadView('bendahara.laba_rugi_pdf', $viewData)
            ->setPaper('a4', 'portrait');

        return $pdf->stream('laporan-laba-rugi-' . date('Ymd-His') . '.pdf');
    }

    /**
     * Data JSON Laporan Neraca.
     */
    public function neraca(Request $request): JsonResponse
    {
        $data = $this->prepareNeracaData($request);
        $shortSaldoAwal = $this->formatShortSaldoAwalLabel($data['filterTipe']);

        return response()->json([
            'success' => true,
            'data' => [
                'filter_tipe' => $data['filterTipe'],
                'filter_bulan' => $data['filterBulan'],
                'filter_tahun' => $data['filterTahun'],
                'label_periode' => $data['labelPeriode'],
                'tanggal_akhir_riil' => $data['tanggalAkhirRiil'],
                'saldo_awal' => (float) $data['saldoAwal'],
                'total_debit_periode' => (float) $data['totalDebitPeriode'],
                'total_kredit_periode' => (float) $data['totalKreditPeriode'],
                'surplus_defisit_periode' => (float) $data['surplusDefisitPeriode'],
                'saldo_akhir_kas' => (float) $data['saldoAkhirKas'],
                'aset_lancar' => [
                    ['nama' => 'Kas Tunai', 'nominal' => (float) $data['saldoAkhirKas']],
                ],
                'total_aset_lancar' => (float) $data['totalAsetLancar'],
                'aset_tetap' => $data['asetTetap'],
                'total_aset_tetap' => (float) $data['totalAsetTetap'],
                'total_aset' => (float) $data['totalAset'],
                'kewajiban' => $data['kewajiban'],
                'total_kewajiban' => (float) $data['totalKewajiban'],
                'ekuitas' => [
                    ['nama' => $shortSaldoAwal, 'nominal' => (float) $data['saldoAwal']],
                    ['nama' => 'Debit', 'nominal' => (float) $data['totalDebitPeriode']],
                    ['nama' => 'Kredit', 'nominal' => (float) -$data['totalKreditPeriode']],
                ],
                'total_ekuitas' => (float) $data['totalEkuitas'],
                'total_pasiva' => (float) $data['totalPasiva'],
                'is_balance' => (bool) $data['isBalance'],
                'bulan_tersedia' => $data['bulanTersedia']->values(),
                'tahun_tersedia' => $data['tahunTersedia']->values(),
            ],
        ]);
    }

    /**
     * Cetak PDF Laporan Neraca.
     */
    public function cetakNeraca(Request $request): Response
    {
        $viewData = $this->prepareNeracaData($request);
        $pdf = Pdf::loadView('bendahara.neraca_pdf', $viewData)
            ->setPaper('a4', 'portrait');

        return $pdf->stream('laporan-neraca-' . date('Ymd-His') . '.pdf');
    }

    private function applyFilters($query, ?string $dari, ?string $sampai, ?string $jenis, ?string $kategori, string $q): void
    {
        if ($dari && $sampai) {
            $query->whereBetween('tanggal', [$dari, $sampai]);
        } elseif ($dari) {
            $query->whereDate('tanggal', '>=', $dari);
        } elseif ($sampai) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        if ($jenis && in_array($jenis, ['debit', 'kredit'], true)) {
            $query->where('jenis', $jenis);
        }

        if ($kategori) {
            $query->where('kategori', $kategori);
        }

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('keterangan', 'like', "%{$q}%")
                    ->orWhere('kode_transaksi', 'like', "%{$q}%")
                    ->orWhere('nama_pihak', 'like', "%{$q}%")
                    ->orWhere('kategori', 'like', "%{$q}%");
            });
        }
    }

    private function resolvePeriodeLabel(array $items, string $filterTipe): string
    {
        $collection = collect($items);
        if ($collection->isNotEmpty()) {
            $minDate = $collection->min('tanggal');
            $maxDate = $collection->max('tanggal');
            $cMin = Carbon::parse($minDate)->locale('id');
            $cMax = Carbon::parse($maxDate)->locale('id');

            if ($cMin->toDateString() === $cMax->toDateString()) {
                return $cMin->translatedFormat('d F Y');
            }
            if ($cMin->year === $cMax->year) {
                return $cMin->translatedFormat('d F') . ' s.d. ' . $cMax->translatedFormat('d F Y');
            }

            return $cMin->translatedFormat('d F Y') . ' s.d. ' . $cMax->translatedFormat('d F Y');
        }

        return $filterTipe === 'semua' ? 'Semua Periode' : 'Belum Ada Transaksi';
    }

    private function formatShortSaldoAwalLabel(string $filterTipe): string
    {
        return match ($filterTipe) {
            'bulan' => 'Bulan Lalu',
            'tahun' => 'Tahun Lalu',
            'kustom' => 'Sebelumnya',
            default => 'Saldo Awal',
        };
    }

    private function formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    private function formatTransaksi(KasTransaksi $t, array $tutupBulanList, bool $withPreview = false): array
    {
        $ym = $t->tanggal ? $t->tanggal->format('Y-m') : '';

        $data = [
            'id' => $t->id,
            'kode_transaksi' => $t->kode_transaksi,
            'tanggal' => $t->tanggal?->toDateString(),
            'tanggal_formatted' => $t->formatted_tanggal,
            'jenis' => $t->jenis,
            'jenis_label' => $t->jenis === 'debit' ? 'Debit' : 'Kredit',
            'kategori' => $t->kategori,
            'nominal' => (float) $t->nominal,
            'nominal_formatted' => $t->formatted_nominal,
            'keterangan' => $t->keterangan,
            'nama_pihak' => $t->nama_pihak,
            'has_lampiran' => ! empty($t->lampiran),
            'lampiran_ext' => $t->lampiran ? strtolower(pathinfo($t->lampiran, PATHINFO_EXTENSION)) : null,
            'lampiran_url' => $t->lampiran ? asset('storage/' . $t->lampiran) : null,
            'is_locked' => in_array($ym, $tutupBulanList, true),
            'pembuat' => $t->user?->name,
        ];

        if ($withPreview) {
            $data['lampiran_preview_urls'] = app(\App\Services\DocxSuratParserService::class)
                ->renderDocumentPreviewUrls($t->lampiran, 'bendahara-preview/' . $t->id);
        }

        return $data;
    }
}
