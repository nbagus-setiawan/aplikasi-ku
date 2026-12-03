<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->string('status', 30)->default('berjalan')->change();
        });
    }

    public function down(): void
    {
        // Biarkan tetap string 30 agar data draft/berjalan aman saat rollback.
    }
};
