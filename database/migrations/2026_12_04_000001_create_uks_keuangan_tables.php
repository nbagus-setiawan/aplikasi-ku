<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uks_kuota_surats', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('jenis_surat', 30); // sakit | pulang
            $table->unsignedInteger('jumlah_awal')->default(0);
            $table->unsignedInteger('terjual')->default(0);
            $table->string('satuan', 30)->default('pcs');
            $table->unsignedBigInteger('harga_satuan')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['bulan', 'tahun', 'jenis_surat']);
        });

        Schema::create('uks_laporan_keuangans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('judul', 180);
            $table->unsignedBigInteger('total_pemasukan')->default(0);
            $table->unsignedBigInteger('total_pengeluaran')->default(0);
            $table->bigInteger('saldo_bersih')->default(0);
            $table->text('catatan')->nullable();
            $table->string('status', 30)->default('menunggu'); // menunggu | disetujui | ditolak
            $table->foreignId('penyetuju_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->text('catatan_penyetuju')->nullable();
            $table->foreignId('kas_transaksi_id')->nullable()->constrained('kas_transaksis')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('uks_transaksis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('laporan_keuangan_id')->nullable()->constrained('uks_laporan_keuangans')->nullOnDelete();
            $table->foreignId('surat_uks_id')->nullable()->constrained('surat_uks')->nullOnDelete();
            $table->foreignId('santri_id')->nullable()->constrained('santris')->nullOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 20); // masuk | keluar
            $table->string('sumber', 30)->default('obat'); // obat | surat | lainnya
            $table->string('nama_item', 160);
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('satuan', 30)->default('pcs');
            $table->unsignedBigInteger('harga_satuan')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uks_transaksis');
        Schema::dropIfExists('uks_laporan_keuangans');
        Schema::dropIfExists('uks_kuota_surats');
    }
};
