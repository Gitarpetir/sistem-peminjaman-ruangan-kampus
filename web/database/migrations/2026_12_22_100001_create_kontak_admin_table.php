<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontak_admin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pelapor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('penugasan_id')->nullable()->constrained('penugasan_pj')->restrictOnDelete();
            $table->text('pesan');
            $table->enum('status', ['baru', 'ditangani'])->default('baru');
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('ditangani_pada')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontak_admin');
    }
};
