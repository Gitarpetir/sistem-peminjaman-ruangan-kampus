<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris per pertemuan. Identitas pertemuan = (jadwal_induk_id, nomor_pertemuan) dan
 * tidak berubah walaupun jadwal berubah. jadwal_id menunjuk versi jadwal yang berlaku.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pertemuan', function (Blueprint $table) {
            $table->id();
            // Jadwal rutin pertama sebelum mengalami perubahan permanen.
            $table->foreignId('jadwal_induk_id')->constrained('jadwal_utama')->restrictOnDelete();
            // Versi jadwal yang sedang berlaku untuk pertemuan ini.
            $table->foreignId('jadwal_id')->constrained('jadwal_utama')->restrictOnDelete();
            $table->unsignedSmallInteger('nomor_pertemuan');
            $table->date('tanggal_asli');
            $table->date('tanggal');
            $table->foreignId('ruangan_id')->constrained('ruangan')->restrictOnDelete();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->boolean('dipindahkan')->default(false);
            $table->timestamps();

            $table->unique(['jadwal_induk_id', 'nomor_pertemuan']);
            $table->unique(['jadwal_id', 'tanggal_asli']);
            $table->index(['ruangan_id', 'tanggal', 'jam_mulai', 'jam_selesai']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pertemuan');
    }
};
