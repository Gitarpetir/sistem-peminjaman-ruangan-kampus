<?php

namespace App\Services;

use App\Events\AktivitasAkunMahasiswa;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AkunMahasiswaService
{
    private function mahasiswa(): Builder
    {
        $admin = Auth::user();
        abort_unless($admin?->role === User::ROLE_ADMIN && $admin->is_active, 403);

        return User::query()->where('role', User::ROLE_MAHASISWA);
    }

    public function detail(int $id): array
    {
        return $this->data($this->mahasiswa()->with('profilMahasiswa')->findOrFail($id));
    }

    public function angkatan(): array
    {
        return $this->mahasiswa()->join('profil_mahasiswa', 'users.id', '=', 'profil_mahasiswa.user_id')
            ->distinct()->orderByDesc('angkatan')->pluck('angkatan')->all();
    }

    public function belumAktivasi(): array
    {
        return $this->mahasiswa()->join('profil_mahasiswa', 'users.id', '=', 'profil_mahasiswa.user_id')
            ->where('is_active', true)->whereNull('password')
            ->groupBy('angkatan')->orderByDesc('angkatan')
            ->selectRaw('angkatan, COUNT(*) AS jumlah')->pluck('jumlah', 'angkatan')->all();
    }

    public function daftar(array $filter): LengthAwarePaginator
    {
        $query = $this->mahasiswa()->with(['profilMahasiswa', 'penugasanPjAktif.kelas.mataKuliah']);
        if (isset($filter['q'])) {
            $term = '%'.strtr($filter['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("username LIKE ? ESCAPE '!'", [$term]));
        }
        if (isset($filter['angkatan'])) {
            $query->whereRelation('profilMahasiswa', 'angkatan', $filter['angkatan']);
        }
        match ($filter['status'] ?? null) {
            'semua_aktif' => $query->where('is_active', true),
            'nonaktif' => $query->where('is_active', false),
            'belum_aktivasi' => $query->where('is_active', true)->whereNull('password'),
            'aktif' => $query->where('is_active', true)->whereNotNull('password'),
            default => null,
        };

        return $query->orderBy('username')->paginate(15)->appends($filter)->through(fn (User $user) => [
            ...$this->data($user),
            'kelas_pj' => $user->penugasanPjAktif
                ->map(fn ($penugasan) => $penugasan->kelas->mataKuliah->nama.', '.$penugasan->kelas->nama)
                ->all(),
        ]);
    }

    public function simpan(array $data, ?int $id = null): array
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $query = $this->mahasiswa();
                $user = $id === null
                    ? new User(['role' => User::ROLE_MAHASISWA, 'password' => null, 'is_active' => true])
                    : $query->lockForUpdate()->findOrFail($id);
                $sebelum = $id === null ? null : $this->status($user);
                $user->fill(['username' => $data['nim'], 'name' => $data['nama'], 'email' => $data['email']]);
                $kolom = array_keys($user->getDirty());
                abort_unless($user->save(), 500);

                $profil = $user->profilMahasiswa()->firstOrNew();
                $profil->fill(Arr::only($data, ['angkatan', 'profil']));
                $kolom = array_merge($kolom, array_keys($profil->getDirty()));
                abort_unless($profil->save(), 500);
                $user->setRelation('profilMahasiswa', $profil);
                if ($kolom) {
                    $this->catat($user, $id === null ? 'dibuat' : 'diubah', $sebelum, $kolom);
                }

                return $this->data($user);
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dua permintaan dapat lolos validasi sebelum salah satunya tersimpan.
            $detail = $e->errorInfo[2] ?? '';
            $field = match (true) {
                str_contains($detail, 'username') => 'nim',
                str_contains($detail, 'email') => 'email',
                default => throw $e,
            };
            throw ValidationException::withMessages([$field => 'NIM atau email sudah digunakan.']);
        }
    }

    public function ubahStatus(int $id, bool $aktif): array
    {
        return DB::transaction(function () use ($id, $aktif) {
            $user = $this->mahasiswa()->lockForUpdate()->findOrFail($id);
            if ($user->is_active !== $aktif) {
                $sebelum = $this->status($user);
                abort_unless($user->update(['is_active' => $aktif]), 500);
                $this->catat($user, $aktif ? 'diaktifkan' : 'dinonaktifkan', $sebelum, ['is_active']);
            }

            return $this->data($user);
        });
    }

    private function status(User $user): string
    {
        if (! $user->is_active) {
            return 'nonaktif';
        }

        return $user->password === null ? 'belum_aktivasi' : 'aktif';
    }

    private function data(User $user): array
    {
        return [
            'id' => $user->id,
            'nim' => $user->username,
            'nama' => $user->name,
            'email' => $user->email,
            'angkatan' => $user->profilMahasiswa?->angkatan,
            'profil' => $user->profilMahasiswa?->profil,
            'is_active' => $user->is_active,
            'sudah_aktivasi' => $user->password !== null,
            'status' => $this->status($user),
        ];
    }

    private function catat(User $user, string $aksi, ?string $sebelum, array $kolom): void
    {
        event(new AktivitasAkunMahasiswa(
            'akun.mahasiswa.'.$aksi, Auth::id(), $user->id, $sebelum, $this->status($user),
            $kolom, now()->toDateTimeString(),
        ));
    }
}
