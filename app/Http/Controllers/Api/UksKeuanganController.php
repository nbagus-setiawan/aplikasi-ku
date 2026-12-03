<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KasTransaksi;
use App\Models\Santri;
use App\Models\SuratUks;
use App\Models\UksKuotaSurat;
use App\Models\UksLaporanKeuangan;
use App\Models\UksTransaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UksKeuanganController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bulan = (int) ($request->integer('bulan') ?: now()->month);
        $tahun = (int) ($request->integer('tahun') ?: now()->year);

        $trxQuery = UksTransaksi::with(['santri:id,nis,nama,kelas,kamar', 'user:id,name'])
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->latest('tanggal')
            ->latest('id');

        if ($jenis = $request->input('jenis')) {
            if (in_array($jenis, ['masuk', 'keluar'], true)) {
                $trxQuery->where('jenis', $jenis);
            }
        }

        if ($sumber = $request->input('sumber')) {
            if (in_array($sumber, ['obat', 'surat', 'lainnya'], true)) {
                $trxQuery->where('sumber', $sumber);
            }
        }

        $transaksis = $trxQuery->limit(100)->get();

        $belumDiajukan = UksTransaksi::whereNull('laporan_keuangan_id')->get();
        $belumMasuk = (int) $belumDiajukan->where('jenis', 'masuk')->sum('total');
        $belumKeluar = (int) $belumDiajukan->where('jenis', 'keluar')->sum('total');

        $bulanMasuk = (int) UksTransaksi::whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->where('jenis', 'masuk')
            ->sum('total');
        $bulanKeluar = (int) UksTransaksi::whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->where('jenis', 'keluar')
            ->sum('total');

        $kuotas = UksKuotaSurat::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->orderBy('jenis_surat')
            ->get();

        $pengajuans = UksLaporanKeuangan::with([
            'user:id,name',
            'penyetuju:id,name,role',
        ])
            ->latest('id')
            ->limit(30)
            ->get();

        return response()->json([
            'success' => true,
            'periode' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
            ],
            'ringkasan' => [
                'belum_diajukan_masuk' => $belumMasuk,
                'belum_diajukan_keluar' => $belumKeluar,
                'belum_diajukan_saldo' => $belumMasuk - $belumKeluar,
                'belum_diajukan_count' => $belumDiajukan->count(),
                'bulan_masuk' => $bulanMasuk,
                'bulan_keluar' => $bulanKeluar,
                'bulan_saldo' => $bulanMasuk - $bulanKeluar,
            ],
            'kuotas' => $kuotas,
            'transaksis' => $transaksis->map(fn (UksTransaksi $t) => [
                'id' => $t->id,
                'tanggal' => $t->tanggal?->format('Y-m-d'),
                'tanggal_formatted' => $t->tanggal?->format('d-m-Y'),
                'jenis' => $t->jenis,
                'sumber' => $t->sumber,
                'nama_item' => $t->nama_item,
                'jumlah' => $t->jumlah,
                'satuan' => $t->satuan,
                'harga_satuan' => $t->harga_satuan,
                'total' => $t->total,
                'keterangan' => $t->keterangan,
                'laporan_keuangan_id' => $t->laporan_keuangan_id,
                'santri' => $t->santri ? [
                    'id' => $t->santri->id,
                    'nis' => $t->santri->nis,
                    'nama' => $t->santri->nama,
                    'kelas' => $t->santri->kelas,
                    'kamar' => $t->santri->kamar,
                ] : null,
            ])->values(),
            'pengajuans' => $pengajuans->map(fn (UksLaporanKeuangan $p) => [
                'id' => $p->id,
                'bulan' => $p->bulan,
                'tahun' => $p->tahun,
                'judul' => $p->judul,
                'total_pemasukan' => $p->total_pemasukan,
                'total_pengeluaran' => $p->total_pengeluaran,
                'saldo_bersih' => $p->saldo_bersih,
                'catatan' => $p->catatan,
                'status' => $p->status,
                'catatan_penyetuju' => $p->catatan_penyetuju,
                'kas_transaksi_id' => $p->kas_transaksi_id,
                'pengaju_nama' => $p->user?->name,
                'penyetuju_nama' => $p->penyetuju?->name,
                'disetujui_at' => $p->disetujui_at?->format('d-m-Y H:i'),
                'created_at' => $p->created_at?->format('d-m-Y H:i'),
            ])->values(),
        ]);
    }

    public function storeKuota(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'jenis_surat' => ['required', 'in:sakit,pulang'],
            'jumlah_awal' => ['required', 'integer', 'min:0', 'max:100000'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'harga_satuan' => ['required', 'integer', 'min:0'],
        ]);

        $kuota = UksKuotaSurat::updateOrCreate(
            [
                'bulan' => $validated['bulan'],
                'tahun' => $validated['tahun'],
                'jenis_surat' => $validated['jenis_surat'],
            ],
            [
                'jumlah_awal' => $validated['jumlah_awal'],
                'satuan' => $validated['satuan'] ?: 'pcs',
                'harga_satuan' => $validated['harga_satuan'],
                'user_id' => $request->user()?->id,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Kuota surat UKS bulanan berhasil disimpan.',
            'kuota' => $kuota,
        ]);
    }

    public function jualSurat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'santri_id' => ['required', 'integer', 'exists:santris,id'],
            'jenis' => ['required', 'in:sakit,pulang'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'harga_satuan' => ['nullable', 'integer', 'min:0'],
            'diagnosa' => ['nullable', 'string', 'max:500'],
            'keperluan' => ['nullable', 'string', 'max:500'],
        ], [
            'jumlah.max' => 'Maksimal 2 surat untuk 1 santri dalam satu waktu.',
        ]);

        $santri = Santri::findOrFail($validated['santri_id']);
        $jumlah = (int) $validated['jumlah'];

        // Cek surat aktif milik santri yang belum kembali (maksimal 2 surat sekaligus)
        $activeCount = SuratUks::where('santri_id', $santri->id)
            ->where('status', 'terjual')
            ->whereNull('tanggal_kembali_riil')
            ->count();

        if (($activeCount + $jumlah) > 2) {
            return response()->json([
                'success' => false,
                'message' => "Santri {$santri->nama} sudah memiliki {$activeCount} surat aktif. Maksimal 2 surat dalam satu waktu.",
            ], 422);
        }

        $bulan = now()->month;
        $tahun = now()->year;
        $kuota = UksKuotaSurat::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('jenis_surat', $validated['jenis'])
            ->first();

        $hargaSatuan = isset($validated['harga_satuan'])
            ? (int) $validated['harga_satuan']
            : (int) ($kuota?->harga_satuan ?? 5000);
        $satuan = ! empty($validated['satuan']) ? $validated['satuan'] : ($kuota?->satuan ?? 'pcs');

        $result = DB::transaction(function () use ($request, $santri, $validated, $jumlah, $hargaSatuan, $satuan, $kuota) {
            $surats = [];
            for ($i = 0; $i < $jumlah; $i++) {
                $nomor = 'UKS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
                $surats[] = SuratUks::create([
                    'nomor_surat' => $nomor,
                    'kode_verifikasi' => strtoupper(Str::random(10)),
                    'jenis' => $validated['jenis'],
                    'tanggal_cetak' => now()->toDateString(),
                    'tanggal_pembelian' => now()->toDateString(),
                    'santri_id' => $santri->id,
                    'nama_santri' => $santri->nama,
                    'kelas' => $santri->kelas,
                    'asrama' => $santri->kamar,
                    'diagnosa' => $validated['diagnosa'] ?? null,
                    'keperluan' => $validated['keperluan'] ?? null,
                    'harga' => $hargaSatuan,
                    'status' => 'terjual',
                    'status_pembayaran' => 'lunas',
                    'user_id' => $request->user()?->id,
                ]);
            }

            if ($kuota) {
                $kuota->increment('terjual', $jumlah);
            }

            $jenisLabel = $validated['jenis'] === 'pulang' ? 'Surat Izin Pulang UKS' : 'Surat Sakit UKS';
            $transaksi = UksTransaksi::create([
                'user_id' => $request->user()?->id,
                'surat_uks_id' => $surats[0]->id,
                'santri_id' => $santri->id,
                'tanggal' => now()->toDateString(),
                'jenis' => 'masuk',
                'sumber' => 'surat',
                'nama_item' => "{$jenisLabel} ({$santri->nama})",
                'jumlah' => $jumlah,
                'satuan' => $satuan,
                'harga_satuan' => $hargaSatuan,
                'total' => $jumlah * $hargaSatuan,
                'keterangan' => "NIS {$santri->nis} • Kelas " . ($santri->kelas ?: '-') . ' • Asrama ' . ($santri->kamar ?: '-'),
            ]);

            return [
                'surats' => $surats,
                'transaksi' => $transaksi,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => "{$jumlah} surat UKS untuk {$santri->nama} berhasil dicatat terjual.",
            'transaksi' => $result['transaksi'],
            'surats' => $result['surats'],
        ], 201);
    }

    public function storeTransaksi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:masuk,keluar'],
            'sumber' => ['required', 'in:obat,surat,lainnya'],
            'nama_item' => ['required', 'string', 'max:160'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_satuan' => ['required', 'integer', 'min:0'],
            'santri_id' => ['nullable', 'integer', 'exists:santris,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $total = (int) $validated['jumlah'] * (int) $validated['harga_satuan'];

        $transaksi = UksTransaksi::create([
            'user_id' => $request->user()?->id,
            'santri_id' => $validated['santri_id'] ?? null,
            'tanggal' => $validated['tanggal'],
            'jenis' => $validated['jenis'],
            'sumber' => $validated['sumber'],
            'nama_item' => $validated['nama_item'],
            'jumlah' => $validated['jumlah'],
            'satuan' => $validated['satuan'],
            'harga_satuan' => $validated['harga_satuan'],
            'total' => $total,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi UKS berhasil dicatat.',
            'transaksi' => $transaksi,
        ], 201);
    }

    public function destroyTransaksi(UksTransaksi $transaksi): JsonResponse
    {
        if ($transaksi->laporan_keuangan_id) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi yang sudah diajukan dalam laporan keuangan tidak dapat dihapus.',
            ], 422);
        }

        $transaksi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Transaksi UKS berhasil dihapus.',
        ]);
    }

    public function ajukanLaporan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'judul' => ['nullable', 'string', 'max:180'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $unsubmitted = UksTransaksi::whereNull('laporan_keuangan_id')->get();
        if ($unsubmitted->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada transaksi UKS baru yang belum diajukan.',
            ], 422);
        }

        $masuk = (int) $unsubmitted->where('jenis', 'masuk')->sum('total');
        $keluar = (int) $unsubmitted->where('jenis', 'keluar')->sum('total');
        $saldo = $masuk - $keluar;

        $laporan = DB::transaction(function () use ($request, $validated, $unsubmitted, $masuk, $keluar, $saldo) {
            $judul = ! empty($validated['judul'])
                ? $validated['judul']
                : "Laporan Keuangan UKS {$validated['bulan']}/{$validated['tahun']}";
            $laporan = UksLaporanKeuangan::create([
                'user_id' => $request->user()?->id,
                'bulan' => $validated['bulan'],
                'tahun' => $validated['tahun'],
                'judul' => $judul,
                'total_pemasukan' => $masuk,
                'total_pengeluaran' => $keluar,
                'saldo_bersih' => $saldo,
                'catatan' => $validated['catatan'] ?? null,
                'status' => 'menunggu',
            ]);

            UksTransaksi::whereIn('id', $unsubmitted->pluck('id'))
                ->update(['laporan_keuangan_id' => $laporan->id]);

            return $laporan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Laporan keuangan UKS berhasil diajukan ke Sekretaris, Ketua Umum, dan Bendahara.',
            'laporan' => $laporan,
        ], 201);
    }

    public function tinjauLaporan(Request $request, UksLaporanKeuangan $laporan): JsonResponse
    {
        if ($laporan->status === 'disetujui') {
            return response()->json([
                'success' => false,
                'message' => 'Laporan keuangan UKS ini sudah disetujui sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak'],
            'catatan_penyetuju' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $laporan, $validated) {
            $kasTransaksiId = null;

            if ($validated['status'] === 'disetujui') {
                $nominalSetor = $laporan->saldo_bersih > 0
                    ? $laporan->saldo_bersih
                    : $laporan->total_pemasukan;

                if ($nominalSetor > 0) {
                    $tanggal = now()->toDateString();
                    $kas = KasTransaksi::create([
                        'kode_transaksi' => KasTransaksi::generateKode('debit', $tanggal),
                        'tanggal' => $tanggal,
                        'jenis' => 'debit',
                        'kategori' => 'Pendapatan UKS',
                        'nominal' => $nominalSetor,
                        'keterangan' => "Setoran Keuangan UKS ({$laporan->judul})",
                        'user_id' => $request->user()?->id,
                    ]);
                    $kasTransaksiId = $kas->id;
                }
            } else {
                // Jika ditolak, lepaskan transaksi agar bisa diperbaiki & diajukan ulang
                UksTransaksi::where('laporan_keuangan_id', $laporan->id)
                    ->update(['laporan_keuangan_id' => null]);
            }

            $laporan->update([
                'status' => $validated['status'],
                'penyetuju_id' => $request->user()?->id,
                'disetujui_at' => now(),
                'catatan_penyetuju' => $validated['catatan_penyetuju'] ?? null,
                'kas_transaksi_id' => $kasTransaksiId,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => $validated['status'] === 'disetujui'
                ? 'Laporan keuangan UKS disetujui dan pendapatan masuk ke Kas Bendahara.'
                : 'Laporan keuangan UKS ditolak dan dikembalikan ke Petugas UKS.',
            'laporan' => $laporan->fresh(['penyetuju:id,name,role']),
        ]);
    }
}
