@php
    $peringatan = 'Tautan sebelumnya akan dicabut. Tautan baru berlaku 24 jam dan hanya bisa dipakai sekali. Simpan rekap Excel untuk admin dan bagikan tautan secara pribadi.';
@endphp

<x-confirm-modal id="ekspor-angkatan" title="Terbitkan tautan satu angkatan?" variant="warning"
                 :action="route('admin.mahasiswa.aktivasi.angkatan')" confirm-text="Terbitkan & unduh" :description="$peringatan">
    <label class="form-label" for="angkatan-ekspor">Angkatan</label>
    <select class="form-input" name="angkatan" id="angkatan-ekspor" form="ekspor-angkatan-form" required>
        <option value="">Pilih angkatan</option>
        @foreach ($angkatan as $tahun)
            <option value="{{ $tahun }}">{{ $tahun }}</option>
        @endforeach
    </select>
</x-confirm-modal>

@foreach ($mahasiswa as $akun)
    @php
        $aksi = $akun['is_active'] ? 'Nonaktifkan' : 'Aktifkan';
        $identitas = $akun['nama'].' ('.$akun['nim'].')';
    @endphp
    <x-confirm-modal :id="'status-'.$akun['id']" :title="$aksi.' akun mahasiswa?'" :description="$identitas"
                     :action="route('admin.mahasiswa.status', $akun['id'])" method="PATCH"
                     :confirm-text="$aksi" :variant="$akun['is_active'] ? 'danger' : 'primary'">
        <input type="hidden" form="status-{{ $akun['id'] }}-form" name="is_active" value="{{ $akun['is_active'] ? '0' : '1' }}">
    </x-confirm-modal>
    @if ($akun['status'] === 'belum_aktivasi')
        <x-confirm-modal :id="'aktivasi-'.$akun['id']" title="Terbitkan tautan aktivasi?" variant="warning"
                         :action="route('admin.mahasiswa.aktivasi.individual', $akun['id'])" confirm-text="Terbitkan & unduh"
                         :description="$identitas.'. '.$peringatan" />
    @endif
@endforeach
