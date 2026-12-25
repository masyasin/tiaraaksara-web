<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Schemas;

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Services\HtmlSanitizer;
use App\Filament\Support\ContentFields;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(120),
                ContentFields::slug(Page::class, 80)
                    ->disabled(fn (?Page $record): bool => $record?->is_system === true),
                Textarea::make('lead')
                    ->label('Paragraf pembuka')
                    ->rows(2)
                    ->maxLength(300)
                    ->columnSpanFull(),
                RichEditor::make('body_html')
                    ->label('Isi halaman')
                    ->required()
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'strike', 'link'],
                        ['h2', 'h3'],
                        ['blockquote', 'bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])
                    ->dehydrateStateUsing(fn (?string $state): string => app(HtmlSanitizer::class)->clean((string) $state))
                    ->columnSpanFull(),
                ...ContentFields::photo('cover', MediaCollection::PAGE_COVER, 'Foto sampul'),
                TextInput::make('seo_title')
                    ->label('Judul SEO')
                    ->maxLength(70),
                TextInput::make('seo_description')
                    ->label('Deskripsi SEO')
                    ->maxLength(170),
                ContentFields::status(),
                ContentFields::sortOrder(),
                ContentFields::lockVersion(),
            ])
            ->columns(2);
    }
}
