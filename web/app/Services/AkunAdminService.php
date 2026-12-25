<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use SensitiveParameter;

class AkunAdminService
{
    private const PESAN = [
        'required' => 'Kolom :attribute wajib diisi.',
        'username.regex' => 'Nama pengguna tidak boleh memakai spasi.',
        'max' => 'Kolom :attribute maksimal :max karakter.',
        'email.email' => 'Masukkan alamat email yang valid.',
        'unique' => 'Kolom :attribute sudah dipakai akun lain.',
        'password.min' => 'Kata sandi minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi kata sandi harus sama.',
    ];

    private const NAMA_KOLOM = ['username' => 'nama pengguna', 'name' => 'nama lengkap', 'password' => 'kata sandi'];

    public function cari(string $username): ?User
    {
        $pengguna = User::query()->where('username', $username)->first();
        if ($pengguna && $pengguna->role !== User::ROLE_ADMIN) {
            throw ValidationException::withMessages(['username' => 'Nama pengguna itu milik akun mahasiswa atau dosen.']);
        }

        return $pengguna;
    }

    public function periksaIdentitas(array $data): array
    {
        return Validator::make($data, Arr::only($this->aturan(), array_keys($data)), self::PESAN, self::NAMA_KOLOM)->validate();
    }

    public function buat(#[SensitiveParameter] array $data): User
    {
        $isian = Validator::make($data, $this->aturan(), self::PESAN, self::NAMA_KOLOM)->validate();

        return DB::transaction(fn () => $this->simpan(
            new User([...$isian, 'role' => User::ROLE_ADMIN, 'is_active' => true]),
            'akun.admin.dibuat',
        ));
    }

    public function gantiKataSandi(User $admin, #[SensitiveParameter] array $sandi): User
    {
        $isian = Validator::make($sandi, Arr::only($this->aturan(), 'password'), self::PESAN, self::NAMA_KOLOM)->validate();

        return DB::transaction(fn () => $this->simpan(
            User::query()->where('role', User::ROLE_ADMIN)->lockForUpdate()->findOrFail($admin->id)
                ->fill([...$isian, 'is_active' => true]),
            'akun.admin.kata_sandi_diubah',
        ));
    }

    private function aturan(): array
    {
        return [
            'username' => ['required', 'string', 'max:30', 'regex:/\A\S+\z/u', Rule::unique('users')],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users')],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed'],
        ];
    }

    private function simpan(User $admin, string $tindakan): User
    {
        $sebelum = $admin->exists ? $this->status((bool) $admin->getOriginal('is_active')) : null;
        if (! $admin->save()) {
            throw new RuntimeException('Akun admin gagal disimpan.');
        }

        $log = new LogAktivitas([
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(User::class),
            'subjek_id' => $admin->id,
            'pengguna_terkait_id' => $admin->id,
            'status_sebelum' => $sebelum,
            'status_sesudah' => $this->status(true),
        ]);
        $log->created_at = now();
        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas akun gagal.');
        }

        return $admin;
    }

    private function status(bool $aktif): string
    {
        return $aktif ? 'aktif' : 'nonaktif';
    }
}
