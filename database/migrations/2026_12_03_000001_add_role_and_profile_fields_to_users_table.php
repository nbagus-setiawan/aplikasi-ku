<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 30)->default('admin_super')->after('email');
            }
            if (! Schema::hasColumn('users', 'jabatan_tampil')) {
                $table->string('jabatan_tampil', 100)->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'foto')) {
                $table->string('foto', 255)->nullable()->after('jabatan_tampil');
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('foto');
            }
            if (! Schema::hasColumn('users', 'push_token')) {
                $table->string('push_token', 255)->nullable()->after('is_active');
            }
            if (! Schema::hasColumn('users', 'notifikasi_popup')) {
                $table->boolean('notifikasi_popup')->default(true)->after('push_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('users', 'role') ? 'role' : null,
                Schema::hasColumn('users', 'jabatan_tampil') ? 'jabatan_tampil' : null,
                Schema::hasColumn('users', 'foto') ? 'foto' : null,
                Schema::hasColumn('users', 'is_active') ? 'is_active' : null,
                Schema::hasColumn('users', 'push_token') ? 'push_token' : null,
                Schema::hasColumn('users', 'notifikasi_popup') ? 'notifikasi_popup' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
