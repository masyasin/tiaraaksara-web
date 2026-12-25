<?php

declare(strict_types=1);

namespace App\Filament\Resources\Achievements\Pages;

use App\Filament\Resources\Achievements\AchievementResource;
use App\Filament\Resources\Concerns\CreateContentRecord;

final class CreateAchievement extends CreateContentRecord
{
    protected static string $resource = AchievementResource::class;
}
