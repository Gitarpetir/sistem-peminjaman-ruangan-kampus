@php
    $terkunci = $peringatan || !$semester[$item->semester_id]->aktif;
    $praktikum = $item->jenis_mata_kuliah === 'praktikum';
    $identitas = $item->nama.' ('.$item->nim.') · '.$item->mata_kuliah.' · '.$item->kelas;
@endphp
@if ($praktikum && $tab === 'pengajuan')
    <p>PJ praktikum mengikuti PJ kelas teori. Pengajuan terpisah tidak dapat disetujui.</p>
@endif
<div class="flex flex-wrap gap-2">
    @foreach (($tab === 'aktif' ? ['cabut'] : ['setujui', 'tolak']) as $aksi)
        @php
            $id = $aksi.'-'.$item->id;
            $setuju = $aksi === 'setujui';
            $blokir = $terkunci || ($setuju && $praktikum);
            $label = $aksi === 'cabut' ? 'Cabut penugasan' : ucfirst($aksi);
        @endphp
        <button type="button" class="{{ $setuju ? 'btn-primary' : 'btn-secondary' }}" @disabled($blokir)
                @unless ($blokir) data-modal-open="{{ $id }}" @endunless>{{ $label }}</button>
        @unless ($blokir)
            @push('modals')
                <x-confirm-modal :id="$id" :title="$label.'?'" :description="$identitas" method="PATCH"
                                 :action="route('admin.pj.'.$aksi, $item->id)" :confirm-text="$label" :variant="$setuju ? 'primary' : 'danger'">
                    @if ($setuju)
                        Pengajuan lain yang menunggu untuk kelas ini akan ditolak otomatis.
                    @else
                        <label class="form-label" for="alasan-{{ $id }}">Alasan {{ $aksi === 'tolak' ? 'penolakan' : 'pencabutan' }}</label>
                        <textarea class="form-input" form="{{ $id }}-form" id="alasan-{{ $id }}" name="alasan" required maxlength="1000" rows="3"></textarea>
                    @endif
                </x-confirm-modal>
            @endpush
        @endunless
    @endforeach
</div>
