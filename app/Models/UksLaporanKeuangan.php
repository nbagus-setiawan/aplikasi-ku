<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UksLaporanKeuangan extends Model
{
    use HasFactory;

    protected $table = 'uks_laporan_keuangans';

    protected $fillable = [
        'user_id',
        'bulan',
        'tahun',
        'judul',
        'total_pemasukan',
        'total_pengeluaran',
        'saldo_bersih',
        'catatan',
        'status',
        'penyetuju_id',
        'disetujui_at',
        'catatan_penyetuju',
        'kas_transaksi_id',
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'total_pemasukan' => 'integer',
        'total_pengeluaran' => 'integer',
        'saldo_bersih' => 'integer',
        'disetujui_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyetuju_id');
    }

    public function kasTransaksi(): BelongsTo
    {
        return $this->belongsTo(KasTransaksi::class, 'kas_transaksi_id');
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(UksTransaksi::class, 'laporan_keuangan_id');
    }
}
