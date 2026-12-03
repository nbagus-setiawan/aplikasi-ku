<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    /**
     * Ringkasan data laporan per modul & periode.
     */
    public function index(Request $request): JsonResponse
    {
        $tab = $request->input('tab', 'surat-masuk');
        $dari = $request->input('dari_tanggal', Carbon::now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::now()->endOfMonth()->toDateString());

        $items = collect();

        if ($tab === 'surat-masuk') {
            $query = SuratMasuk::whereDate('tgl_diterima', '>=', $dari)
                ->whereDate('tgl_diterima', '<=', $sampai);
            if ($request->filled('status_disposisi')) {
                $query->where('status_disposisi', $request->input('status_disposisi'));
            }
            $items = $query->orderBy('tgl_diterima')->get()->map(fn (SuratMasuk $s) => [
                'id' => $s->id,
                'kode' => $s->no_agenda,
                'judul' => $s->perihal,
                'subjudul' => "Dari: {$s->pengirim} • {$s->no_surat}",
                'tanggal' => $s->tgl_diterima?->format('d-m-Y') ?? '-',
                'status' => ucfirst($s->status_disposisi),
            ]);
        } elseif ($tab === 'surat-keluar') {
            $query = SuratKeluar::with('kategori:id,nama,kode')
                ->whereDate('tgl_surat', '>=', $dari)
                ->whereDate('tgl_surat', '<=', $sampai);
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
            if ($request->filled('metode_ttd')) {
                $query->where('metode_ttd', $request->input('metode_ttd'));
            }
            $items = $query->orderBy('tgl_surat')->get()->map(fn (SuratKeluar $s) => [
                'id' => $s->id,
                'kode' => $s->no_surat,
                'judul' => $s->perihal,
                'subjudul' => "Tujuan: {$s->tujuan}",
                'tanggal' => $s->tgl_surat?->format('d-m-Y') ?? '-',
                'status' => ucfirst($s->status),
            ]);
        } elseif ($tab === 'santri') {
            $query = Santri::query();
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
            if ($request->filled('kelas')) {
                $query->where('kelas', $request->input('kelas'));
            }
            if ($request->filled('kamar')) {
                $query->where('kamar', $request->input('kamar'));
            }
            if ($request->filled('tahun_masuk')) {
                $query->where('tahun_masuk', $request->input('tahun_masuk'));
            }
            $items = $query->orderBy('nama')->get()->map(fn (Santri $st) => [
                'id' => $st->id,
                'kode' => $st->nis ?: '-',
                'judul' => $st->nama,
                'subjudul' => "Kelas {$st->kelas} • Kamar {$st->kamar}",
                'tanggal' => $st->tahun_masuk ? "Angkatan {$st->tahun_masuk}" : '-',
                'status' => ucfirst($st->status),
            ]);
        } elseif ($tab === 'agenda') {
            $query = Agenda::with('pj:id,nama')
                ->whereDate('mulai', '>=', $dari)
                ->whereDate('mulai', '<=', $sampai);
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
            $items = $query->orderBy('mulai')->get()->map(fn (Agenda $a) => [
                'id' => $a->id,
                'kode' => $a->mulai?->format('d-m-Y H:i') ?? '-',
                'judul' => $a->judul,
                'subjudul' => $a->lokasi . ($a->pj ? " • PJ: {$a->pj->nama}" : ''),
                'tanggal' => $a->mulai?->format('d-m-Y') ?? '-',
                'status' => ucfirst($a->status),
            ]);
        }

        return response()->json([
            'success' => true,
            'tab' => $tab,
            'dari' => $dari,
            'sampai' => $sampai,
            'total' => $items->count(),
            'items' => $items->values(),
            'statistik' => [
                'total_surat_masuk' => SuratMasuk::count(),
                'total_surat_keluar' => SuratKeluar::count(),
                'santri_aktif' => Santri::where('status', 'aktif')->count(),
                'agenda_bulan_ini' => Agenda::whereMonth('mulai', Carbon::now()->month)
                    ->whereYear('mulai', Carbon::now()->year)
                    ->count(),
            ],
        ]);
    }

    public function cetakSuratMasuk(Request $request): Response
    {
        $dari = $request->input('dari_tanggal', Carbon::now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::now()->endOfMonth()->toDateString());

        $query = SuratMasuk::whereDate('tgl_diterima', '>=', $dari)
            ->whereDate('tgl_diterima', '<=', $sampai);
        if ($request->filled('status_disposisi')) {
            $query->where('status_disposisi', $request->input('status_disposisi'));
        }

        $suratMasuks = $query->orderBy('tgl_diterima')->get();
        $pengaturan = Pengaturan::pluck('value', 'key')->toArray();

        return Pdf::loadView('laporan.pdf.surat-masuk', compact('suratMasuks', 'dari', 'sampai', 'pengaturan'))
            ->setPaper('a4', 'landscape')
            ->stream("rekap-surat-masuk-{$dari}-sd-{$sampai}.pdf");
    }

    public function cetakSuratKeluar(Request $request): Response
    {
        $dari = $request->input('dari_tanggal', Carbon::now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::now()->endOfMonth()->toDateString());

        $query = SuratKeluar::with('kategori')
            ->whereDate('tgl_surat', '>=', $dari)
            ->whereDate('tgl_surat', '<=', $sampai);
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('metode_ttd')) {
            $query->where('metode_ttd', $request->input('metode_ttd'));
        }

        $suratKeluars = $query->orderBy('tgl_surat')->get();
        $pengaturan = Pengaturan::pluck('value', 'key')->toArray();

        return Pdf::loadView('laporan.pdf.surat-keluar', compact('suratKeluars', 'dari', 'sampai', 'pengaturan'))
            ->setPaper('a4', 'landscape')
            ->stream("rekap-surat-keluar-{$dari}-sd-{$sampai}.pdf");
    }

    public function cetakSantri(Request $request): Response
    {
        $query = Santri::query();
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('kelas')) {
            $query->where('kelas', $request->input('kelas'));
        }
        if ($request->filled('kamar')) {
            $query->where('kamar', $request->input('kamar'));
        }
        if ($request->filled('tahun_masuk')) {
            $query->where('tahun_masuk', $request->input('tahun_masuk'));
        }

        $santris = $query->orderBy('nama')->get();
        $pengaturan = Pengaturan::pluck('value', 'key')->toArray();

        return Pdf::loadView('laporan.pdf.santri', compact('santris', 'pengaturan', 'request'))
            ->setPaper('a4', 'portrait')
            ->stream('rekap-data-santri.pdf');
    }

    public function cetakAgenda(Request $request): Response
    {
        $dari = $request->input('dari_tanggal', Carbon::now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::now()->endOfMonth()->toDateString());

        $query = Agenda::with('pj')
            ->whereDate('mulai', '>=', $dari)
            ->whereDate('mulai', '<=', $sampai);
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $agendas = $query->orderBy('mulai')->get();
        $pengaturan = Pengaturan::pluck('value', 'key')->toArray();

        return Pdf::loadView('laporan.pdf.agenda', compact('agendas', 'dari', 'sampai', 'pengaturan'))
            ->setPaper('a4', 'portrait')
            ->stream("rekap-agenda-{$dari}-sd-{$sampai}.pdf");
    }
}
