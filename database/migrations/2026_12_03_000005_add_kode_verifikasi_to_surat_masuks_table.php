<?php

use App\Models\SuratMasuk;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuks', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_masuks', 'kode_verifikasi')) {
                $table->string('kode_verifikasi', 64)->nullable()->unique()->after('no_agenda');
            }
            if (! Schema::hasColumn('surat_masuks', 'file_final')) {
                $table->string('file_final')->nullable()->after('file_lampiran');
            }
        });

        // Lengkapi kode verifikasi unik bagi data surat masuk lama yang belum memilikinya
        SuratMasuk::withTrashed()
            ->whereNull('kode_verifikasi')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $row->kode_verifikasi = SuratMasuk::generateUniqueKodeVerifikasi();
                    $row->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        Schema::table('surat_masuks', function (Blueprint $table) {
            if (Schema::hasColumn('surat_masuks', 'kode_verifikasi')) {
                $table->dropUnique(['kode_verifikasi']);
                $table->dropColumn('kode_verifikasi');
            }
            if (Schema::hasColumn('surat_masuks', 'file_final')) {
                $table->dropColumn('file_final');
            }
        });
    }
};
