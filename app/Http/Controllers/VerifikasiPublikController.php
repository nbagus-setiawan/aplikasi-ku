<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratUks;
use App\Services\TandaTanganService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiPublikController extends Controller
{
    public function __construct(
        protected TandaTanganService $tandaTanganService
    ) {}

    /**
     * Tampilkan formulir pencarian verifikasi atau hasil verifikasi surat (hanya rincian sah, tanpa unduh dokumen).
     */
    public function index(Request $request): View
    {
        $kode = trim((string) $request->input('kode', ''));

        return $this->renderResult($kode, true);
    }

    /**
     * Tampilkan hasil verifikasi keabsahan surat berdasarkan kode verifikasi QR langsung (tanpa unduh dokumen).
     */
    public function show(string $kode): View
    {
        return $this->renderResult(trim($kode), false);
    }

    private function renderResult(string $kode, bool $isSearch): View
    {
        $surat = null;
        $suratMasuk = null;
        $suratUks = null;
        $qrCodeDataUri = null;

        if ($kode !== '') {
            $upperKode = strtoupper($kode);

            $surat = SuratKeluar::with(['kategori'])
                ->where('kode_verifikasi', $upperKode)
                ->orWhere('no_surat', $kode)
                ->first();

            if ($surat) {
                $qrCodeDataUri = $this->tandaTanganService->generateQrCode(url('/verifikasi/' . $surat->kode_verifikasi));
            } else {
                $suratMasuk = SuratMasuk::with(['kategori'])
                    ->where('kode_verifikasi', $upperKode)
                    ->orWhere('no_agenda', $kode)
                    ->first();

                if ($suratMasuk && $suratMasuk->kode_verifikasi) {
                    $qrCodeDataUri = $this->tandaTanganService->generateQrCode(url('/verifikasi/' . $suratMasuk->kode_verifikasi));
                } else {
                    $suratUks = SuratUks::where('kode_verifikasi', $upperKode)
                        ->orWhere('nomor_surat', $kode)
                        ->first();
                }
            }
        }

        $pengaturan = Pengaturan::pluck('value', 'key')->toArray();

        return view('public.verifikasi', [
            'surat' => $surat,
            'suratMasuk' => $suratMasuk,
            'suratUks' => $suratUks,
            'kode' => $kode,
            'qrCodeDataUri' => $qrCodeDataUri,
            'isSearch' => $isSearch,
            'pengaturan' => $pengaturan,
        ]);
    }
}
