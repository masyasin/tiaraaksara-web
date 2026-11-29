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
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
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
            ->profile()
            ->brandName('Tiara Aksara')
            // Avatar dibuat lokal sebagai data URI; ui-avatars.com diblokir CSP admin.
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            // Grup menu baku 06 §5; Resource berikutnya hanya merujuk nama ini.
            ->navigationGroups(NavigationGroup::labels())
            // Warna yayasan (07 §2.3, portal) — tema bawaan Filament tanpa Tailwind kustom (ADR-006).
            ->colors([
                'primary' => Color::hex('#0D3A2D'),
                'gray' => Color::Stone,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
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
