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
#[Hidden(['password', 'remember_token', 'app_pin_hash'])]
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

    public function canReviewLaporanBulanan(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN_SUPER, self::ROLE_KETUA_UMUM);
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
                'santri_read' => true,
                'pengurus' => true,
                'pengurus_read' => true,
                'surat_masuk' => true,
                'surat_masuk_read' => true,
                'surat_keluar' => true,
                'surat_keluar_read' => true,
                'surat_uks' => true,
                'surat_uks_read' => true,
                'uks_keuangan' => true,
                'uks_keuangan_read' => true,
                'uks_keuangan_tinjau' => true,
                'tinjau_laporan_uks' => true,
                'agenda' => true,
                'agenda_read' => true,
                'arsip' => true,
                'absensi_sholat' => true,
                'absensi_sholat_read' => true,
                'bendahara' => true,
                'bendahara_read' => true,
                'pengumuman' => true,
                'editor_beranda' => true,
                'laporan_rekap' => true,
                'backup' => true,
            ];
        }

        $role = $this->resolvedRole();
        $isBendahara = $role === self::ROLE_BENDAHARA;
        $isPetugasUks = $role === self::ROLE_PETUGAS_UKS;
        $isKetuaUmum = $role === self::ROLE_KETUA_UMUM;
        $isKetua1 = $role === self::ROLE_KETUA_1;
        $isKetua2 = $role === self::ROLE_KETUA_2;
        $isKetua3 = $role === self::ROLE_KETUA_3;

        return [
            'kelola_pengguna' => false,
            'tinjau_laporan_bulanan' => $isKetuaUmum,
            'tinjau_laporan_uks' => $isKetua3,
            'kelola_bantuan_masuk' => false,
            'santri' => false,
            'santri_read' => $isKetuaUmum || $isKetua1 || $isKetua2 || $isKetua3 || $isPetugasUks,
            'pengurus' => false,
            'pengurus_read' => $isKetuaUmum || $isKetua1 || $isKetua2 || $isKetua3,
            'surat_masuk' => false,
            'surat_masuk_read' => $isKetuaUmum,
            'surat_keluar' => false,
            'surat_keluar_read' => $isKetuaUmum,
            'surat_uks' => $isPetugasUks,
            'surat_uks_read' => $isKetuaUmum || $isKetua3 || $isPetugasUks,
            'uks_keuangan' => $isPetugasUks,
            'uks_keuangan_read' => $isPetugasUks || $isBendahara || $isKetuaUmum,
            'uks_keuangan_tinjau' => $isBendahara || $isKetuaUmum,
            'agenda' => $isKetua1 || $isKetua2 || $isKetua3,
            'agenda_read' => $isBendahara || $isKetuaUmum || $isKetua1 || $isKetua2 || $isKetua3,
            'arsip' => $isKetua1 || $isKetua2 || $isKetua3,
            'absensi_sholat' => $isKetuaUmum || $isKetua2,
            'absensi_sholat_read' => $isKetuaUmum || $isKetua1 || $isKetua2 || $isKetua3,
            'bendahara' => $isBendahara,
            'bendahara_read' => $isBendahara || $isKetuaUmum,
            'pengumuman' => false,
            'editor_beranda' => false,
            'laporan_rekap' => $isKetuaUmum,
            'backup' => false,
        ];
    }
}
