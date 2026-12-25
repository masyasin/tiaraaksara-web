<?php

declare(strict_types=1);

namespace App\Filament\Resources\Downloads;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Content\Models\Download;
use App\Filament\Resources\Downloads\Pages\CreateDownload;
use App\Filament\Resources\Downloads\Pages\EditDownload;
use App\Filament\Resources\Downloads\Pages\ListDownloads;
use App\Filament\Resources\Downloads\Schemas\DownloadForm;
use App\Filament\Resources\Downloads\Tables\DownloadsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Unduhan berupa tautan luar (05 §3.2). Tanpa unggah berkas (SEC-010).
 */
final class DownloadResource extends Resource
{
    protected static ?string $model = Download::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Unduhan';

    protected static ?string $modelLabel = 'unduhan';

    protected static ?string $pluralModelLabel = 'unduhan';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Konten;

    protected static ?int $navigationSort = 65;

    public static function form(Schema $schema): Schema
    {
        return DownloadForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DownloadsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDownloads::route('/'),
            'create' => CreateDownload::route('/create'),
            'edit' => EditDownload::route('/{record}/edit'),
        ];
    }
}
