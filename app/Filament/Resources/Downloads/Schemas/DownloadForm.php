<?php

declare(strict_types=1);

namespace App\Filament\Resources\Downloads\Schemas;

use App\Domain\Content\Models\Download;
use App\Filament\Support\ContentFields;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class DownloadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(120),
                TextInput::make('period_label')
                    ->label('Label periode')
                    ->maxLength(40),
                ContentFields::unit(),
                TextInput::make('url')
                    ->label('Tautan berkas')
                    ->required()
                    ->maxLength(500)
                    ->helperText('Tautan https ke Google Drive, Google Docs, atau domain sekolah.')
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value) || ! Download::isAllowedUrl($value)) {
                            $fail('Tautan harus https ke Google Drive, Google Docs, atau domain sekolah.');
                        }
                    })
                    ->columnSpanFull(),
                ContentFields::status(),
                ContentFields::sortOrder(),
                ContentFields::lockVersion(),
            ])
            ->columns(2);
    }
}
