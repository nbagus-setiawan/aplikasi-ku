<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SuratKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hasUploadedFile = $this->hasFile('file_surat_asli') || $this->hasFile('file');

        return [
            'file_surat_asli' => ['nullable'],
            'file_surat_asli.*' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'no_surat_manual' => ['nullable', 'string', 'max:150'],
            'tgl_surat' => [$hasUploadedFile ? 'nullable' : 'required', 'date'],
            'tempat_surat' => ['nullable', 'string', 'max:100'],
            'tujuan' => [$hasUploadedFile ? 'nullable' : 'required', 'string', 'max:255'],
            'perihal' => [$hasUploadedFile ? 'nullable' : 'required', 'string', 'max:255'],
            'ada_lampiran' => ['nullable', 'boolean'],
            'lampiran_teks' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'exists:kategori_surats,id'],
            'jenis_surat' => ['nullable', 'string', 'max:255'],
            'kode_jenis_surat' => ['nullable', 'string', 'max:50'],
            'ukuran_kertas' => ['nullable', 'in:a4,f4'],
            'margin' => ['nullable', 'string', 'max:50'],
            'isi' => ['nullable', 'string'],
            'nama_penandatangan' => ['nullable', 'string', 'max:255'],
            'jabatan_penandatangan' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'file_lampiran' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'lampiran_berkas' => ['nullable', 'array'],
            'lampiran_berkas.*' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'status' => ['nullable', 'in:draft,final,terkirim'],
            'aksi_simpan' => ['nullable', 'in:draft,cetak,siap_kirim,terbitkan_word'],
            'kode_verifikasi' => [
                'nullable',
                'string',
                'max:8',
                'regex:/^[A-Za-z0-9]+$/',
                'unique:surat_keluars,kode_verifikasi,' . ($this->route('surat_keluar')?->id ?? $this->route('suratKeluar')?->id ?? ''),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $rawLampiran = strtolower(trim((string) $this->input('lampiran_teks', '')));
            $lampiranDiaktifkan = $this->boolean('ada_lampiran')
                || ($rawLampiran !== '' && ! in_array($rawLampiran, ['-', '0', 'nihil', 'tidak ada', 'tanpa lampiran'], true));

            if (! $lampiranDiaktifkan) {
                return;
            }

            $uploadedNow = $this->hasFile('file_lampiran')
                || $this->hasFile('lampiran_berkas')
                || (is_array($this->file('file_surat_asli')) && count($this->file('file_surat_asli')) > 1);

            $existing = $this->route('suratKeluar') ?? $this->route('surat_keluar');
            $alreadyHasAttachment = $existing && $existing->lampiranBerkas()->exists();

            if (! $uploadedNow && ! $alreadyHasAttachment) {
                $v->errors()->add('lampiran_berkas', 'Lampiran diaktifkan: wajib mengunggah minimal 1 berkas lampiran.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'tgl_surat.required' => 'Tanggal surat wajib diisi.',
            'tgl_surat.date' => 'Format tanggal surat tidak valid.',
            'tujuan.required' => 'Tujuan surat wajib diisi.',
            'perihal.required' => 'Perihal surat wajib diisi.',
            'kategori_id.exists' => 'Jenis surat yang dipilih tidak terdaftar.',
            'file.file' => 'Berkas harus berupa dokumen atau gambar yang sah.',
            'file.extensions' => 'Berkas surat harus berformat PDF, JPG, PNG, atau Word (DOC/DOCX).',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
            'status.in' => 'Status surat tidak valid.',
            'kode_verifikasi.max' => 'Kode verifikasi maksimal 8 karakter.',
            'kode_verifikasi.regex' => 'Kode verifikasi hanya boleh berisi huruf dan angka.',
            'kode_verifikasi.unique' => 'Kode verifikasi sudah digunakan untuk surat lain.',
        ];
    }
}
