<?php

declare(strict_types=1);

namespace App\Filament\Resources\Units;

use App\Domain\Access\Enums\NavigationGroup;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Filament\Resources\Units\Schemas\UnitForm;
use App\Filament\Resources\Units\Tables\UnitsTable;
use App\Models\Unit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman unit (05 §3.2). Hanya edit: unit dibuat/dihapus oleh yayasan di
 * luar panel ini (UnitPolicy create/delete mensyaratkan `all_units`, tetapi
 * Resource ini sengaja tidak menyediakan create/delete).
 */
final class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Halaman unit';

    protected static ?string $modelLabel = 'halaman unit';

    protected static ?string $pluralModelLabel = 'halaman unit';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Konten;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return UnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UnitsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnits::route('/'),
            'edit' => EditUnit::route('/{record}/edit'),
        ];
    }
}
