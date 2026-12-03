<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UksTransaksi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'uks_transaksis';

    protected $fillable = [
        'user_id',
        'laporan_keuangan_id',
        'surat_uks_id',
        'santri_id',
        'tanggal',
        'jenis',
        'sumber',
        'nama_item',
        'jumlah',
        'satuan',
        'harga_satuan',
        'total',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'integer',
        'harga_satuan' => 'integer',
        'total' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function laporanKeuangan(): BelongsTo
    {
        return $this->belongsTo(UksLaporanKeuangan::class, 'laporan_keuangan_id');
    }

    public function suratUks(): BelongsTo
    {
        return $this->belongsTo(SuratUks::class, 'surat_uks_id');
    }

    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }
}
