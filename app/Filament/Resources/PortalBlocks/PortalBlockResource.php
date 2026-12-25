<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Content\Models\ContentBlock;
use App\Filament\Resources\PortalBlocks\Pages\CreatePortalBlock;
use App\Filament\Resources\PortalBlocks\Pages\EditPortalBlock;
use App\Filament\Resources\PortalBlocks\Pages\ListPortalBlocks;
use App\Filament\Resources\PortalBlocks\Schemas\PortalBlockForm;
use App\Filament\Resources\PortalBlocks\Tables\PortalBlocksTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Blok halaman utama portal (05 §3.1, FR-016): blok dengan `unit_id` NULL,
 * ditambah teks seksi khusus satu jenjang. Blok unit lain tidak termasuk.
 */
final class PortalBlockResource extends Resource
{
    protected static ?string $model = ContentBlock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Blok portal';

    protected static ?string $modelLabel = 'blok portal';

    protected static ?string $pluralModelLabel = 'blok portal';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Konten;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return PortalBlockForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PortalBlocksTable::configure($table);
    }

    /**
     * @return Builder<ContentBlock>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ContentBlock> $query */
        $query = parent::getEloquentQuery()
            ->where(static function (Builder $inner): void {
                $inner->whereNull('unit_id')->orWhere('block_type', ContentBlock::TYPE_SECTION);
            })
            ->orderBy('sort_order');

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortalBlocks::route('/'),
            'create' => CreatePortalBlock::route('/create'),
            'edit' => EditPortalBlock::route('/{record}/edit'),
        ];
    }
}
