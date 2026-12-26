{{-- Gambar garis pengganti foto menu. $name, $category opsional. Hiasan saja, jadi disembunyikan dari pembaca layar. --}}
<svg class="gambar" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch(\App\Support\MenuPicture::for($name, $category ?? null))
        @case('burger')
            <path d="M12 28c0-9 9-15 20-15s20 6 20 15z"/><path d="M10 35c4 4 7 4 11 0s7-4 11 0 7 4 11 0 7-4 11 0"/><path d="M12 43h40v2a7 7 0 0 1-7 7H19a7 7 0 0 1-7-7z"/><path d="M25 20h.1M34 18h.1M41 22h.1"/>
            @break
        @case('kebab')
            <g transform="rotate(35 32 32)"><rect x="20" y="16" width="24" height="42" rx="6"/><path d="M20 20c0-6 5-5 7-8s5-3 7 0 10 2 10 8"/><path d="m20 36 24-11M20 49l24-11"/></g>
            @break
        @case('sushi')
            <path d="M8 27c0-6 5-10 12-10s12 4 12 10v12c0 6-5 10-12 10S8 45 8 39z"/><ellipse cx="20" cy="27" rx="12" ry="8"/><path d="M17 27h6"/><path d="M36 31c0-5 4-8 10-8s10 3 10 8v10c0 5-4 8-10 8s-10-3-10-8z"/><ellipse cx="46" cy="31" rx="10" ry="6"/><path d="M44 31h4"/>
            @break
        @case('sate')
            <path d="M10 54 54 10"/><rect x="17" y="33" width="13" height="13" rx="4" transform="rotate(-45 23.5 39.5)"/><rect x="27" y="23" width="13" height="13" rx="4" transform="rotate(-45 33.5 29.5)"/><rect x="37" y="13" width="13" height="13" rx="4" transform="rotate(-45 43.5 19.5)"/>
            @break
        @case('kukus')
            <path d="M8 34h48v12a6 6 0 0 1-6 6H14a6 6 0 0 1-6-6z"/><path d="M8 42h48"/><path d="M13 34c0-7 4-11 9-11s9 4 9 11M33 34c0-7 4-11 9-11s9 4 9 11"/><path d="M22 23v-3M42 23v-3M26 13c-2-2 2-3 0-5M36 13c-2-2 2-3 0-5"/>
            @break
        @case('kentang')
            <path d="m15 30 4 24h26l4-24c-5 5-29 5-34 0z"/><path d="M19 31V15h6v18M25 24V9h7v25M32 20V12h6v21M38 24v-8h7v15"/>
            @break
        @case('tahu')
            <path d="m8 23 12-6 12 6-12 6zM8 23v13l12 6V29M32 23v13l-12 6"/><path d="m33 36 11-5 11 5-11 6zM33 36v11l11 6V42M55 36v11l-11 6"/>
            @break
        @case('lontong')
            <rect x="8" y="23" width="48" height="19" rx="9"/><path d="M19 23v19M45 23v19M28 28l8 9M36 28l-8 9"/>
            @break
        @case('jamur')
            <path d="M10 32c0-12 10-20 22-20s22 8 22 20c0 3-2 4-5 4H15c-3 0-5-1-5-4z"/><path d="m25 36-2 13c0 3 3 5 9 5s9-2 9-5l-2-13"/><path d="M23 25h.1M34 20h.1M43 27h.1"/>
            @break
        @case('botol')
            <path d="M26 8h12v7c0 4 5 6 5 12v25a4 4 0 0 1-4 4H25a4 4 0 0 1-4-4V27c0-6 5-8 5-12z"/><path d="M26 14h12M21 32h22M21 44h22"/>
            @break
        @case('panci')
            <path d="M11 29h42v8c0 11-8 17-21 17S11 48 11 37z"/><path d="M11 34H5M53 34h6"/><path d="M23 22c-3-3 3-5 0-9M32 20c-3-3 3-5 0-9M41 22c-3-3 3-5 0-9"/>
            @break
        @case('steak')
            <path d="M9 35c0-12 12-21 26-19 13 2 21 9 20 18-1 8-8 9-15 10-6 1-8 7-16 7-9 0-15-7-15-16z"/><circle cx="21" cy="36" r="5"/><path d="m33 24 9 9M42 22l6 6"/>
            @break
        @case('nasi')
            <path d="M5 42h54c-2 7-8 11-16 11H21C13 53 7 49 5 42z"/><path d="M15 42c0-13 7-21 17-21s17 8 17 21"/><path d="M26 34h.1M32 28h.1M38 34h.1M32 37h.1"/>
            @break
        @case('ayam')
            <path d="M27 42c-3-3-5-7-5-11 0-12 8-21 18-21 8 0 15 7 15 15 0 11-9 21-20 21-3 0-6-1-8-4z"/><path d="m27 42-9 9M22 37l-9 9"/><path d="M13 46a4 4 0 1 0-3 7 4 4 0 1 0 8-2"/><path d="M40 18c4 0 7 3 7 7"/>
            @break
        @case('martabak')
            <path d="M8 44c0-16 11-27 24-27s24 11 24 27z"/><path d="M8 44v4a4 4 0 0 0 4 4h40a4 4 0 0 0 4-4v-4"/><path d="M32 17v27M20 21l4 23M44 21l-4 23"/>
            @break
        @case('cangkir')
            <path d="M12 26h32v14a12 12 0 0 1-12 12h-8a12 12 0 0 1-12-12z"/><path d="M44 30h4a6 6 0 0 1 0 12h-4"/><path d="M22 18c-3-3 3-5 0-9M33 18c-3-3 3-5 0-9"/>
            @break
        @case('gelas')
            <path d="m16 18 4 36h24l4-36z"/><path d="M18 30h28"/><path d="m34 18 4-11h7"/><path d="m25 38 6-3 3 6-6 3z"/>
            @break
        @case('mangkuk')
            <path d="M8 32h48c0 12-8 20-18 21H26C16 52 8 44 8 32z"/><path d="M16 32c2-7 7-10 12-8 3-6 12-6 14 1 4-1 7 2 7 7"/><path d="m40 24 13-15M46 26 58 13"/>
            @break
        @default
            <path d="M6 44h52M12 44a20 20 0 0 1 40 0"/><path d="M10 50h44"/><path d="M32 24v-4M28 20h8"/><path d="M20 40a13 13 0 0 1 8-9"/>
    @endswitch
</svg>
