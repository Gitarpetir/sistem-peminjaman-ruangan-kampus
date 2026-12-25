<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

class AuthenticationTest extends AuthDatabaseTestCase
{
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->password = ' '.Str::random(18).' ';
    }

    public static function accounts(): array
    {
        return [
            'admin' => ['admin', 'admin', 'admin.dashboard'],
            'mahasiswa' => ['mahasiswa', '00000001', 'mahasiswa.dashboard'],
            'dosen' => ['dosen', '00000002', 'dosen.jadwal.index'],
        ];
    }

    private function provideAccount(
        string $role = 'admin',
        string $username = 'admin',
        bool $active = true,
        bool $activated = true,
    ): User {
        $factory = match ($role) {
            User::ROLE_ADMIN => User::factory()->admin(),
            User::ROLE_DOSEN => User::factory()->dosen(),
            User::ROLE_MAHASISWA => User::factory(),
        };

        $factory = $activated
            ? $factory->state(['password' => $this->password])
            : $factory->belumAktif();

        return $factory->create([
            'username' => $username,
            'is_active' => $active,
        ]);
    }

    #[DataProvider('accounts')]
    public function test_login_uses_account_role_and_rotates_session(string $role, string $username, string $route): void
    {
        $this->provideAccount($role, $username);
        $this->withSession(['marker' => true]);
        $oldId = session()->getId();
        $oldToken = session()->token();

        $this->withCookie(config('session.cookie'), $oldId)
            ->post(route('login.store'), [
                'username' => $username,
                'password' => $this->password,
                'role' => 'admin',
            ])->assertRedirectToRoute($route);

        $this->assertAuthenticated();
        $this->assertSame($role, Auth::user()->role);
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertSame('', session()->getHandler()->read($oldId));
        $this->get('/')->assertRedirectToRoute($route);
        $this->get('/login')->assertRedirect('/');
    }

    #[DataProvider('accounts')]
    public function test_role_limits_direct_access_to_internal_routes(string $role, string $username, string $route): void
    {
        $this->get(route($route))->assertRedirectToRoute('login');
        $this->provideAccount($role, $username);
        $this->post('/login', ['username' => $username, 'password' => $this->password])
            ->assertRedirectToRoute($route);

        $this->withCookie(config('session.cookie'), session()->getId());
        Auth::guard()->forgetUser();
        foreach (self::accounts() as [$targetRole, , $target]) {
            $response = $this->get(route($target));
            if ($targetRole === $role) {
                $response->assertOk()->assertViewIs($target)
                    ->assertSee(Auth::user()->name)->assertSee($username)
                    ->assertSee($role === 'admin' ? 'Admin Prodi' : ucfirst($role))
                    ->assertSee('aria-label="Menu utama"', false)
                    ->assertSee('action="'.route('logout').'"', false)
                    ->assertSee('name="_token"', false);
                if ($role !== 'admin') {
                    $response->assertViewHas($role === 'dosen' ? 'events' : 'jadwalHariIni')->assertDontSee('Data jadwal belum tersedia');
                }
            } else {
                $response->assertForbidden();
            }
        }
    }

    public function test_greeting_is_shown_once_after_login(): void
    {
        $account = $this->provideAccount();
        $greeting = 'Selamat datang, '.Str::before($account->name, ' ');
        $this->post('/login', ['username' => 'admin', 'password' => $this->password]);

        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee($greeting);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee($greeting);
    }

    public function test_deactivated_account_loses_its_existing_session(): void
    {
        $account = $this->provideAccount();
        $this->post('/login', ['username' => 'admin', 'password' => $this->password])
            ->assertRedirectToRoute('admin.dashboard');
        $id = session()->getId();

        $account->update(['is_active' => false]);
        Auth::guard()->forgetUser();
        $this->withCookie(config('session.cookie'), $id)->get('/')->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->assertSame('', session()->getHandler()->read($id));
    }

    public function test_dosen_cannot_submit_a_student_request(): void
    {
        $this->provideAccount('dosen', '00000002');
        $this->post('/login', ['username' => '00000002', 'password' => $this->password])
            ->assertRedirectToRoute('dosen.jadwal.index');
        $this->post(route('mahasiswa.pj.ajukan', 1), ['role' => 'mahasiswa'])->assertForbidden();
    }

    public function test_invalid_fields_do_not_reach_authentication(): void
    {
        $this->postJson('/login')->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
        $this->postJson('/login', ['username' => str_repeat('x', 31), 'password' => []])
            ->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
        $this->assertGuest();
    }

    public static function rejectedLogins(): array
    {
        return [
            'unknown username' => ['admin', true, true, 'unknown', true],
            'incorrect password' => ['admin', true, true, 'admin', false],
            'inactive' => ['admin', false, true, 'admin', true],
            'not activated' => ['mahasiswa', true, false, 'admin', true],
        ];
    }

    #[DataProvider('rejectedLogins')]
    public function test_rejected_logins_have_the_same_error(
        string $role, bool $active, bool $activated, string $username, bool $correctPassword,
    ): void {
        $this->provideAccount($role, 'admin', $active, $activated);
        $this->from('/login')->post('/login', [
            'username' => $username,
            'password' => $correctPassword ? $this->password : Str::random(20),
        ])->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => 'Identitas atau kata sandi tidak sesuai.'])
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public function test_failed_attempts_are_limited_temporarily(): void
    {
        $this->provideAccount();
        $credentials = ['username' => 'admin', 'password' => Str::random(20)];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', $credentials)->assertUnprocessable();
        }
        $credentials['password'] = $this->password;
        $this->postJson('/login', $credentials)->assertTooManyRequests();
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->postJson('/login', $credentials)->assertRedirectToRoute('admin.dashboard');
    }

    public function test_unknown_role_returned_by_provider_is_denied(): void
    {
        $this->provideAccount();
        // Simulasikan role tak dikenal tanpa melewati constraint enum migration.
        Auth::guard()->getProvider()->withQuery(fn (Builder $query) => $query
            ->select('id', 'username', 'password', 'is_active')
            ->selectRaw('? as role', ['pj']));

        $this->postJson('/login', ['username' => 'admin', 'password' => $this->password])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_old_session_and_rotates_csrf_token(): void
    {
        $this->provideAccount();
        $this->post('/login', ['username' => 'admin', 'password' => $this->password])
            ->assertRedirectToRoute('admin.dashboard');
        $id = session()->getId();
        $token = session()->token();
        $this->assertNotEmpty(session()->getHandler()->read($id));

        $this->withCookie(config('session.cookie'), $id)->post('/logout')->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->assertNotSame($id, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->assertSame('', session()->getHandler()->read($id));
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), $id)->get('/')->assertRedirectToRoute('login');
    }

    public function test_logout_requires_authentication_and_post_and_registration_is_unavailable(): void
    {
        $this->post('/logout')->assertRedirectToRoute('login');
        $this->get('/logout')->assertStatus(405);
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_auth_forms_use_web_csrf_middleware(): void
    {
        $this->app->make(Kernel::class);

        foreach (['login.store', 'logout'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertContains(PreventRequestForgery::class, Route::gatherRouteMiddleware($route));
        }
    }

    public function test_login_form_and_errors_render_without_role_selection(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login')
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)->assertSee('name="username"', false)
            ->assertSee('name="password"', false)->assertDontSee('name="role"', false);

        $this->from('/login')->post('/login', ['username' => 'uji', 'password' => $this->password])
            ->assertRedirectToRoute('login')->assertSessionHasErrors('username');
        $this->withCookie(config('session.cookie'), session()->getId())
            ->get('/login')->assertOk()->assertSee('Identitas atau kata sandi tidak sesuai.')
            ->assertDontSee($this->password);
        $this->assertGuest();
    }
}
