<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Content\Models\Redirect;
use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Filament\Resources\Redirects\Schemas\RedirectForm;
use App\Filament\Resources\Redirects\Tables\RedirectsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Redirect 301/302/410 (05 §3.2, FR-025, BR-008). Tanpa scope unit.
 */
final class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $recordTitleAttribute = 'from_path';

    protected static ?string $navigationLabel = 'Redirect';

    protected static ?string $modelLabel = 'redirect';

    protected static ?string $pluralModelLabel = 'redirect';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Pengaturan;

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return RedirectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RedirectsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
