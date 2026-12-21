<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semester', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_akademik', 9);
            $table->enum('jenis', ['ganjil', 'genap']);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            // 1 = semester aktif, NULL = tidak aktif. Unique menjamin hanya satu semester aktif.
            $table->unsignedTinyInteger('aktif')->nullable()->unique();
            $table->timestamps();

            $table->unique(['tahun_akademik', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semester');
    }
};
