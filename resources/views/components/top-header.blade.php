@props(['title' => null, 'back' => true])

@php
    $fallback = route('home');
@endphp

<header {{ $attributes->merge(['class' => 'top-header']) }}>
    <div class="header-left">
        <label for="menu-toggle" class="menu-toggle-btn" aria-label="Buka Menu">
            <i class="fa-solid fa-bars"></i>
        </label>

        @if ($back)
            <button type="button" class="back-btn" aria-label="Kembali"
                    data-fallback="{{ $fallback }}"
                    onclick="if (window.history.length > 1) { history.back(); } else { window.location.href = this.dataset.fallback; }">
                <i class="fa-solid fa-arrow-left"></i>
            </button>
        @endif
    </div>

    <div class="header-center">
        @if ($title)
            <h1 class="header-title">{{ $title }}</h1>
        @endif

        @if (trim((string) $slot) !== '')
            {{ $slot }}
        @endif
    </div>

    <div class="header-right"></div>
</header>
