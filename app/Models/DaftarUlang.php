<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DaftarUlang extends Model
{
    protected $table = 'daftar_ulangs';

    protected $fillable = [
        'nis',
        'nama',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'nama_wali',
        'hp_wali',
        'kamar',
        'kelas',
        'tahun_masuk',
        'foto',
        'ip_address',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];
}
