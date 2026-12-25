@props(['lab' => false, 'muat' => 'slice'])

@if ($lab)
    <svg viewBox="0 0 100 90" preserveAspectRatio="xMidYMax {{ $muat }}" aria-hidden="true">
        <path d="M0 68h100v22H0z" fill="#d99a00"/>
        <rect x="10" y="26" width="36" height="24" rx="3" fill="#17112f"/>
        <rect x="54" y="26" width="36" height="24" rx="3" fill="#17112f"/>
        <rect x="13" y="29" width="30" height="18" rx="1.5" fill="#a99bff"/>
        <rect x="57" y="29" width="30" height="18" rx="1.5" fill="#a99bff"/>
        <path d="M28 50v7M72 50v7" stroke="#17112f" stroke-width="5"/>
        <path d="M4 57h92v6H4z" fill="#3519d6"/>
        <path d="M10 63v20M90 63v20" stroke="#17112f" stroke-width="3"/>
    </svg>
@else
    <svg viewBox="0 0 100 90" preserveAspectRatio="xMidYMax {{ $muat }}" aria-hidden="true">
        <path d="M0 66h100v24H0z" fill="#d99a00"/>
        <rect x="18" y="8" width="64" height="32" rx="3" fill="#fff"/>
        <path d="M26 18h30M26 26h20" stroke="#a99bff" stroke-width="3" stroke-linecap="round"/>
        <path d="M12 56h32v5H12zM56 56h32v5H56z" fill="#3519d6"/>
        <path d="M16 61v20M40 61v20M60 61v20M84 61v20" stroke="#17112f" stroke-width="3"/>
    </svg>
@endif
