{{-- Logo: buah sawit (TBS). Pakai: @include('partials.logo', ['class' => 'h-10 w-10']) --}}
@php $g = 'lg' . substr(md5(uniqid('', true)), 0, 6); @endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" class="{{ $class ?? 'h-10 w-10' }}" role="img" aria-label="Kasir Ram Sawit">
    <defs>
        <linearGradient id="{{ $g }}a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#17432F"/><stop offset="1" stop-color="#0C261B"/></linearGradient>
        <linearGradient id="{{ $g }}b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFA24A"/><stop offset="1" stop-color="#EE7B1E"/></linearGradient>
    </defs>
    <rect width="64" height="64" rx="16" fill="url(#{{ $g }}a)"/>
    <g fill="#8FD0A8">
        <path d="M32 25C29.6 17 29.6 11.5 32 6C34.4 11.5 34.4 17 32 25Z"/>
        <path d="M32 25C29.6 17 29.6 11.5 32 6C34.4 11.5 34.4 17 32 25Z" transform="rotate(-52 32 25)"/>
        <path d="M32 25C29.6 17 29.6 11.5 32 6C34.4 11.5 34.4 17 32 25Z" transform="rotate(52 32 25)"/>
    </g>
    <g fill="url(#{{ $g }}b)">
        <circle cx="32" cy="29" r="4.5"/><circle cx="27.5" cy="36.8" r="4.5"/><circle cx="36.5" cy="36.8" r="4.5"/>
        <circle cx="23" cy="44.6" r="4.5"/><circle cx="32" cy="44.6" r="4.5"/><circle cx="41" cy="44.6" r="4.5"/>
        <circle cx="27.5" cy="52.4" r="4.5"/><circle cx="36.5" cy="52.4" r="4.5"/>
    </g>
    <g fill="#FFD9A8" opacity=".55">
        <circle cx="30.8" cy="27.6" r="1.3"/><circle cx="26.3" cy="35.4" r="1.3"/><circle cx="35.3" cy="35.4" r="1.3"/>
        <circle cx="21.8" cy="43.2" r="1.3"/><circle cx="30.8" cy="43.2" r="1.3"/><circle cx="39.8" cy="43.2" r="1.3"/>
    </g>
</svg>
