<?php

namespace App\Http\Controllers;

use App\Http\Requests\PsbPendaftaranPublicRequest;
use App\Models\Pengaturan;
use App\Models\PsbPendaftaran;
use App\Models\PsbPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PsbPublikController extends Controller
{
    /**
     * Tampilkan halaman publik PSB Online (formulir pendaftaran & cek status).
     */
    public function index(): Response
    {
        $pengaturans = Pengaturan::getAllKeyValues();
        $periodeAktif = PsbPeriode::aktifBerjalan()->latest('id')->first();
        $sedangBuka = $periodeAktif ? $periodeAktif->isSedangBuka() : false;
        $jenjangOptions = PsbPendaftaran::JENJANG_OPTIONS;
        $jenisKelaminOptions = PsbPendaftaran::JENIS_KELAMIN_OPTIONS;

        $cekStatusResult = session('cek_status_result');
        $cekStatusError = session('cek_status_error');

        return response()
            ->view('psb.publik', compact(
                'pengaturans',
                'periodeAktif',
                'sedangBuka',
                'jenjangOptions',
                'jenisKelaminOptions',
                'cekStatusResult',
                'cekStatusError'
            ))
            ->withHeaders([
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
    }

    /**
     * Simpan pendaftaran calon santri baru dari formulir publik.
     */
    public function store(PsbPendaftaranPublicRequest $request): RedirectResponse
    {
        // Tolak spam secara halus bila field honeypot terisi
        if (filled($request->input('website'))) {
            return redirect()
                ->route('publik.psb')
                ->with('psb_sukses', [
                    'kode_pendaftaran' => '-',
                    'nama_lengkap' => 'Pendaftar',
                    'jenjang' => '-',
                    'periode' => '-',
                    'waktu' => now()->format('d-m-Y H:i'),
                ]);
        }

        $validated = $request->validated();
        $fileLabels = [
            'file_nik_kk' => 'Berkas Kartu Keluarga (KK)',
            'file_akta_kelahiran' => 'Berkas Akta Kelahiran',
            'file_identitas_ortu' => 'Berkas Identitas Orang Tua (KTP)',
        ];

        $validatedFiles = [];
        foreach ($fileLabels as $field => $label) {
            $file = $request->file($field);
            $validatedFiles[$field] = [
                'file' => $file,
                'ext' => $this->validasiBerkasUnggahan($file, $field, $label),
            ];
        }

        $savedPaths = [];

        try {
            $pendaftaran = DB::transaction(function () use ($request, $validated, $validatedFiles, &$savedPaths) {
                $today = now()->toDateString();

                $periode = PsbPeriode::where('is_aktif', true)
                    ->whereDate('tanggal_buka', '<=', $today)
                    ->whereDate('tanggal_tutup', '>=', $today)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $periode) {
                    throw ValidationException::withMessages([
                        'periode' => 'Pendaftaran santri baru saat ini sedang ditutup atau belum dibuka.',
                    ]);
                }

                if ($periode->kuota !== null) {
                    $terpakai = PsbPendaftaran::where('psb_periode_id', $periode->id)
                        ->whereIn('status', [
                            PsbPendaftaran::STATUS_MENUNGGU,
                            PsbPendaftaran::STATUS_DITERIMA,
                        ])
                        ->lockForUpdate()
                        ->count();

                    if ($terpakai >= $periode->kuota) {
                        throw ValidationException::withMessages([
                            'periode' => 'Kuota pendaftaran pada periode aktif sudah penuh.',
                        ]);
                    }
                }

                $sudahTerdaftar = PsbPendaftaran::where('psb_periode_id', $periode->id)
                    ->where('nik', $validated['nik'])
                    ->whereIn('status', [
                        PsbPendaftaran::STATUS_MENUNGGU,
                        PsbPendaftaran::STATUS_DITERIMA,
                    ])
                    ->exists();

                if ($sudahTerdaftar) {
                    throw ValidationException::withMessages([
                        'nik' => 'NIK ini sudah terdaftar pada periode aktif.',
                    ]);
                }

                $kodePendaftaran = $this->generateKodePendaftaranAman();

                // Simpan 3 dokumen persyaratan ke disk private ('local')
                $filePaths = [];
                foreach ($validatedFiles as $field => $item) {
                    $filename = Str::uuid() . '.' . $item['ext'];
                    $path = $item['file']->storeAs("psb/{$kodePendaftaran}", $filename, 'local');
                    $savedPaths[] = $path;
                    $filePaths[$field] = $path;
                }

                $record = new PsbPendaftaran([
                    'jenjang' => $validated['jenjang'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'nama_lengkap' => mb_strtoupper(trim($validated['nama_lengkap']), 'UTF-8'),
                    'nik' => trim($validated['nik']),
                    'tempat_lahir' => mb_convert_case(trim($validated['tempat_lahir']), MB_CASE_TITLE, 'UTF-8'),
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'alamat' => mb_convert_case(trim($validated['alamat']), MB_CASE_TITLE, 'UTF-8'),
                    'nama_ayah' => mb_strtoupper(trim($validated['nama_ayah']), 'UTF-8'),
                    'nama_ibu' => mb_strtoupper(trim($validated['nama_ibu']), 'UTF-8'),
                    'pekerjaan_ayah' => mb_convert_case(trim($validated['pekerjaan_ayah']), MB_CASE_TITLE, 'UTF-8'),
                    'pekerjaan_ibu' => mb_convert_case(trim($validated['pekerjaan_ibu']), MB_CASE_TITLE, 'UTF-8'),
                    'no_hp_ortu' => trim($validated['no_hp_ortu']),
                    'alamat_orang_tua' => mb_convert_case(trim($validated['alamat_orang_tua']), MB_CASE_TITLE, 'UTF-8'),
                    'file_nik_kk' => $filePaths['file_nik_kk'],
                    'file_akta_kelahiran' => $filePaths['file_akta_kelahiran'],
                    'file_identitas_ortu' => $filePaths['file_identitas_ortu'],
                ]);

                $record->psb_periode_id = $periode->id;
                $record->kode_pendaftaran = $kodePendaftaran;
                $record->status = PsbPendaftaran::STATUS_MENUNGGU;
                $record->ip_address = $request->ip();
                $record->save();

                $record->setRelation('periode', $periode);

                return $record;
            });
        } catch (\Throwable $e) {
            foreach ($savedPaths as $path) {
                if (Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->delete($path);
                }
            }

            throw $e;
        }

        Cache::forget('sidebar_badges_counts');

        return redirect()
            ->route('publik.psb')
            ->with('psb_sukses', [
                'kode_pendaftaran' => $pendaftaran->kode_pendaftaran,
                'nama_lengkap' => $pendaftaran->nama_lengkap,
                'jenjang' => $pendaftaran->jenjang,
                'periode' => $pendaftaran->periode?->nama_periode ?? '-',
                'waktu' => now()->format('d-m-Y H:i'),
            ]);
    }

    /**
     * Cek status verifikasi pendaftaran menggunakan kode pendaftaran dan NIK.
     */
    public function cekStatus(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'kode_pendaftaran' => ['required', 'string', 'max:30'],
            'nik' => ['required', 'string', 'regex:/^\d{16}$/'],
        ], [
            'kode_pendaftaran.required' => 'Kode pendaftaran wajib diisi.',
            'kode_pendaftaran.max' => 'Kode pendaftaran maksimal 30 karakter.',
            'nik.required' => 'NIK calon santri wajib diisi.',
            'nik.regex' => 'NIK calon santri harus terdiri dari tepat 16 digit angka.',
        ]);

        if ($validator->fails()) {
            return redirect(route('publik.psb') . '#cek-status')
                ->withErrors($validator)
                ->withInput($request->only('kode_pendaftaran', 'nik'));
        }

        $validated = $validator->validated();

        $result = $this->cariStatusPendaftar(
            $validated['kode_pendaftaran'],
            $validated['nik']
        );

        if (! $result) {
            return redirect(route('publik.psb') . '#cek-status')
                ->withInput($request->only('kode_pendaftaran', 'nik'))
                ->with('cek_status_error', 'Data pendaftaran dengan kombinasi kode pendaftaran dan NIK tersebut tidak ditemukan.');
        }

        return redirect(route('publik.psb') . '#cek-status')
            ->withInput($request->only('kode_pendaftaran', 'nik'))
            ->with('cek_status_result', $result);
    }

    /**
     * Validasi ekstensi aman dan magic bytes/struktur berkas gambar maupun PDF.
     */
    protected function validasiBerkasUnggahan(?UploadedFile $file, string $field, string $label): string
    {
        if (! $file) {
            throw ValidationException::withMessages([
                $field => "{$label} wajib diunggah.",
            ]);
        }

        $ext = strtolower($file->extension() ?: 'bin');
        $realPath = $file->getRealPath();

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $info = $realPath !== false ? @getimagesize($realPath) : false;
            if (
                $info === false
                || ! isset($info[2])
                || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            ) {
                throw ValidationException::withMessages([
                    $field => "{$label} bukan berkas gambar yang valid.",
                ]);
            }

            return $ext;
        }

        if ($ext === 'pdf') {
            $content = $realPath !== false ? @file_get_contents($realPath) : false;
            if (
                $content === false
                || (! str_starts_with($content, '%PDF-1.') && ! str_starts_with($content, '%PDF-2.'))
            ) {
                throw ValidationException::withMessages([
                    $field => "{$label} bukan berkas PDF yang valid.",
                ]);
            }

            $tail = strlen($content) > 4096 ? substr($content, -4096) : $content;
            if (! str_contains($tail, '%%EOF')) {
                throw ValidationException::withMessages([
                    $field => "{$label} merupakan berkas PDF yang rusak atau tidak lengkap.",
                ]);
            }

            if (preg_match('/(^|[\s\/])\/(JavaScript|JS|Launch)\b/i', $content) === 1) {
                throw ValidationException::withMessages([
                    $field => "{$label} mengandung konten PDF yang tidak diizinkan.",
                ]);
            }

            return $ext;
        }

        throw ValidationException::withMessages([
            $field => "{$label} harus berformat JPG, JPEG, PNG, WEBP, atau PDF yang valid.",
        ]);
    }

    /**
     * Hasilkan kode pendaftaran berformat PSB-{TAHUN}-{0001} dengan penguncian transaksi.
     */
    protected function generateKodePendaftaranAman(): string
    {
        $tahun = now()->format('Y');
        $prefix = "PSB-{$tahun}-";

        $lastKode = PsbPendaftaran::withTrashed()
            ->where('kode_pendaftaran', 'like', $prefix . '%')
            ->orderByRaw('LENGTH(kode_pendaftaran) DESC, kode_pendaftaran DESC')
            ->lockForUpdate()
            ->value('kode_pendaftaran');

        $nextNumber = 1;
        if ($lastKode && preg_match('/^PSB-\d{4}-(\d+)$/', $lastKode, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Cari ringkasan status pendaftar tanpa mengekspos dokumen maupun data detail orang tua.
     */
    protected function cariStatusPendaftar(string $kode, string $nik): ?array
    {
        $kodeNormalized = mb_strtoupper(trim($kode), 'UTF-8');
        $nikNormalized = trim($nik);

        $pendaftar = PsbPendaftaran::with('periode')
            ->whereRaw('UPPER(kode_pendaftaran) = ?', [$kodeNormalized])
            ->where('nik', $nikNormalized)
            ->first();

        if (! $pendaftar) {
            return null;
        }

        return [
            'kode_pendaftaran' => $pendaftar->kode_pendaftaran,
            'nama_lengkap' => $pendaftar->nama_lengkap,
            'jenjang' => $pendaftar->jenjang,
            'periode' => $pendaftar->periode?->nama_periode ?? '-',
            'status' => $pendaftar->status,
            'status_label' => $pendaftar->statusLabel(),
            'status_badge_class' => $pendaftar->statusBadgeClass(),
            'catatan_verifikasi' => $pendaftar->catatan_verifikasi,
            'diverifikasi_at' => $pendaftar->diverifikasi_at?->format('d-m-Y H:i'),
            'tanggal_daftar' => $pendaftar->created_at?->format('d-m-Y H:i'),
        ];
    }
}
