<?php

namespace Tests\Feature\Admin;

use App\Events\AktivitasAkunMahasiswa;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\TautanKataSandiService;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class AkunMahasiswaTest extends AuthDatabaseTestCase
{
    private const URL = '/admin/mahasiswa';

    private const DATA = [
        'nim' => '000800',
        'nama' => 'Mahasiswa Uji',
        'email' => 'uji@example.test',
        'angkatan' => 2025,
        'profil' => 'Profil fiktif',
    ];

    public function test_admin_membuat_dan_mengubah_akun_dengan_profil(): void
    {
        Event::fake([AktivitasAkunMahasiswa::class]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $id = $this->postJson(self::URL, self::DATA)->assertCreated()
            ->assertJson(self::DATA)->assertJsonPath('status', 'belum_aktivasi')
            ->assertJsonMissingPath('password')->json('id');
        $user = User::findOrFail($id);
        $this->assertSame(User::ROLE_MAHASISWA, $user->role);
        $this->assertNull($user->password);
        $this->assertSame(2025, $user->profilMahasiswa->angkatan);
        $baru = ['nim' => '000801', 'angkatan' => 2026, 'nama' => 'Nama Baru'] + self::DATA;
        unset($baru['profil']);
        $this->putJson(self::URL.'/'.$id, $baru)->assertOk()->assertJson($baru)
            ->assertJsonPath('profil', self::DATA['profil']);
        $this->assertDatabaseCount('profil_mahasiswa', 1);
        $this->assertSame('000801', app(TautanKataSandiService::class)->terbitkan($id)['NIM']);
        Event::assertDispatched(AktivitasAkunMahasiswa::class, fn ($e) => $e->tindakan === 'akun.mahasiswa.dibuat'
            && $e->pelakuId === $admin->id && $e->mahasiswaId === $id && $e->sebelum === null
            && $e->sesudah === 'belum_aktivasi' && $e->waktu !== '');
        Event::assertDispatched(AktivitasAkunMahasiswa::class, fn ($e) => $e->tindakan === 'akun.mahasiswa.diubah'
            && in_array('angkatan', $e->kolomBerubah, true) && in_array('username', $e->kolomBerubah, true));
    }

    public function test_daftar_dan_filter_hanya_mengembalikan_mahasiswa(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->dosen()->create(['name' => 'Cari saya']);
        User::factory()->count(15)->sequence(fn ($s) => ['username' => 'uji-'.$s->index])->create();
        $student = User::factory()->belumAktif()->create(['name' => 'Cari saya', 'username' => '000800']);
        $student->profilMahasiswa()->create(['angkatan' => 2025]);
        $off = User::factory()->belumAktif()->create(['username' => '000900', 'is_active' => false]);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('total', 17)->assertJsonCount(15, 'data')
            ->assertJsonMissingPath('data.0.password')->assertJsonMissingPath('data.0.remember_token');
        $this->getJson(self::URL.'?page=2')->assertJsonCount(2, 'data');
        foreach (['q=Cari', 'q=00080', 'angkatan=2025', 'q=Cari&angkatan=2025&status=belum_aktivasi'] as $filter) {
            $this->getJson(self::URL.'?'.$filter)->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $student->id);
        }
        $this->getJson(self::URL.'?q=Cari&status=aktif')->assertJsonPath('total', 0);
        $this->getJson(self::URL.'?status=aktif')->assertJsonPath('total', 15);
        $this->getJson(self::URL.'?status=nonaktif')->assertJsonPath('data.0.id', $off->id)
            ->assertJsonPath('data.0.sudah_aktivasi', false);
    }

    public function test_status_akun_terpisah_dari_aktivasi_dan_aman_diulang(): void
    {
        Event::fake([AktivitasAkunMahasiswa::class]);
        $this->actingAs(User::factory()->admin()->create());
        foreach ([User::factory()->create(), User::factory()->belumAktif()->create()] as $student) {
            $hash = $student->password;
            $url = self::URL.'/'.$student->id.'/status';
            $this->patchJson($url, ['is_active' => false])->assertOk()->assertJsonPath('status', 'nonaktif');
            $this->patchJson($url, ['is_active' => false])->assertOk();
            $this->patchJson($url, ['is_active' => true])->assertOk()
                ->assertJsonPath('status', $hash === null ? 'belum_aktivasi' : 'aktif');
            $this->assertSame($hash, $student->refresh()->password);
        }
        Event::assertDispatchedTimes(AktivitasAkunMahasiswa::class, 4);
        Event::assertDispatched(AktivitasAkunMahasiswa::class, fn ($e) => $e->sebelum === 'nonaktif'
            && $e->sesudah === 'belum_aktivasi' && $e->tindakan === 'akun.mahasiswa.diaktifkan');
    }

    public function test_validasi_identitas_filter_dan_kolom_terlarang(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $other = User::factory()->dosen()->create();
        $student = User::factory()->create();
        $url = self::URL.'/'.$student->id;
        $this->postJson(self::URL, [])->assertJsonValidationErrors(['nim', 'nama', 'email', 'angkatan']);
        $this->postJson(self::URL, ['nim' => str_repeat('0', 31), 'nama' => str_repeat('A', 151),
            'email' => 'invalid', 'angkatan' => -1])->assertJsonValidationErrors(['nim', 'nama', 'email', 'angkatan']);
        $duplikat = ['nim' => $other->username, 'email' => $other->email] + self::DATA;
        $this->postJson(self::URL, $duplikat)->assertJsonValidationErrors(['nim', 'email']);
        $this->putJson($url, $duplikat)->assertJsonValidationErrors(['nim', 'email']);
        $injeksi = ['role' => 'admin', 'password' => null, 'is_active' => false, 'username' => 'admin'];
        $this->postJson(self::URL, $injeksi + self::DATA)->assertJsonValidationErrors(array_keys($injeksi));
        $this->putJson($url, $injeksi + self::DATA)->assertJsonValidationErrors(array_keys($injeksi));
        $this->patchJson($url.'/status', ['is_active' => 'aktif'])->assertJsonValidationErrors('is_active');
        $this->getJson(self::URL.'?angkatan=x&status=x&page=0&q[]=x')
            ->assertJsonValidationErrors(['angkatan', 'status', 'page', 'q']);
        $this->assertDatabaseCount('profil_mahasiswa', 0);
    }

    public function test_hanya_admin_aktif_boleh_mengakses_semua_endpoint(): void
    {
        $student = User::factory()->create();
        $url = self::URL.'/'.$student->id;
        foreach ([null, $student, User::factory()->dosen()->create()] as $actor) {
            if ($actor) {
                $this->actingAs($actor);
            }
            $status = $actor ? 403 : 401;
            $this->getJson(self::URL)->assertStatus($status);
            $this->postJson(self::URL, self::DATA)->assertStatus($status);
            $this->putJson($url, self::DATA)->assertStatus($status);
            $this->patchJson($url.'/status', ['is_active' => false])->assertStatus($status);
        }
        $this->actingAs(User::factory()->admin()->create(['is_active' => false]));
        $this->getJson(self::URL)->assertUnauthorized();
        $this->assertTrue($student->refresh()->is_active);
    }

    public function test_admin_dan_dosen_tidak_dapat_dijadikan_target(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        foreach ([$admin, User::factory()->dosen()->create()] as $target) {
            $url = self::URL.'/'.$target->id;
            $this->putJson($url, self::DATA)->assertNotFound();
            $this->patchJson($url.'/status', ['is_active' => false])->assertNotFound();
            $this->assertTrue($target->refresh()->is_active);
        }
        $this->deleteJson(self::URL.'/'.User::factory()->create()->id)->assertStatus(405);
        $this->assertDatabaseCount('users', 3);
    }

    public function test_kegagalan_profil_membatalkan_perubahan_akun(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $user = User::factory()->create();
        ProfilMahasiswa::saving(fn () => abort(503));
        $this->postJson(self::URL, self::DATA)->assertServiceUnavailable();
        $this->putJson(self::URL.'/'.$user->id, self::DATA)->assertServiceUnavailable();
        $this->assertDatabaseCount('users', 2);
        $this->assertSame($user->username, $user->fresh()->username);
        $this->assertDatabaseCount('profil_mahasiswa', 0);
    }
}
