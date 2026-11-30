<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Models\Post;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

/**
 * FR-027: berita terbaru. `Post` memakai `MultiUnitScope` (06 §1.3) sehingga
 * query ini otomatis terbatas pada unit aktor tanpa logika scope tambahan.
 */
final class RecentPostsWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -1;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::DashboardView->value);
    }

    protected function getTableHeading(): string
    {
        return 'Berita terbaru';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Post::query()
                    ->where('status', PostStatus::Published->value)
                    ->orderByDesc('published_at')
                    ->limit(5),
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->limit(60),
                TextColumn::make('units.short_name')
                    ->label('Unit')
                    ->badge()
                    ->placeholder('Yayasan'),
                TextColumn::make('published_at')
                    ->label('Terbit')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedNewspaper)
            ->emptyStateHeading('Belum ada berita')
            ->emptyStateDescription('Berita yang terbit dalam scope Anda akan muncul di sini.');
    }
}
