<?php

declare(strict_types=1);

namespace App\Filament\Resources\Achievements\Pages;

use App\Filament\Resources\Achievements\AchievementResource;
use App\Filament\Resources\Concerns\EditPortalRecord;

final class EditAchievement extends EditPortalRecord
{
    protected static string $resource = AchievementResource::class;
}
