<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PsbPeriodeRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna berhak membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdminSuper());
    }

    /**
     * Normalisasi nilai boolean sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_aktif' => $this->boolean('is_aktif'),
        ]);
    }

    /**
     * Aturan validasi periode PSB.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_periode' => ['required', 'string', 'max:150'],
            'tanggal_buka' => ['required', 'date'],
            'tanggal_tutup' => ['required', 'date', 'after_or_equal:tanggal_buka'],
            'kuota' => ['nullable', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'is_aktif' => ['boolean'],
        ];
    }

    /**
     * Pesan galat validasi dalam bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'nama_periode.required' => 'Nama periode PSB wajib diisi.',
            'nama_periode.string' => 'Nama periode PSB harus berupa teks yang valid.',
            'nama_periode.max' => 'Nama periode PSB maksimal 150 karakter.',
            'tanggal_buka.required' => 'Tanggal buka pendaftaran wajib diisi.',
            'tanggal_buka.date' => 'Format tanggal buka pendaftaran tidak valid.',
            'tanggal_tutup.required' => 'Tanggal tutup pendaftaran wajib diisi.',
            'tanggal_tutup.date' => 'Format tanggal tutup pendaftaran tidak valid.',
            'tanggal_tutup.after_or_equal' => 'Tanggal tutup tidak boleh lebih awal dari tanggal buka.',
            'kuota.integer' => 'Kuota pendaftar harus berupa angka bulat.',
            'kuota.min' => 'Kuota pendaftar minimal 1 orang.',
            'keterangan.string' => 'Keterangan periode harus berupa teks yang valid.',
            'keterangan.max' => 'Keterangan periode maksimal 2000 karakter.',
            'is_aktif.boolean' => 'Status aktif periode tidak valid.',
        ];
    }
}
