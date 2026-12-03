<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'jabatan_tampil',
    'foto',
    'is_active',
    'push_token',
    'notifikasi_popup',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN_SUPER = 'admin_super';
    public const ROLE_BENDAHARA = 'bendahara';
    public const ROLE_PETUGAS_UKS = 'petugas_uks';
    public const ROLE_KETUA_UMUM = 'ketua_umum';
    public const ROLE_KETUA_1 = 'ketua_1';
    public const ROLE_KETUA_2 = 'ketua_2';
    public const ROLE_KETUA_3 = 'ketua_3';

    public const ROLES = [
        self::ROLE_ADMIN_SUPER => 'Admin Super (Sekretaris)',
        self::ROLE_BENDAHARA => 'Bendahara',
        self::ROLE_PETUGAS_UKS => 'Petugas UKS',
        self::ROLE_KETUA_UMUM => 'Ketua Umum',
        self::ROLE_KETUA_1 => 'Ketua 1',
        self::ROLE_KETUA_2 => 'Ketua 2',
        self::ROLE_KETUA_3 => 'Ketua 3',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notifikasi_popup' => 'boolean',
        ];
    }

    public function laporanBulanans(): HasMany
    {
        return $this->hasMany(LaporanBulanan::class, 'user_id');
    }

    public function bantuanPesans(): HasMany
    {
        return $this->hasMany(BantuanPesan::class, 'user_id');
    }

    public function resolvedRole(): string
    {
        return $this->role ?: self::ROLE_ADMIN_SUPER;
    }

    public function roleLabel(): string
    {
        $r = $this->resolvedRole();

        return self::ROLES[$r] ?? ucfirst(str_replace('_', ' ', $r));
    }

    public function isAdminSuper(): bool
    {
        return $this->resolvedRole() === self::ROLE_ADMIN_SUPER;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->resolvedRole(), $roles, true);
    }

    public function permissions(): array
    {
        if ($this->isAdminSuper()) {
            return [
                'kelola_pengguna' => true,
                'tinjau_laporan_bulanan' => true,
                'kelola_bantuan_masuk' => true,
                'santri' => true,
                'pengurus' => true,
                'surat_masuk' => true,
                'surat_keluar' => true,
                'surat_uks' => true,
                'agenda' => true,
                'agenda_read' => true,
                'arsip' => true,
                'absensi_sholat' => true,
                'bendahara' => true,
                'pengumuman' => true,
                'editor_beranda' => true,
                'laporan_rekap' => true,
                'backup' => true,
            ];
        }

        $role = $this->resolvedRole();

        return [
            'kelola_pengguna' => false,
            'tinjau_laporan_bulanan' => false,
            'kelola_bantuan_masuk' => false,
            'santri' => false,
            'pengurus' => false,
            'surat_masuk' => false,
            'surat_keluar' => false,
            'surat_uks' => false,
            'agenda' => false,
            'agenda_read' => $role === self::ROLE_BENDAHARA,
            'arsip' => false,
            'absensi_sholat' => false,
            'bendahara' => $role === self::ROLE_BENDAHARA,
            'pengumuman' => false,
            'editor_beranda' => false,
            'laporan_rekap' => false,
            'backup' => false,
        ];
    }
}
