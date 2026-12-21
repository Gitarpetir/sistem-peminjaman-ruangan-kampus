<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan_pj', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('users')->restrictOnDelete();
            // Satu pengajuan yang disetujui hanya menghasilkan satu penugasan.
            $table->foreignId('pengajuan_id')->nullable()->unique()->constrained('pengajuan_pj')->restrictOnDelete();
            $table->dateTime('mulai_pada');
            $table->dateTime('berakhir_pada')->nullable();
            $table->enum('alasan_berakhir', ['mundur', 'dicabut', 'semester_berganti'])->nullable();
            $table->foreignId('diakhiri_oleh')->nullable()->constrained('users')->restrictOnDelete();
            // 1 = penugasan aktif, NULL = sudah berakhir (riwayat).
            $table->unsignedTinyInteger('aktif')->nullable();
            $table->timestamps();

            // Satu PJ aktif per kelas. Kelas sudah terikat pada satu semester dan satu paralel.
            $table->unique(['kelas_id', 'aktif']);
            $table->index(['mahasiswa_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan_pj');
    }
};
