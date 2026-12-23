<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RuanganRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->routeIs('admin.ruangan.status')) {
            return ['is_aktif' => ['required', 'boolean']];
        }

        $id = $this->route('ruangan');

        return [
            'kode' => ['nullable', 'string', 'max:20', Rule::unique('ruangan', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:100', Rule::unique('ruangan', 'nama')->ignore($id)],
            'jenis' => ['required', Rule::in(['kelas', 'laboratorium'])],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:65535'],
            'jumlah_komputer' => ['required', 'integer', 'min:0', 'max:65535'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['bail', 'integer', 'distinct', 'exists:fasilitas,id'],
            'fasilitas_baru' => ['nullable', 'array', 'max:20'],
            'fasilitas_baru.*' => ['bail', 'nullable', 'string', 'max:80', 'distinct:ignore_case'],
            'is_aktif' => ['missing'],
        ];
    }

    public function messages(): array
    {
        if ($this->expectsJson()) {
            return [];
        }

        return [
            'required' => 'Kolom ini wajib diisi.',
            'integer' => 'Masukkan bilangan bulat.',
            'max.string' => 'Gunakan maksimal :max karakter.',
            'max.numeric' => 'Nilai maksimal :max.',
            'min.numeric' => 'Nilai minimal :min.',
            'kode.unique' => 'Kode ruangan sudah digunakan.',
            'nama.unique' => 'Nama ruangan sudah digunakan.',
            'jenis.in' => 'Pilih ruang kelas atau laboratorium.',
            'fasilitas.*.*' => 'Fasilitas yang dipilih tidak valid.',
            'fasilitas_baru.max' => 'Tambahkan maksimal 20 fasilitas baru sekaligus.',
            'fasilitas_baru.*.distinct' => 'Nama fasilitas baru tidak boleh berulang.',
            'is_aktif.missing' => 'Ubah status ruangan melalui tombol aktifkan atau nonaktifkan.',
        ];
    }
}
