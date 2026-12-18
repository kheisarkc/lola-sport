<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kelola akun: akun tidak dihapus (namanya tetap di riwayat dan laporan), hanya dinonaktifkan.
 * Akun baru atau yang kata sandinya direset wajib mengganti kata sandi saat login pertama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('active')->default(true)->after('role');
            $table->boolean('must_change_password')->default(false)->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['active', 'must_change_password']);
        });
    }
};
