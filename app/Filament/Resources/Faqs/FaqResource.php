<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Content\Models\Faq;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\Faqs\Schemas\FaqForm;
use App\Filament\Resources\Faqs\Tables\FaqsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Tanya jawab per unit atau umum (05 §3.2, FR-017). FAQ umum (`unit_id`
 * NULL) hanya untuk pemegang `all_units`.
 */
final class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $recordTitleAttribute = 'question';

    protected static ?string $navigationLabel = 'Tanya jawab';

    protected static ?string $modelLabel = 'tanya jawab';

    protected static ?string $pluralModelLabel = 'tanya jawab';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Konten;

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return FaqForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FaqsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }
}
