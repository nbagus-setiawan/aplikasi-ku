<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SuratMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hasUploadedFile = $this->hasFile('file_surat_asli') || $this->hasFile('file');

        return [
            'no_surat' => [$hasUploadedFile ? 'nullable' : 'required', 'string', 'max:255'],
            'tgl_surat' => [$hasUploadedFile ? 'nullable' : 'required', 'date'],
            'tgl_diterima' => [$hasUploadedFile ? 'nullable' : 'required', 'date'],
            'tempat_surat' => ['nullable', 'string', 'max:100'],
            'pengirim' => [$hasUploadedFile ? 'nullable' : 'required', 'string', 'max:255'],
            'perihal' => [$hasUploadedFile ? 'nullable' : 'required', 'string', 'max:255'],
            'ada_lampiran' => ['nullable', 'boolean'],
            'lampiran_teks' => ['nullable', 'string', 'max:100'],
            'kategori_id' => ['nullable', 'exists:kategori_surats,id'],
            'jenis_surat' => ['nullable', 'string', 'max:255'],
            'file_surat_asli' => ['nullable'],
            'file_surat_asli.*' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'file' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'file_lampiran' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'lampiran_berkas' => ['nullable', 'array'],
            'lampiran_berkas.*' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'],
            'disposisi' => ['nullable', 'string'],
            'status_disposisi' => [$hasUploadedFile ? 'nullable' : 'required', 'in:baru,diproses,selesai'],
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

            $existing = $this->route('suratMasuk') ?? $this->route('surat_masuk');
            $alreadyHasAttachment = $existing && (
                ! empty($existing->file_lampiran)
                || $existing->lampiranBerkas()->exists()
            );

            if (! $uploadedNow && ! $alreadyHasAttachment) {
                $v->errors()->add('lampiran_berkas', 'Lampiran diaktifkan: wajib mengunggah minimal 1 berkas lampiran.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'no_surat.required' => 'Nomor surat wajib diisi.',
            'tgl_surat.required' => 'Tanggal surat wajib diisi.',
            'tgl_surat.date' => 'Format tanggal surat tidak valid.',
            'tgl_diterima.required' => 'Tanggal diterima wajib diisi.',
            'tgl_diterima.date' => 'Format tanggal diterima tidak valid.',
            'pengirim.required' => 'Nama atau lembaga pengirim wajib diisi.',
            'perihal.required' => 'Perihal surat wajib diisi.',
            'kategori_id.exists' => 'Kategori surat yang dipilih tidak valid.',
            'file_surat_asli.extensions' => 'File surat harus berformat Word (.docx/.doc), PDF, atau Gambar (JPG/PNG).',
            'file.extensions' => 'Berkas surat harus berformat PDF, JPG, PNG, atau Word (DOC/DOCX).',
            'file_lampiran.extensions' => 'Berkas lampiran harus berformat PDF, JPG, PNG, atau Word (DOC/DOCX).',
            'status_disposisi.required' => 'Status disposisi wajib ditentukan.',
            'status_disposisi.in' => 'Status disposisi harus salah satu dari: Baru, Diproses, atau Selesai.',
        ];
    }
}
