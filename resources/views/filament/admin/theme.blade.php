{{-- Lapisan tema admin TIARA-WEB; dimuat lewat PanelsRenderHook::STYLES_AFTER.

     Aset hanya dimuat bila manifest build (atau dev server Vite) tersedia supaya
     permintaan halaman panel tidak gagal 500 di lingkungan tanpa build aset,
     seperti job PHP di CI yang menjalankan Pest sebelum `npm run build`. --}}
@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite('resources/css/filament/admin/theme.css')
@endif
