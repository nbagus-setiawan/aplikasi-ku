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
        Schema::table('bantuan_pesans', function (Blueprint $table) {
            $table->string('audio_path')->nullable()->after('pesan');
            $table->unsignedInteger('audio_durasi')->nullable()->after('audio_path');
            $table->foreignId('reply_to_id')
                ->nullable()
                ->after('audio_durasi')
                ->constrained('bantuan_pesans')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bantuan_pesans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_id');
            $table->dropColumn(['audio_path', 'audio_durasi']);
        });
    }
};
