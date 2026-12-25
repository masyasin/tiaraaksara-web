<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Access\Enums\Permission;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Auth;

/**
 * Beranda panel hanya untuk pemegang `dashboard.view` (06 §5).
 */
final class Dashboard extends BaseDashboard
{
    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    public function getSubheading(): ?string
    {
        $user = Auth::user();

        // Tanpa titik di akhir: banyak nama berujung gelar ("S.Pd.", "S.E.").
        return $user instanceof User ? "Assalamu'alaikum, {$user->name}" : null;
    }
}
