<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyesuaikan tabel users bawaan Laravel (FR-01).
 * username = NIM / NIP / identitas admin. password boleh kosong sebelum aktivasi.
 * Aman dijalankan pada tabel users yang sudah berisi akun.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. username nullable dulu agar akun lama tidak bentrok saat unique dipasang.
        //    role punya default hanya agar kolom bisa ditambahkan; akun lama dianggap
        //    mahasiswa dan perlu diperiksa admin. Aplikasi wajib mengisi role eksplisit.
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->after('id');
            $table->enum('role', ['admin', 'dosen', 'mahasiswa'])->default('mahasiswa')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        // 2. Akun lama diberi username sementara yang unik. Admin menggantinya dengan NIM/NIP.
        foreach (DB::table('users')->whereNull('username')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['username' => 'akun-'.$id]);
        }

        // 3. Wajibkan username, lalu pasang unique dan index.
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->change();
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