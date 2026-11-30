<?php

declare(strict_types=1);

namespace App\Filament\Resources\Revisions;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\ContentRevision;
use App\Filament\Resources\Revisions\Pages\ListRevisions;
use App\Filament\Resources\Revisions\Pages\ReviewRevision;
use App\Filament\Resources\Revisions\Tables\RevisionsTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Antrean persetujuan revisi (05 §2 "Persetujuan", FR-022, FR-023).
 *
 * Tanpa halaman tambah/ubah: revisi dibuat oleh `SubmitRevision` dari form
 * konten, "ditinjau" lewat halaman `ReviewRevision` (diff + Setujui/Tolak/
 * Pulihkan), bukan diedit sebagai baris tabel.
 */
final class RevisionResource extends Resource
{
    protected static ?string $model = ContentRevision::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Persetujuan';

    protected static ?string $modelLabel = 'revisi';

    protected static ?string $pluralModelLabel = 'revisi';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Persetujuan;

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return RevisionsTable::configure($table);
    }

    /**
     * 06 §1.3 + 05 §2: pemegang `content.publish` meninjau seluruh revisi
     * dalam scope unitnya; pemegang `content.view` saja hanya melihat
     * revisi yang ia ajukan sendiri ("lihat milik sendiri").
     *
     * @return Builder<ContentRevision>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<ContentRevision> $query */
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if (! $user->all_units) {
            $unitIds = $user->scopeUnitIds();

            $unitIds === []
                ? $query->whereRaw('1 = 0')
                : $query->whereIn('unit_id', $unitIds);
        }

        if (! $user->can(Permission::ContentPublish->value)) {
            $query->where('submitted_by', $user->getKey());
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = self::getEloquentQuery()->submitted()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRevisions::route('/'),
            'view' => ReviewRevision::route('/{record}'),
        ];
    }
}
