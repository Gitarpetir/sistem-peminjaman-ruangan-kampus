<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->unsignedTinyInteger('sks');
            $table->enum('jenis', ['teori', 'praktikum']);
            $table->enum('kategori', ['wajib', 'konsentrasi_mti', 'konsentrasi_big_data', 'pilihan']);
            $table->unsignedTinyInteger('semester_kurikulum')->nullable();
            // Diisi pada praktikum: menunjuk mata kuliah teorinya.
            $table->foreignId('teori_id')->nullable()->constrained('mata_kuliah')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mata_kuliah');
    }
};
