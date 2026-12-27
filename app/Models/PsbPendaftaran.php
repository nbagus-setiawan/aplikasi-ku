<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PsbPendaftaran extends Model
{
    use SoftDeletes;

    protected $table = 'psb_pendaftarans';

    public const JENJANG_OPTIONS = [
        'MI',
        'MTs',
        'MA',
        'MONDOK SAJA',
        'UNIVERSITAS NURUL HUDA',
    ];

    public const JENIS_KELAMIN_OPTIONS = [
        'Laki-laki',
        'Perempuan',
    ];

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DITERIMA = 'diterima';
    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'jenjang',
        'jenis_kelamin',
        'nama_lengkap',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'nama_ayah',
        'nama_ibu',
        'pekerjaan_ayah',
        'pekerjaan_ibu',
        'no_hp_ortu',
        'alamat_orang_tua',
        'file_nik_kk',
        'file_akta_kelahiran',
        'file_identitas_ortu',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'diverifikasi_at' => 'datetime',
    ];

    /**
     * Periode pendaftaran PSB terkait.
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PsbPeriode::class, 'psb_periode_id');
    }

    /**
     * Admin/sekretaris yang melakukan verifikasi.
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Format tanggal lahir dalam bentuk d-m-Y.
     */
    public function getTanggalLahirFormattedAttribute(): string
    {
        return $this->tanggal_lahir ? $this->tanggal_lahir->format('d-m-Y') : '-';
    }

    /**
     * Label status pendaftaran berbahasa Indonesia.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu Verifikasi',
            self::STATUS_DITERIMA => 'Diterima',
            self::STATUS_DITOLAK => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Kelas CSS Tailwind untuk badge status pendaftaran.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'bg-amber-100 text-amber-800 border-amber-200',
            self::STATUS_DITERIMA => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::STATUS_DITOLAK => 'bg-red-100 text-red-800 border-red-200',
            default => 'bg-gray-100 text-gray-800 border-gray-200',
        };
    }
}
