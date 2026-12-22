<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal rutin mingguan (FR-05). Kuliah dan praktikum yang berpasangan memakai kelas_id
 * yang sama, sedangkan mata_kuliah_id menunjuk kode teori atau kode praktikumnya.
 * Perubahan permanen membuat baris baru yang menunjuk jadwal lama lewat menggantikan_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_utama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->restrictOnDelete();
            $table->enum('jenis_kegiatan', ['kuliah', 'praktikum']);
            $table->foreignId('ruangan_id')->constrained('ruangan')->restrictOnDelete();
            // 1 = Senin sampai 6 = Sabtu. Minggu ditolak oleh validasi aplikasi.
            $table->unsignedTinyInteger('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->date('berlaku_mulai');
            $table->date('berlaku_sampai');
            $table->foreignId('menggantikan_id')->nullable()->constrained('jadwal_utama')->restrictOnDelete();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['ruangan_id', 'hari']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_utama');
    }
};
