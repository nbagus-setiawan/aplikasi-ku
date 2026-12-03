<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_bulanans', function (Blueprint $table) {
            if (! Schema::hasColumn('laporan_bulanans', 'bidang')) {
                $table->string('bidang', 100)->nullable()->after('role_saat_kirim');
            }
        });
    }

    public function down(): void
    {
        Schema::table('laporan_bulanans', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_bulanans', 'bidang')) {
                $table->dropColumn('bidang');
            }
        });
    }
};
