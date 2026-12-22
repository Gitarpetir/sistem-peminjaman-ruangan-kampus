<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris per peminjaman, diperbarui di tempat. Tidak ada baris berarti tanpa surat.
 * Perubahan status dari waktu ke waktu dicatat di log_aktivitas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_surat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->unique()->constrained('peminjaman')->restrictOnDelete();
            $table->enum('status', ['terverifikasi', 'tidak_valid']);
            $table->foreignId('diperiksa_oleh')->constrained('users')->restrictOnDelete();
            $table->dateTime('diperiksa_pada');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_surat');
    }
};
