<?php

declare(strict_types=1);

namespace App\Filament\Resources\Testimonials\Tables;

use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Testimonial;
use App\Domain\Content\Services\PageCache;
use App\Filament\Resources\Testimonials\Schemas\TestimonialForm;
use App\Filament\Support\UnitScopeOptions;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class TestimonialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            // Urut-tarik memakai query massal tanpa event model (BR-010).
            ->afterReordering(fn () => app(PageCache::class)->bump())
            ->columns([
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('person_name')
                    ->label('Nama')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('person_role')
                    ->label('Peran')
                    ->searchable(),
                TextColumn::make('units.short_name')
                    ->label('Unit')
                    ->badge()
                    ->placeholder('Yayasan'),
                IconColumn::make('consent_on_file')
                    ->label('Izin')
                    ->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PublishStatus $state): string => $state->label())
                    ->color(fn (PublishStatus $state): string => $state === PublishStatus::Published ? 'success' : 'gray'),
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
                    ->options(TestimonialForm::statusOptions()),
                TernaryFilter::make('consent_on_file')
                    ->label('Izin publikasi')
                    ->placeholder('Semua')
                    ->trueLabel('Ada izin')
                    ->falseLabel('Tanpa izin'),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Testimonial $record): bool => self::can('update', $record)),
            ])
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleLeftRight)
            ->emptyStateHeading('Belum ada testimoni')
            ->emptyStateDescription('Testimoni tampil di halaman unit setelah izin publikasi tersimpan dan disetujui.');
    }

    private static function can(string $ability, Testimonial $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can($ability, $record);
    }
}
