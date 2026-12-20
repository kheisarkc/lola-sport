<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Isi file bukti bayar disimpan di database, bukan di disk server.
 * Di Vercel disk container tidak permanen dan tidak dibagi antar-instance,
 * jadi file di storage/app bisa hilang sebelum pegawai sempat membukanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('mime', 100);
            // Base64 supaya aman lewat PDO pgsql (bytea mentah butuh binding khusus).
            $table->longText('content');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
    }
};
