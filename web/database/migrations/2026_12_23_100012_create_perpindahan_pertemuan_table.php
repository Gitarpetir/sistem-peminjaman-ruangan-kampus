<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perpindahan_pertemuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertemuan_id')->constrained('pertemuan')->restrictOnDelete();
            $table->foreignId('diubah_oleh')->constrained('users')->restrictOnDelete();
            $table->date('tanggal_asal');
            $table->foreignId('ruangan_asal_id')->constrained('ruangan')->restrictOnDelete();
            $table->time('jam_mulai_asal');
            $table->time('jam_selesai_asal');
            $table->date('tanggal_baru');
            $table->foreignId('ruangan_baru_id')->constrained('ruangan')->restrictOnDelete();
            $table->time('jam_mulai_baru');
            $table->time('jam_selesai_baru');
            $table->text('alasan');
            $table->enum('status', ['berlaku', 'dibatalkan'])->default('berlaku');
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perpindahan_pertemuan');
    }
};
