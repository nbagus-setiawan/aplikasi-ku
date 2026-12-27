<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('psb_pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('psb_periode_id')->constrained('psb_periodes')->restrictOnDelete();
            $table->string('kode_pendaftaran', 30)->unique();

            // Step 1: Data Calon Santri
            $table->string('jenjang', 40)->index();
            $table->string('jenis_kelamin', 20);
            $table->string('nama_lengkap', 255);
            $table->string('nik', 16)->index();
            $table->string('tempat_lahir', 100);
            $table->date('tanggal_lahir');
            $table->text('alamat');

            // Step 2: Data Orang Tua / Wali
            $table->string('nama_ayah', 255);
            $table->string('nama_ibu', 255);
            $table->string('pekerjaan_ayah', 150);
            $table->string('pekerjaan_ibu', 150);
            $table->string('no_hp_ortu', 30);
            $table->text('alamat_orang_tua');

            // Step 3: Berkas Persyaratan (disimpan di disk private/local)
            $table->string('file_nik_kk', 255);
            $table->string('file_akta_kelahiran', 255);
            $table->string('file_identitas_ortu', 255);

            // Status & Verifikasi
            $table->string('status', 20)->default('menunggu')->index();
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->string('ip_address', 45)->nullable();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('psb_pendaftarans');
    }
};
