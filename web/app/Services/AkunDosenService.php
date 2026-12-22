<?php

namespace App\Services;

use App\Events\AktivitasAkunDosen;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class AkunDosenService
{
    private function dosen(): Builder
    {
        $admin = Auth::user();
        abort_unless($admin?->role === User::ROLE_ADMIN && $admin->is_active, 403);

        return User::query()->where('role', User::ROLE_DOSEN);
    }

    public function detail(int $id): array
    {
        return $this->data($this->dosen()->findOrFail($id, ['id', 'username', 'name', 'email', 'is_active']));
    }

    public function daftar(array $filter): LengthAwarePaginator
    {
        $query = $this->dosen()->select('id', 'username', 'name', 'email', 'is_active');
        if (isset($filter['q'])) {
            $term = '%'.strtr($filter['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("username LIKE ? ESCAPE '!'", [$term]));
        }
        if (isset($filter['status'])) {
            $query->where('is_active', $filter['status'] === 'aktif');
        }

        return $query->orderBy('username')->paginate(15)->appends($filter)->through($this->data(...));
    }

    public function simpan(#[SensitiveParameter] array $data, ?int $id = null): array
    {
        $fields = ['username' => $data['nip'], 'name' => $data['nama']];
        if (array_key_exists('email', $data)) {
            $fields['email'] = $data['email'];
        }
        if ($id === null) {
            $fields['password'] = Hash::make($data['password']);
        }

        return $this->terapkan($id, $fields, $id === null ? 'dibuat' : 'diubah');
    }

    public function ubahPassword(int $id, #[SensitiveParameter] string $password): array
    {
        return $this->terapkan($id, ['password' => Hash::make($password)], 'kata_sandi_diubah');
    }

    public function ubahStatus(int $id, bool $aktif): array
    {
        return $this->terapkan($id, ['is_active' => $aktif], $aktif ? 'diaktifkan' : 'dinonaktifkan');
    }

    private function terapkan(?int $id, #[SensitiveParameter] array $fields, string $aksi): array
    {
        return DB::transaction(function () use ($id, $fields, $aksi) {
            $query = $this->dosen();
            $user = $id === null
                ? new User(['role' => User::ROLE_DOSEN, 'is_active' => true])
                : $query->lockForUpdate()->findOrFail($id);
            $sebelum = $id === null ? null : $this->status($user);
            $user->fill($fields);
            if (! $user->isDirty()) {
                return $this->data($user);
            }

            $kolom = array_keys($user->getDirty());
            try {
                abort_unless($user->save(), 500);
            } catch (UniqueConstraintViolationException $e) {
                $detail = $e->errorInfo[2] ?? '';
                $field = match (true) {
                    str_contains($detail, 'username') => 'nip',
                    str_contains($detail, 'email') => 'email',
                    default => throw $e,
                };
                throw ValidationException::withMessages([$field => 'NIP atau email sudah digunakan.']);
            }

            event(new AktivitasAkunDosen(
                'akun.dosen.'.$aksi, Auth::id(), $user->id, $sebelum, $this->status($user),
                $kolom, now()->toDateTimeString(),
            ));

            return $this->data($user);
        });
    }

    private function status(User $user): string
    {
        return $user->is_active ? 'aktif' : 'nonaktif';
    }

    private function data(User $user): array
    {
        return [
            'id' => $user->id,
            'nip' => $user->username,
            'nama' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'status' => $this->status($user),
        ];
    }
}
