<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peminjaman ruangan (FR-09 sampai FR-12). Status menunggu belum mengunci ruangan.
 * Pinjaman yang dialihkan menunjuk perpindahan pertemuan yang menggantikannya (FR-11, FR-13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemohon_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('ruangan_id')->constrained('ruangan')->restrictOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->text('keperluan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'dialihkan', 'selesai'])
                ->default('menunggu');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('diputuskan_pada')->nullable();
            // Alasan penolakan atau pembatalan oleh admin.
            $table->text('alasan_keputusan')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            // Diisi saat status dialihkan.
            $table->foreignId('perpindahan_id')->nullable()->constrained('perpindahan_pertemuan')->restrictOnDelete();
            $table->timestamps();

            $table->index(['ruangan_id', 'tanggal', 'status']);
            $table->index(['pemohon_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
