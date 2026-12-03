<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluars', function (Blueprint $table) {
            $table->longText('isi')->nullable()->change();
            $table->string('nama_penandatangan')->nullable()->change();
            $table->string('jabatan_penandatangan')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Biarkan nullable agar data unggahan tanpa ketik isi tidak rusak
    }
};
