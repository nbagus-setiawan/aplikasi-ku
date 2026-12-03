<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_bulanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_saat_kirim', 30);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('judul', 255);
            $table->text('ringkasan_kegiatan');
            $table->text('kendala')->nullable();
            $table->text('rencana_bulan_depan')->nullable();
            $table->string('lampiran', 255)->nullable();
            $table->string('status', 20)->default('draft'); // draft, terkirim, disetujui, revisi
            $table->text('catatan_admin')->nullable();
            $table->timestamp('dikirim_at')->nullable();
            $table->timestamp('ditinjau_at')->nullable();
            $table->foreignId('peninjau_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'tahun', 'bulan']);
            $table->index(['status', 'tahun', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_bulanans');
    }
};
