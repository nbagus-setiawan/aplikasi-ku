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
        Schema::table('surat_uks', function (Blueprint $table) {
            $table->date('batas_surat')->nullable()->after('tanggal_pembelian');
            $table->string('status_pembayaran', 20)->default('lunas')->after('harga'); // 'lunas', 'bon'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_uks', function (Blueprint $table) {
            $table->dropColumn(['batas_surat', 'status_pembayaran']);
        });
    }
};
