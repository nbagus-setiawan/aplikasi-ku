<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AbsensiSholatAdminController;
use App\Models\AbsensiPetugas;
use App\Models\AbsensiSholat;
use App\Models\AbsensiSholatJadwal;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AbsensiSholatController extends AbsensiSholatAdminController
{
    /**
     * Dashboard admin absensi korlap sholat (monitoring harian, log, rekap bulanan, petugas, jadwal).
     */
    public function index(Request $request): JsonResponse
    {
        AbsensiSholatJadwal::inisialisasiDefault();

        $now = Carbon::now();
        AbsensiSholat::autoAlfaPetugasYangBelumAbsen($now);

        $tanggalTerpilih = $request->query('tanggal', $now->toDateString());
        $bulanTerpilih = $request->query('bulan', $now->format('Y-m'));

        if ($tanggalTerpilih < $now->toDateString()) {
            try {
                AbsensiSholat::autoAlfaPetugasYangBelumAbsen(Carbon::parse($tanggalTerpilih));
            } catch (\Throwable) {
                $tanggalTerpilih = $now->toDateString();
            }
        }

        try {
            $dtBulan = Carbon::parse($bulanTerpilih . '-01');
        } catch (\Throwable) {
            $dtBulan = $now->copy()->startOfMonth();
            $bulanTerpilih = $dtBulan->format('Y-m');
        }

        $awalBulan = $dtBulan->copy()->startOfMonth()->toDateString();
        $akhirBulan = $dtBulan->copy()->endOfMonth()->toDateString();

        $jadwals = AbsensiSholatJadwal::all()->map(fn (AbsensiSholatJadwal $j) => $this->formatJadwal($j))->values();

        $presensiHariIni = AbsensiSholat::with(['petugas', 'koordinator', 'koordinatorUser'])
            ->whereDate('tanggal', $tanggalTerpilih)
            ->get();

        $petugasAktif = AbsensiPetugas::aktif()
            ->orderBy('nama')
            ->get();
        $ringkasanPerSholat = [];
        foreach (AbsensiSholatJadwal::SHOLAT_LIST as $key => $label) {
            $records = $presensiHariIni->where('waktu_sholat', $key);
            $recordedPetugasIds = $records->pluck('petugas_id')->all();
            $belumTercatat = $petugasAktif
                ->filter(fn (AbsensiPetugas $petugas) => in_array($key, $petugas->jadwal_sholat ?? [], true))
                ->reject(fn (AbsensiPetugas $petugas) => in_array($petugas->id, $recordedPetugasIds, true))
                ->pluck('nama');
            $alfaTercatat = $records
                ->where('status', 'alfa')
                ->map(fn (AbsensiSholat $record) => $record->petugas?->nama)
                ->filter();

            $ringkasanPerSholat[] = [
                'waktu_sholat' => $key,
                'nama' => $label,
                'total' => $records->count(),
                'hadir_tepat' => $records->where('status', 'hadir')->where('kategori_waktu', 'tepat_waktu')->count(),
                'hadir_telat' => $records->where('status', 'hadir')->where('kategori_waktu', 'terlambat')->count(),
                'sakit' => $records->where('status', 'sakit')->count(),
                'izin' => $records->where('status', 'izin')->count(),
                'alfa' => $records->where('status', 'alfa')->count(),
                'koordinator' => $records->first()?->koordinatorUser?->name
                    ?? $records->first()?->koordinator?->nama
                    ?? '-',
                'tidak_hadir_nama' => $alfaTercatat->toBase()
                    ->merge($belumTercatat)
                    ->unique()
                    ->values(),
            ];
        }

        // Log Harian / Bulanan dengan pagination
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $logQuery = AbsensiSholat::with(['petugas', 'koordinator', 'koordinatorUser', 'pencatatUser'])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_absen');

        if ($request->filled('filter_tanggal')) {
            $logQuery->whereDate('tanggal', $request->query('filter_tanggal'));
        } else {
            $logQuery->whereBetween('tanggal', [$awalBulan, $akhirBulan]);
        }
        if ($request->filled('filter_sholat')) {
            $logQuery->where('waktu_sholat', $request->query('filter_sholat'));
        }
        if ($request->filled('filter_status')) {
            $logQuery->where('status', $request->query('filter_status'));
        }
        if ($request->filled('filter_petugas')) {
            $logQuery->where('petugas_id', $request->query('filter_petugas'));
        }

        $logsPaginator = $logQuery->paginate($perPage);

        // Rekap bulanan
        $rekapBulanan = $this->hitungRekapBulanan($awalBulan, $akhirBulan)->map(fn ($r) => [
            'petugas_id' => $r->petugas->id,
            'nama' => $r->petugas->nama,
            'bagian' => $r->petugas->bagian,
            'status_petugas' => $r->petugas->status,
            'hadir_tepat' => (int) $r->hadir_tepat,
            'hadir_telat' => (int) $r->hadir_telat,
            'hadir_total' => (int) $r->hadir_total,
            'sakit' => (int) $r->sakit,
            'izin' => (int) $r->izin,
            'alfa' => (int) $r->alfa,
            'total_sesi' => (int) $r->total_sesi,
            'persentase_hadir' => (float) $r->persentase_hadir,
        ])->values();

        $bulanOptions = [];
        for ($i = -5; $i <= 1; $i++) {
            $m = $now->copy()->addMonths($i);
            $bulanOptions[] = [
                'val' => $m->format('Y-m'),
                'label' => $m->locale('id')->translatedFormat('F Y'),
            ];
        }

        $semuaPetugas = AbsensiPetugas::orderBy('bagian')->orderBy('nama')->get();

        $pesanWa = $this->buildPesanWa(
            $tanggalTerpilih,
            $semuaPetugas->count(),
            $ringkasanPerSholat,
            $presensiHariIni
        );

        return response()->json([
            'success' => true,
            'tanggal_terpilih' => $tanggalTerpilih,
            'tanggal_terpilih_formatted' => Carbon::parse($tanggalTerpilih)->format('d-m-Y'),
            'bulan_terpilih' => $bulanTerpilih,
            'bulan_label' => $dtBulan->locale('id')->translatedFormat('F Y'),
            'stats' => [
                'total_petugas' => $semuaPetugas->count(),
                'petugas_aktif' => $semuaPetugas->where('status', 'aktif')->count(),
            ],
            'ringkasan_per_sholat' => $ringkasanPerSholat,
            'pesan_wa' => $pesanWa,
            'public_url' => route('absensi-sholat.index'),
            'jadwals' => $jadwals,
            'petugas_list' => $semuaPetugas->map(fn (AbsensiPetugas $p) => $this->formatPetugas($p))->values(),
            'pengurus_list' => Pengurus::orderBy('nama')->get(['id', 'nama', 'jabatan']),
            'logs' => collect($logsPaginator->items())->map(fn (AbsensiSholat $log) => [
                'id' => $log->id,
                'tanggal' => $log->tanggal?->toDateString(),
                'tanggal_formatted' => $log->tanggal?->format('d-m-Y') ?? '-',
                'waktu_sholat' => $log->waktu_sholat,
                'waktu_sholat_label' => AbsensiSholatJadwal::SHOLAT_LIST[$log->waktu_sholat] ?? ucfirst($log->waktu_sholat),
                'jam_absen' => $log->jam_absen ? substr($log->jam_absen, 0, 5) : '-',
                'status' => $log->status,
                'kategori_waktu' => $log->kategori_waktu,
                'keterangan' => $log->keterangan,
                'petugas_id' => $log->petugas_id,
                'petugas_nama' => $log->petugas?->nama ?? '-',
                'petugas_bagian' => $log->petugas?->bagian ?? '-',
                'koordinator_nama' => $log->koordinatorUser?->name ?? $log->koordinator?->nama ?? '-',
                'pencatat_nama' => $log->pencatatUser?->name ?? '-',
            ])->values(),
            'logs_meta' => [
                'current_page' => $logsPaginator->currentPage(),
                'last_page' => $logsPaginator->lastPage(),
                'per_page' => $logsPaginator->perPage(),
                'total' => $logsPaginator->total(),
            ],
            'rekap_bulanan' => $rekapBulanan,
            'bulan_options' => $bulanOptions,
        ]);
    }

    /**
     * Susun teks laporan WhatsApp presensi sholat jamaah (identik dengan versi web).
     */
    private function buildPesanWa(
        string $tanggalTerpilih,
        int $totalPetugas,
        array $ringkasanPerSholat,
        $presensiHariIni
    ): string {
        $tglFormatWa = Carbon::parse($tanggalTerpilih)->locale('id')->translatedFormat('l, d F Y');
        $tidakHadirList = $presensiHariIni->filter(fn ($p) => in_array($p->status, ['sakit', 'izin', 'alfa'], true));
        $garisWa = str_repeat('━', 32);

        $pesanWaText = "🕌 *LAPORAN PRESENSI SHOLAT JAMAAH*\n"
            . "*PONDOK PESANTREN AL-FALAH PUTRA*\n"
            . $garisWa . "\n"
            . "📅 *Hari, Tanggal :* " . $tglFormatWa . "\n"
            . "👥 *Total Petugas :* " . $totalPetugas . " Orang\n\n"
            . "📊 *REKAP KEHADIRAN 5 WAKTU:*\n";

        foreach ($ringkasanPerSholat as $r) {
            $namaSholat = $r['nama'];
            $totalHadir = (int) ($r['hadir_tepat'] + $r['hadir_telat']);
            $totalRecord = (int) ($r['total'] ?? 0);

            if ($totalRecord === 0) {
                $pesanWaText .= "• *" . $namaSholat . "* : ⏳ _Belum dimulai_\n";
            } else {
                $detailList = [];
                $detailList[] = $totalHadir . ' Hadir' . ($r['hadir_telat'] > 0 ? ' (Tepat: ' . $r['hadir_tepat'] . ', Telat: ' . $r['hadir_telat'] . ')' : '');

                $absenList = [];
                if ($r['sakit'] > 0) {
                    $absenList[] = $r['sakit'] . ' Sakit';
                }
                if ($r['izin'] > 0) {
                    $absenList[] = $r['izin'] . ' Izin';
                }
                if ($r['alfa'] > 0) {
                    $absenList[] = $r['alfa'] . ' Alfa';
                }

                if (! empty($absenList)) {
                    $detailList[] = implode(', ', $absenList);
                }

                $pesanWaText .= "• *" . $namaSholat . "* : " . implode(' | ', $detailList) . "\n";
            }
        }

        $pesanWaText .= "\n" . $garisWa . "\n"
            . "⚠️ *CATATAN PETUGAS TIDAK HADIR:*\n";

        if ($tidakHadirList->isEmpty()) {
            $pesanWaText .= "✅ _Alhamdulillah seluruh petugas terjadwal hadir._\n";
        } else {
            foreach ($tidakHadirList as $th) {
                $namaPt = $th->petugas->nama ?? 'Petugas';
                $sholatPt = ucfirst($th->waktu_sholat);
                $statusPt = ucfirst($th->status);

                $ket = trim((string) ($th->keterangan ?? ''));
                if (stripos($ket, 'Otomatis Alfa') !== false || stripos($ket, 'Tidak mengisi presensi') !== false) {
                    $ketTampil = ' (Tidak absen)';
                } elseif ($ket !== '') {
                    $ketTampil = ' (' . $ket . ')';
                } else {
                    $ketTampil = '';
                }

                $pesanWaText .= "• *" . $namaPt . "* [" . $sholatPt . "] ➔ " . $statusPt . $ketTampil . "\n";
            }
        }

        $pesanWaText .= "\n🔗 *Tautan Presensi Online:*\n"
            . route('absensi-sholat.index') . "\n"
            . $garisWa . "\n"
            . '_Sistem Administrasi Pondok (SAP) Al-Falah Putra_';

        return $pesanWaText;
    }

    /**
     * Perbarui pengaturan jam 5 waktu sholat.
     */
    public function updateJadwal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jadwals' => ['required', 'array'],
            'jadwals.*.jam_buka' => ['required', 'date_format:H:i'],
            'jadwals.*.jam_tepat' => ['required', 'date_format:H:i'],
            'jadwals.*.jam_tutup' => ['required', 'date_format:H:i'],
            'jadwals.*.is_buka_manual' => ['nullable', 'in:otomatis,buka,tutup'],
        ]);

        foreach ($validated['jadwals'] as $sholat => $vals) {
            $manual = match ($vals['is_buka_manual'] ?? 'otomatis') {
                'buka' => true,
                'tutup' => false,
                default => null,
            };

            AbsensiSholatJadwal::where('nama_sholat', $sholat)->update([
                'jam_buka' => $vals['jam_buka'] . ':00',
                'jam_tepat' => $vals['jam_tepat'] . ':00',
                'jam_tutup' => $vals['jam_tutup'] . ':00',
                'is_buka_manual' => $manual,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan jam 5 waktu sholat berhasil diperbarui.',
            'jadwals' => AbsensiSholatJadwal::all()->map(fn (AbsensiSholatJadwal $j) => $this->formatJadwal($j))->values(),
        ]);
    }

    /**
     * Tambah petugas korlap (manual atau dari pengurus).
     */
    public function storePetugas(Request $request): JsonResponse
    {
        $sumber = $request->input('sumber_nama', 'manual');

        if ($sumber === 'pengurus') {
            $request->validate([
                'pengurus_id' => ['required', 'exists:penguruses,id'],
                'bagian' => ['required', 'in:koordinator,anggota'],
                'status' => ['required', 'in:aktif,nonaktif'],
                'jadwal_sholat' => ['nullable', 'array'],
                'jadwal_sholat.*' => ['in:subuh,dzuhur,ashar,maghrib,isya'],
                'keterangan' => ['nullable', 'string', 'max:255'],
            ], [
                'pengurus_id.required' => 'Pilih data pengurus terlebih dahulu.',
            ]);

            $pengurus = Pengurus::findOrFail($request->pengurus_id);
            $nama = $pengurus->nama;
            $pengurusId = $pengurus->id;
        } else {
            $request->validate([
                'nama' => ['required', 'string', 'max:150'],
                'bagian' => ['required', 'in:koordinator,anggota'],
                'status' => ['required', 'in:aktif,nonaktif'],
                'jadwal_sholat' => ['nullable', 'array'],
                'jadwal_sholat.*' => ['in:subuh,dzuhur,ashar,maghrib,isya'],
                'keterangan' => ['nullable', 'string', 'max:255'],
            ], [
                'nama.required' => 'Nama petugas wajib diisi.',
            ]);

            $nama = $request->input('nama');
            $pengurusId = null;
        }

        $petugas = AbsensiPetugas::create([
            'nama' => $nama,
            'bagian' => $request->input('bagian'),
            'status' => $request->input('status'),
            'jadwal_sholat' => $request->input('jadwal_sholat', []),
            'pengurus_id' => $pengurusId,
            'keterangan' => $request->input('keterangan'),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Petugas Korlap \"{$nama}\" berhasil ditambahkan.",
            'petugas' => $this->formatPetugas($petugas),
        ], 201);
    }

    /**
     * Perbarui data petugas korlap.
     */
    public function updatePetugas(Request $request, AbsensiPetugas $petuga): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'bagian' => ['required', 'in:koordinator,anggota'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'jadwal_sholat' => ['nullable', 'array'],
            'jadwal_sholat.*' => ['in:subuh,dzuhur,ashar,maghrib,isya'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $petuga->update([
            'nama' => $validated['nama'],
            'bagian' => $validated['bagian'],
            'status' => $validated['status'],
            'jadwal_sholat' => $request->input('jadwal_sholat', []),
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Data petugas \"{$petuga->nama}\" berhasil diperbarui.",
            'petugas' => $this->formatPetugas($petuga->fresh()),
        ]);
    }

    /**
     * Hapus petugas korlap (soft delete).
     */
    public function destroyPetugas(AbsensiPetugas $petuga): JsonResponse
    {
        $nama = $petuga->nama;
        $petuga->delete();

        return response()->json([
            'success' => true,
            'message' => "Petugas \"{$nama}\" berhasil dihapus.",
        ]);
    }

    /**
     * Koreksi manual status log presensi.
     */
    public function updateStatusLog(Request $request, AbsensiSholat $absensi): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'waktu_sholat' => ['nullable', 'in:subuh,dzuhur,ashar,maghrib,isya'],
            'jam_absen' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'status' => ['required', 'in:hadir,sakit,izin,alfa'],
            'kategori_waktu' => ['nullable', 'in:tepat_waktu,terlambat'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $status = $validated['status'];
        $katWaktu = ($status === 'hadir') ? ($validated['kategori_waktu'] ?? 'tepat_waktu') : null;
        $keterangan = $request->filled('keterangan') ? trim((string) $request->input('keterangan')) : null;

        if ($status === 'hadir' && $keterangan && (stripos($keterangan, 'Otomatis Alfa') !== false || stripos($keterangan, 'Tidak mengisi presensi') !== false)) {
            $keterangan = null;
        }

        $updateData = [
            'status' => $status,
            'kategori_waktu' => $katWaktu,
            'keterangan' => $keterangan,
        ];

        if (! empty($validated['tanggal'])) {
            $updateData['tanggal'] = Carbon::parse($validated['tanggal'])->toDateString();
        }
        if (! empty($validated['waktu_sholat'])) {
            $updateData['waktu_sholat'] = $validated['waktu_sholat'];
        }
        if (! empty($validated['jam_absen'])) {
            $jam = $validated['jam_absen'];
            $updateData['jam_absen'] = strlen($jam) === 5 ? $jam . ':00' : $jam;
        }

        $absensi->update($updateData);

        $absensi->load('petugas');
        $namaPetugas = $absensi->petugas?->nama ?? 'Petugas';

        return response()->json([
            'success' => true,
            'message' => "Status presensi {$namaPetugas} berhasil diperbarui.",
        ]);
    }

    /**
     * Catat / tambah manual log presensi sholat oleh admin/Ketua 2.
     */
    public function storeLog(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'petugas_id' => ['required', 'integer', 'exists:absensi_petugas,id'],
            'tanggal' => ['required', 'date'],
            'waktu_sholat' => ['required', 'in:subuh,dzuhur,ashar,maghrib,isya'],
            'jam_absen' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'status' => ['required', 'in:hadir,sakit,izin,alfa'],
            'kategori_waktu' => ['nullable', 'in:tepat_waktu,terlambat'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $status = $validated['status'];
        $katWaktu = ($status === 'hadir') ? ($validated['kategori_waktu'] ?? 'tepat_waktu') : null;
        $keterangan = $request->filled('keterangan') ? trim((string) $validated['keterangan']) : null;
        $tanggal = Carbon::parse($validated['tanggal'])->toDateString();
        $jamAbsen = ! empty($validated['jam_absen'])
            ? (strlen($validated['jam_absen']) === 5 ? $validated['jam_absen'] . ':00' : $validated['jam_absen'])
            : Carbon::now()->format('H:i:s');

        $log = $this->upsertLogRecord(
            (int) $validated['petugas_id'],
            $tanggal,
            $validated['waktu_sholat'],
            [
                'status' => $status,
                'kategori_waktu' => $katWaktu,
                'jam_absen' => $jamAbsen,
                'keterangan' => $keterangan,
            ]
        );

        $log->load('petugas');
        $namaPetugas = $log->petugas?->nama ?? 'Petugas';

        return response()->json([
            'success' => true,
            'message' => "Presensi {$namaPetugas} berhasil dicatat.",
        ], 201);
    }

    /**
     * Hapus log presensi sholat.
     */
    public function destroyLog(AbsensiSholat $absensi): JsonResponse
    {
        $absensi->load('petugas');
        $namaPetugas = $absensi->petugas?->nama ?? 'Petugas';
        $absensi->delete();

        return response()->json([
            'success' => true,
            'message' => "Log presensi {$namaPetugas} berhasil dihapus.",
        ]);
    }

    /**
     * Cetak PDF Rekap Bulanan Presensi Sholat.
     */
    public function cetakRekapPdf(Request $request): Response
    {
        $bulan = $request->query('bulan', Carbon::now()->format('Y-m'));
        try {
            $dtBulan = Carbon::parse($bulan . '-01');
        } catch (\Throwable) {
            $dtBulan = Carbon::now()->startOfMonth();
            $bulan = $dtBulan->format('Y-m');
        }

        $rekap = $this->hitungRekapBulanan(
            $dtBulan->copy()->startOfMonth()->toDateString(),
            $dtBulan->copy()->endOfMonth()->toDateString()
        );

        $viewData = [
            'rekap' => $rekap,
            'labelPeriode' => $dtBulan->locale('id')->translatedFormat('F Y'),
            'pengaturans' => Pengaturan::getAllKeyValues(),
            'logo' => $this->resolveLogoBase64(),
            'tanggalCetak' => Carbon::now()->locale('id')->translatedFormat('d F Y'),
            'isHtmlPrint' => false,
        ];

        $pdf = Pdf::loadView('absensi_sholat.rekap_pdf', $viewData)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('rekap-absensi-korlap-' . $bulan . '.pdf');
    }

    /**
     * Cetak PDF Presensi Sholat Harian.
     */
    public function cetakHarianPdf(Request $request): Response
    {
        $tanggal = $request->query('tanggal', Carbon::now()->toDateString());
        try {
            $dtTanggal = Carbon::parse($tanggal);
        } catch (\Throwable) {
            $dtTanggal = Carbon::now();
            $tanggal = $dtTanggal->toDateString();
        }

        if ($tanggal === Carbon::today()->toDateString()) {
            AbsensiSholat::autoAlfaPetugasYangBelumAbsen(Carbon::now());
        } elseif ($tanggal < Carbon::today()->toDateString()) {
            AbsensiSholat::autoAlfaPetugasYangBelumAbsen($dtTanggal);
        }

        $presensi = AbsensiSholat::with(['petugas', 'koordinator'])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('waktu_sholat')
            ->orderBy('jam_absen')
            ->get();

        $ringkasan = [];
        foreach (AbsensiSholatJadwal::SHOLAT_LIST as $key => $lbl) {
            $items = $presensi->where('waktu_sholat', $key);
            $ringkasan[$key] = [
                'nama' => $lbl,
                'total' => $items->count(),
                'hadir_tepat' => $items->where('status', 'hadir')->where('kategori_waktu', 'tepat_waktu')->count(),
                'hadir_telat' => $items->where('status', 'hadir')->where('kategori_waktu', 'terlambat')->count(),
                'sakit' => $items->where('status', 'sakit')->count(),
                'izin' => $items->where('status', 'izin')->count(),
                'alfa' => $items->where('status', 'alfa')->count(),
            ];
        }

        $viewData = [
            'tanggal' => $tanggal,
            'dtTanggal' => $dtTanggal,
            'labelTanggal' => $dtTanggal->locale('id')->translatedFormat('l, d F Y'),
            'presensi' => $presensi,
            'ringkasan' => $ringkasan,
            'pengaturans' => Pengaturan::getAllKeyValues(),
            'logo' => $this->resolveLogoBase64(),
            'tanggalCetak' => Carbon::now()->locale('id')->translatedFormat('d F Y'),
            'isHtmlPrint' => false,
        ];

        $pdf = Pdf::loadView('absensi_sholat.harian_pdf', $viewData)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('presensi-sholat-harian-' . $tanggal . '.pdf');
    }

    /**
     * Form Data Presensi Korlap (Publik / HP Koordinator).
     */
    public function korlapForm(Request $request): JsonResponse
    {
        AbsensiSholatJadwal::inisialisasiDefault();

        $now = Carbon::now();
        $today = $now->toDateString();
        AbsensiSholat::autoAlfaPetugasYangBelumAbsen($now);

        $jadwals = AbsensiSholatJadwal::all()->keyBy('nama_sholat');
        $kondisi = AbsensiSholatJadwal::getKondisiPresensi($now);

        $sholatTerpilih = $kondisi['sholat'];
        $isBisaAbsen = $kondisi['is_bisa_absen'];
        $fase = $kondisi['fase'];
        $targetWaktu = $kondisi['target_waktu'];
        $keteranganFase = $kondisi['keterangan_fase'];
        $pesanStatus = $kondisi['pesan_status'];

        $reqSholat = $request->query('sholat');
        if ($reqSholat && array_key_exists($reqSholat, AbsensiSholatJadwal::SHOLAT_LIST)) {
            $jadwalReq = $jadwals->get($reqSholat);
            if ($jadwalReq) {
                $sholatTerpilih = $jadwalReq;
                $isBisaAbsen = $jadwalReq->isBisaAbsen($now);
                if ($isBisaAbsen) {
                    $fase = ($now->format('H:i:s') <= $jadwalReq->jam_tepat) ? 'tepat' : 'telat';
                    $targetWaktu = ($fase === 'tepat')
                        ? Carbon::parse($today . ' ' . $jadwalReq->jam_tepat)
                        : Carbon::parse($today . ' ' . $jadwalReq->jam_tutup);
                    $keteranganFase = ($fase === 'tepat') ? 'Batas Presensi Tepat Waktu' : 'Form Ditutup Dalam';
                    $pesanStatus = 'Form presensi sholat ' . ucfirst($jadwalReq->nama_sholat) . ' sedang dibuka.';
                } else {
                    $fase = 'tutup';
                    $targetWaktu = Carbon::parse($today . ' ' . $jadwalReq->jam_buka);
                    if ($now->greaterThan($targetWaktu)) {
                        $targetWaktu = Carbon::parse($now->copy()->addDay()->toDateString() . ' ' . $jadwalReq->jam_buka);
                    }
                    $keteranganFase = 'Form Sholat ' . ucfirst($jadwalReq->nama_sholat) . ' Dibuka Dalam';
                    $pesanStatus = 'Presensi sholat ' . ucfirst($jadwalReq->nama_sholat) . ' saat ini sedang ditutup.';
                }
            }
        }

        $namaSholat = $sholatTerpilih ? $sholatTerpilih->nama_sholat : 'subuh';
        $kategoriWaktuSaatIni = $sholatTerpilih ? $sholatTerpilih->getKategoriWaktu($now) : 'tepat_waktu';
        $targetEpochMs = $targetWaktu ? ($targetWaktu->timestamp * 1000) : ($now->timestamp * 1000);

        $allowedCoordinatorRoles = [User::ROLE_ADMIN_SUPER, User::ROLE_KETUA_UMUM, User::ROLE_KETUA_2];
        $roleOrder = array_flip($allowedCoordinatorRoles);
        $koordinatorAccounts = User::query()
            ->where('is_active', true)
            ->whereIn('role', $allowedCoordinatorRoles)
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->sortBy(fn (User $user) => [$roleOrder[$user->role] ?? PHP_INT_MAX, mb_strtolower($user->name)])
            ->values()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'nama' => $user->name,
                'role' => $user->role,
                'role_label' => match ($user->role) {
                    User::ROLE_ADMIN_SUPER => 'Admin / Sekretaris',
                    User::ROLE_KETUA_UMUM => 'Ketua Umum',
                    User::ROLE_KETUA_2 => 'Ketua II',
                    default => $user->role,
                },
            ]);

        $anggotas = AbsensiPetugas::aktif()
            ->untukSholat($namaSholat)
            ->orderByRaw("CASE WHEN bagian = 'koordinator' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->get();

        $riwayatHariIni = AbsensiSholat::whereDate('tanggal', $today)
            ->where('waktu_sholat', $namaSholat)
            ->get()
            ->mapWithKeys(fn (AbsensiSholat $item) => [
                $item->petugas_id => [
                    'status' => $item->status,
                    'keterangan' => $item->keterangan,
                    'koordinator_id' => $item->koordinator_id,
                    'koordinator_user_id' => $item->koordinator_user_id,
                    'jam_absen' => $item->jam_absen ? substr($item->jam_absen, 0, 5) : null,
                ],
            ]);

        $sudahDiabsen = $riwayatHariIni->isNotEmpty();
        $firstRiwayat = $riwayatHariIni->first();
        $koordinatorTerpilihId = $sudahDiabsen ? ($firstRiwayat['koordinator_id'] ?? null) : null;
        $riwayatDenganKoordinatorAkun = $riwayatHariIni->first(
            fn (array $riwayat) => $riwayat['koordinator_user_id'] !== null
        );
        $koordinatorTerpilihUserId = $riwayatDenganKoordinatorAkun['koordinator_user_id']
            ?? $request->user()->id;

        return response()->json([
            'success' => true,
            'today' => $today,
            'today_formatted' => $now->locale('id')->translatedFormat('l, d F Y'),
            'nama_sholat' => $namaSholat,
            'nama_sholat_label' => AbsensiSholatJadwal::SHOLAT_LIST[$namaSholat] ?? ucfirst($namaSholat),
            'is_bisa_absen' => $isBisaAbsen,
            'fase' => $fase,
            'target_epoch_ms' => $targetEpochMs,
            'keterangan_fase' => $keteranganFase,
            'pesan_status' => $pesanStatus,
            'kategori_waktu_saat_ini' => $kategoriWaktuSaatIni,
            'jadwals' => $jadwals->values()->map(fn (AbsensiSholatJadwal $j) => $this->formatJadwal($j))->values(),
            'koordinator_accounts' => $koordinatorAccounts,
            'anggotas' => $anggotas->map(fn (AbsensiPetugas $p) => $this->formatPetugas($p))->values(),
            'riwayat_hari_ini' => $riwayatHariIni,
            'sudah_diabsen' => $sudahDiabsen,
            'koordinator_terpilih_id' => $koordinatorTerpilihId,
            'koordinator_terpilih_user_id' => $koordinatorTerpilihUserId,
        ]);
    }

    /**
     * Simpan Presensi Jamaah Oleh Koordinator.
     */
    public function korlapStore(Request $request): JsonResponse
    {
        AbsensiSholatJadwal::inisialisasiDefault();

        $validated = $request->validate([
            'waktu_sholat' => ['required', 'in:subuh,dzuhur,ashar,maghrib,isya'],
            'koordinator_id' => ['nullable', 'required_without:koordinator_user_id', 'exists:absensi_petugas,id'],
            'koordinator_user_id' => [
                'nullable',
                'required_without:koordinator_id',
                'integer',
                \Illuminate\Validation\Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->whereIn('role', [User::ROLE_ADMIN_SUPER, User::ROLE_KETUA_UMUM, User::ROLE_KETUA_2])),
            ],
            'presensi' => ['required', 'array', 'min:1'],
            'presensi.*.status' => ['required', 'in:hadir,sakit,izin,alfa'],
            'presensi.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'koordinator_id.required_without' => 'Pilih nama Koordinator yang mengisi presensi.',
            'koordinator_user_id.required_without' => 'Pilih akun koordinator yang mengisi presensi.',
            'waktu_sholat.required' => 'Waktu sholat harus dipilih.',
            'presensi.required' => 'Daftar presensi petugas tidak boleh kosong.',
        ]);

        $now = Carbon::now();
        $today = $now->toDateString();
        $jamAbsen = $now->format('H:i:s');
        $namaSholat = $validated['waktu_sholat'];

        $jadwal = AbsensiSholatJadwal::where('nama_sholat', $namaSholat)->first();
        if ($jadwal && ! $jadwal->isBisaAbsen($now)) {
            return response()->json([
                'success' => false,
                'message' => 'Mohon maaf, presensi sholat ' . ucfirst($namaSholat) . ' saat ini telah ditutup atau belum dibuka.',
            ], 422);
        }

        $kategoriWaktu = $jadwal ? $jadwal->getKategoriWaktu($now) : 'tepat_waktu';
        $ip = $request->ip();
        $ua = substr((string) $request->userAgent(), 0, 500);

        DB::transaction(function () use ($request, $validated, $today, $namaSholat, $jamAbsen, $kategoriWaktu, $ip, $ua) {
            $koordinatorId = isset($validated['koordinator_id']) ? (int) $validated['koordinator_id'] : null;
            $koordinatorUserId = isset($validated['koordinator_user_id']) ? (int) $validated['koordinator_user_id'] : null;

            if ($koordinatorId !== null) {
                $this->upsertLogRecord($koordinatorId, $today, $namaSholat, [
                    'koordinator_id' => $koordinatorId,
                    'koordinator_user_id' => $koordinatorUserId,
                    'pencatat_user_id' => $request->user()->id,
                    'jam_absen' => $jamAbsen,
                    'status' => 'hadir',
                    'kategori_waktu' => $kategoriWaktu,
                    'keterangan' => 'Koordinator bertugas',
                    'ip_address' => $ip,
                    'user_agent' => $ua,
                ]);
            }

            foreach ($validated['presensi'] as $petugasId => $data) {
                $status = $data['status'] ?? 'hadir';
                $keterangan = ! empty($data['keterangan']) ? trim((string) $data['keterangan']) : null;
                $katWaktu = ($status === 'hadir') ? $kategoriWaktu : null;

                $this->upsertLogRecord((int) $petugasId, $today, $namaSholat, [
                    'koordinator_id' => $koordinatorId,
                    'koordinator_user_id' => $koordinatorUserId,
                    'pencatat_user_id' => $request->user()->id,
                    'jam_absen' => $jamAbsen,
                    'status' => $status,
                    'kategori_waktu' => $katWaktu,
                    'keterangan' => $keterangan,
                    'ip_address' => $ip,
                    'user_agent' => $ua,
                ]);
            }
        });

        $namaSholatCap = ucfirst($namaSholat);

        return response()->json([
            'success' => true,
            'message' => "Alhamdulillah! Presensi sholat {$namaSholatCap} berhasil disimpan.",
        ]);
    }

    /**
     * Buat atau perbarui log presensi menggunakan whereDate agar kompatibel dengan SQLite/MySQL.
     */
    private function upsertLogRecord(int $petugasId, string $tanggal, string $waktuSholat, array $payload): AbsensiSholat
    {
        $existing = AbsensiSholat::where('petugas_id', $petugasId)
            ->whereDate('tanggal', $tanggal)
            ->where('waktu_sholat', $waktuSholat)
            ->first();

        if ($existing) {
            $existing->update($payload);

            return $existing;
        }

        return AbsensiSholat::create(array_merge([
            'petugas_id' => $petugasId,
            'tanggal' => $tanggal,
            'waktu_sholat' => $waktuSholat,
        ], $payload));
    }

    private function formatJadwal(AbsensiSholatJadwal $j): array
    {
        return [
            'id' => $j->id,
            'nama_sholat' => $j->nama_sholat,
            'label' => AbsensiSholatJadwal::SHOLAT_LIST[$j->nama_sholat] ?? ucfirst($j->nama_sholat),
            'jam_buka' => substr($j->jam_buka, 0, 5),
            'jam_tepat' => substr($j->jam_tepat, 0, 5),
            'jam_tutup' => substr($j->jam_tutup, 0, 5),
            'is_buka_manual' => $j->is_buka_manual === null
                ? 'otomatis'
                : ($j->is_buka_manual ? 'buka' : 'tutup'),
        ];
    }

    private function formatPetugas(AbsensiPetugas $p): array
    {
        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'bagian' => $p->bagian,
            'status' => $p->status,
            'jadwal_sholat' => is_array($p->jadwal_sholat) ? array_values($p->jadwal_sholat) : [],
            'pengurus_id' => $p->pengurus_id,
            'keterangan' => $p->keterangan,
        ];
    }

    private function resolveLogoBase64(): ?string
    {
        $pengaturans = Pengaturan::getAllKeyValues();
        try {
            if (file_exists(public_path('images/logo-pesantren.png'))) {
                return 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/logo-pesantren.png')));
            }
            if (! empty($pengaturans['logo']) && file_exists(storage_path('app/public/' . $pengaturans['logo']))) {
                return 'data:image/png;base64,' . base64_encode(file_get_contents(storage_path('app/public/' . $pengaturans['logo'])));
            }
            if (file_exists(public_path('images/logo.png'))) {
                return 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/logo.png')));
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
