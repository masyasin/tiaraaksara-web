<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Concerns\EditContentRecord;
use App\Filament\Resources\Faqs\FaqResource;

final class EditFaq extends EditContentRecord
{
    protected static string $resource = FaqResource::class;
}
