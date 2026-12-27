<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PsbPeriode extends Model
{
    protected $table = 'psb_periodes';

    protected $fillable = [
        'nama_periode',
        'tanggal_buka',
        'tanggal_tutup',
        'kuota',
        'keterangan',
        'is_aktif',
        'user_id',
    ];

    protected $casts = [
        'tanggal_buka' => 'date',
        'tanggal_tutup' => 'date',
        'kuota' => 'integer',
        'is_aktif' => 'boolean',
    ];

    /**
     * Daftar pendaftar pada periode PSB ini.
     */
    public function pendaftarans(): HasMany
    {
        return $this->hasMany(PsbPendaftaran::class, 'psb_periode_id');
    }

    /**
     * Pengguna admin yang membuat periode ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope periode aktif yang rentang tanggalnya mencakup hari ini.
     */
    public function scopeAktifBerjalan(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query->where('is_aktif', true)
            ->whereDate('tanggal_buka', '<=', $today)
            ->whereDate('tanggal_tutup', '>=', $today);
    }

    /**
     * Hitung jumlah pendaftar yang menempati kuota (menunggu & diterima).
     */
    public function kuotaTerpakai(): int
    {
        return $this->pendaftarans()
            ->whereIn('status', [
                PsbPendaftaran::STATUS_MENUNGGU,
                PsbPendaftaran::STATUS_DITERIMA,
            ])
            ->count();
    }

    /**
     * Hitung sisa kuota apabila kuota dibatasi.
     */
    public function sisaKuota(): ?int
    {
        if ($this->kuota === null) {
            return null;
        }

        return max(0, $this->kuota - $this->kuotaTerpakai());
    }

    /**
     * Periksa apakah periode aktif, dalam rentang tanggal buka-tutup, dan kuota belum penuh.
     */
    public function isSedangBuka(): bool
    {
        if (! $this->is_aktif || ! $this->tanggal_buka || ! $this->tanggal_tutup) {
            return false;
        }

        $today = now()->startOfDay();
        if ($today->lt($this->tanggal_buka->copy()->startOfDay()) || $today->gt($this->tanggal_tutup->copy()->startOfDay())) {
            return false;
        }

        if ($this->kuota !== null && $this->kuotaTerpakai() >= $this->kuota) {
            return false;
        }

        return true;
    }
}
