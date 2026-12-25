<?php

namespace Tests\Feature\Auth;

use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\TautanKataSandiService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PasswordSetupTest extends AuthDatabaseTestCase
{
    private TautanKataSandiService $service;

    private User $admin;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->freezeSecond();
        $this->service = app(TautanKataSandiService::class);
        $this->admin = User::factory()->admin()->create();
        $this->student = User::factory()->belumAktif()->create(['username' => '0002']);
        $this->addProfile($this->student);
    }

    private function addProfile(User $user, int $cohort = 2026): void
    {
        $user->profilMahasiswa()->save(new ProfilMahasiswa(['angkatan' => $cohort]));
    }

    private function issue(): string
    {
        $this->actingAs($this->admin);
        $row = $this->service->terbitkan($this->student->id);
        Auth::guard()->forgetUser();

        return basename($row['Tautan Atur Kata Sandi']);
    }

    private function form(string $token, ?string $password = null): array
    {
        $password ??= Str::random(20);

        return ['token' => $token, 'password' => $password, 'password_confirmation' => $password];
    }

    public function test_activation_urls_use_configured_origin_even_with_a_different_request_host(): void
    {
        $request = Request::create('/', server: ['HTTP_HOST' => 'lain.test']);
        url()->setRequest($request);
        $this->assertSame('lain.test', $request->getHost());
        $this->actingAs($this->admin);
        $this->addProfile(User::factory()->belumAktif()->create());

        config(['app.url' => 'http://localhost:8000']);
        $row = $this->service->terbitkan($this->student->id);
        $this->assertSame('http://localhost:8000/atur-kata-sandi', dirname($row['Tautan Atur Kata Sandi']));

        config(['app.url' => 'https://kampus.test/ruang/']);
        $rows = $this->service->terbitkanAngkatan(2026);
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertSame('https://kampus.test/ruang/atur-kata-sandi', dirname($row['Tautan Atur Kata Sandi']));
        }

        Auth::guard()->forgetUser();
        $token = basename($rows[0]['Tautan Atur Kata Sandi']);
        $response = $this->post('http://lain.test/atur-kata-sandi', ['token' => $token]);
        $response->assertSessionHasErrors('password');
        $this->assertSame('https://kampus.test/ruang/atur-kata-sandi', dirname($response->headers->get('Location')));
    }

    public function test_invalid_app_url_cannot_fall_back_to_request_host(): void
    {
        config(['app.url' => '/ruang']);
        $this->expectException(\LogicException::class);
        $this->issue();
    }

    public function test_batch_only_includes_eligible_students_and_stores_unique_hashes(): void
    {
        $second = User::factory()->belumAktif()->create(['username' => '0003']);
        $this->addProfile($second);
        $this->addProfile(User::factory()->belumAktif()->create(), 2025);
        $this->addProfile(User::factory()->belumAktif()->create(['is_active' => false]));
        $this->addProfile(User::factory()->create());
        $this->actingAs($this->admin);
        $rows = $this->service->terbitkanAngkatan(2026);
        $this->assertSame(['0002', '0003'], array_column($rows, 'NIM'));
        $this->assertSame(['NIM', 'Nama', 'Tautan Atur Kata Sandi', 'Status'], array_keys($rows[0]));
        $this->assertCount(2, array_unique(array_column($rows, 'Tautan Atur Kata Sandi')));
        $this->assertDatabaseCount('tautan_kata_sandi', 2);

        foreach ([$this->student, $second] as $i => $student) {
            $row = $rows[$i];
            $token = basename($row['Tautan Atur Kata Sandi']);
            $this->assertTrue((bool) preg_match('/\A[a-f0-9]{64}\z/', $token));
            $link = $student->tautanKataSandi()->sole();
            $this->assertTrue($link->pembuat->is($this->admin));
            $this->assertTrue($link->kedaluwarsa_pada->equalTo(now()->addHours(24)));
            $this->assertDatabaseHas('tautan_kata_sandi', [
                'user_id' => $student->id,
                'dibuat_oleh' => $this->admin->id,
                'token_hash' => hash('sha256', $token),
                'kedaluwarsa_pada' => now()->addDay()->toDateTimeString(),
                'maks_pemakaian' => 1,
                'jumlah_pemakaian' => 0,
            ]);
        }
    }

    public function test_get_only_previews_and_keeps_token_out_of_session(): void
    {
        $token = $this->issue();
        $response = $this->get(route('password.setup', ['token' => $token]));
        $response->assertOk()->assertViewIs('auth.setup-password')
            ->assertSee('action="'.route('password.setup.store').'"', false)
            ->assertSee('name="_token"', false)->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)->assertSee('minlength="8"', false)
            ->assertSee($this->student->username)->assertSee('Halo, '.Str::before($this->student->name, ' '))
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertTrue(str_contains($response->getContent(), 'name="token" value="'.$token.'"'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertFalse(str_contains(serialize(session()->all()), $token));
        $this->assertDatabaseHas('tautan_kata_sandi', ['jumlah_pemakaian' => 0, 'dipakai_pada' => null]);
    }

    public function test_first_password_preserves_spaces_and_allows_login_only_after_activation(): void
    {
        $token = $this->issue();
        $password = ' '.Str::random(5).'! ';
        $form = $this->form($token, $password);
        $this->postJson('/login', ['username' => $this->student->username, 'password' => $password])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->post(route('password.setup.store'), $form)->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->assertTrue(Hash::check($password, $this->student->refresh()->password));
        $this->assertDatabaseHas('tautan_kata_sandi', ['jumlah_pemakaian' => 1, 'dipakai_pada' => now()->toDateTimeString()]);
        $this->post('/atur-kata-sandi', $this->form($token))->assertGone();
        $this->assertTrue(Hash::check($password, $this->student->refresh()->password));

        $this->post('/login', ['username' => $this->student->username, 'password' => $password])
            ->assertRedirectToRoute('mahasiswa.dashboard');
        $this->assertAuthenticatedAs($this->student);
    }

    public function test_password_validation_and_confirmation_do_not_consume_or_flash_secrets(): void
    {
        $token = $this->issue();
        $short = $this->form($token, Str::random(7));
        $different = $this->form($token);
        $different['password_confirmation'] = Str::random(20);
        foreach ([$short, $different] as $form) {
            $this->post('/atur-kata-sandi', $form)->assertSessionHasErrors('password')
                ->assertSessionMissing('_old_input.token')
                ->assertSessionMissing('_old_input.password')
                ->assertSessionMissing('_old_input.password_confirmation');
        }
        $this->assertNull($this->student->refresh()->password);
        $this->assertDatabaseHas('tautan_kata_sandi', ['jumlah_pemakaian' => 0, 'dipakai_pada' => null]);
        $this->post('/atur-kata-sandi', $this->form($token, Str::lower(Str::random(8))))
            ->assertRedirectToRoute('login');
    }

    public static function invalidStates(): array
    {
        return [
            'unknown' => ['unknown'],
            'exactly 24 hours' => ['expired'],
            'revoked' => ['revoked'],
            'used' => ['used'],
            'inactive' => ['inactive'],
            'not a student' => ['dosen'],
        ];
    }

    #[DataProvider('invalidStates')]
    public function test_invalid_links_are_rejected_on_get_and_post(string $state): void
    {
        $token = $this->issue();
        match ($state) {
            'unknown' => $token = bin2hex(random_bytes(32)),
            'expired' => $this->travel(24)->hours(),
            'revoked' => DB::table('tautan_kata_sandi')->update(['dicabut_pada' => now()]),
            'used' => DB::table('tautan_kata_sandi')->update(['jumlah_pemakaian' => 1]),
            'inactive' => $this->student->update(['is_active' => false]),
            'dosen' => $this->student->update(['role' => User::ROLE_DOSEN]),
        };
        $before = $this->student->refresh()->password;
        $this->get(route('password.setup', ['token' => $token]))->assertGone()
            ->assertSee('Tautan Tidak Valid')->assertDontSee('name="token"', false);
        $this->post('/atur-kata-sandi', $this->form($token))->assertGone()->assertSee('Tautan Tidak Valid');
        $this->assertSame($before, $this->student->refresh()->password);
    }

    public function test_reissue_revokes_previous_token(): void
    {
        $old = $this->issue();
        $new = $this->issue();
        $this->assertDatabaseHas('tautan_kata_sandi', [
            'token_hash' => hash('sha256', $old),
            'dicabut_pada' => now()->toDateTimeString(),
        ]);
        $this->post('/atur-kata-sandi', $this->form($old))->assertGone();
        $this->post('/atur-kata-sandi', $this->form($new))->assertRedirectToRoute('login');
    }

    public function test_link_can_be_used_one_second_before_expiration(): void
    {
        $token = $this->issue();
        $this->travelTo(now()->addHours(24)->subSecond());

        $this->post('/atur-kata-sandi', $this->form($token))->assertRedirectToRoute('login');
        $this->assertSame(1, $this->student->tautanKataSandi()->sole()->jumlah_pemakaian);
    }

    public function test_only_current_active_admin_can_issue_links(): void
    {
        foreach ([null, $this->student, User::factory()->dosen()->create(), $this->admin] as $actor) {
            if ($actor !== null) {
                $this->actingAs($actor);
            }
            if ($actor === $this->admin) {
                User::query()->whereKey($actor->id)->update(['is_active' => false]);
            }
            $this->assertRejected(fn () => $this->service->terbitkan($this->student->id), 403);
            $this->assertRejected(fn () => $this->service->terbitkanAngkatan(2026), 403);
        }
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
    }

    public function test_individual_issuance_rejects_nonstudents_and_inactive_accounts(): void
    {
        $this->actingAs($this->admin);
        $ineligible = [
            $this->admin,
            User::factory()->dosen()->create(),
            User::factory()->belumAktif()->create(['is_active' => false]),
            User::factory()->create(['is_active' => false]),
        ];
        foreach ($ineligible as $user) {
            $this->assertRejected(fn () => $this->service->terbitkan($user->id), 422);
        }
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
    }

    private function assertRejected(callable $action, int $status): void
    {
        try {
            $action();
            $this->fail('Permintaan seharusnya ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }

    public function test_simulated_competing_activation_wins_before_lock_and_cannot_be_overwritten(): void
    {
        $token = $this->issue();
        $winner = Str::random(20);
        $pending = true;
        // Simulasi urutan dua permintaan, bukan pengujian kunci baris MariaDB.
        DB::listen(function (QueryExecuted $event) use (&$pending, $token, $winner) {
            if ($pending && str_starts_with($event->sql, 'select "user_id"')) {
                $pending = false;
                $this->service->aktifkan($token, $winner);
            }
        });
        $this->post('/atur-kata-sandi', $this->form($token))->assertGone();
        $this->assertTrue(Hash::check($winner, $this->student->refresh()->password));
        $this->assertDatabaseHas('tautan_kata_sandi', ['jumlah_pemakaian' => 1]);
    }

    public function test_expiration_during_save_rolls_back_password(): void
    {
        $token = $this->issue();
        DB::listen(function (QueryExecuted $event) {
            if (str_starts_with($event->sql, 'update "users"')) {
                $this->travel(24)->hours();
            }
        });
        $this->post('/atur-kata-sandi', $this->form($token))->assertGone();
        $this->assertNull($this->student->refresh()->password);
        $this->assertDatabaseHas('tautan_kata_sandi', ['jumlah_pemakaian' => 0, 'dipakai_pada' => null]);
    }

    public function test_forgotten_password_is_replaced_through_a_new_link(): void
    {
        [$lama, $baru] = ['sandi-lama-uji', 'sandi-baru-uji'];
        $this->student->update(['password' => $lama]);
        $masuk = fn (string $sandi) => $this->post('/login', ['username' => '0002', 'password' => $sandi]);

        $masuk($lama)->assertRedirectToRoute('mahasiswa.dashboard');
        $sesiLama = session()->getId();
        $this->flushSession();
        $token = $this->issue();
        $this->assertTrue(Hash::check($lama, $this->student->refresh()->password));
        $this->get(route('password.setup', ['token' => $token]))->assertOk()->assertSee('0002');

        $this->post('/atur-kata-sandi', $this->form($token, $baru))->assertRedirectToRoute('login');
        $this->post('/atur-kata-sandi', $this->form($token))->assertGone();
        $this->assertTrue(Hash::check($baru, $this->student->refresh()->password));

        $this->withCookie(config('session.cookie'), $sesiLama)->get('/profil')->assertRedirectToRoute('login');
        $this->flushSession();
        $masuk($lama)->assertSessionHasErrors('username');
        $masuk($baru)->assertRedirectToRoute('mahasiswa.dashboard');

        $catatan = DB::table('log_aktivitas')->orderBy('id')->get();
        $this->assertSame(['akun.mahasiswa.tautan_dibuat', 'akun.kata_sandi_diganti'], $catatan->pluck('jenis_tindakan')->all());
        $this->assertSame([$this->admin->id, $this->student->id], $catatan->pluck('pelaku_id')->all());
        $this->assertStringNotContainsString($token, $catatan->toJson());
    }

    public function test_changing_password_from_profile_revokes_the_pending_link(): void
    {
        $this->student->update(['password' => 'sandi-lama-uji']);
        $token = $this->issue();

        $this->actingAs($this->student)->patch('/profil/kata-sandi', [
            'current_password' => 'sandi-lama-uji', 'password' => 'sandi-baru-uji', 'password_confirmation' => 'sandi-baru-uji',
        ])->assertSessionHas('success');
        auth()->logout();
        $this->flushSession();

        $this->post('/atur-kata-sandi', $this->form($token))->assertGone();
        $this->assertTrue(Hash::check('sandi-baru-uji', $this->student->refresh()->password));
    }

    public function test_first_activation_is_not_logged_as_a_password_change(): void
    {
        $this->post('/atur-kata-sandi', $this->form($this->issue()))->assertRedirectToRoute('login');

        $this->assertDatabaseCount('log_aktivitas', 0);
    }

    public function test_form_is_guest_only_and_uses_web_csrf(): void
    {
        $this->app->make(Kernel::class);
        $route = Route::getRoutes()->getByName('password.setup.store');
        $this->assertContains(PreventRequestForgery::class, Route::gatherRouteMiddleware($route));
        $token = $this->issue();
        $this->actingAs($this->admin);
        $this->get(route('password.setup', ['token' => $token]))->assertRedirect('/');
        $this->post('/atur-kata-sandi', $this->form($token))->assertRedirect('/');
        $this->assertNull($this->student->refresh()->password);
    }
}
