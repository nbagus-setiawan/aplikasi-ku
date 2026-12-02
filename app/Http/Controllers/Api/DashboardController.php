<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Arsip;
use App\Models\KasTransaksi;
use App\Models\KategoriSurat;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratUks;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Ambil ringkasan data dashboard dan badge modul untuk aplikasi mobile.
     */
    public function index(): JsonResponse
    {
        $now = Carbon::now();

        $totalSantriAktif = Santri::where('status', 'aktif')->count();
        $totalPengurusAktif = Pengurus::where('is_aktif', true)->count();
        $suratMasukBulanIni = SuratMasuk::whereMonth('tgl_diterima', $now->month)
            ->whereYear('tgl_diterima', $now->year)
            ->count();
        $suratKeluarBulanIni = SuratKeluar::whereMonth('tgl_surat', $now->month)
            ->whereYear('tgl_surat', $now->year)
            ->count();
        $suratMasukBelumDisposisi = SuratMasuk::where('status_disposisi', 'baru')->count();
        $agendaMendatang = Agenda::mendatang()->count();
        $totalArsip = Arsip::count();
        $totalKategoriSurat = KategoriSurat::count();

        $saldoKas = 0.0;
        if (Schema::hasTable('kas_transaksis')) {
            $totalDebit = (float) KasTransaksi::debit()->sum('nominal');
            $totalKredit = (float) KasTransaksi::kredit()->sum('nominal');
            $saldoKas = $totalDebit - $totalKredit;
        }

        $suratUksAktif = Schema::hasTable('surat_uks')
            ? SuratUks::where('status', 'terjual')->count()
            : 0;

        $unreadNotifikasi = Schema::hasTable('notifikasis')
            ? Notifikasi::belumDibaca()->count()
            : 0;

        $agendasBesok = Agenda::hMinusSatu()
            ->with('pj:id,nama,jabatan')
            ->get()
            ->map(fn (Agenda $agenda) => $this->formatAgenda($agenda))
            ->values();

        $agendasTerdekat = Agenda::mendatang()
            ->with('pj:id,nama,jabatan')
            ->take(5)
            ->get()
            ->map(fn (Agenda $agenda) => $this->formatAgenda($agenda))
            ->values();

        $suratMasukTerbaru = SuratMasuk::with('kategori:id,nama,kode')
            ->latest('tgl_diterima')
            ->take(5)
            ->get()
            ->map(fn (SuratMasuk $surat) => [
                'id' => $surat->id,
                'jenis' => 'masuk',
                'nomor' => $surat->no_agenda ?: ($surat->no_surat ?: '-'),
                'perihal' => $surat->perihal,
                'pihak' => $surat->pengirim,
                'tanggal' => $surat->tgl_diterima ? $surat->tgl_diterima->format('d-m-Y') : '-',
                'status' => $surat->status_disposisi,
                'kategori' => $surat->kategori?->nama,
            ])
            ->values();

        $suratKeluarTerbaru = SuratKeluar::with('kategori:id,nama,kode')
            ->latest('tgl_surat')
            ->take(5)
            ->get()
            ->map(fn (SuratKeluar $surat) => [
                'id' => $surat->id,
                'jenis' => 'keluar',
                'nomor' => $surat->no_surat,
                'perihal' => $surat->perihal,
                'pihak' => $surat->tujuan,
                'tanggal' => $surat->tgl_surat ? $surat->tgl_surat->format('d-m-Y') : '-',
                'status' => $surat->status,
                'status_ttd' => $surat->status_ttd,
                'kategori' => $surat->kategori?->nama,
            ])
            ->values();

        $trenPersuratan = [];
        for ($i = 5; $i >= 0; $i--) {
            $tgl = Carbon::now()->subMonths($i);
            $trenPersuratan[] = [
                'label' => $tgl->translatedFormat('M y'),
                'surat_masuk' => SuratMasuk::whereYear('tgl_diterima', $tgl->year)
                    ->whereMonth('tgl_diterima', $tgl->month)
                    ->count(),
                'surat_keluar' => SuratKeluar::whereYear('tgl_surat', $tgl->year)
                    ->whereMonth('tgl_surat', $tgl->month)
                    ->count(),
            ];
        }

        $pengaturans = Pengaturan::getAllKeyValues();

        return response()->json([
            'success' => true,
            'lembaga' => [
                'nama_situs' => $pengaturans['nama_situs'] ?? 'SAP | SEKRETARIS AL-FALAH PUTRA',
                'kode_lembaga' => $pengaturans['kode_lembaga'] ?? 'AF-PA',
            ],
            'ringkasan' => [
                'santri_aktif' => $totalSantriAktif,
                'pengurus_aktif' => $totalPengurusAktif,
                'surat_masuk_bulan_ini' => $suratMasukBulanIni,
                'surat_keluar_bulan_ini' => $suratKeluarBulanIni,
                'surat_masuk_belum_disposisi' => $suratMasukBelumDisposisi,
                'agenda_mendatang' => $agendaMendatang,
                'total_arsip' => $totalArsip,
                'total_kategori_surat' => $totalKategoriSurat,
                'saldo_kas' => $saldoKas,
                'saldo_kas_formatted' => 'Rp ' . number_format($saldoKas, 0, ',', '.'),
            ],
            'badges' => [
                'notifikasi_belum_dibaca' => $unreadNotifikasi,
                'surat_masuk_baru' => $suratMasukBelumDisposisi,
                'surat_uks_aktif' => $suratUksAktif,
                'agenda_mendatang' => $agendaMendatang,
            ],
            'agendas_besok' => $agendasBesok,
            'agendas_terdekat' => $agendasTerdekat,
            'surat_masuk_terbaru' => $suratMasukTerbaru,
            'surat_keluar_terbaru' => $suratKeluarTerbaru,
            'tren_persuratan' => $trenPersuratan,
        ]);
    }

    private function formatAgenda(Agenda $agenda): array
    {
        return [
            'id' => $agenda->id,
            'judul' => $agenda->judul,
            'lokasi' => $agenda->lokasi,
            'mulai' => $agenda->mulai ? $agenda->mulai->format('d-m-Y H:i') : '-',
            'selesai' => $agenda->selesai ? $agenda->selesai->format('d-m-Y H:i') : '-',
            'status' => $agenda->status,
            'penanggung_jawab' => $agenda->pj?->nama,
        ];
    }
}
