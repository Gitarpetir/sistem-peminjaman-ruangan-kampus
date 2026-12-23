<?php

namespace Tests\Feature\Ruangan;

use App\Models\User;
use Database\Seeders\RuanganSeeder;
use Tests\Feature\Auth\AuthDatabaseTestCase;

abstract class RuanganTestCase extends AuthDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuanganSeeder::class);
    }

    protected function masukSebagai(string $role, bool $aktif = true): User
    {
        $user = new User(User::factory()->raw(['role' => $role, 'is_active' => $aktif]));
        $user->save();
        $this->actingAs($user);

        return $user;
    }
}
