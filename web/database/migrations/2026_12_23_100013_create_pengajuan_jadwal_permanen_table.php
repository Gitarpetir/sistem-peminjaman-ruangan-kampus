<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_jadwal_permanen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal_utama')->restrictOnDelete();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('ruangan_baru_id')->constrained('ruangan')->restrictOnDelete();
            $table->unsignedTinyInteger('hari_baru');
            $table->time('jam_mulai_baru');
            $table->time('jam_selesai_baru');
            $table->date('tanggal_efektif');
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'])->default('menunggu');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('diputuskan_pada')->nullable();
            $table->text('alasan_keputusan')->nullable();
            // Diisi saat disetujui: jadwal baru hasil perubahan permanen.
            $table->foreignId('jadwal_baru_id')->nullable()->constrained('jadwal_utama')->restrictOnDelete();
            $table->timestamps();

            $table->index(['jadwal_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_jadwal_permanen');
    }
};
