{{--
    Toggle tema terang/gelap di topbar (gaya TailAdmin).

    Menulis ke kunci yang sama dengan theme switcher Filament
    (`filament:theme:mode`) lalu memancarkan `theme-changed` supaya komponen
    Filament (tooltip, grafik) ikut menyesuaikan. Tidak mengubah view vendor.
--}}
<button
    type="button"
    class="tiara-topbar-btn"
    x-data="{ isDark: document.documentElement.classList.contains('dark') }"
    x-on:click="
        const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark'
        localStorage.setItem('filament:theme:mode', next)
        document.documentElement.classList.toggle('dark', next === 'dark')
        $dispatch('theme-changed', next)
        isDark = next === 'dark'
    "
    x-bind:aria-pressed="isDark"
    x-bind:aria-label="isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'"
    x-bind:title="isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'"
>
    <x-filament::icon
        x-cloak
        x-show="! isDark"
        :icon="\Filament\Support\Icons\Heroicon::OutlinedMoon"
        class="tiara-topbar-btn-icon"
    />

    <x-filament::icon
        x-cloak
        x-show="isDark"
        :icon="\Filament\Support\Icons\Heroicon::OutlinedSun"
        class="tiara-topbar-btn-icon"
    />
</button>
