<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan aktivasi akun (FR-01). Hanya hash token yang disimpan.
 * Kesepakatan: berlaku 24 jam, satu kali pakai, penerbitan ulang mencabut tautan lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tautan_kata_sandi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->dateTime('kedaluwarsa_pada');
            $table->unsignedTinyInteger('maks_pemakaian')->default(1);
            $table->unsignedTinyInteger('jumlah_pemakaian')->default(0);
            $table->dateTime('dipakai_pada')->nullable();
            $table->dateTime('dicabut_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tautan_kata_sandi');
    }
};
