<?php

namespace App\Http\Requests;

use App\Models\PsbPendaftaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PsbPendaftaranPublicRequest extends FormRequest
{
    /**
     * Tentukan apakah pengunjung publik berhak mengirimkan formulir PSB.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan masukan sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('nik')) {
            $this->merge([
                'nik' => trim((string) $this->input('nik')),
            ]);
        }

        if ($this->has('no_hp_ortu')) {
            $this->merge([
                'no_hp_ortu' => trim((string) $this->input('no_hp_ortu')),
            ]);
        }
    }

    /**
     * Aturan validasi pendaftaran PSB Online (Step 1, Step 2, dan Step 3).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Bila field honeypot terisi bot, biarkan controller menolak secara halus.
        if (filled($this->input('website'))) {
            return [
                'website' => ['nullable', 'string'],
            ];
        }

        return [
            // Step 1: Data Calon Santri
            'jenjang' => ['required', 'string', Rule::in(PsbPendaftaran::JENJANG_OPTIONS)],
            'jenis_kelamin' => ['required', 'string', Rule::in(PsbPendaftaran::JENIS_KELAMIN_OPTIONS)],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'regex:/^\d{16}$/'],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:1000'],

            // Step 2: Data Orang Tua / Wali
            'nama_ayah' => ['required', 'string', 'max:255'],
            'nama_ibu' => ['required', 'string', 'max:255'],
            'pekerjaan_ayah' => ['required', 'string', 'max:150'],
            'pekerjaan_ibu' => ['required', 'string', 'max:150'],
            'no_hp_ortu' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'alamat_orang_tua' => ['required', 'string', 'max:1000'],

            // Step 3: Unggah Berkas Persyaratan
            'file_nik_kk' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'file_akta_kelahiran' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'file_identitas_ortu' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * Pesan galat validasi 100% berbahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
            'jenjang.in' => 'Pilihan jenjang pendidikan tidak valid.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Pilihan jenis kelamin harus Laki-laki atau Perempuan.',
            'nama_lengkap.required' => 'Nama lengkap calon santri wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap calon santri maksimal 255 karakter.',
            'nik.required' => 'NIK calon santri wajib diisi.',
            'nik.regex' => 'NIK calon santri harus terdiri dari tepat 16 digit angka.',
            'tempat_lahir.required' => 'Tempat lahir calon santri wajib diisi.',
            'tempat_lahir.max' => 'Tempat lahir maksimal 100 karakter.',
            'tanggal_lahir.required' => 'Tanggal lahir calon santri wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'alamat.required' => 'Alamat lengkap calon santri wajib diisi.',
            'alamat.max' => 'Alamat lengkap calon santri maksimal 1000 karakter.',

            'nama_ayah.required' => 'Nama lengkap ayah wajib diisi.',
            'nama_ayah.max' => 'Nama lengkap ayah maksimal 255 karakter.',
            'nama_ibu.required' => 'Nama lengkap ibu wajib diisi.',
            'nama_ibu.max' => 'Nama lengkap ibu maksimal 255 karakter.',
            'pekerjaan_ayah.required' => 'Pekerjaan ayah wajib diisi.',
            'pekerjaan_ayah.max' => 'Pekerjaan ayah maksimal 150 karakter.',
            'pekerjaan_ibu.required' => 'Pekerjaan ibu wajib diisi.',
            'pekerjaan_ibu.max' => 'Pekerjaan ibu maksimal 150 karakter.',
            'no_hp_ortu.required' => 'Nomor HP/WhatsApp orang tua wajib diisi.',
            'no_hp_ortu.regex' => 'Nomor HP orang tua harus berisi 8 hingga 20 karakter angka, +, -, atau spasi.',
            'alamat_orang_tua.required' => 'Alamat lengkap orang tua wajib diisi.',
            'alamat_orang_tua.max' => 'Alamat lengkap orang tua maksimal 1000 karakter.',

            'file_nik_kk.required' => 'Berkas Kartu Keluarga (KK) wajib diunggah.',
            'file_nik_kk.file' => 'Berkas Kartu Keluarga (KK) tidak valid.',
            'file_nik_kk.mimes' => 'Berkas Kartu Keluarga (KK) harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'file_nik_kk.max' => 'Ukuran berkas Kartu Keluarga (KK) maksimal 5 MB.',
            'file_nik_kk.uploaded' => 'Berkas Kartu Keluarga (KK) gagal diunggah. Pastikan ukurannya tidak melebihi batas server.',

            'file_akta_kelahiran.required' => 'Berkas Akta Kelahiran wajib diunggah.',
            'file_akta_kelahiran.file' => 'Berkas Akta Kelahiran tidak valid.',
            'file_akta_kelahiran.mimes' => 'Berkas Akta Kelahiran harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'file_akta_kelahiran.max' => 'Ukuran berkas Akta Kelahiran maksimal 5 MB.',
            'file_akta_kelahiran.uploaded' => 'Berkas Akta Kelahiran gagal diunggah. Pastikan ukurannya tidak melebihi batas server.',

            'file_identitas_ortu.required' => 'Berkas Identitas Orang Tua (KTP) wajib diunggah.',
            'file_identitas_ortu.file' => 'Berkas Identitas Orang Tua (KTP) tidak valid.',
            'file_identitas_ortu.mimes' => 'Berkas Identitas Orang Tua (KTP) harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'file_identitas_ortu.max' => 'Ukuran berkas Identitas Orang Tua (KTP) maksimal 5 MB.',
            'file_identitas_ortu.uploaded' => 'Berkas Identitas Orang Tua (KTP) gagal diunggah. Pastikan ukurannya tidak melebihi batas server.',
        ];
    }
}
