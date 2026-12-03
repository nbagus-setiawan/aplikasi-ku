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
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'dikirim_at' => 'datetime',
        'ditinjau_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peninjau_id');
    }
}
