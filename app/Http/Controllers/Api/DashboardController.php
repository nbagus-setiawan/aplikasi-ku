<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbsensiSholat;
use App\Models\Agenda;
use App\Models\Arsip;
use App\Models\BantuanPesan;
use App\Models\KasTransaksi;
use App\Models\KategoriSurat;
use App\Models\LaporanBulanan;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\Pengumuman;
use App\Models\Pengurus;
use App\Models\Santri;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratUks;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    /**
     * Ambil ringkasan data dashboard, tren persuratan & presensi korlap,
     * serta daftar aktivitas terbaru lintas modul untuk aplikasi mobile.
     */
    public function index(Request $request): JsonResponse
    {
        $now = Carbon::now();
        $user = $request->user();
        $isAdminSuper = $user?->isAdminSuper() ?? false;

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

        $perms = $user?->permissions() ?? [];
        $canReadBendahara = (bool) ($perms['bendahara_read'] ?? false) || (bool) ($perms['bendahara'] ?? false);

        $saldoKas = 0.0;
        $kasDebitBulanIni = 0.0;
        $kasKreditBulanIni = 0.0;
        if ($canReadBendahara && Schema::hasTable('kas_transaksis')) {
            $totalDebit = (float) KasTransaksi::debit()->sum('nominal');
            $totalKredit = (float) KasTransaksi::kredit()->sum('nominal');
            $saldoKas = $totalDebit - $totalKredit;

            $kasDebitBulanIni = (float) KasTransaksi::debit()
                ->whereMonth('tanggal', $now->month)
                ->whereYear('tanggal', $now->year)
                ->sum('nominal');
            $kasKreditBulanIni = (float) KasTransaksi::kredit()
                ->whereMonth('tanggal', $now->month)
                ->whereYear('tanggal', $now->year)
                ->sum('nominal');
        }

        $laporanBulananSaya = Schema::hasTable('laporan_bulanans') && $user
            ? LaporanBulanan::where('user_id', $user->id)->count()
            : 0;

        $suratUksAktif = Schema::hasTable('surat_uks')
            ? SuratUks::where('status', 'terjual')->count()
            : 0;

        $unreadNotifikasi = $isAdminSuper && Schema::hasTable('notifikasis')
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

        $suratMasukRows = SuratMasuk::with('kategori:id,nama,kode')
            ->latest('updated_at')
            ->take(5)
            ->get();

        $suratMasukTerbaru = $suratMasukRows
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

        $suratKeluarRows = SuratKeluar::with('kategori:id,nama,kode')
            ->latest('updated_at')
            ->take(5)
            ->get();

        $suratKeluarTerbaru = $suratKeluarRows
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

        // Tren Presensi Korlap Sholat 7 hari terakhir
        $trenPresensiKorlap = [];
        if (Schema::hasTable('absensi_sholats')) {
            for ($i = 6; $i >= 0; $i--) {
                $tgl = Carbon::today()->subDays($i);
                $dayRows = AbsensiSholat::whereDate('tanggal', $tgl->toDateString())
                    ->get(['status']);

                $trenPresensiKorlap[] = [
                    'label' => $tgl->format('d/m'),
                    'hari' => $tgl->translatedFormat('D'),
                    'hadir' => $dayRows->where('status', 'hadir')->count(),
                    'izin_sakit' => $dayRows->whereIn('status', ['izin', 'sakit'])->count(),
                    'alfa' => $dayRows->where('status', 'alfa')->count(),
                ];
            }
        }

        $limitAktivitas = min(max((int) $request->query('limit_aktivitas', 15), 5), 50);

        $aktivitasTerbaru = $this->kumpulkanAktivitasTerbaru(
            $user,
            $isAdminSuper,
            $suratMasukRows,
            $suratKeluarRows,
            $limitAktivitas
        );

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
                'kas_debit_bulan_ini' => $kasDebitBulanIni,
                'kas_debit_bulan_ini_formatted' => 'Rp ' . number_format($kasDebitBulanIni, 0, ',', '.'),
                'kas_kredit_bulan_ini' => $kasKreditBulanIni,
                'kas_kredit_bulan_ini_formatted' => 'Rp ' . number_format($kasKreditBulanIni, 0, ',', '.'),
                'laporan_bulanan_saya' => $laporanBulananSaya,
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
            'tren_presensi_korlap' => $trenPresensiKorlap,
            'aktivitas_terbaru' => $aktivitasTerbaru,
        ]);
    }

    /**
     * Kumpulkan aktivitas terbaru lintas modul dan urutkan dari yang paling baru.
     */
    private function kumpulkanAktivitasTerbaru(
        ?User $user,
        bool $isAdminSuper,
        $suratMasukRows,
        $suratKeluarRows,
        int $limit = 15
    ): array {
        $items = [];
        $perSource = $limit > 15 ? 10 : 5;

        // 1. Laporan Bulanan (dari pengguna lain untuk Admin Super, atau milik sendiri)
        if (Schema::hasTable('laporan_bulanans') && $user) {
            $lapQuery = LaporanBulanan::with('user:id,name,role')
                ->latest('updated_at');

            if ($isAdminSuper || $user->canReviewLaporanBulanan()) {
                $lapQuery->where(function ($q) use ($user) {
                    $q->where('status', '!=', 'draft')
                        ->orWhere('user_id', $user->id);
                });
            } else {
                $lapQuery->where('user_id', $user->id);
            }

            foreach ($lapQuery->take($perSource)->get() as $lap) {
                $dt = $lap->dikirim_at ?? $lap->updated_at ?? $lap->created_at;
                $periode = str_pad((string) $lap->bulan, 2, '0', STR_PAD_LEFT) . '/' . $lap->tahun;
                $pengirim = $lap->user?->name ?? 'Pengguna';
                $peran = User::ROLES[$lap->user?->role ?? $lap->role_saat_kirim] ?? $lap->role_saat_kirim;

                $items[] = [
                    'uid' => 'laporan-' . $lap->id,
                    'target_id' => $lap->id,
                    'tipe' => 'laporan_bulanan',
                    'label_tipe' => 'Laporan Bulanan',
                    'judul' => $lap->judul,
                    'subjudul' => "{$pengirim} ({$peran}) • Periode {$periode}",
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => $lap->status,
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        // 2. Pesan Bantuan Masuk
        if (Schema::hasTable('bantuan_pesans') && $user) {
            $bantuanQuery = BantuanPesan::with('user:id,name,role')
                ->latest('created_at');

            if ($isAdminSuper) {
                $bantuanQuery->where('is_from_admin', false);
            } else {
                $bantuanQuery->where('user_id', $user->id)->where('is_from_admin', true);
            }

            foreach ($bantuanQuery->take($perSource)->get() as $pesan) {
                $dt = $pesan->created_at;
                $pengirim = $isAdminSuper
                    ? ($pesan->user?->name ?? 'Pengguna')
                    : 'Admin Super (Sekretaris)';

                $items[] = [
                    'uid' => 'bantuan-' . $pesan->id,
                    'target_id' => $pesan->user_id,
                    'tipe' => 'bantuan',
                    'label_tipe' => 'Pesan',
                    'judul' => $pesan->pesan !== '' ? Str::limit($pesan->pesan, 60) : '🎤 Pesan suara',
                    'subjudul' => "Pesan dari {$pengirim}",
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => $pesan->is_read ? 'dibaca' : 'baru',
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        $perms = $user?->permissions() ?? [];

        // 3. Surat Masuk & Keluar (khusus yang punya izin persuratan)
        if ($isAdminSuper || ($perms['surat_masuk'] ?? false) || ($perms['surat_masuk_read'] ?? false)) {
            foreach ($suratMasukRows as $surat) {
                $dt = $surat->updated_at ?? $surat->created_at;
                $items[] = [
                    'uid' => 'sm-' . $surat->id,
                    'target_id' => $surat->id,
                    'tipe' => 'surat_masuk',
                    'label_tipe' => 'Surat Masuk',
                    'judul' => $surat->perihal,
                    'subjudul' => ($surat->no_agenda ?: ($surat->no_surat ?: '-')) . ' • ' . ($surat->pengirim ?: '-'),
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => $surat->status_disposisi,
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        if ($isAdminSuper || ($perms['surat_keluar'] ?? false) || ($perms['surat_keluar_read'] ?? false)) {
            foreach ($suratKeluarRows as $surat) {
                $dt = $surat->updated_at ?? $surat->created_at;
                $items[] = [
                    'uid' => 'sk-' . $surat->id,
                    'target_id' => $surat->id,
                    'tipe' => 'surat_keluar',
                    'label_tipe' => 'Surat Keluar',
                    'judul' => $surat->perihal,
                    'subjudul' => ($surat->no_surat ?: '-') . ' • ' . ($surat->tujuan ?: '-'),
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => $surat->status,
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        // 4. Keuangan (Kas Bendahara)
        if (Schema::hasTable('kas_transaksis') && ($isAdminSuper || ($perms['bendahara'] ?? false) || ($perms['bendahara_read'] ?? false))) {
            foreach (KasTransaksi::latest('updated_at')->take($perSource)->get() as $kas) {
                $dt = $kas->updated_at ?? $kas->created_at;
                $tanda = $kas->jenis === 'debit' ? '+' : '-';
                $nominal = 'Rp ' . number_format((float) $kas->nominal, 0, ',', '.');
                $items[] = [
                    'uid' => 'kas-' . $kas->id,
                    'target_id' => $kas->id,
                    'tipe' => 'kas',
                    'label_tipe' => 'Kas',
                    'judul' => "{$kas->kategori} ({$tanda}{$nominal})",
                    'subjudul' => Str::limit($kas->keterangan ?: ($kas->nama_pihak ?: $kas->kode_transaksi), 55),
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => $kas->jenis,
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        // 5. Surat Izin UKS (ringkas 1 item per penerbitan blangko; terjual/kembali khusus Sekretaris)
        if (Schema::hasTable('surat_uks') && ($isAdminSuper || ($perms['surat_uks'] ?? false) || ($perms['surat_uks_read'] ?? false))) {
            $latestTersedia = SuratUks::where('status', 'tersedia')->latest('created_at')->first();
            if ($latestTersedia) {
                $batchTime = $latestTersedia->created_at;
                $batchCount = SuratUks::where('status', 'tersedia')
                    ->where('jenis', $latestTersedia->jenis)
                    ->when($batchTime, fn ($q) => $q->whereBetween('created_at', [
                        $batchTime->copy()->subMinutes(2),
                        $batchTime->copy()->addMinutes(2),
                    ]))
                    ->count();
                $jenisSingkat = $latestTersedia->jenis === 'pulang' ? 'SIP' : 'SIS';
                $items[] = [
                    'uid' => 'uks-batch-' . $latestTersedia->id,
                    'target_id' => $latestTersedia->id,
                    'tipe' => 'surat_uks',
                    'label_tipe' => 'UKS',
                    'judul' => "Penerbitan {$batchCount} lbr {$jenisSingkat}",
                    'subjudul' => $latestTersedia->jenis === 'pulang'
                        ? 'Stok blangko Surat Izin Pulang UKS'
                        : 'Stok blangko Surat Izin Sakit UKS',
                    'waktu' => $batchTime ? $batchTime->format('d-m-Y H:i') : '-',
                    'status' => 'tersedia',
                    'sort_ts' => $batchTime ? $batchTime->timestamp : 0,
                ];
            }

            if ($isAdminSuper) {
                foreach (SuratUks::whereIn('status', ['terjual', 'kembali'])->latest('updated_at')->take(3)->get() as $uks) {
                    $dt = $uks->updated_at ?? $uks->created_at;
                    $items[] = [
                        'uid' => 'uks-' . $uks->id,
                        'target_id' => $uks->id,
                        'tipe' => 'surat_uks',
                        'label_tipe' => 'UKS',
                        'judul' => ($uks->nama_santri ?: 'Santri') . ($uks->kelas ? " ({$uks->kelas})" : ''),
                        'subjudul' => Str::limit($uks->keperluan ?: ($uks->diagnosa ?: $uks->nomor_surat), 55),
                        'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                        'status' => $uks->status,
                        'sort_ts' => $dt ? $dt->timestamp : 0,
                    ];
                }
            }
        }

        // 6. Agenda, Arsip & Pengumuman
        if ($isAdminSuper || ($perms['agenda'] ?? false) || ($perms['agenda_read'] ?? false)) {
            foreach (Agenda::latest('updated_at')->take($perSource)->get() as $ag) {
                $dt = $ag->updated_at ?? $ag->created_at;
                $items[] = [
                    'uid' => 'agenda-' . $ag->id,
                    'target_id' => $ag->id,
                    'tipe' => 'agenda',
                    'label_tipe' => 'Agenda',
                    'judul' => $ag->judul,
                    'subjudul' => ($ag->mulai ? $ag->mulai->format('d-m-Y H:i') : '-') . ($ag->lokasi ? ' • ' . $ag->lokasi : ''),
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => $ag->status,
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        if (Schema::hasTable('arsips') && ($isAdminSuper || ($perms['arsip'] ?? false))) {
            foreach (Arsip::latest('updated_at')->take($perSource)->get() as $arsip) {
                $dt = $arsip->updated_at ?? $arsip->created_at;
                $items[] = [
                    'uid' => 'arsip-' . $arsip->id,
                    'target_id' => $arsip->id,
                    'tipe' => 'arsip',
                    'label_tipe' => 'Arsip',
                    'judul' => $arsip->judul,
                    'subjudul' => ($arsip->kategori ?: 'Dokumen') . ' • Tahun ' . $arsip->tahun,
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => 'arsip',
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        if (Schema::hasTable('pengumumans') && ($isAdminSuper || ($perms['pengumuman'] ?? false))) {
            foreach (Pengumuman::latest('updated_at')->take($perSource)->get() as $pengumuman) {
                $dt = $pengumuman->updated_at ?? $pengumuman->created_at;
                $items[] = [
                    'uid' => 'pengumuman-' . $pengumuman->id,
                    'target_id' => $pengumuman->id,
                    'tipe' => 'pengumuman',
                    'label_tipe' => 'Warta',
                    'judul' => $pengumuman->judul,
                    'subjudul' => ($pengumuman->kategori ?: 'Pengumuman') . ' • ' . ($pengumuman->tgl_tayang ? $pengumuman->tgl_tayang->format('d-m-Y') : '-'),
                    'waktu' => $dt ? $dt->format('d-m-Y H:i') : '-',
                    'status' => $pengumuman->status,
                    'sort_ts' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        usort($items, fn (array $a, array $b) => $b['sort_ts'] <=> $a['sort_ts']);

        return array_map(function (array $row) {
            unset($row['sort_ts']);
            return $row;
        }, array_slice($items, 0, $limit));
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
            'pj' => $agenda->pj?->nama,
        ];
    }
}
