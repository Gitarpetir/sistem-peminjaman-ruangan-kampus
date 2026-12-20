<?php

namespace Tests\Feature\Database;

use App\Models\ProfilMahasiswa;
use App\Models\TautanKataSandi;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_username_yang_sama_ditolak(): void
    {
        User::factory()->create(['username' => '2410817100001']);

        $this->expectException(QueryException::class);
        User::factory()->create(['username' => '2410817100001']);
    }

    public function test_akun_belum_aktif_boleh_tanpa_password(): void
    {
        $user = User::factory()->belumAktif()->create();

        $this->assertNull($user->fresh()->password);
    }

    public function test_satu_mahasiswa_hanya_punya_satu_profil(): void
    {
        $user = User::factory()->create();
        ProfilMahasiswa::create(['user_id' => $user->id, 'angkatan' => 2024]);

        $this->assertSame(2024, $user->profilMahasiswa->angkatan);

        $this->expectException(QueryException::class);
        ProfilMahasiswa::create(['user_id' => $user->id, 'angkatan' => 2025]);
    }

    public function test_tautan_kata_sandi_tersimpan_dengan_relasi(): void
    {
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->belumAktif()->create();

        $tautan = TautanKataSandi::create([
            'user_id' => $mhs->id,
            'dibuat_oleh' => $admin->id,
            'token_hash' => hash('sha256', 'token-uji'),
            'kedaluwarsa_pada' => now()->addHours(24),
        ]);

        $this->assertTrue($tautan->user->is($mhs));
        $this->assertTrue($tautan->pembuat->is($admin));
        $this->assertSame(1, $tautan->fresh()->maks_pemakaian);
        $this->assertCount(1, $mhs->tautanKataSandi);
    }

    public function test_token_hash_harus_unik(): void
    {
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->belumAktif()->create();
        $data = [
            'user_id' => $mhs->id,
            'dibuat_oleh' => $admin->id,
            'token_hash' => hash('sha256', 'sama'),
            'kedaluwarsa_pada' => now()->addHours(24),
        ];
        TautanKataSandi::create($data);

        $this->expectException(QueryException::class);
        TautanKataSandi::create($data);
    }
}
