<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuratMasukRequest;
use App\Models\KategoriSurat;
use App\Models\SuratMasuk;
use App\Services\DocxSuratParserService;
use App\Services\NomorSuratService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratMasukController extends Controller
{
    public function __construct(
        protected NomorSuratService $nomorSuratService,
        protected DocxSuratParserService $docxParserService
    ) {}

    /**
     * Baca dan deteksi otomatis isi file surat masuk (.docx/.doc/.pdf/.jpg/.png) yang diunggah (AJAX).
     */
    public function parseDocx(Request $request): JsonResponse
    {
        $request->validate([
            'file_surat' => ['required'],
        ], [
            'file_surat.required' => 'Silakan pilih file surat masuk terlebih dahulu.',
        ]);

        $rawFile = $request->file('file_surat');
        $uploadedMain = is_array($rawFile) ? $rawFile[0] : $rawFile;
        $parsed = $this->docxParserService->parseUploadedDocument($uploadedMain);
        $tahun = date('Y');
        $noAgendaBerikutnya = str_pad((string) (SuratMasuk::whereYear('tgl_diterima', $tahun)->withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

        $kodeJenis = $parsed['kode_jenis'] ?? '';
        $kat = !empty($kodeJenis) ? KategoriSurat::resolveOrCreate($kodeJenis) : null;
        $jenisSuratNama = $kat ? $kat->nama : 'Surat Masuk';

        return response()->json([
            'success' => true,
            'data' => array_merge($parsed, [
                'tgl_diterima' => date('Y-m-d'),
                'no_agenda_berikutnya' => $noAgendaBerikutnya,
                'jenis_surat' => $jenisSuratNama,
            ]),
        ]);
    }

    /**
     * Tampilkan daftar surat masuk dengan pencarian dan filter.
     */
    public function index(Request $request): View
    {
        $query = SuratMasuk::with(['kategori', 'user'])->latest('id');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('no_agenda', 'like', "%{$q}%")
                    ->orWhere('no_surat', 'like', "%{$q}%")
                    ->orWhere('pengirim', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%")
                    ->orWhere('lampiran_teks', 'like', "%{$q}%");
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('status_disposisi')) {
            $query->where('status_disposisi', $request->status_disposisi);
        }

        if ($request->filled('tgl_mulai')) {
            $query->whereDate('tgl_diterima', '>=', $request->tgl_mulai);
        }

        if ($request->filled('tgl_selesai')) {
            $query->whereDate('tgl_diterima', '<=', $request->tgl_selesai);
        }

        $suratMasuks = $query->paginate(15)->withQueryString();

        // Hanya tampilkan kategori yang saat ini ada datanya di indeks surat masuk (aktif & tidak terhapus)
        $usedKategoriIds = SuratMasuk::whereNotNull('kategori_id')->distinct()->pluck('kategori_id');
        if ($request->filled('kategori_id')) {
            $usedKategoriIds->push((int) $request->kategori_id);
        }
        $kategoriList = KategoriSurat::whereIn('id', $usedKategoriIds->unique())->orderBy('nama')->get();

        $statistik = [
            'total' => SuratMasuk::count(),
            'baru' => SuratMasuk::where('status_disposisi', 'baru')->count(),
            'diproses' => SuratMasuk::where('status_disposisi', 'diproses')->count(),
            'selesai' => SuratMasuk::where('status_disposisi', 'selesai')->count(),
        ];

        return view('surat-masuk.index', compact('suratMasuks', 'kategoriList', 'statistik'));
    }

    /**
     * Unduh buku induk agenda surat masuk dalam format CSV.
     * Kolom: No, Tanggal Pembuatan Surat, Jenis Surat, Perihal, Nomor Surat, Asal Surat.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = SuratMasuk::with(['kategori'])->latest('tgl_diterima')->latest('id');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('no_agenda', 'like', "%{$q}%")
                    ->orWhere('no_surat', 'like', "%{$q}%")
                    ->orWhere('pengirim', 'like', "%{$q}%")
                    ->orWhere('perihal', 'like', "%{$q}%")
                    ->orWhere('lampiran_teks', 'like', "%{$q}%");
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('status_disposisi')) {
            $query->where('status_disposisi', $request->status_disposisi);
        }

        if ($request->filled('tgl_mulai')) {
            $query->whereDate('tgl_diterima', '>=', $request->tgl_mulai);
        }

        if ($request->filled('tgl_selesai')) {
            $query->whereDate('tgl_diterima', '<=', $request->tgl_selesai);
        }

        $filename = 'buku-induk-surat-masuk-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            // Tambahkan UTF-8 BOM agar rapi saat dibuka di Microsoft Excel
            fputs($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'No',
                'Tanggal Pembuatan Surat',
                'Jenis Surat',
                'Perihal',
                'Nomor Surat',
                'Asal Surat',
            ]);

            $no = 1;
            $query->chunk(200, function ($surats) use ($output, &$no) {
                foreach ($surats as $surat) {
                    fputcsv($output, [
                        $no++,
                        $surat->tgl_surat ? Carbon::parse($surat->tgl_surat)->format('d-m-Y') : '-',
                        $surat->kategori?->nama ?? '-',
                        $surat->perihal ?? '-',
                        $surat->no_surat ?? '-',
                        $surat->pengirim ?? '-',
                    ]);
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Form tambah surat masuk baru.
     */
    public function create(): View
    {
        $kategoriList = KategoriSurat::orderBy('nama')->get();
        $noAgendaBerikutnya = str_pad((string) (SuratMasuk::whereYear('tgl_diterima', date('Y'))->withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

        return view('surat-masuk.create', compact('kategoriList', 'noAgendaBerikutnya'));
    }

    /**
     * Simpan data surat masuk baru (mendukung Upload File Word/Dokumen otomatis maupun input manual).
     */
    public function store(SuratMasukRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $fileSuratAsliPath = null;
        $fileTampilanPath = null;
        $fileLampiranPath = null;
        $parsedDocx = null;
        $extraFromMain = [];

        if ($request->hasFile('file_surat_asli')) {
            $rawFiles = $request->file('file_surat_asli');
            if (is_array($rawFiles)) {
                $uploadedMain = $rawFiles[0];
                $extraFromMain = array_slice($rawFiles, 1);
            } else {
                $uploadedMain = $rawFiles;
            }

            if ($uploadedMain && $uploadedMain->isValid()) {
                $parsedDocx = $this->docxParserService->parseUploadedDocument($uploadedMain);
                $ext = strtolower($uploadedMain->getClientOriginalExtension()) ?: 'docx';
                $fileSuratAsliPath = $uploadedMain->storeAs('surat-masuk', \Illuminate\Support\Str::uuid() . '.' . $ext, 'public');

                $absPath = storage_path('app/public/' . $fileSuratAsliPath);
                $renderedPng = $this->docxParserService->renderWordToOriginalPng($absPath);
                $fileTampilanPath = $renderedPng ?: $fileSuratAsliPath;
            }
        }

        if ($request->hasFile('file_lampiran')) {
            $fLampiran = $request->file('file_lampiran');
            $extLampiran = strtolower($fLampiran->getClientOriginalExtension()) ?: 'pdf';
            $fileLampiranPath = $fLampiran->storeAs('surat-masuk-lampiran', \Illuminate\Support\Str::uuid() . '.' . $extLampiran, 'public');
        } elseif ($request->hasFile('file')) {
            $fFile = $request->file('file');
            $extFile = strtolower($fFile->getClientOriginalExtension()) ?: 'pdf';
            $uploadedFile = $fFile->storeAs('surat-masuk', \Illuminate\Support\Str::uuid() . '.' . $extFile, 'public');
            if ($fileSuratAsliPath) {
                $fileLampiranPath = $uploadedFile;
            } else {
                $fileTampilanPath = $uploadedFile;
            }
        }

        $tglDiterima = $validated['tgl_diterima'] ?? date('Y-m-d');
        $tglSurat = $validated['tgl_surat'] ?? ($parsedDocx['tgl_surat'] ?? $tglDiterima);
        $tempatSurat = $validated['tempat_surat'] ?? ($parsedDocx['tempat_surat'] ?? 'Putak');
        $noSurat = trim((string) ($validated['no_surat'] ?? ($parsedDocx['no_surat'] ?? '')));
        if ($noSurat === '') {
            $noSurat = '-';
        }
        $pengirim = trim((string) ($validated['pengirim'] ?? ($parsedDocx['pengirim'] ?? 'Instansi Pengirim')));
        $perihal = trim((string) ($validated['perihal'] ?? ($parsedDocx['perihal'] ?? 'Surat Masuk')));
        $lampiranTeks = trim((string) ($validated['lampiran_teks'] ?? ($parsedDocx['lampiran_teks'] ?? '-')));

        // Tentukan kategori dari jenis_surat (ketik bebas / pilih) atau kategori_id
        $jenisSuratInput = trim((string) ($request->input('jenis_surat') ?: ($validated['jenis_surat'] ?? '')));
        $kategoriId = null;

        if ($jenisSuratInput !== '') {
            $kat = KategoriSurat::resolveOrCreate($jenisSuratInput);
            $kategoriId = $kat?->id;
        } elseif (!empty($validated['kategori_id'])) {
            $kategoriId = $validated['kategori_id'];
        }

        $kodeVerifikasi = SuratMasuk::generateUniqueKodeVerifikasi();
        $sourceForFooter = $fileSuratAsliPath ?: $fileTampilanPath;
        $fileFinalPath = $sourceForFooter
            ? $this->docxParserService->stampUploadedDocumentFooter($sourceForFooter, $kodeVerifikasi, 'surat-masuk-final')
            : null;

        $noAgenda = $this->nomorSuratService->generateNomorAgenda($tglDiterima);

        $suratMasuk = SuratMasuk::create([
            'no_agenda' => $noAgenda,
            'kode_verifikasi' => $kodeVerifikasi,
            'no_surat' => $noSurat,
            'tgl_surat' => $tglSurat,
            'tgl_diterima' => $tglDiterima,
            'tempat_surat' => $tempatSurat ?: 'Putak',
            'pengirim' => $pengirim ?: '-',
            'perihal' => $perihal ?: 'Surat Masuk',
            'lampiran_teks' => $lampiranTeks ?: '-',
            'kategori_id' => $kategoriId,
            'file' => $fileTampilanPath,
            'file_surat_asli' => $fileSuratAsliPath ?: $fileTampilanPath,
            'file_lampiran' => $fileLampiranPath,
            'file_final' => $fileFinalPath,
            'disposisi' => $validated['disposisi'] ?? null,
            'status_disposisi' => $validated['status_disposisi'] ?? 'baru',
            'user_id' => auth()->id(),
        ]);

        $allAttachments = array_merge($extraFromMain, $request->file('lampiran_berkas') ?: []);
        if (! empty($allAttachments)) {
            foreach ($allAttachments as $fLamp) {
                if ($fLamp && $fLamp->isValid()) {
                    $namaAsli = $fLamp->getClientOriginalName();
                    $ext = strtolower($fLamp->getClientOriginalExtension()) ?: 'pdf';
                    $path = $fLamp->storeAs('surat-masuk-lampiran', \Illuminate\Support\Str::uuid() . '.' . $ext, 'public');
                    $suratMasuk->lampiranBerkas()->create([
                        'nama_berkas' => $namaAsli,
                        'path_berkas' => $path,
                        'mime_type' => $fLamp->getClientMimeType() ?: $fLamp->getMimeType(),
                        'ukuran_byte' => $fLamp->getSize() ?: 0,
                    ]);
                }
            }
        }

        if ($request->input('aksi_simpan') === 'terbitkan_word') {
            return redirect()->route('admin.surat-masuk.index')
                ->with('success', "Dokumen surat masuk (#{$noAgenda} • Kode {$kodeVerifikasi}) berhasil disimpan.");
        }

        return redirect()->route('admin.surat-masuk.show', $suratMasuk)
            ->with('success', "Surat masuk berhasil dicatat (#{$noAgenda}) dengan Kode Verifikasi {$kodeVerifikasi}.");
    }

    /**
     * Tampilkan detail surat masuk dan riwayat disposisi.
     */
    public function show(SuratMasuk $suratMasuk): View
    {
        if (empty($suratMasuk->kode_verifikasi)) {
            $suratMasuk->kode_verifikasi = SuratMasuk::generateUniqueKodeVerifikasi();
            $suratMasuk->saveQuietly();
        }

        $suratMasuk->loadMissing(['kategori', 'user', 'lampiranBerkas']);

        $qrCodeDataUri = null;
        $verifikasiUrl = url('/verifikasi/' . $suratMasuk->kode_verifikasi);
        $tmpQr = storage_path('app/temp/qr-sm-' . $suratMasuk->id . '-' . \Illuminate\Support\Str::random(6) . '.png');
        @mkdir(dirname($tmpQr), 0775, true);
        if ($this->docxParserService->generateQrPngFile($verifikasiUrl, $tmpQr) && is_file($tmpQr)) {
            $qrCodeDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($tmpQr));
            @unlink($tmpQr);
        }

        return view('surat-masuk.show', compact('suratMasuk', 'qrCodeDataUri'));
    }

    /**
     * Form ubah data surat masuk.
     */
    public function edit(SuratMasuk $suratMasuk): View
    {
        $kategoriList = KategoriSurat::orderBy('nama')->get();

        return view('surat-masuk.edit', compact('suratMasuk', 'kategoriList'));
    }

    /**
     * Perbarui data surat masuk.
     */
    public function update(SuratMasukRequest $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $validated = $request->validated();

        $validated['tempat_surat'] = !empty($validated['tempat_surat']) ? trim($validated['tempat_surat']) : ($suratMasuk->tempat_surat ?: 'Putak');
        $validated['lampiran_teks'] = !empty($validated['lampiran_teks']) ? trim($validated['lampiran_teks']) : ($suratMasuk->lampiran_teks ?: '-');

        if (empty($suratMasuk->kode_verifikasi)) {
            $validated['kode_verifikasi'] = SuratMasuk::generateUniqueKodeVerifikasi();
        }
        $kodeVerif = $validated['kode_verifikasi'] ?? $suratMasuk->kode_verifikasi;

        if ($request->hasFile('file_surat_asli')) {
            if ($suratMasuk->file_surat_asli && Storage::disk('public')->exists($suratMasuk->file_surat_asli)) {
                Storage::disk('public')->delete($suratMasuk->file_surat_asli);
            }
            $uploadedMain = $request->file('file_surat_asli');
            $ext = strtolower($uploadedMain->getClientOriginalExtension()) ?: 'docx';
            $fileSuratAsliPath = $uploadedMain->storeAs('surat-masuk', \Illuminate\Support\Str::uuid() . '.' . $ext, 'public');
            $validated['file_surat_asli'] = $fileSuratAsliPath;

            $absPath = storage_path('app/public/' . $fileSuratAsliPath);
            $renderedPng = $this->docxParserService->renderWordToOriginalPng($absPath);
            $validated['file'] = $renderedPng ?: $fileSuratAsliPath;
            $validated['file_final'] = $this->docxParserService->stampUploadedDocumentFooter(
                $fileSuratAsliPath,
                $kodeVerif,
                'surat-masuk-final'
            );
        } elseif ($request->hasFile('file')) {
            if ($suratMasuk->file && Storage::disk('public')->exists($suratMasuk->file)) {
                Storage::disk('public')->delete($suratMasuk->file);
            }
            $fFile = $request->file('file');
            $extFile = strtolower($fFile->getClientOriginalExtension()) ?: 'pdf';
            $path = $fFile->storeAs('surat-masuk', \Illuminate\Support\Str::uuid() . '.' . $extFile, 'public');
            $validated['file'] = $path;
            $validated['file_surat_asli'] = $path;
            $validated['file_final'] = $this->docxParserService->stampUploadedDocumentFooter(
                $path,
                $kodeVerif,
                'surat-masuk-final'
            );
        }

        if ($request->hasFile('file_lampiran')) {
            if ($suratMasuk->file_lampiran && Storage::disk('public')->exists($suratMasuk->file_lampiran)) {
                Storage::disk('public')->delete($suratMasuk->file_lampiran);
            }
            $fLampiran = $request->file('file_lampiran');
            $extLampiran = strtolower($fLampiran->getClientOriginalExtension()) ?: 'pdf';
            $validated['file_lampiran'] = $fLampiran->storeAs('surat-masuk-lampiran', \Illuminate\Support\Str::uuid() . '.' . $extLampiran, 'public');
        }

        if ($request->hasFile('lampiran_berkas')) {
            foreach ($request->file('lampiran_berkas') as $fLamp) {
                if ($fLamp && $fLamp->isValid()) {
                    $namaAsli = $fLamp->getClientOriginalName();
                    $ext = strtolower($fLamp->getClientOriginalExtension()) ?: 'pdf';
                    $path = $fLamp->storeAs('surat-masuk-lampiran', \Illuminate\Support\Str::uuid() . '.' . $ext, 'public');
                    $suratMasuk->lampiranBerkas()->create([
                        'nama_berkas' => $namaAsli,
                        'path_berkas' => $path,
                        'mime_type' => $fLamp->getClientMimeType() ?: $fLamp->getMimeType(),
                        'ukuran_byte' => $fLamp->getSize() ?: 0,
                    ]);
                }
            }
        }

        $suratMasuk->update($validated);

        return redirect()->route('admin.surat-masuk.show', $suratMasuk)
            ->with('success', 'Data surat masuk berhasil diperbarui.');
    }

    /**
     * Perbarui disposisi surat masuk.
     */
    public function updateDisposisi(Request $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $validated = $request->validate([
            'disposisi' => ['nullable', 'string'],
            'status_disposisi' => ['required', 'in:baru,diproses,selesai'],
        ], [
            'status_disposisi.required' => 'Status disposisi wajib ditentukan.',
            'status_disposisi.in' => 'Status disposisi tidak valid.',
        ]);

        $suratMasuk->update($validated);

        return redirect()->route('admin.surat-masuk.show', $suratMasuk)
            ->with('success', 'Disposisi surat berhasil diperbarui.');
    }

    /**
     * Hapus data surat masuk (Hard Delete / Permanen).
     */
    public function destroy(Request $request, SuratMasuk $suratMasuk)
    {
        $perihal = $suratMasuk->perihal;

        foreach ($suratMasuk->lampiranBerkas as $lampiran) {
            $lampiran->hapusBerkasFisik();
            $lampiran->delete();
        }

        foreach ([$suratMasuk->file, $suratMasuk->file_surat_asli, $suratMasuk->file_lampiran, $suratMasuk->file_final] as $filePath) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
        }

        $suratMasuk->forceDelete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Surat masuk ({$perihal}) berhasil dihapus permanen.",
            ]);
        }

        return redirect()->route('admin.surat-masuk.index')
            ->with('success', 'Surat masuk berhasil dihapus.');
    }
}
