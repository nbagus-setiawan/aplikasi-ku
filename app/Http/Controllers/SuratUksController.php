<?php

namespace App\Http\Controllers;

use App\Models\KasTransaksi;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\SuratUks;
use App\Services\NomorSuratService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuratUksController extends Controller
{
    public function __construct(
        protected NomorSuratService $nomorSuratService
    ) {}

    /**
     * Memastikan kolom migrasi terbaru ('batas_surat' dan 'status_pembayaran') sudah ada di database.
     * Jika belum (misal setelah git pull di server produksi), jalankan migrasi otomatis secara aman.
     */
    public static function ensureMigrated(): bool
    {
        static $checked = null;
        if ($checked !== null) {
            return $checked;
        }

        try {
            if (! Schema::hasColumn('surat_uks', 'status_pembayaran')) {
                Artisan::call('migrate', ['--force' => true]);
            }
            $checked = Schema::hasColumn('surat_uks', 'status_pembayaran');
        } catch (\Throwable $e) {
            Log::warning('Auto migrate check surat_uks failed: ' . $e->getMessage());
            $checked = false;
        }

        return $checked;
    }

    /**
     * Tampilkan daftar seluruh surat UKS (Izin Pulang & Izin Sakit), metrik laporan, dan filter.
     */
    public function index(Request $request): View
    {
        $query = SuratUks::with(['santri', 'user', 'kasTransaksi'])
            ->latest('tanggal_pembelian')
            ->latest('tanggal_cetak')
            ->latest('id');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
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

        $hasStatusPembayaran = self::ensureMigrated();

        if ($statusPembayaran = $request->input('status_pembayaran')) {
            if ($hasStatusPembayaran) {
                $query->where('status_pembayaran', $statusPembayaran);
            }
        }

        if ($bulan = $request->input('bulan')) {
            $parts = explode('-', $bulan);
            if (count($parts) === 2) {
                $y = (int) $parts[0];
                $m = (int) $parts[1];
                $start = Carbon::createFromDate($y, $m, 1)->startOfMonth()->toDateString();
                $end = Carbon::createFromDate($y, $m, 1)->endOfMonth()->toDateString();
                $query->whereBetween('tanggal_pembelian', [$start, $end]);
            }
        }

        $suratUks = $query->paginate(20)->withQueryString();

        // Metrik Pengeluaran Surat UKS
        $totalSurat = SuratUks::where('status', '!=', 'tersedia')->count();
        if ($totalSurat === 0) {
            $totalSurat = SuratUks::count();
        }
        $totalLunas = $hasStatusPembayaran
            ? SuratUks::whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'lunas')->count()
            : SuratUks::whereIn('status', ['terjual', 'kembali'])->count();
        $totalBon = $hasStatusPembayaran
            ? SuratUks::whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'bon')->count()
            : 0;
        $totalKasLunas = $totalLunas * 5000;
        $totalKasBon = $totalBon * 5000;

        // Metrik Kompatibilitas
        $totalTercetak = SuratUks::count();
        $totalCetakPulang = SuratUks::pulang()->count();
        $totalCetakSakit = SuratUks::sakit()->count();

        $jumlahTerjual = SuratUks::whereIn('status', ['terjual', 'kembali'])->count();
        $totalKasMasuk = $totalKasLunas;
        $kasMasukPulang = ($hasStatusPembayaran
            ? SuratUks::pulang()->whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'lunas')->count()
            : SuratUks::pulang()->whereIn('status', ['terjual', 'kembali'])->count()) * 5000;
        $kasMasukSakit = ($hasStatusPembayaran
            ? SuratUks::sakit()->whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'lunas')->count()
            : SuratUks::sakit()->whereIn('status', ['terjual', 'kembali'])->count()) * 5000;

        $totalSisaStok = SuratUks::tersedia()->count();
        $stokPulang = SuratUks::pulang()->tersedia()->count();
        $stokSakit = SuratUks::sakit()->tersedia()->count();

        $santris = Santri::where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'kelas', 'kamar']);

        $santriJson = $santris->map(function ($s) {
            return [
                'nama' => $s->nama,
                'kelas' => $s->kelas ?? '',
                'asrama' => $s->kamar ?? '',
            ];
        })->values()->all();

        $pengaturans = Pengaturan::getAllKeyValues();

        return view('surat-uks.index', compact(
            'suratUks',
            'santris',
            'santriJson',
            'totalSurat',
            'totalLunas',
            'totalBon',
            'totalKasLunas',
            'totalKasBon',
            'totalTercetak',
            'totalCetakPulang',
            'totalCetakSakit',
            'jumlahTerjual',
            'totalKasMasuk',
            'kasMasukPulang',
            'kasMasukSakit',
            'totalSisaStok',
            'stokPulang',
            'stokSakit',
            'pengaturans'
        ));
    }

    /**
     * Endpoint Real-Time Stats untuk Kartu Surat Terdaftar, Kas Masuk, dan Sisa Stok.
     */
    public function stats(): JsonResponse
    {
        $totalTercetak = SuratUks::count();
        $totalSuratTerjual = SuratUks::where('status', '!=', 'tersedia')->count();
        $totalSurat = ($totalSuratTerjual > 0) ? $totalSuratTerjual : $totalTercetak;

        $totalCetakPulang = SuratUks::pulang()->count();
        $totalCetakSakit = SuratUks::sakit()->count();

        $hasStatusPembayaran = self::ensureMigrated();

        $totalLunas = $hasStatusPembayaran
            ? SuratUks::whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'lunas')->count()
            : SuratUks::whereIn('status', ['terjual', 'kembali'])->count();
        $totalBon = $hasStatusPembayaran
            ? SuratUks::whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'bon')->count()
            : 0;
        $jumlahTerjual = SuratUks::whereIn('status', ['terjual', 'kembali'])->count();
        $totalKasMasuk = $totalLunas * 5000;
        $totalKasBon = $totalBon * 5000;

        $kasMasukPulang = ($hasStatusPembayaran
            ? SuratUks::pulang()->whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'lunas')->count()
            : SuratUks::pulang()->whereIn('status', ['terjual', 'kembali'])->count()) * 5000;
        $kasMasukSakit = ($hasStatusPembayaran
            ? SuratUks::sakit()->whereIn('status', ['terjual', 'kembali'])->where('status_pembayaran', 'lunas')->count()
            : SuratUks::sakit()->whereIn('status', ['terjual', 'kembali'])->count()) * 5000;

        $totalSisaStok = SuratUks::tersedia()->count();
        $stokPulang = SuratUks::pulang()->tersedia()->count();
        $stokSakit = SuratUks::sakit()->tersedia()->count();
        $badgeAktif = SuratUks::where('status', 'terjual')->count();

        return response()->json([
            'total_surat' => $totalSurat,
            'total_tercetak' => $totalTercetak,
            'total_cetak_pulang' => $totalCetakPulang,
            'total_cetak_sakit' => $totalCetakSakit,
            'total_lunas' => $totalLunas,
            'total_bon' => $totalBon,
            'total_kas_lunas' => $totalKasMasuk,
            'total_kas_bon' => $totalKasBon,
            'jumlah_terjual' => $jumlahTerjual,
            'total_kas_masuk' => $totalKasMasuk,
            'kas_masuk_pulang' => $kasMasukPulang,
            'kas_masuk_sakit' => $kasMasukSakit,
            'total_sisa_stok' => $totalSisaStok,
            'stok_pulang' => $stokPulang,
            'stok_sakit' => $stokSakit,
            'badge_aktif' => $badgeAktif,
        ]);
    }

    /**
     * Unduh berkas Template Spreadsheet (.xls 2 Lembar) atau CSV (.csv).
     * Lembar 1: Pencatatan Surat Santri (Tanggal, Nama Santri, Kelas, Kamar, Jenis Surat, Batas Surat, Status Pembayaran).
     * Lembar 2: Rekapitulasi Bulanan (Bulan Tahun, Jenis Surat, Jumlah Surat Terjual, Total Pendapatan dengan formula otomatis).
     */
    public function unduhTemplate(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $format = strtolower($request->query('format', 'xls'));

        if ($format === 'csv') {
            $filename = "template-pencatatan-surat-uks-" . date('Ymd-His') . ".csv";

            return response()->streamDownload(function () {
                $output = fopen('php://output', 'w');
                fputs($output, "\xEF\xBB\xBF");
                fputs($output, "sep=,\r\n");
                fputs($output, "Tanggal,Nama Santri,Kelas,Kamar,Jenis Surat,Batas Surat,Status Pembayaran\r\n");
                fputs($output, date('Y-m-d') . ",Ahmad Fauzi,3 Tsanawiyah,Kamar A-01,Pulang," . date('Y-m-d', strtotime('+3 days')) . ",Lunas\r\n");
                fputs($output, date('Y-m-d') . ",Muhammad Ridho,2 Aliyah,Kamar B-05,Sakit," . date('Y-m-d', strtotime('+2 days')) . ",Bon\r\n");
                fclose($output);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $filename = "template-pencatatan-surat-uks-" . date('Ymd-His') . ".xls";

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF");
            fputs($output, '<?xml version="1.0" encoding="UTF-8"?>' . "\n");
            fputs($output, '<?mso-application progid="Excel.Sheet"?>' . "\n");
            fputs($output, '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n");
            fputs($output, ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n");
            fputs($output, ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n");
            fputs($output, ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n");
            fputs($output, ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n");
            fputs($output, ' <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">' . "\n");
            fputs($output, '  <Author>SAP Al-Falah Putra</Author>' . "\n");
            fputs($output, '  <Company>Pondok Pesantren Al-Falah Putra</Company>' . "\n");
            fputs($output, ' </DocumentProperties>' . "\n");
            fputs($output, ' <Styles>' . "\n");
            fputs($output, '  <Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="11"/></Style>' . "\n");
            fputs($output, '  <Style ss:ID="HeaderStyle"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/></Borders><Font ss:FontName="Calibri" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/><Interior ss:Color="#047857" ss:Pattern="Solid"/></Style>' . "\n");
            fputs($output, '  <Style ss:ID="DataStyle"><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/></Borders></Style>' . "\n");
            fputs($output, '  <Style ss:ID="CenterStyle"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/></Borders></Style>' . "\n");
            fputs($output, '  <Style ss:ID="CurrencyStyle"><Alignment ss:Horizontal="Right" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D1D5DB"/></Borders><NumberFormat ss:Format="&quot;Rp &quot;#,##0"/></Style>' . "\n");
            fputs($output, ' </Styles>' . "\n");

            // Lembar 1: Pencatatan Surat Santri
            $tgl1 = date('Y-m-d');
            $tglBatas1 = date('Y-m-d', strtotime('+3 days'));
            $tglBatas2 = date('Y-m-d', strtotime('+2 days'));

            fputs($output, ' <Worksheet ss:Name="Pencatatan Surat Santri">' . "\n");
            fputs($output, '  <Table>' . "\n");
            fputs($output, '   <Column ss:Width="40"/>' . "\n");
            fputs($output, '   <Column ss:Width="90"/>' . "\n");
            fputs($output, '   <Column ss:Width="160"/>' . "\n");
            fputs($output, '   <Column ss:Width="110"/>' . "\n");
            fputs($output, '   <Column ss:Width="110"/>' . "\n");
            fputs($output, '   <Column ss:Width="100"/>' . "\n");
            fputs($output, '   <Column ss:Width="90"/>' . "\n");
            fputs($output, '   <Column ss:Width="120"/>' . "\n");
            fputs($output, '   <Row ss:Height="26">' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">No</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Tanggal</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Nama Santri</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Kelas</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Kamar</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Jenis Surat</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Batas Surat</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Status Pembayaran</Data></Cell>' . "\n");
            fputs($output, '   </Row>' . "\n");

            // Row contoh 1
            fputs($output, '   <Row ss:Height="20">' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="Number">1</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">' . $tgl1 . '</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">Ahmad Fauzi</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">3 Tsanawiyah</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">Kamar A-01</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">Pulang</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">' . $tglBatas1 . '</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">Lunas</Data></Cell>' . "\n");
            fputs($output, '   </Row>' . "\n");

            // Row contoh 2
            fputs($output, '   <Row ss:Height="20">' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="Number">2</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">' . $tgl1 . '</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">Muhammad Ridho</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">2 Aliyah</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">Kamar B-05</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">Sakit</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">' . $tglBatas2 . '</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">Bon</Data></Cell>' . "\n");
            fputs($output, '   </Row>' . "\n");

            fputs($output, '  </Table>' . "\n");
            fputs($output, '  <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><Selected/><DisplayGridlines/></WorksheetOptions>' . "\n");
            fputs($output, ' </Worksheet>' . "\n");

            // Lembar 2: Rekapitulasi Bulanan (Dengan Formula Otomatis `=RC[-1]*5000`)
            $currentBulanTahun = date('Y-m');
            fputs($output, ' <Worksheet ss:Name="Rekapitulasi Bulanan">' . "\n");
            fputs($output, '  <Table>' . "\n");
            fputs($output, '   <Column ss:Width="40"/>' . "\n");
            fputs($output, '   <Column ss:Width="110"/>' . "\n");
            fputs($output, '   <Column ss:Width="120"/>' . "\n");
            fputs($output, '   <Column ss:Width="160"/>' . "\n");
            fputs($output, '   <Column ss:Width="160"/>' . "\n");
            fputs($output, '   <Row ss:Height="26">' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">No</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Bulan Tahun</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Jenis Surat</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Jumlah Surat yang Terjual</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">Total Pendapatan</Data></Cell>' . "\n");
            fputs($output, '   </Row>' . "\n");

            // Row 1 Lembar 2: Pulang
            fputs($output, '   <Row ss:Height="20">' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="Number">1</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">' . $currentBulanTahun . '</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">Pulang</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="Number">10</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CurrencyStyle" ss:Formula="=RC[-1]*5000"><Data ss:Type="Number">50000</Data></Cell>' . "\n");
            fputs($output, '   </Row>' . "\n");

            // Row 2 Lembar 2: Sakit
            fputs($output, '   <Row ss:Height="20">' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="Number">2</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="String">' . $currentBulanTahun . '</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="DataStyle"><Data ss:Type="String">Sakit</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CenterStyle"><Data ss:Type="Number">5</Data></Cell>' . "\n");
            fputs($output, '    <Cell ss:StyleID="CurrencyStyle" ss:Formula="=RC[-1]*5000"><Data ss:Type="Number">25000</Data></Cell>' . "\n");
            fputs($output, '   </Row>' . "\n");

            fputs($output, '  </Table>' . "\n");
            fputs($output, '  <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><DisplayGridlines/></WorksheetOptions>' . "\n");
            fputs($output, ' </Worksheet>' . "\n");

            fputs($output, '</Workbook>' . "\n");
            fclose($output);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Upload dan impor template pengeluaran surat UKS secara massal.
     * Mendukung format .xls (SpreadsheetML) dan .csv.
     */
    public function uploadTemplate(Request $request): RedirectResponse
    {
        self::ensureMigrated();

        $request->validate([
            'file_template' => ['required', 'file', 'max:15360'],
        ], [
            'file_template.required' => 'Pilih berkas template yang telah diisi untuk diunggah.',
            'file_template.file' => 'Berkas yang diunggah tidak valid.',
            'file_template.max' => 'Ukuran berkas template maksimal 15 MB.',
        ]);

        $file = $request->file('file_template');
        $rows = $this->parseUploadedRows($file);

        if (empty($rows)) {
            return back()->with('error', 'Berkas template kosong atau formatnya tidak dikenali.');
        }

        // Cari baris header
        $headerIndex = -1;
        $colMap = [
            'tanggal' => -1,
            'nama' => -1,
            'kelas' => -1,
            'kamar' => -1,
            'jenis' => -1,
            'batas' => -1,
            'status' => -1,
        ];

        foreach ($rows as $idx => $row) {
            $hasNama = false;
            foreach ($row as $cIdx => $val) {
                $v = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$val));
                if (str_contains($v, 'nama') || str_contains($v, 'santri')) {
                    $colMap['nama'] = $cIdx;
                    $hasNama = true;
                } elseif (str_contains($v, 'tanggal') || str_contains($v, 'tgl')) {
                    $colMap['tanggal'] = $cIdx;
                } elseif (str_contains($v, 'kelas')) {
                    $colMap['kelas'] = $cIdx;
                } elseif (str_contains($v, 'kamar') || str_contains($v, 'asrama')) {
                    $colMap['kamar'] = $cIdx;
                } elseif (str_contains($v, 'jenis')) {
                    $colMap['jenis'] = $cIdx;
                } elseif (str_contains($v, 'batas')) {
                    $colMap['batas'] = $cIdx;
                } elseif (str_contains($v, 'status') || str_contains($v, 'bayar') || str_contains($v, 'lunas') || str_contains($v, 'bon')) {
                    $colMap['status'] = $cIdx;
                }
            }
            if ($hasNama) {
                $headerIndex = $idx;
                break;
            }
        }

        if ($headerIndex !== -1) {
            $startIndex = $headerIndex + 1;
            $nCol = $colMap['nama'];
            if ($colMap['tanggal'] === -1) $colMap['tanggal'] = max(0, $nCol - 1);
            if ($colMap['kelas'] === -1) $colMap['kelas'] = $nCol + 1;
            if ($colMap['kamar'] === -1) $colMap['kamar'] = $nCol + 2;
            if ($colMap['jenis'] === -1) $colMap['jenis'] = $nCol + 3;
            if ($colMap['batas'] === -1) $colMap['batas'] = $nCol + 4;
            if ($colMap['status'] === -1) $colMap['status'] = $nCol + 5;
        } else {
            $firstCount = count($rows[0] ?? []);
            if ($firstCount >= 8) {
                $colMap = ['tanggal' => 1, 'nama' => 2, 'kelas' => 3, 'kamar' => 4, 'jenis' => 5, 'batas' => 6, 'status' => 7];
                $startIndex = 0;
            } elseif ($firstCount >= 7) {
                $colMap = ['tanggal' => 0, 'nama' => 1, 'kelas' => 2, 'kamar' => 3, 'jenis' => 4, 'batas' => 5, 'status' => 6];
                $startIndex = 0;
            } elseif ($firstCount >= 2) {
                $colMap = ['tanggal' => 0, 'nama' => 1, 'kelas' => 2, 'kamar' => 3, 'jenis' => 4, 'batas' => 5, 'status' => 6];
                $startIndex = 0;
            } else {
                return back()->with('error', 'Format kolom template tidak sesuai. Pastikan memiliki kolom Nama Santri, Jenis Surat, dan Status Pembayaran.');
            }
        }

        $importedCount = 0;
        $lunasCount = 0;
        $bonCount = 0;
        $affectedPeriods = [];

        DB::transaction(function () use ($rows, $startIndex, $colMap, &$importedCount, &$lunasCount, &$bonCount, &$affectedPeriods) {
            $totalRows = count($rows);
            for ($i = $startIndex; $i < $totalRows; $i++) {
                $row = $rows[$i];

                $namaSantri = trim((string)($row[$colMap['nama']] ?? ''));
                if ($namaSantri === '' || strtolower($namaSantri) === 'nama santri') {
                    continue;
                }

                $tglRaw = trim((string)($row[$colMap['tanggal']] ?? ''));
                try {
                    if (is_numeric($tglRaw) && (int)$tglRaw > 20000 && (int)$tglRaw < 80000) {
                        $excelEpoch = new \DateTime('1899-12-30');
                        $excelEpoch->modify("+{$tglRaw} days");
                        $tanggal = Carbon::instance($excelEpoch);
                    } elseif (!empty($tglRaw)) {
                        $tanggal = Carbon::parse($tglRaw);
                    } else {
                        $tanggal = Carbon::today();
                    }
                } catch (\Throwable) {
                    $tanggal = Carbon::today();
                }

                $kelas = trim((string)($row[$colMap['kelas']] ?? '-'));
                $kamar = trim((string)($row[$colMap['kamar']] ?? '-'));

                $jenisRaw = strtolower(trim((string)($row[$colMap['jenis']] ?? 'pulang')));
                $jenis = (str_contains($jenisRaw, 'sakit') || str_contains($jenisRaw, 'sis')) ? 'sakit' : 'pulang';

                $batasRaw = trim((string)($row[$colMap['batas']] ?? ''));
                $batasSurat = null;
                if (!empty($batasRaw)) {
                    try {
                        if (is_numeric($batasRaw) && (int)$batasRaw > 20000 && (int)$batasRaw < 80000) {
                            $excelEpoch = new \DateTime('1899-12-30');
                            $excelEpoch->modify("+{$batasRaw} days");
                            $batasSurat = Carbon::instance($excelEpoch);
                        } else {
                            $batasSurat = Carbon::parse($batasRaw);
                        }
                    } catch (\Throwable) {
                        $batasSurat = null;
                    }
                }

                $statusRaw = strtolower(trim((string)($row[$colMap['status']] ?? 'lunas')));
                $statusPembayaran = (str_contains($statusRaw, 'bon') || str_contains($statusRaw, 'hutang')) ? 'bon' : 'lunas';

                $kode = SuratUks::generateKodeVerifikasi();

                SuratUks::create([
                    'nomor_surat' => $kode,
                    'kode_verifikasi' => $kode,
                    'jenis' => $jenis,
                    'status' => 'terjual',
                    'status_pembayaran' => $statusPembayaran,
                    'tanggal_cetak' => $tanggal,
                    'tanggal_pembelian' => $tanggal,
                    'batas_surat' => $batasSurat,
                    'nama_santri' => $namaSantri,
                    'kelas' => $kelas ?: '-',
                    'asrama' => $kamar ?: '-',
                    'harga' => 5000,
                    'user_id' => Auth::id(),
                ]);

                $importedCount++;
                if ($statusPembayaran === 'lunas') {
                    $lunasCount++;
                } else {
                    $bonCount++;
                }

                $y = (int) $tanggal->format('Y');
                $m = (int) $tanggal->format('m');
                $key = "{$jenis}_{$y}_{$m}";
                $affectedPeriods[$key] = [$jenis, $y, $m];
            }

            foreach ($affectedPeriods as [$j, $y, $m]) {
                self::syncKasBulanan($j, $y, $m);
            }
        });

        if ($importedCount === 0) {
            return back()->with('error', 'Tidak ada baris data santri yang valid untuk diimpor.');
        }

        $pendapatanFormatted = number_format($lunasCount * 5000, 0, ',', '.');

        return redirect()
            ->route('admin.surat-uks.index')
            ->with('success', "Alhamdulillah, berhasil mengimpor {$importedCount} pengeluaran surat UKS ({$lunasCount} Lunas, {$bonCount} Bon). Total kas masuk (+Rp {$pendapatanFormatted}) otomatis tersinkronisasi ke Buku Kas Bendahara.");
    }

    /**
     * Catat Manual Langsung dari Sistem (Tambah Surat Keluar).
     */
    public function store(Request $request): RedirectResponse
    {
        self::ensureMigrated();

        $validated = $request->validate([
            'tanggal_pembelian' => ['nullable', 'date'],
            'nama_santri' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'asrama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:pulang,sakit'],
            'batas_surat' => ['nullable', 'date'],
            'status_pembayaran' => ['required', 'in:lunas,bon'],
            'file_surat' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:15360'],
        ], [
            'nama_santri.required' => 'Nama santri wajib diisi.',
            'kelas.required' => 'Kelas santri wajib diisi.',
            'asrama.required' => 'Kamar / asrama santri wajib diisi.',
            'jenis.required' => 'Pilih jenis surat izin (pulang atau sakit).',
            'status_pembayaran.required' => 'Pilih status pembayaran (Lunas atau Bon).',
        ]);

        $tanggal = !empty($validated['tanggal_pembelian']) ? Carbon::parse($validated['tanggal_pembelian']) : Carbon::today();
        $batasSurat = !empty($validated['batas_surat']) ? Carbon::parse($validated['batas_surat']) : null;
        $filePath = null;

        if ($request->hasFile('file_surat') && $request->file('file_surat')->isValid()) {
            $filePath = $request->file('file_surat')->store('surat-uks', 'public');
        }

        $kode = SuratUks::generateKodeVerifikasi();

        DB::transaction(function () use ($validated, $tanggal, $batasSurat, $filePath, $kode) {
            SuratUks::create([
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
                'user_id' => Auth::id(),
            ]);

            self::syncKasBulanan($validated['jenis'], (int) $tanggal->format('Y'), (int) $tanggal->format('m'));
        });

        $pesanKas = ($validated['status_pembayaran'] === 'lunas')
            ? ' Kas masuk (+Rp 5.000) otomatis tercatat di Bendahara.'
            : ' Berstatus BON (belum menambah kas Bendahara).';

        return redirect()
            ->route('admin.surat-uks.index')
            ->with('success', "Surat izin a.n {$validated['nama_santri']} berhasil dicatat.{$pesanKas}");
    }

    /**
     * Perbarui data surat UKS (Edit).
     */
    public function update(Request $request, mixed $suratUk): RedirectResponse
    {
        self::ensureMigrated();

        $suratUk = $this->resolveSuratUks($suratUk);

        $validated = $request->validate([
            'tanggal_pembelian' => ['nullable', 'date'],
            'nama_santri' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'asrama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:pulang,sakit'],
            'batas_surat' => ['nullable', 'date'],
            'status_pembayaran' => ['required', 'in:lunas,bon'],
            'file_surat' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:15360'],
        ]);

        $tanggalLama = $suratUk->tanggal_pembelian;
        $jenisLama = $suratUk->jenis;

        $tanggalBaru = !empty($validated['tanggal_pembelian']) ? Carbon::parse($validated['tanggal_pembelian']) : ($tanggalLama ?? Carbon::today());
        $batasSurat = !empty($validated['batas_surat']) ? Carbon::parse($validated['batas_surat']) : null;

        $dataUpdate = [
            'nama_santri' => $validated['nama_santri'],
            'kelas' => $validated['kelas'],
            'asrama' => $validated['asrama'],
            'jenis' => $validated['jenis'],
            'tanggal_pembelian' => $tanggalBaru,
            'batas_surat' => $batasSurat,
            'status_pembayaran' => $validated['status_pembayaran'],
            'status' => 'terjual',
        ];

        if ($request->hasFile('file_surat') && $request->file('file_surat')->isValid()) {
            $dataUpdate['file_surat'] = $request->file('file_surat')->store('surat-uks', 'public');
        }

        DB::transaction(function () use ($suratUk, $dataUpdate, $jenisLama, $tanggalLama, $validated, $tanggalBaru) {
            $suratUk->update($dataUpdate);

            if ($tanggalLama) {
                self::syncKasBulanan($jenisLama, (int) $tanggalLama->format('Y'), (int) $tanggalLama->format('m'));
            }
            self::syncKasBulanan($validated['jenis'], (int) $tanggalBaru->format('Y'), (int) $tanggalBaru->format('m'));
        });

        return redirect()
            ->route('admin.surat-uks.index')
            ->with('success', "Data surat UKS {$suratUk->nomor_surat} a.n {$suratUk->nama_santri} berhasil diperbarui.");
    }

    /**
     * Lunasi surat UKS yang berstatus Bon.
     * Mengubah status menjadi lunas dan otomatis mengalirkan kas (+Rp 5.000) ke Bendahara.
     */
    public function lunasi(Request $request, mixed $suratUk): RedirectResponse
    {
        self::ensureMigrated();

        $suratUk = $this->resolveSuratUks($suratUk);

        if ($suratUk->status_pembayaran === 'lunas') {
            return back()->with('info', "Surat a.n {$suratUk->nama_santri} sudah berstatus Lunas.");
        }

        DB::transaction(function () use ($suratUk) {
            $suratUk->update(['status_pembayaran' => 'lunas']);

            $tgl = $suratUk->tanggal_pembelian ?? Carbon::today();
            self::syncKasBulanan($suratUk->jenis, (int) $tgl->format('Y'), (int) $tgl->format('m'));
        });

        return back()->with('success', "Alhamdulillah, pembayaran surat a.n {$suratUk->nama_santri} berhasil dilunasi. Kas Bendahara bertambah (+Rp 5.000).");
    }

    /**
     * Helper parser berkas template (XML SpreadsheetML atau CSV).
     */
    protected function parseUploadedRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $rows = [];

        // 1. Cek apakah berkas merupakan XLSX (Format ZIP binary PK\x03\x04)
        $fh = @fopen($path, 'rb');
        $header4 = $fh ? fread($fh, 4) : '';
        if ($fh) fclose($fh);

        if ($header4 === "PK\x03\x04") {
            $rows = $this->parseXlsxRows($path);
            if (! empty($rows)) {
                return $rows;
            }
        }

        $content = file_get_contents($path);

        // 2. Cek apakah SpreadsheetML (XML Excel)
        if (str_contains($content, '<Workbook') || str_contains($content, '<ss:Workbook') || str_contains($content, '<?xml')) {
            try {
                $xml = @simplexml_load_string($content);
                if ($xml) {
                    $ns = $xml->getNamespaces(true);
                    $ssNs = $ns['ss'] ?? 'urn:schemas-microsoft-com:office:spreadsheet';
                    $worksheets = $xml->children($ssNs)->Worksheet ?? $xml->Worksheet ?? [];
                    $firstSheet = $worksheets[0] ?? null;
                    if ($firstSheet) {
                        $table = $firstSheet->children($ssNs)->Table ?? $firstSheet->Table ?? null;
                        if ($table) {
                            $xmlRows = $table->children($ssNs)->Row ?? $table->Row ?? [];
                            foreach ($xmlRows as $xmlRow) {
                                $cells = $xmlRow->children($ssNs)->Cell ?? $xmlRow->Cell ?? [];
                                $rowValues = [];
                                foreach ($cells as $cell) {
                                    $data = $cell->children($ssNs)->Data ?? $cell->Data ?? (string) $cell;
                                    $rowValues[] = trim((string) $data);
                                }
                                if (!empty(array_filter($rowValues, fn($v) => $v !== ''))) {
                                    $rows[] = $rowValues;
                                }
                            }
                        }
                    }
                }
            } catch (\Throwable) {}

            if (! empty($rows)) {
                return $rows;
            }
        }

        // 3. Cek apakah HTML Table (<table...)
        if (str_contains($content, '<table') || str_contains($content, '<Table')) {
            if (preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $content, $trMatches)) {
                foreach ($trMatches[1] as $trContent) {
                    if (preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/is', $trContent, $tdMatches)) {
                        $cells = array_map(fn($c) => trim(html_entity_decode(strip_tags($c))), $tdMatches[1]);
                        if (!empty(array_filter($cells, fn($v) => $v !== ''))) {
                            $rows[] = $cells;
                        }
                    }
                }
            }
            if (! empty($rows)) {
                return $rows;
            }
        }

        // 4. Baca sebagai CSV (Deteksi pemisah otomatis)
        $handle = fopen($path, 'r');
        if ($handle) {
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $firstLine = fgets($handle);
            rewind($handle);
            if ($bom === "\xEF\xBB\xBF") {
                fread($handle, 3);
            }

            $delimiter = ',';
            if ($firstLine !== false) {
                if (str_starts_with(trim($firstLine), 'sep=')) {
                    $sepChar = trim(substr(trim($firstLine), 4));
                    if (!empty($sepChar)) {
                        $delimiter = $sepChar;
                    }
                    fgets($handle);
                } elseif (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
                    $delimiter = ';';
                } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
                    $delimiter = "\t";
                }
            }

            while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (!empty(array_filter($line, fn($v) => trim((string)$v) !== ''))) {
                    $rows[] = array_map(fn($v) => trim((string)$v), $line);
                }
            }
            fclose($handle);
        }

        return $rows;
    }

    /**
     * Parser berkas XLSX (OpenXML format).
     */
    protected function parseXlsxRows(string $path): array
    {
        $sharedStringsXml = $this->extractZipEntryContent($path, 'xl/sharedStrings.xml');
        $sheetXml = $this->extractZipEntryContent($path, 'xl/worksheets/sheet1.xml');

        if (! $sheetXml) {
            for ($i = 1; $i <= 5; $i++) {
                $sheetXml = $this->extractZipEntryContent($path, "xl/worksheets/sheet{$i}.xml");
                if ($sheetXml) break;
            }
        }

        if (! $sheetXml) {
            return [];
        }

        $sharedStrings = [];
        if ($sharedStringsXml) {
            try {
                $sst = @simplexml_load_string($sharedStringsXml);
                if ($sst && isset($sst->si)) {
                    foreach ($sst->si as $si) {
                        $text = '';
                        if (isset($si->t)) {
                            $text = (string) $si->t;
                        } elseif (isset($si->r)) {
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                        }
                        $sharedStrings[] = $text;
                    }
                }
            } catch (\Throwable) {}
        }

        $rows = [];
        try {
            $ws = @simplexml_load_string($sheetXml);
            if ($ws && isset($ws->sheetData) && isset($ws->sheetData->row)) {
                foreach ($ws->sheetData->row as $row) {
                    $rowCells = [];
                    foreach ($row->c as $c) {
                        $val = '';
                        $type = (string) ($c['t'] ?? '');
                        if ($type === 's') {
                            $idx = (int) $c->v;
                            $val = $sharedStrings[$idx] ?? '';
                        } elseif ($type === 'inlineStr') {
                            $val = (string) ($c->is->t ?? '');
                        } else {
                            $val = (string) ($c->v ?? '');
                        }

                        $cRef = (string) ($c['r'] ?? '');
                        $colIdx = $this->cellRefToColIndex($cRef);
                        $rowCells[$colIdx] = trim($val);
                    }

                    if (! empty($rowCells)) {
                        $maxCol = max(array_keys($rowCells));
                        $padded = [];
                        for ($k = 0; $k <= $maxCol; $k++) {
                            $padded[$k] = $rowCells[$k] ?? '';
                        }
                        if (! empty(array_filter($padded, fn($v) => $v !== ''))) {
                            $rows[] = $padded;
                        }
                    }
                }
            }
        } catch (\Throwable) {}

        return $rows;
    }

    /**
     * Konversi referensi sel Excel seperti 'A1' ke 0, 'C3' ke 2, 'AA1' ke 26.
     */
    protected function cellRefToColIndex(string $cellRef): int
    {
        preg_match('/^([A-Z]+)/', strtoupper(trim($cellRef)), $matches);
        if (empty($matches[1])) {
            return 0;
        }

        $letters = $matches[1];
        $num = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $num = $num * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $num - 1);
    }

    /**
     * Ekstrak isi file di dalam arsip ZIP tanpa ketergantungan library luar.
     */
    protected function extractZipEntryContent(string $zipPath, string $entryName): ?string
    {
        // 1. Coba ekstensi ZipArchive bawaan jika ada
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($zipPath) === true) {
                $content = $zip->getFromName($entryName);
                $zip->close();
                if ($content !== false && $content !== null) {
                    return $content;
                }
            }
        }

        // 2. Coba shell command unzip jika di Linux/Unix
        if (function_exists('shell_exec')) {
            $out = @shell_exec('unzip -p ' . escapeshellarg($zipPath) . ' ' . escapeshellarg($entryName) . ' 2>/dev/null');
            if (!empty($out)) {
                return $out;
            }
        }

        // 3. Parser murni PHP (Pure PHP ZIP reader) menggunakan gzinflate
        $f = @fopen($zipPath, 'rb');
        if (! $f) {
            return null;
        }

        while (! feof($f)) {
            $sig = fread($f, 4);
            if ($sig !== "PK\x03\x04") {
                break;
            }
            fseek($f, 4, SEEK_CUR);
            $methodBytes = fread($f, 2);
            if (strlen($methodBytes) < 2) break;
            $method = unpack('v', $methodBytes)[1];
            fseek($f, 8, SEEK_CUR);

            $compSizeBytes = fread($f, 4);
            $uncompSizeBytes = fread($f, 4);
            $nameLenBytes = fread($f, 2);
            $extraLenBytes = fread($f, 2);
            if (strlen($extraLenBytes) < 2) break;

            $compSize = unpack('V', $compSizeBytes)[1];
            $nameLen = unpack('v', $nameLenBytes)[1];
            $extraLen = unpack('v', $extraLenBytes)[1];

            $filename = fread($f, $nameLen);
            if ($extraLen > 0) {
                fseek($f, $extraLen, SEEK_CUR);
            }

            $data = ($compSize > 0) ? fread($f, $compSize) : '';

            if ($filename === $entryName) {
                fclose($f);
                if ($method === 0) {
                    return $data;
                }
                if ($method === 8 && function_exists('gzinflate')) {
                    $inflated = @gzinflate($data);
                    return ($inflated !== false) ? $inflated : null;
                }
                return null;
            }
        }

        fclose($f);
        return null;
    }

    /**
     * Cetak / Buat Blangko Baru secara Masal (Batch)
     */
    public function generateBlangko(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:pulang,sakit'],
            'tanggal_cetak' => ['nullable', 'date'],
            'jumlah' => ['nullable', 'integer', 'min:0', 'max:100'],
            'berkas_surat' => ['nullable', 'array'],
            'berkas_surat.*' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:15360'],
        ]);

        $jenis = $validated['jenis'];
        $tanggalCetak = !empty($validated['tanggal_cetak']) ? Carbon::parse($validated['tanggal_cetak']) : Carbon::today();
        $files = $request->file('berkas_surat', []);
        $hasFiles = is_array($files) && count(array_filter($files)) > 0;
        $jumlah = (int) ($request->input('jumlah', 0));

        if (!$hasFiles && $jumlah <= 0) {
            return back()->withErrors([
                'jumlah' => 'Silakan pilih berkas surat untuk diunggah, atau masukkan jumlah minimal 1 lembar.',
            ])->withInput();
        }

        $jumlahDibuat = 0;

        DB::transaction(function () use ($jenis, $tanggalCetak, $files, $hasFiles, $jumlah, &$jumlahDibuat) {
            if ($hasFiles) {
                foreach ($files as $file) {
                    if (!$file || !$file->isValid()) continue;

                    $kodeVerifikasi = SuratUks::generateKodeVerifikasi();
                    $ext = $file->getClientOriginalExtension();
                    $filename = "surat-{$kodeVerifikasi}-" . time() . "-{$jumlahDibuat}." . $ext;
                    $path = $file->storeAs('surat-uks', $filename, 'public');

                    SuratUks::create([
                        'nomor_surat' => $kodeVerifikasi,
                        'kode_verifikasi' => $kodeVerifikasi,
                        'jenis' => $jenis,
                        'tanggal_cetak' => $tanggalCetak,
                        'harga' => 5000,
                        'status' => 'tersedia',
                        'file_surat' => $path,
                        'user_id' => Auth::id(),
                    ]);

                    $jumlahDibuat++;
                }
            } else {
                for ($i = 0; $i < $jumlah; $i++) {
                    $kodeVerifikasi = SuratUks::generateKodeVerifikasi();

                    SuratUks::create([
                        'nomor_surat' => $kodeVerifikasi,
                        'kode_verifikasi' => $kodeVerifikasi,
                        'jenis' => $jenis,
                        'tanggal_cetak' => $tanggalCetak,
                        'harga' => 5000,
                        'status' => 'tersedia',
                        'user_id' => Auth::id(),
                    ]);

                    $jumlahDibuat++;
                }
            }
        });

        $label = ($jenis === 'sakit') ? 'Surat Izin Sakit' : 'Surat Izin Pulang';

        return redirect()
            ->route('admin.surat-uks.index')
            ->with('success', "Alhamdulillah, berhasil menerbitkan {$jumlahDibuat} lembar berkas {$label} dengan Kode 4-Digit resmi siap pakai.");
    }

    /**
     * Endpoint Cek Kode Verifikasi 4-Digit secara Realtime via AJAX.
     */
    public function cekKode(Request $request): JsonResponse
    {
        $kode = strtoupper(trim((string) $request->input('kode', '')));
        if (strlen($kode) < 4) {
            return response()->json(['found' => false]);
        }

        $surat = SuratUks::where('kode_verifikasi', $kode)->first();
        if (! $surat) {
            return response()->json([
                'found' => false,
                'status' => 'tidak_ada',
                'pesan' => 'Kode Tidak Terdaftar',
            ]);
        }

        $isTersedia = ($surat->status === 'tersedia');
        $label = ($surat->jenis === 'sakit') ? 'Surat Izin Sakit' : 'Surat Izin Pulang';

        return response()->json([
            'found' => true,
            'id' => $surat->id,
            'kode' => $surat->kode_verifikasi,
            'status' => $surat->status,
            'status_pembayaran' => $surat->status_pembayaran ?? 'lunas',
            'jenis' => $surat->jenis,
            'label' => $label,
            'nama_santri' => $surat->nama_santri ?? '',
            'kelas' => $surat->kelas ?? '',
            'asrama' => $surat->asrama ?? '',
            'harga' => $surat->harga ?? 5000,
            'is_tersedia' => $isTersedia,
            'pesan' => $isTersedia ? "Tersedia ({$label})" : "Terpakai a.n {$surat->nama_santri}",
        ]);
    }

    /**
     * Sinkronkan akumulasi kas bulanan UKS ke Buku Kas Bendahara.
     * Khusus menghitung surat dengan status_pembayaran 'lunas'.
     */
    public static function syncKasBulanan(string $jenis, int $year, int $month): ?KasTransaksi
    {
        $akunKategori = ($jenis === 'sakit') ? 'Pendapatan SIS' : 'Pendapatan SIP';
        $jenisLabel = ($jenis === 'sakit') ? 'Surat Izin Sakit' : 'Surat Izin Pulang';

        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth()->toDateString();
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth()->toDateString();

        $hasStatusPembayaran = self::ensureMigrated();

        // Ambil semua surat yang terjual/kembali di bulan & tahun bersangkutan KHUSUS yang LUNAS
        $suratQuery = SuratUks::where('jenis', $jenis)
            ->whereIn('status', ['terjual', 'kembali'])
            ->whereBetween('tanggal_pembelian', [$startOfMonth, $endOfMonth]);

        if ($hasStatusPembayaran) {
            $suratQuery->where('status_pembayaran', 'lunas');
        }

        $suratList = $suratQuery->get();

        $totalLembar = $suratList->count();
        $carbonBulan = Carbon::createFromDate($year, $month, 1)->locale('id');
        $namaBulan = $carbonBulan->translatedFormat('F Y');

        $kas = KasTransaksi::where('kategori', $akunKategori)
            ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
            ->first();

        // Jika tidak ada lembar lunas terjual di bulan ini, hapus transaksi kas jika pernah ada
        if ($totalLembar === 0) {
            if ($kas) {
                SuratUks::where('kas_transaksi_id', $kas->id)->update(['kas_transaksi_id' => null]);
                $kas->delete();
            }
            return null;
        }

        $nominal = $totalLembar * 5000;
        $keterangan = "Penjualan {$totalLembar} lbr {$jenisLabel} Bulan {$namaBulan} ({$totalLembar} lbr x Rp 5.000)";
        $tanggalTerakhir = $suratList->max('tanggal_pembelian') ? Carbon::parse($suratList->max('tanggal_pembelian'))->toDateString() : $endOfMonth;

        if (! $kas) {
            $kodeKas = KasTransaksi::generateKode('debit', (string) $tanggalTerakhir);
            $kas = KasTransaksi::create([
                'kode_transaksi' => $kodeKas,
                'tanggal' => $tanggalTerakhir,
                'jenis' => 'debit',
                'kategori' => $akunKategori,
                'nominal' => $nominal,
                'nama_pihak' => 'Unit Kesehatan Santri (UKS)',
                'keterangan' => $keterangan,
                'user_id' => Auth::id(),
            ]);
        } else {
            $kas->update([
                'tanggal' => $tanggalTerakhir,
                'nominal' => $nominal,
                'keterangan' => $keterangan,
            ]);
        }

        // Tautkan kas_transaksi_id di seluruh surat lunas pada bulan tersebut
        SuratUks::whereIn('id', $suratList->pluck('id'))
            ->update(['kas_transaksi_id' => $kas->id]);

        // Pastikan surat bon di bulan tersebut tidak tertaut kas_transaksi_id
        if ($hasStatusPembayaran) {
            SuratUks::where('jenis', $jenis)
                ->where('status_pembayaran', 'bon')
                ->whereBetween('tanggal_pembelian', [$startOfMonth, $endOfMonth])
                ->update(['kas_transaksi_id' => null]);
        }

        return $kas;
    }

    /**
     * Sinkronkan seluruh rekap kas penjualan UKS per bulan ke Buku Kas Bendahara.
     */
    public function syncSemuaKas(): RedirectResponse
    {
        $suratList = SuratUks::whereIn('status', ['terjual', 'kembali'])
            ->whereNotNull('tanggal_pembelian')
            ->get(['jenis', 'tanggal_pembelian']);

        $periods = [];
        foreach ($suratList as $s) {
            $y = (int) $s->tanggal_pembelian->format('Y');
            $m = (int) $s->tanggal_pembelian->format('m');
            $key = "{$s->jenis}_{$y}_{$m}";
            $periods[$key] = [$s->jenis, $y, $m];
        }

        foreach ($periods as [$jenis, $y, $m]) {
            self::syncKasBulanan($jenis, $y, $m);
        }

        return back()->with('success', 'Alhamdulillah, seluruh data kas masuk bulanan berhasil disinkronkan ke Buku Kas Bendahara.');
    }

    /**
     * Helper untuk memastikan parameter selalu berupa instance SuratUks
     */
    protected function resolveSuratUks(mixed $suratUk): SuratUks
    {
        return $suratUk instanceof SuratUks ? $suratUk : SuratUks::findOrFail($suratUk);
    }

    /**
     * Catat Surat Terjual / Terpakai berdasarkan ID surat.
     */
    public function catatTerjual(Request $request, mixed $suratUk): RedirectResponse
    {
        $suratUk = $this->resolveSuratUks($suratUk);

        $validated = $request->validate([
            'nama_santri' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'asrama' => ['required', 'string', 'max:100'],
            'tanggal_pembelian' => ['nullable', 'date'],
            'batas_surat' => ['nullable', 'date'],
            'status_pembayaran' => ['nullable', 'in:lunas,bon'],
            'file_bukti' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:15360'],
        ], [
            'nama_santri.required' => 'Nama santri pembeli surat wajib diisi.',
            'kelas.required' => 'Kelas santri wajib diisi.',
            'asrama.required' => 'Kamar / asrama santri wajib diisi.',
        ]);

        $tanggalPembelian = !empty($validated['tanggal_pembelian']) ? Carbon::parse($validated['tanggal_pembelian']) : Carbon::today();
        $statusPembayaran = $validated['status_pembayaran'] ?? 'lunas';
        $batasSurat = !empty($validated['batas_surat']) ? Carbon::parse($validated['batas_surat']) : null;

        $dataUpdate = [
            'status' => 'terjual',
            'status_pembayaran' => $statusPembayaran,
            'nama_santri' => $validated['nama_santri'],
            'kelas' => $validated['kelas'],
            'asrama' => $validated['asrama'],
            'tanggal_pembelian' => $tanggalPembelian,
            'batas_surat' => $batasSurat,
        ];

        if ($request->hasFile('file_bukti') && $request->file('file_bukti')->isValid()) {
            $dataUpdate['file_bukti_terjual'] = $request->file('file_bukti')->store('surat-uks/bukti', 'public');
        }

        DB::transaction(function () use ($suratUk, $dataUpdate, $tanggalPembelian) {
            $suratUk->update($dataUpdate);
            self::syncKasBulanan($suratUk->jenis, (int) $tanggalPembelian->format('Y'), (int) $tanggalPembelian->format('m'));
        });

        $pesanKas = ($statusPembayaran === 'lunas')
            ? ' Kas masuk (+Rp 5.000) otomatis tercatat di Bendahara.'
            : ' Berstatus BON (belum menambah kas Bendahara).';

        return redirect()
            ->route('admin.surat-uks.index')
            ->with('success', "Surat {$suratUk->kode_verifikasi} a.n {$validated['nama_santri']} berhasil dicatat terjual.{$pesanKas}");
    }

    /**
     * Catat Penjualan Surat Langsung Menggunakan Kode 4-Digit dari Modal / Scan.
     */
    public function catatTerjualKode(Request $request): RedirectResponse
    {
        $request->validate([
            'kode_verifikasi' => ['required', 'string', 'size:4'],
        ], [
            'kode_verifikasi.required' => 'Kode verifikasi 4-digit wajib diisi.',
            'kode_verifikasi.size' => 'Kode verifikasi harus tepat 4 karakter.',
        ]);

        $kode = strtoupper(trim((string) $request->input('kode_verifikasi')));
        $suratUk = SuratUks::where('kode_verifikasi', $kode)->first();

        if (! $suratUk) {
            return back()->withInput()->with('error', "Kode {$kode} tidak ditemukan dalam daftar berkas surat UKS.");
        }

        if ($suratUk->status !== 'tersedia') {
            return back()->withInput()->with('error', "Surat dengan kode {$kode} sudah pernah dicatat terjual kepada santri {$suratUk->nama_santri}.");
        }

        return $this->catatTerjual($request, $suratUk);
    }

    /**
     * Tandai santri telah kembali ke pondok.
     */
    public function tandaiKembali(Request $request, mixed $suratUk): RedirectResponse
    {
        $suratUk = $this->resolveSuratUks($suratUk);

        $suratUk->update([
            'status' => 'kembali',
            'tanggal_kembali_riil' => Carbon::now(),
        ]);

        return back()->with('success', "Santri {$suratUk->nama_santri} ({$suratUk->nomor_surat}) telah ditandai kembali ke pondok.");
    }

    /**
     * Hapus surat UKS (soft delete) beserta update akumulasi kas bulanan jika ada.
     */
    public function destroy(Request $request, mixed $suratUk): JsonResponse|RedirectResponse
    {
        $suratUk = $this->resolveSuratUks($suratUk);
        $nomor = $suratUk->nomor_surat;

        DB::transaction(function () use ($suratUk, $nomor) {
            $tgl = $suratUk->tanggal_pembelian;
            $jenis = $suratUk->jenis;
            $kasId = $suratUk->kas_transaksi_id;

            $suratUk->nomor_surat = $nomor . '-BATAL-' . $suratUk->id;
            $suratUk->saveQuietly();
            $suratUk->delete();

            if ($tgl) {
                self::syncKasBulanan($jenis, (int) $tgl->format('Y'), (int) $tgl->format('m'));
            } elseif ($kasId) {
                $kas = KasTransaksi::find($kasId);
                if ($kas) {
                    $kas->delete();
                }
            }
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Data surat UKS {$nomor} berhasil dihapus.",
            ]);
        }

        return redirect()
            ->route('admin.surat-uks.index')
            ->with('success', "Data surat UKS {$nomor} berhasil dihapus.");
    }

    /**
     * Cetak surat UKS tunggal ke PDF.
     */
    public function cetakPdf(Request $request, mixed $suratUk): Response|RedirectResponse|View
    {
        try {
            $suratUk = $this->resolveSuratUks($suratUk);
            $pengaturans = Pengaturan::getAllKeyValues();
            $suratList = collect([$suratUk]);

            if (class_exists(\DOMImplementation::class)) {
                $pdf = Pdf::loadView('surat-uks.pdf', compact('suratList', 'pengaturans'))
                    ->setPaper([0, 0, 198.43, 841.89], 'portrait');

                $slug = Str::slug($suratUk->nomor_surat);
                $filename = "surat-uks-{$suratUk->kode_verifikasi}-{$slug}.pdf";

                return $pdf->stream($filename);
            }

            $isHtmlPrint = true;
            return response()->view('surat-uks.pdf', compact('suratList', 'pengaturans', 'isHtmlPrint'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Fallback cetak web Surat UKS: ' . $e->getMessage());

            if (isset($suratList) && isset($pengaturans)) {
                $isHtmlPrint = true;
                return response()->view('surat-uks.pdf', compact('suratList', 'pengaturans', 'isHtmlPrint'));
            }

            return back()->with('error', 'Gagal memproses cetak PDF: ' . $e->getMessage());
        }
    }

    /**
     * Cetak surat UKS massal (batch) ke PDF.
     */
    public function cetakBatch(Request $request): Response|RedirectResponse|View
    {
        try {
            $pengaturans = Pengaturan::getAllKeyValues();
            $query = SuratUks::latest('id');

            if ($ids = $request->input('ids')) {
                $idArray = is_array($ids) ? $ids : explode(',', $ids);
                $query->whereIn('id', $idArray);
            } else {
                if ($jenis = $request->input('jenis')) {
                    $query->where('jenis', $jenis);
                }
                if ($status = $request->input('status', 'tersedia')) {
                    $query->where('status', $status);
                }
                $limit = min(50, max(1, (int) $request->input('limit', 20)));
                $query->limit($limit);
            }

            $suratList = $query->get();

            if ($suratList->isEmpty()) {
                return back()->with('error', 'Tidak ada surat yang ditemukan untuk dicetak.');
            }

            if (class_exists(\DOMImplementation::class)) {
                $pdf = Pdf::loadView('surat-uks.pdf', compact('suratList', 'pengaturans'))
                    ->setPaper([0, 0, 198.43, 841.89], 'portrait');

                $filename = "surat-uks-batch-" . date('Ymd-His') . ".pdf";

                return $pdf->stream($filename);
            }

            $isHtmlPrint = true;
            return response()->view('surat-uks.pdf', compact('suratList', 'pengaturans', 'isHtmlPrint'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Fallback cetak batch web Surat UKS: ' . $e->getMessage());

            if (isset($suratList) && isset($pengaturans)) {
                $isHtmlPrint = true;
                return response()->view('surat-uks.pdf', compact('suratList', 'pengaturans', 'isHtmlPrint'));
            }

            return back()->with('error', 'Gagal memproses cetak batch PDF: ' . $e->getMessage());
        }
    }

    /**
     * Ekspor dokumen Word surat.
     */
    public function exportWord(Request $request, mixed $suratUk): Response
    {
        $suratUk = $this->resolveSuratUks($suratUk);
        $pengaturans = Pengaturan::getAllKeyValues();
        $content = view('surat-uks.word', compact('suratUk', 'pengaturans'))->render();

        $slug = Str::slug($suratUk->nomor_surat);
        $filename = "surat-uks-{$suratUk->kode_verifikasi}-{$slug}.doc";

        return response($content, 200, [
            'Content-Type' => 'application/vnd.ms-word; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Unduh berkas Excel (.xls) atau CSV (.csv) data stok/surat.
     */
    public function exportExcel(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $jenis = $request->query('jenis');
        $format = strtolower($request->query('format', 'xls'));

        $query = SuratUks::where('status', 'tersedia')->latest('id');

        if ($jenis && in_array($jenis, ['pulang', 'sakit'])) {
            $query->where('jenis', $jenis);
            $suffix = $jenis === 'pulang' ? 'sip-pulang' : 'sis-sakit';
        } else {
            $suffix = 'semua-stok';
        }

        if ($format === 'csv') {
            $filename = "stok-kode-surat-uks-{$suffix}-" . date('Ymd-His') . ".csv";

            return response()->streamDownload(function () use ($query) {
                $output = fopen('php://output', 'w');
                fputs($output, "\xEF\xBB\xBF");
                fputs($output, "sep=,\r\n");
                fputs($output, "NO,KODE SURAT,JENIS SURAT\r\n");

                $no = 1;
                $query->chunk(200, function ($surats) use ($output, &$no) {
                    foreach ($surats as $surat) {
                        $kode = str_replace([",", "\r", "\n", '"'], '', (string) $surat->kode_verifikasi);
                        $label = str_replace([",", "\r", "\n", '"'], '', (string) $surat->jenis_label);
                        fputs($output, "{$no},{$kode},{$label}\r\n");
                        $no++;
                    }
                });

                fclose($output);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $filename = "stok-kode-surat-uks-{$suffix}-" . date('Ymd-His') . ".xls";

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF");
            fputs($output, '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">' . "\n");
            fputs($output, '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . "\n");
            fputs($output, "<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Stok Surat</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->\n");
            fputs($output, "<style>\n");
            fputs($output, "table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 11pt; }\n");
            fputs($output, "th { background-color: #047857; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #1f2937; padding: 8px 14px; }\n");
            fputs($output, "td { border: 1px solid #d1d5db; padding: 6px 12px; }\n");
            fputs($output, ".text-center { text-align: center; }\n");
            fputs($output, ".kode { font-family: 'Courier New', monospace; font-weight: bold; text-align: center; mso-number-format: '\\@'; }\n");
            fputs($output, "</style></head><body>\n");
            fputs($output, "<table><thead><tr>\n");
            fputs($output, '<th style="width: 50px;">NO</th>' . "\n");
            fputs($output, '<th style="width: 140px;">KODE SURAT</th>' . "\n");
            fputs($output, '<th style="width: 220px;">JENIS SURAT</th>' . "\n");
            fputs($output, "</tr></thead><tbody>\n");

            $no = 1;
            $query->chunk(200, function ($surats) use ($output, &$no) {
                foreach ($surats as $surat) {
                    $kode = htmlspecialchars($surat->kode_verifikasi, ENT_QUOTES, 'UTF-8');
                    $label = htmlspecialchars($surat->jenis_label, ENT_QUOTES, 'UTF-8');
                    fputs($output, "<tr><td class=\"text-center\">{$no}</td><td class=\"kode\">{$kode}</td><td>{$label}</td></tr>\n");
                    $no++;
                }
            });

            fputs($output, "</tbody></table></body></html>\n");
            fclose($output);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
