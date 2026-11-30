<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Domain\Access\Enums\NavigationGroup;
use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureUserActive;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesIconAlias;
use Filament\View\PanelsIconAlias;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            // Panel hidup di admin.<domain> dengan path kosong (03 §5).
            ->domain('admin.'.config('tiara.domain'))
            ->path('')
            ->login(Login::class)
            ->passwordReset()
            // Profil memakai layout panel penuh (sidebar + topbar) seperti
            // halaman profil dashboard pada referensi, bukan kartu terpusat.
            ->profile(isSimple: false)
            ->brandName('Tiara Aksara')
            // Lambang resmi yayasan (sumber: tiaraaksara.sch.id), diubah ke WebP
            // & diperkecil untuk aset statis panel — lihat public/images/brand/.
            // `.fi-logo` Filament sudah `display:flex` + tipografi brand name
            // (text-xl bold) — lambang & tulisan "Tiara Aksara" dikirim sebagai
            // satu Htmlable agar keduanya tampil berdampingan, bukan logo saja.
            ->brandLogo(new HtmlString(
                // alt="" sengaja kosong (dekoratif): teks "Tiara Aksara" di
                // sampingnya sudah jadi nama aksesibel tautan, menghindari
                // pembaca layar mengumumkan "Tiara Aksara" dua kali.
                '<img src="'.e(asset('images/brand/logo.webp')).'" alt="" style="height:100%;width:auto" class="shrink-0" />'
                // Wordmark gradasi: hijau primer panel (`--tiara-accent`, sudah
                // menyesuaikan terang/gelap) → merah lambang asli (#E62129,
                // disampel langsung dari logo.webp) — menyatukan dua warna
                // yang sudah ada di brand, bukan warna baru yang diada-adakan.
                .'<span style="margin-inline-start:0.625rem;font-weight:800;letter-spacing:-0.01em;'
                .'background:linear-gradient(90deg,var(--tiara-accent) 0%,#E62129 100%);'
                .'background-clip:text;-webkit-background-clip:text;color:transparent;-webkit-text-fill-color:transparent">'
                .'Tiara Aksara</span>',
            ))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/brand/favicon-64.png'))
            // Avatar dibuat lokal sebagai data URI; ui-avatars.com diblokir CSP admin.
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            // Grup menu baku 06 §5; Resource berikutnya hanya merujuk nama ini.
            ->navigationGroups(NavigationGroup::labels())
            // Warna yayasan (07 §2.3, portal) — tema bawaan Filament tanpa Tailwind kustom (ADR-006).
            ->colors([
                'primary' => Color::hex('#0D3A2D'),
                'gray' => Color::Stone,
            ])
            // Lebar sidebar ala dashboard admin modern; nilai dibaca Filament
            // lewat variabel CSS --sidebar-width (tanpa menimpa view vendor).
            // Tombol lipat sidebar memakai ikon menu (bukan panah) seperti
            // tombol sidebar pada referensi dashboard.
            ->icons([
                PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => Heroicon::OutlinedBars3CenterLeft,
                PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL => Heroicon::OutlinedBars3CenterLeft,
                PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => Heroicon::OutlinedBars3CenterLeft,
                PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL => Heroicon::OutlinedBars3CenterLeft,
                PanelsIconAlias::TOPBAR_OPEN_SIDEBAR_BUTTON => Heroicon::OutlinedBars3CenterLeft,
                // Corong filter bergaris (bukan corong padat) agar setipis ikon lain.
                TablesIconAlias::ACTIONS_FILTER => Heroicon::OutlinedFunnel,
            ])
            ->sidebarWidth('18.125rem')
            // Sidebar bisa dilipat menjadi rail ikon di desktop; tombolnya
            // muncul di topbar (perilaku bawaan Filament, tanpa view kustom).
            ->sidebarCollapsibleOnDesktop()
            // Lapisan tema admin (resources/css/filament/admin/theme.css) dimuat
            // SETELAH CSS bawaan Filament sehingga tema bawaan tetap utuh.
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): View => view('filament.admin.theme'),
            )
            // Toggle tema terang/gelap di topbar (setelah kolom pencarian).
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn (): View => view('filament.admin.topbar-tools'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            // Widget bawaan Filament (sapaan akun, info versi) sengaja tidak
            // didaftarkan — dasbor hanya berisi widget FR-027 di atas.
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // SEC-005: TOTP + 8 kode pemulihan, email OTP cadangan, wajib sebelum dashboard.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
                EmailAuthentication::make(),
            ], isRequired: true)
            // Status akun diperiksa sebelum otorisasi panel agar sesi suspended
            // diputus, bukan hanya ditolak 403. Berlaku juga pada Livewire (SEC-003).
            ->authMiddleware([
                EnsureUserActive::class,
            ], isPersistent: true)
            // Hanya pada page load agar simpan profil tidak ter-redirect sendiri.
            ->authMiddleware([
                EnsurePasswordChanged::class,
            ]);
    }
}
