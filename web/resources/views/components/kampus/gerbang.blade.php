@props(['terbuka' => true])

<div @class(['gerbang', 'tertutup' => ! $terbuka]) data-gerbang>
    <img class="lambang" src="{{ asset('images/ulm.webp') }}" width="320" height="322" alt="Lambang Universitas Lambung Mangkurat">
    <span class="pintu" data-terbuka="{{ $terbuka ? 'true' : 'false' }}" aria-hidden="true">
        <span class="kusen">
            <span class="ruang-dalam"><x-kampus.isi-ruang /></span>
            <span class="daun"><span class="gagang"></span><span class="teduh"></span></span>
        </span>
        <span class="sinar"></span>
    </span>
</div>
