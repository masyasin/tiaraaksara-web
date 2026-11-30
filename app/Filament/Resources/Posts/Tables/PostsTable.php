<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Tables;

use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Models\Post;
use App\Filament\Resources\Posts\Schemas\PostForm;
use App\Filament\Support\UnitScopeOptions;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->weight('bold')
                    ->limit(60),
                TextColumn::make('units.short_name')
                    ->label('Unit')
                    ->badge()
                    ->placeholder('Yayasan'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PostStatus $state): string => $state->label())
                    ->color(fn (PostStatus $state): string => match ($state) {
                        PostStatus::Published => 'success',
                        PostStatus::Scheduled => 'warning',
                        PostStatus::Archived, PostStatus::Draft => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->label('Tanggal terbit')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('units')
                    ->label('Unit')
                    ->options(UnitScopeOptions::labels())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query) => $query->whereHas(
                            'units',
                            fn (Builder $relation) => $relation->whereKey((int) $data['value']),
                        ),
                    )),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PostForm::statusOptions()),
                Filter::make('published_at')
                    ->label('Tanggal terbit')
                    ->schema([
                        DatePicker::make('published_from')->label('Dari'),
                        DatePicker::make('published_until')->label('Sampai'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            filled($data['published_from'] ?? null),
                            fn (Builder $query) => $query->whereDate('published_at', '>=', $data['published_from']),
                        )
                        ->when(
                            filled($data['published_until'] ?? null),
                            fn (Builder $query) => $query->whereDate('published_at', '<=', $data['published_until']),
                        )),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Post $record): bool => self::can('update', $record)),
            ])
            ->emptyStateIcon(Heroicon::OutlinedNewspaper)
            ->emptyStateHeading('Belum ada berita')
            ->emptyStateDescription('Berita tampil di situs setelah terbit dan disetujui.');
    }

    private static function can(string $ability, Post $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can($ability, $record);
    }
}
