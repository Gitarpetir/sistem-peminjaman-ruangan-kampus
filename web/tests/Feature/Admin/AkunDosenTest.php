<?php

namespace Tests\Feature\Admin;

use App\Events\AktivitasAkunDosen;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class AkunDosenTest extends AuthDatabaseTestCase
{
    private const URL = '/admin/dosen';

    private const DATA = ['nip' => '000015', 'nama' => 'Dosen Uji', 'email' => 'dosen@example.test'];

    private function sandi(string $password): array
    {
        return ['password' => $password, 'password_confirmation' => $password];
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('dosen.jadwal.index')) {
            Route::get('/_test/jadwal-dosen', fn () => response()->noContent())
                ->middleware(['web', 'auth', 'active', 'role:dosen'])->name('dosen.jadwal.index');
            Route::getRoutes()->refreshNameLookups();
        }
    }

    public function test_tambah_login_langsung_dan_penggantian_password(): void
    {
        Event::fake([AktivitasAkunDosen::class]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $awal = ' '.Str::random(12).'! ';
        $baru = Str::random(15);
        $response = $this->postJson(self::URL, self::DATA + $this->sandi($awal));
        $response->assertCreated()->assertJson(self::DATA)->assertJsonPath('status', 'aktif')
            ->assertJsonMissingPath('password')->assertJsonMissingPath('remember_token');
        $dosen = User::findOrFail($response->json('id'));
        $this->assertSame(User::ROLE_DOSEN, $dosen->role);
        $this->assertTrue(Hash::check($awal, $dosen->password));
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
        $this->assertDatabaseCount('profil_mahasiswa', 0);
        $this->post('/logout');
        $login = ['username' => $dosen->username, 'password' => $awal];
        $this->post('/login', $login)->assertRedirectToRoute('dosen.jadwal.index');
        $this->assertAuthenticatedAs($dosen);
        $this->get(route('dosen.jadwal.index'))->assertSuccessful();
        $this->post(route('mahasiswa.pj.ajukan', 1))->assertForbidden();
        $this->post('/logout');

        $this->actingAs($admin);
        $hashAwal = $dosen->password;
        $ubah = $this->patchJson(self::URL.'/'.$dosen->id.'/password', $this->sandi($baru));
        $ubah->assertOk()->assertJsonMissingPath('password');
        $this->assertTrue(Hash::check($baru, $dosen->refresh()->password));
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
        Event::assertDispatchedTimes(AktivitasAkunDosen::class, 2);
        Event::assertDispatched(AktivitasAkunDosen::class, fn ($e) => $e->tindakan === 'akun.dosen.dibuat'
            && $e->pelakuId === $admin->id && $e->dosenId === $dosen->id && $e->sebelum === null);
        Event::assertDispatched(AktivitasAkunDosen::class, fn ($e) => $e->tindakan === 'akun.dosen.kata_sandi_diubah');
        $output = $response->getContent().$ubah->getContent().serialize(Event::dispatched(AktivitasAkunDosen::class));
        foreach ([$awal, $baru, $hashAwal, $dosen->password] as $secret) {
            $this->assertFalse(str_contains($output, $secret));
        }
        $this->post('/logout');
        $this->postJson('/login', $login)->assertUnprocessable();
        $login['password'] = $baru;
        $this->post('/login', $login)->assertRedirectToRoute('dosen.jadwal.index');
    }

    public function test_login_dosen_mengikuti_status_akun_tanpa_aktivasi(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $password = Str::random(20);
        $id = $this->postJson(self::URL, ['nama' => 'Dosen Uji', 'nip' => '000015'] + $this->sandi($password))
            ->assertCreated()->assertJsonPath('email', null)->json('id');
        $url = self::URL.'/'.$id.'/status';
        $credentials = ['username' => '000015', 'password' => $password];
        $this->patchJson($url, ['is_active' => false])->assertOk();
        $this->post('/logout');
        $this->postJson('/login', $credentials)->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertGuest();

        $this->actingAs($admin);
        $this->patchJson($url, ['is_active' => true])->assertOk();
        $this->post('/logout');
        $this->post('/login', $credentials)->assertRedirectToRoute('dosen.jadwal.index');
    }

    public function test_daftar_terbatas_pada_dosen_dengan_pencarian_filter_dan_pagination(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->create(['name' => 'Pencarian Khusus', 'username' => '0000159']);
        User::factory()->dosen()->count(15)->sequence(fn ($s) => ['username' => 'uji-'.$s->index])->create();
        $dosen = User::factory()->dosen()->create(['username' => '000015', 'name' => 'Pencarian Khusus', 'is_active' => false]);
        $this->getJson(self::URL)->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('total', 16)
            ->assertJsonMissingPath('data.0.password')->assertJsonMissingPath('data.0.remember_token');
        $this->getJson(self::URL.'?page=2')->assertJsonCount(1, 'data');
        foreach (['q=Khusus', 'q=00001', 'status=nonaktif', 'q=Khusus&status=nonaktif'] as $filter) {
            $this->getJson(self::URL.'?'.$filter)->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $dosen->id);
        }
        $this->getJson(self::URL.'?status=aktif')->assertJsonPath('total', 15);
        $this->getJson(self::URL.'?q=Khusus&status=aktif')->assertJsonPath('total', 0);
    }

    public function test_ubah_identitas_dan_status_mempertahankan_password(): void
    {
        Event::fake([AktivitasAkunDosen::class]);
        $this->actingAs(User::factory()->admin()->create());
        $dosen = User::factory()->dosen()->create();
        $url = self::URL.'/'.$dosen->id;
        $hash = $dosen->password;
        $this->putJson($url, self::DATA)->assertOk()->assertJson(self::DATA);
        $this->putJson($url, ['nama' => 'Nama Baru', 'nip' => self::DATA['nip']])->assertOk()
            ->assertJsonPath('email', self::DATA['email']);
        $this->patchJson($url.'/status', ['is_active' => false])->assertJsonPath('status', 'nonaktif');
        $this->patchJson($url.'/status', ['is_active' => false])->assertOk();
        $this->assertFalse($dosen->refresh()->is_active);
        $this->patchJson($url.'/status', ['is_active' => true])->assertJsonPath('status', 'aktif');
        $this->assertSame($hash, $dosen->refresh()->password);
        Event::assertDispatchedTimes(AktivitasAkunDosen::class, 4);
        Event::assertDispatched(AktivitasAkunDosen::class, fn ($e) => $e->tindakan === 'akun.dosen.diubah'
            && in_array('username', $e->kolomBerubah, true));
        Event::assertDispatched(AktivitasAkunDosen::class, fn ($e) => $e->sebelum === 'aktif' && $e->sesudah === 'nonaktif');
        Event::assertDispatched(AktivitasAkunDosen::class, fn ($e) => $e->sebelum === 'nonaktif' && $e->sesudah === 'aktif');
        $this->deleteJson($url)->assertStatus(405);
        $this->assertModelExists($dosen);
    }

    public function test_validasi_identitas_unik_password_dan_input_terlarang(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $other = User::factory()->create();
        $dosen = User::factory()->dosen()->create();
        $url = self::URL.'/'.$dosen->id;
        $hash = $dosen->password;
        $this->getJson(self::URL.'?status=x&page=0&q[]=x')->assertJsonValidationErrors(['status', 'page', 'q']);
        $this->postJson(self::URL, [])->assertJsonValidationErrors(['nip', 'nama', 'password']);
        $this->postJson(self::URL, ['nip' => str_repeat('0', 31), 'nama' => str_repeat('x', 151), 'email' => 'x'])
            ->assertJsonValidationErrors(['nip', 'nama', 'email']);
        $duplicate = ['nip' => $other->username, 'email' => $other->email] + self::DATA;
        $this->postJson(self::URL, $duplicate + $this->sandi(Str::random(20)))->assertJsonValidationErrors(['nip', 'email']);
        $this->putJson($url, $duplicate)->assertJsonValidationErrors(['nip', 'email']);
        foreach ([$this->sandi(Str::random(14)), ['password' => Str::random(20)],
            ['password' => Str::random(20), 'password_confirmation' => Str::random(20)]] as $invalid) {
            $this->postJson(self::URL, self::DATA + $invalid)->assertJsonValidationErrors('password');
            $this->patchJson($url.'/password', $invalid)->assertJsonValidationErrors('password');
        }
        $forbidden = ['role' => 'admin', 'username' => 'admin', 'is_active' => false];
        $this->postJson(self::URL, self::DATA + $forbidden + $this->sandi(Str::random(16)))
            ->assertJsonValidationErrors(array_keys($forbidden));
        $this->putJson($url, self::DATA + $forbidden + $this->sandi(Str::random(16)))
            ->assertJsonValidationErrors(['role', 'username', 'is_active', 'password']);
        $this->patchJson($url.'/status', ['is_active' => 'aktif'])->assertJsonValidationErrors('is_active');
        $this->assertSame($hash, $dosen->refresh()->password);
        $this->assertDatabaseCount('users', 3);
    }

    public function test_semua_endpoint_memerlukan_admin_aktif(): void
    {
        $dosen = User::factory()->dosen()->create();
        $url = self::URL.'/'.$dosen->id;
        foreach ([null, $dosen, User::factory()->create()] as $actor) {
            if ($actor) {
                $this->actingAs($actor);
            }
            $status = $actor ? 403 : 401;
            $this->getJson(self::URL)->assertStatus($status);
            $this->postJson(self::URL, self::DATA + $this->sandi(Str::random(20)))->assertStatus($status);
            $this->putJson($url, self::DATA)->assertStatus($status);
            $this->patchJson($url.'/password', $this->sandi(Str::random(20)))->assertStatus($status);
            $this->patchJson($url.'/status', ['is_active' => false])->assertStatus($status);
        }
        $this->actingAs(User::factory()->admin()->create(['is_active' => false]));
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_modul_dosen_menolak_target_admin_dan_mahasiswa(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        foreach ([$admin, User::factory()->create()] as $target) {
            $url = self::URL.'/'.$target->id;
            $before = $target->fresh()->getAttributes();
            $this->putJson($url, self::DATA)->assertNotFound();
            $this->patchJson($url.'/password', $this->sandi(Str::random(20)))->assertNotFound();
            $this->patchJson($url.'/status', ['is_active' => false])->assertNotFound();
            $this->assertTrue($before === $target->fresh()->getAttributes());
        }
    }
}
