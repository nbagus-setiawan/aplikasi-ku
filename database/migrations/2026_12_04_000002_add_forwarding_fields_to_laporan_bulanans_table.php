<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_bulanans', function (Blueprint $table) {
            $table->foreignId('asal_laporan_id')->nullable()->after('peninjau_id')->constrained('laporan_bulanans')->nullOnDelete();
            $table->foreignId('diteruskan_oleh')->nullable()->after('asal_laporan_id')->constrained('users')->nullOnDelete();
            $table->timestamp('diteruskan_at')->nullable()->after('diteruskan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_bulanans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diteruskan_oleh');
            $table->dropConstrainedForeignId('asal_laporan_id');
            $table->dropColumn('diteruskan_at');
        });
    }
};
