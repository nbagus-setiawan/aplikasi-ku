<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_sholats', function (Blueprint $table) {
            $table->foreignId('koordinator_user_id')
                ->nullable()
                ->after('koordinator_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('pencatat_user_id')
                ->nullable()
                ->after('koordinator_user_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('absensi_sholats', function (Blueprint $table) {
            $table->dropConstrainedForeignId('koordinator_user_id');
            $table->dropConstrainedForeignId('pencatat_user_id');
        });
    }
};
