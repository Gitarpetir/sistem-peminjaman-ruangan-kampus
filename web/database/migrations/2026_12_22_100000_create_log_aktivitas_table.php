<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat aktivitas (FR-12, FR-13). Hanya INSERT, tanpa updated_at dan deleted_at.
 * ruangan_id sengaja belum memiliki foreign key karena tabel ruangan belum ada;
 * foreign key-nya ditambahkan pada migration tabel ruangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            // NULL berarti tindakan dilakukan oleh sistem.
            $table->foreignId('pelaku_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('jenis_tindakan', 60)->index();
            $table->string('subjek_type', 100);
            $table->unsignedBigInteger('subjek_id');
            $table->foreignId('pengguna_terkait_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('ruangan_id')->nullable();
            $table->foreignId('semester_id')->nullable()->constrained('semester')->restrictOnDelete();
            $table->string('status_sebelum', 30)->nullable();
            $table->string('status_sesudah', 30)->nullable();
            $table->text('alasan')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['subjek_type', 'subjek_id']);
            $table->index(['ruangan_id', 'created_at']);
            $table->index(['pengguna_terkait_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
