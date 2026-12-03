<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UksKuotaSurat extends Model
{
    use HasFactory;

    protected $table = 'uks_kuota_surats';

    protected $fillable = [
        'bulan',
        'tahun',
        'jenis_surat',
        'jumlah_awal',
        'terjual',
        'satuan',
        'harga_satuan',
        'user_id',
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'jumlah_awal' => 'integer',
        'terjual' => 'integer',
        'harga_satuan' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
