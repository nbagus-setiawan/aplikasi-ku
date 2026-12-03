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
        Schema::table('penguruses', function (Blueprint $table) {
            if (! Schema::hasColumn('penguruses', 'kelas')) {
                $table->string('kelas', 100)->nullable()->after('divisi');
            }
            if (! Schema::hasColumn('penguruses', 'kamar')) {
                $table->string('kamar', 100)->nullable()->after('kelas');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penguruses', function (Blueprint $table) {
            $cols = array_values(array_filter(['kelas', 'kamar'], fn ($c) => Schema::hasColumn('penguruses', $c)));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
