<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            // Laboratorium belum memiliki kode resmi, jadi kode boleh kosong.
            $table->string('kode', 20)->nullable()->unique();
            $table->string('nama', 100)->unique();
            $table->enum('jenis', ['kelas', 'laboratorium']);
            $table->unsignedSmallInteger('kapasitas');
            $table->unsignedSmallInteger('jumlah_komputer')->default(0);
            // Ruangan tidak dihapus; cukup dinonaktifkan agar riwayat tetap utuh.
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ruangan');
    }
};
