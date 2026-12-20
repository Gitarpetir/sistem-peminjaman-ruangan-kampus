<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyesuaikan tabel users bawaan Laravel (FR-01).
 * username = NIM / NIP / identitas admin. password boleh kosong sebelum aktivasi.
 * Nilai default pada username dan role hanya agar kolom bisa ditambahkan ke tabel
 * yang sudah ada. Aplikasi wajib selalu mengisi keduanya secara eksplisit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->default('')->after('id');
            $table->enum('role', ['admin', 'dosen', 'mahasiswa'])->default('mahasiswa')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
            $table->index('role');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 150)->change();
            $table->string('email', 150)->nullable()->change();
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'role', 'is_active']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->change();
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
