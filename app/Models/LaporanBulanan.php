<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaporanBulanan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'laporan_bulanans';

    protected $fillable = [
        'user_id',
        'role_saat_kirim',
        'bidang',
        'bulan',
        'tahun',
        'judul',
        'ringkasan_kegiatan',
        'kendala',
        'rencana_bulan_depan',
        'lampiran',
        'status',
        'catatan_admin',
        'dikirim_at',
        'ditinjau_at',
        'peninjau_id',
        'asal_laporan_id',
        'diteruskan_oleh',
        'diteruskan_at',
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'dikirim_at' => 'datetime',
        'ditinjau_at' => 'datetime',
        'diteruskan_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peninjau_id');
    }

    public function asalLaporan(): BelongsTo
    {
        return $this->belongsTo(LaporanBulanan::class, 'asal_laporan_id');
    }

    public function diteruskanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diteruskan_oleh');
    }
}
